<?php
/*
 * Notifications de l'utilisateur connecté (cloche en haut de toutes les pages du site), en JSON.
 * Chaque notification : id unique (pour « déjà lue »), type, valeurs, lien.
 * Le texte est écrit dans la langue choisie par assets/js/outils-site.js.
 *   - badge      : badge obtenu ces 30 derniers jours
 *   - recolte    : récolte prévue dans les 14 prochains jours
 *   - contrat    : contrat foncier qui se termine dans moins de 30 jours
 *   - communaute : terrain partagé par un autre agriculteur ces 7 derniers jours
 *   - securite   : tentatives de connexion échouées sur le compte ces 7 derniers jours
 */
require_once __DIR__ . '/../../Controller/AuthGuard.php';
require_once __DIR__ . '/../../Controller/UtilisateurController.php';
require_once __DIR__ . '/../../Config/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$connecte = false;
if (!empty($_SESSION['user_id'])) {
    $etat = (new UtilisateurController())->validerSession((int) $_SESSION['user_id'], (string) ($_SESSION['session_token'] ?? ''));
    $connecte = $etat['ok'] && time() - (int) ($_SESSION['derniere_activite'] ?? 0) <= DUREE_INACTIVITE;
}
if (!$connecte) {
    echo json_encode(['connecte' => false, 'notifications' => []]);
    exit;
}

$id    = (int) $_SESSION['user_id'];
$pdo   = config::getConnexion();
$liste = [];

// Exécute une requête ; si une table n'existe pas encore (script SQL non importé), on l'ignore
$lire = function (string $sql, array $valeurs) use ($pdo): array {
    try {
        $req = $pdo->prepare($sql);
        $req->execute($valeurs);
        return $req->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
};
$jour = fn(?string $d) => $d ? date('d/m/Y', strtotime($d)) : '';

foreach ($lire('SELECT ub.id, b.nom, ub.dateAttribution FROM utilisateur_badge ub JOIN badge b ON b.id = ub.idBadge
                WHERE ub.idUtilisateur = ? AND ub.dateAttribution >= ? ORDER BY ub.dateAttribution DESC LIMIT 5',
               [$id, date('Y-m-d H:i:s', strtotime('-30 days'))]) as $l) {
    $liste[] = ['id' => 'badge-' . $l['id'], 'type' => 'badge', 'quand' => $l['dateAttribution'],
                'v' => ['nom' => $l['nom'], 'date' => $jour($l['dateAttribution'])], 'lien' => 'mesBadges.php'];
}

foreach ($lire('SELECT r.id, r.culture, r.dateRecolte, t.nom AS terrain FROM recolte r JOIN terrain t ON t.id = r.idTerrain
                WHERE t.idUtilisateur = ? AND r.dateRecolte BETWEEN ? AND ? ORDER BY r.dateRecolte LIMIT 5',
               [$id, date('Y-m-d'), date('Y-m-d', strtotime('+14 days'))]) as $l) {
    $liste[] = ['id' => 'recolte-' . $l['id'], 'type' => 'recolte', 'quand' => $l['dateRecolte'],
                'v' => ['culture' => $l['culture'], 'terrain' => $l['terrain'], 'date' => $jour($l['dateRecolte'])], 'lien' => 'mesRecoltes.php'];
}

foreach ($lire('SELECT c.id, c.dateFin, t.nom AS terrain FROM contrat_foncier c JOIN terrain t ON t.id = c.idTerrain
                WHERE t.idUtilisateur = ? AND c.dateFin BETWEEN ? AND ? ORDER BY c.dateFin LIMIT 5',
               [$id, date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))]) as $l) {
    $jours = (int) round((strtotime($l['dateFin']) - strtotime(date('Y-m-d'))) / 86400);
    $liste[] = ['id' => 'contrat-' . $l['id'] . '-' . $l['dateFin'], 'type' => 'contrat', 'quand' => date('Y-m-d'),
                'v' => ['terrain' => $l['terrain'], 'jours' => $jours, 'date' => $jour($l['dateFin'])], 'lien' => 'mesTerrains.php'];
}

foreach ($lire('SELECT id, nom, localisation, dateCreation FROM terrain
                WHERE idUtilisateur <> ? AND partage = 1 AND dateCreation >= ? ORDER BY dateCreation DESC LIMIT 5',
               [$id, date('Y-m-d H:i:s', strtotime('-7 days'))]) as $l) {
    $liste[] = ['id' => 'terrain-' . $l['id'], 'type' => 'communaute', 'quand' => $l['dateCreation'],
                'v' => ['nom' => $l['nom'], 'wilaya' => $l['localisation'], 'date' => $jour($l['dateCreation'])], 'lien' => 'terrainsCommunaute.php'];
}

$echecs = $lire('SELECT COUNT(*) AS n, MAX(id) AS dernier, MAX(dateConnexion) AS quand FROM journal_connexion
                 WHERE idUtilisateur = ? AND reussie = 0 AND dateConnexion >= ?',
                [$id, date('Y-m-d H:i:s', strtotime('-7 days'))]);
if ($echecs && (int) $echecs[0]['n'] > 0) {
    $liste[] = ['id' => 'securite-' . $echecs[0]['dernier'], 'type' => 'securite', 'quand' => $echecs[0]['quand'],
                'v' => ['n' => (int) $echecs[0]['n']], 'lien' => 'securite.php'];
}

usort($liste, fn($a, $b) => strcmp((string) $b['quand'], (string) $a['quand']));
echo json_encode(['connecte' => true, 'notifications' => $liste], JSON_UNESCAPED_UNICODE);
