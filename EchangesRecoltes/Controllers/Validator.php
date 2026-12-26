<?php
declare(strict_types=1);

namespace Controllers;

final class Validator
{
    /** Quantité max (même limite que la contrainte CHECK de la table annonce). */
    private const QTE_MAX = 100000;

    /** @return array{0: array<string,string>, 1: array<string,mixed>} */
    public static function annonce(array $in): array
    {
        $err = [];
        $v = [
            'titre'           => self::field($in, 'titre', $err),
            'categorie'       => self::field($in, 'categorie', $err),
            'produit'         => self::field($in, 'produit', $err),
            'description'     => self::field($in, 'description', $err),
            'quantite'        => str_replace(',', '.', self::field($in, 'quantite', $err)), // « 2,5 » => « 2.5 »
            'unite'           => self::field($in, 'unite', $err),
            'echangeSouhaite' => self::field($in, 'echangeSouhaite', $err),
            'localisation'    => self::field($in, 'localisation', $err),
        ];

        // Longueurs = VARCHAR de racines_de_demain.sql = maxlength des formulaires
        self::length($err, 'titre', $v['titre'], 3, 100, 'title');
        if (!isset($err['categorie']) && !in_array($v['categorie'], \Config::get('categories'), true)) {
            $err['categorie'] = t('form.invalid_category');
        }
        self::length($err, 'produit', $v['produit'], 2, 60, 'product');
        self::length($err, 'description', $v['description'], 10, 1000, 'description');
        // Chiffres avec au plus 2 décimales : refuse « 1e5 », « INF », « -3 ».
        if (!isset($err['quantite'])
            && (preg_match('/^\d{1,6}(?:\.\d{1,2})?\z/', $v['quantite']) !== 1
                || (float) $v['quantite'] <= 0
                || (float) $v['quantite'] > self::QTE_MAX)) {
            $err['quantite'] = t('form.invalid_quantity');
        }
        if (!isset($err['unite']) && !in_array($v['unite'], \Config::get('units'), true)) {
            $err['unite'] = t('form.invalid_unit');
        }
        self::length($err, 'echangeSouhaite', $v['echangeSouhaite'], 3, 150, 'wanted');
        self::length($err, 'localisation', $v['localisation'], 2, 80, 'location');

        return [$err, $v];
    }

    /** @return array{0: array<string,string>, 1: array<string,mixed>} */
    public static function proposition(array $in): array
    {
        $err = [];
        $v = [
            'offre'   => self::field($in, 'offre', $err),
            'message' => self::field($in, 'message', $err),
        ];
        self::length($err, 'offre', $v['offre'], 3, 150, 'offer');              // obligatoire, VARCHAR(150)
        if (!isset($err['message']) && mb_strlen($v['message'], 'UTF-8') > 500) { // facultatif, VARCHAR(500)
            $err['message'] = t('form.message_max', ['max' => 500]);
        }
        return [$err, $v];
    }

    /** Message du chat. @return array{0: array<string,string>, 1: array<string,string>} */
    public static function message(array $in): array
    {
        $err = [];
        // « \r\n » compte pour 1 caractère, comme dans le navigateur.
        $v = ['message' => str_replace("\r\n", "\n", self::field($in, 'message', $err))];
        if (!isset($err['message']) && $v['message'] === '') {
            $err['message'] = t('form.message_required');
        }
        self::length($err, 'message', $v['message'], 1, 1000, 'message');
        return [$err, $v];
    }

    /** Valeur nettoyée d'un champ, ou '' et une erreur si ce n'est pas un texte UTF-8. */
    private static function field(array $in, string $key, array &$err): string
    {
        $value = $in[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $err[$key] = t('form.invalid_field');
            return '';
        }
        return trim($value);
    }

    /** $label : fin de la clé « label.* » des fichiers de langue (« Le titre »). */
    private static function length(array &$err, string $field, string $value, int $min, int $max, string $label): void
    {
        if (isset($err[$field])) {
            return; // une erreur plus précise existe déjà (champ invalide)
        }
        $len = mb_strlen($value, 'UTF-8');
        if ($len < $min || $len > $max) {
            $err[$field] = t('form.length', ['label' => t('label.' . $label), 'min' => $min, 'max' => $max]);
        }
    }
}
