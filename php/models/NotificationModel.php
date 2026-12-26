<?php
declare(strict_types=1);

/**
 * Notifications de la cloche. Elles sont CALCULÉES à partir des données existantes
 * (suivis, déclarations, alertes météo, plantations) ; seule la liste des notifications
 * déjà lues est stockée (table notif_lues).
 * Chaque source est isolée : si un module n'est pas installé (table absente), il est ignoré.
 */
require_once __DIR__ . '/SettingsModel.php';

final class NotificationModel
{
    /** Expéditeur des e-mails de notification (canal « Par e-mail »). */
    private const EXPEDITEUR = 'TerraConnect <noreply@terraconnect.local>';
    private const JOURS_GUERISON = 7;    // une plante guérie est signalée pendant N jours
    private SettingsModel $settings;

    private const JOURS_RETARD = 2;      // sans suivi depuis N jours => traitement en retard
    private const JOURS_RECOLTE = 7;     // récolte prévue dans N jours
    private const MAX = 15;

    private const TYPES_METEO = [
        'GEL' => 'gel', 'CANICULE' => 'canicule', 'FORTE_PLUIE' => 'forte pluie',
        'VENT_FORT' => 'vent fort', 'STRESS_HYDRIQUE' => 'stress hydrique',
    ];

    public function __construct(private PDO $db)
    {
        $this->settings = new SettingsModel($db);
        $this->ensureSchema();
    }

    /** Préférences de notification de l'utilisateur (page Paramètres > Notifications). */
    public function reglages(int $userId): array
    {
        return $this->settings->get($userId);
    }

    private function ensureSchema(): void
    {
        if (!empty($_SESSION['notif_schema_ok'])) {
            return;
        }
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS notif_lues (
                user_id INT UNSIGNED NOT NULL,
                cle VARCHAR(80) NOT NULL,
                lu_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, cle),
                CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
        $_SESSION['notif_schema_ok'] = true;
    }

    /**
     * @return array<int, array{cle:string,icone:string,niveau:string,texte:string,lien:string,date:string,lu:bool}>
     */
    public function liste(int $userId): array
    {
        $r = $this->reglages($userId);
        $items = array_merge(
            $this->source(fn() => $this->aggraves($userId)),
            // « Rappel quotidien du suivi » : rappel du jour (à l'heure choisie) + traitements en retard
            $r['notif_rappel'] ? $this->source(fn() => $this->rappel($userId, $r['rappel_heure'])) : [],
            $r['notif_rappel'] ? $this->source(fn() => $this->retards($userId)) : [],
            // « Plante guérie »
            $r['notif_guerison'] ? $this->source(fn() => $this->gueries($userId)) : [],
            // « Messages de l'administrateur »
            $r['notif_admin'] ? $this->source(fn() => $this->messagesAdmin($userId)) : [],
            $this->source(fn() => $this->meteo($userId)),
            $this->source(fn() => $this->recoltes($userId))
        );

        $lues = $this->cles($userId);
        foreach ($items as &$it) {
            $it['lu'] = isset($lues[$it['cle']]);
        }
        unset($it);

        // non lues d'abord, puis par date décroissante
        usort($items, fn(array $a, array $b): int => ($a['lu'] <=> $b['lu']) ?: strcmp($b['date'], $a['date']));

        return array_slice($items, 0, self::MAX);
    }

    public function nonLues(array $items): int
    {
        return count(array_filter($items, fn(array $i): bool => !$i['lu']));
    }

    /** Marque comme lue une notification (si elle existe vraiment) ou toutes. */
    public function marquerLues(int $userId, ?string $cle = null): void
    {
        $st = $this->db->prepare('INSERT IGNORE INTO notif_lues (user_id, cle) VALUES (?, ?)');
        foreach ($this->liste($userId) as $it) {
            if ($cle === null || $cle === $it['cle']) {
                $st->execute([$userId, $it['cle']]);
            }
        }
    }

    /**
     * Canal « Par e-mail » : envoie UN e-mail regroupant les notifications non lues pas encore envoyées.
     * Appelé à chaque rafraîchissement de la cloche (toutes les 60 s tant qu'une page est ouverte).
     * Chaque notification n'est envoyée qu'une fois (table notif_emails). Si mail() échoue
     * (serveur de messagerie non configuré), nouvel essai au plus toutes les 30 minutes.
     * @param array $items résultat de liste()
     */
    public function envoyerEmails(int $userId, string $email, string $nom, array $items): void
    {
        try {
            if ($this->reglages($userId)['canal'] !== 'email' || $email === '') {
                return;
            }
            if (!empty($_SESSION['notif_mail_echec']) && time() - (int) $_SESSION['notif_mail_echec'] < 1800) {
                return;
            }
            $st = $this->db->prepare('SELECT cle FROM notif_emails WHERE user_id = ?');
            $st->execute([$userId]);
            $deja = array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN), true);
            $nouvelles = array_values(array_filter($items, fn(array $i): bool => !$i['lu'] && !isset($deja[$i['cle']])));
            if (!$nouvelles) {
                return;
            }
            $lignes = array_map(fn(array $i): string => '- ' . $i['texte'], $nouvelles);
            $base = (!empty($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : '')
                  . rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')))), '/');
            $corps = "Bonjour " . $nom . ",\r\n\r\n" . implode("\r\n", $lignes)
                   . "\r\n\r\nOuvrir TerraConnect : " . $base . "/php/index.php?action=login\r\n"
                   . "\r\n(Vous recevez ce message car le canal « Par e-mail » est choisi dans Paramètres > Notifications.)";
            $sujet = count($nouvelles) === 1 ? 'TerraConnect : 1 nouvelle notification' : 'TerraConnect : ' . count($nouvelles) . ' nouvelles notifications';
            $entetes = "From: " . self::EXPEDITEUR . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
            $ok = @mail($email, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $corps, $entetes);
            if (!$ok) {
                $_SESSION['notif_mail_echec'] = time();
                return;
            }
            unset($_SESSION['notif_mail_echec']);
            $ins = $this->db->prepare('INSERT IGNORE INTO notif_emails (user_id, cle) VALUES (?, ?)');
            foreach ($nouvelles as $i) {
                $ins->execute([$userId, $i['cle']]);
            }
        } catch (Throwable $e) {
            // jamais bloquant pour la cloche
        }
    }

    // ------------------------------------------------------------------ sources

    private function source(callable $fn): array
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            return [];                                   // table absente / module non installé
        }
    }

    private function cles(int $userId): array
    {
        $st = $this->db->prepare('SELECT cle FROM notif_lues WHERE user_id = ?');
        $st->execute([$userId]);
        return array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN), true);
    }

    /** Rappel quotidien : plantes en traitement sans suivi aujourd'hui, une fois l'heure choisie atteinte. */
    private function rappel(int $userId, string $heure): array
    {
        if (date('H:i') < $heure) {
            return [];
        }
        $aujourdhui = date('Y-m-d');
        $st = $this->db->prepare(
            "SELECT d.plante FROM declarations d
             WHERE d.user_id = :u AND d.statut <> 'guerie' AND d.maladie_id IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM suivis s WHERE s.declaration_id = d.id AND s.date_suivi = :j)
             ORDER BY d.id"
        );
        $st->execute(['u' => $userId, 'j' => $aujourdhui]);
        $plantes = array_values(array_unique($st->fetchAll(PDO::FETCH_COLUMN)));
        if (!$plantes) {
            return [];
        }
        $liste = implode(', ', array_slice($plantes, 0, 3)) . (count($plantes) > 3 ? '…' : '');
        return [[
            'cle' => 'rappel:' . $aujourdhui,
            'icone' => 'fa-calendar-check',
            'niveau' => 'warn',
            'texte' => 'Pense à faire le suivi de tes plantes aujourd\'hui (' . $liste . ').',
            'lien' => 'index.php?action=suivi',
            'date' => $aujourdhui . ' ' . $heure . ':00',
        ]];
    }

    /** Plantes passées à « guérie » ces derniers jours. */
    private function gueries(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT d.id, d.plante, COALESCE(MAX(s.date_suivi), d.date_declaration) AS quand
             FROM declarations d LEFT JOIN suivis s ON s.declaration_id = d.id
             WHERE d.user_id = :u AND d.statut = 'guerie'
             GROUP BY d.id, d.plante, d.date_declaration
             HAVING quand >= :depuis"
        );
        $st->execute(['u' => $userId, 'depuis' => date('Y-m-d', strtotime('-' . self::JOURS_GUERISON . ' days'))]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $r[] = [
                'cle' => 'guerie:' . $row['id'],
                'icone' => 'fa-heart-circle-check',
                'niveau' => 'ok',
                'texte' => 'Bonne nouvelle : ' . $row['plante'] . ' est guérie.',
                'lien' => 'index.php?action=suivi&id=' . (int) $row['id'],
                'date' => (string) $row['quand'],
            ];
        }
        return $r;
    }

    /** Messages non lus envoyés par l'administration. */
    private function messagesAdmin(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT id, COALESCE(parent_id, id) AS racine, sujet, created_at
             FROM messages WHERE user_id = :u AND de_admin = 1 AND lu_user = 0
             ORDER BY created_at DESC, id DESC LIMIT 5"
        );
        $st->execute(['u' => $userId]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $r[] = [
                'cle' => 'admin_msg:' . $row['id'],
                'icone' => 'fa-envelope',
                'niveau' => 'ok',
                'texte' => 'Message de l\'administration : « ' . $row['sujet'] . ' ».',
                'lien' => 'index.php?action=messages&id=' . (int) $row['racine'],
                'date' => (string) $row['created_at'],
            ];
        }
        return $r;
    }

    /** Plante dont le dernier suivi indique « aggravé ». */
    private function aggraves(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT d.id AS decl, d.plante, s.id AS suivi, s.date_suivi
             FROM declarations d
             INNER JOIN suivis s ON s.id = (
                 SELECT s2.id FROM suivis s2 WHERE s2.declaration_id = d.id
                 ORDER BY s2.jour DESC, s2.id DESC LIMIT 1)
             WHERE d.user_id = :u AND d.statut <> 'guerie' AND s.etat = 'aggrave'"
        );
        $st->execute(['u' => $userId]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $r[] = [
                'cle' => 'aggrave:' . $row['suivi'],
                'icone' => 'fa-arrow-trend-down',
                'niveau' => 'danger',
                'texte' => $row['plante'] . ' : l\'état s\'est aggravé au dernier suivi.',
                'lien' => 'index.php?action=suivi&id=' . (int) $row['decl'],
                'date' => (string) $row['date_suivi'],
            ];
        }
        return $r;
    }

    /** Déclaration non guérie sans suivi depuis plus de N jours. */
    private function retards(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT d.id AS decl, d.plante,
                    COALESCE(MAX(s.date_suivi), d.date_declaration) AS dernier,
                    DATEDIFF(CURDATE(), COALESCE(MAX(s.date_suivi), d.date_declaration)) AS jours
             FROM declarations d
             LEFT JOIN suivis s ON s.declaration_id = d.id
             WHERE d.user_id = :u AND d.statut <> 'guerie' AND d.maladie_id IS NOT NULL
             GROUP BY d.id, d.plante, d.date_declaration
             HAVING jours >= " . self::JOURS_RETARD
        );
        $st->execute(['u' => $userId]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $r[] = [
                'cle' => 'retard:' . $row['decl'] . ':' . $row['dernier'],
                'icone' => 'fa-clock',
                'niveau' => 'warn',
                'texte' => 'Traitement en retard : ' . $row['plante'] . ' n\'a pas de suivi depuis ' . (int) $row['jours'] . ' jours.',
                'lien' => 'index.php?action=suivi&id=' . (int) $row['decl'],
                'date' => (string) $row['dernier'],
            ];
        }
        return $r;
    }

    /** Alertes météo actives sur les parcelles de l'utilisateur. */
    private function meteo(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT a.id, a.type_alerte, a.criticite, p.nom
             FROM meteo_alertes a
             INNER JOIN meteo_parcelles p ON p.id = a.parcelle_id
             WHERE a.active = 1 AND p.owner_id = :u
             ORDER BY FIELD(a.criticite, 'ELEVE', 'MOYEN', 'FAIBLE'), a.id DESC LIMIT 5"
        );
        $st->execute(['u' => $userId]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $type = self::TYPES_METEO[$row['type_alerte']] ?? strtolower((string) $row['type_alerte']);
            $r[] = [
                'cle' => 'meteo:' . $row['id'],
                'icone' => 'fa-cloud-bolt',
                'niveau' => $row['criticite'] === 'ELEVE' ? 'danger' : 'warn',
                'texte' => 'Alerte météo (' . $type . ') sur la parcelle ' . $row['nom'] . '.',
                'lien' => 'meteo.php',
                'date' => date('Y-m-d'),
            ];
        }
        return $r;
    }

    /** Plantations prêtes à récolter ou à récolter dans moins d'une semaine. */
    private function recoltes(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT p.id_plantation AS id, p.localisation, p.etat, p.date_recolte_prevue, c.nom
             FROM plantations p
             INNER JOIN categories_plantes c ON c.id_categorie = p.id_categorie
             WHERE p.user_id = :u AND p.etat <> 'Récoltée'
               AND (p.etat = 'Prête à récolter'
                    OR p.date_recolte_prevue BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL " . self::JOURS_RECOLTE . " DAY))
             LIMIT 5"
        );
        $st->execute(['u' => $userId]);
        $r = [];
        foreach ($st->fetchAll() as $row) {
            $quand = $row['etat'] === 'Prête à récolter' || $row['date_recolte_prevue'] === null
                ? 'est prête à récolter'
                : 'sera à récolter le ' . date('d/m', strtotime((string) $row['date_recolte_prevue']));
            $r[] = [
                'cle' => 'recolte:' . $row['id'] . ':' . ($row['date_recolte_prevue'] ?? $row['etat']),
                'icone' => 'fa-wheat-awn',
                'niveau' => 'ok',
                'texte' => 'Plantation ' . $row['nom'] . ' (' . $row['localisation'] . ') ' . $quand . '.',
                'lien' => '../plantations/plantations.php',
                'date' => (string) ($row['date_recolte_prevue'] ?? date('Y-m-d')),
            ];
        }
        return $r;
    }
}
