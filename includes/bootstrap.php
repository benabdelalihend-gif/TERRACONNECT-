<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Tunis');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/repository.php';

function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function checkCsrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf(), $token)) { http_response_code(403); exit('Session expirée ou formulaire invalide. Rechargez la page.'); }
}
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function requireRole(string $office): void {
    $role = $_SESSION['role'] ?? null;
    if (!$role || ($office === 'admin' && $role !== 'admin')) redirect('login.php?office=' . $office);
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function takeFlash(): ?array { $value = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $value; }
function safeError(Throwable $error): string {
    if ($error instanceof DomainException) return $error->getMessage();
    if ($error instanceof PDOException && (string) $error->getCode() === '23000') return 'Conflit de données : prévision déjà existante ou relation invalide.';
    error_log((string) $error);
    return 'Une erreur technique est survenue. Vérifiez la configuration ou réessayez.';
}
