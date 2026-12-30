<section class="section">
 <div class="container">
  <div class="section-head"><div><div class="kicker">Administration</div><h2>Calendrier des ateliers</h2><p>Vue mensuelle de tous les ateliers (actifs et brouillons). Cliquez sur un jour pour voir ou ajouter un atelier.</p></div>
   <a class="btn" href="index.php?page=admin-ateliers">Gérer les ateliers</a></div>
  <div class="cal-layout">
   <div class="panel cal-panel">
    <div class="calendar-filters"><label>Catégorie<select id="calendarCategory"><option value="">Toutes les catégories</option></select></label><label>Statut<select id="calendarStatus"><option value="">Tous les statuts</option><option value="active">Actif</option><option value="draft">Brouillon</option><option value="cancelled">Annulé</option><option value="available">Places disponibles</option><option value="full">Complet</option></select></label></div>
    <div id="calendar" data-mode="back" data-viewer="admin" data-add-url="index.php?page=admin-ateliers" data-edit-url="index.php?page=admin-ateliers">
     <div class="cal-toolbar">
      <div class="cal-nav"><button type="button" class="btn btn-light" data-cal="prev" aria-label="Mois précédent">‹</button></div>
      <h3 class="cal-title"></h3>
      <div class="cal-nav"><button type="button" class="btn btn-light" data-cal="today">Aujourd'hui</button><button type="button" class="btn btn-light" data-cal="next" aria-label="Mois suivant">›</button></div>
     </div>
     <div class="cal-grid"></div>
     <div class="cal-legend">
      <span><i style="background:#47785c"></i>Actif</span>
      <span><i style="background:#b65b4e"></i>Complet</span>
      <span><i style="background:#c9a24a"></i>Brouillon</span>
     </div>
    </div>
   </div>
   <div class="panel cal-panel cal-details"></div>
  </div>
  <script type="application/json" id="calendarData"><?= json_encode($events, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
 </div>
</section>
