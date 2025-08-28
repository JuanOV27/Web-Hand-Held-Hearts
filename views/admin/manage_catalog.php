<div class="admin-main-container">
    <!-- Sidebar izquierdo con estilo exacto -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=admin&action=manageCatalog" class="active">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header del contenido -->
        <div class="admin-content-header">
            <div class="admin-icon">📦</div>
            <h1 class="admin-title">Gestión de Catálogo</h1>
            <div class="admin-search">
                <input type="text" placeholder="Buscar en catálogo..." id="globalSearch">
                <button type="button">
                    <img src="public/icons/search-icon.png" alt="Buscar" style="width: 16px; height: 16px;">
                </button>
            </div>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/logotipo-de-dropbox.png" alt="Drops" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3><?php echo count($drops ?? []); ?></h3>
                    <p>Drops Activos</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/agregar-producto.png" alt="Productos" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_products'] ?? 0; ?></h3>
                    <p>Productos Totales</p>
                </div>
            </div>

            <a href="index.php?controller=Admin&action=lowStockProducts" class="stat-card clickable">
    <div class="stat-icon">
        <img src="public/icons/advertencia.png" alt="Stock Bajo" style="width: 24px; height: 24px;">
    </div>
    <div class="stat-info">
        <h3><?php echo $stats['low_stock'] ?? 0; ?></h3>
        <p>Stock Bajo</p>
        <small>Click para gestionar</small>
    </div>
</a>
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/celebracion.png" alt="Destacados" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['featured'] ?? 0; ?></h3>
                    <p>Productos Destacados</p>
                </div>
            </div>
        </div>

        <!-- Menú de acciones principales -->
        <div class="catalog-menu">
            <h2>Opciones de Catálogo</h2>
            
            <div class="menu-grid">
                <!-- Crear nuevo drop -->
                <a href="index.php?controller=product&action=createDrop" class="menu-card create-drop">
                    <div class="card-icon">
                        <img src="public/icons/mas.png" alt="Crear Drop" style="width: 20px; height: 20px;">
                    </div>
                    <div class="card-content">
                        <h3>Crear Nuevo Drop</h3>
                        <p>Crea una nueva colección temática de productos</p>
                    </div>
                    <div class="card-arrow">→</div>
                </a>

                <!-- Crear producto independiente -->
                <a href="index.php?controller=product&action=createProduct" class="menu-card create-product">
                    <div class="card-icon">
                        <img src="public/icons/agregar-producto.png" alt="Producto Independiente" style="width: 20px; height: 20px;">
                    </div>
                    <div class="card-content">
                        <h3>Producto Independiente</h3>
                        <p>Crear producto que no pertenece a ningún drop</p>
                    </div>
                    <div class="card-arrow">→</div>
                </a>

                <!-- Gestionar ofertas -->
                <a href="index.php?controller=product&action=manageOffers" class="menu-card manage-offers">
                    <div class="card-icon">
                        <img src="public/icons/celebracion.png" alt="Ofertas" style="width: 20px; height: 20px;">
                    </div>
                    <div class="card-content">
                        <h3>Gestionar Ofertas</h3>
                        <p>Crear y administrar descuentos especiales</p>
                    </div>
                    <div class="card-arrow">→</div>
                </a>

                <!-- Ver catálogo público -->
                <a href="index.php?controller=product&action=catalog" class="menu-card view-catalog" target="_blank">
                    <div class="card-icon">
                        <img src="public/icons/ojo.png" alt="Ver Catálogo" style="width: 20px; height: 20px;">
                    </div>
                    <div class="card-content">
                        <h3>Ver Catálogo Público</h3>
                        <p>Ver cómo se ve el catálogo para los clientes</p>
                    </div>
                    <div class="card-arrow">↗</div>
                </a>
            </div>
        </div>

        <!-- Productos independientes mejorados -->
        <div class="independent-products-section enhanced">
            <div class="section-header">
                <h2>
                    <img src="public/icons/agregar-producto.png" alt="Productos" class="section-icon">
                    Productos Independientes
                    <span class="product-count" id="independentCount">0</span>
                </h2>
                <div class="section-controls">
                    <div class="view-toggle">
                        <button class="toggle-btn active" data-view="grid" title="Vista en cuadrícula">
                            <img src="public/icons/catalogo.png" alt="Cuadrícula" style="width: 14px; height: 14px;">
                        </button>
                        <button class="toggle-btn" data-view="list" title="Vista en lista">
                            <img src="public/icons/lista.png" alt="Lista" style="width: 14px; height: 14px;">
                        </button>
                    </div>
                    <select id="sortProducts" class="sort-select">
                        <option value="newest">Más recientes</option>
                        <option value="oldest">Más antiguos</option>
                        <option value="name_asc">Nombre A-Z</option>
                        <option value="name_desc">Nombre Z-A</option>
                        <option value="price_asc">Precio menor</option>
                        <option value="price_desc">Precio mayor</option>
                    </select>
                    <a href="index.php?controller=product&action=createProduct" class="btn-add-independent">
                        <img src="public/icons/mas.png" alt="Agregar" style="width: 14px; height: 14px;">
                        Nuevo Producto
                    </a>
                </div>
            </div>

            <!-- Filtros de productos independientes -->
            <div class="filters-bar">
                <input type="text" placeholder="Buscar productos..." id="searchIndependentProducts" class="search-input">
                <select id="filterCategory" class="filter-select">
                    <option value="">Todas las categorías</option>
                    <option value="1">Anime</option>
                    <option value="2">Videojuegos</option>
                    <option value="3">Cómics</option>
                    <option value="4">Películas</option>
                </select>
                <select id="filterStock" class="filter-select">
                    <option value="">Todo el stock</option>
                    <option value="available">Disponible</option>
                    <option value="low">Stock bajo</option>
                    <option value="out">Agotado</option>
                </select>
                <button class="btn-clear-filters" onclick="clearFilters()">
                    <img src="public/icons/cancelar.png" alt="Limpiar" style="width: 12px; height: 12px;">
                    Limpiar
                </button>
            </div>

            <!-- Lista de productos independientes -->
            <div class="products-container" id="independentProductsContainer">
                <div class="loading-state">
                    <div class="spinner"></div>
                    <p>Cargando productos independientes...</p>
                </div>
            </div>

            <!-- Paginación -->
            <div class="pagination-container" id="paginationContainer" style="display: none;">
                <div class="pagination-info">
                    <span id="paginationInfo">Mostrando 0 de 0 productos</span>
                </div>
                <div class="pagination-controls" id="paginationControls">
                    <!-- Se genera dinámicamente -->
                </div>
            </div>
        </div>

        <!-- Lista de drops existentes -->
        <div class="drops-section">
            <div class="section-header">
                <h2>
                    <img src="public/icons/logotipo-de-dropbox.png" alt="Drops" class="section-icon">
                    Mis Drops
                </h2>
                <div class="section-actions">
                    <input type="text" placeholder="Buscar drops..." id="searchDrops" class="search-input">
                    <select id="filterDropCategory" class="filter-select">
                        <option value="">Todas las categorías</option>
                        <option value="1">Anime</option>
                        <option value="2">Videojuegos</option>
                        <option value="3">Cómics</option>
                        <option value="4">Películas</option>
                    </select>
                </div>
            </div>

            <?php if (!empty($drops)): ?>
                <div class="drops-grid" id="dropsContainer">
                    <?php foreach ($drops as $drop): ?>
                        <div class="drop-card" data-category="<?php echo $drop['category_id']; ?>">
                            <div class="drop-image">
                                <?php if ($drop['image']): ?>
                                    <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($drop['drop_name']); ?>"
                                         style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <div class="placeholder-image">
                                        <img src="public/icons/logotipo-de-dropbox.png" alt="Drop" 
                                             style="width: 48px; height: 48px; opacity: 0.5;">
                                    </div>
                                <?php endif; ?>
                                <div class="drop-overlay">
                                    <span class="drop-code"><?php echo htmlspecialchars($drop['drop_code']); ?></span>
                                </div>
                            </div>
                            
                            <div class="drop-info">
                                <div class="drop-header">
                                    <h3><?php echo htmlspecialchars($drop['drop_name']); ?></h3>
                                    <span class="category-badge"><?php echo htmlspecialchars($drop['category_name']); ?></span>
                                </div>
                                
                                <div class="drop-stats">
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $drop['product_count']; ?></span>
                                        <span class="stat-label">Productos</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $drop['design_count']; ?></span>
                                        <span class="stat-label">Diseños</span>
                                    </div>
                                </div>

                                <?php if ($drop['description']): ?>
                                    <p class="drop-description"><?php echo htmlspecialchars(substr($drop['description'], 0, 100)) . '...'; ?></p>
                                <?php endif; ?>

                                <div class="drop-actions">
                                    <a href="index.php?controller=product&action=manageDrop&id=<?php echo $drop['id']; ?>" class="btn-manage">
                                        <img src="public/icons/llave-inglesa.png" alt="Gestionar" style="width: 14px; height: 14px;">
                                        Gestionar
                                    </a>
                                    
                                    <a href="index.php?controller=product&action=createProduct&drop_id=<?php echo $drop['id']; ?>" class="btn-add-product">
                                        <img src="public/icons/mas.png" alt="Agregar" style="width: 14px; height: 14px;">
                                        Agregar Producto
                                    </a>
                                    
                                    <div class="dropdown">
                                        <button class="btn-more" data-bs-toggle="dropdown">
                                            <img src="public/icons/masoptions.png" alt="Más" style="width: 14px; height: 14px;">
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="index.php?controller=product&action=createOffer&drop_id=<?php echo $drop['id']; ?>">
                                                    <img src="public/icons/celebracion.png" alt="Oferta" style="width: 14px; height: 14px;">
                                                    Crear Oferta
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="index.php?controller=product&action=viewDrop&id=<?php echo $drop['id']; ?>" target="_blank">
                                                    <img src="public/icons/ojo.png" alt="Ver" style="width: 14px; height: 14px;">
                                                    Ver Público
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="#" onclick="deleteDrop(<?php echo $drop['id']; ?>, '<?php echo htmlspecialchars($drop['drop_name']); ?>')">
                                                    <img src="public/icons/eliminar.png" alt="Eliminar" style="width: 14px; height: 14px;">
                                                    Eliminar Drop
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
                <div class="empty-state">
                    <img src="public/icons/logotipo-de-dropbox.png" alt="Sin drops" style="width: 80px; height: 80px; opacity: 0.4;">
                    <h3>No tienes drops creados</h3>
                    <p>Crea tu primer drop para comenzar a organizar tus productos por colecciones temáticas.</p>
                    <a href="index.php?controller=product&action=createDrop" class="btn-create-first">
                        <img src="public/icons/mas.png" alt="Crear" style="width: 16px; height: 16px;">
                        Crear Mi Primer Drop
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal de estadísticas -->
<div class="modal fade" id="statsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Estadísticas del Catálogo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="statsContent">
                <div class="loading-spinner">Cargando estadísticas...</div>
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

<style>

/* Estilos mejorados para el componente clickeable */
.stat-card.clickable {
    text-decoration: none !important;
    color: inherit !important;
    transition: all 0.3s ease;
    cursor: pointer;
    display: block;
    position: relative;
}

.stat-card.clickable:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
}

.stat-card.clickable:active {
    transform: translateY(-1px);
}

.stat-card.clickable:hover .stat-info h3 {
    color: #9b4dca !important;
}

.stat-card.clickable .stat-info small {
    color: #666;
    font-size: 0.75rem;
    margin-top: 0.25rem;
    display: block;
    opacity: 0.8;
    font-weight: normal;
}

.stat-card.clickable:hover .stat-info small {
    opacity: 1;
    color: #9b4dca;
    font-weight: 600;
}

/* Asegurar que no hay interferencias */
.stat-card.clickable * {
    pointer-events: none;
}

.stat-card.clickable {
    pointer-events: all;
}

/* Aplicar estilos del style-admin-exact.css */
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

/* Estilos para hacer el componente clickeable */
.stat-card.clickable {
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    cursor: pointer;
    display: block;
}

.stat-card.clickable:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
}

.stat-card.clickable:hover .stat-info h3 {
    color: #9b4dca;
}

.stat-card.clickable .stat-info small {
    color: #666;
    font-size: 0.75rem;
    margin-top: 0.25rem;
    display: block;
    opacity: 0.7;
    font-weight: normal;
}

.stat-card.clickable:hover .stat-info small {
    opacity: 1;
    color: #9b4dca;
}

body.modal-open {
    overflow: hidden;
    padding-right: 0 !important;
}
/* Estadísticas del catálogo */
.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: var(--admin-cyan);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-info h3 {
    font-size: 24px;
    font-weight: 600;
    margin: 0;
    color: #333;
}

.stat-info p {
    font-size: 14px;
    color: var(--admin-gray);
    margin: 5px 0 0 0;
}

/* Menú de catálogo */
.catalog-menu {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.catalog-menu h2 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 20px;
    color: #333;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.menu-card {
    display: flex;
    align-items: center;
    gap: 15px;
    background: white;
    padding: 15px;
    border-radius: 10px;
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
    border: 2px solid transparent;
}

.menu-card:hover {
    border-color: var(--admin-cyan);
    text-decoration: none;
    color: inherit;
    transform: translateY(-2px);
}

.card-icon {
    width: 40px;
    height: 40px;
    background: var(--admin-yellow);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-content h3 {
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 5px 0;
    color: #333;
}

.card-content p {
    font-size: 14px;
    color: var(--admin-gray);
    margin: 0;
}

.card-arrow {
    margin-left: auto;
    color: var(--admin-cyan);
    font-size: 18px;
    font-weight: bold;
}

/* Sección de productos independientes */
.independent-products-section.enhanced {
    background: white;
    border-radius: 15px;
    margin-bottom: 30px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.section-header {
    background: var(--admin-cyan);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.section-header h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.section-icon {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.product-count {
    background: rgba(255,255,255,0.2);
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 14px;
    margin-left: 10px;
}

.section-controls {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.view-toggle {
    display: flex;
    background: rgba(255,255,255,0.1);
    border-radius: 6px;
    padding: 2px;
}

.toggle-btn {
    padding: 6px 10px;
    background: none;
    border: none;
    color: white;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.toggle-btn.active,
.toggle-btn:hover {
    background: rgba(255,255,255,0.2);
}

.sort-select {
    padding: 6px 10px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 6px;
    background: rgba(255,255,255,0.1);
    color: white;
    font-size: 14px;
}

.btn-add-independent {
    background: var(--admin-yellow);
    color: #333;
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 15px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
}

.btn-add-independent:hover {
    background: #e6c500;
    color: #333;
    text-decoration: none;
}

/* Filtros */
.filters-bar {
    background: #f8f9fa;
    padding: 15px 20px;
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
    border-bottom: 1px solid #e9ecef;
}

.search-input,
.filter-select {
    padding: 8px 12px;
    border: 1px solid var(--admin-light-gray);
    border-radius: 6px;
    font-size: 14px;
    background: white;
}

.search-input {
    flex: 1;
    min-width: 200px;
}

.btn-clear-filters {
    background: var(--admin-red);
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
}

.btn-clear-filters:hover {
    background: #cc0000;
}

/* Container de productos */
.products-container {
    padding: 20px;
    min-height: 300px;
}

/* Vista en cuadrícula */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.product-card-enhanced {
    background: #f8f9fa;
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.2s ease;
    border: 2px solid transparent;
}

.product-card-enhanced:hover {
    border-color: var(--admin-cyan);
    transform: translateY(-3px);
}

.product-image-container {
    position: relative;
    height: 180px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-image-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    color: var(--admin-gray);
}

.product-badges {
    position: absolute;
    top: 10px;
    left: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.badge {
    padding: 3px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    color: white;
}

.badge-featured {
    background: var(--admin-yellow);
    color: #333;
}

.badge-low-stock {
    background: #ff9800;
}

.badge-out-stock {
    background: var(--admin-red);
}

.product-actions-overlay {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    opacity: 0;
    transition: opacity 0.2s ease;
}

.product-card-enhanced:hover .product-actions-overlay {
    opacity: 1;
}

.action-btn {
    width: 32px;
    height: 32px;
    background: rgba(255,255,255,0.9);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.action-btn:hover {
    background: white;
    transform: scale(1.1);
}

.product-info-enhanced {
    padding: 15px;
}

.product-category {
    font-size: 12px;
    color: var(--admin-cyan);
    font-weight: 600;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.product-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
    line-height: 1.3;
}

.product-price-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.product-price {
    font-size: 18px;
    font-weight: 700;
    color: #28a745;
}

.product-stock {
    font-size: 14px;
    color: var(--admin-gray);
}

.product-actions-bottom {
    display: flex;
    gap: 8px;
}

.btn-quick-view,
.btn-edit-product {
    flex: 1;
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
}

.btn-quick-view {
    background: var(--admin-cyan);
    color: white;
}

.btn-edit-product {
    background: var(--admin-gray);
    color: white;
}

.btn-quick-view:hover,
.btn-edit-product:hover {
    opacity: 0.8;
    color: white;
    text-decoration: none;
}

/* Vista en lista */
.products-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.product-row {
    display: flex;
    align-items: center;
    gap: 15px;
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
    border: 2px solid transparent;
    transition: all 0.2s ease;
}

.product-row:hover {
    border-color: var(--admin-cyan);
}

.product-row-image {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    overflow: hidden;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.product-row-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-row-info {
    flex: 1;
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 20px;
    align-items: center;
}

.product-name-col h4 {
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 5px 0;
    color: #333;
}

.category-small {
    font-size: 12px;
    color: var(--admin-cyan);
    font-weight: 500;
}

.product-price-col {
    font-size: 16px;
    font-weight: 700;
    color: #28a745;
}

.product-stock-col {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #333;
}

.stock-indicator {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.stock-indicator.available {
    background: #28a745;
}

.stock-indicator.low {
    background: #ff9800;
}

.stock-indicator.out {
    background: var(--admin-red);
}

.product-date-col {
    font-size: 14px;
    color: var(--admin-gray);
}

.product-actions-col {
    display: flex;
    gap: 5px;
}

.action-btn-small {
    width: 30px;
    height: 30px;
    border: 1px solid var(--admin-light-gray);
    border-radius: 6px;
    background: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.action-btn-small:hover {
    border-color: var(--admin-cyan);
    background: #f8f9fa;
}

/* Estado vacío */
.empty-state-enhanced {
    text-align: center;
    padding: 40px 20px;
    color: var(--admin-gray);
}

.empty-state-enhanced h3 {
    font-size: 20px;
    color: #333;
    margin: 20px 0 10px 0;
}

.empty-state-enhanced p {
    font-size: 16px;
    margin-bottom: 30px;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
}

.btn-create-first-product {
    background: var(--admin-purple);
    color: white;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-create-first-product:hover {
    background: #9639e0;
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}

/* Paginación */
.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    border-top: 1px solid #e9ecef;
    background: #f8f9fa;
}

.pagination-info {
    font-size: 14px;
    color: var(--admin-gray);
}

.pagination-controls {
    display: flex;
    gap: 5px;
}

.page-btn {
    padding: 6px 12px;
    border: 1px solid var(--admin-light-gray);
    background: white;
    color: #333;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s ease;
}

.page-btn:hover:not(.disabled) {
    border-color: var(--admin-cyan);
    background: #f8f9fa;
}

.page-btn.active {
    background: var(--admin-cyan);
    color: white;
    border-color: var(--admin-cyan);
}

.page-btn.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Drops section */
.drops-section {
    background: white;
    border-radius: 15px;
    margin-bottom: 30px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.drops-section .section-header {
    background: var(--admin-purple);
}

.drops-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    padding: 20px;
}

.drop-card {
    background: #f8f9fa;
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.2s ease;
    border: 2px solid transparent;
}

.drop-card:hover {
    border-color: var(--admin-purple);
    transform: translateY(-3px);
}

.drop-image {
    position: relative;
    height: 150px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.placeholder-image {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}

.drop-overlay {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 4px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
}

.drop-info {
    padding: 15px;
}

.drop-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
    gap: 10px;
}

.drop-header h3 {
    font-size: 16px;
    font-weight: 600;
    margin: 0;
    color: #333;
    flex: 1;
}

.category-badge {
    background: var(--admin-cyan);
    color: white;
    padding: 3px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
}

.drop-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 10px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 20px;
    font-weight: bold;
    color: var(--admin-purple);
}

.stat-label {
    font-size: 12px;
    color: var(--admin-gray);
}

.drop-description {
    font-size: 14px;
    color: var(--admin-gray);
    margin-bottom: 15px;
    line-height: 1.4;
}

.drop-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.btn-manage,
.btn-add-product {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
}

.btn-manage {
    background: var(--admin-cyan);
    color: white;
}

.btn-add-product {
    background: var(--admin-yellow);
    color: #333;
}

.btn-manage:hover,
.btn-add-product:hover {
    opacity: 0.8;
    text-decoration: none;
}

.btn-manage:hover {
    color: white;
}

.btn-add-product:hover {
    color: #333;
}

.btn-more {
    background: var(--admin-gray);
    color: white;
    border: none;
    padding: 6px 8px;
    border-radius: 15px;
    cursor: pointer;
}

.btn-more:hover {
    opacity: 0.8;
}

/* Estado vacío para drops */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--admin-gray);
}

.empty-state h3 {
    font-size: 20px;
    color: #333;
    margin: 20px 0 10px 0;
}

.empty-state p {
    font-size: 16px;
    margin-bottom: 30px;
}

.btn-create-first {
    background: var(--admin-purple);
    color: white;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-create-first:hover {
    background: #9639e0;
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}

/* Loading y spinner */
.loading-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    color: var(--admin-gray);
}

.spinner {
    width: 32px;
    height: 32px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid var(--admin-cyan);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-bottom: 15px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 1024px) {
    .admin-main-container {
        flex-direction: column;
        gap: 15px;
    }
    
    .admin-sidebar {
        width: 100%;
    }
    
    .section-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .section-controls {
        justify-content: center;
    }
    
    .filters-bar {
        flex-direction: column;
        gap: 10px;
    }
    
    .search-input {
        min-width: auto;
        width: 100%;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
    
    .drops-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    }
    
    .product-row-info {
        grid-template-columns: 1fr;
        gap: 10px;
        text-align: left;
    }
}

@media (max-width: 768px) {
    .admin-main-container {
        padding: 10px;
    }
    
    .admin-content {
        padding: 15px;
    }
    
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .drops-grid {
        grid-template-columns: 1fr;
    }
    
    .menu-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .pagination-container {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .stats-container {
        grid-template-columns: 1fr;
    }
    
    .drop-actions {
        justify-content: center;
    }
    
    .section-controls {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar la gestión de productos independientes
    initializeIndependentProducts();
    
    // Configurar controles de vista
    setupViewToggle();
    
    // Configurar filtros y búsqueda
    setupFiltersAndSearch();
    
    // Configurar ordenamiento
    setupSorting();
    
    // Cargar productos independientes REALES
    loadIndependentProducts();
    
    // Configurar drops
    setupDropsSearch();
});

// Variables globales
let currentView = 'grid';
let currentPage = 1;
let productsPerPage = 12;
let totalProducts = 0;
let allProducts = [];
let filteredProducts = [];
let currentSort = 'newest';

// Inicializar productos independientes
function initializeIndependentProducts() {
    console.log('Inicializando gestión de productos independientes...');
}

// Configurar toggle de vista
function setupViewToggle() {
    const toggleBtns = document.querySelectorAll('.toggle-btn');
    
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const view = this.getAttribute('data-view');
            
            // Actualizar botones activos
            toggleBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Cambiar vista
            currentView = view;
            renderProducts();
        });
    });
}

// Configurar filtros y búsqueda
function setupFiltersAndSearch() {
    const searchInput = document.getElementById('searchIndependentProducts');
    const categoryFilter = document.getElementById('filterCategory');
    const stockFilter = document.getElementById('filterStock');
    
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
    if (categoryFilter) {
        categoryFilter.addEventListener('change', applyFilters);
    }
    
    if (stockFilter) {
        stockFilter.addEventListener('change', applyFilters);
    }
}

// Configurar ordenamiento
function setupSorting() {
    const sortSelect = document.getElementById('sortProducts');
    
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentSort = this.value;
            applyFilters();
        });
    }
}

// Cargar productos independientes REALES del servidor
function loadIndependentProducts() {
    const container = document.getElementById('independentProductsContainer');
    
    // Mostrar loading
    container.innerHTML = `
        <div class="loading-state">
            <div class="spinner"></div>
            <p>Cargando productos independientes...</p>
        </div>
    `;
    
    // Realizar llamada AJAX real para obtener productos del servidor
    fetch('index.php?controller=product&action=getIndependentProducts')
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                allProducts = data.products || [];
                applyFilters();
            } else {
                showError(data.message || 'Error al cargar productos');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Si falla la llamada AJAX, mostrar mensaje de error
            showError('Error de conexión al cargar productos. Verifique que el controlador de productos esté configurado correctamente.');
        });
}

// Aplicar filtros
function applyFilters() {
    const searchTerm = document.getElementById('searchIndependentProducts')?.value.toLowerCase() || '';
    const categoryFilter = document.getElementById('filterCategory')?.value || '';
    const stockFilter = document.getElementById('filterStock')?.value || '';
    
    filteredProducts = allProducts.filter(product => {
        // Filtro de búsqueda
        const matchesSearch = !searchTerm || 
            product.name.toLowerCase().includes(searchTerm) ||
            (product.description && product.description.toLowerCase().includes(searchTerm));
        
        // Filtro de categoría
        const matchesCategory = !categoryFilter || 
            product.category_id.toString() === categoryFilter;
        
        // Filtro de stock
        let matchesStock = true;
        if (stockFilter === 'available') {
            matchesStock = product.stock_quantity > 5;
        } else if (stockFilter === 'low') {
            matchesStock = product.stock_quantity > 0 && product.stock_quantity <= 5;
        } else if (stockFilter === 'out') {
            matchesStock = product.stock_quantity === 0;
        }
        
        return matchesSearch && matchesCategory && matchesStock;
    });
    
    // Aplicar ordenamiento
    sortProducts();
    
    // Resetear paginación
    currentPage = 1;
    
    // Renderizar productos
    renderProducts();
    
    // Actualizar contador
    updateProductCount();
}

// Ordenar productos
function sortProducts() {
    filteredProducts.sort((a, b) => {
        switch (currentSort) {
            case 'newest':
                return new Date(b.created_at) - new Date(a.created_at);
            case 'oldest':
                return new Date(a.created_at) - new Date(b.created_at);
            case 'name_asc':
                return a.name.localeCompare(b.name);
            case 'name_desc':
                return b.name.localeCompare(a.name);
            case 'price_asc':
                return parseFloat(a.current_price) - parseFloat(b.current_price);
            case 'price_desc':
                return parseFloat(b.current_price) - parseFloat(a.current_price);
            default:
                return 0;
        }
    });
}

// Renderizar productos
function renderProducts() {
    const container = document.getElementById('independentProductsContainer');
    
    if (filteredProducts.length === 0) {
        container.innerHTML = `
            <div class="empty-state-enhanced">
                <img src="public/icons/agregar-producto.png" alt="Sin productos" style="width: 80px; height: 80px; opacity: 0.4;">
                <h3>No se encontraron productos</h3>
                <p>No hay productos independientes que coincidan con los filtros seleccionados. Intenta ajustar los filtros o crear un nuevo producto.</p>
                <a href="index.php?controller=product&action=createProduct" class="btn-create-first-product">
                    <img src="public/icons/mas.png" alt="Crear" style="width: 16px; height: 16px; filter: brightness(0) invert(1);">
                    Crear Producto Independiente
                </a>
            </div>
        `;
        document.getElementById('paginationContainer').style.display = 'none';
        return;
    }
    
    // Calcular productos para la página actual
    const startIndex = (currentPage - 1) * productsPerPage;
    const endIndex = startIndex + productsPerPage;
    const pageProducts = filteredProducts.slice(startIndex, endIndex);
    
    if (currentView === 'grid') {
        container.innerHTML = `
            <div class="products-grid">
                ${pageProducts.map(product => renderProductCard(product)).join('')}
            </div>
        `;
    } else {
        container.innerHTML = `
            <div class="products-list">
                ${pageProducts.map(product => renderProductRow(product)).join('')}
            </div>
        `;
    }
    
    // Mostrar paginación
    updatePagination();
}

// Renderizar tarjeta de producto
function renderProductCard(product) {
    const stockStatus = getStockStatus(product.stock_quantity);
    const formattedPrice = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(parseFloat(product.current_price));
    
    return `
        <div class="product-card-enhanced">
            <div class="product-image-container">
                ${product.primary_image ? 
                    `<img src="${product.primary_image}" alt="${product.name}" style="width: 100%; height: 100%; object-fit: cover;">` :
                    `<div class="product-placeholder">
                        <img src="public/icons/agregar-producto.png" alt="Sin imagen" style="width: 48px; height: 48px; opacity: 0.5;">
                    </div>`
                }
                
                <div class="product-badges">
                    ${product.featured ? '<span class="badge badge-featured">Destacado</span>' : ''}
                    ${stockStatus === 'low' ? '<span class="badge badge-low-stock">Stock Bajo</span>' : ''}
                    ${stockStatus === 'out' ? '<span class="badge badge-out-stock">Agotado</span>' : ''}
                </div>
                
                <div class="product-actions-overlay">
                    <button class="action-btn" onclick="quickViewProduct(${product.id})" title="Vista rápida">
                        <img src="public/icons/ojo.png" alt="Ver" style="width: 14px; height: 14px;">
                    </button>
                    <button class="action-btn" onclick="editProduct(${product.id})" title="Editar">
                        <img src="public/icons/boton-editar.png" alt="Editar" style="width: 14px; height: 14px;">
                    </button>
                </div>
            </div>
            
            <div class="product-info-enhanced">
                <div class="product-category">${product.category_name}</div>
                <h4 class="product-title">${product.name}</h4>
                
                <div class="product-price-info">
                    <span class="product-price">${formattedPrice}</span>
                    <span class="product-stock">${product.stock_quantity} disponibles</span>
                </div>
                
                <div class="product-actions-bottom">
                    <button class="btn-quick-view" onclick="quickViewProduct(${product.id})">
                        <img src="public/icons/ojo.png" alt="Ver" style="width: 12px; height: 12px; filter: brightness(0) invert(1);">
                        Vista Rápida
                    </button>
                    <a href="index.php?controller=product&action=editProduct&id=${product.id}" class="btn-edit-product">
                        <img src="public/icons/boton-editar.png" alt="Editar" style="width: 12px; height: 12px; filter: brightness(0) invert(1);">
                        Editar
                    </a>
                </div>
            </div>
        </div>
    `;
}

// Renderizar fila de producto (vista lista)
function renderProductRow(product) {
    const stockStatus = getStockStatus(product.stock_quantity);
    const formattedPrice = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(parseFloat(product.current_price));
    
    const formattedDate = new Date(product.created_at).toLocaleDateString('es-CO');
    
    return `
        <div class="product-row">
            <div class="product-row-image">
                ${product.primary_image ? 
                    `<img src="${product.primary_image}" alt="${product.name}" style="width: 100%; height: 100%; object-fit: cover;">` :
                    `<img src="public/icons/agregar-producto.png" alt="Sin imagen" style="width: 40px; height: 40px; opacity: 0.5;">`
                }
            </div>
            
            <div class="product-row-info">
                <div class="product-name-col">
                    <h4>${product.name}</h4>
                    <span class="category-small">${product.category_name}</span>
                </div>
                
                <div class="product-price-col">
                    ${formattedPrice}
                </div>
                
                <div class="product-stock-col">
                    <span class="stock-indicator ${stockStatus}"></span>
                    ${product.stock_quantity} unidades
                </div>
                
                <div class="product-date-col">
                    ${formattedDate}
                </div>
                
                <div class="product-actions-col">
                    <button class="action-btn-small" onclick="quickViewProduct(${product.id})" title="Vista rápida">
                        <img src="public/icons/ojo.png" alt="Ver" style="width: 12px; height: 12px;">
                    </button>
                    <button class="action-btn-small" onclick="editProduct(${product.id})" title="Editar">
                        <img src="public/icons/boton-editar.png" alt="Editar" style="width: 12px; height: 12px;">
                    </button>
                    <button class="action-btn-small" onclick="deleteProduct(${product.id}, '${product.name}')" title="Eliminar">
                        <img src="public/icons/eliminar.png" alt="Eliminar" style="width: 12px; height: 12px;">
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Obtener estado del stock
function getStockStatus(quantity) {
    if (quantity === 0) return 'out';
    if (quantity <= 5) return 'low';
    return 'available';
}

// Actualizar contador de productos
function updateProductCount() {
    const countElement = document.getElementById('independentCount');
    if (countElement) {
        countElement.textContent = filteredProducts.length;
    }
}

// Actualizar paginación
function updatePagination() {
    const totalPages = Math.ceil(filteredProducts.length / productsPerPage);
    const paginationContainer = document.getElementById('paginationContainer');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');
    
    if (totalPages <= 1) {
        paginationContainer.style.display = 'none';
        return;
    }
    
    paginationContainer.style.display = 'flex';
    
    // Actualizar información
    const startItem = (currentPage - 1) * productsPerPage + 1;
    const endItem = Math.min(currentPage * productsPerPage, filteredProducts.length);
    paginationInfo.textContent = `Mostrando ${startItem}-${endItem} de ${filteredProducts.length} productos`;
    
    // Generar controles de paginación
    let controlsHTML = '';
    
    // Botón anterior
    controlsHTML += `
        <button class="page-btn ${currentPage === 1 ? 'disabled' : ''}" 
                onclick="changePage(${currentPage - 1})" 
                ${currentPage === 1 ? 'disabled' : ''}>
            ← Anterior
        </button>
    `;
    
    // Números de página
    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, currentPage + 2);
    
    if (startPage > 1) {
        controlsHTML += `<button class="page-btn" onclick="changePage(1)">1</button>`;
        if (startPage > 2) {
            controlsHTML += `<span style="padding: 6px 12px; color: #666;">...</span>`;
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        controlsHTML += `
            <button class="page-btn ${i === currentPage ? 'active' : ''}" 
                    onclick="changePage(${i})">
                ${i}
            </button>
        `;
    }
    
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            controlsHTML += `<span style="padding: 6px 12px; color: #666;">...</span>`;
        }
        controlsHTML += `<button class="page-btn" onclick="changePage(${totalPages})">${totalPages}</button>`;
    }
    
    // Botón siguiente
    controlsHTML += `
        <button class="page-btn ${currentPage === totalPages ? 'disabled' : ''}" 
                onclick="changePage(${currentPage + 1})"
                ${currentPage === totalPages ? 'disabled' : ''}>
            Siguiente →
        </button>
    `;
    
    paginationControls.innerHTML = controlsHTML;
}

// Cambiar página
function changePage(page) {
    if (page >= 1 && page <= Math.ceil(filteredProducts.length / productsPerPage)) {
        currentPage = page;
        renderProducts();
        
        // Scroll suave al inicio de la sección
        document.getElementById('independentProductsContainer').scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Limpiar filtros
function clearFilters() {
    document.getElementById('searchIndependentProducts').value = '';
    document.getElementById('filterCategory').value = '';
    document.getElementById('filterStock').value = '';
    document.getElementById('sortProducts').value = 'newest';
    
    currentSort = 'newest';
    applyFilters();
}

// Vista rápida de producto
function quickViewProduct(productId) {
    const modal = new bootstrap.Modal(document.getElementById('quickViewModal'));
    const content = document.getElementById('quickViewContent');
    
    content.innerHTML = '<div class="loading-spinner">Cargando producto...</div>';
    modal.show();
    
    // Buscar el producto en los datos cargados
    const product = allProducts.find(p => p.id == productId);
    if (product) {
        setTimeout(() => {
            content.innerHTML = renderQuickViewContent(product);
        }, 300);
    } else {
        content.innerHTML = '<p>Error: Producto no encontrado</p>';
    }
}

// Renderizar contenido de vista rápida
function renderQuickViewContent(product) {
    const formattedPrice = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(parseFloat(product.current_price));
    
    return `
        <div class="quick-view-content">
            <div class="row">
                <div class="col-md-6">
                    <div class="product-image-large">
                        ${product.primary_image ? 
                            `<img src="${product.primary_image}" alt="${product.name}" class="img-fluid" style="border-radius: 10px;">` :
                            `<div class="placeholder-large" style="height: 300px; background: #f8f9fa; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                                <img src="public/icons/agregar-producto.png" alt="Sin imagen" style="width: 60px; height: 60px; opacity: 0.5; margin-bottom: 10px;">
                                <p style="color: #666; margin: 0;">Sin imagen disponible</p>
                            </div>`
                        }
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="product-details">
                        <span class="badge" style="background: var(--admin-cyan); color: white; padding: 4px 10px; border-radius: 10px; font-size: 12px; margin-bottom: 10px; display: inline-block;">${product.category_name}</span>
                        <h3 style="color: #333; margin-bottom: 15px;">${product.name}</h3>
                        <div class="price-large" style="font-size: 24px; font-weight: bold; color: #28a745; margin-bottom: 15px;">${formattedPrice}</div>
                        <div class="stock-info" style="margin-bottom: 15px;">
                            <strong>Stock disponible:</strong> ${product.stock_quantity} unidades
                        </div>
                        <div class="product-meta" style="margin-bottom: 20px; font-size: 14px; color: #666;">
                            <p style="margin-bottom: 5px;"><strong>Fecha de creación:</strong> ${new Date(product.created_at).toLocaleDateString('es-CO')}</p>
                            <p style="margin-bottom: 5px;"><strong>ID del producto:</strong> #${product.id}</p>
                            <p style="margin: 0;"><strong>Estado:</strong> ${product.featured ? 'Destacado' : 'Normal'}</p>
                        </div>
                        <div class="quick-actions" style="display: flex; gap: 10px;">
                            <a href="index.php?controller=product&action=editProduct&id=${product.id}" class="btn btn-primary" style="background: var(--admin-cyan); border: none;">
                                <img src="public/icons/boton-editar.png" alt="Editar" style="width: 16px; height: 16px; filter: brightness(0) invert(1); margin-right: 8px;">
                                Editar Producto
                            </a>
                            <a href="index.php?controller=product&action=viewProduct&id=${product.id}" class="btn btn-outline-primary" target="_blank" style="border-color: var(--admin-cyan); color: var(--admin-cyan);">
                                <img src="public/icons/ojo.png" alt="Ver" style="width: 16px; height: 16px; margin-right: 8px;">
                                Ver Público
                            </a>
                        </div>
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
                // Enviar solicitud de eliminación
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
                        // Recargar productos
                        loadIndependentProducts();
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

// Mostrar error
function showError(message) {
    const container = document.getElementById('independentProductsContainer');
    container.innerHTML = `
        <div class="error-state" style="text-align: center; padding: 40px 20px; color: #666;">
            <img src="public/icons/advertencia.png" alt="Error" style="width: 60px; height: 60px; opacity: 0.5; margin-bottom: 20px;">
            <h3 style="color: #333; margin-bottom: 10px;">Error al cargar productos</h3>
            <p style="margin-bottom: 30px;">${message}</p>
            <button class="btn btn-primary" onclick="loadIndependentProducts()" style="background: var(--admin-cyan); border: none; padding: 10px 20px; border-radius: 20px;">
                Reintentar
            </button>
        </div>
    `;
}

// Configurar búsqueda de drops
function setupDropsSearch() {
    const searchInput = document.getElementById('searchDrops');
    const categoryFilter = document.getElementById('filterDropCategory');
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const searchTerm = this.value.toLowerCase();
                const categoryId = categoryFilter ? categoryFilter.value : '';
                filterDrops(searchTerm, categoryId);
            }, 300);
        });
    }
    
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            const categoryId = this.value;
            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
            filterDrops(searchTerm, categoryId);
        });
    }
}

// Filtrar drops
function filterDrops(searchTerm, categoryId) {
    const dropCards = document.querySelectorAll('.drop-card');
    
    dropCards.forEach(card => {
        const dropName = card.querySelector('h3').textContent.toLowerCase();
        const dropCategory = card.getAttribute('data-category');
        
        const matchesSearch = !searchTerm || dropName.includes(searchTerm);
        const matchesCategory = !categoryId || dropCategory === categoryId;
        
        if (matchesSearch && matchesCategory) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}


// DEBUG: Verificar que el JavaScript funcione
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado');
    
    const stockButton = document.querySelector('.stat-card.clickable');
    if (stockButton) {
        console.log('Botón de stock encontrado:', stockButton);
        console.log('URL del botón:', stockButton.href);
        
        stockButton.addEventListener('click', function(e) {
            console.log('Click detectado en botón de stock');
            console.log('Redirigiendo a:', this.href);
            
            // Si hay problemas, forzar la navegación
            // e.preventDefault();
            // window.location.href = this.href;
        });
    } else {
        console.error('Botón de stock NO encontrado');
    }
});

// Eliminar drop
function deleteDrop(dropId, dropName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar el drop "${dropName}"? Esta acción también eliminará todos los productos asociados.`,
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
                            window.location.reload();
                        }, 1500);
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
</script>