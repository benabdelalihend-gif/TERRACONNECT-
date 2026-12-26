<?php
declare(strict_types=1);

/** Classe mère des modèles : fournit l'accès PDO. */
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }
}
