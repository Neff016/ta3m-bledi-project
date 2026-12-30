# Tunisie 2050 – Taam Bledi (module de Meriam Guerrida)

Module **Tounes 2050** du projet Web 2A « Taam Bledi » (Esprit) :
explorer comment le climat transformera l'agriculture de chaque région tunisienne
(classes **Ville** et **Projection** du diagramme de classes).

Le module fait partie du site Taam Bledi : même en-tête, même menu (*Découvrir → Tunisie 2050*),
même compte, même langue (FR / EN / AR), même mode sombre et même Back Office que le reste du site.

## Fonctionnalités

**Front Office**
- Régions et gouvernorats avec recherche (`?page=tounes`)
- **Carte interactive** Leaflet des gouvernorats (`?page=carte`)
- Page région (`?page=tounes&id=…`) : navigation dans le temps (2025 → 2050), graphique température / pluie, cultures menacées
- Cultures menacées par année (`?page=cultures`) et découverte des cultures (`?page=decouvrir`)
- Comparaison « Avant · Aujourd'hui · 2050 » (`?page=comparer`)
- Missions (`?page=missions`) et parcours personnel (`?page=profil`)
- Avis des visiteurs (l'admin en est prévenu dans la cloche du site)
- Explication simulée par IA (`Model/ExplicationIA.php`, remplaçable par une vraie API)

**Back Office** (affiché dans le Back Office Taam Bledi, réservé aux comptes ADMIN)
- Tableau de bord (`?page=admin-dashboard`) — le nombre d'utilisateurs vient de la base du site
- CRUD **Régions** (Ville) et CRUD **Projections climatiques**
- Liste et suppression des **avis**
- Réinitialisation des données de démonstration

## Architecture (MVC)

```
Tunisie2050/
├── index.php            point d'entrée (session du site, constantes)
├── routes.php           routage index.php?page=<clé>
├── helpers.php          e(), h(), url(), admin_url(), csrf_*()
├── Controller/          Controller, AdminController (accès admin), Dashboard, Explore, Feedback, Projections, Regions, Ville
├── Model/               Ville, Projection, Feedback, ExplicationIA, Store (JSON), seed/ (données de départ)
├── View/
│   ├── FrontOffice/     layout.php + includes/ (en-tête et pied de page = ceux du site) + pages + features/ + assets/
│   └── BackOffice/      layout.php (Back Office du site) + pages/ + assets/
└── storage/             données JSON (créées automatiquement depuis Model/seed/)
```

Chaque page est du HTML pur : `Controller::render()` capture la vue dans `$content`, puis `layout.php` assemble les blocs communs.

## Connexion et sécurité

- **Pas de compte à part** : on se connecte sur la page de connexion du site (`View/FrontOffice/connexion.php`) ;
  les anciennes adresses `?page=connexion` et `?page=admin-login` y redirigent
- Back Office réservé au rôle **ADMIN** du site ; un agriculteur est renvoyé au site public
- Jeton **CSRF** sur tous les formulaires POST
- Anti **XSS** : toute sortie passe par `e()` / `h()` ; JSON injecté dans les pages avec `JSON_HEX_*`
- `storage/`, `Model/` et `Controller/` ne sont pas accessibles depuis le navigateur (`.htaccess`)

## Validation des saisies

- **Côté client** : `View/BackOffice/assets/js/validation.js` sur tous les formulaires `data-validate`
- **Côté serveur** : revalidation complète dans les `save()` des contrôleurs (formats, bornes, listes autorisées, unicité du nom de région / de l'année par région)

## Exécution

Aucune base de données à importer : les données sont dans `storage/*.json`.

| Page | URL |
|---|---|
| Front Office | `http://localhost/ta3m-bledi-project/Tunisie2050/index.php?page=tounes` |
| Back Office | `http://localhost/ta3m-bledi-project/Tunisie2050/index.php?page=admin-dashboard` (compte admin du site) |

Pour afficher les erreurs PHP en développement : variable d'environnement `APP_DEBUG=1`.

Voir aussi `FEATURES.md` et le README principal du projet.
