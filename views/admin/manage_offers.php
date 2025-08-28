<?php
/**
 * Vista de Gestión de Ofertas - Sistema Completo
 * Maneja ofertas para productos independientes y drops
 */
?>

<div class="admin-main-container">
    <!-- Sidebar izquierdo -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=product&action=manageCatalog">Gestión de Catálogo</a></li>
            <li><a href="index.php?controller=product&action=manageOffers" class="active">Gestión de Ofertas</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header del contenido -->
        <div class="admin-content-header offers-header">
            <div class="admin-icon">🏷️</div>
            <h1 class="admin-title">Gestión de Ofertas y Descuentos</h1>
            <div class="header-actions">
                <button class="btn-create-offer" onclick="showCreateOfferModal()">
                    <img src="public/icons/celebracion.png" alt="Nueva Oferta" style="width: 16px; height: 16px;">
                    Nueva Oferta
                </button>
                <a href="index.php?controller=product&action=manageCatalog" class="btn-back">
                    <img src="public/icons/cancelar.png" alt="Volver" style="width: 16px; height: 16px;">
                    Volver al Catálogo
                </a>
            </div>
        </div>

        <!-- Estadísticas de ofertas -->
        <div class="offers-stats-container">
            <div class="stat-card active-offers">
                <div class="stat-icon">
                    <img src="public/icons/celebracion.png" alt="Activas" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3 id="activeOffersCount">
                        <?php echo count(array_filter($offers, function($o) { return $o['current_status'] === 'active'; })); ?>
                    </h3>
                    <p>Ofertas Activas</p>
                </div>
            </div>

            <div class="stat-card scheduled-offers">
                <div class="stat-icon">
                    <img src="public/icons/expediente.png" alt="Programadas" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3 id="scheduledOffersCount">
                        <?php echo count(array_filter($offers, function($o) { return $o['current_status'] === 'scheduled'; })); ?>
                    </h3>
                    <p>Programadas</p>
                </div>
            </div>

            <div class="stat-card expired-offers">
                <div class="stat-icon">
                    <img src="public/icons/advertencia.png" alt="Vencidas" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3 id="expiredOffersCount">
                        <?php echo count(array_filter($offers, function($o) { return $o['current_status'] === 'expired'; })); ?>
                    </h3>
                    <p>Vencidas</p>
                </div>
            </div>

            <div class="stat-card total-savings">
                <div class="stat-icon">
                    <img src="public/icons/tarjeta-de-credito.png" alt="Ahorros" style="width: 24px; height: 24px;">
                </div>
                <div class="stat-info">
                    <h3 id="totalSavings">
                        <?php 
                        $totalSavings = 0;
                        foreach ($offers as $offer) {
                            if ($offer['current_status'] === 'active') {
                                $totalSavings += ($offer['original_price'] - $offer['discounted_price']);
                            }
                        }
                        echo '$' . number_format($totalSavings, 0);
                        ?>
                    </h3>
                    <p>Ahorro Total Activo</p>
                </div>
            </div>
        </div>

        <!-- Filtros y controles -->
        <div class="offers-controls">
            <div class="filters-section">
                <input type="text" id="searchOffers" placeholder="Buscar ofertas..." class="search-input">
                
                <select id="filterStatus" class="filter-select">
                    <option value="">Todos los estados</option>
                    <option value="active">Activas</option>
                    <option value="scheduled">Programadas</option>
                    <option value="expired">Vencidas</option>
                </select>
                
                <select id="filterType" class="filter-select">
                    <option value="">Todos los tipos</option>
                    <option value="product">Productos Individuales</option>
                    <option value="drop">Drops Completos</option>
                </select>

                <select id="sortOffers" class="sort-select">
                    <option value="newest">Más recientes</option>
                    <option value="ending_soon">Terminan pronto</option>
                    <option value="highest_discount">Mayor descuento</option>
                    <option value="lowest_discount">Menor descuento</option>
                </select>

                <button class="btn-clear-filters" onclick="clearOffersFilters()">
                    <img src="public/icons/cancelar.png" alt="Limpiar" style="width: 12px; height: 12px;">
                    Limpiar
                </button>
            </div>

            <div class="bulk-actions" style="display: none;" id="bulkActions">
                <span id="selectedCount">0 ofertas seleccionadas</span>
                <button class="btn-bulk-activate" onclick="bulkActivateOffers()">Activar</button>
                <button class="btn-bulk-deactivate" onclick="bulkDeactivateOffers()">Desactivar</button>
                <button class="btn-bulk-delete" onclick="bulkDeleteOffers()">Eliminar</button>
            </div>
        </div>

        <!-- Lista de ofertas -->
        <div class="offers-list-container">
            <?php if (!empty($offers)): ?>
                <div class="offers-grid" id="offersContainer">
                    <?php foreach ($offers as $offer): ?>
                        <div class="offer-card <?php echo $offer['current_status']; ?>" 
                             data-offer-id="<?php echo $offer['id']; ?>"
                             data-status="<?php echo $offer['current_status']; ?>"
                             data-type="<?php echo $offer['offer_type']; ?>">
                            
                            <!-- Checkbox para selección múltiple -->
                            <div class="offer-checkbox">
                                <input type="checkbox" class="offer-select" value="<?php echo $offer['id']; ?>">
                            </div>

                            <!-- Header de la oferta -->
                            <div class="offer-header">
                                <div class="offer-type-badge <?php echo $offer['offer_type']; ?>">
                                    <?php if ($offer['offer_type'] === 'product'): ?>
                                        <img src="public/icons/agregar-producto.png" alt="Producto" style="width: 12px; height: 12px;">
                                        Producto
                                    <?php else: ?>
                                        <img src="public/icons/logotipo-de-dropbox.png" alt="Drop" style="width: 12px; height: 12px;">
                                        Drop
                                    <?php endif; ?>
                                </div>

                                <div class="offer-status-badge <?php echo $offer['current_status']; ?>">
                                    <?php 
                                    switch($offer['current_status']) {
                                        case 'active':
                                            echo '<span class="status-indicator active"></span>Activa';
                                            break;
                                        case 'scheduled':
                                            echo '<span class="status-indicator scheduled"></span>Programada';
                                            break;
                                        case 'expired':
                                            echo '<span class="status-indicator expired"></span>Vencida';
                                            break;
                                    }
                                    ?>
                                </div>

                                <div class="offer-actions-menu">
                                    <button class="btn-menu" onclick="toggleOfferMenu(<?php echo $offer['id']; ?>)">
                                        <img src="public/icons/masoptions.png" alt="Opciones" style="width: 14px; height: 14px;">
                                    </button>
                                    <div class="offer-menu" id="offerMenu<?php echo $offer['id']; ?>">
                                        <button onclick="editOffer(<?php echo $offer['id']; ?>)">
                                            <img src="public/icons/boton-editar.png" alt="Editar" style="width: 12px; height: 12px;">
                                            Editar
                                        </button>
                                        <button onclick="toggleOfferStatus(<?php echo $offer['id']; ?>, <?php echo $offer['is_active'] ? 0 : 1; ?>)">
                                            <img src="public/icons/controlar.png" alt="Toggle" style="width: 12px; height: 12px;">
                                            <?php echo $offer['is_active'] ? 'Desactivar' : 'Activar'; ?>
                                        </button>
                                        <button onclick="duplicateOffer(<?php echo $offer['id']; ?>)">
                                            <img src="public/icons/carga-en-la-nube.png" alt="Duplicar" style="width: 12px; height: 12px;">
                                            Duplicar
                                        </button>
                                        <hr>
                                        <button onclick="deleteOffer(<?php echo $offer['id']; ?>, '<?php echo htmlspecialchars($offer['title']); ?>')" class="danger">
                                            <img src="public/icons/eliminar.png" alt="Eliminar" style="width: 12px; height: 12px;">
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Contenido principal de la oferta -->
                            <div class="offer-content">
                                <h3 class="offer-title"><?php echo htmlspecialchars($offer['title']); ?></h3>
                                
                                <div class="offer-target">
    <strong>Aplica a:</strong>
    <span class="target-name">
        <?php 
        // Mostrar el nombre según el tipo de oferta
        switch($offer['offer_type']) {
            case 'single_product':
                echo htmlspecialchars($offer['product_name'] ?? 'Producto no encontrado');
                break;
                
            case 'single_drop':
                echo htmlspecialchars($offer['drop_name'] ?? 'Drop no encontrado');
                break;
                
            case 'multiple_products':
                if (!empty($offer['display_name'])) {
                    echo htmlspecialchars($offer['display_name']);
                } else {
                    echo $offer['total_products'] . ' productos seleccionados';
                }
                break;
                
            case 'multiple_drops':
                if (!empty($offer['display_name'])) {
                    echo htmlspecialchars($offer['display_name']);
                } else {
                    echo $offer['total_drops'] . ' drops seleccionados';
                }
                break;
                
            case 'general':
                echo htmlspecialchars($offer['display_name'] ?? 'Oferta general');
                break;
                
            default:
                echo 'Target no especificado';
        }
        ?>
    </span>
    
    <!-- Mostrar información adicional para debugging -->
    <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
        <br><small style="color: #666; font-size: 11px;">
            DEBUG: Tipo: <?php echo $offer['offer_type']; ?> | 
            Product ID: <?php echo $offer['product_id'] ?? 'NULL'; ?> | 
            Drop ID: <?php echo $offer['drop_id'] ?? 'NULL'; ?> |
            Total Products: <?php echo $offer['total_products'] ?? '0'; ?> |
            Total Drops: <?php echo $offer['total_drops'] ?? '0'; ?>
        </small>
    <?php endif; ?>
</div>

                                <div class="offer-discount">
                                    <div class="discount-badge">
                                        <?php echo $offer['discount_percentage']; ?>% OFF
                                    </div>
                                    <div class="price-comparison">
                                        <span class="original-price">$<?php echo number_format($offer['original_price'], 0); ?></span>
                                        <span class="discounted-price">$<?php echo number_format($offer['discounted_price'], 0); ?></span>
                                        <span class="savings">Ahorras: $<?php echo number_format($offer['original_price'] - $offer['discounted_price'], 0); ?></span>
                                    </div>
                                </div>

                                <?php if (!empty($offer['description'])): ?>
                                    <p class="offer-description"><?php echo htmlspecialchars(substr($offer['description'], 0, 100)) . (strlen($offer['description']) > 100 ? '...' : ''); ?></p>
                                <?php endif; ?>

                                <div class="offer-dates">
                                    <div class="date-item">
                                        <strong>Inicio:</strong>
                                        <?php echo date('d/m/Y H:i', strtotime($offer['start_date'])); ?>
                                    </div>
                                    <div class="date-item">
                                        <strong>Fin:</strong>
                                        <?php echo date('d/m/Y H:i', strtotime($offer['end_date'])); ?>
                                    </div>
                                    
                                    <?php if ($offer['current_status'] === 'active'): ?>
                                        <div class="countdown" data-end-date="<?php echo $offer['end_date']; ?>">
                                            <strong>Termina en:</strong>
                                            <span class="countdown-text">Calculando...</span>
                                        </div>
                                    <?php elseif ($offer['current_status'] === 'scheduled'): ?>
                                        <div class="countdown" data-start-date="<?php echo $offer['start_date']; ?>">
                                            <strong>Inicia en:</strong>
                                            <span class="countdown-text">Calculando...</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Footer de la oferta -->
                            <div class="offer-footer">
                                <div class="offer-meta">
                                    <span class="created-date">Creada: <?php echo date('d/m/Y', strtotime($offer['created_at'])); ?></span>
                                </div>
                                
                                <div class="offer-quick-actions">
                                    <?php if ($offer['offer_type'] === 'product'): ?>
                                        <a href="index.php?controller=product&action=viewProduct&id=<?php echo $offer_drops['drop_id']; ?>" 
                                           target="_blank" class="btn-view-target">
                                            <img src="public/icons/ojo.png" alt="Ver" style="width: 12px; height: 12px;">
                                            Ver Producto
                                        </a>
                                    <?php else: ?>
                                        <a href="index.php?controller=product&action=viewDrop&id=<?php echo $offer['drop_id']; ?>" 
                                           target="_blank" class="btn-view-target">
                                            <img src="public/icons/ojo.png" alt="Ver" style="width: 12px; height: 12px;">
                                            Ver Drop
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn-toggle-status" 
                                            onclick="toggleOfferStatus(<?php echo $offer['id']; ?>, <?php echo $offer['is_active'] ? 0 : 1; ?>)"
                                            title="<?php echo $offer['is_active'] ? 'Desactivar' : 'Activar'; ?> oferta">
                                        <?php if ($offer['is_active']): ?>
                                            <img src="public/icons/advertencia.png" alt="Desactivar" style="width: 12px; height: 12px;">
                                        <?php else: ?>
                                            <img src="public/icons/celebracion.png" alt="Activar" style="width: 12px; height: 12px;">
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Paginación -->
                <div class="pagination-container" id="offersPagination">
                    <!-- Se generará dinámicamente -->
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <img src="public/icons/celebracion.png" alt="Sin ofertas" style="width: 80px; height: 80px; opacity: 0.4;">
                    <h3>No tienes ofertas creadas</h3>
                    <p>Crea tu primera oferta para comenzar a dar descuentos en tus productos y drops.</p>
                    <button class="btn-create-first-offer" onclick="showCreateOfferModal()">
                        <img src="public/icons/mas.png" alt="Crear" style="width: 16px; height: 16px;">
                        Crear Mi Primera Oferta
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal mejorado para crear ofertas múltiples -->
<div class="modal fade" id="createOfferModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="offerModalTitle">
                    <img src="public/icons/celebracion.png" alt="Oferta" style="width: 20px; height: 20px; margin-right: 8px;">
                    Nueva Oferta
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="offerForm">
                    <input type="hidden" id="offerId" name="offer_id">
                    
                    <!-- Paso 1: Seleccionar tipo y target -->
                    <div class="form-step active" id="step1">
                        <h4>1. Selecciona el tipo de oferta</h4>
                        
                        <div class="offer-type-selection-enhanced">
                            <!-- Oferta para producto individual -->
                            <div class="type-option-enhanced" data-type="product">
                                <div class="type-icon-enhanced">
                                    <img src="public/icons/agregar-producto.png" alt="Producto" style="width: 40px; height: 40px;">
                                </div>
                                <div class="type-content-enhanced">
                                    <h5>Producto Individual</h5>
                                    <p>Aplicar descuento a un producto específico</p>
                                    <span class="type-badge simple">Simple</span>
                                </div>
                                <div class="type-radio-enhanced">
                                    <input type="radio" name="offer_type" value="product" id="typeProduct">
                                </div>
                            </div>
                            
                            <!-- Oferta para drop individual -->
                            <div class="type-option-enhanced" data-type="drop">
                                <div class="type-icon-enhanced">
                                    <img src="public/icons/logotipo-de-dropbox.png" alt="Drop" style="width: 40px; height: 40px;">
                                </div>
                                <div class="type-content-enhanced">
                                    <h5>Drop Completo</h5>
                                    <p>Aplicar descuento a todos los productos de un drop</p>
                                    <span class="type-badge simple">Simple</span>
                                </div>
                                <div class="type-radio-enhanced">
                                    <input type="radio" name="offer_type" value="drop" id="typeDrop">
                                </div>
                            </div>
                            
                            <!-- Oferta para múltiples productos -->
                            <div class="type-option-enhanced" data-type="multiple_products">
                                <div class="type-icon-enhanced">
                                    <img src="public/icons/agregar-producto.png" alt="Múltiples Productos" style="width: 40px; height: 40px;">
                                    <span class="multi-indicator">×</span>
                                </div>
                                <div class="type-content-enhanced">
                                    <h5>Múltiples Productos</h5>
                                    <p>Aplicar el mismo descuento a varios productos seleccionados</p>
                                    <span class="type-badge multiple">Múltiple</span>
                                </div>
                                <div class="type-radio-enhanced">
                                    <input type="radio" name="offer_type" value="multiple_products" id="typeMultipleProducts">
                                </div>
                            </div>
                            
                            <!-- Oferta para múltiples drops -->
                            <div class="type-option-enhanced" data-type="multiple_drops">
                                <div class="type-icon-enhanced">
                                    <img src="public/icons/logotipo-de-dropbox.png" alt="Múltiples Drops" style="width: 40px; height: 40px;">
                                    <span class="multi-indicator">×</span>
                                </div>
                                <div class="type-content-enhanced">
                                    <h5>Múltiples Drops</h5>
                                    <p>Aplicar el mismo descuento a varios drops seleccionados</p>
                                    <span class="type-badge multiple">Múltiple</span>
                                </div>
                                <div class="type-radio-enhanced">
                                    <input type="radio" name="offer_type" value="multiple_drops" id="typeMultipleDrops">
                                </div>
                            </div>
                            
                            <!-- Oferta general -->
                            <div class="type-option-enhanced" data-type="general">
                                <div class="type-icon-enhanced">
                                    <img src="public/icons/celebracion.png" alt="Oferta General" style="width: 40px; height: 40px;">
                                    <span class="general-indicator">★</span>
                                </div>
                                <div class="type-content-enhanced">
                                    <h5>Oferta General</h5>
                                    <p>Descuento en toda la tienda o categorías específicas</p>
                                    <span class="type-badge general">General</span>
                                </div>
                                <div class="type-radio-enhanced">
                                    <input type="radio" name="offer_type" value="general" id="typeGeneral">
                                </div>
                            </div>
                        </div>

                        <!-- Selector de producto individual -->
                        <div class="target-selector-enhanced" id="productSelector" style="display: none;">
                            <h5>Selecciona el producto:</h5>
                            <div class="search-filter-row">
                                <input type="text" id="searchProducts" placeholder="Buscar productos..." class="search-input-enhanced">
                                <select id="filterProductCategory" class="filter-select-enhanced">
                                    <option value="">Todas las categorías</option>
                                    <option value="1">Anime</option>
                                    <option value="2">Videojuegos</option>
                                    <option value="3">Cómics</option>
                                    <option value="4">Películas</option>
                                </select>
                            </div>
                            <div class="products-list-enhanced" id="productsList">
                                <div class="loading">Cargando productos...</div>
                            </div>
                            <input type="hidden" id="selectedProductId" name="product_id">
                        </div>

                        <!-- Selector de drop individual -->
                        <div class="target-selector-enhanced" id="dropSelector" style="display: none;">
                            <h5>Selecciona el drop:</h5>
                            <div class="search-filter-row">
                                <input type="text" id="searchDrops" placeholder="Buscar drops..." class="search-input-enhanced">
                                <select id="filterDropCategory" class="filter-select-enhanced">
                                    <option value="">Todas las categorías</option>
                                    <option value="1">Anime</option>
                                    <option value="2">Videojuegos</option>
                                    <option value="3">Cómics</option>
                                    <option value="4">Películas</option>
                                </select>
                            </div>
                            <div class="drops-list-enhanced" id="dropsList">
                                <div class="loading">Cargando drops...</div>
                            </div>
                            <input type="hidden" id="selectedDropId" name="drop_id">
                        </div>

                        <!-- Selector de múltiples productos -->
                        <div class="target-selector-enhanced" id="multipleProductsSelector" style="display: none;">
                            <h5>Selecciona los productos: <span class="selection-counter" id="selectedProductsCount">0 seleccionados</span></h5>
                            <div class="search-filter-row">
                                <input type="text" id="searchMultipleProducts" placeholder="Buscar productos..." class="search-input-enhanced">
                                <select id="filterMultipleProductCategory" class="filter-select-enhanced">
                                    <option value="">Todas las categorías</option>
                                    <option value="1">Anime</option>
                                    <option value="2">Videojuegos</option>
                                    <option value="3">Cómics</option>
                                    <option value="4">Películas</option>
                                </select>
                                <div class="bulk-actions-mini">
                                    <button type="button" class="btn-select-all" onclick="selectAllVisibleProducts()">Seleccionar todos</button>
                                    <button type="button" class="btn-clear-selection" onclick="clearProductSelection()">Limpiar selección</button>
                                </div>
                            </div>
                            <div class="products-grid-enhanced" id="multipleProductsList">
                                <div class="loading">Cargando productos...</div>
                            </div>
                            <div class="selected-products-preview" id="selectedProductsPreview" style="display: none;">
                                <h6>Productos seleccionados:</h6>
                                <div class="selected-items-list" id="selectedProductsItems"></div>
                            </div>
                        </div>

                        <!-- Selector de múltiples drops -->
                        <div class="target-selector-enhanced" id="multipleDropsSelector" style="display: none;">
                            <h5>Selecciona los drops: <span class="selection-counter" id="selectedDropsCount">0 seleccionados</span></h5>
                            <div class="search-filter-row">
                                <input type="text" id="searchMultipleDrops" placeholder="Buscar drops..." class="search-input-enhanced">
                                <select id="filterMultipleDropCategory" class="filter-select-enhanced">
                                    <option value="">Todas las categorías</option>
                                    <option value="1">Anime</option>
                                    <option value="2">Videojuegos</option>
                                    <option value="3">Cómics</option>
                                    <option value="4">Películas</option>
                                </select>
                                <div class="bulk-actions-mini">
                                    <button type="button" class="btn-select-all" onclick="selectAllVisibleDrops()">Seleccionar todos</button>
                                    <button type="button" class="btn-clear-selection" onclick="clearDropSelection()">Limpiar selección</button>
                                </div>
                            </div>
                            <div class="drops-grid-enhanced" id="multipleDropsList">
                                <div class="loading">Cargando drops...</div>
                            </div>
                            <div class="selected-drops-preview" id="selectedDropsPreview" style="display: none;">
                                <h6>Drops seleccionados:</h6>
                                <div class="selected-items-list" id="selectedDropsItems"></div>
                            </div>
                        </div>

                        <!-- Configuración de oferta general -->
                        <div class="target-selector-enhanced" id="generalOfferSelector" style="display: none;">
                            <h5>Configuración de oferta general:</h5>
                            
                            <div class="general-config-grid">
                                <div class="config-section">
                                    <h6>Categorías a incluir:</h6>
                                    <div class="category-selection">
                                        <label class="checkbox-container">
                                            <input type="checkbox" id="allCategories" checked onchange="toggleAllCategories()">
                                            <span class="checkmark"></span>
                                            Todas las categorías
                                        </label>
                                        <div class="specific-categories" id="specificCategories" style="display: none;">
                                            <label class="checkbox-container">
                                                <input type="checkbox" name="category_ids[]" value="1">
                                                <span class="checkmark"></span>
                                                Anime
                                            </label>
                                            <label class="checkbox-container">
                                                <input type="checkbox" name="category_ids[]" value="2">
                                                <span class="checkmark"></span>
                                                Videojuegos
                                            </label>
                                            <label class="checkbox-container">
                                                <input type="checkbox" name="category_ids[]" value="3">
                                                <span class="checkmark"></span>
                                                Cómics
                                            </label>
                                            <label class="checkbox-container">
                                                <input type="checkbox" name="category_ids[]" value="4">
                                                <span class="checkmark"></span>
                                                Películas
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="config-section">
                                    <h6>Tipos de productos:</h6>
                                    <label class="checkbox-container">
                                        <input type="checkbox" name="include_independent" value="1" checked>
                                        <span class="checkmark"></span>
                                        Productos independientes
                                    </label>
                                    <label class="checkbox-container">
                                        <input type="checkbox" name="include_drops" value="1" checked>
                                        <span class="checkmark"></span>
                                        Productos de drops
                                    </label>
                                </div>
                            </div>

                            <div class="general-preview" id="generalOfferPreview">
                                <h6>Productos que incluirá la oferta:</h6>
                                <div class="preview-stats">
                                    <div class="stat-item">
                                        <span class="stat-number" id="generalProductCount">0</span>
                                        <span class="stat-label">Productos</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number" id="generalCategoryCount">0</span>
                                        <span class="stat-label">Categorías</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number" id="generalAvgPrice">$0</span>
                                        <span class="stat-label">Precio promedio</span>
                                    </div>
                                </div>
                                <button type="button" class="btn-preview-products" onclick="previewGeneralProducts()">
                                    Ver productos incluidos
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 2: Configurar descuento -->
                    <div class="form-step" id="step2">
                        <h4>2. Configura el descuento</h4>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="offerTitle">Título de la oferta <span class="required">*</span></label>
                                    <input type="text" id="offerTitle" name="title" required 
                                           placeholder="Ej: Descuento de Temporada">
                                    <small class="form-text">Nombre descriptivo para identificar la oferta</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="discountPercentage">Descuento <span class="required">*</span></label>
                                    <div class="percentage-input-enhanced">
                                        <input type="number" id="discountPercentage" name="discount_percentage" 
                                               min="1" max="90" step="1" required placeholder="15">
                                        <span class="percentage-symbol">%</span>
                                    </div>
                                    <small class="form-text">Entre 1% y 90%</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="offerDescription">Descripción (opcional)</label>
                            <textarea id="offerDescription" name="description" rows="3"
                                      placeholder="Descripción adicional de la oferta..."></textarea>
                        </div>

                        <!-- Vista previa del cálculo mejorada -->
                        <div class="price-preview-enhanced" id="pricePreview" style="display: none;">
                            <h5>Vista previa del descuento:</h5>
                            <div class="preview-content-enhanced" id="previewContent">
                                <!-- Se llenará dinámicamente según el tipo de oferta -->
                            </div>
                        </div>
                    </div>

                    <!-- Paso 3: Configurar fechas -->
                    <div class="form-step" id="step3">
                        <h4>3. Programa la duración</h4>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="startDate">Fecha y hora de inicio <span class="required">*</span></label>
                                    <input type="datetime-local" id="startDate" name="start_date" required>
                                    <small class="form-text">Cuándo comenzará la oferta</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="endDate">Fecha y hora de fin <span class="required">*</span></label>
                                    <input type="datetime-local" id="endDate" name="end_date" required>
                                    <small class="form-text">Cuándo terminará la oferta</small>
                                </div>
                            </div>
                        </div>

                        <div class="quick-duration-buttons-enhanced">
                            <h6>Duración rápida:</h6>
                            <div class="duration-options">
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(1)">1 hora</button>
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(6)">6 horas</button>
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(24)">24 horas</button>
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(72)">3 días</button>
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(168)">1 semana</button>
                                <button type="button" class="btn-quick-duration" onclick="setQuickDuration(720)">1 mes</button>
                            </div>
                        </div>

                        <div class="offer-summary-enhanced" id="offerSummary">
                            <!-- Se llenará dinámicamente -->
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="prevStepBtn" onclick="prevStep()" style="display: none;">
                    ← Anterior
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="nextStepBtn" onclick="nextStep()">
                    Siguiente →
                </button>
                <button type="button" class="btn btn-success" id="saveOfferBtn" onclick="saveOffer()" style="display: none;">
                    <img src="public/icons/celebracion.png" alt="Guardar" style="width: 16px; height: 16px; filter: brightness(0) invert(1);">
                    Crear Oferta
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Estilos CSS -->
<style>
/* Variables CSS para ofertas */
:root {
    --offer-primary: #8b5cf6;
    --offer-secondary: #06b6d4;
    --offer-success: #10b981;
    --offer-warning: #f59e0b;
    --offer-danger: #ef4444;
    --offer-active: #10b981;
    --offer-scheduled: #06b6d4;
    --offer-expired: #6b7280;
    --offer-bg: #ffffff;
    --offer-border: #e5e7eb;
    --offer-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

/* Header de ofertas */
.offers-header {
    background: linear-gradient(135deg, var(--offer-primary), var(--offer-secondary));
    color: white;
    border-radius: 15px 15px 0 0;
    margin-bottom: 0;
}

.header-actions {
    display: flex;
    gap: 15px;
    align-items: center;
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
.btn-create-offer {
    background: var(--offer-warning);
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-create-offer:hover {
    background: #e5b800;
    transform: translateY(-1px);
}

/* Estadísticas de ofertas */
.offers-stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    padding: 20px;
    background: white;
    border-bottom: 1px solid var(--offer-border);
}

.stat-card {
    background: var(--offer-bg);
    padding: 20px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 2px solid transparent;
    transition: all 0.2s ease;
    box-shadow: var(--offer-shadow);
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px -4px rgba(0, 0, 0, 0.1);
}

.stat-card.active-offers {
    border-color: var(--offer-active);
}

.stat-card.scheduled-offers {
    border-color: var(--offer-scheduled);
}

.stat-card.expired-offers {
    border-color: var(--offer-expired);
}

.stat-card.total-savings {
    border-color: var(--offer-warning);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(139, 92, 246, 0.1);
}

.stat-info h3 {
    font-size: 24px;
    font-weight: 700;
    margin: 0;
    color: #333;
}

.stat-info p {
    font-size: 14px;
    color: #666;
    margin: 5px 0 0 0;
}

/* Controles de ofertas */
.offers-controls {
    background: white;
    padding: 20px;
    border-bottom: 1px solid var(--offer-border);
}

.filters-section {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.search-input,
.filter-select,
.sort-select {
    padding: 8px 12px;
    border: 1px solid var(--offer-border);
    border-radius: 6px;
    font-size: 14px;
}

.search-input {
    flex: 1;
    min-width: 250px;
}

.btn-clear-filters {
    background: var(--offer-danger);
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
}

.bulk-actions {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid var(--offer-border);
}

/* Grid de ofertas */
.offers-list-container {
    background: white;
    min-height: 400px;
}

.offers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 20px;
    padding: 20px;
}

/* Tarjeta de oferta */
.offer-card {
    background: var(--offer-bg);
    border-radius: 15px;
    border: 2px solid var(--offer-border);
    overflow: hidden;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: var(--offer-shadow);
}

.offer-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15);
}

.offer-card.active {
    border-color: var(--offer-active);
}

.offer-card.scheduled {
    border-color: var(--offer-scheduled);
}

.offer-card.expired {
    border-color: var(--offer-expired);
    opacity: 0.7;
}

/* Checkbox de selección */
.offer-checkbox {
    position: absolute;
    top: 15px;
    left: 15px;
    z-index: 10;
}

.offer-select {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

/* Header de la oferta */
.offer-header {
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    padding: 20px 20px 15px 50px; /* Espacio para checkbox */
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid var(--offer-border);
}

.offer-type-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: var(--offer-primary);
    color: white;
}

.offer-type-badge.drop {
    background: var(--offer-secondary);
}

.offer-status-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.offer-status-badge.active {
    background: rgba(16, 185, 129, 0.1);
    color: var(--offer-active);
}

.offer-status-badge.scheduled {
    background: rgba(6, 182, 212, 0.1);
    color: var(--offer-scheduled);
}

.offer-status-badge.expired {
    background: rgba(107, 114, 128, 0.1);
    color: var(--offer-expired);
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.status-indicator.active {
    background: var(--offer-active);
}

.status-indicator.scheduled {
    background: var(--offer-scheduled);
}

.status-indicator.expired {
    background: var(--offer-expired);
}

/* Menú de acciones */
.offer-actions-menu {
    position: relative;
}

.btn-menu {
    background: none;
    border: none;
    padding: 6px;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.btn-menu:hover {
    background: rgba(0, 0, 0, 0.1);
}

.offer-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border: 1px solid var(--offer-border);
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    min-width: 150px;
    z-index: 20;
    display: none;
}

.offer-menu.show {
    display: block;
}

.offer-menu button {
    width: 100%;
    padding: 10px 15px;
    border: none;
    background: none;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background-color 0.2s ease;
}

.offer-menu button:hover {
    background: #f8fafc;
}

.offer-menu button.danger {
    color: var(--offer-danger);
}

.offer-menu hr {
    margin: 5px 0;
    border: none;
    border-top: 1px solid var(--offer-border);
}

/* Contenido de la oferta */
.offer-content {
    padding: 20px;
}

.offer-title {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 15px 0;
    color: #333;
}

.offer-target {
    margin-bottom: 15px;
    font-size: 14px;
    color: #666;
}

.target-name {
    font-weight: 600;
    color: #333;
}

.offer-discount {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
    padding: 15px;
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.1), rgba(6, 182, 212, 0.1));
    border-radius: 10px;
}

.discount-badge {
    background: var(--offer-danger);
    color: white;
    padding: 8px 16px;
    border-radius: 25px;
    font-size: 18px;
    font-weight: 700;
}

.price-comparison {
    text-align: right;
}

.original-price {
    display: block;
    text-decoration: line-through;
    color: #666;
    font-size: 14px;
}

.discounted-price {
    display: block;
    color: var(--offer-success);
    font-size: 18px;
    font-weight: 700;
}

.savings {
    display: block;
    color: var(--offer-warning);
    font-size: 12px;
    font-weight: 600;
}

.offer-description {
    font-size: 14px;
    color: #666;
    margin-bottom: 15px;
    font-style: italic;
}

.offer-dates {
    background: #f8fafc;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.date-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
}

.countdown {
    display: flex;
    justify-content: space-between;
    font-size: 14px;
    color: var(--offer-warning);
    font-weight: 600;
}

/* Footer de la oferta */
.offer-footer {
    padding: 15px 20px;
    border-top: 1px solid var(--offer-border);
    background: #f8fafc;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.offer-meta {
    font-size: 12px;
    color: #666;
}

.offer-quick-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.btn-view-target,
.btn-toggle-status {
    padding: 6px 12px;
    border: 1px solid var(--offer-border);
    border-radius: 6px;
    background: white;
    text-decoration: none;
    color: #333;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 4px;
    transition: all 0.2s ease;
    cursor: pointer;
}

.btn-view-target:hover,
.btn-toggle-status:hover {
    background: #f8fafc;
    border-color: var(--offer-primary);
    color: #333;
    text-decoration: none;
}

/* Modal de crear oferta */
.modal-lg {
    max-width: 800px;
}

.form-step {
    display: none;
}

.form-step.active {
    display: block;
}

.offer-type-selection {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.type-option {
    border: 2px solid var(--offer-border);
    border-radius: 12px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.type-option:hover {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.05);
}

.type-option.selected {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.1);
}

.type-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(139, 92, 246, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
}

.type-content h5 {
    margin: 0 0 5px 0;
    color: #333;
}

.type-content p {
    margin: 0;
    color: #666;
    font-size: 14px;
}

.target-selector {
    margin-top: 20px;
}

.search-box {
    margin-bottom: 15px;
}

.search-box input {
    width: 100%;
    padding: 10px;
    border: 1px solid var(--offer-border);
    border-radius: 6px;
}

.products-list,
.drops-list {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid var(--offer-border);
    border-radius: 6px;
}

.product-item,
.drop-item {
    padding: 12px 15px;
    border-bottom: 1px solid var(--offer-border);
    cursor: pointer;
    transition: background-color 0.2s ease;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.product-item:hover,
.drop-item:hover {
    background: #f8fafc;
}

.product-item.selected,
.drop-item.selected {
    background: rgba(139, 92, 246, 0.1);
    border-color: var(--offer-primary);
}

.item-info h6 {
    margin: 0 0 4px 0;
    color: #333;
}

.item-info p {
    margin: 0;
    font-size: 12px;
    color: #666;
}

.item-price {
    font-weight: 600;
    color: var(--offer-success);
}

.percentage-input {
    position: relative;
}

.percentage-symbol {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    font-weight: 600;
    color: #666;
}

.price-preview {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid var(--offer-border);
    margin-top: 20px;
}

.preview-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.preview-content > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: white;
    border-radius: 6px;
}

.original-price-preview span:last-child {
    color: #666;
    text-decoration: line-through;
}

.discount-amount-preview span:last-child {
    color: var(--offer-danger);
    font-weight: 600;
}

.final-price-preview {
    grid-column: 1 / -1;
    background: rgba(16, 185, 129, 0.1) !important;
}

.final-price-preview span:last-child {
    color: var(--offer-success);
    font-size: 18px;
    font-weight: 700;
}

.savings-preview {
    grid-column: 1 / -1;
    background: rgba(245, 158, 11, 0.1) !important;
}

.savings-preview span:last-child {
    color: var(--offer-warning);
    font-weight: 600;
}

.quick-duration-buttons {
    margin-top: 20px;
}

.quick-duration-buttons h6 {
    margin-bottom: 10px;
    color: #333;
}

.btn-quick-duration {
    background: var(--offer-border);
    border: none;
    padding: 8px 15px;
    border-radius: 20px;
    margin-right: 10px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-quick-duration:hover {
    background: var(--offer-primary);
    color: white;
}

.offer-summary {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid var(--offer-border);
    margin-top: 20px;
}

/* Estado vacío */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.empty-state h3 {
    font-size: 24px;
    color: #333;
    margin: 20px 0 10px 0;
}

.empty-state p {
    font-size: 16px;
    margin-bottom: 30px;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
}

.btn-create-first-offer {
    background: var(--offer-primary);
    color: white;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 15px 30px;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-create-first-offer:hover {
    background: #7c3aed;
    transform: translateY(-1px);
}

/* Responsive */
@media (max-width: 1024px) {
    .offers-grid {
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    }
    
    .offer-type-selection {
        grid-template-columns: 1fr;
    }
    
    .preview-content {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .offers-stats-container {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters-section {
        flex-direction: column;
        gap: 10px;
    }
    
    .search-input {
        min-width: auto;
        width: 100%;
    }
    
    .offers-grid {
        grid-template-columns: 1fr;
        padding: 15px;
    }
    
    .offer-header {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    
    .offer-discount {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .header-actions {
        flex-direction: column;
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .offers-stats-container {
        grid-template-columns: 1fr;
    }
    
    .offer-footer {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    
    .offer-quick-actions {
        justify-content: center;
    }
}

/* Animaciones */
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.offer-card {
    animation: slideIn 0.3s ease-out;
}

/* Utilidades */
.required {
    color: var(--offer-danger);
}

.text-success {
    color: var(--offer-success) !important;
}

.text-warning {
    color: var(--offer-warning) !important;
}

.text-danger {
    color: var(--offer-danger) !important;
}

.loading {
    text-align: center;
    padding: 20px;
    color: #666;
}

/* Estilos mejorados para ofertas múltiples */
.modal-xl {
    max-width: 1200px;
}

.offer-type-selection-enhanced {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.type-option-enhanced {
    border: 2px solid #e5e7eb;
    border-radius: 15px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    min-height: 180px;
}

.type-option-enhanced:hover {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.05);
    transform: translateY(-2px);
}

.type-option-enhanced.selected {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.1);
    box-shadow: 0 8px 16px rgba(139, 92, 246, 0.2);
}

.type-icon-enhanced {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(139, 92, 246, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    position: relative;
}

.multi-indicator {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--offer-warning);
    color: #333;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 14px;
}

.general-indicator {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--offer-success);
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 14px;
}

.type-content-enhanced h5 {
    margin: 0 0 8px 0;
    color: #333;
    font-weight: 600;
}

.type-content-enhanced p {
    margin: 0 0 10px 0;
    color: #666;
    font-size: 14px;
    line-height: 1.4;
}

.type-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.type-badge.simple {
    background: rgba(16, 185, 129, 0.1);
    color: var(--offer-success);
}

.type-badge.multiple {
    background: rgba(245, 158, 11, 0.1);
    color: var(--offer-warning);
}

.type-badge.general {
    background: rgba(139, 92, 246, 0.1);
    color: var(--offer-primary);
}

.type-radio-enhanced {
    position: absolute;
    top: 15px;
    right: 15px;
}

.type-radio-enhanced input {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

.target-selector-enhanced {
    margin-top: 30px;
    padding: 20px;
    background: #f8fafc;
    border-radius: 10px;
    border: 1px solid #e5e7eb;
}

.search-filter-row {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.search-input-enhanced {
    flex: 1;
    min-width: 250px;
    padding: 10px 15px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
}

.filter-select-enhanced {
    padding: 10px 15px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    min-width: 150px;
}

.bulk-actions-mini {
    display: flex;
    gap: 8px;
}

.btn-select-all,
.btn-clear-selection {
    padding: 6px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: white;
    color: #374151;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-select-all:hover {
    background: var(--offer-primary);
    color: white;
    border-color: var(--offer-primary);
}

.btn-clear-selection:hover {
    background: var(--offer-danger);
    color: white;
    border-color: var(--offer-danger);
}

.selection-counter {
    background: var(--offer-primary);
    color: white;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    margin-left: 10px;
}

.products-list-enhanced,
.drops-list-enhanced {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: white;
}

.products-grid-enhanced,
.drops-grid-enhanced {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 15px;
    max-height: 400px;
    overflow-y: auto;
    padding: 15px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: white;
}

.product-item-enhanced,
.drop-item-enhanced {
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    padding: 15px;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
    background: white;
}

.product-item-enhanced:hover,
.drop-item-enhanced:hover {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.05);
}

.product-item-enhanced.selected,
.drop-item-enhanced.selected {
    border-color: var(--offer-primary);
    background: rgba(139, 92, 246, 0.1);
}

.item-checkbox {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 18px;
    height: 18px;
}

.item-image {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    overflow: hidden;
    margin: 0 auto 10px;
    background: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.item-info-enhanced h6 {
    margin: 0 0 5px 0;
    font-size: 14px;
    font-weight: 600;
    color: #333;
    text-align: center;
}

.item-info-enhanced p {
    margin: 0;
    font-size: 12px;
    color: #666;
    text-align: center;
}

.item-price-enhanced {
    font-weight: 600;
    color: var(--offer-success);
    text-align: center;
    margin-top: 5px;
    font-size: 13px;
}

.selected-products-preview,
.selected-drops-preview {
    margin-top: 20px;
    padding: 15px;
    background: rgba(139, 92, 246, 0.05);
    border-radius: 8px;
    border: 1px solid rgba(139, 92, 246, 0.2);
}

.selected-items-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}

.selected-item-tag {
    display: flex;
    align-items: center;
    gap: 6px;
    background: var(--offer-primary);
    color: white;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 12px;
}

.selected-item-tag .remove-item {
    cursor: pointer;
    margin-left: 4px;
    font-weight: bold;
}

.general-config-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 20px;
}

.config-section h6 {
    margin-bottom: 15px;
    color: #333;
    font-weight: 600;
}

.category-selection {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 8px 0;
}

.checkbox-container input {
    width: 16px;
    height: 16px;
}

.specific-categories {
    margin-left: 20px;
    padding-left: 15px;
    border-left: 2px solid #e5e7eb;
}

.general-preview {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    margin-top: 20px;
}

.preview-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.stat-item {
    text-align: center;
    padding: 15px;
    background: #f8fafc;
    border-radius: 8px;
}

.stat-number {
    display: block;
    font-size: 24px;
    font-weight: bold;
    color: var(--offer-primary);
}

.stat-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
}

.btn-preview-products {
    background: var(--offer-secondary);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.price-preview-enhanced {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #e5e7eb;
    margin-top: 20px;
}

.preview-content-enhanced {
    display: grid;
    gap: 15px;
}

.preview-single {
    grid-template-columns: 1fr 1fr;
}

.preview-multiple {
    grid-template-columns: 1fr;
}

.preview-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    background: white;
    border-radius: 6px;
    border: 1px solid #e5e7eb;
}

.preview-total {
    background: rgba(16, 185, 129, 0.1) !important;
    border-color: var(--offer-success) !important;
    font-weight: 600;
}

.quick-duration-buttons-enhanced {
    margin-top: 20px;
}

.duration-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
}

.btn-quick-duration {
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    padding: 8px 16px;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 14px;
}

.btn-quick-duration:hover {
    background: var(--offer-primary);
    color: white;
    border-color: var(--offer-primary);
}

.offer-summary-enhanced {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #e5e7eb;
    margin-top: 20px;
}

.percentage-input-enhanced {
    position: relative;
}

.percentage-input-enhanced input {
    padding-right: 40px;
}

.percentage-symbol {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    font-weight: 600;
    color: #666;
}

/* Responsive */
@media (max-width: 1024px) {
    .modal-xl {
        max-width: 95vw;
        margin: 10px auto;
    }
    
    .offer-type-selection-enhanced {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
    
    .general-config-grid {
        grid-template-columns: 1fr;
    }
    
    .preview-stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .products-grid-enhanced,
    .drops-grid-enhanced {
        grid-template-columns: 1fr;
    }
    
    .search-filter-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .bulk-actions-mini {
        justify-content: center;
    }
    
    .duration-options {
        justify-content: center;
    }
}
</style>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar gestión de ofertas
    initializeOffersManagement();
    
    // Configurar filtros y búsqueda
    setupOffersFilters();
    
    // Configurar checkboxes para selección múltiple
    setupBulkSelection();
    
    // Inicializar contadores en tiempo real
    initializeCountdowns();
    
    // Auto-refrescar cada 30 segundos
    setInterval(updateCountdowns, 30000);
});

// Variables globales
let currentStep = 1;
let maxSteps = 3;
let selectedProducts = [];
let selectedDrops = [];
let currentOfferType = null;
let selectedTarget = null;
let selectedProductIds = [];
let selectedDropIds = [];
let allProductsData = [];
let allDropsData = [];

// Inicializar gestión de ofertas
function initializeOffersManagement() {
    console.log('Inicializando gestión de ofertas...');
    
    // Configurar modal de crear oferta
    setupCreateOfferModal();
    
    // Configurar eventos de formulario
    setupFormEvents();
}

// Configurar modal de crear oferta
function setupCreateOfferModal() {
    const modal = document.getElementById('createOfferModal');
    
    // Reset al abrir modal
    modal.addEventListener('show.bs.modal', function() {
        resetOfferForm();
    });
    
    // Configurar selección de tipo
    document.querySelectorAll('.type-option-enhanced').forEach(option => {
    option.addEventListener('click', function() {
        const type = this.getAttribute('data-type');
        selectOfferType(type);
    });
});
}

// Configurar eventos del formulario
function setupFormEvents() {
    // Búsqueda de productos
    const searchProducts = document.getElementById('searchProducts');
    if (searchProducts) {
        let searchTimeout;
        searchProducts.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchProductsForOffer(this.value);
            }, 300);
        });
    }
    
    // Búsqueda de drops
    const searchDrops = document.getElementById('searchDrops');
    if (searchDrops) {
        let searchTimeout;
        searchDrops.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchDropsForOffer(this.value);
            }, 300);
        });
    }
    
    // Cálculo en tiempo real del descuento
    const discountInput = document.getElementById('discountPercentage');
    if (discountInput) {
        discountInput.addEventListener('input', function() {
            calculatePreview();
        });
    }
    
    // Validación de fechas
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    
    if (startDate && endDate) {
        startDate.addEventListener('change', validateDates);
        endDate.addEventListener('change', validateDates);
    }
}

// Mostrar modal de crear oferta
function showCreateOfferModal() {
    const modal = new bootstrap.Modal(document.getElementById('createOfferModal'));
    modal.show();
}

// Reset del formulario
function resetOfferForm() {
    currentStep = 1;
    selectedTarget = null;
    currentOfferType = null;
    
    // Reset visual
    document.querySelectorAll('.form-step').forEach(step => {
        step.classList.remove('active');
    });
    document.getElementById('step1').classList.add('active');
    
    // Reset botones
    document.getElementById('prevStepBtn').style.display = 'none';
    document.getElementById('nextStepBtn').style.display = 'inline-block';
    document.getElementById('saveOfferBtn').style.display = 'none';
    
    // Reset form
    document.getElementById('offerForm').reset();
    
    // Limpiar selecciones
    document.querySelectorAll('.type-option').forEach(option => {
        option.classList.remove('selected');
    });
    
    document.querySelectorAll('.target-selector').forEach(selector => {
        selector.style.display = 'none';
    });
    
    // Establecer fecha mínima como ahora
    const now = new Date();
    const localDateTime = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    document.getElementById('startDate').value = localDateTime;
    
    // Establecer fecha de fin por defecto (24 horas después)
    const tomorrow = new Date(now.getTime() + 24 * 60 * 60 * 1000);
    const tomorrowDateTime = new Date(tomorrow.getTime() - tomorrow.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    document.getElementById('endDate').value = tomorrowDateTime;
}

// Seleccionar tipo de oferta

function selectOfferType(type) {
    currentOfferType = type;
    
    // Limpiar selecciones anteriores
    selectedProductIds = [];
    selectedDropIds = [];
    selectedTarget = null;
    
    // Actualizar visual
    document.querySelectorAll('.type-option-enhanced').forEach(option => {
        option.classList.remove('selected');
    });
    
    document.querySelector(`[data-type="${type}"]`).classList.add('selected');
    
    // Marcar radio button
    const radioMap = {
        'product': 'typeProduct',
        'drop': 'typeDrop',
        'multiple_products': 'typeMultipleProducts',
        'multiple_drops': 'typeMultipleDrops',
        'general': 'typeGeneral'
    };
    
    document.getElementById(radioMap[type]).checked = true;
    
    // Ocultar todos los selectores
    document.querySelectorAll('.target-selector-enhanced').forEach(selector => {
        selector.style.display = 'none';
    });
    
    // Mostrar selector correspondiente
    const selectorMap = {
        'product': 'productSelector',
        'drop': 'dropSelector',
        'multiple_products': 'multipleProductsSelector',
        'multiple_drops': 'multipleDropsSelector',
        'general': 'generalOfferSelector'
    };
    
    const selectorId = selectorMap[type];
    if (selectorId) {
        document.getElementById(selectorId).style.display = 'block';
        
        // Cargar datos según el tipo
        switch(type) {
            case 'product':
                loadProductsForOffer();
                break;
            case 'drop':
                loadDropsForOffer();
                break;
            case 'multiple_products':
                loadProductsForMultipleOffer();
                break;
            case 'multiple_drops':
                loadDropsForMultipleOffer();
                break;
            case 'general':
                updateGeneralOfferPreview();
                break;
        }
    }
}
// Cargar productos para oferta
function loadProductsForOffer() {
    const container = document.getElementById('productsList');
    container.innerHTML = '<div class="loading">Cargando productos...</div>';
    
    fetch('index.php?controller=product&action=getIndependentProducts')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedProducts = data.products;
                renderProductsList(selectedProducts);
            } else {
                container.innerHTML = '<div class="text-danger">Error al cargar productos</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="text-danger">Error de conexión</div>';
        });
}

// Cargar productos para oferta múltiple
function loadProductsForMultipleOffer() {
    const container = document.getElementById('multipleProductsList');
    container.innerHTML = '<div class="loading">Cargando productos...</div>';
    
    fetch('index.php?controller=product&action=getProductsForMultipleOffer')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allProductsData = data.products;
                renderMultipleProductsList(allProductsData);
            } else {
                container.innerHTML = '<div class="text-danger">Error al cargar productos</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="text-danger">Error de conexión</div>';
        });
}
// Renderizar lista de productos múltiples
function renderMultipleProductsList(products) {
    const container = document.getElementById('multipleProductsList');
    
    if (products.length === 0) {
        container.innerHTML = '<div class="text-muted">No hay productos disponibles</div>';
        return;
    }
    
    const html = products.map(product => `
        <div class="product-item-enhanced" data-product-id="${product.id}">
            <input type="checkbox" class="item-checkbox" value="${product.id}" 
                   onchange="toggleProductSelection(${product.id})"
                   ${selectedProductIds.includes(product.id) ? 'checked' : ''}>
            
            <div class="item-image">
                ${product.primary_image ? 
                    `<img src="${product.primary_image}" alt="${product.name}">` :
                    `<img src="public/icons/agregar-producto.png" alt="Sin imagen" style="width: 30px; height: 30px; opacity: 0.5;">`
                }
            </div>
            
            <div class="item-info-enhanced">
                <h6>${product.name}</h6>
                <p>${product.category_name || 'Sin categoría'}</p>
                <div class="item-price-enhanced">$${new Intl.NumberFormat('es-CO').format(product.price)}</div>
            </div>
        </div>
    `).join('');
    
    container.innerHTML = html;
    updateProductSelectionCounter();
}
// Renderizar lista de productos
function renderProductsList(products) {
    const container = document.getElementById('productsList');
    
    if (products.length === 0) {
        container.innerHTML = '<div class="text-muted">No hay productos disponibles</div>';
        return;
    }
    
    const html = products.map(product => `
        <div class="product-item" onclick="selectProduct(${product.id})">
            <div class="item-info">
                <h6>${product.name}</h6>
                <p>${product.category_name || 'Sin categoría'}</p>
            </div>
            <div class="item-price">$${new Intl.NumberFormat('es-CO').format(product.current_price || product.price)}</div>
        </div>
    `).join('');
    
    container.innerHTML = html;
}

// Cargar drops para oferta
function loadDropsForOffer() {
    const container = document.getElementById('dropsList');
    container.innerHTML = '<div class="loading">Cargando drops...</div>';
    
    // Aquí deberías hacer una llamada AJAX para obtener los drops
    // Por ahora simulamos con los datos existentes
    fetch('index.php?controller=product&action=getDropsForOffer')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedDrops = data.drops;
                renderDropsList(selectedDrops);
            } else {
                // Fallback: usar drops de la página actual
                renderDropsList([]);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="text-danger">Error de conexión</div>';
        });
}

// Renderizar lista de drops
function renderDropsList(drops) {
    const container = document.getElementById('dropsList');
    
    if (drops.length === 0) {
        container.innerHTML = '<div class="text-muted">No hay drops disponibles</div>';
        return;
    }
    
    const html = drops.map(drop => `
        <div class="drop-item" onclick="selectDrop(${drop.id})">
            <div class="item-info">
                <h6>${drop.drop_name}</h6>
                <p>${drop.category_name || 'Sin categoría'} • ${drop.product_count || 0} productos</p>
            </div>
            <div class="item-price">${drop.product_count || 0} items</div>
        </div>
    `).join('');
    
    container.innerHTML = html;
}

// Seleccionar producto
function selectProduct(productId) {
    const product = selectedProducts.find(p => p.id == productId);
    if (!product) return;
    
    selectedTarget = product;
    document.getElementById('selectedProductId').value = productId;
    
    // Actualizar visual
    document.querySelectorAll('.product-item').forEach(item => {
        item.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    console.log('Producto seleccionado:', product);
}
// Toggle selección de producto
function toggleProductSelection(productId) {
    const index = selectedProductIds.indexOf(productId);
    
    if (index > -1) {
        selectedProductIds.splice(index, 1);
    } else {
        selectedProductIds.push(productId);
    }
    
    updateProductSelectionDisplay();
    updateProductSelectionCounter();
}
// Actualizar contador de selección
function updateProductSelectionCounter() {
    const counter = document.getElementById('selectedProductsCount');
    counter.textContent = `${selectedProductIds.length} seleccionados`;
}

// Actualizar preview de productos seleccionados
function updateSelectedProductsPreview() {
    const preview = document.getElementById('selectedProductsPreview');
    const itemsList = document.getElementById('selectedProductsItems');
    
    if (selectedProductIds.length === 0) {
        preview.style.display = 'none';
        return;
    }
    
    preview.style.display = 'block';
    
    const selectedProducts = allProductsData.filter(p => selectedProductIds.includes(p.id));
    
    const html = selectedProducts.map(product => `
        <div class="selected-item-tag">
            ${product.name}
            <span class="remove-item" onclick="toggleProductSelection(${product.id})">×</span>
        </div>
    `).join('');
    
    itemsList.innerHTML = html;
}
// Seleccionar todos los productos visibles
function selectAllVisibleProducts() {
    const visibleItems = document.querySelectorAll('.product-item-enhanced:not([style*="display: none"])');
    
    visibleItems.forEach(item => {
        const productId = parseInt(item.getAttribute('data-product-id'));
        if (!selectedProductIds.includes(productId)) {
            selectedProductIds.push(productId);
        }
    });
    
    updateProductSelectionDisplay();
    updateProductSelectionCounter();
}

// Limpiar selección de productos
function clearProductSelection() {
    selectedProductIds = [];
    updateProductSelectionDisplay();
    updateProductSelectionCounter();
}
// Funciones similares para drops múltiples...
function loadDropsForMultipleOffer() {
    const container = document.getElementById('multipleDropsList');
    container.innerHTML = '<div class="loading">Cargando drops...</div>';
    
    fetch('index.php?controller=product&action=getDropsForMultipleOffer')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allDropsData = data.drops;
                renderMultipleDropsList(allDropsData);
            } else {
                container.innerHTML = '<div class="text-danger">Error al cargar drops</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<div class="text-danger">Error de conexión</div>';
        });
}

function renderMultipleDropsList(drops) {
    const container = document.getElementById('multipleDropsList');
    
    if (drops.length === 0) {
        container.innerHTML = '<div class="text-muted">No hay drops disponibles</div>';
        return;
    }
    
    const html = drops.map(drop => `
        <div class="drop-item-enhanced" data-drop-id="${drop.id}">
            <input type="checkbox" class="item-checkbox" value="${drop.id}" 
                   onchange="toggleDropSelection(${drop.id})"
                   ${selectedDropIds.includes(drop.id) ? 'checked' : ''}>
            
            <div class="item-image">
                ${drop.image ? 
                    `<img src="${drop.image}" alt="${drop.drop_name}">` :
                    `<img src="public/icons/logotipo-de-dropbox.png" alt="Sin imagen" style="width: 30px; height: 30px; opacity: 0.5;">`
                }
            </div>
            
            <div class="item-info-enhanced">
                <h6>${drop.drop_name}</h6>
                <p>${drop.category_name || 'Sin categoría'}</p>
                <div class="item-price-enhanced">${drop.product_count || 0} productos</div>
            </div>
        </div>
    `).join('');
    
    container.innerHTML = html;
    updateDropSelectionCounter();
}

function toggleDropSelection(dropId) {
    const index = selectedDropIds.indexOf(dropId);
    
    if (index > -1) {
        selectedDropIds.splice(index, 1);
    } else {
        selectedDropIds.push(dropId);
    }
    
    updateDropSelectionDisplay();
    updateDropSelectionCounter();
}

function updateDropSelectionDisplay() {
    document.querySelectorAll('.drop-item-enhanced').forEach(item => {
        const dropId = parseInt(item.getAttribute('data-drop-id'));
        const checkbox = item.querySelector('.item-checkbox');
        const isSelected = selectedDropIds.includes(dropId);
        
        checkbox.checked = isSelected;
        
        if (isSelected) {
            item.classList.add('selected');
        } else {
            item.classList.remove('selected');
        }
    });
    
    updateSelectedDropsPreview();
}

function updateDropSelectionCounter() {
    const counter = document.getElementById('selectedDropsCount');
    counter.textContent = `${selectedDropIds.length} seleccionados`;
}

function updateSelectedDropsPreview() {
    const preview = document.getElementById('selectedDropsPreview');
    const itemsList = document.getElementById('selectedDropsItems');
    
    if (selectedDropIds.length === 0) {
        preview.style.display = 'none';
        return;
    }
    
    preview.style.display = 'block';
    
    const selectedDrops = allDropsData.filter(d => selectedDropIds.includes(d.id));
    
    const html = selectedDrops.map(drop => `
        <div class="selected-item-tag">
            ${drop.drop_name}
            <span class="remove-item" onclick="toggleDropSelection(${drop.id})">×</span>
        </div>
    `).join('');
    
    itemsList.innerHTML = html;
}

function selectAllVisibleDrops() {
    const visibleItems = document.querySelectorAll('.drop-item-enhanced:not([style*="display: none"])');
    
    visibleItems.forEach(item => {
        const dropId = parseInt(item.getAttribute('data-drop-id'));
        if (!selectedDropIds.includes(dropId)) {
            selectedDropIds.push(dropId);
        }
    });
    
    updateDropSelectionDisplay();
    updateDropSelectionCounter();
}

function clearDropSelection() {
    selectedDropIds = [];
    updateDropSelectionDisplay();
    updateDropSelectionCounter();
}

// Funciones para oferta general
function toggleAllCategories() {
    const allCategoriesCheckbox = document.getElementById('allCategories');
    const specificCategories = document.getElementById('specificCategories');
    const categoryCheckboxes = document.querySelectorAll('input[name="category_ids[]"]');
    
    if (allCategoriesCheckbox.checked) {
        specificCategories.style.display = 'none';
        categoryCheckboxes.forEach(cb => cb.checked = false);
    } else {
        specificCategories.style.display = 'block';
    }
    
    updateGeneralOfferPreview();
}

function updateGeneralOfferPreview() {
    // Implementar preview de oferta general
    // Por ahora solo actualizar los contadores básicos
    document.getElementById('generalProductCount').textContent = '0';
    document.getElementById('generalCategoryCount').textContent = '0';
    document.getElementById('generalAvgPrice').textContent = '$0';
}

function previewGeneralProducts() {
    showMessage('Vista previa de productos en desarrollo', 'info');
}
// Actualizar display de selección de productos
function updateProductSelectionDisplay() {
    // Actualizar checkboxes
    document.querySelectorAll('.product-item-enhanced').forEach(item => {
        const productId = parseInt(item.getAttribute('data-product-id'));
        const checkbox = item.querySelector('.item-checkbox');
        const isSelected = selectedProductIds.includes(productId);
        
        checkbox.checked = isSelected;
        
        if (isSelected) {
            item.classList.add('selected');
        } else {
            item.classList.remove('selected');
        }
    });
    
    // Actualizar preview de seleccionados
    updateSelectedProductsPreview();
}
// Seleccionar drop
function selectDrop(dropId) {
    const drop = selectedDrops.find(d => d.id == dropId);
    if (!drop) return;
    
    selectedTarget = drop;
    document.getElementById('selectedDropId').value = dropId;
    
    // Actualizar visual
    document.querySelectorAll('.drop-item').forEach(item => {
        item.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    console.log('Drop seleccionado:', drop);
}

// Búsqueda de productos
function searchProductsForOffer(searchTerm) {
    if (!selectedProducts) return;
    
    const filtered = selectedProducts.filter(product => 
        product.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
        (product.description && product.description.toLowerCase().includes(searchTerm.toLowerCase()))
    );
    
    renderProductsList(filtered);
}

// Búsqueda de drops
function searchDropsForOffer(searchTerm) {
    if (!selectedDrops) return;
    
    const filtered = selectedDrops.filter(drop => 
        drop.drop_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
        (drop.description && drop.description.toLowerCase().includes(searchTerm.toLowerCase()))
    );
    
    renderDropsList(filtered);
}

// Navegación entre pasos
function nextStep() {
    if (!validateCurrentStep()) return;
    
    if (currentStep < maxSteps) {
        currentStep++;
        updateStepDisplay();
        
        if (currentStep === 2) {
            // Preparar paso 2: mostrar preview del cálculo
            updateOfferPreview();
        } else if (currentStep === 3) {
            // Preparar paso 3: generar resumen
            generateOfferSummary();
        }
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        updateStepDisplay();
    }
}

// Actualizar display de pasos
function updateStepDisplay() {
    // Ocultar todos los pasos
    document.querySelectorAll('.form-step').forEach(step => {
        step.classList.remove('active');
    });
    
    // Mostrar paso actual
    document.getElementById(`step${currentStep}`).classList.add('active');
    
    // Actualizar botones
    document.getElementById('prevStepBtn').style.display = currentStep > 1 ? 'inline-block' : 'none';
    document.getElementById('nextStepBtn').style.display = currentStep < maxSteps ? 'inline-block' : 'none';
    document.getElementById('saveOfferBtn').style.display = currentStep === maxSteps ? 'inline-block' : 'none';
    
    // Actualizar título del modal
    const titles = {
        1: 'Nueva Oferta - Seleccionar Target',
        2: 'Nueva Oferta - Configurar Descuento',
        3: 'Nueva Oferta - Programar Duración'
    };
    
    document.getElementById('offerModalTitle').innerHTML = `
        <img src="public/icons/celebracion.png" alt="Oferta" style="width: 20px; height: 20px; margin-right: 8px;">
        ${titles[currentStep]}
    `;
}

// Validación mejorada para paso actual
function validateCurrentStep() {
    switch (currentStep) {
        case 1:
            if (!currentOfferType) {
                showMessage('Por favor, selecciona el tipo de oferta', 'warning');
                return false;
            }
            
            switch (currentOfferType) {
                case 'product':
                    if (!document.getElementById('selectedProductId').value) {
                        showMessage('Por favor, selecciona un producto', 'warning');
                        return false;
                    }
                    break;
                    
                case 'drop':
                    if (!document.getElementById('selectedDropId').value) {
                        showMessage('Por favor, selecciona un drop', 'warning');
                        return false;
                    }
                    break;
                    
                case 'multiple_products':
                    if (selectedProductIds.length === 0) {
                        showMessage('Por favor, selecciona al menos un producto', 'warning');
                        return false;
                    }
                    break;
                    
                case 'multiple_drops':
                    if (selectedDropIds.length === 0) {
                        showMessage('Por favor, selecciona al menos un drop', 'warning');
                        return false;
                    }
                    break;
                    
                case 'general':
                    // Las ofertas generales siempre son válidas
                    break;
            }
            return true;
            
        case 2:
            const title = document.getElementById('offerTitle').value.trim();
            const discount = parseFloat(document.getElementById('discountPercentage').value);
            
            if (!title) {
                showMessage('Por favor, ingresa un título para la oferta', 'warning');
                return false;
            }
            
            if (!discount || discount < 1 || discount > 90) {
                showMessage('El descuento debe estar entre 1% y 90%', 'warning');
                return false;
            }
            
            return true;
            
        case 3:
            return validateDates();
            
        default:
            return true;
    }
}

// Validar fechas
function validateDates() {
    const startDate = new Date(document.getElementById('startDate').value);
    const endDate = new Date(document.getElementById('endDate').value);
    const now = new Date();
    
    if (startDate < now) {
        showMessage('La fecha de inicio no puede ser en el pasado', 'warning');
        return false;
    }
    
    if (endDate <= startDate) {
        showMessage('La fecha de fin debe ser posterior a la fecha de inicio', 'warning');
        return false;
    }
    
    return true;
}

// Actualizar preview de la oferta
function updateOfferPreview() {
    calculatePreview();
}

// Calcular preview del descuento
function calculatePreview() {
    if (!selectedTarget) return;
    
    const discount = parseFloat(document.getElementById('discountPercentage').value) || 0;
    const originalPrice = selectedTarget.current_price || selectedTarget.price || 0;
    
    if (discount > 0 && originalPrice > 0) {
        const discountAmount = (originalPrice * discount) / 100;
        const finalPrice = originalPrice - discountAmount;
        
        // Redondeo lógico colombiano
        const roundedFinalPrice = roundToColombian(finalPrice);
        const actualSavings = originalPrice - roundedFinalPrice;
        
        // Mostrar preview
        document.getElementById('originalPriceDisplay').textContent = '$' + new Intl.NumberFormat('es-CO').format(originalPrice);
        document.getElementById('discountAmountDisplay').textContent = '-$' + new Intl.NumberFormat('es-CO').format(discountAmount);
        document.getElementById('finalPriceDisplay').textContent = '$' + new Intl.NumberFormat('es-CO').format(roundedFinalPrice);
        document.getElementById('savingsDisplay').textContent = '$' + new Intl.NumberFormat('es-CO').format(actualSavings);
        
        document.getElementById('pricePreview').style.display = 'block';
    } else {
        document.getElementById('pricePreview').style.display = 'none';
    }
}

// Redondeo lógico para pesos colombianos
function roundToColombian(price) {
    if (price >= 10000) {
        return Math.round(price / 100) * 100;
    }
    
    if (price >= 1000) {
        return Math.round(price / 50) * 50;
    }
    
    return Math.round(price / 10) * 10;
}

// Establecer duración rápida
function setQuickDuration(hours) {
    const startDate = new Date(document.getElementById('startDate').value || new Date());
    const endDate = new Date(startDate.getTime() + hours * 60 * 60 * 1000);
    
    const endDateTime = new Date(endDate.getTime() - endDate.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    document.getElementById('endDate').value = endDateTime;
    
    validateDates();
    generateOfferSummary();
}

// Generar resumen de la oferta
function generateOfferSummary() {
    if (!selectedTarget) return;
    
    const title = document.getElementById('offerTitle').value;
    const discount = document.getElementById('discountPercentage').value;
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const description = document.getElementById('offerDescription').value;
    
    const targetName = currentOfferType === 'product' ? selectedTarget.name : selectedTarget.drop_name;
    const targetType = currentOfferType === 'product' ? 'Producto' : 'Drop';
    
    const originalPrice = selectedTarget.current_price || selectedTarget.price || 0;
    const finalPrice = roundToColombian(originalPrice * (1 - discount / 100));
    
    const summaryHtml = `
        <h5>Resumen de la Oferta</h5>
        <div class="summary-grid">
            <div class="summary-item">
                <strong>Título:</strong> ${title}
            </div>
            <div class="summary-item">
                <strong>Tipo:</strong> ${targetType}
            </div>
            <div class="summary-item">
                <strong>Aplica a:</strong> ${targetName}
            </div>
            <div class="summary-item">
                <strong>Descuento:</strong> ${discount}%
            </div>
            <div class="summary-item">
                <strong>Precio original:</strong> $${new Intl.NumberFormat('es-CO').format(originalPrice)}
            </div>
            <div class="summary-item">
                <strong>Precio con descuento:</strong> $${new Intl.NumberFormat('es-CO').format(finalPrice)}
            </div>
            <div class="summary-item">
                <strong>Inicio:</strong> ${new Date(startDate).toLocaleString('es-CO')}
            </div>
            <div class="summary-item">
                <strong>Fin:</strong> ${new Date(endDate).toLocaleString('es-CO')}
            </div>
            ${description ? `<div class="summary-item"><strong>Descripción:</strong> ${description}</div>` : ''}
        </div>
    `;
    
    document.getElementById('offerSummary').innerHTML = summaryHtml;
}

// Función mejorada para guardar oferta
function saveOffer() {
    if (!validateCurrentStep()) return;
    
    const formData = new FormData();
    
    // Datos básicos
    formData.append('title', document.getElementById('offerTitle').value);
    formData.append('description', document.getElementById('offerDescription').value);
    formData.append('discount_percentage', document.getElementById('discountPercentage').value);
    formData.append('start_date', document.getElementById('startDate').value);
    formData.append('end_date', document.getElementById('endDate').value);
    formData.append('offer_type', currentOfferType);
    
    // Datos específicos según el tipo
    switch (currentOfferType) {
        case 'product':
            formData.append('product_id', document.getElementById('selectedProductId').value);
            break;
            
        case 'drop':
            formData.append('drop_id', document.getElementById('selectedDropId').value);
            break;
            
        case 'multiple_products':
            selectedProductIds.forEach(id => {
                formData.append('product_ids[]', id);
            });
            break;
            
        case 'multiple_drops':
            selectedDropIds.forEach(id => {
                formData.append('drop_ids[]', id);
            });
            break;
            
        case 'general':
            const allCategories = document.getElementById('allCategories').checked;
            if (!allCategories) {
                const selectedCategories = Array.from(document.querySelectorAll('input[name="category_ids[]"]:checked'))
                    .map(cb => cb.value);
                selectedCategories.forEach(id => {
                    formData.append('category_ids[]', id);
                });
            }
            
            formData.append('include_independent', 
                document.querySelector('input[name="include_independent"]').checked ? '1' : '0');
            formData.append('include_drops', 
                document.querySelector('input[name="include_drops"]').checked ? '1' : '0');
            break;
    }
    
    // Deshabilitar botón
    const saveBtn = document.getElementById('saveOfferBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<div class="spinner-small"></div> Creando...';
    
    fetch('index.php?controller=product&action=createOffer', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showMessage('Oferta creada exitosamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('createOfferModal')).hide();
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showMessage(data.message || 'Error al crear oferta', 'warning');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error de conexión al crear oferta. Verifica que el servidor esté respondiendo correctamente.', 'warning');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
}
// Configurar filtros de ofertas
function setupOffersFilters() {
    const searchInput = document.getElementById('searchOffers');
    const statusFilter = document.getElementById('filterStatus');
    const typeFilter = document.getElementById('filterType');
    const sortSelect = document.getElementById('sortOffers');
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyOffersFilters();
            }, 300);
        });
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', applyOffersFilters);
    }
    
    if (typeFilter) {
        typeFilter.addEventListener('change', applyOffersFilters);
    }
    
    if (sortSelect) {
        sortSelect.addEventListener('change', applyOffersFilters);
    }
}

// Aplicar filtros de ofertas
function applyOffersFilters() {
    const searchTerm = document.getElementById('searchOffers')?.value.toLowerCase() || '';
    const statusFilter = document.getElementById('filterStatus')?.value || '';
    const typeFilter = document.getElementById('filterType')?.value || '';
    const sortOption = document.getElementById('sortOffers')?.value || 'newest';
    
    const offerCards = document.querySelectorAll('.offer-card');
    let visibleCards = [];
    
    offerCards.forEach(card => {
        const offerTitle = card.querySelector('.offer-title')?.textContent.toLowerCase() || '';
        const targetName = card.querySelector('.target-name')?.textContent.toLowerCase() || '';
        const status = card.getAttribute('data-status') || '';
        const type = card.getAttribute('data-type') || '';
        
        const matchesSearch = !searchTerm || 
            offerTitle.includes(searchTerm) || 
            targetName.includes(searchTerm);
        
        const matchesStatus = !statusFilter || status === statusFilter;
        const matchesType = !typeFilter || type === typeFilter;
        
        if (matchesSearch && matchesStatus && matchesType) {
            card.style.display = 'block';
            visibleCards.push(card);
        } else {
            card.style.display = 'none';
        }
    });
    
    // Aplicar ordenamiento
    sortOffers(visibleCards, sortOption);
}

// Ordenar ofertas
function sortOffers(cards, sortOption) {
    const container = document.getElementById('offersContainer');
    if (!container) return;
    
    const sortedCards = [...cards].sort((a, b) => {
        switch (sortOption) {
            case 'newest':
                // Ordenar por fecha de creación (más recientes primero)
                return new Date(b.querySelector('.created-date')?.textContent.split(': ')[1]) - 
                       new Date(a.querySelector('.created-date')?.textContent.split(': ')[1]);
                
            case 'ending_soon':
                const aEndDate = a.querySelector('[data-end-date]')?.getAttribute('data-end-date');
                const bEndDate = b.querySelector('[data-end-date]')?.getAttribute('data-end-date');
                if (!aEndDate || !bEndDate) return 0;
                return new Date(aEndDate) - new Date(bEndDate);
                
            case 'highest_discount':
                const aDiscount = parseFloat(a.querySelector('.discount-badge')?.textContent.replace('%', '').replace(' OFF', '')) || 0;
                const bDiscount = parseFloat(b.querySelector('.discount-badge')?.textContent.replace('%', '').replace(' OFF', '')) || 0;
                return bDiscount - aDiscount;
                
            case 'lowest_discount':
                const aDiscountLow = parseFloat(a.querySelector('.discount-badge')?.textContent.replace('%', '').replace(' OFF', '')) || 0;
                const bDiscountLow = parseFloat(b.querySelector('.discount-badge')?.textContent.replace('%', '').replace(' OFF', '')) || 0;
                return aDiscountLow - bDiscountLow;
                
            default:
                return 0;
        }
    });
    
    // Reordenar en el DOM
    sortedCards.forEach(card => {
        container.appendChild(card);
    });
}

// Limpiar filtros
function clearOffersFilters() {
    document.getElementById('searchOffers').value = '';
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterType').value = '';
    document.getElementById('sortOffers').value = 'newest';
    
    applyOffersFilters();
}

// Configurar selección múltiple
function setupBulkSelection() {
    const checkboxes = document.querySelectorAll('.offer-select');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateBulkSelection();
        });
    });
}

// Actualizar selección múltiple
function updateBulkSelection() {
    const checkboxes = document.querySelectorAll('.offer-select');
    const selectedCheckboxes = document.querySelectorAll('.offer-select:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    const count = selectedCheckboxes.length;
    
    if (count > 0) {
        bulkActions.style.display = 'flex';
        selectedCount.textContent = `${count} oferta${count !== 1 ? 's' : ''} seleccionada${count !== 1 ? 's' : ''}`;
    } else {
        bulkActions.style.display = 'none';
    }
}

// Acciones masivas
function bulkActivateOffers() {
    const selectedOffers = getSelectedOffers();
    if (selectedOffers.length === 0) return;
    
    if (confirm(`¿Activar ${selectedOffers.length} oferta(s)?`)) {
        bulkToggleOffers(selectedOffers, 1);
    }
}

function bulkDeactivateOffers() {
    const selectedOffers = getSelectedOffers();
    if (selectedOffers.length === 0) return;
    
    if (confirm(`¿Desactivar ${selectedOffers.length} oferta(s)?`)) {
        bulkToggleOffers(selectedOffers, 0);
    }
}

function bulkDeleteOffers() {
    const selectedOffers = getSelectedOffers();
    if (selectedOffers.length === 0) return;
    
    if (confirm(`¿Eliminar ${selectedOffers.length} oferta(s)? Esta acción no se puede deshacer.`)) {
        // Implementar eliminación masiva
        selectedOffers.forEach(offerId => {
            deleteOfferById(offerId);
        });
    }
}

// Obtener ofertas seleccionadas
function getSelectedOffers() {
    const selectedCheckboxes = document.querySelectorAll('.offer-select:checked');
    return Array.from(selectedCheckboxes).map(checkbox => checkbox.value);
}

// Toggle masivo de ofertas
function bulkToggleOffers(offerIds, isActive) {
    const promises = offerIds.map(offerId => {
        return fetch('index.php?controller=product&action=toggleOffer', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `offer_id=${offerId}&is_active=${isActive}`
        });
    });
    
    Promise.all(promises)
        .then(responses => Promise.all(responses.map(r => r.json())))
        .then(results => {
            const successful = results.filter(r => r.success).length;
            if (successful > 0) {
                showMessage(`${successful} oferta(s) actualizadas exitosamente`, 'success');
                setTimeout(() => window.location.reload(), 1500);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error al actualizar ofertas', 'warning');
        });
}

// Menú de acciones de oferta
function toggleOfferMenu(offerId) {
    const menu = document.getElementById(`offerMenu${offerId}`);
    
    // Cerrar otros menús
    document.querySelectorAll('.offer-menu').forEach(m => {
        if (m !== menu) {
            m.classList.remove('show');
        }
    });
    
    menu.classList.toggle('show');
}

// Cerrar menús al hacer click fuera
document.addEventListener('click', function(e) {
    if (!e.target.closest('.offer-actions-menu')) {
        document.querySelectorAll('.offer-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    }
});

// Toggle estado de oferta
function toggleOfferStatus(offerId, isActive) {
    fetch('index.php?controller=product&action=toggleOffer', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `offer_id=${offerId}&is_active=${isActive}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showMessage(data.message, 'warning');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error al actualizar oferta', 'warning');
    });
}

// Editar oferta
function editOffer(offerId) {
    // Implementar edición de oferta
    showMessage('Funcionalidad de edición en desarrollo', 'info');
}

// Duplicar oferta
function duplicateOffer(offerId) {
    // Implementar duplicación de oferta
    showMessage('Funcionalidad de duplicación en desarrollo', 'info');
}

// Eliminar oferta
function deleteOffer(offerId, offerTitle) {
    document.getElementById('deleteOfferName').textContent = offerTitle;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteOfferModal'));
    modal.show();
    
    document.getElementById('confirmDeleteOffer').onclick = function() {
        deleteOfferById(offerId);
        modal.hide();
    };
}

// Eliminar oferta por ID
function deleteOfferById(offerId) {
    fetch('index.php?controller=product&action=deleteOffer', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `offer_id=${offerId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showMessage(data.message, 'warning');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error al eliminar oferta', 'warning');
    });
}

// Inicializar contadores en tiempo real
function initializeCountdowns() {
    updateCountdowns();
}

// Actualizar contadores
function updateCountdowns() {
    const countdowns = document.querySelectorAll('.countdown');
    
    countdowns.forEach(countdown => {
        const endDate = countdown.getAttribute('data-end-date');
        const startDate = countdown.getAttribute('data-start-date');
        const textElement = countdown.querySelector('.countdown-text');
        
        if (endDate) {
            const timeLeft = getTimeRemaining(endDate);
            textElement.textContent = timeLeft;
        } else if (startDate) {
            const timeUntilStart = getTimeRemaining(startDate);
            textElement.textContent = timeUntilStart;
        }
    });
}

// Calcular tiempo restante
function getTimeRemaining(targetDate) {
    const now = new Date().getTime();
    const target = new Date(targetDate).getTime();
    const difference = target - now;
    
    if (difference <= 0) {
        return 'Expirado';
    }
    
    const days = Math.floor(difference / (1000 * 60 * 60 * 24));
    const hours = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
    
    if (days > 0) {
        return `${days}d ${hours}h`;
    } else if (hours > 0) {
        return `${hours}h ${minutes}m`;
    } else {
        return `${minutes}m`;
    }
}

// Función auxiliar para mostrar mensajes
function showMessage(message, type) {
    if (typeof systemMessages !== 'undefined') {
        switch(type) {
            case 'success':
                systemMessages.showSuccess(message);
                break;
            case 'warning':
                systemMessages.showWarning(message);
                break;
            case 'info':
                systemMessages.showSuccess(message, false);
                break;
            default:
                systemMessages.showSuccess(message);
        }
    } else {
        alert(message);
    }
}

console.log('Sistema de gestión de ofertas cargado correctamente');
</script>