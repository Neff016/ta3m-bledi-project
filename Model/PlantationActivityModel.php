<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/config.php';

final class PlantationActivityModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
    }

    public function tableIsAvailable(): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tableName'
        );
        $stmt->execute(['tableName' => 'plantation_activities']);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function plannedTimeColumnIsAvailable(): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tableName AND COLUMN_NAME = :columnName'
        );
        $stmt->execute(['tableName' => 'plantation_activities', 'columnName' => 'planned_time']);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function eventsForPlantation(
        int $plantationId,
        string $startDate,
        string $endDate,
        ?int $userId = null
    ): array {
        $events = [];
        $followupSql = 'SELECT s.id, s.followup_date, s.stage, COALESCE(s.condition_state, s.etat) AS plant_state, '
            . 's.arrosage, s.observation FROM suivis s '
            . 'JOIN plantations p ON p.id = s.plantation_id '
            . 'WHERE p.id = :plantation AND s.followup_date BETWEEN :startDate AND :endDate';
        $followupParameters = [
            'plantation' => $plantationId,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
        if ($userId !== null) {
            $followupSql .= ' AND p.user_id = :user AND p.owner_verified = 1';
            $followupParameters['user'] = $userId;
        }
        $followupSql .= ' ORDER BY s.followup_date, s.id';
        $followupStmt = $this->db->prepare($followupSql);
        $followupStmt->execute($followupParameters);

        foreach ($followupStmt->fetchAll() as $followup) {
            $events[] = [
                'id' => (int) $followup['id'],
                'type' => 'followup',
                'date' => (string) $followup['followup_date'],
                'title' => 'Suivi effectué',
                'details' => trim(implode(' · ', array_filter([
                    (string) ($followup['stage'] ?? ''),
                    (string) ($followup['plant_state'] ?? ''),
                    (string) ($followup['observation'] ?? ''),
                ]))),
                'status' => 'completed',
            ];

            $watering = trim((string) ($followup['arrosage'] ?? ''));
            if ($this->wasWatered($watering)) {
                $events[] = [
                    'id' => (int) $followup['id'],
                    'type' => 'watering',
                    'date' => (string) $followup['followup_date'],
                    'title' => 'Arrosage enregistré',
                    'details' => $watering,
                    'status' => 'completed',
                ];
            }
        }

        if (!$this->tableIsAvailable()) {
            return $events;
        }

        $plannedTimeSelect = $this->plannedTimeColumnIsAvailable() ? 'a.planned_time' : 'NULL';
        $activitySql = 'SELECT a.id, a.activity_type, a.planned_date, ' . $plannedTimeSelect . ' AS planned_time, '
            . 'a.repeat_days, a.repeat_until, a.status, a.note '
            . 'FROM plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'WHERE p.id = :plantation AND a.planned_date BETWEEN :startDate AND :endDate';
        $activityParameters = [
            'plantation' => $plantationId,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
        if ($userId !== null) {
            $activitySql .= ' AND p.user_id = :user AND p.owner_verified = 1';
            $activityParameters['user'] = $userId;
        }
        $activitySql .= ' ORDER BY a.planned_date, a.id';
        $activityStmt = $this->db->prepare($activitySql);
        $activityStmt->execute($activityParameters);

        foreach ($activityStmt->fetchAll() as $activity) {
            $type = (string) $activity['activity_type'];
            $events[] = [
                'id' => (int) $activity['id'],
                'type' => $type,
                'date' => (string) $activity['planned_date'],
                'time' => $activity['planned_time'] !== null ? substr((string) $activity['planned_time'], 0, 5) : '',
                'repeatDays' => $activity['repeat_days'] !== null ? (string) $activity['repeat_days'] : '',
                'repeatUntil' => $activity['repeat_until'] !== null ? (string) $activity['repeat_until'] : '',
                'title' => $type === 'watering' ? 'Arrosage planifié' : 'Observation planifiée',
                'details' => (string) ($activity['note'] ?? ''),
                'status' => (string) $activity['status'],
            ];
        }

        usort($events, static function (array $left, array $right): int {
            return [$left['date'], $left['time'] ?? '', $left['type'], $left['id']] <=> [$right['date'], $right['time'] ?? '', $right['type'], $right['id']];
        });

        return $events;
    }

    public function nextPlannedWatering(int $plantationId, string $fromDate, ?int $userId = null): ?array
    {
        if (!$this->tableIsAvailable() || !$this->plannedTimeColumnIsAvailable()) {
            return null;
        }
        $sql = 'SELECT a.planned_date AS date, a.planned_time AS time, a.repeat_days AS repeatDays, a.repeat_until AS repeatUntil '
            . 'FROM plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'WHERE p.id = :plantation AND a.activity_type = \'watering\' AND a.status = \'planned\' '
            . 'AND a.planned_date >= :fromDate';
        $parameters = ['plantation' => $plantationId, 'fromDate' => $fromDate];
        if ($userId !== null) {
            $sql .= ' AND p.user_id = :user AND p.owner_verified = 1';
            $parameters['user'] = $userId;
        }
        $sql .= ' ORDER BY a.planned_date, a.planned_time, a.id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);
        $watering = $stmt->fetch();
        if (!$watering) {
            return null;
        }
        return [
            'date' => (string) $watering['date'],
            'time' => substr((string) ($watering['time'] ?? ''), 0, 5),
            'repeatDays' => (string) ($watering['repeatDays'] ?? ''),
            'repeatUntil' => (string) ($watering['repeatUntil'] ?? ''),
        ];
    }

    public function createOccurrences(
        int $plantationId,
        int $userId,
        string $activityType,
        string $startDate,
        string $plannedTime,
        string $note,
        string $repeatFrequency,
        array $repeatDays,
        ?string $repeatUntil
    ): int {
        $dates = [$startDate];
        $seriesId = null;

        if ($repeatFrequency !== 'once' && $repeatUntil !== null) {
            $seriesId = bin2hex(random_bytes(16));
            $dates = [];
            $start = new DateTimeImmutable($startDate);
            $end = new DateTimeImmutable($repeatUntil);
            $daysToRepeat = $repeatFrequency === 'daily' ? [1, 2, 3, 4, 5, 6, 7] : $repeatDays;
            for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
                if (in_array((int) $date->format('N'), $daysToRepeat, true)) {
                    $dates[] = $date->format('Y-m-d');
                }
            }
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO plantation_activities '
                . '(plantation_id, activity_type, planned_date, planned_time, status, note, series_id, repeat_days, repeat_until) '
                . 'SELECT p.id, :activityType, :activityDate, :plannedTime, \'planned\', :note, :seriesId, :repeatDays, :repeatUntil '
                . 'FROM plantations p WHERE p.id = :plantation AND p.user_id = :user '
                . 'AND p.owner_verified = 1 AND p.planted_date <= :checkDate'
            );
            $created = 0;
            foreach ($dates as $date) {
                $stmt->execute([
                    'activityType' => $activityType,
                    'activityDate' => $date,
                    'plannedTime' => $plannedTime,
                    'note' => $note !== '' ? $note : null,
                    'seriesId' => $seriesId,
                    'repeatDays' => $repeatFrequency === 'daily' ? 'daily' : ($repeatDays ? implode(',', $repeatDays) : null),
                    'repeatUntil' => $repeatFrequency !== 'once' ? $repeatUntil : null,
                    'plantation' => $plantationId,
                    'user' => $userId,
                    'checkDate' => $date,
                ]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('La plantation n’est plus accessible ou une date précède sa création.');
                }
                $created++;
            }
            $this->db->commit();
            return $created;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.id, a.plantation_id AS plantationId, a.activity_type AS activityType, '
            . 'a.planned_date AS plannedDate, a.planned_time AS plannedTime, a.status, a.note, a.series_id AS seriesId '
            . 'FROM plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'WHERE a.id = :id AND p.user_id = :user AND p.owner_verified = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function updatePlannedOccurrence(
        int $id,
        int $userId,
        string $activityType,
        string $plannedDate,
        string $plannedTime,
        string $note
    ): bool {
        $stmt = $this->db->prepare(
            'UPDATE plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'SET a.activity_type = :activityType, a.planned_date = :activityDate, a.planned_time = :plannedTime, a.note = :note, '
            . 'a.series_id = NULL, a.repeat_days = NULL, a.repeat_until = NULL '
            . 'WHERE a.id = :id AND a.status = \'planned\' AND p.user_id = :user AND p.owner_verified = 1 '
            . 'AND p.planted_date <= :checkDate'
        );
        $stmt->execute([
            'activityType' => $activityType,
            'activityDate' => $plannedDate,
            'plannedTime' => $plannedTime,
            'note' => $note !== '' ? $note : null,
            'id' => $id,
            'user' => $userId,
            'checkDate' => $plannedDate,
        ]);
        if ($stmt->rowCount() === 1) {
            return true;
        }

        $check = $this->db->prepare(
            'SELECT COUNT(*) FROM plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'WHERE a.id = :id AND a.activity_type = :activityType AND a.planned_date = :plannedDate '
            . 'AND a.planned_time = :plannedTime AND a.status = \'planned\' AND a.note <=> :note '
            . 'AND p.user_id = :user AND p.owner_verified = 1'
        );
        $check->execute([
            'id' => $id,
            'activityType' => $activityType,
            'plannedDate' => $plannedDate,
            'plannedTime' => $plannedTime,
            'note' => $note !== '' ? $note : null,
            'user' => $userId,
        ]);
        return (int) $check->fetchColumn() === 1;
    }

    public function setPlannedStatus(int $id, int $userId, string $status): bool
    {
        if (!in_array($status, ['completed', 'cancelled'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE plantation_activities a JOIN plantations p ON p.id = a.plantation_id '
            . 'SET a.status = :status WHERE a.id = :id AND a.status = \'planned\' '
            . 'AND p.user_id = :user AND p.owner_verified = 1'
        );
        $stmt->execute(['status' => $status, 'id' => $id, 'user' => $userId]);
        return $stmt->rowCount() === 1;
    }

    private function wasWatered(string $value): bool
    {
        $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
        if ($value === '' || in_array($value, ['non', 'no', '0'], true)) {
            return false;
        }
        return str_contains($value, 'oui')
            || preg_match('/\d+(?:[.,]\d+)?\s*(?:l|litre|litres)\b/u', $value) === 1;
    }
}
