<?php
require_once __DIR__ . '/Store.php';

// Suggestions, bugs and plantation tips sent from the public site
class Feedback
{
    public const TYPES = ['suggestion', 'bug', 'autre', 'astuce'];

    public static function all(): array
    {
        $rows = Store::all('feedback');
        usort($rows, fn($a, $b) => strcmp($b['date'], $a['date']));
        return $rows;
    }

    public static function add(string $type, string $message, string $email, string $lang): void
    {
        $rows = Store::all('feedback');
        $rows[] = [
            'idFeedback' => Store::nextId('feedback', 'idFeedback'),
            'type'       => $type,
            'message'    => $message,
            'email'      => $email,
            'lang'       => $lang,
            'date'       => date('Y-m-d H:i:s'),
        ];
        Store::replace('feedback', $rows);
    }

    public static function delete(int $id): void
    {
        Store::replace('feedback', array_filter(
            Store::all('feedback'),
            fn($r) => (int)$r['idFeedback'] !== $id
        ));
    }
}
