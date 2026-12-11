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
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Taam Bledi - Utilisateurs</title>

    <!-- Custom fonts for this template-->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="css/module-utilisateurs.css" rel="stylesheet">

</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="dashboard.php">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-seedling"></i>
                </div>
                <div class="sidebar-brand-text mx-3">Taam Bledi</div>
            </a>

            <hr class="sidebar-divider my-0">

            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-fw fa-chart-pie"></i>
                    <span>Statistiques</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Utilisateurs &amp; Badges</div>

            <li class="nav-item active">
                <a class="nav-link" href="listeUtilisateurs.php">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Utilisateurs</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="listeBadges.php">
                    <i class="fas fa-fw fa-award"></i>
                    <span>Badges</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="attribuerBadge.php">
                    <i class="fas fa-fw fa-medal"></i>
                    <span>Attribuer un badge</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="journalConnexions.php">
                    <i class="fas fa-fw fa-user-shield"></i>
                    <span>Journal des connexions</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Terrains &amp; Récoltes</div>

            <li class="nav-item">
                <a class="nav-link" href="listeTerrains.php">
                    <i class="fas fa-fw fa-map-marked-alt"></i>
                    <span>Terrains</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="listeRecoltes.php">
                    <i class="fas fa-fw fa-seedling"></i>
                    <span>Récoltes</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="carteTerrains.php">
                    <i class="fas fa-fw fa-globe-africa"></i>
                    <span>Carte des terrains</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="listeCultures.php">
                    <i class="fas fa-fw fa-tags"></i>
                    <span>Cultures et prix</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="foncierBio.php">
                    <i class="fas fa-fw fa-file-contract"></i>
                    <span>Foncier et bio</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Produits &amp; Témoignages</div>

            <li class="nav-item">
                <a class="nav-link" href="listeVarietes.php">
                    <i class="fas fa-fw fa-carrot"></i>
                    <span>Variétés</span></a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="listeTemoignages.php">
                    <i class="fas fa-fw fa-comments"></i>
                    <span>Témoignages</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="messagesContact.php">
                    <i class="fas fa-fw fa-envelope"></i>
                    <span>Messages de contact</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../index.php?action=admin_plantations">
                    <i class="fas fa-fw fa-leaf"></i>
                    <span>Plantations</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../index.php?action=admin_suivis">
                    <i class="fas fa-fw fa-clipboard-list"></i>
                    <span>Suivis</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Tunisie 2050</div>
            <li class="nav-item">
                <a class="nav-link" href="../../Tunisie2050/index.php?page=admin-dashboard">
                    <i class="fas fa-fw fa-globe-africa"></i>
                    <span>Tableau de bord 2050</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../Tunisie2050/index.php?page=admin-regions">
                    <i class="fas fa-fw fa-map"></i>
                    <span>Régions</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../Tunisie2050/index.php?page=admin-projections">
                    <i class="fas fa-fw fa-chart-line"></i>
                    <span>Projections climatiques</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../Tunisie2050/index.php?page=admin-feedback">
                    <i class="fas fa-fw fa-comment-dots"></i>
                    <span>Avis des visiteurs</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Ateliers</div>
            <li class="nav-item">
                <a class="nav-link" href="../../ta3m_bledi_back/Back_Office/index.php?page=admin">
                    <i class="fas fa-fw fa-chalkboard-teacher"></i>
                    <span>Tableau de bord ateliers</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../ta3m_bledi_back/Back_Office/index.php?page=admin-ateliers">
                    <i class="fas fa-fw fa-tools"></i>
                    <span>Gérer les ateliers</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../ta3m_bledi_back/Back_Office/index.php?page=admin-calendrier">
                    <i class="fas fa-fw fa-calendar-alt"></i>
                    <span>Calendrier</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../ta3m_bledi_back/Back_Office/index.php?page=admin-inscriptions">
                    <i class="fas fa-fw fa-user-check"></i>
                    <span>Inscriptions</span></a>
            </li>

            <hr class="sidebar-divider">

            <li class="nav-item">
                <a class="nav-link" href="../FrontOffice/index.html">
                    <i class="fas fa-fw fa-globe"></i>
                    <span>Voir le site</span></a>
            </li>

            <hr class="sidebar-divider d-none d-md-block">

            <!-- Sidebar Toggler (Sidebar) -->
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>

        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <!-- Topbar Search -->
                    <form
                        class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100 navbar-search">
                        <div class="input-group">
                            <input type="text" class="form-control bg-light border-0 small" placeholder="Search for..."
                                aria-label="Search" aria-describedby="basic-addon2">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="button">
                                    <i class="fas fa-search fa-sm"></i>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">

                        <!-- Nav Item - Search Dropdown (Visible Only XS) -->
                        <li class="nav-item dropdown no-arrow d-sm-none">
                            <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-search fa-fw"></i>
                            </a>
                            <!-- Dropdown - Messages -->
                            <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
                                aria-labelledby="searchDropdown">
                                <form class="form-inline mr-auto w-100 navbar-search">
                                    <div class="input-group">
                                        <input type="text" class="form-control bg-light border-0 small"
                                            placeholder="Search for..." aria-label="Search"
                                            aria-describedby="basic-addon2">
                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="button">
                                                <i class="fas fa-search fa-sm"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </li>

                        <!-- Nav Item - Alerts -->
                        <li class="nav-item dropdown no-arrow mx-1">
                            <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-bell fa-fw"></i>
                                <!-- Counter - Alerts -->
                                <span class="badge badge-danger badge-counter">3+</span>
                            </a>
                            <!-- Dropdown - Alerts -->
                            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="alertsDropdown">
                                <h6 class="dropdown-header">
                                    Alerts Center
                                </h6>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="mr-3">
                                        <div class="icon-circle bg-primary">
                                            <i class="fas fa-file-alt text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="small text-gray-500">December 12, 2019</div>
                                        <span class="font-weight-bold">A new monthly report is ready to download!</span>
                                    </div>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="mr-3">
                                        <div class="icon-circle bg-success">
                                            <i class="fas fa-donate text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="small text-gray-500">December 7, 2019</div>
                                        $290.29 has been deposited into your account!
                                    </div>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="mr-3">
                                        <div class="icon-circle bg-warning">
                                            <i class="fas fa-exclamation-triangle text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="small text-gray-500">December 2, 2019</div>
                                        Spending Alert: We've noticed unusually high spending for your account.
                                    </div>
                                </a>
                                <a class="dropdown-item text-center small text-gray-500" href="#">Show All Alerts</a>
                            </div>
                        </li>

                        <!-- Nav Item - Messages -->
                        <li class="nav-item dropdown no-arrow mx-1">
                            <a class="nav-link dropdown-toggle" href="#" id="messagesDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-envelope fa-fw"></i>
                                <!-- Counter - Messages -->
                                <span class="badge badge-danger badge-counter">7</span>
                            </a>
                            <!-- Dropdown - Messages -->
                            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="messagesDropdown">
                                <h6 class="dropdown-header">
                                    Message Center
                                </h6>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="dropdown-list-image mr-3">
                                        <img class="rounded-circle" src="img/undraw_profile_1.svg"
                                            alt="...">
                                        <div class="status-indicator bg-success"></div>
                                    </div>
                                    <div class="font-weight-bold">
                                        <div class="text-truncate">Hi there! I am wondering if you can help me with a
                                            problem I've been having.</div>
                                        <div class="small text-gray-500">Emily Fowler · 58m</div>
                                    </div>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="dropdown-list-image mr-3">
                                        <img class="rounded-circle" src="img/undraw_profile_2.svg"
                                            alt="...">
                                        <div class="status-indicator"></div>
                                    </div>
                                    <div>
                                        <div class="text-truncate">I have the photos that you ordered last month, how
                                            would you like them sent to you?</div>
                                        <div class="small text-gray-500">Jae Chun · 1d</div>
                                    </div>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="dropdown-list-image mr-3">
                                        <img class="rounded-circle" src="img/undraw_profile_3.svg"
                                            alt="...">
                                        <div class="status-indicator bg-warning"></div>
                                    </div>
                                    <div>
                                        <div class="text-truncate">Last month's report looks great, I am very happy with
                                            the progress so far, keep up the good work!</div>
                                        <div class="small text-gray-500">Morgan Alvarez · 2d</div>
                                    </div>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="#">
                                    <div class="dropdown-list-image mr-3">
                                        <img class="rounded-circle" src="https://source.unsplash.com/Mv9hjnEUHR4/60x60"
                                            alt="...">
                                        <div class="status-indicator bg-success"></div>
                                    </div>
                                    <div>
                                        <div class="text-truncate">Am I a good boy? The reason I ask is because someone
                                            told me that people say this to all dogs, even if they aren't good...</div>
                                        <div class="small text-gray-500">Chicken the Dog · 2w</div>
                                    </div>
                                </a>
                                <a class="dropdown-item text-center small text-gray-500" href="#">Read More Messages</a>
                            </div>
                        </li>

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= e(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?></span>
                                <img class="img-profile rounded-circle"
                                    src="img/undraw_profile.svg">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Profile
                                </a>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-cogs fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Settings
                                </a>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-list fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Activity Log
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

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

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Your Website 2020</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">Cliquez sur « Se déconnecter » pour fermer votre session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="../FrontOffice/deconnexion.php">Se déconnecter</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="js/sb-admin-2.min.js"></script>
    <!-- Langue FR/EN/AR, mode sombre et notifications : les mêmes que sur tout le site -->
    <script src="../FrontOffice/assets/js/outils-site.js"></script>

</body>

</html>