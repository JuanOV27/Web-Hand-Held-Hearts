<!-- Carrusel principal con drops -->
<section class="hero-carousel">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Banner principal"></button>
            <?php if (!empty($activeDrops)): ?>
                <?php for ($i = 0; $i < count($activeDrops); $i++): ?>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?php echo $i + 1; ?>" aria-label="Drop <?php echo $i + 1; ?>"></button>
                <?php endfor; ?>
            <?php endif; ?>
        </div>

        <div class="carousel-inner">
            <!-- Primera slide: Banner original -->
            <div class="carousel-item active">
                <div class="hero-slide original-banner">
                    <div class="hero-content">
                        <h1>Hand Held Hearts</h1>
                        <p class="tagline">Lleva un pedacito de corazón contigo</p>
                        <p class="description">
                            Descubre nuestra amplia selección de figuras de anime, videojuegos, cómics y películas. 
                            Calidad garantizada y envío a todo el país.
                        </p>
                        <div class="hero-actions">
                            <a href="index.php?controller=product&action=catalog" class="btn-hero-primary">Ver Catálogo</a>
                            <a href="index.php?controller=product&action=offers" class="btn-hero-secondary">Ver Ofertas</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slides de drops -->
            <?php if (!empty($activeDrops)): ?>
                <?php foreach ($activeDrops as $drop): ?>
                    <div class="carousel-item">
                        <div class="hero-slide drop-banner" 
                             style="background-image: url('<?php echo $drop['image'] ? htmlspecialchars($drop['image']) : 'public/images/default-drop.jpg'; ?>');">
                            <div class="drop-overlay"></div>
                            <div class="drop-content">
                                <div class="drop-category"><?php echo htmlspecialchars($drop['category_name']); ?></div>
                                <h2 class="drop-title"><?php echo htmlspecialchars($drop['drop_name']); ?></h2>
                                <p class="drop-code">Código: <?php echo htmlspecialchars($drop['drop_code']); ?></p>
                                
                                <div class="drop-stats">
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $drop['product_count']; ?></span>
                                        <span class="stat-label">Figuras</span>
                                    </div>
                                    <?php if ($drop['min_price'] && $drop['max_price']): ?>
                                        <div class="stat-item">
                                            <span class="stat-number">
                                                <?php if ($drop['min_price'] == $drop['max_price']): ?>
                                                    $<?php echo number_format($drop['min_price'], 0); ?>
                                                <?php else: ?>
                                                    $<?php echo number_format($drop['min_price'], 0); ?> - $<?php echo number_format($drop['max_price'], 0); ?>
                                                <?php endif; ?>
                                            </span>
                                            <span class="stat-label">Precio</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($drop['description'])): ?>
                                    <p class="drop-description"><?php echo substr(htmlspecialchars($drop['description']), 0, 150); ?>...</p>
                                <?php endif; ?>

                                <div class="drop-actions">
                                    <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                                       class="btn-drop-primary">
                                        Explorar Drop
                                    </a>
                                    <span class="drop-author">por <?php echo htmlspecialchars($drop['admin_username']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Controles del carrusel -->
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </div>
</section>

<!-- Sección de categorías -->
<section class="categories-section">
    <div class="container">
        <h2>Explora nuestras categorías</h2>
        
        <div class="categories-grid">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $category): ?>
                    <div class="category-card">
                        <div class="category-image category-<?php echo strtolower($category['name']); ?>"></div>
                        <div class="category-info">
                            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                            <p>Figuras de <?php echo strtolower(htmlspecialchars($category['name'])); ?> de la mejor calidad.</p>
                            <a href="index.php?controller=product&action=catalog&category=<?php echo $category['id']; ?>" 
                               class="btn-explore">Explorar</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Categorías por defecto si no hay en BD -->
                <div class="category-card">
                    <div class="category-image anime"></div>
                    <div class="category-info">
                        <h3>Anime</h3>
                        <p>Figuras de tus series y personajes favoritos de anime.</p>
                        <a href="index.php?controller=product&action=catalog&category=1" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image videogames"></div>
                    <div class="category-info">
                        <h3>Videojuegos</h3>
                        <p>Personajes icónicos de los mejores videojuegos.</p>
                        <a href="index.php?controller=product&action=catalog&category=2" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image comics"></div>
                    <div class="category-info">
                        <h3>Cómics</h3>
                        <p>Superhéroes y villanos de Marvel, DC y más.</p>
                        <a href="index.php?controller=product&action=catalog&category=3" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image movies"></div>
                    <div class="category-info">
                        <h3>Películas</h3>
                        <p>Figuras de las sagas más populares del cine.</p>
                        <a href="index.php?controller=product&action=catalog&category=4" class="btn-explore">Explorar</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Sección de productos destacados -->
<?php if (!empty($featuredProducts)): ?>
<section class="featured-products">
    <div class="container">
        <h2>Productos destacados</h2>
        
        <div class="products-slider">
            <?php foreach ($featuredProducts as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if ($product['primary_image']): ?>
                            <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="no-image">Sin imagen</div>
                        <?php endif; ?>
                        
                        <?php if ($product['current_discount'] > 0): ?>
                            <div class="discount-badge">-<?php echo $product['current_discount']; ?>%</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <div class="price-container">
                            <?php if ($product['current_discount'] > 0): ?>
                                <span class="price-original">$<?php echo number_format($product['price'], 0); ?></span>
                                <span class="price-current">$<?php echo number_format($product['current_price'], 0); ?></span>
                            <?php else: ?>
                                <span class="price">$<?php echo number_format($product['current_price'], 0); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="product-actions">
                            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                               class="btn-view">Ver detalles</a>
                            <button class="btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Sección de información -->
<section class="about-us-preview">
    <div class="container">
        <div class="about-content">
            <h2>Artesanía con Pasión</h2>
            <p>
                En Hand Held Hearts creamos figuras artesanales y plásticas sustentables con dedicación y amor.
                Cada pieza es única y elaborada con materiales de calidad para asegurar su durabilidad.
            </p>
            <a href="index.php?controller=home&action=about" class="btn-learn-more">Conoce más sobre nosotros</a>
        </div>
        <div class="about-image">
            <img src="public/images/about-preview.jpg" alt="Nuestro taller">
        </div>
    </div>
</section>
