<?php
/*
 * Back Office : journal de toutes les connexions + comptes verrouillés
 * Règle : 5 mots de passe faux de suite => compte verrouillé 15 minutes (l'admin peut le déverrouiller)
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/SecuriteController.php';

requireAdmin();
$securiteC = new SecuriteController();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deverrouiller') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $ok = $id && $securiteC->deverrouiller($id);
    setFlash($ok ? 'Compte déverrouillé : l’utilisateur peut de nouveau se connecter avec son mot de passe.' : 'Compte introuvable.', $ok ? 'success' : 'danger');
    header('Location: journalConnexions.php');
    exit;
}

$filtres   = ['' => 'Toutes', 'reussies' => 'Réussies', 'echecs' => 'Échouées', 'nouveaux' => 'Nouvel appareil'];
$filtre    = array_key_exists($_GET['filtre'] ?? '', $filtres) ? ($_GET['filtre'] ?? '') : '';
$recherche = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
$journal   = $securiteC->journalGlobal($filtre, $recherche, 200);
$stats     = $securiteC->statistiques();
$verrous   = $securiteC->comptesVerrouilles();
$flash     = getFlash();
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Journal des connexions';
$boActif   = 'journalConnexions.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <h1 class="h3 mb-1 text-gray-800">Journal des connexions</h1>
                    <p class="mb-4 text-muted">Toutes les tentatives de connexion (mot de passe, Face ID, Google, Apple), réussies ou échouées.</p>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <!-- Statistiques des dernières 24 heures -->
                    <div class="row">
                        <?php foreach ([['Connexions réussies (24 h)', $stats['reussies'], 'success', 'fa-check-circle'],
                                        ['Tentatives échouées (24 h)', $stats['echecs'], 'danger', 'fa-times-circle'],
                                        ['Nouveaux appareils (24 h)', $stats['nouveaux'], 'info', 'fa-laptop'],
                                        ['Comptes verrouillés', $stats['verrouilles'], 'warning', 'fa-lock']] as [$titre, $valeur, $couleur, $icone]): ?>
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card border-left-<?= $couleur ?> shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-<?= $couleur ?> text-uppercase mb-1"><?= e($titre) ?></div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= (int) $valeur ?></div>
                                            </div>
                                            <div class="col-auto"><i class="fas <?= $icone ?> fa-2x text-gray-300"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Comptes verrouillés -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-warning"><i class="fas fa-lock"></i> Comptes verrouillés (5 mots de passe faux)</h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($verrous)): ?>
                                <p class="text-muted mb-0">Aucun compte verrouillé en ce moment.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm">
                                        <thead><tr><th>Utilisateur</th><th>Email</th><th>Verrouillé jusqu'à</th><th>Action</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($verrous as $v): ?>
                                                <tr>
                                                    <td><?= e($v['prenom'] . ' ' . $v['nom']) ?></td>
                                                    <td><?= e($v['email']) ?></td>
                                                    <td><?= e(date('d/m/Y H:i', strtotime($v['verrouilleJusqua']))) ?>
                                                        <small class="text-muted">(encore <?= SecuriteController::minutesVerrou($v) ?> min)</small></td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <?= champCsrf() ?>
                                                            <input type="hidden" name="action" value="deverrouiller">
                                                            <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-unlock"></i> Déverrouiller</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Journal -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-success">Historique (<?= count($journal) ?> lignes, 200 max)</h6>
                            <form method="GET" class="form-inline mt-2 mt-md-0" id="formJournal" novalidate>
                                <select name="filtre" class="form-control form-control-sm mr-2">
                                    <?php foreach ($filtres as $cle => $libelle): ?>
                                        <option value="<?= e($cle) ?>" <?= $filtre === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="q" class="form-control form-control-sm mr-2" placeholder="Email, nom ou prénom" value="<?= e($recherche) ?>" maxlength="100">
                                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm" width="100%">
                                    <thead>
                                        <tr><th>Date</th><th>Utilisateur</th><th>Méthode</th><th>Résultat</th><th>Appareil</th><th>IP</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($journal)): ?>
                                            <tr><td colspan="6" class="text-center text-muted">Aucune connexion.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($journal as $j): ?>
                                            <tr>
                                                <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($j['dateConnexion']))) ?></td>
                                                <td>
                                                    <?php if ($j['idUtilisateur']): ?>
                                                        <?= e($j['prenom'] . ' ' . $j['nom']) ?><small class="d-block text-muted"><?= e($j['email']) ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">Inconnu</span><small class="d-block text-muted"><?= e($j['emailSaisi']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e(SecuriteController::METHODES[$j['methode']][0] ?? $j['methode']) ?></td>
                                                <td>
                                                    <?php if ((int) $j['reussie'] === 1): ?>
                                                        <span class="badge badge-success">Réussie</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Échouée</span>
                                                        <small class="d-block text-muted"><?= e(SecuriteController::MOTIFS[$j['motif']] ?? $j['motif']) ?></small>
                                                    <?php endif; ?>
                                                    <?php if ((int) $j['nouvelAppareil'] === 1): ?><span class="badge badge-info">Nouvel appareil</span><?php endif; ?>
                                                </td>
                                                <td><?= e($j['navigateur'] . ' · ' . $j['systeme']) ?></td>
                                                <td><?= e($j['ip']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                            </div>
                        </div>
                    </div>

<?php require __DIR__ . '/partials/boBas.php'; ?>
