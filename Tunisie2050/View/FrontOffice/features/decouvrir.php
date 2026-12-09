<section class="page-banner">
  <div>
    <div class="eyebrow" data-i18n="decouvrir.eyebrow">Patrimoine agricole</div>
    <h1 data-i18n="decouvrir.title">Découvrir les cultures de chez nous</h1>
    <p data-i18n="decouvrir.lead">Histoire, régions et variétés à protéger : explorez les cultures traditionnelles de Tunisie.</p>
  </div>
  <button type="button" class="btn-dark-green" id="btnSurprise"><i class="bi bi-stars"></i> <span data-i18n="quick.surprise">Surprends-moi !</span></button>
</section>

<div class="toolbar">
  <div class="search-box">
    <i class="bi bi-search"></i>
    <input type="search" id="cropSearch" data-i18n-ph="decouvrir.search" placeholder="Rechercher une culture…">
  </div>
  <div class="tb-pills" id="cropFilters" role="group">
    <button type="button" class="tb-pill active" data-filter="all" data-i18n="decouvrir.f.all">Toutes</button>
    <button type="button" class="tb-pill" data-filter="risk" data-i18n="decouvrir.f.risk">Variétés à protéger</button>
    <button type="button" class="tb-pill" data-filter="climate" data-i18n="decouvrir.f.climate">Menacées par le climat</button>
    <button type="button" class="tb-pill" data-filter="fav" data-i18n="decouvrir.f.fav">Mes favoris</button>
  </div>
  <span class="muted"><span id="cropCount">0</span> <span data-i18n="decouvrir.count">culture(s)</span></span>
</div>

<div class="row g-4" id="cropGrid"></div>
<p class="tb-note mt-3" data-i18n="decouvrir.note">Les statuts des variétés sont indicatifs (risque de disparition évalué de façon éditoriale), pas une liste rouge officielle. Pour afficher une vraie photo, déposez « identifiant.jpg » dans assets/img/crops/.</p>
