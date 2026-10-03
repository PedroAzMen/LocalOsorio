<?php
require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'custom_fpdf.php');

/**
 * Factura pequeña en tamaño A5 (media carta), imprimible en cualquier impresora.
 */
class FacturaPdf extends custom_fpdf
{
    private $empresa;
    private $factura;

    // Colores de la marca (RGB)
    const COLOR_PRIMARIO = array(91, 26, 79);
    const COLOR_SUAVE = array(251, 228, 239);

    public static function generar($empresa, $factura, $detalle)
    {
        $pdf = new FacturaPdf('P', 'mm', 'A5');
        $pdf->empresa = $empresa;
        $pdf->factura = $factura;
        $pdf->AddFont('robotocondensed', '');
        $pdf->AddFont('robotocondensed', 'B');
        $pdf->AddFont('robotocondensed', 'I');
        $pdf->SetTitle(self::txt('Factura ' . $factura['numero']));
        $pdf->SetAuthor(self::txt($empresa['nombre']));
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->datosCliente();
        $pdf->tablaDetalle($detalle);
        $pdf->totales();
        return $pdf->Output('S');
    }

    // FPDF trabaja en ISO-8859-1
    private static function txt($texto)
    {
        return mb_convert_encoding((string)$texto, 'ISO-8859-1', 'UTF-8');
    }

    private static function moneda($valor)
    {
        return ((float)$valor < 0 ? '- ' : '') . '$ ' . number_format(abs((float)$valor), 0, ',', '.');
    }

    function Header()
    {
        $empresa = $this->empresa;
        $anchoUtil = $this->GetPageWidth() - 20;
        $logo = rutaBase . 'img' . DS . 'logo_factura.png';
        $xTexto = 10;
        if (file_exists($logo)) {
            $this->Image($logo, 10, 9, 18);
            $xTexto = 31;
        }

        $this->SetXY($xTexto, 9);
        $this->SetTextColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
        $this->SetFont('robotocondensed', 'B', 13);
        $this->Cell(80, 6, self::txt($empresa['nombre']), 0, 2);
        $this->SetTextColor(80, 80, 80);
        $this->SetFont('robotocondensed', '', 8);
        $lineas = array();
        if ($empresa['nit']) $lineas[] = 'NIT: ' . $empresa['nit'];
        if ($empresa['direccion']) $lineas[] = $empresa['direccion'];
        if ($empresa['telefono']) $lineas[] = 'Tel: ' . $empresa['telefono'];
        if ($empresa['correo']) $lineas[] = mb_strtolower($empresa['correo'], 'UTF-8');
        foreach ($lineas as $linea) {
            $this->Cell(80, 3.8, self::txt($linea), 0, 2);
        }

        // Recuadro con numero de factura
        $this->SetXY(10 + $anchoUtil - 42, 9);
        $this->SetFillColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('robotocondensed', 'B', 9);
        $this->Cell(42, 6, 'FACTURA DE VENTA', 0, 2, 'C', true);
        $this->SetTextColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
        $this->SetFont('robotocondensed', 'B', 12);
        $this->Cell(42, 7, self::txt($this->factura['numero']), 'LRB', 2, 'C');
        $this->SetFont('robotocondensed', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(42, 5, self::txt(date('d/m/Y h:i a', strtotime($this->factura['fecha']))), 0, 2, 'C');

        if ($this->factura['id_estados'] == 3) {
            // Marca de agua de anulada
            $this->SetFont('robotocondensed', 'B', 40);
            $this->SetTextColor(220, 53, 69);
            $this->Text(32, 110, 'ANULADA');
        }

        $this->SetY(max($this->GetY(), 32) + 2);
        $this->SetDrawColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
        $this->SetLineWidth(0.4);
        $this->Line(10, $this->GetY(), 10 + $anchoUtil, $this->GetY());
        $this->SetLineWidth(0.2);
        $this->Ln(3);
        $this->SetTextColor(0, 0, 0);
    }

    function Footer()
    {
        $this->SetY(-18);
        $this->SetFont('robotocondensed', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        if ($this->empresa['mensaje_pie']) {
            $this->Cell(0, 4, self::txt($this->empresa['mensaje_pie']), 0, 1, 'C');
        }
        $this->Cell(0, 4, self::txt('Atendido por: ' . trim((string)$this->factura['usuario']) . '   |   Pagina ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    private function datosCliente()
    {
        $f = $this->factura;
        $this->SetFont('robotocondensed', 'B', 9);
        $this->Cell(18, 5, 'Cliente:', 0, 0);
        $this->SetFont('robotocondensed', '', 9);
        $this->Cell(70, 5, self::txt(trim($f['cliente'])), 0, 0);
        $this->SetFont('robotocondensed', 'B', 9);
        $this->Cell(15, 5, 'Doc.:', 0, 0);
        $this->SetFont('robotocondensed', '', 9);
        $this->Cell(0, 5, self::txt($f['documento']), 0, 1);

        $this->SetFont('robotocondensed', 'B', 9);
        $this->Cell(18, 5, self::txt('Teléfono:'), 0, 0);
        $this->SetFont('robotocondensed', '', 9);
        $this->Cell(70, 5, self::txt($f['telefono']), 0, 0);
        $this->SetFont('robotocondensed', 'B', 9);
        $this->Cell(15, 5, 'Pago:', 0, 0);
        $this->SetFont('robotocondensed', '', 9);
        $this->Cell(0, 5, self::txt($f['metodo_pago']), 0, 1);
        $this->Ln(3);
    }

    private function tablaDetalle($detalle)
    {
        // Anchos: servicio, profesional, cant, valor unitario, total = 128mm
        $anchos = array(48, 28, 10, 21, 21);
        $this->SetFillColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('robotocondensed', 'B', 8);
        $titulos = array('SERVICIO', 'PROFESIONAL', 'CANT.', 'V. UNIT.', 'TOTAL');
        $alineacion = array('L', 'L', 'C', 'R', 'R');
        foreach ($titulos as $i => $titulo) {
            $this->Cell($anchos[$i], 6, $titulo, 0, 0, $alineacion[$i], true);
        }
        $this->Ln();

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('robotocondensed', '', 8.5);
        $this->SetFillColor(self::COLOR_SUAVE[0], self::COLOR_SUAVE[1], self::COLOR_SUAVE[2]);
        $relleno = false;
        foreach ($detalle as $linea) {
            $descripcion = self::txt($linea['descripcion']);
            $alto = max(1, $this->NbLines($anchos[0], $descripcion)) * 4.5;
            if ($this->GetY() + $alto > $this->GetPageHeight() - 40) {
                $this->AddPage();
            }
            $x = $this->GetX();
            $y = $this->GetY();
            if ($relleno) {
                $this->Rect($x, $y, array_sum($anchos), $alto, 'F');
            }
            $this->MultiCell($anchos[0], 4.5, $descripcion, 0, 'L');
            $this->SetXY($x + $anchos[0], $y);
            $this->Cell($anchos[1], $alto, self::txt(mb_strimwidth($linea['profesional'], 0, 20, '...')), 0, 0, 'L');
            $this->Cell($anchos[2], $alto, $linea['cantidad'], 0, 0, 'C');
            $this->Cell($anchos[3], $alto, self::moneda($linea['valor_unitario']), 0, 0, 'R');
            $this->Cell($anchos[4], $alto, self::moneda($linea['valor_total']), 0, 1, 'R');
            $relleno = !$relleno;
        }
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY(), 10 + array_sum($anchos), $this->GetY());
        $this->Ln(3);
    }

    private function totales()
    {
        $f = $this->factura;
        $xEtiqueta = $this->GetPageWidth() - 10 - 60;
        $filas = array(array('Subtotal', $f['subtotal'], false));
        if ((float)$f['descuento'] > 0) {
            $filas[] = array('Descuento', -$f['descuento'], false);
        }
        $filas[] = array('TOTAL', $f['total'], true);
        foreach ($filas as $fila) {
            $this->SetX($xEtiqueta);
            $this->SetFont('robotocondensed', 'B', $fila[2] ? 12 : 9);
            if ($fila[2]) {
                $this->SetTextColor(self::COLOR_PRIMARIO[0], self::COLOR_PRIMARIO[1], self::COLOR_PRIMARIO[2]);
            }
            $this->Cell(30, $fila[2] ? 8 : 5, self::txt($fila[0]), $fila[2] ? 'T' : 0, 0, 'R');
            $this->Cell(30, $fila[2] ? 8 : 5, self::moneda($fila[1]), $fila[2] ? 'T' : 0, 1, 'R');
        }
        $this->SetTextColor(0, 0, 0);

        if ($f['observaciones']) {
            $this->Ln(2);
            $this->SetFont('robotocondensed', 'B', 8);
            $this->Cell(0, 4, 'Observaciones:', 0, 1);
            $this->SetFont('robotocondensed', '', 8);
            $this->MultiCell(0, 4, self::txt($f['observaciones']));
        }
        if ($f['id_estados'] == 3) {
            $this->Ln(2);
            $this->SetTextColor(220, 53, 69);
            $this->SetFont('robotocondensed', 'B', 8);
            $this->MultiCell(0, 4, self::txt('ANULADA el ' . date('d/m/Y h:i a', strtotime($f['fecha_anulacion'])) . '. Motivo: ' . $f['motivo_anulacion']));
            $this->SetTextColor(0, 0, 0);
        }
    }
}
