<section class="page-banner">
  <div>
    <div class="eyebrow" data-i18n="profile.eyebrow">Mon espace</div>
    <h1 data-i18n="nav.profil">Mon profil</h1>
    <p data-i18n="profile.lead">Vos points, vos badges et vos favoris. Ils sont enregistrés sur cet appareil.</p>
  </div>
  <a href="<?= e(url(['page' => 'missions'])) ?>" class="btn-dark-green"><i class="bi bi-bullseye"></i> <span data-i18n="missions.today">Missions du jour</span></a>
</section>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <section class="panel h-100">
      <div class="tb-level tb-level-lg">
        <div class="tb-level-emoji" data-level-emoji>🌱</div>
        <div>
          <div class="muted small" data-i18n="level.title">Votre niveau</div>
          <h2 data-level-name></h2>
          <strong><span data-points-total>0</span> <span data-i18n="common.pts">pts</span></strong>
        </div>
      </div>
      <div class="tb-progress mt-3" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-level-bar><span></span></div>
      <div class="muted small mt-2" data-level-next></div>
    </section>
  </div>
  <div class="col-lg-7">
    <section class="panel h-100">
      <h2 class="mb-3" data-i18n="profile.stats">Mes réalisations</h2>
      <div class="row g-3" id="statTiles"></div>
    </section>
  </div>
</div>

<section class="panel mb-4">
  <div class="panel-head">
    <h2 data-i18n="profile.badges">Badges</h2>
    <span class="muted"><span id="badgeCount">0</span>/<span id="badgeTotal">0</span></span>
  </div>
  <div class="row g-3" id="badgeGrid"></div>
</section>

<section class="panel mb-4" id="favSection">
  <div class="panel-head">
    <h2 data-i18n="fav.title">Mes favoris</h2>
  </div>
  <div class="tb-pills mb-3" id="favTabs" role="tablist">
    <button type="button" class="tb-pill active" data-tab="crop" data-i18n="fav.crops">Cultures</button>
    <button type="button" class="tb-pill" data-tab="region" data-i18n="fav.regions">Régions</button>
  </div>
  <div id="favList"></div>
</section>

<section class="panel">
  <div class="panel-head"><h2 data-i18n="profile.data">Mes données</h2></div>
  <p class="muted" data-i18n="profile.data.help">Votre progression est stockée dans ce navigateur : elle ne suit pas vos autres appareils.</p>
  <button type="button" class="tb-btn-danger" id="btnReset"><i class="bi bi-trash3"></i> <span data-i18n="profile.reset">Réinitialiser ma progression</span></button>
</section>
