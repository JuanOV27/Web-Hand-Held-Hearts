<?php
/**
 * Vista de Novedades - Muestra productos recientes (último mes)
 * Ubicación: views/product/news.php
 */
?>

<div class="news-container">
    <!-- Header de novedades -->
    <div class="news-header">
        <h1>Novedades</h1>
        <button class="filter-btn" id="filterToggle">
            <img src="public/icons/filtrar.png" alt="Filtrar">
            Filtrar
        </button>
    </div>

    <!-- Panel de filtros simplificado -->
    <div class="filters-panel" id="filtersPanel" style="display: none;">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="news">
            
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
                <label for="period">Período</label>
                <select name="period" id="period">
                    <option value="week" <?php echo (isset($_GET['period']) && $_GET['period'] == 'week') ? 'selected' : ''; ?>>Última semana</option>
                    <option value="month" <?php echo (!isset($_GET['period']) || $_GET['period'] == 'month') ? 'selected' : ''; ?>>Último mes</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-apply-filters">Aplicar Filtros</button>
                <a href="index.php?controller=product&action=news" class="btn-clear-filters">Limpiar</a>
            </div>
        </form>
    </div>

    <!-- Contenido principal -->
    <div class="news-content">
        <?php if (!empty($recentDrops)): ?>
            <!-- Drops recientes -->
            <?php foreach ($recentDrops as $drop): ?>
                <section class="drop-section">
                    <!-- Header del drop -->
                    <div class="drop-header">
                        <div class="drop-title-info">
                            <h2>"<?php echo htmlspecialchars($drop['drop_name']); ?>"</h2>
                            <p class="drop-subtitle">
                                (inspirado en <?php echo htmlspecialchars($drop['category_name']); ?>)
                            </p>
                            <p class="drop-description">
                                <?php echo htmlspecialchars($drop['description']); ?>
                            </p>
                        </div>
                        
                        <div class="drop-badge">
                            <span class="category-badge" style="background: var(--<?php echo strtolower($drop['category_name']); ?>-color, #9b4dca);">
                                <?php echo htmlspecialchars($drop['category_name']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Productos del drop -->
                    <?php if (!empty($drop['products'])): ?>
                        <div class="drop-products">
                            <?php foreach ($drop['products'] as $product): ?>
                                <div class="product-card news-product">
                                    <div class="product-image">
                                        <?php if ($product['primary_image']): ?>
                                            <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        <?php else: ?>
                                            <div class="product-placeholder">
                                                <img src="public/icons/agregar-producto.png" alt="Sin imagen">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($product['current_discount'] > 0): ?>
                                            <div class="discount-badge">
                                                -<?php echo $product['current_discount']; ?>%
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($product['featured']): ?>
                                            <div class="featured-badge">
                                                <img src="public/icons/insignia.png" alt="Destacado">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Badge "NUEVO" para productos muy recientes -->
                                        <?php if (strtotime($product['created_at']) > strtotime('-1 week')): ?>
                                            <div class="new-badge">NUEVO</div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                        
                                        <div class="product-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star <?php echo $i <= 4 ? 'filled' : ''; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                        
                                        <div class="product-price">
                                            <?php if ($product['current_discount'] > 0): ?>
                                                <span class="original-price">COP <?php echo number_format($product['price'], 0); ?></span>
                                                <span class="discounted-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                            <?php else: ?>
                                                <span class="current-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="product-actions">
                                            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                               class="btn-view">Ver detalles</a>
                                            <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                                <img src="public/icons/bolsa-de-la-compra.png" alt="Agregar">
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Enlace para ver drop completo -->
                        <div class="drop-footer">
                            <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                               class="btn-view-complete-drop">
                                Ver colección completa "<?php echo htmlspecialchars($drop['drop_name']); ?>"
                                <img src="public/icons/mas.png" alt="Ver más">
                            </a>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($recentIndependentProducts)): ?>
            <!-- Productos independientes recientes -->
            <section class="independent-products-section">
                <div class="section-header">
                    <h2>Nuevos Productos Independientes</h2>
                    <p>Creaciones únicas y productos especiales</p>
                </div>
                
                <div class="products-grid">
                    <?php foreach ($recentIndependentProducts as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['primary_image']): ?>
                                    <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <img src="public/icons/agregar-producto.png" alt="Sin imagen">
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($product['current_discount'] > 0): ?>
                                    <div class="discount-badge">
                                        -<?php echo $product['current_discount']; ?>%
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($product['featured']): ?>
                                    <div class="featured-badge">
                                        <img src="public/icons/insignia.png" alt="Destacado">
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Badge "NUEVO" -->
                                <?php if (strtotime($product['created_at']) > strtotime('-1 week')): ?>
                                    <div class="new-badge">NUEVO</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                
                                <div class="product-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?php echo $i <= 4 ? 'filled' : ''; ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                                
                                <div class="product-price">
                                    <?php if ($product['current_discount'] > 0): ?>
                                        <span class="original-price">COP <?php echo number_format($product['price'], 0); ?></span>
                                        <span class="discounted-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                    <?php else: ?>
                                        <span class="current-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-actions">
                                    <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                       class="btn-view">Ver detalles</a>
                                    <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <img src="public/icons/bolsa-de-la-compra.png" alt="Agregar al carrito">
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Estado vacío -->
        <?php if (empty($recentDrops) && empty($recentIndependentProducts)): ?>
            <div class="empty-state">
                <img src="public/icons/news-icon.png" alt="Sin novedades">
                <h3>No hay novedades recientes</h3>
                <p>Vuelve pronto para descubrir nuevos productos y colecciones.</p>
                <a href="index.php?controller=product&action=catalog" class="btn-view-catalog">
                    Ver catálogo completo
                </a>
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