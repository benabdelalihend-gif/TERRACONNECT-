<?php
declare(strict_types=1);

/**
 * Amorçage du module Déchets (MVC) : configuration, autoload des classes,
 * helpers d'URL. À inclure en tête de chaque point d'entrée
 * (frontoffice/dechets/*.php  et  backoffice/{dechets,traitements,categories}/*.php).
 *
 * Arborescence : <racine>/modules/dechets/config/bootstrap.php
 *                racine = dossier « terraconnect » (3 niveaux au-dessus de ce fichier)
 */
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = dirname(__DIR__) . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// URL de base du site (ex. /terraconnect), calculée depuis la racine web
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', (string)realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')));
    $appRoot = str_replace('\\', '/', dirname(__DIR__, 3));
    define('BASE_URL', ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
        ? substr($appRoot, strlen($docRoot))
        : '/terraconnect');
}

/** URL (depuis la racine web) d'une page ou d'un fichier du site. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL d'une ressource propre au module (CSS / JS) : modules/dechets/assets/... */
function asset(string $path): string
{
    return url('modules/dechets/assets/' . ltrim($path, '/'));
}
