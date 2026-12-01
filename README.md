# Taam Bledi – Préservation des variétés agricoles tunisiennes

## Présentation

Ce projet a été développé dans le cadre du **Projet Technologies Web (2A)** à **l'École Supérieure Privée d'Ingénierie et de Technologies (Esprit)** – Tunisie, année universitaire 2026–2027.

**Taam Bledi** est une plateforme web permettant de découvrir, préserver, cultiver et échanger des variétés agricoles traditionnelles tunisiennes menacées par le changement climatique.

## Fonctionnalités

| Module | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| **Utilisateurs et Badges** | Inscription (consentement RGPD), connexion par mot de passe, Face ID, **Google** ou **Apple**, profil (infos + photo), mot de passe oublié, **Centre de sécurité**, mes badges + **certificats vérifiables (QR code)**, **télécharger mes données** | CRUD utilisateurs, rôles, blocage / déblocage, CRUD badges, attribution de badges (certificat révoqué si le badge est retiré), **journal des connexions** et déverrouillage des comptes |
| **Terrains et Récoltes** | Mes terrains (CRUD), détails d'un terrain, mes récoltes (CRUD), recommandation, consommation d'eau | Liste de tous les terrains et récoltes (recherche, suppression), statistiques |
| **Musée des variétés** | Catalogue des variétés, adoption de graines, témoignages | Gestion des variétés et témoignages |
| Tounes 2050, Plantation et suivi, Échange de récoltes, Ateliers | *(autres membres de l'équipe)* | |

## Technologies

- **Front-end** : HTML5, CSS3, JavaScript, Bootstrap 5 (template AgriCulture), Bootstrap 4 (template SB Admin 2)
- **Back-end** : PHP 8 (PDO), MySQL / MariaDB
- **Environnement** : XAMPP (Apache + MySQL), Git / GitHub

## Architecture (MVC)

```
ta3m-bledi-project/
├── Config/
│   └── config.php            ← connexion PDO à la base (classe config)
├── Model/                    ← classes métier (Utilisateur, Badge, Attribution, Certificat, JournalConnexion, Appareil, Terrain, Recolte)
├── Controller/               ← requêtes SQL préparées + contrôle de saisie côté serveur
│   ├── AuthGuard.php         ← sessions, contrôle d'accès (requireLogin / requireAdmin), e() = htmlspecialchars
│   ├── UploadHelper.php      ← upload d'images sécurisé
│   ├── UtilisateurController.php, BadgeController.php, CertificatController.php
│   ├── SecuriteController.php ← journal des connexions, appareils, verrouillage après 5 essais
│   ├── OAuthController.php   ← connexion Google / Apple (OpenID Connect, sans bibliothèque)
│   └── TerrainController.php, RecolteController.php
├── View/
│   ├── FrontOffice/          ← pages publiques et espace agriculteur (template AgriCulture)
│   │   ├── partials/         ← formulaires réutilisés (terrain, récolte)
│   │   └── assets/           ← css, js (validation-*.js), images
│   └── BackOffice/           ← administration (template SB Admin 2)
└── SQL/                      ← scripts de création de la base
```

## Installation

1. **Cloner** le dépôt dans le dossier `htdocs` de XAMPP :

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/Neff016/ta3m-bledi-project.git
   ```

2. **Démarrer** Apache et MySQL dans le panneau de contrôle XAMPP.

3. **Créer la base de données** : ouvrir http://localhost/phpmyadmin → onglet **SQL**, puis exécuter **dans cet ordre** :
   1. `SQL/ta3m_bledi_utilisateurs_badges.sql`
   2. `SQL/ta3m_bledi_terrains_recoltes.sql`
   3. `SQL/ta3m_bledi_utilisateurs_avance.sql` (Google / Apple, Centre de sécurité, certificats, RGPD)

   Base déjà créée avant la mise à jour sécurité ? Exécuter aussi `SQL/mise-a-jour-securite.sql`.
   Les scripts peuvent être relancés sans erreur (`IF NOT EXISTS`).

   La base `ta3m_bledi` est créée avec des données de test.

## Configuration

Les paramètres de connexion sont dans `Config/config.php` (par défaut XAMPP) :

| Paramètre | Valeur |
|---|---|
| Hôte | `localhost` |
| Base | `ta3m_bledi` |
| Utilisateur | `root` |
| Mot de passe | *(vide)* |

Si le dossier du projet n'a pas le nom `ta3m-bledi-project`, modifier aussi `LOGIN_PAGE` et `HOME_PAGE` dans `Controller/AuthGuard.php`.

## Exécution

- **Front Office** : http://localhost/ta3m-bledi-project/View/FrontOffice/index.html
- **Connexion** : http://localhost/ta3m-bledi-project/View/FrontOffice/connexion.php
- **Back Office** : se connecter avec un compte admin (redirection automatique)

### Comptes de test

| Email | Mot de passe | Rôle |
|---|---|---|
| admin@taambledi.tn | Admin@2026 | Admin |
| ahmed@taambledi.tn | Ahmed@2026 | Agriculteur |
| salma@taambledi.tn | Salma@2026 | Agriculteur |

## Page profil

- En-tête avec photo (ou initiales), rôle, statut, date d'inscription et contact
- Chiffres clés : terrains, superficie totale, récoltes, badges et points
- Barre de **complétion du profil** (photo, téléphone, 1er terrain, 1re récolte, 1er badge)
- Onglets : **Aperçu** (derniers badges et récoltes), **Modifier le profil** (aperçu de la photo avant envoi, retirer la photo), **Sécurité** (changement du mot de passe avec indicateur de force, date de la connexion précédente, lien vers le Centre de sécurité), **Mes données** (RGPD), **Zone sensible** (supprimer son compte avec mot de passe + mot « SUPPRIMER »)
- Compte créé avec Google ou Apple : pas encore de mot de passe → « **Définir un mot de passe** » (sans ancien mot de passe) et suppression du compte avec le mot « SUPPRIMER » seulement

## Connexion sans mot de passe

- **Clé d'accès (passkey / WebAuthn)** : Face ID, empreinte digitale, Windows Hello ou PIN de l'appareil.
  On l'ajoute dans *Mon profil → Sécurité*, puis on clique « Face ID / empreinte » sur la page de connexion.
  Le serveur garde seulement la clé **publique** (table `passkey`) et vérifie la signature d'un défi aléatoire
  (`Controller/PasskeyController.php`, sans bibliothèque). Fonctionne sur `localhost` ou en HTTPS.
- **Google** et **Apple** : boutons « Continuer avec Google / Apple » sur les pages Connexion et Inscription (voir ci-dessous).
- Le code par **SMS** n'est pas inclus : il demande un service payant (ex. Twilio).

## Connexion avec Google et Apple

Protocole **OpenID Connect**, codé sans bibliothèque (`Controller/OAuthController.php`) :

- Google : *authorization code* + **PKCE** ; Apple : réponse en POST (`form_post`) et `client_secret` signé ES256 avec la clé `.p8`
- le paramètre `state` est **signé (HMAC-SHA256)** et valable 10 minutes (protection CSRF) ; un `nonce` empêche de rejouer un jeton
- le jeton `id_token` est vérifié : signature **RS256** avec les clés publiques du fournisseur (JWKS), émetteur, audience, expiration, nonce
- règles : compte déjà lié → connexion ; même email **vérifié** par le fournisseur → le compte est lié automatiquement ;
  sinon un compte AGRICULTEUR est créé (consentement daté). Email non vérifié d'un compte existant → refus.
  Compte bloqué ou supprimé → refus. Un compte Google/Apple ne peut être lié qu'à un seul compte Taam Bledi.
  On ne peut pas dissocier son **dernier** moyen de connexion.

**Configurer Google (gratuit)**

1. https://console.cloud.google.com → créer un projet → *API et services* → *Écran de consentement OAuth* (type Externe, ajouter votre email en utilisateur test).
2. *Identifiants* → *Créer des identifiants* → *ID client OAuth* → type **Application Web**.
3. *URI de redirection autorisés* : `http://localhost/ta3m-bledi-project/View/FrontOffice/oauthRetour.php`
4. Copier `Config/oauth.example.php` en `Config/oauth.php`, coller l'ID client et le code secret, et choisir une longue phrase pour `OAUTH_SECRET`.

**Configurer Apple** : demande un compte **Apple Developer payant** et un site en **HTTPS** (Apple refuse `localhost`).
Créer un *Services ID* (= `APPLE_CLIENT_ID`), une clé *Sign in with Apple* (fichier `.p8`, `APPLE_KEY_ID`) et noter le *Team ID*.
Sans configuration, le bouton affiche simplement « pas encore configurée ».

`Config/oauth.php` et les fichiers `.p8` contiennent des secrets : ils sont dans `.gitignore`.

## Centre de sécurité

Page `securite.php` (menu du prénom → *Centre de sécurité*) :

- **Niveau de protection** sur 4 : mot de passe, clé d'accès, compte Google/Apple lié, aucune connexion échouée depuis 30 jours
- **Journal des connexions** (table `journal_connexion`) : date, méthode, appareil, navigateur, IP, réussie / échouée et motif
- **Mes appareils** (table `appareil`) : un cookie aléatoire reconnaît l'appareil (seule son empreinte SHA-256 est enregistrée) ;
  « **Déconnecter tous les autres appareils** » les oublie et renouvelle le jeton de session
- **Règles métier** : 5 mots de passe faux à la suite → connexion par mot de passe **verrouillée 15 minutes** + email ;
  connexion depuis un **nouvel appareil** → **email d'alerte** (sauf le tout premier appareil)
- Back Office : `journalConnexions.php` (statistiques des 24 dernières heures, filtres, comptes verrouillés avec bouton « Déverrouiller »)

## Certificats de badges vérifiables

- Dans *Mes badges*, chaque badge obtenu a un bouton **Certificat** : page imprimable / enregistrable en PDF avec un **code unique** (`XXXX-XXXX-XXXX`) et un **QR code**
- Page **publique** `verifierCertificat.php` (QR code ou saisie du code) : **authentique**, **révoqué** ou **suspendu** (compte du titulaire supprimé ou bloqué)
- Règle métier : si l'admin **retire le badge** (ou supprime le badge), le certificat devient **révoqué** (date + motif) ; il reste vérifiable
- Relation : `Attribution 1 → 0..1 Certificat` (table `certificat`)

## Données personnelles (RGPD)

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
  class Appareil {
    empreinte
    nom
    derniereIp
    premiereConnexion
    derniereConnexion
  }
```

## Badges et points

La page *Mes badges* explique comment gagner des points : niveau actuel (Graine → Gardien de la terre),
les 3 étapes, le prochain badge conseillé et le tableau « badge → comment l'obtenir → points ».

## Envoi des emails (mot de passe oublié, alertes de sécurité)

Le code est envoyé avec Gmail (SMTP, sans bibliothèque externe : `Controller/MailHelper.php`).

1. Activez la validation en 2 étapes sur votre compte Google.
2. Créez un **mot de passe d'application** : https://myaccount.google.com/apppasswords
3. Copiez `Config/mail.example.php` en `Config/mail.php` et remplissez l'adresse Gmail et le mot de passe d'application.

`Config/mail.php` contient un secret : il est dans `.gitignore` et ne doit jamais être envoyé sur GitHub.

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

## Organisation Git

- `main` : version stable, intégrée
- Une branche par module : `utilisateurs-et-badges`, `terrains-recoltes`, …
- Intégration par **Pull Request** vers `main`
- Suivi des tâches : **GitHub Project Board** (To Do / In Progress / Done)

## Contributeurs

- Yasmine Neffeti
- Yomna Ghannem (modules Utilisateurs et Badges, Terrains et Récoltes)
- Lemis Zmander
- Meriam Guerrida
- Youssef Trabelsi
- Belhassen Ghaleb

## Remerciements

Nous remercions nos tuteurs à **Esprit** pour leur accompagnement et leurs conseils.
