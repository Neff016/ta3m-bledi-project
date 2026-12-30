# Taam Bledi – طعم بلادي
### Préserver, cultiver et échanger les variétés agricoles tunisiennes

Projet réalisé dans le cadre du **Projet Technologies Web (2A)** à **l'École Supérieure Privée d'Ingénierie et de Technologies (Esprit)** – Tunisie, année universitaire 2026–2027.

## Sommaire

1. [Présentation](#présentation)
2. [Équipe et modules](#équipe-et-modules)
3. [Fonctionnalités](#fonctionnalités)
4. [Fonctions communes à tout le site](#fonctions-communes-à-tout-le-site)
5. [Technologies](#technologies)
6. [Architecture](#architecture)
7. [Installation](#installation)
8. [Configuration](#configuration)
9. [Exécution et comptes de test](#exécution-et-comptes-de-test)
10. [Modules en détail](#module-utilisateurs-et-badges--yomna-ghannem)
11. [Sécurité](#sécurité)
12. [Organisation Git](#organisation-git)
13. [Utilisation de l'intelligence artificielle](#utilisation-de-lintelligence-artificielle-transparence)

## Présentation

En Tunisie, des variétés agricoles anciennes disparaissent, l'eau devient rare et le climat change.
**Taam Bledi** (« le goût de mon pays ») est une plateforme web qui accompagne l'agriculteur au quotidien
— terrains, récoltes, eau, climat, échanges, formations — tout en préservant le patrimoine agricole du pays.

Le site est disponible en **français, anglais et arabe**, fonctionne sur téléphone et même **hors ligne**.

## Équipe et modules

| Module | Responsable | Dossier |
|---|---|---|
| Utilisateurs et Badges | **Yomna Ghannem** | `Controller/`, `Model/`, `View/` (pages utilisateurs, profil, badges) |
| Terrains et Récoltes | **Yomna Ghannem** | `Controller/`, `Model/`, `View/` (terrains, récoltes, eau, recommandation…) |
| Tunisie 2050 | **Meriam Guerrida** | `Tunisie2050/` |
| Musée des variétés (Produits et Témoignages) | **Lemis Zmander** | `View/FrontOffice/services.php`, `testimonials.php`, `View/BackOffice/listeVarietes.php`… |
| Plantation et Suivi | **Yasmine Neffati** | `index.php` (racine), `Controller/Plantation*`, `View/*/PlantationSuivi/` |
| Ateliers | **Youssef Trabelsi** | `Ateliers/` |
| Échange de récoltes | **Belhassen Ghaleb** | `EchangesRecoltes/` |
| Intégration de tous les modules (branche `INTEGRETION-FINALE`) | **Yomna Ghannem** | en-tête, menu, pied de page, Back Office communs |

## Fonctionnalités

| Module | Front Office (agriculteur / visiteur) | Back Office (admin) |
|---|---|---|
| **Utilisateurs et Badges** | Inscription (consentement RGPD), connexion par mot de passe, **code reçu par email**, **QR code scanné avec le téléphone**, **Face ID / empreinte** (passkey), Google / Apple (option), profil (infos + photo), mot de passe oublié, **Centre de sécurité**, mes badges + **certificats vérifiables (QR code)**, **télécharger mes données** | CRUD utilisateurs, rôles, blocage / déblocage, corbeille, CRUD badges, attribution de badges, **journal des connexions** et déverrouillage des comptes |
| **Terrains et Récoltes** | Mes terrains et mes récoltes (CRUD), carte et parcelles, météo, besoin en eau (FAO-56), recommandation de cultures, rotation, rentabilité, contrat foncier, bio, contrôle qualité, bilan environnemental, QR de traçabilité, saisie vocale, terrains de la communauté | Tous les terrains et récoltes (filtres, tri, export CSV), carte de tous les terrains, catalogue des cultures, prix du marché, contrats et certifications |
| **Musée des variétés** | Catalogue des variétés tunisiennes, **adoption d'une graine** (prix, quantité, confirmation), **QR code** qui ajoute des points au badge, témoignages, assistant **Jedda IA** | CRUD des variétés (prix réservé à l'admin), validation des témoignages |
| **Tunisie 2050** | Régions, **carte interactive** des gouvernorats, navigation dans le temps 2025 → 2050 (température, pluie), cultures menacées, comparaison avant / aujourd'hui / 2050, missions et parcours | CRUD des régions et des projections climatiques, avis des visiteurs, tableau de bord |
| **Plantation et Suivi** | Mes plantations, mes suivis (formulaire interactif, photos, historique), statistiques de croissance, rapport automatique avec conseils | Plantations et suivis de tous les agriculteurs |
| **Ateliers** | Liste et **calendrier** des ateliers, inscription / annulation, mes inscriptions | CRUD des ateliers, calendrier, inscriptions, **export PDF** |
| **Échange de récoltes** | Annonces (recherche, filtres, photos), publier / modifier / supprimer, **propositions d'échange** (accepter / refuser), **messages** entre membres, signalement, **carte des échanges**, notifications, exports PDF / CSV | Tableau de bord avec graphiques, modération des annonces (actions groupées), propositions, signalements, membres, exports CSV / PDF |

## Fonctions communes à tout le site

| Fonction | Où | Comment |
|---|---|---|
| **Un seul en-tête, menu et pied de page** | `View/FrontOffice/partials/entete.php`, `menu.php`, `pied.php` | utilisés par toutes les pages du site et des modules ; le menu est un seul tableau PHP ; la rubrique active est trouvée à partir de l'adresse |
| **Menu par usage** | menu principal | Accueil · Découvrir (Tunisie 2050, Produits, Blog, À propos) · Échanges · Communauté (Ateliers, Terrains de la communauté, Témoignages) · Mon exploitation · Compte · Contact |
| **Un seul Back Office** | `View/BackOffice/partials/boHaut.php`, `boBas.php` | même menu de gauche et même barre du haut pour les pages de tous les modules |
| **Traduction FR / EN / AR** | bouton de langue du menu | `View/FrontOffice/assets/js/outils-site.js` + dictionnaire `lang/site.json` (et `lang/ar.php` côté serveur) ; arabe de droite à gauche ; choix gardé (cookie `taam_lang`) pour tous les modules |
| **Mode sombre** | bouton lune du menu | gardé dans le navigateur, appliqué avant l'affichage (pas de flash) |
| **Notifications réelles** | cloche du menu | `notifications.php` interrogé toutes les 30 s : l'admin est prévenu de chaque inscription, terrain, récolte, plantation, suivi, atelier, témoignage, message de contact, avis Tunisie 2050 et annonce d'échange ; l'agriculteur reçoit ses badges, ses propositions et messages d'échange, les alertes de sécurité ; état « lu » enregistré en base |
| **Recherche rapide** | touche **Ctrl + K** ou loupe | recherche dans toutes les pages du site et du Back Office |
| **Site installable et hors ligne** (PWA) | `sw.js`, `manifest.webmanifest`, `horsLigne.html` | bouton « Installer l'application » ; pages déjà vues disponibles sans Internet |
| **Page d'accueil vivante** | `index.php` + `vitrine.php` | vrais chiffres de la base (agriculteurs, terrains, hectares, tonnes…), carte de la communauté, cultures du mois, prochains ateliers, derniers échanges, témoignages validés, FAQ |
| **Formulaire de contact réel** | `contact.php` → `envoyerContact.php` | contrôle de saisie, anti-robot, limite d'envoi ; messages lus dans le Back Office (`messagesContact.php`) |
| **Partage** | articles du blog, accueil | WhatsApp, Facebook, LinkedIn, copier le lien, « Inviter un agriculteur » |

## Technologies

- **Front-end** : HTML5, CSS3, JavaScript, Bootstrap 5 (template AgriCulture de BootstrapMade), Bootstrap 4 (template SB Admin 2), Leaflet + OpenStreetMap, Chart.js
- **Back-end** : PHP 8 (POO, MVC, PDO), MySQL / MariaDB
- **API gratuites** : Open-Meteo (météo), Agromonitoring (satellite, option), Google Gemini (assistant Jedda, option)
- **Environnement** : XAMPP (Apache + MySQL), Git / GitHub, GitHub Projects (suivi des tâches)

## Architecture

```
ta3m-bledi-project/
├── index.php                 ← routeur du module Plantation et Suivi (?action=…)
├── .htaccess                 ← sécurité, page 404, redirections des anciennes adresses .html
├── Config/
│   ├── config.php            ← connexion PDO à la base ta3m_bledi (classe config), utilisée par tout le site
│   ├── mail.example.php      ← modèle pour l'envoi des emails (copier en mail.php)
│   ├── oauth.example.php     ← modèle pour Google / Apple (copier en oauth.php)
│   └── api.example.php       ← modèle pour la clé Gemini (copier en api.php)
├── Model/                    ← classes métier (Utilisateur, Badge, Terrain, Recolte, Plantation, Suivi, Variety, Testimonial…)
├── Controller/               ← requêtes SQL préparées + contrôle de saisie côté serveur
│   ├── AuthGuard.php         ← sessions, contrôle d'accès (requireLogin / requireAdmin), CSRF, e()
│   ├── Langue.php            ← traduction côté serveur (te())
│   └── …Controller.php       ← un contrôleur par entité
├── View/
│   ├── FrontOffice/          ← site public et espace agriculteur (template AgriCulture)
│   │   ├── partials/         ← entete.php, menu.php, pied.php (communs à tout le site) + formulaires réutilisés
│   │   ├── lang/             ← site.json (EN / AR) et ar.php
│   │   └── assets/           ← css, js (outils-site.js, validation-*.js…), images
│   └── BackOffice/           ← administration (template SB Admin 2)
│       └── partials/         ← boHaut.php, boBas.php (communs à tout le Back Office)
├── Tunisie2050/              ← module Tunisie 2050 (MVC, données JSON dans storage/)
├── Ateliers/                 ← module Ateliers : Front_Office/, Back_Office/, Shared/ (code commun), public/, Database/
├── EchangesRecoltes/         ← module Échange de récoltes (MVC, base racines_de_demain)
├── SQL/                      ← scripts de création de la base ta3m_bledi
├── uploads/                  ← photos envoyées (plantations)
└── tests/                    ← test automatique du CRUD Plantation / Suivi
```

## Installation

1. **Cloner** le dépôt dans le dossier `htdocs` de XAMPP, sur la branche d'intégration :

   ```bash
   cd C:\xampp\htdocs
   git clone -b INTEGRETION-FINALE https://github.com/Neff016/ta3m-bledi-project.git
   ```

2. **Démarrer** Apache et MySQL dans le panneau de contrôle XAMPP.

3. **Créer la base de données** : ouvrir http://localhost/phpmyadmin → onglet **Importer**, puis importer **dans cet ordre** :

   | # | Fichier | Contenu |
   |---|---|---|
   | 1 | `SQL/ta3m_bledi_initialisation.sql` | crée la base `ta3m_bledi` et les tables de base |
   | 2 | `SQL/ta3m_bledi_utilisateurs_badges.sql` | utilisateurs, badges, comptes de test |
   | 3 | `SQL/ta3m_bledi_utilisateurs_avance.sql` | connexion par QR code, Centre de sécurité, certificats, RGPD, Google / Apple |
   | 4 | `SQL/ta3m_bledi_points.sql` | points des badges |
   | 5 | `SQL/ta3m_bledi_terrains_recoltes.sql` | terrains et récoltes |
   | 6 | `SQL/ta3m_bledi_terrains_avance.sql` | carte, catalogue des cultures, dépenses, QR, badges automatiques |
   | 7 | `SQL/ta3m_bledi_terrains_extensions.sql` | contrat foncier, certification bio, parcelles, contrôle qualité |
   | 8 | `SQL/ta3m_bledi_terrains_communaute.sql` | terrains de la communauté |
   | 9 | `SQL/database.sql` | Musée : 16 variétés et témoignages |
   | 10 | `SQL/plantation_suivi.sql` | plantations et suivis |
   | 11 | `Ateliers/Database/ta3m_bledi.sql` | ateliers et inscriptions (base déjà créée avant le 30/12 ? importer aussi `Ateliers/Database/migrations/20261208_workshops_and_registration_status.sql`) |
   | 12 | `SQL/ta3m_bledi_notifications.sql` | notifications lues, messages de contact |
   | 13 | `EchangesRecoltes/racines_de_demain.sql` | **crée une base séparée `racines_de_demain`** pour les échanges (ne modifie pas `ta3m_bledi`) |
   | 14 | `EchangesRecoltes/demo_tableau_de_bord.sql` *(facultatif)* | exemples pour les graphiques du Back Office des échanges |

   Base déjà créée avant la mise à jour sécurité ? Importer aussi `SQL/mise-a-jour-securite.sql`.
   Ancienne version de `ta3m_bledi_terrains_avance.sql` déjà importée (avec carnet, diagnostic et statuts) ? Importer aussi `SQL/retrait-doublons-plantation.sql`.

4. **Facultatif** :
   - export PDF des annonces d'échange : `composer install` dans le dossier `EchangesRecoltes` ;
   - photos dans les PDF : dans `C:\xampp\php\php.ini`, retirer le `;` devant `extension=gd`, puis redémarrer Apache.

5. **Redémarrer Apache** (pour que le fichier `.htaccess` soit pris en compte).

## Configuration

Les paramètres de connexion à la base sont dans `Config/config.php` (par défaut XAMPP). Tous les modules les utilisent, sauf Échange de récoltes qui a sa propre base (`EchangesRecoltes/config.php`).

| Paramètre | Valeur |
|---|---|
| Hôte | `localhost` |
| Base | `ta3m_bledi` (et `racines_de_demain` pour les échanges) |
| Utilisateur | `root` |
| Mot de passe | *(vide)* |

Fichiers **facultatifs** (jamais envoyés sur GitHub) :

| Fichier | À partir de | Pour |
|---|---|---|
| `Config/mail.php` | `Config/mail.example.php` | envoi des emails (code de connexion, mot de passe oublié, alertes) avec Gmail |
| `Config/oauth.php` | `Config/oauth.example.php` | boutons Google et Apple |
| `Config/api.php` | `Config/api.example.php` | assistant Jedda IA (clé Google Gemini) |

Si le dossier du projet n'a pas le nom `ta3m-bledi-project`, modifier aussi `LOGIN_PAGE` et `HOME_PAGE` dans `Controller/AuthGuard.php` (les menus, eux, s'adaptent tout seuls).

## Exécution et comptes de test

| Partie | Adresse |
|---|---|
| Accueil | http://localhost/ta3m-bledi-project/View/FrontOffice/index.php |
| Connexion (tous les modules) | http://localhost/ta3m-bledi-project/View/FrontOffice/connexion.php |
| Back Office | se connecter avec un compte admin → menu du compte → **Back Office** (`View/BackOffice/dashboard.php`) |
| Tunisie 2050 | `Tunisie2050/index.php?page=tounes` |
| Ateliers | `Ateliers/Front_Office/index.php?page=ateliers` — admin : `Ateliers/Back_Office/index.php` |
| Échange de récoltes | `EchangesRecoltes/index.php?page=annonces` — admin : `EchangesRecoltes/index.php?page=admin` |
| Plantation et Suivi | `index.php?action=plantations` — admin : `index.php?action=admin_plantations` |

Un seul compte sert pour tout le site :

| Email | Mot de passe | Rôle |
|---|---|---|
| admin@taambledi.tn | Admin@2026 | Admin |
| ahmed@taambledi.tn | Ahmed@2026 | Agriculteur |
| salma@taambledi.tn | Salma@2026 | Agriculteur |

## Module Utilisateurs et Badges — Yomna Ghannem

### Page profil

- En-tête avec photo (ou initiales), rôle, statut, date d'inscription et contact
- Chiffres clés : terrains, superficie totale, récoltes, badges et points
- Barre de **complétion du profil** (photo, téléphone, 1er terrain, 1re récolte, 1er badge)
- Onglets : **Aperçu** (derniers badges et récoltes), **Modifier le profil** (aperçu de la photo avant envoi, retirer la photo), **Sécurité** (changement du mot de passe avec indicateur de force, date de la connexion précédente, lien vers le Centre de sécurité), **Mes données** (RGPD), **Zone sensible** (supprimer son compte avec mot de passe + mot « SUPPRIMER »)
- Compte créé avec Google ou Apple : pas encore de mot de passe → « **Définir un mot de passe** » (sans ancien mot de passe) et suppression du compte avec le mot « SUPPRIMER » seulement

### Connexion sans mot de passe

- **Clé d'accès (passkey / WebAuthn)** : Face ID, empreinte digitale, Windows Hello ou PIN de l'appareil.
  On l'ajoute dans *Mon profil → Sécurité*, puis on clique « Face ID / empreinte » sur la page de connexion.
  Le serveur garde seulement la clé **publique** (table `passkey`) et vérifie la signature d'un défi aléatoire
  (`Controller/PasskeyController.php`, sans bibliothèque). Fonctionne sur `localhost` ou en HTTPS.
- **Code par email** : `ConnexionCode.php` envoie un code à 6 chiffres à l'adresse du compte (Gmail, iCloud…) :
  valable 15 min, 5 essais, usage unique, renvoi après 60 s. Chaque essai est inscrit dans le journal de connexion.
- **QR code avec le téléphone** (comme WhatsApp Web) : voir ci-dessous.
- **Google** et **Apple** (option) : les boutons n'apparaissent que si `Config/oauth.php` est rempli (voir plus bas).

### Connexion par QR code (téléphone)

1. Sur l'ordinateur : *Connexion* → **Se connecter avec mon téléphone** (`connexionQr.php`) affiche un QR code.
2. Le téléphone scanne le QR code (appareil photo) et ouvre `validerQr.php`. S'il n'est pas connecté, il se connecte
   avec le **code reçu sur Gmail / iCloud** (ou le mot de passe), puis revient automatiquement sur la page.
3. Le téléphone affiche l'ordinateur qui demande (navigateur, système, heure) : **Autoriser** ou **Refuser**.
4. L'ordinateur interroge le serveur toutes les 2 secondes (`etatQr.php`, JavaScript) et ouvre la session.

Règles métier : QR code valable **2 minutes**, **usage unique**, seul le navigateur qui a affiché le QR code peut s'en servir
(le jeton est gardé dans sa session ; la base ne garde que son hash SHA-256), le téléphone peut **refuser**,
la connexion est inscrite dans le journal (méthode « QR code ») et un email d'alerte part si l'ordinateur est un nouvel appareil.
Règle « session unique » : une fois l'ordinateur connecté, le téléphone est déconnecté.

**Pour tester avec XAMPP** : le téléphone et l'ordinateur doivent être sur le **même Wi-Fi**. Le QR code contient
l'adresse IP de l'ordinateur (ex : `http://192.168.1.10/...`) car « localhost » ne marche pas sur le téléphone.
Si Windows le demande, autorisez **Apache** dans le pare-feu (réseaux privés).
- Le code par **SMS** n'est pas inclus : il demande un service payant (ex. Twilio).

### Connexion avec Google et Apple (option)

Protocole **OpenID Connect**, codé sans bibliothèque (`Controller/OAuthController.php`) :

- Google : *authorization code* + **PKCE** ; Apple : réponse en POST (`form_post`) et `client_secret` signé ES256 avec la clé `.p8`
- le paramètre `state` est **signé (HMAC-SHA256)** et valable 10 minutes (protection CSRF) ; un `nonce` empêche de rejouer un jeton
- le jeton `id_token` est vérifié : signature **RS256** avec les clés publiques du fournisseur (JWKS), émetteur, audience, expiration, nonce
- règles : compte déjà lié → connexion ; même email **vérifié** par le fournisseur → le compte est lié automatiquement ;
  sinon un compte AGRICULTEUR est créé (consentement daté). Email non vérifié d'un compte existant → refus.
  Compte bloqué ou supprimé → refus. Un compte Google/Apple ne peut être lié qu'à un seul compte Taam Bledi.
  On ne peut pas dissocier son **dernier** moyen de connexion.
- Sans `Config/oauth.php`, les boutons Google / Apple sont cachés (le code par email et le QR code restent disponibles).

**Configurer Google (gratuit)**

1. https://console.cloud.google.com → créer un projet → *API et services* → *Écran de consentement OAuth* (type Externe, ajouter votre email en utilisateur test).
2. *Identifiants* → *Créer des identifiants* → *ID client OAuth* → type **Application Web**.
3. *URI de redirection autorisés* : `http://localhost/ta3m-bledi-project/View/FrontOffice/oauthRetour.php`
4. Copier `Config/oauth.example.php` en `Config/oauth.php`, coller l'ID client et le code secret, et choisir une longue phrase pour `OAUTH_SECRET`.

**Configurer Apple** : demande un compte **Apple Developer payant** et un site en **HTTPS** (Apple refuse `localhost`).
Créer un *Services ID* (= `APPLE_CLIENT_ID`), une clé *Sign in with Apple* (fichier `.p8`, `APPLE_KEY_ID`) et noter le *Team ID*.
Sans configuration, le bouton affiche simplement « pas encore configurée ».

`Config/oauth.php` et les fichiers `.p8` contiennent des secrets : ils sont dans `.gitignore`.

### Centre de sécurité

Page `securite.php` (menu du prénom → *Centre de sécurité*) :

- **Niveau de protection** : mot de passe, clé d'accès, aucune connexion échouée depuis 30 jours (+ compte Google/Apple lié si configuré)
- **Moyens de connexion** : mot de passe, code par email, QR code, Face ID
- **Journal des connexions** (table `journal_connexion`) : date, méthode, appareil, navigateur, IP, réussie / échouée et motif
- **Mes appareils** (table `appareil`) : un cookie aléatoire reconnaît l'appareil (seule son empreinte SHA-256 est enregistrée) ;
  « **Déconnecter tous les autres appareils** » les oublie et renouvelle le jeton de session
- **Règles métier** : 5 mots de passe faux à la suite → connexion par mot de passe **verrouillée 15 minutes** + email ;
  connexion depuis un **nouvel appareil** → **email d'alerte** (sauf le tout premier appareil)
- Back Office : `journalConnexions.php` (statistiques des 24 dernières heures, filtres, comptes verrouillés avec bouton « Déverrouiller »)

### Certificats de badges vérifiables

- Dans *Mes badges*, chaque badge obtenu a un bouton **Certificat** : page imprimable / enregistrable en PDF avec un **code unique** (`XXXX-XXXX-XXXX`) et un **QR code**
- Page **publique** `verifierCertificat.php` (QR code ou saisie du code) : **authentique**, **révoqué** ou **suspendu** (compte du titulaire supprimé ou bloqué)
- Règle métier : si l'admin **retire le badge** (ou supprime le badge), le certificat devient **révoqué** (date + motif) ; il reste vérifiable
- Relation : `Attribution 1 → 0..1 Certificat` (table `certificat`)

### Données personnelles (RGPD)

- Inscription : case « J'accepte la politique de confidentialité » **obligatoire** (contrôle JS + PHP) ; la **date du consentement** est enregistrée
- Profil → *Mes données* : date du consentement (ou bouton « J'accepte » pour les anciens comptes) et bouton **Télécharger mes données** (fichier JSON : profil, terrains, récoltes, badges, certificats, clés d'accès, appareils, journal ; jamais de mot de passe ni de jeton)
- Page `confidentialite.php` : données collectées, finalités, durée, droits

```mermaid
classDiagram
  Utilisateur "1" --> "0..*" Attribution
  Badge "1" --> "0..*" Attribution
  Attribution "1" --> "0..1" Certificat
  Utilisateur "1" --> "0..*" JournalConnexion
  Utilisateur "1" --> "0..*" Appareil
  Utilisateur "1" --> "0..*" ConnexionQr
  class Utilisateur {
    id
    nom
    prenom
    email
    googleId
    appleId
    motDePasseDefini
    echecsConnexion
    verrouilleJusqua
    dateConsentement
  }
  class Certificat {
    code
    titulaire
    badgeNom
    dateObtention
    revoque
    dateRevocation
    motifRevocation
  }
  class JournalConnexion {
    methode
    reussie
    motif
    ip
    navigateur
    systeme
    nouvelAppareil
    dateConnexion
  }
  class ConnexionQr {
    jeton
    statut
    navigateur
    systeme
    ip
    dateExpiration
  }
  class Appareil {
    empreinte
    nom
    derniereIp
    premiereConnexion
    derniereConnexion
  }
```

### Badges et points

La page *Mes badges* explique comment gagner des points : niveau actuel (Graine → Gardien de la terre),
les 3 étapes, le prochain badge conseillé et le tableau « badge → comment l'obtenir → points ».

### Envoi des emails (mot de passe oublié, alertes de sécurité)

Le code est envoyé avec Gmail (SMTP, sans bibliothèque externe : `Controller/MailHelper.php`).

1. Activez la validation en 2 étapes sur votre compte Google.
2. Créez un **mot de passe d'application** : https://myaccount.google.com/apppasswords
3. Copiez `Config/mail.example.php` en `Config/mail.php` et remplissez l'adresse Gmail et le mot de passe d'application.

`Config/mail.php` contient un secret : il est dans `.gitignore` et ne doit jamais être envoyé sur GitHub.

## Module Terrains et Récoltes — Yomna Ghannem

### Fonctions avancées

| Fonction | Où | Comment |
|---|---|---|
| Tableau de bord | `tableauDeBord.php` | production par mois, comparaison année N / N-1, répartition par culture, rendement (t/ha) par terrain — graphiques SVG faits maison (marchent hors ligne) |
| Carte interactive | ajout / modification d'un terrain | Leaflet + OpenStreetMap / satellite Esri : placer un point ou **dessiner la parcelle** (surface calculée automatiquement, recalculée par le serveur) |
| Météo et alertes | onglet « Météo et eau » | Open-Meteo (sans clé) : 7 jours, alertes gel, chaleur, forte pluie, vent fort |
| Besoin en eau réel | `consommationEau.php` | méthode FAO-56 : ETc = ET0 × kc, pluie utile, volume en m³, conseil d'irrigation |
| Recommandation | `recommandation.php` | score sur 100 (sol, saison, région, eau, historique, rotation) avec les raisons |
| Rotation des cultures | formulaire récolte | avertissement si la même culture est replantée sur le même terrain |
| Quantités en kg | formulaire récolte | kg, quintal ou tonne, converti en kg pour les totaux et le rendement |
| Culture liée au Musée | formulaire récolte | autocomplétion : catalogue + variétés du Musée (base `taam_bledi`) |
| Saisie vocale | formulaire récolte | derja, arabe ou français (« zid récolte 200 kilo tmatem terrain Nabeul ») |
| QR code de traçabilité | `etiquette.php`, `tracabilite.php` | étiquette imprimable ; page publique « De la ferme à la table » (sans données privées) |
| Satellite (NDVI) | onglet « Satellite » | Agromonitoring : santé de la parcelle dessinée sur 6 mois |
| Prévision de récolte | tableau de bord | régression linéaire (moindres carrés) par culture et par terrain |
| Rentabilité | onglet « Rentabilité » | dépenses saisies − (quantités × prix du marché géré par l'admin) |
| Comparaison régionale | tableau de bord | rendement comparé aux autres agriculteurs de la ville (anonyme) |
| Contrat foncier | onglet « Contrat et bio » | propriété, location, association (khammès) ou métayage ; le loyer ou la part du propriétaire est déduit de la rentabilité ; alerte 30 jours avant la fin du contrat |
| Certification bio | onglet « Contrat et bio » | période de conversion (24 ou 36 mois), organisme, expiration ; une récolte est « bio » seulement si le terrain était certifié à sa date ; badge 🌿 sur le QR, prime +25 % |
| Parcelles et rotation | onglet « Parcelles », `parcelle.php` | découpage du terrain (contour dessiné sur la carte) ; plan de rotation sur 4 ans : céréale → légumineuse → légume → jachère, alerte « même famille 2 ans de suite » |
| Contrôle qualité | `qualiteRecolte.php` | classe Extra / I / II (prix × 1,2 / 1 / 0,8), calibre, déchets, humidité (céréales), °Brix (fruits) ; affiché sur la page du QR et l'étiquette |
| Bilan environnemental | `bilanEnvironnemental.php` | empreinte eau (L/kg, FAO-56) et carbone (kg CO₂e/kg, d'après les dépenses), note de A à E par récolte |
| Fiche PDF | `ficheTerrain.php` | impression du navigateur → « Enregistrer en PDF » |
| Badges automatiques | — | Premier terrain, Première récolte, Une tonne récoltée, Comptable rigoureux (10 dépenses), Producteur traçable, Producteur bio |
| Hors ligne (PWA) | `sw.js`, `manifest.webmanifest` | installable ; une récolte saisie sans Internet est gardée (IndexedDB) puis envoyée au retour du réseau |
| Arabe / français | bouton « ع » du menu | traduction (`View/FrontOffice/lang/ar.php`) et mise en page de droite à gauche |
| Back Office | `listeTerrains.php`, `listeRecoltes.php`, `carteTerrains.php`, `listeCultures.php`, `foncierBio.php` | filtres, tri par colonne, pagination, export CSV, carte de tous les terrains, prix du marché, contrats fonciers et certifications bio |

**Clé d'API (facultative)** : copier `Config/api.example.php` en `Config/api.php` et coller la clé Agromonitoring
(https://home.agromonitoring.com/). Sans clé, l'onglet Satellite affiche un message ; tout le reste fonctionne.
`Config/api.php` est dans `.gitignore`.

**Diagramme de classes du module** : Utilisateur 1 → * Terrain ; Terrain 1 → * Recolte, 1 → * Parcelle, 1 → 0..1 ContratFoncier,
1 → 0..1 CertificationBio, 1 → * Depense ; Parcelle 1 → * Recolte ; Recolte 1 → 0..1 ControleQualite.
Le bilan environnemental est calculé (classe EnvironnementController, sans table).

**Partage avec le module « Plantation et suivi »** : ici, une récolte est toujours **terminée** (quantité obligatoire).
Les plantations en cours, leur suivi (arrosage, observations) et le diagnostic des maladies sont dans le module
« Plantation et suivi », pour ne pas faire le même travail deux fois.

La carte, la météo et le satellite ont besoin d'Internet. Les clés d'accès, la saisie vocale et le mode
hors ligne marchent sur `http://localhost` (ou en HTTPS).

### CRUD et règles métiers

#### CRUD (Front Office et Back Office)

Entités principales liées par une jointure : **Terrain 1 → * Récolte** (clé étrangère `recolte.idTerrain`, requêtes `JOIN`).

| Entité | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| Terrain | ajouter, lister, détails, modifier, supprimer (ses terrains) | ajouter (choix de l'agriculteur), lister, filtrer, trier, modifier, supprimer, export CSV |
| Récolte | ajouter, lister, modifier, supprimer (ses récoltes) | ajouter (choix du terrain), lister, filtrer, trier, modifier, supprimer, export CSV |
| Culture (catalogue) | consultation (recommandation, autocomplétion) | ajouter, lister, modifier, supprimer |
| Dépense | ajouter, lister, modifier, supprimer | totaux dans la rentabilité |
| Parcelle | ajouter (contour sur la carte), lister, modifier, supprimer | nombre de parcelles par terrain |
| Contrat foncier | ajouter / modifier, afficher, supprimer | liste filtrée par régime, contrats qui se terminent |
| Certification bio | ajouter / modifier, afficher, supprimer | liste avec statut (conversion, certifié, expiré) |
| Contrôle qualité | ajouter / modifier, afficher, supprimer | classe affichée dans la liste des récoltes |

Architecture : Model (classes avec getters / setters) → Controller (requêtes **PDO préparées** + règles) → View (HTML).
Aucune requête SQL dans les vues. Chaque formulaire est contrôlé **en JavaScript et en PHP** (mêmes règles, `novalidate`, pas de validation HTML5).

#### Terrains de la communauté

Page `terrainsCommunaute.php` (menu *Terrains & Récoltes* → *Terrains de la communauté*) : **chaque terrain ajouté apparaît à tous les utilisateurs connectés**.

- Case « **Partager ce terrain avec la communauté** » dans le formulaire du terrain, cochée par défaut (colonne `terrain.partage`, script `SQL/ta3m_bledi_terrains_communaute.sql`)
- Règles : seulement les terrains partagés d'agriculteurs **actifs** ; **lecture seule** pour les autres ; propriétaire affiché « Prénom N. » ;
  jamais la position GPS, la parcelle dessinée, l'email ni le téléphone ; badge « Nouveau » pendant 7 jours ; « Mon terrain » sur les siens
- Chiffres de la communauté (terrains, agriculteurs, hectares, villes), recherche par nom ou culture (contrôle JS + PHP), filtres ville et type de sol, pagination (12 par page)

#### Règles métiers simples

- Récolte : date de plantation ≤ aujourd'hui et après 2000, date de récolte après la plantation et pas dans le futur, quantité > 0 et ≤ 1 000 000, unité kg / quintal / tonne (convertie en kg).
- Terrain : nom de 3 à 100 caractères, ville et type de sol choisis dans une liste, superficie entre 0 et 100 000 ha, position GPS (facultative) en Tunisie ; un terrain appartient à un agriculteur **actif**.
- Un agriculteur ne voit, ne modifie et ne supprime que **ses** terrains, récoltes, parcelles, dépenses et contrats (vérifié côté serveur).
- Supprimer un terrain supprime ses récoltes, parcelles, dépenses, contrat et certification ; supprimer une parcelle garde ses récoltes sur le terrain.
- Parcelle : nom unique sur le terrain, surface > 0, somme des parcelles ≤ superficie du terrain, contour d'au moins 3 points en Tunisie (surface recalculée par le serveur).
- Contrat foncier : location → loyer obligatoire ; khammès / métayage → part du propriétaire entre 1 et 99 % ; date de fin après la date de début (99 ans maximum).
- Certification bio : début de conversion dans le passé, durée 24 ou 36 mois, expiration après la fin de la conversion.
- Contrôle qualité : classe Extra / I / II, déchets entre 0 et 100 %, humidité obligatoire pour une céréale, °Brix entre 0 et 40 pour un fruit, contrôle pas avant la plantation.
- Dépense : montant entre 0 et 10 000 000 DT, date pas dans le futur.

#### Règles métiers avancées

- **Rotation des cultures** : avertissement si la même culture est replantée sur la même parcelle ; plan sur 4 ans (céréale → légumineuse → légume → jachère) avec alerte « même famille 2 ans de suite ».
- **Règle bio** : une récolte est « bio » seulement si son terrain était certifié **à la date de la récolte** (pas pendant la conversion, pas après l'expiration).
- **Rentabilité** : chiffre d'affaires = kg vendables (sans déchets) × prix du marché × classe (Extra × 1,2 ; II × 0,8) × prime bio (× 1,25) ; bénéfice = chiffre d'affaires − dépenses − loyer (au prorata du temps) ou part du propriétaire.
- **Recommandation** : score sur 100 (sol 30, saison 25, région 20, eau 15, historique 10, rotation ±).
- **Besoin en eau** (FAO-56 : ET0 × kc − pluie utile) et **prévision de récolte** (régression linéaire).
- **Bilan environnemental** : litres d'eau et kg de CO₂e par kg récolté, note de A à E.
- **Alertes** : fin de contrat dans 30 jours, fin de conversion bio, certificat expiré, météo (gel, canicule, vent).
- **Badges automatiques** : premier terrain, première récolte, une tonne, 10 dépenses, étiquette QR, terrain bio.

## Module Musée des variétés — Lemis Zmander

- **Produits** (`services.php`) : catalogue des variétés tunisiennes avec photo, catégorie, régions et prix ; recherche et filtre par catégorie
- **Adoption d'une graine** : un formulaire s'ouvre avec le prix, la quantité et la confirmation ; après confirmation, un **QR code unique** est généré et ajoute des points au badge de l'agriculteur
- **Témoignages** (`testimonials.php`) : les agriculteurs racontent leurs souvenirs d'une variété ; publication **après validation** de l'admin ; les 3 derniers témoignages validés apparaissent sur l'accueil
- **Assistant Jedda IA** : questions sur les variétés et les traditions agricoles (clé Gemini dans `Config/api.php`, facultative)
- **Back Office** : `listeVarietes.php` (CRUD des variétés, **prix réservé à l'admin**), `listeTemoignages.php` (validation des témoignages, contenu en lecture seule)
- Tables : `varieties`, `testimonials` (`SQL/database.sql`)

## Module Tunisie 2050 — Meriam Guerrida

Explorer comment le climat transformera l'agriculture de chaque région tunisienne (classes **Ville** et **Projection**).

- **Front Office** : régions et gouvernorats, **carte interactive** Leaflet, page région avec navigation dans le temps (2025 → 2050) et graphique température / pluie, cultures menacées par année, découverte des cultures, comparaison « Avant · Aujourd'hui · 2050 », missions et parcours personnel, avis des visiteurs
- **Back Office** (dans le Back Office du site) : CRUD des **régions** et des **projections climatiques**, avis, tableau de bord (le nombre d'utilisateurs vient de la base du site)
- Données dans `Tunisie2050/storage/*.json` (créées automatiquement depuis `Model/seed/`)
- Détails : `Tunisie2050/README.md`

## Module Ateliers — Youssef Trabelsi

- **Front Office** (`Ateliers/Front_Office/index.php`) : liste des ateliers (`?page=ateliers`) avec recommandations selon vos inscriptions, **page détail** d'un atelier (`?page=atelier&id=…` : photo, date, heure, durée, lieu, formateur, places restantes), **calendrier** (`?page=calendrier`), inscription et annulation (impossible pour un atelier passé ou complet), mes inscriptions (`?page=mes-inscriptions`)
- **Back Office** (`Ateliers/Back_Office/index.php`, dans le Back Office du site) : tableau de bord avec graphiques (inscriptions par mois, ateliers par catégorie, inscriptions par atelier), CRUD des ateliers (heure, durée, formateur, photo, statut actif / brouillon / annulé ; la capacité ne peut pas descendre sous le nombre d'inscrits), calendrier, inscriptions avec filtres, **confirmation / annulation** d'une inscription, **export PDF** des inscrits
- Le compte du site est retrouvé (par son email) dans la table `users` du module ; un admin est envoyé vers le Back Office
- Tables : `workshops`, `users`, `registrations` (`Ateliers/Database/ta3m_bledi.sql`)
- Détails : `Ateliers/README_INSTALLATION.txt`

## Module Échange de récoltes — Belhassen Ghaleb

- **Front Office** (`EchangesRecoltes/index.php?page=annonces`) : annonces de surplus (récoltes, graines, plants) ouvertes aux visiteurs, recherche, filtres, pagination, suggestions ; publier, modifier, supprimer ses annonces avec photo ; **proposition d'échange** (une seule en attente par membre et par annonce) ; accepter une proposition marque l'annonce « échangée » et refuse les autres (transaction SQL) ; **messages** entre membres (limite anti-spam) ; signalement (annonce cachée après 3 signalements) ; **carte des échanges** ; mes annonces, mes propositions ; exports PDF et CSV
- **Back Office** (`?page=admin`, dans le Back Office du site) : tableau de bord avec 4 graphiques Chart.js, modération des annonces avec actions groupées, propositions, signalements (réactiver / supprimer), membres, exports CSV et PDF
- **Intégré au site** : même compte (`Controllers/Auth.php` retrouve le compte du site par son email), même menu, même langue et même mode sombre ; ses notifications arrivent dans la cloche du site ; les derniers échanges apparaissent sur l'accueil
- Base séparée `racines_de_demain` (`EchangesRecoltes/racines_de_demain.sql`)
- Détails : `EchangesRecoltes/README.md`

## Module Plantation et Suivi — Yasmine Neffati

Routes (après connexion) : `index.php?action=dashboard`, `index.php?action=plantations`, `index.php?action=suivis` ; administration : `index.php?action=admin`.
Avant le premier test : sélectionner la base `ta3m_bledi` dans phpMyAdmin et importer `SQL/plantation_suivi.sql`.

### Démonstration locale Plantation/Suivi (sans connexion)

Les deux interfaces autonomes ne sont **pas activées par défaut** et restent réservées aux connexions locales :

- Front Office : `http://localhost/ta3m-bledi-project/plantation-demo.php`
- Back Office : `http://localhost/ta3m-bledi-project/plantation-demo-backoffice.php`

Pour les activer dans XAMPP :

1. Importer manuellement `SQL/plantation_suivi_demo.sql` dans phpMyAdmin. Le script crée `ta3m_bledi_demo` et des exemples fictifs ; il ne lit, ne copie et ne modifie pas `ta3m_bledi`.
2. Pour remplir la liste Culture / Variété, exécuter `SQL/plantation_cultures_demo.sql` dans phpMyAdmin après vérification. Il cible uniquement `ta3m_bledi_demo.varietes`, ajoute les cultures manquantes sans doublons et conserve l’identifiant de la culture de démonstration existante.
3. Dans la configuration Apache locale (`httpd-xampp.conf` ou le VirtualHost local), ajouter ces lignes à la configuration du répertoire du projet, puis redémarrer Apache :

   ```apache
   SetEnv APP_ENV local
   SetEnv PLANTATION_DEMO_LOCAL 1
   ```

4. Si MySQL n'utilise pas `root` sans mot de passe, configurer localement `PLANTATION_DEMO_DB_USER` et `PLANTATION_DEMO_DB_PASSWORD` dans l'environnement Apache. La connexion de démonstration est codée pour cibler uniquement `ta3m_bledi_demo`.
5. Ouvrir les URLs locales ci-dessus. L'accès exige également un hôte local et une adresse cliente de boucle locale ; un accès distant est refusé.
6. Pour désactiver la démonstration, retirer `PLANTATION_DEMO_LOCAL 1` (ou définir `APP_ENV` autrement) et redémarrer Apache.

Les routes ordinaires de `index.php` conservent leurs appels à `requireLogin()` et `requireAdmin()`. Les deux entrées de démonstration réutilisent les contrôleurs, modèles et vues Plantation/Suivi, avec les données uniquement dans la base locale distincte. La suite CRUD `tests/PlantationSuiviCrudSmokeTest.php` ne s'exécute que si `PLANTATION_DEMO_TEST=1` est explicitement défini ; elle cible exclusivement `ta3m_bledi_demo` et annule ses changements de test.

Les photos de suivi acceptent les formats JPG, PNG et WebP jusqu'à 5 Mo. Les fichiers sont stockés sous `uploads/plantation_suivi/` avec un nom généré ; seul leur chemin est enregistré dans la colonne `photo` déjà existante. Le fichier `.htaccess` de ce dossier désactive l'indexation et bloque l'accès aux extensions exécutables.

### Rapport de suivi agricole

La fiche détail peut générer gratuitement un rapport automatique à partir de la plantation et de ses suivis déjà enregistrés. Le PHP affiche les dernières observations, l’état, le stade, l’arrosage et les mesures de hauteur disponibles, puis propose des conseils généraux et des points à vérifier au prochain suivi. Il n’y a aucun appel à OpenAI, aucune clé API à configurer et aucune nouvelle donnée à enregistrer; le rapport généré est conservé dans la session PHP. Le rapport reste une aide descriptive basée sur des règles simples; ce n’est ni une intelligence artificielle ni un diagnostic agricole. Les photos ne sont pas interprétées par cette fonctionnalité.

## Sécurité

- Mots de passe hachés (`password_hash` / `password_verify`)
- Requêtes préparées PDO (protection contre l'injection SQL)
- Échappement de l'affichage avec `htmlspecialchars` (protection XSS)
- Sessions : `session_regenerate_id` à la connexion, pages protégées par `requireLogin()` / `requireAdmin()`
- **Session unique** : un jeton de session est enregistré (haché) dans la base ; si le compte s'ouvre sur un autre navigateur, l'ancienne session est fermée automatiquement (« Session incorrecte »)
- **Déconnexion automatique** après 30 minutes d'inactivité, ou si le compte est bloqué ou supprimé
- **Jeton CSRF** dans chaque formulaire POST, vérifié automatiquement : sans jeton valide, la requête est refusée (403)
- **Compte supprimé** par l'admin : il ne peut plus se connecter (« Ce compte a été supprimé ») et ses données sont cachées ; le compte va dans la **corbeille** et l'admin peut le **restaurer** (bouton « Annuler la suppression » ou « Restaurer »)
- **Verrouillage** après 5 mots de passe faux (15 min) et **alerte email** pour un nouvel appareil
- **Connexion Google / Apple** : `state` signé, PKCE, nonce, vérification RS256 du jeton
- **Mot de passe oublié par code** à 6 chiffres **envoyé par email** (Gmail SMTP) : haché en base, valable 15 min, 5 essais maximum, renvoi possible après 60 s
- Un agriculteur ne voit et ne modifie que ses propres terrains et récoltes
- Suppressions uniquement en POST avec confirmation
- Upload d'images : vérification du vrai type de fichier, taille limitée, nom aléatoire
- Contrôle de saisie en **JavaScript** (client) **et en PHP** (serveur) sur tous les formulaires, sans validation HTML5
- **Une seule connexion pour tout le site** : Tunisie 2050, Ateliers et Échanges de récoltes lisent la session du site (pas de compte ni de mot de passe à part)
- **Fichiers protégés** par `.htaccess` : `Config/`, `SQL/`, `Model/`, `Controller/`, `tests/`, les données JSON de Tunisie 2050 et le code des modules ne sont pas accessibles depuis le navigateur ; fichiers `.sql`, `.p8`, `.env`, `.log`, `.ini`, `.md` refusés ; pas de liste des dossiers ; en-têtes de sécurité (anti-clickjacking, `nosniff`)
- **Page 404** personnalisée (`View/FrontOffice/404.html`)
- **Secrets jamais dans Git** : `Config/mail.php`, `Config/oauth.php`, `Config/api.php` et les clés `.p8` sont dans `.gitignore` (modèles : `*.example.php`)

## Organisation Git

- `main` : version stable de départ
- **`INTEGRETION-FINALE`** : branche d'intégration — c'est la version complète du site, avec tous les modules
- Une branche par module : `utilisateurs-et-badges`, `terrains-recoltes`, `Tunisie2050`, `feature/ateliers`, `backup/plantation-suivi`, `module5-echanges-recoltes`…
- Chaque module est fusionné dans `INTEGRETION-FINALE`, puis intégré au site (même connexion, même en-tête, même Back Office)
- Suivi des tâches : **GitHub Project Board** (To Do / In Progress / Done)

## Utilisation de l'intelligence artificielle (transparence)

Un assistant d'IA (**Claude**, Anthropic) a été utilisé pendant le développement des modules Utilisateurs et Badges, Terrains et Récoltes, et pour l'intégration du site :

- proposition d'idées de fonctionnalités et de règles métiers ;
- aide à l'écriture du code PHP (MVC, PDO), JavaScript et CSS, et des contrôles de saisie ;
- intégration des modules de l'équipe dans un même site (connexion unique, menu, Back Office), suppression des doublons ;
- traduction anglaise et arabe de l'interface ;
- tests automatiques (pages, contrôles de saisie, accès entre utilisateurs) et relecture.

Le travail personnel : choix des fonctionnalités, intégration dans le template et la base de l'équipe, tests sur XAMPP,
vérification des calculs, compréhension et explication du code. Les formules (FAO-56, régression, rotation, note A–E)
sont documentées dans les commentaires du code.

## Contributeurs

| Membre | Module |
|---|---|
| Yomna Ghannem | Utilisateurs et Badges, Terrains et Récoltes, intégration du site |
| Yasmine Neffati | Plantation et Suivi |
| Lemis Zmander | Musée des variétés (Produits et Témoignages) |
| Meriam Guerrida | Tunisie 2050 |
| Youssef Trabelsi | Ateliers |
| Belhassen Ghaleb | Échange de récoltes |

## Contexte académique

Développé à **l'École Supérieure Privée d'Ingénierie et de Technologies (Esprit)** – Tunisie.

Projet Technologies Web 2A | 2026–2027

## Remerciements

Nous remercions nos tuteurs à **Esprit** pour leur accompagnement et leurs conseils.
Template Front Office : AgriCulture (BootstrapMade) · Template Back Office : SB Admin 2 (Start Bootstrap, licence MIT) · Cartes : © OpenStreetMap.
