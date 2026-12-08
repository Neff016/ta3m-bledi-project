<?php
/*
 * Configuration de « Continuer avec Google » et « Continuer avec Apple »
 * ----------------------------------------------------------------------
 * 1. Copiez ce fichier et renommez la copie en : Config/oauth.php
 * 2. Remplissez les identifiants ci-dessous (voir le README, partie « Connexion avec Google / Apple »).
 * 3. Config/oauth.php et les fichiers .p8 sont dans .gitignore : ils ne partent jamais sur GitHub.
 *
 * Adresse de retour à déclarer chez Google (et Apple) :
 *   http://localhost/ta3m-bledi-project/View/FrontOffice/oauthRetour.php
 */

// Phrase secrète (au moins 16 caractères) pour signer les demandes de connexion
const OAUTH_SECRET = 'remplacez-par-une-longue-phrase-aleatoire';

// Laisser vide : l'adresse de retour est calculée automatiquement
const OAUTH_URL_RETOUR = '';

/* ---------- Google (gratuit, fonctionne sur localhost) ----------
 * https://console.cloud.google.com/ → APIs et services → Identifiants
 * → Créer des identifiants → ID client OAuth → Application Web
 * → URI de redirection autorisés : l'adresse de retour ci-dessus
 */
const GOOGLE_CLIENT_ID     = '';     // xxxxxxxx.apps.googleusercontent.com
const GOOGLE_CLIENT_SECRET = '';

/* ---------- Apple (compte Apple Developer payant + site en HTTPS obligatoires) ----------
 * https://developer.apple.com/account → Certificates, Identifiers & Profiles
 *  - un « Services ID » (= APPLE_CLIENT_ID) avec « Sign in with Apple », domaine et adresse de retour en https://
 *  - une clé « Sign in with Apple » → télécharger le fichier AuthKey_XXXXXXXXXX.p8 (dans le dossier Config)
 * Apple refuse les adresses http://localhost : le bouton ne fonctionne qu'une fois le site en ligne.
 */
const APPLE_CLIENT_ID  = '';         // ex : tn.taambledi.web
const APPLE_TEAM_ID    = '';         // 10 caractères
const APPLE_KEY_ID     = '';         // 10 caractères
const APPLE_CLE_PRIVEE = __DIR__ . '/AuthKey_XXXXXXXXXX.p8';
