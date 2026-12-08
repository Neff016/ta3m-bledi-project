<?php
/*
 * ORDINATEUR : « Se connecter avec mon téléphone »
 * Affiche un QR code. On le scanne avec le téléphone, on s'y connecte (code reçu sur Gmail / iCloud…)
 * et on appuie sur « Autoriser » : cet ordinateur s'ouvre tout seul sur le compte.
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/ConnexionQrController.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: profil.php');
    exit;
}

$qrC     = new ConnexionQrController();
$jeton   = (string) ($_SESSION['qr_jeton'] ?? '');
$demande = $jeton !== '' ? $qrC->getParJeton($jeton) : false;
if (isset($_GET['nouveau']) || !$demande || $demande['expiree'] || $demande['statut'] !== 'EN_ATTENTE') {
    $jeton = $qrC->creer();
    $_SESSION['qr_jeton'] = $jeton;
    if (isset($_GET['nouveau'])) {
        header('Location: connexionQr.php');
        exit;
    }
    $demande = $qrC->getParJeton($jeton);
}
$secondesRestantes = max(0, strtotime($demande['dateExpiration']) - time());
$lien = ConnexionQrController::urlPourTelephone('validerQr.php?jeton=' . $jeton);
$surLocalhost = str_contains($lien, '://localhost');

$titrePage = 'Connexion avec le téléphone';
$jsSupp    = ['assets/vendor/qrcode/qrcode.js', 'assets/js/qr.js', 'assets/js/connexion-qr.js'];
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Espace utilisateur</span>
          <h1>Se connecter avec mon téléphone</h1>
        </div>

        <div class="ub-card text-center" id="carteQr" data-secondes="<?= (int) $secondesRestantes ?>" data-csrf="<?= e(jetonCsrf()) ?>">
          <ol class="ub-qr-etapes mb-4">
            <li>Ouvrez l'<strong>appareil photo</strong> de votre téléphone et visez le QR code.</li>
            <li>Connectez-vous sur le téléphone avec le <strong>code reçu sur Gmail ou iCloud</strong> (ou votre mot de passe).</li>
            <li>Appuyez sur <strong>« Autoriser »</strong> : cet ordinateur s'ouvre tout seul.</li>
          </ol>

          <div class="ub-qr-boite" id="boiteQr">
            <div class="qr" data-lien="<?= e($lien) ?>" aria-label="QR code de connexion"></div>
          </div>

          <p class="ub-qr-statut mt-3 mb-1" id="statutQr" aria-live="polite">
            <span class="spinner-border spinner-border-sm text-success" aria-hidden="true"></span>
            En attente du téléphone… <span id="compteur"></span>
          </p>
          <p class="mb-3"><a href="connexionQr.php?nouveau=1" id="nouveauQr"><i class="bi bi-arrow-clockwise"></i> Nouveau QR code</a></p>

          <p class="ub-qr-lien mb-1">Lien du QR code : <?= e($lien) ?></p>
          <?php if ($surLocalhost): ?>
            <div class="alert alert-warning small mt-2 mb-0">L'adresse IP de l'ordinateur n'a pas été trouvée : le téléphone ne pourra pas ouvrir « localhost ».
              Ouvrez ce site avec l'adresse IP de l'ordinateur (ex : http://192.168.1.10/ta3m-bledi-project/…).</div>
          <?php else: ?>
            <small class="text-muted d-block">Le téléphone doit être connecté au <strong>même Wi-Fi</strong> que cet ordinateur.</small>
          <?php endif; ?>

          <p class="mt-4 mb-0"><a href="connexion.php"><i class="bi bi-arrow-left"></i> Retour à la connexion</a></p>
        </div>

      </div>
    </section>
<?php require __DIR__ . '/partials/ubBas.php'; ?>
