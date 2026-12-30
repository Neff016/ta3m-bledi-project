<section class="section">
 <div class="container">
  <div class="section-head"><div><div class="kicker">Administration</div><h2>Gestion des inscriptions</h2><p>Filtrez les réservations, mettez à jour leur statut ou exportez le résultat.</p></div></div>
  <div class="panel cal-panel">
   <form method="get" action="index.php" class="filters registration-filters">
    <input type="hidden" name="page" value="admin-inscriptions">
    <input type="search" name="q" value="<?= e($filters['search']) ?>" placeholder="Utilisateur, email ou atelier">
    <select name="workshop_id"><option value="0">Tous les ateliers</option><?php foreach ($workshops as $w): ?><option value="<?= (int)$w['id'] ?>" <?= $filters['workshop_id'] === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['title']) ?></option><?php endforeach; ?></select>
    <select name="status"><option value="">Tous les statuts</option><option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmée</option><option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Annulée</option></select>
    <label>Du <input type="date" name="from" value="<?= e($filters['from']) ?>"></label><label>Au <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <button class="btn" type="submit">Filtrer</button>
   </form>
   <form method="get" action="index.php" class="export-form"><input type="hidden" name="page" value="admin-inscriptions-export"><input type="hidden" name="workshop_id" value="<?= (int)$filters['workshop_id'] ?>"><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><input type="hidden" name="q" value="<?= e($filters['search']) ?>"><input type="hidden" name="from" value="<?= e($filters['from']) ?>"><input type="hidden" name="to" value="<?= e($filters['to']) ?>"><button class="btn btn-outline" type="submit">Exporter les résultats en PDF</button></form>
  </div>
  <div class="panel table-panel"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Utilisateur</th><th>Email</th><th>Atelier</th><th>Date inscription</th><th>Date atelier</th><th>Statut</th><th>Action</th></tr></thead><tbody>
   <?php foreach ($registrations as $r): ?>
    <tr><td>#<?= (int)$r['registration_id'] ?></td><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['workshop_title']) ?></td><td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td><td><?= e(date('d/m/Y', strtotime($r['workshop_date']))) ?></td><td><span class="badge <?= $r['registration_status'] === 'confirmed' ? 'ok' : 'ko' ?>"><?= $r['registration_status'] === 'confirmed' ? 'Confirmée' : 'Annulée' ?></span></td>
     <td><?php if ($r['registration_status'] === 'confirmed'): ?><form method="post" action="index.php?page=admin-inscription-status" onsubmit="return confirm('Annuler cette inscription ?')"><?= csrf_field() ?><input type="hidden" name="registration_id" value="<?= (int)$r['registration_id'] ?>"><input type="hidden" name="status" value="cancelled"><button class="cancel" type="submit">Annuler</button></form><?php else: ?><form method="post" action="index.php?page=admin-inscription-status"><?= csrf_field() ?><input type="hidden" name="registration_id" value="<?= (int)$r['registration_id'] ?>"><input type="hidden" name="status" value="confirmed"><button class="btn" type="submit">Confirmer</button></form><?php endif; ?></td>
    </tr>
   <?php endforeach; ?>
   <?php if (!$registrations): ?><tr><td colspan="8">Aucune inscription pour ces filtres.</td></tr><?php endif; ?>
  </tbody></table></div></div>
 </div>
</section>
