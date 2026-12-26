<?php
/**
 * Un graphique : dessiné par dashboard.js à partir de data-chart, avec ses chiffres dans un tableau
 * (lecteurs d'écran, ou navigateur sans JavaScript).
 * @var string $name @var array<string, mixed> $chart voir DashboardController::charts()
 */
?>
<section class="panel chart chart-<?= e($name) ?>">
    <h3><?= e($chart['title']) ?></h3>
    <?php if (!array_sum($chart['values'])): ?>
        <?= empty_state('empty', t('admin.no_data')) ?>
    <?php else: ?>
    <div class="chart-box">
        <canvas role="img" aria-label="<?= e($chart['title']) ?>" data-chart="<?= e(json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></canvas>
    </div>
    <details class="chart-data">
        <summary><?= e(t('admin.chart_data')) ?></summary>
        <table>
            <thead><tr><?php foreach ($chart['head'] as $h): ?><th scope="col"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($chart['labels'] as $i => $label): ?>
                <tr><td><bdi><?= e($label) ?></bdi></td><td><?= (int) $chart['values'][$i] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </details>
    <?php endif; ?>
</section>
