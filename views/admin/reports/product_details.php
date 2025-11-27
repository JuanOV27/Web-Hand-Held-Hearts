<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Producto - <?php echo htmlspecialchars($product_details['name']); ?></title>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4CAF50;
            --secondary-color: #2196F3;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .product-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .product-info-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .product-image {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .stat-box h3 {
            margin: 0;
            font-size: 32px;
            font-weight: bold;
        }
        
        .stat-box p {
            margin: 5px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
        
        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .back-btn {
            margin-bottom: 20px;
        }
        
        .sales-table {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="product-header">
        <div class="container">
            <a href="/admin/reports" class="btn btn-light back-btn">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            <h1><i class="fas fa-box"></i> <?php echo htmlspecialchars($product_details['name']); ?></h1>
            <p class="mb-0">Análisis detallado de ventas del producto</p>
        </div>
    </div>

    <div class="container">
        <!-- Información del producto -->
        <div class="row">
            <div class="col-md-4">
                <div class="product-info-card">
                    <?php if ($product_details['image']): ?>
                        <img src="<?php echo htmlspecialchars($product_details['image']); ?>" 
                             alt="<?php echo htmlspecialchars($product_details['name']); ?>" 
                             class="product-image">
                    <?php else: ?>
                        <div class="text-center p-5 bg-light rounded">
                            <i class="fas fa-image fa-5x text-muted"></i>
                            <p class="mt-3 text-muted">Sin imagen</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <h5>Información del Producto</h5>
                        <hr>
                        <p><strong>Categoría:</strong> <?php echo htmlspecialchars($product_details['category_name']); ?></p>
                        <p><strong>Precio:</strong> $<?php echo number_format($product_details['price'], 2); ?></p>
                        <p><strong>Descripción:</strong></p>
                        <p class="text-muted"><?php echo htmlspecialchars($product_details['description']); ?></p>
                        
                        <div class="d-grid gap-2 mt-4">
                            <a href="/products/view/<?php echo $product_details['id']; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-eye"></i> Ver en Tienda
                            </a>
                            <a href="/admin/products/edit/<?php echo $product_details['id']; ?>" 
                               class="btn btn-secondary">
                                <i class="fas fa-edit"></i> Editar Producto
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Estadísticas del producto -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-box" style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);">
                            <h3><?php echo number_format($product_details['total_sold']); ?></h3>
                            <p>Unidades Vendidas</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box" style="background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);">
                            <h3><?php echo number_format($product_details['times_ordered']); ?></h3>
                            <p>Veces Ordenado</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
                            <h3>$<?php echo number_format($product_details['total_revenue'], 2); ?></h3>
                            <p>Ingresos Totales</p>
                        </div>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="filter-card">
                    <form method="GET" action="" id="filterForm">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Fecha Inicio</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $_GET['start_date'] ?? date('Y-m-d', strtotime('-90 days')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">Fecha Fin</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $_GET['end_date'] ?? date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="group_by" class="form-label">Agrupar por</label>
                                <select class="form-select" id="group_by" name="group_by">
                                    <option value="DAY" <?php echo ($_GET['group_by'] ?? 'DAY') == 'DAY' ? 'selected' : ''; ?>>Día</option>
                                    <option value="WEEK" <?php echo ($_GET['group_by'] ?? '') == 'WEEK' ? 'selected' : ''; ?>>Semana</option>
                                    <option value="MONTH" <?php echo ($_GET['group_by'] ?? '') == 'MONTH' ? 'selected' : ''; ?>>Mes</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter"></i> Aplicar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Gráfica de ventas temporales -->
                <div class="chart-container">
                    <h2 class="chart-title">
                        <i class="fas fa-chart-area"></i> Evolución de Ventas en el Tiempo
                    </h2>
                    <canvas id="salesTimelineChart"></canvas>
                </div>
                
                <!-- Métricas adicionales -->
                <div class="chart-container">
                    <h2 class="chart-title">
                        <i class="fas fa-analytics"></i> Métricas de Rendimiento
                    </h2>
                    <canvas id="performanceChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Tabla de ventas detalladas -->
        <div class="sales-table">
            <h2 class="chart-title">
                <i class="fas fa-table"></i> Detalle de Ventas por Fecha
            </h2>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Cantidad Vendida</th>
                            <th>Número de Ventas</th>
                            <th>Ingresos</th>
                            <th>Promedio por Venta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales_by_date as $sale): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($sale['sale_date'])); ?></td>
                            <td>
                                <span class="badge bg-primary">
                                    <?php echo number_format($sale['quantity_sold']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($sale['number_of_sales']); ?></td>
                            <td class="fw-bold text-success">
                                $<?php echo number_format($sale['revenue'], 2); ?>
                            </td>
                            <td>
                                $<?php echo number_format($sale['revenue'] / $sale['number_of_sales'], 2); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td><strong>TOTAL</strong></td>
                            <td>
                                <strong>
                                    <?php echo number_format(array_sum(array_column($sales_by_date, 'quantity_sold'))); ?>
                                </strong>
                            </td>
                            <td>
                                <strong>
                                    <?php echo number_format(array_sum(array_column($sales_by_date, 'number_of_sales'))); ?>
                                </strong>
                            </td>
                            <td class="fw-bold text-success">
                                <strong>
                                    $<?php echo number_format(array_sum(array_column($sales_by_date, 'revenue')), 2); ?>
                                </strong>
                            </td>
                            <td>-</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Datos de PHP a JavaScript
        const timelineData = <?php echo json_encode($timeline_data); ?>;
        
        // GRÁFICA 1: Evolución de ventas en el tiempo (Línea con área)
        const timelineCtx = document.getElementById('salesTimelineChart').getContext('2d');
        const salesTimelineChart = new Chart(timelineCtx, {
            type: 'line',
            data: {
                labels: timelineData.dates.map(date => {
                    const d = new Date(date);
                    return d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short' });
                }),
                datasets: [
                    {
                        label: 'Cantidad Vendida',
                        data: timelineData.quantities,
                        borderColor: '#4CAF50',
                        backgroundColor: 'rgba(76, 175, 80, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Ingresos ($)',
                        data: timelineData.revenues,
                        borderColor: '#2196F3',
                        backgroundColor: 'rgba(33, 150, 243, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Cantidad'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Ingresos ($)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    if (context.dataset.label.includes('Ingresos')) {
                                        label += '$' + context.parsed.y.toLocaleString('es-ES', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    } else {
                                        label += context.parsed.y.toLocaleString();
                                    }
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // GRÁFICA 2: Métricas de rendimiento (Barra)
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(performanceCtx, {
            type: 'bar',
            data: {
                labels: timelineData.dates.map(date => {
                    const d = new Date(date);
                    return d.toLocaleDateString('es-ES', { day: '2-digit', month: 'short' });
                }),
                datasets: [{
                    label: 'Número de Ventas',
                    data: timelineData.sales_count,
                    backgroundColor: '#ff9800',
                    borderColor: '#f57c00',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Número de Ventas'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Ventas: ' + context.parsed.y;
                            }
                        }
                    }
                }
            }
        });
        
        // Validación de fechas
        document.getElementById('filterForm').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('end_date').value);
            
            if (startDate > endDate) {
                e.preventDefault();
                alert('La fecha de inicio no puede ser mayor a la fecha de fin');
            }
        });
    </script>
</body>
</html>