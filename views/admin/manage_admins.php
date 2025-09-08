<?php
// Verificar acceso de administrador
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('index.php?controller=auth&action=login');
    exit;
}

// Cargar lista de administradores
$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT u.id, u.first_name, u.last_name, u.username, u.email, 
                     u.phone, u.identification, u.birthdate, u.age, 
                     u.payment_method, u.status, u.created_at, u.updated_at,
                     u.photo,
                     COALESCE(ast.total_sales, 0) as total_sales,
                     COALESCE(ast.successful_sales, 0) as successful_sales,
                     COALESCE(ast.drops_created, 0) as drops_created
              FROM users u
              LEFT JOIN admin_sales_tracking ast ON u.id = ast.admin_id
              WHERE u.role = 'admin' AND u.status = 'active'
              ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $admins = [];
    setWarningMessage('Error al cargar administradores: ' . $e->getMessage());
}
?>

<style>
/* Estilos mejorados para gestión de administradores */
.admin-management-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    min-height: 100vh;
}

.page-header {
    text-align: center;
    margin-bottom: 30px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
}

.page-header h1 {
    margin: 0 0 10px 0;
    font-size: 2.5rem;
    font-weight: 700;
}

.page-header p {
    margin: 0;
    font-size: 1.1rem;
    opacity: 0.9;
}

/* Controles principales */
.main-controls {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.search-filter-section {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.search-box {
    flex: 1;
    min-width: 300px;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 15px 20px 15px 50px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.search-box input:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.search-icon {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 18px;
}

.filter-btn {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
    border: none;
    padding: 15px 25px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
}

/* Selección múltiple */
.multi-select-section {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border-radius: 12px;
    padding: 20px;
    border-left: 4px solid #f59e0b;
    margin-bottom: 20px;
}

.multi-select-controls {
    display: flex;
    align-items: center;
    gap: 15px;
}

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
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
}

input:checked + .slider:before {
    transform: translateX(26px);
}

.multi-select-help {
    color: #92400e;
    font-style: italic;
    font-size: 13px;
    line-height: 1.3;
    max-width: 400px;
}

/* Filtros avanzados */
.advanced-filters {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    padding: 25px;
    margin-top: 15px;
    border: 1px solid #e2e8f0;
    display: none;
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
    transition: border-color 0.2s ease;
}

.filter-group select:focus {
    outline: none;
    border-color: #6366f1;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.apply-filters-btn, .clear-filters-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.apply-filters-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.clear-filters-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

/* Acciones múltiples */
.bulk-actions {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    padding: 20px;
    border-radius: 15px;
    margin: 20px 0;
    display: none;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 20px rgba(99, 102, 241, 0.3);
}

.selection-indicator {
    font-weight: 600;
    font-size: 16px;
}

.bulk-buttons {
    display: flex;
    gap: 10px;
}

.bulk-action-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.bulk-select-all-btn {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.bulk-delete-btn {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.bulk-delete-btn:disabled {
    background: #9ca3af;
    cursor: not-allowed;
    opacity: 0.6;
}

/* Tarjetas de administradores */
.admin-list-improved {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.admin-card-improved {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
    position: relative;
    border: 2px solid transparent;
}

.admin-card-improved:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.admin-card-improved.selectable {
    cursor: pointer;
}

.admin-card-improved.selectable:hover {
    border-color: #6366f1;
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
}

.admin-card-improved.selected {
    border-color: #6366f1;
    background: linear-gradient(135deg, #ede9fe, #ddd6fe);
    transform: translateY(-2px);
}

.admin-card-improved.non-deletable {
    opacity: 0.8;
    border-left: 4px solid #f59e0b;
}

.selection-checkbox {
    position: absolute;
    top: 15px;
    right: 15px;
    z-index: 10;
    display: none;
}

.selection-checkbox input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: #6366f1;
}

.admin-avatar-improved {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    cursor: pointer;
    border: 3px solid #e2e8f0;
    transition: all 0.2s ease;
}

.admin-avatar-improved:hover {
    border-color: #6366f1;
    transform: scale(1.05);
}

.admin-avatar-improved img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.admin-info-improved {
    flex: 1;
}

.admin-name-improved {
    font-size: 16px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 5px;
    cursor: pointer;
    transition: color 0.2s ease;
}

.admin-name-improved:hover {
    color: #6366f1;
}

.admin-username-improved {
    font-size: 14px;
    color: #6b7280;
    font-weight: 500;
}

.admin-stats-improved {
    font-size: 12px;
    color: #9ca3af;
    margin-top: 5px;
}

.admin-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

.action-btn-improved {
    padding: 10px 12px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-info {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
}

.btn-edit {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.btn-delete {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.action-btn-improved:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.no-delete-label {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.current-user-indicator {
    position: absolute;
    top: 10px;
    left: 10px;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    z-index: 5;
}

/* Botón agregar administrador */
.add-admin-section {
    text-align: center;
    margin: 30px 0;
}

.add-admin-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.add-admin-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

/* Opciones CSV */
.csv-options {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-top: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.csv-options h3 {
    margin: 0 0 20px 0;
    color: #1f2937;
    font-size: 18px;
}

.options-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #e2e8f0;
}

.options-row:last-child {
    border-bottom: none;
}

.option-label {
    font-weight: 500;
    color: #374151;
    flex: 1;
}

.csv-buttons {
    display: flex;
    gap: 10px;
}

.option-btn {
    padding: 10px 15px;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 14px;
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

/* Mensaje de no resultados */
.no-results-message {
    text-align: center;
    padding: 60px 20px;
    color: #666;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    grid-column: 1 / -1;
}

.no-results-message h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 24px;
}

.no-results-message p {
    margin: 0;
    font-size: 16px;
}

/* Responsive */
@media (max-width: 768px) {
    .admin-list-improved {
        grid-template-columns: 1fr;
    }
    
    .admin-card-improved {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .admin-actions {
        justify-content: center;
    }
    
    .search-filter-section {
        flex-direction: column;
    }
    
    .bulk-actions {
        flex-direction: column;
        gap: 15px;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-management-container">
    <!-- Encabezado -->
    <div class="page-header">
        <h1>🛡️ Gestión de Administradores</h1>
        <p>Administrar cuentas de administradores del sistema</p>
    </div>

    <!-- Controles principales -->
    <div class="main-controls">
        <!-- Búsqueda y filtros -->
        <div class="search-filter-section">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="search-admin" placeholder="Buscar administradores por nombre, usuario o email...">
            </div>
            <button class="filter-btn" onclick="toggleAdvancedFilters()">
                <span id="filter-icon">≡</span>
                Filtrar
            </button>
        </div>

        <!-- Selección múltiple -->
        <div class="multi-select-section">
            <div class="multi-select-controls">
                <label class="switch">
                    <input type="checkbox" id="multiSelect">
                    <span class="slider"></span>
                </label>
                <div>
                    <strong>Selección múltiple para eliminación</strong>
                    <div class="multi-select-help">Active esta opción para seleccionar varios administradores y eliminarlos a la vez.</div>
                </div>
            </div>
        </div>

        <!-- Filtros avanzados -->
        <div class="advanced-filters" id="advanced-filters">
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="filter-by">Buscar por:</label>
                    <select id="filter-by">
                        <option value="all">Todo</option>
                        <option value="name">Nombre</option>
                        <option value="username">Usuario</option>
                        <option value="email">Email</option>
                        <option value="id">ID</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter-status">Estado:</label>
                    <select id="filter-status">
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                        <option value="all">Todos</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter-date">Fecha de registro:</label>
                    <select id="filter-date">
                        <option value="all">Todas las fechas</option>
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

    <!-- Acciones múltiples -->
    <div class="bulk-actions" id="bulk-admin-actions">
        <div class="selection-indicator">
            <span id="selected-admin-count">0</span> administradores seleccionados
        </div>
        <div class="bulk-buttons">
            <button class="bulk-action-btn bulk-select-all-btn" onclick="selectAllAdmins()">
                ✅ Seleccionar todos
            </button>
            <button class="bulk-action-btn bulk-delete-btn" id="bulk-delete-admin-btn" disabled onclick="confirmBulkDeleteAdmins()">
                🗑️ Eliminar seleccionados
            </button>
        </div>
    </div>

    <!-- Botón agregar administrador -->
    <div class="add-admin-section">
        <a href="index.php?controller=admin&action=registerAdmin" class="add-admin-btn">
            ➕ Agregar nuevo administrador
        </a>
    </div>

    <!-- Lista de administradores -->
    <div class="admin-list-improved" id="admins-container">
        <?php if (!empty($admins)): ?>
            <?php foreach ($admins as $admin): ?>
                <div class="admin-card-improved" 
                     data-admin-id="<?php echo $admin['id']; ?>" 
                     <?php if ($admin['id'] == $_SESSION['user_id']): ?>class="admin-card-improved non-deletable"<?php endif; ?>>
                    
                    <!-- Checkbox de selección (oculto por defecto) -->
                    <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                    <div class="selection-checkbox">
                        <input type="checkbox" id="select-admin-<?php echo $admin['id']; ?>" value="<?php echo $admin['id']; ?>">
                    </div>
                    <?php endif; ?>
                    
                    <!-- Indicador de usuario actual -->
                    <?php if ($admin['id'] == $_SESSION['user_id']): ?>
                    <div class="current-user-indicator">👤 Usted</div>
                    <?php endif; ?>
                    
                    <!-- Avatar -->
                    <div class="admin-avatar-improved" onclick="viewAdminProfile(<?php echo $admin['id']; ?>)">
                        <?php if (!empty($admin['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($admin['photo']); ?>" alt="<?php echo htmlspecialchars($admin['first_name']); ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder">👤</div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Información básica -->
                    <div class="admin-info-improved" 
                         data-name="<?php echo htmlspecialchars(strtolower($admin['first_name'] . ' ' . $admin['last_name'])); ?>"
                         data-username="<?php echo htmlspecialchars(strtolower($admin['username'])); ?>"
                         data-email="<?php echo htmlspecialchars(strtolower($admin['email'])); ?>"
                         data-id="<?php echo $admin['id']; ?>"
                         data-created="<?php echo $admin['created_at']; ?>"
                         data-status="active">
                         
                        <div class="admin-name-improved" onclick="viewAdminProfile(<?php echo $admin['id']; ?>)">
                            Admin#<?php echo $admin['id']; ?>(<?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>)
                        </div>
                        
                        <div class="admin-username-improved">
                            Usuario / <?php echo htmlspecialchars($admin['username']); ?>
                        </div>
                        
                        <div class="admin-stats-improved">
                            Drops: <?php echo $admin['drops_created']; ?> | Ventas: <?php echo $admin['successful_sales']; ?>
                        </div>
                    </div>
                    
                    <!-- Acciones -->
                    <div class="admin-actions">
                        <button class="action-btn-improved btn-info" title="Ver información" onclick="viewAdminProfile(<?php echo $admin['id']; ?>)">
                            🛈
                        </button>
                        <button class="action-btn-improved btn-edit" title="Editar administrador" onclick="editAdmin(<?php echo $admin['id']; ?>)">
                            ✏️
                        </button>
                        <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                        <button class="action-btn-improved btn-delete" title="Eliminar administrador" onclick="deleteAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>')">
                            🗑️
                        </button>
                        <?php else: ?>
                        <span class="no-delete-label">No eliminable</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results-message">
                <h3>No hay administradores</h3>
                <p>No se encontraron administradores en el sistema.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Opciones CSV -->
    <div class="csv-options">
        <h3>📊 Opciones de gestión masiva</h3>
        
        <div class="options-row">
            <span class="option-label">Para la subida masiva de administradores cargue el archivo CSV</span>
            <div class="csv-buttons">
                <button class="option-btn help-btn" onclick="showCSVHelp()" title="Ver ayuda sobre formato CSV">
                    ❓ Ayuda
                </button>
                <button class="option-btn template-btn" onclick="downloadCSVTemplate()" title="Descargar plantilla CSV">
                    📄 Plantilla
                </button>
                <button class="option-btn upload-btn" onclick="loadCSVFile()" title="Subir archivo CSV">
                    📤 Cargar archivo
                </button>
            </div>
        </div>
        
        <div class="options-row">
            <span class="option-label">Descargar CSV de la base de datos de administradores</span>
            <button class="option-btn download-btn" onclick="downloadCSV()" title="Descargar lista actual como CSV">
                💾 Descargar archivo
            </button>
        </div>
    </div>
</div>

<!-- Campo oculto para ID de usuario actual -->
<input type="hidden" id="current-user-id" value="<?php echo $_SESSION['user_id']; ?>">

<script>
// Variables globales
let selectedAdmins = new Set();
let searchTimeout;

// Crear el objeto multiDeleteManager
window.multiDeleteManager = {
    getSelectedAdmins: function() {
        return Array.from(selectedAdmins);
    },
    
    selectAll: function() {
        selectAllAdmins();
    },
    
    clear: function() {
        clearAllAdminSelections();
    }
};

// Inicialización DOM
document.addEventListener('DOMContentLoaded', function() {
    initializeSearchInput();
    initializeMultiSelect();
    addVisualIndicators();
    setupKeyboardShortcuts();
});

// Inicializar búsqueda
function initializeSearchInput() {
    const searchInput = document.getElementById('search-admin');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });
    }
}

// Inicializar selección múltiple
function initializeMultiSelect() {
    const multiSelectCheckbox = document.getElementById('multiSelect');
    if (multiSelectCheckbox) {
        multiSelectCheckbox.addEventListener('change', function() {
            const bulkActions = document.getElementById('bulk-admin-actions');
            
            if (this.checked) {
                // Activar modo de selección múltiple
                document.querySelectorAll('.admin-card-improved:not(.non-deletable)').forEach(card => {
                    card.classList.add('selectable');
                    
                    // Mostrar checkbox
                    const checkbox = card.querySelector('.selection-checkbox');
                    if (checkbox) {
                        checkbox.style.display = 'block';
                    }
                    
                    // Agregar evento de clic para selección
                    card.addEventListener('click', handleCardClick);
                });
                
                if (bulkActions) {
                    bulkActions.style.display = 'flex';
                }
                
                showMessage('Modo selección múltiple activado. Haga clic en las tarjetas para seleccionar administradores.', 'success');
            } else {
                // Desactivar modo de selección múltiple
                document.querySelectorAll('.admin-card-improved').forEach(card => {
                    card.classList.remove('selectable', 'selected');
                    
                    // Ocultar checkbox
                    const checkbox = card.querySelector('.selection-checkbox');
                    if (checkbox) {
                        checkbox.style.display = 'none';
                    }
                    
                    // Remover evento de clic
                    card.removeEventListener('click', handleCardClick);
                });
                
                if (bulkActions) {
                    bulkActions.style.display = 'none';
                }
                
                clearAllAdminSelections();
            }
        });
    }
}

// Manejar clic en tarjeta
function handleCardClick(e) {
    if (e.target.closest('.admin-actions') || e.target.closest('.admin-avatar-improved') || e.target.closest('.admin-name-improved')) {
        return; // No seleccionar si se hace clic en botones o elementos navegables
    }
    const adminId = parseInt(this.dataset.adminId);
    toggleAdminSelection(adminId);
}

// Alternar selección de administrador
function toggleAdminSelection(adminId) {
    const card = document.querySelector(`[data-admin-id="${adminId}"]`);
    const checkbox = document.querySelector(`#select-admin-${adminId}`);
    
    if (!card || !checkbox) return;
    
    if (selectedAdmins.has(adminId)) {
        selectedAdmins.delete(adminId);
        card.classList.remove('selected');
        checkbox.checked = false;
    } else {
        selectedAdmins.add(adminId);
        card.classList.add('selected');
        checkbox.checked = true;
    }
    
    updateAdminSelectionCount();
}

// Seleccionar todos los administradores visibles
function selectAllAdmins() {
    const visibleCards = document.querySelectorAll('.admin-card-improved:not(.non-deletable):not([style*="none"])');
    
    visibleCards.forEach(card => {
        const adminId = parseInt(card.dataset.adminId);
        if (!selectedAdmins.has(adminId)) {
            selectedAdmins.add(adminId);
            card.classList.add('selected');
            const checkbox = document.querySelector(`#select-admin-${adminId}`);
            if (checkbox) checkbox.checked = true;
        }
    });
    
    updateAdminSelectionCount();
    showMessage(`${selectedAdmins.size} administradores seleccionados.`, 'success');
}

// Limpiar todas las selecciones
function clearAllAdminSelections() {
    const checkboxes = document.querySelectorAll('.selection-checkbox input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
        checkbox.closest('.admin-card-improved').classList.remove('selected');
    });
    selectedAdmins.clear();
    updateAdminSelectionCount();
}

// Actualizar contador de selección
function updateAdminSelectionCount() {
    const countElement = document.getElementById('selected-admin-count');
    const bulkDeleteBtn = document.getElementById('bulk-delete-admin-btn');
    
    if (countElement) {
        countElement.textContent = selectedAdmins.size;
    }
    
    if (bulkDeleteBtn) {
        bulkDeleteBtn.disabled = selectedAdmins.size === 0;
    }
}

// Confirmación de eliminación múltiple
function confirmBulkDeleteAdmins() {
    if (selectedAdmins.size === 0) {
        showMessage('No hay administradores seleccionados para eliminar.', 'warning');
        return;
    }
    
    const selectedNames = getSelectedAdminNames();
    const count = selectedAdmins.size;
    
    const message = `¿Está seguro de que desea eliminar ${count} administrador${count > 1 ? 'es' : ''}?\n\n` +
                   `Los siguientes administradores serán eliminados:\n\n${selectedNames.join(', ')}\n\n` +
                   `Esta acción cambiará su rol a cliente y no podrán acceder al panel de administración.`;
    
    if (confirm(message)) {
        executeBulkDeleteAdmins();
    }
}

// Ejecutar eliminación múltiple
function executeBulkDeleteAdmins() {
    const adminIds = Array.from(selectedAdmins);
    
    showMessage('Procesando eliminación múltiple...', 'info');
    
    const form = createForm('index.php?controller=admin&action=manageAdmins', {
        'action': 'bulk_delete',
        'admin_ids': adminIds
    });
    
    document.body.appendChild(form);
    form.submit();
}

// Obtener nombres de administradores seleccionados
function getSelectedAdminNames() {
    const names = [];
    
    selectedAdmins.forEach(adminId => {
        const nameElement = document.querySelector(`[data-admin-id="${adminId}"] .admin-name-improved`);
        if (nameElement) {
            names.push(nameElement.textContent.trim());
        }
    });
    
    return names;
}

// Eliminar administrador individual
function deleteAdmin(adminId, adminName) {
    // Si estamos en modo selección múltiple, mostrar advertencia
    if (document.getElementById('multiSelect') && document.getElementById('multiSelect').checked) {
        showMessage('Use la eliminación múltiple mientras esté activo el modo de selección.', 'warning');
        return;
    }
    
    const message = `¿Está seguro de que quiere eliminar al administrador "${adminName}"?\n\nEsta acción cambiará su rol a cliente y no podrá acceder al panel de administración.`;
    
    if (confirm(message)) {
        const form = createForm('index.php?controller=admin&action=manageAdmins', {
            'action': 'delete',
            'admin_id': adminId
        });
        document.body.appendChild(form);
        form.submit();
    }
}

// Ver perfil de administrador
function viewAdminProfile(adminId) {
    window.location.href = `index.php?controller=admin&action=viewAdmin&id=${adminId}`;
}

// Editar administrador
function editAdmin(adminId) {
    window.location.href = `index.php?controller=admin&action=editAdmin&id=${adminId}`;
}

// Alternar filtros avanzados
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

// Aplicar filtros
function applyFilters() {
    const filterBy = document.getElementById('filter-by').value;
    const filterStatus = document.getElementById('filter-status').value;
    const filterDate = document.getElementById('filter-date').value;
    const searchTerm = document.getElementById('search-admin').value.toLowerCase();
    
    const adminCards = document.querySelectorAll('.admin-card-improved');
    let visibleCount = 0;
    
    adminCards.forEach(card => {
        const info = card.querySelector('.admin-info-improved');
        const name = info.dataset.name;
        const username = info.dataset.username;
        const email = info.dataset.email;
        const id = info.dataset.id;
        const createdAt = info.dataset.created;
        const status = info.dataset.status;
        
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
                case 'id':
                    textMatch = id.includes(searchTerm);
                    break;
                default:
                    textMatch = name.includes(searchTerm) || 
                               username.includes(searchTerm) || 
                               email.includes(searchTerm) || 
                               id.includes(searchTerm);
            }
            
            if (!textMatch) showCard = false;
        }
        
        // Filtro por estado
        if (filterStatus !== 'all' && status !== filterStatus) {
            showCard = false;
        }
        
        // Filtro por fecha
        if (filterDate !== 'all') {
            const createdDate = new Date(createdAt);
            const now = new Date();
            let dateMatch = true;
            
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
    document.getElementById('filter-status').value = 'active';
    document.getElementById('filter-date').value = 'all';
    document.getElementById('search-admin').value = '';
    
    const adminCards = document.querySelectorAll('.admin-card-improved');
    adminCards.forEach(card => {
        card.style.display = 'flex';
        card.classList.remove('search-highlight');
    });
    
    updateNoResultsMessage(adminCards.length, '');
}

// Actualizar mensaje de no resultados
function updateNoResultsMessage(visibleCount, searchTerm) {
    const container = document.getElementById('admins-container');
    const existingMessage = container.querySelector('.no-results-message');
    
    if (existingMessage) {
        existingMessage.remove();
    }
    
    if (visibleCount === 0 && searchTerm.trim() !== '') {
        const noResultsMessage = document.createElement('div');
        noResultsMessage.className = 'no-results-message';
        noResultsMessage.innerHTML = `
            <h3>No se encontraron administradores</h3>
            <p>No hay administradores que coincidan con los filtros aplicados.</p>
            <button onclick="clearFilters()" style="margin-top: 15px; padding: 10px 20px; background: #6366f1; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Limpiar Filtros
            </button>
        `;
        container.appendChild(noResultsMessage);
    }
}

// Agregar indicadores visuales
function addVisualIndicators() {
    const adminCards = document.querySelectorAll('.admin-card-improved');
    
    adminCards.forEach(card => {
        const adminInfo = card.querySelector('.admin-info-improved');
        const adminId = parseInt(adminInfo.dataset.id);
        const currentUserId = parseInt(document.getElementById('current-user-id').value);
        
        // Marcar tarjeta del usuario actual
        if (adminId === currentUserId) {
            card.classList.add('non-deletable');
        }
    });
}

// Configurar atajos de teclado
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + A para seleccionar todos (solo en modo múltiple)
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            const multiSelect = document.getElementById('multiSelect');
            if (multiSelect && multiSelect.checked) {
                e.preventDefault();
                selectAllAdmins();
            }
        }
        
        // Escape para salir del modo múltiple
        if (e.key === 'Escape') {
            const multiSelect = document.getElementById('multiSelect');
            if (multiSelect && multiSelect.checked) {
                multiSelect.checked = false;
                multiSelect.dispatchEvent(new Event('change'));
            }
        }
    });
}

// Función auxiliar para crear formularios
function createForm(action, data) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.style.display = 'none';
    
    for (const [key, value] of Object.entries(data)) {
        if (Array.isArray(value)) {
            value.forEach(item => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key + '[]';
                input.value = item;
                form.appendChild(input);
            });
        } else {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            form.appendChild(input);
        }
    }
    
    return form;
}

// Función para mostrar mensajes
function showMessage(message, type) {
    if (typeof systemMessages !== 'undefined') {
        switch(type) {
            case 'success':
                systemMessages.showSuccess(message, true, 3000);
                break;
            case 'warning':
                systemMessages.showWarning(message);
                break;
            case 'error':
                systemMessages.showError(message);
                break;
            default:
                systemMessages.showSuccess(message, true, 3000);
        }
    } else {
        alert(message);
    }
}

// Funciones CSV
function showCSVHelp() {
    alert('Formato del archivo CSV:\n\n' +
          'Columnas requeridas:\n' +
          '- first_name: Nombre\n' +
          '- last_name: Apellido\n' +
          '- email: Email\n' +
          '- username: Usuario\n' +
          '- phone: Teléfono\n' +
          '- identification: Identificación\n\n' +
          'Nota: Las contraseñas se generarán automáticamente.');
}

function downloadCSVTemplate() {
    window.location.href = 'index.php?controller=admin&action=downloadCSVTemplate';
}

function loadCSVFile() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            const formData = new FormData();
            formData.append('csv_file', file);
            // Aquí iría la lógica para procesar el CSV
            alert('Funcionalidad de carga CSV en desarrollo');
        }
    };
    input.click();
}

function downloadCSV() {
    window.location.href = 'index.php?controller=admin&action=exportAdminsCSV';
}
</script>