<?php
declare(strict_types=1);

/** Back Office du module Déchets : modération, modification, suppression, export CSV. */
final class BackDechetController extends Controller
{
    private Dechet $dechets;
    private Categorie $categories;
    private Traitement $traitements;

    public function __construct()
    {
        $this->traitements = new Traitement();
        $this->dechets = new Dechet();
        $this->categories = new Categorie();
    }

    public function index(): void
    {
        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportCsv();
        }

        if ($this->isPost()) {
            $this->checkCsrf();
            $action = (string)($_POST['action'] ?? '');
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0 && $action === 'valider' && $this->dechets->find($id)) {
                $this->dechets->changerStatut($id, 'valide');
                setFlash('success', 'Déclaration #' . $id . ' validée.');
                $this->redirect('index.php?nouveau=' . $id . '#dechet-' . $id);
            }
            if ($id > 0 && $action === 'supprimer') {
                try {
                    $this->dechets->delete($id);
                    setFlash('success', 'Déclaration #' . $id . ' supprimée.');
                } catch (RuntimeException $e) {
                    setFlash('error', $e->getMessage());
                }
            }
            $this->redirect('index.php');
        }

        $categoriesValides = array_column($this->categories->all(), 'slug');

        $nouveauId = (int)($_GET['nouveau'] ?? 0);
        if ($nouveauId === 0 && isset($_SESSION['dernier_dechet_id'])) {
            $nouveauId = (int)$_SESSION['dernier_dechet_id'];
        }
        $nouveauDechet = $nouveauId > 0 ? $this->dechets->find($nouveauId) : null;

        $filtreStatut = (string)($_GET['statut'] ?? '');
        $filtreCat    = (string)($_GET['categorie'] ?? '');
        $liste = $this->dechets->all(
            in_array($filtreCat, $categoriesValides, true) ? $filtreCat : null,
            in_array($filtreStatut, Dechet::STATUTS, true) ? $filtreStatut : null
        );

        $parCat = [];
        foreach ($this->dechets->statsParCategorie() as $s) {
            $parCat[$s['slug']] = ['nb' => (int)$s['nb'], 'kg' => (float)$s['kg'], 'co2' => (float)$s['co2'], 'libelle' => (string)$s['libelle']];
        }

        $poidsValide = 0.0; $nbValides = 0; $nbEnAttente = 0; $co2Total = 0.0;
        foreach ($liste as $r) {
            if ($r['statut'] === 'valide') { $poidsValide += (float)$r['poids']; $nbValides++; }
            else { $nbEnAttente++; }
            $co2Total += (float)$r['poids'] * (float)$r['facteur_co2'];
        }

        // Statistiques globales (indépendantes des filtres)
        $stats = $this->dechets->statsGlobales();
        $stats['tauxValidation'] = $stats['nb'] > 0 ? round($stats['nb_valides'] / $stats['nb'] * 100, 1) : 0.0;
        $stats['poidsMoyen']     = $stats['nb'] > 0 ? $stats['kg'] / $stats['nb'] : 0.0;
        $stats['tauxValorisation'] = $this->traitements->tauxMoyenGlobal();
        $evolution      = $this->dechets->evolutionParJour(14);
        $topGouvernorats = $this->dechets->topGouvernorats(5);
        $statutsTraitements = $this->traitements->statsParStatut();

        $this->render('back/dechets/index', compact(
            'nouveauId', 'nouveauDechet', 'filtreStatut', 'filtreCat', 'categoriesValides', 'liste',
            'parCat', 'poidsValide', 'nbValides', 'nbEnAttente', 'co2Total',
            'stats', 'evolution', 'topGouvernorats', 'statutsTraitements'
        ) + ['flash' => getFlash()]);
    }

    /** UPDATE côté administration (déchet en attente ou validé). */
    public function modifier(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $dechet = $id > 0 ? $this->dechets->find($id) : null;
        if (!$dechet) {
            $this->redirect('index.php');
        }

        $erreurs = [];
        if ($this->isPost()) {
            $this->checkCsrf();
            $res = $this->dechets->validate($_POST);
            $erreurs = $res['errors'];
            $cat = $this->categories->findBySlug((string)($_POST['categorie'] ?? $dechet['categorie']));
            if (!$cat) {
                $erreurs[] = "Catégorie invalide.";
            }
            if (!$erreurs) {
                $this->dechets->update($id, $res['data'], (int)$cat['id']);
                setFlash('success', 'Déclaration #' . $id . ' mise à jour avec succès.');
                $this->redirect('index.php#dechet-' . $id);
            }
        }

        $this->render('back/dechets/modifier', [
            'dechet' => $dechet, 'erreurs' => $erreurs, 'categories' => $this->categories->all(),
            'retour' => 'index.php', 'action' => 'modifier.php?id=' . $id,
        ]);
    }

    private function exportCsv(): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="terraconnect-dechets-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Nom du dechet', 'Categorie', 'Poids (kg)', 'Quantite', 'Lieu', 'Gouvernorat', 'Statut', 'Lot Traitement', 'Date'], ';');
        foreach ($this->dechets->exportRows() as $row) {
            fputcsv($out, [
                $row['id'], $row['nom_dechet'], $row['categorie'], $row['poids'], $row['quantite'],
                $row['lieu_collecte'], $row['gouvernorat'], $row['statut'], $row['dernier_lot'] ?? '-', $row['date_declaration'],
            ], ';');
        }
        fclose($out);
        exit;
    }
}
