<?php
declare(strict_types=1);
require_once __DIR__ . '/../../modules/dechets/config/bootstrap.php';
Auth::exigerUtilisateur();
(new FrontDechetController())->collecteLourde();
