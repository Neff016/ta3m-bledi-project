<?php
$entryPoint = $entryPoint ?? 'index.php';
$adminMode = $adminMode ?? false;
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$photoIsSafe = static function ($value): bool {
    $photo = trim((string) ($value ?? ''));
    if ($photo === '' || str_contains($photo, '..')) {
        return false;
    }
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return true;
    }
    return preg_match('#^/?[A-Za-z0-9_-]+(?:/[A-Za-z0-9_.-]+)*\.(?:jpe?g|png|gif|webp)$#i', $photo) === 1;
};
$currentState = (string) ($plantation['etatActuel'] ?? '');
$stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$currentState] ?? 'status-unknown';
$stateTextClass = ['Bon' => 'status-text-good', 'Moyen' => 'status-text-medium', 'À surveiller' => 'status-text-watch'][$currentState] ?? 'status-text-unknown';
$stateY = ['Bon' => 34, 'Moyen' => 82, 'À surveiller' => 130];
$stateColors = ['Bon' => '#41865a', 'Moyen' => '#d18a20', 'À surveiller' => '#c34e4e'];
$chartPoints = [];
foreach ($chronologicalSuivis as $suivi) {
    $state = (string) ($suivi['etatNormalise'] ?? $suivi['etat'] ?? '');
    if (!isset($stateY[$state])) {
        continue;
    }
    $x = 72 + count($chartPoints) * 92;
    $chartPoints[] = [
        'x' => $x,
        'y' => $stateY[$state],
        'date' => substr((string) $suivi['dateSuivi'], 0, 10),
        'state' => $state,
        'color' => $stateColors[$state],
    ];
}
$chartWidth = max(360, count($chartPoints) * 92 + 90);
$chartLine = implode(' ', array_map(static fn(array $point): string => $point['x'] . ',' . $point['y'], $chartPoints));
$advice = [
    'Bon' => 'Plantation en bon état selon la dernière observation.',
    'Moyen' => 'Un contrôle régulier est conseillé.',
    'À surveiller' => 'Une vérification de la plantation est recommandée.',
][$currentState] ?? 'Aucun état récent ne permet de proposer un conseil descriptif.';
$supportLabels = ['toit' => 'Toit', 'balcon' => 'Balcon', 'jardin' => 'Jardin'];
$editUrl = $entryPoint . '?action=' . ($adminMode ? 'admin_plantation_edit' : 'plantation_update') . '&amp;id=' . (int) $plantation['idPlantation'];
$addSuiviUrl = $adminMode
    ? $entryPoint . '?action=admin_suivis&amp;plantation=' . (int) $plantation['idPlantation']
    : $entryPoint . '?action=suivi_create&amp;plantation=' . (int) $plantation['idPlantation'];
$backUrl = $entryPoint . '?action=' . ($adminMode ? 'admin_plantations' : 'plantations');
$trackingUrl = $entryPoint . '?action=' . ($adminMode ? 'admin_suivis' : 'suivis');
$deleteUrl = $entryPoint . '?action=' . ($adminMode ? 'admin_plantation_delete' : 'plantation_delete');
$suiviEditAction = $adminMode ? 'admin_suivi_edit' : 'suivi_update';
$suiviDeleteAction = $adminMode ? 'admin_suivi_delete' : 'suivi_delete';
?>
<nav class="detail-breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $backUrl ?>">Plantations</a><span aria-hidden="true">/</span>
    <a href="<?= $trackingUrl ?>">Suivi des plantations</a><span aria-hidden="true">/</span>
    <span aria-current="page"><?= $e($plantation['varieteNom'] ?: $plantation['nom']) ?></span>
</nav>
<?php if (!empty($flash)): ?><div class="flash flash-success" role="status"><?= $e($flash) ?></div><?php endif; ?>
<section class="plantation-detail-hero">
    <div class="detail-hero-photo">
        <?php if ($photoIsSafe($plantation['photoActuelle'] ?? '')): ?><img src="<?= $e($plantation['photoActuelle']) ?>" alt="Photo de <?= $e($plantation['nom']) ?>"><?php else: ?><span aria-hidden="true">🌱</span><?php endif; ?>
    </div>
    <div class="detail-hero-main">
        <p class="eyebrow"><?= $adminMode ? 'Back Office' : 'Taam Bledi · Plantations et Suivis' ?></p>
        <h1><?= $e($plantation['nom']) ?></h1>
        <p class="detail-culture"><?= $e($plantation['varieteNom'] ?: 'Culture / variété non précisée') ?></p>
        <div class="detail-hero-facts">
            <span>⌖ <?= $e($plantation['adresse']) ?></span>
            <span>◫ <?= $e($plantation['surface']) ?> m²</span>
            <span>▣ Plantée le <?= $e($plantation['dateCreation']) ?></span>
        </div>
        <span class="status-badge <?= $stateClass ?>"><?= $e($currentState !== '' ? $currentState : 'Aucun suivi') ?></span>
    </div>
    <div class="detail-hero-actions">
        <a class="button button-primary" href="<?= $editUrl ?>">Modifier</a>
        <a class="button button-light" href="<?= $addSuiviUrl ?>">Ajouter un suivi</a>
        <form method="post" action="<?= $deleteUrl ?>" data-confirm="Supprimer cette plantation et tous ses suivis ?">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $plantation['idPlantation'] ?>">
            <button class="button button-danger" type="submit">Supprimer</button>
        </form>
    </div>
</section>

<section class="detail-stats-grid" aria-label="Statistiques réelles des suivis">
    <article class="detail-stat-card"><span>Suivis enregistrés</span><strong><?= (int) $suiviStats['totalSuivis'] ?></strong></article>
    <article class="detail-stat-card"><span>Dernier suivi</span><strong><?= $e($suiviStats['dernierSuivi'] ?: '—') ?></strong></article>
    <article class="detail-stat-card"><span>Dernier état</span><strong class="<?= $stateTextClass ?>"><?= $e($currentState ?: 'Inconnu') ?></strong></article>
    <article class="detail-stat-card status-stat-good"><span>Observations « Bon »</span><strong><?= (int) $suiviStats['bon'] ?></strong></article>
    <article class="detail-stat-card status-stat-medium"><span>Observations « Moyen »</span><strong><?= (int) $suiviStats['moyen'] ?></strong></article>
    <article class="detail-stat-card status-stat-watch"><span>Observations « À surveiller »</span><strong><?= (int) $suiviStats['surveiller'] ?></strong></article>
</section>

<nav class="detail-section-nav" aria-label="Sections de la fiche">
    <a href="#informations-generales">Vue d’ensemble</a>
    <a href="#evolution-etat">État observé</a>
    <a href="#historique-suivis">Historique</a>
    <a href="#conseil-suivi">Conseil descriptif</a>
</nav>

<section class="detail-content-grid" id="informations-generales">
    <article class="detail-panel">
        <h2>Informations générales</h2>
        <dl class="detail-information">
            <div><dt>Nom</dt><dd><?= $e($plantation['nom']) ?></dd></div>
            <div><dt>Culture / variété</dt><dd><?= $e($plantation['varieteNom'] ?: 'Non précisée') ?></dd></div>
            <div><dt>Localisation</dt><dd><?= $e($plantation['adresse']) ?></dd></div>
            <div><dt>Surface</dt><dd><?= $e($plantation['surface']) ?> m²</dd></div>
            <div><dt>Type de support</dt><dd><?= $e($supportLabels[$plantation['typeSupport']] ?? $plantation['typeSupport']) ?></dd></div>
            <div><dt>Date de plantation</dt><dd><?= $e($plantation['dateCreation']) ?></dd></div>
        </dl>
    </article>

    <article class="detail-panel detail-chart-panel" id="evolution-etat">
        <h2>Évolution de l’état observé</h2>
        <p class="muted">Les points reflètent les états des suivis enregistrés, classés par date. Ce graphique n’est pas un pourcentage de croissance biologique.</p>
        <?php if (!$chartPoints): ?>
            <p class="empty-chart">Aucun suivi enregistré.</p>
        <?php else: ?>
            <div class="state-chart-scroll">
                <svg class="state-chart" viewBox="0 0 <?= $chartWidth ?> 180" role="img" aria-label="Évolution chronologique des états observés">
                    <?php foreach (['Bon' => 34, 'Moyen' => 82, 'À surveiller' => 130] as $label => $y): ?>
                        <line x1="62" y1="<?= $y ?>" x2="<?= $chartWidth - 12 ?>" y2="<?= $y ?>" class="chart-grid-line"></line>
                        <text x="0" y="<?= $y + 4 ?>" class="chart-state-label"><?= $e($label) ?></text>
                    <?php endforeach; ?>
                    <?php if (count($chartPoints) > 1): ?><polyline points="<?= $e($chartLine) ?>" class="chart-state-line"></polyline><?php endif; ?>
                    <?php foreach ($chartPoints as $point): ?>
                        <circle cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="6" fill="<?= $e($point['color']) ?>"></circle>
                        <text x="<?= $point['x'] ?>" y="164" text-anchor="middle" class="chart-date-label"><?= $e($point['date']) ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
            <div class="chart-legend"><span><i class="legend-good"></i>Bon</span><span><i class="legend-medium"></i>Moyen</span><span><i class="legend-watch"></i>À surveiller</span></div>
        <?php endif; ?>
    </article>

    <aside class="detail-panel detail-advice" id="conseil-suivi">
        <h2>Information de suivi</h2>
        <span class="status-badge <?= $stateClass ?>"><?= $e($currentState !== '' ? $currentState : 'Aucun état récent') ?></span>
        <p><?= $e($advice) ?></p>
        <small>Information descriptive basée sur les observations saisies. Elle ne constitue pas un diagnostic agricole.</small>
    </aside>
</section>

<section class="followup-section detail-history-section" id="historique-suivis">
    <div class="section-heading"><div><p class="eyebrow">Historique</p><h2 class="section-title">Suivis de la plantation</h2></div><a class="button button-primary" href="<?= $addSuiviUrl ?>">+ Ajouter un suivi</a></div>
    <?php if (!$suivis): ?>
        <div class="empty-state"><p>Aucun suivi enregistré.</p></div>
    <?php else: ?>
        <div class="table-wrap tracking-history-wrap"><table class="tracking-history-table">
            <thead><tr><th>Date</th><th>État observé</th><th>Arrosage</th><th>Observation</th><th>Photo</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($suivis as $suivi): ?>
                <?php $state = (string) ($suivi['etatNormalise'] ?? $suivi['etat'] ?? ''); $historyStateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$state] ?? 'status-unknown'; ?>
                <tr>
                    <td><?= $e($suivi['dateSuivi']) ?></td>
                    <td><span class="status-badge <?= $historyStateClass ?>"><?= $e($state) ?></span></td>
                    <td><?= $e($suivi['arrosage'] ?: '—') ?></td>
                    <td><?= nl2br($e($suivi['observation'] ?: '—')) ?></td>
                    <td><?php if ($photoIsSafe($suivi['photo'] ?? '')): ?><a href="<?= $e($suivi['photo']) ?>" target="_blank" rel="noopener noreferrer">Voir la photo</a><?php else: ?><?= $e($suivi['photo'] ?: '—') ?><?php endif; ?></td>
                    <td><div class="form-actions"><a href="<?= $entryPoint ?>?action=<?= $suiviEditAction ?>&amp;id=<?= (int) $suivi['idSuivi'] ?>">Modifier</a><form method="post" action="<?= $entryPoint ?>?action=<?= $suiviDeleteAction ?>" data-confirm="Supprimer ce suivi ?"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $suivi['idSuivi'] ?>"><button class="text-button" type="submit">Supprimer</button></form></div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
