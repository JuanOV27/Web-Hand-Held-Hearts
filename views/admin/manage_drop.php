<?php
/**
 * Vista para gestionar un drop específico y sus productos
 * Incluye funcionalidades completas de CRUD y estadísticas
 */
?>

<div class="admin-main-container">
    <!-- Sidebar izquierdo con estilo exacto -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=product&action=manageCatalog" class="active">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header dinámico del drop -->
        <div class="drop-management-header">
            <div class="drop-header-main">
                <div class="drop-visual">
                    <?php if ($drop['image']): ?>
                        <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                             alt="<?php echo htmlspecialchars($drop['drop_name']); ?>"
                             class="drop-main-image">
                    <?php else: ?>
                        <div class="drop-placeholder">
                            <img src="public/icons/logotipo-de-dropbox.png" alt="Drop">
                        </div>
                    <?php endif; ?>
                    <div class="drop-overlay-info">
                        <span class="drop-code-large"><?php echo htmlspecialchars($drop['drop_code']); ?></span>
                    </div>
                </div>
                
                <div class="drop-info-main">
                    <div class="drop-breadcrumb">
                        <a href="index.php?controller=product&action=manageCatalog">Catálogo</a>
                        <span>></span>
                        <span>Drop Management</span>
                    </div>
                    
                    <h1 class="drop-title"><?php echo htmlspecialchars($drop['drop_name']); ?></h1>
                    
                    <div class="drop-meta">
                        <span class="drop-category">
                            <img src="public/icons/catalog-icon.png" alt="Categoría" class="meta-icon">
                            <?php echo htmlspecialchars($drop['category_name']); ?>
                        </span>
                        
                        <?php if ($drop['start_date'] && $drop['end_date']): ?>
                            <span class="drop-dates">
                                <img src="public/icons/calendario.png" alt="Fechas" class="meta-icon">
                                <?php echo date('d/m/Y', strtotime($drop['start_date'])); ?> - 
                                <?php echo date('d/m/Y', strtotime($drop['end_date'])); ?>
                            </span>
                        <?php endif; ?>
                        
                        <span class="drop-created">
                            <img src="public/icons/reloj.png" alt="Creado" class="meta-icon">
                            Creado <?php echo date('d/m/Y', strtotime($drop['created_at'])); ?>
                        </span>
                    </div>
                    
                    <?php if ($drop['description']): ?>
                        <p class="drop-description"><?php echo htmlspecialchars($drop['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="drop-actions-header">
                <a href="index.php?controller=product&action=manageCatalog" class="btn-back-catalog">
                    <img src="public/icons/cancelar.png" alt="Volver">
                    Volver al Catálogo
                </a>
                
                <div class="header-actions">
                    <a href="index.php?controller=product&action=createProduct&drop_id=<?php echo $drop['id']; ?>" class="btn-add-product">
                        <img src="public/icons/mas.png" alt="Agregar">
                        Nuevo Producto
                    </a>
                    
                    <div class="dropdown">
                        <button class="btn-more-actions" data-bs-toggle="dropdown">
                            <img src="public/icons/masoptions.png" alt="Más opciones">
                            Más Acciones
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="index.php?controller=product&action=createOffer&drop_id=<?php echo $drop['id']; ?>">
                                    <img src="public/icons/celebracion.png" alt="Oferta">
                                    Crear Oferta para Drop
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="index.php?controller=product&action=viewDrop&id=<?php echo $drop['id']; ?>" target="_blank">
                                    <img src="public/icons/ojo.png" alt="Ver">
                                    Ver Drop Público
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="index.php?controller=product&action=editDrop&id=<?php echo $drop['id']; ?>">
                                    <img src="public/icons/boton-editar.png" alt="Editar">
                                    Editar Información del Drop
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="#" onclick="exportDropProducts(<?php echo $drop['id']; ?>)">
                                    <img src="public/icons/carga-en-la-nube.png" alt="Exportar">
                                    Exportar Productos
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item text-danger" href="#" onclick="deleteDrop(<?php echo $drop['id']; ?>, '<?php echo htmlspecialchars($drop['drop_name']); ?>')">
                                    <img src="public/icons/eliminar.png" alt="Eliminar">
                                    Eliminar Drop Completo
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas del drop -->
        <div class="drop-stats-section">
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <img src="public/icons/agregar-producto.png" alt="Productos">
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($products); ?></h3>
                        <p>Productos Totales</p>
                        <small>En este drop</small>
                    </div>
                </div>

                <div class="stat-card success">
                    <div class="stat-icon">
                        <img src="public/icons/bolsa-de-la-compra.png" alt="Stock">
                    </div>
                    <div class="stat-content">
                        <h3><?php echo array_sum(array_column($products, 'stock')); ?></h3>
                        <p>Stock Total</p>
                        <small>Unidades disponibles</small>
                    </div>
                </div>

                <div class="stat-card warning">
                    <div class="stat-icon">
                        <img src="public/icons/advertencia.png" alt="Stock Bajo">
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($products, function($p) { return $p['stock'] <= $p['min_stock']; })); ?></h3>
                        <p>Stock Bajo</p>
                        <small>Requieren atención</small>
                    </div>
                </div>

                <div class="stat-card info">
                    <div class="stat-icon">
                        <img src="public/icons/tarjeta-de-credito.png" alt="Valor">
                    </div>
                    <div class="stat-content">
                        <h3>$<?php echo number_format(array_sum(array_column($products, 'price')), 0); ?></h3>
                        <p>Valor del Drop</p>
                        <small>Suma de todos los productos</small>
                    </div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-icon">
                        <img src="public/icons/me-gusta.png" alt="Destacados">
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($products, function($p) { return $p['featured']; })); ?></h3>
                        <p>Destacados</p>
                        <small>Productos principales</small>
                    </div>
                </div>

                <div class="stat-card danger">
                    <div class="stat-icon">
                        <img src="public/icons/celebracion.png" alt="Ofertas">
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count(array_filter($products, function($p) { return isset($p['current_discount']) && $p['current_discount'] > 0; })); ?></h3>
                        <p>Con Ofertas</p>
                        <small>Productos en descuento</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Productos del drop -->
        <div class="drop-products-section">
            <div class="products-header">
                <div class="header-left">
                    <h2>
                        <img src="public/icons/agregar-producto.png" alt="Productos" class="section-icon">
                        Productos del Drop
                        <span class="products-count"><?php echo count($products); ?></span>
                    </h2>
                </div>
                
                <div class="header-controls">
                    <div class="search-and-filters">
                        <input type="text" placeholder="Buscar productos..." id="searchDropProducts" class="search-input">
                        
                        <select id="filterStockStatus" class="filter-select">
                            <option value="">Todos los estados</option>
                            <option value="available">Disponible</option>
                            <option value="low">Stock bajo</option>
                            <option value="out">Agotado</option>
                        </select>
                        
                        <select id="filterProductType" class="filter-select">
                            <option value="">Todos los tipos</option>
                            <option value="stock">Con Stock</option>
                            <option value="custom_order">Por Encargo</option>
                        </select>
                        
                        <select id="sortProducts" class="sort-select">
                            <option value="newest">Más recientes</option>
                            <option value="oldest">Más antiguos</option>
                            <option value="name_asc">Nombre A-Z</option>
                            <option value="name_desc">Nombre Z-A</option>
                            <option value="price_asc">Precio menor</option>
                            <option value="price_desc">Precio mayor</option>
                            <option value="stock_asc">Menor stock</option>
                            <option value="stock_desc">Mayor stock</option>
                        </select>
                    </div>
                    
                    <div class="view-controls">
                        <button class="view-toggle active" data-view="grid" title="Vista cuadrícula">
                            <img src="public/icons/catalogo.png" alt="Cuadrícula">
                        </button>
                        <button class="view-toggle" data-view="list" title="Vista lista">
                            <img src="public/icons/lista.png" alt="Lista">
                        </button>
                    </div>
                </div>
            </div>

            <!-- Contenedor de productos -->
            <div class="products-container" id="dropProductsContainer">
                <?php if (!empty($products)): ?>
                    <div class="products-grid" id="productsGrid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card drop-product" 
                                 data-product-id="<?php echo $product['id']; ?>"
     data-name="<?php echo htmlspecialchars($product['name']); ?>"
     data-stock-status="<?php echo ($product['stock'] <= 0) ? 'out' : (($product['stock'] <= $product['min_stock']) ? 'low' : 'available'); ?>"
     data-type="<?php echo $product['type']; ?>"
     data-price="<?php echo $product['price']; ?>"
     data-current-price="<?php echo $product['current_price'] ?? $product['price']; ?>"
     data-stock="<?php echo $product['stock']; ?>"
     data-featured="<?php echo $product['featured'] ? 1 : 0; ?>"
     data-created-formatted="<?php echo date('Y-m-d H:i:s', strtotime($product['created_at'])); ?>"
     data-primary-image="<?php echo htmlspecialchars($product['primary_image'] ?? ''); ?>"
     data-category-name="<?php echo htmlspecialchars($product['category_name'] ?? 'Sin categoría'); ?>"
     data-description="<?php echo htmlspecialchars($product['description'] ?? ''); ?>">
                                
                                <div class="product-image-container">
                                    <?php if (!empty($product['primary_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="product-image">
                                    <?php else: ?>
                                        <div class="product-placeholder">
                                            <img src="public/icons/agregar-producto.png" alt="Sin imagen" class="placeholder-icon">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Badges del producto -->
                                    <div class="product-badges">
                                        <?php if ($product['featured']): ?>
                                            <span class="badge featured">⭐ Destacado</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($product['stock'] <= 0): ?>
                                            <span class="badge out-stock">Sin Stock</span>
                                        <?php elseif ($product['stock'] <= $product['min_stock']): ?>
                                            <span class="badge low-stock">Stock Bajo</span>
                                        <?php endif; ?>
                                        
                                        <?php if (isset($product['current_discount']) && $product['current_discount'] > 0): ?>
                                            <span class="badge discount">-<?php echo $product['current_discount']; ?>%</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($product['age_restricted']): ?>
                                            <span class="badge age-restricted">+18</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Acciones rápidas -->
                                    <div class="product-quick-actions">
                                        <button class="quick-action" onclick="quickViewProduct(<?php echo $product['id']; ?>)" title="Vista rápida">
                                            <img src="public/icons/ojo.png" alt="Ver">
                                        </button>
                                        <button class="quick-action" onclick="editProduct(<?php echo $product['id']; ?>)" title="Editar">
                                            <img src="public/icons/boton-editar.png" alt="Editar">
                                        </button>
                                        <button class="quick-action danger" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" title="Eliminar">
                                            <img src="public/icons/eliminar.png" alt="Eliminar">
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="product-info">
                                    <div class="product-header">
                                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                        <span class="product-id">#<?php echo $product['id']; ?></span>
                                    </div>
                                    
                                    <div class="product-price-info">
                                        <?php if (isset($product['current_discount']) && $product['current_discount'] > 0): ?>
                                            <div class="price-with-discount">
                                                <span class="original-price">$<?php echo number_format($product['price'], 0); ?></span>
                                                <span class="discounted-price">$<?php echo number_format($product['price'] * (100 - $product['current_discount']) / 100, 0); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="current-price">$<?php echo number_format($product['price'], 0); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-stock-info">
                                        <div class="stock-display">
                                            <span class="stock-label">Stock:</span>
                                            <span class="stock-value <?php echo ($product['stock'] <= 0) ? 'out' : (($product['stock'] <= $product['min_stock']) ? 'low' : 'good'); ?>">
                                                <?php echo $product['stock']; ?> unidades
                                            </span>
                                        </div>
                                        
                                        <div class="product-type">
                                            <?php if ($product['type'] === 'custom_order'): ?>
                                                <span class="type-badge custom">🎨 Por Encargo</span>
                                            <?php else: ?>
                                                <span class="type-badge stock">🏪 Con Stock</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="product-actions">
                                        <a href="index.php?controller=product&action=editProduct&id=<?php echo $product['id']; ?>" class="btn-edit">
                                            <img src="public/icons/boton-editar.png" alt="Editar">
                                            Editar
                                        </a>
                                        
                                        <div class="dropdown">
                                            <button class="btn-more" data-bs-toggle="dropdown">
                                                <img src="public/icons/masoptions.png" alt="Más">
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <a class="dropdown-item" href="index.php?controller=product&action=createOffer&product_id=<?php echo $product['id']; ?>">
                                                        <img src="public/icons/celebracion.png" alt="Oferta">
                                                        Crear Oferta
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" target="_blank">
                                                        <img src="public/icons/ojo.png" alt="Ver">
                                                        Ver Público
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" onclick="duplicateProduct(<?php echo $product['id']; ?>)">
                                                        <img src="public/icons/copiar.png" alt="Duplicar">
                                                        Duplicar Producto
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                                        <img src="public/icons/eliminar.png" alt="Eliminar">
                                                        Eliminar Producto
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-drop-state">
                        <div class="empty-icon">
                            <img src="public/icons/logotipo-de-dropbox.png" alt="Drop vacío">
                        </div>
                        <h3>Este drop no tiene productos aún</h3>
                        <p>Comienza agregando productos a esta colección para que los clientes puedan descubrir tu trabajo.</p>
                        <a href="index.php?controller=product&action=createProduct&drop_id=<?php echo $drop['id']; ?>" class="btn-create-first-product">
                            <img src="public/icons/mas.png" alt="Crear">
                            Crear Primer Producto
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal de vista rápida de producto -->
<div class="modal fade" id="quickViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vista Rápida del Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="quickViewContent">
                <!-- Contenido cargado dinámicamente -->
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmación de eliminación -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
            </div>
            <div class="modal-body" id="deleteConfirmContent">
                <!-- Contenido dinámico -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Eliminar</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos específicos para la gestión de drops */
:root {
    --drop-primary: #8b5cf6;
    --drop-secondary: #9639e0;
    --drop-accent: #e879f9;
    --drop-light: #f3e8ff;
    --admin-success: #10b981;
    --admin-warning: #f59e0b;
    --admin-danger: #ef4444;
    --admin-info: #06b6d4;
    --admin-text: #1f2937;
    --admin-text-light: #6b7280;
    --admin-border: #d1d5db;
    --admin-light: #f9fafb;
    --admin-radius: 12px;
    --admin-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

/* Header del drop */
.drop-management-header {
    background: linear-gradient(135deg, var(--drop-light), var(--drop-accent));
    padding: 25px 30px;
    border-radius: var(--admin-radius);
    margin-bottom: 25px;
    box-shadow: var(--admin-shadow);
    border-left: 6px solid var(--drop-primary);
}

.drop-header-main {
    display: flex;
    gap: 25px;
    align-items: flex-start;
    margin-bottom: 20px;
}
/* MODAL BACKDROP FIXES */
.modal {
    z-index: 1055 !important;
}

.modal-backdrop {
    z-index: 1040 !important;
}

.modal.show {
    z-index: 1060 !important;
}

.admin-main-container,
.admin-content,
.admin-sidebar {
    overflow: visible !important;
    position: relative !important;
}

body.modal-open {
    overflow: hidden;
    padding-right: 0 !important;
}
.drop-visual {
    position: relative;
    width: 120px;
    height: 120px;
    border-radius: var(--admin-radius);
    overflow: hidden;
    box-shadow: var(--admin-shadow);
    flex-shrink: 0;
}

.drop-main-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.drop-placeholder {
    width: 100%;
    height: 100%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.drop-placeholder img {
    width: 60px;
    height: 60px;
    opacity: 0.6;
}

.drop-overlay-info {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
    padding: 10px;
    text-align: center;
}

.drop-code-large {
    color: white;
    font-weight: bold;
    font-size: 0.9rem;
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}

.drop-info-main {
    flex: 1;
}

.drop-breadcrumb {
    font-size: 0.9rem;
    color: var(--admin-text-light);
    margin-bottom: 10px;
}

.drop-breadcrumb a {
    color: var(--drop-primary);
    text-decoration: none;
    font-weight: 500;
}

.drop-breadcrumb a:hover {
    text-decoration: underline;
}

.drop-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--drop-primary);
    margin: 0 0 15px 0;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.drop-meta {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.drop-meta span {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
    color: var(--admin-text);
    background: rgba(255,255,255,0.7);
    padding: 6px 12px;
    border-radius: 20px;
}

.meta-icon {
    width: 16px;
    height: 16px;
    opacity: 0.7;
}

.drop-description {
    font-size: 1rem;
    color: var(--admin-text);
    line-height: 1.5;
    background: rgba(255,255,255,0.8);
    padding: 15px;
    border-radius: 8px;
    margin: 0;
}

/* Acciones del header */
.drop-actions-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.btn-back-catalog {
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.9);
    color: var(--drop-primary);
    padding: 10px 16px;
    border-radius: 20px;
    text-decoration: none;
    font-weight: 600;
    border: 2px solid var(--drop-primary);
    transition: all 0.2s ease;
}

.btn-back-catalog:hover {
    background: var(--drop-primary);
    color: white;
    text-decoration: none;
}

.btn-back-catalog img {
    width: 16px;
    height: 16px;
}

.header-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn-add-product {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, var(--admin-success), #059669);
    color: white;
    padding: 12px 20px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    transition: all 0.2s ease;
}

.btn-add-product:hover {
    background: linear-gradient(135deg, #059669, #047857);
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

.btn-add-product img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

.btn-more-actions {
    background: var(--drop-primary);
    color: white;
    border: none;
    padding: 12px 16px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}

.btn-more-actions:hover {
    background: var(--drop-secondary);
    transform: translateY(-1px);
}

.btn-more-actions img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Estadísticas del drop */
.drop-stats-section {
    margin-bottom: 30px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    display: flex;
    align-items: center;
    gap: 15px;
    transition: all 0.2s ease;
    border-left: 4px solid;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.stat-card.primary { border-left-color: var(--drop-primary); }
.stat-card.success { border-left-color: var(--admin-success); }
.stat-card.warning { border-left-color: var(--admin-warning); }
.stat-card.info { border-left-color: var(--admin-info); }
.stat-card.purple { border-left-color: var(--drop-primary); }
.stat-card.danger { border-left-color: var(--admin-danger); }

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-card.primary .stat-icon { background: rgba(139, 92, 246, 0.1); }
.stat-card.success .stat-icon { background: rgba(16, 185, 129, 0.1); }
.stat-card.warning .stat-icon { background: rgba(245, 158, 11, 0.1); }
.stat-card.info .stat-icon { background: rgba(6, 182, 212, 0.1); }
.stat-card.purple .stat-icon { background: rgba(139, 92, 246, 0.1); }
.stat-card.danger .stat-icon { background: rgba(239, 68, 68, 0.1); }

.stat-icon img {
    width: 24px;
    height: 24px;
}

.stat-content h3 {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0 0 5px 0;
    color: var(--admin-text);
}

.stat-content p {
    font-size: 1rem;
    font-weight: 600;
    margin: 0 0 2px 0;
    color: var(--admin-text);
}

.stat-content small {
    font-size: 0.8rem;
    color: var(--admin-text-light);
}

/* Sección de productos */
.drop-products-section {
    background: white;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    overflow: hidden;
}

.products-header {
    background: linear-gradient(135deg, var(--drop-primary), var(--drop-secondary));
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header-left h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
}

.section-icon {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.products-count {
    background: rgba(255,255,255,0.2);
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 0.9rem;
    margin-left: 10px;
}

.header-controls {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.search-and-filters {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.search-input,
.filter-select,
.sort-select {
    padding: 8px 12px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 6px;
    background: rgba(255,255,255,0.1);
    color: white;
    font-size: 0.9rem;
}

.search-input::placeholder {
    color: rgba(255,255,255,0.7);
}

.search-input:focus,
.filter-select:focus,
.sort-select:focus {
    outline: none;
    background: rgba(255,255,255,0.2);
    border-color: rgba(255,255,255,0.5);
}

.view-controls {
    display: flex;
    background: rgba(255,255,255,0.1);
    border-radius: 6px;
    padding: 2px;
}

.view-toggle {
    padding: 6px 10px;
    background: none;
    border: none;
    color: white;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.view-toggle.active,
.view-toggle:hover {
    background: rgba(255,255,255,0.2);
}

.view-toggle img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Container de productos */
.products-container {
    padding: 25px;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 25px;
}

/* Tarjetas de productos */
.product-card.drop-product {
    background: white;
    border-radius: var(--admin-radius);
    overflow: hidden;
    box-shadow: var(--admin-shadow);
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.product-card.drop-product:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    border-color: var(--drop-primary);
}

.product-image-container {
    position: relative;
    height: 220px;
    background: var(--admin-light);
    overflow: hidden;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-card.drop-product:hover .product-image {
    transform: scale(1.05);
}

.product-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
}

.placeholder-icon {
    width: 60px;
    height: 60px;
    opacity: 0.4;
}

/* Badges de productos */
.product-badges {
    position: absolute;
    top: 12px;
    left: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    color: white;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}

.badge.featured { background: var(--admin-warning); }
.badge.out-stock { background: var(--admin-danger); }
.badge.low-stock { background: #ff9800; }
.badge.discount { background: var(--admin-success); }
.badge.age-restricted { background: #dc2626; }

/* Acciones rápidas */
.product-quick-actions {
    position: absolute;
    top: 12px;
    right: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    opacity: 0;
    transition: opacity 0.2s ease;
}

.product-card.drop-product:hover .product-quick-actions {
    opacity: 1;
}

.quick-action {
    width: 36px;
    height: 36px;
    background: rgba(255,255,255,0.9);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    backdrop-filter: blur(10px);
}

.quick-action:hover {
    background: white;
    transform: scale(1.1);
}

.quick-action.danger:hover {
    background: var(--admin-danger);
}

.quick-action.danger:hover img {
    filter: brightness(0) invert(1);
}

.quick-action img {
    width: 16px;
    height: 16px;
}

/* Información del producto */
.product-info {
    padding: 20px;
}

.product-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
    gap: 10px;
}

.product-name {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--admin-text);
    margin: 0;
    flex: 1;
    line-height: 1.3;
}

.product-id {
    font-size: 0.8rem;
    color: var(--admin-text-light);
    background: var(--admin-light);
    padding: 2px 6px;
    border-radius: 8px;
    flex-shrink: 0;
}

.product-price-info {
    margin-bottom: 12px;
}

.price-with-discount {
    display: flex;
    align-items: center;
    gap: 8px;
}

.original-price {
    font-size: 0.9rem;
    color: var(--admin-text-light);
    text-decoration: line-through;
}

.discounted-price {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--admin-success);
}

.current-price {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--admin-success);
}

.product-stock-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding: 10px;
    background: var(--admin-light);
    border-radius: 8px;
}

.stock-display {
    display: flex;
    align-items: center;
    gap: 6px;
}

.stock-label {
    font-size: 0.9rem;
    color: var(--admin-text-light);
}

.stock-value {
    font-weight: 600;
    font-size: 0.9rem;
}

.stock-value.good { color: var(--admin-success); }
.stock-value.low { color: var(--admin-warning); }
.stock-value.out { color: var(--admin-danger); }

.type-badge {
    font-size: 0.8rem;
    padding: 3px 8px;
    border-radius: 10px;
    font-weight: 500;
}

.type-badge.custom {
    background: rgba(139, 92, 246, 0.1);
    color: var(--drop-primary);
}

.type-badge.stock {
    background: rgba(16, 185, 129, 0.1);
    color: var(--admin-success);
}

/* Acciones del producto */
.product-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn-edit {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 15px;
    background: var(--drop-primary);
    color: white;
    text-decoration: none;
    border-radius: 20px;
    font-weight: 500;
    font-size: 0.9rem;
    transition: all 0.2s ease;
}

.btn-edit:hover {
    background: var(--drop-secondary);
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}

.btn-edit img {
    width: 14px;
    height: 14px;
    filter: brightness(0) invert(1);
}

.btn-more {
    background: var(--admin-text-light);
    color: white;
    border: none;
    padding: 10px 12px;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-more:hover {
    background: var(--admin-text);
}

.btn-more img {
    width: 14px;
    height: 14px;
    filter: brightness(0) invert(1);
}

/* Estado vacío */
.empty-drop-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--admin-text-light);
}

.empty-icon img {
    width: 100px;
    height: 100px;
    opacity: 0.4;
    margin-bottom: 20px;
}

.empty-drop-state h3 {
    font-size: 1.5rem;
    color: var(--admin-text);
    margin-bottom: 10px;
}

.empty-drop-state p {
    font-size: 1rem;
    margin-bottom: 30px;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.5;
}

.btn-create-first-product {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, var(--drop-primary), var(--drop-secondary));
    color: white;
    padding: 15px 30px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.1rem;
    box-shadow: 0 6px 20px rgba(139, 92, 246, 0.3);
    transition: all 0.3s ease;
}

.btn-create-first-product:hover {
    background: linear-gradient(135deg, var(--drop-secondary), #7c3aed);
    color: white;
    text-decoration: none;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4);
}

.btn-create-first-product img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

/* Responsive */
@media (max-width: 1024px) {
    .drop-header-main {
        flex-direction: column;
        text-align: center;
    }
    
    .drop-visual {
        align-self: center;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .drop-actions-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .header-actions {
        width: 100%;
        justify-content: center;
    }
    
    .products-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .header-controls {
        width: 100%;
        justify-content: center;
    }
    
    .search-and-filters {
        flex-direction: column;
        width: 100%;
    }
    
    .search-input,
    .filter-select,
    .sort-select {
        width: 100%;
    }
    
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .drop-meta {
        flex-direction: column;
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .drop-management-header {
        padding: 15px 20px;
    }
    
    .drop-title {
        font-size: 1.5rem;
    }
    
    .products-container {
        padding: 15px;
    }
    
    .product-info {
        padding: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar funcionalidades
    initializeProductManagement();
    setupFiltersAndSearch();
    setupViewToggle();
    setupSorting();
});

// Variables globales
let currentView = 'grid';
let allProducts = [];
let filteredProducts = [];

// Inicializar gestión de productos
function initializeProductManagement() {
    console.log('Inicializando gestión de productos del drop...');
    
    // Obtener productos del DOM con TODOS los datos
    const productCards = document.querySelectorAll('.product-card.drop-product');
    allProducts = Array.from(productCards).map(card => {
        const productData = {
            element: card,
            id: parseInt(card.getAttribute('data-product-id')), // ⭐ CRÍTICO
            name: card.getAttribute('data-name'),
            stockStatus: card.getAttribute('data-stock-status'),
            type: card.getAttribute('data-type'),
            price: parseFloat(card.getAttribute('data-price')),
            current_price: parseFloat(card.getAttribute('data-current-price')),
            stock: parseInt(card.getAttribute('data-stock')),
            featured: card.getAttribute('data-featured') === '1',
            created_at: card.getAttribute('data-created-formatted'),
            primary_image: card.getAttribute('data-primary-image'),
            category_name: card.getAttribute('data-category-name'),
            description: card.getAttribute('data-description')
        };
        
        console.log('Producto cargado:', productData.id, productData.name);
        return productData;
    });
    
    filteredProducts = [...allProducts];
    console.log(`Productos cargados: ${allProducts.length}`);
    console.log('IDs disponibles:', allProducts.map(p => p.id));
}
// Configurar filtros y búsqueda
function setupFiltersAndSearch() {
    const searchInput = document.getElementById('searchDropProducts');
    const stockFilter = document.getElementById('filterStockStatus');
    const typeFilter = document.getElementById('filterProductType');
    
    // Búsqueda con debounce
    let searchTimeout;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });
    }
    
    // Filtros
    if (stockFilter) {
        stockFilter.addEventListener('change', applyFilters);
    }
    
    if (typeFilter) {
        typeFilter.addEventListener('change', applyFilters);
    }
}

// Configurar toggle de vista
function setupViewToggle() {
    const toggleBtns = document.querySelectorAll('.view-toggle');
    
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const view = this.getAttribute('data-view');
            
            // Actualizar botones activos
            toggleBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Cambiar vista
            currentView = view;
            updateView();
        });
    });
}

// Configurar ordenamiento
function setupSorting() {
    const sortSelect = document.getElementById('sortProducts');
    
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            sortProducts(this.value);
            updateView();
        });
    }
}

// Aplicar filtros
function applyFilters() {
    const searchTerm = document.getElementById('searchDropProducts')?.value.toLowerCase() || '';
    const stockFilter = document.getElementById('filterStockStatus')?.value || '';
    const typeFilter = document.getElementById('filterProductType')?.value || '';
    
    filteredProducts = allProducts.filter(product => {
        // Filtro de búsqueda
        const matchesSearch = !searchTerm || product.name.includes(searchTerm);
        
        // Filtro de stock
        const matchesStock = !stockFilter || product.stockStatus === stockFilter;
        
        // Filtro de tipo
        const matchesType = !typeFilter || product.type === typeFilter;
        
        return matchesSearch && matchesStock && matchesType;
    });
    
    updateView();
    updateProductCount();
}

// Ordenar productos
function sortProducts(sortBy) {
    filteredProducts.sort((a, b) => {
        switch (sortBy) {
            case 'newest':
                return b.created - a.created;
            case 'oldest':
                return a.created - b.created;
            case 'name_asc':
                return a.name.localeCompare(b.name);
            case 'name_desc':
                return b.name.localeCompare(a.name);
            case 'price_asc':
                return a.price - b.price;
            case 'price_desc':
                return b.price - a.price;
            case 'stock_asc':
                // Implementar ordenamiento por stock si es necesario
                return 0;
            case 'stock_desc':
                // Implementar ordenamiento por stock si es necesario
                return 0;
            default:
                return 0;
        }
    });
}

// Actualizar vista
function updateView() {
    const container = document.getElementById('dropProductsContainer');
    const grid = document.getElementById('productsGrid');
    
    if (!container || !grid) return;
    
    // Ocultar todos los productos
    allProducts.forEach(product => {
        product.element.style.display = 'none';
    });
    
    // Mostrar productos filtrados
    if (filteredProducts.length > 0) {
        // Cambiar clase del grid según la vista
        if (currentView === 'list') {
            grid.className = 'products-list';
        } else {
            grid.className = 'products-grid';
        }
        
        filteredProducts.forEach(product => {
            product.element.style.display = 'block';
        });
    } else {
        // Mostrar estado vacío
        container.innerHTML = `
            <div class="no-results-state">
                <img src="public/icons/advertencia.png" alt="Sin resultados" style="width: 60px; height: 60px; opacity: 0.4; margin-bottom: 15px;">
                <h3>No se encontraron productos</h3>
                <p>No hay productos que coincidan con los filtros seleccionados.</p>
                <button class="btn btn-outline-primary" onclick="clearAllFilters()">Limpiar Filtros</button>
            </div>
        `;
    }
}

// Actualizar contador de productos
function updateProductCount() {
    const countElement = document.querySelector('.products-count');
    if (countElement) {
        countElement.textContent = filteredProducts.length;
    }
}

// Limpiar todos los filtros
function clearAllFilters() {
    document.getElementById('searchDropProducts').value = '';
    document.getElementById('filterStockStatus').value = '';
    document.getElementById('filterProductType').value = '';
    document.getElementById('sortProducts').value = 'newest';
    
    applyFilters();
}

// Vista rápida de producto
function quickViewProduct(productId) {
    console.log('quickViewProduct llamado con ID:', productId);
    
    const modal = new bootstrap.Modal(document.getElementById('quickViewModal'));
    const content = document.getElementById('quickViewContent');
    
    // Loading mejorado
    content.innerHTML = `
        <div class="text-center p-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="mt-2">Cargando producto...</p>
        </div>
    `;
    
    modal.show();
    
    // Debug
    console.log('Buscando producto con ID:', productId);
    console.log('Productos disponibles:', allProducts.length);
    
    // Buscar producto (asegurar comparación numérica)
    const product = allProducts.find(p => parseInt(p.id) === parseInt(productId));
    
    if (product) {
        console.log('✅ Producto encontrado:', product);
        setTimeout(() => {
            content.innerHTML = renderQuickViewContent(product);
        }, 300);
    } else {
        console.error('❌ Producto no encontrado. ID buscado:', productId);
        console.error('IDs disponibles:', allProducts.map(p => p.id));
        
        content.innerHTML = `
            <div class="alert alert-danger">
                <h5>Error: Producto no encontrado</h5>
                <p>ID buscado: <strong>${productId}</strong></p>
                <small>IDs disponibles: ${allProducts.map(p => p.id).join(', ')}</small>
            </div>
        `;
    }
}

function renderQuickViewContent(product) {
    const formattedPrice = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(parseFloat(product.current_price || product.price));
    
    const stockStatus = product.stock <= 0 ? 'Agotado' : 
                       product.stock <= 5 ? 'Stock Bajo' : 'Disponible';
    const stockClass = product.stock <= 0 ? 'text-danger' : 
                      product.stock <= 5 ? 'text-warning' : 'text-success';
    
    return `
        <div class="row">
            <div class="col-md-6">
                <div class="product-image-large">
                    ${product.primary_image ? 
                        `<img src="${product.primary_image}" alt="${product.name}" class="img-fluid rounded">` :
                        `<div class="placeholder-large d-flex align-items-center justify-content-center rounded bg-light" style="height: 300px;">
                            <div class="text-center text-muted">
                                <img src="public/icons/agregar-producto.png" alt="Sin imagen" style="width: 60px; height: 60px; opacity: 0.5;">
                                <p>Sin imagen disponible</p>
                            </div>
                         </div>`
                    }
                </div>
            </div>
            <div class="col-md-6">
                <div class="product-details">
                    <span class="badge bg-primary mb-2">${product.category_name}</span>
                    ${product.featured ? '<span class="badge bg-warning text-dark ms-2">⭐ Destacado</span>' : ''}
                    
                    <h3 class="mb-3">${product.name}</h3>
                    
                    <div class="price-large mb-3">
                        <span class="h2 text-success fw-bold">${formattedPrice}</span>
                    </div>
                    
                    <div class="stock-info mb-3 p-3 bg-light rounded">
                        <strong>Stock disponible:</strong> 
                        <span class="${stockClass} fw-bold">${product.stock} unidades (${stockStatus})</span>
                    </div>
                    
                    
                    
                    <div class="product-meta mb-4">
                        <small class="text-muted">
                            <div><strong>ID:</strong> #${product.id}</div>
                            <div><strong>Creado:</strong> ${new Date(product.created_at).toLocaleDateString('es-CO')}</div>
                            <div><strong>Tipo:</strong> ${product.type === 'custom_order' ? 'Por Encargo' : 'Con Stock'}</div>
                        </small>
                    </div>
                    
                    <div class="quick-actions d-flex gap-2">
                        <a href="index.php?controller=product&action=editProduct&id=${product.id}" class="btn btn-primary">
                            <img src="public/icons/boton-editar.png" alt="Editar" style="width: 16px; height: 16px; filter: brightness(0) invert(1); margin-right: 8px;">
                            Editar Producto
                        </a>
                        <a href="index.php?controller=product&action=viewProduct&id=${product.id}" class="btn btn-outline-primary" target="_blank">
                            <img src="public/icons/ojo.png" alt="Ver" style="width: 16px; height: 16px; margin-right: 8px;">
                            Ver Público
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Editar producto
function editProduct(productId) {
    window.location.href = `index.php?controller=product&action=editProduct&id=${productId}`;
}

// Eliminar producto
function deleteProduct(productId, productName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar el producto "${productName}"? Esta acción no se puede deshacer.`,
            function() {
                // Realizar eliminación
                fetch('index.php?controller=product&action=deleteProduct', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        systemMessages.showSuccess(data.message);
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        systemMessages.showWarning(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    systemMessages.showWarning('Error al eliminar el producto');
                });
            }
        );
    } else {
        if (confirm(`¿Estás seguro de que quieres eliminar el producto "${productName}"?`)) {
            window.location.href = `index.php?controller=product&action=deleteProduct&id=${productId}`;
        }
    }
}

// Duplicar producto
function duplicateProduct(productId) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess('Función de duplicado en desarrollo...', false);
    } else {
        alert('Función de duplicado en desarrollo...');
    }
}

// Eliminar drop completo
function deleteDrop(dropId, dropName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar el drop "${dropName}"? Esta acción eliminará todos los productos asociados y no se puede deshacer.`,
            function() {
                fetch('index.php?controller=product&action=deleteDrop', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `drop_id=${dropId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        systemMessages.showSuccess(data.message);
                        setTimeout(() => {
                            window.location.href = 'index.php?controller=product&action=manageCatalog';
                        }, 2000);
                    } else {
                        systemMessages.showWarning(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    systemMessages.showWarning('Error al eliminar el drop');
                });
            }
        );
    } else {
        if (confirm(`¿Estás seguro de que quieres eliminar el drop "${dropName}"?`)) {
            window.location.href = `index.php?controller=product&action=deleteDrop&id=${dropId}`;
        }
    }
}
// Función de debug
function debugQuickView() {
    console.group('🔍 DEBUG QUICKVIEW');
    console.log('1. Productos cargados:', allProducts ? allProducts.length : 'undefined');
    console.log('2. Tarjetas DOM:', document.querySelectorAll('.product-card.drop-product').length);
    
    if (allProducts && allProducts.length > 0) {
        console.log('3. Primer producto:', allProducts[0]);
        console.log('4. IDs disponibles:', allProducts.map(p => p.id));
    }
    
    const modal = document.getElementById('quickViewModal');
    console.log('5. Modal existe:', !!modal);
    console.groupEnd();
}

// Función de test
function testQuickView() {
    if (allProducts && allProducts.length > 0) {
        const firstProductId = allProducts[0].id;
        console.log('🧪 Probando con ID:', firstProductId);
        quickViewProduct(firstProductId);
    } else {
        console.error('❌ No hay productos para probar');
    }
}

// Auto-debug después de cargar
setTimeout(debugQuickView, 1000);

// Hacer funciones disponibles globalmente
window.debugQuickView = debugQuickView;
window.testQuickView = testQuickView;
// Exportar productos del drop
function exportDropProducts(dropId) {
    window.location.href = `index.php?controller=product&action=exportCatalog&drop_id=${dropId}`;
}
</script>