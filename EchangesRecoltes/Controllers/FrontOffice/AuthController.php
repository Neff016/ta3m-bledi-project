<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Config;
use Controllers\Auth;
use Controllers\Controller;
use Controllers\UtilisateurCRUD;

/** Connexion de démonstration (à remplacer par le login du Module 1, puis désactiver avec APP_DEV_LOGIN=0). */
final class AuthController extends Controller
{
    public function devLogin(): void
    {
        if (!Config::get('dev_login')) {
            $this->abort404();
        }
        $users = new UtilisateurCRUD();

        if ($this->isPost()) {
            verify_csrf();
            $user = $users->find($this->id($_POST, 'idUtilisateur'));
            if ($user === null) {
                flash('error', t('auth.unknown_user'));
                redirect('dev-login');
            }
            Auth::login($user);
            flash('success', t('auth.welcome', ['name' => $user->getPrenom()]));
            redirect($user->isAdmin() ? 'admin' : 'annonces');
        }

        $this->render('FrontOffice', 'dev_login', [
            'title' => t('auth.login'), 'currentPage' => 'dev-login', 'users' => $users->all(),
        ]);
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        // Déconnexion du site entier (même compte partout)
        header('Location: ' . Config::siteBase() . '/View/FrontOffice/deconnexion.php');
        exit;
    }
}
