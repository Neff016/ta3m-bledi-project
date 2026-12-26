<?php
declare(strict_types=1);

namespace Controllers\BackOffice;

use Controllers\AnnonceCRUD;
use Controllers\Auth;
use Controllers\Controller;
use Controllers\PropositionCRUD;
use Controllers\StatistiqueCRUD;
use Models\Proposition;

/** Back Office : tableau de bord (compteurs, évolutions, graphiques, activité récente). */
final class DashboardController extends Controller
{
    private const RECENTS = 5;

    // Couleurs distinctes pour les personnes daltoniennes.
    private const COULEURS_CATEGORIES = ['graines' => '#e09a10', 'fruits' => '#c0392b', 'légumes' => '#2e9e6b', 'herbes' => '#4b5fc4'];
    private const COULEURS_STATUTS = ['en attente' => '#c98a12', 'acceptée' => '#3f8a4b', 'refusée' => '#b3261e'];
    private const COULEUR = '#4b6b55';

    public function index(): void
    {
        Auth::requireAdmin();
        $annonces = new AnnonceCRUD();
        $stats = new StatistiqueCRUD();

        $this->render('BackOffice', 'dashboard', [
            'title' => t('admin.dashboard'), 'currentPage' => 'admin',
            'scripts' => ['chart.umd.min.js', 'dashboard.js'],
            'stats'         => $annonces->stats(),
            'evolution'     => $stats->evolution(),
            'moderation'    => $annonces->search(['statut' => 'signalée', 'tri' => 'signalements', 'sens' => 'desc'], 1, self::RECENTS),
            'charts'        => $this->charts($stats),
            'topProducts'   => $annonces->topProducts(5),
            'lastListings'  => $annonces->search([], 1, self::RECENTS)['items'],
            'lastProposals' => (new PropositionCRUD())->search([], 1, self::RECENTS)['items'],
            'lastReports'   => $stats->derniersSignalements(self::RECENTS),
        ]);
    }

    /**
     * Données des quatre graphiques, traduites.
     * type = line | doughnut | bar ; axe = intitulés courts de l'axe (par défaut : labels).
     * @return array<string, array<string, mixed>>
     */
    private function charts(StatistiqueCRUD $stats): array
    {
        $mois = $stats->annoncesParMois();
        $labels = $axe = [];
        foreach (array_keys($mois) as $cle) {
            [$annee, $numero] = explode('-', $cle);
            $nom = t_value('month', $numero);
            $labels[] = $nom . ' ' . $annee;
            // Année affichée seulement sous le premier mois et sous janvier.
            $axe[] = !$axe || $numero === '01' ? [$nom, $annee] : $nom;
        }

        $categories = $this->complete(config('categories'), $stats->annoncesParCategorie());
        $statuts = $this->complete(Proposition::STATUTS, $stats->propositionsParStatut());
        $lieux = $stats->topLocalisations();

        return [
            'months' => [
                'type' => 'line', 'title' => t('admin.chart_months'), 'head' => [t('admin.month'), t('nav.listings')],
                'labels' => $labels, 'axe' => $axe, 'values' => array_values($mois), 'colors' => [self::COULEUR],
            ],
            'categories' => [
                'type' => 'doughnut', 'title' => t('admin.chart_categories'), 'head' => [t('field.category'), t('nav.listings')],
                'labels' => array_map(fn($c) => t_value('category', $c), array_keys($categories)),
                'values' => array_values($categories), 'colors' => array_values(self::COULEURS_CATEGORIES),
            ],
            'proposals' => [
                'type' => 'bar', 'title' => t('admin.chart_proposals'), 'head' => [t('field.status'), t('admin.all_proposals')],
                'labels' => array_map(fn($s) => t_value('status', $s), array_keys($statuts)),
                'values' => array_values($statuts), 'colors' => array_values(self::COULEURS_STATUTS),
            ],
            'places' => [
                'type' => 'bar', 'title' => t('admin.chart_places'), 'head' => [t('field.location'), t('nav.listings')],
                'labels' => array_map('strval', array_keys($lieux)),
                'values' => array_values($lieux), 'colors' => [self::COULEUR],
            ],
        ];
    }

    /** Toutes les valeurs dans l'ordre de $cles, à 0 quand la base n'en a pas. */
    private function complete(array $cles, array $nombres): array
    {
        $tout = [];
        foreach ($cles as $cle) {
            $tout[$cle] = $nombres[$cle] ?? 0;
        }
        return $tout;
    }
}
