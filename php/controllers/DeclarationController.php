<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Preferences.php';

require_once __DIR__ . '/../models/ReglesMetier.php';
require_once __DIR__ . '/../models/DeclarationModel.php';
require_once __DIR__ . '/../models/MaladieModel.php';
require_once __DIR__ . '/../models/SuiviModel.php';

/**
 * Contrôleur des déclarations de plantes malades (Front Office + Back Office).
 * Le SQL est dans les modèles (DeclarationModel, MaladieModel) ; les règles métiers dans ReglesMetier.
 */
final class DeclarationController
{
    /** valeur affichée => [emoji, slug] */
    public const PLANTES = [
        'Olivier' => ['🫒', 'olivier'],
        'Tomate' => ['🍅', 'tomate'],
        'Pomme de terre' => ['🥔', 'pomme-de-terre'],
        'Fraisier' => ['🍓', 'fraisier'],
        'Concombre / Courgette' => ['🥒', 'concombre'],
        'Vigne' => ['🍇', 'vigne'],
        'Pommier / Poirier' => ['🍎', 'pommier'],
        'Blé / Céréales' => ['🌾', 'ble'],
        'Agrumes (oranger, citronnier)' => ['🍊', 'agrumes'],
        'Palmier dattier' => ['🌴', 'palmier'],
        'Pêcher / Abricotier' => ['🍑', 'pecher'],
        'Poivron / Piment' => ['🌶️', 'poivron'],
        'Aubergine' => ['🍆', 'aubergine'],
        'Pastèque / Melon' => ['🍉', 'melon'],
        'Amandier' => ['🌰', 'amandier'],
        'Figuier / Grenadier' => ['🫐', 'figuier'],
        'Autre plante' => ['🌱', 'autre'],
    ];
    public const LIEUX = ['Jardin', 'Serre', 'Pot / balcon', 'Champ'];
    public const EXPOS = ['Plein soleil', 'Mi-ombre', 'Ombre'];
    public const ARROSAGES = ['Tous les jours', 'Tous les 2-3 jours', '1 fois par semaine', 'Rarement'];
    public const METEOS = ['Normale', 'Pluvieuse / humide', 'Très chaude', 'Froide'];
    public const PARTIES = ['feuilles' => 'Feuilles', 'tige' => 'Tige', 'fruits' => 'Fruits', 'racines' => 'Racines'];
    public const SYMPTOMES = [
        'jaunes' => 'Taches jaunes', 'brunes' => 'Taches brunes', 'poudre' => 'Poudre blanche',
        'pliees' => 'Feuilles qui se plient', 'insectes' => 'Insectes visibles', 'pourri' => 'Pourriture',
    ];
    public const GRAVITES = [1 => 'Très léger', 2 => 'Léger', 3 => 'Modéré', 4 => 'Grave', 5 => 'Critique'];
    private const PHOTO_MAX = 3 * 1024 * 1024; // 3 Mo
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private DeclarationModel $decl;
    private MaladieModel $maladies;

    private SuiviModel $suivis;
    private bool $suiviReinitialise = false;

    public function __construct(PDO $db)
    {
        $this->decl = new DeclarationModel($db);
        $this->maladies = new MaladieModel($db);
        $this->suivis = new SuiviModel($db);
    }

    // ------------------------------------------------------------------ outils

    private function csrfOk(?string $token): bool
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function uploadsDir(): string
    {
        return dirname(__DIR__) . '/uploads';
    }

    private function supprimerPhoto(?string $nom): void
    {
        if ($nom) {
            @unlink($this->uploadsDir() . '/' . basename($nom));
        }
    }

    // ------------------------------------------------------------------ lecture (READ)

    public function listForUser(User $user, string $q = ''): array
    {
        return $this->decl->listForUser($user->getId(), $q);
    }

    public function find(User $user, int $id): ?array
    {
        return $this->decl->find($id, $user->getId());
    }

    /** A2 : maladies probables pour chaque déclaration pas encore diagnostiquée. @return array<int,array> */
    public function suggestions(array $declarations): array
    {
        $out = [];
        foreach ($declarations as $d) {
            if ($d['maladie_id'] === null && $d['symptomes'] !== '') {
                $s = $this->maladies->suggerer((string) $d['plante_slug'], explode(',', (string) $d['symptomes']));
                if ($s) {
                    $out[(int) $d['id']] = $s;
                }
            }
        }
        return $out;
    }

    /** Valeurs par défaut du formulaire de déclaration. */
    public function formDefaults(array $prefs = []): array
    {
        $lieu = Preferences::lieuPour((string) ($prefs['exploitation'] ?? ''));   // Paramètres > Type d'exploitation
        return [
            'plante' => '', 'plante_autre' => '', 'plantation' => '', 'date' => date('Y-m-d'), 'jours' => '',
            'lieu' => in_array($lieu, self::LIEUX, true) ? $lieu : self::LIEUX[0], 'expo' => self::EXPOS[0], 'arrosage' => self::ARROSAGES[0], 'meteo' => self::METEOS[0],
            'partie' => [], 'sympt' => [], 'voisines' => false, 'isolee' => false, 'traitee' => false,
            'gravite' => 3, 'details' => '',
        ];
    }

    /** Valeurs d'une déclaration existante pour pré-remplir le formulaire de modification. */
    public function formValues(array $row): array
    {
        $autre = $row['plante_slug'] === 'autre';
        return [
            'plante' => $autre ? 'Autre plante' : $row['plante'], 'plante_autre' => $autre ? $row['plante'] : '',
            'plantation' => $row['plantation'], 'date' => $row['date_declaration'], 'jours' => $row['jours'],
            'lieu' => $row['lieu'], 'expo' => $row['exposition'], 'arrosage' => $row['arrosage'], 'meteo' => $row['meteo'],
            'partie' => $row['parties'] === '' ? [] : explode(',', $row['parties']),
            'sympt' => $row['symptomes'] === '' ? [] : explode(',', $row['symptomes']),
            'voisines' => (bool) $row['voisines'], 'isolee' => (bool) $row['isolee'], 'traitee' => (bool) $row['traitee'],
            'gravite' => (int) $row['gravite'], 'details' => (string) $row['details'],
        ];
    }

    /** Remet en forme ce que l'utilisateur a saisi (pour réafficher le formulaire après une erreur). */
    public function formFromPost(array $post): array
    {
        $v = $this->formDefaults();
        foreach (['plante', 'plante_autre', 'plantation', 'date', 'jours', 'lieu', 'expo', 'arrosage', 'meteo', 'details'] as $k) {
            $v[$k] = (string) ($post[$k] ?? $v[$k]);
        }
        $v['partie'] = array_map('strval', (array) ($post['partie'] ?? []));
        $v['sympt'] = array_map('strval', (array) ($post['sympt'] ?? []));
        foreach (['voisines', 'isolee', 'traitee'] as $k) {
            $v[$k] = isset($post[$k]);
        }
        $v['gravite'] = (int) ($post['gravite'] ?? 3);
        return $v;
    }

    // ------------------------------------------------------------------ validation commune (CREATE / UPDATE)

    /** @return array{0:string[],1:array,2:?string} [erreurs, données propres, extension de la photo] */
    private function normaliser(array $post, array $files, int $userId, int $exceptId, bool $photoObligatoire): array
    {
        $errors = [];

        $plante = (string) ($post['plante'] ?? '');
        if (!isset(self::PLANTES[$plante])) {
            $errors[] = "Choisis ta plante.";
        }
        $slug = self::PLANTES[$plante][1] ?? 'autre';
        if ($plante === 'Autre plante') {
            $autre = trim((string) ($post['plante_autre'] ?? ''));
            if (mb_strlen($autre) < 2 || mb_strlen($autre) > 60) {
                $errors[] = "Indique le nom de ta plante (2 à 60 caractères).";
            } else {
                $plante = $autre;
            }
        }

        $plantation = (string) ($post['plantation'] ?? '');
        $dateDecl = (string) ($post['date'] ?? '');
        $jours = filter_var($post['jours'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
        if ($jours === false) {
            $errors[] = "Malade depuis combien de jours : il faut au moins 1 jour de maladie (entier entre 1 et 3650).";
        } else {
            $errors = array_merge($errors, ReglesMetier::validerDates($plantation, $dateDecl, $jours));   // R1, R2, R3
        }

        $lieu = (string) ($post['lieu'] ?? '');
        $expo = (string) ($post['expo'] ?? '');
        $arrosage = (string) ($post['arrosage'] ?? '');
        $meteo = (string) ($post['meteo'] ?? '');
        if (!in_array($lieu, self::LIEUX, true) || !in_array($expo, self::EXPOS, true)
            || !in_array($arrosage, self::ARROSAGES, true) || !in_array($meteo, self::METEOS, true)) {
            $errors[] = "Valeur invalide dans les détails de la plante.";
        }
        $gravite = filter_var($post['gravite'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($gravite === false) {
            $errors[] = "Niveau de gravité invalide (1 à 5).";
        }
        $parties = array_values(array_intersect(array_map('strval', (array) ($post['partie'] ?? [])), array_keys(self::PARTIES)));
        $symptomes = array_values(array_intersect(array_map('strval', (array) ($post['sympt'] ?? [])), array_keys(self::SYMPTOMES)));
        if (!$parties) {
            $errors[] = "Coche au moins une partie touchée de la plante.";
        }
        $details = trim((string) ($post['details'] ?? ''));
        if (mb_strlen($details) > 2000) {
            $errors[] = "Les détails sont trop longs (2000 caractères maximum).";
        }

        // Photo
        $ext = null;
        $file = $files['photo'] ?? null;
        $envoyee = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($envoyee) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "La photo n'a pas pu être envoyée.";
            } elseif ($file['size'] > self::PHOTO_MAX) {
                $errors[] = "La photo dépasse 3 Mo.";
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                if (!isset(self::PHOTO_TYPES[$mime])) {
                    $errors[] = "La photo doit être au format JPG, PNG ou WEBP.";
                } else {
                    $ext = self::PHOTO_TYPES[$mime];
                }
            }
        } elseif ($photoObligatoire) {
            $errors[] = "Ajoute une photo de la plante (3 Mo maximum).";
        }

        // R4 : pas de doublon
        if (!$errors && $this->decl->doublonExiste($userId, $plante, $dateDecl, $exceptId)) {
            $errors[] = "Tu as déjà déclaré cette plante à cette date (et elle n'est pas encore guérie).";
        }

        $data = [
            'plante' => $plante, 'plante_slug' => $slug, 'plantation' => $plantation, 'date_declaration' => $dateDecl,
            'jours' => (int) $jours, 'lieu' => $lieu, 'exposition' => $expo, 'arrosage' => $arrosage, 'meteo' => $meteo,
            'parties' => implode(',', $parties), 'symptomes' => implode(',', $symptomes),
            'voisines' => isset($post['voisines']) ? 1 : 0, 'isolee' => isset($post['isolee']) ? 1 : 0,
            'traitee' => isset($post['traitee']) ? 1 : 0, 'gravite' => (int) $gravite,
            'details' => $details !== '' ? $details : null, 'photo' => null,
        ];
        return [$errors, $data, $ext];
    }

    private function enregistrerPhoto(array $file, string $ext): ?string
    {
        $dir = $this->uploadsDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $ext;   // jamais le nom envoyé par l'utilisateur
        return move_uploaded_file($file['tmp_name'], $dir . '/' . $nom) ? $nom : null;
    }

    // ------------------------------------------------------------------ CREATE

    /** @return string[] erreurs (vide = enregistré) */
    public function create(User $user, array $post, array $files): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Réessaie."];
        }
        [$errors, $data, $ext] = $this->normaliser($post, $files, $user->getId(), 0, true);
        if (!$errors && $this->decl->countActives($user->getId()) >= ReglesMetier::MAX_ACTIVES) {   // R5
            $errors[] = "Tu as déjà " . ReglesMetier::MAX_ACTIVES . " déclarations actives. Marque des plantes comme guéries ou supprime-en avant d'en ajouter.";
        }
        if ($errors) {
            return $errors;
        }
        $data['photo'] = $this->enregistrerPhoto($files['photo'], (string) $ext);
        if ($data['photo'] === null) {
            return ["Impossible d'enregistrer la photo."];
        }
        $data['user_id'] = $user->getId();
        $_SESSION['pending_declaration'] = $this->decl->insert($data);   // l'étape « diagnostic » la complétera
        return [];
    }

    // ------------------------------------------------------------------ UPDATE

    /** @return string[] erreurs (vide = modifié) */
    public function update(User $user, int $id, array $post, array $files): array
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Réessaie."];
        }
        $row = $this->decl->find($id, $user->getId());          // R6 : seulement SES déclarations
        if (!$row) {
            return ["Déclaration introuvable."];
        }
        [$errors, $data, $ext] = $this->normaliser($post, $files, $user->getId(), $id, false);
        if ($errors) {
            return $errors;
        }
        if ($ext !== null) {
            $data['photo'] = $this->enregistrerPhoto($files['photo'], $ext);
            if ($data['photo'] === null) {
                return ["Impossible d'enregistrer la photo."];
            }
        }
        $planteChangee = $row['plante_slug'] !== $data['plante_slug'];   // R7
        $this->decl->update($id, $user->getId(), $data, $planteChangee && $row['maladie_id'] !== null);
        if ($ext !== null) {
            $this->supprimerPhoto($row['photo']);
        }
        return [];
    }

    // ------------------------------------------------------------------ DELETE

    public function delete(User $user, array $post): bool
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return false;
        }
        $row = $this->decl->find((int) ($post['id'] ?? 0), $user->getId());     // R6
        if (!$row) {
            return false;
        }
        $this->decl->delete((int) $row['id']);
        $this->supprimerPhoto($row['photo']);
        return true;
    }

    // ------------------------------------------------------------------ diagnostic + statut

    /** Maladies proposées pour la plante d'une déclaration (liste déroulante de « Modifier »). */
    public function maladiesDeLaPlante(array $row): array
    {
        return $this->maladies->all('', (string) $row['plante_slug']);
    }

    /** « Modifier » > maladie : csrf + R7, puis même logique que le diagnostic (autre maladie => le suivi recommence). @return ?string erreur */
    public function changeDisease(User $user, int $id, array $post): ?string
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide. Réessaie.";
        }
        $slug = (string) ($post['maladie_slug'] ?? '');
        if (!$this->setDisease($user, $id, $slug)) {
            return "Choisis une maladie de la liste (elle doit correspondre à ta plante).";
        }
        return null;
    }

    /** Vrai si le dernier setDisease() a changé de maladie et remis le suivi à zéro. */
    public function suiviReinitialise(): bool
    {
        return $this->suiviReinitialise;
    }

    /** Enregistre la maladie choisie (R7 : elle doit appartenir à la plante). Une autre maladie remet le suivi à zéro. */
    public function setDisease(User $user, int $id, string $slug): bool
    {
        $row = $this->decl->find($id, $user->getId());
        $maladie = $this->maladies->findBySlug($slug);
        if (!$row || !$maladie || $maladie['plante_slug'] !== $row['plante_slug']) {
            return false;
        }
        $this->suiviReinitialise = false;
        if ($row['maladie_id'] !== null && (int) $row['maladie_id'] !== (int) $maladie['id']) {
            $this->decl->changerMaladie($id, $user->getId(), (int) $maladie['id']);   // autre maladie => le suivi recommence
            $this->suiviReinitialise = true;
        } else {
            $this->decl->setMaladie($id, $user->getId(), (int) $maladie['id']);
        }
        return true;
    }

    /** R8 + R9. @return ?string message d'erreur (null = statut modifié) */
    public function changeStatus(User $user, array $post): ?string
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $row = $this->decl->find((int) ($post['id'] ?? 0), $user->getId());
        if (!$row) {
            return "Déclaration introuvable.";
        }
        $vers = (string) ($post['statut'] ?? '');
        $histo = $this->suivis->listForDeclaration((int) $row['id']);
        $dernierEtat = $histo ? (string) end($histo)['etat'] : null;
        $err = ReglesMetier::verifierTransition((string) $row['statut'], $vers, $row['maladie_id'] !== null, false, $dernierEtat);
        if ($err === null) {
            $this->decl->setStatut((int) $row['id'], $vers);
        }
        return $err;
    }

    // ------------------------------------------------------------------ BACK OFFICE

    public function adminList(string $statut = '', string $q = ''): array
    {
        return $this->decl->listAll(isset(ReglesMetier::STATUTS[$statut]) ? $statut : '', $q);
    }

    public function adminStats(bool $avecFoyers = true): array
    {
        return [
            'statuts' => $this->decl->statsParStatut(),
            'top' => $this->decl->topMaladies(),
            'alertes' => $avecFoyers ? $this->decl->alertesFoyer() : [],     // A3
        ];
    }

    public function adminChangeStatus(array $post): ?string
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return "Jeton de sécurité invalide.";
        }
        $row = $this->decl->find((int) ($post['id'] ?? 0));
        if (!$row) {
            return "Déclaration introuvable.";
        }
        $err = ReglesMetier::verifierTransition((string) $row['statut'], (string) ($post['statut'] ?? ''), $row['maladie_id'] !== null, true);
        if ($err === null) {
            $this->decl->setStatut((int) $row['id'], (string) $post['statut']);
        }
        return $err;
    }

    public function adminDelete(array $post): bool
    {
        if (!$this->csrfOk($post['csrf_token'] ?? null)) {
            return false;
        }
        $row = $this->decl->find((int) ($post['id'] ?? 0));
        if (!$row) {
            return false;
        }
        $this->decl->delete((int) $row['id']);
        $this->supprimerPhoto($row['photo']);
        return true;
    }
}
