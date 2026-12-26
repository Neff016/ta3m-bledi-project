<?php
declare(strict_types=1);

namespace Controllers;

/** Export CSV compatible avec Excel en français (séparateur « ; », accents en UTF-8). */
final class Export
{
    /** Premiers caractères qu'Excel interprète comme une formule (ou qui peuvent la cacher). */
    private const DANGEROUS_START = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Envoie un fichier CSV en téléchargement puis arrête le script.
     * @param string                       $filename nom du fichier (sans chemin), ex. « annonces-2026-12-06.csv »
     * @param string[]                     $header   ligne de titres
     * @param iterable<array<int|string>>  $rows     lignes : int = nombre, string = texte (protégé)
     */
    public static function csv(string $filename, array $header, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 : Excel affiche correctement les accents (Béja, Gabès)

        self::line($out, $header);
        foreach ($rows as $row) {
            self::line($out, $row);
        }
        fclose($out);
        exit;
    }

    /**
     * Protection contre l'injection CSV : un texte commençant par = + - @, tabulation ou retour chariot est
     * préfixé d'une apostrophe.
     */
    public static function cell(int|string $value): int|string
    {
        if (is_string($value) && $value !== '' && in_array($value[0], self::DANGEROUS_START, true)) {
            return "'" . $value;
        }
        return $value;
    }

    /** Nombre au format d'Excel français : « 2,5 ». */
    public static function number(float $value): string
    {
        $text = number_format($value, 2, ',', '');
        return rtrim(rtrim($text, '0'), ',');
    }

    /** Date « 06/12/2026 », reconnue par Excel dans toutes les langues. */
    public static function date(string $datetime): string
    {
        $t = strtotime($datetime);
        return $t ? date('d/m/Y', $t) : '';
    }

    /** Date du jour (heure de Tunis) pour le nom du fichier, ex. « 2026-12-06 ». */
    public static function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Africa/Tunis')))->format('Y-m-d');
    }

    /** @param resource $out */
    private static function line($out, array $cells): void
    {
        // « ; » = séparateur d'Excel français ; escape '' = format CSV standard (guillemets doublés)
        fputcsv($out, array_map([self::class, 'cell'], $cells), ';', '"', '', "\r\n");
    }
}
