<?php
/**
 * Vista Pública del Drop - Para usuarios finales
 * Ubicación: views/product/view_drop_public.php
 */
?>

<div class="drop-public-container">
    <!-- Header del Drop -->
    <div class="drop-hero">
        <div class="drop-hero-background">
            <?php if ($drop['image']): ?>
                <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                     alt="<?php echo htmlspecialchars($drop['drop_name']); ?>" class="hero-bg">
            <?php endif; ?>
            <div class="hero-overlay"></div>
        </div>
        
        <div class="drop-hero-content">
            <div class="drop-meta">
                <span class="drop-code"><?php echo htmlspecialchars($drop['drop_code']); ?></span>
                <span class="category-badge">
                    <?php echo htmlspecialchars($drop['category_name']); ?>
                </span>
            </div>
            
            <h1 class="drop-title">"<?php echo htmlspecialchars($drop['drop_name']); ?>"</h1>
            
            <?php if ($drop['description']): ?>
                <p class="drop-description"><?php echo htmlspecialchars($drop['description']); ?></p>
            <?php endif; ?>
            
            <div class="drop-stats">
                <div class="stat-item">
                    <img src="public/icons/agregar-producto.png" alt="Productos">
                    <span><?php echo $drop['total_products']; ?> productos</span>
                </div>
                
                <?php if ($drop['min_price'] && $drop['max_price']): ?>
                    <div class="stat-item">
                        <img src="public/icons/tarjeta-de-credito.png" alt="Precio">
                        <span>COP <?php echo number_format($drop['min_price'], 0); ?> - <?php echo number_format($drop['max_price'], 0); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($drop['admin_username']): ?>
                    <div class="stat-item">
                        <img src="public/icons/jefe-de-equipo.png" alt="Creador">
                        <span>Por <?php echo htmlspecialchars($drop['admin_username']); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($drop['current_discount'] > 0): ?>
                <div class="drop-offer-banner">
                    <img src="public/icons/celebracion.png" alt="Oferta">
                    <span>¡Toda la colección con <?php echo $drop['current_discount']; ?>% de descuento!</span>
                    <?php if ($drop['offer_end_date']): ?>
                        <span class="offer-countdown" data-end-date="<?php echo $drop['offer_end_date']; ?>">
                            <!-- Se llenará con JavaScript -->
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navegación del Drop -->
    <div class="drop-navigation">
        <div class="nav-buttons">
            <button class="nav-btn active" data-section="products">
                <img src="public/icons/agregar-producto.png" alt="Productos">
                Productos (<?php echo count($products); ?>)
            </button>
            
            <?php if (isset($dropStats) && $dropStats['featured_products'] > 0): ?>
                <button class="nav-btn" data-section="featured">
                    <img src="public/icons/insignia.png" alt="Destacados">
                    Destacados (<?php echo $dropStats['featured_products']; ?>)
                </button>
            <?php endif; ?>
            
            <?php if (isset($dropStats) && $dropStats['custom_products'] > 0): ?>
                <button class="nav-btn" data-section="custom">
                    <img src="public/icons/llave-inglesa.png" alt="Personalizables">
                    Personalizables (<?php echo $dropStats['custom_products']; ?>)
                </button>
            <?php endif; ?>
        </div>
        
        <div class="drop-actions">
            <a href="index.php?controller=product&action=catalog" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver al catálogo
            </a>
            
            <button class="btn-share" onclick="shareDropCollection()">
                <img src="public/icons/enviar.png" alt="Compartir">
                Compartir colección
            </button>
        </div>
    </div>

    <!-- Productos del Drop -->
    <div class="drop-content">
        <!-- Todos los productos -->
        <section class="products-section" data-section="products">
            <?php if (!empty($products)): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card drop-product">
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
                                
                                <?php if ($product['type'] === 'custom_order'): ?>
                                    <div class="custom-badge">
                                        <img src="public/icons/llave-inglesa.png" alt="Personalizable">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                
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
                                
                                <?php if ($product['type'] === 'custom_order' && $product['estimated_delivery_days']): ?>
                                    <div class="delivery-info">
                                        <img src="public/icons/entrega-de-pedidos.png" alt="Entrega">
                                        <span>Entrega: <?php echo $product['estimated_delivery_days']; ?> días</span>
                                    </div>
                                <?php endif; ?>
                                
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
            <?php else: ?>
                <div class="empty-products">
                    <img src="public/icons/agregar-producto.png" alt="Sin productos">
                    <h3>Esta colección no tiene productos disponibles</h3>
                    <p>Vuelve pronto para ver los productos de esta increíble colección.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Productos destacados -->
        <?php if (isset($dropStats) && $dropStats['featured_products'] > 0): ?>
            <section class="products-section" data-section="featured" style="display: none;">
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <?php if ($product['featured']): ?>
                            <div class="product-card drop-product featured-product">
                                <!-- Mismo contenido que arriba -->
                                <div class="product-image">
                                    <?php if ($product['primary_image']): ?>
                                        <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                        <div class="product-placeholder">
                                            <img src="public/icons/agregar-producto.png" alt="Sin imagen">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="featured-badge large">
                                        <img src="public/icons/insignia.png" alt="Destacado">
                                        DESTACADO
                                    </div>
                                    
                                    <?php if ($product['current_discount'] > 0): ?>
                                        <div class="discount-badge">
                                            -<?php echo $product['current_discount']; ?>%
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-info">
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    
                                    <div class="product-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="star filled">★</span>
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
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Productos personalizables -->
        <?php if (isset($dropStats) && $dropStats['custom_products'] > 0): ?>
            <section class="products-section" data-section="custom" style="display: none;">
                <div class="custom-info-banner">
                    <img src="public/icons/llave-inglesa.png" alt="Personalizable">
                    <div>
                        <h3>Productos Personalizables</h3>
                        <p>Estos productos pueden ser customizados según tus preferencias. El tiempo de entrega puede variar.</p>
                    </div>
                </div>
                
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <?php if ($product['type'] === 'custom_order'): ?>
                            <div class="product-card drop-product custom-product">
                                <!-- Contenido del producto personalizable -->
                                <div class="product-image">
                                    <?php if ($product['primary_image']): ?>
                                        <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                        <div class="product-placeholder">
                                            <img src="public/icons/agregar-producto.png" alt="Sin imagen">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="custom-badge large">
                                        <img src="public/icons/llave-inglesa.png" alt="Personalizable">
                                        PERSONALIZABLE
                                    </div>
                                </div>
                                
                                <div class="product-info">
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    
                                    <div class="custom-delivery">
                                        <img src="public/icons/entrega-de-pedidos.png" alt="Entrega">
                                        <span>Tiempo de creación: <?php echo $product['estimated_delivery_days'] ?? 'A consultar'; ?> días</span>
                                    </div>
                                    
                                    <div class="product-price">
                                        <span class="current-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                        <small>*Precio base, puede variar según personalización</small>
                                    </div>
                                    
                                    <div class="product-actions">
                                        <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                           class="btn-customize">Personalizar</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- Drops relacionados -->
    <?php if (!empty($relatedDrops)): ?>
        <section class="related-drops">
            <h2>Colecciones Relacionadas</h2>
            <div class="related-drops-grid">
                <?php foreach ($relatedDrops as $relatedDrop): ?>
                    <div class="related-drop-card">
                        <div class="related-drop-image">
                            <?php if ($relatedDrop['image']): ?>
                                <img src="<?php echo htmlspecialchars($relatedDrop['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($relatedDrop['drop_name']); ?>">
                            <?php else: ?>
                                <div class="drop-placeholder small">
                                    <span><?php echo substr($relatedDrop['drop_name'], 0, 2); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="related-drop-info">
                            <h4><?php echo htmlspecialchars($relatedDrop['drop_name']); ?></h4>
                            <p><?php echo $relatedDrop['product_count']; ?> productos</p>
                            <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $relatedDrop['id']; ?>" 
                               class="btn-view-related">Ver colección</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
// Navegación entre secciones
document.querySelectorAll('.nav-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const section = this.dataset.section;
        
        // Actualizar botones activos
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        // Mostrar/ocultar secciones
        document.querySelectorAll('.products-section').forEach(s => {
            s.style.display = s.dataset.section === section ? 'block' : 'none';
        });
    });
});

// Countdown para ofertas
function initDropCountdown() {
    const countdown = document.querySelector('.offer-countdown');
    if (!countdown) return;
    
    const endDate = new Date(countdown.dataset.endDate);
    
    function updateCountdown() {
        const now = new Date();
        const difference = endDate - now;
        
        if (difference > 0) {
            const days = Math.floor(difference / (1000 * 60 * 60 * 24));
            const hours = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
            
            countdown.textContent = `Termina en: ${days}d ${hours}h ${minutes}m`;
        } else {
            countdown.textContent = '¡Oferta finalizada!';
            countdown.style.color = '#e74c3c';
        }
    }
    
    updateCountdown();
    setInterval(updateCountdown, 60000);
}

// Compartir colección
function shareDropCollection() {
    const dropName = "<?php echo addslashes($drop['drop_name']); ?>";
    const url = window.location.href;
    
    if (navigator.share) {
        navigator.share({
            title: `Colección ${dropName} - HandHeldHearts`,
            text: `¡Mira esta increíble colección "${dropName}"!`,
            url: url
        });
    } else {
        // Fallback: copiar al portapapeles
        navigator.clipboard.writeText(url).then(() => {
            systemMessages.showSuccess('¡Enlace copiado al portapapeles!');
        });
    }
}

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

// Inicializar componentes
document.addEventListener('DOMContentLoaded', function() {
    initDropCountdown();
});
</script>