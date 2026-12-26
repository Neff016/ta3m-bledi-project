<?php
/*
 * Notifications de l'utilisateur connecté (cloche en haut de toutes les pages du site, Front et Back Office), en JSON.
 * Elles viennent directement de la base : rien à ajouter dans les modules, une nouvelle ligne = une notification.
 *
 * Pour tout le monde :
 *   - badge      : badge obtenu ces 30 derniers jours
 *   - recolte    : récolte prévue dans les 14 prochains jours
 *   - contrat    : contrat foncier qui se termine dans moins de 30 jours
 *   - communaute : terrain partagé par un autre agriculteur ces 7 derniers jours
 *   - securite   : tentatives de connexion échouées sur le compte ces 7 derniers jours
 *   - e_proposition, e_acceptee, e_refusee, e_message, e_signalee : notifications non lues du module Échanges de récoltes
 * Pour l'ADMIN en plus (tout ce que les autres utilisateurs ajoutent, 14 derniers jours) :
 *   - a_inscription, a_terrain, a_recolte, a_plantation, a_suivi, a_atelier, a_temoignage, a_contact, a_avis (Tunisie 2050),
 *     a_annonce et a_signalement (Échanges de récoltes)
 *
 * « Lue » : enregistré dans la table notification_lue (SQL/ta3m_bledi_notifications.sql), donc sur tous les appareils.
 * POST cles[]=…&csrf_token=… : marque des notifications comme lues.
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

// POST : marquer comme lues (jeton CSRF du site)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals(jetonCsrf(), (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        exit;
    }
    try {
        $req = $pdo->prepare('INSERT IGNORE INTO notification_lue (idUtilisateur, cle) VALUES (?, ?)');
        foreach (array_slice((array) ($_POST['cles'] ?? []), 0, 200) as $cle) {
            $req->execute([$id, mb_substr((string) $cle, 0, 100)]);
        }
        echo json_encode(['ok' => true]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'table' => false]);
    }
    exit;
}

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


// Échanges de récoltes (base « racines_de_demain » du module EchangesRecoltes) : notifications non lues du membre
$echangesTypes = ['nouvelle_proposition' => 'e_proposition', 'proposition_acceptee' => 'e_acceptee',
                  'proposition_refusee' => 'e_refusee', 'nouveau_message' => 'e_message', 'annonce_signalee' => 'e_signalee'];
$monEmail = $lire('SELECT email FROM utilisateur WHERE id = ?', [$id])[0]['email'] ?? '';
if ($monEmail !== '') {
    foreach ($lire("SELECT n.idNotification, n.type, n.dateNotification, a.titre
                    FROM racines_de_demain.notification n
                    JOIN racines_de_demain.utilisateur ru ON ru.idUtilisateur = n.idUtilisateur
                    JOIN racines_de_demain.annonce a ON a.idAnnonce = n.idAnnonce
                    WHERE ru.email = ? AND n.lue = 0 AND n.type <> 'nouvelle_annonce'
                    ORDER BY n.dateNotification DESC LIMIT 5", [$monEmail]) as $l) {
        if (isset($echangesTypes[$l['type']])) {
            $liste[] = ['id' => 'echange-' . $l['idNotification'], 'type' => $echangesTypes[$l['type']], 'quand' => $l['dateNotification'],
                        'v' => ['titre' => $l['titre']], 'lien' => '../../EchangesRecoltes/index.php?page=notifications'];
        }
    }
}


// ---------- ADMIN : ce que les autres utilisateurs ajoutent ----------
if (strtoupper((string) ($_SESSION['role'] ?? '')) === 'ADMIN') {
    $depuis = date('Y-m-d H:i:s', strtotime('-14 days'));
    $nomAuteur = "TRIM(CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')))";
    $ajouter = function (string $type, string $cle, ?string $quand, array $v, string $lien) use (&$liste) {
        $liste[] = ['id' => $cle, 'type' => $type, 'quand' => (string) $quand, 'v' => $v, 'lien' => $lien];
    };

    foreach ($lire("SELECT id, prenom, nom, email, dateInscription FROM utilisateur
                    WHERE dateInscription >= ? AND id <> ? ORDER BY dateInscription DESC LIMIT 10", [$depuis, $id]) as $l) {
        $ajouter('a_inscription', 'a-ins-' . $l['id'], $l['dateInscription'],
                 ['nom' => trim($l['prenom'] . ' ' . $l['nom']), 'email' => $l['email']], '../BackOffice/listeUtilisateurs.php');
    }
    foreach ($lire("SELECT t.id, t.nom, t.localisation, t.dateCreation, $nomAuteur AS auteur FROM terrain t
                    LEFT JOIN utilisateur u ON u.id = t.idUtilisateur
                    WHERE t.dateCreation >= ? AND t.idUtilisateur <> ? ORDER BY t.dateCreation DESC LIMIT 10", [$depuis, $id]) as $l) {
        $ajouter('a_terrain', 'a-ter-' . $l['id'], $l['dateCreation'],
                 ['auteur' => $l['auteur'], 'nom' => $l['nom'], 'wilaya' => $l['localisation']], '../BackOffice/listeTerrains.php');
    }
    foreach ($lire("SELECT r.id, r.culture, r.quantite, r.unite, r.dateAjout, $nomAuteur AS auteur FROM recolte r
                    JOIN terrain t ON t.id = r.idTerrain LEFT JOIN utilisateur u ON u.id = t.idUtilisateur
                    WHERE r.dateAjout >= ? AND t.idUtilisateur <> ? ORDER BY r.dateAjout DESC LIMIT 10", [$depuis, $id]) as $l) {
        $ajouter('a_recolte', 'a-rec-' . $l['id'], $l['dateAjout'],
                 ['auteur' => $l['auteur'], 'culture' => $l['culture'], 'quantite' => rtrim(rtrim((string) $l['quantite'], '0'), '.') . ' ' . $l['unite']],
                 '../BackOffice/listeRecoltes.php');
    }
    foreach ($lire("SELECT p.id, p.name, p.variety, p.created_at, $nomAuteur AS auteur FROM plantations p
                    LEFT JOIN utilisateur u ON u.id = p.user_id
                    WHERE p.created_at >= ? AND (p.user_id IS NULL OR p.user_id <> ?) ORDER BY p.created_at DESC LIMIT 10", [$depuis, $id]) as $l) {
        $ajouter('a_plantation', 'a-pla-' . $l['id'], $l['created_at'],
                 ['auteur' => $l['auteur'], 'nom' => $l['name'], 'culture' => $l['variety']], '../../index.php?action=admin_plantations');
    }
    foreach ($lire("SELECT s.id, s.stage, s.created_at, p.name, $nomAuteur AS auteur FROM suivis s
                    JOIN plantations p ON p.id = s.plantation_id LEFT JOIN utilisateur u ON u.id = s.user_id
                    WHERE s.created_at >= ? AND (s.user_id IS NULL OR s.user_id <> ?) ORDER BY s.created_at DESC LIMIT 10", [$depuis, $id]) as $l) {
        $ajouter('a_suivi', 'a-sui-' . $l['id'], $l['created_at'],
                 ['auteur' => $l['auteur'], 'nom' => $l['name'], 'stade' => $l['stage']], '../../index.php?action=admin_suivis');
    }
    foreach ($lire("SELECT r.id, r.created_at, w.title, us.name AS auteur FROM registrations r
                    JOIN workshops w ON w.id = r.workshop_id JOIN users us ON us.id = r.user_id
                    WHERE r.created_at >= ? ORDER BY r.created_at DESC LIMIT 10", [$depuis]) as $l) {
        $ajouter('a_atelier', 'a-ate-' . $l['id'], $l['created_at'],
                 ['auteur' => $l['auteur'], 'nom' => $l['title']], '../../ta3m_bledi_back/Back_Office/index.php?page=admin-inscriptions');
    }
    foreach ($lire("SELECT id, author, variety_name, status, created_at FROM testimonials
                    WHERE created_at >= ? ORDER BY created_at DESC LIMIT 10", [$depuis]) as $l) {
        $ajouter('a_temoignage', 'a-tem-' . $l['id'], $l['created_at'],
                 ['auteur' => $l['author'], 'nom' => $l['variety_name']], '../BackOffice/listeTemoignages.php');
    }
    foreach ($lire("SELECT id, nom, sujet, dateEnvoi FROM message_contact
                    WHERE dateEnvoi >= ? AND traite = 0 ORDER BY dateEnvoi DESC LIMIT 10", [$depuis]) as $l) {
        $ajouter('a_contact', 'a-con-' . $l['id'], $l['dateEnvoi'], ['auteur' => $l['nom'], 'nom' => $l['sujet']], '../BackOffice/messagesContact.php');
    }
    // Échanges de récoltes : nouvelles annonces et annonces signalées
    foreach ($lire("SELECT a.idAnnonce, a.titre, a.statut, a.datePublication,
                           TRIM(CONCAT(ru.prenom, ' ', ru.nom)) AS auteur
                    FROM racines_de_demain.annonce a
                    JOIN racines_de_demain.utilisateur ru ON ru.idUtilisateur = a.idUtilisateur
                    WHERE a.datePublication >= ? AND ru.email <> ? ORDER BY a.datePublication DESC LIMIT 10", [$depuis, $monEmail]) as $l) {
        $ajouter('a_annonce', 'a-ann-' . $l['idAnnonce'], $l['datePublication'], ['auteur' => $l['auteur'], 'titre' => $l['titre']],
                 '../../EchangesRecoltes/index.php?page=admin-annonce&id=' . $l['idAnnonce']);
    }
    foreach ($lire("SELECT idAnnonce, titre, datePublication FROM racines_de_demain.annonce
                    WHERE statut = 'signalée' ORDER BY datePublication DESC LIMIT 10", []) as $l) {
        $ajouter('a_signalement', 'a-sig-' . $l['idAnnonce'], $l['datePublication'], ['titre' => $l['titre']],
                 '../../EchangesRecoltes/index.php?page=admin-signalements');
    }
    // Avis envoyés depuis Tunisie 2050 (fichier JSON du module)
    $fichierAvis = __DIR__ . '/../../Tunisie2050/storage/feedback.json';
    if (is_file($fichierAvis)) {
        foreach (array_slice(array_reverse(json_decode((string) file_get_contents($fichierAvis), true) ?: []), 0, 10) as $l) {
            if (!empty($l['date']) && $l['date'] >= $depuis) {
                $ajouter('a_avis', 'a-avi-' . ($l['idFeedback'] ?? md5($l['date'])), $l['date'],
                         ['message' => mb_substr((string) ($l['message'] ?? ''), 0, 70)], '../../Tunisie2050/index.php?page=admin-feedback');
            }
        }
    }
}

// ---------- Notifications déjà lues (table notification_lue) ----------
$lues = [];
$tableLue = true;
try {
    $req = $pdo->prepare('SELECT cle FROM notification_lue WHERE idUtilisateur = ?');
    $req->execute([$id]);
    $lues = $req->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $tableLue = false;                          // script SQL pas encore importé : « lue » gardé dans le navigateur
}
foreach ($liste as &$n) {
    $n['lu'] = in_array($n['id'], $lues, true);
}
unset($n);

usort($liste, fn($a, $b) => strcmp((string) $b['quand'], (string) $a['quand']));
echo json_encode(['connecte' => true, 'admin' => strtoupper((string) ($_SESSION['role'] ?? '')) === 'ADMIN',
                  'lueEnBase' => $tableLue, 'csrf' => jetonCsrf(), 'notifications' => array_slice($liste, 0, 40)], JSON_UNESCAPED_UNICODE);
