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
                <input type="text" id="search-employee" placeholder="Busque el usuario del empleado" autocomplete="off">
                <button type="button" onclick="searchEmployees()">🔍</button>
            </div>
        </div>

        <!-- Subtítulo -->
        <h2 style="margin-bottom: 20px; font-size: 16px; color: #333;">Listado de empleados</h2>

        <!-- Botón de filtro y opciones avanzadas -->
        <div class="filter-section">
            <button class="filter-btn" onclick="toggleAdvancedFilters()">
                Filtrar <span id="filter-icon">≡</span>
            </button>
            
            <!-- Panel de filtros avanzados -->
            <div class="advanced-filters" id="advanced-filters" style="display: none;">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="filter-by">Buscar por:</label>
                        <select id="filter-by">
                            <option value="all">Todo</option>
                            <option value="name">Nombre</option>
                            <option value="username">Usuario</option>
                            <option value="email">Correo</option>
                            <option value="department">Departamento</option>
                            <option value="id">ID</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-department">Departamento:</label>
                        <select id="filter-department">
                            <option value="all">Todos</option>
                            <option value="ventas">Ventas</option>
                            <option value="produccion">Producción</option>
                            <option value="atencion_cliente">Atención al Cliente</option>
                            <option value="logistica">Logística</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-performance">Rendimiento:</label>
                        <select id="filter-performance">
                            <option value="all">Todos</option>
                            <option value="top">Alto rendimiento (>10 ventas)</option>
                            <option value="medium">Rendimiento medio (5-10 ventas)</option>
                            <option value="low">Bajo rendimiento (<5 ventas)</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-date">Fecha de ingreso:</label>
                        <select id="filter-date">
                            <option value="all">Todas</option>
                            <option value="today">Hoy</option>
                            <option value="week">Esta semana</option>
                            <option value="month">Este mes</option>
                            <option value="year">Este año</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button class="apply-filters-btn" onclick="applyFilters()">Aplicar Filtros</button>
                        <button class="clear-filters-btn" onclick="clearFilters()">Limpiar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de empleados mejorada -->
        <div class="employee-list-improved" id="employees-container">
            <?php if (!empty($employees)): ?>
                <?php foreach ($employees as $employee): ?>
                    <div class="employee-card-improved" 
                         data-employee-id="<?php echo $employee['id']; ?>"
                         data-name="<?php echo htmlspecialchars(strtolower($employee['first_name'] . ' ' . $employee['last_name'])); ?>"
                         data-username="<?php echo htmlspecialchars(strtolower($employee['username'])); ?>"
                         data-email="<?php echo htmlspecialchars(strtolower($employee['email'])); ?>"
                         data-department="<?php echo htmlspecialchars($employee['department'] ?? 'ventas'); ?>"
                         data-sales="<?php echo $employee['total_sales_assisted'] ?? 0; ?>"
                         data-created="<?php echo $employee['created_at']; ?>"
                         data-id="<?php echo $employee['id']; ?>">
                        
                        <!-- Checkbox de selección múltiple (inicialmente oculto) -->
                        <div class="selection-checkbox" style="display: none;">
                            <input type="checkbox" id="select-employee-<?php echo $employee['id']; ?>" 
                                   data-employee-id="<?php echo $employee['id']; ?>"
                                   class="employee-selection-checkbox">
                            <div class="selection-checkbox-custom"></div>
                        </div>
                        
                        <!-- Avatar clickeable -->
                        <div class="employee-avatar-improved" onclick="viewEmployeeProfile(<?php echo $employee['id']; ?>)">
                            <?php if (!empty($employee['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($employee['photo']); ?>" alt="<?php echo htmlspecialchars($employee['first_name']); ?>">
                            <?php else: ?>
                                <div class="avatar-placeholder">👨‍💼</div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Información básica con datos para filtrado -->
                        <div class="employee-info-improved">                            
                            <!-- Nombre clickeable -->
                            <div class="employee-name-improved" onclick="viewEmployeeProfile(<?php echo $employee['id']; ?>)">
                                Empleado#<?php echo $employee['id']; ?> (<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>)
                            </div>
                            <div class="employee-username">
                                Usuario / <?php echo htmlspecialchars($employee['username']); ?>
                            </div>
                            <div class="employee-department">
                                <span class="department-badge department-<?php echo $employee['department'] ?? 'ventas'; ?>">
                                    <?php 
                                        $departments = [
                                            'ventas' => 'Ventas',
                                            'produccion' => 'Producción',
                                            'atencion_cliente' => 'Atención al Cliente',
                                            'logistica' => 'Logística'
                                        ];
                                        echo $departments[$employee['department'] ?? 'ventas'] ?? 'Ventas';
                                    ?>
                                </span>
                            </div>
                            <div class="employee-stats">
                                <span class="stat-item">
                                    <strong><?php echo $employee['total_sales_assisted'] ?? 0; ?></strong> ventas asistidas
                                </span>
                                <span class="stat-item">
                                    <strong><?php echo $employee['successful_sales'] ?? 0; ?></strong> exitosas
                                </span>
                                <?php if (($employee['customer_rating'] ?? 0) > 0): ?>
                                    <span class="stat-item rating">
                                        ⭐ <?php echo number_format($employee['customer_rating'], 1); ?>/5.0
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Botones de acción -->
                        <div class="employee-actions-improved">
                            <button class="action-btn-improved btn-sales-employee" 
                                    onclick="window.location.href='index.php?controller=admin&action=employeeSales&id=<?php echo $employee['id']; ?>'"
                                    title="Ver registro de ventas">
                                📊
                            </button>
                            
                            <button class="action-btn-improved btn-edit-employee" 
                                    onclick="window.location.href='index.php?controller=admin&action=editEmployee&id=<?php echo $employee['id']; ?>'"
                                    title="Editar registro">
                                ✏️
                            </button>
                            
                            <button class="action-btn-improved btn-delete-employee" 
                                    onclick="deleteEmployee(<?php echo $employee['id']; ?>, '<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>')"
                                    title="Eliminar empleado">
                                🗑️
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-employees-message">
                    <h3>No hay empleados registrados</h3>
                    <p>Haz clic en "Agregar un empleado" para crear el primer empleado.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Indicador de selección múltiple -->
        <div class="selection-indicator" id="employee-selection-indicator" style="display: none;">
            <div class="selection-count">
                <span id="selected-employee-count">0</span> empleados seleccionados
            </div>
            <div class="bulk-actions">
                <button class="bulk-select-all-btn" onclick="selectAllEmployees()">
                    Seleccionar todos
                </button>
                <select id="bulk-department-change" class="bulk-department-select">
                    <option value="">Cambiar departamento a...</option>
                    <option value="ventas">Ventas</option>
                    <option value="produccion">Producción</option>
                    <option value="atencion_cliente">Atención al Cliente</option>
                    <option value="logistica">Logística</option>
                </select>
                <button class="bulk-action-btn bulk-department-btn" onclick="bulkChangeDepartment()">
                    🔄 Cambiar Departamento
                </button>
                <button class="bulk-action-btn bulk-delete-btn" id="bulk-delete-employee-btn" disabled onclick="confirmBulkDeleteEmployees()">
                    🗑️ Eliminar seleccionados
                </button>
            </div>
        </div>

        <!-- Botón para agregar empleado -->
        <div class="add-employee-section">
            <button class="add-employee-btn" onclick="window.location.href='index.php?controller=admin&action=registerEmployee'">
                Agregar un empleado
            </button>
        </div>

        <!-- Opciones de listado completas -->
        <div class="list-options">
            <h3>Opciones de listado</h3>
            
            <!-- Selección múltiple para eliminación -->
            <div class="options-row multi-select-row">
                <span class="option-label">Selección múltiple para eliminación y cambio de departamento</span>
                <div class="multi-select-controls">
                    <label class="switch">
                        <input type="checkbox" id="multiSelectEmployees">
                        <span class="slider"></span>
                    </label>
                    <small class="multi-select-help">Active esta opción para seleccionar varios empleados y realizar acciones en lote.</small>
                </div>
            </div>
            
            <!-- Opciones CSV para empleados -->
            <div class="options-row">
                <span class="option-label">Para la subida masiva de empleados cargue el archivo CSV</span>
                <div class="csv-buttons">
                    <button class="option-btn help-btn" onclick="showCSVHelpEmployees()" title="Ver ayuda sobre formato CSV">
                        ❓ Ayuda
                    </button>
                    <button class="option-btn template-btn" onclick="downloadCSVTemplateEmployees()" title="Descargar plantilla CSV">
                        📄 Plantilla
                    </button>
                    <button class="option-btn upload-btn" onclick="loadCSVFileEmployees()" title="Subir archivo CSV">
                        📤 Cargar archivo
                    </button>
                </div>
            </div>
            
            <div class="options-row">
                <span class="option-label">Descargar CSV de la base de datos de empleados</span>
                <button class="option-btn download-btn" onclick="downloadEmployeesCSV()" title="Descargar lista actual como CSV">
                    💾 Descargar archivo
                </button>
            </div>
            
            <!-- Información adicional -->
            <div class="csv-info">
                <small>
                    <strong>Nota:</strong> Al importar CSV, se generarán contraseñas temporales. 
                    Los empleados deberán cambiarlas en su primer inicio de sesión.
                    <br><strong>Campos específicos de empleados:</strong> Departamento es obligatorio (ventas, produccion, atencion_cliente, logistica).
                </small>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos heredados y específicos para empleados */
.employee-list-improved {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 30px;
}

.employee-card-improved {
    display: flex;
    align-items: center;
    background: white;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    cursor: pointer;
    border-left: 4px solid #10b981;
    position: relative;
}

.employee-card-improved:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

.employee-card-improved.selectable {
    cursor: pointer;
    border-left-color: #6366f1;
}

.employee-card-improved.selected {
    background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
    border-left-color: #0ea5e9;
    box-shadow: 0 4px 20px rgba(14, 165, 233, 0.3);
}

/* Checkbox de selección */
.selection-checkbox {
    position: absolute;
    top: 15px;
    left: 15px;
    z-index: 10;
}

.selection-checkbox input[type="checkbox"] {
    display: none;
}

.selection-checkbox-custom {
    width: 20px;
    height: 20px;
    border: 2px solid #d1d5db;
    border-radius: 4px;
    background: white;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
}

.selection-checkbox input[type="checkbox"]:checked + .selection-checkbox-custom {
    background: #10b981;
    border-color: #10b981;
}

.selection-checkbox input[type="checkbox"]:checked + .selection-checkbox-custom::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-weight: bold;
    font-size: 14px;
}

.employee-card-improved.selectable .employee-avatar-improved {
    margin-left: 35px;
}

.employee-avatar-improved {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #10b981, #059669);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 20px;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.employee-avatar-improved:hover {
    transform: scale(1.05);
}

.employee-avatar-improved img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder {
    font-size: 24px;
    color: white;
}

.employee-info-improved {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.employee-name-improved {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    cursor: pointer;
    transition: color 0.2s ease;
}

.employee-name-improved:hover {
    color: #10b981;
}

.employee-username {
    font-size: 14px;
    color: #666;
}

.employee-department {
    margin: 5px 0;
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

.employee-stats {
    display: flex;
    gap: 15px;
    margin-top: 8px;
    font-size: 12px;
    flex-wrap: wrap;
}

.stat-item {
    color: #666;
    background: #f0fdf4;
    padding: 3px 8px;
    border-radius: 12px;
    border: 1px solid #bbf7d0;
}

.stat-item.rating {
    background: #fef3c7;
    border-color: #fde68a;
    color: #92400e;
}

.employee-actions-improved {
    display: flex;
    gap: 10px;
    align-items: center;
}

.action-btn-improved {
    width: 45px;
    height: 45px;
    border: none;
    border-radius: 50%;
    font-size: 18px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-sales-employee {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
}

.btn-edit-employee {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.btn-delete-employee {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.action-btn-improved:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

/* Indicador de selección múltiple */
.selection-indicator {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    background: white;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    border: 2px solid #10b981;
    z-index: 1000;
    min-width: 600px;
    animation: slideUp 0.3s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translate(-50%, 20px);
    }
    to {
        opacity: 1;
        transform: translate(-50%, 0);
    }
}

.selection-count {
    text-align: center;
    margin-bottom: 15px;
    font-weight: 600;
    color: #059669;
    font-size: 16px;
}

.bulk-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
}

.bulk-select-all-btn, .bulk-action-btn {
    padding: 10px 15px;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 14px;
}

.bulk-select-all-btn {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
}

.bulk-department-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.bulk-delete-btn {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.bulk-delete-btn:disabled {
    background: #9ca3af;
    cursor: not-allowed;
}

.bulk-department-select {
    padding: 10px;
    border: 2px solid #10b981;
    border-radius: 8px;
    font-size: 14px;
    min-width: 200px;
}

.add-employee-section {
    text-align: center;
    margin: 30px 0;
}

.add-employee-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.add-employee-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(16, 185, 129, 0.3);
}

.no-employees-message {
    text-align: center;
    padding: 60px 20px;
    color: #666;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.no-employees-message h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 24px;
}

.no-employees-message p {
    margin: 0;
    font-size: 16px;
}

/* Filtros avanzados heredados de admins */
.filter-section {
    text-align: right;
    margin-bottom: 20px;
}

.advanced-filters {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    padding: 25px;
    margin-top: 15px;
    border: 1px solid #e2e8f0;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group label {
    font-weight: 600;
    color: #374151;
    font-size: 14px;
}

.filter-group select {
    padding: 12px;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    transition: border-color 0.2s ease;
}

.filter-group select:focus {
    outline: none;
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
}

.filter-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.apply-filters-btn, .clear-filters-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 14px;
}

.apply-filters-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.clear-filters-btn {
    background: #f1f5f9;
    color: #6b7280;
    border: 2px solid #e2e8f0;
}

.apply-filters-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.clear-filters-btn:hover {
    background: #e2e8f0;
    color: #374151;
}

.filter-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 25px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.filter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

/* Opciones de listado */
.list-options {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-top: 30px;
}

.list-options h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 1.5rem;
}

.options-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
    padding: 15px;
    border-radius: 10px;
    background: #f8fafc;
}

.multi-select-row {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border-left: 4px solid #10b981;
}

.option-label {
    font-weight: 500;
    color: #333;
    flex: 1;
    margin-right: 20px;
}

.multi-select-controls {
    display: flex;
    align-items: center;
    gap: 15px;
}

.multi-select-help {
    color: #059669;
    font-style: italic;
    font-size: 13px;
    line-height: 1.3;
    max-width: 300px;
}

.csv-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.option-btn {
    padding: 6px 12px;
    border: none;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 4px;
}

.help-btn {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
}

.template-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.upload-btn {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
}

.download-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.option-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.csv-info {
    margin-top: 15px;
    padding: 10px;
    background: #f8fafc;
    border-left: 4px solid #10b981;
    border-radius: 4px;
}

.csv-info small {
    color: #64748b;
    font-size: 13px;
    line-height: 1.4;
}

/* Switch para selección múltiple */
.switch {
    position: relative;
    display: inline-block;
    width: 60px;
    height: 34px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 34px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 26px;
    width: 26px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .slider {
    background: linear-gradient(135deg, #10b981, #059669);
}

input:checked + .slider:before {
    transform: translateX(26px);
}

.search-highlight {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7) !important;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { 
        box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
    }
    50% { 
        box-shadow: 0 4px 20px rgba(16, 185, 129, 0.3); 
    }
}

/* Responsive */
@media (max-width: 768px) {
    .employee-card-improved {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .employee-avatar-improved {
        margin-right: 0;
        margin-bottom: 10px;
    }
    
    .employee-actions-improved {
        justify-content: center;
    }
    
    .employee-info-improved {
        text-align: center;
    }
    
    .employee-stats {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .selection-indicator {
        min-width: 90%;
        padding: 15px;
    }
    
    .bulk-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .bulk-department-select {
        min-width: 100%;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .csv-buttons {
        flex-direction: column;
    }
    
    .option-btn {
        justify-content: center;
        width: 100%;
    }
}
</style>

<script>
// Variables globales para gestión de empleados
let selectedEmployees = new Set();
let isMultiSelectMode = false;

// Función para ver el perfil del empleado
function viewEmployeeProfile(employeeId) {
    if (isMultiSelectMode) {
        // En modo selección múltiple, seleccionar/deseleccionar en lugar de navegar
        toggleEmployeeSelection(employeeId);
        return;
    }
    window.location.href = `index.php?controller=admin&action=viewEmployee&id=${employeeId}`;
}

// Función para alternar filtros avanzados
function toggleAdvancedFilters() {
    const filtersPanel = document.getElementById('advanced-filters');
    const icon = document.getElementById('filter-icon');
    
    if (filtersPanel.style.display === 'none' || filtersPanel.style.display === '') {
        filtersPanel.style.display = 'block';
        icon.textContent = '✕';
    } else {
        filtersPanel.style.display = 'none';
        icon.textContent = '≡';
    }
}

// Aplicar filtros específicos para empleados
function applyFilters() {
    const filterBy = document.getElementById('filter-by').value;
    const filterDepartment = document.getElementById('filter-department').value;
    const filterPerformance = document.getElementById('filter-performance').value;
    const filterDate = document.getElementById('filter-date').value;
    const searchTerm = document.getElementById('search-employee').value.toLowerCase();
    
    const employeeCards = document.querySelectorAll('.employee-card-improved');
    let visibleCount = 0;
    
    employeeCards.forEach(card => {
        const name = card.dataset.name;
        const username = card.dataset.username;
        const email = card.dataset.email;
        const department = card.dataset.department;
        const sales = parseInt(card.dataset.sales) || 0;
        const createdAt = card.dataset.created;
        const id = card.dataset.id;
        
        let showCard = true;
        
        // Filtro por texto
        if (searchTerm) {
            let textMatch = false;
            
            switch (filterBy) {
                case 'name':
                    textMatch = name.includes(searchTerm);
                    break;
                case 'username':
                    textMatch = username.includes(searchTerm);
                    break;
                case 'email':
                    textMatch = email.includes(searchTerm);
                    break;
                case 'department':
                    textMatch = department.toLowerCase().includes(searchTerm);
                    break;
                case 'id':
                    textMatch = id.includes(searchTerm);
                    break;
                default: // 'all'
                    textMatch = name.includes(searchTerm) || 
                               username.includes(searchTerm) || 
                               email.includes(searchTerm) || 
                               department.toLowerCase().includes(searchTerm) ||
                               id.includes(searchTerm);
            }
            
            if (!textMatch) showCard = false;
        }
        
        // Filtro por departamento
        if (filterDepartment !== 'all' && department !== filterDepartment) {
            showCard = false;
        }
        
        // Filtro por rendimiento
        if (filterPerformance !== 'all') {
            let performanceMatch = false;
            
            switch (filterPerformance) {
                case 'top':
                    performanceMatch = sales > 10;
                    break;
                case 'medium':
                    performanceMatch = sales >= 5 && sales <= 10;
                    break;
                case 'low':
                    performanceMatch = sales < 5;
                    break;
            }
            
            if (!performanceMatch) showCard = false;
        }
        
        // Filtro por fecha
        if (filterDate !== 'all') {
            const createdDate = new Date(createdAt);
            const now = new Date();
            let dateMatch = false;
            
            switch (filterDate) {
                case 'today':
                    dateMatch = createdDate.toDateString() === now.toDateString();
                    break;
                case 'week':
                    const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                    dateMatch = createdDate >= weekAgo;
                    break;
                case 'month':
                    const monthAgo = new Date(now.getFullYear(), now.getMonth() - 1, now.getDate());
                    dateMatch = createdDate >= monthAgo;
                    break;
                case 'year':
                    const yearAgo = new Date(now.getFullYear() - 1, now.getMonth(), now.getDate());
                    dateMatch = createdDate >= yearAgo;
                    break;
            }
            
            if (!dateMatch) showCard = false;
        }
        
        // Mostrar/ocultar tarjeta
        if (showCard) {
            card.style.display = 'flex';
            card.classList.remove('search-highlight');
            if (searchTerm) {
                card.classList.add('search-highlight');
            }
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Mostrar mensaje si no hay resultados
    updateNoResultsMessage(visibleCount, searchTerm);
}

// Limpiar filtros
function clearFilters() {
    document.getElementById('filter-by').value = 'all';
    document.getElementById('filter-department').value = 'all';
    document.getElementById('filter-performance').value = 'all';
    document.getElementById('filter-date').value = 'all';
    document.getElementById('search-employee').value = '';
    
    const employeeCards = document.querySelectorAll('.employee-card-improved');
    employeeCards.forEach(card => {
        card.style.display = 'flex';
        card.classList.remove('search-highlight');
    });
    
    updateNoResultsMessage(employeeCards.length, '');
}

// Actualizar mensaje de no resultados
function updateNoResultsMessage(visibleCount, searchTerm) {
    const container = document.getElementById('employees-container');
    const existingMessage = container.querySelector('.no-results-message');
    
    if (existingMessage) {
        existingMessage.remove();
    }
    
    if (visibleCount === 0 && searchTerm.trim() !== '') {
        const noResultsMessage = document.createElement('div');
        noResultsMessage.className = 'no-results-message no-employees-message';
        noResultsMessage.innerHTML = `
            <h3>No se encontraron empleados</h3>
            <p>No hay empleados que coincidan con los filtros aplicados.</p>
            <button onclick="clearFilters()" style="margin-top: 15px; padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Limpiar Filtros
            </button>
        `;
        container.appendChild(noResultsMessage);
    }
}

// Función de búsqueda
function searchEmployees() {
    applyFilters();
}

// Función para eliminar empleado individual
function deleteEmployee(employeeId, employeeName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar al empleado "${employeeName}"? Esta acción cambiará su rol a cliente y no podrá acceder al panel de empleados.`,
            function() {
                const form = createForm('index.php?controller=admin&action=manageEmployees', {
                    'action': 'delete',
                    'employee_id': employeeId
                });
                document.body.appendChild(form);
                form.submit();
            }
        );
    } else {
        if (confirm(`¿Estás seguro de que quieres eliminar al empleado "${employeeName}"?`)) {
            const form = createForm('index.php?controller=admin&action=manageEmployees', {
                'action': 'delete',
                'employee_id': employeeId
            });
            document.body.appendChild(form);
            form.submit();
        }
    }
}

// Función para crear formularios dinámicamente
function createForm(action, data) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.style.display = 'none';
    
    Object.keys(data).forEach(key => {
        if (Array.isArray(data[key])) {
            data[key].forEach(value => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key + '[]';
                input.value = value;
                form.appendChild(input);
            });
        } else {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = data[key];
            form.appendChild(input);
        }
    });
    
    return form;
}

// ========== FUNCIONES DE SELECCIÓN MÚLTIPLE ==========

// Activar/desactivar modo de selección múltiple
function toggleMultiSelectMode(enabled) {
    isMultiSelectMode = enabled;
    const employeeCards = document.querySelectorAll('.employee-card-improved');
    const selectionIndicator = document.getElementById('employee-selection-indicator');
    const checkboxes = document.querySelectorAll('.selection-checkbox');
    
    if (enabled) {
        // Activar modo selección múltiple
        employeeCards.forEach(card => {
            card.classList.add('selectable');
        });
        
        checkboxes.forEach(checkbox => {
            checkbox.style.display = 'block';
        });
        
        selectionIndicator.style.display = 'block';
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Modo de selección múltiple activado. Haga clic en las tarjetas para seleccionar empleados.', true, 3000);
        }
    } else {
        // Desactivar modo selección múltiple
        employeeCards.forEach(card => {
            card.classList.remove('selectable', 'selected');
        });
        
        checkboxes.forEach(checkbox => {
            checkbox.style.display = 'none';
            const input = checkbox.querySelector('input[type="checkbox"]');
            if (input) input.checked = false;
        });
        
        selectionIndicator.style.display = 'none';
        selectedEmployees.clear();
        updateSelectionCount();
    }
}

// Alternar selección de empleado individual
function toggleEmployeeSelection(employeeId) {
    const card = document.querySelector(`[data-employee-id="${employeeId}"]`);
    const checkbox = document.querySelector(`#select-employee-${employeeId}`);
    
    if (!card || !checkbox) return;
    
    if (selectedEmployees.has(employeeId)) {
        selectedEmployees.delete(employeeId);
        card.classList.remove('selected');
        checkbox.checked = false;
    } else {
        selectedEmployees.add(employeeId);
        card.classList.add('selected');
        checkbox.checked = true;
    }
    
    updateSelectionCount();
}

// Seleccionar todos los empleados visibles
function selectAllEmployees() {
    const visibleCards = document.querySelectorAll('.employee-card-improved[style*="flex"], .employee-card-improved:not([style*="none"])');
    
    visibleCards.forEach(card => {
        const employeeId = parseInt(card.dataset.employeeId);
        if (!selectedEmployees.has(employeeId)) {
            selectedEmployees.add(employeeId);
            card.classList.add('selected');
            const checkbox = document.querySelector(`#select-employee-${employeeId}`);
            if (checkbox) checkbox.checked = true;
        }
    });
    
    updateSelectionCount();
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess(`${selectedEmployees.size} empleados seleccionados.`, true, 2000);
    }
}

// Actualizar contador de selección
function updateSelectionCount() {
    const countElement = document.getElementById('selected-employee-count');
    const bulkDeleteBtn = document.getElementById('bulk-delete-employee-btn');
    
    if (countElement) {
        countElement.textContent = selectedEmployees.size;
    }
    
    if (bulkDeleteBtn) {
        bulkDeleteBtn.disabled = selectedEmployees.size === 0;
    }
}

// Confirmación de eliminación múltiple
function confirmBulkDeleteEmployees() {
    if (selectedEmployees.size === 0) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('No hay empleados seleccionados para eliminar.');
        } else {
            alert('No hay empleados seleccionados para eliminar.');
        }
        return;
    }
    
    const selectedNames = getSelectedEmployeeNames();
    const count = selectedEmployees.size;
    
    const message = `¿Está seguro de que desea eliminar ${count} empleado${count > 1 ? 's' : ''}?\n\n` +
                   `Los siguientes empleados serán eliminados:\n\n${selectedNames.join(', ')}\n\n` +
                   `Esta acción cambiará su rol a cliente y no podrán acceder al panel de empleados.`;
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            message,
            () => executeBulkDeleteEmployees(),
            () => {
                if (typeof systemMessages !== 'undefined') {
                    systemMessages.showSuccess('Eliminación cancelada.', true, 2000);
                }
            }
        );
    } else {
        if (confirm(message)) {
            executeBulkDeleteEmployees();
        }
    }
}

// Ejecutar eliminación múltiple
function executeBulkDeleteEmployees() {
    const employeeIds = Array.from(selectedEmployees);
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess('Procesando eliminación múltiple...', false);
    }
    
    const form = createForm('index.php?controller=admin&action=manageEmployees', {
        'action': 'bulk_delete',
        'employee_ids': employeeIds
    });
    
    document.body.appendChild(form);
    form.submit();
}

// Obtener nombres de empleados seleccionados
function getSelectedEmployeeNames() {
    const names = [];
    
    selectedEmployees.forEach(employeeId => {
        const nameElement = document.querySelector(`[data-employee-id="${employeeId}"] .employee-name-improved`);
        if (nameElement) {
            names.push(nameElement.textContent.trim());
        }
    });
    
    return names;
}

// Cambio masivo de departamento
function bulkChangeDepartment() {
    const selectedDepartment = document.getElementById('bulk-department-change').value;
    
    if (!selectedDepartment) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Por favor, seleccione un departamento.');
        } else {
            alert('Por favor, seleccione un departamento.');
        }
        return;
    }
    
    if (selectedEmployees.size === 0) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Por favor, seleccione al menos un empleado.');
        } else {
            alert('Por favor, seleccione al menos un empleado.');
        }
        return;
    }
    
    const departmentNames = {
        'ventas': 'Ventas',
        'produccion': 'Producción', 
        'atencion_cliente': 'Atención al Cliente',
        'logistica': 'Logística'
    };
    
    const message = `¿Está seguro de que desea cambiar ${selectedEmployees.size} empleado${selectedEmployees.size > 1 ? 's' : ''} al departamento de ${departmentNames[selectedDepartment]}?`;
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            message,
            function() {
                executeBulkDepartmentChange(Array.from(selectedEmployees), selectedDepartment);
            }
        );
    } else {
        if (confirm(message)) {
            executeBulkDepartmentChange(Array.from(selectedEmployees), selectedDepartment);
        }
    }
}

// Ejecutar cambio masivo de departamento
function executeBulkDepartmentChange(employeeIds, department) {
    const form = createForm('index.php?controller=admin&action=manageEmployees', {
        'action': 'bulk_change_department',
        'employee_ids': employeeIds,
        'new_department': department
    });
    
    document.body.appendChild(form);
    form.submit();
}

// ========== FUNCIONES CSV ==========

// Mostrar ayuda CSV para empleados
function showCSVHelpEmployees() {
    const helpMessage = `
        <div style="text-align: left; line-height: 1.5;">
            <h4 style="margin-top: 0;">Formato del archivo CSV para empleados:</h4>
            <p><strong>Campos obligatorios:</strong> Nombres, Apellidos, Usuario, Email, Departamento</p>
            <p><strong>Campos opcionales:</strong> Teléfono, Identificación, Fecha Nacimiento, Edad, Método de Pago</p>
            <br>
            <p><strong>Departamentos válidos:</strong></p>
            <ul style="margin: 0; padding-left: 20px;">
                <li>ventas</li>
                <li>produccion</li>
                <li>atencion_cliente</li>
                <li>logistica</li>
            </ul>
            <br>
            <p><strong>Notas importantes:</strong></p>
            <ul style="margin: 0; padding-left: 20px;">
                <li>Las fechas deben estar en formato DD/MM/AAAA</li>
                <li>Los emails deben ser únicos en todo el sistema</li>
                <li>Los nombres de usuario deben ser únicos en todo el sistema</li>
                <li>Se generará una contraseña temporal automáticamente</li>
                <li>El archivo debe estar codificado en UTF-8</li>
                <li>Máximo 1000 filas por archivo</li>
                <li>Tamaño máximo: 5MB</li>
            </ul>
            <br>
            <p>¿Desea descargar una plantilla de ejemplo?</p>
        </div>
    `;
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showMessage(
            'Ayuda - Importación CSV Empleados',
            helpMessage,
            'default',
            false,
            0,
            {
                confirmText: 'Descargar Plantilla',
                cancelText: 'Cerrar',
                onConfirm: downloadCSVTemplateEmployees,
                onCancel: null
            }
        );
    } else {
        if (confirm('¿Desea descargar la plantilla CSV de ejemplo para empleados?')) {
            downloadCSVTemplateEmployees();
        }
    }
}

// Descargar plantilla CSV para empleados
function downloadCSVTemplateEmployees() {
    try {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Generando plantilla CSV para empleados...', true, 2000);
        }
        
        const link = document.createElement('a');
        link.href = 'index.php?controller=admin&action=downloadEmployeeCSVTemplate';
        link.download = 'plantilla_empleados.csv';
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        setTimeout(() => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Plantilla CSV para empleados descargada.');
            }
        }, 1000);
        
    } catch (error) {
        console.error('Error descargando plantilla:', error);
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Error al descargar la plantilla. Intente nuevamente.');
        }
    }
}

// Cargar archivo CSV de empleados
function loadCSVFileEmployees() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.multiple = false;
    
    input.onchange = function(e) {
        const file = e.target.files[0];
        
        if (!file) return;
        
        // Validaciones del lado del cliente
        const maxSize = 5 * 1024 * 1024; // 5 MB
        if (file.size > maxSize) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('El archivo es demasiado grande. El tamaño máximo es 5MB.');
            }
            return;
        }
        
        const validTypes = ['text/csv', 'application/csv', 'text/plain'];
        if (!validTypes.includes(file.type) && !file.name.toLowerCase().endsWith('.csv')) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('Solo se permiten archivos CSV.');
            }
            return;
        }
        
        // Confirmar importación
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showMessage(
                'Confirmar Importación',
                `¿Está seguro de que desea importar el archivo "${file.name}"?\n\nEsto creará nuevos empleados con contraseñas temporales.`,
                'warning',
                false,
                0,
                {
                    confirmText: 'Importar',
                    cancelText: 'Cancelar',
                    onConfirm: function() {
                        processCSVFileEmployees(file);
                    },
                    onCancel: null
                }
            );
        } else {
            if (confirm(`¿Está seguro de que desea importar el archivo "${file.name}"?`)) {
                processCSVFileEmployees(file);
            }
        }
    };
    
    input.click();
}

// Procesar archivo CSV de empleados
function processCSVFileEmployees(file) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess('Procesando archivo CSV de empleados...', false);
    }
    
    const formData = new FormData();
    formData.append('csv_file', file);
    formData.append('action', 'import_csv');
    
    fetch('index.php?controller=admin&action=importEmployeesCSV', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Error del servidor: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.closeAllMessages();
        }
        
        if (data.success) {
            let message = data.message;
            
            if (data.details) {
                message += `\n\nDetalles:\n• Importados: ${data.details.imported}\n• Omitidos: ${data.details.skipped}`;
                if (data.details.errors > 0) {
                    message += `\n• Errores: ${data.details.errors}`;
                }
            }
            
            if (data.temp_passwords_info) {
                message += `\n• ${data.temp_passwords_info}`;
            }
            
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess(message);
            }
            
            if (data.warnings && data.warnings.length > 0) {
                setTimeout(() => {
                    const warningMessage = 'Advertencias encontradas:\n\n' + data.warnings.join('\n');
                    if (typeof systemMessages !== 'undefined') {
                        systemMessages.showWarning(warningMessage);
                    }
                }, 2000);
            }
            
            setTimeout(() => {
                window.location.reload();
            }, 4000);
            
        } else {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning(data.message || 'Error desconocido al procesar el archivo');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.closeAllMessages();
            systemMessages.showWarning('Error al procesar el archivo CSV: ' + error.message);
        }
    });
}

// Descargar CSV de empleados
function downloadEmployeesCSV() {
    try {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Generando archivo CSV de empleados...', true, 3000);
        }
        
        const link = document.createElement('a');
        link.href = 'index.php?controller=admin&action=exportEmployeesCSV';
        link.download = 'empleados_' + new Date().toISOString().slice(0,10) + '.csv';
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        setTimeout(() => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Descarga completada. Revise su carpeta de descargas.');
            }
        }, 2000);
        
    } catch (error) {
        console.error('Error descargando CSV:', error);
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Error al generar el archivo CSV. Intente nuevamente.');
        }
    }
}

// ========== INICIALIZACIÓN ==========

// Inicialización cuando se carga el DOM
document.addEventListener('DOMContentLoaded', function() {
    // Configurar búsqueda en tiempo real
    const searchInput = document.getElementById('search-employee');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });
    }
    
    // Configurar selección múltiple
    const multiSelectCheckbox = document.getElementById('multiSelectEmployees');
    if (multiSelectCheckbox) {
        multiSelectCheckbox.addEventListener('change', function() {
            toggleMultiSelectMode(this.checked);
        });
    }
    
    // Configurar eventos de clic en tarjetas para selección
    document.addEventListener('click', function(e) {
        if (!isMultiSelectMode) return;
        
        const card = e.target.closest('.employee-card-improved');
        if (card && !e.target.closest('.employee-actions-improved')) {
            const employeeId = parseInt(card.dataset.employeeId);
            toggleEmployeeSelection(employeeId);
        }
    });
    
    // Configurar checkboxes de selección
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('employee-selection-checkbox')) {
            const employeeId = parseInt(e.target.dataset.employeeId);
            toggleEmployeeSelection(employeeId);
        }
    });
});

// Función auxiliar para debug
function debugSelectedEmployees() {
    console.log('Empleados seleccionados:', Array.from(selectedEmployees));
    console.log('Modo selección múltiple:', isMultiSelectMode);
}
</script>