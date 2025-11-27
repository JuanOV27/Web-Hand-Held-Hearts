<?php
/**
 * Vista de producto individual con compra directa
 */

if (!isset($productData)) {
    redirect('index.php?controller=product&action=catalog');
    return;
}
?>

<!-- CSS específico para la vista de producto -->
<style>
.product-container {
    max-width: 1200px;
    margin: 2rem auto;
    padding: 0 1rem;
}

.product-main {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    margin-bottom: 3rem;
}

.product-gallery {
    position: relative;
    
    align-items: center;
    justify-content: center;
    /* Elimina restricciones fijas de altura */
}

.main-image {
    width: 100%;
    height: auto;
    max-width: 100%;
    max-height: 500px;
    object-fit: contain; /* Mostrar imagen completa sin recortar */
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    margin-bottom: 1rem;
    background: #fff;
    display: block;
}

.image-thumbnails {
    display: flex;
    gap: 0.5rem;
    overflow-x: auto;
    padding: 0.5rem 0;
}

.thumbnail {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.3s ease;
}

.thumbnail.active,
.thumbnail:hover {
    opacity: 1;
    border: 2px solid #9b4dca;
}

.product-info h1 {
    font-size: 2.5rem;
    color: #2d3748;
    margin-bottom: 1rem;
}

.product-category {
    color: #9b4dca;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.product-price {
    margin-bottom: 1.5rem;
}

.current-price {
    font-size: 2rem;
    font-weight: 700;
    color: #27ae60;
}

.original-price {
    font-size: 1.2rem;
    color: #a0aec0;
    text-decoration: line-through;
    margin-left: 1rem;
}

.discount-badge {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-left: 1rem;
}

.product-actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin: 2rem 0;
}

.quantity-selector {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.quantity-controls {
    display: flex;
    align-items: center;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
}

.quantity-btn {
    background: #f7fafc;
    border: none;
    padding: 0.5rem 1rem;
    cursor: pointer;
    font-weight: 600;
    color: #4a5568;
    transition: background-color 0.3s ease;
}

.quantity-btn:hover {
    background: #edf2f7;
}

.quantity-input {
    border: none;
    text-align: center;
    width: 60px;
    padding: 0.5rem;
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 1rem;
}

.btn-buy-now {
    flex: 1;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-buy-now:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
}

.btn-add-cart {
    flex: 1;
    background: linear-gradient(135deg, #9b4dca 0%, #7d2eae 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-add-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(155, 77, 202, 0.3);
}

.cart-options {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 1rem;
    display: none;
}

.cart-options.show {
    display: block;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.product-details {
    margin: 2rem 0;
}

.details-tabs {
    display: flex;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 2rem;
}

.tab-button {
    background: none;
    border: none;
    padding: 1rem 2rem;
    cursor: pointer;
    font-weight: 600;
    color: #718096;
    border-bottom: 2px solid transparent;
    transition: all 0.3s ease;
}

.tab-button.active {
    color: #9b4dca;
    border-bottom-color: #9b4dca;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* Modal de confirmación para compra directa */
.buy-now-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

/* Estilos para la sección de reseñas */
.product-reviews-section {
    margin: 50px 0;
    padding: 0 20px;
}

.reviews-container {
    max-width: 1200px;
    margin: 0 auto;
}

.reviews-header {
    text-align: center;
    margin-bottom: 40px;
}

.reviews-header h2 {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin: 0 0 10px 0;
    color: #333;
    font-size: 2rem;
}

.section-icon {
    width: 35px;
    height: 35px;
}

.reviews-header p {
    color: #666;
    font-size: 1.1rem;
    margin: 0;
}

/* Estadísticas de reseñas */
.reviews-stats {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 40px;
    margin-bottom: 40px;
    padding: 30px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.overall-rating {
    text-align: center;
}

.rating-score .score {
    font-size: 3rem;
    font-weight: bold;
    color: #9b4dca;
    display: block;
}

.overall-rating .stars {
    margin: 10px 0;
}

.overall-rating .star {
    font-size: 1.5rem;
    color: #ddd;
}

.overall-rating .star.filled {
    color: #ffd700;
}

.total-reviews {
    color: #666;
    font-size: 1rem;
}

.rating-breakdown {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.rating-bar {
    display: flex;
    align-items: center;
    gap: 10px;
}

.rating-label {
    min-width: 40px;
    font-size: 0.9rem;
    color: #666;
}

.bar-container {
    flex: 1;
    height: 8px;
    background: #f0f0f0;
    border-radius: 4px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #ffd700, #9b4dca);
    transition: width 0.3s ease;
}

.rating-count {
    min-width: 30px;
    text-align: right;
    font-size: 0.9rem;
    color: #666;
}

/* Sección para dejar reseña */
.leave-review-section {
    margin-bottom: 40px;
}

.leave-review-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 25px;
    background: linear-gradient(135deg, #f8f9ff 0%, #fff5e6 100%);
    border-radius: 15px;
    border-left: 4px solid #9b4dca;
}

.review-prompt {
    display: flex;
    align-items: center;
    gap: 15px;
}

.prompt-icon {
    width: 40px;
    height: 40px;
}

.prompt-text h4 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1.2rem;
}

.prompt-text p {
    margin: 0;
    color: #666;
    font-size: 1rem;
}

.btn-leave-review,
.btn-first-review {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-leave-review:hover,
.btn-first-review:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px);
    color: white;
}

.btn-leave-review img,
.btn-first-review img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

.user-has-review,
.cannot-review {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px 20px;
    border-radius: 10px;
    font-weight: 600;
}

.user-has-review {
    background: rgba(72, 187, 120, 0.1);
    color: #2f855a;
    border: 1px solid rgba(72, 187, 120, 0.3);
}

.cannot-review {
    background: rgba(155, 77, 202, 0.1);
    color: #9b4dca;
    border: 1px solid rgba(155, 77, 202, 0.3);
}

.thanks-icon,
.info-icon {
    width: 20px;
    height: 20px;
}

/* Lista de reseñas */
.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.review-item {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.review-item:hover {
    transform: translateY(-2px);
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
}

.reviewer-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.reviewer-avatar {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    font-weight: bold;
}

.reviewer-details h4 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1.1rem;
}

.verified-purchase {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #2f855a;
    font-size: 0.9rem;
    font-weight: 600;
}

.verified-icon {
    width: 16px;
    height: 16px;
}

.review-meta {
    text-align: right;
}

.review-rating {
    margin-bottom: 5px;
}

.review-rating .star {
    font-size: 1.2rem;
    color: #ddd;
}

.review-rating .star.filled {
    color: #ffd700;
}

.review-date {
    color: #666;
    font-size: 0.9rem;
}

.review-content {
    margin-bottom: 15px;
}

.review-content p {
    color: #333;
    line-height: 1.6;
    margin: 0 0 15px 0;
}

.review-media {
    margin: 15px 0;
}

.review-image {
    max-width: 200px;
    max-height: 150px;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.review-image:hover {
    transform: scale(1.05);
}

.review-actions {
    display: flex;
    gap: 10px;
}

.review-helpful {
    display: flex;
    align-items: center;
    gap: 6px;
    background: rgba(155, 77, 202, 0.1);
    color: #9b4dca;
    border: 1px solid rgba(155, 77, 202, 0.3);
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.review-helpful:hover {
    background: rgba(155, 77, 202, 0.2);
    transform: translateY(-1px);
}

.review-helpful img {
    width: 16px;
    height: 16px;
}

/* Sin reseñas */
.no-reviews {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.no-reviews-content {
    max-width: 400px;
    margin: 0 auto;
}

.no-reviews-icon {
    width: 80px;
    height: 80px;
    opacity: 0.5;
    margin-bottom: 20px;
}

.no-reviews h3 {
    color: #333;
    margin: 0 0 10px 0;
    font-size: 1.5rem;
}

.no-reviews p {
    color: #666;
    margin: 0 0 30px 0;
    line-height: 1.6;
}

.btn-login-to-review {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-login-to-review:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px);
    color: white;
}

.btn-login-to-review img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Modal para imágenes */
.image-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(5px);
}

.image-modal .modal-content {
    position: relative;
    max-width: 90%;
    max-height: 90%;
}

.image-modal img {
    max-width: 100%;
    max-height: 100%;
    border-radius: 8px;
}

.close-modal {
    position: absolute;
    top: -40px;
    right: 0;
    color: white;
    font-size: 2rem;
    cursor: pointer;
    padding: 10px;
}

/* Responsive */
@media (max-width: 768px) {
    .reviews-stats {
        grid-template-columns: 1fr;
        gap: 20px;
        text-align: center;
    }
    
    .leave-review-card {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .review-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .review-meta {
        text-align: left;
    }
    
    .reviewer-info {
        flex-direction: column;
        text-align: center;
    }
}



.modal-content {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    text-align: center;
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

/* Responsive */
@media (max-width: 768px) {
    .product-main {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .product-info h1 {
        font-size: 2rem;
    }
}
</style>

<div class="product-container">
    <!-- Información principal del producto -->
    <div class="product-main">
        <!-- Galería de imágenes -->
        <div class="product-gallery">
            <?php if (!empty($images)): ?>
                <img src="<?= htmlspecialchars($images[0]['image_path']) ?>" 
                     alt="<?= htmlspecialchars($productData['name']) ?>"
                     class="main-image" id="mainImage">
                
                <?php if (count($images) > 1): ?>
                    <div class="image-thumbnails">
                        <?php foreach ($images as $index => $image): ?>
                            <img src="<?= htmlspecialchars($image['image_path']) ?>" 
                                 alt="Vista <?= $index + 1 ?>"
                                 class="thumbnail <?= $index === 0 ? 'active' : '' ?>"
                                 onclick="changeMainImage('<?= htmlspecialchars($image['image_path']) ?>', this)">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="main-image" style="background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #94a3b8;">
                    <i class="fas fa-image" style="font-size: 3rem;"></i>
                </div>
            <?php endif; ?>
        </div>

        <!-- Información del producto -->
        <div class="product-info">
            <div class="product-category"><?= htmlspecialchars($productData['category_name']) ?></div>
            <h1><?= htmlspecialchars($productData['name']) ?></h1>
            
            <!-- Precios -->
            <div class="product-price">
                <span class="current-price">$<?= number_format($productData['current_price'], 0) ?></span>
                <?php if ($productData['current_discount'] > 0): ?>
                    <span class="original-price">$<?= number_format($productData['price'], 0) ?></span>
                    <span class="discount-badge">-<?= $productData['current_discount'] ?>% OFF</span>
                <?php endif; ?>
            </div>

            <!-- Información del producto -->
            <div class="product-meta">
                <?php if (!empty($productData['size'])): ?>
                    <p><strong>Tamaño:</strong> <?= htmlspecialchars($productData['size']) ?></p>
                <?php endif; ?>
                
                <?php if (!empty($productData['material'])): ?>
                    <p><strong>Material:</strong> <?= htmlspecialchars($productData['material']) ?></p>
                <?php endif; ?>
                
                <?php if ($productData['type'] === 'stock'): ?>
                    <p><strong>Stock:</strong> <?= $productData['stock'] ?> unidades disponibles</p>
                <?php elseif ($productData['type'] === 'custom_order'): ?>
                    <p><strong>Tipo:</strong> Por encargo</p>
                    <?php if ($productData['estimated_delivery_days']): ?>
                        <p><strong>Tiempo de entrega:</strong> <?= $productData['estimated_delivery_days'] ?> días</p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($productData['age_restricted']): ?>
                    <p style="color: #e53e3e;"><strong>⚠️ Producto restringido para mayores de 18 años</strong></p>
                <?php endif; ?>
            </div>

            <!-- Acciones del producto -->
            <div class="product-actions">
                <!-- Selector de cantidad -->
                <div class="quantity-selector">
                    <label for="quantity"><strong>Cantidad:</strong></label>
                    <div class="quantity-controls">
                        <button type="button" class="quantity-btn" onclick="updateQuantity(-1)">−</button>
                        <input type="number" id="quantity" class="quantity-input" value="1" min="1" 
                               max="<?= $productData['type'] === 'stock' ? $productData['stock'] : 99 ?>">
                        <button type="button" class="quantity-btn" onclick="updateQuantity(1)">+</button>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="action-buttons">
                    <button type="button" class="btn-buy-now" onclick="showBuyNowOptions()">
                        <i class="fas fa-bolt"></i> Comprar Ahora
                    </button>
                    <button type="button" class="btn-add-cart" onclick="addToCart()">
                        <i class="fas fa-cart-plus"></i> Agregar al Carrito
                    </button>
                </div>

                <!-- Opciones para compra directa -->
                <div id="cartOptions" class="cart-options">
                    <h4 style="margin-bottom: 1rem;">¿Qué deseas hacer con tu carrito actual?</h4>
                    <div style="display: flex; gap: 1rem;">
                        <button type="button" class="btn-add-cart" style="flex: 1;" onclick="buyNowWithCart()">
                            Incluir productos del carrito
                        </button>
                        <button type="button" class="btn-buy-now" style="flex: 1;" onclick="buyNowOnly()">
                            Solo este producto
                        </button>
                    </div>
                    <button type="button" onclick="hideBuyNowOptions()" style="margin-top: 1rem; background: none; border: 1px solid #ccc; padding: 0.5rem 1rem; border-radius: 4px; cursor: pointer;">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalles del producto -->
    <div class="product-details">
        <div class="details-tabs">
            <button class="tab-button active" onclick="showTab('description')">Descripción</button>
            <button class="tab-button" onclick="showTab('specifications')">Especificaciones</button>
            <button class="tab-button" onclick="showTab('shipping')">Envío</button>
        </div>

        <div id="description" class="tab-content active">
            <p><?= nl2br(htmlspecialchars($productData['description'])) ?></p>
        </div>

        <div id="specifications" class="tab-content">
            <table style="width: 100%; border-collapse: collapse;">
                <tr><td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><strong>Categoría:</strong></td>
                    <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= htmlspecialchars($productData['category_name']) ?></td></tr>
                
                <?php if (!empty($productData['size'])): ?>
                <tr><td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><strong>Tamaño:</strong></td>
                    <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= htmlspecialchars($productData['size']) ?></td></tr>
                <?php endif; ?>
                
                <?php if (!empty($productData['material'])): ?>
                <tr><td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><strong>Material:</strong></td>
                    <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= htmlspecialchars($productData['material']) ?></td></tr>
                <?php endif; ?>
                
                <?php if (!empty($productData['weight'])): ?>
                <tr><td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><strong>Peso:</strong></td>
                    <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= $productData['weight'] ?>g</td></tr>
                <?php endif; ?>
                
                <?php if (!empty($productData['dimensions'])): ?>
                <tr><td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><strong>Dimensiones:</strong></td>
                    <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= htmlspecialchars($productData['dimensions']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <div id="shipping" class="tab-content">
            <p><strong>Información de envío:</strong></p>
            <?php if ($productData['type'] === 'custom_order'): ?>
                <p>• Este producto se fabrica por encargo</p>
                <?php if ($productData['estimated_delivery_days']): ?>
                    <p>• Tiempo de fabricación: <?= $productData['estimated_delivery_days'] ?> días</p>
                <?php endif; ?>
            <?php else: ?>
                <p>• Producto en stock, listo para envío</p>
            <?php endif; ?>
            <p>• Costo de envío: $15,000 COP</p>
            <p>• Envío gratis en compras superiores a $150,000 COP</p>
            <p>• Cobertura nacional</p>
        </div>

        <div id="reviews" class="tab-content">
            <div class="reviews-container">
                <!-- Estadísticas de reseñas -->
                <div class="reviews-stats" id="reviewsStats">
                    <div class="loading-placeholder">
                        <p>Cargando reseñas...</p>
                    </div>
                </div>

                <!-- Lista de reseñas -->
                <div class="reviews-list" id="reviewsList">
                    <!-- Las reseñas se cargarán aquí dinámicamente -->
                </div>

                <!-- Botón para cargar más reseñas -->
                <div class="load-more-section" id="loadMoreSection" style="display: none;">
                    <button id="loadMoreBtn" class="btn-load-more" onclick="loadMoreReviews()">
                        Ver más reseñas
                    </button>
                </div>

                <!-- Estado sin reseñas -->
                <div class="no-reviews" id="noReviewsState" style="display: none;">
                    <img src="public/icons/buenos-comentarios.png" alt="Sin reseñas" class="no-reviews-icon">
                    <h4>Aún no hay reseñas</h4>
                    <p>Sé el primero en dejar una reseña de este producto</p>
                </div>
            </div>
            </div>
    </div>

    <!-- Productos relacionados -->
    <?php if (!empty($relatedProducts)): ?>
        <div class="related-products" style="margin: 3rem 0;">
            <h3 style="margin-bottom: 2rem;">Productos relacionados</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <?php foreach (array_slice($relatedProducts, 0, 4) as $related): ?>
                    <div style="background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden;">
                        <a href="index.php?controller=product&action=viewProduct&id=<?= $related['id'] ?>" style="text-decoration: none; color: inherit;">
                            <?php if (!empty($related['primary_image'])): ?>
                                <img src="<?= htmlspecialchars($related['primary_image']) ?>" 
                                     alt="<?= htmlspecialchars($related['name']) ?>"
                                     style="width: 100%; height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div style="width: 100%; height: 200px; background: #f1f5f9; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-image" style="font-size: 2rem; color: #94a3b8;"></i>
                                </div>
                            <?php endif; ?>
                            <div style="padding: 1rem;">
                                <h4 style="margin-bottom: 0.5rem;"><?= htmlspecialchars($related['name']) ?></h4>
                                <p style="color: #27ae60; font-weight: 600;">$<?= number_format($related['current_price'], 0) ?></p>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

<!-- Sección de Reseñas -->
<section id="reviews" class="product-reviews-section">
    <div class="reviews-container">
        <div class="reviews-header">
            <h2>
                <img src="public/icons/buenos-comentarios.png" alt="Reseñas" class="section-icon">
                💬 Reseñas de Clientes
            </h2>
            <p>Opiniones verificadas de compradores reales</p>
        </div>

        <?php if (isset($reviewStats) && $reviewStats['total_reviews'] > 0): ?>
            <!-- Estadísticas de reseñas -->
            <div class="reviews-stats">
                <div class="overall-rating">
                    <div class="rating-score">
                        <span class="score"><?php echo number_format($reviewStats['average_rating'], 1); ?></span>
                        <div class="stars">
                            <?php 
                            $avgRating = round($reviewStats['average_rating']);
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <span class="star <?php echo $i <= $avgRating ? 'filled' : ''; ?>">⭐</span>
                            <?php endfor; ?>
                        </div>
                        <span class="total-reviews"><?php echo $reviewStats['total_reviews']; ?> reseñas</span>
                    </div>
                </div>
                
                <div class="rating-breakdown">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <?php 
                        $count = $reviewStats["rating_$i"];
                        $percentage = $reviewStats['total_reviews'] > 0 ? ($count / $reviewStats['total_reviews']) * 100 : 0;
                        ?>
                        <div class="rating-bar">
                            <span class="rating-label"><?php echo $i; ?> ⭐</span>
                            <div class="bar-container">
                                <div class="bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <span class="rating-count"><?php echo $count; ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Botón para dejar reseña -->
            <?php if (isset($canUserReview) && $canUserReview): ?>
                <div class="leave-review-section">
                    <div class="leave-review-card">
                        <div class="review-prompt">
                            <img src="public/icons/corazon.png" alt="Corazón" class="prompt-icon">
                            <div class="prompt-text">
                                <h4>¿Ya recibiste tu producto?</h4>
                                <p>Comparte tu experiencia con otros clientes</p>
                            </div>
                        </div>
                        <a href="#" onclick="findUserOrder(<?php echo $product['id']; ?>)" class="btn-leave-review">
                            <img src="public/icons/buenos-comentarios.png" alt="Reseña">
                            ✍️ Escribir Reseña
                        </a>
                    </div>
                </div>
            <?php elseif (isset($userHasReview) && $userHasReview): ?>
                <div class="leave-review-section">
                    <div class="user-has-review">
                        <img src="public/icons/me-gusta.png" alt="Gracias" class="thanks-icon">
                        <span>¡Gracias por tu reseña!</span>
                    </div>
                </div>
            <?php elseif (isLoggedIn()): ?>
                <div class="leave-review-section">
                    <div class="cannot-review">
                        <img src="public/icons/informe.png" alt="Info" class="info-icon">
                        <span>Solo los clientes que compraron este producto pueden dejar reseñas</span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Lista de reseñas -->
            <div class="reviews-list">
                <?php foreach ($productReviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar">
                                    <?php 
                                        $firstName = isset($review['first_name']) && $review['first_name'] !== null ? $review['first_name'] : '';
                                        echo strtoupper(substr($firstName, 0, 1)); 
                                    ?>
                                </div>
                                <div class="reviewer-details">
                                    <h4><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h4>
                                    <div class="verified-purchase">
                                        <img src="public/icons/marca-de-verificacion.png" alt="Verificado" class="verified-icon">
                                        <span>Compra verificada</span>
                                    </div>
                                </div>
                            </div>
                            <div class="review-meta">
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star <?php echo $i <= $review['rating'] ? 'filled' : ''; ?>">⭐</span>
                                    <?php endfor; ?>
                                </div>
                                <span class="review-date"><?php echo date('d/m/Y', strtotime($review['created_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="review-content">
                            <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            
                            <?php if (!empty($review['image'])): ?>
                                <div class="review-media">
                                    <img src="<?php echo htmlspecialchars($review['image']); ?>" 
                                         alt="Foto del cliente" 
                                         class="review-image"
                                         onclick="openImageModal(this.src)">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="review-actions">
                            <button class="review-helpful" onclick="markHelpful(<?php echo $review['id']; ?>)">
                                <img src="public/icons/me-gusta.png" alt="Útil">
                                👍 Útil
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        <?php else: ?>
            <!-- Sin reseñas aún -->
            <div class="no-reviews">
                <div class="no-reviews-content">
                    <img src="public/icons/buenos-comentarios.png" alt="Sin reseñas" class="no-reviews-icon">
                    <h3>¡Sé el primero en dejar una reseña!</h3>
                    <p>Ayuda a otros clientes compartiendo tu experiencia con este producto.</p>
                    
                    <?php if (isset($canUserReview) && $canUserReview): ?>
                        <a href="#" onclick="findUserOrder(<?php echo $product['id']; ?>)" class="btn-first-review">
                            <img src="public/icons/buenos-comentarios.png" alt="Reseña">
                            ✍️ Escribir Primera Reseña
                        </a>
                    <?php elseif (!isLoggedIn()): ?>
                        <a href="index.php?controller=user&action=login" class="btn-login-to-review">
                            <img src="public/icons/usuario.png" alt="Login">
                            🔑 Iniciar Sesión para Reseñar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Modal para imágenes de reseñas -->
<div id="imageModal" class="image-modal" style="display: none;" onclick="closeImageModal()">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <img id="modalImage" src="" alt="Imagen de reseña">
    </div>
</div>


</div>



<!-- JavaScript para funcionalidad -->
<script>
let currentProductId = <?= $productData['id'] ?>;
let currentQuantity = 1;
let hasCartItems = false;

// Verificar si hay items en el carrito al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    checkCartStatus();
});

// Función para abrir modal de imagen
function openImageModal(imageSrc) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modal.style.display = 'flex';
    modalImg.src = imageSrc;
}

// Función para cerrar modal
function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}

// Función para marcar reseña como útil
function markHelpful(reviewId) {
    // Implementar funcionalidad de "útil" si es necesario
    console.log('Marcar como útil:', reviewId);
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});

// Función para buscar orden del usuario para un producto específico
function findUserOrder(productId) {
    fetch('index.php?controller=user&action=findOrderForProduct', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.order_id) {
            window.location.href = `index.php?controller=user&action=createReview&product_id=${productId}&order_id=${data.order_id}`;
        } else {
            alert('No se pudo encontrar una orden válida para este producto.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al buscar la orden. Intenta de nuevo.');
    });
}

// Verificar estado del carrito
function checkCartStatus() {
    fetch('index.php?controller=cart&action=getCartContent')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.cart.item_count > 0) {
                hasCartItems = true;
            }
        })
        .catch(error => console.error('Error:', error));
}

// Cambiar imagen principal
window.changeMainImage = function(imagePath, thumbnail) {
    document.getElementById('mainImage').src = imagePath;
    // Actualizar clase active en thumbnails
    document.querySelectorAll('.thumbnail').forEach(thumb => thumb.classList.remove('active'));
    thumbnail.classList.add('active');
};

// Actualizar cantidad
function updateQuantity(change) {
    const quantityInput = document.getElementById('quantity');
    const newQuantity = parseInt(quantityInput.value) + change;
    const maxQuantity = parseInt(quantityInput.max);
    
    if (newQuantity >= 1 && newQuantity <= maxQuantity) {
        quantityInput.value = newQuantity;
        currentQuantity = newQuantity;
    }
}

// Agregar al carrito
function addToCart() {
    const quantity = document.getElementById('quantity').value;
    
    fetch('index.php?controller=cart&action=addToCart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${currentProductId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar mensaje de éxito
            showNotification('Producto agregado al carrito', 'success');
            hasCartItems = true;
            
            // Actualizar contador del carrito si existe
            updateCartCount(data.cart_count);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error al agregar producto', 'error');
    });
}

// Mostrar opciones de compra directa
function showBuyNowOptions() {
    if (hasCartItems) {
        document.getElementById('cartOptions').classList.add('show');
    } else {
        buyNowOnly();
    }
}

// Ocultar opciones de compra directa
function hideBuyNowOptions() {
    document.getElementById('cartOptions').classList.remove('show');
}

// Comprar solo este producto
function buyNowOnly() {
    buyNow(false);
}

// Comprar incluyendo carrito
function buyNowWithCart() {
    buyNow(true);
}

// Función principal de compra directa
function buyNow(includeCart) {
    const quantity = document.getElementById('quantity').value;
    
    // Enviar datos al servidor para validación y almacenamiento
    fetch('index.php?controller=cart&action=setBuyNowData', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${currentProductId}&quantity=${quantity}&include_cart=${includeCart ? 1 : 0}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Redirigir al checkout con parámetro especial
            window.location.href = 'index.php?controller=cart&action=checkout&buy_now=1';
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error al procesar la compra', 'error');
    });
}
// Mostrar/ocultar tabs
function showTab(tabName) {
    // Ocultar todos los contenidos
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Quitar clase active de todos los botones
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Mostrar el contenido seleccionado
    document.getElementById(tabName).classList.add('active');
    
    // Activar el botón correspondiente
    event.target.classList.add('active');
}

// Función para mostrar notificaciones
function showNotification(message, type) {
    // Crear elemento de notificación
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#48bb78' : '#f56565'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        z-index: 1000;
        animation: slideInRight 0.3s ease;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Actualizar contador del carrito
function updateCartCount(count) {
    const cartCounts = document.querySelectorAll('.cart-count, .mobile-cart-count');
    cartCounts.forEach(element => {
        element.textContent = count;
        element.style.display = count > 0 ? 'flex' : 'none';
    });
}

// CSS para animaciones de notificación
const notificationStyle = document.createElement('style');
notificationStyle.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(notificationStyle);
</script>