<?php
/**
 * Vista del Catálogo - Muestra todos los productos y drops
 * Ubicación: views/product/catalog.php
 */
?>

<div class="catalog-container">
    <!-- Header del catálogo -->
    <div class="catalog-header">
        <h1>Catálogo</h1>
        <button class="filter-btn" id="filterToggle">
            <img src="public/icons/filtrar.png" alt="Filtrar">
            Filtrar
        </button>
    </div>

    <!-- Panel de filtros -->
    <div class="filters-panel" id="filtersPanel" style="display: none;">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="catalog">
            <input type="hidden" name="apply_filters" value="1">
            
            <div class="filter-group">
                <label for="category">Categoría</label>
                <select name="category" id="category">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="type">Tipo</label>
                <select name="type" id="type">
                    <option value="">Todos</option>
                    <option value="drops" <?php echo (isset($_GET['type']) && $_GET['type'] == 'drops') ? 'selected' : ''; ?>>Drops</option>
                    <option value="independent" <?php echo (isset($_GET['type']) && $_GET['type'] == 'independent') ? 'selected' : ''; ?>>Productos Independientes</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="price_range">Rango de Precio</label>
                <div class="price-inputs">
                    <input type="number" name="price_min" placeholder="Mín" value="<?php echo $_GET['price_min'] ?? ''; ?>">
                    <input type="number" name="price_max" placeholder="Máx" value="<?php echo $_GET['price_max'] ?? ''; ?>">
                </div>
            </div>

            <div class="filter-group">
                <label>
                    <input type="checkbox" name="featured" <?php echo isset($_GET['featured']) ? 'checked' : ''; ?>>
                    Solo destacados
                </label>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-apply-filters">Aplicar Filtros</button>
                <a href="index.php?controller=product&action=catalog" class="btn-clear-filters">Limpiar</a>
            </div>
        </form>
    </div>

    <!-- Contenedor principal -->
    <div class="catalog-content">
        <?php if (!empty($activeDrops)): ?>
            <!-- Sección de Drops -->
            <section class="drops-section">
                <h2>Colecciones Especiales (Drops)</h2>
                <div class="drops-grid">
                    <?php foreach ($activeDrops as $drop): ?>
                        <div class="drop-card">
                            <div class="drop-image">
                                <?php if ($drop['image']): ?>
                                    <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($drop['drop_name']); ?>">
                                <?php else: ?>
                                    <div class="drop-placeholder" style="background: linear-gradient(135deg, #9b4dca, #6a1b99);">
                                        <span><?php echo substr($drop['drop_name'], 0, 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($drop['current_discount'] > 0): ?>
                                    <div class="discount-badge">
                                        -<?php echo $drop['current_discount']; ?>%
                                    </div>
                                <?php endif; ?>
                                
                                <div class="drop-category-badge">
                                    <?php echo htmlspecialchars($drop['category_name']); ?>
                                </div>
                            </div>
                            
                            <div class="drop-info">
                                <h3><?php echo htmlspecialchars($drop['drop_name']); ?></h3>
                                <p class="drop-description">
                                    <?php echo htmlspecialchars(substr($drop['description'], 0, 100)); ?>...
                                </p>
                                
                                <div class="drop-stats">
                                    <span class="product-count"><?php echo $drop['product_count']; ?> productos</span>
                                    <?php if ($drop['min_price'] && $drop['max_price']): ?>
                                        <span class="price-range">
                                            COP <?php echo number_format($drop['min_price'], 0); ?> - 
                                            <?php echo number_format($drop['max_price'], 0); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="drop-actions">
                                    <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                                       class="btn-view-drop">Ver Colección</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Sección de Productos Independientes -->
        <section class="products-section">
            <h2>Productos Independientes</h2>
            <?php if (!empty($products)): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <!-- Tarjeta de Producto - Nuevo Diseño -->
<div class="modern-product-card" data-product-id="<?php echo $product['id']; ?>">
    <!-- Imagen del producto -->
    <div class="product-image-container">
        <?php if ($product['primary_image']): ?>
            <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 class="product-main-image">
        <?php else: ?>
            <div class="product-no-image">
                <i class="fas fa-image"></i>
                <span>Sin imagen</span>
            </div>
        <?php endif; ?>
        
        <!-- Badge de descuento (si aplica) -->
        <?php if (isset($product['current_discount']) && $product['current_discount'] > 0): ?>
            <div class="product-discount-badge">
                -<?php echo $product['current_discount']; ?>%
            </div>
        <?php endif; ?>
        
        <!-- Botón de carrito en la esquina inferior derecha -->
        <button class="quick-add-cart" 
                data-product-id="<?php echo $product['id']; ?>"
                data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                title="Añadir al carrito">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
        </button>
        
        <!-- Overlay con botón "Visualizar" (aparece en hover) -->
        <div class="product-hover-overlay">
            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
               class="btn-view-product">
                Visualizar
            </a>
        </div>
    </div>
    
    <!-- Información del producto -->
    <div class="product-info-container">
        <!-- Nombre del producto -->
        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
        
        <!-- Rating y número de reseñas -->
        <?php if (isset($product['average_rating']) && $product['average_rating'] > 0): ?>
        <div class="product-rating-container">
            <div class="product-stars">
                <?php
                $rating = floatval($product['average_rating']);
                $fullStars = floor($rating);
                $hasHalfStar = ($rating - $fullStars) >= 0.5;

                // Estrellas completas
                for ($i = 0; $i < $fullStars; $i++): ?>
                    <span class="star filled">★</span>
                <?php endfor; ?>

                <?php // Media estrella si aplica
                if ($hasHalfStar): ?>
                    <span class="star half">★</span>
                <?php endif; ?>

                <?php // Estrellas vacías
                $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);
                for ($i = 0; $i < $emptyStars; $i++): ?>
                    <span class="star empty">★</span>
                <?php endfor; ?>
            </div>

            <!-- Número de reseñas -->
            <div class="review-count">
                (<?php echo intval($product['review_count'] ?? 0); ?>)
            </div>
        </div>
        <?php endif; ?>

        <!-- Número de compradores -->
        <?php if (isset($product['buyer_count']) && $product['buyer_count'] > 0): ?>
        <div class="buyer-count-badge">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <?php echo intval($product['buyer_count']); ?> compradores
        </div>
        <?php endif; ?>
        
        <!-- Precio -->
        <div class="product-price-container">
            <?php if (isset($product['current_discount']) && $product['current_discount'] > 0): ?>
                <span class="product-price-original">$<?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                <span class="product-price-current">
                    $<?php echo number_format($product['price'] * (1 - $product['current_discount'] / 100), 0, ',', '.'); ?>
                </span>
            <?php else: ?>
                <span class="product-price-current">$<?php echo number_format($product['price'], 0, ',', '.'); ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 
EJEMPLO DE USO EN UN GRID:

<div class="products-grid-modern">
    <?php foreach ($products as $product): ?>
        [incluir la tarjeta aquí]
    <?php endforeach; ?>
</div>
-->
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <img src="public/icons/agregar-producto.png" alt="Sin productos">
                    <h3>No hay productos disponibles</h3>
                    <p>Vuelve pronto para ver nuevos productos.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Paginación -->
        <?php if (isset($totalPages) && $totalPages > 1): ?>
            <div class="pagination">
                <?php
                $currentPage = intval($_GET['page'] ?? 1);
                $queryParams = $_GET;
                
                for ($i = 1; $i <= $totalPages; $i++):
                    $queryParams['page'] = $i;
                    $url = 'index.php?' . http_build_query($queryParams);
                ?>
                    <a href="<?php echo $url; ?>" 
                       class="page-link <?php echo $i == $currentPage ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle de filtros
document.getElementById('filterToggle').addEventListener('click', function() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
});

// Agregar al carrito
document.querySelectorAll('.btn-add-cart').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.dataset.productId;
        
        fetch('index.php?controller=cart&action=add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                systemMessages.showPurchase('Producto agregado al carrito');
                // Actualizar contador del carrito si existe
                updateCartCounter();
            } else {
                systemMessages.showWarning(data.message || 'Error al agregar producto');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            systemMessages.showWarning('Error de conexión');
        });
    });
});

function updateCartCounter() {
    // Función para actualizar el contador del carrito
    fetch('index.php?controller=cart&action=getCount')
        .then(response => response.json())
        .then(data => {
            const counters = document.querySelectorAll('.cart-count, .mobile-cart-count');
            counters.forEach(counter => {
                counter.textContent = data.count;
                counter.style.display = data.count > 0 ? 'flex' : 'none';
            });
        });
}
</script>