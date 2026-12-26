<?php
declare(strict_types=1);

namespace Controllers\FrontOffice;

use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Controllers\Controller;
use Controllers\PropositionCRUD;
use Controllers\Validator;
use Models\Proposition;

final class PropositionController extends Controller
{
    private PropositionCRUD $propositions;

    public function __construct()
    {
        $this->propositions = new PropositionCRUD();
    }

    /** Faire une proposition sur l'annonce d'un autre membre. */
    public function create(): void
    {
        $this->requirePost();
        Auth::require();

        $annonce = (new AnnonceCRUD())->find($this->id($_POST, 'idAnnonce')) ?? $this->abort404();
        $back = ['id' => $annonce->getIdAnnonce()];

        if (!$annonce->isActive()) {
            flash('error', t('exchange.closed'));
        } elseif ($annonce->getIdUtilisateur() === Auth::id()) {
            flash('error', t('exchange.own_listing'));
        } elseif ($this->propositions->hasPending($annonce->getIdAnnonce(), Auth::id())) {
            flash('error', t('exchange.already_pending'));
        } else {
            [$errors, $values] = Validator::proposition($_POST);
            if ($errors) {
                flash('error', implode(' ', $errors));
            } else {
                $this->propositions->add(new Proposition($values + [
                    'idAnnonce' => $annonce->getIdAnnonce(), 'idUtilisateur' => Auth::id(),
                ]));
                flash('success', t('exchange.sent'));
            }
        }
        redirect('annonce', $back);
    }

    /** Le propriétaire de l'annonce accepte ou refuse une proposition. */
    public function answer(): void
    {
        $this->requirePost();
        Auth::require();

        $proposition = $this->propositions->find($this->id($_POST)) ?? $this->abort404();
        if ((int) $proposition->getExtra('proprietaireId') !== Auth::id()) {
            $this->abort403();
        }
        if (!$proposition->isPending()) {
            flash('error', t('exchange.already_answered'));
        } elseif (($_POST['action'] ?? '') === 'accept') {
            $this->propositions->accept($proposition);
            flash('success', t('exchange.accepted'));
        } elseif (($_POST['action'] ?? '') === 'refuse') {
            $this->propositions->refuse($proposition->getIdProposition());
            flash('success', t('exchange.refused'));
        }
        redirect('annonce', ['id' => $proposition->getIdAnnonce()]);
    }

    /** L'auteur retire sa proposition tant qu'elle est en attente. */
    public function cancel(): void
    {
        $this->requirePost();
        Auth::require();

        $proposition = $this->propositions->find($this->id($_POST)) ?? $this->abort404();
        if ($proposition->getIdUtilisateur() !== Auth::id()) {
            $this->abort403();
        }
        if ($proposition->isPending()) {
            $this->propositions->delete($proposition->getIdProposition());
            flash('success', t('exchange.withdrawn'));
        }
        redirect('mes-propositions');
    }

    public function mine(): void
    {
        Auth::require();
        $this->render('FrontOffice', 'mes_propositions', [
            'title' => t('nav.my_proposals'), 'currentPage' => 'mes-propositions',
            'propositions' => $this->propositions->findByUser(Auth::id()),
        ]);
    }
}
