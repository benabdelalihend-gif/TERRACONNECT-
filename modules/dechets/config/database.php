<?php
declare(strict_types=1);

// Connexion MySQL du module Déchets : base « terraconnect » (la même que php/config/database.php).

// Même session que php/index.php (connexion TerraConnect) : mêmes réglages de cookie.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

const DB_HOST = 'localhost';   // identique à php/config/database.php
const DB_NAME = 'terraconnect';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function getPDO(): PDO
{
    require_once __DIR__ . '/../core/Database.php';
    return Database::getConnection();
}

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
