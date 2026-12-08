<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/PlantationModel.php';
require_once __DIR__ . '/../Model/SuiviModel.php';
require_once __DIR__ . '/AuthGuard.php';

/** Contrôle les routes et règles métier Plantation/Suivi. */
final class PlantationController
{
    private PlantationModel $plantations;
    private SuiviModel $suivis;

    public function __construct()
    {
        $this->plantations = new PlantationModel();
        $this->suivis = new SuiviModel();
    }

    public function summary(int $userId): array
    {
        $plantations = $this->plantations->allForUser($userId);
        $suivis = $this->suivis->allForUser($userId);
        $stats = $this->plantations->trackingSummaryForUser($userId);
        $alerts = array_filter($plantations, static fn(array $plantation): bool => $plantation['etatActuel'] === 'À surveiller');
        return [
            'plantations' => (int) $stats['plantations'],
            'suivis' => $this->suivis->countForUser($userId),
            'bon' => (int) $stats['bon'],
            'moyen' => (int) $stats['moyen'],
            'surveiller' => (int) $stats['surveiller'],
            'culturesCatalogue' => $this->plantations->countVarieties(),
            'mesuresHauteur' => $this->suivis->countHeightMeasurementsForUser($userId),
            'alertes' => (int) $stats['surveiller'],
            'alertesRecent' => array_slice(array_values($alerts), 0, 3),
            'plantationList' => array_slice($plantations, 0, 4),
            'suiviRecent' => array_slice($suivis, 0, 4),
        ];
    }

    public function dashboard(int $userId): void
    {
        $this->render('dashboard.php', ['plantationSummary' => $this->summary($userId)], 'Tableau de bord | Taam Bledi');
    }

    public function index(int $userId): void
    {
        $this->render('front/plantations.php', [
            'plantations' => $this->plantations->allForUser($userId),
            'summary' => $this->summary($userId),
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->takeFlash(),
        ], 'Mes plantations | Taam Bledi');
    }

    public function show(int $id, int $userId): void
    {
        $plantation = $this->plantations->findForUser($id, $userId);
        if (!$plantation) {
            $this->notFound();
            return;
        }
        $suivis = $this->suivis->forPlantation($id, $userId);
        $this->render('plantation_show.php', [
            'plantation' => $plantation,
            'suivis' => $suivis,
            'chronologicalSuivis' => array_reverse($suivis),
            'suiviStats' => $this->suivis->statsForPlantation($id, $userId),
            'automaticReportState' => $this->reportState($id, $userId, false),
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->takeFlash(),
        ], 'Détail de plantation | Taam Bledi');
    }

    public function form(?int $id, int $userId): void
    {
        $existing = $id ? $this->plantations->findForUser($id, $userId) : null;
        if ($id && !$existing) {
            $this->notFound();
            return;
        }
        $old = $existing
            ? $this->plantationFormValues($existing)
            : $this->plantationInput(['dateCreation' => date('Y-m-d')]);
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->plantationInput($_POST);
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validatePlantation($old);
                if (!$errors) {
                    $saved = $id
                        ? $this->plantations->updateById($id, $old, $userId)
                        : $this->plantations->create($old, $userId);
                    if ($saved) {
                        $this->setFlash($id ? 'Plantation modifiée.' : 'Plantation ajoutée.');
                        $this->redirect($this->frontEntryPoint() . ($id ? '?action=plantation_show&id=' . $id : '?action=plantations'));
                    }
                    $errors[] = 'La plantation n’a pas pu être enregistrée.';
                }
            }
        }
        $this->render('plantation_form.php', [
            'old' => $old,
            'recordId' => $id,
            'errors' => $errors,
            'varieties' => $this->plantations->varieties(),
            'csrfToken' => $this->csrfToken(),
            'editing' => $id !== null,
        ], ($id ? 'Modifier' : 'Ajouter') . ' une plantation | Taam Bledi');
    }

    public function delete(int $userId): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->setFlash('Suppression refusée : formulaire invalide ou expiré.');
            $this->redirect($this->frontEntryPoint() . '?action=plantations');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->plantations->findForUser((int) $id, $userId)) {
            http_response_code(404);
            $this->notFound();
            return;
        }
        $this->plantations->deleteById((int) $id, $userId);
        $this->setFlash('Plantation supprimée avec ses suivis associés.');
        $this->redirect($this->frontEntryPoint() . '?action=plantations');
    }

    public function adminIndex(): void
    {
        $errors = [];
        $old = $this->plantationInput(['dateCreation' => date('Y-m-d')]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->plantationInput($_POST);
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validatePlantation($old);
                if (!$errors) {
                    if ($this->plantations->create($old, null)) {
                        $this->setFlash('Plantation ajoutée.');
                        $this->redirect($this->adminEntryPoint() . '?action=admin_plantations');
                    }
                    $errors[] = 'La plantation n’a pas pu être enregistrée.';
                }
            }
        }
        $this->render('back/plantations.php', [
            'plantations' => $this->plantations->all(),
            'flash' => $this->takeFlash(),
            'errors' => $errors,
            'old' => $old,
            'varieties' => $this->plantations->varieties(),
            'csrfToken' => $this->csrfToken(),
            'stats' => $this->adminStats(),
        ], 'Gestion des plantations | Taam Bledi', 'plantations', true);
    }

    public function adminEdit(int $id): void
    {
        $existing = $this->plantations->find($id);
        if (!$existing) {
            $this->notFound(true);
            return;
        }
        $old = $this->plantationFormValues($existing);
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $this->plantationInput($_POST);
            if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Votre session de formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                $errors = $this->validatePlantation($old);
                if (!$errors && $this->plantations->updateById($id, $old)) {
                    $this->setFlash('Plantation modifiée.');
                    $this->redirect($this->adminEntryPoint() . '?action=admin_plantations');
                }
                if (!$errors) {
                    $errors[] = 'La plantation n’a pas pu être modifiée.';
                }
            }
        }
        $this->render('plantation_form.php', [
            'old' => $old, 'recordId' => $id, 'errors' => $errors,
            'varieties' => $this->plantations->varieties(), 'csrfToken' => $this->csrfToken(),
            'editing' => true, 'adminMode' => true,
        ], 'Modifier une plantation | Administration', 'plantations', true);
    }

    public function adminUpdate(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $this->notFound(true);
            return;
        }
        $this->adminEdit((int) $id);
    }

    public function adminShow(int $id): void
    {
        $plantation = $this->plantations->find($id);
        if (!$plantation) {
            $this->notFound(true);
            return;
        }
        $suivis = $this->suivis->forPlantation($id);
        $this->render('plantation_show.php', [
            'plantation' => $plantation,
            'suivis' => $suivis,
            'chronologicalSuivis' => array_reverse($suivis),
            'suiviStats' => $this->suivis->statsForPlantation($id),
            'automaticReportState' => $this->reportState($id, 0, true),
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->takeFlash(),
            'adminMode' => true,
        ], 'Détail plantation | Administration', 'plantations', true);
    }

    public function generateReport(int $id, int $userId): void
    {
        $plantation = $this->plantations->findForUser($id, $userId);
        if (!$plantation) {
            $this->notFound();
            return;
        }
        if (!$this->validReportRequest($id, $userId, false)) {
            return;
        }

        $suivis = $this->suivis->forPlantation($id, $userId);
        $this->storeReport($id, $userId, false, $plantation, $suivis);
        $this->redirect($this->frontEntryPoint() . '?action=plantation_show&id=' . $id);
    }

    public function adminGenerateReport(int $id): void
    {
        $plantation = $this->plantations->find($id);
        if (!$plantation) {
            $this->notFound(true);
            return;
        }
        if (!$this->validReportRequest($id, 0, true)) {
            return;
        }

        $suivis = $this->suivis->forPlantation($id);
        $this->storeReport($id, 0, true, $plantation, $suivis);
        $this->redirect($this->adminEntryPoint() . '?action=admin_plantation_show&id=' . $id);
    }

    private function validReportRequest(int $id, int $userId, bool $admin): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            return false;
        }
        if (!$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->setReportError($id, $userId, $admin, 'La demande de rapport a expiré. Rechargez la fiche puis réessayez.');
            return false;
        }
        return true;
    }

    private function storeReport(int $id, int $userId, bool $admin, array $plantation, array $suivis): void
    {
        $key = $this->reportSessionKey($id, $userId, $admin);
        $_SESSION[$key] = [
            'report' => $this->buildAutomaticReport($plantation, $suivis),
            'generatedAt' => date(DATE_ATOM),
            'error' => null,
        ];
    }

    private function buildAutomaticReport(array $plantation, array $suivis): array
    {
        $latestSuivi = $suivis[0] ?? [];
        $latestState = trim((string) ($latestSuivi['etatNormalise'] ?? ''));
        if ($latestState === '') {
            $latestState = trim((string) ($latestSuivi['etat'] ?? ''));
        }
        $latestStage = trim((string) ($latestSuivi['stade'] ?? ''));

        $heightMeasurements = [];
        foreach ($suivis as $suivi) {
            if (!is_numeric($suivi['hauteurCm'] ?? null) || (float) $suivi['hauteurCm'] <= 0) {
                continue;
            }
            $heightMeasurements[] = [
                'date' => substr((string) ($suivi['dateSuivi'] ?? ''), 0, 10),
                'id' => (int) ($suivi['idSuivi'] ?? 0),
                'value' => (float) $suivi['hauteurCm'],
            ];
        }
        usort($heightMeasurements, static function (array $first, array $second): int {
            $dateOrder = strcmp($first['date'], $second['date']);
            return $dateOrder !== 0 ? $dateOrder : $first['id'] <=> $second['id'];
        });

        $latestHeight = $heightMeasurements ? $heightMeasurements[count($heightMeasurements) - 1] : null;
        $heightEvolution = null;
        if (count($heightMeasurements) >= 2) {
            $previousHeight = $heightMeasurements[count($heightMeasurements) - 2];
            $heightEvolution = [
                'previous' => $previousHeight,
                'latest' => $latestHeight,
                'difference' => $latestHeight['value'] - $previousHeight['value'],
            ];
        }

        $observations = [];
        foreach (array_slice($suivis, 0, 5) as $suivi) {
            $observation = trim((string) ($suivi['observation'] ?? ''));
            if ($observation !== '') {
                $observations[] = [
                    'date' => substr((string) ($suivi['dateSuivi'] ?? ''), 0, 10),
                    'text' => $observation,
                ];
            }
        }

        $culture = trim((string) ($plantation['varieteNom'] ?? ''));
        if (in_array($culture, ['Non precisee', 'Non précisée'], true)) {
            $culture = '';
        }
        $watering = trim((string) ($latestSuivi['arrosage'] ?? ''));
        $advice = $this->buildPersonalizedAdvice(
            $culture,
            $latestState,
            $latestStage,
            $watering,
            $suivis,
            $observations,
            $heightMeasurements,
            $heightEvolution
        );

        return [
            'plantationName' => trim((string) ($plantation['nom'] ?? '')),
            'culture' => $culture,
            'latestState' => $latestState,
            'latestStateDate' => substr((string) ($latestSuivi['dateSuivi'] ?? ''), 0, 10),
            'latestStage' => $latestStage,
            'latestHeight' => $latestHeight,
            'heightMeasurementCount' => count($heightMeasurements),
            'heightEvolution' => $heightEvolution,
            'watering' => $watering,
            'observations' => $observations,
            'advice' => $advice,
        ];
    }

    private function buildPersonalizedAdvice(
        string $culture,
        string $state,
        string $stage,
        string $watering,
        array $suivis,
        array $observations,
        array $heightMeasurements,
        ?array $heightEvolution
    ): array {
        $isWatered = preg_match('/^oui(?:\b|\s*-)/iu', $watering) === 1;
        $isNotWatered = preg_match('/^non\b/iu', $watering) === 1;

        if ($state === 'À surveiller') {
            $wateringContext = $watering !== '' ? ' Le dernier suivi indique « ' . $watering . ' ».' : ' L’arrosage n’est pas renseigné.';
            $wateringAdvice = 'L’état est à surveiller.' . $wateringContext . ' Vérifiez si la terre est très sèche ou détrempée avant de décider d’arroser.';
        } elseif ($isNotWatered) {
            $wateringAdvice = 'Le dernier suivi indique « Non ». Touchez la terre sur quelques centimètres et arrosez seulement si elle est sèche.';
        } elseif ($isWatered) {
            $wateringAdvice = 'Un arrosage est noté au dernier suivi. Vérifiez que la terre a séché avant d’arroser de nouveau.';
        } elseif ($watering !== '') {
            $wateringAdvice = 'Arrosage noté : ' . $watering . '. Vérifiez l’humidité de la terre avant de décider d’un nouvel arrosage.';
        } else {
            $wateringAdvice = 'L’arrosage n’est pas renseigné. Vérifiez l’humidité de la terre avant d’arroser et notez votre choix au prochain suivi.';
        }

        $cultureLower = function_exists('mb_strtolower') ? mb_strtolower($culture, 'UTF-8') : strtolower($culture);
        if ($culture === '') {
            $environmentAdvice = 'Culture non renseignée : notez-la et observez l’exposition ainsi que l’évacuation de l’eau avant d’adapter l’entretien.';
        } elseif (str_contains($cultureLower, 'tomate')) {
            $environmentAdvice = 'Tomate : vérifiez l’humidité de la terre et évitez les alternances entre sol très sec et arrosage abondant.';
        } elseif (str_contains($cultureLower, 'olivier')) {
            $environmentAdvice = 'Olivier : vérifiez que l’eau s’évacue sans stagner et adaptez l’arrosage à l’humidité réellement observée.';
        } elseif (str_contains($cultureLower, 'fraise')) {
            $environmentAdvice = 'Fraise : surveillez l’humidité de la terre et versez l’eau au pied pour éviter de mouiller inutilement les fruits.';
        } elseif (str_contains($cultureLower, 'blé') || str_contains($cultureLower, 'ble')) {
            $environmentAdvice = 'Blé : notez le stade de développement et observez les feuilles et les tiges pour relever tout signe visible de stress.';
        } else {
            $environmentAdvice = 'Pour ' . $culture . ', notez l’exposition et l’humidité du sol; les suivis ne précisent pas de besoin particulier pour cette culture.';
        }

        $stageText = $stage !== '' ? 'Au stade « ' . $stage . ' », ' : '';
        if ($heightEvolution !== null) {
            $difference = (float) $heightEvolution['difference'];
            $amount = number_format(abs($difference), 2, ',', ' ');
            if ($difference > 0) {
                $growthAdvice = $stageText . 'la hauteur mesurée a augmenté de ' . $amount . ' cm. Reprenez-la au même point pour comparer les prochains suivis.';
            } elseif ($difference < 0) {
                $growthAdvice = $stageText . 'la dernière mesure est inférieure de ' . $amount . ' cm à la première. Reprenez la mesure au même point et vérifiez les conditions avant de conclure à un problème.';
            } else {
                $growthAdvice = $stageText . 'les mesures comparées sont identiques. Reprenez la hauteur au même point et vérifiez lumière et humidité; cette stagnation seule ne prouve pas un problème.';
            }
        } elseif ($heightMeasurements) {
            $growthAdvice = $stageText . 'une seule hauteur est enregistrée. Mesurez-la de nouveau au même point après quelques jours pour obtenir une comparaison.';
        } else {
            $growthAdvice = $stageText . 'aucune hauteur n’est enregistrée. Ajoutez une mesure en centimètres au prochain suivi si elle est adaptée à cette plante.';
        }

        if ($state === 'Bon') {
            $healthAdvice = 'État « Bon » : inspectez les feuilles et les tiges au prochain passage et notez tout changement pour conserver un historique utile.';
        } elseif ($state === 'Moyen') {
            $healthAdvice = 'État « Moyen » : regardez les feuilles et les tiges, puis notez précisément les changements visibles dans le prochain suivi.';
        } elseif ($state === 'À surveiller') {
            $healthAdvice = 'État « À surveiller » : inspectez les feuilles, les tiges et l’humidité du sol; si les symptômes persistent, demandez un avis agricole.';
        } else {
            $healthAdvice = 'Aucun état récent n’est enregistré. Choisissez un état observé et décrivez les signes visibles au prochain suivi.';
        }

        if (!$suivis) {
            $nextFollowupAdvice = 'Créez un premier suivi daté et décrivez un signe concret observé sur la plantation.';
        } elseif (!$observations) {
            $nextFollowupAdvice = 'Ajoutez une observation datée au prochain suivi pour pouvoir la comparer aux précédentes.';
        } elseif ($stage === '') {
            $nextFollowupAdvice = 'Notez le stade de développement au prochain suivi s’il peut être identifié.';
        } else {
            $nextFollowupAdvice = 'Datez le prochain contrôle, comparez les observations et mesures à cet historique, puis notez tout changement visible.';
        }

        return [
            ['category' => '💧 Arrosage', 'text' => $wateringAdvice],
            ['category' => '☀️ Lumière et environnement', 'text' => $environmentAdvice],
            ['category' => '🌱 Croissance', 'text' => $growthAdvice],
            ['category' => '🍂 Santé de la plante', 'text' => $healthAdvice],
            ['category' => '📅 Prochain suivi', 'text' => $nextFollowupAdvice],
        ];
    }

    private function setReportError(int $id, int $userId, bool $admin, string $message): void
    {
        $key = $this->reportSessionKey($id, $userId, $admin);
        $_SESSION[$key] = $_SESSION[$key] ?? [];
        $_SESSION[$key]['error'] = $message;
    }

    private function reportState(int $id, int $userId, bool $admin): array
    {
        return $_SESSION[$this->reportSessionKey($id, $userId, $admin)] ?? [];
    }

    private function reportSessionKey(int $id, int $userId, bool $admin): string
    {
        return 'plantation_followup_report_v3_' . ($admin ? 'admin' : 'user_' . $userId) . '_' . $id;
    }

    private function adminStats(): array
    {
        $stats = $this->plantations->trackingSummaryAll();
        $stats['suivis'] = $this->suivis->countAll();
        $stats['culturesCatalogue'] = $this->plantations->countVarieties();
        $stats['mesuresHauteur'] = $this->suivis->countAllHeightMeasurements();
        return $stats;
    }

    public function adminDeletePlantation(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->redirect($this->adminEntryPoint() . '?action=admin_plantations');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$this->plantations->find((int) $id)) {
            $this->notFound(true);
            return;
        }
        $this->plantations->deleteById((int) $id);
        $this->setFlash('Plantation et suivis associés supprimés.');
        $this->redirect($this->adminEntryPoint() . '?action=admin_plantations');
    }

    private function plantationInput(array $input): array
    {
        $keys = ['nom', 'adresse', 'latitude', 'longitude', 'surface', 'typeSupport', 'dateCreation', 'idVariete', 'cultureAutre'];
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = isset($input[$key]) && is_scalar($input[$key]) ? trim((string) $input[$key]) : '';
        }
        return $data;
    }

    private function plantationFormValues(array $plantation): array
    {
        $idVariete = (string) ($plantation['idVariete'] ?? '');
        $cultureAutre = '';
        $varieteNom = trim((string) ($plantation['varieteNom'] ?? ''));
        if ($idVariete === '' && $varieteNom !== '' && !in_array($varieteNom, ['Non precisee', 'Non précisée'], true)) {
            $idVariete = '__autre__';
            $cultureAutre = $varieteNom;
        }

        return [
            'nom' => $plantation['nom'] ?? '',
            'adresse' => $plantation['adresse'] ?? '',
            'latitude' => $plantation['latitude'] ?? '',
            'longitude' => $plantation['longitude'] ?? '',
            'surface' => $plantation['surface'] ?? '',
            'typeSupport' => $plantation['typeSupport'] ?? '',
            'dateCreation' => $plantation['dateCreation'] ?? date('Y-m-d'),
            'idVariete' => $idVariete,
            'cultureAutre' => $cultureAutre,
        ];
    }

    private function validatePlantation(array $data): array
    {
        $errors = [];
        foreach (['nom' => 100, 'adresse' => 100] as $key => $max) {
            if ($data[$key] === '' || $this->length($data[$key]) > $max) {
                $errors[] = $key === 'nom' ? 'Le nom est obligatoire (100 caractères maximum).' : 'L’adresse est obligatoire (100 caractères maximum, selon le schéma existant).';
            }
        }
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $data['surface']) || (float) $data['surface'] <= 0 || (float) $data['surface'] > 9999999999.99) {
            $errors[] = 'La surface doit être positive et comporter au plus deux décimales.';
        }
        if (!in_array($data['typeSupport'], ['toit', 'balcon', 'jardin'], true)) {
            $errors[] = 'Choisissez un type de support valide.';
        }
        if (!$this->validDate($data['dateCreation']) || $data['dateCreation'] > date('Y-m-d')) {
            $errors[] = 'La date de plantation doit être valide et ne peut pas être dans le futur.';
        }
        foreach (['latitude' => [-90, 90], 'longitude' => [-180, 180]] as $key => [$min, $max]) {
            if ($data[$key] !== '' && (!preg_match('/^-?\d+(?:\.\d{1,7})?$/', $data[$key]) || (float) $data[$key] < $min || (float) $data[$key] > $max)) {
                $errors[] = $key === 'latitude' ? 'La latitude doit être comprise entre -90 et 90.' : 'La longitude doit être comprise entre -180 et 180.';
            }
        }
        $cultureAutre = (string) ($data['cultureAutre'] ?? '');
        if ($this->length($cultureAutre) > 100) {
            $errors[] = 'La culture personnalisée ne peut pas dépasser 100 caractères.';
        }
        if ($data['idVariete'] === '__autre__' && $cultureAutre === '') {
            $errors[] = 'Saisissez une culture ou variété après avoir choisi « Autre ».';
        } elseif ($data['idVariete'] !== '__autre__' && $cultureAutre !== '') {
            $errors[] = 'Choisissez « Autre » pour enregistrer une culture personnalisée.';
        } elseif ($data['idVariete'] !== '' && $data['idVariete'] !== '__autre__') {
            $validIds = array_map(static fn(array $row): string => (string) $row['idVariete'], $this->plantations->varieties());
            if (!ctype_digit($data['idVariete']) || !in_array($data['idVariete'], $validIds, true)) {
                $errors[] = 'La culture sélectionnée n’existe pas.';
            }
        }
        return $errors;
    }

    private function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    private function validCsrf(mixed $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function setFlash(string $message): void
    {
        $_SESSION['plantation_flash'] = $message;
    }

    private function takeFlash(): ?string
    {
        $message = $_SESSION['plantation_flash'] ?? null;
        unset($_SESSION['plantation_flash']);
        return is_string($message) ? $message : null;
    }

    private function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }

    private function frontEntryPoint(): string
    {
        return defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true
            ? 'plantation-demo.php'
            : 'index.php';
    }

    private function adminEntryPoint(): string
    {
        return defined('PLANTATION_DEMO_ADMIN_MODE') && PLANTATION_DEMO_ADMIN_MODE === true
            ? 'plantation-demo-backoffice.php'
            : 'index.php';
    }

    private function notFound(bool $admin = false): void
    {
        http_response_code(404);
        $this->render('not_found.php', [], 'Introuvable | Taam Bledi', $admin ? 'plantations' : 'dashboard', $admin);
    }

    private function render(string $view, array $data, string $title, string $activePage = 'dashboard', bool $admin = false): void
    {
        $frontDemoMode = !$admin && defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true;
        $demoAdminMode = $admin && defined('PLANTATION_DEMO_ADMIN_MODE') && PLANTATION_DEMO_ADMIN_MODE === true;
        $data['entryPoint'] = $demoAdminMode
            ? 'plantation-demo-backoffice.php'
            : ($frontDemoMode ? 'plantation-demo.php' : 'index.php');
        $data['demoMode'] = $frontDemoMode || $demoAdminMode;
        extract($data, EXTR_SKIP);
        $viewDirectory = $admin ? 'View/BackOffice/PlantationSuivi' : 'View/FrontOffice/PlantationSuivi';
        ob_start();
        require __DIR__ . '/../' . $viewDirectory . '/' . basename($view);
        $content = (string) ob_get_clean();

        if ($admin) {
            if ($demoAdminMode) {
                require __DIR__ . '/../View/BackOffice/PlantationSuivi/demo_base.php';
                return;
            }
            require __DIR__ . '/../View/BackOffice/base.php';
            return;
        }

        if ($frontDemoMode) {
            require __DIR__ . '/../View/FrontOffice/PlantationSuivi/demo_base.php';
            return;
        }

        require __DIR__ . '/../View/FrontOffice/base.php';
    }
}
