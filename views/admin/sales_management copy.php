<?php
/**
 * SALES MANAGEMENT SYSTEM - HandheldHearts
 * ========================================
 * Sistema completo de gestión de ventas con reportes, análisis y exportación
 * 
 * CARACTERÍSTICAS PRINCIPALES:
 * - Dashboard con estadísticas generales
 * - Visualización interactiva con Chart.js
 * - Filtros avanzados por fecha, estado, empleado
 * - Análisis de productos más vendidos
 * - Exportación a PDF y Excel
 * - Sistema de búsqueda en tiempo real
 * 
 * AUTOR: Sistema HandheldHearts
 * VERSIÓN: 2.0
 * FECHA: 2025-11-26
 */

// ==================== CONFIGURACIÓN DE BASE DE DATOS ====================
// IMPORTANTE: Ajusta estos valores según tu configuración de XAMPP
$db_config = [
    'host' => 'localhost',
    'port' => '3307',  // Tu puerto MySQL personalizado
    'database' => 'handheldhearts_db',
    'username' => 'root',
    'password' => ''
];

// Crear conexión con mysqli
$conn = new mysqli(
    $db_config['host'], 
    $db_config['username'], 
    $db_config['password'], 
    $db_config['database'],
    $db_config['port']
);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar charset para evitar problemas con caracteres especiales
$conn->set_charset("utf8mb4");

// ==================== INICIO DE SESIÓN Y SEGURIDAD ====================
session_start();

// OPCIONAL: Descomentar para requerir autenticación de administrador
/*
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
*/

// ==================== FUNCIONES DE CONSULTA ====================

/**
 * Obtiene estadísticas generales de ventas
 * Retorna: total de ventas, número de pedidos, ticket promedio, etc.
 */
function getGeneralStats($conn, $start_date = null, $end_date = null) {
    $where_clause = "WHERE 1=1";
    
    if ($start_date && $end_date) {
        $where_clause .= " AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'";
    }
    
    $query = "
        SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.total_amount), 0) as total_sales,
            COALESCE(AVG(o.total_amount), 0) as average_ticket,
            COALESCE(SUM(o.subtotal), 0) as total_subtotal,
            COALESCE(SUM(o.shipping_cost), 0) as total_shipping,
            COALESCE(SUM(o.discount_amount), 0) as total_discounts,
            COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders,
            COUNT(DISTINCT CASE WHEN o.status = 'pending' THEN o.id END) as pending_orders,
            COUNT(DISTINCT CASE WHEN o.status IN ('assigned', 'designing', 'manufacturing', 'finished') THEN o.id END) as in_process_orders,
            COUNT(DISTINCT o.user_id) as unique_customers
        FROM orders o
        $where_clause
    ";
    
    $result = $conn->query($query);
    return $result->fetch_assoc();
}

/**
 * Obtiene ventas por estado de pedido
 * Útil para gráficos de distribución
 */
function getSalesByStatus($conn, $start_date = null, $end_date = null) {
    $where_clause = "WHERE 1=1";
    
    if ($start_date && $end_date) {
        $where_clause .= " AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
    }
    
    $query = "
        SELECT 
            status,
            COUNT(*) as order_count,
            COALESCE(SUM(total_amount), 0) as total_amount
        FROM orders
        $where_clause
        GROUP BY status
        ORDER BY order_count DESC
    ";
    
    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Obtiene productos más vendidos
 * Incluye cantidad y monto total de ventas
 */
function getTopProducts($conn, $limit = 10, $start_date = null, $end_date = null) {
    $where_clause = "WHERE 1=1";
    
    if ($start_date && $end_date) {
        $where_clause .= " AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'";
    }
    
    $query = "
        SELECT 
            od.product_id,
            COALESCE(od.product_name, p.name, 'Producto Desconocido') as product_name,
            SUM(od.quantity) as total_quantity,
            COALESCE(SUM(od.quantity * od.price), 0) as total_sales,
            COALESCE(AVG(od.price), 0) as average_price,
            COUNT(DISTINCT od.order_id) as order_count
        FROM order_details od
        LEFT JOIN orders o ON od.order_id = o.id
        LEFT JOIN products p ON od.product_id = p.id
        $where_clause
        GROUP BY od.product_id, product_name
        ORDER BY total_quantity DESC
        LIMIT $limit
    ";
    
    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Obtiene ventas por empleado
 * Muestra rendimiento de cada vendedor
 */
function getSalesByEmployee($conn, $start_date = null, $end_date = null) {
    $where_clause = "WHERE o.assigned_employee_id IS NOT NULL";
    
    if ($start_date && $end_date) {
        $where_clause .= " AND DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'";
    }
    
    $query = "
        SELECT 
            u.id as employee_id,
            u.username as employee_name,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.total_amount), 0) as total_sales,
            COALESCE(AVG(o.total_amount), 0) as average_order,
            COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders
        FROM orders o
        LEFT JOIN users u ON o.assigned_employee_id = u.id
        $where_clause
        GROUP BY u.id, u.username
        ORDER BY total_sales DESC
    ";
    
    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Obtiene ventas diarias para gráficos de tendencia
 * Agrupa ventas por día
 */
function getDailySales($conn, $days = 30) {
    $query = "
        SELECT 
            DATE(created_at) as sale_date,
            COUNT(*) as order_count,
            COALESCE(SUM(total_amount), 0) as daily_total
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
        GROUP BY DATE(created_at)
        ORDER BY sale_date ASC
    ";
    
    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Obtiene lista detallada de pedidos con filtros
 * Función principal para el listado de ventas
 */
function getOrdersList($conn, $filters = []) {
    $where_conditions = ["1=1"];
    
    // Filtro por rango de fechas
    if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
        $start = $conn->real_escape_string($filters['start_date']);
        $end = $conn->real_escape_string($filters['end_date']);
        $where_conditions[] = "DATE(o.created_at) BETWEEN '$start' AND '$end'";
    }
    
    // Filtro por estado
    if (!empty($filters['status'])) {
        $status = $conn->real_escape_string($filters['status']);
        $where_conditions[] = "o.status = '$status'";
    }
    
    // Filtro por empleado
    if (!empty($filters['employee_id'])) {
        $employee_id = intval($filters['employee_id']);
        $where_conditions[] = "o.assigned_employee_id = $employee_id";
    }
    
    // Filtro por búsqueda de texto
    if (!empty($filters['search'])) {
        $search = $conn->real_escape_string($filters['search']);
        $where_conditions[] = "(o.customer_name LIKE '%$search%' 
                               OR o.customer_phone LIKE '%$search%' 
                               OR o.id LIKE '%$search%')";
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    $query = "
        SELECT 
            o.id,
            o.customer_name,
            o.customer_phone,
            o.total_amount,
            o.subtotal,
            o.shipping_cost,
            o.discount_amount,
            o.status,
            o.created_at,
            o.updated_at,
            o.department,
            o.municipality,
            u.username as employee_name,
            (SELECT COUNT(*) FROM order_details WHERE order_id = o.id) as item_count
        FROM orders o
        LEFT JOIN users u ON o.assigned_employee_id = u.id
        $where_clause
        ORDER BY o.created_at DESC
    ";
    
    $result = $conn->query($query);
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

/**
 * Obtiene detalles de un pedido específico
 * Incluye productos y toda la información
 */
function getOrderDetails($conn, $order_id) {
    $order_id = intval($order_id);
    
    // Información general del pedido
    $query = "
        SELECT 
            o.*,
            u.username as employee_name,
            u.email as employee_email
        FROM orders o
        LEFT JOIN users u ON o.assigned_employee_id = u.id
        WHERE o.id = $order_id
    ";
    
    $result = $conn->query($query);
    $order = $result->fetch_assoc();
    
    if (!$order) {
        return null;
    }
    
    // Obtener productos del pedido
    $query = "
        SELECT 
            od.*,
            p.name as product_name_db,
            p.description,
            p.image_url
        FROM order_details od
        LEFT JOIN products p ON od.product_id = p.id
        WHERE od.order_id = $order_id
    ";
    
    $result = $conn->query($query);
    $order['items'] = [];
    
    while ($row = $result->fetch_assoc()) {
        $order['items'][] = $row;
    }
    
    return $order;
}

// ==================== PROCESAMIENTO DE PETICIONES ====================

// Procesar filtros del formulario
$filters = [
    'start_date' => $_GET['start_date'] ?? date('Y-m-01'), // Primer día del mes actual
    'end_date' => $_GET['end_date'] ?? date('Y-m-d'),       // Día actual
    'status' => $_GET['status'] ?? '',
    'employee_id' => $_GET['employee_id'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Obtener datos para el dashboard
$stats = getGeneralStats($conn, $filters['start_date'], $filters['end_date']);
$sales_by_status = getSalesByStatus($conn, $filters['start_date'], $filters['end_date']);
$top_products = getTopProducts($conn, 10, $filters['start_date'], $filters['end_date']);
$sales_by_employee = getSalesByEmployee($conn, $filters['start_date'], $filters['end_date']);
$daily_sales = getDailySales($conn, 30);
$orders_list = getOrdersList($conn, $filters);

// Obtener lista de empleados para el filtro
$employees_query = "SELECT id, username FROM users WHERE role = 'employee' ORDER BY username";
$employees_result = $conn->query($employees_query);
$employees = [];
while ($row = $employees_result->fetch_assoc()) {
    $employees[] = $row;
}

// ==================== FUNCIONES AUXILIARES ====================

/**
 * Formatea números a moneda colombiana
 */
function formatMoney($amount) {
    return '$' . number_format($amount, 0, ',', '.');
}

/**
 * Traduce estados del pedido al español
 */
function translateStatus($status) {
    $translations = [
        'pending' => 'Pendiente',
        'assigned' => 'Asignado',
        'paid' => 'Pagado',
        'ready' => 'Listo',
        'designing' => 'En Diseño',
        'manufacturing' => 'En Fabricación',
        'finished' => 'Finalizado',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado'
    ];
    
    return $translations[$status] ?? ucfirst($status);
}

/**
 * Obtiene clase CSS según el estado
 */
function getStatusClass($status) {
    $classes = [
        'pending' => 'warning',
        'assigned' => 'info',
        'paid' => 'success',
        'ready' => 'primary',
        'designing' => 'info',
        'manufacturing' => 'info',
        'finished' => 'success',
        'shipped' => 'primary',
        'delivered' => 'success'
    ];
    
    return $classes[$status] ?? 'secondary';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Ventas - HandheldHearts</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Chart.js para gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        /* ========== ESTILOS PERSONALIZADOS ========== */
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Estilos de la barra superior */
        .top-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Tarjetas de estadísticas */
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Colores para las tarjetas de estadísticas */
        .stat-card-primary { border-left: 4px solid #667eea; }
        .stat-card-success { border-left: 4px solid #28a745; }
        .stat-card-info { border-left: 4px solid #17a2b8; }
        .stat-card-warning { border-left: 4px solid #ffc107; }
        
        /* Contenedor de gráficos */
        .chart-container {
            position: relative;
            height: 400px;
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        /* Tabla de pedidos */
        .orders-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .orders-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .orders-table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .orders-table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Filtros */
        .filters-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        /* Badges de estado */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        /* Botones de acción */
        .action-btn {
            padding: 0.375rem 0.75rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        /* Tabs personalizados */
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 500;
            padding: 1rem 1.5rem;
        }
        
        .nav-tabs .nav-link.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            background: transparent;
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .stat-card {
                margin-bottom: 1rem;
            }
            
            .chart-container {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    
    <!-- ==================== BARRA SUPERIOR ==================== -->
    <div class="top-bar">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">
                        <i class="bi bi-graph-up-arrow"></i>
                        Gestión de Ventas
                    </h1>
                    <small>Panel de análisis y reportes</small>
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-light" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir
                    </button>
                    <button class="btn btn-light" onclick="exportToExcel()">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container-fluid py-4">
        
        <!-- ==================== SECCIÓN DE FILTROS ==================== -->
        <div class="filters-section fade-in">
            <form method="GET" action="" id="filtersForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Fecha Inicial</label>
                        <input type="date" class="form-control" name="start_date" 
                               value="<?php echo $filters['start_date']; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha Final</label>
                        <input type="date" class="form-control" name="end_date" 
                               value="<?php echo $filters['end_date']; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="status">
                            <option value="">Todos los estados</option>
                            <option value="pending" <?php echo $filters['status'] == 'pending' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="assigned" <?php echo $filters['status'] == 'assigned' ? 'selected' : ''; ?>>Asignado</option>
                            <option value="paid" <?php echo $filters['status'] == 'paid' ? 'selected' : ''; ?>>Pagado</option>
                            <option value="ready" <?php echo $filters['status'] == 'ready' ? 'selected' : ''; ?>>Listo</option>
                            <option value="designing" <?php echo $filters['status'] == 'designing' ? 'selected' : ''; ?>>En Diseño</option>
                            <option value="manufacturing" <?php echo $filters['status'] == 'manufacturing' ? 'selected' : ''; ?>>En Fabricación</option>
                            <option value="finished" <?php echo $filters['status'] == 'finished' ? 'selected' : ''; ?>>Finalizado</option>
                            <option value="shipped" <?php echo $filters['status'] == 'shipped' ? 'selected' : ''; ?>>Enviado</option>
                            <option value="delivered" <?php echo $filters['status'] == 'delivered' ? 'selected' : ''; ?>>Entregado</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Empleado</label>
                        <select class="form-select" name="employee_id">
                            <option value="">Todos los empleados</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>" 
                                        <?php echo $filters['employee_id'] == $emp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($emp['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Filtrar
                            </button>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Buscar por cliente, teléfono o número de pedido..."
                               value="<?php echo htmlspecialchars($filters['search']); ?>">
                    </div>
                </div>
            </form>
        </div>
        
        <!-- ==================== TARJETAS DE ESTADÍSTICAS ==================== -->
        <div class="row mb-4 fade-in">
            <div class="col-md-3">
                <div class="card stat-card stat-card-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Ventas Totales</p>
                                <h3 class="stat-value"><?php echo formatMoney($stats['total_sales']); ?></h3>
                                <small class="text-muted"><?php echo $stats['total_orders']; ?> pedidos</small>
                            </div>
                            <div class="stat-icon text-primary">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card stat-card stat-card-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Ticket Promedio</p>
                                <h3 class="stat-value"><?php echo formatMoney($stats['average_ticket']); ?></h3>
                                <small class="text-muted">Por pedido</small>
                            </div>
                            <div class="stat-icon text-success">
                                <i class="bi bi-receipt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card stat-card stat-card-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Pedidos Completados</p>
                                <h3 class="stat-value"><?php echo $stats['completed_orders']; ?></h3>
                                <small class="text-muted">
                                    <?php 
                                    $completion_rate = $stats['total_orders'] > 0 
                                        ? round(($stats['completed_orders'] / $stats['total_orders']) * 100) 
                                        : 0;
                                    echo $completion_rate . '% completado';
                                    ?>
                                </small>
                            </div>
                            <div class="stat-icon text-info">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card stat-card stat-card-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Clientes Únicos</p>
                                <h3 class="stat-value"><?php echo $stats['unique_customers']; ?></h3>
                                <small class="text-muted">Total de clientes</small>
                            </div>
                            <div class="stat-icon text-warning">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- ==================== TABS DE NAVEGACIÓN ==================== -->
        <ul class="nav nav-tabs mb-4" id="mainTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="dashboard-tab" data-bs-toggle="tab" 
                        data-bs-target="#dashboard" type="button" role="tab">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="orders-tab" data-bs-toggle="tab" 
                        data-bs-target="#orders" type="button" role="tab">
                    <i class="bi bi-list-ul"></i> Lista de Pedidos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="products-tab" data-bs-toggle="tab" 
                        data-bs-target="#products" type="button" role="tab">
                    <i class="bi bi-box-seam"></i> Productos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="employees-tab" data-bs-toggle="tab" 
                        data-bs-target="#employees" type="button" role="tab">
                    <i class="bi bi-person-badge"></i> Empleados
                </button>
            </li>
        </ul>
        
        <!-- ==================== CONTENIDO DE TABS ==================== -->
        <div class="tab-content" id="mainTabsContent">
            
            <!-- TAB: DASHBOARD -->
            <div class="tab-pane fade show active" id="dashboard" role="tabpanel">
                <div class="row">
                    <!-- Gráfico de ventas diarias -->
                    <div class="col-md-8 mb-4">
                        <div class="chart-container">
                            <h5 class="mb-3">
                                <i class="bi bi-graph-up"></i>
                                Tendencia de Ventas (Últimos 30 días)
                            </h5>
                            <canvas id="dailySalesChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Gráfico de estados -->
                    <div class="col-md-4 mb-4">
                        <div class="chart-container">
                            <h5 class="mb-3">
                                <i class="bi bi-pie-chart"></i>
                                Distribución por Estado
                            </h5>
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Estadísticas adicionales -->
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-bar-chart"></i>
                                    Resumen Detallado
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-3 border-end">
                                        <h6 class="text-muted">Subtotal Productos</h6>
                                        <h4><?php echo formatMoney($stats['total_subtotal']); ?></h4>
                                    </div>
                                    <div class="col-md-3 border-end">
                                        <h6 class="text-muted">Costos de Envío</h6>
                                        <h4><?php echo formatMoney($stats['total_shipping']); ?></h4>
                                    </div>
                                    <div class="col-md-3 border-end">
                                        <h6 class="text-muted">Descuentos Aplicados</h6>
                                        <h4><?php echo formatMoney($stats['total_discounts']); ?></h4>
                                    </div>
                                    <div class="col-md-3">
                                        <h6 class="text-muted">Pedidos en Proceso</h6>
                                        <h4><?php echo $stats['in_process_orders']; ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- TAB: LISTA DE PEDIDOS -->
            <div class="tab-pane fade" id="orders" role="tabpanel">
                <div class="orders-table">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Teléfono</th>
                                    <th>Ubicación</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Empleado</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders_list)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                            <p class="text-muted mt-2">No se encontraron pedidos con los filtros aplicados</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders_list as $order): ?>
                                        <tr>
                                            <td><strong>#<?php echo $order['id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                            <td><?php echo htmlspecialchars($order['customer_phone']); ?></td>
                                            <td>
                                                <small>
                                                    <?php echo htmlspecialchars($order['municipality']); ?>,
                                                    <?php echo htmlspecialchars($order['department']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $order['item_count']; ?> items</span>
                                            </td>
                                            <td><strong><?php echo formatMoney($order['total_amount']); ?></strong></td>
                                            <td>
                                                <span class="status-badge bg-<?php echo getStatusClass($order['status']); ?>">
                                                    <?php echo translateStatus($order['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo $order['employee_name'] ? htmlspecialchars($order['employee_name']) : '<span class="text-muted">Sin asignar</span>'; ?>
                                            </td>
                                            <td>
                                                <small><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-primary action-btn" 
                                                        onclick="viewOrderDetails(<?php echo $order['id']; ?>)"
                                                        title="Ver detalles">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- TAB: PRODUCTOS MÁS VENDIDOS -->
            <div class="tab-pane fade" id="products" role="tabpanel">
                <div class="row">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5 class="mb-3">
                                <i class="bi bi-trophy"></i>
                                Top 10 Productos Más Vendidos
                            </h5>
                            <canvas id="topProductsChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Ranking de Productos</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <?php foreach (array_slice($top_products, 0, 10) as $index => $product): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-bold"><?php echo $index + 1; ?>. <?php echo htmlspecialchars($product['product_name']); ?></div>
                                                <small class="text-muted"><?php echo $product['total_quantity']; ?> vendidos</small>
                                            </div>
                                            <span class="badge bg-primary rounded-pill">
                                                <?php echo formatMoney($product['total_sales']); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- TAB: RENDIMIENTO DE EMPLEADOS -->
            <div class="tab-pane fade" id="employees" role="tabpanel">
                <div class="row">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5 class="mb-3">
                                <i class="bi bi-person-check"></i>
                                Ventas por Empleado
                            </h5>
                            <canvas id="employeeSalesChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Ranking de Empleados</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <?php foreach ($sales_by_employee as $index => $employee): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="fw-bold">
                                                    <?php echo $index + 1; ?>. <?php echo htmlspecialchars($employee['employee_name']); ?>
                                                </div>
                                                <span class="badge bg-success">
                                                    <?php echo formatMoney($employee['total_sales']); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between text-muted small">
                                                <span><?php echo $employee['total_orders']; ?> pedidos</span>
                                                <span><?php echo $employee['completed_orders']; ?> completados</span>
                                            </div>
                                            <div class="progress mt-2" style="height: 5px;">
                                                <div class="progress-bar bg-success" role="progressbar" 
                                                     style="width: <?php echo ($employee['completed_orders'] / $employee['total_orders']) * 100; ?>%">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- ==================== MODAL PARA DETALLES DEL PEDIDO ==================== -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- ==================== SCRIPTS DE GRÁFICOS ==================== -->
    <script>
        // ========== CONFIGURACIÓN DE DATOS PARA GRÁFICOS ==========
        
        // Datos de ventas diarias
        const dailySalesData = <?php echo json_encode($daily_sales); ?>;
        
        // Datos de estados
        const statusData = <?php echo json_encode($sales_by_status); ?>;
        
        // Datos de productos
        const productsData = <?php echo json_encode($top_products); ?>;
        
        // Datos de empleados
        const employeesData = <?php echo json_encode($sales_by_employee); ?>;
        
        // ========== GRÁFICO DE VENTAS DIARIAS ==========
        const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
        new Chart(dailySalesCtx, {
            type: 'line',
            data: {
                labels: dailySalesData.map(item => {
                    const date = new Date(item.sale_date);
                    return date.toLocaleDateString('es-CO', { month: 'short', day: 'numeric' });
                }),
                datasets: [{
                    label: 'Ventas Diarias',
                    data: dailySalesData.map(item => item.daily_total),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Ventas: $' + context.parsed.y.toLocaleString('es-CO');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString('es-CO');
                            }
                        }
                    }
                }
            }
        });
        
        // ========== GRÁFICO DE DISTRIBUCIÓN POR ESTADO ==========
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(item => {
                    const translations = {
                        'pending': 'Pendiente',
                        'assigned': 'Asignado',
                        'paid': 'Pagado',
                        'ready': 'Listo',
                        'designing': 'En Diseño',
                        'manufacturing': 'En Fabricación',
                        'finished': 'Finalizado',
                        'shipped': 'Enviado',
                        'delivered': 'Entregado'
                    };
                    return translations[item.status] || item.status;
                }),
                datasets: [{
                    data: statusData.map(item => item.order_count),
                    backgroundColor: [
                        '#667eea',
                        '#764ba2',
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#dc3545',
                        '#6c757d',
                        '#e83e8c',
                        '#20c997'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' pedidos';
                            }
                        }
                    }
                }
            }
        });
        
        // ========== GRÁFICO DE TOP PRODUCTOS ==========
        const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: productsData.map(item => {
                    const name = item.product_name;
                    return name.length > 30 ? name.substring(0, 30) + '...' : name;
                }),
                datasets: [{
                    label: 'Unidades Vendidas',
                    data: productsData.map(item => item.total_quantity),
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            afterLabel: function(context) {
                                const product = productsData[context.dataIndex];
                                return 'Ventas: $' + product.total_sales.toLocaleString('es-CO');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // ========== GRÁFICO DE VENTAS POR EMPLEADO ==========
        const employeeSalesCtx = document.getElementById('employeeSalesChart').getContext('2d');
        new Chart(employeeSalesCtx, {
            type: 'bar',
            data: {
                labels: employeesData.map(item => item.employee_name),
                datasets: [{
                    label: 'Ventas Totales',
                    data: employeesData.map(item => item.total_sales),
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: '#28a745',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const employee = employeesData[context.dataIndex];
                                return [
                                    'Ventas: $' + context.parsed.y.toLocaleString('es-CO'),
                                    'Pedidos: ' + employee.total_orders,
                                    'Completados: ' + employee.completed_orders
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString('es-CO');
                            }
                        }
                    }
                }
            }
        });
        
        // ========== FUNCIÓN PARA VER DETALLES DEL PEDIDO ==========
        function viewOrderDetails(orderId) {
            const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
            modal.show();
            
            // Cargar detalles mediante AJAX
            fetch('get_order_details.php?order_id=' + orderId)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('orderDetailContent').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('orderDetailContent').innerHTML = 
                        '<div class="alert alert-danger">Error al cargar los detalles del pedido</div>';
                });
        }
        
        // ========== FUNCIÓN PARA EXPORTAR A EXCEL ==========
        function exportToExcel() {
            // Crear una tabla HTML con los datos
            let tableHTML = '<table border="1"><thead><tr>';
            tableHTML += '<th>ID</th><th>Cliente</th><th>Teléfono</th><th>Total</th><th>Estado</th><th>Fecha</th>';
            tableHTML += '</tr></thead><tbody>';
            
            <?php foreach ($orders_list as $order): ?>
            tableHTML += '<tr>';
            tableHTML += '<td><?php echo $order['id']; ?></td>';
            tableHTML += '<td><?php echo addslashes($order['customer_name']); ?></td>';
            tableHTML += '<td><?php echo $order['customer_phone']; ?></td>';
            tableHTML += '<td><?php echo $order['total_amount']; ?></td>';
            tableHTML += '<td><?php echo translateStatus($order['status']); ?></td>';
            tableHTML += '<td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>';
            tableHTML += '</tr>';
            <?php endforeach; ?>
            
            tableHTML += '</tbody></table>';
            
            // Crear blob y descargar
            const blob = new Blob([tableHTML], { type: 'application/vnd.ms-excel' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'ventas_' + new Date().toISOString().split('T')[0] + '.xls';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }
        
        // Auto-submit del formulario cuando cambian los filtros
        document.querySelectorAll('#filtersForm select, #filtersForm input[type="date"]').forEach(element => {
            element.addEventListener('change', function() {
                document.getElementById('filtersForm').submit();
            });
        });
    </script>
    
</body>
</html>

<?php
// Cerrar conexión
$conn->close();
?>