<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Config;
use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Controllers\Controller;
use Controllers\Export;
use Controllers\Pdf;
use Controllers\PropositionCRUD;
use Controllers\Upload;
use Controllers\Validator;
use Models\Annonce;

final class AnnonceController extends Controller
{
    private AnnonceCRUD $annonces;
    private PropositionCRUD $propositions;

    public function __construct()
    {
        $this->annonces = new AnnonceCRUD();
        $this->propositions = new PropositionCRUD();
    }

    /** Liste publique : recherche, filtres, pagination (+ suggestions pour les membres connectés). */
    public function index(): void
    {
        $query = array_filter([
            'q'            => trim(get_string('q')),
            'categorie'    => get_string('categorie'),
            'localisation' => trim(get_string('localisation')),
        ], 'strlen');
        if (isset($query['categorie']) && !in_array($query['categorie'], Config::get('categories'), true)) {
            unset($query['categorie']);
        }

        $result = $this->annonces->search($query + ['statut' => 'active'], get_page(), (int) Config::get('per_page'));

        $this->render('FrontOffice', 'annonces', [
            'title' => t('listing.page_title'), 'currentPage' => 'annonces',
            'filters'     => $query + ['q' => '', 'categorie' => '', 'localisation' => ''],
            'query'       => $query,
            'categories'  => Config::get('categories'),
            'result'      => $result,
            'suggestions' => Auth::check() ? $this->suggestionsFor(Auth::id()) : [],
        ]);
    }

    public function suggestionsFor(int $idUtilisateur): array
    {
        return $this->annonces->suggestions($idUtilisateur, 3);
    }

    /** Carte des annonces : localisations les plus actives + carte Google Maps. */
    public function carte(): void
    {
        $lieux = $this->annonces->countByLocalisation();

        // Par défaut : la localisation qui a le plus d'annonces ('' => la carte montre « Tunisie »)
        $selected = $lieux[0]['lieu'] ?? '';

        // ?lieu= : uniquement une valeur de la liste.
        $demande = mb_strtolower(trim(get_string('lieu')), 'UTF-8');
        foreach ($lieux as $l) {
            if ($demande !== '' && mb_strtolower($l['lieu'], 'UTF-8') === $demande) {
                $selected = $l['lieu'];
                break;
            }
        }

        $this->render('FrontOffice', 'carte', [
            'title' => t('map.title'), 'currentPage' => 'carte',
            'lieux'    => $lieux,
            'selected' => $selected,
        ]);
    }

    public function show(): void
    {
        $annonce = $this->findVisibleOr404($this->id($_GET));
        $isOwner = $this->isOwner($annonce);

        $propositions = [];
        if (Auth::check()) {
            $all = $this->propositions->findByAnnonce($annonce->getIdAnnonce());
            $propositions = $isOwner
                ? $all
                : array_values(array_filter($all, fn($p) => $p->getIdUtilisateur() === Auth::id()));
        }

        $this->render('FrontOffice', 'annonce', [
            'title' => $annonce->getTitre(), 'currentPage' => 'annonces',
            'annonce'      => $annonce,
            'isOwner'      => $isOwner,
            'propositions' => $propositions,
            'hasReported'  => Auth::check() && $this->annonces->hasReported($annonce->getIdAnnonce(), Auth::id()),
            'hasPending'   => Auth::check() && $this->propositions->hasPending($annonce->getIdAnnonce(), Auth::id()),
        ]);
    }

    public function create(): void
    {
        Auth::require();
        $errors = [];
        $values = [];

        if ($this->isPost()) {
            verify_csrf();
            [$errors, $values] = Validator::annonce($_POST);
            $photo = '';
            if (!$errors && !empty($_FILES['photo']['name'])) {
                try {
                    $photo = Upload::save($_FILES['photo']);
                } catch (\InvalidArgumentException $e) {
                    $errors['photo'] = $e->getMessage();
                }
            }
            if (!$errors) {
                $id = $this->annonces->add(new Annonce($values + ['idUtilisateur' => Auth::id(), 'photo' => $photo]));
                flash('success', t('listing.published'));
                redirect('annonce', ['id' => $id]);
            }
        }

        $this->render('FrontOffice', 'annonce_form', [
            'title' => t('listing.publish'), 'currentPage' => 'annonce-create',
            'mode' => 'create', 'annonce' => null, 'values' => $values, 'errors' => $errors,
            'categories' => Config::get('categories'), 'units' => Config::get('units'),
        ]);
    }

    public function edit(): void
    {
        Auth::require();
        $annonce = $this->findOr404($this->id($_GET));
        if ($annonce->getIdUtilisateur() !== Auth::id()) {
            $this->abort403();
        }
        if (!$annonce->isActive()) {
            flash('error', t('listing.only_active_editable'));
            redirect('annonce', ['id' => $annonce->getIdAnnonce()]);
        }

        $errors = [];
        $values = $annonce->toArray();

        if ($this->isPost()) {
            verify_csrf();
            [$errors, $values] = Validator::annonce($_POST);
            $newPhoto = null;
            if (!$errors && !empty($_FILES['photo']['name'])) {
                try {
                    $newPhoto = Upload::save($_FILES['photo']);
                } catch (\InvalidArgumentException $e) {
                    $errors['photo'] = $e->getMessage();
                }
            }
            if (!$errors) {
                $annonce->setTitre($values['titre']);
                $annonce->setCategorie($values['categorie']);
                $annonce->setProduit($values['produit']);
                $annonce->setDescription($values['description']);
                $annonce->setQuantite((float) $values['quantite']);
                $annonce->setUnite($values['unite']);
                $annonce->setEchangeSouhaite($values['echangeSouhaite']);
                $annonce->setLocalisation($values['localisation']);
                if ($newPhoto !== null) {
                    Upload::delete($annonce->getPhoto());
                    $annonce->setPhoto($newPhoto);
                }
                $this->annonces->update($annonce);
                flash('success', t('listing.updated'));
                redirect('annonce', ['id' => $annonce->getIdAnnonce()]);
            }
        }

        $this->render('FrontOffice', 'annonce_form', [
            'title' => t('listing.edit_title'), 'currentPage' => 'mes-annonces',
            'mode' => 'edit', 'annonce' => $annonce, 'values' => $values, 'errors' => $errors,
            'categories' => Config::get('categories'), 'units' => Config::get('units'),
        ]);
    }

    public function delete(): void
    {
        $this->requirePost();
        Auth::require();
        $annonce = $this->findOr404($this->id($_POST));
        if ($annonce->getIdUtilisateur() !== Auth::id()) {
            $this->abort403();
        }
        Upload::delete($annonce->getPhoto());
        $this->annonces->delete($annonce->getIdAnnonce());
        flash('success', t('listing.deleted'));
        redirect('mes-annonces');
    }

    public function report(): void
    {
        $this->requirePost();
        Auth::require();
        $annonce = $this->findOr404($this->id($_POST));

        if ($annonce->getIdUtilisateur() === Auth::id()) {
            flash('error', t('listing.report_own'));
        } elseif ($this->annonces->report($annonce->getIdAnnonce(), Auth::id())) {
            flash('success', t('listing.reported'));
        } else {
            flash('error', t('listing.already_reported'));
        }
        redirect('annonces');
    }

    public function mine(): void
    {
        Auth::require();
        $this->render('FrontOffice', 'mes_annonces', [
            'title' => t('nav.my_listings'), 'currentPage' => 'mes-annonces',
            'annonces' => $this->annonces->findByUser(Auth::id()),
        ]);
    }

    /** Fiche PDF d'une annonce (lecture seule, mêmes droits que show()). */
    public function pdf(): void
    {
        $annonce = $this->findVisibleOr404($this->id($_GET));

        if (!Pdf::available()) {
            flash('error', t('pdf.unavailable'));
            redirect('annonce', ['id' => $annonce->getIdAnnonce()]);
        }

        $html = with_lang(pdf_lang(), fn() => $this->capture('FrontOffice', 'annonce', [
            'annonce'     => $annonce,
            'photoPath'   => Upload::path($annonce->getPhoto()),  // null si pas de photo ou nom refusé
            'generatedAt' => Pdf::generatedAt(),
        ]));
        $filename = t('file.listing') . '-' . $annonce->getIdAnnonce() . '-' . slugify($annonce->getTitre()) . '.pdf';
        Pdf::download($html, $filename);
    }

    /** Export Excel (CSV) des annonces du membre connecté. */
    public function mineCsv(): void
    {
        Auth::require();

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
            (int) $a->getExtra('nbEnAttente', 0),
            Export::date($a->getDatePublication()),
        ], $this->annonces->findByUser(Auth::id()));

        Export::csv(t('file.my_listings') . '-' . Export::today() . '.csv', [
            t('field.id'), t('field.title'), t('field.category'), t('field.product'), t('field.quantity'),
            t('field.unit'), t('field.wanted'), t('field.location'), t('field.status'), t('field.pending'),
            t('field.published_on'),
        ], $rows);
    }

    private function findOr404(int $id): Annonce
    {
        return $this->annonces->find($id) ?? $this->abort404();
    }

    private function isOwner(Annonce $annonce): bool
    {
        return Auth::check() && Auth::id() === $annonce->getIdUtilisateur();
    }

    /** Annonce visible par l'utilisateur actuel, sinon 404. */
    private function findVisibleOr404(int $id): Annonce
    {
        $annonce = $this->findOr404($id);
        // Annonce signalée : visible seulement par son auteur et l'administrateur.
        if ($annonce->getStatut() === 'signalée' && !$this->isOwner($annonce) && !Auth::isAdmin()) {
            $this->abort404();
        }
        return $annonce;
    }
}
