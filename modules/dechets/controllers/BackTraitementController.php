<?php
declare(strict_types=1);

/** Back Office : CRUD complet et supervision des traitements de valorisation (jointure Déchets-Traitements). */
final class BackTraitementController extends Controller
{
    private Traitement $traitements;
    private Dechet $dechets;
    private Categorie $categories;

    public function __construct()
    {
        $this->traitements = new Traitement();
        $this->dechets     = new Dechet();
        $this->categories  = new Categorie();
    }

    /** READ + actions rapides de workflow (valider, rejeter, tout valider). */
    public function index(): void
    {
        if ($this->isPost()) {
            $this->checkCsrf();
            $action = (string)($_POST['action'] ?? '');
            $id     = (int)($_POST['id'] ?? 0);

            if ($action === 'valider_tout') {
                $nb = $this->traitements->validerTousEnAttente();
                setFlash('success', $nb > 0
                    ? $nb . ' traitement(s) certifié(s) (taux >= ' . Traitement::SEUIL_VALORISATION . ' %).'
                    : 'Aucun traitement éligible : le taux de valorisation doit être >= ' . Traitement::SEUIL_VALORISATION . ' %.');
                $this->redirect('index.php');
            }

            if ($id > 0 && in_array($action, ['certifier', 'certifie', 'en_cours', 'rejeter', 'rejete'], true)) {
                $nouveauStatut = match ($action) {
                    'certifier', 'certifie' => 'certifie',
                    'rejeter', 'rejete'     => 'rejete',
                    default                 => 'en_cours',
                };
                $tr = $this->traitements->find($id);
                if ($tr) {
                    if (in_array($nouveauStatut, Traitement::STATUTS_EXIGEANT_SEUIL, true)
                        && (float)$tr['taux_valorisation'] < Traitement::SEUIL_VALORISATION) {
                        setFlash('error', 'Refusé : le taux de valorisation du lot ' . $tr['code_lot'] . ' est inférieur à '
                            . Traitement::SEUIL_VALORISATION . ' %, il ne peut être ni accepté ni certifié.');
                    } else {
                        $this->traitements->changerStatut($id, $nouveauStatut);
                        // Règle métier : la certification d'un traitement valide automatiquement le déchet associé
                        if ($nouveauStatut === 'certifie' && $tr['dechet_statut'] !== 'valide') {
                            $this->dechets->changerStatut((int)$tr['dechet_id'], 'valide');
                        }
                        setFlash('success', 'Statut du lot ' . $tr['code_lot'] . ' mis à jour.');
                    }
                }
                $this->redirect('index.php#lot-' . $id);
            }
        }

        $cats = $this->categories->all();
        $slugs = array_column($cats, 'slug');

        $filtreStatut = (string)($_GET['statut'] ?? '');
        $filtreCat    = (string)($_GET['categorie'] ?? '');
        $filtreDechet = (int)($_GET['dechet_id'] ?? 0);

        $liste = $this->traitements->all(
            in_array($filtreStatut, Traitement::STATUTS, true) ? $filtreStatut : null,
            in_array($filtreCat, $slugs, true) ? $filtreCat : null,
            $filtreDechet > 0 ? $filtreDechet : null
        );

        $kpis = $this->traitements->statsParStatut();
        $kpis['certifiables'] = $this->traitements->countCertifiables();
        $filieres = $this->traitements->statsParFiliere();

        $this->render('back/traitements/index', [
            'liste'        => $liste,
            'kpis'         => $kpis,
            'filieres'     => $filieres,
            'categories'   => $cats,
            'filtreStatut' => $filtreStatut,
            'filtreCat'    => $filtreCat,
            'filtreDechet' => $filtreDechet,
            'flash'        => getFlash(),
        ]);
    }

    /** CREATE + UPDATE (selon la présence de ?id=). */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $traitement = $id > 0 ? $this->traitements->find($id) : null;
        if ($id > 0 && !$traitement) {
            setFlash('error', 'Lot de traitement introuvable.');
            $this->redirect('index.php');
        }

        $dechetsListe = $this->dechets->all();
        $preselectDechetId = (int)($_GET['dechet_id'] ?? 0);
        $defaultMethode = '';
        if (!$traitement && $preselectDechetId > 0) {
            foreach ($dechetsListe as $d) {
                if ((int)$d['id'] === $preselectDechetId) {
                    $defaultMethode = (string)($d['categorie_methode'] ?? '');
                    break;
                }
            }
        }

        $old = [
            'code_lot'           => $traitement['code_lot'] ?? $this->traitements->nextCodeLot(),
            'dechet_id'          => (string)($traitement['dechet_id'] ?? ($preselectDechetId > 0 ? $preselectDechetId : '')),
            'methode_traitement' => $traitement['methode_traitement'] ?? $defaultMethode,
            'centre_traitement'  => $traitement['centre_traitement'] ?? '',
            'date_traitement'    => $traitement['date_traitement'] ?? date('Y-m-d'),
            'taux_valorisation'  => isset($traitement['taux_valorisation']) ? (string)$traitement['taux_valorisation'] : '85.00',
            'statut'             => $traitement['statut'] ?? 'en_attente',
            'observations'       => $traitement['observations'] ?? '',
        ];
        $erreurs = [];

        if ($this->isPost()) {
            $this->checkCsrf();
            $res = $this->traitements->validate($_POST, $this->dechets, $traitement ? (int)$traitement['id'] : null);
            $erreurs = $res['errors'];
            $old = array_merge($old, array_map(static fn($v) => (string)$v, array_intersect_key($res['data'], $old)));

            if (!$erreurs) {
                if ($traitement) {
                    $this->traitements->update((int)$traitement['id'], $res['data']);
                    setFlash('success', 'Traitement ' . $res['data']['code_lot'] . ' mis à jour.');
                } else {
                    $newId = $this->traitements->create($res['data']);
                    setFlash('success', 'Lot de traitement ' . $res['data']['code_lot'] . ' créé (#' . $newId . ').');
                }
                if ($res['data']['statut'] === 'certifie') {
                    $this->dechets->changerStatut((int)$res['data']['dechet_id'], 'valide');
                }
                $this->redirect('index.php');
            }
        }

        $this->render('back/traitements/form', [
            'traitement' => $traitement,
            'dechets'    => $dechetsListe,
            'erreurs'    => $erreurs,
            'old'        => $old,
        ]);
    }

    /** DELETE (POST + CSRF). */
    public function supprimer(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php');
        }
        $this->checkCsrf();
        try {
            $this->traitements->delete((int)($_POST['id'] ?? 0));
            setFlash('success', 'Lot de traitement supprimé.');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        $this->redirect('index.php');
    }
}
