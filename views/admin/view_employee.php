<div class="admin-main-container">
    <!-- Sidebar izquierdo -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees" class="active">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=admin&action=manageCatalog">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header -->
        <div class="admin-content-header">
            <div class="admin-icon">👨‍💼</div>
            <h1 class="admin-title">Gestión de Empleados</h1>
            
            <div class="admin-search">
                <input type="text" placeholder="Busque el usuario del empleado" readonly value="<?php echo htmlspecialchars($employeeData['username']); ?>">
                <button type="button">🔍</button>
            </div>
        </div>

        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php?controller=admin&action=manageEmployees">Listado de empleados</a>
            <span>/</span>
            <span>Empleado#<?php echo $employeeData['id']; ?></span>
            <span>/</span>
            <span class="current">Perfil</span>
        </div>

        <!-- Vista del perfil del empleado -->
        <div class="employee-profile-container">
            <!-- Sección principal del perfil -->
            <div class="profile-main-section">
                <!-- Avatar y información básica -->
                <div class="profile-header">
                    <div class="profile-avatar-large">
                        <?php if (!empty($employeeData['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($employeeData['photo']); ?>" 
                                 alt="<?php echo htmlspecialchars($employeeData['first_name']); ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder-large">
                                <?php echo strtoupper(substr($employeeData['first_name'], 0, 1) . substr($employeeData['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="profile-badge employee-badge">EMPLEADO</div>
                    </div>
                    
                    <div class="profile-basic-info">
                        <h1 class="profile-name">
                            <?php echo htmlspecialchars($employeeData['first_name'] . ' ' . $employeeData['last_name']); ?>
                        </h1>
                        <div class="profile-role">
                            <?php 
                                $departmentNames = [
                                    'ventas' => 'Departamento de Ventas',
                                    'produccion' => 'Departamento de Producción',
                                    'atencion_cliente' => 'Atención al Cliente',
                                    'logistica' => 'Departamento de Logística'
                                ];
                                echo $departmentNames[$employeeData['department'] ?? 'ventas'] ?? 'Empleado';
                            ?>
                        </div>
                        <div class="profile-username">@<?php echo htmlspecialchars($employeeData['username']); ?></div>
                        <div class="profile-id">ID: <?php echo $employeeData['id']; ?></div>
                    </div>
                </div>

                <!-- Información detallada en tarjetas -->
                <div class="profile-details-grid">
                    <!-- Información Personal -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">👤</div>
                            <h3>Información Personal</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Nombre Completo:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($employeeData['first_name'] . ' ' . $employeeData['last_name']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Identificación:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($employeeData['identification'] ?? 'No registrada'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Edad:</span>
                                <span class="detail-value"><?php echo $employeeData['age'] ?? 'No registrada'; ?> años</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Fecha de Nacimiento:</span>
                                <span class="detail-value">
                                    <?php 
                                        if (!empty($employeeData['birthdate'])) {
                                            echo date('d/m/Y', strtotime($employeeData['birthdate']));
                                        } else {
                                            echo 'No registrada';
                                        }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Contacto -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">📧</div>
                            <h3>Contacto</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Correo Electrónico:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($employeeData['email']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Teléfono:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($employeeData['phone'] ?? 'No registrado'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Información Laboral -->
                    <div class="detail-card employee-work-card">
                        <div class="card-header">
                            <div class="card-icon">🏢</div>
                            <h3>Información Laboral</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Departamento:</span>
                                <span class="detail-value department-badge department-<?php echo $employeeData['department'] ?? 'ventas'; ?>">
                                    <?php 
                                        $departmentNames = [
                                            'ventas' => 'Ventas',
                                            'produccion' => 'Producción',
                                            'atencion_cliente' => 'Atención al Cliente',
                                            'logistica' => 'Logística'
                                        ];
                                        echo $departmentNames[$employeeData['department'] ?? 'ventas'] ?? 'Ventas';
                                    ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Fecha de Ingreso:</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($employeeData['created_at'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Estado:</span>
                                <span class="detail-value">
                                    <span class="status-badge status-active">Activo</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Estadísticas de Ventas -->
                    <div class="detail-card sales-stats-card">
                        <div class="card-header">
                            <div class="card-icon">📊</div>
                            <h3>Estadísticas de Ventas</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Ventas Asistidas:</span>
                                <span class="detail-value highlight"><?php echo number_format($employeeData['total_sales_assisted']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Ventas Exitosas:</span>
                                <span class="detail-value highlight"><?php echo number_format($employeeData['successful_sales']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Pedidos Pendientes:</span>
                                <span class="detail-value"><?php echo number_format($employeeData['pending_orders']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Calificación Cliente:</span>
                                <span class="detail-value rating-value">
                                    <?php if ($employeeData['customer_rating'] > 0): ?>
                                        ⭐ <?php echo number_format($employeeData['customer_rating'], 1); ?>/5.0
                                    <?php else: ?>
                                        Sin calificaciones
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información del Sistema -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">⚙️</div>
                            <h3>Sistema</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Fecha de Ingreso:</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($employeeData['created_at'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Última Actualización:</span>
                                <span class="detail-value">
                                    <?php 
                                        if (!empty($employeeData['updated_at'])) {
                                            echo date('d/m/Y H:i', strtotime($employeeData['updated_at']));
                                        } else {
                                            echo 'Nunca';
                                        }
                                    ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Estado:</span>
                                <span class="detail-value">
                                    <span class="status-badge status-active">Activo</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información Bancaria -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">💳</div>
                            <h3>Datos Bancarios</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row full-width">
                                <span class="detail-label">Método de Pago:</span>
                                <div class="detail-value-large">
                                    <?php 
                                        $paymentMethod = $employeeData['payment_method'] ?? 'No registrado';
                                        if (strlen($paymentMethod) > 100) {
                                            echo htmlspecialchars(substr($paymentMethod, 0, 100)) . '...';
                                        } else {
                                            echo htmlspecialchars($paymentMethod);
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico de rendimiento -->
        <div class="performance-chart-section">
            <h3>Rendimiento de Ventas</h3>
            <div class="chart-container">
                <div class="performance-metrics">
                    <div class="metric-item">
                        <div class="metric-number"><?php echo $employeeData['total_sales_assisted']; ?></div>
                        <div class="metric-label">Total Asistidas</div>
                    </div>
                    <div class="metric-item success">
                        <div class="metric-number"><?php echo $employeeData['successful_sales']; ?></div>
                        <div class="metric-label">Exitosas</div>
                    </div>
                    <div class="metric-item pending">
                        <div class="metric-number"><?php echo $employeeData['pending_orders']; ?></div>
                        <div class="metric-label">Pendientes</div>
                    </div>
                    <div class="metric-item rating">
                        <div class="metric-number">
                            <?php echo $employeeData['customer_rating'] > 0 ? number_format($employeeData['customer_rating'], 1) : '0.0'; ?>
                        </div>
                        <div class="metric-label">Calificación</div>
                    </div>
                </div>
                
                <!-- Barra de progreso de eficiencia -->
                <div class="efficiency-bar">
                    <?php 
                        $efficiency = 0;
                        if ($employeeData['total_sales_assisted'] > 0) {
                            $efficiency = ($employeeData['successful_sales'] / $employeeData['total_sales_assisted']) * 100;
                        }
                    ?>
                    <div class="efficiency-label">
                        Eficiencia de Ventas: <?php echo round($efficiency, 1); ?>%
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min($efficiency, 100); ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de acción principales -->
        <div class="profile-actions">
            <button class="action-btn-profile btn-sales-history" 
                    onclick="window.location.href='index.php?controller=admin&action=employeeSales&id=<?php echo $employeeData['id']; ?>'">
                📊 Ver Historial de Ventas
            </button>
            
            <button class="action-btn-profile btn-edit-profile" 
                    onclick="window.location.href='index.php?controller=admin&action=editEmployee&id=<?php echo $employeeData['id']; ?>'">
                ✏️ Editar Perfil
            </button>
            
            <button class="action-btn-profile btn-change-department" 
                    onclick="showDepartmentChangeModal(<?php echo $employeeData['id']; ?>, '<?php echo $employeeData['department']; ?>')">
                🔄 Cambiar Departamento
            </button>
            
            <button class="action-btn-profile btn-delete-profile" 
                    onclick="deleteEmployee(<?php echo $employeeData['id']; ?>, '<?php echo htmlspecialchars($employeeData['first_name'] . ' ' . $employeeData['last_name']); ?>')">
                🗑️ Eliminar Empleado
            </button>
            
            <button class="action-btn-profile btn-back" 
                    onclick="window.location.href='index.php?controller=admin&action=manageEmployees'">
                ← Volver a la Lista
            </button>
        </div>
    </div>
</div>

<!-- Modal para cambio de departamento -->
<div id="departmentChangeModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Cambiar Departamento</h3>
            <span class="close" onclick="closeDepartmentModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="departmentChangeForm">
                <input type="hidden" id="employee_id_modal" name="employee_id">
                
                <div class="form-group">
                    <label for="current_department_modal">Departamento Actual:</label>
                    <input type="text" id="current_department_modal" readonly>
                </div>
                
                <div class="form-group">
                    <label for="new_department_modal">Nuevo Departamento:</label>
                    <select id="new_department_modal" name="new_department" required>
                        <option value="">Seleccionar departamento</option>
                        <option value="ventas">Ventas</option>
                        <option value="produccion">Producción</option>
                        <option value="atencion_cliente">Atención al Cliente</option>
                        <option value="logistica">Logística</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="change_reason">Motivo del Cambio:</label>
                    <textarea id="change_reason" name="change_reason" rows="3" placeholder="Opcional: Explique el motivo del cambio de departamento"></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeDepartmentModal()">Cancelar</button>
                    <button type="submit" class="btn-confirm">Cambiar Departamento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>

    /* Estilos para la vista de perfil mejorada */
.breadcrumb {
    margin-bottom: 30px;
    font-size: 14px;
    color: #666;
    display: flex;
    align-items: center;
    gap: 8px;
}

.breadcrumb a {
    color: #6366f1;
    text-decoration: none;
    transition: color 0.2s ease;
}

.breadcrumb a:hover {
    color: #4f46e5;
}

.breadcrumb .current {
    color: #333;
    font-weight: 500;
}

.admin-profile-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 4px 25px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 30px;
}

.profile-main-section {
    padding: 40px;
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 40px;
    padding-bottom: 30px;
    border-bottom: 2px solid #f1f5f9;
}

.profile-avatar-large {
    position: relative;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 30px rgba(99, 102, 241, 0.3);
}

.profile-avatar-large img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder-large {
    font-size: 36px;
    font-weight: bold;
    color: white;
}

.profile-badge {
    position: absolute;
    bottom: -5px;
    right: -5px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    border: 3px solid white;
}

.profile-basic-info {
    flex: 1;
}

.profile-name {
    font-size: 36px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 10px 0;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.profile-role {
    font-size: 18px;
    color: #64748b;
    font-weight: 500;
    margin-bottom: 8px;
}

.profile-username {
    font-size: 16px;
    color: #6366f1;
    font-weight: 600;
    margin-bottom: 8px;
}

.profile-id {
    font-size: 14px;
    color: #94a3b8;
    font-weight: 500;
}

.profile-details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
}

.detail-card {
    background: #f8fafc;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    transition: all 0.3s ease;
}

.detail-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.card-header {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.card-icon {
    font-size: 24px;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.card-content {
    padding: 25px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.detail-row:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.detail-row.full-width {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
}

.detail-label {
    font-weight: 600;
    color: #374151;
    font-size: 14px;
}

.detail-value {
    color: #6b7280;
    font-weight: 500;
    text-align: right;
}

.detail-value.highlight {
    background: linear-gradient(135deg, #10b981, #059669);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 700;
    font-size: 16px;
}

.detail-value-large {
    background: #f1f5f9;
    padding: 15px;
    border-radius: 10px;
    color: #374151;
    font-size: 14px;
    line-height: 1.5;
    width: 100%;
    word-wrap: break-word;
}

.status-badge {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.profile-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 20px;
}

.action-btn-profile {
    padding: 15px 30px;
    border: none;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: white;
}

.btn-drops {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
}

.btn-edit-profile {
    background: linear-gradient(135deg, #84cc16, #65a30d);
}

.btn-delete-profile {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.btn-back {
    background: linear-gradient(135deg, #6b7280, #4b5563);
}

.action-btn-profile:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

/* Responsive */
@media (max-width: 768px) {
    .profile-header {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
    
    .profile-basic-info {
        text-align: center;
    }
    
    .profile-details-grid {
        grid-template-columns: 1fr;
    }
    
    .profile-actions {
        flex-direction: column;
    }
    
    .action-btn-profile {
        justify-content: center;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .detail-value {
        text-align: left;
    }
}
/* Estilos específicos para empleados */
.employee-profile-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 4px 25px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 30px;
}

.employee-badge {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 8px;
    margin-left: 5px;
    font-weight: bold;
}

.employee-work-card .card-header {
    background: linear-gradient(135deg, #10b981, #059669);
}

.sales-stats-card .card-header {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
}

.department-badge {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
}

.department-ventas {
    background: #dbeafe;
    color: #1d4ed8;
}

.department-produccion {
    background: #dcfce7;
    color: #166534;
}

.department-atencion_cliente {
    background: #fef3c7;
    color: #92400e;
}

.department-logistica {
    background: #e5e7eb;
    color: #374151;
}

.rating-value {
    color: #f59e0b;
    font-weight: 600;
}

.performance-chart-section {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.performance-chart-section h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 1.5rem;
    text-align: center;
}

.performance-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.metric-item {
    text-align: center;
    padding: 20px;
    border-radius: 12px;
    background: #f8fafc;
    border: 2px solid #e2e8f0;
}

.metric-item.success {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.metric-item.pending {
    background: #fefce8;
    border-color: #fde047;
}

.metric-item.rating {
    background: #fef3c7;
    border-color: #fde68a;
}

.metric-number {
    font-size: 2rem;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.metric-label {
    font-size: 0.9rem;
    color: #666;
}

.efficiency-bar {
    text-align: center;
}

.efficiency-label {
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
}

.progress-bar {
    width: 100%;
    height: 20px;
    background: #e5e7eb;
    border-radius: 10px;
    overflow: hidden;
    position: relative;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(135deg, #10b981, #059669);
    border-radius: 10px;
    transition: width 0.3s ease;
    position: relative;
}

.progress-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, 
        rgba(255,255,255,0.2) 25%, 
        transparent 25%, 
        transparent 50%, 
        rgba(255,255,255,0.2) 50%, 
        rgba(255,255,255,0.2) 75%, 
        transparent 75%);
    background-size: 20px 20px;
    animation: progress-animation 1s linear infinite;
}

@keyframes progress-animation {
    0% { background-position: 0 0; }
    100% { background-position: 20px 0; }
}

.btn-sales-history {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
}

.btn-change-department {
    background: linear-gradient(135deg, #f59e0b, #d97706);
}

.btn-change-department:hover {
    background: linear-gradient(135deg, #d97706, #b45309);
}

/* Modal específico para cambio de departamento */
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    background-color: white;
    margin: 10% auto;
    padding: 0;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 30px;
    border-bottom: 1px solid #e2e8f0;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border-radius: 15px 15px 0 0;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.3rem;
}

.close {
    color: white;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    transition: opacity 0.2s;
}

.close:hover {
    opacity: 0.7;
}

.modal-body {
    padding: 30px;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 25px;
}

.btn-cancel, .btn-confirm {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-cancel {
    background: #6b7280;
    color: white;
}

.btn-cancel:hover {
    background: #4b5563;
}

.btn-confirm {
    background: #10b981;
    color: white;
}

.btn-confirm:hover {
    background: #059669;
}

/* Responsive */
@media (max-width: 768px) {
    .performance-metrics {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .profile-actions {
        flex-direction: column;
    }
    
    .action-btn-profile {
        justify-content: center;
    }
}
</style>

<script>
// Función para mostrar modal de cambio de departamento
function showDepartmentChangeModal(employeeId, currentDepartment) {
    const departmentInput = document.createElement('input');
    departmentInput.type = 'hidden';
    departmentInput.name = 'new_department';
    departmentInput.value = newDepartment;
    form.appendChild(departmentInput);

    if (reason) {
        const reasonInput = document.createElement('input');
        reasonInput.type = 'hidden';
        reasonInput.name = 'change_reason';
        reasonInput.value = reason;
        form.appendChild(reasonInput);
    }

    document.body.appendChild(form);
    form.submit();
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('departmentChangeModal');
    if (event.target === modal) {
        closeDepartmentModal();
    }
}

// Animación para las métricas al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    const metricNumbers = document.querySelectorAll('.metric-number');
    
    metricNumbers.forEach(metric => {
        const finalNumber = parseInt(metric.textContent);
        let currentNumber = 0;
        const increment = finalNumber / 20;
        
        const timer = setInterval(() => {
            currentNumber += increment;
            if (currentNumber >= finalNumber) {
                metric.textContent = finalNumber;
                clearInterval(timer);
            } else {
                metric.textContent = Math.floor(currentNumber);
            }
        }, 50);
    });
});


Names = {
        'ventas': 'Ventas',
        'produccion': 'Producción',
        'atencion_cliente': 'Atención al Cliente',
        'logistica': 'Logística'
    };
    
    document.getElementById('employee_id_modal').value = employeeId;
    document.getElementById('current_department_modal').value = departmentNames[currentDepartment] || currentDepartment;
    document.getElementById('new_department_modal').value = '';
    document.getElementById('change_reason').value = '';
    
    // Remover la opción actual del select
    const select = document.getElementById('new_department_modal');
    Array.from(select.options).forEach(option => {
        option.style.display = option.value === currentDepartment ? 'none' : 'block';
    });
    
    document.getElementById('departmentChangeModal').style.display = 'block';


// Función para cerrar modal
function closeDepartmentModal() {
    document.getElementById('departmentChangeModal').style.display = 'none';
}

// Función para eliminar empleado
function deleteEmployee(employeeId, employeeName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar al empleado "${employeeName}"? Esta acción cambiará su rol a cliente y no podrá acceder al panel de empleados.`,
            function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php?controller=admin&action=manageEmployees';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'employee_id';
                idInput.value = employeeId;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        );
    } else {
        if (confirm(`¿Estás seguro de que quieres eliminar al empleado "${employeeName}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'index.php?controller=admin&action=manageEmployees';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'employee_id';
            idInput.value = employeeId;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
}

// Manejar envío del formulario de cambio de departamento
document.getElementById('departmentChangeForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const employeeId = document.getElementById('employee_id_modal').value;
    const newDepartment = document.getElementById('new_department_modal').value;
    const reason = document.getElementById('change_reason').value;
    
    if (!newDepartment) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Por favor, seleccione un departamento.');
        } else {
            alert('Por favor, seleccione un departamento.');
        }
        return;
    }
    
    const departmentNames = {
        'ventas': 'Ventas',
        'produccion': 'Producción',
        'atencion_cliente': 'Atención al Cliente',
        'logistica': 'Logística'
    };
    
    const confirmMessage = `¿Está seguro de que desea cambiar al empleado al departamento de ${departmentNames[newDepartment]}?`;
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            confirmMessage,
            function() {
                executeDepar    tmentChange(employeeId, newDepartment, reason);
            }
        );
    } else {
        if (confirm(confirmMessage)) {
            executeDepartmentChange(employeeId, newDepartment, reason);
        }
    }
});

// Ejecutar cambio de departamento
function executeDepartmentChange(employeeId, newDepartment, reason) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'index.php?controller=admin&action=manageEmployees';
    form.style.display = 'none';

    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'change_department';
    form.appendChild(actionInput);

    const employeeIdInput = document.createElement('input');
    employeeIdInput.type = 'hidden';
    employeeIdInput.name = 'employee_id';
    employeeIdInput.value = employeeId;
    form.appendChild(employeeIdInput);

    const departmentInput = document.createElement('input');
    departmentInput.type = 'hidden';
    departmentInput.name = 'new_department';
    departmentInput.value = newDepartment;
    form.appendChild(departmentInput);

    if (reason) {
        const reasonInput = document.createElement('input');
        reasonInput.type = 'hidden';
        reasonInput.name = 'change_reason';
        reasonInput.value = reason;
        form.appendChild(reasonInput);
    }

    document.body.appendChild(form);
    form.submit();
}
</script>