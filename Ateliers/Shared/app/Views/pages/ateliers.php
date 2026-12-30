<section class="hero" id="accueil">
 <div class="container"><div class="hero-banner">
  <div><div class="eyebrow">Ateliers & agriculture</div><h1>Découvrez nos ateliers</h1>
   <p>Apprenez, partagez et préservez les savoir-faire agricoles tunisiens dans votre région.</p></div>
  <a class="hero-action" href="#ateliers">Choisir un atelier</a>
 </div></div>
</section>
<section class="section" id="ateliers">
 <div class="container">
  <div class="section-head"><div><div class="kicker">Apprendre & partager</div><h2>Nos ateliers</h2><p>Choisissez une activité, consultez les archives ou réservez une prochaine date.</p></div></div>
  <div class="filters">
   <input id="search" type="search" placeholder="Rechercher un atelier...">
   <select id="category"><option value="">Toutes les catégories</option>
    <?php foreach (array_unique(array_column($workshops, 'category')) as $category): ?>
      <option value="<?= e($category) ?>"><?= e($category) ?></option>
    <?php endforeach; ?>
   </select>
  </div>
  <div class="cards" id="workshopCards">
   <?php foreach ($workshops as $w): ?>
    <?php $isPast = $w['workshop_date'] < date('Y-m-d'); ?>
    <article class="card workshop-card" data-title="<?= e(mb_strtolower($w['title'])) ?>" data-description="<?= e(mb_strtolower($w['description'])) ?>" data-category="<?= e($w['category']) ?>">
     <?php if (!empty($w['image'])): ?><img class="card-art workshop-image" src="../public/uploads/<?= e($w['image']) ?>" alt="<?= e($w['title']) ?>"><?php else: ?><div class="card-art"><?= e($w['icon']) ?></div><?php endif; ?>
     <div class="card-body"><span class="tag"><?= e($w['category']) ?></span><?php if ($isPast): ?> <span class="tag tag-past">Atelier terminé</span><?php endif; ?>
      <h3><?= e($w['title']) ?></h3><p><?= e($w['description']) ?></p>
      <div class="meta"><span>◷ <?= e(date('d/m/Y', strtotime($w['workshop_date']))) ?> · <?= e(substr((string)$w['start_time'], 0, 5)) ?></span><span>⌖ <?= e($w['location']) ?></span><span><?= (int)$w['duration'] ?> min</span><span>Formateur : <?= e($w['trainer'] ?: 'à préciser') ?></span></div>
     </div>
     <div class="card-foot"><span class="places"><?= max(0, (int)$w['places_left']) ?> places disponibles</span>
      <a class="btn btn-outline" href="index.php?page=atelier&amp;id=<?= (int)$w['id'] ?>">Détails</a>
      <?php if ($isPast): ?>
       <span class="places">Atelier terminé</span>
      <?php elseif (is_logged_in() && !is_admin()): ?>
       <form method="post" action="index.php?page=inscription">
        <?= csrf_field() ?><input type="hidden" name="workshop_id" value="<?= (int)$w['id'] ?>">
        <button class="btn" type="submit" <?= (int)$w['places_left'] <= 0 ? 'disabled' : '' ?>><?= (int)$w['places_left'] <= 0 ? 'Complet' : "S'inscrire" ?></button>
       </form>
      <?php elseif (!is_logged_in()): ?>
       <a class="btn" href="index.php?page=login&amp;workshop_id=<?= (int)$w['id'] ?>">Se connecter</a>
      <?php endif; ?>
     </div>
    </article>
   <?php endforeach; ?>
   <?php if (!$workshops): ?><div class="empty">Aucun atelier disponible pour le moment.</div><?php endif; ?>
  </div>
  <p id="noResults" class="empty" hidden>Aucun atelier ne correspond à votre recherche.</p>
 </div>
</section>
<section class="lower">
 <div class="container two-col">
  <div class="panel">
   <h3>Mes inscriptions</h3><p>Connecte-toi pour consulter et gérer tes réservations.</p>
   <a class="btn" href="index.php?page=mes-inscriptions">Consulter mes inscriptions</a>
  </div>
  <div class="panel ai-panel">
   <h3>Système de recommandation intelligent</h3><p>Suggestions calculées à partir des ateliers disponibles et, si vous êtes connecté, des catégories de vos inscriptions précédentes. Aucune API d’IA externe n’est utilisée.</p>
   <?php if ($recommendations): foreach ($recommendations as $recommendation): ?>
    <div class="registration"><div><strong><?= e($recommendation['title']) ?></strong><small><?= e($recommendation['recommendation_reason']) ?></small><small><?= e(date('d/m/Y', strtotime($recommendation['workshop_date']))) ?> · <?= (int)$recommendation['places_left'] ?> places disponibles</small></div><a class="btn" href="index.php?page=atelier&amp;id=<?= (int)$recommendation['id'] ?>">Découvrir</a></div>
   <?php endforeach; else: ?><div class="empty">Connectez-vous pour obtenir des suggestions fondées sur vos réservations, ou parcourez les ateliers disponibles.</div><?php endif; ?>
  </div>
 </div>
</section>
