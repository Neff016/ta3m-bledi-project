<?php
/*
 * Se connecter avec un code reçu par email (Gmail, iCloud, Outlook…)
 * Étape 1 : saisir son email   →   Étape 2 : saisir le code à 6 chiffres reçu
 * Règles : code valable 15 minutes, 5 essais, usage unique, renvoi après 60 secondes.
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Controller/SecuriteController.php';
require_once __DIR__ . '/../../Controller/MailHelper.php';

$utilisateurC = new UtilisateurController();
$erreurs      = [];
$info         = null;
const DELAI_RENVOI = 60;   // secondes avant de pouvoir redemander un code

if (isset($_GET['changer'])) {
    unset($_SESSION['code_connexion_email']);
}
$email = $_SESSION['code_connexion_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---------- Étape 1 : envoyer le code ---------- */
    if ($action === 'email') {
        $emailSaisi = trim($_POST['email'] ?? '');
        if ($emailSaisi === '') {
            $erreurs['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($emailSaisi, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'email n'est pas valide (exemple@gmail.com).";
        }
        if (empty($erreurs)) {
            $envoi = demanderCodeParEmail($utilisateurC, $emailSaisi, 'connexion');
            if ($envoi['ok']) {
                $_SESSION['code_connexion_email'] = $emailSaisi;
                header('Location: ConnexionCode.php');
                exit;
            }
            $erreurs['email'] = "L'email n'a pas pu être envoyé : " . $envoi['erreur'];
        }
    }

    /* ---------- Renvoyer le code ---------- */
    if ($action === 'renvoyer' && $email !== '') {
        $attente = DELAI_RENVOI - (time() - ($_SESSION['reset_dernier_envoi'] ?? 0));
        if ($attente > 0) {
            $erreurs['renvoi'] = "Patientez encore $attente secondes avant de demander un nouveau code.";
        } else {
            $envoi = demanderCodeParEmail($utilisateurC, $email, 'connexion');
            $info  = $envoi['ok'] ? 'Un nouveau code a été envoyé. L’ancien code ne fonctionne plus.' : null;
            if (!$envoi['ok']) {
                $erreurs['renvoi'] = "L'email n'a pas pu être envoyé : " . $envoi['erreur'];
            }
        }
    }

    /* ---------- Étape 2 : vérifier le code et se connecter ---------- */
    if ($action === 'code' && $email !== '') {
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            $erreurs['code'] = 'Le code est obligatoire.';
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $erreurs['code'] = 'Le code doit contenir exactement 6 chiffres.';
        } else {
            $resultat = $utilisateurC->verifierCode($email, $code);
            if ($resultat['ok']) {
                $utilisateurC->consommerCode($resultat['id']);           // le code ne resservira pas
                $user = $utilisateurC->getUtilisateurActif($resultat['id']);
                header('Location: ' . demarrerSession($utilisateurC, $user, 'CODE_EMAIL'));
                exit;
            }
            // Centre de sécurité : l'échec est inscrit dans le journal
            $erreurs['code'] = (new SecuriteController())->enregistrerEchec($utilisateurC->getByEmail($email) ?: null, $email,
                                                                           'CODE_EMAIL', 'CODE_INCORRECT', $resultat['erreur']);
        }
    }
}

// Email masqué pour l'affichage : yo*******@gmail.com
$emailMasque = '';
if ($email !== '') {
    [$local, $domaine] = explode('@', $email, 2) + [1 => ''];
    $emailMasque = mb_substr($local, 0, 2) . str_repeat('*', max(mb_strlen($local) - 2, 3)) . '@' . $domaine;
}

$titrePage = 'Connexion par code';
$jsSupp    = ['assets/js/validation-utilisateurs.js'];
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Espace utilisateur</span>
          <h1>Connexion par code</h1>
        </div>

        <div class="ub-card">
          <?php if ($email === ''): ?>
            <!-- Étape 1 : email -->
            <div class="text-center mb-3"><i class="bi bi-envelope-paper ub-icone-mail"></i></div>
            <p class="text-center">Pas besoin de mot de passe : entrez l'email de votre compte (Gmail, iCloud…),
              nous vous envoyons un code à 6 chiffres.</p>
            <form id="formCodeEmail" action="" method="POST" novalidate>
              <?= champCsrf() ?>
              <input type="hidden" name="action" value="email">
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="text" class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>" inputmode="email"
                       id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="exemple@gmail.com" autocomplete="email">
                <div class="ub-erreur" id="erreur-email"><?= e($erreurs['email'] ?? '') ?></div>
              </div>
              <button type="submit" class="ub-btn">Recevoir mon code</button>
            </form>
          <?php else: ?>
            <!-- Étape 2 : code -->
            <div class="text-center mb-3"><i class="bi bi-envelope-check ub-icone-mail"></i></div>
            <div class="alert alert-success">
              Si un compte existe avec <strong><?= e($emailMasque) ?></strong>, un code de connexion vient d'être envoyé.
              Il est valable <?= UtilisateurController::CODE_DUREE_MINUTES ?> minutes.
              <br><small>Ouvrez votre boîte Gmail ou iCloud (pensez au dossier <strong>Spam</strong>).</small>
            </div>
            <?php if ($info): ?>
              <div class="alert alert-info"><?= e($info) ?></div>
            <?php endif; ?>
            <?php if (isset($erreurs['renvoi'])): ?>
              <div class="alert alert-danger"><?= e($erreurs['renvoi']) ?></div>
            <?php endif; ?>
            <form id="formCode" action="" method="POST" novalidate>
              <?= champCsrf() ?>
              <input type="hidden" name="action" value="code">
              <div class="mb-3">
                <label for="code" class="form-label">Code reçu</label>
                <input type="text" class="form-control ub-champ-code <?= isset($erreurs['code']) ? 'is-invalid' : '' ?>"
                       id="code" name="code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••">
                <div class="ub-erreur" id="erreur-code"><?= e($erreurs['code'] ?? '') ?></div>
              </div>
              <button type="submit" class="ub-btn">Se connecter</button>
            </form>
            <form action="" method="POST" class="text-center mt-3 mb-0">
              <?= champCsrf() ?>
              <input type="hidden" name="action" value="renvoyer">
              Pas reçu le code ?
              <button type="submit" class="btn btn-link p-0 align-baseline ub-lien-renvoi">Renvoyer le code</button>
              · <a href="ConnexionCode.php?changer=1">Changer d'email</a>
            </form>
          <?php endif; ?>
          <p class="text-center mt-3 mb-0"><a href="connexion.php"><i class="bi bi-arrow-left"></i> Retour à la connexion</a></p>
        </div>

      </div>
    </section>
<?php require __DIR__ . '/partials/ubBas.php'; ?>
