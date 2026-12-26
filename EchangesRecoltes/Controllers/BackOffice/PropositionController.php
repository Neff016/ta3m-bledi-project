<?php
declare(strict_types=1);

namespace Controllers\BackOffice;

use Controllers\Auth;
use Controllers\PropositionCRUD;
use Models\Proposition;

/** Back Office : toutes les propositions d'échange (lecture seule, ce sont les membres qui décident). */
final class PropositionController extends ListController
{
    private const COLONNES = ['annonce', 'auteur', 'date', 'statut'];

    public function index(): void
    {
        Auth::requireAdmin();
        $query = array_filter([
            'annonce' => $this->text($_GET, 'annonce'),
            'statut'  => $this->choice($_GET, 'statut', Proposition::STATUTS),
        ], 'strlen') + $this->listParams($_GET, self::COLONNES);

        $this->render('BackOffice', 'propositions', [
            'title' => t('admin.all_proposals'), 'currentPage' => 'admin-propositions',
            'filters' => $query + ['annonce' => '', 'statut' => '', 'du' => '', 'au' => ''],
            'result'  => (new PropositionCRUD())->search($query, get_page(), $this->perPage($query)),
        ] + $this->listVars('admin-propositions', $query, 'date'));
    }
}
