<?php
declare(strict_types=1);

/** Rendu des vues situées dans /views. */
final class View
{
    public static function render(string $view, array $vars = []): void
    {
        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($file)) {
            http_response_code(404);
            exit('Vue introuvable : ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8'));
        }
        extract($vars, EXTR_SKIP);
        require $file;
    }

    /** Inclut un fragment de vue (partial). */
    public static function partial(string $view, array $vars = []): void
    {
        self::render($view, $vars);
    }
}
