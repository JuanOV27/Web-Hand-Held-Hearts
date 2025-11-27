<?php
/**
 * SALES MANAGEMENT VIEW - HandheldHearts
 * ========================================
 * Vista del sistema de gestión de ventas
 *
 * VARIABLES RECIBIDAS DEL CONTROLADOR:
 * - $sales: Lista de ventas/pedidos
 * - $salesStats: Estadísticas generales
 * - $employees: Lista de empleados activos
 * - $pendingPayments: Pagos pendientes de verificación
 * - $status, $startDate, $endDate, $search, $employeeId: Filtros aplicados
 *
 * AUTOR: Sistema HandheldHearts
 * VERSIÓN: 4.0
 * FECHA: 2025-11-27
 */

// Verificar que las variables necesarias estén definidas
if (!isset($sales)) $sales = [];
if (!isset($salesStats)) $salesStats = [
    'total_orders' => 0,
    'total_revenue' => 0,
    'average_order' => 0,
    'pending_orders' => 0,
    'paid_orders' => 0,
    'in_process' => 0,
    'completed_orders' => 0
];
if (!isset($employees)) $employees = [];
if (!isset($status)) $status = 'all';
if (!isset($startDate)) $startDate = date('Y-01-01'); // Todo el año
if (!isset($endDate)) $endDate = date('Y-12-31'); // Todo el año
if (!isset($search)) $search = '';
if (!isset($employeeId)) $employeeId = 'all';

// Variables para gráficos
if (!isset($salesByStatus)) $salesByStatus = [];
if (!isset($topProducts)) $topProducts = [];
if (!isset($salesByEmployee)) $salesByEmployee = [];
if (!isset($dailySales)) $dailySales = [];

// Función auxiliar para formatear moneda
function formatCurrency($amount) {
    if ($amount === null || $amount === '') {
        return '$0';
    }
    return '$' . number_format((float)$amount, 0, ',', '.');
}

// Función auxiliar para traducir estados
function translateOrderStatus($status) {
    $translations = [
        'pending' => 'Pendiente',
        'paid' => 'Pagado',
        'assigned' => 'Asignado',
        'ready' => 'Listo',
        'designing' => 'En Diseño',
        'manufacturing' => 'En Fabricación',
        'finished' => 'Finalizado',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado'
    ];
    return $translations[$status] ?? ucfirst($status);
}

// Función auxiliar para clases CSS de estado
function getStatusBadgeClass($status) {
    $classes = [
        'pending' => 'warning',
        'paid' => 'success',
        'assigned' => 'info',
        'ready' => 'primary',
        'designing' => 'info',
        'manufacturing' => 'info',
        'finished' => 'success',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger'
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
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .top-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            height: 100%;
            margin-bottom: 1rem;
        }

        .stat-card:hover {
            transform: translateY(-5px);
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

        .filters-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .orders-table-container {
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

        .action-btn {
            padding: 0.375rem 0.75rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .action-btn:hover {
            transform: scale(1.05);
            text-decoration: none;
        }

        .btn-group-actions {
            display: flex;
            gap: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Estilos para gráficos */
        .chart-container {
            position: relative;
            height: 350px;
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .chart-container h5 {
            margin-bottom: 1.5rem;
            color: #495057;
            font-weight: 600;
        }

        .chart-container canvas {
            max-height: 280px;
        }
    </style>
</head>
<body>

    <!-- Barra Superior -->
    <div class="top-bar">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">
                        <i class="bi bi-graph-up-arrow"></i>
                        Gestión de Ventas
                    </h1>
                    <small>Panel de análisis y reportes de ventas</small>
                </div>
                <div class="col-md-6 text-end">
                    <a href="index.php?controller=admin&action=dashboard" class="btn btn-light">
                        <i class="bi bi-arrow-left"></i> Volver al Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4">

        <!-- Tarjetas de Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card border-start border-primary border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Total Ventas</p>
                                <h3 class="stat-value"><?php echo formatCurrency($salesStats['total_revenue']); ?></h3>
                                <small class="text-muted"><?php echo $salesStats['total_orders']; ?> pedidos</small>
                            </div>
                            <div class="stat-icon text-primary">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card stat-card border-start border-success border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Ticket Promedio</p>
                                <h3 class="stat-value"><?php echo formatCurrency($salesStats['average_order']); ?></h3>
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
                <div class="card stat-card border-start border-info border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">En Proceso</p>
                                <h3 class="stat-value"><?php echo $salesStats['in_process']; ?></h3>
                                <small class="text-muted">Pedidos activos</small>
                            </div>
                            <div class="stat-icon text-info">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card stat-card border-start border-warning border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="stat-label">Completados</p>
                                <h3 class="stat-value"><?php echo $salesStats['completed_orders']; ?></h3>
                                <small class="text-muted">Entregados</small>
                            </div>
                            <div class="stat-icon text-warning">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección de Reportes -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="mb-0">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    Generar Reportes PDF
                                </h5>
                                <small class="text-muted">Descarga reportes estadísticos completos con gráficos y análisis detallado</small>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="btn-group" role="group">
                                    <a href="index.php?controller=admin&action=generateSalesReport&type=weekly&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>"
                                       class="btn btn-outline-primary"
                                       title="Reporte de la última semana">
                                        <i class="bi bi-calendar-week"></i>
                                        Reporte Semanal
                                    </a>
                                    <a href="index.php?controller=admin&action=generateSalesReport&type=monthly&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>"
                                       class="btn btn-outline-success"
                                       title="Reporte del mes actual">
                                        <i class="bi bi-calendar-month"></i>
                                        Reporte Mensual
                                    </a>
                                    <a href="index.php?controller=admin&action=generateSalesReport&type=custom&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>"
                                       class="btn btn-outline-info"
                                       title="Reporte con las fechas del filtro actual">
                                        <i class="bi bi-calendar-range"></i>
                                        Reporte Personalizado
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Información adicional -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="alert alert-info mb-0">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>El reporte incluye:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Resumen ejecutivo con métricas clave</li>
                                        <li>Productos y categorías más vendidas</li>
                                        <li>Análisis de rendimiento por empleado</li>
                                        <li>Días con mayor flujo de ventas</li>
                                        <li>Tiempo promedio de entrega por producto</li>
                                        <li>Regiones con más compras</li>
                                        <li>Clientes más fieles</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <h5 class="mb-3">
                <i class="bi bi-funnel"></i> Filtros
            </h5>
            <form method="GET" action="index.php">
                <input type="hidden" name="controller" value="admin">
                <input type="hidden" name="action" value="salesManagement">

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Fecha Inicial</label>
                        <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Fecha Final</label>
                        <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>Todos</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Pagado</option>
                            <option value="assigned" <?php echo $status === 'assigned' ? 'selected' : ''; ?>>Asignado</option>
                            <option value="designing" <?php echo $status === 'designing' ? 'selected' : ''; ?>>En Diseño</option>
                            <option value="manufacturing" <?php echo $status === 'manufacturing' ? 'selected' : ''; ?>>En Fabricación</option>
                            <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Entregado</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Empleado</label>
                        <select class="form-select" name="employee_id">
                            <option value="all" <?php echo $employeeId === 'all' ? 'selected' : ''; ?>>Todos</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>"
                                        <?php echo $employeeId == $emp['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($emp['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Buscar</label>
                        <input type="text" class="form-control" name="search"
                               placeholder="Cliente o # pedido..."
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Sección de Gráficos Estadísticos -->
        <div class="row mb-4">
            <!-- Gráfico de Tendencia de Ventas -->
            <div class="col-md-8">
                <div class="chart-container">
                    <h5>
                        <i class="bi bi-graph-up"></i>
                        Tendencia de Ventas (Últimos 30 días)
                    </h5>
                    <canvas id="dailySalesChart"></canvas>
                </div>
            </div>

            <!-- Gráfico de Distribución por Estado -->
            <div class="col-md-4">
                <div class="chart-container">
                    <h5>
                        <i class="bi bi-pie-chart"></i>
                        Distribución por Estado
                    </h5>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <!-- Gráfico de Top Productos -->
            <div class="col-md-8">
                <div class="chart-container">
                    <h5>
                        <i class="bi bi-trophy"></i>
                        Top 10 Productos Más Vendidos
                    </h5>
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>

            <!-- Gráfico de Ventas por Empleado -->
            <div class="col-md-4">
                <div class="chart-container">
                    <h5>
                        <i class="bi bi-person-check"></i>
                        Ventas por Empleado
                    </h5>
                    <canvas id="employeeSalesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabla de Pedidos -->
        <div class="orders-table-container">
            <div class="table-responsive">
                <table class="table orders-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Teléfono</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Empleado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <h5>No se encontraron pedidos</h5>
                                        <p class="text-muted">Intenta ajustar los filtros de búsqueda</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales as $order): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo formatCurrency($order['total_amount']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusBadgeClass($order['status']); ?>">
                                            <?php echo translateOrderStatus($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $order['employee_name'] ? htmlspecialchars($order['employee_name']) : '<span class="text-muted">Sin asignar</span>'; ?>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group-actions">
                                            <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $order['id']; ?>"
                                               class="btn btn-sm btn-primary action-btn"
                                               title="Ver detalles"
                                               target="_blank">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <a href="index.php?controller=admin&action=orderHistoryViewer&order_id=<?php echo $order['id']; ?>"
                                               class="btn btn-sm btn-info action-btn"
                                               title="Ver historial"
                                               target="_blank">
                                                <i class="bi bi-clock-history"></i>
                                            </a>

                                            <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $order['id']; ?>"
                                               class="btn btn-sm btn-success action-btn"
                                               title="Ver comprobante"
                                               target="_blank">
                                                <i class="bi bi-receipt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Información adicional -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>Total de registros:</strong> <?php echo count($sales); ?> pedidos encontrados
                    <?php if ($status !== 'all'): ?>
                        | <strong>Filtro de estado:</strong> <?php echo translateOrderStatus($status); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Scripts para gráficos -->
    <script>
        // Preparar datos desde PHP
        const dailySalesData = <?php echo json_encode($dailySales); ?>;
        const statusData = <?php echo json_encode($salesByStatus); ?>;
        const topProductsData = <?php echo json_encode($topProducts); ?>;
        const employeesData = <?php echo json_encode($salesByEmployee); ?>;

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
                    label: 'Ventas del Día',
                    data: dailySalesData.map(item => parseFloat(item.daily_total)),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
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
                        'paid': 'Pagado',
                        'assigned': 'Asignado',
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
                    data: statusData.map(item => parseInt(item.order_count)),
                    backgroundColor: [
                        '#ffc107',
                        '#28a745',
                        '#17a2b8',
                        '#667eea',
                        '#6f42c1',
                        '#fd7e14',
                        '#20c997',
                        '#007bff',
                        '#28a745'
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
                        position: 'right',
                        labels: {
                            boxWidth: 15,
                            padding: 10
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
                labels: topProductsData.map(item => item.product_name.substring(0, 30) + (item.product_name.length > 30 ? '...' : '')),
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: topProductsData.map(item => parseInt(item.total_quantity)),
                    backgroundColor: '#667eea',
                    borderColor: '#667eea',
                    borderWidth: 1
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
                                const product = topProductsData[context.dataIndex];
                                return 'Ventas: $' + parseFloat(product.total_sales).toLocaleString('es-CO');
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
                    data: employeesData.map(item => parseFloat(item.total_sales)),
                    backgroundColor: '#28a745',
                    borderColor: '#28a745',
                    borderWidth: 1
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
                            },
                            afterLabel: function(context) {
                                const employee = employeesData[context.dataIndex];
                                return 'Pedidos: ' + employee.total_orders;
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
    </script>

</body>
</html>
