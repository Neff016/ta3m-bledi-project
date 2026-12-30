<section class="hero">
 <div class="container"><div class="hero-banner">
  <div><div class="eyebrow">Ateliers & agriculture</div><h1>Calendrier des ateliers</h1>
   <p>Visualisez les ateliers mois par mois, repérez les dates qui vous conviennent et réservez votre place.</p></div>
  <a class="hero-action" href="index.php?page=ateliers">Voir la liste</a>
 </div></div>
</section>
<section class="section">
 <div class="container">
  <div class="cal-layout">
   <div class="panel cal-panel">
    <div class="calendar-filters"><label>Catégorie<select id="calendarCategory"><option value="">Toutes les catégories</option></select></label><label>Disponibilité<select id="calendarStatus"><option value="">Tous les statuts</option><option value="available">Places disponibles</option><option value="full">Complet</option></select></label></div>
    <div id="calendar" data-mode="front" data-viewer="<?= e($viewer) ?>" data-login-url="index.php?page=login">
     <div class="cal-toolbar">
      <div class="cal-nav"><button type="button" class="btn btn-light" data-cal="prev" aria-label="Mois précédent">‹</button></div>
      <h3 class="cal-title"></h3>
      <div class="cal-nav"><button type="button" class="btn btn-light" data-cal="today">Aujourd'hui</button><button type="button" class="btn btn-light" data-cal="next" aria-label="Mois suivant">›</button></div>
     </div>
     <div class="cal-grid"></div>
     <div class="cal-legend">
      <span><i style="background:#47785c"></i>Places disponibles</span>
      <span><i style="background:#b65b4e"></i>Complet</span>
      <?php if ($viewer === 'user'): ?><span><i style="background:#2f7d9a"></i>Je suis inscrit</span><?php endif; ?>
     </div>
    </div>
   </div>
   <div class="panel cal-panel cal-details"></div>
  </div>
  <?php if ($viewer === 'user'): ?>
   <form id="calRegisterForm" method="post" action="index.php?page=inscription" hidden><?= csrf_field() ?><input type="hidden" name="workshop_id" value=""></form>
  <?php endif; ?>
  <script type="application/json" id="calendarData"><?= json_encode($events, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
 </div>
</section>
