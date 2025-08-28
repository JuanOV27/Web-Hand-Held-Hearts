<?php
/**
 * Vista de Ofertas - Muestra productos con descuentos activos
 * Ubicación: views/product/offers.php
 */
?>

<div class="offers-container">
    <!-- Header de ofertas -->
    <div class="offers-header">
        <h1>Ofertas Especiales</h1>
        <div class="offers-subtitle">
            <img src="public/icons/celebracion.png" alt="Ofertas">
            <span>¡Aprovecha estos increíbles descuentos!</span>
        </div>
        <button class="filter-btn" id="filterToggle">
            <img src="public/icons/filtrar.png" alt="Filtrar">
            Filtrar
        </button>
    </div>

    <!-- Panel de filtros -->
    <div class="filters-panel" id="filtersPanel" style="display: none;">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="offers">
            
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
                <label for="discount_min">Descuento mínimo</label>
                <select name="discount_min" id="discount_min">
                    <option value="">Cualquier descuento</option>
                    <option value="10" <?php echo (isset($_GET['discount_min']) && $_GET['discount_min'] == '10') ? 'selected' : ''; ?>>10% o más</option>
                    <option value="25" <?php echo (isset($_GET['discount_min']) && $_GET['discount_min'] == '25') ? 'selected' : ''; ?>>25% o más</option>
                    <option value="50" <?php echo (isset($_GET['discount_min']) && $_GET['discount_min'] == '50') ? 'selected' : ''; ?>>50% o más</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="sort">Ordenar por</label>
                <select name="sort" id="sort">
                    <option value="discount_desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == 'discount_desc') ? 'selected' : ''; ?>>Mayor descuento</option>
                    <option value="discount_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'discount_asc') ? 'selected' : ''; ?>>Menor descuento</option>
                    <option value="price_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : ''; ?>>Menor precio</option>
                    <option value="price_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : ''; ?>>Mayor precio</option>
                    <option value="ending_soon" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'ending_soon') ? 'selected' : ''; ?>>Terminan pronto</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-apply-filters">Aplicar Filtros</button>
                <a href="index.php?controller=product&action=offers" class="btn-clear-filters">Limpiar</a>
            </div>
        </form>
    </div>

    <!-- Contenido principal -->
    <div class="offers-content">
        <?php if (!empty($dropsWithOffers)): ?>
            <!-- Drops con ofertas -->
            <section class="drops-offers-section">
                <h2>Colecciones en Oferta</h2>
                <div class="drops-offers-grid">
                    <?php foreach ($dropsWithOffers as $drop): ?>
                        <div class="drop-offer-card">
                            <div class="drop-image">
                                <?php if ($drop['image']): ?>
                                    <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($drop['drop_name']); ?>">
                                <?php else: ?>
                                    <div class="drop-placeholder">
                                        <span><?php echo substr($drop['drop_name'], 0, 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="big-discount-badge">
                                    -<?php echo $drop['discount_percentage']; ?>%
                                </div>
                                
                                <!-- Countdown si la oferta termina pronto -->
                                <?php if (strtotime($drop['offer_end_date']) - time() < 86400 * 3): ?>
                                    <div class="urgency-badge">
                                        ¡Termina pronto!
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="drop-offer-info">
                                <h3><?php echo htmlspecialchars($drop['drop_name']); ?></h3>
                                <p class="offer-title"><?php echo htmlspecialchars($drop['offer_title']); ?></p>
                                <span class="category-badge"><?php echo htmlspecialchars($drop['category_name']); ?></span>
                                
                                <div class="drop-stats">
                                    <span class="product-count"><?php echo $drop['total_products']; ?> productos</span>
                                    <span class="price-range">
                                        Desde COP <?php echo number_format($drop['min_price'], 0); ?>
                                    </span>
                                </div>
                                
                                <div class="offer-timing">
                                    <img src="public/icons/campanita.png" alt="Tiempo">
                                    <span>Hasta: <?php echo date('d/m/Y H:i', strtotime($drop['offer_end_date'])); ?></span>
                                </div>
                                
                                <div class="drop-actions">
                                    <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                                       class="btn-view-offer">Ver Oferta</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($productsWithOffers)): ?>
            <!-- Productos individuales con ofertas -->
            <section class="products-offers-section">
                <h2>Productos en Oferta</h2>
                <div class="products-offers-grid">
                    <?php foreach ($productsWithOffers as $product): ?>
                        <div class="product-offer-card">
                            <div class="product-image">
                                <?php if ($product['primary_image']): ?>
                                    <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <img src="public/icons/agregar-producto.png" alt="Sin imagen">
                                    </div>
                                <?php endif; ?>
                                
                                <div class="discount-badge large">
                                    -<?php echo $product['current_discount']; ?>%
                                </div>
                                
                                <?php if ($product['featured']): ?>
                                    <div class="featured-badge">
                                        <img src="public/icons/insignia.png" alt="Destacado">
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Badge de urgencia si termina pronto -->
                                <?php if (isset($product['offer_end_date']) && strtotime($product['offer_end_date']) - time() < 86400 * 2): ?>
                                    <div class="urgency-badge">
                                        ¡Últimas horas!
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-offer-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                
                                <?php if (isset($product['offer_title'])): ?>
                                    <p class="offer-title"><?php echo htmlspecialchars($product['offer_title']); ?></p>
                                <?php endif; ?>
                                
                                <div class="product-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?php echo $i <= 4 ? 'filled' : ''; ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                                
                                <div class="product-price offer-price">
                                    <span class="original-price">COP <?php echo number_format($product['price'], 0); ?></span>
                                    <span class="discounted-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                    <span class="savings">
                                        Ahorras: COP <?php echo number_format($product['price'] - $product['current_price'], 0); ?>
                                    </span>
                                </div>
                                
                                <?php if (isset($product['offer_end_date'])): ?>
                                    <div class="offer-timing">
                                        <img src="public/icons/campanita.png" alt="Tiempo">
                                        <span class="countdown" data-end-date="<?php echo $product['offer_end_date']; ?>">
                                            <!-- Se llenará con JavaScript -->
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-actions">
                                    <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                       class="btn-view">Ver detalles</a>
                                    <button class="btn-add-cart urgent" data-product-id="<?php echo $product['id']; ?>">
                                        <img src="public/icons/bolsa-de-la-compra.png" alt="Comprar">
                                        ¡Comprar ahora!
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Estado vacío -->
        <?php if (empty($dropsWithOffers) && empty($productsWithOffers)): ?>
            <div class="empty-state">
                <img src="public/icons/offers-icon.png" alt="Sin ofertas">
                <h3>No hay ofertas activas en este momento</h3>
                <p>Vuelve pronto para encontrar increíbles descuentos.</p>
                <div class="empty-actions">
                    <a href="index.php?controller=product&action=catalog" class="btn-view-catalog">
                        Ver catálogo completo
                    </a>
                    <a href="index.php?controller=product&action=news" class="btn-view-news">
                        Ver novedades
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Banner de newsletter para ofertas -->
        <section class="offers-newsletter">
            <div class="newsletter-content">
                <h3>¡No te pierdas ninguna oferta!</h3>
                <p>Suscríbete y sé el primero en conocer nuestros descuentos especiales</p>
                <form class="newsletter-form">
                    <input type="email" placeholder="Tu email aquí" required>
                    <button type="submit">Suscribirme</button>
                </form>
            </div>
        </section>
    </div>
</div>

<script>
// Toggle de filtros
document.getElementById('filterToggle').addEventListener('click', function() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
});

// Countdown para ofertas
function initCountdowns() {
    document.querySelectorAll('.countdown').forEach(countdown => {
        const endDate = new Date(countdown.dataset.endDate);
        
        function updateCountdown() {
            const now = new Date();
            const difference = endDate - now;
            
            if (difference > 0) {
                const days = Math.floor(difference / (1000 * 60 * 60 * 24));
                const hours = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
                
                if (days > 0) {
                    countdown.textContent = `${days}d ${hours}h ${minutes}m`;
                } else if (hours > 0) {
                    countdown.textContent = `${hours}h ${minutes}m`;
                } else {
                    countdown.textContent = `${minutes}m restantes`;
                }
            } else {
                countdown.textContent = '¡Oferta finalizada!';
                countdown.style.color = '#e74c3c';
            }
        }
        
        updateCountdown();
        setInterval(updateCountdown, 60000); // Actualizar cada minuto
    });
}

// Agregar al carrito
document.querySelectorAll('.btn-add-cart').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.dataset.productId;
        
        // Efecto visual de urgencia
        this.classList.add('loading');
        this.innerHTML = '<img src="public/icons/carga-en-la-nube.png" alt="Cargando"> Agregando...';
        
        fetch('index.php?controller=cart&action=add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            this.classList.remove('loading');
            
            if (data.success) {
                systemMessages.showPurchase('¡Producto agregado! Aprovecha esta oferta');
                this.innerHTML = '<img src="public/icons/marca-de-verificacion.png" alt="Agregado"> ¡Agregado!';
                this.style.background = '#4CAF50';
                
                setTimeout(() => {
                    this.innerHTML = '<img src="public/icons/bolsa-de-la-compra.png" alt="Comprar"> ¡Comprar ahora!';
                    this.style.background = '';
                }, 2000);
                
                updateCartCounter();
            } else {
                systemMessages.showWarning(data.message || 'Error al agregar producto');
                this.innerHTML = '<img src="public/icons/bolsa-de-la-compra.png" alt="Comprar"> ¡Comprar ahora!';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            systemMessages.showWarning('Error de conexión');
            this.classList.remove('loading');
            this.innerHTML = '<img src="public/icons/bolsa-de-la-compra.png" alt="Comprar"> ¡Comprar ahora!';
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

// Newsletter
document.querySelector('.newsletter-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const email = this.querySelector('input[type="email"]').value;
    
    // Aquí iría la lógica para suscribir al newsletter
    systemMessages.showSuccess('¡Te has suscrito exitosamente! Recibirás nuestras mejores ofertas.');
    this.reset();
});

// Inicializar countdowns cuando se carga la página
document.addEventListener('DOMContentLoaded', initCountdowns);
</script>