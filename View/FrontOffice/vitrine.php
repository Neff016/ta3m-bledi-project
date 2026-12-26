<?php
/*
 * Données publiques de la page d'accueil (JSON) — aucune donnée personnelle :
 *  - chiffres de la plateforme (agriculteurs, terrains, hectares, récoltes, plantations, ateliers, variétés)
 *  - activité par wilaya (nombre de terrains et hectares) pour la carte de la communauté
 *  - saison actuelle et cultures conseillées (table culture)
 *  - prochains ateliers
 *  - 3 dernières annonces d'échange (module EchangesRecoltes)
 *  - 3 derniers témoignages validés par l'administrateur
 * Utilisé par assets/js/vitrine.js. Mis en cache 5 minutes dans le navigateur.
 */
require_once __DIR__ . '/../../Config/config.php';
require_once __DIR__ . '/../../Controller/TerrainController.php';
require_once __DIR__ . '/../../Controller/CultureController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

$pdo = config::getConnexion();
// Une requête qui échoue (table pas encore importée) donne 0 au lieu de casser la page
$valeur = function (string $sql) use ($pdo) {
    try { return $pdo->query($sql)->fetchColumn() ?: 0; } catch (PDOException $e) { return 0; }
};
$lignes = function (string $sql, array $p = []) use ($pdo): array {
    try { $r = $pdo->prepare($sql); $r->execute($p); return $r->fetchAll(PDO::FETCH_ASSOC); } catch (PDOException $e) { return []; }
};

$chiffres = [
    'agriculteurs' => (int) $valeur("SELECT COUNT(*) FROM utilisateur WHERE role = 'AGRICULTEUR' AND (statut IS NULL OR statut <> 'SUPPRIME')"),
    'terrains'     => (int) $valeur('SELECT COUNT(*) FROM terrain'),
    'hectares'     => round((float) $valeur('SELECT COALESCE(SUM(superficie), 0) FROM terrain'), 1),
    'recoltes'     => (int) $valeur('SELECT COUNT(*) FROM recolte'),
    // Tout ramené en tonnes : kg, quintal (100 kg), tonne
    'tonnes'       => round((float) $valeur("SELECT COALESCE(SUM(CASE unite WHEN 'tonne' THEN quantite WHEN 'quintal' THEN quantite / 10 ELSE quantite / 1000 END), 0) FROM recolte"), 1),
    'plantations'  => (int) $valeur('SELECT COUNT(*) FROM plantations'),
    'ateliers'     => (int) $valeur("SELECT COUNT(*) FROM workshops WHERE status = 'active'"),
    'varietes'     => (int) $valeur('SELECT COUNT(*) FROM varieties'),
];

$wilayas = [];
foreach ($lignes('SELECT localisation, COUNT(*) AS terrains, COALESCE(SUM(superficie), 0) AS hectares FROM terrain GROUP BY localisation') as $l) {
    $centre = TerrainController::CENTRES[$l['localisation']] ?? null;
    if ($centre) {
        $wilayas[] = ['nom' => $l['localisation'], 'lat' => $centre[0], 'lng' => $centre[1],
                      'terrains' => (int) $l['terrains'], 'hectares' => round((float) $l['hectares'], 1)];
    }
}
$chiffres['wilayas'] = count($wilayas);

$saison = CultureController::saisonActuelle();
$cultures = $lignes('SELECT nom, categorie, besoinEau, dureeJours, conseil FROM culture WHERE saisons LIKE ? ORDER BY nom LIMIT 8', ['%' . $saison . '%']);

$ateliers = $lignes("SELECT title, category, workshop_date, location, icon FROM workshops
                     WHERE status = 'active' AND workshop_date >= ? ORDER BY workshop_date LIMIT 3", [date('Y-m-d')]);

// Derniers témoignages validés par l'admin (preuve sociale : vrais avis, jamais inventés)
$temoignages = $lignes("SELECT author, region, variety_name, rating, text FROM testimonials
                        WHERE status = 'Validé' ORDER BY created_at DESC LIMIT 3");

// Dernières annonces du module Échanges de récoltes (base racines_de_demain ; ignoré si elle n'est pas importée)
$echanges = $lignes("SELECT idAnnonce, titre, categorie, quantite, unite, localisation, echangeSouhaite
                     FROM racines_de_demain.annonce WHERE statut = 'active' ORDER BY datePublication DESC LIMIT 3");

echo json_encode([
    'echanges' => $echanges,
    'temoignages' => $temoignages,
    'chiffres' => $chiffres,
    'wilayas'  => $wilayas,
    'saison'   => $saison,
    'cultures' => $cultures,
    'ateliers' => $ateliers,
], JSON_UNESCAPED_UNICODE);
