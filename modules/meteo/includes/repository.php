<?php
declare(strict_types=1);
require_once __DIR__ . '/entities.php';
require_once __DIR__ . '/agro_logic.php';

function query(PDO $pdo, string $sql, array $params = []): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Compose only whitelisted identifiers; every user value is bound. */
function rowQuery(string $entity, ?int $parcel, ?int $owner, string $search = ''): array
{
    $definition = entities()[$entity] ?? throw new InvalidArgumentException('Module inconnu.');
    $isParcel = $entity === 'parcelles';
    $from = $isParcel ? ' FROM meteo_parcelles p' : " FROM meteo_$entity e JOIN meteo_parcelles p ON p.id=e.parcelle_id";
    $select = $isParcel ? 'p.*, (SELECT COUNT(*) FROM meteo_previsions f WHERE f.parcelle_id=p.id) AS nb_previsions' : 'e.*, p.nom AS parcelle_nom, p.culture AS parcelle_culture';
    if ($entity === 'planifications') {
        $select .= ', f.id AS prevision_id, f.pluie AS pluie_prevue, f.vent AS vent_prevu';
        $from .= ' LEFT JOIN meteo_previsions f ON f.parcelle_id=e.parcelle_id AND f.date_prev=e.date_prev';
    }
    $conditions = []; $params = [];
    if (!$isParcel && $parcel !== null) { $conditions[] = 'e.parcelle_id=:pid'; $params['pid'] = $parcel; }
    if ($owner !== null) { $conditions[] = 'p.owner_id=:owner'; $params['owner'] = $owner; }
    if ($search !== '') {
        $columns = ['p.nom', 'p.culture'];
        $alias = $isParcel ? 'p' : 'e';
        foreach ($definition['fields'] as $name => $field) {
            if ($field['type'] !== 'parcel') $columns[] = "$alias.$name";
        }
        $conditions[] = "CONCAT_WS(' ', " . implode(', ', array_unique($columns)) . ") LIKE :search ESCAPE '!'";
        $params['search'] = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $order = match ($entity) {
        'parcelles' => 'p.nom, p.id',
        'previsions' => 'e.date_prev ASC, e.id ASC',
        'donnees_climatiques' => 'e.date_releve DESC, e.id DESC',
        'planifications' => 'e.date_prev DESC, e.id DESC',
        default => 'e.active DESC, e.id DESC',
    };
    return [$select, $from . $where, $order, $params];
}

function listRows(PDO $pdo, string $entity, ?int $parcel = null, ?int $owner = null, ?int $limit = null, int $offset = 0, string $search = ''): array
{
    [$select, $from, $order, $params] = rowQuery($entity, $parcel, $owner, $search);
    // Integer bounds are imposed internally; do not interpolate raw request values.
    $suffix = $limit === null ? '' : ' LIMIT ' . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset);
    return query($pdo, "SELECT $select$from ORDER BY $order$suffix", $params)->fetchAll();
}

function countRows(PDO $pdo, string $entity, ?int $parcel = null, ?int $owner = null, string $search = ''): int
{
    [, $from, , $params] = rowQuery($entity, $parcel, $owner, $search);
    return (int) query($pdo, 'SELECT COUNT(*)' . $from, $params)->fetchColumn();
}

function weatherPeriod(PDO $pdo, ?int $parcel, ?int $owner, string $start, string $end): array
{
    [$select, $from, $order, $params] = rowQuery('previsions', $parcel, $owner);
    $from .= ($params ? ' AND ' : ' WHERE ') . 'e.date_prev BETWEEN :start AND :end';
    return query($pdo, "SELECT $select$from ORDER BY $order", $params + ['start'=>$start, 'end'=>$end])->fetchAll();
}

function activeAlerts(PDO $pdo, ?int $parcel, ?int $owner): array
{
    [$select, $from, , $params] = rowQuery('alertes', $parcel, $owner);
    $from .= ($params ? ' AND ' : ' WHERE ') . 'e.active=1';
    $order = "CASE e.criticite WHEN 'ELEVE' THEN 0 WHEN 'MOYEN' THEN 1 ELSE 2 END, e.id DESC";
    $total = (int) query($pdo, "SELECT COUNT(*)$from", $params)->fetchColumn();
    $rows = query($pdo, "SELECT $select$from ORDER BY $order LIMIT 5", $params)->fetchAll();
    return ['count'=>$total, 'rows'=>$rows];
}

function findRow(PDO $pdo, string $entity, int $id, ?int $owner = null): ?array
{
    if (!isset(entities()[$entity])) throw new InvalidArgumentException('Module inconnu.');
    $sql = $entity === 'parcelles' ? 'SELECT p.* FROM meteo_parcelles p WHERE p.id=:id' : "SELECT e.* FROM meteo_$entity e JOIN meteo_parcelles p ON p.id=e.parcelle_id WHERE e.id=:id";
    $params = ['id'=>$id];
    if ($owner !== null) { $sql .= ' AND p.owner_id=:owner'; $params['owner']=$owner; }
    return query($pdo, $sql, $params)->fetch() ?: null;
}

function forecast(PDO $pdo, int $parcel, string $date): ?array
{
    return query($pdo, 'SELECT * FROM meteo_previsions WHERE parcelle_id=:pid AND date_prev=:d', ['pid' => $parcel, 'd' => $date])->fetch() ?: null;
}

function recalculatePlans(PDO $pdo, int $parcel, string $date): void
{
    $weather = forecast($pdo, $parcel, $date);
    $plans = query($pdo, 'SELECT id, activite FROM meteo_planifications WHERE parcelle_id=:pid AND date_prev=:d', ['pid' => $parcel, 'd' => $date])->fetchAll();
    foreach ($plans as $plan) {
        $result = evaluerActiviteSelonMeteo($plan['activite'], $weather);
        query($pdo, 'UPDATE meteo_planifications SET statut=:statut, justification=:justification WHERE id=:id', $result + ['id' => $plan['id']]);
    }
}

/** Compare SQL values without treating decimal formatting (2.50 vs 2.5) as a change. */
function storedValuesMatch(string $entity, array $stored, array $expected): bool
{
    $fields = entities()[$entity]['fields'];
    foreach ($expected as $key => $value) {
        if (!array_key_exists($key, $stored) || $stored[$key] === null) return false;
        if (($fields[$key]['type'] ?? '') === 'number') {
            if (!is_numeric($stored[$key]) || abs((float)$stored[$key] - (float)$value) > 0.000001) return false;
        } elseif ((string)$stored[$key] !== (string)$value) {
            return false;
        }
    }
    return true;
}

/** @return array{id:int,changed:bool} */
function saveRow(PDO $pdo, string $entity, array $values, ?int $id, ?int $owner, int $actor): array
{
    $fields = entities()[$entity]['fields'] ?? throw new InvalidArgumentException('Module inconnu.');
    $values = array_intersect_key($values, $fields);
    $pdo->beginTransaction();
    try {
        $old = $id === null ? null : findRow($pdo, $entity, $id, $owner);
        if ($id !== null && !$old) throw new DomainException('Enregistrement introuvable.');
        if ($entity !== 'parcelles' && !findRow($pdo, 'parcelles', (int)$values['parcelle_id'], $owner)) throw new DomainException('Parcelle inaccessible.');
        if ($entity === 'parcelles' && $id === null) $values['owner_id'] = $actor;
        if ($entity === 'planifications') {
            $values += evaluerActiviteSelonMeteo($values['activite'], forecast($pdo, (int) $values['parcelle_id'], $values['date_prev']));
        }
        if ($id === null) {
            $columns = implode(', ', array_keys($values));
            $params = ':' . implode(', :', array_keys($values));
            query($pdo, "INSERT INTO meteo_$entity ($columns) VALUES ($params)", $values);
            $id = (int)$pdo->lastInsertId();
        } else {
            $sets = implode(', ', array_map(fn($k) => "$k=:$k", array_keys($values)));
            query($pdo, "UPDATE meteo_$entity SET $sets WHERE id=:id", $values + ['id' => $id]);
        }
        if ($entity === 'previsions') {
            if ($old && ((int)$old['parcelle_id'] !== (int)$values['parcelle_id'] || $old['date_prev'] !== $values['date_prev'])) {
                recalculatePlans($pdo, (int)$old['parcelle_id'], $old['date_prev']);
            }
            recalculatePlans($pdo, (int) $values['parcelle_id'], $values['date_prev']);
        }
        // Read back the actual row before committing, rather than reporting success blindly.
        $saved = findRow($pdo, $entity, $id, $owner);
        if (!$saved || !storedValuesMatch($entity, $saved, $values)) {
            throw new DomainException('Écriture non confirmée : les valeurs relues ne correspondent pas. La transaction a été annulée.');
        }
        $changed = $old === null || !storedValuesMatch($entity, $old, $values);
        if (!$pdo->commit()) throw new RuntimeException('Commit SQL non confirmé.');
        return ['id' => $id, 'changed' => $changed];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function deleteRow(PDO $pdo, string $entity, int $id, ?int $owner): void
{
    if (!isset(entities()[$entity])) throw new InvalidArgumentException('Module inconnu.');
    $pdo->beginTransaction();
    try {
        $old = findRow($pdo, $entity, $id, $owner);
        if (!$old) throw new DomainException('Enregistrement introuvable.');
        if ($entity === 'parcelles') {
            foreach (['previsions', 'donnees_climatiques', 'planifications', 'alertes'] as $child) {
                if (query($pdo, "SELECT COUNT(*) FROM meteo_$child WHERE parcelle_id=:id", ['id' => $id])->fetchColumn() > 0) {
                    throw new DomainException('Supprimez ou réaffectez les données liées avant de supprimer cette parcelle.');
                }
            }
        }
        query($pdo, "DELETE FROM meteo_$entity WHERE id=:id", ['id' => $id]);
        if ($entity === 'previsions') recalculatePlans($pdo, (int) $old['parcelle_id'], $old['date_prev']);
        if (findRow($pdo, $entity, $id, $owner) !== null) throw new RuntimeException('Suppression SQL non confirmée.');
        if (!$pdo->commit()) throw new RuntimeException('Commit SQL non confirmé.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
