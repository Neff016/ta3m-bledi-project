<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/config.php';

final class PlantationModel
{
    private PDO $db;
    private bool $demoMode;

    public function __construct(?PDO $db = null, bool $demoMode = false)
    {
        $this->db = $db ?? config::getConnexion();
        $this->demoMode = $demoMode;
    }

    public function varieties(): array
    {
        $sql = $this->demoMode
            ? 'SELECT idVariete, nom FROM varietes ORDER BY nom'
            : 'SELECT id AS idVariete, name AS nom FROM varieties ORDER BY name';
        return $this->db->query($sql)->fetchAll();
    }

    public function countVarieties(): int
    {
        $table = $this->demoMode ? 'varietes' : 'varieties';
        return (int) $this->db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
    }

    public function trackingSummaryForUser(int $userId): array
    {
        return $this->trackingSummary('WHERE p.user_id = :user AND p.owner_verified = 1', ['user' => $userId]);
    }

    public function trackingSummaryAll(): array
    {
        return $this->trackingSummary('', []);
    }

    private function trackingSummary(string $where, array $parameters): array
    {
        $sql = 'SELECT COUNT(p.id) AS plantations, '
            . "COALESCE(SUM(CASE WHEN COALESCE(latest.condition_state, latest.etat) = 'Bon' THEN 1 ELSE 0 END), 0) AS bon, "
            . "COALESCE(SUM(CASE WHEN COALESCE(latest.condition_state, latest.etat) = 'Moyen' THEN 1 ELSE 0 END), 0) AS moyen, "
            . "COALESCE(SUM(CASE WHEN COALESCE(latest.condition_state, latest.etat) = 'À surveiller' THEN 1 ELSE 0 END), 0) AS surveiller "
            . 'FROM plantations p LEFT JOIN suivis latest ON latest.id = ('
            . 'SELECT s.id FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) ' . $where;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);
        return $stmt->fetch() ?: ['plantations' => 0, 'bon' => 0, 'moyen' => 0, 'surveiller' => 0];
    }

    private function selectSql(bool $includeOwner = false): string
    {
        $varietiesTable = $this->demoMode ? 'varietes' : 'varieties';
        $varietyId = $this->demoMode ? 'idVariete' : 'id';
        $varietyName = $this->demoMode ? 'nom' : 'name';
        $ownerColumn = '';
        $ownerJoin = '';
        if ($includeOwner && $this->demoMode) {
            $ownerColumn = ", CASE WHEN p.user_id IS NULL THEN 'Non attribuee' ELSE 'Agriculteur' END AS username";
        } elseif ($includeOwner) {
            $ownerColumn = ", CASE WHEN p.user_id IS NULL THEN 'Non attribuee' ELSE COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(u.prenom, ''), NULLIF(u.nom, '')), ''), CONCAT('Utilisateur #', p.user_id)) END AS username";
            $ownerJoin = ' LEFT JOIN utilisateur u ON u.id = p.user_id';
        }

        return 'SELECT p.id AS idPlantation, p.name AS nom, COALESCE(p.address, p.region) AS adresse, '
            . 'p.latitude, p.longitude, p.surface, p.type_support AS typeSupport, '
            . 'p.planted_date AS dateCreation, p.user_id AS idUtilisateur, p.variety_id AS idVariete, '
            . 'COALESCE(v.' . $varietyName . ', p.variety) AS varieteNom, p.status, '
            . '(SELECT COALESCE(s.condition_state, s.etat) FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS etatActuel, '
            . '(SELECT s.stage FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS stadeActuel, '
            . '(SELECT s.height_cm FROM suivis s WHERE s.plantation_id = p.id AND s.height_cm IS NOT NULL ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS hauteurActuelle, '
            . '(SELECT s.photo FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS photoActuelle, '
            . '(SELECT s.followup_date FROM suivis s WHERE s.plantation_id = p.id '
            . 'ORDER BY s.followup_date DESC, s.id DESC LIMIT 1) AS dernierSuivi, '
            . '(SELECT COUNT(*) FROM suivis s WHERE s.plantation_id = p.id) AS nombreSuivis' . $ownerColumn
            . ' FROM plantations p LEFT JOIN ' . $varietiesTable . ' v ON v.' . $varietyId . ' = p.variety_id'
            . $ownerJoin;
    }

    public function all(): array
    {
        return $this->db->query($this->selectSql(true) . ' ORDER BY p.planted_date DESC, p.id DESC')->fetchAll();
    }

    public function allForUser(int $userId): array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE p.user_id = :user AND p.owner_verified = 1 ORDER BY p.planted_date DESC, p.id DESC');
        $stmt->execute(['user' => $userId]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->selectSql(true) . ' WHERE p.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE p.id = :id AND p.user_id = :user AND p.owner_verified = 1 LIMIT 1');
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data, ?int $userId = null): bool
    {
        $parameters = $this->parameters($data, $userId);
        $parameters['varietyName'] = $this->varietyName($data);
        $stmt = $this->db->prepare(
            'INSERT INTO plantations (user_id, owner_verified, name, variety, region, surface, planted_date, address, latitude, longitude, type_support, variety_id) '
            . 'VALUES (:user, :verified, :nom, :varietyName, :region, :surface, :dateCreation, :adresse, :latitude, :longitude, :typeSupport, :variete)'
        );
        return $stmt->execute($parameters);
    }

    public function updateById(int $id, array $data, ?int $userId = null): bool
    {
        $parameters = $this->parameters($data, null);
        unset($parameters['user'], $parameters['verified']);
        $parameters['id'] = $id;
        $parameters['varietyName'] = $this->varietyName($data);
        $sql = 'UPDATE plantations SET name = :nom, variety = :varietyName, region = :region, surface = :surface, '
            . 'planted_date = :dateCreation, address = :adresse, latitude = :latitude, longitude = :longitude, '
            . 'type_support = :typeSupport, variety_id = :variete WHERE id = :id';
        if ($userId !== null) {
            $sql .= ' AND user_id = :owner AND owner_verified = 1';
            $parameters['owner'] = $userId;
        }
        return $this->db->prepare($sql)->execute($parameters);
    }

    public function deleteById(int $id, ?int $userId = null): bool
    {
        $sql = 'DELETE FROM plantations WHERE id = :id';
        $parameters = ['id' => $id];
        if ($userId !== null) {
            $sql .= ' AND user_id = :owner AND owner_verified = 1';
            $parameters['owner'] = $userId;
        }
        return $this->db->prepare($sql)->execute($parameters);
    }

    private function parameters(array $data, ?int $userId): array
    {
        return [
            'nom' => $data['nom'],
            'adresse' => $data['adresse'],
            'region' => $data['adresse'],
            'latitude' => $data['latitude'] === '' ? null : $data['latitude'],
            'longitude' => $data['longitude'] === '' ? null : $data['longitude'],
            'surface' => $data['surface'],
            'typeSupport' => $data['typeSupport'],
            'dateCreation' => $data['dateCreation'],
            'user' => $userId,
            'verified' => $userId === null ? 0 : 1,
            'variete' => in_array($data['idVariete'], ['', '__autre__'], true) ? null : (int) $data['idVariete'],
        ];
    }

    private function varietyName(array $data): string
    {
        $varietyId = (string) $data['idVariete'];
        if ($varietyId === '__autre__') {
            return trim((string) ($data['cultureAutre'] ?? ''));
        }
        if ($varietyId === '') {
            return 'Non precisee';
        }
        $sql = $this->demoMode
            ? 'SELECT nom FROM varietes WHERE idVariete = :id LIMIT 1'
            : 'SELECT name FROM varieties WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => (int) $varietyId]);
        return (string) ($stmt->fetchColumn() ?: 'Non precisee');
    }
}