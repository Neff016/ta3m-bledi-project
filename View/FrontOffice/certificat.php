<?php
/*
 * Certificat d'un badge obtenu (imprimable / enregistrable en PDF)
 *  - réservé au titulaire connecté
 *  - un code unique + un QR code qui mène à la page publique de vérification
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/CertificatController.php';

$idUtilisateur = requireLogin();
$idAttribution = filter_var($_GET['attribution'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$certificat    = $idAttribution ? (new CertificatController())->obtenir($idAttribution, $idUtilisateur) : false;

if (!$certificat) {
    setFlash('Certificat introuvable : ce badge ne vous a pas été attribué.', 'danger');
    header('Location: mesBadges.php');
    exit;
}

// Adresse complète de la page de vérification (encodée dans le QR code)
$schema    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$lienVerif = $schema . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\')
           . '/verifierCertificat.php?code=' . urlencode($certificat['code']);
$revoque   = (int) $certificat['revoque'] === 1;

$titrePage = 'Certificat ' . $certificat['badgeNom'];
$cssSupp   = ['assets/css/securite.css'];
$jsSupp    = ['assets/vendor/qrcode/qrcode.js', 'assets/js/qr.js'];
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container">

        <div class="sc-actions d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
          <a href="mesBadges.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Mes badges</a>
          <div class="d-flex gap-2">
            <a href="<?= e($lienVerif) ?>" class="btn btn-outline-success" target="_blank" rel="noopener"><i class="bi bi-patch-check"></i> Voir la page de vérification</a>
            <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Imprimer / Enregistrer en PDF</button>
          </div>
        </div>

        <?php if ($revoque): ?>
          <div class="alert alert-danger">Ce certificat a été <strong>révoqué</strong> : <?= e($certificat['motifRevocation']) ?>.</div>
        <?php endif; ?>

        <div class="sc-certificat">
          <?php if ($revoque): ?><div class="sc-cert-revoque">RÉVOQUÉ</div><?php endif; ?>
          <p class="sc-cert-sur">Taam Bledi</p>
          <h1>Certificat de badge</h1>
          <p class="mb-0">Ce certificat atteste que</p>
          <div class="sc-cert-nom"><?= e($certificat['titulaire']) ?></div>
          <p class="mb-1">a obtenu le badge</p>
          <p class="sc-cert-badge"><i class="bi bi-award-fill"></i> <?= e($certificat['badgeNom']) ?> — <?= (int) $certificat['badgePoints'] ?> points</p>
          <p class="text-muted">le <?= e(date('d/m/Y', strtotime($certificat['dateObtention']))) ?></p>

          <div class="sc-cert-pied">
            <div>
              <small class="text-muted d-block">Code de vérification</small>
              <span class="sc-cert-code"><?= e(CertificatController::formater($certificat['code'])) ?></span>
              <small class="text-muted d-block mt-2">Délivré le <?= e(date('d/m/Y', strtotime($certificat['dateDelivrance']))) ?></small>
              <small class="text-muted d-block">Vérifiez ce certificat en scannant le QR code<br>ou sur la page « Vérifier un certificat ».</small>
            </div>
            <div class="sc-cert-qr qr" data-lien="<?= e($lienVerif) ?>"></div>
          </div>
        </div>

      </div>
    </section>
<?php require __DIR__ . '/partials/ubBas.php'; ?>
