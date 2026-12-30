<section class="section">
 <div class="container">
  <div class="section-head"><div><div class="kicker">Espace administration</div><h2>Tableau de bord</h2><p>Activité réelle de Ta3m Bledi, chargée depuis la base de données.</p></div></div>
  <div class="stats-grid">
   <div class="stat-card"><span>Total des ateliers</span><strong><?= (int)$stats['workshops'] ?></strong></div>
   <div class="stat-card"><span>Inscriptions enregistrées</span><strong><?= (int)$stats['registrations'] ?></strong></div>
   <div class="stat-card"><span>Inscriptions confirmées</span><strong><?= (int)$stats['confirmed'] ?></strong></div>
   <div class="stat-card"><span>Utilisateurs</span><strong><?= (int)$stats['users'] ?></strong></div>
   <div class="stat-card"><span>Ateliers à venir</span><strong><?= (int)$stats['upcoming'] ?></strong></div>
   <div class="stat-card"><span>Ateliers complets</span><strong><?= (int)$stats['full'] ?></strong></div>
  </div>
  <div class="chart-grid">
   <div class="panel"><h3>Inscriptions par mois</h3><canvas id="monthlyChart" height="120"></canvas></div>
   <div class="panel"><h3>Ateliers par catégorie</h3><canvas id="categoryChart" height="120"></canvas></div>
   <div class="panel chart-wide"><h3>Inscriptions confirmées par atelier</h3><canvas id="workshopChart" height="90"></canvas></div>
  </div>
  <div class="two-col dashboard-lists">
   <div class="panel"><h3>Dernières inscriptions</h3><div class="table-wrap"><table><thead><tr><th>Utilisateur</th><th>Atelier</th><th>Date</th><th>Statut</th></tr></thead><tbody><?php foreach ($recentRegistrations as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['workshop_title']) ?></td><td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td><td><?= $r['registration_status'] === 'confirmed' ? 'Confirmée' : 'Annulée' ?></td></tr><?php endforeach; ?><?php if (!$recentRegistrations): ?><tr><td colspan="4">Aucune inscription.</td></tr><?php endif; ?></tbody></table></div></div>
   <div class="panel"><h3>Prochains ateliers</h3><?php foreach ($workshops as $w): ?><div class="registration"><div><strong><?= e($w['title']) ?></strong><small><?= e(date('d/m/Y', strtotime($w['workshop_date']))) ?> · <?= e($w['location']) ?></small></div><span class="badge <?= (int)$w['places_left'] > 0 ? 'ok' : 'ko' ?>"><?= (int)$w['places_left'] ?> places</span></div><?php endforeach; ?><?php if (!$workshops): ?><div class="empty">Aucun atelier programmé.</div><?php endif; ?></div>
  </div>
  <div class="admin-actions"><a class="btn" href="index.php?page=admin-ateliers">Gérer les ateliers</a><a class="btn btn-outline" href="index.php?page=admin-inscriptions">Gérer les inscriptions</a></div>
  <script type="application/json" id="dashboardData"><?= json_encode($charts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
 </div>
</section>
