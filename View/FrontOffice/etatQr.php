<?php
/*
 * ORDINATEUR : appelé toutes les 2 secondes par connexion-qr.js (POST + jeton CSRF)
 * Réponse JSON : EN_ATTENTE, EXPIREE, REFUSEE ou CONNECTE (+ page à ouvrir)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Controller/ConnexionQrController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$repondre = function (array $donnees) { echo json_encode($donnees); exit; };

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $repondre(['statut' => 'ERREUR']);
}
if (!empty($_SESSION['user_id'])) {
    $repondre(['statut' => 'CONNECTE', 'url' => 'profil.php']);
}

$qrC     = new ConnexionQrController();
$jeton   = (string) ($_SESSION['qr_jeton'] ?? '');   // seul CE navigateur connaît le jeton de son QR code
$demande = $jeton !== '' ? $qrC->getParJeton($jeton) : false;

if (!$demande) {
    $repondre(['statut' => 'EXPIREE']);
}
if ($demande['statut'] === 'REFUSEE') {
    $repondre(['statut' => 'REFUSEE']);
}
if ($demande['statut'] === 'VALIDEE') {
    $utilisateurC = new UtilisateurController();
    $idUtilisateur = $qrC->consommer($jeton);
    $user = $idUtilisateur ? $utilisateurC->getUtilisateurActif($idUtilisateur) : false;
    if (!$user) {
        $repondre(['statut' => 'REFUSEE']);
    }
    $repondre(['statut' => 'CONNECTE', 'url' => demarrerSession($utilisateurC, $user, 'QR_CODE')]);
}
if ($demande['statut'] !== 'EN_ATTENTE' || $demande['expiree']) {
    $repondre(['statut' => 'EXPIREE']);
}
$repondre(['statut' => 'EN_ATTENTE']);
