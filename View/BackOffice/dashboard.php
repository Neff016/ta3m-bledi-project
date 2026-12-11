<?php
/* =====================================================================
 *  PARTIE 1 : à coller TOUT EN HAUT de BackOffice/dashboard.php
 *             (ligne 1, AVANT <!DOCTYPE html>)
 * ===================================================================== */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/TerrainController.php';
require_once __DIR__ . '/../../Controller/RecolteController.php';

requireAdmin();

$terrainC = new TerrainController();
$recolteC = new RecolteController();

$nbTerrains      = $terrainC->countTerrains();
$nbRecoltes      = $recolteC->countRecoltes();
$superficieTotal = $terrainC->sumSuperficie();
$nbAgriculteurs  = $terrainC->countAgriculteurs();
$parWilaya       = $terrainC->terrainsParWilaya();
$dernieres       = $recolteC->dernieresRecoltes(5);

// ---------- Vue d'ensemble de toute la plateforme (tous les modules) ----------
require_once __DIR__ . '/../../Config/config.php';
$pdoVue = config::getConnexion();
$compter = function (string $sql) use ($pdoVue): int {
    try { return (int) $pdoVue->query($sql)->fetchColumn(); } catch (PDOException $e) { return 0; }
};
$vue = [
    ['Utilisateurs', $compter("SELECT COUNT(*) FROM utilisateur WHERE statut IS NULL OR statut <> 'SUPPRIME'"), 'fa-users', 'primary', 'listeUtilisateurs.php'],
    ['Nouveaux (7 jours)', $compter("SELECT COUNT(*) FROM utilisateur WHERE dateInscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)"), 'fa-user-plus', 'success', 'listeUtilisateurs.php'],
    ['Plantations', $compter('SELECT COUNT(*) FROM plantations'), 'fa-leaf', 'info', '../../index.php?action=admin_plantations'],
    ['Inscriptions aux ateliers', $compter('SELECT COUNT(*) FROM registrations'), 'fa-calendar-check', 'warning', '../../ta3m_bledi_back/Back_Office/index.php?page=admin-inscriptions'],
    ['Variétés au catalogue', $compter('SELECT COUNT(*) FROM varieties'), 'fa-seedling', 'success', 'listeVarietes.php'],
    ['Badges attribués', $compter('SELECT COUNT(*) FROM utilisateur_badge'), 'fa-award', 'primary', 'attribuerBadge.php'],
];
$aTraiter = [
    ['Témoignages en attente de validation', $compter("SELECT COUNT(*) FROM testimonials WHERE status <> 'Validé'"), 'listeTemoignages.php', 'fa-comments'],
    ['Messages de contact non traités', $compter('SELECT COUNT(*) FROM message_contact WHERE traite = 0'), 'messagesContact.php', 'fa-envelope'],
    ['Comptes verrouillés (mots de passe faux)', $compter('SELECT COUNT(*) FROM utilisateur WHERE verrouilleJusqua > NOW()'), 'journalConnexions.php', 'fa-lock'],
    ['Connexions échouées (24 h)', $compter('SELECT COUNT(*) FROM journal_connexion WHERE reussie = 0 AND dateConnexion >= DATE_SUB(NOW(), INTERVAL 1 DAY)'), 'journalConnexions.php', 'fa-shield-alt'],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Taam Bledi - Statistiques</title>

    <!-- Custom fonts for this template-->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">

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

            <li class="nav-item active">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-fw fa-chart-pie"></i>
                    <span>Statistiques</span></a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Utilisateurs &amp; Badges</div>

            <li class="nav-item">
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
                <a class="nav-link" href="../../index.php?action=admin_plantations">
                    <i class="fas fa-fw fa-seedling"></i>
                    <span>Plantations</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../../index.php?action=admin_suivis">
                    <i class="fas fa-fw fa-chart-line"></i>
                    <span>Suivis</span></a>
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

                <!-- /.container-fluid -->
                <div class="container-fluid">

                    <h1 class="h3 mb-4 text-gray-800">Vue d'ensemble de la plateforme</h1>

                    <div class="row">
                        <?php foreach ($vue as [$libelle, $nombre, $icone, $couleur, $lien]): ?>
                            <div class="col-xl-2 col-md-4 col-6 mb-4">
                                <a href="<?= e($lien) ?>" class="card border-left-<?= $couleur ?> shadow h-100 py-2 text-decoration-none">
                                    <div class="card-body">
                                        <div class="text-xs font-weight-bold text-<?= $couleur ?> text-uppercase mb-1"><?= e($libelle) ?></div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $nombre ?></div>
                                            <i class="fas <?= $icone ?> fa-lg text-gray-300"></i>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-tasks"></i> À traiter</h6></div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($aTraiter as [$libelle, $nombre, $lien, $icone]): ?>
                                <a href="<?= e($lien) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <span><i class="fas <?= $icone ?> fa-fw text-gray-400 mr-2"></i><?= e($libelle) ?></span>
                                    <span class="badge badge-pill <?= $nombre > 0 ? 'badge-danger' : 'badge-light' ?>"><?= $nombre ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <h1 class="h3 mb-4 text-gray-800">Statistiques Terrains &amp; Récoltes</h1>

                    <div class="row">

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Terrains</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= e($nbTerrains) ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-map-marked-alt fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Récoltes</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= e($nbRecoltes) ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-seedling fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Superficie totale</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= e(number_format($superficieTotal, 2, ',', ' ')) ?> ha</div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-ruler-combined fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Agriculteurs actifs</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= e($nbAgriculteurs) ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-users fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="row">

                        <div class="col-lg-6 mb-4">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Terrains par wilaya</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table mb-0">
                                        <thead><tr><th>Wilaya</th><th>Nb terrains</th><th>Superficie (ha)</th></tr></thead>
                                        <tbody>
                                            <?php if (empty($parWilaya)): ?>
                                                <tr><td colspan="3" class="text-center">Aucune donnée.</td></tr>
                                            <?php endif; ?>
                                            <?php foreach ($parWilaya as $w): ?>
                                                <tr>
                                                    <td><?= e($w['localisation']) ?></td>
                                                    <td><?= e($w['nb']) ?></td>
                                                    <td><?= e($w['superficie']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Dernières récoltes</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table mb-0">
                                        <thead><tr><th>Culture</th><th>Terrain</th><th>Date</th></tr></thead>
                                        <tbody>
                                            <?php if (empty($dernieres)): ?>
                                                <tr><td colspan="3" class="text-center">Aucune récolte.</td></tr>
                                            <?php endif; ?>
                                            <?php foreach ($dernieres as $r): ?>
                                                <tr>
                                                    <td><?= e($r['culture']) ?></td>
                                                    <td><?= e($r['terrainNom']) ?></td>
                                                    <td><?= e(date('d/m/Y', strtotime($r['dateRecolte']))) ?></td>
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