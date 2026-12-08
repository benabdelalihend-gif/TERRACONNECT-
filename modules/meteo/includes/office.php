<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
$page = $office === 'admin' ? 'meteo_admin.php' : 'meteo.php';
$definitions = entities();
$requested = $_GET['module'] ?? 'dashboard';
$module = is_string($requested) && isset($definitions[$requested]) ? $requested : 'dashboard';
try {
    $user = requireRole($office);
    $pdo = db();
    $owner = $office === 'front' ? $user->getId() : null;
    $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $databasePort = $office === 'admin' ? (int) $pdo->query('SELECT @@port')->fetchColumn() : null;
    $parcelles = listRows($pdo, 'parcelles', null, $owner);
} catch (Throwable $error) {
    error_log((string) $error); http_response_code(503);
    exit('Base de données indisponible. Démarrez MySQL, importez modules/meteo/sql/install.sql et vérifiez php/config/database.php.');
}
$ids = array_map(fn($p) => (int) $p['id'], $parcelles);
$selected = validId($_GET['parcelle_id'] ?? null);
$parcel = in_array($selected, $ids, true) ? $selected : ($office === 'front' ? ($ids[0] ?? null) : null);
$activity = $_GET['activite'] ?? '';
$activity = is_string($activity) && in_array($activity, ACTIVITES, true) ? $activity : ACTIVITES[0];
$search = $_GET['q'] ?? '';
$search = is_string($search) && preg_match('//u', $search) && strlen($search) <= 400 ? trim($search) : '';
$requestedPage = validId($_GET['p'] ?? null) ?? 1;
function officeUrl(string $module, ?int $parcel = null, ?int $edit = null, array $extra = []): string {
    global $page;
    return $page . '?' . http_build_query(array_filter(['module' => $module, 'parcelle_id' => $parcel, 'edit' => $edit] + $extra, fn($x) => $x !== null));
}
$errors = []; $formValues = []; $editing = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $entity = $_POST['entity'] ?? '';
    if (!is_string($entity) || !isset($definitions[$entity]) || !in_array($action, ['create', 'update', 'delete', 'ack'], true)) { http_response_code(400); exit('Action invalide.'); }
    $module = $entity;
    $id = validId($_POST['id'] ?? null);
    try {
        if ($action !== 'create' && $id === null) throw new DomainException('Identifiant invalide.');
        if ($action === 'delete') {
            deleteRow($pdo, $entity, $id, $owner);
            flash("Suppression confirmée : meteo_$entity — ID $id.");
            redirect(officeUrl($module, $parcel));
        }
        if ($action === 'ack') {
            if ($entity !== 'alertes') throw new DomainException('Action réservée aux alertes.');
            $alert = findRow($pdo, $entity, $id, $owner);
            if (!$alert) throw new DomainException('Alerte introuvable.');
            $alert['active'] = '0';
            saveRow($pdo, $entity, $alert, $id, $owner, $user->getId());
            flash("Alerte acquittée : meteo_alertes — ID $id."); redirect(officeUrl('alertes', $parcel));
        }
        $editing = $action === 'update' ? $id : null;
        [$formValues, $errors] = validateEntity($entity, $_POST, $ids);
        if (!$errors) {
            $result = saveRow($pdo, $entity, $formValues, $editing, $owner, $user->getId());
            $message = !$editing ? 'Ajout confirmé' : ($result['changed'] ? 'Modification confirmée' : 'Aucune valeur modifiée');
            flash($message . ' : meteo_' . $entity . ' — ID ' . $result['id'] . '.');
            $destination = $office === 'front' || $parcel !== null ? ($entity === 'parcelles' ? $result['id'] : (int)$formValues['parcelle_id']) : null;
            redirect(officeUrl($module, $destination));
        }
    } catch (Throwable $error) {
        $errors['_global'] = safeError($error);
    }
} elseif ($module !== 'dashboard' && isset($_GET['edit'])) {
    $editing = validId($_GET['edit']);
    $formValues = $editing ? (findRow($pdo, $module, $editing, $owner) ?? []) : [];
    if (!$formValues) { flash('Enregistrement introuvable.', 'error'); redirect(officeUrl($module, $parcel)); }
}
// A dashboard recommendation can prefill a new activity, never submit it.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $module === 'planifications' && !$editing) {
    $target = validId($_GET['target_parcelle'] ?? null);
    $date = $_GET['date'] ?? '';
    if ($target !== null && in_array($target, $ids, true) && is_string($date) && validDate($date)) {
        $formValues = ['parcelle_id'=>$target, 'date_prev'=>$date, 'activite'=>$activity];
    }
}
$flash = takeFlash();
$rows = []; $totalRows = 0; $pageNumber = 1; $pageCount = 1;
try {
    if ($module === 'dashboard') {
        require_once __DIR__ . '/dashboard.php';
        $start = new DateTimeImmutable('today');
        $end = $start->modify('+6 days');
        $weather = weatherPeriod($pdo, $parcel, $owner, $start->format('Y-m-d'), $end->format('Y-m-d'));
        $summary = summarizeWeather($weather, $activity);
        $alertData = activeAlerts($pdo, $parcel, $owner);
        $readingsCount = countRows($pdo, 'donnees_climatiques', $parcel, $owner);
        $plansCount = countRows($pdo, 'planifications', $parcel, $owner);
        $lastReading = $parcel !== null ? (listRows($pdo, 'donnees_climatiques', $parcel, $owner, 1)[0] ?? null) : null;
        $recentPlans = listRows($pdo, 'planifications', $parcel, $owner, 5);
    } else {
        $perPage = 15;
        $totalRows = countRows($pdo, $module, $parcel, $owner, $search);
        $pageCount = max(1, (int)ceil($totalRows / $perPage));
        $pageNumber = min($requestedPage, $pageCount);
        $rows = listRows($pdo, $module, $parcel, $owner, $perPage, ($pageNumber - 1) * $perPage, $search);
    }
} catch (Throwable $error) {
    error_log((string)$error); http_response_code(503);
    exit('Impossible de charger les données météo. Vérifiez la connexion et les tables météo.');
}
require __DIR__ . '/views.php';
