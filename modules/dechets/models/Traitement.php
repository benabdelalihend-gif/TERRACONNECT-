<?php
declare(strict_types=1);

/**
 * Entité « traitement » (table traitements), jointe à `dechets` et `categories_dechets`.
 */
final class Traitement extends Model
{
    public const STATUTS = ['en_attente', 'en_cours', 'certifie', 'rejete'];

    /** Règle métier : taux de valorisation minimal pour qu'un lot soit accepté (en cours) ou certifié. */
    public const SEUIL_VALORISATION = 50;

    /** Statuts qui exigent un taux de valorisation >= SEUIL_VALORISATION. */
    public const STATUTS_EXIGEANT_SEUIL = ['en_cours', 'certifie'];

    public const STATUTS_LABELS = [
        'en_attente' => 'En attente de validation',
        'en_cours'   => 'En cours de valorisation',
        'certifie'   => 'Certifié / Validé',
        'rejete'     => 'Non conforme / Rejeté',
    ];

    /** Jointure Déchets - Traitements - Catégories. */
    private const SELECT = '
        SELECT t.*,
               d.nom_dechet, d.poids, d.quantite, d.lieu_collecte, d.statut AS dechet_statut,
               c.slug AS categorie, c.libelle AS categorie_libelle, c.facteur_co2,
               c.badge_class, c.bar_class
        FROM traitements t
        INNER JOIN dechets d ON d.id = t.dechet_id
        INNER JOIN categories_dechets c ON c.id = d.categorie_id';

    // ---------- READ ----------

    public function all(?string $statut = null, ?string $categorieSlug = null, ?int $dechetId = null): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $p = [];
        if ($statut && in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND t.statut = :statut';
            $p[':statut'] = $statut;
        }
        if ($categorieSlug) {
            $sql .= ' AND c.slug = :cat';
            $p[':cat'] = $categorieSlug;
        }
        if ($dechetId && $dechetId > 0) {
            $sql .= ' AND t.dechet_id = :did';
            $p[':did'] = $dechetId;
        }
        $sql .= ' ORDER BY t.date_traitement DESC, t.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE t.id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function findByCodeLot(string $codeLot): ?array
    {
        $st = $this->db->prepare('SELECT * FROM traitements WHERE code_lot = :code');
        $st->execute([':code' => $codeLot]);
        return $st->fetch() ?: null;
    }

    /** Statistiques globales des traitements par statut. */
    public function statsParStatut(): array
    {
        $counts = array_fill_keys(self::STATUTS, 0);
        $rows = $this->db->query('SELECT statut, COUNT(*) AS nb FROM traitements GROUP BY statut')->fetchAll();
        foreach ($rows as $r) {
            if (isset($counts[$r['statut']])) {
                $counts[$r['statut']] = (int)$r['nb'];
            }
        }
        return $counts;
    }

    /** Progression moyenne de valorisation par filière (via jointure). */
    public function statsParFiliere(): array
    {
        return $this->db->query('
            SELECT c.slug, c.libelle, c.badge_class, c.bar_class,
                   COUNT(t.id) AS nb_lots,
                   COALESCE(ROUND(AVG(t.taux_valorisation)), 0) AS taux_moyen
            FROM categories_dechets c
            LEFT JOIN dechets d ON d.categorie_id = c.id
            LEFT JOIN traitements t ON t.dechet_id = d.id AND t.statut <> \'rejete\'
            GROUP BY c.id
            ORDER BY c.id
        ')->fetchAll();
    }

    /** Génère automatiquement un code lot unique (ex: TR-206). */
    public function nextCodeLot(): string
    {
        $maxId = (int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM traitements')->fetchColumn();
        $num = 200 + $maxId + 1;
        while ($this->findByCodeLot('TR-' . $num) !== null) {
            $num++;
        }
        return 'TR-' . $num;
    }

    // ---------- CREATE / UPDATE / DELETE ----------

    public function create(array $d): int
    {
        $st = $this->db->prepare('
            INSERT INTO traitements (code_lot, dechet_id, methode_traitement, centre_traitement, date_traitement, taux_valorisation, statut, observations)
            VALUES (:code, :dechet_id, :methode, :centre, :date_tr, :taux, :statut, :obs)
        ');
        $st->execute($this->params($d));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare('
            UPDATE traitements
            SET code_lot = :code, dechet_id = :dechet_id, methode_traitement = :methode,
                centre_traitement = :centre, date_traitement = :date_tr,
                taux_valorisation = :taux, statut = :statut, observations = :obs
            WHERE id = :id
        ');
        $st->execute($this->params($d) + [':id' => $id]);
    }

    /** Règle métier : un traitement déjà certifié ne peut pas être supprimé directement. */
    public function delete(int $id): void
    {
        $tr = $this->find($id);
        if (!$tr) {
            throw new RuntimeException('Traitement introuvable.');
        }
        if ($tr['statut'] === 'certifie') {
            throw new RuntimeException('Suppression impossible : un traitement certifié est archivé pour traçabilité.');
        }
        $st = $this->db->prepare('DELETE FROM traitements WHERE id = :id');
        $st->execute([':id' => $id]);
    }

    public function changerStatut(int $id, string $statut): void
    {
        if ($statut === 'valider') {
            $statut = 'certifie';
        } elseif ($statut === 'rejeter') {
            $statut = 'rejete';
        }
        if (!in_array($statut, self::STATUTS, true)) {
            throw new InvalidArgumentException('Statut de traitement invalide.');
        }
        if (in_array($statut, self::STATUTS_EXIGEANT_SEUIL, true)) {
            $tr = $this->find($id);
            if ($tr && (float)$tr['taux_valorisation'] < self::SEUIL_VALORISATION) {
                throw new RuntimeException('Taux de valorisation inférieur à ' . self::SEUIL_VALORISATION . ' % : statut refusé.');
            }
        }
        $st = $this->db->prepare('UPDATE traitements SET statut = :s WHERE id = :id');
        $st->execute([':s' => $statut, ':id' => $id]);
    }

    /** Nombre de lots en attente éligibles à la certification (taux >= seuil). */
    public function countCertifiables(): int
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM traitements WHERE statut = 'en_attente' AND taux_valorisation >= :seuil");
        $st->execute([':seuil' => self::SEUIL_VALORISATION]);
        return (int)$st->fetchColumn();
    }

    /** Certifie en masse les lots en attente dont le taux est >= seuil et valide les déchets associés. */
    public function validerTousEnAttente(): int
    {
        $this->db->beginTransaction();
        try {
            $seuil = [':seuil' => self::SEUIL_VALORISATION];
            $up = $this->db->prepare("UPDATE dechets SET statut = 'valide' WHERE id IN (
                SELECT dechet_id FROM (SELECT dechet_id FROM traitements WHERE statut = 'en_attente' AND taux_valorisation >= :seuil) x)");
            $up->execute($seuil);
            $st = $this->db->prepare("UPDATE traitements SET statut = 'certifie' WHERE statut = 'en_attente' AND taux_valorisation >= :seuil");
            $st->execute($seuil);
            $this->db->commit();
            return $st->rowCount();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Taux de valorisation moyen des lots non rejetés (0 si aucun lot). */
    public function tauxMoyenGlobal(): float
    {
        return (float)$this->db->query("SELECT COALESCE(AVG(taux_valorisation), 0) FROM traitements WHERE statut <> 'rejete'")->fetchColumn();
    }

    // ---------- VALIDATION & RÈGLES MÉTIERS ----------

    /**
     * Validation serveur du formulaire traitement.
     * @return array{errors: string[], data: array}
     */
    public function validate(array $in, Dechet $dechetModel, ?int $ignoreId = null): array
    {
        $e = [];
        $codeLot  = strtoupper(trim((string)($in['code_lot'] ?? '')));
        $dechetId = (int)($in['dechet_id'] ?? 0);
        $methode  = trim((string)($in['methode_traitement'] ?? ''));
        $centre   = trim((string)($in['centre_traitement'] ?? ''));
        $dateTr   = trim((string)($in['date_traitement'] ?? ''));
        $tauxRaw  = str_replace(',', '.', trim((string)($in['taux_valorisation'] ?? '')));
        $statut   = trim((string)($in['statut'] ?? 'en_attente'));
        $obs      = trim((string)($in['observations'] ?? ''));

        if (!preg_match('/^[A-Z0-9-]{3,30}$/', $codeLot)) {
            $e[] = "Le code du lot est obligatoire (3 à 30 caractères : majuscules, chiffres ou tiret, ex: TR-206).";
        } else {
            $existing = $this->findByCodeLot($codeLot);
            if ($existing && (int)$existing['id'] !== (int)$ignoreId) {
                $e[] = "Ce code de lot existe déjà.";
            }
        }

        $dechet = $dechetId > 0 ? $dechetModel->find($dechetId) : null;
        if (!$dechet) {
            $e[] = "Veuillez sélectionner un déchet valide à associer au traitement.";
        }

        if ($methode === '' || mb_strlen($methode) > 150) {
            $e[] = "La méthode de traitement est obligatoire (150 caractères maximum).";
        }

        if ($centre === '' || mb_strlen($centre) > 150) {
            $e[] = "Le centre de traitement est obligatoire (150 caractères maximum).";
        }

        $dt = DateTime::createFromFormat('Y-m-d', $dateTr);
        if (!$dt || $dt->format('Y-m-d') !== $dateTr) {
            $e[] = "La date de traitement est obligatoire et doit être valide.";
        }

        if (!is_numeric($tauxRaw) || (float)$tauxRaw < 0 || (float)$tauxRaw > 100) {
            $e[] = "Le taux de valorisation doit être compris entre 0 et 100 %.";
        }

        if (!in_array($statut, self::STATUTS, true)) {
            $e[] = "Le statut sélectionné est invalide.";
        }

        // Règle métier : accepté (en cours) ou certifié => taux de valorisation >= 50 %
        if (in_array($statut, self::STATUTS_EXIGEANT_SEUIL, true) && is_numeric($tauxRaw) && (float)$tauxRaw < self::SEUIL_VALORISATION) {
            $e[] = "Un traitement dont le taux de valorisation est inférieur à " . self::SEUIL_VALORISATION
                 . " % ne peut être ni accepté (en cours) ni certifié : utilisez « En attente » ou « Rejeté ».";
        }

        if (mb_strlen($obs) > 1000) {
            $e[] = "Les observations ne doivent pas dépasser 1000 caractères.";
        }

        return [
            'errors' => $e,
            'data'   => [
                'code_lot'           => $codeLot,
                'dechet_id'          => $dechetId,
                'methode_traitement' => $methode,
                'centre_traitement'  => $centre,
                'date_traitement'    => $dateTr,
                'taux_valorisation'  => is_numeric($tauxRaw) ? round((float)$tauxRaw, 2) : 0.0,
                'statut'             => $statut,
                'observations'       => $obs !== '' ? $obs : null,
            ],
        ];
    }

    private function params(array $d): array
    {
        return [
            ':code'      => $d['code_lot'],
            ':dechet_id' => (int)$d['dechet_id'],
            ':methode'   => $d['methode_traitement'],
            ':centre'    => $d['centre_traitement'],
            ':date_tr'   => $d['date_traitement'],
            ':taux'      => round((float)$d['taux_valorisation'], 2),
            ':statut'    => $d['statut'],
            ':obs'       => ($d['observations'] ?? '') !== '' ? $d['observations'] : null,
        ];
    }
}
