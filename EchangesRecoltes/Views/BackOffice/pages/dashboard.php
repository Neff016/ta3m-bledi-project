<?php
/**
 * Tableau de bord de l'administration.
 * @var array<string, int> $stats @var array $evolution @var array $moderation @var array $charts @var array $topProducts
 * @var Models\Annonce[] $lastListings @var Models\Proposition[] $lastProposals @var array $lastReports
 */
// « bon » : sens de variation favorable (une hausse des signalements est une mauvaise nouvelle).
$grandes = [
    ['page' => 'admin-annonces', 'icon' => 'listings', 'label' => t('admin.stat_listings'), 'n' => $evolution['annonces'], 'bon' => 1],
    ['page' => 'admin-propositions', 'icon' => 'exchange', 'label' => t('admin.stat_proposals'), 'n' => $evolution['propositions'], 'bon' => 1],
    ['page' => 'admin-signalements', 'icon' => 'flag', 'label' => t('admin.stat_reports'), 'n' => $evolution['signalements'], 'bon' => -1],
];
$petites = [
    ['url' => url('admin-annonces', ['statut' => 'active']), 'icon' => 'check', 'label' => t('admin.stat_active'), 'n' => $stats['actives']],
    ['url' => url('admin-annonces', ['statut' => 'échangée']), 'icon' => 'exchange', 'label' => t('admin.stat_exchanged'), 'n' => $stats['echangees']],
    ['url' => url('admin-annonces', ['statut' => 'signalée']), 'icon' => 'alert', 'label' => t('admin.stat_reported'), 'n' => $stats['signalees'], 'warn' => $stats['signalees'] > 0],
    ['url' => url('admin-membres'), 'icon' => 'members', 'label' => t('admin.stat_members'), 'n' => $stats['membres']],
];
?>
<div class="kpis">
    <?php foreach ($grandes as $k): ?>
        <?php
        ['total' => $total, 'mois' => $mois, 'avant' => $avant] = $k['n'];
        $ecart = $avant > 0 ? (int) round(($mois - $avant) / $avant * 100) : null;   // pas de % à partir de zéro
        $ton = $ecart === null || $ecart === 0 ? 'same' : ($ecart * $k['bon'] > 0 ? 'good' : 'bad');
        ?>
        <a class="stat kpi" href="<?= e(url($k['page'])) ?>">
            <span class="stat-art"><?= icon($k['icon']) ?></span>
            <span class="kpi-main"><strong><?= $total ?></strong><span class="stat-label"><?= e($k['label']) ?></span></span>
            <span class="kpi-trend">
                <b><?= e(t('admin.this_month', ['n' => $mois])) ?></b>
                <?php if ($ecart !== null): ?>
                    <span class="trend trend-<?= $ton ?>" dir="ltr"><?= $ecart > 0 ? '▲ +' : ($ecart < 0 ? '▼ −' : '') ?><?= e(t('admin.percent', ['n' => abs($ecart)])) ?></span>
                <?php endif; ?>
                <span class="muted"><?= e(t('admin.versus', ['n' => $avant, 'from' => date_fr($evolution['du']), 'to' => date_fr($evolution['au'])])) ?></span>
            </span>
        </a>
    <?php endforeach; ?>
</div>
<div class="stats">
    <?php foreach ($petites as $k): ?>
        <a class="stat<?= !empty($k['warn']) ? ' warn' : '' ?>" href="<?= e($k['url']) ?>">
            <span class="stat-art"><?= icon($k['icon']) ?></span>
            <span><strong><?= $k['n'] ?></strong><span class="stat-label"><?= e($k['label']) ?></span></span>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel-head">
        <h2><?= e(t('admin.to_do')) ?></h2>
        <?php if ($moderation['total'] > count($moderation['items'])): ?>
            <a href="<?= e(url('admin-signalements', ['statut' => 'signalée'])) ?>"><?= e(t('admin.see_all', ['n' => $moderation['total']])) ?></a>
        <?php endif; ?>
    </div>
    <?php if (!$moderation['items']): ?>
        <?= empty_state('check', t('admin.none_reported')) ?>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
        <caption class="sr-only"><?= e(t('admin.moderate')) ?></caption>
        <thead><tr><th><?= e(t('field.listing')) ?></th><th><?= e(t('field.author')) ?></th><th><?= e(t('field.reports')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($moderation['items'] as $a): ?>
            <tr>
                <td><a href="<?= e(url('admin-annonce', ['id' => $a->getIdAnnonce()])) ?>"><?= e($a->getTitre()) ?></a></td>
                <td data-label="<?= e(t('field.author')) ?>"><?= e($a->getExtra('auteurNom')) ?></td>
                <td data-label="<?= e(t('field.reports')) ?>"><?= $a->getNbSignalements() ?></td>
                <td><div class="actions">
                    <form method="post" action="<?= e(url('admin-annonce-status')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>">
                        <input type="hidden" name="statut" value="active"><input type="hidden" name="from" value="dashboard">
                        <button class="btn btn-light btn-sm" type="submit"><?= icon('restore') ?> <?= e(t('admin.reactivate')) ?></button>
                    </form>
                    <form method="post" action="<?= e(url('admin-annonce-delete')) ?>" data-confirm="<?= e(t('admin.confirm_delete_reported')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="from" value="dashboard"><input type="hidden" name="id" value="<?= $a->getIdAnnonce() ?>">
                        <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> <?= e(t('common.delete')) ?></button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>

<h2 class="sr-only"><?= e(t('admin.charts')) ?></h2>
<div class="charts">
    <?php foreach ($charts as $name => $chart): ?>
        <?php require __DIR__ . '/../partials/chart.php'; ?>
    <?php endforeach; ?>
    <section class="panel">
        <h3><?= e(t('admin.top_products')) ?></h3>
        <?php if (!$topProducts): ?>
            <?= empty_state('empty', t('admin.no_data')) ?>
        <?php else: ?>
            <ol class="ranking"><?php foreach ($topProducts as $p): ?><li><bdi><?= e($p['produit']) ?></bdi> <span class="muted nowrap"><?= e(tn('count.listings', (int) $p['nb'])) ?></span></li><?php endforeach; ?></ol>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2><?= e(t('admin.recent')) ?></h2>
    <div class="recent">
        <div>
            <h3><?= e(t('admin.last_listings')) ?></h3>
            <?php if (!$lastListings): ?><p class="muted"><?= e(t('admin.no_data')) ?></p><?php endif; ?>
            <ul>
            <?php foreach ($lastListings as $a): ?>
                <li>
                    <a href="<?= e(url('admin-annonce', ['id' => $a->getIdAnnonce()])) ?>"><bdi><?= e($a->getTitre()) ?></bdi></a>
                    <span class="muted"><bdi><?= e($a->getExtra('auteurNom')) ?></bdi> · <bdi><?= e(datetime_fr($a->getDatePublication())) ?></bdi></span>
                    <?= status_badge($a->getStatut()) ?>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h3><?= e(t('admin.last_proposals')) ?></h3>
            <?php if (!$lastProposals): ?><p class="muted"><?= e(t('admin.no_data')) ?></p><?php endif; ?>
            <ul>
            <?php foreach ($lastProposals as $p): ?>
                <li>
                    <a href="<?= e(url('admin-annonce', ['id' => $p->getIdAnnonce()])) ?>"><bdi><?= e($p->getExtra('annonceTitre')) ?></bdi></a>
                    <span><bdi><?= e($p->getOffre()) ?></bdi></span>
                    <span class="muted"><bdi><?= e($p->getExtra('auteurNom')) ?></bdi> · <bdi><?= e(datetime_fr($p->getDateProposition())) ?></bdi></span>
                    <?= status_badge($p->getStatut()) ?>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h3><?= e(t('admin.last_reports')) ?></h3>
            <?php if (!$lastReports): ?><p class="muted"><?= e(t('admin.no_data')) ?></p><?php endif; ?>
            <ul>
            <?php foreach ($lastReports as $r): ?>
                <li>
                    <a href="<?= e(url('admin-annonce', ['id' => $r['idAnnonce']])) ?>"><bdi><?= e($r['titre']) ?></bdi></a>
                    <span class="muted"><bdi><?= e($r['nom']) ?></bdi> · <bdi><?= e(datetime_fr($r['date'])) ?></bdi></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
