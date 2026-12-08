<?php
/*
 * TÉLÉPHONE : page ouverte en scannant le QR code affiché sur l'ordinateur
 *  - pas connecté sur le téléphone → on se connecte d'abord (code Gmail / iCloud, mot de passe…), puis on revient ici
 *  - connecté → « Autoriser » ou « Refuser » la connexion de l'ordinateur
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/ConnexionQrController.php';
require_once __DIR__ . '/../../Controller/SecuriteController.php';

$qrC      = new ConnexionQrController();
$jeton    = strtolower(trim((string) ($_GET['jeton'] ?? '')));
$demande  = $qrC->getParJeton($jeton);
$valide   = $demande && $demande['statut'] === 'EN_ATTENTE' && !$demande['expiree'];
$connecte = !empty($_SESSION['user_id']);
$resultat = null;   // 'autorise' ou 'refuse' après la réponse

if ($valide && $connecte && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $autoriser = ($_POST['action'] ?? '') === 'autoriser';
    if ($qrC->repondre($jeton, (int) $_SESSION['user_id'], $autoriser)) {
        $resultat = $autoriser ? 'autorise' : 'refuse';
    } else {
        $valide = false;   // expiré entre-temps
    }
    unset($_SESSION['apres_connexion']);
}

// Pas encore connecté sur ce téléphone : on revient sur cette page juste après la connexion
if ($valide && !$connecte) {
    $_SESSION['apres_connexion'] = 'validerQr.php?jeton=' . $jeton;
}

$titrePage = 'Autoriser la connexion';
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container" style="max-width: 560px">

        <div class="ub-hero">
          <span class="ub-hero-label">Connexion par QR code</span>
          <h1>Autoriser l'ordinateur</h1>
        </div>

        <div class="ub-card text-center">
          <?php if ($resultat === 'autorise'): ?>
            <i class="bi bi-check-circle-fill text-success" style="font-size:3.5rem"></i>
            <h2 class="h4 mt-2">C'est autorisé !</h2>
            <p class="mb-1">Regardez l'écran de l'ordinateur : votre compte s'ouvre.</p>
            <small class="text-muted">Règle « une seule session à la fois » : ce téléphone va être déconnecté.</small>

          <?php elseif ($resultat === 'refuse'): ?>
            <i class="bi bi-x-circle-fill text-danger" style="font-size:3.5rem"></i>
            <h2 class="h4 mt-2">Connexion refusée</h2>
            <p class="mb-0">L'ordinateur ne sera pas connecté à votre compte.</p>

          <?php elseif (!$valide): ?>
            <i class="bi bi-clock-history text-muted" style="font-size:3.5rem"></i>
            <h2 class="h4 mt-2">QR code expiré ou déjà utilisé</h2>
            <p class="mb-0">Sur l'ordinateur, cliquez sur « Nouveau QR code » puis scannez-le à nouveau.</p>

          <?php elseif (!$connecte): ?>
            <i class="bi bi-phone text-success" style="font-size:3rem"></i>
            <h2 class="h5 mt-2">Connectez-vous d'abord sur ce téléphone</h2>
            <p class="text-muted">Ensuite, vous reviendrez ici pour autoriser l'ordinateur.</p>
            <a href="ConnexionCode.php" class="ub-btn d-block mb-2"><i class="bi bi-envelope-paper"></i> Recevoir un code (Gmail, iCloud…)</a>
            <a href="connexion.php" class="ub-btn-alt"><i class="bi bi-key"></i> Avec mon mot de passe</a>
            <small class="d-block text-muted mt-3">Le QR code est valable 2 minutes : s'il expire, générez-en un nouveau sur l'ordinateur.</small>

          <?php else: ?>
            <i class="bi bi-laptop text-success" style="font-size:3rem"></i>
            <h2 class="h5 mt-2">Ouvrir votre compte sur cet ordinateur ?</h2>
            <p class="mb-1"><strong><?= e(($demande['navigateur'] ?? '?') . ' · ' . ($demande['systeme'] ?? '?')) ?></strong></p>
            <p class="text-muted small">Adresse : <?= e(SecuriteController::ipMasquee($demande['ip'])) ?> ·
              demandé à <?= e(date('H:i', strtotime($demande['dateCreation']))) ?></p>
            <div class="alert alert-warning small text-start">N'autorisez que si <strong>vous</strong> êtes devant cet ordinateur.
              Le compte <strong><?= e($_SESSION['prenom'] ?? '') ?></strong> y sera ouvert.</div>
            <form method="POST" class="d-flex gap-2 justify-content-center">
              <?= champCsrf() ?>
              <button type="submit" name="action" value="refuser" class="btn btn-outline-danger px-4">Refuser</button>
              <button type="submit" name="action" value="autoriser" class="btn btn-success px-4"><i class="bi bi-check2"></i> Autoriser</button>
            </form>
          <?php endif; ?>
        </div>

      </div>
    </section>
<?php require __DIR__ . '/partials/ubBas.php'; ?>
