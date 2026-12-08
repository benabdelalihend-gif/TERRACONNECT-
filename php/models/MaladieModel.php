<?php
declare(strict_types=1);

/** Accès à la table `maladies` (PDO uniquement, requêtes préparées). */
final class MaladieModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Liste + nombre de déclarations liées (JOIN) — utilisé par le Back Office. */
    public function all(string $q = '', string $plante = ''): array
    {
        $sql = 'SELECT m.*, COUNT(d.id) AS nb_declarations
                FROM maladies m LEFT JOIN declarations d ON d.maladie_id = m.id WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (m.nom LIKE :q1 OR m.traitement LIKE :q2)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $p['q1'] = $like;
            $p['q2'] = $like;
        }
        if ($plante !== '') {
            $sql .= ' AND m.plante_slug = :pl';
            $p['pl'] = $plante;
        }
        $sql .= ' GROUP BY m.id ORDER BY m.plante_slug, m.nom';
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM maladies WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $st = $this->db->prepare('SELECT * FROM maladies WHERE slug = :s');
        $st->execute(['s' => $slug]);
        return $st->fetch() ?: null;
    }

    public function slugExists(string $slug, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM maladies WHERE slug = :s AND id <> :id');
        $st->execute(['s' => $slug, 'id' => $exceptId]);
        return (int) $st->fetchColumn() > 0;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO maladies (slug, plante_slug, nom, type, description, symptomes, image, traitement, dose, frequence, duree_suivi_jours, conseil, etapes)
             VALUES (:slug, :plante_slug, :nom, :type, :description, :symptomes, :image, :traitement, :dose, :frequence, :duree, :conseil, :etapes)'
        );
        $st->execute($this->params($d));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE maladies SET slug=:slug, plante_slug=:plante_slug, nom=:nom, type=:type, description=:description,
             symptomes=:symptomes, image=:image, traitement=:traitement, dose=:dose, frequence=:frequence,
             duree_suivi_jours=:duree, conseil=:conseil, etapes=:etapes WHERE id=:id'
        );
        $st->execute($this->params($d) + ['id' => $id]);
    }

    public function countDeclarations(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM declarations WHERE maladie_id = :id');
        $st->execute(['id' => $id]);
        return (int) $st->fetchColumn();
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM maladies WHERE id = :id')->execute(['id' => $id]);
    }

    /** A2 : maladies probables pour une plante, d'après les symptômes cochés. */
    public function suggerer(string $planteSlug, array $symptomes, int $limite = 3): array
    {
        if (!$symptomes) {
            return [];
        }
        $st = $this->db->prepare('SELECT id, slug, nom, type, symptomes FROM maladies WHERE plante_slug = :p');
        $st->execute(['p' => $planteSlug]);
        $res = [];
        foreach ($st->fetchAll() as $m) {
            $tags = $m['symptomes'] === '' ? [] : explode(',', $m['symptomes']);
            $score = count(array_intersect($tags, $symptomes));
            if (in_array('insectes', $symptomes, true) && $m['type'] === 'Parasite') {
                $score++;
            }
            if ($score > 0) {
                $m['score'] = $score;
                $res[] = $m;
            }
        }
        usort($res, fn($a, $b) => $b['score'] <=> $a['score'] ?: strcmp($a['nom'], $b['nom']));
        return array_slice($res, 0, $limite);
    }

    private function params(array $d): array
    {
        return [
            'slug' => $d['slug'], 'plante_slug' => $d['plante_slug'], 'nom' => $d['nom'], 'type' => $d['type'],
            'description' => $d['description'], 'symptomes' => $d['symptomes'],
            'image' => $d['image'] !== '' ? $d['image'] : null,
            'traitement' => $d['traitement'], 'dose' => $d['dose'], 'frequence' => $d['frequence'],
            'duree' => $d['duree_suivi_jours'], 'conseil' => $d['conseil'],
            'etapes' => $d['etapes'] !== '' ? $d['etapes'] : null,
        ];
    }
}
