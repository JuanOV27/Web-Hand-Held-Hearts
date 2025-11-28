<?php
/**
 * Vista de Resultados de Búsqueda
 * Ubicación: views/product/search_results.php
 */
?>

<div class="search-results-container">
    <!-- Header de resultados -->
    <div class="search-header">
        <h1>Resultados de búsqueda</h1>
        <div class="search-info">
            <span class="search-term">Búsqueda: <strong>"<?php echo htmlspecialchars($_GET['query'] ?? ''); ?>"</strong></span>
            <span class="results-count">
                <?php 
                $totalResults = (count($products ?? []) + count($drops ?? []));
                echo $totalResults; ?> resultado<?php echo $totalResults != 1 ? 's' : ''; ?> encontrado<?php echo $totalResults != 1 ? 's' : ''; ?>
            </span>
        </div>
    </div>

    <!-- Filtros rápidos -->
    <div class="search-filters">
        <div class="filter-buttons">
            <button class="filter-tab active" data-filter="all">
                Todos (<?php echo $totalResults; ?>)
            </button>
            <?php if (!empty($drops)): ?>
                <button class="filter-tab" data-filter="drops">
                    Colecciones (<?php echo count($drops); ?>)
                </button>
            <?php endif; ?>
            <?php if (!empty($products)): ?>
                <button class="filter-tab" data-filter="products">
                    Productos (<?php echo count($products); ?>)
                </button>
            <?php endif; ?>
        </div>
        
        <div class="search-actions">
            <a href="index.php?controller=product&action=catalog" class="btn-view-all">
                Ver catálogo completo
            </a>
        </div>
    </div>

    <!-- Contenido de resultados -->
    <div class="search-content">
        <?php if (!empty($drops)): ?>
            <!-- Resultados de Drops -->
            <section class="search-section drops-results" data-section="drops">
                <div class="section-header">
                    <h2>Colecciones encontradas</h2>
                    <p>Drops que coinciden con tu búsqueda</p>
                </div>
                
                <div class="drops-grid">
                    <?php foreach ($drops as $drop): ?>
                        <div class="drop-card search-result-card">
                            <div class="drop-image">
                                <?php if ($drop['image']): ?>
                                    <img src="<?php echo htmlspecialchars($drop['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($drop['drop_name']); ?>">
                                <?php else: ?>
                                    <div class="drop-placeholder">
                                        <span><?php echo strtoupper(substr($drop['drop_name'], 0, 2)); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="drop-category-badge">
                                    <?php echo htmlspecialchars($drop['category_name']); ?>
                                </div>
                                
                                <div class="search-match-badge">
                                    <img src="public/icons/search-icon.png" alt="Coincidencia">
                                </div>
                            </div>
                            
                            <div class="drop-info">
                                <h3><?php echo htmlspecialchars($drop['drop_name']); ?></h3>
                                <p class="drop-description">
                                    <?php echo htmlspecialchars(substr($drop['description'], 0, 120)); ?>...
                                </p>
                                
                                <div class="drop-stats">
                                    <span class="product-count">
                                        <img src="public/icons/agregar-producto.png" alt="Productos">
                                        <?php echo $drop['total_products']; ?> productos
                                    </span>
                                    <?php if ($drop['min_price'] && $drop['max_price']): ?>
                                        <span class="price-range">
                                            <img src="public/icons/tarjeta-de-credito.png" alt="Precio">
                                            COP <?php echo number_format($drop['min_price'], 0); ?> - 
                                            <?php echo number_format($drop['max_price'], 0); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="drop-actions">
                                    <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                                       class="btn-view-drop">
                                        <img src="public/icons/ojo.png" alt="Ver">
                                        Explorar Colección
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($products)): ?>
            <!-- Resultados de Productos -->
            <section class="search-section products-results" data-section="products">
                <div class="section-header">
                    <h2>Productos encontrados</h2>
                    <p>Productos que coinciden con tu búsqueda</p>
                </div>
                
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card search-result-card">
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
                                
                                <div class="search-match-badge">
                                    <img src="public/icons/search-icon.png" alt="Coincidencia">
                                </div>
                            </div>
                            
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-category">
                                    <img src="public/icons/catalog-icon.png" alt="Categoría">
                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                </p>
                                
                                <?php if (!$product['is_independent']): ?>
                                    <p class="product-collection">
                                        <img src="public/icons/community-icon.png" alt="Colección">
                                        Parte de una colección
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (isset($product['average_rating']) && $product['average_rating'] > 0): ?>
                                <div class="product-rating">
                                    <?php
                                    $rating = floatval($product['average_rating']);
                                    $fullStars = floor($rating);
                                    $hasHalfStar = ($rating - $fullStars) >= 0.5;

                                    for ($i = 0; $i < $fullStars; $i++): ?>
                                        <span class="star filled">★</span>
                                    <?php endfor;

                                    if ($hasHalfStar): ?>
                                        <span class="star half">★</span>
                                    <?php endif;

                                    $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);
                                    for ($i = 0; $i < $emptyStars; $i++): ?>
                                        <span class="star empty">★</span>
                                    <?php endfor; ?>
                                    <span class="review-count">(<?php echo intval($product['review_count'] ?? 0); ?>)</span>
                                </div>
                                <?php endif; ?>

                                <?php if (isset($product['buyer_count']) && $product['buyer_count'] > 0): ?>
                                <div class="buyer-count-badge">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <?php echo intval($product['buyer_count']); ?> compradores
                                </div>
                                <?php endif; ?>
                                
                                <div class="product-price">
                                    <?php if ($product['current_discount'] > 0): ?>
                                        <span class="original-price">COP <?php echo number_format($product['price'], 0); ?></span>
                                        <span class="discounted-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                        <span class="savings-badge">
                                            ¡Ahorras COP <?php echo number_format($product['price'] - $product['current_price'], 0); ?>!
                                        </span>
                                    <?php else: ?>
                                        <span class="current-price">COP <?php echo number_format($product['current_price'], 0); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($product['type'] === 'custom_order'): ?>
                                    <div class="product-type-badge">
                                        <img src="public/icons/llave-inglesa.png" alt="Personalizado">
                                        Producto personalizable
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-actions">
                                    <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                       class="btn-view">
                                        <img src="public/icons/ojo.png" alt="Ver">
                                        Ver detalles
                                    </a>
                                    <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <img src="public/icons/bolsa-de-la-compra.png" alt="Agregar">
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Estado sin resultados -->
        <?php if (empty($drops) && empty($products)): ?>
            <div class="no-results">
                <div class="no-results-icon">
                    <img src="public/icons/search-icon.png" alt="Sin resultados">
                </div>
                <h3>No encontramos resultados</h3>
                <p>No hay productos ni colecciones que coincidan con <strong>"<?php echo htmlspecialchars($_GET['query'] ?? ''); ?>"</strong></p>
                
                <div class="search-suggestions">
                    <h4>Sugerencias:</h4>
                    <ul>
                        <li>Verifica la ortografía de las palabras</li>
                        <li>Intenta con términos más generales</li>
                        <li>Usa sinónimos o palabras relacionadas</li>
                        <li>Reduce el número de palabras en la búsqueda</li>
                    </ul>
                </div>
                
                <div class="alternative-actions">
                    <a href="index.php?controller=product&action=catalog" class="btn-browse-catalog">
                        <img src="public/icons/catalog-icon.png" alt="Catálogo">
                        Explorar catálogo completo
                    </a>
                    <a href="index.php?controller=product&action=news" class="btn-browse-news">
                        <img src="public/icons/news-icon.png" alt="Novedades">
                        Ver novedades
                    </a>
                    <a href="index.php?controller=product&action=offers" class="btn-browse-offers">
                        <img src="public/icons/offers-icon.png" alt="Ofertas">
                        Ver ofertas especiales
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Búsquedas relacionadas -->
        <?php if (!empty($products) || !empty($drops)): ?>
            <section class="related-searches">
                <h3>Búsquedas relacionadas</h3>
                <div class="related-tags">
                    <?php 
                    $searchTerm = $_GET['query'] ?? '';
                    $relatedTerms = ['figuras', 'anime', 'videojuegos', 'cómics', 'películas', 'colecciones', 'ofertas'];
                    foreach ($relatedTerms as $term): 
                        if (stripos($searchTerm, $term) === false):
                    ?>
                        <a href="index.php?controller=product&action=search&query=<?php echo urlencode($term); ?>" 
                           class="related-tag">
                            <?php echo ucfirst($term); ?>
                        </a>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<script>
// Filtros de pestañas
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        const filter = this.dataset.filter;
        
        // Actualizar pestañas activas
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        
        // Mostrar/ocultar secciones
        document.querySelectorAll('.search-section').forEach(section => {
            if (filter === 'all') {
                section.style.display = 'block';
            } else {
                const sectionType = section.dataset.section;
                section.style.display = sectionType === filter ? 'block' : 'none';
            }
        });
    });
});

// Agregar al carrito
document.querySelectorAll('.btn-add-cart').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.dataset.productId;
        
        // Efecto visual
        this.classList.add('loading');
        const originalContent = this.innerHTML;
        this.innerHTML = '<img src="public/icons/carga-en-la-nube.png" alt="Cargando" style="animation: spin 1s linear infinite;">';
        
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
                systemMessages.showPurchase('Producto agregado al carrito');
                this.innerHTML = '<img src="public/icons/marca-de-verificacion.png" alt="Agregado">';
                this.style.background = '#4CAF50';
                
                setTimeout(() => {
                    this.innerHTML = originalContent;
                    this.style.background = '';
                }, 2000);
                
                updateCartCounter();
            } else {
                systemMessages.showWarning(data.message || 'Error al agregar producto');
                this.innerHTML = originalContent;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            systemMessages.showWarning('Error de conexión');
            this.classList.remove('loading');
            this.innerHTML = originalContent;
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

// Animación de entrada para resultados
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.search-result-card');
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
</script>

<style>
/* Estilos específicos para resultados de búsqueda */
.search-results-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.search-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--primary-purple, #9b4dca);
}

.search-header h1 {
    color: var(--primary-purple, #9b4dca);
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 15px;
}

.search-info {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
    color: var(--text-light, #666);
    font-size: 1.1rem;
}

.search-term {
    color: var(--text-dark, #333);
}

.search-filters {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.filter-buttons {
    display: flex;
    gap: 10px;
}

.filter-tab {
    padding: 10px 20px;
    background: white;
    border: 2px solid var(--border-light, #e0e0e0);
    color: var(--text-light, #666);
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
}

.filter-tab.active,
.filter-tab:hover {
    background: var(--primary-purple, #9b4dca);
    color: white;
    border-color: var(--primary-purple, #9b4dca);
}

.search-result-card {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
}

.search-match-badge {
    position: absolute;
    bottom: 10px;
    left: 10px;
    background: var(--green-accent, #4CAF50);
    padding: 5px;
    border-radius: 50%;
}

.search-match-badge img {
    width: 12px;
    height: 12px;
    filter: brightness(0) invert(1);
}

.product-collection,
.product-category {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: rgba(255,255,255,0.8);
    margin-bottom: 8px;
}

.product-collection img,
.product-category img {
    width: 14px;
    height: 14px;
}

.savings-badge {
    display: block;
    color: var(--green-accent, #4CAF50);
    font-size: 0.8rem;
    font-weight: bold;
    margin-top: 5px;
}

.product-type-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    color: var(--yellow-accent, #f8d52a);
    margin-bottom: 10px;
}

.product-type-badge img {
    width: 12px;
    height: 12px;
}

.no-results {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-light, #666);
}

.no-results-icon img {
    width: 80px;
    height: 80px;
    opacity: 0.3;
    margin-bottom: 25px;
}

.no-results h3 {
    color: var(--text-dark, #333);
    font-size: 1.8rem;
    margin-bottom: 15px;
}

.no-results p {
    font-size: 1.1rem;
    margin-bottom: 30px;
}

.search-suggestions {
    background: var(--bg-light, #f9f9f9);
    padding: 25px;
    border-radius: 15px;
    margin-bottom: 30px;
    text-align: left;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.search-suggestions h4 {
    color: var(--primary-purple, #9b4dca);
    margin-bottom: 15px;
}

.search-suggestions ul {
    list-style: none;
    padding: 0;
}

.search-suggestions li {
    padding: 5px 0;
    padding-left: 20px;
    position: relative;
}

.search-suggestions li::before {
    content: "→";
    position: absolute;
    left: 0;
    color: var(--primary-purple, #9b4dca);
    font-weight: bold;
}

.alternative-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-browse-catalog,
.btn-browse-news,
.btn-browse-offers {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: var(--primary-purple, #9b4dca);
    color: white;
    text-decoration: none;
    border-radius: 25px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-browse-catalog:hover,
.btn-browse-news:hover,
.btn-browse-offers:hover {
    background: var(--dark-purple, #7d2eae);
    color: white;
    transform: translateY(-2px);
}

.btn-browse-catalog img,
.btn-browse-news img,
.btn-browse-offers img {
    width: 16px;
    height: 16px;
}

.related-searches {
    margin-top: 50px;
    text-align: center;
}

.related-searches h3 {
    color: var(--primary-purple, #9b4dca);
    margin-bottom: 20px;
}

.related-tags {
    display: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
}

.related-tag {
    padding: 8px 16px;
    background: var(--bg-light, #f9f9f9);
    color: var(--text-dark, #333);
    text-decoration: none;
    border-radius: 20px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    border: 1px solid var(--border-light, #e0e0e0);
}

.related-tag:hover {
    background: var(--primary-purple, #9b4dca);
    color: white;
}

@media (max-width: 768px) {
    .search-filters {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-buttons {
        justify-content: center;
    }
    
    .search-info {
        flex-direction: column;
        gap: 10px;
    }
    
    .alternative-actions {
        flex-direction: column;
        align-items: center;
    }
}
</style>