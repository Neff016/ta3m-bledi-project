<?php
/*
 * Adresse du site dans le navigateur, par exemple « /ta3m-bledi-project ».
 * Calculée à partir du fichier PHP en cours : marche quel que soit le dossier (site, modules, racine).
 */
if (!function_exists('tb_racine')) {
    function tb_racine(): string
    {
        static $racine = null;
        if ($racine !== null) {
            return $racine;
        }
        $projet  = str_replace('\\', '/', (string) realpath(__DIR__ . '/../../..'));            // dossier du projet sur le disque
        $fichier = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $script  = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $relatif = str_starts_with($fichier, $projet . '/') ? substr($fichier, strlen($projet)) : '';  // ex : /View/FrontOffice/index.php
        $racine  = ($relatif !== '' && str_ends_with($script, $relatif)) ? substr($script, 0, -strlen($relatif)) : '/ta3m-bledi-project';
        return $racine = rtrim($racine, '/');
    }
}
