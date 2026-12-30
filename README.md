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
- Calendrier des ateliers (FO : `?page=calendrier`, BO : `?page=admin-calendrier`)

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
http://localhost/ta3m-bledi-project/
```

Pour accéder à la connexion du backoffice :

```text
http://localhost/ta3m-bledi-project/View/BackOffice/index.php
```

## Remerciements

Nous remercions nos tuteurs à **l’École Supérieure Privée d’Ingénierie et de Technologies (Esprit)** pour leur accompagnement et leurs conseils.
