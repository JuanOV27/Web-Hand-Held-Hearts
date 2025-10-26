<?php
/**
 * Generador de PDF simplificado sin dependencias externas
 * Crea reportes en HTML que se pueden convertir a PDF
 */

class PDFGenerator {
    
    /**
     * Genera el reporte de proceso del pedido en PDF usando FPDF
     */
    public function generateProcessReport($orderData, $orderItems, $orderHistory, $evidences, $filePath) {
        require_once(__DIR__ . '/fpdf.php'); // Asegúrate de tener fpdf.php en la misma carpeta
    
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Reporte de Proceso del Pedido', 0, 1, 'C');
    
        // Información del pedido
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'Datos del Pedido', 0, 1);
        $pdf->SetFont('Arial', '', 10);
        foreach ($orderData as $key => $value) {
            $safeKey = is_scalar($key) && $key !== null ? $key : '';
            $safeValue = is_scalar($value) && $value !== null ? $value : '';
            $pdf->Cell(0, 8, "{$safeKey}: {$safeValue}", 0, 1);
        }
    
        // Items del pedido
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'Productos', 0, 1);
        $pdf->SetFont('Arial', '', 10);
        foreach ($orderItems as $item) {
            $line = '';
            foreach ($item as $key => $value) {
                $safeKey = $key;
                $safeValue = is_scalar($value) && $value !== null ? $value : '';
                $line .= "{$safeKey}: {$safeValue}  ";
            }
            $pdf->Cell(0, 8, $line, 0, 1);
        }
    
        // Historial
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'Historial', 0, 1);
        $pdf->SetFont('Arial', '', 10);
        foreach ($orderHistory as $history) {
            $line = '';
            foreach ($history as $key => $value) {
                $safeKey = $key;
                $safeValue = is_scalar($value) && $value !== null ? $value : '';
                $line .= "{$safeKey}: {$safeValue}  ";
            }
            $pdf->Cell(0, 8, $line, 0, 1);
        }
    
        // Evidencias
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'Evidencias', 0, 1);
        $pdf->SetFont('Arial', '', 10);
        foreach ($evidences as $evidence) {
            $line = '';
            foreach ($evidence as $key => $value) {
                $safeKey = $key;
                $safeValue = is_scalar($value) && $value !== null ? $value : '';
                $line .= "{$safeKey}: {$safeValue}  ";
            }
            $pdf->Cell(0, 8, $line, 0, 1);
        }
    
        if ($pdf->Output('F', $filePath) === false) {
            throw new Exception("No se pudo crear el archivo de reporte PDF");
        }
    
        return $filePath;
    }
    
        /**
         * Genera el contenido HTML del reporte de proceso del pedido
         */
        private function generateHTMLReport($orderData, $orderItems, $orderHistory, $evidences) {
    $html = "<html><head><meta charset='UTF-8'><title>Reporte de Proceso</title></head><body>";
    $html .= "<h1>Reporte de Proceso del Pedido</h1>";

    // Información del pedido
    $html .= "<h2>Datos del Pedido</h2><ul>";
    foreach ($orderData as $key => $value) {
        $safeKey = is_scalar($key) && $key !== null ? htmlspecialchars($key) : '';
        $safeValue = is_scalar($value) && $value !== null ? htmlspecialchars($value) : '';
        $html .= "<li><strong>{$safeKey}:</strong> {$safeValue}</li>";
    }
    $html .= "</ul>";

    // Items del pedido
    $html .= "<h2>Productos</h2><ul>";
    foreach ($orderItems as $item) {
        $html .= "<li>";
        foreach ($item as $key => $value) {
            $safeKey = htmlspecialchars($key);
            $safeValue = is_scalar($value) && $value !== null ? htmlspecialchars($value) : '';
            $html .= "<strong>{$safeKey}:</strong> {$safeValue} ";
        }
        $html .= "</li>";
    }
    $html .= "</ul>";

    // Historial
    $html .= "<h2>Historial</h2><ul>";
    foreach ($orderHistory as $history) {
        $html .= "<li>";
        foreach ($history as $key => $value) {
            $safeKey = htmlspecialchars($key);
            $safeValue = is_scalar($value) && $value !== null ? htmlspecialchars($value) : '';
            $html .= "<strong>{$safeKey}:</strong> {$safeValue} ";
        }
        $html .= "</li>";
    }
    $html .= "</ul>";

    // Evidencias
    $html .= "<h2>Evidencias</h2><ul>";
    foreach ($evidences as $evidence) {
        $html .= "<li>";
        foreach ($evidence as $key => $value) {
            $safeKey = htmlspecialchars($key);
            $safeValue = is_scalar($value) && $value !== null ? htmlspecialchars($value) : '';
            $html .= "<strong>{$safeKey}:</strong> {$safeValue} ";
        }
        $html .= "</li>";
    }
    $html .= "</ul>";

    $html .= "</body></html>";
    return $html;
}
    }