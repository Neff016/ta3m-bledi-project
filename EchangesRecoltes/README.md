# Racines de Demain – Module 5 : Échanges de récoltes

> **Intégré au site Taam Bledi (branche INTEGRETION-FINALE)** — dossier `EchangesRecoltes/`
> - Adresse : `http://localhost/ta3m-bledi-project/EchangesRecoltes/index.php?page=annonces` (menu « Échanges » du site).
> - Base : importer une fois `EchangesRecoltes/racines_de_demain.sql` dans phpMyAdmin (crée la base `racines_de_demain`, la base `ta3m_bledi` n'est pas modifiée).
> - Connexion : le compte du site (`View/FrontOffice/connexion.php`). `Controllers/Auth.php` retrouve le compte par son email et le crée dans la table `utilisateur` du module la première fois. La connexion de démonstration `dev-login` est désactivée (`APP_DEV_LOGIN=1` pour la réactiver).
> - Même en-tête, menu, pied de page, langue FR/EN/AR (cookie `taam_lang`), mode sombre et cloche de notifications que le reste du site. Back Office : section « Échanges de récoltes » dans le menu du Back Office Taam Bledi.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4) ![Database](https://img.shields.io/badge/database-MySQL%20%2F%20PDO-00758f) ![Architecture](https://img.shields.io/badge/architecture-MVC-556b2f)

## Table of Contents
- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Database](#database)
- [Security](#security)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Acknowledgments](#acknowledgments)

## Overview
This project was developed as part of the **Web Technologies Project (PW) – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

**Racines de Demain** (Ta3m Bledi) is a web platform to discover, preserve, grow and exchange traditional Tunisian crop varieties. This repository contains **Module 5 – Échanges de récoltes**: a peer-to-peer marketplace where members publish their surplus harvest (seeds, fruit, vegetables, herbs) and negotiate exchanges with other members, plus the administrator tools to moderate it.

> *« Hier, aujourd’hui, demain : la terre tunisienne entre nos mains. »*

## Features
**Front Office**
- Browse, search and filter announcements (`annonces`) with pagination – open to visitors
- Rule-based **suggestions** for logged-in members (`AnnonceController::suggestionsFor()`, ready to be replaced by the AI service)
- Publish, edit and delete your own announcements, with photo upload (JPG/PNG/WebP, 5 MB)
- Make an exchange proposal on someone else's announcement (one pending proposal per member per announcement)
- Answer proposals: **accepting** one marks the announcement as *échangée* and automatically refuses the other pending proposals (one SQL transaction)
- Report an announcement (one report per member); it is hidden from the public after 3 reports (`report_threshold`)
- "Mes annonces" and "Mes propositions" dashboards
- **Messages** between an interested member and the author of an announcement (one conversation per member per announcement, with a per-minute sending limit against spam)
- **Notifications** (new proposal, accepted / refused proposal, new message, reported announcement, new announcement), with a bell counter refreshed every 30 seconds
- **Map** of the announcements by city (Google Maps)
- Exports: PDF sheet of an announcement, CSV (Excel) file of your own announcements
- Client-side + server-side input validation (*contrôle de saisie*)
- Three languages: French, Arabic and English (`?lang=`, remembered in the session and a cookie); Arabic pages are displayed right to left (`dir="rtl"` + `rtl.css`)

**Back Office (admin)**
- Dashboard: counters, this month compared with the same days of the previous month, announcements waiting for moderation, most-published products, recent activity
- Four charts drawn with **Chart.js** (local file, no CDN): announcements per month, by category, proposal statuses, top 5 locations; each chart can also show its numbers in a table
- List / filter / search all announcements, change status, delete (use cases *Gérer les annonces* and *Supprimer annonce signalée*)
- Bulk actions on the announcements list: select several rows, then change their status or delete them
- Announcement detail with every proposal
- Proposals: list of all proposals with filters
- Reports: reported announcements, with *reactivate* and *delete* actions
- Members: list and member page (read-only; accounts belong to Module 1)
- Lists: sortable columns and rows per page (10, 15, 25, 50 or 100; default 15)
- Side menu by sections with counters, a collapsed mode remembered in the browser (`localStorage`) and a drawer on mobile
- Exports of the filtered list: CSV (Excel) and PDF report

## Tech Stack
### Frontend
- HTML5, CSS3 (custom stylesheet using the project's *charte graphique*: blue, olive green, terracotta, red, gold, cream)
- Vanilla JavaScript (form validation, confirmations, notification counter, map)
- **Chart.js** for the admin charts, stored in the project (`Views/BackOffice/assets/js/chart.umd.min.js`, license in `chart.LICENSE.md`)
- **Cairo** font loaded from **Google Fonts**, only for the Arabic pages
- Template integration pattern from the *Template Integration* workshop (`partials/`, `layout.php`)

### Backend
- PHP 8.1+ (no framework, `declare(strict_types=1)`), object-oriented, MVC
- **MySQL / MariaDB** accessed through **PDO** (prepared statements, transactions)
- **Dompdf** (installed with Composer) for the PDF exports
- Apache 2.4 (XAMPP) for local development

## Architecture
PHP MVC. `config.php` lives at the root, outside the MVC folders.

```
config.php                     settings + PDO connection (class Config::getConnexion()), session start
index.php                      single entry point  (index.php?page=<key>)
racines_de_demain.sql          database schema + demo data
demo_tableau_de_bord.sql       optional: 12 months of demo listings for the admin charts
migrations/                    SQL scripts to update a database created before messages and notifications (001, 002)
composer.json  composer.lock   PHP libraries (Dompdf), installed in vendor/ (git-ignored)
includes/lang.php              language of the visitor (fr, ar, en) and translation function t()
lang/                          texts of each language: fr.php · ar.php · en.php
Models/                        entity classes (from the class diagram)
├── Entity.php                 abstract base class (inheritance, read-only array access for the views)
├── Annonce.php                private properties + constructor + getters / setters
├── Proposition.php
├── Conversation.php
├── Message.php
├── Notification.php
└── Utilisateur.php            read-only (belongs to Module 1)
Controllers/
├── AnnonceCRUD.php            CRUD of Annonce      (PDO: create / read / update / delete + search, report, stats)
├── PropositionCRUD.php        CRUD of Proposition  (+ accept in a transaction)
├── ConversationCRUD.php       conversations and their messages
├── NotificationCRUD.php       notifications of the members
├── UtilisateurCRUD.php        read-only access to users
├── StatistiqueCRUD.php        read-only figures of the admin dashboard
├── Controller.php             base class: render() gives the views all the data they display
├── ListQuery.php              trait: filtered, sorted (TRIS whitelist) and paginated lists
├── Auth.php  Upload.php  Validator.php  Export.php  Pdf.php  helpers.php  routes.php
├── FrontOffice/               AnnonceController · PropositionController · ConversationController ·
│                              NotificationController · AuthController · ErrorController
└── BackOffice/                ListController (base of the admin lists) · DashboardController ·
                               AnnonceController · PropositionController · SignalementController ·
                               MembreController
Views/
├── FrontOffice/               layout.php · partials/ · pages/ · pdf/ · assets/ (css, js, img)
├── BackOffice/                layout.php · partials/ · pages/ · pdf/ · assets/ (css, js with Chart.js, img)
└── shared/                    lang_switch.php (language menu) · flags/
uploads/annonces/              user photos (git-ignored, except .gitkeep and .htaccess)
```

**Class diagram → code.** `Annonce` and `Proposition` follow the project class diagram (same attributes and status values: `active / échangée / signalée`, `en attente / acceptée / refusée`; `Utilisateur 1—0..* Annonce 1—0..* Proposition`). `Utilisateur` belongs to Module 1; it is only read here.

**OOP concepts used:** classes and objects, constructors, encapsulation (private properties), getters / setters, inheritance (`Entity` → `Annonce`, `Proposition`, `Conversation`, `Message`, `Notification`, `Utilisateur`), `final` classes, namespaces and autoloading.

**Use cases covered:** Consulter les annonces (+ Suggestion IA), Faire une proposition, Publier une annonce, Répondre à une proposition, Signaler une annonce, Gérer les annonces, Supprimer annonce signalée.

## Database
Seven tables: `utilisateur`, `annonce`, `proposition`, `signalement`, `conversation`, `message`, `notification`.

```
utilisateur 1 ──< annonce 1 ──< proposition >── 1 utilisateur
                     │
                     ├──< signalement >── 1 utilisateur
                     │
                     └──< conversation >── 1 utilisateur (interested member)
                               │
                               └──< message >── 1 utilisateur (sender)

utilisateur 1 ──< notification (about one annonce, optionally one conversation)
```

- Foreign keys with `ON DELETE CASCADE`: deleting an announcement removes its proposals, reports, conversations, messages and notifications.
- `INNER JOIN` between `annonce` / `proposition` and `utilisateur` to display the author's name and city.
- A composite primary key on `signalement (idAnnonce, idUtilisateur)` guarantees one report per member.
- A unique key on `conversation (idAnnonce, idMembre)` guarantees one conversation per member per announcement.
- A database created before messages and notifications existed can be updated without losing data by running the scripts of `migrations/` in order.

## Security
- **SQL injection:** every query that contains user data uses PDO prepared statements with bound parameters (real prepares, `ATTR_EMULATE_PREPARES = false`); fixed queries without any user data use `query()` (e.g. `AnnonceCRUD::stats()`); `LIMIT/OFFSET` bound as integers; the sort column chosen in the lists goes through a whitelist (`TRIS` constants, applied by `ListQuery::orderBy()`) and the direction can only be `ASC` or `DESC`; the other `ORDER BY` are written in the code; `%` and `_` escaped in `LIKE` searches.
- **XSS:** every value printed in the views goes through `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8); the JavaScript only uses `textContent`.
- **CSRF:** a random token (`random_bytes`) in every POST form, checked with `hash_equals()`; state-changing actions accept POST only.
- **Access control:** `Auth::require()` / `Auth::requireAdmin()` on every protected route, plus ownership checks (a member can only edit/delete their own announcements and answer proposals on them).
- **File upload:** size limit, extension whitelist, real MIME type detected with `finfo` + `getimagesize()`, random file name, extension taken from the detected MIME type; `uploads/annonces/.htaccess` blocks script execution and directory listing.
- **Input validation:** server-side `Validator` (required fields, lengths matching the SQL columns, quantity format and range, category/unit whitelists, array parameters rejected).
- **Sessions & headers:** `HttpOnly` + `SameSite=Lax` cookie (`Secure` on HTTPS), `session.use_strict_mode`, session id regenerated at login; `X-Content-Type-Options`, `X-Frame-Options` and `Referrer-Policy` headers.

## Contributors
| Name | Role | Module |
|------|------|--------|
| Yasmine Neffeti | CEO – Agricultural Economist | |
| Yomna Ghannem | CTO – Technology Lead | |
| Lemis Zmander | Agronomist | |
| Meriam | Rural Innovation Consultant | |
| Youssef Trabelsi | Team member | |
| Belhassen Ghaleb | Team member | Module 5 – Échanges de récoltes |

## Academic Context
Developed at **Esprit School of Engineering – Tunisia**
Web Technologies Project (PW) – 2A | Class 2A2 | 2026–2027

Contributes to UN SDGs 2 (Zero Hunger), 11 (Sustainable Cities), 12 (Responsible Consumption), 13 (Climate Action) and 15 (Life on Land).

## Getting Started
### Requirements
[XAMPP](https://www.apachefriends.org/) (Apache + PHP 8.1+ + MySQL/MariaDB + phpMyAdmin) and [Composer](https://getcomposer.org/). The PHP extensions `pdo_mysql`, `mbstring`, `dom` and `fileinfo` are enabled by default in XAMPP; enable `gd` (remove the `;` before `extension=gd` in `C:\xampp\php\php.ini`, then restart Apache) so that photos appear in the PDF exports.

### Installation (XAMPP)
1. **Get the code** into XAMPP's web folder, e.g. `C:\xampp\htdocs\racines-de-demain`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/<organisation>/Esprit-PW-2A2-2026-RacinesDeDemain.git racines-de-demain
   ```
   (or copy the project folder there).
2. **Install the PHP libraries** (Dompdf, used for the PDF exports) in the project folder:
   ```bash
   cd C:\xampp\htdocs\racines-de-demain
   composer install
   ```
   This creates the `vendor/` folder (git-ignored). Without it the site still works; only the PDF exports show a message.
3. **Start Apache and MySQL** from the XAMPP Control Panel.
4. **Create the database:** open <http://localhost/phpmyadmin> → *Importer* → choose `racines_de_demain.sql` → *Exécuter*.
   It creates the database `racines_de_demain` with demo data. To reset the demo data, import it again.
5. **Open the site:** <http://localhost/racines-de-demain/index.php?page=annonces>

### Environment variables
No configuration is needed on XAMPP: the defaults below are used when a variable is not defined. On a real server, set them (e.g. `SetEnv APP_DEBUG 0` in the Apache configuration, or in the host's dashboard).

| Variable | Default | Role |
|----------|---------|------|
| `APP_DEBUG` | `1` | `1` shows error details (local), `0` hides them (production) |
| `APP_DEV_LOGIN` | `1` | `1` enables the demo login page `dev-login`, `0` disables it (production) |
| `DB_HOST` | `localhost` | MySQL host |
| `DB_PORT` | `3306` | MySQL port |
| `DB_NAME` | `racines_de_demain` | database name |
| `DB_USER` | `root` | MySQL user |
| `DB_PASS` | _(empty)_ | MySQL password |

### Demo accounts
`index.php?page=dev-login` lets you log in as *Admin Racines* (admin), *Amel Ben Salah*, *Karim Jebali* or *Sonia Mansouri*.
Back Office: `index.php?page=admin` (admin account).

### Integrating with the other modules
- **Module 1 (Utilisateurs):** the real login only has to store `idUtilisateur`, `nom`, `prenom`, `role` in `$_SESSION['user']` (see `Controllers/Auth.php`). Then disable the demo login with `APP_DEV_LOGIN=0`.
- **Template:** `Views/FrontOffice/layout.php` and `Views/BackOffice/layout.php` assemble the `partials/` like in the workshop; replace the markup inside `partials/*` and the CSS in each office's `assets/css`, keeping the PHP variables (`$title`, `$currentPage`, `$content`).
- **AI:** replace the body of `AnnonceController::suggestionsFor()` (FrontOffice) with a call to an AI service.

## Acknowledgments
- Esprit School of Engineering – Tunisia, for the academic framework and workshops
- Slow Food, ATP (Maisons des semences) and the Tunisian farmers whose heritage inspired the project
