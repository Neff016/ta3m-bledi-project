<section class="page-banner">
  <div>
    <div class="eyebrow" data-i18n="missions.eyebrow">Défis du jour</div>
    <h1 data-i18n="missions.title">Missions quotidiennes</h1>
    <p data-i18n="missions.lead">Trois petites missions par jour. Chacune rapporte des points et vous rapproche de nouveaux badges.</p>
  </div>
  <a href="<?= e(url(['page' => 'profil'])) ?>" class="btn-dark-green"><i class="bi bi-person-circle"></i> <span data-i18n="nav.profil">Mon profil</span></a>
</section>

<div class="row g-4">
  <div class="col-lg-8">
    <section class="panel mb-4">
      <div class="panel-head">
        <h2 data-i18n="missions.today">Missions du jour</h2>
        <span class="tb-count"><span data-mission-done>0</span>/<span data-mission-total>3</span></span>
      </div>
      <div class="tb-progress tb-progress-lg mb-4" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-mission-bar><span></span></div>
      <div id="missionList"></div>
      <p class="tb-note mt-3 mb-0" data-i18n="missions.reset">De nouvelles missions apparaissent chaque jour.</p>
    </section>

    <section class="panel" id="tipPanel">
      <div class="panel-head"><h2 data-i18n="tip.title">Partager une astuce de plantation</h2></div>
      <form id="tipForm" novalidate>
        <label class="label-small" for="tipText" data-i18n="tip.label">Votre astuce (10 à 500 caractères)</label>
        <textarea id="tipText" class="form-control" rows="3" maxlength="500" data-i18n-ph="tip.ph" placeholder="Ex. : arroser tôt le matin réduit l'évaporation…"></textarea>
        <input type="text" name="website" class="tb-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="d-flex align-items-center gap-3 mt-3 flex-wrap">
          <button type="submit" class="btn-dark-green" id="tipSend"><i class="bi bi-send"></i> <span data-i18n="tip.send">Envoyer mon astuce</span></button>
          <span class="muted small" id="tipMsg" role="status"></span>
        </div>
      </form>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="panel mb-4">
      <h2 class="mb-3" data-i18n="level.title">Votre niveau</h2>
      <div class="tb-level">
        <div class="tb-level-emoji" data-level-emoji>🌱</div>
        <div>
          <strong data-level-name></strong>
          <div class="muted small"><span data-points-total>0</span> <span data-i18n="common.pts">pts</span></div>
        </div>
      </div>
      <div class="tb-progress mt-3" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-level-bar><span></span></div>
      <div class="muted small mt-2" data-level-next></div>
    </section>
    <section class="panel">
      <h2 class="mb-3" data-i18n="streak.title">Série</h2>
      <div class="tb-streak"><i class="bi bi-fire"></i> <strong data-streak>0</strong> <span data-i18n="streak.days">jour(s) d'affilée</span></div>
      <p class="muted small mt-2 mb-0" data-i18n="streak.help">Terminez au moins une mission par jour pour garder votre série.</p>
    </section>
  </div>
</div>
