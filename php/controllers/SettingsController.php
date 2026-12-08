<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SettingsModel.php';

final class SettingsController
{
    private SettingsModel $model;

    public function __construct(private PDO $db)
    {
        $this->model = new SettingsModel($db);
    }

    private function csrfOk(?string $t): bool
    {
        return $t && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
    }

    public function get(User $user): array
    {
        return $this->model->get($user->getId());
    }

    /** Liste des plantes proposées (slug => « emoji nom »), prise dans DeclarationController. */
    public function plantes(): array
    {
        $l = [];
        foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]) {
            if ($slug !== 'autre') {
                $l[$slug] = $emoji . ' ' . $nom;
            }
        }
        return $l;
    }

    /**
     * Enregistre les préférences après validation (liste blanche pour chaque champ).
     * @return array{0: string[], 1: array} [erreurs, valeurs à réafficher]
     */
    public function save(User $user, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return [["Jeton de sécurité invalide. Réessaie."], $this->model->get($user->getId())];
        }
        $errors = [];
        $pick = function (string $k, array $allowed, string $label) use ($post, &$errors): string {
            $v = (string) ($post[$k] ?? '');
            if (!array_key_exists($v, $allowed)) {
                $errors[] = "Valeur invalide pour « $label ».";
                return (string) SettingsModel::DEFAULTS[$k];
            }
            return $v;
        };
        $d = [
            'theme' => $pick('theme', SettingsModel::THEMES, 'Thème'),
            'taille' => $pick('taille', SettingsModel::TAILLES, 'Taille du texte'),
            'accent' => $pick('accent', SettingsModel::ACCENTS, 'Couleur d\'accent'),
            'langue' => $pick('langue', SettingsModel::LANGUES, 'Langue'),
            'canal' => $pick('canal', SettingsModel::CANAUX, 'Canal de notification'),
            'unite_temp' => $pick('unite_temp', SettingsModel::TEMPS, 'Unité de température'),
            'unite_surface' => $pick('unite_surface', SettingsModel::SURFACES, 'Unité de surface'),
            'notif_rappel' => isset($post['notif_rappel']) ? 1 : 0,
            'notif_guerison' => isset($post['notif_guerison']) ? 1 : 0,
            'notif_admin' => isset($post['notif_admin']) ? 1 : 0,
            'profil_public' => ($post['profil_public'] ?? '1') === '0' ? 0 : 1,
        ];

        $heure = (string) ($post['rappel_heure'] ?? '');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure)) {
            $errors[] = "L'heure du rappel doit être au format HH:MM (ex. 08:30).";
            $heure = '08:00';
        }
        $d['rappel_heure'] = $heure;

        $region = (string) ($post['region'] ?? '');
        if ($region !== '' && !in_array($region, SettingsModel::REGIONS, true)) {
            $errors[] = "Région inconnue.";
            $region = '';
        }
        $d['region'] = $region;

        $expl = (string) ($post['exploitation'] ?? '');
        if ($expl !== '' && !isset(SettingsModel::EXPLOITATIONS[$expl])) {
            $errors[] = "Type d'exploitation invalide.";
            $expl = '';
        }
        $d['exploitation'] = $expl;

        $valides = $this->plantes();
        $choisies = [];
        foreach ((array) ($post['cultures'] ?? []) as $c) {
            if (is_string($c) && isset($valides[$c]) && !in_array($c, $choisies, true)) {
                $choisies[] = $c;
            }
        }
        $d['cultures'] = implode(',', $choisies);

        if ($errors) {
            return [$errors, $d];
        }
        $this->model->save($user->getId(), $d);
        return [[], $d];
    }

    /** Export CSV des déclarations + suivis de l'utilisateur connecté (uniquement les siennes). */
    public function exportCsv(User $user): void
    {
        $st = $this->db->prepare(
            'SELECT d.plante, m.nom AS maladie, d.date_declaration, d.statut, d.gravite,
                    s.jour, s.date_suivi, s.etat, s.traite, s.note
             FROM declarations d
             LEFT JOIN maladies m ON m.id = d.maladie_id
             LEFT JOIN suivis s ON s.declaration_id = d.id
             WHERE d.user_id = :u
             ORDER BY d.date_declaration DESC, d.id DESC, s.jour ASC'
        );
        $st->execute(['u' => $user->getId()]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mes-donnees-terraconnect.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $safe = fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        fputcsv($out, ['Plante', 'Maladie', 'Date déclaration', 'Statut', 'Gravité', 'Jour de suivi', 'Date suivi', 'État', 'Traitement fait', 'Note'], ';');
        foreach ($st as $r) {
            fputcsv($out, [
                $safe($r['plante']), $safe($r['maladie'] ?? ''), date('d/m/Y', strtotime((string) $r['date_declaration'])),
                $r['statut'], $r['gravite'], $r['jour'] ?? '',
                $r['date_suivi'] ? date('d/m/Y', strtotime((string) $r['date_suivi'])) : '',
                $r['etat'] ?? '', $r['jour'] === null ? '' : ((int) $r['traite'] === 1 ? 'Oui' : 'Non'), $safe($r['note'] ?? ''),
            ], ';');
        }
        fclose($out);
    }
}
