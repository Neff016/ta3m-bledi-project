<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';

$idAdmin      = requireAdmin();
$recherche    = trim($_GET['q'] ?? '');
$utilisateurC = new UtilisateurController();
$utilisateurs = $utilisateurC->listUtilisateurs($recherche);
$supprimes    = $utilisateurC->listUtilisateursSupprimes();   // corbeille
$flash        = getFlash();

// Compte supprimé à l'instant : on propose « Annuler » une seule fois
$annuler = $_SESSION['annuler_suppression'] ?? null;
unset($_SESSION['annuler_suppression']);
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Utilisateurs';
$boActif   = 'listeUtilisateurs.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Gestion des utilisateurs</h1>
                        <a href="formUtilisateur.php" class="btn btn-success btn-sm shadow-sm">
                            <i class="fas fa-plus fa-sm text-white-50"></i> Ajouter un utilisateur
                        </a>
                    </div>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <?php if ($annuler): ?>
                        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between">
                            <span>
                                <i class="fas fa-trash-alt mr-1"></i>
                                Le compte de <strong><?= e($annuler['nom']) ?></strong> a été supprimé.
                                S'il essaie de se connecter, il verra « compte supprimé ».
                            </span>
                            <form action="restaurerUtilisateur.php" method="POST" class="mb-0 mt-2 mt-md-0">
                                <?= champCsrf() ?>
                                <input type="hidden" name="id" value="<?= e($annuler['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-undo"></i> Annuler la suppression</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Liste des utilisateurs (<?= count($utilisateurs) ?>)</h6>
                        </div>
                        <div class="card-body">

                            <form method="GET" class="form-row mb-3">
                                <div class="col-md-5 mb-2">
                                    <input type="text" name="q" class="form-control" value="<?= e($recherche) ?>"
                                           placeholder="Rechercher par nom, prénom ou email...">
                                </div>
                                <div class="col-md-auto mb-2">
                                    <button type="submit" class="btn btn-success"><i class="fas fa-search"></i> Rechercher</button>
                                    <?php if ($recherche !== ''): ?>
                                        <a href="listeUtilisateurs.php" class="btn btn-light">Effacer</a>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" width="100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Email</th>
                                            <th>Téléphone</th>
                                            <th>Rôle</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($utilisateurs)): ?>
                                            <tr><td colspan="8" class="text-center">Aucun utilisateur trouvé.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($utilisateurs as $u): ?>
                                            <?php $moi = (int) $u['id'] === $idAdmin; ?>
                                            <tr>
                                                <td><?= e($u['id']) ?></td>
                                                <td><?= e($u['nom']) ?></td>
                                                <td><?= e($u['prenom']) ?></td>
                                                <td><?= e($u['email']) ?></td>
                                                <td><?= e($u['telephone'] ?? '-') ?></td>
                                                <td>
                                                    <span class="badge badge-<?= $u['role'] === 'ADMIN' ? 'primary' : 'secondary' ?>">
                                                        <?= e(UtilisateurController::ROLES[$u['role']] ?? $u['role']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= $u['statut'] === 'ACTIF' ? 'success' : 'danger' ?>">
                                                        <?= e(UtilisateurController::STATUTS[$u['statut']] ?? $u['statut']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-nowrap">
                                                    <a href="formUtilisateur.php?id=<?= e($u['id']) ?>" class="btn btn-warning btn-sm" title="Modifier">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if (!$moi): ?>
                                                        <form action="changerStatutUtilisateur.php" method="POST" class="d-inline">
                                                          <?= champCsrf() ?>
                                                            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                                            <?php if ($u['statut'] === 'ACTIF'): ?>
                                                                <button type="submit" class="btn btn-secondary btn-sm" title="Bloquer"><i class="fas fa-lock"></i></button>
                                                            <?php else: ?>
                                                                <button type="submit" class="btn btn-info btn-sm" title="Débloquer"><i class="fas fa-unlock"></i></button>
                                                            <?php endif; ?>
                                                        </form>
                                                        <form action="supprimerUtilisateur.php" method="POST" class="d-inline"
                                                              onsubmit="return confirm('Supprimer ce compte ? Il ne pourra plus se connecter. Vous pourrez le restaurer depuis la corbeille.');">
                                                          <?= champCsrf() ?>
                                                            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="small text-muted ml-1">(vous)</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Corbeille : comptes supprimés, restaurables -->
                    <div class="card shadow mb-4" id="corbeille">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-danger">
                                <i class="fas fa-trash-restore"></i> Comptes supprimés (<?= count($supprimes) ?>)
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($supprimes)): ?>
                                <p class="text-muted mb-0">La corbeille est vide.</p>
                            <?php else: ?>
                                <p class="small text-muted">Un compte supprimé ne peut plus se connecter et ses données sont cachées. « Restaurer » le rend de nouveau actif avec ses terrains, récoltes et badges.</p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm" width="100%">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Nom complet</th>
                                                <th>Email</th>
                                                <th>Rôle</th>
                                                <th>Supprimé le</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($supprimes as $s): ?>
                                                <tr>
                                                    <td><?= e($s['id']) ?></td>
                                                    <td><?= e($s['prenom'] . ' ' . $s['nom']) ?></td>
                                                    <td><?= e($s['email']) ?></td>
                                                    <td><?= e(UtilisateurController::ROLES[$s['role']] ?? $s['role']) ?></td>
                                                    <td><?= $s['dateSuppression'] ? e(date('d/m/Y H:i', strtotime($s['dateSuppression']))) : '-' ?></td>
                                                    <td>
                                                        <form action="restaurerUtilisateur.php" method="POST" class="d-inline">
                                                            <?= champCsrf() ?>
                                                            <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                                            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-undo"></i> Restaurer</button>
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

<?php require __DIR__ . '/partials/boBas.php'; ?>
