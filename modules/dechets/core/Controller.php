<?php
declare(strict_types=1);

/** Classe mère des contrôleurs : rendu des vues, redirections, CSRF. */
abstract class Controller
{
    protected function render(string $view, array $vars = []): void
    {
        View::render($view, $vars);
    }

    protected function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /** Arrête la requête si le jeton CSRF d'un POST est invalide. */
    protected function checkCsrf(): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            exit('Session expirée ou requête invalide. Rechargez la page et réessayez.');
        }
    }
}
