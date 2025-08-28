<?php
/**
 * Generador de PDF simplificado sin dependencias externas
 * Crea reportes en HTML que se pueden convertir a PDF
 */

class PDFGenerator {
    
    /**
     * Genera el reporte de proceso del pedido en HTML
     */
    public function generateProcessReport($orderData, $orderItems, $orderHistory, $evidences, $filePath) {
        // Generar contenido HTML en lugar de PDF
        $htmlContent = $this->generateHTMLReport($orderData, $orderItems, $orderHistory, $evidences);
        
        // Guardar como archivo HTML
        $htmlFilePath = str_replace('.pdf', '.html', $filePath);
        
        if (file_put_contents($htmlFilePath, $htmlContent) === false) {
            throw new Exception("No se pudo crear el archivo de reporte");
        }
        
            return $htmlFilePath;
        }
    
        /**
         * Genera el contenido HTML del reporte de proceso del pedido
         */
        private function generateHTMLReport($orderData, $orderItems, $orderHistory, $evidences) {
            // Aquí puedes personalizar el HTML según tus necesidades
            $html = "<html><head><meta charset='UTF-8'><title>Reporte de Proceso</title></head><body>";
            $html .= "<h1>Reporte de Proceso del Pedido</h1>";
    
            // Información del pedido
            $html .= "<h2>Datos del Pedido</h2><ul>";
            foreach ($orderData as $key => $value) {
                $html .= "<li><strong>" . htmlspecialchars($key) . ":</strong> " . htmlspecialchars($value) . "</li>";
            }
            $html .= "</ul>";
    
            // Items del pedido
            $html .= "<h2>Items del Pedido</h2><ul>";
            foreach ($orderItems as $item) {
                $html .= "<li>" . htmlspecialchars($item) . "</li>";
            }
            $html .= "</ul>";
    
            // Historial del pedido
            $html .= "<h2>Historial del Pedido</h2><ul>";
            foreach ($orderHistory as $history) {
                $html .= "<li>" . htmlspecialchars($history) . "</li>";
            }
            $html .= "</ul>";
    
            // Evidencias
            $html .= "<h2>Evidencias</h2><ul>";
            foreach ($evidences as $evidence) {
                $html .= "<li>" . htmlspecialchars($evidence) . "</li>";
            }
            $html .= "</ul>";
    
            $html .= "</body></html>";
            return $html;
        }
    }