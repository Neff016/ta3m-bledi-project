<?php
declare(strict_types=1);

/** Génère le PDF de la liste des inscrits avec la bibliothèque FPDF. */
class RegistrationPdf extends FPDF
{
    // Titre de colonne => [clé dans la ligne SQL, largeur en mm] (A4 paysage : 277 mm utiles)
    private const COLUMNS = [
        'Utilisateur' => ['name', 50],
        'E-mail' => ['email', 70],
        'Atelier' => ['workshop_title', 87],
        'Date atelier' => ['workshop_date', 28],
        'Lieu' => ['location', 42],
    ];

    public function __construct(private string $subtitle)
    {
        parent::__construct('L', 'mm', 'A4');
    }

    // Appelée automatiquement par FPDF en haut de chaque page
    function Header()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 9, $this->toLatin('Ta3m Bledi - Liste des inscrits'), 0, 1);
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 7, $this->toLatin($this->subtitle), 0, 1);
        $this->Ln(3);

        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(229, 239, 232);
        foreach (self::COLUMNS as $label => [$key, $width]) {
            $this->Cell($width, 8, $this->toLatin($label), 1, 0, 'L', true);
        }
        $this->Ln();
    }

    // Appelée automatiquement par FPDF en bas de chaque page
    function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 8, $this->toLatin('Généré le ' . date('d/m/Y') . ' - Page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    public function download(array $rows): never
    {
        $this->AliasNbPages();
        $this->AddPage();
        $this->SetFont('Arial', '', 9);

        foreach ($rows as $row) {
            foreach (self::COLUMNS as [$key, $width]) {
                $value = (string) $row[$key];
                if ($key === 'workshop_date') {
                    $value = date('d/m/Y', strtotime($value));
                }
                $this->Cell($width, 7, $this->fit($value, $width), 1);
            }
            $this->Ln();
        }

        $this->Ln(3);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 7, $this->toLatin('Nombre d\'inscriptions : ' . count($rows)), 0, 1);

        $this->Output('D', 'inscriptions.pdf');
        exit;
    }

    // FPDF n'accepte pas l'UTF-8 : conversion pour garder les accents
    private function toLatin(string $value): string
    {
        return (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
    }

    // Coupe un texte trop long pour qu'il reste dans sa cellule
    private function fit(string $value, int $width): string
    {
        $value = $this->toLatin($value);
        if ($this->GetStringWidth($value) <= $width - 2) {
            return $value;
        }
        while ($value !== '' && $this->GetStringWidth($value . '...') > $width - 2) {
            $value = substr($value, 0, -1);
        }
        return $value . '...';
    }
}
