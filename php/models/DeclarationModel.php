<?php
declare(strict_types=1);

/** Accès à la table `declarations` (PDO). Jointures avec `maladies` et `users`. */
final class DeclarationModel
{
    /** Colonnes lues : la déclaration + la maladie jointe (alias gardés pour les vues). */
    private const SELECT = 'SELECT d.*, m.nom AS maladie, m.slug AS maladie_slug, m.type AS maladie_type,
                                   m.traitement AS maladie_traitement, m.duree_suivi_jours AS maladie_duree,
                                   m.dose AS maladie_dose, m.frequence AS maladie_frequence
                            FROM declarations d
                            LEFT JOIN maladies m ON m.id = d.maladie_id';

    public function __construct(private PDO $db)
    {
    }

    /** Déclarations d'UN utilisateur (JOIN maladies). */
    public function listForUser(int $userId, string $q = ''): array
    {
        $sql = self::SELECT . ' WHERE d.user_id = :uid';
        $p = ['uid' => $userId];
        if ($q !== '') {
            $sql .= ' AND (d.plante LIKE :q1 OR m.nom LIKE :q2)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $p['q1'] = $like;
            $p['q2'] = $like;
        }
        $st = $this->db->prepare($sql . ' ORDER BY d.date_declaration DESC, d.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Back Office : toutes les déclarations (JOIN users + maladies). */
    public function listAll(string $statut = '', string $q = ''): array
    {
        $sql = 'SELECT d.*, u.username, u.email, m.nom AS maladie, m.slug AS maladie_slug, m.type AS maladie_type,
                       m.traitement AS maladie_traitement
                FROM declarations d
                INNER JOIN users u ON u.id = d.user_id
                LEFT JOIN maladies m ON m.id = d.maladie_id WHERE 1=1';
        $p = [];
        if ($statut !== '') {
            $sql .= ' AND d.statut = :st';
            $p['st'] = $statut;
        }
        if ($q !== '') {
            $sql .= ' AND (d.plante LIKE :q1 OR m.nom LIKE :q2 OR u.username LIKE :q3)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $p['q1'] = $like;
            $p['q2'] = $like;
            $p['q3'] = $like;
        }
        $st = $this->db->prepare($sql . ' ORDER BY d.created_at DESC, d.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Une déclaration ; si $userId est donné, elle doit lui appartenir (règle R6). */
    public function find(int $id, ?int $userId = null): ?array
    {
        $sql = self::SELECT . ' WHERE d.id = :id';
        $p = ['id' => $id];
        if ($userId !== null) {
            $sql .= ' AND d.user_id = :uid';
            $p['uid'] = $userId;
        }
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetch() ?: null;
    }

    public function insert(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO declarations
             (user_id, plante, plante_slug, plantation, date_declaration, jours, lieu, exposition, arrosage, meteo,
              parties, symptomes, voisines, isolee, traitee, gravite, details, photo)
             VALUES
             (:user_id, :plante, :plante_slug, :plantation, :date_declaration, :jours, :lieu, :exposition, :arrosage, :meteo,
              :parties, :symptomes, :voisines, :isolee, :traitee, :gravite, :details, :photo)'
        );
        $st->execute($this->fields($d) + ['user_id' => $d['user_id'], 'photo' => $d['photo']]);
        return (int) $this->db->lastInsertId();
    }

    /** Met à jour les champs saisis (la photo n'est changée que si une nouvelle est fournie). */
    public function update(int $id, int $userId, array $d, bool $resetMaladie): void
    {
        $sql = 'UPDATE declarations SET plante=:plante, plante_slug=:plante_slug, plantation=:plantation,
                date_declaration=:date_declaration, jours=:jours, lieu=:lieu, exposition=:exposition, arrosage=:arrosage,
                meteo=:meteo, parties=:parties, symptomes=:symptomes, voisines=:voisines, isolee=:isolee,
                traitee=:traitee, gravite=:gravite, details=:details';
        $p = $this->fields($d) + ['id' => $id, 'uid' => $userId];
        if (!empty($d['photo'])) {
            $sql .= ', photo=:photo';
            $p['photo'] = $d['photo'];
        }
        if ($resetMaladie) {                 // R7 : la plante a changé => l'ancienne maladie n'est plus valable
            $sql .= ", maladie_id = NULL, statut = 'a_traiter'";
        }
        $this->db->prepare($sql . ' WHERE id = :id AND user_id = :uid')->execute($p);
    }

    public function setMaladie(int $id, int $userId, int $maladieId): void
    {
        $this->db->prepare('UPDATE declarations SET maladie_id = :m WHERE id = :id AND user_id = :uid')
                 ->execute(['m' => $maladieId, 'id' => $id, 'uid' => $userId]);
    }

    /** Autre maladie choisie : le suivi recommence comme pour une nouvelle déclaration (suivis effacés, statut « À traiter »). */
    public function changerMaladie(int $id, int $userId, int $maladieId): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE declarations SET maladie_id = :m, statut = 'a_traiter' WHERE id = :id AND user_id = :uid")
                     ->execute(['m' => $maladieId, 'id' => $id, 'uid' => $userId]);
            $this->db->prepare('DELETE FROM suivis WHERE declaration_id = :id')->execute(['id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function setStatut(int $id, string $statut): void
    {
        $this->db->prepare('UPDATE declarations SET statut = :s WHERE id = :id')->execute(['s' => $statut, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM declarations WHERE id = :id')->execute(['id' => $id]);
    }

    /** R5 : nombre de déclarations actives (non guéries). */
    public function countActives(int $userId): int
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM declarations WHERE user_id = :u AND statut <> 'guerie'");
        $st->execute(['u' => $userId]);
        return (int) $st->fetchColumn();
    }

    /** R4 : même utilisateur, même plante, même jour, déclaration pas encore guérie. */
    public function doublonExiste(int $userId, string $plante, string $date, int $exceptId = 0): bool
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM declarations
             WHERE user_id = :u AND plante = :p AND date_declaration = :d AND statut <> 'guerie' AND id <> :id"
        );
        $st->execute(['u' => $userId, 'p' => $plante, 'd' => $date, 'id' => $exceptId]);
        return (int) $st->fetchColumn() > 0;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM declarations')->fetchColumn();
    }

    // ---------- A4 : statistiques du Back Office (GROUP BY + JOIN) ----------

    /** @return array<string,int> statut => nombre */
    public function statsParStatut(): array
    {
        $out = ['a_traiter' => 0, 'en_traitement' => 0, 'guerie' => 0];
        foreach ($this->db->query('SELECT statut, COUNT(*) AS nb FROM declarations GROUP BY statut') as $r) {
            $out[$r['statut']] = (int) $r['nb'];
        }
        return $out;
    }

    public function topMaladies(int $limite = 5): array
    {
        return $this->db->query(
            'SELECT m.nom, m.type, m.traitement, COUNT(*) AS nb, SUM(d.statut = \'guerie\') AS gueries
             FROM declarations d INNER JOIN maladies m ON m.id = d.maladie_id
             GROUP BY m.id, m.nom, m.type, m.traitement ORDER BY nb DESC, m.nom LIMIT ' . (int) $limite
        )->fetchAll();
    }

    /** A3 : maladies déclarées au moins SEUIL_FOYER fois ces 30 derniers jours. */
    public function alertesFoyer(): array
    {
        $st = $this->db->prepare(
            'SELECT m.nom, COUNT(*) AS nb, COUNT(DISTINCT d.user_id) AS nb_users
             FROM declarations d INNER JOIN maladies m ON m.id = d.maladie_id
             WHERE d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY m.id, m.nom HAVING COUNT(*) >= :seuil ORDER BY nb DESC'
        );
        $st->execute(['seuil' => ReglesMetier::SEUIL_FOYER]);
        return $st->fetchAll();
    }

    private function fields(array $d): array
    {
        return [
            'plante' => $d['plante'], 'plante_slug' => $d['plante_slug'], 'plantation' => $d['plantation'],
            'date_declaration' => $d['date_declaration'], 'jours' => $d['jours'], 'lieu' => $d['lieu'],
            'exposition' => $d['exposition'], 'arrosage' => $d['arrosage'], 'meteo' => $d['meteo'],
            'parties' => $d['parties'], 'symptomes' => $d['symptomes'], 'voisines' => $d['voisines'],
            'isolee' => $d['isolee'], 'traitee' => $d['traitee'], 'gravite' => $d['gravite'], 'details' => $d['details'],
        ];
    }
}
