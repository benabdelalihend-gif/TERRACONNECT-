<?php
declare(strict_types=1);

/** Entité « déchet » (table dechets), jointe à categories_dechets et traitements. */
final class Dechet extends Model
{
    /** Règle métier : au-delà de ce poids (kg) la déclaration passe en « collecte lourde ». */
    public const SEUIL_LOURD_KG = 6;
    public const POIDS_MAX_KG   = 1000;
    public const STATUTS        = ['en_attente', 'valide'];

    /** Colonnes communes de la jointure : catégorie + synthèse des traitements associés. */
    private const SELECT = '
        SELECT d.*,
               c.slug AS categorie, c.libelle AS categorie_libelle, c.facteur_co2, c.methode AS categorie_methode,
               COUNT(t.id) AS nb_traitements,
               MAX(t.code_lot) AS dernier_lot,
               MAX(t.statut) AS dernier_traitement_statut
        FROM dechets d
        INNER JOIN categories_dechets c ON c.id = d.categorie_id
        LEFT JOIN traitements t ON t.dechet_id = d.id';

    private const GROUP_BY = ' GROUP BY d.id';

    public function __construct(?PDO $db = null)
    {
        parent::__construct($db);
        $this->assurerColonneUtilisateur();
    }

    /**
     * Migration automatique : chaque déchet appartient à un compte (dechets.user_id).
     * Les anciens déchets (sans propriétaire) ne sont visibles que par l'administrateur.
     */
    private function assurerColonneUtilisateur(): void
    {
        $st = $this->db->query("
            SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dechets' AND COLUMN_NAME = 'user_id'
        ");
        if ((int)$st->fetchColumn() === 0) {
            $this->db->exec('ALTER TABLE dechets ADD COLUMN user_id INT UNSIGNED NULL AFTER id, ADD INDEX idx_dechets_user (user_id)');
        }
    }

    // ---------- READ ----------

    /**
     * @param int|null $userId null = tous les déchets (administration) ;
     *                         entier = uniquement ceux de ce compte (0 = personne : liste vide).
     */
    public function all(?string $categorieSlug = null, ?string $statut = null, ?int $userId = null): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $p = [];
        if ($userId !== null) { $sql .= ' AND d.user_id = :uid'; $p[':uid'] = $userId; }
        if ($categorieSlug) { $sql .= ' AND c.slug = :cat';  $p[':cat'] = $categorieSlug; }
        if ($statut && in_array($statut, self::STATUTS, true)) { $sql .= ' AND d.statut = :st'; $p[':st'] = $statut; }
        $sql .= self::GROUP_BY . ' ORDER BY d.date_declaration DESC, d.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function find(int $id, ?int $userId = null): ?array
    {
        $sql = self::SELECT . ' WHERE d.id = :id';
        $p = [':id' => $id];
        if ($userId !== null) { $sql .= ' AND d.user_id = :uid'; $p[':uid'] = $userId; }
        $st = $this->db->prepare($sql . self::GROUP_BY);
        $st->execute($p);
        return $st->fetch() ?: null;
    }

    /** Poids, nombre de déclarations et CO₂ évité par catégorie (jointure + agrégats). */
    public function statsParCategorie(?int $userId = null): array
    {
        $st = $this->db->prepare('
            SELECT c.slug, c.libelle, c.facteur_co2,
                   COUNT(d.id) AS nb,
                   COALESCE(SUM(d.poids), 0) AS kg,
                   COALESCE(SUM(d.poids * c.facteur_co2), 0) AS co2
            FROM categories_dechets c
            LEFT JOIN dechets d ON d.categorie_id = c.id' . ($userId !== null ? ' AND d.user_id = :uid' : '') . '
            GROUP BY c.id
            ORDER BY c.id
        ');
        $st->execute($userId !== null ? [':uid' => $userId] : []);
        return $st->fetchAll();
    }

    /** Indicateurs globaux (indépendants des filtres) pour la vue d'ensemble. */
    public function statsGlobales(): array
    {
        $r = $this->db->query("
            SELECT COUNT(*) AS nb,
                   COALESCE(SUM(d.poids), 0) AS kg,
                   COALESCE(SUM(CASE WHEN d.statut = 'valide' THEN 1 ELSE 0 END), 0) AS nb_valides,
                   COALESCE(SUM(CASE WHEN d.statut = 'valide' THEN d.poids ELSE 0 END), 0) AS kg_valides,
                   COALESCE(SUM(CASE WHEN d.poids > " . self::SEUIL_LOURD_KG . " THEN 1 ELSE 0 END), 0) AS nb_lourds,
                   COALESCE(SUM(d.poids * c.facteur_co2), 0) AS co2
            FROM dechets d INNER JOIN categories_dechets c ON c.id = d.categorie_id
        ")->fetch();
        return [
            'nb' => (int)$r['nb'], 'kg' => (float)$r['kg'],
            'nb_valides' => (int)$r['nb_valides'], 'kg_valides' => (float)$r['kg_valides'],
            'nb_lourds' => (int)$r['nb_lourds'], 'co2' => (float)$r['co2'],
        ];
    }

    /** Déclarations et poids par jour sur les $jours derniers jours (jours vides inclus). */
    public function evolutionParJour(int $jours = 14): array
    {
        $jours = max(1, min(90, $jours));
        $st = $this->db->prepare('
            SELECT DATE(date_declaration) AS jour, COUNT(*) AS nb, COALESCE(SUM(poids), 0) AS kg
            FROM dechets
            WHERE date_declaration >= :debut
            GROUP BY DATE(date_declaration)
        ');
        $st->execute([':debut' => date('Y-m-d 00:00:00', strtotime('-' . ($jours - 1) . ' days'))]);
        $byDay = [];
        foreach ($st->fetchAll() as $r) {
            $byDay[$r['jour']] = ['nb' => (int)$r['nb'], 'kg' => (float)$r['kg']];
        }
        $out = [];
        for ($i = $jours - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime('-' . $i . ' days'));
            $out[] = ['jour' => $d] + ($byDay[$d] ?? ['nb' => 0, 'kg' => 0.0]);
        }
        return $out;
    }

    /** Classement des gouvernorats par poids déclaré. */
    public function topGouvernorats(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->query("
            SELECT gouvernorat, COUNT(*) AS nb, COALESCE(SUM(poids), 0) AS kg
            FROM dechets
            WHERE gouvernorat <> ''
            GROUP BY gouvernorat
            ORDER BY kg DESC, nb DESC
            LIMIT " . $limit . "
        ")->fetchAll();
    }

    public function exportRows(): array
    {
        return $this->db->query(self::SELECT . self::GROUP_BY . ' ORDER BY d.id DESC')->fetchAll();
    }

    // ---------- CREATE / UPDATE / DELETE ----------

    public function create(array $d, int $categorieId, ?int $userId = null): int
    {
        $st = $this->db->prepare('
            INSERT INTO dechets (user_id, nom_dechet, categorie_id, poids, quantite, lieu_collecte, gouvernorat, latitude, longitude, notes, statut)
            VALUES (:uid, :nom, :cat, :poids, :qte, :lieu, :gouv, :lat, :lng, :notes, :statut)
        ');
        $st->execute([
            ':uid'    => $userId,
            ':nom'    => $d['nom_dechet'],
            ':cat'    => $categorieId,
            ':poids'  => $d['poids'],
            ':qte'    => $d['quantite'],
            ':lieu'   => $d['lieu_collecte'],
            ':gouv'   => $d['gouvernorat'],
            ':lat'    => $d['latitude'],
            ':lng'    => $d['longitude'],
            ':notes'  => $d['notes'],
            ':statut' => 'en_attente',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d, int $categorieId): void
    {
        $st = $this->db->prepare('
            UPDATE dechets
            SET nom_dechet = :nom, categorie_id = :cat, poids = :poids, quantite = :qte,
                lieu_collecte = :lieu, notes = :notes
            WHERE id = :id
        ');
        $st->execute([
            ':nom' => $d['nom_dechet'], ':cat' => $categorieId, ':poids' => $d['poids'],
            ':qte' => $d['quantite'], ':lieu' => $d['lieu_collecte'], ':notes' => $d['notes'], ':id' => $id,
        ]);
    }

    /** Règle métier : un déchet associé à un traitement de valorisation ne peut pas être supprimé. */
    public function delete(int $id): void
    {
        if ($this->countTraitements($id) > 0) {
            throw new RuntimeException('Suppression impossible : ce déchet est rattaché à au moins un lot de traitement.');
        }
        $st = $this->db->prepare('DELETE FROM dechets WHERE id = :id');
        $st->execute([':id' => $id]);
    }

    public function countTraitements(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM traitements WHERE dechet_id = :id');
        $st->execute([':id' => $id]);
        return (int)$st->fetchColumn();
    }

    public function changerStatut(int $id, string $statut): void
    {
        if (!in_array($statut, self::STATUTS, true)) {
            throw new InvalidArgumentException('Statut invalide.');
        }
        $st = $this->db->prepare('UPDATE dechets SET statut = :s WHERE id = :id');
        $st->execute([':s' => $statut, ':id' => $id]);
    }

    // ---------- RÈGLES MÉTIERS ----------

    public static function estLourd(float $poids): bool
    {
        return $poids > self::SEUIL_LOURD_KG;
    }

    /** Un déchet validé par l'administration ne peut plus être modifié/supprimé côté Front Office. */
    public static function modifiableParUtilisateur(array $dechet): bool
    {
        return $dechet['statut'] === 'en_attente' && (int)($dechet['nb_traitements'] ?? 0) === 0;
    }

    /** Anti-doublon : même nom, même catégorie et même lieu déclarés dans les 10 dernières minutes. */
    public function estDoublon(string $nom, int $categorieId, string $lieu, ?int $ignoreId = null, ?int $userId = null): bool
    {
        $st = $this->db->prepare('
            SELECT COUNT(*) FROM dechets
            WHERE nom_dechet = :nom AND categorie_id = :cat AND lieu_collecte = :lieu
              AND date_declaration >= (NOW() - INTERVAL 10 MINUTE)
              AND id <> :id' . ($userId !== null ? ' AND user_id = :uid' : '') . '
        ');
        $p = [':nom' => $nom, ':cat' => $categorieId, ':lieu' => $lieu, ':id' => (int)$ignoreId];
        if ($userId !== null) { $p[':uid'] = $userId; }
        $st->execute($p);
        return (int)$st->fetchColumn() > 0;
    }

    /**
     * Validation serveur commune (création et modification).
     * @return array{errors: string[], data: array}
     */
    public function validate(array $in): array
    {
        $e = [];
        $nom    = trim((string)($in['nom_dechet'] ?? ''));
        $poidsR = str_replace(',', '.', trim((string)($in['poids'] ?? '')));
        $qteR   = trim((string)($in['quantite'] ?? ''));
        $lieu   = trim((string)($in['lieu_collecte'] ?? ''));
        $gouv   = trim((string)($in['gouvernorat'] ?? ''));
        $notes  = trim((string)($in['notes'] ?? ''));
        $latR   = trim((string)($in['latitude'] ?? ''));
        $lngR   = trim((string)($in['longitude'] ?? ''));

        if ($nom === '' || mb_strlen($nom) > 150) {
            $e[] = "Le nom du déchet est obligatoire (150 caractères maximum).";
        }
        if (!is_numeric($poidsR) || (float)$poidsR <= 0) {
            $e[] = "Le poids estimé doit être supérieur à 0 kg.";
        } elseif ((float)$poidsR > self::POIDS_MAX_KG) {
            $e[] = "Le poids ne peut pas dépasser " . self::POIDS_MAX_KG . " kg par déclaration.";
        }
        if (!ctype_digit($qteR) || (int)$qteR < 1 || (int)$qteR > 10000) {
            $e[] = "La quantité doit être un entier compris entre 1 et 10 000.";
        }
        if ($lieu === '' || mb_strlen($lieu) > 200) {
            $e[] = "Le lieu de collecte est obligatoire (200 caractères maximum).";
        }
        if (mb_strlen($notes) > 1000) {
            $e[] = "Les remarques ne doivent pas dépasser 1000 caractères.";
        }
        $lat = ($latR !== '' && is_numeric($latR)) ? (float)$latR : null;
        $lng = ($lngR !== '' && is_numeric($lngR)) ? (float)$lngR : null;
        if (($lat !== null && ($lat < -90 || $lat > 90)) || ($lng !== null && ($lng < -180 || $lng > 180))) {
            $e[] = "Coordonnées GPS invalides.";
        }

        return ['errors' => $e, 'data' => [
            'nom_dechet' => $nom,
            'poids' => is_numeric($poidsR) ? round((float)$poidsR, 2) : 0.0,
            'quantite' => ctype_digit($qteR) ? (int)$qteR : 0,
            'lieu_collecte' => $lieu,
            'gouvernorat' => $gouv,
            'notes' => $notes !== '' ? $notes : null,
            'latitude' => $lat,
            'longitude' => $lng,
        ]];
    }
}
