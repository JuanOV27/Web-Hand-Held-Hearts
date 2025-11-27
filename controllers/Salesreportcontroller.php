<?php

/**
 * Controlador de Reportes de Ventas
 * 
 * Este controlador maneja todas las peticiones relacionadas con reportes,
 * estadísticas y generación de documentos de ventas
 */

require_once 'Product.php';
require_once 'config/Database.php';

class SalesReportController {
    private $db;
    private $product;
    
    /**
     * Constructor
     * Inicializa la conexión a BD y el modelo Product
     */
    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
        $this->product = new Product($this->db);
    }
    
    /**
     * Mostrar el dashboard principal de reportes
     * 
     * MODIFICACIÓN: Cambiar el período por defecto (últimos 30 días)
     * MODIFICACIÓN: Ajustar el número de productos top en la vista
     */
    public function index() {
        // Obtener fechas del filtro o usar últimos 30 días por defecto
        $end_date = $_GET['end_date'] ?? date('Y-m-d');
        $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        
        // Obtener estadísticas generales
        $statistics = $this->product->getSalesStatistics($start_date, $end_date);
        
        // Obtener productos más vendidos (top 10)
        $top_products = $this->product->getTopSelling(10, $start_date, $end_date);
        
        // Obtener ventas por categoría
        $sales_by_category = $this->product->getSalesByCategory($start_date, $end_date);
        
        // Preparar datos para gráficas
        $chart_data = $this->prepareChartData($top_products, $sales_by_category);
        
        // Cargar la vista
        require_once 'views/admin/reports/index.php';
    }
    
    /**
     * Obtener detalles de un producto específico con sus ventas
     * 
     * @param int $product_id - ID del producto
     */
    public function productDetails($product_id) {
        // Validar que el ID sea válido
        if (!$product_id || !is_numeric($product_id)) {
            header('Location: /admin/reports?error=invalid_product');
            exit;
        }
        
        // Obtener fechas del filtro
        $end_date = $_GET['end_date'] ?? date('Y-m-d');
        $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-90 days'));
        $group_by = $_GET['group_by'] ?? 'DAY';
        
        // Obtener detalles del producto
        $product_details = $this->product->getProductDetails($product_id);
        
        if (!$product_details) {
            header('Location: /admin/reports?error=product_not_found');
            exit;
        }
        
        // Obtener ventas por fecha
        $sales_by_date = $this->product->getSalesByDate($product_id, $start_date, $end_date, $group_by);
        
        // Preparar datos para la gráfica temporal
        $timeline_data = $this->prepareTimelineData($sales_by_date);
        
        // Cargar la vista de detalles
        require_once 'views/admin/reports/product_details.php';
    }
    
    /**
     * Generar reporte en PDF
     * 
     * MODIFICACIÓN: Personalizar el diseño del PDF modificando la librería o plantilla
     * MODIFICACIÓN: Agregar más datos al reporte según necesidad
     */
    public function generatePDF() {
        require_once 'vendor/autoload.php'; // TCPDF o similar
        
        $end_date = $_POST['end_date'] ?? date('Y-m-d');
        $start_date = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        
        // Obtener datos para el reporte
        $statistics = $this->product->getSalesStatistics($start_date, $end_date);
        $top_products = $this->product->getTopSelling(20, $start_date, $end_date);
        $sales_by_category = $this->product->getSalesByCategory($start_date, $end_date);
        
        // Crear PDF
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Configurar documento
        $pdf->SetCreator('Sistema de Ventas');
        $pdf->SetAuthor('Administrador');
        $pdf->SetTitle('Reporte de Ventas');
        $pdf->SetSubject('Estadísticas de Ventas');
        
        // Configurar márgenes
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        
        // Agregar página
        $pdf->AddPage();
        
        // Título
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->Cell(0, 10, 'Reporte de Ventas', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)), 0, 1, 'C');
        $pdf->Ln(10);
        
        // Estadísticas generales
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Estadísticas Generales', 0, 1);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Ln(2);
        
        $html = '<table border="1" cellpadding="5">
                    <tr>
                        <td><b>Total de Ventas:</b></td>
                        <td>' . number_format($statistics['total_sales']) . '</td>
                        <td><b>Productos Vendidos:</b></td>
                        <td>' . number_format($statistics['products_sold']) . '</td>
                    </tr>
                    <tr>
                        <td><b>Items Vendidos:</b></td>
                        <td>' . number_format($statistics['total_items_sold']) . '</td>
                        <td><b>Ingresos Totales:</b></td>
                        <td>$' . number_format($statistics['total_revenue'], 2) . '</td>
                    </tr>
                </table>';
        
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Ln(10);
        
        // Productos más vendidos
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Top 20 Productos Más Vendidos', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Ln(2);
        
        $html = '<table border="1" cellpadding="4">
                    <thead>
                        <tr style="background-color: #4CAF50; color: white;">
                            <th><b>Producto</b></th>
                            <th><b>Categoría</b></th>
                            <th><b>Cantidad</b></th>
                            <th><b>Órdenes</b></th>
                            <th><b>Ingresos</b></th>
                        </tr>
                    </thead>
                    <tbody>';
        
        foreach ($top_products as $product) {
            $html .= '<tr>
                        <td>' . htmlspecialchars($product['name']) . '</td>
                        <td>' . htmlspecialchars($product['category_name']) . '</td>
                        <td>' . number_format($product['total_quantity_sold']) . '</td>
                        <td>' . number_format($product['total_orders']) . '</td>
                        <td>$' . number_format($product['total_revenue'], 2) . '</td>
                      </tr>';
        }
        
        $html .= '</tbody></table>';
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Generar el archivo
        $filename = 'reporte_ventas_' . date('Ymd_His') . '.pdf';
        $pdf->Output($filename, 'D'); // 'D' para descargar, 'I' para mostrar en navegador
    }
    
    /**
     * Generar reporte en Excel
     * 
     * MODIFICACIÓN: Ajustar columnas y formato según necesidad
     * MODIFICACIÓN: Agregar hojas adicionales con más datos
     */
    public function generateExcel() {
        require_once 'vendor/autoload.php'; // PhpSpreadsheet
        
        use PhpOffice\PhpSpreadsheet\Spreadsheet;
        use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
        use PhpOffice\PhpSpreadsheet\Style\Fill;
        use PhpOffice\PhpSpreadsheet\Style\Alignment;
        
        $end_date = $_POST['end_date'] ?? date('Y-m-d');
        $start_date = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        
        // Obtener datos
        $statistics = $this->product->getSalesStatistics($start_date, $end_date);
        $top_products = $this->product->getTopSelling(50, $start_date, $end_date);
        $sales_by_category = $this->product->getSalesByCategory($start_date, $end_date);
        
        // Crear spreadsheet
        $spreadsheet = new Spreadsheet();
        
        // === HOJA 1: Resumen ===
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Resumen');
        
        // Título
        $sheet->setCellValue('A1', 'REPORTE DE VENTAS');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Período
        $sheet->setCellValue('A2', 'Período:');
        $sheet->setCellValue('B2', date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)));
        $sheet->mergeCells('B2:E2');
        
        // Estadísticas
        $sheet->setCellValue('A4', 'ESTADÍSTICAS GENERALES');
        $sheet->mergeCells('A4:B4');
        $sheet->getStyle('A4')->getFont()->setBold(true);
        
        $sheet->setCellValue('A5', 'Total de Ventas:');
        $sheet->setCellValue('B5', number_format($statistics['total_sales']));
        
        $sheet->setCellValue('A6', 'Productos Diferentes Vendidos:');
        $sheet->setCellValue('B6', number_format($statistics['products_sold']));
        
        $sheet->setCellValue('A7', 'Total Items Vendidos:');
        $sheet->setCellValue('B7', number_format($statistics['total_items_sold']));
        
        $sheet->setCellValue('A8', 'Ingresos Totales:');
        $sheet->setCellValue('B8', '$' . number_format($statistics['total_revenue'], 2));
        
        $sheet->setCellValue('A9', 'Valor Promedio por Venta:');
        $sheet->setCellValue('B9', '$' . number_format($statistics['avg_sale_value'], 2));
        
        // Ajustar anchos
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(20);
        
        // === HOJA 2: Top Productos ===
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Top Productos');
        
        // Encabezados
        $headers = ['Posición', 'Producto', 'Categoría', 'Precio', 'Cantidad Vendida', 'Órdenes', 'Ingresos Totales', 'Promedio por Orden'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet2->setCellValue($col . '1', $header);
            $sheet2->getStyle($col . '1')->getFont()->setBold(true);
            $sheet2->getStyle($col . '1')->getFill()
                   ->setFillType(Fill::FILL_SOLID)
                   ->getStartColor()->setARGB('FF4CAF50');
            $sheet2->getStyle($col . '1')->getFont()->getColor()->setARGB('FFFFFFFF');
            $col++;
        }
        
        // Datos
        $row = 2;
        $position = 1;
        foreach ($top_products as $product) {
            $sheet2->setCellValue('A' . $row, $position);
            $sheet2->setCellValue('B' . $row, $product['name']);
            $sheet2->setCellValue('C' . $row, $product['category_name']);
            $sheet2->setCellValue('D' . $row, '$' . number_format($product['price'], 2));
            $sheet2->setCellValue('E' . $row, number_format($product['total_quantity_sold']));
            $sheet2->setCellValue('F' . $row, number_format($product['total_orders']));
            $sheet2->setCellValue('G' . $row, '$' . number_format($product['total_revenue'], 2));
            $sheet2->setCellValue('H' . $row, number_format($product['avg_quantity_per_order'], 2));
            $row++;
            $position++;
        }
        
        // Ajustar anchos
        foreach (range('A', 'H') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        
        // === HOJA 3: Ventas por Categoría ===
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Por Categoría');
        
        // Encabezados
        $headers = ['Categoría', 'Productos', 'Cantidad Vendida', 'Órdenes', 'Ingresos'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet3->setCellValue($col . '1', $header);
            $sheet3->getStyle($col . '1')->getFont()->setBold(true);
            $sheet3->getStyle($col . '1')->getFill()
                   ->setFillType(Fill::FILL_SOLID)
                   ->getStartColor()->setARGB('FF2196F3');
            $sheet3->getStyle($col . '1')->getFont()->getColor()->setARGB('FFFFFFFF');
            $col++;
        }
        
        // Datos
        $row = 2;
        foreach ($sales_by_category as $category) {
            $sheet3->setCellValue('A' . $row, $category['category_name']);
            $sheet3->setCellValue('B' . $row, number_format($category['products_count']));
            $sheet3->setCellValue('C' . $row, number_format($category['total_quantity_sold']));
            $sheet3->setCellValue('D' . $row, number_format($category['total_orders']));
            $sheet3->setCellValue('E' . $row, '$' . number_format($category['total_revenue'], 2));
            $row++;
        }
        
        // Ajustar anchos
        foreach (range('A', 'E') as $col) {
            $sheet3->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Generar archivo
        $filename = 'reporte_ventas_' . date('Ymd_His') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    /**
     * API: Obtener datos para gráficas en formato JSON
     * 
     * Endpoint para peticiones AJAX desde el frontend
     */
    public function getChartData() {
        header('Content-Type: application/json');
        
        $type = $_GET['type'] ?? 'top_products';
        $end_date = $_GET['end_date'] ?? date('Y-m-d');
        $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        
        $response = [];
        
        switch ($type) {
            case 'top_products':
                $limit = $_GET['limit'] ?? 10;
                $data = $this->product->getTopSelling($limit, $start_date, $end_date);
                $response = $this->prepareChartData($data, []);
                break;
                
            case 'product_timeline':
                $product_id = $_GET['product_id'] ?? 0;
                $group_by = $_GET['group_by'] ?? 'DAY';
                $data = $this->product->getSalesByDate($product_id, $start_date, $end_date, $group_by);
                $response = $this->prepareTimelineData($data);
                break;
                
            case 'categories':
                $data = $this->product->getSalesByCategory($start_date, $end_date);
                $response = [
                    'labels' => array_column($data, 'category_name'),
                    'revenue' => array_column($data, 'total_revenue'),
                    'quantity' => array_column($data, 'total_quantity_sold')
                ];
                break;
                
            case 'statistics':
                $response = $this->product->getSalesStatistics($start_date, $end_date);
                break;
        }
        
        echo json_encode($response);
        exit;
    }
    
    /**
     * Preparar datos para gráficas de productos y categorías
     * 
     * @param array $products
     * @param array $categories
     * @return array
     */
    private function prepareChartData($products, $categories) {
        return [
            'products' => [
                'labels' => array_column($products, 'name'),
                'quantities' => array_column($products, 'total_quantity_sold'),
                'revenues' => array_column($products, 'total_revenue'),
                'orders' => array_column($products, 'total_orders')
            ],
            'categories' => [
                'labels' => array_column($categories, 'category_name'),
                'revenues' => array_column($categories, 'total_revenue'),
                'quantities' => array_column($categories, 'total_quantity_sold')
            ]
        ];
    }
    
    /**
     * Preparar datos temporales para gráficas de línea
     * 
     * @param array $sales_data
     * @return array
     */
    private function prepareTimelineData($sales_data) {
        return [
            'dates' => array_column($sales_data, 'sale_date'),
            'quantities' => array_column($sales_data, 'quantity_sold'),
            'revenues' => array_column($sales_data, 'revenue'),
            'sales_count' => array_column($sales_data, 'number_of_sales')
        ];
    }
}