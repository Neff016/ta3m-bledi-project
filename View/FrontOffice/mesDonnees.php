<?php
/*
 * RGPD : « Télécharger mes données »
 * Un fichier JSON avec toutes les données du compte connecté (POST + jeton CSRF vérifié par AuthGuard).
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

$idUtilisateur = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profil.php?onglet=donnees');
    exit;
}

$donnees = (new UtilisateurController())->exporterDonnees($idUtilisateur);
$fichier = 'taam-bledi-mes-donnees-' . date('Y-m-d') . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fichier . '"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
