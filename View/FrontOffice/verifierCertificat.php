<?php
/*
 * Page PUBLIQUE de vérification d'un certificat (pas besoin d'être connecté)
 *  - ouverte par le QR code imprimé, ou en tapant le code à la main
 *  - VALIDE / RÉVOQUÉ (badge retiré) / SUSPENDU (compte du titulaire supprimé ou bloqué)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/CertificatController.php';

$saisie     = trim($_GET['code'] ?? '');
$erreur     = '';
$certificat = null;

if ($saisie !== '') {
    $code = CertificatController::normaliser($saisie);
    if ($code === null) {
        $erreur = 'Le code doit contenir 12 caractères (lettres et chiffres), par exemple ABCD-EFGH-JKLM.';
    } else {
        $certificat = (new CertificatController())->getParCode($code);
        if (!$certificat) {
            $erreur = 'Aucun certificat ne correspond à ce code : il est peut-être faux.';
        }
    }
}

$etats = [
    'VALIDE'   => ['valide',   'bi-patch-check-fill',       'Certificat authentique',  'Ce badge a bien été obtenu sur Taam Bledi et il est toujours valide.'],
    'REVOQUE'  => ['revoque',  'bi-x-octagon-fill',         'Certificat révoqué',      'Ce certificat a existé mais il n’est plus valable.'],
    'SUSPENDU' => ['suspendu', 'bi-exclamation-triangle-fill', 'Certificat suspendu',  'Le compte du titulaire n’est plus actif : ce certificat ne peut pas être confirmé.'],
];
$statut = $certificat ? CertificatController::statut($certificat) : null;
$dateFr = fn(?string $d) => $d ? date('d/m/Y', strtotime($d)) : '';

$titrePage = 'Vérifier un certificat';
$cssSupp   = ['assets/css/securite.css'];
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Vérification publique</span>
          <h1>Vérifier un certificat</h1>
        </div>

        <?php if ($certificat): [$classe, $icone, $titre, $texte] = $etats[$statut]; ?>
          <div class="ub-card sc-verif <?= $classe ?> mb-4">
            <i class="bi <?= $icone ?> sc-verif-icone"></i>
            <h2 class="h3 mt-2"><?= e($titre) ?></h2>
            <p class="text-muted"><?= e($texte) ?></p>
            <dl>
              <dt>Code</dt><dd class="sc-cert-code"><?= e(CertificatController::formater($certificat['code'])) ?></dd>
              <?php if ($statut !== 'SUSPENDU'): ?>
                <dt>Titulaire</dt><dd><?= e($certificat['titulaire']) ?></dd>
              <?php endif; ?>
              <dt>Badge</dt><dd><?= e($certificat['badgeNom']) ?> (<?= (int) $certificat['badgePoints'] ?> points)</dd>
              <dt>Obtenu le</dt><dd><?= e($dateFr($certificat['dateObtention'])) ?></dd>
              <dt>Délivré le</dt><dd><?= e($dateFr($certificat['dateDelivrance'])) ?></dd>
              <?php if ($statut === 'REVOQUE'): ?>
                <dt>Révoqué le</dt><dd><?= e($dateFr($certificat['dateRevocation'])) ?></dd>
                <dt>Motif</dt><dd><?= e($certificat['motifRevocation']) ?></dd>
              <?php endif; ?>
            </dl>
          </div>
        <?php elseif ($erreur): ?>
          <div class="alert alert-danger sc-verif"><?= e($erreur) ?></div>
        <?php endif; ?>

        <!-- Saisie manuelle du code (contrôle JS + contrôle PHP ci-dessus) -->
        <form method="get" class="ub-card sc-verif" id="formVerif" novalidate>
          <label for="code" class="form-label fw-semibold">Code imprimé sur le certificat</label>
          <div class="input-group">
            <input type="text" class="form-control text-uppercase sc-cert-code" id="code" name="code" maxlength="20"
                   placeholder="ABCD-EFGH-JKLM" value="<?= e($saisie) ?>" autocomplete="off">
            <button class="btn btn-success" type="submit"><i class="bi bi-search"></i> Vérifier</button>
          </div>
          <div class="invalid-feedback d-block text-start" id="erreurCode"></div>
        </form>

      </div>
    </section>
    <script>
      document.getElementById('formVerif').addEventListener('submit', function (ev) {
        const champ = document.getElementById('code');
        const code  = champ.value.replace(/[\s-]/g, '').toUpperCase();
        const zone  = document.getElementById('erreurCode');
        if (!/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/.test(code)) {
          ev.preventDefault();
          champ.classList.add('is-invalid');
          zone.textContent = code === '' ? 'Saisissez le code du certificat.'
            : 'Le code doit contenir 12 caractères (lettres et chiffres, sans 0, O, 1 ni I).';
        }
      });
    </script>
<?php require __DIR__ . '/partials/ubBas.php'; ?>
