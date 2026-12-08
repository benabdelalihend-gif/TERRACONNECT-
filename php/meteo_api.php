<?php
declare(strict_types=1);
require_once __DIR__ . '/../modules/meteo/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function reply(array $data, int $status = 200): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); exit; }
if (empty($_SESSION['user_id'])) reply(['error' => 'Connexion requise.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Allow: GET'); reply(['error' => 'Méthode non autorisée.'], 405); }
$id = validId($_GET['parcelle_id'] ?? null);
$date = $_GET['date_prev'] ?? '';
$activity = $_GET['activite'] ?? '';
if (!$id || !is_string($date) || !validDate($date) || !is_string($activity) || !in_array($activity, ACTIVITES, true)) reply(['error' => 'Paramètres invalides.'], 422);
try {
    $user = meteoUser();
    if (!$user) reply(['error' => 'Connexion requise.'], 401);
    $pdo = db();
    $owner = $user->getRole() === 'admin' ? null : $user->getId();
    if (!findRow($pdo, 'parcelles', $id, $owner)) reply(['error' => 'Parcelle introuvable.'], 404);
    reply(evaluerActiviteSelonMeteo($activity, forecast($pdo, $id, $date)));
} catch (Throwable $error) { error_log((string)$error); reply(['error' => 'Service temporairement indisponible.'], 503); }
