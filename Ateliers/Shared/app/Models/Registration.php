<?php
declare(strict_types=1);

class Registration
{
    public function forUser(int $userId): array
    {
        $stmt = db()->prepare('SELECT r.id AS registration_id, r.created_at, r.status AS registration_status, w.* FROM registrations r JOIN workshops w ON w.id = r.workshop_id WHERE r.user_id = ? ORDER BY w.workshop_date ASC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function register(int $userId, int $workshopId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, capacity, status, workshop_date FROM workshops WHERE id = ? FOR UPDATE');
            $stmt->execute([$workshopId]);
            $workshop = $stmt->fetch();
            if (!$workshop || $workshop['status'] !== 'active' || $workshop['workshop_date'] < date('Y-m-d')) {
                throw new RuntimeException('Cet atelier n’est pas disponible.');
            }

            $stmt = $pdo->prepare('SELECT id, status FROM registrations WHERE user_id = ? AND workshop_id = ? FOR UPDATE');
            $stmt->execute([$userId, $workshopId]);
            $existing = $stmt->fetch();
            if ($existing && $existing['status'] === 'confirmed') {
                throw new RuntimeException('Tu es déjà inscrit à cet atelier.');
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'confirmed'");
            $stmt->execute([$workshopId]);
            if ((int) $stmt->fetchColumn() >= (int) $workshop['capacity']) {
                throw new RuntimeException('Désolé, cet atelier est complet.');
            }

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE registrations SET status = 'confirmed', created_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([(int) $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO registrations (user_id, workshop_id, status) VALUES (?, ?, 'confirmed')");
                $stmt->execute([$userId, $workshopId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function cancelForUser(int $registrationId, int $userId): void
    {
        $stmt = db()->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'confirmed'");
        $stmt->execute([$registrationId, $userId]);
    }

    public function all(int $workshopId = 0, string $status = '', string $search = '', string $from = '', string $to = ''): array
    {
        $where = [];
        $params = [];
        if ($workshopId > 0) { $where[] = 'r.workshop_id = ?'; $params[] = $workshopId; }
        if (in_array($status, ['confirmed', 'cancelled'], true)) { $where[] = 'r.status = ?'; $params[] = $status; }
        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR w.title LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }
        if ($this->isValidDate($from)) { $where[] = 'DATE(r.created_at) >= ?'; $params[] = $from; }
        if ($this->isValidDate($to)) { $where[] = 'DATE(r.created_at) <= ?'; $params[] = $to; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = db()->prepare('SELECT r.id AS registration_id, r.created_at, r.status AS registration_status, u.name, u.email, w.title AS workshop_title, w.workshop_date, w.location FROM registrations r JOIN users u ON u.id = r.user_id JOIN workshops w ON w.id = r.workshop_id ' . $whereSql . ' ORDER BY r.created_at DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cancel(int $id): void
    {
        $stmt = db()->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ? AND status = 'confirmed'");
        $stmt->execute([$id]);
    }

    public function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, ['confirmed', 'cancelled'], true)) {
            throw new InvalidArgumentException('Statut invalide.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Même ordre de verrouillage que register(): atelier puis inscription.
            $lookup = $pdo->prepare('SELECT workshop_id FROM registrations WHERE id = ?');
            $lookup->execute([$id]);
            $workshopId = $lookup->fetchColumn();
            if (!$workshopId) {
                throw new RuntimeException('Inscription introuvable.');
            }

            $workshopStmt = $pdo->prepare('SELECT capacity, status, workshop_date FROM workshops WHERE id = ? FOR UPDATE');
            $workshopStmt->execute([(int) $workshopId]);
            $workshop = $workshopStmt->fetch();
            $registrationStmt = $pdo->prepare('SELECT status FROM registrations WHERE id = ? AND workshop_id = ? FOR UPDATE');
            $registrationStmt->execute([$id, (int) $workshopId]);
            $registration = $registrationStmt->fetch();
            if (!$workshop || !$registration) {
                throw new RuntimeException('Inscription ou atelier introuvable.');
            }

            if ($status === 'confirmed' && $registration['status'] !== 'confirmed') {
                if ($workshop['status'] !== 'active' || $workshop['workshop_date'] < date('Y-m-d')) {
                    throw new RuntimeException('Impossible de confirmer une inscription pour un atelier passé ou indisponible.');
                }
                $count = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'confirmed'");
                $count->execute([(int) $workshopId]);
                if ((int) $count->fetchColumn() >= (int) $workshop['capacity']) {
                    throw new RuntimeException('Impossible de confirmer : l’atelier est complet.');
                }
            }

            $update = $pdo->prepare('UPDATE registrations SET status = ? WHERE id = ?');
            $update->execute([$status, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) return false;
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
