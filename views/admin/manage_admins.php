<div class="admin-main-container">
    <!-- Sidebar izquierdo -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins" class="active">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=admin&action=manageCatalog">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header -->
        <div class="admin-content-header">
            <div class="admin-icon">👤</div>
            <h1 class="admin-title">Gestión de Admin</h1>
            
            <div class="admin-search">
                <input type="text" id="search-admin" placeholder="Busque el usuario del admin" autocomplete="off">
                <button type="button" onclick="searchAdmins()">🔍</button>
            </div>
        </div>

        <!-- Subtítulo -->
        <h2 style="margin-bottom: 20px; font-size: 16px; color: #333;">Listado de administradores</h2>

        <!-- Botón de filtro y opciones avanzadas -->
        <div class="filter-section">
            <button class="filter-btn" onclick="toggleAdvancedFilters()">
                Filtrar <span id="filter-icon">≡</span>
            </button>
            
            <!-- Panel de filtros avanzados (inicialmente oculto) -->
            <div class="advanced-filters" id="advanced-filters" style="display: none;">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="filter-by">Buscar por:</label>
                        <select id="filter-by">
                            <option value="all">Todo</option>
                            <option value="name">Nombre</option>
                            <option value="username">Usuario</option>
                            <option value="email">Correo</option>
                            <option value="id">ID</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter-status">Estado:</label>
                        <select id="filter-status">
                            <option value="all">Todos</option>
                            <option value="active" selected>Activos</option>
                            <option value="inactive">Inactivos</option>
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

        <!-- Lista de administradores mejorada -->
        <div class="admin-list-improved" id="admins-container">
            <?php if (!empty($admins)): ?>
                <?php foreach ($admins as $admin): ?>
                    <div class="admin-card-improved">
                        <!-- Avatar clickeable -->
                        <div class="admin-avatar-improved" onclick="viewAdminProfile(<?php echo $admin['id']; ?>)">
                            <?php if (!empty($admin['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($admin['photo']); ?>" alt="<?php echo htmlspecialchars($admin['first_name']); ?>">
                            <?php else: ?>
                                <div class="avatar-placeholder">👤</div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Información básica con datos adicionales para filtrado -->
                        <div class="admin-info-improved" 
                             data-name="<?php echo htmlspecialchars(strtolower($admin['first_name'] . ' ' . $admin['last_name'])); ?>"
                             data-username="<?php echo htmlspecialchars(strtolower($admin['username'])); ?>"
                             data-email="<?php echo htmlspecialchars(strtolower($admin['email'])); ?>"
                             data-id="<?php echo $admin['id']; ?>"
                             data-created="<?php echo $admin['created_at']; ?>"
                             data-status="active">
                            <!-- Nombre clickeable -->
                            <div class="admin-name-improved" onclick="viewAdminProfile(<?php echo $admin['id']; ?>)">
                                Admin#<?php echo $admin['id']; ?>(<?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>)
                            </div>
                            <div class="admin-username">
                                Usuario / <?php echo htmlspecialchars($admin['username']); ?>
                            </div>
                        </div>

                        <!-- Botones de acción -->
                        <div class="admin-actions-improved">
                            <button class="action-btn-improved btn-sales" 
                                    onclick="window.location.href='index.php?controller=admin&action=adminDrops&id=<?php echo $admin['id']; ?>'"
                                    title="Ver registro de ventas">
                                📊
                            </button>
                            
                            <button class="action-btn-improved btn-edit" 
                                    onclick="window.location.href='index.php?controller=admin&action=editAdmin&id=<?php echo $admin['id']; ?>'"
                                    title="Editar registro">
                                ✏️
                            </button>
                            
                            <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                                <button class="action-btn-improved btn-delete" 
                                        onclick="deleteAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>')"
                                        title="Eliminar admin">
                                    🗑️
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-admins-message">
                    <h3>No hay administradores registrados</h3>
                    <p>Haz clic en "Agregar un empleado" para crear el primer administrador.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Botón para agregar empleado -->
        <div class="add-admin-section">
            <button class="add-admin-btn" onclick="window.location.href='index.php?controller=admin&action=registerAdmin'">
                Agregar un empleado
            </button>
        </div>

        <!-- Opciones de listado -->
       


<!-- Opciones de listado mejoradas -->
<div class="list-options">
    <h3>Opciones de listado</h3>
    
    <!-- Eliminación múltiple integrada -->
    <div class="options-row multi-select-row">
        <span class="option-label">Selección múltiple para eliminación</span>
        <div class="multi-select-controls">
            <label class="switch">
                <input type="checkbox" id="multiSelect">
                <span class="slider"></span>
            </label>
             <!-- Reemplazar la sección "Opciones de listado" en manage_admins.php -->
         <?php
         echo '<input type="hidden" id="current-user-id" value="' . $_SESSION['user_id'] . '">';
            ?>
<script>
// Pasar el ID del usuario actual al JavaScript de forma segura
document.body.setAttribute('data-current-user-id', '<?php echo $_SESSION['user_id']; ?>');
</script>
            <small class="multi-select-help">Active esta opción para seleccionar varios administradores y eliminarlos a la vez.</small>
        </div>
    </div>
    
    <!-- Opciones CSV -->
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
    
    <!-- Información adicional -->
    <div class="csv-info">
        <small>
            <strong>Nota:</strong> Al importar CSV, se generarán contraseñas temporales. 
            Los administradores deberán cambiarlas en su primer inicio de sesión.
        </small>
    </div>
</div>

<style>
/* Estilos específicos para la nueva funcionalidad */
.multi-select-row {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border-radius: 12px;
    padding: 20px;
    border-left: 4px solid #f59e0b;
    margin-bottom: 15px;
}

.multi-select-controls {
    display: flex;
    align-items: center;
    gap: 15px;
}

.multi-select-help {
    color: #92400e;
    font-style: italic;
    font-size: 13px;
    line-height: 1.3;
    max-width: 300px;
}

/* Actualización del switch */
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

/* Responsive */
@media (max-width: 768px) {
    .multi-select-controls {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .multi-select-help {
        max-width: 100%;
    }
}

/* Estilos adicionales para las opciones CSV */
.csv-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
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

.option-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.csv-info {
    margin-top: 15px;
    padding: 10px;
    background: #f8fafc;
    border-left: 4px solid #6366f1;
    border-radius: 4px;
}

.csv-info small {
    color: #64748b;
    font-size: 13px;
    line-height: 1.4;
}

/* Responsive para botones CSV */
@media (max-width: 768px) {
    .csv-buttons {
        flex-direction: column;
    }
    
    .option-btn {
        justify-content: center;
        width: 100%;
    }
}
/* Estilos para filtros avanzados */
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
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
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
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
}

.clear-filters-btn {
    background: #f1f5f9;
    color: #6b7280;
    border: 2px solid #e2e8f0;
}

.apply-filters-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
}

.clear-filters-btn:hover {
    background: #e2e8f0;
    color: #374151;
}

.search-highlight {
    background: linear-gradient(135deg, #fef3c7, #fde68a) !important;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { 
        box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
    }
    50% { 
        box-shadow: 0 4px 20px rgba(245, 158, 11, 0.3); 
    }
}

/* Estilos para la vista mejorada */
.admin-list-improved {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 30px;
}

.admin-card-improved {
    display: flex;
    align-items: center;
    background: white;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    cursor: pointer;
}

.admin-card-improved:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

.admin-avatar-improved {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 20px;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.admin-avatar-improved:hover {
    transform: scale(1.05);
}

.admin-avatar-improved img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder {
    font-size: 24px;
    color: white;
}

.admin-info-improved {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.admin-name-improved {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    cursor: pointer;
    transition: color 0.2s ease;
}

.admin-name-improved:hover {
    color: #6366f1;
}

.admin-username {
    font-size: 14px;
    color: #666;
}

.admin-actions-improved {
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

.action-btn-improved.btn-sales {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
}

.action-btn-improved.btn-edit {
    background: linear-gradient(135deg, #84cc16, #65a30d);
    color: white;
}

.action-btn-improved.btn-delete {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
}

.action-btn-improved:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.filter-btn {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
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
    box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
}

.add-admin-section {
    text-align: center;
    margin: 30px 0;
}

.add-admin-btn {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.add-admin-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(139, 92, 246, 0.3);
}

.no-admins-message {
    text-align: center;
    padding: 60px 20px;
    color: #666;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.no-admins-message h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 24px;
}

.no-admins-message p {
    margin: 0;
    font-size: 16px;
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
    background-color: #6366f1;
}

input:checked + .slider:before {
    transform: translateX(26px);
}

/* Responsive */
@media (max-width: 768px) {
    .admin-card-improved {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .admin-avatar-improved {
        margin-right: 0;
        margin-bottom: 10px;
    }
    
    .admin-actions-improved {
        justify-content: center;
    }
    
    .admin-info-improved {
        text-align: center;
    }
}
</style>

<script>

// Función de compatibilidad para el sistema anterior
function toggleMultiSelectMode(enabled) {
    const adminCards = document.querySelectorAll('.admin-card-improved');
    
    if (enabled) {
        adminCards.forEach(card => {
            if (!card.classList.contains('non-deletable')) {
                card.classList.add('selectable');
            }
        });
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Modo de selección múltiple activado.', true, 3000);
        }
    } else {
        adminCards.forEach(card => {
            card.classList.remove('selectable', 'selected');
        });
        
        // Limpiar cualquier selección
        clearAllSelections();
    }
}

function clearAllSelections() {
    const checkboxes = document.querySelectorAll('.selection-checkbox input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
        checkbox.closest('.admin-card-improved').classList.remove('selected');
    });
}

// Mejorar la función deleteAdmin existente para considerar el modo múltiple
const originalDeleteAdmin = window.deleteAdmin;
window.deleteAdmin = function(adminId, adminName) {
    // Si estamos en modo selección múltiple, no ejecutar eliminación individual
    if (document.getElementById('multiSelect') && document.getElementById('multiSelect').checked) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Use la eliminación múltiple mientras esté activo el modo de selección.');
        } else {
            alert('Use la eliminación múltiple mientras esté activo el modo de selección.');
        }
        return;
    }
    
    // Ejecutar la función original
    if (originalDeleteAdmin) {
        originalDeleteAdmin(adminId, adminName);
    }
};

// Función para ver el perfil del administrador
function viewAdminProfile(adminId) {
    window.location.href = `index.php?controller=admin&action=viewAdmin&id=${adminId}`;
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
                default: // 'all'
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
        noResultsMessage.className = 'no-results-message no-admins-message';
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

// Búsqueda de administradores mejorada
let searchTimeout;
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-admin');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });
    }
    
    // Inicializar selección múltiple
    const multiSelectCheckbox = document.getElementById('multiSelect');
    if (multiSelectCheckbox) {
        multiSelectCheckbox.addEventListener('change', function() {
            if (this.checked) {
                // Activar modo de selección múltiple
                document.querySelectorAll('.admin-card-improved').forEach(card => {
                    card.classList.add('selectable');
                });
            } else {
                // Desactivar modo de selección múltiple
                document.querySelectorAll('.admin-card-improved').forEach(card => {
                    card.classList.remove('selectable', 'selected');
                });
            }
        });
    }
});

function searchAdmins() {
    applyFilters();
}

// Eliminar administrador con confirmación
function deleteAdmin(adminId, adminName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar al administrador "${adminName}"? Esta acción cambiará su rol a cliente y no podrá acceder al panel de administración.`,
            function() {
                // Crear formulario para eliminar
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php?controller=admin&action=manageAdmins';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'admin_id';
                idInput.value = adminId;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        );
    } else {
        // Fallback si systemMessages no está disponible
        if (confirm(`¿Estás seguro de que quieres eliminar al administrador "${adminName}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'index.php?controller=admin&action=manageAdmins';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'admin_id';
            idInput.value = adminId;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
}

// NUEVA FUNCIÓN: Mostrar modal de actualización para administradores
function updateAdmin(adminId, adminName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showUpdate(
            `¿Estás seguro de que quieres guardar los cambios realizados al administrador "${adminName}"?`,
            function() {
                // Función a ejecutar cuando se confirma la actualización
                executeAdminUpdate(adminId);
            },
            function() {
                // Función opcional cuando se cancela
                if (typeof systemMessages !== 'undefined') {
                    systemMessages.showSuccess('Actualización cancelada.', true, 2000);
                }
            }
        );
    } else {
        // Fallback si systemMessages no está disponible
        if (confirm(`¿Estás seguro de que quieres guardar los cambios para "${adminName}"?`)) {
            executeAdminUpdate(adminId);
        }
    }
}

// FUNCIÓN AUXILIAR: Ejecutar la actualización del administrador
function executeAdminUpdate(adminId) {
    try {
        // Mostrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Guardando cambios...', false);
        }
        
        // Aquí puedes agregar la lógica específica para actualizar el administrador
        // Por ejemplo, envío de formulario AJAX o redirección
        
        // OPCIÓN 1: Redireccionar a página de edición
        window.location.href = `index.php?controller=admin&action=editAdmin&id=${adminId}`;
        
        // OPCIÓN 2: Envío AJAX (comentado, descomenta si prefieres AJAX)
        /*
        fetch('index.php?controller=admin&action=updateAdmin', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                admin_id: adminId,
                action: 'update'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.closeAllMessages();
            }
            
            if (data.success) {
                if (typeof systemMessages !== 'undefined') {
                    systemMessages.showSuccess(data.message || 'Administrador actualizado exitosamente.');
                } else {
                    alert('Éxito: ' + (data.message || 'Administrador actualizado exitosamente.'));
                }
                
                // Recargar la página o actualizar la vista
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
                
            } else {
                if (typeof systemMessages !== 'undefined') {
                    systemMessages.showWarning(data.message || 'Error al actualizar el administrador');
                } else {
                    alert('Error: ' + (data.message || 'Error al actualizar el administrador'));
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            
            if (typeof systemMessages !== 'undefined') {
                systemMessages.closeAllMessages();
                systemMessages.showWarning('Error de conexión al actualizar el administrador');
            } else {
                alert('Error de conexión al actualizar el administrador');
            }
        });
        */
        
    } catch (error) {
        console.error('Error en executeAdminUpdate:', error);
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.closeAllMessages();
            systemMessages.showWarning('Error inesperado al procesar la actualización');
        } else {
            alert('Error inesperado al procesar la actualización');
        }
    }
}

/ FUNCIÓN MODIFICADA: Actualizar botón en la vista para usar la nueva función
function updateAdminButtonInView() {
    // Esta función actualiza los botones existentes para usar el nuevo modal de actualización
    document.addEventListener('DOMContentLoaded', function() {
        // Buscar todos los botones de edición y cambiar su comportamiento
        const editButtons = document.querySelectorAll('.btn-edit');
        
        editButtons.forEach(button => {
            // Si el botón tiene un onclick para editar, mantenerlo
            // Si quieres cambiarlo para mostrar modal de actualización, descomenta lo siguiente:
            
            /*
            const adminCard = button.closest('.admin-card-improved');
            if (adminCard) {
                const adminInfo = adminCard.querySelector('.admin-info-improved');
                const adminId = adminInfo.dataset.id;
                const adminName = adminCard.querySelector('.admin-name-improved').textContent.trim();
                
                // Remover el onclick existente y agregar el nuevo
                button.removeAttribute('onclick');
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    updateAdmin(adminId, adminName);
                });
            }
            */
        });
    });
}

// EJEMPLO DE USO: Función para agregar botón de actualización específico
function addUpdateButtonToAdminCard(adminId, adminName, containerElement) {
    const updateButton = document.createElement('button');
    updateButton.className = 'action-btn-improved btn-update';
    updateButton.title = 'Actualizar administrador';
    updateButton.innerHTML = '✏️'; // O cualquier icono que prefieras
    
    updateButton.addEventListener('click', function(e) {
        e.preventDefault();
        updateAdmin(adminId, adminName);
    });
    
    // Agregar el botón al contenedor
    if (containerElement) {
        containerElement.appendChild(updateButton);
    }
    
    return updateButton;
}

// ESTILOS CSS ADICIONALES PARA EL BOTÓN DE ACTUALIZACIÓN (agregar al CSS)
const updateButtonStyles = `
.action-btn-improved.btn-update {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
}

.action-btn-improved.btn-update:hover {
    background: linear-gradient(135deg, #d97706, #b45309);
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
}
`;

// Inyectar estilos adicionales
function injectUpdateButtonStyles() {
    const styleElement = document.createElement('style');
    styleElement.textContent = updateButtonStyles;
    document.head.appendChild(styleElement);
}

// LLAMAR A LAS FUNCIONES DE INICIALIZACIÓN
document.addEventListener('DOMContentLoaded', function() {
    updateAdminButtonInView();
    injectUpdateButtonStyles();
});

// EXPORTAR FUNCIONES PARA USO GLOBAL
window.updateAdmin = updateAdmin;
window.executeAdminUpdate = executeAdminUpdate;
window.addUpdateButtonToAdminCard = addUpdateButtonToAdminCard;

// Función para mostrar ayuda sobre el formato CSV
function showCSVHelp() {
    const helpMessage = `
        <div style="text-align: left; line-height: 1.5;">
            <h4 style="margin-top: 0;">Formato del archivo CSV:</h4>
            <p><strong>Campos obligatorios:</strong> Nombres, Apellidos, Usuario, Email</p>
            <p><strong>Campos opcionales:</strong> Teléfono, Identificación, Fecha Nacimiento, Edad, Método de Pago</p>
            <br>
            <p><strong>Notas importantes:</strong></p>
            <ul style="margin: 0; padding-left: 20px;">
                <li>Las fechas deben estar en formato DD/MM/AAAA</li>
                <li>Los emails deben ser únicos</li>
                <li>Los nombres de usuario deben ser únicos</li>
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
            'Ayuda - Importación CSV',
            helpMessage,
            'default',
            false,
            0,
            {
                confirmText: 'Descargar Plantilla',
                cancelText: 'Cerrar',
                onConfirm: downloadCSVTemplate,
                onCancel: null
            }
        );
    } else {
        // Fallback si systemMessages no está disponible
        if (confirm('Formato CSV:\n\nCampos obligatorios: Nombres, Apellidos, Usuario, Email\nFechas en formato DD/MM/AAAA\nEmails únicos\n\n¿Desea descargar la plantilla CSV de ejemplo?')) {
            downloadCSVTemplate();
        }
    }
}

// Función para descargar plantilla CSV
function downloadCSVTemplate() {
    try {
        // Mostrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Generando plantilla CSV...', true, 2000);
        }
        
        // Crear enlace para descarga
        const link = document.createElement('a');
        link.href = 'index.php?controller=admin&action=downloadCSVTemplate';
        link.download = 'plantilla_administradores.csv';
        link.style.display = 'none';
        
        // Agregar al DOM, hacer clic y remover
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Mensaje de confirmación
        setTimeout(() => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Plantilla CSV descargada. Complete los datos y súbala para importar administradores.');
            }
        }, 1000);
        
    } catch (error) {
        console.error('Error descargando plantilla:', error);
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Error al descargar la plantilla. Intente nuevamente.');
        } else {
            alert('Error al descargar la plantilla. Intente nuevamente.');
        }
    }
}

// Función mejorada para descargar CSV (reemplazar la existente)
function downloadCSV() {
    try {
        // Mostrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Generando archivo CSV...', true, 3000);
        }
        
        // Crear enlace temporal para la descarga
        const link = document.createElement('a');
        link.href = 'index.php?controller=admin&action=exportAdminsCSV';
        link.download = 'administradores_' + new Date().toISOString().slice(0,10) + '.csv';
        link.style.display = 'none';
        
        // Simular click para iniciar descarga
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Mensaje de confirmación después de un momento
        setTimeout(() => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Descarga completada. Revise su carpeta de descargas.');
            }
        }, 2000);
        
    } catch (error) {
        console.error('Error descargando CSV:', error);
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Error al generar el archivo CSV. Intente nuevamente.');
        } else {
            alert('Error al generar el archivo CSV. Intente nuevamente.');
        }
    }
}

// Función mejorada para cargar archivo CSV (reemplazar la existente)
function loadCSVFile() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.multiple = false;
    
    input.onchange = function(e) {
        const file = e.target.files[0];
        
        if (!file) {
            return;
        }
        
        // Validaciones del lado del cliente
        const maxSize = 5 * 1024 * 1024; // 5 MB
        if (file.size > maxSize) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('El archivo es demasiado grande. El tamaño máximo es 5MB.');
            } else {
                alert('El archivo es demasiado grande. El tamaño máximo es 5MB.');
            }
            return;
        }
        
        const validTypes = ['text/csv', 'application/csv', 'text/plain'];
        if (!validTypes.includes(file.type) && !file.name.toLowerCase().endsWith('.csv')) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('Solo se permiten archivos CSV.');
            } else {
                alert('Solo se permiten archivos CSV.');
            }
            return;
        }
        
        // Mostrar confirmación antes de procesar
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showMessage(
                'Confirmar Importación',
                `¿Está seguro de que desea importar el archivo "${file.name}"?\n\nEsto creará nuevos administradores con contraseñas temporales.`,
                'warning',
                false,
                0,
                {
                    confirmText: 'Importar',
                    cancelText: 'Cancelar',
                    onConfirm: function() {
                        processCSVFile(file);
                    },
                    onCancel: null
                }
            );
        } else {
            if (confirm(`¿Está seguro de que desea importar el archivo "${file.name}"?`)) {
                processCSVFile(file);
            }
        }
    };
    
    input.click();
}

// Función para procesar el archivo CSV
function processCSVFile(file) {
    // Mostrar mensaje de procesamiento
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess('Procesando archivo CSV...', false);
    }
    
    // Crear FormData
    const formData = new FormData();
    formData.append('csv_file', file);
    formData.append('action', 'import_csv');
    
    // Enviar archivo
    fetch('index.php?controller=admin&action=importAdminsCSV', {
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
        // Cerrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.closeAllMessages();
        }
        
        if (data.success) {
            let message = data.message;
            
            // Agregar información adicional si está disponible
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
            } else {
                alert('Éxito: ' + message);
            }
            
            // Mostrar advertencias si las hay
            if (data.warnings && data.warnings.length > 0) {
                setTimeout(() => {
                    const warningMessage = 'Advertencias encontradas:\n\n' + data.warnings.join('\n');
                    if (typeof systemMessages !== 'undefined') {
                        systemMessages.showWarning(warningMessage);
                    } else {
                        alert('Advertencias:\n' + warningMessage);
                    }
                }, 2000);
            }
            
            // Recargar la página después de 4 segundos para mostrar los nuevos administradores
            setTimeout(() => {
                window.location.reload();
            }, 4000);
            
        } else {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning(data.message || 'Error desconocido al procesar el archivo');
            } else {
                alert('Error: ' + (data.message || 'Error desconocido al procesar el archivo'));
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Cerrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.closeAllMessages();
            systemMessages.showWarning('Error al procesar el archivo CSV: ' + error.message);
        } else {
            alert('Error al procesar el archivo CSV: ' + error.message);
        }
    });
}

// Función auxiliar para validar formato de archivo en el cliente
function validateFileFormat(file) {
    const validExtensions = ['csv'];
    const validMimeTypes = ['text/csv', 'application/csv', 'text/plain'];
    
    const extension = file.name.split('.').pop().toLowerCase();
    
    if (!validExtensions.includes(extension)) {
        return { valid: false, error: 'Extensión de archivo no válida. Solo se permiten archivos .csv' };
    }
    
    if (!validMimeTypes.includes(file.type)) {
        return { valid: false, error: 'Tipo MIME no válido. Solo se permiten archivos CSV' };
    }
    
    return { valid: true };
}

// Función para mostrar progreso de carga (opcional)
function showUploadProgress(percentage) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess(`Subiendo archivo... ${percentage}%`, true, 1000);
    }
}
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            const formData = new FormData();
            formData.append('csv_file', file);
            formData.append('action', 'import_csv');
            
            fetch('index.php?controller=admin&action=importAdminsCSV', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (typeof systemMessages !== 'undefined') {
                        systemMessages.showSuccess(data.message);
                    } else {
                        alert('CSV importado exitosamente: ' + data.message);
                    }
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    if (typeof systemMessages !== 'undefined') {
                        systemMessages.showWarning(data.message);
                    } else {
                        alert('Error: ' + data.message);
                    }
                }
            })
            .catch(error => {
                if (typeof systemMessages !== 'undefined') {
                    systemMessages.showWarning('Error al procesar el archivo CSV');
                } else {
                    alert('Error al procesar el archivo CSV');
                }
            });
        }
    };
    input.click();

    // Funciones adicionales para mejorar la experiencia de usuario
document.addEventListener('DOMContentLoaded', function() {
    // Agregar indicadores visuales
    addVisualIndicators();
    
    // Configurar atajos de teclado
    setupKeyboardShortcuts();
    
    // Agregar tooltips informativos
    addTooltips();
});

function addVisualIndicators() {
    const adminCards = document.querySelectorAll('.admin-card-improved');
    
    adminCards.forEach(card => {
        const adminInfo = card.querySelector('.admin-info-improved');
        const adminId = parseInt(adminInfo.dataset.id);
        const currentUserId = parseInt(document.getElementById('current-user-id').value);
        
        // Agregar indicador visual para el usuario actual
        if (adminId === currentUserId) {
            const indicator = document.createElement('div');
            indicator.className = 'current-user-indicator';
            indicator.innerHTML = '👤 Usted';
            indicator.style.cssText = `
                position: absolute;
                top: 10px;
                left: 10px;
                background: linear-gradient(135deg, #10b981, #059669);
                color: white;
                padding: 4px 8px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 600;
                z-index: 5;
            `;
            
            card.style.position = 'relative';
            card.appendChild(indicator);
        }
    });
}

function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + A para seleccionar todos (solo en modo múltiple)
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            const multiSelect = document.getElementById('multiSelect');
            if (multiSelect && multiSelect.checked) {
                e.preventDefault();
                if (window.multiDeleteManager && window.multiDeleteManager.selectAll) {
                    window.multiDeleteManager.selectAll();
                }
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

function addTooltips() {
    const tooltipElements = [
        { selector: '#multiSelect', text: 'Activar/desactivar modo de selección múltiple' },
        { selector: '.bulk-delete-btn', text: 'Eliminar todos los administradores seleccionados' },
        { selector: '.bulk-select-all-btn', text: 'Seleccionar todos los administradores disponibles' }
    ];
    
    tooltipElements.forEach(({ selector, text }) => {
        const element = document.querySelector(selector);
        if (element) {
            element.setAttribute('title', text);
        }
    });
}

// Función para mostrar estadísticas de selección
function showSelectionStats() {
    if (window.multiDeleteManager) {
        const selected = window.multiDeleteManager.getSelectedAdmins();
        const total = document.querySelectorAll('.admin-card-improved:not(.non-deletable)').length;
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess(
                `Selección: ${selected.length} de ${total} administradores disponibles.`,
                true,
                2000
            );
        }
    }
}

</script>