<?php
require_once __DIR__ . '/AdminController.php';

class DashboardController extends AdminController
{
    public function index(): void
    {
        $this->requireLogin();
        $villes = Store::all('villes');
        $projs  = Store::all('projections');
        // Nombre réel de comptes du site (table utilisateur de la base ta3m_bledi), pas une copie
        require_once __DIR__ . '/../../Config/config.php';
        try {
            $nbUtilisateurs = (int) config::getConnexion()->query("SELECT COUNT(*) FROM utilisateur WHERE statut IS NULL OR statut <> 'SUPPRIME'")->fetchColumn();
        } catch (Throwable $e) {
            $nbUtilisateurs = 0;
        }
        $critiques = count(array_filter($projs, fn($p) => $p['stressHydrique'] === 'Critique'));
        $this->renderAdmin('dashboard', 'dashboard', 'Tableau de bord', compact('villes', 'projs', 'nbUtilisateurs', 'critiques'));
    }

    public function reset(): void
    {
        $this->requireLogin();
        $this->requirePost('dashboard');
        Store::reset();
        $this->flash('Régions et projections réinitialisées depuis les seeds.');
        $this->redirect('dashboard');
    }
}
