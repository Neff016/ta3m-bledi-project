<?php
/*
 * Retour de Google ou Apple (adresse à déclarer chez le fournisseur)
 *  - Google revient en GET  : ?code=…&state=…
 *  - Apple revient en POST  : code, state, user (form_post, envoyé depuis appleid.apple.com)
 *    → on vérifie tout de suite, puis on redirige en GET avec un résultat signé (2 minutes),
 *      pour retrouver la session de l'utilisateur (le cookie de session n'est pas envoyé sur un POST d'un autre site).
 *    → le résultat n'est accepté qu'une fois, et seulement dans le navigateur qui a commencé la connexion
 *      (son nonce a été gardé en session par oauth.php).
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    define('OAUTH_RETOUR', true);          // pas de session ni de jeton CSRF sur ce POST : le « state » signé les remplace
}
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/OAuthController.php';
require_once __DIR__ . '/../../Controller/SecuriteController.php';

$oauthC = new OAuthController();

/* ---------- Apple : POST → résultat signé → GET ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $infos = isset($_POST['error'])
        ? ['ok' => false, 'erreur' => 'Connexion avec Apple annulée.']
        : $oauthC->traiterRetour((string) ($_POST['code'] ?? ''), (string) ($_POST['state'] ?? ''), $_POST['user'] ?? null);
    $infos['t'] = time();
    header('Location: oauthRetour.php?resultat=' . urlencode(OAuthController::signer($infos)), true, 303);
    exit;
}

/* ---------- GET ---------- */
if (isset($_GET['resultat'])) {                             // suite du retour Apple
    $infos = OAuthController::lireSigne((string) $_GET['resultat'], 120);
    $nonce = (string) ($infos['nonce'] ?? '');
    if ($infos && !empty($infos['ok']) && !isset($_SESSION['oauth_apple'][$nonce])) {
        $infos = ['ok' => false, 'erreur' => 'Demande de connexion expirée ou déjà utilisée. Recommencez.'];
    } elseif (!$infos) {
        $infos = ['ok' => false, 'erreur' => 'Demande de connexion expirée ou invalide. Recommencez.'];
    }
    unset($_SESSION['oauth_apple'][$nonce]);                // usage unique
} elseif (isset($_GET['error'])) {                          // l'utilisateur a annulé chez Google
    $infos = ['ok' => false, 'erreur' => 'Connexion annulée.'];
} else {                                                    // Google
    $infos = $oauthC->traiterRetour((string) ($_GET['code'] ?? ''), (string) ($_GET['state'] ?? ''));
}

$methode = ($infos['fournisseur'] ?? '') === 'apple' ? 'APPLE' : 'GOOGLE';
$retourEchec = !empty($infos['lier']) ? 'securite.php' : 'connexion.php';

if (!$infos['ok']) {
    (new SecuriteController())->enregistrerEchec(null, '', $methode, 'ECHEC_FOURNISSEUR', '');
    setFlash($infos['erreur'], 'danger');
    header('Location: ' . $retourEchec);
    exit;
}

$compte = $oauthC->resoudreCompte($infos, !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null);
$nomF = UtilisateurController::FOURNISSEURS[$infos['fournisseur']];

if (!$compte['ok']) {
    (new SecuriteController())->enregistrerEchec($compte['user'] ?? null, $infos['email'], $methode,
                                                 $compte['motif'] ?? 'ECHEC_FOURNISSEUR', '');
    setFlash($compte['erreur'], 'danger');
    header('Location: ' . $retourEchec);
    exit;
}

// Lien demandé depuis le Centre de sécurité : on reste connecté, rien d'autre à faire
if ($infos['lier'] > 0) {
    setFlash("Votre compte $nomF est maintenant lié : vous pouvez l'utiliser pour vous connecter.");
    header('Location: securite.php');
    exit;
}

$utilisateurC = new UtilisateurController();
$page = demarrerSession($utilisateurC, $compte['user'], $methode);
if ($compte['action'] === 'creation') {
    setFlash('Bienvenue ' . $compte['user']['prenom'] . " ! Votre compte a été créé avec $nomF. "
           . 'Complétez votre profil (nom, téléphone) pour profiter de tout le site.');
    $page = 'profil.php?onglet=infos';
} elseif ($compte['action'] === 'lien') {
    setFlash('Bienvenue ' . $compte['user']['prenom'] . " ! Votre compte $nomF a été lié à votre compte Taam Bledi (même adresse email).");
}
header('Location: ' . $page);
exit;
