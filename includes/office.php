<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
requireRole($office);
$page = $office === 'admin' ? 'admin.php' : 'index.php';
$definitions = entities();
$requested = $_GET['module'] ?? 'dashboard';
$module = is_string($requested) && isset($definitions[$requested]) ? $requested : 'dashboard';
try {
    $pdo = db();
    $parcelles = listRows($pdo, 'parcelles');
} catch (Throwable $error) {
    error_log((string) $error); http_response_code(503);
    exit('Base de données indisponible. Démarrez MySQL, importez database.sql et vérifiez config/db.php.');
}
$ids = array_map(fn($p) => (int) $p['id'], $parcelles);
$selected = validId($_GET['parcelle_id'] ?? null);
$parcel = $office === 'front' ? (in_array($selected, $ids, true) ? $selected : ($ids[0] ?? null)) : null;
function officeUrl(string $module, ?int $parcel = null, ?int $edit = null): string {
    global $page;
    return $page . '?' . http_build_query(array_filter(['module' => $module, 'parcelle_id' => $parcel, 'edit' => $edit], fn($x) => $x !== null));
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
            deleteRow($pdo, $entity, $id); flash('Enregistrement supprimé.');
            redirect(officeUrl($module, $parcel));
        }
        if ($action === 'ack') {
            if ($entity !== 'alertes' || !findRow($pdo, $entity, $id)) throw new DomainException('Alerte introuvable.');
            query($pdo, 'UPDATE alertes SET active=0 WHERE id=:id', ['id' => $id]);
            flash('Alerte acquittée.'); redirect(officeUrl('alertes', $parcel));
        }
        $editing = $action === 'update' ? $id : null;
        [$formValues, $errors] = validateEntity($entity, $_POST, $ids);
        if (!$errors) {
            saveRow($pdo, $entity, $formValues, $editing);
            flash($editing ? 'Modification enregistrée.' : 'Enregistrement ajouté.');
            $destination = $office === 'front' && $entity !== 'parcelles' ? (int) $formValues['parcelle_id'] : $parcel;
            redirect(officeUrl($module, $destination));
        }
    } catch (Throwable $error) {
        $errors['_global'] = safeError($error);
    }
} elseif ($module !== 'dashboard' && isset($_GET['edit'])) {
    $editing = validId($_GET['edit']);
    $formValues = $editing ? (findRow($pdo, $module, $editing) ?? []) : [];
    if (!$formValues) { flash('Enregistrement introuvable.', 'error'); redirect(officeUrl($module, $parcel)); }
}
$flash = takeFlash();
$rows = $module === 'dashboard' ? [] : listRows($pdo, $module, $parcel);
$weather = listRows($pdo, 'previsions', $parcel);
$alerts = array_values(array_filter(listRows($pdo, 'alertes', $parcel), fn($a) => (int) $a['active'] === 1));
$readings = listRows($pdo, 'donnees_climatiques', $parcel);
$plans = listRows($pdo, 'planifications', $parcel);
$future = array_values(array_filter($weather, fn($w) => $w['date_prev'] >= date('Y-m-d')));
require __DIR__ . '/views.php';
