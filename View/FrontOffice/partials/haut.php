<?php
/*
 * Haut de page commun du module Terrains et Récoltes
 * Variables : $titrePage (texte français), $pageActive (ex : 'mesTerrains.php')
 * Facultatif : $avecCarte (true = charge Leaflet), $cssSupp (liste de fichiers CSS)
 */
require_once __DIR__ . '/../../../Controller/Langue.php';

$menuModule = [
    'tableauDeBord.php'   => ['bi-speedometer2', 'Tableau de bord'],
    'mesTerrains.php'     => ['bi-geo-alt', 'Mes terrains'],
    'terrainsCommunaute.php' => ['bi-people', 'Terrains de la communauté'],
    'mesRecoltes.php'     => ['bi-basket', 'Mes récoltes'],
    '../../index.php?action=plantations' => ['bi-flower1', 'Mes plantations'],   // module Plantation et Suivi
    '../../index.php?action=suivis'      => ['bi-clipboard-check', 'Mes suivis'],
    'recommandation.php'  => ['bi-stars', 'Recommandation IA'],
    'consommationEau.php' => ['bi-droplet', "Consommation d'eau"],
    'bilanEnvironnemental.php' => ['bi-globe2', 'Bilan environnemental'],
];
$pageActive ??= basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="<?= langue() ?>" dir="<?= estRtl() ? 'rtl' : 'ltr' ?>">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= te($titrePage) ?> - Taam Bledi</title>
  <meta name="description" content="<?= te('Taam Bledi : gérez vos terrains et vos récoltes avec la météo, la carte et l’intelligence artificielle.') ?>">
  <meta name="theme-color" content="#2f5d3a">

  <!-- Application installable (PWA) -->
  <link rel="manifest" href="manifest.webmanifest">
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&family=Marcellus:wght@400&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files (Bootstrap RTL pour l'arabe) -->
  <link href="assets/vendor/bootstrap/css/<?= estRtl() ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' ?>" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">

  <?php if (!empty($avecCarte)): ?>
    <!-- Carte : Leaflet + OpenStreetMap -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <?php endif; ?>

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">
  <link href="assets/css/terrains.css" rel="stylesheet">
  <link href="assets/css/terrains-avance.css" rel="stylesheet">
  <?php foreach ($cssSupp ?? [] as $css): ?>
    <link href="<?= e($css) ?>" rel="stylesheet">
  <?php endforeach; ?>

  <!-- Traductions pour les scripts (vide en français) -->
  <script>window.TRAD = <?= estRtl() ? json_encode(dictionnaireArabe(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : '{}' ?>;</script>
</head>

<body class="module-terrains <?= estRtl() ? 'rtl' : '' ?>">

  <?php require __DIR__ . '/entete.php'; ?>

  <!-- Bandeau hors ligne (affiché par assets/js/hors-ligne.js) -->
  <div id="bandeauHorsLigne" class="tb-hors-ligne" hidden>
    <i class="bi bi-wifi-off"></i> <?= te('Vous êtes hors ligne : vos récoltes seront enregistrées sur cet appareil et envoyées au retour d’Internet.') ?>
  </div>

  <main class="main">
