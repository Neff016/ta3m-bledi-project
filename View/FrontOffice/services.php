<?php
// Page publique : session du site (pour le menu du compte), même en-tête et même pied de page que tout le site
require_once __DIR__ . '/../../Controller/AuthGuard.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script>/* mode sombre et langue avant l'affichage (voir assets/js/outils-site.js) */try{var tbT=localStorage.getItem("taam.theme"),tbL=localStorage.getItem("taam.lang");if(tbT==="dark"){document.documentElement.setAttribute("data-theme","dark");document.documentElement.setAttribute("data-bs-theme","dark")}if(tbL==="ar")document.documentElement.setAttribute("dir","rtl")}catch(e){}</script>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Produits - Taam Bledi</title>
  <!-- Partage sur les réseaux sociaux + application installable -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Taam Bledi">
  <meta property="og:title" content="Produits - Taam Bledi">
  <meta property="og:description" content="Catalogue des variétés agricoles tunisiennes : adoptez une graine et préservez notre patrimoine.">
  <meta property="og:image" content="assets/img/hero_2.jpg">
  <meta name="theme-color" content="#2f5d3a">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="assets/img/icone-192.png">
  <meta name="description" content="Catalogue des variétés agricoles tunisiennes : adoptez une graine et préservez notre patrimoine.">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Marcellus:wght@400&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <link href="assets/css/musee.css" rel="stylesheet">
  <link href="assets/css/taam.css" rel="stylesheet">
</head>
<body data-jedda="on"  class="index-page">

  <?php require __DIR__ . '/partials/entete.php'; ?>
  <main class="container pb-4">
    <section class="page-banner">
      <div>
        <div class="eyebrow">Musée des variétés</div>
        <h1>Produits</h1>
        <p>Consultez les variétés agricoles tunisiennes, adoptez une graine et discutez avec Jedda IA.</p>
      </div>
      <a href="#varieties" class="btn-dark-green"></a>
    </section>

    <section id="varieties" class="panel mb-4">
      <div class="panel-head">
        <h2>Catalogue des produits</h2>
        <span class="muted">Adopter une graine est réservé aux utilisateurs connectés.</span>
      </div>

      <div class="toolbar">
        <div class="year-pills mb-0" id="varietyFilters" aria-label="Filtrer par catégorie"></div>

        <div class="search-box">
          <i class="bi bi-search"></i>
          <input type="search" id="varietySearch" placeholder="Rechercher une variété…" aria-label="Rechercher une variété">
        </div>

        <!-- Visible uniquement pour un agriculteur (géré par musee.js) -->
        <div id="farmerBar" hidden>
          <button type="button" id="addVarietyBtn" class="btn-dark-green">
            <i class="bi bi-plus-circle"></i> Ajouter
          </button>
        </div>
      </div>

      <div class="row g-4" id="varietyGrid"></div>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Comment adopter une graine ?</h2></div>
      <div class="row g-3">
        <div class="col-md-4"><div class="stat-tile"><i class="bi bi-search-heart"></i><div><small>Étape 1</small><strong>Choisissez</strong><em>Parcourez les variétés.</em></div></div></div>
        <div class="col-md-4"><div class="stat-tile"><i class="bi bi-person-check"></i><div><small>Étape 2</small><strong>Connectez-vous</strong><em>Créez un compte gratuit.</em></div></div></div>
        <div class="col-md-4"><div class="stat-tile"><i class="bi bi-heart"></i><div><small>Étape 3</small><strong>Adoptez</strong><em>Parrainez la graine.</em></div></div></div>
      </div>
    </section>

    <!-- Modal : adoption d'une graine (étape 1 = formulaire, étape 2 = succès) -->
    <div class="modal fade" id="adoptModal" tabindex="-1" aria-labelledby="adoptTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:22px">

          <!-- Étape 1 : formulaire -->
          <div id="adoptStepForm">
            <div class="modal-header">
              <h5 class="modal-title" id="adoptTitle">Adopter une graine</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
              <p class="adopt-offer"><i class="bi bi-gift"></i> Un grain vous est offert pour tester nos produits.</p>
              <p class="mb-1">Variété : <strong id="adoptName"></strong></p>

              <label class="form-label mt-3" for="adoptQty">Nombre de grains</label>
              <input type="number" class="form-control" id="adoptQty" min="1" max="50" value="1">

              <div class="d-flex justify-content-between mt-3">
                <span>Prix unitaire :</span>
                <strong id="adoptPrice">…</strong>
              </div>
              <div class="d-flex justify-content-between">
                <span>Total :</span>
                <strong id="adoptTotal">…</strong>
              </div>
              <p class="small text-muted mt-3 mb-0">5 points fidélité par achat. Dès 10 points, vous débloquez 10 % de réduction sur votre prochain achat.</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
              <button type="button" class="btn-adopt" id="adoptConfirm">Confirmer</button>
            </div>
          </div>

          <!-- Étape 2 : succès -->
          <div id="adoptStepSuccess" hidden>
            <div class="modal-header border-0">
              <h5 class="modal-title text-success"><i class="bi bi-check-circle-fill"></i> Adoption confirmée</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body text-center">
              <div class="adopt-qr mb-3">
                <img id="adoptQrImg" src="" alt="QR code" width="160" height="160" hidden>
                <i class="bi bi-qr-code adopt-qr-icon" id="adoptQrIcon"></i>
              </div>
              <p class="fs-5">Vous avez gagné <strong id="adoptPoints">5</strong> points !</p>
              <p class="text-muted">Ajoutez-les à votre badge dans votre espace personnel.</p>
              <p class="small">Votre code promo : <code id="adoptCode"></code></p>
              <p class="small text-success" id="adoptPromo" hidden>
                <i class="bi bi-stars"></i> Félicitations ! Vous avez atteint 10 points : vous pouvez utiliser votre bonus de 10 % sur votre prochain achat.
              </p>
              <a href="mesBadges.php" class="btn-dark-green mt-2"><i class="bi bi-award"></i> Voir mes badges</a>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fermer</button>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Modal : ajout d'une variété (agriculteur) -->
    <div class="modal fade" id="varietyModal" tabindex="-1" aria-labelledby="varietyTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:22px">
          <form id="varietyForm" novalidate>
            <div class="modal-header">
              <h5 class="modal-title" id="varietyTitle">Ajouter une variété</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body">
              <div class="alert alert-danger" id="varietyError" role="alert" hidden></div>

              <label class="form-label" for="vName">Nom *</label>
              <input class="form-control mb-2" id="vName" name="vName" type="text" placeholder="Ex : Grenadier">

              <label class="form-label" for="vCat">Catégorie</label>
              <select class="form-select mb-2" id="vCat" name="vCat">
                <option>Céréales</option>
                <option>Oliviers</option>
                <option>Fruits</option>
                <option>Légumes</option>
                <option>Plantes</option>
              </select>

              <label class="form-label" for="vRegion">Régions *</label>
              <input class="form-control mb-2" id="vRegion" name="vRegion" type="text" placeholder="Ex : Sfax, Gafsa">

              <label class="form-label" for="vDesc">Description *</label>
              <textarea class="form-control mb-2" id="vDesc" name="vDesc" rows="3" placeholder="Décrivez la variété…"></textarea>

              <label class="form-label" for="vImgName">Nom du fichier image <small class="text-muted">(dossier assets/img/produit)</small></label>
              <input class="form-control mb-2" id="vImgName" name="vImgName" type="text" placeholder="Ex : tomate.jpg">

              <label class="form-label" for="vImgFile">…ou importer une image</label>
              <input class="form-control" id="vImgFile" name="vImgFile" type="file" accept="image/*">
            </div>

            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
              <button type="submit" class="btn-dark-green">Enregistrer</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/partials/pied.php'; ?>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/js/main.js"></script>
  <script src="assets/js/musee.js"></script>

</body>
</html>