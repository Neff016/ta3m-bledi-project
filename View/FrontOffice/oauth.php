<?php
/*
 * Départ vers Google ou Apple
 *   oauth.php?fournisseur=google          → se connecter (ou créer son compte)
 *   oauth.php?fournisseur=apple&lier=1    → lier Apple au compte connecté (Centre de sécurité)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/OAuthController.php';

$fournisseur = $_GET['fournisseur'] ?? '';
if (!isset(UtilisateurController::FOURNISSEURS[$fournisseur])) {
    header('Location: connexion.php');
    exit;
}
$nom  = UtilisateurController::FOURNISSEURS[$fournisseur];
$lier = !empty($_GET['lier']);
$idALier = $lier ? requireLogin() : 0;

$oauthC = new OAuthController();
if (!OAuthController::configure($fournisseur)) {
    setFlash("La connexion avec $nom n'est pas encore configurée sur ce serveur (voir Config/oauth.example.php et le README).", 'warning');
    header('Location: ' . ($lier ? 'securite.php' : 'connexion.php'));
    exit;
}
header('Location: ' . $oauthC->urlAutorisation($fournisseur, $idALier));
exit;
