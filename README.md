# Taam Bledi – Préservation des variétés agricoles tunisiennes

## Présentation

Ta3m Bledi est une plateforme web du projet Technologies Web à Esprit, en Tunisie. Elle permet de découvrir, préserver, cultiver et échanger des variétés agricoles traditionnelles tunisiennes.

## Fonctionnalités

- Comptes utilisateurs et badges
- Terrains et récoltes
- Plantation et suivi des cultures
- Musée des variétés, recommandations et ateliers

## Technologies

- PHP, MySQL et Apache (XAMPP)
- HTML, CSS, JavaScript et Bootstrap

## Architecture MVC

Le projet utilise une seule application et ses dossiers existants :

- Controller/ : contrôleurs des modules, dont Utilisateur, Terrain, Récolte, Badge, Plantation et Suivi
- Model/ : modèles partagés et modèles Plantation/Suivi
- View/FrontOffice/ : pages utilisateur et templates Front Office
- View/BackOffice/ : pages d’administration et template Back Office
- SQL/ : scripts SQL des modules
- index.php : routes du module Plantation et Suivi

Plantation et Suivi réutilisent les sessions de connexion du projet, Controller/AuthGuard.php et les rôles ADMIN et AGRICULTEUR. Un agriculteur ne voit et ne modifie que ses plantations vérifiées et leurs suivis. Les fonctions d’administration sont réservées au rôle ADMIN. Le CRUD Utilisateur existant reste dans le Back Office.

## Installation locale

1. Placer le dépôt dans le dossier htdocs de XAMPP.
2. Démarrer Apache et MySQL.
3. Créer/configurer la base Taam Bledi selon les scripts SQL principaux du dépôt.
4. Exécuter SQL/plantation_suivi.sql après la création de la table utilisateur du projet principal. Le script ajoute les tables, colonnes et relations du module sans supprimer ni migrer de données.
5. Ouvrir la page d’accueil à l’adresse http://localhost/ta3m-bledi-project/View/FrontOffice/index.html.

Les routes du module sont disponibles depuis les menus après connexion. La liste du CRUD Utilisateur est accessible à View/BackOffice/listeUtilisateurs.php.

## Démonstration locale Plantation/Suivi (sans connexion)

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

## Contributeurs

Yasmine Neffeti, Yomna Ghannem, Lemis Zmander, Meriam Guerrida, Youssef Trabelsi et Belhassen Ghaleb.

Projet Technologies Web – Esprit, Tunisie.