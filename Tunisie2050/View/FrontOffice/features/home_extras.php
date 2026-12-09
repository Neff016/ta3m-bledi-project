<?php // Added to the home page: quote of the day, today's missions, shortcuts to the features ?>
<section class="row g-3 mb-4 tb-strip">
  <div class="col-lg-7">
    <div class="tb-card tb-quote h-100" data-quote-card>
      <div class="tb-quote-icon"><i class="bi bi-quote"></i></div>
      <div>
        <div class="tb-kicker"><i class="bi bi-sun"></i> <span data-i18n="quote.title">Citation du jour</span></div>
        <blockquote class="tb-quote-text" data-quote-text></blockquote>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <a class="tb-card tb-mini-missions h-100" href="<?= e(url(['page' => 'missions'])) ?>">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="tb-kicker mb-0"><i class="bi bi-bullseye"></i> <span data-i18n="missions.today">Missions du jour</span></div>
        <span class="tb-count"><span data-mission-done>0</span>/<span data-mission-total>3</span></span>
      </div>
      <div class="tb-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-mission-bar><span></span></div>
      <div class="tb-mini-sub mt-2"><span data-level-name></span> · <span data-points-total>0</span> <span data-i18n="common.pts">pts</span></div>
    </a>
  </div>
</section>

<section class="row g-3 mb-4 tb-quick">
  <div class="col-6 col-md-4 col-xl">
    <a class="tb-card tb-quick-tile" href="<?= e(url(['page' => 'carte'])) ?>">
      <i class="bi bi-map"></i><strong data-i18n="nav.carte">Carte interactive</strong><span data-i18n="quick.carte">24 gouvernorats à explorer</span>
    </a>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <a class="tb-card tb-quick-tile" href="<?= e(url(['page' => 'decouvrir', 'surprise' => 1])) ?>">
      <i class="bi bi-stars"></i><strong data-i18n="quick.surprise">Surprends-moi !</strong><span data-i18n="quick.surprise.sub">Une culture au hasard</span>
    </a>
  </div>
  <div class="col-12 col-md-4 col-xl">
    <a class="tb-card tb-quick-tile" href="<?= e(url(['page' => 'comparer'])) ?>">
      <i class="bi bi-thermometer-sun"></i><strong data-i18n="nav.comparer">Avant · Aujourd'hui · 2050</strong><span data-i18n="quick.comparer">Le climat qui change</span>
    </a>
  </div>
</section>
