<?php
declare(strict_types=1);

if (getenv('PLANTATION_DEMO_TEST') !== '1') {
    throw new RuntimeException('Set PLANTATION_DEMO_TEST=1 to run tests against ta3m_bledi_demo.');
}

define('APP_ENTRY', true);
define('PLANTATION_DEMO_MODE', true);

require_once __DIR__ . '/../Model/PlantationModel.php';
require_once __DIR__ . '/../Model/SuiviModel.php';
require_once __DIR__ . '/../Controller/PlantationController.php';
require_once __DIR__ . '/../Controller/SuiviController.php';

function assertCase(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

function renderView(string $path, array $data): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require $path;
    return (string) ob_get_clean();
}

$pdo = PlantationDemoDatabase::getConnexion();
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'ta3m_bledi_demo') {
    throw new RuntimeException('Tests are restricted to ta3m_bledi_demo.');
}

assertCase(
    str_contains((string) file_get_contents(__DIR__ . '/../SQL/plantation_cultures_demo.sql'), 'ta3m_bledi_demo.varietes') &&
    !preg_match('/\bta3m_bledi\s*\./i', (string) file_get_contents(__DIR__ . '/../SQL/plantation_cultures_demo.sql')),
    'Culture SQL targets only the demo database'
);

$userId = PlantationDemoDatabase::USER_ID;
$plantationData = [
    'nom' => 'TEST_PLANTATION_' . bin2hex(random_bytes(4)),
    'adresse' => 'Parcelle locale de test',
    'latitude' => '36.8000000',
    'longitude' => '10.1800000',
    'surface' => '12.50',
    'typeSupport' => 'jardin',
    'dateCreation' => date('Y-m-d'),
    'idVariete' => '__autre__',
    'cultureAutre' => 'Culture de test',
];
$suiviData = [
    'idPlantation' => '',
    'dateSuivi' => date('Y-m-d'),
    'photo' => '',
    'etat' => 'Bon',
    'arrosage' => 'Matin',
    'observation' => 'Observation de test',
    'diagnosticIA' => '',
];

$pdo->beginTransaction();
try {
    $plantations = new PlantationModel();
    $suivis = new SuiviModel();
    $baselineStats = $plantations->trackingSummaryForUser($userId);
    $baselineStats['suivis'] = $suivis->countForUser($userId);
    $cultureNames = array_column($plantations->varieties(), 'nom');
    $expectedCultures = ['Tomate', 'Pomme de terre', 'Olivier', 'Fraise', 'Piment', 'Blé', 'Orge', 'Laitue', 'Oignon', 'Agrumes'];
    foreach ($expectedCultures as $cultureName) {
        assertCase(in_array($cultureName, $cultureNames, true), 'Culture choice exists: ' . $cultureName);
    }

    assertCase($plantations->create($plantationData, $userId), 'Front plantation CREATE');
    $plantationId = (int) $pdo->lastInsertId();
    $statsAfterPlantationCreate = $plantations->trackingSummaryForUser($userId);
    assertCase(
        (int) $statsAfterPlantationCreate['plantations'] === (int) $baselineStats['plantations'] + 1,
        'Plantation SQL total increases after creation'
    );
    $customPlantation = $plantations->findForUser($plantationId, $userId);
    assertCase((bool) $customPlantation, 'Front plantation READ');
    assertCase(
        $customPlantation['idVariete'] === null && $customPlantation['varieteNom'] === 'Culture de test',
        'Other culture is stored as text without creating a variety relation'
    );
    $emptyDetail = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_detail.php', [
        'plantation' => $customPlantation,
        'suivis' => [],
        'chronologicalSuivis' => [],
        'suiviStats' => ['totalSuivis' => 0, 'dernierSuivi' => null, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0],
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(
        str_contains($emptyDetail, 'Aucun suivi enregistré') &&
        str_contains($emptyDetail, 'Modifier') &&
        str_contains($emptyDetail, 'Ajouter un suivi'),
        'Plantation detail handles empty history and provides actions'
    );
    $frontPlantationList = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantations.php', [
        'plantations' => [$customPlantation],
        'summary' => ['plantations' => 1, 'suivis' => 0, 'culturesCatalogue' => count($cultureNames)],
        'csrfToken' => 'test',
        'flash' => null,
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(
        str_contains($frontPlantationList, 'Voir les détails') &&
        str_contains($frontPlantationList, 'Voir les suivis') &&
        str_contains($frontPlantationList, 'action=plantation_show&amp;id=' . $plantationId) &&
        str_contains($frontPlantationList, 'plantation_update') &&
        str_contains($frontPlantationList, 'plantation_delete'),
        'Front culture link opens its tracking detail and CRUD actions remain available'
    );
    assertCase(!$plantations->findForUser($plantationId, $userId + 100000), 'Front plantation owner isolation');

    $plantationData['nom'] .= '_MODIFIEE';
    assertCase($plantations->updateById($plantationId, $plantationData, $userId), 'Front plantation UPDATE');
    assertCase(
        $plantations->findForUser($plantationId, $userId)['nom'] === $plantationData['nom'],
        'Front plantation UPDATE readback'
    );
    $unauthorizedUpdate = array_merge($plantationData, ['nom' => 'Interdit']);
    $plantations->updateById($plantationId, $unauthorizedUpdate, $userId + 100000);
    assertCase(
        $plantations->findForUser($plantationId, $userId)['nom'] === $plantationData['nom'],
        'Other demo owner cannot UPDATE plantation'
    );
    $plantations->deleteById($plantationId, $userId + 100000);
    assertCase((bool) $plantations->findForUser($plantationId, $userId), 'Other demo owner cannot DELETE plantation');

    assertCase($suivis->create($suiviData, $plantationId, $userId), 'Front suivi CREATE');
    $suiviId = (int) $pdo->lastInsertId();
    $statsAfterSuiviCreate = $plantations->trackingSummaryForUser($userId);
    assertCase(
        (int) $statsAfterSuiviCreate['bon'] === (int) $baselineStats['bon'] + 1 &&
        $suivis->countForUser($userId) === (int) $baselineStats['suivis'] + 1,
        'Follow-up SQL totals and current state update after creation'
    );
    $joinedSuivi = $suivis->findForUser($suiviId, $userId);
    assertCase(
        $joinedSuivi !== null && $joinedSuivi['plantationNom'] === $plantationData['nom'],
        'Front suivi READ includes plantation JOIN'
    );
    assertCase(!$suivis->findForUser($suiviId, $userId + 100000), 'Front suivi owner isolation');

    $suiviData['etat'] = 'Moyen';
    assertCase($suivis->updateById($suiviId, $suiviData, $plantationId, $userId), 'Front suivi UPDATE');
    assertCase(
        $suivis->findForUser($suiviId, $userId)['etat'] === 'Moyen',
        'Front suivi UPDATE readback'
    );
    $statsAfterMedium = $plantations->trackingSummaryForUser($userId);
    assertCase(
        (int) $statsAfterMedium['bon'] === (int) $baselineStats['bon'] &&
        (int) $statsAfterMedium['moyen'] === (int) $baselineStats['moyen'] + 1,
        'Current-state SQL statistics update after follow-up edit'
    );
    $condition = $pdo->prepare('SELECT condition_state FROM suivis WHERE id = :id');
    $condition->execute(['id' => $suiviId]);
    assertCase($condition->fetchColumn() === 'Moyen', 'Suivi business state mapping');
    $suiviData['etat'] = 'À surveiller';
    assertCase($suivis->updateById($suiviId, $suiviData, $plantationId, $userId), 'Front suivi UPDATE to monitoring state');
    $condition->execute(['id' => $suiviId]);
    assertCase($condition->fetchColumn() === 'À surveiller', 'Monitoring state business mapping');
    $filteredOverview = $suivis->plantationOverviewForUser($userId, $plantationData['nom'], 'À surveiller');
    assertCase(
        count($filteredOverview) === 1 && (int) $filteredOverview[0]['idPlantation'] === $plantationId,
        'Plantation overview filters by name and latest state'
    );
    $frontOverview = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/suivis.php', [
        'overviewMode' => true,
        'plantations' => $filteredOverview,
        'stats' => $plantations->trackingSummaryForUser($userId) + ['suivis' => $suivis->countForUser($userId)],
        'searchTerm' => $plantationData['nom'],
        'stateFilter' => 'À surveiller',
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(
        str_contains($frontOverview, 'Filtrer par état actuel') &&
        str_contains($frontOverview, 'Voir les détails') &&
        str_contains($frontOverview, 'action=plantation_show&amp;id=' . $plantationId) &&
        str_contains($frontOverview, 'TEST_PLANTATION_'),
        'Front tracking overview renders filtered cards with a clickable culture'
    );
    assertCase($suivis->deleteById($suiviId, $userId), 'Front suivi DELETE');
    assertCase(!$suivis->findForUser($suiviId, $userId), 'Front suivi DELETE readback');
    assertCase(
        $suivis->countForUser($userId) === (int) $baselineStats['suivis'],
        'Follow-up SQL total decreases after deletion'
    );
    assertCase($plantations->deleteById($plantationId, $userId), 'Front plantation DELETE');
    assertCase(
        (int) $plantations->trackingSummaryForUser($userId)['plantations'] === (int) $baselineStats['plantations'],
        'Plantation SQL total decreases after deletion'
    );

    $plantationData['nom'] = 'TEST_BACK_' . bin2hex(random_bytes(4));
    $plantationData['dateCreation'] = date('Y-m-d', strtotime('-10 days'));
    assertCase($plantations->create($plantationData), 'Back Office plantation CREATE');
    $backPlantationId = (int) $pdo->lastInsertId();
    $backPlantation = $plantations->find($backPlantationId);
    assertCase($backPlantation !== null && $backPlantation['username'] === 'Compte local', 'Back Office plantation READ');
    $plantationData['nom'] .= '_MODIFIEE';
    assertCase($plantations->updateById($backPlantationId, $plantationData), 'Back Office plantation UPDATE');

    $suiviData['etat'] = 'Bon';
    $suiviData['dateSuivi'] = date('Y-m-d', strtotime('-3 days'));
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office suivi CREATE');
    $backSuiviId = (int) $pdo->lastInsertId();
    assertCase(
        $suivis->find($backSuiviId)['plantationNom'] === $plantationData['nom'],
        'Back Office suivi READ includes plantation JOIN'
    );
    $suiviData['etat'] = 'Moyen';
    assertCase($suivis->updateById($backSuiviId, $suiviData, $backPlantationId), 'Back Office suivi UPDATE');
    $suiviData['etat'] = 'Bon';
    $suiviData['dateSuivi'] = date('Y-m-d', strtotime('-2 days'));
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office second chronological observation CREATE');
    $backSecondSuiviId = (int) $pdo->lastInsertId();
    $suiviData['etat'] = 'À surveiller';
    $suiviData['dateSuivi'] = date('Y-m-d', strtotime('-1 day'));
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office third chronological observation CREATE');
    $backThirdSuiviId = (int) $pdo->lastInsertId();
    $detailStats = $suivis->statsForPlantation($backPlantationId);
    $detailHistory = $suivis->forPlantation($backPlantationId);
    assertCase(
        (int) $detailStats['totalSuivis'] === 3 &&
        (int) $detailStats['bon'] === 1 &&
        (int) $detailStats['moyen'] === 1 &&
        (int) $detailStats['surveiller'] === 1,
        'Plantation detail follow-up state aggregates are correct'
    );
    assertCase(
        $detailHistory[0]['dateSuivi'] === date('Y-m-d', strtotime('-1 day')) &&
        $detailHistory[2]['dateSuivi'] === date('Y-m-d', strtotime('-3 days')),
        'Follow-up history is ordered by date'
    );
    $detailPage = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_detail.php', [
        'plantation' => $plantations->find($backPlantationId),
        'suivis' => $detailHistory,
        'chronologicalSuivis' => array_reverse($detailHistory),
        'suiviStats' => $detailStats,
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo-backoffice.php',
        'adminMode' => true,
    ]);
    assertCase(
        substr_count($detailPage, '<circle') === 3 &&
        str_contains($detailPage, 'Évolution de l’état observé') &&
        str_contains($detailPage, 'pas un pourcentage de croissance biologique') &&
        str_contains($detailPage, 'Vue d’ensemble') &&
        str_contains($detailPage, 'Suivi des plantations') &&
        str_contains($detailPage, 'admin_suivis&amp;plantation=' . $backPlantationId),
        'Plantation tracking detail includes reference-style navigation and actual state data'
    );
    assertCase($suivis->deleteById($backSuiviId), 'Back Office suivi DELETE');
    assertCase($suivis->deleteById($backSecondSuiviId), 'Back Office second suivi DELETE');
    assertCase($suivis->deleteById($backThirdSuiviId), 'Back Office third suivi DELETE');
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office suivi CREATE for cascade test');
    $cascadeSuiviId = (int) $pdo->lastInsertId();
    assertCase($plantations->deleteById($backPlantationId), 'Back Office plantation DELETE');
    $cascadeCheck = $pdo->prepare('SELECT COUNT(*) FROM suivis WHERE id = :id');
    $cascadeCheck->execute(['id' => $cascadeSuiviId]);
    assertCase((int) $cascadeCheck->fetchColumn() === 0, 'Plantation deletion cascades to its suivis');

    $plantationController = (new ReflectionClass(PlantationController::class))->newInstanceWithoutConstructor();
    $plantationValidator = new ReflectionMethod(PlantationController::class, 'validatePlantation');
    $plantationValidator->setAccessible(true);
    $validPlantation = array_merge($plantationData, [
        'dateCreation' => date('Y-m-d'),
        'surface' => '0.01',
        'idVariete' => '',
        'cultureAutre' => '',
    ]);
    assertCase($plantationValidator->invoke($plantationController, $validPlantation) === [], 'Plantation PHP validation accepts valid data');
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['surface' => '0']))) > 0,
        'Plantation PHP validation rejects non-positive surface'
    );
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['dateCreation' => date('Y-m-d', strtotime('+1 day'))]))) > 0,
        'Plantation PHP validation rejects future date'
    );
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['dateCreation' => '2026-02-31']))) > 0,
        'Plantation PHP validation rejects impossible date'
    );
    assertCase(
        $plantationValidator->invoke($plantationController, array_merge($validPlantation, ['idVariete' => '__autre__', 'cultureAutre' => 'Fraise'])) === [],
        'Plantation PHP validation accepts a custom culture'
    );
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['idVariete' => '__autre__', 'cultureAutre' => '']))) > 0,
        'Plantation PHP validation requires a name for Other'
    );
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['cultureAutre' => 'Fraise']))) > 0,
        'Plantation PHP validation requires selecting Other for a custom name'
    );

    $suiviController = (new ReflectionClass(SuiviController::class))->newInstanceWithoutConstructor();
    $suiviValidator = new ReflectionMethod(SuiviController::class, 'validate');
    $suiviValidator->setAccessible(true);
    $testPlantation = ['dateCreation' => date('Y-m-d', strtotime('-2 days'))];
    $validSuivi = array_merge($suiviData, ['dateSuivi' => date('Y-m-d')]);
    assertCase($suiviValidator->invoke($suiviController, $validSuivi, $testPlantation) === [], 'Suivi PHP validation accepts valid data');
    foreach (['Bon', 'Moyen', 'À surveiller'] as $allowedState) {
        assertCase(
            $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => $allowedState]), $testPlantation) === [],
            'Suivi PHP validation accepts state: ' . $allowedState
        );
    }
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['dateSuivi' => date('Y-m-d', strtotime('-3 days'))]), $testPlantation)) > 0,
        'Suivi PHP validation rejects date before plantation'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['dateSuivi' => date('Y-m-d', strtotime('+1 day'))]), $testPlantation)) > 0,
        'Suivi PHP validation rejects future date'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => 'État libre']), $testPlantation)) > 0,
        'Suivi PHP validation rejects an unlisted state on creation'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => '']), $testPlantation)) > 0,
        'Suivi PHP validation requires a state'
    );
    assertCase(
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => 'État historique']), $testPlantation, 'État historique') === [],
        'Suivi edit keeps an existing legacy state'
    );
    $suiviInputMethod = new ReflectionMethod(SuiviController::class, 'input');
    $suiviInputMethod->setAccessible(true);
    $preservedSuiviInput = $suiviInputMethod->invoke($suiviController, ['etat' => 'Moyen'], 'Diagnostic historique');
    assertCase(
        $preservedSuiviInput['diagnosticIA'] === 'Diagnostic historique',
        'Hidden AI diagnostic is preserved when a suivi is edited'
    );

    $frontForm = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_form.php', [
        'old' => $validPlantation,
        'recordId' => 42,
        'errors' => [],
        'varieties' => $plantations->varieties(),
        'csrfToken' => 'test',
        'editing' => true,
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(str_contains($frontForm, 'action="plantation-demo.php?action=plantation_update&amp;id=42"'), 'Front form targets demo route');
    assertCase(
        str_contains($frontForm, 'Culture / Variété') &&
        str_contains($frontForm, 'Date de plantation') &&
        str_contains($frontForm, 'Autre (saisir)') &&
        count(array_filter($expectedCultures, static fn(string $name): bool => str_contains($frontForm, $name))) === count($expectedCultures),
        'Front plantation form exposes all culture choices and Other'
    );
    $backForm = renderView(__DIR__ . '/../View/BackOffice/PlantationSuivi/plantation_form.php', [
        'old' => $validPlantation,
        'recordId' => 42,
        'errors' => [],
        'varieties' => $plantations->varieties(),
        'csrfToken' => 'test',
        'editing' => true,
        'adminMode' => true,
        'entryPoint' => 'plantation-demo-backoffice.php',
    ]);
    assertCase(str_contains($backForm, 'action="plantation-demo-backoffice.php?action=admin_plantation_update&amp;id=42"'), 'Back Office form targets demo route');
    assertCase(
        str_contains($backForm, 'Culture / Variété') &&
        str_contains($backForm, 'Autre (saisir)') &&
        count(array_filter($expectedCultures, static fn(string $name): bool => str_contains($backForm, $name))) === count($expectedCultures),
        'Back Office plantation form exposes all culture choices and Other'
    );
    $backSuiviForm = renderView(__DIR__ . '/../View/BackOffice/PlantationSuivi/suivi_form.php', [
        'old' => $suiviData,
        'recordId' => 17,
        'errors' => [],
        'plantation' => ['idPlantation' => $backPlantationId ?? 42, 'nom' => 'Plantation test', 'dateCreation' => date('Y-m-d')],
        'csrfToken' => 'test',
        'editing' => true,
        'adminMode' => true,
        'entryPoint' => 'plantation-demo-backoffice.php',
    ]);
    assertCase(str_contains($backSuiviForm, 'action="plantation-demo-backoffice.php?action=admin_suivi_update&amp;id=17"'), 'Back Office suivi form targets demo route');
    assertCase(
        str_contains($backSuiviForm, '<option value="Bon"') &&
        str_contains($backSuiviForm, '<option value="Moyen"') &&
        str_contains($backSuiviForm, 'À surveiller') &&
        !str_contains($backSuiviForm, 'Diagnostic IA'),
        'Back Office suivi form uses controlled states and hides AI diagnostic'
    );

    $backPlantationPage = renderView(__DIR__ . '/../View/BackOffice/PlantationSuivi/plantations.php', [
        'plantations' => [[
            'idPlantation' => 42, 'etatActuel' => 'Bon', 'nom' => 'Plantation test',
            'surface' => '3', 'typeSupport' => 'jardin', 'username' => 'Compte local',
            'varieteNom' => 'Tomate', 'adresse' => 'Bizerte', 'dateCreation' => date('Y-m-d'),
        ]],
        'flash' => null,
        'errors' => [],
        'old' => $validPlantation,
        'varieties' => $plantations->varieties(),
        'stats' => ['plantations' => 0, 'suivis' => 0, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0, 'culturesCatalogue' => count($cultureNames)],
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo-backoffice.php',
    ]);
    assertCase(
        str_contains($backPlantationPage, 'Culture / Variété') &&
        str_contains($backPlantationPage, 'Tomate') &&
        str_contains($backPlantationPage, 'action=admin_plantation_show&amp;id=42') &&
        str_contains($backPlantationPage, 'Autre (saisir)'),
        'Back Office culture links to detail and creation form exposes culture choices'
    );

    $backSuiviPage = renderView(__DIR__ . '/../View/BackOffice/PlantationSuivi/suivis.php', [
        'suivis' => [],
        'plantations' => [['idPlantation' => 42, 'dateCreation' => date('Y-m-d'), 'nom' => 'Plantation test', 'username' => 'Compte local']],
        'errors' => [],
        'stats' => ['plantations' => 1, 'suivis' => 0, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0, 'culturesCatalogue' => count($cultureNames)],
        'old' => ['idPlantation' => '42', 'dateSuivi' => date('Y-m-d'), 'etat' => 'Bon', 'arrosage' => '', 'photo' => '', 'observation' => ''],
        'csrfToken' => 'test',
        'flash' => null,
        'entryPoint' => 'plantation-demo-backoffice.php',
    ]);
    assertCase(
        str_contains($backSuiviPage, '<option value="Bon"') &&
        str_contains($backSuiviPage, '<option value="Moyen"') &&
        str_contains($backSuiviPage, 'À surveiller') &&
        !str_contains($backSuiviPage, 'Diagnostic IA'),
        'Back Office suivi creation form uses controlled states and hides AI diagnostic'
    );

    $frontSuiviForm = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/suivi_form.php', [
        'old' => $suiviData,
        'recordId' => null,
        'errors' => [],
        'plantation' => ['idPlantation' => 42, 'nom' => 'Plantation test', 'dateCreation' => date('Y-m-d')],
        'csrfToken' => 'test',
        'editing' => false,
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(
        str_contains($frontSuiviForm, 'État de la plantation') &&
        str_contains($frontSuiviForm, '<option value="Bon"') &&
        str_contains($frontSuiviForm, '<option value="Moyen"') &&
        str_contains($frontSuiviForm, 'À surveiller') &&
        str_contains($frontSuiviForm, 'Date du suivi') &&
        str_contains($frontSuiviForm, 'Arrosage') &&
        str_contains($frontSuiviForm, 'Observation') &&
        str_contains($frontSuiviForm, 'Photo (facultative') &&
        !str_contains($frontSuiviForm, 'Diagnostic IA'),
        'Front suivi form has requested fields without AI diagnostic'
    );
    $suiviList = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/suivis.php', [
        'suivis' => [[
            'idSuivi' => 1, 'idPlantation' => 42, 'dateSuivi' => date('Y-m-d'),
            'plantationNom' => 'Plantation test', 'etat' => 'Bon', 'arrosage' => '',
            'observation' => '', 'photo' => '', 'diagnosticIA' => 'Secret historique',
        ]],
        'plantation' => ['idPlantation' => 42, 'nom' => 'Plantation test', 'adresse' => 'Lieu', 'varieteNom' => 'Tomate'],
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo.php',
    ]);
    assertCase(
        !str_contains($suiviList, 'Diagnostic IA') && !str_contains($suiviList, 'Secret historique'),
        'Front suivi display hides stored AI diagnostics'
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo 'ROLLBACK: all test records were removed.' . PHP_EOL;
