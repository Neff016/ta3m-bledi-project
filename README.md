# Ta3m Bledi – Tunisie2050

Plateforme de préservation et de valorisation des variétés agricoles tunisiennes.

Projet Web 2A « Ta3m Bledi » (Esprit School of Engineering). Le code se trouve dans le dossier [`Tunisie2050/`](Tunisie2050/).

## Modules

| Module | Contenu | Stockage |
|--------|---------|----------|
| **Tounes 2050** | Régions (Ville) et projections climatiques 2025 → 2050, cultures menacées, explication IA simulée | Fichiers JSON (`storage/`) |
| **Terrains et Récoltes** | Gestion des terrains agricoles et des récoltes | MySQL (`SQL/ta3m_bledi_terrains_recoltes.sql`) |
| **Utilisateurs et Badges** | Comptes, rôles, badges | MySQL (`SQL/ta3m_bledi_utilisateurs_badges.sql`) |

## Fonctionnalités

**Front-Office** (thème vert Ta3m Bledi)
- Carte interactive des 24 gouvernorats + liste des régions avec recherche
- Page région : navigation dans le temps (2025 → 2050), graphique température / pluie, cultures menacées
- Comparaison « Avant · Aujourd'hui · 2050 »
- « Surprends-moi » : découverte d'une culture au hasard
- Missions quotidiennes, points, badges, favoris, profil
- Interface en 3 langues : français, arabe (RTL) et anglais
- Mode sombre, recherche intelligente (`Ctrl/Cmd + K`), notifications
- Bouton de feedback, lu ensuite dans le back-office

**Back-Office** (template PlainAdmin)
- Connexion par e-mail et mot de passe (rôles `admin` et `utilisateur`)
- CRUD Régions, Projections et Utilisateurs (rôles, blocage / déblocage)
- Consultation des feedbacks, tableau de bord, réinitialisation des données de démonstration

La liste détaillée des ajouts récents est dans [`Tunisie2050/FEATURES.md`](Tunisie2050/FEATURES.md).

## Architecture (MVC)

```
Tunisie2050/
├── index.php            point d'entrée (session sécurisée, constantes)
├── routes.php           routage  index.php?page=<clé>
├── helpers.php          e(), h(), url(), admin_url(), csrf_*()
├── Config/              connexion PDO (config.php)
├── Controller/          contrôleurs (Auth, Users, Regions, Projections, Terrain, Recolte, Badge, Feedback...)
├── Model/               modèles (Ville, Projection, Utilisateur, Terrain, Recolte, Badge, Feedback...) + seed/
├── SQL/                 scripts de création des tables MySQL
├── View/
│   ├── FrontOffice/     layout.php + includes/ + pages
│   └── BackOffice/      layout.php + partials/ + pages/
└── storage/             données JSON (créées automatiquement depuis Model/seed/)
```

## Sécurité

- Mots de passe hachés avec `password_hash()` / `password_verify()`
- `session_regenerate_id(true)` à la connexion, cookie `HttpOnly` + `SameSite=Lax`, expiration après 30 min d'inactivité
- Jeton CSRF sur tous les formulaires POST
- Protection XSS : toute sortie passe par `e()` / `h()`
- Contrôle des rôles sur chaque route du back-office
- Limitation des tentatives de connexion (5 échecs → blocage 60 s)
- Validation des saisies côté client (JavaScript) et côté serveur (PHP)

## Installation

Prérequis : **PHP ≥ 8.1**. MySQL n'est nécessaire que pour les modules Terrains / Récoltes et Utilisateurs / Badges.

1. Cloner le dépôt et passer sur la branche `Tunisie2050` :
   ```bash
   git clone https://github.com/Neff016/ta3m-bledi-project.git
   cd ta3m-bledi-project
   git checkout Tunisie2050
   ```
2. (Modules MySQL) Dans phpMyAdmin, exécuter les scripts de `Tunisie2050/SQL/`. Les identifiants de la base sont dans `Tunisie2050/Config/config.php` (base `ta3m_bledi`, utilisateur `root`, mot de passe vide par défaut sous XAMPP).
3. Lancer le site :
   ```bash
   cd Tunisie2050
   php -S localhost:8000
   ```
   Ou copier le dossier `Tunisie2050` dans `htdocs` (XAMPP) puis ouvrir `http://localhost/Tunisie2050/index.php`.

| Page | URL |
|------|-----|
| Front-Office | `index.php?page=tounes` |
| Back-Office | `index.php?page=admin-login` |
| Connexion | `index.php?page=connexion` |

### Comptes de test

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| admin | `admin@tunisie2050.tn` | `Admin@2050` |
| utilisateur (site public uniquement) | `user@tunisie2050.tn` | `User@2050` |

Supprimer `storage/*.json` régénère les données de démonstration depuis `Model/seed/`.

## Limites connues

- Points, badges, missions et favoris sont stockés dans le navigateur du visiteur (`localStorage`) et ne suivent pas l'utilisateur d'un appareil à l'autre.
- Les statuts de variétés menacées et les profils de gouvernorats sont du contenu éditorial à valider ; ce n'est pas une liste rouge officielle.
- Le « Avant » de la comparaison est une estimation illustrative (−0,9 °C, +7 % de pluie), pas une mesure.
- Données de la carte : © contributeurs OpenStreetMap (ODbL), voir `Tunisie2050/View/FrontOffice/assets/data/README-data-licence.txt`.

## Git

Une branche par fonctionnalité, commits réguliers, fusion vers `main` par pull request.
