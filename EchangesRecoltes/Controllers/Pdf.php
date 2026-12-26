<?php
declare(strict_types=1);

namespace Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Génère un PDF avec Dompdf et l'envoie en téléchargement. */
final class Pdf
{
    /** Vrai si Dompdf est installé (« composer install » a été lancé). */
    public static function available(): bool
    {
        return class_exists(Dompdf::class);
    }

    /** Date et heure de génération (heure de Tunis), dans la langue actuelle. */
    public static function generatedAt(): string
    {
        return datetime_text(new \DateTimeImmutable('now', new \DateTimeZone('Africa/Tunis')));
    }

    /**
     * @param string $html        page HTML complète (déjà échappée avec e())
     * @param string $filename    nom du fichier : lettres, chiffres, tirets + « .pdf »
     * @param string $orientation 'portrait' ou 'landscape'
     * @param bool   $pageNumbers ajoute « Page X / Y » en bas à droite de chaque page
     */
    public static function download(string $html, string $filename, string $orientation = 'portrait', bool $pageNumbers = false): never
    {
        $root = realpath(__DIR__ . '/..'); // dossier du projet

        $options = new Options();
        $options->setIsRemoteEnabled(false);          // aucune image/feuille de style chargée depuis Internet
        $options->setIsJavascriptEnabled(false);      // pas de JavaScript dans le PDF
        $options->setAllowedProtocols(['file://']);   // fichiers locaux uniquement
        $options->setChroot([$root]);                 // limités au dossier du projet
        $options->setDefaultFont('DejaVu Sans');      // police avec tous les accents

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation === 'landscape' ? 'landscape' : 'portrait');
        $dompdf->render();

        if ($pageNumbers) {
            // Dompdf ne gère pas counter(pages) : numéros écrits après le calcul des pages (unités en points).
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $page = with_lang(pdf_lang(), fn() => t('pdf.page'));
            $text = $page . ' {PAGE_NUM} / {PAGE_COUNT}';
            $width = $dompdf->getFontMetrics()->getTextWidth($page . ' 00 / 00', $font, 8);
            $canvas->page_text($canvas->get_width() - 22 - $width, $canvas->get_height() - 30, $text, $font, 8, [0.435, 0.416, 0.365]);
        }

        $pdf = (string) $dompdf->output();

        // Téléchargement, sans affichage dans le navigateur.
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }
}
