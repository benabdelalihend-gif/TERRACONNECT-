<?php
declare(strict_types=1);

/** Entité « catégorie de déchets » (table categories_dechets). */
final class Categorie extends Model
{
    /** Liste des catégories avec le nombre de déchets rattachés (LEFT JOIN). */
    public function all(): array
    {
        return $this->db->query('
            SELECT c.*, COUNT(d.id) AS nb_dechets
            FROM categories_dechets c
            LEFT JOIN dechets d ON d.categorie_id = c.id
            GROUP BY c.id
            ORDER BY c.id
        ')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM categories_dechets WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $st = $this->db->prepare('SELECT * FROM categories_dechets WHERE slug = :slug');
        $st->execute([':slug' => $slug]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('
            INSERT INTO categories_dechets (slug, libelle, libelle_form, facteur_co2, methode, protocole)
            VALUES (:slug, :libelle, :libelle_form, :facteur, :methode, :protocole)
        ');
        $st->execute($this->params($d));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare('
            UPDATE categories_dechets
            SET slug = :slug, libelle = :libelle, libelle_form = :libelle_form,
                facteur_co2 = :facteur, methode = :methode, protocole = :protocole
            WHERE id = :id
        ');
        $st->execute($this->params($d) + [':id' => $id]);
    }

    /** Règle métier : une catégorie contenant des déchets ne peut pas être supprimée. */
    public function delete(int $id): void
    {
        if ($this->countDechets($id) > 0) {
            throw new RuntimeException('Suppression impossible : des déchets sont rattachés à cette catégorie.');
        }
        $st = $this->db->prepare('DELETE FROM categories_dechets WHERE id = :id');
        $st->execute([':id' => $id]);
    }

    public function countDechets(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM dechets WHERE categorie_id = :id');
        $st->execute([':id' => $id]);
        return (int)$st->fetchColumn();
    }

    /**
     * Validation serveur du formulaire catégorie.
     * @return array{errors: string[], data: array}
     */
    public function validate(array $in, ?int $ignoreId = null): array
    {
        $e = [];
        $libelle = trim((string)($in['libelle'] ?? ''));
        $slug    = strtolower(trim((string)($in['slug'] ?? '')));
        $co2Raw  = str_replace(',', '.', trim((string)($in['facteur_co2'] ?? '')));
        $methode = trim((string)($in['methode'] ?? ''));
        $proto   = trim((string)($in['protocole'] ?? ''));

        if ($libelle === '' || mb_strlen($libelle) > 80) {
            $e[] = "Le nom du type de déchet est obligatoire (80 caractères maximum).";
        }
        if (!preg_match('/^[a-z0-9_]{2,30}$/', $slug)) {
            $e[] = "L'identifiant doit contenir 2 à 30 caractères : lettres minuscules, chiffres ou « _ ».";
        } else {
            $other = $this->findBySlug($slug);
            if ($other && (int)$other['id'] !== (int)$ignoreId) {
                $e[] = "Cet identifiant est déjà utilisé par une autre catégorie.";
            }
        }
        if (!is_numeric($co2Raw) || (float)$co2Raw < 0 || (float)$co2Raw > 50) {
            $e[] = "Le facteur CO₂ doit être un nombre compris entre 0 et 50 kg CO₂ / kg.";
        }
        if ($methode === '' || mb_strlen($methode) > 150) {
            $e[] = "L'intitulé de la méthode de traitement est obligatoire (150 caractères maximum).";
        }

        return ['errors' => $e, 'data' => [
            'slug' => $slug, 'libelle' => $libelle,
            'libelle_form' => $libelle, 'facteur_co2' => $co2Raw,
            'methode' => $methode, 'protocole' => $proto,
        ]];
    }

    private function params(array $d): array
    {
        return [
            ':slug'         => $d['slug'],
            ':libelle'      => $d['libelle'],
            ':libelle_form' => $d['libelle_form'] ?? $d['libelle'],
            ':facteur'      => round((float)$d['facteur_co2'], 2),
            ':methode'      => $d['methode'],
            ':protocole'    => ($d['protocole'] ?? '') !== '' ? $d['protocole'] : null,
        ];
    }
}
