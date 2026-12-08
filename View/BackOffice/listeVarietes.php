<?php
/*
 * BackOffice : liste des variétés (produits)
 * Le prix est saisi ici par l'admin — il est utilisé par l'adoption de graines (FrontOffice).
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Model/VarietyModel.php';

requireAdmin();

$recherche = trim($_GET['q'] ?? '');
$cat       = $_GET['cat'] ?? 'Tous';
$varieties = (new VarietyModel(config::getConnexion()))->getAll($cat, $recherche);
$flash     = getFlash();

$pageTitle   = 'Variétés';
$activeNav   = 'varietes';
$contentFile = __DIR__ . '/partials/content-varietes.php';
require __DIR__ . '/partials/layout.php';
