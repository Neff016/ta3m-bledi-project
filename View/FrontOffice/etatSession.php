<?php
/*
 * Petit service JSON pour le menu des pages .html : l'utilisateur est-il connecté ?
 * Ne renvoie que le prénom (jamais d'email ni d'identifiant).
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$connecte = false;
if (!empty($_SESSION['user_id'])) {
    $etat = (new UtilisateurController())->validerSession((int) $_SESSION['user_id'], (string) ($_SESSION['session_token'] ?? ''));
    $connecte = $etat['ok'] && time() - (int) ($_SESSION['derniere_activite'] ?? 0) <= DUREE_INACTIVITE;
}
echo json_encode($connecte
    ? ['connecte' => true, 'prenom' => (string) $_SESSION['prenom'], 'admin' => ($_SESSION['role'] ?? '') === 'ADMIN']
    : ['connecte' => false]);
