<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/MaladieModel.php';

/** Back Office : CRUD du catalogue des maladies (2e entité, liée à `declarations`). */
final class MaladieController
{
    public const TYPES = ['Champignon', 'Parasite', 'Bactérie', 'Virus', 'Carence', 'Autre'];
    private MaladieModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new MaladieModel($db);
    }

    private function csrfOk(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public function all(string $q = '', string $plante = ''): array
    {
        $plante = in_array($plante, array_column(DeclarationController::PLANTES, 1), true) ? $plante : '';
        return $this->model->all($q, $plante);
    }

    public function find(int $id): ?array
    {
        return $this->model->find($id);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->model->findBySlug($slug);
    }

    public function defaults(): array
    {
        return ['slug' => '', 'plante_slug' => 'olivier', 'nom' => '', 'type' => 'Champignon', 'description' => '',
                'symptomes' => [], 'image' => '', 'traitement' => '', 'dose' => '', 'frequence' => '',
                'duree_suivi_jours' => 14, 'conseil' => '', 'etapes' => ''];
    }

    /** Remet en forme la saisie pour réafficher le formulaire. */
    public function fromPost(array $post): array
    {
        $v = $this->defaults();
        foreach (['slug', 'plante_slug', 'nom', 'type', 'description', 'image', 'traitement', 'dose', 'frequence', 'conseil'] as $k) {
            $v[$k] = trim((string) ($post[$k] ?? ''));
        }
        $v['etapes'] = trim(str_replace("\r", '', (string) ($post['etapes'] ?? '')));
        $v['symptomes'] = array_map('strval', (array) ($post['symptomes'] ?? []));
        $v['duree_suivi_jours'] = (string) ($post['duree_suivi_jours'] ?? '14');
        return $v;
    }

    /** @return array{0:string[],1:array} [erreurs, données propres] */
    private function valider(array $post, int $exceptId): array
    {
        $v = $this->fromPost($post);
        $errors = [];
        $plantes = array_column(DeclarationController::PLANTES, 1);

        if (!in_array($v['plante_slug'], $plantes, true)) {
            $errors[] = "Plante invalide.";
        }
        if (mb_strlen($v['nom']) < 2 || mb_strlen($v['nom']) > 80) {
            $errors[] = "Le nom doit contenir entre 2 et 80 caractères.";
        }
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)+$/', $v['slug']) || strlen($v['slug']) > 80) {
            $errors[] = "Le slug doit être en minuscules, chiffres et tirets (ex : tomate-mildiou).";
        } elseif (!str_starts_with($v['slug'], $v['plante_slug'] . '-')) {
            $errors[] = "Le slug doit commencer par le slug de la plante (« " . $v['plante_slug'] . "- »).";
        } elseif ($this->model->slugExists($v['slug'], $exceptId)) {
            $errors[] = "Ce slug existe déjà.";
        }
        if (!in_array($v['type'], self::TYPES, true)) {
            $errors[] = "Type de maladie invalide.";
        }
        if (mb_strlen($v['description']) > 255 || mb_strlen($v['conseil']) > 255) {
            $errors[] = "La description et le conseil sont limités à 255 caractères.";
        }
        if (mb_strlen($v['traitement']) < 3 || mb_strlen($v['traitement']) > 150) {
            $errors[] = "Le traitement doit contenir entre 3 et 150 caractères.";
        }
        if (mb_strlen($v['etapes']) > 2000) {
            $errors[] = "Le mode d'emploi est limité à 2000 caractères.";
        }
        if (mb_strlen($v['dose']) > 200 || mb_strlen($v['frequence']) > 150) {
            $errors[] = "Dose (200 car. max) ou fréquence (150 car. max) trop longue.";
        }
        $duree = filter_var($v['duree_suivi_jours'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]);
        if ($duree === false) {
            $errors[] = "La durée de suivi doit être un nombre de jours entre 1 et 365.";
        }
        if ($v['image'] !== '' && !preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $v['image'])) {
            $errors[] = "Nom d'image invalide (lettres, chiffres, _ . - uniquement).";
        }
        $v['symptomes'] = implode(',', array_values(array_intersect($v['symptomes'], array_keys(DeclarationController::SYMPTOMES))));
        $v['duree_suivi_jours'] = (int) $duree;
        return [$errors, $v];
    }

    /** @return string[] */
    public function create(array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide."];
        }
        [$errors, $data] = $this->valider($post, 0);
        if (!$errors) {
            $this->model->create($data);
        }
        return $errors;
    }

    /** @return string[] */
    public function update(int $id, array $post): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide."];
        }
        if (!$this->model->find($id)) {
            return ["Maladie introuvable."];
        }
        [$errors, $data] = $this->valider($post, $id);
        if (!$errors) {
            $this->model->update($id, $data);
        }
        return $errors;
    }

    /** Règle : on ne supprime pas une maladie encore utilisée par des déclarations. @return ?string erreur */
    public function delete(array $post): ?string
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $id = (int) ($post['id'] ?? 0);
        if (!$this->model->find($id)) {
            return "Maladie introuvable.";
        }
        $n = $this->model->countDeclarations($id);
        if ($n > 0) {
            return "Impossible de supprimer : $n déclaration(s) utilisent cette maladie.";
        }
        $this->model->delete($id);
        return null;
    }
}
