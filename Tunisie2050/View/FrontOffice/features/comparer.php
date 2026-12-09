<section class="page-banner">
  <div>
    <div class="eyebrow" data-i18n="cmp.eyebrow">Machine à remonter le temps</div>
    <h1 data-i18n="nav.comparer">Avant · Aujourd'hui · 2050</h1>
    <p data-i18n="cmp.lead">Comparez température, pluie et cultures menacées à trois époques, région par région.</p>
  </div>
</section>

<?php if (!$series): ?>
  <section class="panel"><p class="muted mb-0" data-i18n="cmp.none">Aucune projection disponible.</p></section>
<?php else: ?>
<div class="toolbar">
  <div class="tb-select">
    <label for="cmpRegion" class="label-small" data-i18n="cmp.region">Région</label>
    <select id="cmpRegion" class="form-select"></select>
  </div>
</div>

<div class="row g-4" id="cmpCols"></div>

<section class="panel mt-4">
  <div class="panel-head">
    <h2 data-i18n="cmp.slider">Faites glisser le temps</h2>
    <span class="muted" id="cmpYearLabel"></span>
  </div>
  <input type="range" class="form-range year-range" id="cmpRange" min="0" max="3" step="1" value="1" aria-label="Époque">
  <div class="cmp-ticks" id="cmpTicks"></div>
  <canvas id="cmpChart" height="110" class="mt-3"></canvas>
</section>

<p class="tb-note mt-3" data-i18n="cmp.note">« Avant » est une estimation illustrative du modèle (environ −0,9 °C et +7 % de pluie par rapport à la référence), pas une série de mesures : à remplacer par des données météo officielles avant toute conclusion.</p>

<script>
  window.COMPARE = <?= json_encode(['series' => $series, 'start' => $regionId], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php endif; ?>
