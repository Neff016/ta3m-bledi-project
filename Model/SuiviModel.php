<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/PlantationDemoDatabase.php';

final class SuiviModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true
            ? PlantationDemoDatabase::getConnexion()
            : config::getConnexion();
    }

    private function selectSql(): string
    {
        $username = defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true
            ? "'Compte local'"
            : "CASE WHEN p.user_id IS NULL THEN 'Non attribuee' ELSE COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(u.prenom, ''), NULLIF(u.nom, '')), ''), CONCAT('Utilisateur #', p.user_id)) END";
        $userJoin = defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true
            ? ''
            : ' LEFT JOIN utilisateur u ON u.id = p.user_id';

        return 'SELECT s.id AS idSuivi, s.plantation_id AS idPlantation, s.followup_date AS dateSuivi, '
            . 's.stage AS stade, '
            . ($this->isDemoMode() ? 's.height_cm AS hauteurCm, ' : 'NULL AS hauteurCm, ')
            . 's.photo, s.etat, s.condition_state AS etatNormalise, s.arrosage, s.observation, s.diagnosticIA, p.name AS plantationNom, '
            . $username . ' AS username '
            . 'FROM suivis s JOIN plantations p ON p.id = s.plantation_id' . $userJoin;
    }

    public function countHeightMeasurementsForUser(int $userId): int
    {
        if (!$this->isDemoMode()) {
            return 0;
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM suivis s JOIN plantations p ON p.id = s.plantation_id '
            . 'WHERE p.user_id = :user AND p.owner_verified = 1 AND s.height_cm IS NOT NULL'
        );
        $stmt->execute(['user' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function countAllHeightMeasurements(): int
    {
        if (!$this->isDemoMode()) {
            return 0;
        }
        return (int) $this->db->query('SELECT COUNT(*) FROM suivis WHERE height_cm IS NOT NULL')->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM suivis')->fetchColumn();
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM suivis s JOIN plantations p ON p.id = s.plantation_id '
            . 'WHERE p.user_id = :user AND p.owner_verified = 1'
        );
        $stmt->execute(['user' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function plantationOverviewForUser(int $userId, string $search = '', string $state = ''): array
    {
        $latestState = '(SELECT COALESCE(s.condition_state, s.etat) FROM suivis s '
            . 'WHERE s.plantation_id = p.id ORDER BY s.followup_date DESC, s.id DESC LIMIT 1)';
        $sql = 'SELECT p.id AS idPlantation, p.name AS nom, COALESCE(p.address, p.region) AS adresse, '
            . 'p.surface, p.planted_date AS dateCreation, p.type_support AS typeSupport, '
            . 'COALESCE(v.nom, p.variety) AS varieteNom, '
            . $latestState . ' AS etatActuel, '
            . '(SELECT s.stage FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS stadeActuel, '
            . ($this->isDemoMode()
                ? '(SELECT s.height_cm FROM suivis s WHERE s.plantation_id = p.id AND s.height_cm IS NOT NULL ORDER BY s.followup_date DESC, s.id DESC LIMIT 1)'
                : 'NULL') . ' AS hauteurActuelle, '
            . '(SELECT s.followup_date FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS dernierSuivi, '
            . '(SELECT s.photo FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS photoActuelle, '
            . '(SELECT COUNT(*) FROM suivis s WHERE s.plantation_id = p.id) AS nombreSuivis '
            . 'FROM plantations p LEFT JOIN varietes v ON v.idVariete = p.variety_id '
            . 'WHERE p.user_id = :user AND p.owner_verified = 1';
        $parameters = ['user' => $userId];

        if ($search !== '') {
            $sql .= ' AND p.name LIKE :search';
            $parameters['search'] = '%' . $search . '%';
        }
        if ($state !== '') {
            $sql .= ' AND ' . $latestState . ' = :state';
            $parameters['state'] = $state;
        }

        $stmt = $this->db->prepare($sql . ' ORDER BY p.name, p.id');
        $stmt->execute($parameters);
        return $stmt->fetchAll();
    }

    public function statsForPlantation(int $plantationId, ?int $userId = null): array
    {
        $sql = 'SELECT COUNT(s.id) AS totalSuivis, MAX(s.followup_date) AS dernierSuivi, '
            . "COALESCE(SUM(CASE WHEN COALESCE(s.condition_state, s.etat) = 'Bon' THEN 1 ELSE 0 END), 0) AS bon, "
            . "COALESCE(SUM(CASE WHEN COALESCE(s.condition_state, s.etat) = 'Moyen' THEN 1 ELSE 0 END), 0) AS moyen, "
            . "COALESCE(SUM(CASE WHEN COALESCE(s.condition_state, s.etat) = 'À surveiller' THEN 1 ELSE 0 END), 0) AS surveiller "
            . 'FROM suivis s JOIN plantations p ON p.id = s.plantation_id WHERE p.id = :plantation';
        $parameters = ['plantation' => $plantationId];
        if ($userId !== null) {
            $sql .= ' AND p.user_id = :user AND p.owner_verified = 1';
            $parameters['user'] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);
        return $stmt->fetch() ?: ['totalSuivis' => 0, 'dernierSuivi' => null, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0];
    }

    public function forPlantation(int $plantationId, ?int $userId = null): array
    {
        $sql = $this->selectSql() . ' WHERE s.plantation_id = :plantation';
        $parameters = ['plantation' => $plantationId];
        if ($userId !== null) {
            $sql .= ' AND p.user_id = :user AND p.owner_verified = 1';
            $parameters['user'] = $userId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY s.followup_date DESC, s.id DESC');
        $stmt->execute($parameters);
        return $stmt->fetchAll();
    }

    public function all(): array
    {
        return $this->db->query(
            $this->selectSql() . " ORDER BY s.followup_date DESC, s.id DESC"
        )->fetchAll();
    }

    public function allForUser(int $userId): array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE p.user_id = :user AND p.owner_verified = 1 ORDER BY s.followup_date DESC, s.id DESC');
        $stmt->execute(['user' => $userId]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE s.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE s.id = :id AND p.user_id = :user AND p.owner_verified = 1 LIMIT 1');
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data, int $plantationId, ?int $userId = null): bool
    {
        $heightColumn = $this->isDemoMode() ? ', height_cm' : '';
        $heightValue = $this->isDemoMode() ? ', :hauteurCm' : '';
        $sql = 'INSERT INTO suivis (plantation_id, user_id, followup_date, stage, condition_state, observation, photo, etat, arrosage, diagnosticIA' . $heightColumn . ') '
            . 'SELECT p.id, p.user_id, :dateSuivi, :stade, :conditionState, :observation, :photo, :etat, :arrosage, :diagnosticIA' . $heightValue . ' '
            . 'FROM plantations p WHERE p.id = :plantation';
        $parameters = $this->parameters($data, $plantationId);
        if ($userId !== null) {
            $sql .= ' AND p.user_id = :owner AND p.owner_verified = 1';
            $parameters['owner'] = $userId;
        }
        $parameters['conditionState'] = $this->conditionState($data['etat']);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);
        return $stmt->rowCount() === 1;
    }

    public function updateById(int $id, array $data, int $plantationId, ?int $userId = null): bool
    {
        $heightUpdate = $this->isDemoMode() ? ', height_cm = :hauteurCm' : '';
        $sql = 'UPDATE suivis SET followup_date = :dateSuivi, stage = :stade, photo = :photo, etat = :etat, '
            . 'condition_state = :conditionState, arrosage = :arrosage, observation = :observation, '
            . 'diagnosticIA = :diagnosticIA' . $heightUpdate . ' WHERE id = :id AND plantation_id = :plantation';
        $parameters = $this->parameters($data, $plantationId);
        $parameters['id'] = $id;
        $parameters['conditionState'] = $this->conditionState($data['etat']);
        if ($userId !== null) {
            $sql .= ' AND EXISTS (SELECT 1 FROM plantations p WHERE p.id = suivis.plantation_id AND p.user_id = :owner AND p.owner_verified = 1)';
            $parameters['owner'] = $userId;
        }
        return $this->db->prepare($sql)->execute($parameters);
    }

    public function deleteById(int $id, ?int $userId = null): bool
    {
        if ($userId === null) {
            return $this->db->prepare('DELETE FROM suivis WHERE id = :id')->execute(['id' => $id]);
        }
        $stmt = $this->db->prepare(
            'DELETE s FROM suivis s JOIN plantations p ON p.id = s.plantation_id WHERE s.id = :id AND p.user_id = :user AND p.owner_verified = 1'
        );
        return $stmt->execute(['id' => $id, 'user' => $userId]);
    }

    private function parameters(array $data, int $plantationId): array
    {
        $parameters = [
            'dateSuivi' => $data['dateSuivi'],
            'stade' => $data['stade'] ?? '',
            'photo' => $data['photo'],
            'etat' => $data['etat'],
            'arrosage' => $data['arrosage'],
            'observation' => $data['observation'],
            'diagnosticIA' => $data['diagnosticIA'],
            'plantation' => $plantationId,
        ];
        if ($this->isDemoMode()) {
            $parameters['hauteurCm'] = ($data['hauteurCm'] ?? '') === '' ? null : $data['hauteurCm'];
        }
        return $parameters;
    }

    private function isDemoMode(): bool
    {
        return defined('PLANTATION_DEMO_MODE') && PLANTATION_DEMO_MODE === true;
    }

    private function conditionState(string $etat): string
    {
        $value = function_exists('mb_strtolower') ? mb_strtolower($etat, 'UTF-8') : strtolower($etat);
        if (str_contains($value, 'surveill') || str_contains($value, 'maladie') || str_contains($value, 'attention')) {
            return 'À surveiller';
        }
        if (str_contains($value, 'moyen') || str_contains($value, 'stress') || str_contains($value, 'eau')) {
            return 'Moyen';
        }
        return 'Bon';
    }
}