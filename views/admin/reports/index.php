<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Ventas - Dashboard</title>
    
    <!-- Chart.js para gráficas -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Bootstrap para diseño responsive -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4CAF50;
            --secondary-color: #2196F3;
            --danger-color: #f44336;
            --warning-color: #ff9800;
            --dark-color: #333;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .stat-card .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .stat-card.sales { border-left: 4px solid var(--primary-color); }
        .stat-card.revenue { border-left: 4px solid var(--secondary-color); }
        .stat-card.products { border-left: 4px solid var(--warning-color); }
        .stat-card.average { border-left: 4px solid var(--danger-color); }
        
        .stat-card .icon.sales { color: var(--primary-color); }
        .stat-card .icon.revenue { color: var(--secondary-color); }
        .stat-card .icon.products { color: var(--warning-color); }
        .stat-card .icon.average { color: var(--danger-color); }
        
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
            color: var(--dark-color);
        }
        
        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .product-table {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .product-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .product-link:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }
        
        .btn-export {
            margin-right: 10px;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }
        
        .loading.active {
            display: block;
        }
        
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-chart-line"></i> Dashboard de Reportes de Ventas</h1>
            <p class="mb-0">Análisis detallado de ventas y estadísticas de productos</p>
        </div>
    </div>

    <div class="container">
        <!-- Filtros de fecha -->
        <div class="filter-card no-print">
            <form method="GET" action="" id="filterForm">
                <div class="row align-items-end">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days')); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $_GET['end_date'] ?? date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetDates()">
                            <i class="fas fa-undo"></i> Reiniciar
                        </button>
                        <div class="btn-group float-end">
                            <button type="button" class="btn btn-success btn-export" onclick="exportPDF()">
                                <i class="fas fa-file-pdf"></i> PDF
                            </button>
                            <button type="button" class="btn btn-success btn-export" onclick="exportExcel()">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tarjetas de estadísticas -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card sales">
                    <div class="icon sales">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h3><?php echo number_format($statistics['total_sales']); ?></h3>
                    <p class="text-muted mb-0">Total Ventas</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card revenue">
                    <div class="icon revenue">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <h3>$<?php echo number_format($statistics['total_revenue'], 2); ?></h3>
                    <p class="text-muted mb-0">Ingresos Totales</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card products">
                    <div class="icon products">
                        <i class="fas fa-box"></i>
                    </div>
                    <h3><?php echo number_format($statistics['total_items_sold']); ?></h3>
                    <p class="text-muted mb-0">Items Vendidos</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card average">
                    <div class="icon average">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3>$<?php echo number_format($statistics['avg_sale_value'], 2); ?></h3>
                    <p class="text-muted mb-0">Promedio por Venta</p>
                </div>
            </div>
        </div>

        <!-- Gráfica de productos más vendidos -->
        <div class="chart-container">
            <h2 class="chart-title">
                <i class="fas fa-trophy"></i> Top 10 Productos Más Vendidos
            </h2>
            <canvas id="topProductsChart" height="80"></canvas>
        </div>

        <!-- Gráficas en dos columnas -->
        <div class="row">
            <!-- Ventas por categoría -->
            <div class="col-md-6">
                <div class="chart-container">
                    <h2 class="chart-title">
                        <i class="fas fa-layer-group"></i> Ventas por Categoría
                    </h2>
                    <canvas id="categoriesChart"></canvas>
                </div>
            </div>

            <!-- Distribución de ingresos -->
            <div class="col-md-6">
                <div class="chart-container">
                    <h2 class="chart-title">
                        <i class="fas fa-pie-chart"></i> Distribución de Ingresos
                    </h2>
                    <canvas id="revenueDistributionChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabla detallada de productos -->
        <div class="product-table">
            <h2 class="chart-title">
                <i class="fas fa-table"></i> Detalle de Productos Vendidos
            </h2>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Cantidad Vendida</th>
                            <th>Órdenes</th>
                            <th>Ingresos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $position = 1;
                        foreach ($top_products as $product): 
                        ?>
                        <tr>
                            <td><?php echo $position; ?></td>
                            <td>
                                <a href="/admin/reports/product/<?php echo $product['id']; ?>" 
                                   class="product-link">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <span class="badge bg-primary">
                                    <?php echo number_format($product['total_quantity_sold']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($product['total_orders']); ?></td>
                            <td class="fw-bold text-success">
                                $<?php echo number_format($product['total_revenue'], 2); ?>
                            </td>
                            <td>
                                <a href="/admin/reports/product/<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-info" title="Ver Detalles">
                                    <i class="fas fa-chart-line"></i>
                                </a>
                                <a href="/products/view/<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-secondary" title="Ver Producto">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                        $position++;
                        endforeach; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="loading" id="loading">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
        <p class="mt-2">Generando reporte...</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Datos de PHP a JavaScript
        const chartData = <?php echo json_encode($chart_data); ?>;
        
        // Configuración de colores
        const colors = {
            primary: '#4CAF50',
            secondary: '#2196F3',
            warning: '#ff9800',
            danger: '#f44336',
            info: '#00bcd4',
            purple: '#9c27b0'
        };
        
        // Generar paleta de colores para múltiples elementos
        function generateColorPalette(count) {
            const baseColors = [
                '#4CAF50', '#2196F3', '#ff9800', '#f44336', 
                '#9c27b0', '#00bcd4', '#795548', '#607d8b'
            ];
            const palette = [];
            for (let i = 0; i < count; i++) {
                palette.push(baseColors[i % baseColors.length]);
            }
            return palette;
        }
        
        // GRÁFICA 1: Top Productos Más Vendidos (Barra Horizontal)
        const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        const topProductsChart = new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: chartData.products.labels,
                datasets: [
                    {
                        label: 'Cantidad Vendida',
                        data: chartData.products.quantities,
                        backgroundColor: colors.primary,
                        borderColor: colors.primary,
                        borderWidth: 1,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Ingresos ($)',
                        data: chartData.products.revenues,
                        backgroundColor: colors.secondary,
                        borderColor: colors.secondary,
                        borderWidth: 1,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                indexAxis: 'y',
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
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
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
                                if (context.parsed.x !== null) {
                                    if (context.dataset.label.includes('Ingresos')) {
                                        label += '$' + context.parsed.x.toLocaleString('es-ES', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    } else {
                                        label += context.parsed.x.toLocaleString();
                                    }
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // GRÁFICA 2: Ventas por Categoría (Gráfica de Dona)
        const categoriesCtx = document.getElementById('categoriesChart').getContext('2d');
        const categoriesChart = new Chart(categoriesCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.categories.labels,
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: chartData.categories.quantities,
                    backgroundColor: generateColorPalette(chartData.categories.labels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // GRÁFICA 3: Distribución de Ingresos por Categoría (Gráfica de Pastel)
        const revenueCtx = document.getElementById('revenueDistributionChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'pie',
            data: {
                labels: chartData.categories.labels,
                datasets: [{
                    label: 'Ingresos',
                    data: chartData.categories.revenues,
                    backgroundColor: generateColorPalette(chartData.categories.labels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: $${value.toLocaleString('es-ES', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                })} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Función para reiniciar fechas
        function resetDates() {
            const endDate = new Date();
            const startDate = new Date();
            startDate.setDate(startDate.getDate() - 30);
            
            document.getElementById('start_date').value = startDate.toISOString().split('T')[0];
            document.getElementById('end_date').value = endDate.toISOString().split('T')[0];
            
            document.getElementById('filterForm').submit();
        }
        
        // Función para exportar a PDF
        function exportPDF() {
            const loading = document.getElementById('loading');
            loading.classList.add('active');
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/admin/reports/export/pdf';
            
            const startDate = document.createElement('input');
            startDate.type = 'hidden';
            startDate.name = 'start_date';
            startDate.value = document.getElementById('start_date').value;
            form.appendChild(startDate);
            
            const endDate = document.createElement('input');
            endDate.type = 'hidden';
            endDate.name = 'end_date';
            endDate.value = document.getElementById('end_date').value;
            form.appendChild(endDate);
            
            document.body.appendChild(form);
            form.submit();
            
            setTimeout(() => {
                loading.classList.remove('active');
                document.body.removeChild(form);
            }, 2000);
        }
        
        // Función para exportar a Excel
        function exportExcel() {
            const loading = document.getElementById('loading');
            loading.classList.add('active');
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/admin/reports/export/excel';
            
            const startDate = document.createElement('input');
            startDate.type = 'hidden';
            startDate.name = 'start_date';
            startDate.value = document.getElementById('start_date').value;
            form.appendChild(startDate);
            
            const endDate = document.createElement('input');
            endDate.type = 'hidden';
            endDate.name = 'end_date';
            endDate.value = document.getElementById('end_date').value;
            form.appendChild(endDate);
            
            document.body.appendChild(form);
            form.submit();
            
            setTimeout(() => {
                loading.classList.remove('active');
                document.body.removeChild(form);
            }, 2000);
        }
        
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