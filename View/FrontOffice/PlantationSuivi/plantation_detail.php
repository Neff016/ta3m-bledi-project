<?php
$entryPoint = $entryPoint ?? 'plantations.php';
$adminMode = $adminMode ?? false;
$photoBasePath = $photoBasePath ?? '../../';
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
$photoUrl = static function ($value) use ($photoBasePath): string {
    $photo = trim((string) ($value ?? ''));
    $scheme = strtolower((string) parse_url($photo, PHP_URL_SCHEME));
    if (filter_var($photo, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        return $photo;
    }
    return rtrim($photoBasePath, '/') . '/' . ltrim($photo, '/');
};
$currentState = (string) ($plantation['etatActuel'] ?? '');
$stateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$currentState] ?? 'status-unknown';
$stateTextClass = ['Bon' => 'status-text-good', 'Moyen' => 'status-text-medium', 'À surveiller' => 'status-text-watch'][$currentState] ?? 'status-text-unknown';
$stateY = ['Bon' => 34, 'Moyen' => 82, 'À surveiller' => 130];
$stateColors = ['Bon' => '#41865a', 'Moyen' => '#d18a20', 'À surveiller' => '#c34e4e'];
$chartPoints = [];
$heightMeasurements = [];
foreach ($chronologicalSuivis as $suivi) {
    if (($suivi['hauteurCm'] ?? null) !== null && is_numeric($suivi['hauteurCm'])) {
        $heightMeasurements[] = [
            'date' => substr((string) $suivi['dateSuivi'], 0, 10),
            'value' => (float) $suivi['hauteurCm'],
        ];
    }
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
$heightValues = array_column($heightMeasurements, 'value');
$maximumHeight = $heightValues ? max($heightValues) : 0;
$heightChartWidth = max(360, count($heightMeasurements) * 96 + 90);
$heightPoints = [];
foreach ($heightMeasurements as $index => $measurement) {
    $heightPoints[] = [
        'x' => 72 + $index * 96,
        'y' => $maximumHeight > 0 ? 138 - ($measurement['value'] / $maximumHeight * 100) : 138,
        'date' => $measurement['date'],
        'value' => $measurement['value'],
    ];
}
$heightLine = implode(' ', array_map(static fn(array $point): string => $point['x'] . ',' . $point['y'], $heightPoints));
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
$automaticReportState = $automaticReportState ?? [];
$automaticReport = $automaticReportState['report'] ?? null;
$automaticReportError = $automaticReportState['error'] ?? null;
$aiReport = $automaticReportState['aiReport'] ?? null;
$aiReportError = $automaticReportState['aiError'] ?? null;
$aiReportDate = !empty($automaticReportState['aiGeneratedAt']) ? date('d/m/Y à H:i', strtotime((string) $automaticReportState['aiGeneratedAt'])) : '';
$automaticReportAction = $entryPoint . '?action=' . ($adminMode ? 'admin_plantation_report' : 'plantation_report') . '&amp;id=' . (int) $plantation['idPlantation'];
$automaticReportDate = !empty($automaticReportState['generatedAt'])
    ? date('d/m/Y à H:i', strtotime((string) $automaticReportState['generatedAt']))
    : '';
$reportStateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$automaticReport['latestState'] ?? ''] ?? 'status-unknown';
?>
<nav class="detail-breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $backUrl ?>">Plantations</a><span aria-hidden="true">/</span>
    <a href="<?= $trackingUrl ?>">Suivi des plantations</a><span aria-hidden="true">/</span>
    <span aria-current="page"><?= $e($plantation['varieteNom'] ?: $plantation['nom']) ?></span>
</nav>
<?php if (!empty($flash)): ?><div class="flash flash-success" role="status"><?= $e($flash) ?></div><?php endif; ?>
<section class="plantation-detail-hero">
    <div class="detail-hero-photo">
        <?php if ($photoIsSafe($plantation['photoActuelle'] ?? '')): ?><img src="<?= $e($photoUrl($plantation['photoActuelle'])) ?>" alt="Photo de <?= $e($plantation['nom']) ?>"><?php else: ?><span aria-hidden="true">🌱</span><?php endif; ?>
    </div>
    <div class="detail-hero-main">
        <p class="eyebrow"><?= $adminMode ? 'Back Office' : 'Taam Bledi · Plantations et Suivis' ?></p>
        <h1><?= $e($plantation['nom']) ?></h1>
        <p class="detail-culture"><?= $e($plantation['varieteNom'] ?: 'Culture / variété non précisée') ?></p>
        <div class="detail-hero-facts">
            <span>⌖ <?= $e($plantation['adresse']) ?></span>
            <span>◫ <?= $e($plantation['surface']) ?> m²</span>
            <span>▣ Plantée le <?= $e($plantation['dateCreation']) ?></span>
            <?php if (!empty($plantation['stadeActuel'])): ?><span>✦ <?= $e($plantation['stadeActuel']) ?></span><?php endif; ?>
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
    <article class="detail-stat-card"><span>Dernière hauteur mesurée</span><strong><?= ($plantation['hauteurActuelle'] ?? null) !== null ? $e($plantation['hauteurActuelle']) . ' cm' : 'Non mesurée' ?></strong></article>
</section>

<nav class="detail-section-nav" aria-label="Sections de la fiche">
    <a href="#informations-generales">Vue d’ensemble</a>
    <?php if (!$adminMode): ?><a href="#plantation-calendar">Calendrier agricole</a><?php endif; ?>
    <a href="#evolution-etat">État observé</a>
    <a href="#historique-suivis">Historique</a>
    <a href="#conseil-suivi">Conseil descriptif</a>
</nav>

<section class="detail-content-grid plantation-calendar-layout" id="informations-generales">
    <div class="detail-left-column">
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
    </div>

    <?php if (!$adminMode): ?>
        <?php if (is_string($calendarError ?? null) && $calendarError !== ''): ?><p class="calendar-feedback-error plantation-calendar" role="alert"><?= $e($calendarError) ?></p><?php endif; ?>
        <?php require __DIR__ . '/calendar.php'; ?>
    <?php endif; ?>

    <article class="detail-panel detail-chart-panel" id="evolution-etat">
        <h2>Évolution de la plantation</h2>
        <section class="height-chart-section" aria-labelledby="height-chart-title">
            <h3 id="height-chart-title">Évolution de la hauteur mesurée</h3>
            <p class="muted">Mesures réelles saisies lors des suivis, en centimètres.</p>
            <?php if (!$heightPoints): ?>
                <p class="empty-chart">Aucune mesure de hauteur enregistrée.</p>
            <?php else: ?>
                <div class="state-chart-scroll">
                    <svg class="state-chart height-chart" viewBox="0 0 <?= $heightChartWidth ?> 180" role="img" aria-label="Mesures de hauteur en centimètres classées par date">
                        <?php if ($maximumHeight > 0): ?>
                            <line x1="62" y1="38" x2="<?= $heightChartWidth - 12 ?>" y2="38" class="chart-grid-line"></line>
                            <line x1="62" y1="138" x2="<?= $heightChartWidth - 12 ?>" y2="138" class="chart-grid-line"></line>
                            <text x="0" y="42" class="chart-state-label"><?= $e(number_format($maximumHeight, 2, '.', '')) ?> cm</text>
                            <text x="0" y="142" class="chart-state-label">0 cm</text>
                        <?php else: ?>
                            <line x1="62" y1="88" x2="<?= $heightChartWidth - 12 ?>" y2="88" class="chart-grid-line"></line>
                            <text x="0" y="92" class="chart-state-label">0 cm</text>
                        <?php endif; ?>
                        <?php if (count($heightPoints) > 1): ?><polyline points="<?= $e($heightLine) ?>" class="chart-state-line height-state-line"></polyline><?php endif; ?>
                        <?php foreach ($heightPoints as $point): ?>
                            <circle cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="6" class="height-chart-point"></circle>
                            <text x="<?= $point['x'] ?>" y="<?= max(22, $point['y'] - 12) ?>" text-anchor="middle" class="chart-date-label"><?= $e(number_format($point['value'], 2, '.', '')) ?> cm</text>
                            <text x="<?= $point['x'] ?>" y="164" text-anchor="middle" class="chart-date-label"><?= $e($point['date']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            <?php endif; ?>
        </section>
        <h3 class="observed-state-title">Évolution de l’état observé</h3>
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

    <div class="detail-side-column">
        <aside class="detail-panel detail-advice" id="conseil-suivi">
            <h2>Information de suivi</h2>
            <span class="status-badge <?= $stateClass ?>"><?= $e($currentState !== '' ? $currentState : 'Aucun état récent') ?></span>
            <p><?= $e($advice) ?></p>
            <small>Information descriptive basée sur les observations saisies. Elle ne constitue pas un diagnostic agricole.</small>
        </aside>

        <section class="followup-report-panel" aria-labelledby="followup-report-title">
            <div class="followup-report-heading">
                <div>
                    <p class="eyebrow">Rapport généré par Ollama · IA locale</p>
                    <h2 id="followup-report-title">Rapport IA de la plantation</h2>
                    <p>Analyse locale des suivis enregistrés par Gemma 3. Les conseils restent prudents et ne remplacent pas un avis agronomique.</p>
                </div>
                <span class="followup-report-icon" aria-hidden="true">🌿</span>
            </div>
            <form method="post" action="<?= $automaticReportAction ?>" class="followup-report-form" data-followup-report-form>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <label class="followup-report-photo-consent"><input type="checkbox" name="analyze_photo" value="1"> Consentement : analyser localement la dernière photo de suivi.</label>
                <button class="button button-primary followup-report-button" type="submit">Générer mon rapport IA</button>
                <p class="followup-report-progress" data-followup-report-progress role="status" hidden>Génération locale du rapport IA à partir des suivis enregistrés…</p>
            </form>

            <?php if (is_string($automaticReportError) && $automaticReportError !== ''): ?>
                <p class="followup-report-error" role="alert"><?= $e($automaticReportError) ?></p>
            <?php endif; ?>

            <?php if (is_array($automaticReport)): ?>
                <article class="followup-report-result" aria-label="Rapport automatique calculé par PHP">
                    <p class="eyebrow">Synthèse automatique PHP · règles descriptives</p>
                    <div class="followup-report-result-meta">
                        <strong>Rapport généré le <?= $e($automaticReportDate) ?></strong>
                        <span><?= count($suivis) ?> suivi(s) enregistré(s)</span>
                    </div>
                    <p class="followup-report-freshness">Les informations reflètent les suivis disponibles à la date indiquée. Générez un nouveau rapport après leur modification.</p>
                    <section>
                        <h3>Plantation</h3>
                        <dl class="followup-report-facts">
                            <div><dt>Nom</dt><dd><?= $e($automaticReport['plantationName'] !== '' ? $automaticReport['plantationName'] : 'Non renseigné') ?></dd></div>
                            <div><dt>Culture</dt><dd><?= $e($automaticReport['culture'] !== '' ? $automaticReport['culture'] : 'Non renseignée') ?></dd></div>
                            <div><dt>Dernier état observé</dt><dd><span class="status-badge <?= $reportStateClass ?>"><?= $e($automaticReport['latestState'] !== '' ? $automaticReport['latestState'] : 'Non renseigné') ?></span><?php if ($automaticReport['latestStateDate'] !== ''): ?> <small>le <?= $e($automaticReport['latestStateDate']) ?></small><?php endif; ?></dd></div>
                            <div><dt>Stade de développement</dt><dd><?= $e($automaticReport['latestStage'] !== '' ? $automaticReport['latestStage'] : 'Non renseigné') ?></dd></div>
                            <div><dt>Dernière hauteur mesurée</dt><dd><?php if (is_array($automaticReport['latestHeight'])): ?><?= $e(number_format($automaticReport['latestHeight']['value'], 2, ',', ' ')) ?> cm <small>le <?= $e($automaticReport['latestHeight']['date']) ?></small><?php else: ?>Aucune mesure enregistrée<?php endif; ?></dd></div>
                            <div><dt>Arrosage du dernier suivi</dt><dd><?= $e($automaticReport['watering'] !== '' ? $automaticReport['watering'] : 'Non renseigné') ?></dd></div>
                        </dl>
                    </section>
                    <section class="followup-report-height">
                        <h3>Évolution de la hauteur</h3>
                        <?php if (is_array($automaticReport['heightEvolution'])): ?>
                            <?php $heightDifference = (float) $automaticReport['heightEvolution']['difference']; ?>
                            <p>Comparaison des deux dernières mesures : de <?= $e(number_format($automaticReport['heightEvolution']['previous']['value'], 2, ',', ' ')) ?> cm le <?= $e($automaticReport['heightEvolution']['previous']['date']) ?> à <?= $e(number_format($automaticReport['heightEvolution']['latest']['value'], 2, ',', ' ')) ?> cm le <?= $e($automaticReport['heightEvolution']['latest']['date']) ?>. Variation mesurée : <?= $heightDifference > 0 ? '+' : '' ?><?= $e(number_format($heightDifference, 2, ',', ' ')) ?> cm.</p>
                        <?php elseif (is_array($automaticReport['latestHeight'])): ?>
                            <p>Une seule mesure est enregistrée; l’évolution ne peut pas encore être comparée.</p>
                        <?php else: ?>
                            <p>Aucune mesure de hauteur n’est enregistrée.</p>
                        <?php endif; ?>
                    </section>
                    <section>
                        <h3>Résumé des observations récentes</h3>
                        <?php if ($automaticReport['observations']): ?>
                            <ul><?php foreach ($automaticReport['observations'] as $observation): ?><li><strong><?= $e($observation['date']) ?> :</strong> <?= nl2br($e($observation['text'])) ?></li><?php endforeach; ?></ul>
                        <?php else: ?>
                            <p>Aucune observation textuelle n’est enregistrée dans les derniers suivis.</p>
                        <?php endif; ?>
                    </section>
                    <section>
                        <h3>🌿 Conseils personnalisés pour votre plantation</h3>
                        <ul class="followup-report-advice-list"><?php foreach ($automaticReport['advice'] as $item): ?><li><strong><?= $e($item['category']) ?></strong><?= $e($item['text']) ?></li><?php endforeach; ?></ul>
                    </section>
                </article>
            <?php endif; ?>
            <?php if (is_string($aiReportError) && $aiReportError !== ''): ?>
                <p class="followup-report-error" role="alert"><?= $e($aiReportError) ?></p>
            <?php endif; ?>

            <?php if (is_array($aiReport)): ?>
                <article class="followup-report-result" aria-label="Rapport généré par le modèle IA local Gemma 3">
                    <div class="followup-report-result-meta">
                        <strong>Rapport IA Gemma 3 généré le <?= $e($aiReportDate) ?></strong>
                        <span>Modèle local · Ollama · <?= count($suivis) ?> suivi(s)</span>
                    </div>
                    <section><h3>Résumé de l’état apparent</h3><p><?= nl2br($e($aiReport['resume'])) ?></p></section>
                    <section><h3>Évolution observée</h3><p><?= nl2br($e($aiReport['evolution'])) ?></p></section>
                    <section><h3>Problèmes possibles à surveiller</h3>
                        <?php if (!empty($aiReport['signes_preoccupants'])): ?><ul><?php foreach ($aiReport['signes_preoccupants'] as $item): ?><li><?= $e($item) ?></li><?php endforeach; ?></ul><?php else: ?><p>Aucun signe préoccupant n’a été relevé dans les données fournies.</p><?php endif; ?>
                    </section>
                    <section><h3>Hypothèses possibles</h3>
                        <?php if (!empty($aiReport['causes_possibles'])): ?><ul><?php foreach ($aiReport['causes_possibles'] as $item): ?><li><?= $e($item) ?></li><?php endforeach; ?></ul><?php else: ?><p>Aucune hypothèse particulière.</p><?php endif; ?>
                    </section>
                    <section><h3>Conseils agricoles prudents</h3>
                        <?php if (!empty($aiReport['recommandations'])): ?><ul><?php foreach ($aiReport['recommandations'] as $item): ?><li><?= $e($item) ?></li><?php endforeach; ?></ul><?php else: ?><p>Aucun conseil supplémentaire.</p><?php endif; ?>
                    </section>
                    <?php if (!empty($aiReport['informations_manquantes'])): ?>
                        <section><h3>Informations manquantes</h3><ul><?php foreach ($aiReport['informations_manquantes'] as $item): ?><li><?= $e($item) ?></li><?php endforeach; ?></ul></section>
                    <?php endif; ?>
                </article>
            <?php endif; ?>
        </section>
    </div>
</section>

<section class="followup-section detail-history-section" id="historique-suivis">
    <div class="section-heading"><div><p class="eyebrow">Historique</p><h2 class="section-title">Suivis de la plantation</h2></div><a class="button button-primary" href="<?= $addSuiviUrl ?>">+ Ajouter un suivi</a></div>
    <?php if (!$suivis): ?>
        <div class="empty-state"><p>Aucun suivi enregistré.</p></div>
    <?php else: ?>
        <div class="table-wrap tracking-history-wrap"><table class="tracking-history-table">
            <thead><tr><th>Date</th><th>État observé</th><th>Stade</th><th>Hauteur mesurée</th><th>Arrosage</th><th>Observation</th><th>Photo</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($suivis as $suivi): ?>
                <?php $state = (string) ($suivi['etatNormalise'] ?? $suivi['etat'] ?? ''); $historyStateClass = ['Bon' => 'status-good', 'Moyen' => 'status-medium', 'À surveiller' => 'status-watch'][$state] ?? 'status-unknown'; ?>
                <tr>
                    <td><?= $e($suivi['dateSuivi']) ?></td>
                    <td><span class="status-badge <?= $historyStateClass ?>"><?= $e($state) ?></span></td>
                    <td><?= $e($suivi['stade'] ?? '—') ?></td>
                    <td><?= ($suivi['hauteurCm'] ?? null) !== null ? $e($suivi['hauteurCm']) . ' cm' : '—' ?></td>
                    <td><?= $e($suivi['arrosage'] ?: '—') ?></td>
                    <td><?= nl2br($e($suivi['observation'] ?: '—')) ?></td>
                    <td><?php if ($photoIsSafe($suivi['photo'] ?? '')): ?><a href="<?= $e($photoUrl($suivi['photo'])) ?>" target="_blank" rel="noopener noreferrer">Voir la photo</a><?php else: ?><?= $e($suivi['photo'] ?: '—') ?><?php endif; ?></td>
                    <td><div class="form-actions"><a href="<?= $entryPoint ?>?action=<?= $suiviEditAction ?>&amp;id=<?= (int) $suivi['idSuivi'] ?>">Modifier</a><form method="post" action="<?= $entryPoint ?>?action=<?= $suiviDeleteAction ?>" data-confirm="Supprimer ce suivi ?"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $suivi['idSuivi'] ?>"><button class="text-button" type="submit">Supprimer</button></form></div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
