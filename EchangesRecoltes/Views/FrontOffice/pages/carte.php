<?php
/** @var array<int, array{lieu: string, nb: int}> $lieux  @var string $selected */
$mapTitle = t('js.map_title', ['place' => $selected !== '' ? $selected : t('map.country')]);
?>
<h1><?= e(t('map.title')) ?></h1>
<p class="muted"><?= e(t('map.intro')) ?></p>

<div class="map-layout">
    <aside class="panel map-list">
        <h2><?= e(t('map.locations')) ?></h2>
        <?php if (!$lieux): ?>
            <p class="muted"><?= e(t('map.none')) ?></p>
        <?php else: ?>
            <ul>
                <?php foreach ($lieux as $l): ?>
                    <?php $isSelected = $l['lieu'] === $selected; ?>
                    <li>
                        <a class="map-place<?= $isSelected ? ' active' : '' ?>"<?= $isSelected ? ' aria-current="true"' : '' ?>
                           href="<?= e(url('carte', ['lieu' => $l['lieu']])) ?>"
                           data-lieu="<?= e($l['lieu']) ?>"
                           data-embed="<?= e(maps_embed_url($l['lieu'])) ?>"
                           data-annonces="<?= e(url('annonces', ['localisation' => $l['lieu']])) ?>">
                            📍 <?= e($l['lieu']) ?> — <?= e(tn('count.listings', (int) $l['nb'])) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>

    <section class="panel map-main">
        <iframe id="map-frame" class="map-frame map-frame-lg"
                src="<?= e(maps_embed_url($selected, $selected !== '' ? 11 : 6)) ?>"
                title="<?= e($mapTitle) ?>" referrerpolicy="no-referrer"></iframe>
        <?php if ($selected !== ''): ?>
            <p><a id="map-annonces" class="btn" href="<?= e(url('annonces', ['localisation' => $selected])) ?>"><?= t_html('map.see_listings', ['place' => '<span id="map-lieu">' . e($selected) . '</span>']) ?></a></p>
        <?php endif; ?>
    </section>
</div>
