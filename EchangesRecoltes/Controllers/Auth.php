<?php
declare(strict_types=1);

namespace Controllers;

use Config;
use Models\Utilisateur;
use Throwable;

/**
 * Compte connecté du module « Échanges de récoltes ».
 *
 * Intégré au site Taam Bledi : on se connecte UNE seule fois, sur le site (View/FrontOffice/connexion.php).
 * Le site range le compte dans $_SESSION['user_id'], ['nom'], ['prenom'], ['role'] ('ADMIN' / 'AGRICULTEUR').
 * Ici, on retrouve ce compte (par son email) dans la table « utilisateur » du module, on le crée la
 * première fois, puis on remplit $_SESSION['user'] comme le reste du module l'attend.
 */
final class Auth
{
    /** Connexion de démonstration (seulement si APP_DEV_LOGIN=1). */
    public static function login(Utilisateur $u): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'idUtilisateur' => $u->getIdUtilisateur(),
            'nom'           => $u->getNom(),
            'prenom'        => $u->getPrenom(),
            'role'          => $u->getRole(),
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['echange_site_id']);
    }

    public static function user(): ?array
    {
        $idSite = (int) ($_SESSION['user_id'] ?? 0);

        // Personne n'est connecté sur le site
        if ($idSite === 0) {
            if (!Config::get('dev_login')) {
                unset($_SESSION['user'], $_SESSION['echange_site_id']);
            }
            return $_SESSION['user'] ?? null;
        }

        $_SESSION['derniere_activite'] = time();   // le site ne déconnecte pas quelqu'un qui utilise les échanges

        // Déjà retrouvé pendant cette session
        if ((int) ($_SESSION['echange_site_id'] ?? 0) === $idSite && isset($_SESSION['user'])) {
            return $_SESSION['user'];
        }

        try {
            $site = Config::getConnexionSite();
            $req = $site->prepare('SELECT nom, prenom, email, role FROM utilisateur WHERE id = :id');
            $req->execute(['id' => $idSite]);
            $compte = $req->fetch();
            if (!$compte) {
                return null;
            }

            // Ville affichée sur les annonces : la localisation du premier terrain du membre (si elle existe)
            $req = $site->prepare('SELECT localisation FROM terrain WHERE idUtilisateur = :id ORDER BY id LIMIT 1');
            $req->execute(['id' => $idSite]);
            $ville = (string) ($req->fetchColumn() ?: '');

            $role = strtoupper((string) $compte['role']) === 'ADMIN' ? 'admin' : 'membre';

            $pdo = Config::getConnexion();
            $req = $pdo->prepare('SELECT idUtilisateur, ville FROM utilisateur WHERE email = :email');
            $req->execute(['email' => $compte['email']]);
            $local = $req->fetch();

            if ($local === false) {
                $req = $pdo->prepare('INSERT INTO utilisateur (nom, prenom, email, role, ville)
                                      VALUES (:nom, :prenom, :email, :role, :ville)');
                $req->execute([
                    'nom' => $compte['nom'], 'prenom' => $compte['prenom'], 'email' => $compte['email'],
                    'role' => $role, 'ville' => mb_substr($ville, 0, 80),
                ]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $id = (int) $local['idUtilisateur'];
                $req = $pdo->prepare('UPDATE utilisateur SET nom = :nom, prenom = :prenom, role = :role,
                                             ville = IF(ville = \'\', :ville, ville)
                                      WHERE idUtilisateur = :id');
                $req->execute([
                    'nom' => $compte['nom'], 'prenom' => $compte['prenom'], 'role' => $role,
                    'ville' => mb_substr($ville, 0, 80), 'id' => $id,
                ]);
            }
        } catch (Throwable $e) {
            error_log('Échanges de récoltes : ' . $e->getMessage());
            return null;
        }

        $_SESSION['echange_site_id'] = $idSite;
        $_SESSION['user'] = [
            'idUtilisateur' => $id,
            'nom'           => (string) $compte['nom'],
            'prenom'        => (string) $compte['prenom'],
            'role'          => $role,
        ];
        return $_SESSION['user'];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['idUtilisateur'] ?? 0);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** Page de connexion du site Taam Bledi. */
    public static function loginUrl(): string
    {
        return Config::siteBase() . '/View/FrontOffice/connexion.php';
    }

    /** Envoie vers la connexion du site si personne n'est connecté. */
    public static function require(): void
    {
        if (!self::check()) {
            if (Config::get('dev_login')) {
                flash('error', t('auth.required'));
                redirect('dev-login');
            }
            header('Location: ' . self::loginUrl());
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::require();
        if (!self::isAdmin()) {
            (new FrontOffice\ErrorController())->forbidden();
            exit;
        }
    }
}
