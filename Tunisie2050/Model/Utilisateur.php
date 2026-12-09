
<?php

require_once __DIR__ . '/Store.php';

// Utilisateur (Module 1 of the class diagram)
class Utilisateur
{
    public const ROLES = ['utilisateur', 'admin'];
    public const STATUTS = ['actif', 'bloqué'];

    public static function all(): array
    {
        return Store::all('utilisateurs');
    }

    public static function findById(int $id): ?array
    {
        foreach (self::all() as $u) {
            if ((int)$u['idUtilisateur'] === $id) {
                return $u;
            }
        }

        return null;
    }

    public static function findByEmail(string $email): ?array
    {
        foreach (self::all() as $u) {
            if (isset($u['email']) &&
                strcasecmp($u['email'], $email) === 0) {
                return $u;
            }
        }

        return null;
    }

    // Count active admins, optionally excluding one account
    public static function countActiveAdmins(int $exceptId = 0): int
    {
        $n = 0;

        foreach (self::all() as $u) {
            if (
                $u['role'] === 'admin' &&
                $u['statut'] === 'actif' &&
                (int)$u['idUtilisateur'] !== $exceptId
            ) {
                $n++;
            }
        }

        return $n;
    }

    // Server-side validation
    public static function validate(array $in, int $id = 0): array
    {
        $errors = [];

        $nom = $in['nom'] ?? '';
        $prenom = $in['prenom'] ?? '';
        $email = $in['email'] ?? '';
        $telephone = $in['telephone'] ?? '';
        $role = $in['role'] ?? '';
        $statut = $in['statut'] ?? '';
        $pwd = $in['motDePasse'] ?? '';

        // Name validation: 2 to 50 letters
        $namePattern = "/^\\p{L}[\\p{L} '\\-]{1,49}$/u";

        if (!preg_match($namePattern, $nom)) {
            $errors[] = 'Nom invalide (2 à 50 lettres).';
        }

        if (!preg_match($namePattern, $prenom)) {
            $errors[] = 'Prénom invalide (2 à 50 lettres).';
        }

        // Email validation
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {
            $errors[] = 'Adresse e-mail invalide.';
        } else {
            $other = self::findByEmail($email);

            if ($other && (int)$other['idUtilisateur'] !== $id) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        // Telephone validation
        if (
            $telephone !== '' &&
            !preg_match('/^\d{8}$/', $telephone)
        ) {
            $errors[] = 'Téléphone invalide (8 chiffres).';
        }

        // Role validation
        if (!in_array($role, self::ROLES, true)) {
            $errors[] = 'Rôle invalide.';
        }

        // Status validation
        if (!in_array($statut, self::STATUTS, true)) {
            $errors[] = 'Statut invalide.';
        }

        // Password validation
        if ($id === 0 && $pwd === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        } elseif (
            $pwd !== '' &&
            !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,72}$/', $pwd)
        ) {
            $errors[] = 'Mot de passe : 8 caractères minimum avec majuscule, minuscule et chiffre.';
        }

        return $errors;
    }

    // Save or update a user
    public static function save(array $row): void
    {
        $rows = self::all();
        $found = false;

        foreach ($rows as $k => $r) {
            if (
                (int)$r['idUtilisateur'] ===
                (int)$row['idUtilisateur']
            ) {
                $rows[$k] = $row;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $rows[] = $row;
        }

        Store::replace('utilisateurs', array_values($rows));
    }

    // Delete a user
    public static function delete(int $id): void
    {
        $rows = array_filter(
            self::all(),
            fn($u) => (int)$u['idUtilisateur'] !== $id
        );

        Store::replace('utilisateurs', array_values($rows));
    }

    // Generate the next user ID
    public static function nextId(): int
    {
        return Store::nextId('utilisateurs', 'idUtilisateur');
    }
}
