<!-- Carrusel principal con drops -->
<!-- Carrusel principal con drops - Nuevo Diseño 16:9 -->
<section class="hero-carousel-modern">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
        <!-- Indicadores -->
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Banner principal"></button>
            <?php if (!empty($activeDrops)): ?>
                <?php for ($i = 0; $i < count($activeDrops); $i++): ?>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?php echo $i + 1; ?>" aria-label="Drop <?php echo $i + 1; ?>"></button>
                <?php endfor; ?>
            <?php endif; ?>
        </div>

        <div class="carousel-inner">
            <!-- Primera slide: Banner principal -->
            <div class="carousel-item active">
                <div class="hero-slide-modern">
                    <!-- Etiqueta superior izquierda -->
                    <div class="slide-label">
                        <span>Bienvenida</span>
                    </div>
                    
                    <!-- Imagen de fondo (16:9) -->
                    <div class="slide-background" style="background-image: url('public/images/banner-principal.jpg');">
                        <!-- Overlay oscuro para el lado derecho -->
                        <div class="slide-overlay"></div>
                    </div>

                    <!-- Contenido del lado derecho -->
                    <div class="slide-content-right">
                        <h1 class="slide-title">Hand Held Hearts</h1>
                        <p class="slide-author">por HHH Team</p>
                        <p class="slide-description">
                            Descubre nuestra amplia selección de figuras de anime, videojuegos, cómics y películas. 
                            Calidad garantizada y envío a todo el país.
                        </p>
                        <a href="index.php?controller=product&action=catalog" class="btn-explorar">
                            Explorar
                        </a>
                    </div>
                </div>
            </div>

            <!-- Slides de drops -->
            <?php if (!empty($activeDrops)): ?>
                <?php foreach ($activeDrops as $drop): ?>
                    <div class="carousel-item">
                        <div class="hero-slide-modern">
                            <!-- Etiqueta superior izquierda -->
                            <div class="slide-label drop-label">
                                <span>Drop</span>
                            </div>
                            
                            <!-- Imagen de fondo del drop (16:9) -->
                            <div class="slide-background" style="background-image: url('<?php echo htmlspecialchars($drop['image']); ?>');">
                                <!-- Overlay oscuro para el lado derecho -->
                                <div class="slide-overlay"></div>
                            </div>

                            <!-- Contenido del lado derecho -->
                            <div class="slide-content-right">
                                <h1 class="slide-title"><?php echo htmlspecialchars($drop['drop_name']); ?></h1>
                                <p class="slide-author">por <?php echo htmlspecialchars($drop['admin_username']); ?></p>
                                
                                <?php if (!empty($drop['description'])): ?>
                                    <p class="slide-description">
                                        <?php echo htmlspecialchars(substr($drop['description'], 0, 180)) . '...'; ?>
                                    </p>
                                <?php endif; ?>

                                <a href="index.php?controller=product&action=viewDropPublic&id=<?php echo $drop['id']; ?>" 
                                   class="btn-explorar">
                                    Explorar
                                </a>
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
                        <div class="category-image category-<?php echo strtolower($category['name']); ?>">
                            <?php if (!empty($category['image'])): ?>
                                <img src="public/images/Categorias/<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" class="category-img" />
                                <style>
                                    .category-img {
                                        width: 100%;
                                        aspect-ratio: 1/1;
                                        object-fit: cover;
                                        border-radius: 10px;
                                        display: block;
                                       
                                    }
                                </style>
                            <?php endif; ?>
                        </div>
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
                    <div class="category-image anime">
                        <img src="public/images/Categorias/anime.png" alt="Anime" class="category-img" />
                    </div>
                    <div class="category-info">
                        <h3>Anime</h3>
                        <p>Figuras de tus series y personajes favoritos de anime.</p>
                        <a href="index.php?controller=product&action=catalog&category=1" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image videogames">
                        <img src="public/images/Categorias/videogames.png" alt="Videojuegos" class="category-img" />
                    </div>
                    <div class="category-info">
                        <h3>Videojuegos</h3>
                        <p>Personajes icónicos de los mejores videojuegos.</p>
                        <a href="index.php?controller=product&action=catalog&category=2" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image comics">
                        <img src="public/images/Categorias/comics.png" alt="Cómics" class="category-img" />
                    </div>
                    <div class="category-info">
                        <h3>Cómics</h3>
                        <p>Superhéroes y villanos de Marvel, DC y más.</p>
                        <a href="index.php?controller=product&action=catalog&category=3" class="btn-explore">Explorar</a>
                    </div>
                </div>
                
                <div class="category-card">
                    <div class="category-image movies">
                        <img src="public/images/Categorias/movies.png" alt="Películas" class="category-img" />
                    </div>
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
      <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Sección de información -->

<!-- <section class="about-us-preview">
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
</section> -->
