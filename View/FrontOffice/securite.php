<?php
/*
 * Centre de sécurité du compte
 *  - niveau de protection (mot de passe, clé d'accès, compte lié si Google/Apple configurés, aucun échec récent)
 *  - moyens de connexion : mot de passe, code par email, QR code, Face ID ; comptes Google / Apple (lier / dissocier)
 *  - appareils reconnus (retirer, déconnecter tous les autres)
 *  - journal des connexions réussies et échouées
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Controller/SecuriteController.php';
require_once __DIR__ . '/../../Controller/PasskeyController.php';
require_once __DIR__ . '/../../Controller/OAuthController.php';

$idUtilisateur = requireLogin();
$utilisateurC  = new UtilisateurController();
$securiteC     = new SecuriteController();
$user          = $utilisateurC->getUtilisateur($idUtilisateur);
$nbPasskeys    = count((new PasskeyController())->listePasskeys($idUtilisateur));
$fournisseurs  = OAuthController::fournisseursActifs();   // Google / Apple configurés sur ce serveur

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'retirerAppareil') {
        $ok = $securiteC->retirerAppareil((int) ($_POST['idAppareil'] ?? 0), $idUtilisateur);
        setFlash($ok ? 'Appareil retiré : sa prochaine connexion déclenchera une alerte par email.' : 'Appareil introuvable.', $ok ? 'success' : 'danger');
    } elseif ($action === 'retirerAutres') {
        $n = $securiteC->retirerAutresAppareils($idUtilisateur);
        // Nouveau jeton de session : toute autre session encore ouverte est fermée
        $_SESSION['session_token'] = $utilisateurC->ouvrirSession($idUtilisateur);
        setFlash($n > 0 ? "$n appareil(s) déconnecté(s) et oublié(s). Seul cet appareil reste connecté." : 'Aucun autre appareil.');
    } elseif ($action === 'dissocier') {
        $f = $_POST['fournisseur'] ?? '';
        if (!isset(UtilisateurController::FOURNISSEURS[$f])) {
            setFlash('Fournisseur inconnu.', 'danger');
        } elseif (!$utilisateurC->peutDissocier($user, $f, $nbPasskeys)) {
            setFlash('Impossible : c’est votre seul moyen de connexion. Choisissez d’abord un mot de passe (profil → Sécurité) ou ajoutez Face ID.', 'danger');
        } else {
            $utilisateurC->dissocierFournisseur($idUtilisateur, $f);
            setFlash('Compte ' . UtilisateurController::FOURNISSEURS[$f] . ' dissocié.');
        }
    }
    header('Location: securite.php');
    exit;
}

$filtre    = in_array($_GET['filtre'] ?? '', ['reussies', 'echecs'], true) ? $_GET['filtre'] : '';
$journal   = $securiteC->journal($idUtilisateur, $filtre, 30);
$appareils = $securiteC->appareils($idUtilisateur);
$ici       = SecuriteController::empreinteAppareil();
$echecs30  = $securiteC->compterEchecsRecents($idUtilisateur, 30);
$nouvelAppareil = !empty($_SESSION['nouvel_appareil']);
unset($_SESSION['nouvel_appareil']);

// Niveau de protection : points de contrôle (le compte Google/Apple seulement s'ils sont configurés)
$controles = [
    ['Mot de passe personnel', (int) $user['motDePasseDefini'] === 1, 'Choisissez un mot de passe dans votre profil (onglet Sécurité).', 'profil.php?onglet=securite'],
    ['Face ID / clé d’accès', $nbPasskeys > 0, 'Ajoutez une clé d’accès : connexion sans mot de passe, impossible à voler par hameçonnage.', 'profil.php?onglet=securite'],
];
if ($fournisseurs) {
    $controles[] = ['Compte Google ou Apple lié', !empty($user['googleId']) || !empty($user['appleId']), 'Liez un compte pour avoir un moyen de secours.', '#comptes-lies'];
}
$controles[] = ['Aucune connexion échouée (30 jours)', $echecs30 === 0, "$echecs30 tentative(s) échouée(s) : vérifiez le journal ci-dessous.", '#journal'];
$score  = count(array_filter($controles, fn($c) => $c[1]));
$total  = count($controles);
$ratio  = $score / $total;
$niveau = $ratio === 1.0 ? ['Excellent', 'success'] : ($ratio >= 0.75 ? ['Bon', 'info'] : ($ratio >= 0.5 ? ['Moyen', 'warning'] : ['Faible', 'danger']));
$dateFr = fn(string $d) => date('d/m/Y à H:i', strtotime($d));

$flash     = getFlash();
$titrePage = 'Centre de sécurité';
$cssSupp   = ['assets/css/securite.css'];
require __DIR__ . '/partials/ubHaut.php';
?>
    <section class="ub-page">
      <div class="container">

        <div class="ub-hero">
          <span class="ub-hero-label">Mon compte</span>
          <h1>Centre de sécurité</h1>
        </div>

        <!-- Mêmes onglets que la page profil : le Centre de sécurité est à côté de « Modifier le profil » -->
        <div class="pf-carte mb-4 pb-0">
          <ul class="nav pf-onglets border-0">
            <li class="nav-item"><a class="nav-link" href="profil.php?onglet=apercu"><i class="bi bi-grid"></i> Aperçu</a></li>
            <li class="nav-item"><a class="nav-link" href="profil.php?onglet=infos"><i class="bi bi-person"></i> Modifier le profil</a></li>
            <li class="nav-item"><a class="nav-link active" href="securite.php" aria-current="page"><i class="bi bi-shield-check"></i> Centre de sécurité</a></li>
            <li class="nav-item"><a class="nav-link" href="profil.php?onglet=securite"><i class="bi bi-shield-lock"></i> Sécurité</a></li>
            <li class="nav-item"><a class="nav-link" href="profil.php?onglet=donnees"><i class="bi bi-file-earmark-lock"></i> Mes données</a></li>
            <li class="nav-item"><a class="nav-link pf-onglet-danger" href="profil.php?onglet=danger"><i class="bi bi-exclamation-triangle"></i> Zone sensible</a></li>
          </ul>
        </div>

        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($nouvelAppareil): ?>
          <div class="alert alert-warning d-flex gap-2"><i class="bi bi-bell fs-5"></i>
            <span>Vous venez de vous connecter depuis un <strong>nouvel appareil</strong> : un email d’alerte a été envoyé à <?= e($user['email']) ?>.</span></div>
        <?php endif; ?>

        <!-- Niveau de protection -->
        <div class="sc-carte mb-4">
          <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center">
              <div class="sc-jauge sc-jauge-<?= e($niveau[1]) ?>" role="img" aria-label="Niveau de protection : <?= e($niveau[0]) ?>, <?= $score ?> sur <?= $total ?>">
                <strong><?= $score ?>/<?= $total ?></strong><span><?= e($niveau[0]) ?></span>
              </div>
              <p class="small text-muted mt-2 mb-0">Niveau de protection du compte</p>
            </div>
            <div class="col-md-8">
              <ul class="sc-controles">
                <?php foreach ($controles as [$libelle, $ok, $conseil, $lien]): ?>
                  <li class="<?= $ok ? 'ok' : 'ko' ?>">
                    <i class="bi bi-<?= $ok ? 'check-circle-fill' : 'exclamation-circle' ?>" aria-hidden="true"></i>
                    <div><strong><?= e($libelle) ?></strong> <span class="visually-hidden"><?= $ok ? '(fait)' : '(à faire)' ?></span>
                      <?php if (!$ok): ?><small class="d-block"><?= e($conseil) ?> <a href="<?= e($lien) ?>">Corriger</a></small><?php endif; ?></div>
                  </li>
                <?php endforeach; ?>
              </ul>
              <p class="small text-muted mb-0"><i class="bi bi-info-circle"></i> Règle de sécurité : après <?= SecuriteController::ECHECS_MAX ?> mots de passe incorrects à la suite,
                la connexion par mot de passe est bloquée <?= SecuriteController::MINUTES_VERROU ?> minutes et vous êtes prévenu par email.</p>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <!-- Comptes liés -->
          <div class="col-lg-5" id="comptes-lies">
            <div class="sc-carte h-100">
              <h2 class="sc-titre"><i class="bi bi-door-open"></i> Moyens de connexion</h2>
              <?php foreach ([['bi-key', 'Mot de passe', (int) $user['motDePasseDefini'] === 1 ? 'Défini' : 'Pas encore défini (onglet Sécurité du profil)'],
                              ['bi-envelope-check', 'Code par email', 'Toujours disponible : code envoyé à ' . $user['email']],
                              ['bi-qr-code-scan', 'QR code avec le téléphone', 'Scannez le QR code de la page de connexion d’un ordinateur'],
                              ['bi-fingerprint', 'Face ID / clé d’accès', $nbPasskeys > 0 ? "$nbPasskeys clé(s) enregistrée(s)" : 'Aucune clé (onglet Sécurité du profil)']] as [$icone, $titre, $texte]): ?>
                <div class="sc-fournisseur">
                  <i class="bi <?= $icone ?>" aria-hidden="true"></i>
                  <div class="flex-grow-1"><strong><?= e($titre) ?></strong><small class="d-block text-muted"><?= e($texte) ?></small></div>
                </div>
              <?php endforeach; ?>
              <?php foreach (array_intersect_key(['google' => ['bi-google', 'googleId'], 'apple' => ['bi-apple', 'appleId']], array_flip($fournisseurs)) as $f => [$icone, $colonne]): ?>
                <div class="sc-fournisseur">
                  <i class="bi <?= $icone ?>" aria-hidden="true"></i>
                  <div class="flex-grow-1">
                    <strong><?= e(UtilisateurController::FOURNISSEURS[$f]) ?></strong>
                    <small class="d-block text-muted"><?= !empty($user[$colonne]) ? 'Lié : vous pouvez vous connecter avec ce compte' : 'Non lié' ?></small>
                  </div>
                  <?php if (!empty($user[$colonne])): ?>
                    <form method="POST" data-confirm="Dissocier votre compte <?= e(UtilisateurController::FOURNISSEURS[$f]) ?> ?" class="sc-form-confirm">
                      <?= champCsrf() ?>
                      <input type="hidden" name="action" value="dissocier">
                      <input type="hidden" name="fournisseur" value="<?= e($f) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Dissocier</button>
                    </form>
                  <?php else: ?>
                    <a href="oauth.php?fournisseur=<?= e($f) ?>&amp;lier=1" class="btn btn-sm btn-outline-success">Lier</a>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
              <?php if ($fournisseurs): ?>
                <p class="small text-muted mb-0 mt-3">Règle : vous ne pouvez pas dissocier votre dernier moyen de connexion.</p>
              <?php endif; ?>
            </div>
          </div>

          <!-- Appareils -->
          <div class="col-lg-7">
            <div class="sc-carte h-100">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <h2 class="sc-titre mb-0"><i class="bi bi-laptop"></i> Mes appareils (<?= count($appareils) ?>)</h2>
                <?php if (count($appareils) > 1): ?>
                  <form method="POST" class="sc-form-confirm" data-confirm="Déconnecter et oublier tous les autres appareils ?">
                    <?= champCsrf() ?>
                    <input type="hidden" name="action" value="retirerAutres">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i> Déconnecter tous les autres appareils</button>
                  </form>
                <?php endif; ?>
              </div>
              <ul class="sc-appareils">
                <?php foreach ($appareils as $a): $estIci = hash_equals($a['empreinte'], $ici); ?>
                  <li>
                    <i class="bi bi-<?= preg_match('/iPhone|Android/', $a['nom']) ? 'phone' : 'laptop' ?>" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                      <strong><?= e($a['nom']) ?></strong>
                      <?php if ($estIci): ?><span class="badge bg-success ms-1">Cet appareil</span><?php endif; ?>
                      <small class="d-block text-muted">Dernière connexion le <?= e($dateFr($a['derniereConnexion'])) ?> · IP <?= e(SecuriteController::ipMasquee($a['derniereIp'])) ?></small>
                      <small class="d-block text-muted">Reconnu depuis le <?= e($dateFr($a['premiereConnexion'])) ?></small>
                    </div>
                    <?php if (!$estIci): ?>
                      <form method="POST" class="sc-form-confirm" data-confirm="Retirer cet appareil ?">
                        <?= champCsrf() ?>
                        <input type="hidden" name="action" value="retirerAppareil">
                        <input type="hidden" name="idAppareil" value="<?= e($a['id']) ?>">
                        <button type="submit" class="btn btn-sm btn-link text-danger" title="Retirer"><i class="bi bi-x-circle"></i> Retirer</button>
                      </form>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
              <p class="small text-muted mb-0">Une seule session est ouverte à la fois : se connecter ailleurs ferme la session ici.
                Un appareil retiré redevient « nouveau » et déclenche une alerte par email.</p>
            </div>
          </div>
        </div>

        <!-- Journal -->
        <div class="sc-carte mt-4" id="journal">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="sc-titre mb-0"><i class="bi bi-clock-history"></i> Journal des connexions</h2>
            <div class="btn-group btn-group-sm" role="group" aria-label="Filtrer le journal">
              <?php foreach (['' => 'Toutes', 'reussies' => 'Réussies', 'echecs' => 'Échouées'] as $cle => $libelle): ?>
                <a href="securite.php<?= $cle ? '?filtre=' . $cle : '' ?>#journal" class="btn btn-outline-secondary <?= $filtre === $cle ? 'active' : '' ?>"><?= e($libelle) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table align-middle sc-table">
              <thead><tr><th>Date</th><th>Méthode</th><th>Appareil</th><th>Adresse IP</th><th>Résultat</th></tr></thead>
              <tbody>
                <?php if (empty($journal)): ?>
                  <tr><td colspan="5" class="text-center text-muted">Aucune connexion enregistrée.</td></tr>
                <?php endif; ?>
                <?php foreach ($journal as $j): [$libMethode, $icone] = SecuriteController::METHODES[$j['methode']] ?? [$j['methode'], 'bi-question']; ?>
                  <tr>
                    <td><?= e($dateFr($j['dateConnexion'])) ?></td>
                    <td><i class="bi <?= e($icone) ?>" aria-hidden="true"></i> <?= e($libMethode) ?></td>
                    <td><?= e(($j['navigateur'] ?? '?') . ' sur ' . ($j['systeme'] ?? '?')) ?>
                      <?php if ($j['nouvelAppareil']): ?><span class="badge bg-warning text-dark ms-1">Nouvel appareil</span><?php endif; ?></td>
                    <td><?= e(SecuriteController::ipMasquee($j['ip'])) ?></td>
                    <td><?php if ($j['reussie']): ?><span class="text-success"><i class="bi bi-check-circle-fill"></i> Réussie</span>
                        <?php else: ?><span class="text-danger"><i class="bi bi-x-circle-fill"></i> <?= e(SecuriteController::MOTIFS[$j['motif']] ?? 'Échouée') ?></span><?php endif; ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </section>
<?php $jsSupp = ['assets/js/confirmation.js']; require __DIR__ . '/partials/ubBas.php'; ?>
