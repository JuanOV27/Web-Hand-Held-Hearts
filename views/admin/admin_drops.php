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
            <div class="admin-icon">🎨</div>
            <h1 class="admin-title">Catálogo del Administrador</h1>
            
            <div class="admin-search">
                <input type="text" id="search-items" placeholder="Buscar drops o productos..." autocomplete="off">
                <button type="button" onclick="searchItems()">🔍</button>
            </div>
        </div>

        <!-- Información del admin -->
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px; background-color: #f8f9fa; padding: 20px; border-radius: 10px;">
            <div class="admin-avatar" style="width: 60px; height: 60px;">
                <?php if (!empty($adminData['photo']) && file_exists($adminData['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($adminData['photo']); ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <div style="width: 100%; height: 100%; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 24px;">
                        <?php echo strtoupper(substr($adminData['first_name'], 0, 1) . substr($adminData['last_name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <div class="admin-name" style="font-size: 18px; font-weight: 600; margin-bottom: 5px;">
                    <?php echo htmlspecialchars($adminData['first_name'] . ' ' . $adminData['last_name']); ?>
                </div>
                <div style="color: #666; font-size: 14px;">@<?php echo htmlspecialchars($adminData['username']); ?></div>
                <div style="color: #999; font-size: 12px; margin-top: 3px;">
                    Miembro desde <?php echo date('d/m/Y', strtotime($adminData['created_at'])); ?>
                </div>
            </div>
        </div>

        <!-- Estadísticas generales -->
        <div class="stats-container" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?php echo number_format($generalStats['total_drops'] ?? 0); ?></h3>
                    <p>Drops Creados</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-info">
                    <h3><?php echo number_format($generalStats['total_independent_products'] ?? 0); ?></h3>
                    <p>Productos Independientes</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <h3><?php echo number_format($generalStats['total_products'] ?? 0); ?></h3>
                    <p>Total Productos</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($generalStats['overall_avg_price'] ?? 0, 0); ?></h3>
                    <p>Precio Promedio</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-info">
                    <h3><?php echo number_format($generalStats['active_offers'] ?? 0); ?></h3>
                    <p>Ofertas Activas</p>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section" style="margin-bottom: 20px;">
            <button class="filter-btn active" onclick="filterItems('all')" data-filter="all">
                📋 Todos (<?php echo (count($adminDrops) + count($independentProducts)); ?>)
            </button>
            <button class="filter-btn" onclick="filterItems('drops')" data-filter="drops">
                📦 Drops (<?php echo count($adminDrops); ?>)
            </button>
            <button class="filter-btn" onclick="filterItems('independent')" data-filter="independent">
                🎯 Independientes (<?php echo count($independentProducts); ?>)
            </button>
        </div>

        <!-- Contenedor de elementos -->
        <div class="items-container" id="items-container">
            <!-- DROPS -->
            <?php if (!empty($adminDrops)): ?>
                <?php foreach ($adminDrops as $drop): ?>
                    <div class="item-card drop-item" data-type="drop">
                        <div class="item-header">
                            <div class="item-type-badge drop-badge">DROP</div>
                            <?php if ($drop['has_active_offer']): ?>
                                <div class="offer-badge">🏷️ OFERTA</div>
                            <?php endif; ?>
                        </div>

                        <div class="item-image">
                            <?php if (!empty($drop['primary_image']) && file_exists($drop['primary_image'])): ?>
                                <img src="<?php echo htmlspecialchars($drop['primary_image']); ?>" alt="<?php echo htmlspecialchars($drop['drop_name']); ?>">
                            <?php else: ?>
                                <div class="placeholder-image">
                                    <span><?php echo strtoupper(substr($drop['drop_name'], 0, 2)); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="item-info">
                            <h3 class="item-name"><?php echo htmlspecialchars($drop['drop_name']); ?></h3>
                            <div class="item-code">Código: <?php echo htmlspecialchars($drop['drop_code']); ?></div>
                            <div class="item-category">📂 <?php echo htmlspecialchars($drop['category_name']); ?></div>
                            
                            <div class="item-stats">
                                <div class="stat-item">
                                    <span class="stat-label">Productos:</span>
                                    <span class="stat-value"><?php echo $drop['total_products']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">En Stock:</span>
                                    <span class="stat-value"><?php echo $drop['products_in_stock']; ?></span>
                                </div>
                                <?php if ($drop['total_products'] > 0): ?>
                                    <div class="stat-item">
                                        <span class="stat-label">Precio Prom:</span>
                                        <span class="stat-value">$<?php echo number_format($drop['avg_price'], 0); ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-label">Rango:</span>
                                        <span class="stat-value">$<?php echo number_format($drop['min_price'], 0); ?> - $<?php echo number_format($drop['max_price'], 0); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="item-meta">
                                <span class="creation-date">Creado: <?php echo date('d/m/Y', strtotime($drop['created_at'])); ?></span>
                                <span class="stock-indicator <?php echo ($drop['total_stock'] > 0) ? 'in-stock' : 'out-stock'; ?>">
                                    <?php echo ($drop['total_stock'] > 0) ? '✅ Con Stock' : '❌ Sin Stock'; ?>
                                </span>
                            </div>
                        </div>

                        <div class="item-actions">
                            <button class="action-btn primary" onclick="viewDropProfile(<?php echo $drop['id']; ?>)">
                                👁️ Ver Drop
                            </button>
                            <button class="action-btn secondary" onclick="manageDropProducts(<?php echo $drop['id']; ?>)">
                                📦 Gestionar
                            </button>
                            <button class="action-btn tertiary" onclick="downloadDropReport(<?php echo $drop['id']; ?>)">
                                📥 Informe
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- PRODUCTOS INDEPENDIENTES -->
            <?php if (!empty($independentProducts)): ?>
                <?php foreach ($independentProducts as $product): ?>
                    <div class="item-card independent-item" data-type="independent">
                        <div class="item-header">
                            <div class="item-type-badge independent-badge">INDEPENDIENTE</div>
                            <?php if ($product['has_active_offer']): ?>
                                <div class="offer-badge">🏷️ OFERTA</div>
                            <?php endif; ?>
                            <?php if ($product['featured']): ?>
                                <div class="featured-badge">⭐ DESTACADO</div>
                            <?php endif; ?>
                        </div>

                        <div class="item-image">
                            <?php if (!empty($product['primary_image']) && file_exists($product['primary_image'])): ?>
                                <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <div class="placeholder-image">
                                    <span><?php echo strtoupper(substr($product['name'], 0, 2)); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="item-info">
                            <h3 class="item-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="item-category">📂 <?php echo htmlspecialchars($product['category_name']); ?></div>
                            <div class="item-type">🎯 <?php echo ucfirst($product['type']); ?></div>
                            
                            <div class="item-stats">
                                <div class="stat-item">
                                    <span class="stat-label">Precio:</span>
                                    <span class="stat-value price">$<?php echo number_format($product['price'], 0); ?></span>
                                </div>
                                <?php if ($product['type'] === 'stock'): ?>
                                    <div class="stat-item">
                                        <span class="stat-label">Stock:</span>
                                        <span class="stat-value <?php echo ($product['stock'] <= $product['min_stock']) ? 'low-stock' : ''; ?>">
                                            <?php echo $product['stock']; ?> unidades
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($product['age_restricted']): ?>
                                    <div class="stat-item">
                                        <span class="age-restriction">🔞 +18</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="item-description">
                                <?php echo substr(htmlspecialchars($product['description']), 0, 100); ?>...
                            </div>

                            <div class="item-meta">
                                <span class="creation-date">Creado: <?php echo date('d/m/Y', strtotime($product['created_at'])); ?></span>
                                <span class="stock-indicator <?php echo ($product['stock'] > 0 || $product['type'] !== 'stock') ? 'in-stock' : 'out-stock'; ?>">
                                    <?php 
                                    if ($product['type'] === 'stock') {
                                        echo ($product['stock'] > 0) ? '✅ Disponible' : '❌ Agotado';
                                    } else {
                                        echo '🎨 Bajo Pedido';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="item-actions">
                            <button class="action-btn primary" onclick="viewProductProfile(<?php echo $product['id']; ?>)">
                                👁️ Ver Producto
                            </button>
                            <button class="action-btn secondary" onclick="editProduct(<?php echo $product['id']; ?>)">
                                ✏️ Editar
                            </button>
                            <button class="action-btn tertiary" onclick="manageProductStock(<?php echo $product['id']; ?>)">
                                📊 Stock
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Mensaje cuando no hay elementos -->
            <?php if (empty($adminDrops) && empty($independentProducts)): ?>
                <div class="empty-state" id="empty-state">
                    <div style="text-align: center; padding: 60px 20px; color: #666;">
                        <div style="font-size: 64px; margin-bottom: 20px;">📦</div>
                        <h3>No hay elementos en el catálogo</h3>
                        <p>Este administrador aún no ha creado drops ni productos independientes.</p>
                        <button class="action-btn primary" onclick="window.location.href='index.php?controller=product&action=createDrop'">
                            ➕ Crear Primer Drop
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Botones de navegación -->
        <div style="display: flex; gap: 15px; margin-top: 30px; justify-content: space-between;">
            <div>
                <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=viewAdmin&id=<?php echo $adminData['id']; ?>'">
                    ← Volver al perfil
                </button>
                
                <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=manageAdmins'">
                    📋 Ver todos los admins
                </button>
            </div>

            <div>
                <button class="register-btn primary" onclick="window.location.href='index.php?controller=product&action=createDrop'">
                    ➕ Crear Drop
                </button>
                
                <button class="register-btn primary" onclick="window.location.href='index.php?controller=product&action=createProduct'">
                    🎯 Crear Independiente
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos adicionales para la vista mejorada */
.filters-section {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.filter-btn {
    padding: 8px 16px;
    border: 2px solid #e0e0e0;
    background: white;
    border-radius: 25px;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-btn.active {
    background: #c8aa39;
    color: white;
    border-color: #c8aa39;
}

.filter-btn:hover {
    border-color: #c8aa39;
    background: #f8f4e6;
}

.items-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.item-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.item-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.item-header {
    position: relative;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.item-type-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.drop-badge {
    background: #c8aa39;
    color: white;
}

.independent-badge {
    background: #9c27b0;
    color: white;
}

.offer-badge {
    background: #ff5722;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 10px;
    animation: pulse 2s infinite;
}

.featured-badge {
    background: #ffc107;
    color: #333;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 10px;
}

.item-image {
    width: 100%;
    height: 200px;
    overflow: hidden;
    position: relative;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.item-card:hover .item-image img {
    transform: scale(1.05);
}

.placeholder-image {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 32px;
    font-weight: bold;
}

.item-info {
    padding: 20px;
}

.item-name {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
    line-height: 1.3;
}

.item-code, .item-category, .item-type {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
}

.item-stats {
    margin: 15px 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
}

.stat-label {
    color: #666;
}

.stat-value {
    font-weight: 600;
    color: #333;
}

.stat-value.price {
    color: #c8aa39;
    font-size: 16px;
}

.stat-value.low-stock {
    color: #ff5722;
}

.item-description {
    font-size: 13px;
    color: #666;
    margin: 10px 0;
    line-height: 1.4;
}

.item-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #eee;
}

.creation-date {
    font-size: 11px;
    color: #999;
}

.stock-indicator {
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 12px;
    font-weight: 500;
}

.stock-indicator.in-stock {
    background: #e8f5e8;
    color: #4caf50;
}

.stock-indicator.out-stock {
    background: #ffebee;
    color: #f44336;
}

.age-restriction {
    background: #ff5722;
    color: white;
    padding: 2px 6px;
    border-radius: 8px;
    font-size: 10px;
}

.item-actions {
    padding: 15px 20px;
    background: #f8f9fa;
    display: flex;
    gap: 8px;
}

.action-btn {
    flex: 1;
    padding: 8px 12px;
    border: none;
    border-radius: 8px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
}

.action-btn.primary {
    background: #c8aa39;
    color: white;
}

.action-btn.primary:hover {
    background: #b89b33;
}

.action-btn.secondary {
    background: #6c757d;
    color: white;
}

.action-btn.secondary:hover {
    background: #545b62;
}

.action-btn.tertiary {
    background: #17a2b8;
    color: white;
}

.action-btn.tertiary:hover {
    background: #138496;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

@media (max-width: 768px) {
    .items-container {
        grid-template-columns: 1fr;
    }
    
    .item-actions {
        flex-direction: column;
    }
    
    .filters-section {
        flex-wrap: wrap;
    }
}
</style>

<script>
// Variables globales
let currentFilter = 'all';
let allItems = [];

// Función de búsqueda
let searchTimeout;
document.getElementById('search-items').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        searchItems();
    }, 300);
});

function searchItems() {
    const searchTerm = document.getElementById('search-items').value.toLowerCase();
    const items = document.querySelectorAll('.item-card');
    let visibleCount = 0;

    items.forEach(item => {
        const name = item.querySelector('.item-name').textContent.toLowerCase();
        const category = item.querySelector('.item-category').textContent.toLowerCase();
        const code = item.querySelector('.item-code') ? item.querySelector('.item-code').textContent.toLowerCase() : '';
        
        const isVisible = name.includes(searchTerm) || 
                         category.includes(searchTerm) || 
                         code.includes(searchTerm);
        
        const matchesFilter = currentFilter === 'all' || item.dataset.type === currentFilter;
        
        if (isVisible && matchesFilter) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    // Mostrar mensaje si no hay resultados
    showNoResultsMessage(visibleCount === 0 && searchTerm.trim() !== '');
}

// Función de filtrado
function filterItems(type) {
    currentFilter = type;
    
    // Actualizar botones de filtro
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[data-filter="${type}"]`).classList.add('active');
    
    // Filtrar elementos
    const items = document.querySelectorAll('.item-card');
    let visibleCount = 0;
    
    items.forEach(item => {
        const matchesFilter = type === 'all' || item.dataset.type === type;
        
        if (matchesFilter) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    // Limpiar búsqueda cuando se cambia filtro
    document.getElementById('search-items').value = '';
    
    // Ocultar mensaje de no resultados
    showNoResultsMessage(false);
}

function showNoResultsMessage(show) {
    let noResultsMessage = document.getElementById('no-results-message');
    
    if (show) {
        if (!noResultsMessage) {
            noResultsMessage = document.createElement('div');
            noResultsMessage.id = 'no-results-message';
            noResultsMessage.style.cssText = 'grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #666;';
            noResultsMessage.innerHTML = `
                <div style="font-size: 48px; margin-bottom: 20px;">🔍</div>
                <h3>No se encontraron elementos</h3>
                <p>Intenta con otros términos de búsqueda.</p>
            `;
            document.getElementById('items-container').appendChild(noResultsMessage);
        }
        noResultsMessage.style.display = 'block';
    } else if (noResultsMessage) {
        noResultsMessage.style.display = 'none';
    }
}

// Funciones de navegación para drops
function viewDropProfile(dropId) {
    window.location.href = `index.php?controller=product&action=viewDrop&id=${dropId}`;
}

function manageDropProducts(dropId) {
    window.location.href = `index.php?controller=product&action=manageDrop&id=${dropId}`;
}

function downloadDropReport(dropId) {
    systemMessages.showSuccess('Generando informe del drop...');
    
    // Simular descarga o implementar descarga real
    setTimeout(() => {
        const link = document.createElement('a');
        link.href = `index.php?controller=admin&action=downloadDropReport&id=${dropId}`;
        link.download = `drop_report_${dropId}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }, 1000);
}

// Funciones de navegación para productos independientes
function viewProductProfile(productId) {
    window.location.href = `index.php?controller=product&action=viewProduct&id=${productId}`;
}

function editProduct(productId) {
    window.location.href = `index.php?controller=product&action=editProduct&id=${productId}`;
}

function manageProductStock(productId) {
    // Implementar modal de gestión de stock
    const newStock = prompt('Ingrese el nuevo stock:');
    if (newStock !== null && !isNaN(newStock)) {
        updateProductStock(productId, parseInt(newStock));
    }
}

function updateProductStock(productId, newStock) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('new_stock', newStock);
    formData.append('reason', 'Actualización manual desde vista de admin');

    fetch('index.php?controller=product&action=updateStock', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            systemMessages.showSuccess('Stock actualizado correctamente');
            // Recargar la página para mostrar cambios
            setTimeout(() => window.location.reload(), 1500);
        } else {
            systemMessages.showWarning('Error al actualizar stock: ' + data.message);
        }
    })
    .catch(error => {
        systemMessages.showWarning('Error de conexión: ' + error.message);
    });
}

// Función para refrescar la lista vía AJAX
function refreshItemsList() {
    const adminId = <?php echo $adminData['id']; ?>;
    
    fetch(`index.php?controller=admin&action=getAdminItemsAjax&id=${adminId}&type=all`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateItemsList(data.items);
            } else {
                console.error('Error al cargar elementos:', data.message);
            }
        })
        .catch(error => {
            console.error('Error de conexión:', error);
        });
}

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    // Establecer filtro inicial
    filterItems('all');
    
    // Precargar datos para búsqueda más rápida si es necesario
    // refreshItemsList();
});
</script>