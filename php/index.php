<?php
declare(strict_types=1);

// ==============================================================
// 1. Configuration sécurisée de la session (5.5)
// ==============================================================
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');   // cookie invisible pour JavaScript
ini_set('session.cookie_samesite', 'Lax'); // limite l'envoi du cookie depuis un site tiers
// Si le site est servi en HTTPS, décommente la ligne suivante (7.5) :
// ini_set('session.cookie_secure', '1');
session_start();

// ==============================================================
// 2. Expiration de la session après 30 min d'inactivité (5.5)
// ==============================================================
$sessionExpired = false;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $sessionExpired = true;
}
// Le sondage automatique de la cloche ne prolonge pas la session (sinon elle n'expirerait jamais).
if (!empty($_SESSION['user_id']) && ($_GET['action'] ?? '') !== 'api_notifications') {
    $_SESSION['last_activity'] = time();
}

// ==============================================================
// 3. En-têtes HTTP de sécurité (7.5)
// ==============================================================
header('X-Frame-Options: DENY');            // anti clickjacking
header('X-Content-Type-Options: nosniff');  // empêche le MIME-sniffing
header('Referrer-Policy: strict-origin-when-cross-origin');
// Limite les sources chargeables (2e barrière contre le XSS).
// cdnjs est autorisé uniquement pour les icônes Font Awesome du design.
header("Content-Security-Policy: default-src 'self'; "
     . "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
     . "font-src 'self' https://cdnjs.cloudflare.com; "
     . "img-src 'self' data:");

// ==============================================================
// 4. Dépendances
// ==============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DeclarationController.php';
require_once __DIR__ . '/controllers/MaladieController.php';
require_once __DIR__ . '/controllers/SuiviController.php';
require_once __DIR__ . '/controllers/SettingsController.php';
require_once __DIR__ . '/controllers/MessageController.php';

$db = getDatabase();
$authController = new AuthController($db);
$declarationController = new DeclarationController($db);
$maladieController = new MaladieController($db);
$suiviController = new SuiviController($db);
$settingsController = new SettingsController($db); // crée la table user_settings si besoin
$messageController = new MessageController($db);     // crée les tables messages et notif_lues si besoin

// Message « flash » : affiché une seule fois après une redirection
function flash(string $type, string $text): void
{
    $_SESSION['flash'] = [$type, $text];
}
function takeFlash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ==============================================================
// 5. Routage
// ==============================================================
$action = $_GET['action'] ?? 'login';
$errors = [];
$old    = [];

switch ($action) {
    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->register($_POST);
            if (!$errors) {
                header('Location: index.php?action=login&registered=1');
                exit;
            }
            $old = [
                'username' => (string) ($_POST['username'] ?? ''),
                'email'    => (string) ($_POST['email'] ?? ''),
            ];
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/register.php';
        break;

    case 'login':
        if ($authController->currentUser() !== null) {
            header('Location: index.php?action=profil');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            if (!$errors) {
                header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_home' : 'profil'));
                exit;
            }
            $old = ['email' => (string) ($_POST['email'] ?? '')];
        }
        $registered = isset($_GET['registered']);
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/login.php';
        break;

    case 'dashboard':
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/dashboard.php';
        break;

    case 'admin':
        $user = $authController->requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['form'] ?? '', ['role', 'delete', 'edit'], true)) {
            $f = $_POST['form'];
            $err = $f === 'role' ? $authController->adminSetRole($user, $_POST)
                 : ($f === 'edit' ? $authController->adminUpdateUser($user, $_POST) : $authController->adminDeleteUser($user, $_POST));
            flash($err === null ? 'ok' : 'err', $err ?? ($f === 'role' ? 'Rôle modifié.' : ($f === 'edit' ? 'Utilisateur modifié.' : 'Utilisateur supprimé.')));
            header('Location: index.php?action=admin');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->createUserByAdmin($_POST);
            if (!$errors) {
                // Post/Redirect/Get : on recharge la page pour relire la base
                header('Location: index.php?action=admin&added=1');
                exit;
            }
            $old = [
                'username' => (string) ($_POST['username'] ?? ''),
                'email'    => (string) ($_POST['email'] ?? ''),
                'role'     => (string) ($_POST['role'] ?? 'user'),
            ];
        }
        $added = isset($_GET['added']);
        $flash = takeFlash();
        $users = $authController->getAllUsers(); // lu APRÈS l'insertion
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/admin.php';
        break;

    case 'admin_home':                                                   // BACK OFFICE : tableau de bord (tout au même endroit)
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        $stats = $declarationController->adminStats(false);
        $dernieres = array_slice($declarationController->adminList(), 0, 8);
        $alertesSuivi = $suiviController->adminAlertes();
        $statsSuivi = $suiviController->adminStats();
        $nbUsers = count($authController->getAllUsers());
        $nbMaladies = count($maladieController->all());
        require __DIR__ . '/views/admin_home.php';
        break;

    case 'admin_declarations':                                           // BACK OFFICE : déclarations (JOIN users + maladies)
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['form'] ?? '') === 'delete') {
                $ok = $declarationController->adminDelete($_POST);
                flash($ok ? 'ok' : 'err', $ok ? 'Déclaration supprimée.' : 'Suppression impossible.');
            } else {
                $err = $declarationController->adminChangeStatus($_POST);
                flash($err === null ? 'ok' : 'err', $err ?? 'Statut mis à jour.');
            }
            header('Location: index.php?action=admin_declarations');
            exit;
        }
        $filtreStatut = (string) ($_GET['statut'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $declarations = $declarationController->adminList($filtreStatut, $q);
        $stats = $declarationController->adminStats();
        $flash = takeFlash();
        require __DIR__ . '/views/admin_declarations.php';
        break;

    case 'admin_suivi_csv':                                              // BACK OFFICE : export CSV des suivis
        $authController->requireRole('admin');
        $suiviController->exportCsv();
        exit;

    case 'admin_maladies':                                               // BACK OFFICE : CRUD maladies (liste + création + suppression)
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        $errors = [];
        $old = $maladieController->defaults();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['form'] ?? '') === 'delete') {
                $err = $maladieController->delete($_POST);
                flash($err === null ? 'ok' : 'err', $err ?? 'Maladie supprimée.');
                header('Location: index.php?action=admin_maladies');
                exit;
            }
            $errors = $maladieController->create($_POST);
            if (!$errors) {
                flash('ok', 'Maladie ajoutée au catalogue.');
                header('Location: index.php?action=admin_maladies');
                exit;
            }
            $old = $maladieController->fromPost($_POST);
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $filtrePlante = (string) ($_GET['plante'] ?? '');
        $maladies = $maladieController->all($q, $filtrePlante);
        $flash = takeFlash();
        require __DIR__ . '/views/admin_maladies.php';
        break;

    case 'admin_maladie_edit':                                           // BACK OFFICE : modification d'une maladie
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        $id = (int) ($_GET['id'] ?? 0);
        $maladie = $maladieController->find($id);
        if (!$maladie) {
            header('Location: index.php?action=admin_maladies');
            exit;
        }
        $errors = [];
        $old = $maladie;
        $old['symptomes'] = $maladie['symptomes'] === '' ? [] : explode(',', $maladie['symptomes']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $maladieController->update($id, $_POST);
            if (!$errors) {
                flash('ok', 'Maladie modifiée.');
                header('Location: index.php?action=admin_maladies');
                exit;
            }
            $old = $maladieController->fromPost($_POST);
        }
        require __DIR__ . '/views/admin_maladie_edit.php';
        break;

    case 'profil':
        $user = $authController->requireLogin();
        $errors = [];
        $pwdErrors = [];
        $photoErrors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (in_array($_POST['form'] ?? '', ['photo', 'photo_remove'], true)) {
                $photoErrors = $_POST['form'] === 'photo' ? $authController->updatePhoto($user, $_POST, $_FILES) : $authController->removePhoto($user, $_POST);
                if (!$photoErrors) { header('Location: index.php?action=profil&photo=' . ($_POST['form'] === 'photo' ? '1' : '2') . '#photo'); exit; }
            } elseif (($_POST['form'] ?? '') === 'password') {
                $pwdErrors = $authController->changePassword($user, $_POST);
                if (!$pwdErrors) { header('Location: index.php?action=profil&pwd=1'); exit; }
            } else {
                $errors = $authController->updateProfile($user, $_POST);
                if (!$errors) { header('Location: index.php?action=profil&saved=1'); exit; }
                $old = [
                    'username' => (string) ($_POST['username'] ?? ''),
                    'email'    => (string) ($_POST['email'] ?? ''),
                ];
            }
        }
        $saved = isset($_GET['saved']);
        $pwdOk = isset($_GET['pwd']);
        $photoOk = (string) ($_GET['photo'] ?? '');
        $user = $authController->currentUser(); // relu depuis la base
        $csrfToken = $authController->getCsrfToken();
        // Badges : calculés d'après les vraies déclarations de l'utilisateur
        $stBadge = $db->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(statut = 'guerie'), 0) AS guerries FROM declarations WHERE user_id = :u");
        $stBadge->execute(['u' => $user->getId()]);
        $rowBadge = $stBadge->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'guerries' => 0];
        $nbDeclarations = (int) $rowBadge['total'];
        $nbGuerries = (int) $rowBadge['guerries'];
        require __DIR__ . '/views/profil.php';
        break;

    case 'parametres':                                                   // FRONT OFFICE : préférences de l'utilisateur
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        $errors = [];
        $delError = null;
        $profilErrors = [];
        $old = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['form'] ?? '') === 'profile') {                  // nom d'utilisateur + e-mail -> table users
                $profilErrors = $authController->updateProfile($user, $_POST);
                if (!$profilErrors) {
                    header('Location: index.php?action=parametres&profil=1#compte');
                    exit;
                }
                $old = ['username' => (string) ($_POST['username'] ?? ''), 'email' => (string) ($_POST['email'] ?? '')];
            } elseif (($_POST['form'] ?? '') === 'delete_account') {
                $delError = $authController->deleteOwnAccount($user, $_POST);
                if ($delError === null) {
                    $_SESSION = [];
                    session_destroy();
                    header('Location: index.php?action=login');
                    exit;
                }
            } else {
                [$errors, $vals] = $settingsController->save($user, $_POST);
                if (!$errors) {
                    header('Location: index.php?action=parametres&saved=1');
                    exit;
                }
            }
        }
        $user = $authController->currentUser() ?? $user;                 // relu depuis la base (nom à jour)
        $settings = isset($vals) ? $vals : $settingsController->get($user);
        $plantesListe = $settingsController->plantes();
        $saved = isset($_GET['saved']);
        $profilOk = isset($_GET['profil']);
        require __DIR__ . '/views/parametres.php';
        break;

    case 'parametres_export':                                            // export CSV de MES données
        $user = $authController->requireLogin();
        $settingsController->exportCsv($user);
        exit;

    case 'plantes':
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        $errors = [];
        $old = $declarationController->formDefaults($settingsController->get($user));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form = (string) ($_POST['form'] ?? '');
            if ($form === 'delete') {                                   // DELETE
                $declarationController->delete($user, $_POST);
                header('Location: index.php?action=plantes&deleted=1');
                exit;
            }
            if ($form === 'statut') {                                   // changement de statut (règles R8, R9)
                $err = $declarationController->changeStatus($user, $_POST);
                flash($err === null ? 'ok' : 'err', $err ?? 'Statut mis à jour.');
                if (($_POST['retour'] ?? '') === 'suivi') {              // bouton « Reprendre le suivi »
                    header('Location: index.php?action=suivi&id=' . (int) ($_POST['id'] ?? 0));
                    exit;
                }
                header('Location: index.php?action=plantes#liste');
                exit;
            }
            $errors = $declarationController->create($user, $_POST, $_FILES);   // CREATE
            if (!$errors) {
                // Étape 2 : on envoie l'utilisateur choisir la maladie de SA plante
                $d = $declarationController->find($user, (int) ($_SESSION['pending_declaration'] ?? 0));
                $slug = $d ? rawurlencode((string) $d['plante_slug']) : '';
                header('Location: ../frontoffice/diagnostic.html#' . $slug);
                exit;
            }
            $old = $declarationController->formFromPost($_POST);        // on garde ce qui a été saisi
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $declarations = $declarationController->listForUser($user, $q);   // READ : SEULEMENT les siennes (JOIN maladies)
        $suggestions = $declarationController->suggestions($declarations);  // A2
        $flash = takeFlash();
        $declared = isset($_GET['declared']);
        $deleted  = isset($_GET['deleted']);
        $last = $declared ? $declarationController->find($user, (int) ($_SESSION['last_declared'] ?? 0)) : null;
        require __DIR__ . '/views/plantes.php';
        break;

    case 'plante_edit':                                                  // UPDATE
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        $q = '';
        $id = (int) ($_GET['id'] ?? 0);
        $row = $declarationController->find($user, $id);
        if (!$row) {
            header('Location: index.php?action=plantes');
            exit;
        }
        $errors = [];
        $old = $declarationController->formValues($row);
        $maladiesPlante = $declarationController->maladiesDeLaPlante($row);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'maladie') {   // changer la maladie
            $err = $declarationController->changeDisease($user, $id, $_POST);
            if ($err === null) {
                flash('ok', $declarationController->suiviReinitialise()
                    ? 'Maladie changée : le suivi recommence au jour 1, comme une nouvelle déclaration.'
                    : 'Maladie enregistrée.');
                header('Location: index.php?action=traitement&id=' . $id);
                exit;
            }
            $errors = [$err];
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $declarationController->update($user, $id, $_POST, $_FILES);
            if (!$errors) {
                flash('ok', 'Ta déclaration a bien été modifiée.');
                header('Location: index.php?action=plantes#liste');
                exit;
            }
            $old = $declarationController->formFromPost($_POST);
        }
        require __DIR__ . '/views/plante_edit.php';
        break;

    case 'suivi':
        // Suivi du traitement : SEULEMENT les plantes déclarées par cet utilisateur
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {                    // enregistrer le suivi du jour (S1 à S5)
            $errs = $suiviController->add($user, $_POST);
            flash($errs ? 'err' : 'ok', $errs ? implode(' ', $errs) : 'Suivi enregistré.');
            header('Location: index.php?action=suivi&id=' . (int) ($_POST['id'] ?? 0) . '#plante-' . (int) ($_POST['id'] ?? 0));
            exit;
        }
        $declarations = $declarationController->listForUser($user);
        $historiques = $suiviController->historiques($declarations);
        $selection = (int) ($_GET['id'] ?? 0);
        $flash = takeFlash();
        $emojis = [];
        foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]) {
            $emojis[$slug] = $emoji;
        }
        require __DIR__ . '/views/suivi.php';
        break;

    case 'traitement':
        // Fiche de traitement : lue dans la table `maladies` pour la maladie choisie sur SA déclaration
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        $id = (int) ($_GET['id'] ?? ($_SESSION['pending_declaration'] ?? 0));
        $d = $declarationController->find($user, $id);
        if (!$d) {
            header('Location: index.php?action=plantes');
            exit;
        }
        $m = $d['maladie_slug'] ? $maladieController->findBySlug((string) $d['maladie_slug']) : null;
        if (!$m) {                                                      // pas encore de diagnostic : on y retourne
            header('Location: index.php?action=diagnostic&id=' . $id);
            exit;
        }
        $flash = takeFlash();
        $emojis = [];
        foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]) {
            $emojis[$slug] = $emoji;
        }
        require __DIR__ . '/views/traitement.php';
        break;

    case 'admin_suivi':                                                  // BACK OFFICE : suivi du traitement (JOIN users + maladies + suivis)
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $declId = $suiviController->adminDelete($_POST);
            flash($declId !== null ? 'ok' : 'err', $declId !== null ? 'Suivi supprimé.' : 'Suppression impossible.');
            header('Location: index.php?action=admin_suivi' . ($declId ? '&id=' . $declId : ''));
            exit;
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $filtre = (string) ($_GET['filtre'] ?? '');
        $lignes = $suiviController->adminOverview($q, $filtre);
        $alertes = $suiviController->adminAlertes();         // S6 : toujours sur l'ensemble des suivis
        $stats = $suiviController->adminStats();
        $detail = null;
        $historique = [];
        if (isset($_GET['id'])) {
            [$detail, $historique] = $suiviController->adminDetail((int) $_GET['id']);
        }
        $flash = takeFlash();
        require __DIR__ . '/views/admin_suivi.php';
        break;

    case 'diagnostic':
        // Reprendre l'étape 2 pour une déclaration « À diagnostiquer »
        $user = $authController->requireLogin();
        $d = $declarationController->find($user, (int) ($_GET['id'] ?? 0));
        if (!$d) {
            header('Location: index.php?action=plantes');
            exit;
        }
        $_SESSION['pending_declaration'] = (int) $d['id'];
        header('Location: ../frontoffice/diagnostic.html#' . rawurlencode((string) $d['plante_slug']));
        exit;

    case 'diagnostic_retour':
        // « Retour à la déclaration » depuis la page de diagnostic : formulaire de modification de la déclaration en cours
        $authController->requireLogin();
        $id = (int) ($_SESSION['pending_declaration'] ?? 0);
        header('Location: ' . ($id > 0 ? 'index.php?action=plante_edit&id=' . $id : 'index.php?action=plantes'));
        exit;

    case 'diagnostic_choix':
        // Clic sur « C'est ma plante » : la maladie est enregistrée, puis on ouvre le TRAITEMENT
        // (mode d'emploi, conseils d'utilisation du médicament, bouton vers le suivi)
        $user = $authController->requireLogin();
        $id = (int) ($_SESSION['pending_declaration'] ?? 0);
        $slug = (string) ($_GET['slug'] ?? '');
        if ($id > 0 && $declarationController->setDisease($user, $id, $slug)) {
            $_SESSION['last_declared'] = $id;
            if ($declarationController->suiviReinitialise()) {
                flash('ok', 'Maladie changée : le suivi recommence au jour 1, comme une nouvelle déclaration.');
            }
            header('Location: index.php?action=traitement&id=' . $id);
            exit;
        }
        header('Location: index.php?action=plantes');
        exit;

    case 'api_notifications':                                            // JSON : cloche + enveloppe (toutes les pages)
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $user = $authController->currentUser();
        if ($user === null) {
            http_response_code(401);
            echo json_encode(['erreur' => 'Connexion requise.']);
            exit;
        }
        $authController->getCsrfToken();
        echo json_encode($messageController->barre($user), JSON_UNESCAPED_UNICODE);
        exit;

    case 'api_notifications_lire':                                       // JSON : marquer une / toutes les notifications lues
        header('Content-Type: application/json; charset=utf-8');
        $user = $authController->currentUser();
        if ($user === null || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code($user === null ? 401 : 405);
            echo json_encode(['erreur' => 'Requête refusée.']);
            exit;
        }
        $ok = $messageController->marquerNotifsLues($user, $_POST);
        http_response_code($ok ? 200 : 403);
        echo json_encode(['ok' => $ok]);
        exit;

    case 'messages':                                                     // FRONT OFFICE : messagerie avec l'administration
        $user = $authController->requireLogin();
        $csrfToken = $authController->getCsrfToken();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['form'] ?? '') === 'repondre') {
                $errs = $messageController->repondreUser($user, $_POST);
                flash($errs ? 'err' : 'ok', $errs ? implode(' ', $errs) : 'Réponse envoyée.');
                header('Location: index.php?action=messages&id=' . (int) ($_POST['racine'] ?? 0));
                exit;
            }
            [$errs, $nouveau] = $messageController->nouveauUser($user, $_POST);
            if ($errs) {
                $old = ['sujet' => (string) ($_POST['sujet'] ?? ''), 'corps' => (string) ($_POST['corps'] ?? '')];
                $errors = $errs;
            } else {
                flash('ok', 'Message envoyé à l\'administration.');
                header('Location: index.php?action=messages&id=' . $nouveau);
                exit;
            }
        }
        $conversations = $messageController->conversationsUser($user);
        $ouverte = isset($_GET['id']) ? $messageController->ouvrir($user, (int) $_GET['id']) : null;
        $flash = takeFlash();
        require __DIR__ . '/views/messages.php';
        break;

    case 'admin_messages':                                               // BACK OFFICE : messagerie
        $user = $authController->requireRole('admin');
        $csrfToken = $authController->getCsrfToken();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['form'] ?? '') === 'repondre') {
                $errs = $messageController->repondreAdmin($user, $_POST);
                flash($errs ? 'err' : 'ok', $errs ? implode(' ', $errs) : 'Réponse envoyée.');
                header('Location: index.php?action=admin_messages&id=' . (int) ($_POST['racine'] ?? 0));
                exit;
            }
            [$errs, $nb, $racine] = $messageController->nouveauAdmin($user, $_POST);
            if ($errs) {
                $old = ['destinataire' => (string) ($_POST['destinataire'] ?? ''), 'sujet' => (string) ($_POST['sujet'] ?? ''), 'corps' => (string) ($_POST['corps'] ?? '')];
                $errors = $errs;
            } else {
                flash('ok', $nb > 1 ? "Annonce envoyée à $nb utilisateurs." : 'Message envoyé.');
                header('Location: index.php?action=admin_messages' . ($racine ? '&id=' . $racine : ''));
                exit;
            }
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $conversations = $messageController->conversationsAdmin($q);
        $ouverte = isset($_GET['id']) ? $messageController->ouvrir($user, (int) $_GET['id']) : null;
        $destinataires = $messageController->utilisateurs();
        $flash = takeFlash();
        require __DIR__ . '/views/admin_messages.php';
        break;

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $authController->logout($_POST);
            header('Location: ../index.html');
            exit;
        }
        // GET (lien « Déconnexion » des pages statiques) : page de confirmation avec jeton CSRF
        $csrf = htmlspecialchars($authController->getCsrfToken(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Déconnexion</title>'
           . '<link rel="stylesheet" href="../css/style.css"></head><body style="display:grid;place-items:center;min-height:100vh">'
           . '<form method="post" action="index.php?action=logout" style="text-align:center">'
           . '<p>Voulez-vous vous déconnecter ?</p><input type="hidden" name="csrf_token" value="' . $csrf . '">'
           . '<button type="submit" class="bouton">Se déconnecter</button> <a href="index.php?action=plantes">Annuler</a></form></body></html>';
        exit;

    default:
        http_response_code(404);
        echo '404 - Page not found.';
}
