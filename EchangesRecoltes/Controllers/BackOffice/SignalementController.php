<?php
declare(strict_types=1);

namespace Controllers\BackOffice;

use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Models\Annonce;

/**
 * Back Office : annonces signalées, avec les membres qui les ont signalées.
 * Réactiver et Supprimer passent par AnnonceController (status et delete).
 */
final class SignalementController extends ListController
{
    private const COLONNES = ['titre', 'auteur', 'signalements', 'statut'];

    public function index(): void
    {
        Auth::requireAdmin();
        $annonces = new AnnonceCRUD();
        $query = array_filter([
            'q'      => $this->text($_GET, 'q'),
            'statut' => $this->choice($_GET, 'statut', Annonce::STATUTS),
        ], 'strlen') + array_diff_key($this->listParams($_GET, self::COLONNES), ['du' => 1, 'au' => 1]);

        // Sans tri choisi : les annonces à traiter d'abord, puis les plus signalées.
        $result = $annonces->search($query + ['signalees' => true, 'tri' => 'moderation', 'sens' => 'desc'],
            get_page(), $this->perPage($query));

        $this->render('BackOffice', 'signalements', [
            'title' => t('field.reports'), 'currentPage' => 'admin-signalements',
            'filters' => $query + ['q' => '', 'statut' => ''],
            'result'  => $result,
            'reports' => $annonces->reports(array_map(fn(Annonce $a) => $a->getIdAnnonce(), $result['items'])),
        ] + $this->listVars('admin-signalements', $query, ''));
    }
}
