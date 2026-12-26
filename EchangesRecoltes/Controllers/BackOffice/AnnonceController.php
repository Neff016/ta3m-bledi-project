<?php
declare(strict_types=1);

namespace Controllers\BackOffice;

use Config;
use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Controllers\Export;
use Controllers\Pdf;
use Controllers\PropositionCRUD;
use Controllers\Upload;
use Models\Annonce;

/** Back Office : gérer les annonces / supprimer une annonce signalée. */
final class AnnonceController extends ListController
{
    /** Colonnes triables de la liste => intitulé. */
    private const COLONNES = [
        'id' => 'field.id', 'titre' => 'field.title', 'auteur' => 'field.author', 'categorie' => 'field.category',
        'signalements' => 'field.reports', 'statut' => 'field.status', 'date' => 'field.published_on',
    ];

    private AnnonceCRUD $annonces;

    public function __construct()
    {
        $this->annonces = new AnnonceCRUD();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $query = $this->filters();

        $this->render('BackOffice', 'annonces', [
            'title' => t('admin.manage'), 'currentPage' => 'admin-annonces',
            'filters' => $query + ['q' => '', 'statut' => '', 'categorie' => '', 'du' => '', 'au' => ''],
            'categories' => Config::get('categories'),
            'result'  => $this->annonces->search($query, get_page(), $this->perPage($query)),
        ] + $this->listVars('admin-annonces', $query, 'date'));
    }

    /** Export Excel (CSV) : mêmes filtres et même tri que la liste, sans pagination. */
    public function csv(): void
    {
        Auth::requireAdmin();

        $rows = array_map(fn(Annonce $a) => [
            (int) $a->getIdAnnonce(),
            $a->getTitre(),
            t_value('category', $a->getCategorie()),
            $a->getProduit(),
            Export::number($a->getQuantite()),
            t_value('unit', $a->getUnite()),
            $a->getEchangeSouhaite(),
            $a->getLocalisation(),
            t_value('status', $a->getStatut()),
            $a->getNbSignalements(),
            (string) $a->getExtra('auteurNom', ''),
            Export::date($a->getDatePublication()),
        ], $this->annonces->findAll($this->filters()));

        Export::csv(t('file.listings') . '-' . Export::today() . '.csv', [
            t('field.id'), t('field.title'), t('field.category'), t('field.product'), t('field.quantity'),
            t('field.unit'), t('field.wanted'), t('field.location'), t('field.status'), t('field.reports'),
            t('field.author'), t('field.published_on'),
        ], $rows);
    }

    /** Rapport PDF (paysage) : mêmes filtres et même tri que la liste. */
    public function pdf(): void
    {
        Auth::requireAdmin();
        $query = $this->filters();

        if (!Pdf::available()) {
            flash('error', t('pdf.unavailable'));
            redirect('admin-annonces', $query);
        }

        $html = with_lang(pdf_lang(), fn() => $this->capture('BackOffice', 'annonces', [
            'annonces'    => $this->annonces->findAll($query),
            'filters'     => array_diff_key($query, ['tri' => 1, 'sens' => 1, 'parPage' => 1]),
            'sortLabel'   => t(self::COLONNES[$query['tri'] ?? 'date']),
            'sortDir'     => t(($query['sens'] ?? 'desc') === 'desc' ? 'admin.sort_desc' : 'admin.sort_asc'),
            'generatedAt' => Pdf::generatedAt(),
        ]));
        Pdf::download($html, t('file.report') . '-' . Export::today() . '.pdf', 'landscape', true);
    }

    public function show(): void
    {
        Auth::requireAdmin();
        $annonce = $this->annonces->find($this->id($_GET)) ?? $this->abort404();

        $this->render('BackOffice', 'annonce', [
            'title' => $annonce->getTitre(), 'currentPage' => 'admin-annonces',
            'parents' => [['label' => t('admin.manage'), 'url' => url('admin-annonces')]],
            'annonce'      => $annonce,
            'propositions' => (new PropositionCRUD())->findByAnnonce($annonce->getIdAnnonce()),
        ]);
    }

    public function status(): void
    {
        $this->requirePost();
        Auth::requireAdmin();
        $annonce = $this->annonces->find($this->id($_POST)) ?? $this->abort404();
        $statut = (string) ($_POST['statut'] ?? '');

        if (in_array($statut, Annonce::STATUTS, true)) {
            $this->annonces->updateStatus($annonce->getIdAnnonce(), $statut);
            flash('success', t('admin.status_updated'));
        } else {
            flash('error', t('admin.status_invalid'));
        }
        if (($_POST['from'] ?? '') === 'detail') {
            redirect('admin-annonce', ['id' => $annonce->getIdAnnonce()]);
        }
        $this->back();
    }

    public function delete(): void
    {
        $this->requirePost();
        Auth::requireAdmin();
        $annonce = $this->annonces->find($this->id($_POST)) ?? $this->abort404();

        Upload::delete($annonce->getPhoto());
        $this->annonces->delete($annonce->getIdAnnonce());
        flash('success', t('admin.deleted'));
        $this->back();
    }

    /** Actions groupées : changer le statut ou supprimer les annonces cochées. */
    public function bulk(): void
    {
        $this->requirePost();
        Auth::requireAdmin();

        $annonces = $this->annonces->findMany($this->ids());
        $ids = array_map(fn(Annonce $a) => $a->getIdAnnonce(), $annonces);
        $action = $_POST['action'] ?? '';
        $statut = $this->choice($_POST, 'statut', Annonce::STATUTS);

        if (!$ids) {
            flash('error', t('admin.bulk_none'));
        } elseif ($action === 'delete') {
            $this->annonces->deleteMany($ids);
            foreach ($annonces as $a) {
                Upload::delete($a->getPhoto());
            }
            flash('success', t('admin.bulk_deleted', ['n' => count($ids)]));
        } elseif ($action === 'status' && $statut !== '') {
            $this->annonces->updateStatusMany($ids, $statut);
            flash('success', t('admin.bulk_updated', ['n' => count($ids), 'status' => t_value('status', $statut)]));
        } else {
            flash('error', t('admin.status_invalid'));
        }
        $this->back();
    }

    /** Identifiants cochés : chiffres uniquement, sans doublon, au plus une page entière. @return int[] */
    private function ids(): array
    {
        $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
        $ids = array_filter($ids, fn(mixed $v) => is_string($v) && ctype_digit($v) && strlen($v) <= 10);
        return array_slice(array_values(array_unique(array_map('intval', $ids))), 0, max(self::PAR_PAGE));
    }

    /** Retour à la page d'origine ; le champ « retour » garde les filtres, le tri et la page. */
    private function back(): never
    {
        $from = $_POST['from'] ?? '';
        if ($from === 'dashboard') {
            redirect('admin');
        }
        parse_str($this->text($_POST, 'retour'), $source);
        $page = $this->id($source, 'p');
        redirect($from === 'signalements' ? 'admin-signalements' : 'admin-annonces', $this->filters($source) + ($page > 1 ? ['p' => $page] : []));
    }

    /**
     * Filtres et tri vérifiés, communs à la liste et aux exports.
     * @param ?array $source paramètres à lire (par défaut : l'URL)
     * @return array<string, string>
     */
    private function filters(?array $source = null): array
    {
        $source ??= $_GET;
        return array_filter([
            'q'         => $this->text($source, 'q'),
            'statut'    => $this->choice($source, 'statut', Annonce::STATUTS),
            'categorie' => $this->choice($source, 'categorie', Config::get('categories')),
        ], 'strlen') + $this->listParams($source, array_keys(self::COLONNES));
    }
}
