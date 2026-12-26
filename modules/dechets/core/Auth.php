<?php
declare(strict_types=1);

/** Accès au module : s'appuie sur la session ouverte par php/index.php (connexion TerraConnect). */
final class Auth
{
    public static function estConnecte(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /** Identifiant du compte connecté (0 si personne n'est connecté). */
    public static function utilisateurId(): int
    {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    public static function estAdmin(): bool
    {
        return self::estConnecte() && ($_SESSION['role'] ?? '') === 'admin';
    }

    /** Back Office : réservé aux administrateurs. */
    public static function exigerAdmin(): void
    {
        if (!DECHETS_PROTEGER_BACKOFFICE || self::estAdmin()) {
            return;
        }
        if (!self::estConnecte()) {
            self::versConnexion();
        }
        http_response_code(403);
        exit('<!DOCTYPE html><meta charset="UTF-8"><title>Accès refusé</title>'
            . '<p style="font:16px sans-serif;padding:2rem">Accès réservé aux administrateurs. '
            . '<a href="' . h(url('frontoffice/dechets.php')) . '">Retour à l\'espace utilisateur</a></p>');
    }

    /** Front Office : connexion obligatoire uniquement si DECHETS_PROTEGER_FRONTOFFICE = true. */
    public static function exigerUtilisateur(): void
    {
        if (DECHETS_PROTEGER_FRONTOFFICE && !self::estConnecte()) {
            self::versConnexion();
        }
    }

    /** Connexion obligatoire (déclarer un déchet = être rattaché à un compte). */
    public static function exigerConnexion(): void
    {
        if (!self::estConnecte()) {
            self::versConnexion();
        }
    }

    private static function versConnexion(): never
    {
        header('Location: ' . url(DECHETS_LOGIN_PATH));
        exit;
    }
}
