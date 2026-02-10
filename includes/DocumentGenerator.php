<?php
require_once __DIR__ . '/../libs/pdf/fpdf.php';

if (!defined('FPDF_VERSION')) {
    define('FPDF_VERSION', '1.86');
}

$fpdiBase = __DIR__ . '/../libs/fpdi/FPDI-1.6.2/';
if (!is_dir($fpdiBase)) {
    throw new RuntimeException('FPDI library is missing.');
}

$currentIncludePath = get_include_path();
if (strpos($currentIncludePath, $fpdiBase) === false) {
    set_include_path($fpdiBase . PATH_SEPARATOR . $currentIncludePath);
}

require_once $fpdiBase . 'fpdf_tpl.php';
require_once $fpdiBase . 'fpdi_pdf_parser.php';
require_once $fpdiBase . 'fpdi.php';

class DocumentGenerator
{
    private string $clearanceTemplate;

    public function __construct()
    {
        $this->clearanceTemplate = realpath(__DIR__ . '/../assets/documents/barangay_clearance.pdf') ?: '';
    }

    /**
     * Stream Barangay Clearance PDF with resident details.
     *
     * @param array<string, string> $data
     */
    public function streamBarangayClearance(array $data): void
    {
        if ($this->clearanceTemplate === '' || !file_exists($this->clearanceTemplate)) {
            throw new RuntimeException('Barangay clearance template file is missing.');
        }

        $pdf = new FPDI();
        $pdf->SetTitle('Barangay Clearance', true);

        $pageCount = $pdf->setSourceFile($this->clearanceTemplate);
        if ($pageCount < 1) {
            throw new RuntimeException('Barangay clearance template has no pages.');
        }
        $templateId = $pdf->importPage(1);

        $pdf->AddPage();

        $size = $pdf->useTemplate($templateId, 0, 0, 0, 0, true);
        if (!is_array($size)) {
            throw new RuntimeException('Failed to determine template dimensions.');
        }
        $width = $size['width'] ?? $size['w'] ?? 210;
        $height = $size['height'] ?? $size['h'] ?? 297;

        // Derived coordinates based on template proportions
        $referenceY = 0.13 * $height;
        $nameY = 0.37 * $height;
        $addressY = 0.41 * $height;
        $statusY = 0.44 * $height;
        $issuedY = 0.78 * $height;
        $issuerY = 0.84 * $height;
        $issuerRoleY = $issuerY + (0.02 * $height);

        $pdf->SetTextColor(0, 0, 0);

        $name = $this->encodeText($data['resident_name'] ?? '');
        $address = $this->encodeText($data['address'] ?? '');
        $residencyStatus = $this->encodeText($data['residency_status'] ?? '');
        $reference = $this->encodeText($data['reference_code'] ?? '');
        $issuedDate = $this->encodeText($data['issued_date'] ?? '');
        $issuer = $this->encodeText($data['issuer_name'] ?? '');

        // Reference code (top-right)
        if ($reference !== '') {
            $pdf->SetFont('Helvetica', '', 11);
            $this->setPosition($pdf, max($width - 65, 10), $referenceY);
            $pdf->Cell(55, 6, 'Reference: ' . $reference, 0, 1, 'R');
        }

        // Resident name (center)
        $pdf->SetFont('Times', 'B', 20);
        $this->setPosition($pdf, 0, $nameY);
        $pdf->Cell($width, 9, $this->toUpper($name), 0, 1, 'C');

        // Address and residency status lines
        $pdf->SetFont('Times', '', 13);
        if ($address !== '') {
            $this->setPosition($pdf, 0, $addressY);
            $pdf->Cell($width, 7, $address, 0, 1, 'C');
        }
        if ($residencyStatus !== '') {
            $this->setPosition($pdf, 0, $statusY);
            $pdf->Cell($width, 7, 'Residency Status: ' . $residencyStatus, 0, 1, 'C');
        }

        // Issued date (bottom-right)
        if ($issuedDate !== '') {
            $pdf->SetFont('Helvetica', '', 11);
            $this->setPosition($pdf, $width - 80, $issuedY);
            $pdf->Cell(70, 6, 'Issued on: ' . $issuedDate, 0, 1, 'C');
        }

        // Issuer signature block
        if ($issuer !== '') {
            $pdf->SetFont('Times', 'B', 12);
            $this->setPosition($pdf, $width - 90, $issuerY);
            $pdf->Cell(80, 6, $issuer, 0, 1, 'C');
            $pdf->SetFont('Times', '', 10);
            $this->setPosition($pdf, $width - 90, $issuerRoleY);
            $pdf->Cell(80, 6, 'Authorized Barangay Officer', 0, 1, 'C');
        }

        $safeName = $this->sanitizeFilename($name !== '' ? $name : 'barangay_clearance');
        $filename = $safeName . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        $pdf->Output('I', $filename);
    }

    private function encodeText(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($trimmed, 'ISO-8859-1', 'UTF-8');
            if ($converted !== false) {
                return $converted;
            }
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $trimmed);
            if ($converted !== false) {
                return $converted;
            }
        }

        return $trimmed;
    }

    private function setPosition(FPDI $pdf, float $x, float $y): void
    {
        if (method_exists($pdf, 'SetXY')) {
            $pdf->SetXY($x, $y);
            return;
        }

        if (method_exists($pdf, 'SetLeftMargin')) {
            $pdf->SetLeftMargin($x);
        }
        if (method_exists($pdf, 'SetTopMargin')) {
            $pdf->SetTopMargin($y);
        }
        if (method_exists($pdf, 'SetX')) {
            $pdf->SetX($x);
        }
        if (method_exists($pdf, 'SetY')) {
            $pdf->SetY($y);
        }
    }

    private function toUpper(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (function_exists('mb_strtoupper')) {
            return mb_strtoupper($value, 'UTF-8');
        }

        return strtoupper($value);
    }

    private function sanitizeFilename(string $value): string
    {
        $clean = preg_replace('/[^A-Za-z0-9-]+/', '-', strtolower($value));
        $clean = trim($clean, '-');
        return $clean !== '' ? $clean : 'document';
    }
}
