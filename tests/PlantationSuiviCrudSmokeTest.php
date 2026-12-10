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
$demoSchema = (string) file_get_contents(__DIR__ . '/../SQL/plantation_suivi_demo.sql');
assertCase(
    str_contains($demoSchema, 'CREATE DATABASE IF NOT EXISTS ta3m_bledi_demo') &&
    str_contains($demoSchema, 'USE ta3m_bledi_demo;') &&
    str_contains($demoSchema, 'height_cm DECIMAL(6,2) NULL') &&
    !preg_match('/\bta3m_bledi\s*\./i', $demoSchema),
    'Demo schema creates the height field only in ta3m_bledi_demo'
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
    'stade' => 'Croissance',
    'hauteurCm' => '10.50',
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
    $suiviController = (new ReflectionClass(SuiviController::class))->newInstanceWithoutConstructor();
    $suiviInputMethod = new ReflectionMethod(SuiviController::class, 'input');
    $suiviInputMethod->setAccessible(true);
    $wateredInput = $suiviInputMethod->invoke($suiviController, [
        'dateSuivi' => date('Y-m-d'), 'stade' => 'Semis / Germination', 'hauteurCm' => '35.25',
        'arrosageChoix' => 'oui', 'quantiteEau' => '2.5', 'etat' => 'Bon',
    ]);
    $baselineStats = $plantations->trackingSummaryForUser($userId);
    $baselineStats['suivis'] = $suivis->countForUser($userId);
    $baselineStats['mesuresHauteur'] = $suivis->countHeightMeasurementsForUser($userId);
    assertCase(!$suivis->create($suiviData, -999999), 'Follow-up CREATE rejects a plantation that does not exist');
    $foreignKeyCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE '
        . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table '
        . 'AND COLUMN_NAME = :column AND REFERENCED_TABLE_NAME = :reference'
    );
    $foreignKeyCheck->execute(['table' => 'suivis', 'column' => 'plantation_id', 'reference' => 'plantations']);
    assertCase((int) $foreignKeyCheck->fetchColumn() > 0, 'MySQL enforces the Suivi-to-Plantation foreign key');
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
    $reportController = (new ReflectionClass(PlantationController::class))->newInstanceWithoutConstructor();
    $reportBuilder = new ReflectionMethod(PlantationController::class, 'buildAutomaticReport');
    $reportBuilder->setAccessible(true);
    $emptyAutomaticReport = $reportBuilder->invoke($reportController, [
        'nom' => $customPlantation['nom'],
        'varieteNom' => '',
    ], []);
    assertCase(
        $emptyAutomaticReport['latestState'] === '' &&
        $emptyAutomaticReport['latestHeight'] === null &&
        $emptyAutomaticReport['heightEvolution'] === null &&
        count($emptyAutomaticReport['advice']) === 5 &&
        $emptyAutomaticReport['advice'][1]['text'] === 'Culture non renseignée : notez-la et observez l’exposition ainsi que l’évacuation de l’eau avant d’adapter l’entretien.',
        'Automatic report does not invent data when no follow-up exists'
    );
    $buildSampleReport = static function (string $culture, array $history) use ($reportBuilder, $reportController): array {
        return $reportBuilder->invoke($reportController, ['nom' => 'Culture test', 'varieteNom' => $culture], $history);
    };
    $tomatoReport = $buildSampleReport('Tomate', [[
        'idSuivi' => 12, 'dateSuivi' => '2026-12-01', 'etat' => 'Bon', 'etatNormalise' => 'Bon',
        'stade' => 'Croissance', 'hauteurCm' => '20.00', 'arrosage' => 'Non', 'observation' => 'Feuilles vertes',
    ]]);
    $tomatoAdvice = array_column($tomatoReport['advice'], 'text', 'category');
    assertCase(
        str_contains($tomatoAdvice['💧 Arrosage'], 'Touchez la terre') &&
        str_contains($tomatoAdvice['☀️ Lumière et environnement'], 'Tomate') &&
        str_contains($tomatoAdvice['🌱 Croissance'], 'après quelques jours') &&
        str_contains($tomatoAdvice['🍂 Santé de la plante'], 'État « Bon »'),
        'Tomato advice uses its crop, non-watering status, good state and single height measurement'
    );
    $oliveReport = $buildSampleReport('Olivier', [
        [
            'idSuivi' => 14, 'dateSuivi' => '2026-12-02', 'etat' => 'Moyen', 'etatNormalise' => 'Moyen',
            'stade' => 'Croissance', 'hauteurCm' => '30.00', 'arrosage' => 'Oui - 2.5 L', 'observation' => 'Feuilles observées',
        ],
        [
            'idSuivi' => 13, 'dateSuivi' => '2026-12-01', 'etat' => 'Moyen', 'etatNormalise' => 'Moyen',
            'stade' => 'Croissance', 'hauteurCm' => '30.00', 'arrosage' => 'Non', 'observation' => 'Contrôle précédent',
        ],
    ]);
    $oliveAdvice = array_column($oliveReport['advice'], 'text', 'category');
    assertCase(
        str_contains($oliveAdvice['💧 Arrosage'], 'Un arrosage est noté') &&
        str_contains($oliveAdvice['💧 Arrosage'], 'a séché') &&
        str_contains($oliveAdvice['☀️ Lumière et environnement'], 'Olivier') &&
        str_contains($oliveAdvice['☀️ Lumière et environnement'], 'stagne') &&
        str_contains($oliveAdvice['🌱 Croissance'], 'mesures comparées sont identiques') &&
        str_contains($oliveAdvice['🍂 Santé de la plante'], 'État « Moyen »'),
        'Olive advice adapts to recent watering, medium state and unchanged height measurements'
    );
    $strawberryReport = $buildSampleReport('Fraise', [[
        'idSuivi' => 15, 'dateSuivi' => '2026-12-03', 'etat' => 'À surveiller', 'etatNormalise' => 'À surveiller',
        'stade' => 'Fructification', 'hauteurCm' => null, 'arrosage' => 'Non', 'observation' => 'Observation récente',
    ]]);
    $strawberryAdvice = array_column($strawberryReport['advice'], 'text', 'category');
    assertCase(
        str_contains($strawberryAdvice['💧 Arrosage'], 'très sèche ou détrempée') &&
        str_contains($strawberryAdvice['☀️ Lumière et environnement'], 'Fraise') &&
        str_contains($strawberryAdvice['🍂 Santé de la plante'], 'demandez un avis agricole') &&
        str_contains($strawberryAdvice['📅 Prochain suivi'], 'hauteur') === false,
        'Strawberry advice prioritizes soil and persistent symptoms without adding an unsupported height requirement'
    );
    $wheatReport = $buildSampleReport('Blé', [[
        'idSuivi' => 16, 'dateSuivi' => '2026-12-04', 'etat' => 'Bon', 'etatNormalise' => 'Bon',
        'stade' => 'Croissance', 'hauteurCm' => '12.00', 'arrosage' => 'Matin', 'observation' => 'Tiges observées',
    ]]);
    assertCase(
        str_contains($wheatReport['advice'][1]['text'], 'Blé') &&
        str_contains($wheatReport['advice'][1]['text'], 'stress') &&
        count($wheatReport['advice']) === 5,
        'Wheat receives a crop-specific note and the report stays within five advice categories'
    );
    $emptyDetail = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_detail.php', [
        'plantation' => $customPlantation,
        'suivis' => [],
        'chronologicalSuivis' => [],
        'suiviStats' => ['totalSuivis' => 0, 'dernierSuivi' => null, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0],
        'csrfToken' => 'test',
        'entryPoint' => 'plantation-demo.php',
        'demoMode' => true,
    ]);
    assertCase(
        str_contains($emptyDetail, 'Aucun suivi enregistré') &&
        str_contains($emptyDetail, 'Aucune mesure de hauteur enregistrée') &&
        str_contains($emptyDetail, 'Modifier') &&
        str_contains($emptyDetail, 'Ajouter un suivi') &&
        str_contains($emptyDetail, 'action=plantation_report&amp;id=' . $plantationId) &&
        str_contains($emptyDetail, 'Générer mon rapport') &&
        str_contains($emptyDetail, 'Rapport de suivi agricole') &&
        !str_contains($emptyDetail, 'OpenAI'),
        'Plantation detail handles empty history and shows the automatic report action'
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
        $suivis->countForUser($userId) === (int) $baselineStats['suivis'] + 1 &&
        $suivis->countHeightMeasurementsForUser($userId) === (int) $baselineStats['mesuresHauteur'] + 1,
        'Follow-up and height-measurement SQL totals update after creation'
    );
    $joinedSuivi = $suivis->findForUser($suiviId, $userId);
    assertCase(
        $joinedSuivi !== null && $joinedSuivi['plantationNom'] === $plantationData['nom'] &&
        $joinedSuivi['stade'] === 'Croissance' && (float) $joinedSuivi['hauteurCm'] === 10.5,
        'Front suivi READ includes plantation JOIN, stage and measured height'
    );
    $wateredFollowupData = array_merge($suiviData, $wateredInput);
    assertCase(
        $suivis->updateById($suiviId, $wateredFollowupData, $plantationId, $userId) &&
        $suivis->findForUser($suiviId, $userId)['arrosage'] === 'Oui - 2.5 L' &&
        $suivis->findForUser($suiviId, $userId)['stade'] === 'Semis / Germination',
        'Watering quantity and selected development stage are saved and read back from MySQL'
    );
    assertCase(!$suivis->findForUser($suiviId, $userId + 100000), 'Front suivi owner isolation');

    $suiviData['etat'] = 'Moyen';
    $suiviData['stade'] = 'Floraison';
    $suiviData['hauteurCm'] = '11.25';
    assertCase($suivis->updateById($suiviId, $suiviData, $plantationId, $userId), 'Front suivi UPDATE');
    assertCase(
        $suivis->findForUser($suiviId, $userId)['etat'] === 'Moyen' &&
        $suivis->findForUser($suiviId, $userId)['stade'] === 'Floraison' &&
        (float) $suivis->findForUser($suiviId, $userId)['hauteurCm'] === 11.25,
        'Front suivi UPDATE readback includes state, stage and height'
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
        'demoMode' => true,
    ]);
    assertCase(
        str_contains($frontOverview, 'Filtrer par état actuel') &&
        str_contains($frontOverview, 'Voir les détails') &&
        str_contains($frontOverview, 'action=plantation_show&amp;id=' . $plantationId) &&
        str_contains($frontOverview, 'TEST_PLANTATION_'),
        'Front tracking overview renders filtered cards with a clickable culture'
    );
    assertCase(
        (float) $filteredOverview[0]['hauteurActuelle'] === 11.25 &&
        str_contains($frontOverview, 'Hauteur mesurée : 11.25 cm'),
        'Tracking cards display the latest real height measurement'
    );
    assertCase($suivis->deleteById($suiviId, $userId), 'Front suivi DELETE');
    assertCase(!$suivis->findForUser($suiviId, $userId), 'Front suivi DELETE readback');
    assertCase(
        $suivis->countForUser($userId) === (int) $baselineStats['suivis'],
        'Follow-up SQL total decreases after deletion'
    );
    assertCase(
        $suivis->countHeightMeasurementsForUser($userId) === (int) $baselineStats['mesuresHauteur'],
        'Height-measurement SQL total decreases after deletion'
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
    $suiviData['stade'] = 'Germination';
    $suiviData['hauteurCm'] = '20.00';
    $suiviData['dateSuivi'] = date('Y-m-d', strtotime('-3 days'));
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office suivi CREATE');
    $backSuiviId = (int) $pdo->lastInsertId();
    assertCase(
        $suivis->find($backSuiviId)['plantationNom'] === $plantationData['nom'],
        'Back Office suivi READ includes plantation JOIN'
    );
    $suiviData['etat'] = 'Moyen';
    $suiviData['stade'] = 'Croissance';
    $suiviData['hauteurCm'] = '22.50';
    assertCase($suivis->updateById($backSuiviId, $suiviData, $backPlantationId), 'Back Office suivi UPDATE');
    $suiviData['etat'] = 'Bon';
    $suiviData['stade'] = 'Floraison';
    $suiviData['hauteurCm'] = '25.00';
    $suiviData['dateSuivi'] = date('Y-m-d', strtotime('-2 days'));
    assertCase($suivis->create($suiviData, $backPlantationId), 'Back Office second chronological observation CREATE');
    $backSecondSuiviId = (int) $pdo->lastInsertId();
    $suiviData['etat'] = 'À surveiller';
    $suiviData['stade'] = 'Récolte';
    $suiviData['hauteurCm'] = '27.50';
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
    $detailPlantation = $plantations->find($backPlantationId);
    $automaticReport = $reportBuilder->invoke($reportController, $detailPlantation, $detailHistory);
    assertCase(
        $automaticReport['plantationName'] === $detailPlantation['nom'] &&
        $automaticReport['culture'] === $detailPlantation['varieteNom'] &&
        $automaticReport['latestState'] === 'À surveiller' &&
        $automaticReport['latestStage'] === 'Récolte' &&
        $automaticReport['latestHeight']['value'] === 27.5 &&
        $automaticReport['heightEvolution']['previous']['value'] === 25.0 &&
        $automaticReport['heightEvolution']['difference'] === 2.5 &&
        $automaticReport['watering'] === 'Matin' &&
        $automaticReport['observations'],
        'Automatic report uses real plantation, state, stage, height, watering and observation data'
    );
    $reportViewState = [
        'report' => $automaticReport,
        'generatedAt' => date(DATE_ATOM),
    ];
    $detailViewData = [
        'plantation' => $detailPlantation,
        'suivis' => $detailHistory,
        'chronologicalSuivis' => array_reverse($detailHistory),
        'suiviStats' => $detailStats,
        'automaticReportState' => $reportViewState,
        'flash' => 'Votre suivi a été enregistré avec succès 🌱',
        'csrfToken' => 'test',
        'demoMode' => true,
    ];
    $detailPage = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_detail.php', array_merge(
        $detailViewData,
        ['entryPoint' => 'plantation-demo-backoffice.php', 'adminMode' => true]
    ));
    $frontDetailPage = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/plantation_detail.php', array_merge(
        $detailViewData,
        ['entryPoint' => 'plantation-demo.php', 'adminMode' => false]
    ));
    assertCase(substr_count($detailPage, '<circle') === 6, 'Detail page displays one point per state and height observation');
    assertCase(substr_count($detailPage, 'class="height-chart-point"') === 3, 'Height graph contains three measured data points');
    $heightSvgStart = strpos($detailPage, 'class="state-chart height-chart"');
    $heightSvgEnd = $heightSvgStart === false ? false : strpos($detailPage, '</svg>', $heightSvgStart);
    $heightSvg = $heightSvgStart !== false && $heightSvgEnd !== false
        ? substr($detailPage, $heightSvgStart, $heightSvgEnd - $heightSvgStart)
        : '';
    $firstHeightDatePosition = strpos($heightSvg, date('Y-m-d', strtotime('-3 days')));
    $lastHeightDatePosition = strpos($heightSvg, date('Y-m-d', strtotime('-1 day')));
    assertCase(
        str_contains($heightSvg, '22.50 cm') &&
        str_contains($heightSvg, '27.50 cm') &&
        $firstHeightDatePosition !== false &&
        $lastHeightDatePosition !== false &&
        $firstHeightDatePosition < $lastHeightDatePosition,
        'Height graph labels the real first and latest measurements'
    );
    assertCase(
        str_contains($detailPage, 'Évolution de l’état observé') &&
        str_contains($detailPage, 'pas un pourcentage de croissance biologique') &&
        str_contains($detailPage, 'Votre suivi a été enregistré avec succès') &&
        str_contains($detailPage, 'À surveiller') &&
        str_contains($detailPage, 'Récolte') &&
        str_contains($detailPage, '27,50 cm') &&
        str_contains($detailPage, 'Comparaison des deux dernières mesures') &&
        str_contains($detailPage, '+2,50 cm') &&
        str_contains($detailPage, 'Matin') &&
        str_contains($detailPage, 'Observation de test') &&
        str_contains($detailPage, 'Rapport automatique basé sur des règles simples') &&
        str_contains($detailPage, '🌿 Conseils personnalisés pour votre plantation') &&
        str_contains($detailPage, '💧 Arrosage') &&
        str_contains($detailPage, '☀️ Lumière et environnement') &&
        str_contains($detailPage, '🌱 Croissance') &&
        str_contains($detailPage, '🍂 Santé de la plante') &&
        str_contains($detailPage, '📅 Prochain suivi') &&
        str_contains($detailPage, 'name="csrf_token" value="test"') &&
        str_contains($detailPage, 'action=admin_plantation_report&amp;id=' . $backPlantationId) &&
        strpos($detailPage, '<h2>Information de suivi</h2>') < strpos($detailPage, 'Rapport de suivi agricole') &&
        str_contains($detailPage, 'Vue d’ensemble') &&
        str_contains($detailPage, 'Suivi des plantations') &&
        str_contains($detailPage, 'admin_suivis&amp;plantation=' . $backPlantationId),
        'Back Office detail renders the automatic report with real data under follow-up information'
    );
    assertCase(
        str_contains($frontDetailPage, 'Rapport de suivi agricole') &&
        str_contains($frontDetailPage, 'Générer mon rapport') &&
        str_contains($frontDetailPage, 'action=plantation_report&amp;id=' . $backPlantationId) &&
        strpos($frontDetailPage, '<h2>Information de suivi</h2>') < strpos($frontDetailPage, 'Rapport de suivi agricole') &&
        !str_contains($frontDetailPage, 'OpenAI'),
        'Front Office detail renders the automatic report in the same position'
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
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['surface' => '-1']))) > 0 &&
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['surface' => '1.001']))) > 0,
        'Plantation PHP validation rejects negative surface and excess decimal places'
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
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['nom' => '']))) > 0 &&
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['nom' => str_repeat('N', 101)]))) > 0 &&
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['adresse' => str_repeat('A', 101)]))) > 0,
        'Plantation PHP validation enforces required names and maximum lengths'
    );
    assertCase(
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['latitude' => '90.0000001']))) > 0 &&
        count($plantationValidator->invoke($plantationController, array_merge($validPlantation, ['longitude' => '-180.0000001']))) > 0 &&
        $plantationValidator->invoke($plantationController, array_merge($validPlantation, ['latitude' => '', 'longitude' => ''])) === [],
        'Plantation PHP validation enforces coordinate bounds and allows omitted coordinates'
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

    $suiviValidator = new ReflectionMethod(SuiviController::class, 'validate');
    $suiviValidator->setAccessible(true);
    $testPlantation = ['dateCreation' => date('Y-m-d', strtotime('-2 days'))];
    $validSuivi = array_merge($suiviData, [
        'dateSuivi' => date('Y-m-d'),
        'arrosageChoix' => 'non',
        'quantiteEau' => '',
    ]);
    assertCase($suiviValidator->invoke($suiviController, $validSuivi, $testPlantation) === [], 'Suivi PHP validation accepts valid data');
    assertCase(
        $suiviValidator->invoke(
            $suiviController,
            array_merge($validSuivi, ['dateSuivi' => $testPlantation['dateCreation']]),
            $testPlantation
        ) === [],
        'Suivi PHP validation accepts a date equal to the plantation date'
    );
    foreach (['Bon', 'Moyen', 'À surveiller'] as $allowedState) {
        assertCase(
            $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => $allowedState]), $testPlantation) === [],
            'Suivi PHP validation accepts state: ' . $allowedState
        );
    }
    foreach (['Semis / Germination', 'Croissance', 'Floraison', 'Fructification', 'Récolte'] as $allowedStage) {
        assertCase(
            $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => $allowedStage]), $testPlantation) === [],
            'Suivi PHP validation accepts development stage: ' . $allowedStage
        );
    }
    assertCase(
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => 'Maturité']), $testPlantation, '', 'Maturité') === [],
        'Suivi edit preserves the legacy Maturité stage'
    );
    foreach (['Semis', 'Germination'] as $legacyStage) {
        assertCase(
            $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => $legacyStage]), $testPlantation, '', $legacyStage) === [],
            'Suivi edit preserves legacy stage: ' . $legacyStage
        );
    }
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => 'Maturité']), $testPlantation)) > 0,
        'Suivi creation rejects the legacy-only Maturité stage'
    );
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
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => 'Étape libre']), $testPlantation)) > 0,
        'Suivi PHP validation rejects an unlisted development stage'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['stade' => '']), $testPlantation)) > 0,
        'Suivi PHP validation requires a development stage'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['hauteurCm' => '0']), $testPlantation)) > 0,
        'Suivi PHP validation rejects a zero height'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['hauteurCm' => '-1']), $testPlantation)) > 0 &&
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['hauteurCm' => '']), $testPlantation) === [],
        'Suivi PHP validation rejects negative height and allows an omitted measurement'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['hauteurCm' => '10000']), $testPlantation)) > 0,
        'Suivi PHP validation rejects a height above the database limit'
    );
    assertCase(
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['hauteurCm' => '35.25']), $testPlantation) === [],
        'Suivi PHP validation accepts a positive measured height'
    );
    assertCase(
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => 'oui', 'quantiteEau' => '2.5']), $testPlantation) === [],
        'Suivi PHP validation accepts a positive watering quantity when watered'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => 'non', 'quantiteEau' => '2']), $testPlantation)) > 0,
        'Suivi PHP validation rejects a watering quantity when not watered'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => 'oui', 'quantiteEau' => '0']), $testPlantation)) > 0,
        'Suivi PHP validation rejects a non-positive watering quantity'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => 'perhaps', 'quantiteEau' => '']), $testPlantation)) > 0 &&
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => 'non', 'quantiteEau' => '']), $testPlantation) === [],
        'Suivi PHP validation checks watering choices and accepts a no-water entry without a quantity'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => '']), $testPlantation)) > 0 &&
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['arrosageChoix' => '']), $testPlantation, '', '', true) === [],
        'Suivi creation requires a watering choice while edits preserve legacy entries'
    );
    assertCase(
        $suiviValidator->invoke(
            $suiviController,
            array_merge($validSuivi, ['arrosageChoix' => '', 'arrosage' => 'Matin']),
            $testPlantation,
            '',
            '',
            true
        ) === [],
        'Suivi edit accepts a legacy watering value without replacing it'
    );
    assertCase(
        count($suiviValidator->invoke($suiviController, array_merge($validSuivi, ['observation' => str_repeat('O', 2001)]), $testPlantation)) > 0,
        'Suivi PHP validation enforces the observation length limit'
    );
    assertCase(
        $suiviValidator->invoke($suiviController, array_merge($validSuivi, ['etat' => 'État historique']), $testPlantation, 'État historique') === [],
        'Suivi edit keeps an existing legacy state'
    );
    $preservedSuiviInput = $suiviInputMethod->invoke($suiviController, ['etat' => 'Moyen'], 'Diagnostic historique');
    assertCase(
        $preservedSuiviInput['diagnosticIA'] === 'Diagnostic historique',
        'Hidden AI diagnostic is preserved when a suivi is edited'
    );
    $notWateredInput = $suiviInputMethod->invoke($suiviController, ['arrosageChoix' => 'non']);
    $legacyWateringInput = $suiviInputMethod->invoke($suiviController, [], '', 'Matin');
    assertCase($wateredInput['arrosage'] === 'Oui - 2.5 L', 'Watering choice and quantity are normalized for storage');
    assertCase($notWateredInput['arrosage'] === 'Non', 'No-watering choice is normalized for storage');
    assertCase($legacyWateringInput['arrosage'] === 'Matin', 'Legacy watering text is preserved when no new choice is made');
    $formValuesMethod = new ReflectionMethod(SuiviController::class, 'formValues');
    $formValuesMethod->setAccessible(true);
    $legacyWateringForm = $formValuesMethod->invoke($suiviController, ['arrosage' => 'Matin']);
    assertCase($legacyWateringForm['arrosageChoix'] === '', 'Legacy watering value does not force a new choice');
    $invalidUploadErrors = [];
    $uploadValidator = new ReflectionMethod(SuiviController::class, 'validatePhotoUpload');
    $uploadValidator->setAccessible(true);
    $invalidUpload = ['error' => UPLOAD_ERR_OK, 'tmp_name' => __FILE__];
    $uploadArguments = [$invalidUpload];
    $uploadArguments[] = &$invalidUploadErrors;
    $uploadValidator->invokeArgs($suiviController, $uploadArguments);
    assertCase((bool) $invalidUploadErrors, 'Photo validation rejects a file that was not uploaded over HTTP');
    $uploadProtection = (string) file_get_contents(__DIR__ . '/../uploads/plantation_suivi/.htaccess');
    assertCase(
        str_contains($uploadProtection, 'Options -Indexes -ExecCGI') &&
        str_contains($uploadProtection, 'Require all denied'),
        'Photo upload directory disables listing and blocks executable script extensions'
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
        'demoMode' => true,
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
        'demoMode' => true,
    ]);
    assertCase(str_contains($backSuiviForm, 'action="plantation-demo-backoffice.php?action=admin_suivi_update&amp;id=17"'), 'Back Office suivi form targets demo route');
    assertCase(
        str_contains($backSuiviForm, 'name="etat" value="Bon"') &&
        str_contains($backSuiviForm, 'name="etat" value="Moyen"') &&
        str_contains($backSuiviForm, 'name="etat" value="À surveiller"') &&
        str_contains($backSuiviForm, 'Stade de développement') &&
        str_contains($backSuiviForm, 'name="stade" value="Semis / Germination"') &&
        str_contains($backSuiviForm, 'name="stade" value="Fructification"') &&
        str_contains($backSuiviForm, 'name="hauteurCm"') &&
        str_contains($backSuiviForm, 'enctype="multipart/form-data"') &&
        str_contains($backSuiviForm, 'data-water-option') &&
        str_contains($backSuiviForm, 'data-photo-input') &&
        !str_contains($backSuiviForm, 'Diagnostic IA'),
        'Back Office suivi form includes interactive state and stage choices, watering and photo controls'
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
        'stats' => ['plantations' => 1, 'suivis' => 0, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0, 'culturesCatalogue' => count($cultureNames), 'mesuresHauteur' => 0],
        'old' => ['idPlantation' => '42', 'dateSuivi' => date('Y-m-d'), 'stade' => 'Croissance', 'hauteurCm' => '', 'etat' => 'Bon', 'arrosage' => '', 'photo' => '', 'observation' => ''],
        'csrfToken' => 'test',
        'flash' => null,
        'entryPoint' => 'plantation-demo-backoffice.php',
        'demoMode' => true,
    ]);
    assertCase(
        str_contains($backSuiviPage, 'name="etat" value="Bon"') &&
        str_contains($backSuiviPage, 'name="etat" value="Moyen"') &&
        str_contains($backSuiviPage, 'name="etat" value="À surveiller"') &&
        str_contains($backSuiviPage, 'name="stade" value="Semis / Germination"') &&
        str_contains($backSuiviPage, 'name="hauteurCm"') &&
        str_contains($backSuiviPage, 'enctype="multipart/form-data"') &&
        preg_match_all('/data-water-option[^>]*required/', $backSuiviPage) === 2 &&
        str_contains($backSuiviPage, 'data-photo-input') &&
        !str_contains($backSuiviPage, 'Diagnostic IA'),
        'Back Office suivi creation form includes interactive state and stage choices, watering and photo controls'
    );

    $frontSuiviForm = renderView(__DIR__ . '/../View/FrontOffice/PlantationSuivi/suivi_form.php', [
        'old' => $suiviData,
        'recordId' => null,
        'errors' => [],
        'plantation' => ['idPlantation' => 42, 'nom' => 'Plantation test', 'dateCreation' => date('Y-m-d')],
        'csrfToken' => 'test',
        'editing' => false,
        'entryPoint' => 'plantation-demo.php',
        'demoMode' => true,
    ]);
    assertCase(
        str_contains($frontSuiviForm, 'État de la plante') &&
        str_contains($frontSuiviForm, 'name="etat" value="Bon"') &&
        str_contains($frontSuiviForm, 'name="etat" value="Moyen"') &&
        str_contains($frontSuiviForm, 'name="etat" value="À surveiller"') &&
        str_contains($frontSuiviForm, 'À surveiller') &&
        str_contains($frontSuiviForm, 'Date du suivi') &&
        str_contains($frontSuiviForm, 'Avez-vous arrosé votre plantation aujourd') &&
        str_contains($frontSuiviForm, 'name="arrosageChoix" value="oui"') &&
        str_contains($frontSuiviForm, 'name="arrosageChoix" value="non"') &&
        str_contains($frontSuiviForm, 'Avez-vous remarqué quelque chose') &&
        str_contains($frontSuiviForm, 'Ajouter une photo de ma plante') &&
        str_contains($frontSuiviForm, 'accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"') &&
        str_contains($frontSuiviForm, 'enctype="multipart/form-data"') &&
        str_contains($frontSuiviForm, 'Stade de développement') &&
        str_contains($frontSuiviForm, 'name="stade" value="Semis / Germination"') &&
        str_contains($frontSuiviForm, 'name="stade" value="Fructification"') &&
        str_contains($frontSuiviForm, 'name="hauteurCm"') &&
        str_contains($frontSuiviForm, 'max="9999.99"') &&
        !str_contains($frontSuiviForm, 'Diagnostic IA'),
        'Front suivi form has interactive fields, upload preview controls and no AI diagnostic'
    );

    $normalRoutes = (string) file_get_contents(__DIR__ . '/../index.php');
    $frontDemoRoutes = (string) file_get_contents(__DIR__ . '/../plantation-demo.php');
    $adminDemoRoutes = (string) file_get_contents(__DIR__ . '/../plantation-demo-backoffice.php');
    $plantationControllerSource = (string) file_get_contents(__DIR__ . '/../Controller/PlantationController.php');
    assertCase(
        preg_match('/case \'plantation_report\':\s*\$userId = requireLogin\(\);/s', $normalRoutes) === 1 &&
        preg_match('/case \'admin_plantation_report\':\s*requireAdmin\(\);/s', $normalRoutes) === 1,
        'Normal automatic report routes preserve login and administrator guards'
    );
    assertCase(
        str_contains($frontDemoRoutes, "case 'plantation_report':") &&
        str_contains($adminDemoRoutes, "case 'admin_plantation_report':") &&
        str_contains((string) file_get_contents(__DIR__ . '/../plantation-demo.php'), 'PlantationDemoAccess::requireLocalDemo()') &&
        str_contains((string) file_get_contents(__DIR__ . '/../plantation-demo-backoffice.php'), 'PlantationDemoAccess::requireLocalDemo()'),
        'Both automatic report routes remain behind the existing local-only guard'
    );
    assertCase(
        !str_contains($plantationControllerSource, 'PlantationReportAiService') &&
        !str_contains($plantationControllerSource, 'OPENAI_API_KEY') &&
        !str_contains($plantationControllerSource, 'curl_init'),
        'Automatic report generation has no OpenAI or network-service dependency'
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
