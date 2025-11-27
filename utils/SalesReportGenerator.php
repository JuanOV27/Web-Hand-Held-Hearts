<?php
/**
 * GENERADOR DE REPORTES DE VENTAS EN PDF
 * ========================================
 * Genera reportes estadísticos completos con gráficos
 *
 * @author Sistema HandheldHearts
 * @version 1.0
 * @date 2025-11-27
 */

require_once __DIR__ . '/fpdf.php';

class SalesReportGenerator extends FPDF {

    private $db;
    private $startDate;
    private $endDate;
    private $reportType; // 'weekly' o 'monthly'

    /**
     * Constructor
     */
    public function __construct($db, $startDate, $endDate, $reportType = 'monthly') {
        parent::__construct();
        $this->db = $db;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->reportType = $reportType;
    }

    /**
     * Encabezado personalizado
     */
    function Header() {
        // Título
        $this->SetFont('Courier', '', 16);
        $this->SetTextColor(102, 126, 234);
        $this->Cell(0, 10, 'REPORTE DE VENTAS', 0, 1, 'C');

        // Subtítulo
        $this->SetFont('Courier', '', 10);
        $this->SetTextColor(100, 100, 100);
        $periodText = $this->reportType === 'weekly' ? 'Semanal' : 'Mensual';
        $this->Cell(0, 5, 'Reporte ' . $periodText . ' | ' . date('d/m/Y', strtotime($this->startDate)) . ' - ' . date('d/m/Y', strtotime($this->endDate)), 0, 1, 'C');

        // Línea separadora
        $this->SetDrawColor(102, 126, 234);
        $this->SetLineWidth(0.5);
        $this->Line(10, 30, 200, 30);

        $this->Ln(5);
    }

    /**
     * Pie de página
     */
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Courier', '', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'HandheldHearts - Generado el ' . date('d/m/Y H:i') . ' | Página ' . $this->PageNo(), 0, 0, 'C');
    }

    /**
     * Genera el reporte completo
     */
    public function generateReport() {
        $this->AddPage();

        // 1. Resumen Ejecutivo
        $this->addExecutiveSummary();

        // 2. Producto Más Popular
        $this->addTopProduct();

        // 3. Categoría Más Exitosa
        $this->addTopCategory();

        // 4. Empleado con Mejor Rendimiento
        $this->addTopEmployee();

        // 5. Análisis de Días con Mayor Flujo
        $this->addPeakDaysAnalysis();

        // 6. Tiempo Promedio de Entrega
        $this->addDeliveryTimeAnalysis();

        // 7. Regiones con Más Compras
        $this->addRegionalAnalysis();

        // 8. Clientes Más Fieles
        $this->addLoyalCustomers();

        // 9. Gráficos Estadísticos
        $this->AddPage();
        $this->addStatisticalCharts();

        return $this;
    }

    /**
     * Resumen ejecutivo
     */
    private function addExecutiveSummary() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '1. RESUMEN EJECUTIVO', 0, 1);
        $this->Ln(2);

        // Obtener estadísticas generales
        $stats = $this->getGeneralStats();

        // Verificar si hay datos
        if (!$stats || $stats['total_orders'] == 0) {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
            $this->Ln(5);
            return;
        }

        // Tabla de resumen
        $this->SetFont('Courier', '', 10);
        $this->SetFillColor(102, 126, 234);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(95, 8, 'MÉTRICA', 1, 0, 'C', true);
        $this->Cell(95, 8, 'VALOR', 1, 1, 'C', true);

        $this->SetFont('Courier', '', 10);
        $this->SetTextColor(51, 51, 51);
        $this->SetFillColor(240, 240, 240);

        $metrics = [
            ['Total de Pedidos', number_format($stats['total_orders'] ?? 0)],
            ['Ingresos Totales', '$' . number_format($stats['total_revenue'] ?? 0, 0, ',', '.')],
            ['Ticket Promedio', '$' . number_format($stats['average_order'] ?? 0, 0, ',', '.')],
            ['Pedidos Completados', number_format($stats['completed_orders'] ?? 0)],
            ['Pedidos en Proceso', number_format($stats['in_process'] ?? 0)],
            ['Tasa de Conversión', number_format($stats['conversion_rate'] ?? 0, 2) . '%'],
            ['Clientes Únicos', number_format($stats['unique_customers'] ?? 0)]
        ];

        $fill = false;
        foreach ($metrics as $metric) {
            $this->Cell(95, 7, $metric[0], 1, 0, 'L', $fill);
            $this->Cell(95, 7, $metric[1], 1, 1, 'R', $fill);
            $fill = !$fill;
        }

        $this->Ln(5);
    }

    /**
     * Producto más popular
     */
    private function addTopProduct() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '2. PRODUCTO MÁS POPULAR', 0, 1);
        $this->Ln(2);

        $product = $this->getTopProduct();

        if ($product) {
            $this->SetFont('Courier', '', 12);
            $this->SetTextColor(102, 126, 234);
            $this->Cell(0, 8, $product['product_name'], 0, 1);

            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(51, 51, 51);
            $this->MultiCell(0, 6,
                "Unidades vendidas: " . number_format($product['total_quantity']) . "\n" .
                "Ingresos generados: $" . number_format($product['total_sales'], 0, ',', '.') . "\n" .
                "Numero de pedidos: " . number_format($product['order_count']) . "\n" .
                "Precio promedio: $" . number_format($product['average_price'], 0, ',', '.')
            );
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Categoría más exitosa
     */
    private function addTopCategory() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '3. CATEGORÍA MÁS EXITOSA', 0, 1);
        $this->Ln(2);

        $category = $this->getTopCategory();

        if ($category) {
            $this->SetFont('Courier', '', 12);
            $this->SetTextColor(40, 167, 69);
            $this->Cell(0, 8, $category['category_name'], 0, 1);

            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(51, 51, 51);
            $this->MultiCell(0, 6,
                "Productos vendidos: " . number_format($category['total_products']) . "\n" .
                "Ingresos totales: $" . number_format($category['total_sales'], 0, ',', '.') . "\n" .
                "Popularidad: " . number_format($category['popularity_percentage'], 2) . "%"
            );
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Empleado con mejor rendimiento
     */
    private function addTopEmployee() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '4. EMPLEADO CON MEJOR RENDIMIENTO', 0, 1);
        $this->Ln(2);

        $employee = $this->getTopEmployee();

        if ($employee) {
            $this->SetFont('Courier', '', 12);
            $this->SetTextColor(23, 162, 184);
            $this->Cell(0, 8, $employee['employee_name'], 0, 1);

            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(51, 51, 51);
            $this->MultiCell(0, 6,
                "Pedidos gestionados: " . number_format($employee['total_orders']) . "\n" .
                "Pedidos completados: " . number_format($employee['completed_orders']) . "\n" .
                "Ventas totales: $" . number_format($employee['total_sales'], 0, ',', '.') . "\n" .
                "Tasa de finalizacion: " . number_format($employee['completion_rate'], 2) . "%"
            );
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Análisis de días con mayor flujo
     */
    private function addPeakDaysAnalysis() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '5. DÍAS CON MAYOR FLUJO DE VENTAS', 0, 1);
        $this->Ln(2);

        $peakDays = $this->getPeakDays();

        if (count($peakDays) > 0) {
            // Tabla de top 5 días
            $this->SetFont('Courier', '', 9);
            $this->SetFillColor(102, 126, 234);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(40, 7, 'FECHA', 1, 0, 'C', true);
            $this->Cell(30, 7, 'DÍA', 1, 0, 'C', true);
            $this->Cell(40, 7, 'PEDIDOS', 1, 0, 'C', true);
            $this->Cell(50, 7, 'VENTAS', 1, 0, 'C', true);
            $this->Cell(30, 7, '% TOTAL', 1, 1, 'C', true);

            $this->SetFont('Courier', '', 9);
            $this->SetTextColor(51, 51, 51);
            $fill = false;

            foreach (array_slice($peakDays, 0, 5) as $day) {
                $this->Cell(40, 6, date('d/m/Y', strtotime($day['sale_date'])), 1, 0, 'C', $fill);
                $this->Cell(30, 6, $this->getDayName($day['day_of_week']), 1, 0, 'C', $fill);
                $this->Cell(40, 6, number_format($day['order_count']), 1, 0, 'C', $fill);
                $this->Cell(50, 6, '$' . number_format($day['daily_total'], 0, ',', '.'), 1, 0, 'R', $fill);
                $this->Cell(30, 6, number_format($day['percentage'], 2) . '%', 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Tiempo promedio de entrega
     */
    private function addDeliveryTimeAnalysis() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '6. TIEMPO PROMEDIO DE ENTREGA', 0, 1);
        $this->Ln(2);

        $deliveryTimes = $this->getDeliveryTimes();

        if (is_array($deliveryTimes) && isset($deliveryTimes['total_delivered']) && $deliveryTimes['total_delivered'] > 0) {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(51, 51, 51);
            $this->MultiCell(0, 6,
                "Tiempo promedio general: " . number_format($deliveryTimes['avg_days'] ?? 0, 1) . " dias\n" .
                "Entrega mas rapida: " . number_format($deliveryTimes['min_days'] ?? 0) . " dias\n" .
                "Entrega mas lenta: " . number_format($deliveryTimes['max_days'] ?? 0) . " dias\n" .
                "Pedidos entregados: " . number_format($deliveryTimes['total_delivered'])
            );

            // Top productos por tiempo de entrega
            if (isset($deliveryTimes['by_product']) && count($deliveryTimes['by_product']) > 0) {
                $this->Ln(3);
                $this->SetFont('Courier', '', 10);
                $this->Cell(0, 6, 'Tiempo de entrega por producto:', 0, 1);

                $this->SetFont('Courier', '', 9);
                $this->SetFillColor(240, 240, 240);
                $this->Cell(100, 6, 'PRODUCTO', 1, 0, 'L', true);
                $this->Cell(45, 6, 'TIEMPO PROM.', 1, 0, 'C', true);
                $this->Cell(45, 6, 'ENTREGAS', 1, 1, 'C', true);

                $this->SetFont('Courier', '', 9);
                foreach (array_slice($deliveryTimes['by_product'], 0, 5) as $product) {
                    $this->Cell(100, 6, substr($product['product_name'], 0, 40), 1, 0, 'L');
                    $this->Cell(45, 6, number_format($product['avg_delivery_days'], 1) . ' dias', 1, 0, 'C');
                    $this->Cell(45, 6, number_format($product['deliveries']), 1, 1, 'C');
                }
            }
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Análisis regional
     */
    private function addRegionalAnalysis() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '7. REGIONES CON MÁS COMPRAS', 0, 1);
        $this->Ln(2);

        $regions = $this->getTopRegions();

        if (count($regions) > 0) {
            $this->SetFont('Courier', '', 9);
            $this->SetFillColor(102, 126, 234);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(70, 7, 'DEPARTAMENTO', 1, 0, 'C', true);
            $this->Cell(40, 7, 'PEDIDOS', 1, 0, 'C', true);
            $this->Cell(50, 7, 'VENTAS', 1, 0, 'C', true);
            $this->Cell(30, 7, '% TOTAL', 1, 1, 'C', true);

            $this->SetFont('Courier', '', 9);
            $this->SetTextColor(51, 51, 51);
            $fill = false;

            foreach (array_slice($regions, 0, 10) as $region) {
                $this->Cell(70, 6, $region['department'], 1, 0, 'L', $fill);
                $this->Cell(40, 6, number_format($region['order_count']), 1, 0, 'C', $fill);
                $this->Cell(50, 6, '$' . number_format($region['total_sales'], 0, ',', '.'), 1, 0, 'R', $fill);
                $this->Cell(30, 6, number_format($region['percentage'], 2) . '%', 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }

        $this->Ln(5);
    }

    /**
     * Clientes más fieles
     */
    private function addLoyalCustomers() {
        $this->SetFont('Courier', '', 14);
        $this->SetTextColor(51, 51, 51);
        $this->Cell(0, 10, '8. CLIENTES MÁS FIELES', 0, 1);
        $this->Ln(2);

        $customers = $this->getLoyalCustomers();

        if (count($customers) > 0) {
            $this->SetFont('Courier', '', 9);
            $this->SetFillColor(102, 126, 234);
            $this->SetTextColor(255, 255, 255);
            $this->Cell(60, 7, 'CLIENTE', 1, 0, 'C', true);
            $this->Cell(30, 7, 'PEDIDOS', 1, 0, 'C', true);
            $this->Cell(50, 7, 'TOTAL GASTADO', 1, 0, 'C', true);
            $this->Cell(50, 7, 'TICKET PROM.', 1, 1, 'C', true);

            $this->SetFont('Courier', '', 9);
            $this->SetTextColor(51, 51, 51);
            $fill = false;

            foreach (array_slice($customers, 0, 10) as $customer) {
                $this->Cell(60, 6, substr($customer['customer_name'], 0, 25), 1, 0, 'L', $fill);
                $this->Cell(30, 6, number_format($customer['total_orders']), 1, 0, 'C', $fill);
                $this->Cell(50, 6, '$' . number_format($customer['total_spent'], 0, ',', '.'), 1, 0, 'R', $fill);
                $this->Cell(50, 6, '$' . number_format($customer['avg_order'], 0, ',', '.'), 1, 1, 'R', $fill);
                $fill = !$fill;
            }
        } else {
            $this->SetFont('Courier', '', 10);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 6, 'Sin registros actuales para el periodo seleccionado', 0, 1, 'C');
        }
    }

    /**
     * Agregar gráficos estadísticos
     */
    private function addStatisticalCharts() {
        $this->SetFont('Courier', '', 16);
        $this->SetTextColor(102, 126, 234);
        $this->Cell(0, 10, 'GRÁFICOS ESTADÍSTICOS', 0, 1, 'C');
        $this->Ln(5);

        // Aquí se pueden agregar gráficos usando librerías de gráficos
        // o generar imágenes con Chart.js en el servidor
        $this->SetFont('Courier', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->MultiCell(0, 6,
            "Los graficos interactivos estan disponibles en el panel de administracion web.\n\n" .
            "Este reporte incluye los datos mas relevantes en formato tabular para facilitar " .
            "el analisis y la toma de decisiones."
        );
    }

    // ==================== MÉTODOS DE CONSULTA ====================

    private function getGeneralStats() {
        $query = "SELECT
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_revenue,
                    COALESCE(AVG(total_amount), 0) as average_order,
                    COUNT(CASE WHEN status = 'delivered' THEN 1 END) as completed_orders,
                    COUNT(CASE WHEN status IN ('assigned', 'designing', 'manufacturing', 'finished', 'shipped') THEN 1 END) as in_process,
                    COUNT(DISTINCT user_id) as unique_customers,
                    (COUNT(CASE WHEN status = 'delivered' THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)) as conversion_rate
                  FROM orders
                  WHERE DATE(created_at) BETWEEN :start_date AND :end_date";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getTopProduct() {
        $query = "SELECT
                    COALESCE(od.product_name, p.name, 'Producto Desconocido') as product_name,
                    SUM(od.quantity) as total_quantity,
                    COALESCE(SUM(od.quantity * od.price), 0) as total_sales,
                    COALESCE(AVG(od.price), 0) as average_price,
                    COUNT(DISTINCT od.order_id) as order_count
                  FROM order_details od
                  LEFT JOIN orders o ON od.order_id = o.id
                  LEFT JOIN products p ON od.product_id = p.id
                  WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                  GROUP BY product_name
                  ORDER BY total_quantity DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getTopCategory() {
        $query = "SELECT
                    COALESCE(c.name, 'Sin categoría') as category_name,
                    COUNT(DISTINCT od.product_id) as total_products,
                    SUM(od.quantity) as total_quantity,
                    COALESCE(SUM(od.quantity * od.price), 0) as total_sales,
                    (SUM(od.quantity) * 100.0 / (SELECT SUM(quantity) FROM order_details od2
                        JOIN orders o2 ON od2.order_id = o2.id
                        WHERE DATE(o2.created_at) BETWEEN :start_date2 AND :end_date2)) as popularity_percentage
                  FROM order_details od
                  LEFT JOIN orders o ON od.order_id = o.id
                  LEFT JOIN products p ON od.product_id = p.id
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                  GROUP BY c.id, c.name
                  ORDER BY total_sales DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':start_date' => $this->startDate,
            ':end_date' => $this->endDate,
            ':start_date2' => $this->startDate,
            ':end_date2' => $this->endDate
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getTopEmployee() {
        $query = "SELECT
                    u.username as employee_name,
                    COUNT(o.id) as total_orders,
                    COUNT(CASE WHEN o.status = 'delivered' THEN 1 END) as completed_orders,
                    COALESCE(SUM(o.total_amount), 0) as total_sales,
                    (COUNT(CASE WHEN o.status = 'delivered' THEN 1 END) * 100.0 / NULLIF(COUNT(o.id), 0)) as completion_rate
                  FROM orders o
                  JOIN users u ON o.assigned_employee_id = u.id
                  WHERE o.assigned_employee_id IS NOT NULL
                    AND DATE(o.created_at) BETWEEN :start_date AND :end_date
                  GROUP BY u.id, u.username
                  ORDER BY total_sales DESC, completion_rate DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getPeakDays() {
        $query = "SELECT
                    DATE(created_at) as sale_date,
                    DAYOFWEEK(created_at) as day_of_week,
                    COUNT(*) as order_count,
                    COALESCE(SUM(total_amount), 0) as daily_total,
                    (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM orders
                        WHERE DATE(created_at) BETWEEN :start_date2 AND :end_date2)) as percentage
                  FROM orders
                  WHERE DATE(created_at) BETWEEN :start_date AND :end_date
                  GROUP BY DATE(created_at)
                  ORDER BY order_count DESC, daily_total DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':start_date' => $this->startDate,
            ':end_date' => $this->endDate,
            ':start_date2' => $this->startDate,
            ':end_date2' => $this->endDate
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getDeliveryTimes() {
        $query = "SELECT
                    AVG(DATEDIFF(delivered_at, created_at)) as avg_days,
                    MIN(DATEDIFF(delivered_at, created_at)) as min_days,
                    MAX(DATEDIFF(delivered_at, created_at)) as max_days,
                    COUNT(*) as total_delivered
                  FROM orders
                  WHERE delivered_at IS NOT NULL
                    AND DATE(created_at) BETWEEN :start_date AND :end_date";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Obtener tiempos por producto
        $query2 = "SELECT
                    COALESCE(od.product_name, p.name) as product_name,
                    AVG(DATEDIFF(o.delivered_at, o.created_at)) as avg_delivery_days,
                    COUNT(DISTINCT o.id) as deliveries
                  FROM orders o
                  JOIN order_details od ON o.id = od.order_id
                  LEFT JOIN products p ON od.product_id = p.id
                  WHERE o.delivered_at IS NOT NULL
                    AND DATE(o.created_at) BETWEEN :start_date AND :end_date
                  GROUP BY product_name
                  ORDER BY avg_delivery_days ASC";

        $stmt2 = $this->db->prepare($query2);
        $stmt2->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        $result['by_product'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }

    private function getTopRegions() {
        $query = "SELECT
                    department,
                    COUNT(*) as order_count,
                    COALESCE(SUM(total_amount), 0) as total_sales,
                    (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM orders
                        WHERE DATE(created_at) BETWEEN :start_date2 AND :end_date2)) as percentage
                  FROM orders
                  WHERE DATE(created_at) BETWEEN :start_date AND :end_date
                  GROUP BY department
                  ORDER BY order_count DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':start_date' => $this->startDate,
            ':end_date' => $this->endDate,
            ':start_date2' => $this->startDate,
            ':end_date2' => $this->endDate
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getLoyalCustomers() {
        $query = "SELECT
                    customer_name,
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_spent,
                    COALESCE(AVG(total_amount), 0) as avg_order
                  FROM orders
                  WHERE DATE(created_at) BETWEEN :start_date AND :end_date
                  GROUP BY customer_name
                  HAVING total_orders > 1
                  ORDER BY total_orders DESC, total_spent DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute([':start_date' => $this->startDate, ':end_date' => $this->endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener nombre del día de la semana
     */
    private function getDayName($dayNumber) {
        $days = [
            1 => 'Domingo',
            2 => 'Lunes',
            3 => 'Martes',
            4 => 'Miércoles',
            5 => 'Jueves',
            6 => 'Viernes',
            7 => 'Sábado'
        ];
        return $days[$dayNumber] ?? '';
    }
}
