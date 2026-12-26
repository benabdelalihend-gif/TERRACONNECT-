<?php
declare(strict_types=1);

/** Front Office du module Déchets : consultation, déclaration, modification, suppression. */
final class FrontDechetController extends Controller
{
    private Dechet $dechets;
    private Categorie $categories;

    public function __construct()
    {
        $this->dechets = new Dechet();
        $this->categories = new Categorie();
    }

    /** READ : registre + statistiques (données issues de la jointure dechets / categories_dechets). */
    public function index(): void
    {
        $cats = $this->categories->all();
        $slugs = array_column($cats, 'slug');

        $filtreCat = (string)($_GET['categorie'] ?? '');
        $uid = Auth::utilisateurId(); // 0 = non connecté : aucune donnée
        $dechets = $this->dechets->all(in_array($filtreCat, $slugs, true) ? $filtreCat : null, null, $uid);

        $badgesCat = [];
        foreach ($cats as $c) {
            $badgesCat[$c['slug']] = ['label' => $c['libelle'], 'bar' => $c['bar_class'], 'class' => $c['badge_class']];
        }

        $poidsParCat = [];
        $poidsTotal = 0.0;
        $totalDeclarations = 0;
        $co2Evite = 0.0;
        foreach ($this->dechets->statsParCategorie($uid) as $s) {
            $poidsParCat[$s['slug']] = (float)$s['kg'];
            $poidsTotal += (float)$s['kg'];
            $totalDeclarations += (int)$s['nb'];
            $co2Evite += (float)$s['co2'];
        }
        arsort($poidsParCat);
        $catPrincipaleKey = array_key_first($poidsParCat) ?? 'papier';
        $catPrincipalePoids = $poidsParCat[$catPrincipaleKey] ?? 0.0;

        $this->render('front/dechets/index', [
            'flash' => getFlash(),
            'dechets' => $dechets,
            'filtreCat' => $filtreCat,
            'badgesCat' => $badgesCat,
            'poidsParCat' => $poidsParCat,
            'poidsTotal' => $poidsTotal,
            'totalDeclarations' => $totalDeclarations,
            'co2Evite' => $co2Evite,
            'catPrincipaleKey' => $catPrincipaleKey,
            'catPrincipalePoids' => $catPrincipalePoids,
        ]);
    }

    /** CREATE : formulaire de déclaration + enregistrement. */
    public function ajouter(): void
    {
        Auth::exigerConnexion();
        $uid = Auth::utilisateurId();
        $erreurs = [];
        $categorie = (string)($_POST['categorie'] ?? 'plastique');
        $in = $_POST;
        $nomDechet    = trim((string)($in['nom_dechet'] ?? ''));
        $poidsRaw     = (string)($in['poids'] ?? '');
        $quantiteRaw  = (string)($in['quantite'] ?? '');
        $lieuCollecte = trim((string)($in['lieu_collecte'] ?? ''));
        $notes        = trim((string)($in['notes'] ?? ''));
        $latRaw       = trim((string)($in['latitude'] ?? ''));
        $lngRaw       = trim((string)($in['longitude'] ?? ''));

        if ($this->isPost()) {
            $this->checkCsrf();
            $res = $this->dechets->validate($in);
            $erreurs = $res['errors'];
            $cat = $this->categories->findBySlug($categorie);
            if (!$cat) {
                $erreurs[] = "Catégorie de tri invalide.";
            }
            if (!$erreurs && $this->dechets->estDoublon($res['data']['nom_dechet'], (int)$cat['id'], $res['data']['lieu_collecte'], null, $uid)) {
                $erreurs[] = "Cette déclaration vient déjà d'être enregistrée (doublon détecté).";
            }

            if (!$erreurs) {
                $d = $res['data'];
                $id = $this->dechets->create($d, (int)$cat['id'], $uid);
                $_SESSION['dernier_dechet_id'] = $id;

                if (Dechet::estLourd((float)$d['poids'])) {
                    // Règle métier : poids > seuil => page indépendante « Collecte lourde »
                    $cible = 'collecte-lourde.php?' . http_build_query([
                        'id' => $id, 'poids' => $d['poids'], 'nom' => $d['nom_dechet'], 'cat' => $categorie,
                        'lieu' => $d['lieu_collecte'], 'lat' => $d['latitude'] ?? '', 'lng' => $d['longitude'] ?? '',
                    ]);
                } else {
                    $cible = 'traitement.php?categorie=' . rawurlencode($categorie);
                }

                echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><script>
            try { sessionStorage.setItem("terra_dechet_valide", ' . json_encode($categorie) . '); } catch (e) {}
            window.location.replace(' . json_encode($cible) . ');
        </script></head><body>Redirection en cours...
</body></html>';
                exit;
            }
        }

        $this->render('front/dechets/ajouter', [
            'erreurs' => $erreurs,
            'categories' => $this->categories->all(),
            'categorie' => $categorie,
            'nomDechet' => $nomDechet, 'poidsRaw' => $poidsRaw, 'quantiteRaw' => $quantiteRaw,
            'lieuCollecte' => $lieuCollecte, 'notes' => $notes, 'latRaw' => $latRaw, 'lngRaw' => $lngRaw,
        ]);
    }

    /** UPDATE : modification d'une déclaration encore « en attente ». */
    public function modifier(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $dechet = $id > 0 ? $this->dechets->find($id, Auth::utilisateurId()) : null; // uniquement ses propres déchets
        if (!$dechet) {
            $this->redirect('index.php');
        }
        if (!Dechet::modifiableParUtilisateur($dechet)) {
            setFlash('error', 'Déclaration #' . $id . ' déjà validée : modification impossible.');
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
                $this->redirect('index.php');
            }
        }

        $this->render('front/dechets/modifier', [
            'dechet' => $dechet, 'erreurs' => $erreurs, 'categories' => $this->categories->all(),
            'retour' => 'index.php', 'action' => 'modifier.php?id=' . $id,
        ]);
    }

    /** DELETE : suppression d'une déclaration « en attente » (POST + CSRF). */
    public function supprimer(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php');
        }
        $this->checkCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $dechet = $id > 0 ? $this->dechets->find($id, Auth::utilisateurId()) : null;
        if ($dechet && Dechet::modifiableParUtilisateur($dechet)) {
            $this->dechets->delete($id);
            setFlash('success', 'Déclaration #' . $id . ' supprimée.');
        } else {
            setFlash('error', 'Suppression impossible : déclaration introuvable ou déjà validée.');
        }
        $this->redirect('index.php');
    }

    /** Fiche de traitement propre à chaque filière. */
    public function traitement(): void
    {
        $slug = (string)($_GET['categorie'] ?? '');
        $vue = 'front/dechets/traitement/' . $slug;
        if (!preg_match('/^[a-z0-9_]+$/', $slug) || !$this->categories->findBySlug($slug)
            || !is_file(dirname(__DIR__) . '/views/' . $vue . '.php')) {
            $this->redirect('index.php');
        }
        $id = (int)($_SESSION['dernier_dechet_id'] ?? 0);
        $this->render($vue, ['dernierDechet' => $id > 0 ? $this->dechets->find($id, Auth::utilisateurId()) : null]);
    }

    public function collecteLourde(): void
    {
        $this->render('front/dechets/collecte-lourde');
    }
}
