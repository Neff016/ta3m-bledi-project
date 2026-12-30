<section class="section">
 <div class="container">
  <a class="nav-link" href="index.php?page=ateliers">← Retour aux ateliers</a>
  <article class="workshop-detail panel">
   <?php if (!empty($workshop['image'])): ?><img class="detail-image" src="../public/uploads/<?= e($workshop['image']) ?>" alt="<?= e($workshop['title']) ?>"><?php else: ?><div class="detail-art"><?= e($workshop['icon']) ?></div><?php endif; ?>
   <div class="detail-content"><span class="tag"><?= e($workshop['category']) ?></span><?php if ($isPast): ?> <span class="tag tag-past">Atelier terminé</span><?php endif; ?><h1><?= e($workshop['title']) ?></h1><p><?= nl2br(e($workshop['description'])) ?></p>
    <dl class="detail-meta"><div><dt>Date</dt><dd><?= e(date('d/m/Y', strtotime($workshop['workshop_date']))) ?></dd></div><div><dt>Heure</dt><dd><?= e(substr((string)$workshop['start_time'], 0, 5)) ?></dd></div><div><dt>Durée</dt><dd><?= (int)$workshop['duration'] ?> minutes</dd></div><div><dt>Lieu</dt><dd><?= e($workshop['location']) ?></dd></div><div><dt>Formateur</dt><dd><?= e($workshop['trainer'] ?: 'Non précisé') ?></dd></div><div><dt>Places restantes</dt><dd><?= max(0, (int)$workshop['places_left']) ?> / <?= (int)$workshop['capacity'] ?></dd></div></dl>
    <?php if ($isPast): ?><span class="badge">Atelier terminé — inscription clôturée</span><?php elseif (is_logged_in() && !is_admin()): ?><form method="post" action="index.php?page=inscription"><?= csrf_field() ?><input type="hidden" name="workshop_id" value="<?= (int)$workshop['id'] ?>"><button class="btn" type="submit" <?= (int)$workshop['places_left'] <= 0 ? 'disabled' : '' ?>>S'inscrire</button></form><?php elseif (!is_logged_in()): ?><a class="btn" href="index.php?page=login&amp;workshop_id=<?= (int)$workshop['id'] ?>">Se connecter pour s'inscrire</a><?php elseif (is_admin()): ?><span class="badge ok">Atelier actif</span><?php endif; ?>
   </div>
  </article>
 </div>
</section>
