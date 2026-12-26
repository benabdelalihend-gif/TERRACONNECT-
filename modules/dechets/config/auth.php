<?php
declare(strict_types=1);

/**
 * Contrôle d'accès du module Déchets.
 * Il réutilise la session de l'authentification principale (php/index.php) :
 * $_SESSION['user_id'] et $_SESSION['role'] ('user' | 'admin').
 *
 * true  = accès protégé
 * false = accès libre (utile pour une démonstration sans connexion)
 */
const DECHETS_PROTEGER_BACKOFFICE  = true;   // partie ADMINISTRATEUR : rôle « admin » obligatoire
const DECHETS_PROTEGER_FRONTOFFICE = false;  // partie UTILISATEUR : connexion obligatoire si true

/** Page de connexion de l'application principale (relative à la racine du site). */
const DECHETS_LOGIN_PATH = 'php/index.php?action=login';
