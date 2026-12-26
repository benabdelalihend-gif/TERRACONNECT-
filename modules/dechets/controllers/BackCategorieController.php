<?php
declare(strict_types=1);

/** Back Office : CRUD des catégories de déchets (entité liée à `dechets` par jointure). */
final class BackCategorieController extends Controller
{
    private Categorie $categories;

    public function __construct()
    {
        $this->categories = new Categorie();
    }

    public function index(): void
    {
        $this->render('back/categories/index', [
            'categories' => $this->categories->all(),
            'flash' => getFlash(),
        ]);
    }

    /** CREATE + UPDATE (selon la présence de ?id=). */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $categorie = $id > 0 ? $this->categories->find($id) : null;
        if ($id > 0 && !$categorie) {
            setFlash('error', 'Catégorie introuvable.');
            $this->redirect('index.php');
        }

        $old = [
            'libelle' => $categorie['libelle'] ?? '', 'slug' => $categorie['slug'] ?? '',
            'facteur_co2' => $categorie['facteur_co2'] ?? '1.8', 'methode' => $categorie['methode'] ?? '',
            'protocole' => $categorie['protocole'] ?? '',
        ];
        $erreurs = [];

        if ($this->isPost()) {
            $this->checkCsrf();
            $res = $this->categories->validate($_POST, $categorie ? (int)$categorie['id'] : null);
            $erreurs = $res['errors'];
            $old = array_merge($old, array_intersect_key($res['data'], $old));
            if (!$erreurs) {
                if ($categorie) {
                    $this->categories->update((int)$categorie['id'], $res['data']);
                    setFlash('success', 'Catégorie « ' . $res['data']['libelle'] . ' » mise à jour.');
                } else {
                    $this->categories->create($res['data']);
                    setFlash('success', 'Type « ' . $res['data']['libelle'] . ' » et méthode ajoutés.');
                }
                $this->redirect('index.php');
            }
        }

        $this->render('back/categories/form', compact('categorie', 'erreurs', 'old'));
    }

    /** DELETE : refusée si des déchets sont rattachés (règle métier + FK RESTRICT). */
    public function supprimer(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php');
        }
        $this->checkCsrf();
        try {
            $this->categories->delete((int)($_POST['id'] ?? 0));
            setFlash('success', 'Filière supprimée.');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        $this->redirect('index.php');
    }
}
