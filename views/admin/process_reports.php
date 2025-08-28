<link rel="stylesheet" href="public/css/style-admin-sales.css">

<div class="process-reports-management">
    <div class="management-header">
        <h1>
            <img src="public/icons/informe.png" alt="Reportes" class="page-icon">
            Reportes de Proceso
        </h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=dashboard" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver al Dashboard
            </a>
            <button onclick="exportAllReports()" class="btn-export">
                <img src="public/icons/exportar.png" alt="Exportar">
                Exportar Todos
            </button>
        </div>
    </div>

    <!-- Estadísticas de reportes -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/informe.png" alt="Total">
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total_reports']; ?></h3>
                <p>Total de Reportes</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/campana.png" alt="Hoy">
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['today_reports']; ?></h3>
                <p>Generados Hoy</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/expediente.png" alt="Semana">
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['week_reports']; ?></h3>
                <p>Esta Semana</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/celebracion.png" alt="Mes">
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['month_reports']; ?></h3>
                <p>Este Mes</p>
            </div>
        </div>
    </div>

    <!-- Lista de reportes -->
    <div class="reports-section">
        <h2>Reportes Disponibles</h2>
        
        <?php if (!empty($reports)): ?>
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Orden</th>
                            <th>Cliente</th>
                            <th>Empleado</th>
                            <th>Monto</th>
                            <th>Fecha Generación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo str_pad($report['order_id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                </td>
                                <td>
                                    <div class="customer-info">
                                        <strong><?php echo htmlspecialchars($report['customer_name']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($report['employee_first_name']): ?>
                                        <span class="employee-info">
                                            <?php echo htmlspecialchars($report['employee_first_name'] . ' ' . $report['employee_last_name']); ?>
                                            <small>(<?php echo htmlspecialchars($report['employee_username']); ?>)</small>
                                        </span>
                                    <?php else: ?>
                                        <span class="no-employee">Sin empleado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong>$<?php echo number_format($report['total_amount'], 0); ?></strong>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y H:i', strtotime($report['generated_at'])); ?>
                                </td>
                                <td>
                                    <span class="status-badge delivered">
                                        Completado
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="index.php?controller=admin&action=downloadProcessReport&order_id=<?php echo $report['order_id']; ?>" 
                                           class="btn-download" title="Descargar reporte">
                                            <img src="public/icons/carga-en-la-nube.png" alt="Descargar">
                                        </a>
                                        
                                        <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $report['order_id']; ?>" 
                                           class="btn-view" title="Ver orden">
                                            <img src="public/icons/ojo.png" alt="Ver">
                                        </a>
                                        
                                        <div class="dropdown">
                                            <button class="btn-more" onclick="toggleDropdown(this)">
                                                <img src="public/icons/masoptions.png" alt="Más opciones">
                                            </button>
                                            <div class="dropdown-content">
                                                <a href="#" onclick="regenerateReport(<?php echo $report['order_id']; ?>)">
                                                    <img src="public/icons/marca-de-verificacion.png" alt="Regenerar">
                                                    Regenerar Reporte
                                                </a>
                                                <a href="#" onclick="deleteReport(<?php echo $report['order_id']; ?>)">
                                                    <img src="public/icons/eliminar.png" alt="Eliminar">
                                                    Eliminar Reporte
                                                </a>
                                                <a href="index.php?controller=admin&action=orderHistoryViewer&order_id=<?php echo $report['order_id']; ?>">
                                                    <img src="public/icons/expediente.png" alt="Historial">
                                                    Ver Historial
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <img src="public/icons/informe.png" alt="Sin reportes">
                <h3>No hay reportes disponibles</h3>
                <p>Los reportes de proceso se generan automáticamente cuando los pedidos son completados.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleDropdown(button) {
    const dropdown = button.parentElement;
    const content = dropdown.querySelector('.dropdown-content');
    
    // Cerrar otros dropdowns
    document.querySelectorAll('.dropdown-content').forEach(other => {
        if (other !== content) {
            other.style.display = 'none';
        }
    });
    
    // Toggle actual dropdown
    content.style.display = content.style.display === 'block' ? 'none' : 'block';
}

function regenerateReport(orderId) {
    if (confirm('¿Estás seguro de que quieres regenerar este reporte?\n\nEsto sobrescribirá el reporte existente.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'index.php?controller=admin&action=regenerateProcessReport';
        
        const orderInput = document.createElement('input');
        orderInput.type = 'hidden';
        orderInput.name = 'order_id';
        orderInput.value = orderId;
        
        form.appendChild(orderInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function deleteReport(orderId) {
    if (confirm('¿Estás seguro de que quieres eliminar este reporte?\n\nEsta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'index.php?controller=admin&action=deleteProcessReport';
        
        const orderInput = document.createElement('input');
        orderInput.type = 'hidden';
        orderInput.name = 'order_id';
        orderInput.value = orderId;
        
        form.appendChild(orderInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function exportAllReports() {
    if (confirm('¿Descargar todos los reportes en un archivo ZIP?')) {
        window.location.href = 'index.php?controller=admin&action=exportAllReports';
    }
}

// Cerrar dropdowns al hacer clic fuera
document.addEventListener('click', function(event) {
    if (!event.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-content').forEach(dropdown => {
            dropdown.style.display = 'none';
        });
    }
});
</script>

<style>
.process-reports-management {
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.management-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: linear-gradient(135deg, var(--admin-primary) 0%, #7b2cbf 100%);
    color: white;
    padding: 25px;
    border-radius: var(--border-radius-lg);
}

.management-header h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0;
    font-size: 28px;
}

.page-icon {
    width: 40px;
    height: 40px;
    filter: brightness(0) invert(1);
}

.btn-download {
    background-color: #4caf50;
    color: white;
    padding: 8px;
    border-radius: var(--border-radius);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.3s ease;
}

.btn-download:hover {
    background-color: #45a049;
    transform: scale(1.1);
}

.employee-info {
    display: flex;
    flex-direction: column;
}

.employee-info small {
    color: var(--text-muted);
    font-size: 12px;
}

.no-employee {
    color: var(--text-muted);
    font-style: italic;
}
</style>