<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Controller/BadgeController.php';

requireAdmin();
$utilisateurC = new UtilisateurController();
$badgeC       = new BadgeController();

$erreurs = [];
$valeurs = ['idUtilisateur' => '', 'idBadge' => '', 'motif' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = [
        'idUtilisateur' => $_POST['idUtilisateur'] ?? '',
        'idBadge'       => $_POST['idBadge'] ?? '',
        'motif'         => trim($_POST['motif'] ?? ''),
    ];
    $erreurs = $badgeC->validateAttribution($valeurs, $utilisateurC);

    if (empty($erreurs)) {
        $badgeC->attribuer(new Attribution((int) $valeurs['idUtilisateur'], (int) $valeurs['idBadge'], $valeurs['motif']));
        setFlash('Badge attribué avec succès.');
        header('Location: attribuerBadge.php');
        exit;
    }
}

$utilisateurs = $utilisateurC->listUtilisateurs();
$badges       = $badgeC->listBadges();
$attributions = $badgeC->listAttributions();
$revoques     = (new CertificatController())->listRevoques();
$flash        = getFlash();
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Attribuer un badge';
$boActif   = 'attribuerBadge.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <h1 class="h3 mb-4 text-gray-800">Attribuer un badge</h1>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <div class="row">

                        <!-- Formulaire d'attribution -->
                        <div class="col-lg-5">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-success">Nouvelle attribution</h6>
                                </div>
                                <div class="card-body">
                                    <form id="formAttribution" action="" method="POST" novalidate>
                                      <?= champCsrf() ?>
                                        <div class="form-group">
                                            <label for="idUtilisateur">Utilisateur</label>
                                            <select id="idUtilisateur" name="idUtilisateur" class="form-control <?= isset($erreurs['idUtilisateur']) ? 'is-invalid' : '' ?>">
                                                <option value="">-- Choisir un utilisateur --</option>
                                                <?php foreach ($utilisateurs as $u): ?>
                                                    <option value="<?= e($u['id']) ?>" <?= (string) $valeurs['idUtilisateur'] === (string) $u['id'] ? 'selected' : '' ?>>
                                                        <?= e($u['prenom'] . ' ' . $u['nom']) ?> (<?= e($u['email']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="ub-erreur" id="erreur-idUtilisateur"><?= e($erreurs['idUtilisateur'] ?? '') ?></div>
                                        </div>
                                        <div class="form-group">
                                            <label for="idBadge">Badge</label>
                                            <select id="idBadge" name="idBadge" class="form-control <?= isset($erreurs['idBadge']) ? 'is-invalid' : '' ?>">
                                                <option value="">-- Choisir un badge --</option>
                                                <?php foreach ($badges as $b): ?>
                                                    <option value="<?= e($b['id']) ?>" <?= (string) $valeurs['idBadge'] === (string) $b['id'] ? 'selected' : '' ?>>
                                                        <?= e($b['nom']) ?> (<?= e($b['points']) ?> pts)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="ub-erreur" id="erreur-idBadge"><?= e($erreurs['idBadge'] ?? '') ?></div>
                                        </div>
                                        <div class="form-group">
                                            <label for="motif">Motif</label>
                                            <textarea class="form-control <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>"
                                                      id="motif" name="motif" rows="2"><?= e($valeurs['motif']) ?></textarea>
                                            <div class="ub-erreur" id="erreur-motif"><?= e($erreurs['motif'] ?? '') ?></div>
                                        </div>
                                        <button type="submit" class="btn btn-success btn-block">Attribuer</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Historique -->
                        <div class="col-lg-7">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-success">Historique des attributions (<?= count($attributions) ?>)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Utilisateur</th>
                                                    <th>Badge</th>
                                                    <th>Date</th>
                                                    <th>Motif</th>
                                                    <th>Certificat</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($attributions)): ?>
                                                    <tr><td colspan="6" class="text-center">Aucune attribution.</td></tr>
                                                <?php endif; ?>
                                                <?php foreach ($attributions as $a): ?>
                                                    <tr>
                                                        <td><?= e($a['utilisateurNom']) ?></td>
                                                        <td><?= e($a['badgeNom']) ?></td>
                                                        <td><?= e(date('d/m/Y', strtotime($a['dateAttribution']))) ?></td>
                                                        <td><?= e($a['motif']) ?></td>
                                                        <td>
                                                            <?php if ($a['certificatCode']): ?>
                                                                <a href="../FrontOffice/verifierCertificat.php?code=<?= e($a['certificatCode']) ?>" target="_blank" rel="noopener"
                                                                   class="badge badge-success" title="Vérifier le certificat <?= e(CertificatController::formater($a['certificatCode'])) ?>"><i class="fas fa-certificate"></i> <?= e(substr($a['certificatCode'], 0, 4)) ?>…</a>
                                                            <?php else: ?>
                                                                <span class="text-muted" title="L’utilisateur n’a pas encore ouvert son certificat">—</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <form action="supprimerAttribution.php" method="POST" class="d-inline"
                                                                  onsubmit="return confirm('Retirer ce badge à cet utilisateur ? Son certificat deviendra « révoqué ».');">
                                                              <?= champCsrf() ?>
                                                                <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm" title="Retirer"><i class="fas fa-trash"></i></button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Certificats révoqués (règle : badge retiré => certificat révoqué) -->
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-danger">Certificats révoqués (<?= count($revoques) ?>)</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($revoques)): ?>
                                        <p class="text-muted mb-0">Aucun certificat révoqué.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered">
                                                <thead><tr><th>Code</th><th>Titulaire</th><th>Badge</th><th>Révoqué le</th><th>Motif</th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($revoques as $c): ?>
                                                        <tr>
                                                            <td><a href="../FrontOffice/verifierCertificat.php?code=<?= e($c['code']) ?>" target="_blank" rel="noopener"><?= e(CertificatController::formater($c['code'])) ?></a></td>
                                                            <td><?= e($c['titulaire']) ?></td>
                                                            <td><?= e($c['badgeNom']) ?></td>
                                                            <td><?= e(date('d/m/Y H:i', strtotime($c['dateRevocation']))) ?></td>
                                                            <td><?= e($c['motifRevocation']) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </div>

                <script src="js/validation-module-utilisateurs.js"></script>
<?php require __DIR__ . '/partials/boBas.php'; ?>
