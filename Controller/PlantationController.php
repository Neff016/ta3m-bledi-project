<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/PlantationModel.php';
require_once __DIR__ . '/../Model/SuiviModel.php';
require_once __DIR__ . '/../Service/PlantationReportAiService.php';
require_once __DIR__ . '/../Model/PlantationActivityModel.php';
require_once __DIR__ . '/AuthGuard.php';

/** Contrôle les routes et règles métier Plantation/Suivi. */
final class PlantationController
{
    private PlantationModel $plantations;
    private SuiviModel $suivis;
    private ?PlantationActivityModel $activities = null;
    private bool $demoMode;

    public function __construct(?PlantationModel $plantations = null, ?SuiviModel $suivis = null, bool $demoMode = false)
    {
        $this->plantations = $plantations ?? new PlantationModel();
        $this->suivis = $suivis ?? new SuiviModel();
        $this->demoMode = $demoMode;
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
        $calendarMonth = $this->calendarMonth();
        $calendarStart = $calendarMonth->format('Y-m-01');
        $calendarEnd = $calendarMonth->modify('last day of this month')->format('Y-m-d');
        $activityModel = $this->activityModel();
        $calendarAvailable = $activityModel->tableIsAvailable();
        $calendarTimeAvailable = $calendarAvailable && $activityModel->plannedTimeColumnIsAvailable();
        $calendarToday = (new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis')))->format('Y-m-d');
        $nextWatering = $calendarAvailable
            ? $activityModel->nextPlannedWatering($id, $calendarToday, $userId)
            : null;
        $calendarEvents = $activityModel->eventsForPlantation($id, $calendarStart, $calendarEnd, $userId);
        $plantingDate = substr((string) $plantation['dateCreation'], 0, 10);
        if ($plantingDate >= $calendarStart && $plantingDate <= $calendarEnd) {
            $calendarEvents[] = [
                'id' => 0,
                'type' => 'planting',
                'date' => $plantingDate,
                'title' => 'Plantation enregistrée',
                'details' => (string) $plantation['nom'],
                'status' => 'completed',
            ];
        }
        usort($calendarEvents, static fn(array $left, array $right): int => [$left['date'], $left['type']] <=> [$right['date'], $right['type']]);
        $calendarSelectedDate = $this->calendarSelectedDate($calendarMonth);
        $this->render('plantation_show.php', [
            'plantation' => $plantation,
            'suivis' => $suivis,
            'chronologicalSuivis' => array_reverse($suivis),
            'suiviStats' => $this->suivis->statsForPlantation($id, $userId),
            'automaticReportState' => $this->reportState($id, $userId, false),
            'calendarMonth' => $calendarMonth,
            'calendarSelectedDate' => $calendarSelectedDate,
            'calendarEvents' => $calendarEvents,
            'calendarAvailable' => $calendarAvailable,
            'calendarTimeAvailable' => $calendarTimeAvailable,
            'nextWatering' => $nextWatering,
            'calendarError' => $this->takeCalendarError(),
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

    public function createCalendarActivity(int $userId): void
    {
        $context = $this->calendarActionContext($userId);
        if ($context === null) {
            return;
        }
        [$plantationId, $plantation] = $context;
        if (!$this->activityModel()->plannedTimeColumnIsAvailable()) {
            $this->setCalendarError('La colonne planned_time doit être ajoutée avant d’enregistrer l’heure. Appliquez la migration SQL préparée.');
            $this->redirectToCalendar($plantationId);
        }
        $input = $this->calendarActivityInput($_POST);
        $errors = $this->validateCalendarActivity($input, (string) $plantation['dateCreation'], true);
        if ($errors) {
            $this->setCalendarError(implode(' ', $errors));
            $this->redirectToCalendar($plantationId);
        }

        try {
            $count = $this->activityModel()->createOccurrences(
                $plantationId,
                $userId,
                $input['activityType'],
                $input['plannedDate'],
                $input['plannedTime'],
                $input['note'],
                $input['repeatFrequency'],
                $input['repeatDays'],
                $input['repeatUntil'] !== '' ? $input['repeatUntil'] : null
            );
        } catch (Throwable $error) {
            error_log('Plantation calendar creation failed: ' . $error->getMessage());
            $this->setCalendarError('La planification n’a pas pu être enregistrée. Vérifiez les informations puis réessayez.');
            $this->redirectToCalendar($plantationId);
        }
        if ($count === 0) {
            $this->setCalendarError('Aucune date ne correspond aux jours choisis dans la période.');
        } else {
            $this->setFlash($count === 1 ? 'Activité planifiée.' : $count . ' activités planifiées.');
            $returnDate = $input['plannedDate'];
            if ($input['repeatFrequency'] === 'weekly') {
                $start = new DateTimeImmutable($input['plannedDate'], new DateTimeZone('Africa/Tunis'));
                $end = new DateTimeImmutable($input['repeatUntil'], new DateTimeZone('Africa/Tunis'));
                for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
                    if (in_array((int) $date->format('N'), $input['repeatDays'], true)) {
                        $returnDate = $date->format('Y-m-d');
                        break;
                    }
                }
            }
            $_POST['calendar_month'] = substr($returnDate, 0, 7);
            $_POST['calendar_date'] = $returnDate;
        }
        $this->redirectToCalendar($plantationId);
    }

    public function updateCalendarActivity(int $userId): void
    {
        $context = $this->calendarActionContext($userId);
        if ($context === null) {
            return;
        }
        [$plantationId, $plantation] = $context;
        if (!$this->activityModel()->plannedTimeColumnIsAvailable()) {
            $this->setCalendarError('La colonne planned_time doit être ajoutée avant d’enregistrer l’heure. Appliquez la migration SQL préparée.');
            $this->redirectToCalendar($plantationId);
        }
        $activityId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $activity = $activityId ? $this->activityModel()->findForUser((int) $activityId, $userId) : null;
        if (!$activity || (int) $activity['plantationId'] !== $plantationId || $activity['status'] !== 'planned') {
            $this->setCalendarError('Cette activité prévue n’existe plus ou ne peut plus être modifiée.');
            $this->redirectToCalendar($plantationId);
        }
        $input = $this->calendarActivityInput($_POST);
        $errors = $this->validateCalendarActivity($input, (string) $plantation['dateCreation'], false);
        if ($errors) {
            $this->setCalendarError(implode(' ', $errors));
            $this->redirectToCalendar($plantationId);
        }
        try {
            $updated = $this->activityModel()->updatePlannedOccurrence(
                (int) $activityId,
                $userId,
                $input['activityType'],
                $input['plannedDate'],
                $input['plannedTime'],
                $input['note']
            );
        } catch (Throwable $error) {
            error_log('Plantation calendar update failed: ' . $error->getMessage());
            $updated = false;
        }
        if (!$updated) {
            $this->setCalendarError('La modification n’a pas pu être enregistrée.');
        } else {
            $this->setFlash('Activité modifiée. Cette occurrence est maintenant indépendante de sa répétition.');
            $_POST['calendar_month'] = substr($input['plannedDate'], 0, 7);
            $_POST['calendar_date'] = $input['plannedDate'];
        }
        $this->redirectToCalendar($plantationId);
    }

    public function completeCalendarActivity(int $userId): void
    {
        $this->setCalendarActivityStatus($userId, 'completed');
    }

    public function cancelCalendarActivity(int $userId): void
    {
        $this->setCalendarActivityStatus($userId, 'cancelled');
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
        $this->storeReport($id, $userId, false, $plantation, $suivis, (string) ($_POST['analyze_photo'] ?? '') === '1');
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
        $this->storeReport($id, 0, true, $plantation, $suivis, (string) ($_POST['analyze_photo'] ?? '') === '1');
        $this->redirect($this->adminEntryPoint() . '?action=admin_plantation_show&id=' . $id);
    }

    private function calendarActionContext(int $userId): ?array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            $this->setCalendarError('La demande a expiré. Rechargez la fiche puis réessayez.');
            $postedPlantationId = filter_var($_POST['plantation_id'] ?? null, FILTER_VALIDATE_INT);
            $this->redirectToCalendar($postedPlantationId ? (int) $postedPlantationId : 0);
        }

        $plantationId = filter_var($_POST['plantation_id'] ?? null, FILTER_VALIDATE_INT);
        $plantation = $plantationId ? $this->plantations->findForUser((int) $plantationId, $userId) : null;
        if (!$plantation) {
            http_response_code(404);
            $this->setCalendarError('Cette plantation est introuvable ou ne vous appartient pas.');
            $this->redirect($this->frontEntryPoint() . '?action=plantations');
        }
        if (!$this->activityModel()->tableIsAvailable()) {
            $this->setCalendarError('La table du calendrier n’est pas encore installée. Importez SQL/plantation_activities.sql dans la base choisie.');
            $this->redirectToCalendar((int) $plantationId);
        }
        return [(int) $plantationId, $plantation];
    }

    private function calendarActivityInput(array $input): array
    {
        $repeatDays = [];
        $invalidRepeatDays = false;
        $repeatFrequency = is_scalar($input['repeat_frequency'] ?? null)
            ? trim((string) $input['repeat_frequency'])
            : 'once';
        if ($repeatFrequency === 'weekly' && isset($input['repeat_days']) && is_array($input['repeat_days'])) {
            foreach ($input['repeat_days'] as $day) {
                if (is_scalar($day) && ctype_digit((string) $day)) {
                    $value = (int) $day;
                    if ($value >= 1 && $value <= 7 && !in_array($value, $repeatDays, true)) {
                        $repeatDays[] = $value;
                    } else {
                        $invalidRepeatDays = true;
                    }
                } else {
                    $invalidRepeatDays = true;
                }
            }
            sort($repeatDays);
        }
        return [
            'activityType' => is_scalar($input['activity_type'] ?? null) ? trim((string) $input['activity_type']) : '',
            'plannedDate' => is_scalar($input['planned_date'] ?? null) ? trim((string) $input['planned_date']) : '',
            'plannedTime' => is_scalar($input['planned_time'] ?? null) ? trim((string) $input['planned_time']) : '',
            'note' => is_scalar($input['note'] ?? null) ? trim((string) $input['note']) : '',
            'repeatFrequency' => $repeatFrequency,
            'invalidRepeatDays' => $invalidRepeatDays,
            'repeatDays' => $repeatDays,
            'repeatUntil' => is_scalar($input['repeat_until'] ?? null) ? trim((string) $input['repeat_until']) : '',
        ];
    }

    private function validateCalendarActivity(array $input, string $plantingDate, bool $isNew): array
    {
        $errors = [];
        if (!in_array($input['activityType'], ['watering', 'observation'], true)) {
            $errors[] = 'Choisissez une activité : arrosage ou suivi de croissance.';
        }
        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $input['plannedTime']) !== 1) {
            $errors[] = 'Choisissez une heure valide au format heures et minutes.';
        }
        if (!in_array($input['repeatFrequency'], ['once', 'daily', 'weekly'], true)) {
            $errors[] = 'Choisissez une fréquence de répétition valide.';
        }
        $isRepeating = $input['repeatFrequency'] !== 'once';
        if (!$this->validDate($input['plannedDate']) || $input['plannedDate'] < $plantingDate) {
            $errors[] = 'La date doit être valide et égale ou postérieure à la date de plantation.';
        } elseif ($isNew && $input['plannedDate'] < (new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis')))->format('Y-m-d')) {
            $errors[] = 'Choisissez une date à venir pour planifier une nouvelle activité.';
        }
        if ($this->length($input['note']) > 500) {
            $errors[] = 'La note ne peut pas dépasser 500 caractères.';
        }
        if ($input['repeatFrequency'] === 'weekly' && !$input['repeatDays']) {
            $errors[] = 'Sélectionnez au moins un jour de la semaine.';
        }
        if ($input['repeatFrequency'] === 'weekly' && $input['invalidRepeatDays']) {
            $errors[] = 'La sélection des jours de répétition est invalide.';
        }
        if ($isRepeating) {
            if (!$this->validDate($input['repeatUntil']) || $input['repeatUntil'] < $input['plannedDate']) {
                $errors[] = 'La date de fin de répétition doit être valide et postérieure ou égale à la première date.';
            } elseif ((new DateTimeImmutable($input['plannedDate'], new DateTimeZone('Africa/Tunis')))->diff(new DateTimeImmutable($input['repeatUntil'], new DateTimeZone('Africa/Tunis')))->days > 365) {
                $errors[] = 'Une répétition peut être planifiée sur une période maximale de 366 jours.';
            } elseif ($input['repeatFrequency'] === 'weekly' && !$this->hasOccurrenceOnSelectedDays($input['plannedDate'], $input['repeatUntil'], $input['repeatDays'])) {
                $errors[] = 'Aucune date ne correspond aux jours choisis dans la période.';
            }
        }
        return $errors;
    }

    private function hasOccurrenceOnSelectedDays(string $startDate, string $endDate, array $repeatDays): bool
    {
        $start = new DateTimeImmutable($startDate);
        $end = new DateTimeImmutable($endDate);
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            if (in_array((int) $date->format('N'), $repeatDays, true)) {
                return true;
            }
        }
        return false;
    }

    private function setCalendarActivityStatus(int $userId, string $status): void
    {
        $context = $this->calendarActionContext($userId);
        if ($context === null) {
            return;
        }
        [$plantationId] = $context;
        $activityId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $activity = $activityId ? $this->activityModel()->findForUser((int) $activityId, $userId) : null;
        if (!$activity || (int) $activity['plantationId'] !== $plantationId || $activity['status'] !== 'planned') {
            $this->setCalendarError('Cette activité prévue n’existe plus ou a déjà été terminée ou annulée.');
            $this->redirectToCalendar($plantationId);
        }
        if (!$this->activityModel()->setPlannedStatus((int) $activityId, $userId, $status)) {
            $this->setCalendarError('Le statut de cette activité n’a pas pu être modifié.');
        } else {
            $this->setFlash($status === 'completed' ? 'Activité marquée comme terminée.' : 'Activité annulée.');
        }
        $this->redirectToCalendar($plantationId);
    }

    private function calendarMonth(): DateTimeImmutable
    {
        $value = is_scalar($_GET['calendar_month'] ?? null) ? (string) $_GET['calendar_month'] : '';
        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            $month = DateTimeImmutable::createFromFormat('!Y-m-d', $value . '-01');
            if ($month !== false && $month->format('Y-m') === $value) {
                return $month;
            }
        }
        $today = new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis'));
        return $today->modify('first day of this month');
    }

    private function calendarSelectedDate(DateTimeImmutable $month): string
    {
        $date = is_scalar($_GET['calendar_date'] ?? null) ? (string) $_GET['calendar_date'] : '';
        if ($this->validDate($date) && substr($date, 0, 7) === $month->format('Y-m')) {
            return $date;
        }
        $today = new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis'));
        return $today->format('Y-m') === $month->format('Y-m')
            ? $today->format('Y-m-d')
            : $month->format('Y-m-01');
    }

    private function activityModel(): PlantationActivityModel
    {
        if ($this->activities === null) {
            if ($this->demoMode) {
                require_once __DIR__ . '/../Config/PlantationDemoConnection.php';
                $this->activities = new PlantationActivityModel(PlantationDemoConnection::getConnection());
            } else {
                $this->activities = new PlantationActivityModel();
            }
        }
        return $this->activities;
    }

    private function setCalendarError(string $message): void
    {
        $_SESSION['plantation_calendar_error'] = $message;
    }

    private function takeCalendarError(): ?string
    {
        $message = $_SESSION['plantation_calendar_error'] ?? null;
        unset($_SESSION['plantation_calendar_error']);
        return is_string($message) ? $message : null;
    }

    private function redirectToCalendar(int $plantationId): never
    {
        if ($plantationId < 1) {
            $this->redirect($this->frontEntryPoint() . '?action=plantations');
        }
        $month = is_scalar($_POST['calendar_month'] ?? null) ? (string) $_POST['calendar_month'] : '';
        $monthQuery = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? '&calendar_month=' . $month : '';
        $date = is_scalar($_POST['calendar_date'] ?? null) ? (string) $_POST['calendar_date'] : '';
        $dateQuery = $this->validDate($date) ? '&calendar_date=' . $date : '';
        $this->redirect($this->frontEntryPoint() . '?action=plantation_show&id=' . $plantationId . $monthQuery . $dateQuery . '#plantation-calendar');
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

    private function storeReport(int $id, int $userId, bool $admin, array $plantation, array $suivis, bool $includePhoto = false): void
    {
        $key = $this->reportSessionKey($id, $userId, $admin);
        $state = $_SESSION[$key] ?? [];
        $state['report'] = $this->buildAutomaticReport($plantation, $suivis);
        $state['generatedAt'] = date(DATE_ATOM);
        $state['error'] = null;

        try {
            $photoPath = $includePhoto ? $this->latestPlantationPhotoPath($suivis) : null;
            if ($includePhoto && $photoPath === null) {
                throw new RuntimeException('Aucune photo locale de suivi valide n’est disponible pour cette plantation.');
            }
            $state['aiReport'] = (new PlantationReportAiService())->generate($plantation, $suivis, $photoPath);
            $state['aiGeneratedAt'] = date(DATE_ATOM);
            $state['aiError'] = null;
        } catch (Throwable $exception) {
            $state['aiError'] = $exception->getMessage();
        }

        $_SESSION[$key] = $state;
    }

    private function latestPlantationPhotoPath(array $suivis): ?string
    {
        $uploadDirectory = realpath(dirname(__DIR__) . '/uploads/plantation_suivi');
        if ($uploadDirectory === false) {
            return null;
        }

        foreach ($suivis as $suivi) {
            $photo = trim((string) ($suivi['photo'] ?? ''));
            if ($photo === '' || filter_var($photo, FILTER_VALIDATE_URL)) {
                continue;
            }
            $photoName = basename(str_replace('\\', '/', $photo));
            if ($photoName === '' || $photoName === '.' || $photoName === '..') {
                continue;
            }
            $photoPath = realpath($uploadDirectory . DIRECTORY_SEPARATOR . $photoName);
            if ($photoPath === false || !is_file($photoPath)) {
                continue;
            }
            $prefix = rtrim($uploadDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (strncasecmp($photoPath, $prefix, strlen($prefix)) === 0) {
                return $photoPath;
            }
        }
        return null;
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
        return $this->demoMode ? 'plantation-demo.php' : 'plantations.php';
    }

    private function adminEntryPoint(): string
    {
        return $this->demoMode ? 'plantation-demo-backoffice.php' : 'plantations.php';
    }

    private function notFound(bool $admin = false): void
    {
        http_response_code(404);
        $this->render('not_found.php', [], 'Introuvable | Taam Bledi', $admin ? 'plantations' : 'dashboard', $admin);
    }

    private function render(string $view, array $data, string $title, string $activePage = 'dashboard', bool $admin = false): void
    {
        $data['entryPoint'] = $admin ? $this->adminEntryPoint() : $this->frontEntryPoint();
        $data['adminMode'] = $admin;
        $data['moduleAssetPrefix'] = $this->demoMode
            ? 'View/FrontOffice/assets/'
            : ($admin ? '../FrontOffice/assets/' : 'assets/');
        $data['photoBasePath'] = $this->demoMode ? './' : '../../';
        $data['frontAssetPath'] = $this->demoMode ? 'View/FrontOffice/assets/' : 'assets/';
        $data['frontPagePath'] = $this->demoMode ? 'View/FrontOffice/' : '';
        $data['backOfficeAssetPath'] = $this->demoMode ? 'View/BackOffice/' : '';
        $data['backOfficePagePath'] = $this->demoMode ? 'View/BackOffice/' : '';
        $data['frontOfficePagePath'] = $this->demoMode ? 'View/FrontOffice/' : '../FrontOffice/';
        $data['backOfficeHomeUrl'] = $this->demoMode
            ? $this->adminEntryPoint() . '?action=admin_plantations'
            : 'dashboard.php';
        $data['displayName'] = $this->demoMode ? 'Administration' : null;
        $data['moduleAssets'] = true;
        extract($data, EXTR_SKIP);
        $viewDirectory = $admin ? 'View/BackOffice/PlantationSuivi' : 'View/FrontOffice/PlantationSuivi';
        ob_start();
        require __DIR__ . '/../' . $viewDirectory . '/' . basename($view);
        $content = (string) ob_get_clean();

        if ($admin) {
            require __DIR__ . '/../View/BackOffice/base.php';
            return;
        }

        require __DIR__ . '/../View/FrontOffice/base.php';
    }
}
