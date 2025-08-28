<div class="admin-dashboard">
    <div class="dashboard-header">
        <h1>Panel de Administración</h1>
        <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
    </div>

    <!-- Estadísticas generales -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/usuario.png" alt="Usuarios">
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_users']); ?></h3>
                <p>Usuarios Registrados</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/empleado.png" alt="Empleados">
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_employees']); ?></h3>
                <p>Empleados Activos</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/agregar-producto.png" alt="Productos">
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['total_products']); ?></h3>
                <p>Productos en Catálogo</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/ventas.png" alt="Ventas">
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($stats['monthly_sales']); ?></h3>
                <p>Ventas del Mes</p>
            </div>
        </div>
    </div>

    <div class="dashboard-columns">
        <!-- Menú principal de opciones -->
        <div class="admin-menu-column">
            <div class="admin-menu">
                <h2>Módulos de Gestión</h2>
                
                <!-- Gestión de ventas - DESTACADO -->
                <a href="index.php?controller=admin&action=salesManagement" class="menu-option featured">
                    <div class="option-content">
                        <img src="public/icons/ventas.png" alt="Ventas">
                        <span>Gestión de Ventas</span>
                        <small>Verificar pagos, gestionar órdenes</small>
                    </div>
                    <div class="option-badge">
                        <span>NUEVO</span>
                    </div>
                </a>

                <!-- Gestión de administradores -->
                <a href="index.php?controller=admin&action=manageAdmins" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/jefe-de-equipo.png" alt="Administradores">
                        <span>Gestión de Administradores</span>
                        <small>Crear, editar y gestionar administradores</small>
                    </div>
                </a>

                <!-- Gestión de empleados -->
                <a href="index.php?controller=admin&action=manageEmployees" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/empleado.png" alt="Empleados">
                        <span>Gestión de Empleados</span>
                        <small>Administrar empleados y asignaciones</small>
                    </div>
                </a>

                <!-- Reportes de ventas -->
                <a href="index.php?controller=admin&action=processReports" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/informe.png" alt="Reportes">
                        <span>Reporte de ventas</span>
                        <small>Reportes individuales de venta</small>
                    </div>
                </a>

                <!-- Gestión de catálogo -->
                <a href="index.php?controller=admin&action=manageCatalog" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/agregar-producto.png" alt="Catálogo">
                        <span>Gestión de Catálogo</span>
                        <small>Productos, drops y ofertas</small>
                    </div>
                </a>

                <!-- Reportes de ventas -->
                <a href="index.php?controller=admin&action=manageReviews" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/buenos-comentarios.png" alt="Reseñas">
                        <span>Gestionar Reseñas</span>
                        <small>Moderar reseñas pendientes de aprobación</small>
                    </div>
                </a>

                <!-- Perfil del administrador -->
                <a href="index.php?controller=admin&action=profile" class="menu-option">
                    <div class="option-content">
                        <img src="public/icons/usuario (1).png" alt="Perfil">
                        <span>Mi Perfil</span>
                        <small>Configuración personal</small>
                    </div>
                </a>
            </div>
        </div>
        <!-- Alertas importantes -->
        <div class="alerts-section-column">
            <div class="alerts-section">
                <h3>Alertas y Pendientes</h3>
                
                <div class="alert-cards">
                    <!-- Alerta de pagos pendientes -->
                    <div class="alert-card urgent">
                        <div class="alert-icon">
                            <img src="public/icons/advertencia.png" alt="Urgente">
                        </div>
                        <div class="alert-content">
                            <h4>Pagos Pendientes</h4>
                            <p>Hay comprobantes de pago esperando verificación</p>
                            <a href="index.php?controller=admin&action=salesManagement&status=pending" class="alert-action">
                                Ver Pagos Pendientes
                            </a>
                        </div>
                        <div class="alert-count">
                            <span id="pendingPaymentsCount">-</span>
                        </div>
                    </div>

                    <!-- Alerta de órdenes sin asignar -->
                    <div class="alert-card warning">
                        <div class="alert-icon">
                            <img src="public/icons/empleado.png" alt="Sin asignar">
                        </div>
                        <div class="alert-content">
                            <h4>Órdenes Sin Asignar</h4>
                            <p>Pedidos que necesitan ser asignados a empleados</p>
                            <a href="index.php?controller=admin&action=salesManagement&employee_id=unassigned" class="alert-action">
                                Asignar Empleados
                            </a>
                        </div>
                        <div class="alert-count">
                            <span id="unassignedOrdersCount">-</span>
                        </div>
                    </div>

                    <!-- Alerta de stock bajo -->
                    <div class="alert-card info">
                        <div class="alert-icon">
                            <img src="public/icons/agregar-producto.png" alt="Stock">
                        </div>
                        <div class="alert-content">
                            <h4>Stock Bajo</h4>
                            <p>Productos con inventario por debajo del mínimo</p>
                            <a href="index.php?controller=admin&action=manageCatalog&filter=low_stock" class="alert-action">
                                Revisar Inventario
                            </a>
                        </div>
                        <div class="alert-count">
                            <span id="lowStockCount">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    

    <!-- Actividad reciente -->
    <div class="recent-activity">
        <h3>Actividad Reciente del Sistema</h3>
        <div class="activity-list" id="recentActivityList">
            <!-- La actividad se carga dinámicamente -->
            <div class="activity-loading">
                <!-- <img src="public/icons/carga-en-la-nube.png" alt="Cargando" > -->
                <span>Cargando actividad reciente...</span>
            </div>
        </div>
        
        <div class="activity-actions">
            <a href="index.php?controller=admin&action=activityLog" class="btn-view-all">
                Ver Todo el Registro
            </a>
        </div>

        <h3>Resumen de Rendimiento</h3>
        
        <div class="performance-cards">
            <div class="performance-card">
                <h4>Ventas Hoy</h4>
                <div class="performance-value">
                    <span id="todaySales">$-</span>
                    <small id="todaySalesChange">-</small>
                </div>
            </div>
            
            <div class="performance-card">
                <h4>Órdenes Completadas</h4>
                <div class="performance-value">
                    <span id="completedOrders">-</span>
                    <small id="completedOrdersChange">-</small>
                </div>
            </div>
            
            <div class="performance-card">
                <h4>Tiempo Promedio</h4>
                <div class="performance-value">
                    <span id="avgCompletionTime">- días</span>
                    <small id="avgTimeChange">-</small>
                </div>
            </div>
            
            <div class="performance-card">
                <h4>Satisfacción Cliente</h4>
                <div class="performance-value">
                    <span id="customerSatisfaction">-%</span>
                    <small id="satisfactionChange">-</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen de rendimiento -->
    <div class="performance-summary">
        
    </div>
</div>
<style>
    .alert-icon img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}
</style>
<script>
// Cargar datos dinámicos del dashboard
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    
    // Actualizar cada 5 minutos
    setInterval(loadDashboardData, 300000);
});

function loadDashboardData() {
    // Cargar contadores de alertas
    fetch('index.php?controller=admin&action=getDashboardAlerts')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('pendingPaymentsCount').textContent = data.pending_payments || 0;
                document.getElementById('unassignedOrdersCount').textContent = data.unassigned_orders || 0;
                document.getElementById('lowStockCount').textContent = data.low_stock || 0;
                
                // Mostrar/ocultar alertas según los datos
                updateAlertVisibility('urgent', data.pending_payments > 0);
                updateAlertVisibility('warning', data.unassigned_orders > 0);
                updateAlertVisibility('info', data.low_stock > 0);
            }
        })
        .catch(error => console.error('Error cargando alertas:', error));

    // Cargar actividad reciente
    fetch('index.php?controller=admin&action=getRecentActivity')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayRecentActivity(data.activities);
            }
        })
        .catch(error => console.error('Error cargando actividad:', error));

    // Cargar métricas de rendimiento
    fetch('index.php?controller=admin&action=getPerformanceMetrics')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updatePerformanceMetrics(data.metrics);
            }
        })
        .catch(error => console.error('Error cargando métricas:', error));
}

function updateAlertVisibility(alertType, show) {
    const alertCard = document.querySelector(`.alert-card.${alertType}`);
    if (alertCard) {
        alertCard.style.display = show ? 'flex' : 'none';
    }
}

function displayRecentActivity(activities) {
    const activityList = document.getElementById('recentActivityList');
    
    if (!activities || activities.length === 0) {
        activityList.innerHTML = `
            <div class="no-activity">
                <img src="public/icons/expediente.png" alt="Sin actividad">
                <span>No hay actividad reciente</span>
            </div>
        `;
        return;
    }
    
    const activityHTML = activities.map(activity => {
        const timeAgo = getTimeAgo(activity.created_at);
        const icon = getActivityIcon(activity.action);
        
        return `
            <div class="activity-item">
                <div class="activity-icon">
                    <img src="public/icons/${icon}" alt="${activity.action}">
                </div>
                <div class="activity-content">
                    <p><strong>${activity.action}:</strong> ${activity.description}</p>
                    <span class="activity-time">${timeAgo}</span>
                </div>
            </div>
        `;
    }).join('');
    
    activityList.innerHTML = activityHTML;
}

function updatePerformanceMetrics(metrics) {
    // Actualizar valores
    document.getElementById('todaySales').textContent = `$${formatNumber(metrics.today_sales || 0)}`;
    document.getElementById('completedOrders').textContent = metrics.completed_orders || 0;
    document.getElementById('avgCompletionTime').textContent = `${metrics.avg_completion_time || 0} días`;
    document.getElementById('customerSatisfaction').textContent = `${metrics.customer_satisfaction || 0}%`;
    
    // Actualizar cambios (comparado con ayer/período anterior)
    updateChange('todaySalesChange', metrics.sales_change);
    updateChange('completedOrdersChange', metrics.orders_change);
    updateChange('avgTimeChange', metrics.time_change);
    updateChange('satisfactionChange', metrics.satisfaction_change);
}

function updateChange(elementId, change) {
    const element = document.getElementById(elementId);
    if (!element || change === undefined) return;
    
    const isPositive = change > 0;
    const isNegative = change < 0;
    
    element.textContent = `${change > 0 ? '+' : ''}${change}%`;
    element.className = isPositive ? 'positive' : (isNegative ? 'negative' : 'neutral');
}

function getActivityIcon(action) {
    const iconMap = {
        'Registro de Administrador': 'jefe-de-equipo.png',
        'Registro de Empleado': 'empleado.png',
        'Nueva Orden': 'hacer-un-pedido.png',
        'Pago Aprobado': 'tarjeta-de-credito.png',
        'Pago Rechazado': 'cancelar.png',
        'Creación de Producto': 'agregar-producto.png',
        'Creación de Drop': 'logotipo-de-dropbox.png',
        'Eliminación de Administrador': 'borrar-usuario.png',
        'Eliminación de Empleado': 'borrar-usuario.png',
        'Exportación CSV': 'carga-en-la-nube.png',
        'Importación CSV': 'carga-en-la-nube.png'
    };
    
    return iconMap[action] || 'expediente.png';
}

function getTimeAgo(dateString) {
    const now = new Date();
    const past = new Date(dateString);
    const diffMs = now - past;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Hace un momento';
    if (diffMins < 60) return `Hace ${diffMins} minuto${diffMins > 1 ? 's' : ''}`;
    if (diffHours < 24) return `Hace ${diffHours} hora${diffHours > 1 ? 's' : ''}`;
    if (diffDays < 30) return `Hace ${diffDays} día${diffDays > 1 ? 's' : ''}`;
    
    return past.toLocaleDateString();
}

function formatNumber(num) {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toString();
}
</script>