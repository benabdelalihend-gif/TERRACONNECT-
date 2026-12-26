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

function listRows(PDO $pdo, string $entity, ?int $parcel = null): array
{
    if (!isset(entities()[$entity])) throw new InvalidArgumentException('Module inconnu.');
    if ($entity === 'parcelles') {
        return query($pdo, 'SELECT p.*, (SELECT COUNT(*) FROM previsions f WHERE f.parcelle_id=p.id) AS nb_previsions FROM parcelles p ORDER BY p.nom, p.id')->fetchAll();
    }
    $sql = "SELECT e.*, p.nom AS parcelle_nom, p.culture AS parcelle_culture";
    if ($entity === 'planifications') $sql .= ', f.id AS prevision_id, f.pluie AS pluie_prevue, f.vent AS vent_prevu';
    $sql .= " FROM $entity e INNER JOIN parcelles p ON p.id=e.parcelle_id";
    if ($entity === 'planifications') $sql .= ' LEFT JOIN previsions f ON f.parcelle_id=e.parcelle_id AND f.date_prev=e.date_prev';
    if ($parcel !== null) $sql .= ' WHERE e.parcelle_id=:pid';
    $order = match ($entity) {
        'previsions' => 'e.date_prev ASC, e.id ASC',
        'donnees_climatiques' => 'e.date_releve DESC, e.id DESC',
        'planifications' => 'e.date_prev DESC, e.id DESC',
        default => 'e.active DESC, e.id DESC',
    };
    return query($pdo, "$sql ORDER BY $order", $parcel === null ? [] : ['pid' => $parcel])->fetchAll();
}

function findRow(PDO $pdo, string $entity, int $id): ?array
{
    if (!isset(entities()[$entity])) throw new InvalidArgumentException('Module inconnu.');
    return query($pdo, "SELECT * FROM $entity WHERE id=:id", ['id' => $id])->fetch() ?: null;
}

function forecast(PDO $pdo, int $parcel, string $date): ?array
{
    return query($pdo, 'SELECT * FROM previsions WHERE parcelle_id=:pid AND date_prev=:d', ['pid' => $parcel, 'd' => $date])->fetch() ?: null;
}

function recalculatePlans(PDO $pdo, int $parcel, string $date): void
{
    $weather = forecast($pdo, $parcel, $date);
    $plans = query($pdo, 'SELECT id, activite FROM planifications WHERE parcelle_id=:pid AND date_prev=:d', ['pid' => $parcel, 'd' => $date])->fetchAll();
    foreach ($plans as $plan) {
        $result = evaluerActiviteSelonMeteo($plan['activite'], $weather);
        query($pdo, 'UPDATE planifications SET statut=:statut, justification=:justification WHERE id=:id', $result + ['id' => $plan['id']]);
    }
}

function saveRow(PDO $pdo, string $entity, array $values, ?int $id): void
{
    $fields = entities()[$entity]['fields'] ?? throw new InvalidArgumentException('Module inconnu.');
    $values = array_intersect_key($values, $fields);
    $pdo->beginTransaction();
    try {
        $old = $id === null ? null : findRow($pdo, $entity, $id);
        if ($id !== null && !$old) throw new DomainException('Enregistrement introuvable.');
        if ($entity === 'planifications') {
            $values += evaluerActiviteSelonMeteo($values['activite'], forecast($pdo, (int) $values['parcelle_id'], $values['date_prev']));
        }
        if ($id === null) {
            $columns = implode(', ', array_keys($values));
            $params = ':' . implode(', :', array_keys($values));
            query($pdo, "INSERT INTO $entity ($columns) VALUES ($params)", $values);
        } else {
            $sets = implode(', ', array_map(fn($k) => "$k=:$k", array_keys($values)));
            query($pdo, "UPDATE $entity SET $sets WHERE id=:id", $values + ['id' => $id]);
        }
        if ($entity === 'previsions') {
            if ($old) recalculatePlans($pdo, (int) $old['parcelle_id'], $old['date_prev']);
            recalculatePlans($pdo, (int) $values['parcelle_id'], $values['date_prev']);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function deleteRow(PDO $pdo, string $entity, int $id): void
{
    if (!isset(entities()[$entity])) throw new InvalidArgumentException('Module inconnu.');
    $pdo->beginTransaction();
    try {
        $old = findRow($pdo, $entity, $id);
        if (!$old) throw new DomainException('Enregistrement introuvable.');
        if ($entity === 'parcelles') {
            foreach (['previsions', 'donnees_climatiques', 'planifications', 'alertes'] as $child) {
                if (query($pdo, "SELECT COUNT(*) FROM $child WHERE parcelle_id=:id", ['id' => $id])->fetchColumn() > 0) {
                    throw new DomainException('Supprimez ou réaffectez les données liées avant de supprimer cette parcelle.');
                }
            }
        }
        query($pdo, "DELETE FROM $entity WHERE id=:id", ['id' => $id]);
        if ($entity === 'previsions') recalculatePlans($pdo, (int) $old['parcelle_id'], $old['date_prev']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
