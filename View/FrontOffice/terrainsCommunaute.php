<?php
/*
 * Terrains de la communauté : chaque terrain ajouté (et partagé) apparaît à tous les utilisateurs connectés
 * Règles métier :
 *  - seulement les terrains partagés (case « Partager » cochée, par défaut) d'agriculteurs ACTIFS
 *  - les autres voient le nom, la wilaya, la superficie, le sol, la photo et les cultures récoltées,
 *    jamais la position GPS, la parcelle dessinée, l'email ni le téléphone ; le propriétaire est « Prénom N. »
 *  - lecture seule : on ne peut modifier ou supprimer que SES terrains (page Mes terrains)
 *  - « Nouveau » : terrain ajouté il y a moins de 7 jours
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/TerrainController.php';
require_once __DIR__ . '/../../Controller/Langue.php';

$idUtilisateur = requireLogin();
$terrainC      = new TerrainController();

// Filtres (contrôlés : valeurs des listes seulement, recherche limitée à 60 caractères)
$filtres = [
    'wilaya'  => in_array($_GET['wilaya'] ?? '', TerrainController::WILAYAS, true) ? $_GET['wilaya'] : '',
    'typeSol' => in_array($_GET['typeSol'] ?? '', TerrainController::TYPES_SOL, true) ? $_GET['typeSol'] : '',
    'q'       => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
];
if (mb_strlen($filtres['q']) < 2 || preg_match('/[<>]/', $filtres['q'])) {
    $filtres['q'] = '';                                    // même contrôle qu'en JavaScript
}
$page     = max(1, (int) filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
$resultat = $terrainC->listTerrainsCommunaute($filtres, $page);
$terrains = $resultat['lignes'];
$nbPages  = max(1, (int) ceil($resultat['total'] / TerrainController::PAR_PAGE_COMMUNAUTE));
$stats    = $terrainC->statsCommunaute();
$filtre   = array_filter($filtres, fn($v) => $v !== '');
$lienPage = fn(int $p) => 'terrainsCommunaute.php?' . http_build_query($filtre + ['page' => $p]);

$titrePage  = 'Terrains de la communauté';
$pageActive = 'terrainsCommunaute.php';
require __DIR__ . '/partials/haut.php';
?>
    <section class="page-terrains">
      <div class="container">

        <div class="hero-terrains">
          <div>
            <p class="sur-titre"><?= te('Communauté Taam Bledi') ?></p>
            <h1><?= te('Terrains de la communauté') ?></h1>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <a href="mesTerrains.php" class="btn-hero btn-hero-clair"><i class="bi bi-geo-alt"></i> <?= te('Mes terrains') ?></a>
            <a href="ajouterTerrain.php" class="btn-hero"><i class="bi bi-plus-lg"></i> <?= te('Ajouter un terrain') ?></a>
          </div>
        </div>

        <!-- Chiffres de la communauté -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3"><div class="tb-kpi"><i class="bi bi-geo-alt"></i><strong><?= (int) $stats['terrains'] ?></strong><span><?= te('Terrains partagés') ?></span></div></div>
          <div class="col-6 col-lg-3"><div class="tb-kpi"><i class="bi bi-people"></i><strong><?= (int) $stats['agriculteurs'] ?></strong><span><?= te('Agriculteurs') ?></span></div></div>
          <div class="col-6 col-lg-3"><div class="tb-kpi"><i class="bi bi-rulers"></i><strong><?= e(number_format((float) $stats['hectares'], 1, ',', ' ')) ?> ha</strong><span><?= te('Superficie totale') ?></span></div></div>
          <div class="col-6 col-lg-3"><div class="tb-kpi"><i class="bi bi-map"></i><strong><?= (int) $stats['wilayas'] ?> / 24</strong><span><?= te('Wilayas') ?></span></div></div>
        </div>

        <!-- Filtres -->
        <form method="GET" class="tb-filtres-communaute row g-2 align-items-end mb-4" id="formCommunaute" novalidate>
          <div class="col-md-4">
            <label for="q" class="form-label small mb-1"><?= te('Rechercher') ?></label>
            <input type="text" class="form-control" id="q" name="q" maxlength="60" value="<?= e($filtres['q']) ?>"
                   placeholder="<?= te('Nom du terrain ou culture (ex : olive)') ?>">
            <div class="erreur" id="erreur-q"></div>
          </div>
          <div class="col-md-3">
            <label for="wilaya" class="form-label small mb-1"><?= te('Wilaya') ?></label>
            <select class="form-select" id="wilaya" name="wilaya">
              <option value=""><?= te('Toutes') ?></option>
              <?php foreach (TerrainController::WILAYAS as $w): ?>
                <option value="<?= e($w) ?>" <?= $filtres['wilaya'] === $w ? 'selected' : '' ?>><?= e($w) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label for="typeSol" class="form-label small mb-1"><?= te('Type de sol') ?></label>
            <select class="form-select" id="typeSol" name="typeSol">
              <option value=""><?= te('Tous') ?></option>
              <?php foreach (TerrainController::TYPES_SOL as $sol): ?>
                <option value="<?= e($sol) ?>" <?= $filtres['typeSol'] === $sol ? 'selected' : '' ?>><?= te($sol) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn-hero border-0 flex-grow-1"><i class="bi bi-search"></i></button>
            <?php if ($filtre): ?><a href="terrainsCommunaute.php" class="btn btn-outline-secondary" title="<?= te('Effacer') ?>"><i class="bi bi-x-lg"></i></a><?php endif; ?>
          </div>
        </form>

        <p class="text-muted small"><?= te('{n} terrain(s) trouvé(s)', ['n' => $resultat['total']]) ?></p>

        <?php if (empty($terrains)): ?>
          <div class="carte-terrain carte-vide">
            <i class="bi bi-people"></i>
            <p class="mt-3 mb-0"><?= te('Aucun terrain partagé ne correspond à votre recherche.') ?></p>
          </div>
        <?php else: ?>
          <div class="row g-4">
            <?php foreach ($terrains as $t): ?>
              <?php $estMoi = (int) $t['idUtilisateur'] === $idUtilisateur; ?>
              <div class="col-lg-4 col-md-6">
                <div class="carte-terrain tb-carte-terrain">
                  <div class="tb-photo-terrain" <?php if ($t['photo']): ?>style="background-image:url('assets/img/uploads/terrains/<?= e($t['photo']) ?>')"<?php endif; ?>>
                    <?php if (!$t['photo']): ?><i class="bi bi-image"></i><?php endif; ?>
                    <span class="badge-sol"><?= te($t['typeSol']) ?></span>
                    <?php if ($estMoi): ?><span class="badge-moi"><i class="bi bi-person-check"></i> <?= te('Mon terrain') ?></span><?php endif; ?>
                    <?php if ($t['dateCreation'] && strtotime($t['dateCreation']) > strtotime('-7 days')): ?><span class="badge-nouveau"><?= te('Nouveau') ?></span><?php endif; ?>
                  </div>
                  <div class="tb-corps-terrain">
                    <h3><?= e($t['nom']) ?></h3>
                    <div class="tb-proprietaire">
                      <span class="tb-avatar"><?= e(mb_strtoupper(mb_substr($t['prenom'], 0, 1))) ?></span>
                      <span><?= e(TerrainController::nomPublic($t['prenom'], $t['nomProprietaire'])) ?></span>
                    </div>
                    <ul>
                      <li><i class="bi bi-geo-alt"></i> <?= e($t['localisation']) ?></li>
                      <li><i class="bi bi-rulers"></i> <?= e($t['superficie']) ?> ha</li>
                      <li><i class="bi bi-basket"></i>
                        <?php if ((int) $t['nbRecoltes'] === 0): ?>
                          <?= te('Aucune récolte') ?>
                        <?php else: ?>
                          <?= te('{n} récolte(s)', ['n' => $t['nbRecoltes']]) ?> · <?= e(number_format($t['productionKg'] / 1000, 2, ',', ' ')) ?> t
                        <?php endif; ?>
                      </li>
                    </ul>
                    <?php if ($t['cultures']): ?>
                      <ul class="tb-cultures">
                        <?php foreach (array_slice(array_unique(array_map('trim', explode(',', $t['cultures']))), 0, 4) as $c): ?>
                          <li><?= e($c) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                    <div class="pied">
                      <small class="text-muted"><?= $t['dateCreation'] ? te('Ajouté le {d}', ['d' => date('d/m/Y', strtotime($t['dateCreation']))]) : '' ?></small>
                      <?php if ($estMoi): ?>
                        <a href="detailsTerrain.php?id=<?= (int) $t['id'] ?>" class="lien-details"><?= te('Voir les détails') ?></a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($nbPages > 1): ?>
            <nav class="mt-4" aria-label="pagination">
              <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $nbPages; $p++): ?>
                  <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e($lienPage($p)) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>

        <p class="text-muted small mt-4 mb-0"><i class="bi bi-shield-lock"></i>
          <?= te('Vie privée : la position GPS, la parcelle dessinée et les coordonnées des agriculteurs ne sont jamais affichées. Pour cacher un de vos terrains, décochez « Partager ce terrain avec la communauté » en le modifiant.') ?></p>
      </div>
    </section>
    <script>
      // Contrôle de saisie de la recherche : au moins 2 caractères, sans < ni >
      document.getElementById('formCommunaute').addEventListener('submit', function (ev) {
        const champ = document.getElementById('q');
        const zone  = document.getElementById('erreur-q');
        const texte = champ.value.trim();
        let message = '';
        if (texte !== '' && texte.length < 2) message = <?= json_encode(t('La recherche doit contenir au moins 2 caractères.')) ?>;
        else if (/[<>]/.test(texte)) message = <?= json_encode(t('Les caractères < et > ne sont pas autorisés.')) ?>;
        zone.textContent = message;
        champ.classList.toggle('is-invalid', message !== '');
        if (message) ev.preventDefault();
      });
    </script>
<?php require __DIR__ . '/partials/bas.php'; ?>
