<?php
declare(strict_types=1);

/*
 * Connexion MySQL du module Ateliers : la même que tout le site Taam Bledi (Config/config.php),
 * pour n'avoir qu'un seul endroit où régler la base de données.
 */
require_once __DIR__ . '/../../../../Config/config.php';

function db(): PDO
{
    return config::getConnexion();
}
