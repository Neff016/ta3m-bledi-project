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
    ['Inscriptions aux ateliers', $compter('SELECT COUNT(*) FROM registrations'), 'fa-calendar-check', 'warning', '../../Ateliers/Back_Office/index.php?page=admin-inscriptions'],
    ['Variétés au catalogue', $compter('SELECT COUNT(*) FROM varieties'), 'fa-seedling', 'success', 'listeVarietes.php'],
    ['Badges attribués', $compter('SELECT COUNT(*) FROM utilisateur_badge'), 'fa-award', 'primary', 'attribuerBadge.php'],
    ["Annonces d'échange actives", $compter("SELECT COUNT(*) FROM racines_de_demain.annonce WHERE statut = 'active'"), 'fa-exchange-alt', 'info', '../../EchangesRecoltes/index.php?page=admin-annonces'],
];
$aTraiter = [
    ['Témoignages en attente de validation', $compter("SELECT COUNT(*) FROM testimonials WHERE status <> 'Validé'"), 'listeTemoignages.php', 'fa-comments'],
    ["Annonces d'échange signalées", $compter("SELECT COUNT(*) FROM racines_de_demain.annonce WHERE statut = 'signalée'"), '../../EchangesRecoltes/index.php?page=admin-signalements', 'fa-flag'],
    ["Propositions d'échange en attente", $compter("SELECT COUNT(*) FROM racines_de_demain.proposition WHERE statut = 'en attente'"), '../../EchangesRecoltes/index.php?page=admin-propositions', 'fa-handshake'],
    ['Messages de contact non traités', $compter('SELECT COUNT(*) FROM message_contact WHERE traite = 0'), 'messagesContact.php', 'fa-envelope'],
    ['Comptes verrouillés (mots de passe faux)', $compter('SELECT COUNT(*) FROM utilisateur WHERE verrouilleJusqua > NOW()'), 'journalConnexions.php', 'fa-lock'],
    ['Connexions échouées (24 h)', $compter('SELECT COUNT(*) FROM journal_connexion WHERE reussie = 0 AND dateConnexion >= DATE_SUB(NOW(), INTERVAL 1 DAY)'), 'journalConnexions.php', 'fa-shield-alt'],
];
?>
<?php
// Haut et bas de page communs à tout le Back Office (un seul menu, une seule barre du haut)
$titrePage = 'Statistiques';
$boActif   = 'dashboard.php';
require __DIR__ . '/partials/boHaut.php';
?>

                    <h1 class="h3 mb-4 text-gray-800">Vue d'ensemble de la plateforme</h1>

                    <div class="row">
                        <?php foreach ($vue as [$libelle, $nombre, $icone, $couleur, $lien]): ?>
                            <div class="col-xl-3 col-md-4 col-6 mb-4">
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
                                    <h6 class="m-0 font-weight-bold text-primary">Terrains par ville</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table mb-0">
                                        <thead><tr><th>Ville</th><th>Nb terrains</th><th>Superficie (ha)</th></tr></thead>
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
<?php require __DIR__ . '/partials/boBas.php'; ?>
