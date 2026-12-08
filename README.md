# Taam Bledi – Préservation des variétés agricoles tunisiennes

## Présentation

Ce projet a été développé dans le cadre du **Projet Technologies Web** à **l’École Supérieure Privée d’Ingénierie et de Technologies (Esprit)** – Tunisie, durant l’année universitaire 2026–2027.

**Ta3m Bledi** est une plateforme web permettant de découvrir, préserver, cultiver et échanger des variétés agricoles traditionnelles tunisiennes menacées par le changement climatique.

## Fonctionnalités

- Comptes utilisateurs et badges
- Musée des variétés disparues et témoignages
- Mes plantations&#x20;
- Tounes 2050&#x20;
- Échange de récoltes
- Ateliers&#x20;

## Technologies utilisées

### Frontend

- HTML5, CSS, JavaScript


### Backend

- PHP&#x20;
- MySQL
- XAMPP / Apache

## Architecture

Le projet suit le modèle **MVC (Modèle – Vue – Contrôleur)** :

- `Controllers/` : gèrent les requêtes et choisissent la vue à afficher
- `Models/` : contiennent les classes et assurent l'accès aux données
- `Views/` : contiennent les pages du Front Office et du Back Office, avec `includes/` et `partials/`

## Contributeurs

- Yasmine Neffeti
- Yomna Ghannem
- Lemis Zmander
- Meriam Guerrida
- Youssef Trabelsi
- Belhassen Ghaleb

## Contexte académique

Développé à **l’École Supérieure Privée d’Ingénierie et de Technologies (Esprit)** – Tunisie.

Projet Technologies Web | 2026–2027

## Démarrage du projet

1. Cloner le repository :

```bash
git clone https://github.com/Neff016/ta3m-bledi-project.git
```

2. Placer le projet dans le dossier `htdocs` de XAMPP.
3. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.
4. Ouvrir dans le navigateur :

```text
http://localhost/ta3m-bledi-project/View/FrontOffice/index.html
```

## Module Plantation et Suivi

Le module utilise les sessions et les rôles existants (`user_id`, `AGRICULTEUR` et `ADMIN`). Les contrôleurs appellent `requireLogin()` en Front Office et `requireAdmin()` en Back Office. Il n'y a pas de route de démonstration ni de dépendance à `ta3m_bledi_demo`.

- Front Office : `http://localhost/ta3m-bledi-project/View/FrontOffice/plantations.php`
- Back Office : `http://localhost/ta3m-bledi-project/View/BackOffice/plantations.php`

Les deux routes réutilisent les gabarits communs. Les images sont enregistrées sous `uploads/plantation_suivi/` avec des chemins relatifs au projet.

### Base de données

Le module utilise `ta3m_bledi`. Avant l'installation, vérifier que les tables communes `utilisateur` et `varieties` existent. Après sauvegarde et autorisation du responsable de la base, sélectionner `ta3m_bledi` dans phpMyAdmin et importer `SQL/plantation_suivi.sql`. Ce script ajoute le schéma Plantation/Suivi, conserve les données déjà présentes et ne crée aucun compte ni donnée personnelle. Il ajoute également `height_cm` et permet les anciens et nouveaux stades de suivi.

`Config/config.php` conserve la connexion PDO commune du projet. Le dossier `uploads/plantation_suivi/` doit être accessible en écriture par Apache pour l'ajout de photos.

## Remerciements

Nous remercions nos tuteurs à **l’École Supérieure Privée d’Ingénierie et de Technologies (Esprit)** pour leur accompagnement et leurs conseils.
