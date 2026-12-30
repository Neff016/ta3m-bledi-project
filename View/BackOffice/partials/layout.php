<?php
/*
 * Layout des pages Produits & Témoignages du Back Office (Musée).
 * Utilise le même haut et bas de page que tout le Back Office (partials/boHaut.php et boBas.php) :
 * un seul menu de gauche, une seule barre du haut pour tout le site.
 * Variables attendues avant l'include :
 *   $pageTitle   (string)  titre de la page
 *   $activeNav   (string)  'varietes' | 'temoignages'
 *   $contentFile (string)  chemin absolu du fichier de contenu à afficher
 */
$titrePage = $pageTitle ?? 'Taam Bledi';
$boActif   = ['varietes' => 'listeVarietes.php', 'temoignages' => 'listeTemoignages.php'][$activeNav ?? ''] ?? '';

ob_start();
require __DIR__ . '/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());

require $contentFile;

require __DIR__ . '/boBas.php';
