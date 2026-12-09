<section class="page-banner">
  <div>
    <div class="eyebrow" data-i18n="carte.eyebrow">Carte interactive</div>
    <h1 data-i18n="carte.title">La Tunisie, gouvernorat par gouvernorat</h1>
    <p data-i18n="carte.lead">Cliquez sur un gouvernorat pour découvrir ses cultures traditionnelles, ses spécialités, ses variétés menacées et ses traditions agricoles.</p>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="panel p-0 overflow-hidden position-relative">
      <div id="govMap" class="map-xl" role="application" aria-label="Carte des gouvernorats"></div>
      <div class="tb-legend" id="govLegend"></div>
    </section>
    <p class="tb-note mt-2" data-i18n="carte.note">Fonds de carte © OpenStreetMap. Limites des gouvernorats : © contributeurs OpenStreetMap (ODbL) · Map Tunisia, Alaa Taieb.</p>
  </div>
  <div class="col-lg-5">
    <section class="panel h-100" id="govPanel" aria-live="polite">
      <div class="tb-empty">
        <i class="bi bi-hand-index-thumb"></i>
        <p data-i18n="carte.empty">Choisissez un gouvernorat sur la carte.</p>
      </div>
    </section>
  </div>
</div>
