<?php
declare(strict_types=1);

namespace Controllers\BackOffice;

use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Controllers\UtilisateurCRUD;

/** Back Office : membres (lecture seule, les comptes appartiennent au module de connexion). */
final class MembreController extends ListController
{
    private const COLONNES = ['nom', 'email', 'ville', 'role', 'annonces', 'propositions'];

    public function index(): void
    {
        Auth::requireAdmin();
        $query = array_filter(['q' => $this->text($_GET, 'q')], 'strlen')
            + array_diff_key($this->listParams($_GET, self::COLONNES), ['du' => 1, 'au' => 1]);

        $this->render('BackOffice', 'membres', [
            'title' => t('admin.members'), 'currentPage' => 'admin-membres',
            'filters' => $query + ['q' => ''],
            'result'  => (new UtilisateurCRUD())->search($query, get_page(), $this->perPage($query)),
        ] + $this->listVars('admin-membres', $query, 'nom', 'asc'));
    }

    public function show(): void
    {
        Auth::requireAdmin();
        $membre = (new UtilisateurCRUD())->findWithCounts($this->id($_GET)) ?? $this->abort404();

        $this->render('BackOffice', 'membre', [
            'title' => $membre->getNomComplet(), 'currentPage' => 'admin-membres',
            'parents'  => [['label' => t('admin.members'), 'url' => url('admin-membres')]],
            'membre'   => $membre,
            'annonces' => (new AnnonceCRUD())->findByUser($membre->getIdUtilisateur()),
        ]);
    }
}
