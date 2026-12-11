<?php
/*
 * Formulaire de la page Contact : enregistre le message dans la base (table message_contact).
 * L'administrateur le voit dans la cloche des notifications et dans Back Office > Messages de contact.
 * Répond « OK » (attendu par assets/vendor/php-email-form/validate.js) ou un message d'erreur.
 */
require_once __DIR__ . '/../../Config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: text/plain; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
// Champ caché « site_web » : rempli seulement par les robots
if (trim((string) ($_POST['site_web'] ?? '')) !== '') {
    exit('OK');
}
$nom     = trim((string) ($_POST['name'] ?? ''));
$email   = trim((string) ($_POST['email'] ?? ''));
$sujet   = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$erreurs = [];
if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100)         $erreurs[] = 'Le nom doit contenir entre 2 et 100 caractères.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $erreurs[] = 'L’adresse email n’est pas valide.';
if (mb_strlen($sujet) < 3 || mb_strlen($sujet) > 150)     $erreurs[] = 'Le sujet doit contenir entre 3 et 150 caractères.';
if (mb_strlen($message) < 10 || mb_strlen($message) > 3000) $erreurs[] = 'Le message doit contenir entre 10 et 3000 caractères.';
if ($erreurs) {
    exit(implode(' ', $erreurs));
}

// Anti-envoi en rafale : un message toutes les 30 secondes par visiteur
if (time() - (int) ($_SESSION['dernier_contact'] ?? 0) < 30) {
    exit('Merci de patienter quelques secondes avant d’envoyer un autre message.');
}

try {
    $req = config::getConnexion()->prepare(
        'INSERT INTO message_contact (nom, email, sujet, message, idUtilisateur) VALUES (?, ?, ?, ?, ?)'
    );
    $req->execute([$nom, $email, $sujet, $message, !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null]);
} catch (PDOException $e) {
    exit('Le message n’a pas pu être enregistré (importez SQL/ta3m_bledi_notifications.sql).');
}
$_SESSION['dernier_contact'] = time();
echo 'OK';
