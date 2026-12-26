<?php
declare(strict_types=1);

namespace Controllers;

final class Upload
{
    private const MAX_SIZE = 5 * 1024 * 1024;
    // Type MIME réel (détecté par finfo) => extension du fichier enregistré
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    // Extensions acceptées dans le nom envoyé par l'utilisateur
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public static function dir(): string
    {
        return __DIR__ . '/../uploads/annonces/';
    }

    public static function save(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException(self::errorMessage($error));
        }

        // Fichier issu d'un vrai envoi de formulaire
        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || !is_uploaded_file($tmp)) {
            throw new \InvalidArgumentException(t('upload.failed'));
        }

        if (!is_int($file['size'] ?? null) || $file['size'] > self::MAX_SIZE || filesize($tmp) > self::MAX_SIZE) {
            throw new \InvalidArgumentException(t('upload.too_big'));
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONS, true)) {
            throw new \InvalidArgumentException(t('upload.bad_format'));
        }

        // Type MIME lu dans le contenu, pas dans le nom
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!is_string($mime) || !isset(self::TYPES[$mime]) || getimagesize($tmp) === false) {
            throw new \InvalidArgumentException(t('upload.bad_format'));
        }
        if (!is_dir(self::dir())) {
            mkdir(self::dir(), 0775, true);
        }
        // Nom aléatoire, extension déduite du type MIME
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($tmp, self::dir() . $name)) {
            throw new \InvalidArgumentException(t('upload.not_saved'));
        }
        return $name;
    }

    /**
     * Vrai si $name est un simple nom de fichier (protection path traversal). Refuse aussi les fichiers cachés
     * (.htaccess, .gitkeep).
     */
    public static function isSafeName(string $name): bool
    {
        return $name !== '' && basename($name) === $name && $name[0] !== '.';
    }

    /** Chemin de la photo, ou null si le nom est refusé ou le fichier absent. */
    public static function path(string $name): ?string
    {
        if (!self::isSafeName($name)) {
            return null;
        }
        $path = realpath(self::dir() . $name); // chemin réel, sans « .. »
        return $path !== false && is_file($path) ? $path : null;
    }

    /** Supprime une photo si son nom est valide. */
    public static function delete(string $name): void
    {
        $path = self::path($name);
        if ($path !== null) {
            unlink($path);
        }
    }

    private static function errorMessage(mixed $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => t('upload.over_limit'),
            UPLOAD_ERR_PARTIAL    => t('upload.partial'),
            UPLOAD_ERR_NO_FILE    => t('upload.none'),
            UPLOAD_ERR_NO_TMP_DIR => t('upload.no_tmp'),
            UPLOAD_ERR_CANT_WRITE => t('upload.no_write'),
            UPLOAD_ERR_EXTENSION  => t('upload.blocked'),
            default               => t('upload.failed'),
        };
    }
}
