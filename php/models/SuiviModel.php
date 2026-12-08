<?php
declare(strict_types=1);

/** Accès à la table `suivis` (PDO, requêtes préparées). Un suivi = un jour de traitement d'une déclaration. */
final class SuiviModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Historique d'une déclaration, du jour 1 au dernier jour. */
    public function listForDeclaration(int $declId): array
    {
        $st = $this->db->prepare('SELECT * FROM suivis WHERE declaration_id = :d ORDER BY jour');
        $st->execute(['d' => $declId]);
        return $st->fetchAll();
    }

    /** Historique de plusieurs déclarations d'un coup : [declaration_id => lignes]. */
    public function listForDeclarations(array $ids): array
    {
        $ids = array_values(array_map('intval', $ids));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare("SELECT * FROM suivis WHERE declaration_id IN ($in) ORDER BY declaration_id, jour");
        $st->execute($ids);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[(int) $r['declaration_id']][] = $r;
        }
        return $out;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM suivis WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function prochainJour(int $declId): int
    {
        $st = $this->db->prepare('SELECT COALESCE(MAX(jour), 0) + 1 FROM suivis WHERE declaration_id = :d');
        $st->execute(['d' => $declId]);
        return (int) $st->fetchColumn();
    }

    public function dateExiste(int $declId, string $date): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM suivis WHERE declaration_id = :d AND date_suivi = :t');
        $st->execute(['d' => $declId, 't' => $date]);
        return (int) $st->fetchColumn() > 0;
    }

    public function jourExiste(int $declId, int $jour): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM suivis WHERE declaration_id = :d AND jour = :j');
        $st->execute(['d' => $declId, 'j' => $jour]);
        return (int) $st->fetchColumn() > 0;
    }

    public function insert(int $declId, int $jour, string $date, string $etat, bool $traite, string $note): void
    {
        $this->db->prepare(
            'INSERT INTO suivis (declaration_id, jour, date_suivi, etat, traite, note)
             VALUES (:d, :j, :t, :e, :tr, :n)'
        )->execute(['d' => $declId, 'j' => $jour, 't' => $date, 'e' => $etat, 'tr' => $traite ? 1 : 0, 'n' => $note]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM suivis WHERE id = :id')->execute(['id' => $id]);
    }

    /** Tous les suivis avec plante, maladie et agriculteur (export CSV). */
    public function exportRows(): array
    {
        return $this->db->query(
            'SELECT s.*, d.plante, u.username, m.nom AS maladie
             FROM suivis s
             INNER JOIN declarations d ON d.id = s.declaration_id
             INNER JOIN users u ON u.id = d.user_id
             LEFT JOIN maladies m ON m.id = d.maladie_id
             ORDER BY d.id, s.jour'
        )->fetchAll();
    }

    /**
     * Back Office : une ligne par déclaration (JOIN users + maladies) avec nombre de suivis,
     * date et état du dernier suivi.
     */
    public function overview(string $q = ''): array
    {
        $sql = 'SELECT d.id, d.plante, d.plante_slug, d.statut, d.date_declaration,
                       u.username, m.nom AS maladie, m.duree_suivi_jours AS duree,
                       (SELECT COUNT(*) FROM suivis s WHERE s.declaration_id = d.id) AS nb,
                       (SELECT MAX(s.date_suivi) FROM suivis s WHERE s.declaration_id = d.id) AS dernier_date,
                       (SELECT s.etat FROM suivis s WHERE s.declaration_id = d.id ORDER BY s.jour DESC LIMIT 1) AS dernier_etat
                FROM declarations d
                INNER JOIN users u ON u.id = d.user_id
                LEFT JOIN maladies m ON m.id = d.maladie_id
                WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (d.plante LIKE :q1 OR m.nom LIKE :q2 OR u.username LIKE :q3)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $p = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $st = $this->db->prepare($sql . ' ORDER BY d.date_declaration DESC, d.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }
}
