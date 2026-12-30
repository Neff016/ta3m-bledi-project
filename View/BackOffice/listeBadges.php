<?php
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/BadgeController.php';

requireAdmin();
$badges = (new BadgeController())->listBadges();
$flash  = getFlash();
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Badges';
$boActif   = 'listeBadges.php';
ob_start();
require __DIR__ . '/partials/boHaut.php';
echo str_replace('</head>', '    <link href="css/module-utilisateurs.css" rel="stylesheet">' . "\n</head>", ob_get_clean());
?>

                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Gestion des badges</h1>
                        <a href="formBadge.php" class="btn btn-success btn-sm shadow-sm">
                            <i class="fas fa-plus fa-sm text-white-50"></i> Ajouter un badge
                        </a>
                    </div>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Liste des badges (<?= count($badges) ?>)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" width="100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Icône</th>
                                            <th>Nom</th>
                                            <th>Description</th>
                                            <th>Critère</th>
                                            <th>Points</th>
                                            <th>Attribué</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($badges)): ?>
                                            <tr><td colspan="8" class="text-center">Aucun badge.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($badges as $b): ?>
                                            <tr>
                                                <td><?= e($b['id']) ?></td>
                                                <td class="text-center">
                                                    <?php if (!empty($b['icone'])): ?>
                                                        <img src="../FrontOffice/assets/img/uploads/badges/<?= e($b['icone']) ?>" alt="" class="ub-icone-table">
                                                    <?php else: ?>
                                                        <i class="fas fa-award fa-2x text-success"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($b['nom']) ?></td>
                                                <td><?= e($b['description']) ?></td>
                                                <td><?= e($b['critere']) ?></td>
                                                <td><?= e($b['points']) ?></td>
                                                <td><?= e($b['nbAttributions']) ?> fois</td>
                                                <td class="text-nowrap">
                                                    <a href="formBadge.php?id=<?= e($b['id']) ?>" class="btn btn-warning btn-sm" title="Modifier"><i class="fas fa-edit"></i></a>
                                                    <form action="supprimerBadge.php" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Supprimer ce badge ? Il sera retiré à tous les utilisateurs.');">
                                                      <?= champCsrf() ?>
                                                        <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

<?php require __DIR__ . '/partials/boBas.php'; ?>
