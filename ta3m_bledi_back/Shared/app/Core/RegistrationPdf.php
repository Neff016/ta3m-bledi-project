<?php
declare(strict_types=1);

/** Rapport des inscriptions généré avec FPDF. */
class RegistrationPdf extends FPDF
{
    private const COLUMNS = [
        'Utilisateur' => ['name', 38], 'Email' => ['email', 52], 'Atelier' => ['workshop_title', 55],
        'Date atelier' => ['workshop_date', 29], 'Inscription' => ['created_at', 30],
        'Statut' => ['registration_status', 27], 'Lieu' => ['location', 46],
    ];

    public function __construct(private string $subtitle)
    {
        parent::__construct('L', 'mm', 'A4');
    }

    public function Header()
    {
        $this->SetTextColor(49, 93, 75);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, $this->toLatin('Ta3m Bledi - Rapport des inscriptions'), 0, 1);
        $this->SetTextColor(53, 68, 59);
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 7, $this->toLatin($this->subtitle), 0, 1);
        $this->Cell(0, 7, $this->toLatin('Généré le ' . date('d/m/Y H:i')), 0, 1);
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(229, 239, 232);
        foreach (self::COLUMNS as $label => [, $width]) $this->Cell($width, 8, $this->toLatin($label), 1, 0, 'L', true);
        $this->Ln();
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 8, $this->toLatin('Ta3m Bledi - Page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    public function generate(array $rows): string
    {
        $this->AliasNbPages();
        $this->AddPage();
        $this->SetFont('Arial', '', 8);
        if (!$rows) {
            $this->Cell(0, 10, $this->toLatin('Aucune inscription ne correspond aux filtres sélectionnés.'), 1, 1, 'C');
        } else {
            foreach ($rows as $row) {
                foreach (self::COLUMNS as [$key, $width]) {
                    $value = (string) ($row[$key] ?? '');
                    if ($key === 'workshop_date') $value = $value ? date('d/m/Y', strtotime($value)) : '';
                    if ($key === 'created_at') $value = $value ? date('d/m/Y', strtotime($value)) : '';
                    if ($key === 'registration_status') $value = $value === 'confirmed' ? 'Confirmee' : 'Annulee';
                    $this->Cell($width, 7, $this->fit($value, $width), 1);
                }
                $this->Ln();
            }
        }
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 7, $this->toLatin('Nombre total d’inscriptions : ' . count($rows)), 0, 1);
        return $this->Output('S');
    }

    public function download(array $rows): never
    {
        while (ob_get_level() > 0) ob_end_clean();
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="rapport-inscriptions.pdf"');
        echo $this->generate($rows);
        exit;
    }

    private function toLatin(string $value): string
    {
        return (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
    }

    private function fit(string $value, int $width): string
    {
        $value = $this->toLatin($value);
        while ($value !== '' && $this->GetStringWidth($value) > $width - 2) $value = substr($value, 0, -1);
        return $value;
    }
}
