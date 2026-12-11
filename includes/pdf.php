<?php
/** includes/pdf.php — Gabarit PDF commun (FPDF) : en-tête bleu nuit, tableau, pied de page numéroté */
require_once ROOT_DIR . '/libs/fpdf/fpdf.php';

class OptiPDF extends FPDF
{
    public $title_text = '';
    public $sub_text   = '';
    public $cols   = array();
    public $widths = array();

    /** UTF-8 -> Windows-1252 (FPDF n'accepte pas l'UTF-8) */
    function t($s) { $r = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string)$s); return $r === false ? '' : $r; }

    /** Tronque le texte pour qu'il tienne dans la cellule */
    function fit($s, $w) {
        $s = $this->t($s);
        if ($this->GetStringWidth($s) <= $w - 2) return $s;
        while ($s !== '' && $this->GetStringWidth($s . '..') > $w - 2) $s = substr($s, 0, -1);
        return $s . '..';
    }

    function Header()
    {
        $this->SetFillColor(12, 32, 56);
        $this->Rect(0, 0, $this->GetPageWidth(), 22, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetXY(10, 5);
        $this->Cell(120, 7, $this->t(APP_NAME . ' PRO'), 0, 0, 'L');
        $this->SetFont('Helvetica', '', 10);
        $this->SetXY(10, 13);
        $this->Cell(120, 5, $this->t($this->title_text), 0, 0, 'L');
        $this->SetFont('Helvetica', '', 8);
        $this->SetXY($this->GetPageWidth() - 110, 9);
        $this->Cell(100, 5, $this->t($this->sub_text), 0, 0, 'R');
        $this->SetY(26);
        if ($this->cols) {
            $this->SetFillColor(14, 116, 144);
            $this->SetTextColor(255, 255, 255);
            $this->SetDrawColor(14, 116, 144);
            $this->SetFont('Helvetica', 'B', 8);
            foreach ($this->cols as $i => $col) $this->Cell($this->widths[$i], 7, $this->fit($col['label'], $this->widths[$i]), 1, 0, 'C', true);
            $this->Ln();
            $this->SetDrawColor(225, 232, 241);
            $this->SetTextColor(36, 52, 73);
            $this->SetFont('Helvetica', '', 8);
        }
    }

    function Footer()
    {
        $this->SetY(-11);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(120, 130, 145);
        $this->Cell(0, 6, $this->t(APP_NAME . ' — Page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }
}
