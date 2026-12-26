<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Tunis');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; font-src 'self' https://cdnjs.cloudflare.com; img-src 'self' data:");
if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
require_once __DIR__ . '/../../../php/config/database.php';
require_once __DIR__ . '/../../../php/models/User.php';
require_once __DIR__ . '/../../../php/controllers/AuthController.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/repository.php';
function db(): PDO { static $pdo; return $pdo ??= getDatabase(); }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function meteoPrefs(): array {
    static $p = null;
    if ($p === null) { require_once __DIR__ . '/../../../php/models/Preferences.php'; $p = Preferences::pour(db(), (int)($_SESSION['user_id'] ?? 0)); }
    return $p;
}
function csrf(): string { return $_SESSION['meteo_csrf'] ??= bin2hex(random_bytes(32)); }
function checkCsrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf(), $token)) { http_response_code(403); exit('Formulaire invalide. Rechargez la page.'); }
}
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function meteoUser(): ?User {
    if (empty($_SESSION['user_id'])) return null;
    $user = (new AuthController(db()))->currentUser();
    if ($user) $_SESSION['last_activity'] = time();
    return $user;
}
function requireRole(string $office): User {
    $user = meteoUser();
    if (!$user) redirect('index.php?action=login');
    if ($office === 'admin' && $user->getRole() !== 'admin') { http_response_code(403); exit('Accès administrateur requis.'); }
    return $user;
}
function flash(string $message, string $type = 'success'): void { $_SESSION['meteo_flash'] = [$message, $type]; }
function takeFlash(): ?array { $value = $_SESSION['meteo_flash'] ?? null; unset($_SESSION['meteo_flash']); return $value; }
function safeError(Throwable $error): string {
    if ($error instanceof DomainException) return $error->getMessage();
    if ($error instanceof PDOException && (string)$error->getCode() === '23000') return 'Conflit de données : prévision déjà existante ou relation invalide.';
    error_log((string)$error);
    return 'Une erreur technique est survenue. Vérifiez l’installation du module météo.';
}
