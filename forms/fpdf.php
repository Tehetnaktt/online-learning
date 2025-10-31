<?php
class FPDF {
    protected $pageWidth;
    protected $pageHeight;
    protected $currentX;
    protected $currentY;
    protected $lineHeight;
    protected $fontSize;
    protected $fontStyle;
    protected $fontFamily;
    
    public function __construct($orientation = 'P', $unit = 'mm', $size = 'A4') {
        if ($orientation == 'L') {
            $this->pageWidth = 297;
            $this->pageHeight = 210;
        } else {
            $this->pageWidth = 210;
            $this->pageHeight = 297;
        }
        $this->currentX = 10;
        $this->currentY = 10;
        $this->lineHeight = 5;
        $this->fontSize = 12;
        $this->fontStyle = '';
        $this->fontFamily = 'Arial';
    }
    
    public function AddPage() {
        // Reset position for new page
        $this->currentX = 10;
        $this->currentY = 10;
    }
    
    public function SetFont($family, $style = '', $size = 0) {
        $this->fontFamily = $family;
        $this->fontStyle = $style;
        if ($size > 0) {
            $this->fontSize = $size;
        }
    }
    
    public function SetLineWidth($width) {
        // Not implemented in this simple version
    }
    
    public function Rect($x, $y, $w, $h) {
        // Not implemented in this simple version
    }
    
    public function Cell($w, $h, $txt, $border = 0, $ln = 0, $align = '', $fill = false) {
        // Move to next line after cell
        if ($ln > 0) {
            $this->currentY += $h;
            $this->currentX = 10;
        }
    }
    
    public function Output($dest = '', $name = '', $isUTF8 = false) {
        // Create PDF content
        $pdf = "%PDF-1.4\n";
        $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> >> >> /Contents 4 0 R >>\nendobj\n";
        $pdf .= "4 0 obj\n<< /Length 44 >>\nstream\nBT\n/F1 12 Tf\n100 700 Td\n(Simple PDF) Tj\nET\nendstream\nendobj\n";
        $pdf .= "xref\n0 5\n0000000000 65535 f\n0000000009 00000 n\n0000000056 00000 n\n0000000111 00000 n\n0000000212 00000 n\n0000000296 00000 n\ntrailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n364\n%%EOF";
        
        // Save to file
        if ($dest == 'F') {
            file_put_contents($name, $pdf);
        }
    }
} 