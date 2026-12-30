<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Config;
use Controllers\Auth;
use Controllers\Controller;

/** Déconnexion : renvoie vers la déconnexion du site (un seul compte pour tout le site). */
final class AuthController extends Controller
{
    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        // Déconnexion du site entier (même compte partout)
        header('Location: ' . Config::siteBase() . '/View/FrontOffice/deconnexion.php');
        exit;
    }
}
