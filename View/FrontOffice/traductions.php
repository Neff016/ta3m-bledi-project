<?php
/*
 * Dictionnaire de traduction de TOUT le site (Français / English / العربية), envoyé au navigateur.
 *  - lang/site.json : textes des pages (menus, boutons, titres, formulaires…)
 *  - lang/ar.php    : traductions arabes déjà utilisées par le module Terrains et Récoltes
 * Utilisé par assets/js/outils-site.js
 */
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$dico = json_decode((string) file_get_contents(__DIR__ . '/lang/site.json'), true) ?: ['fr' => [], 'en' => [], 'ar' => []];
$arabe = require __DIR__ . '/lang/ar.php';
// Les textes avec {variables} sont gérés côté PHP : on garde seulement les textes simples
foreach ($arabe as $fr => $ar) {
    if (strpos($fr, '{') === false && !isset($dico['ar'][$fr])) {
        $dico['ar'][$fr] = $ar;
    }
}
echo 'window.TB_DICO = ' . json_encode($dico, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';';
