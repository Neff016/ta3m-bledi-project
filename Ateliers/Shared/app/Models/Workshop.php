<?php
declare(strict_types=1);

class Workshop
{
    /** Ateliers actifs, y compris les archives consultables. */
    public function publicCatalog(): array
    {
        $sql = "SELECT w.*, (w.capacity - COUNT(CASE WHEN r.status = 'confirmed' THEN r.id END)) AS places_left FROM workshops w LEFT JOIN registrations r ON r.workshop_id = w.id WHERE w.status = 'active' GROUP BY w.id ORDER BY (w.workshop_date < CURDATE()) ASC, w.workshop_date ASC, w.start_time ASC";
        return db()->query($sql)->fetchAll();
    }

    public function all(bool $activeOnly = true): array
    {
        $sql = "SELECT w.*, (w.capacity - COUNT(CASE WHEN r.status = 'confirmed' THEN r.id END)) AS places_left FROM workshops w LEFT JOIN registrations r ON r.workshop_id = w.id "
            . ($activeOnly ? "WHERE w.status = 'active' AND w.workshop_date >= CURDATE() " : '')
            . 'GROUP BY w.id ORDER BY w.workshop_date ASC, w.start_time ASC';
        return db()->query($sql)->fetchAll();
    }

    public function calendarEvents(bool $activeOnly = true, array $registeredIds = []): array
    {
        $events = [];
        $workshops = $this->all(false);
        if ($activeOnly) $workshops = array_values(array_filter($workshops, static fn($w) => $w['status'] === 'active'));
        foreach ($workshops as $w) {
            $events[] = [
                'id' => (int) $w['id'], 'title' => $w['title'], 'category' => $w['category'],
                'description' => $w['description'], 'date' => $w['workshop_date'],
                'time' => $w['start_time'], 'duration' => (int) $w['duration'],
                'location' => $w['location'], 'trainer' => $w['trainer'],
                'capacity' => (int) $w['capacity'], 'places_left' => max(0, (int) $w['places_left']),
                'icon' => $w['icon'], 'status' => $w['status'],
                'registered' => in_array((int) $w['id'], $registeredIds, true),
            ];
        }
        return $events;
    }

    public function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM workshops WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findAvailable(int $id): ?array
    {
        $stmt = db()->prepare("SELECT w.*, w.capacity - (SELECT COUNT(*) FROM registrations r WHERE r.workshop_id=w.id AND r.status='confirmed') AS places_left FROM workshops w WHERE w.id=? AND w.status='active'");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = db()->prepare('INSERT INTO workshops (title, category, description, workshop_date, start_time, duration, location, capacity, trainer, image, icon, status) VALUES (:title, :category, :description, :workshop_date, :start_time, :duration, :location, :capacity, :trainer, :image, :icon, :status)');
        $stmt->execute($data);
        return (int) db()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM workshops WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetchColumn()) throw new RuntimeException('Atelier introuvable.');

            $count = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'confirmed'");
            $count->execute([$id]);
            if ((int) $data['capacity'] < (int) $count->fetchColumn()) {
                throw new RuntimeException('La capacité ne peut pas être inférieure au nombre d’inscriptions confirmées.');
            }

            $data['id'] = $id;
            $stmt = $pdo->prepare('UPDATE workshops SET title=:title, category=:category, description=:description, workshop_date=:workshop_date, start_time=:start_time, duration=:duration, location=:location, capacity=:capacity, trainer=:trainer, image=:image, icon=:icon, status=:status WHERE id=:id');
            $stmt->execute($data);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = db()->prepare('DELETE FROM workshops WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function stats(): array
    {
        return [
            'workshops' => (int) db()->query('SELECT COUNT(*) FROM workshops')->fetchColumn(),
            'registrations' => (int) db()->query('SELECT COUNT(*) FROM registrations')->fetchColumn(),
            'confirmed' => (int) db()->query("SELECT COUNT(*) FROM registrations WHERE status = 'confirmed'")->fetchColumn(),
            'users' => (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
            'upcoming' => (int) db()->query("SELECT COUNT(*) FROM workshops WHERE workshop_date >= CURDATE() AND status = 'active'")->fetchColumn(),
            'full' => (int) db()->query("SELECT COUNT(*) FROM workshops w WHERE w.status = 'active' AND (SELECT COUNT(*) FROM registrations r WHERE r.workshop_id=w.id AND r.status='confirmed') >= w.capacity")->fetchColumn(),
        ];
    }

    public function dashboardCharts(): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = new DateTimeImmutable('first day of this month');
            $date = $date->modify('-' . $i . ' months');
            $months[$date->format('Y-m')] = ['label' => $date->format('m/Y'), 'value' => 0];
        }
        $rows = db()->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total FROM registrations WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY month_key")->fetchAll();
        foreach ($rows as $row) if (isset($months[$row['month_key']])) $months[$row['month_key']]['value'] = (int) $row['total'];

        $categories = db()->query('SELECT category AS label, COUNT(*) AS value FROM workshops GROUP BY category ORDER BY value DESC, label LIMIT 8')->fetchAll();
        $popular = db()->query("SELECT w.title AS label, COUNT(r.id) AS value FROM workshops w LEFT JOIN registrations r ON r.workshop_id=w.id AND r.status='confirmed' GROUP BY w.id ORDER BY value DESC, w.workshop_date LIMIT 6")->fetchAll();
        return ['months' => array_values($months), 'categories' => $categories, 'workshops' => $popular];
    }

    public function recommendations(int $userId): array
    {
        $stmt = db()->prepare("SELECT category, COUNT(*) AS n FROM registrations r JOIN workshops w ON w.id=r.workshop_id WHERE r.user_id=? AND r.status='confirmed' GROUP BY category ORDER BY n DESC");
        $stmt->execute([$userId]);
        $preferences = $stmt->fetchAll();
        $rank = [];
        foreach ($preferences as $i => $row) $rank[$row['category']] = count($preferences) - $i;
        $stmt = db()->prepare("SELECT workshop_id FROM registrations WHERE user_id=? AND status='confirmed'");
        $stmt->execute([$userId]);
        $registered = array_map('intval', array_column($stmt->fetchAll(), 'workshop_id'));
        $workshops = $this->all(true);
        $workshops = array_values(array_filter($workshops, static fn($w) => (int) $w['places_left'] > 0 && !in_array((int) $w['id'], $registered, true)));
        usort($workshops, static fn($a, $b) => (($rank[$b['category']] ?? 0) <=> ($rank[$a['category']] ?? 0)) ?: strcmp($a['workshop_date'], $b['workshop_date']));
        foreach ($workshops as &$workshop) {
            $workshop['recommendation_reason'] = isset($rank[$workshop['category']])
                ? 'Recommandé selon la catégorie de vos inscriptions précédentes : ' . $workshop['category'] . '.'
                : 'Atelier disponible à venir, sélectionné parmi les prochaines dates.';
        }
        unset($workshop);
        return array_slice($workshops, 0, 3);
    }
}
