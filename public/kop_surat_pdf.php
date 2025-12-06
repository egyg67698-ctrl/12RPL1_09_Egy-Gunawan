<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Fpdf\Fpdf;

class PDF extends FPDF
{
    // Page header
    function Header()
    {
        // Logo
        $this->Image('assets/logo-mrk.png', 15, 15, 25);
        
        // Company Name
        $this->SetFont('Arial', 'B', 14);
        $this->SetXY(45, 15);
        $this->Cell(0, 6, 'PT MULTI KARYA RAHARJA', 0, 1, 'L');
        
        // Tagline
        $this->SetFont('Arial', 'B', 9);
        $this->SetX(45);
        $this->Cell(0, 5, 'MATERIAL HANDLING EQUIPMENT | CONSTRUCTION EQUIPMENT | SPARE PART', 0, 1, 'L');
        
        // Address
        $this->SetFont('Arial', '', 9);
        $this->SetX(45);
        $this->MultiCell(0, 5, "JL. FESTIVE GARDEN NO.61 BLOCK AA16, LAMBANGSARI, KEC. TAMBUN SEL.,\nKABUPATEN BEKASI, JAWA BARAT 17510\nTelp/Fax : (021) 8911 6661\nInstagram : @multikaryaraharja", 0, 'L');
        
        // Double line
        $this->SetY(45);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Line(15, $this->GetY() + 1, 195, $this->GetY() + 1);
        
        // Add space after header
        $this->SetY($this->GetY() + 10);
    }

    // Page footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'C');
    }
}

// Create new PDF document
$pdf = new PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// Add content here
// Example: $pdf->Cell(0, 10, 'Isi surat disini...', 0, 1);

$pdf->Output('I', 'Kop_Surat_PT_Multi_Karya_Raharja.pdf');
