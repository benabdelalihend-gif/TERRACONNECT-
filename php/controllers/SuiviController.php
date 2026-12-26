<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SuiviModel.php';
require_once __DIR__ . '/../models/DeclarationModel.php';

/** Suivi du traitement : saisie par l'utilisateur (Front Office) et supervision (Back Office). */
final class SuiviController
{
    private SuiviModel $suivis;
    private DeclarationModel $decl;

    public function __construct(PDO $db)
    {
        $this->suivis = new SuiviModel($db);
        $this->decl = new DeclarationModel($db);
    }

    private function csrfOk(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ------------------------------------------------------------------ Front Office

    /** Historique de chaque déclaration de l'utilisateur : [declaration_id => lignes]. */
    public function historiques(array $declarations): array
    {
        return $this->suivis->listForDeclarations(array_column($declarations, 'id'));
    }

    /** Enregistre le suivi du jour (règles S1 à S5). @return string[] erreurs (vide = enregistré) */
    public function add(User $user, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide."];
        }
        $d = $this->decl->find((int) ($post['id'] ?? 0), $user->getId());                                 // S1 / R6
        if (!$d) {
            return ["Déclaration introuvable."];
        }
        $jour = $this->suivis->prochainJour((int) $d['id']);
        $date = date('Y-m-d');   // un suivi = aujourd'hui, jamais une date choisie par l'utilisateur (un seul suivi par jour)
        $etat = (string) ($post['etat'] ?? '');
        $note = trim((string) ($post['note'] ?? ''));
        $traite = !empty($post['traite']);
        $duree = (int) ($d['maladie_duree'] ?? 14);

        $errors = ReglesMetier::validerSuivi(
            $d, $jour, $date, $etat, $duree,
            $this->suivis->dateExiste((int) $d['id'], $date),
            $this->suivis->jourExiste((int) $d['id'], $jour)
        );
        if (mb_strlen($note) > 255) {
            $errors[] = "La note est limitée à 255 caractères.";
        }
        if ($errors) {
            return $errors;
        }
        try {
            $this->suivis->insert((int) $d['id'], $jour, $date, $etat, $traite, $note);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // doublon (double clic, deux onglets) bloqué par la base
                return ["Tu as déjà enregistré le suivi d'aujourd'hui. Reviens demain pour le suivant."];
            }
            throw $e;
        }
        // S5 : le statut de la déclaration suit le suivi
        if ($etat === 'guerie') {
            $this->decl->setStatut((int) $d['id'], 'guerie');
        } elseif ($d['statut'] === 'a_traiter') {
            $this->decl->setStatut((int) $d['id'], 'en_traitement');
        }
        return [];
    }

    // ------------------------------------------------------------------ Back Office

    /** Lignes de suivi enrichies des alertes S6, filtrées par `$filtre` (cours|alertes|gueries|sans|''). */
    public function adminOverview(string $q = '', string $filtre = ''): array
    {
        $rows = [];
        foreach ($this->suivis->overview($q) as $r) {
            $r['alerte'] = ReglesMetier::alerteSuivi($r);
            $r['alertee'] = $r['alerte']['retard'] !== null || $r['alerte']['aggrave'];
            $keep = match ($filtre) {
                'cours' => $r['statut'] === 'en_traitement',
                'alertes' => $r['alertee'],
                'gueries' => $r['statut'] === 'guerie',
                'sans' => (int) $r['nb'] === 0 && $r['statut'] !== 'guerie',
                default => true,
            };
            if ($keep) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    /** S6 : plantes en alerte (aggravation ou retard), sur l'ensemble des suivis. */
    public function adminAlertes(): array
    {
        return array_values(array_filter($this->adminOverview(), fn($r) => $r['alertee']));
    }

    /** Export CSV (UTF-8 avec BOM pour Excel, séparateur « ; »). Les cellules ne peuvent pas être interprétées comme des formules. */
    public function exportCsv(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="suivis.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $safe = fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        fputcsv($out, ['Plante', 'Maladie', 'Agriculteur', 'Jour', 'Date', 'État', 'Traitement fait', 'Note'], ';');
        foreach ($this->suivis->exportRows() as $r) {
            fputcsv($out, [$safe($r['plante']), $safe($r['maladie'] ?? ''), $safe($r['username']), $r['jour'],
                date('d/m/Y', strtotime((string) $r['date_suivi'])), ReglesMetier::ETATS[$r['etat']],
                (int) $r['traite'] === 1 ? 'Oui' : 'Non', $safe($r['note'])], ';');
        }
        fclose($out);
    }

    /** Compteurs de la page Back Office (sur toutes les déclarations). */
    public function adminStats(): array
    {
        $all = $this->adminOverview();
        $s = ['total' => 0, 'actifs' => 0, 'aggrave' => 0, 'retard' => 0, 'gueries' => 0, 'sans' => 0,
              'etats' => ['aggrave' => 0, 'stable' => 0, 'ameliore' => 0, 'guerie' => 0]];
        foreach ($all as $r) {
            $s['total'] += (int) $r['nb'];
            $s['actifs'] += $r['statut'] === 'en_traitement' ? 1 : 0;
            $s['gueries'] += $r['statut'] === 'guerie' ? 1 : 0;
            $s['aggrave'] += $r['alerte']['aggrave'] ? 1 : 0;
            $s['retard'] += $r['alerte']['retard'] !== null ? 1 : 0;
            $s['sans'] += ((int) $r['nb'] === 0 && $r['statut'] !== 'guerie') ? 1 : 0;
            if ($r['dernier_etat']) {
                $s['etats'][$r['dernier_etat']]++;
            }
        }
        return $s;
    }

    /** Détail d'une déclaration (ligne de suivi + utilisateur) et son historique. @return array{0:?array,1:array} */
    public function adminDetail(int $id): array
    {
        foreach ($this->adminOverview() as $r) {
            if ((int) $r['id'] === $id) {
                return [$r, $this->suivis->listForDeclaration($id)];
            }
        }
        return [null, []];
    }

    public function adminDelete(array $post): ?int
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return null;
        }
        $s = $this->suivis->find((int) ($post['suivi_id'] ?? 0));
        if (!$s) {
            return null;
        }
        $this->suivis->delete((int) $s['id']);
        return (int) $s['declaration_id'];
    }
}
