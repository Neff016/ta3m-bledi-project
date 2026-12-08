<?php
/*
 * BackOffice : modération des témoignages clients
 * Les témoignages "En attente" (ajoutés depuis le FrontOffice) sont validés ici
 * pour apparaître sur la page publique testimonials.html.
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Model/TestimonialModel.php';

requireAdmin();

$filtre = $_GET['statut'] ?? 'tous';
$model  = new TestimonialModel(config::getConnexion());

// Récupération de tous les témoignages puis filtrage par statut
$tous = $model->getAll();
if ($filtre === 'en_attente') {
    $temoignages = array_values(array_filter($tous, fn($t) => $t['status'] !== 'Validé'));
} elseif ($filtre === 'valide') {
    $temoignages = array_values(array_filter($tous, fn($t) => $t['status'] === 'Validé'));
} else {
    $temoignages = $tous;
}

$flash = getFlash();

$pageTitle   = 'Témoignages';
$activeNav   = 'temoignages';
$contentFile = __DIR__ . '/partials/content-temoignages.php';
require __DIR__ . '/partials/layout.php';
