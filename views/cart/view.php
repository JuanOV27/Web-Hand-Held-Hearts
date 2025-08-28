<?php
/**
 * Vista principal del carrito de compras
 */

// Verificar si tenemos datos del carrito
if (!isset($cartDetails)) {
    $cartDetails = ['items' => [], 'totals' => ['final_total' => 0], 'item_count' => 0];
}

$isEmpty = empty($cartDetails['items']);
?>

<!-- CSS específico para el carrito -->
<style>
.cart-page-container {
    max-width: 1200px;
    margin: 2rem auto;
    padding: 0 1rem;
    min-height: 60vh;
}

.cart-header {
    background: linear-gradient(135deg, #9b4dca 0%, #7d2eae 100%);
    color: white;
    padding: 2rem;
    border-radius: 15px 15px 0 0;
    text-align: center;
}

.cart-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.cart-subtitle {
    opacity: 0.9;
    font-size: 1.1rem;
}

.cart-content {
    background: white;
    border-radius: 0 0 15px 15px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.empty-cart {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-cart-icon {
    font-size: 4rem;
    color: #cbd5e0;
    margin-bottom: 1.5rem;
}

.empty-cart-title {
    font-size: 1.8rem;
    color: #4a5568;
    margin-bottom: 1rem;
}

.empty-cart-text {
    color: #718096;
    margin-bottom: 2rem;
    line-height: 1.6;
}

.btn-continue-shopping {
    background: linear-gradient(135deg, #9b4dca 0%, #7d2eae 100%);
    color: white;
    padding: 1rem 2rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: transform 0.3s ease;
    display: inline-block;
}

.btn-continue-shopping:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(155, 77, 202, 0.3);
}

.cart-items-section {
    padding: 2rem;
}

.cart-items-header {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 2px solid #e2e8f0;
    font-weight: 600;
    color: #4a5568;
}

.cart-item {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 1rem;
    align-items: center;
    padding: 1.5rem 0;
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.3s ease;
}

.cart-item:hover {
    background-color: #f8fafc;
}

.item-info {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.item-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.item-image-placeholder {
    width: 80px;
    height: 80px;
    background: #f1f5f9;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
}

.item-details h3 {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 0.5rem;
    line-height: 1.3;
}

.item-meta {
    font-size: 0.9rem;
    color: #718096;
}

.item-category {
    color: #9b4dca;
    font-weight: 500;
}

.offer-badge {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    padding: 0.2rem 0.6rem;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 600;
    margin-top: 0.3rem;
    display: inline-block;
}

.item-price {
    text-align: center;
}

.current-price {
    font-size: 1.2rem;
    font-weight: 700;
    color: #27ae60;
}

.original-price {
    font-size: 0.9rem;
    color: #a0aec0;
    text-decoration: line-through;
    display: block;
    margin-top: 0.2rem;
}

.item-quantity {
    display: flex;
    align-items: center;
    justify-content: center;
}

.quantity-controls {
    display: flex;
    align-items: center;
    border: 2px solid #e2e8f0;
    border-radius: 6px;
    overflow: hidden;
}

.quantity-btn {
    background: #f7fafc;
    border: none;
    padding: 0.5rem 0.8rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
    font-weight: 600;
    color: #4a5568;
}

.quantity-btn:hover {
    background: #edf2f7;
}

.quantity-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.quantity-input {
    border: none;
    text-align: center;
    width: 50px;
    padding: 0.5rem 0.25rem;
    font-weight: 600;
    background: white;
}

.item-total {
    text-align: center;
    font-size: 1.2rem;
    font-weight: 700;
    color: #2d3748;
}

.item-actions {
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-remove {
    background: linear-gradient(135deg, #fc8181 0%, #f56565 100%);
    color: white;
    border: none;
    padding: 0.5rem;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-remove:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(252, 129, 129, 0.3);
}

.cart-summary {
    background: #f8fafc;
    padding: 2rem;
    border-top: 1px solid #e2e8f0;
}

.summary-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 3rem;
}

.cart-actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.btn-clear-cart {
    background: linear-gradient(135deg, #fc8181 0%, #f56565 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-clear-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(252, 129, 129, 0.3);
}

.summary-details {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.summary-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    color: #2d3748;
    text-align: center;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f1f5f9;
}

.summary-row:last-child {
    border-bottom: none;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 2px solid #e2e8f0;
}

.summary-label {
    font-weight: 500;
    color: #4a5568;
}

.summary-value {
    font-weight: 600;
    color: #2d3748;
}

.total-row .summary-label,
.total-row .summary-value {
    font-size: 1.3rem;
    font-weight: 700;
    color: #2d3748;
}

.savings-highlight {
    color: #38a169 !important;
}

.shipping-note {
    background: linear-gradient(135deg, #e6fffa 0%, #b2f5ea 100%);
    border: 1px solid #81e6d9;
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    font-size: 0.9rem;
    color: #234e52;
}

.btn-checkout {
    width: 100%;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border: none;
    padding: 1.2rem 2rem;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 1rem;
}

.btn-checkout:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
}

.btn-checkout:disabled {
    background: #cbd5e0;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* Responsive */
@media (max-width: 768px) {
    .cart-items-header {
        display: none;
    }
    
    .cart-item {
        display: block;
        padding: 1rem;
        border-radius: 8px;
        background: #f8fafc;
        margin-bottom: 1rem;
    }
    
    .item-info {
        margin-bottom: 1rem;
    }
    
    .mobile-item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    
    .summary-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .cart-title {
        font-size: 2rem;
    }
}
</style>

<div class="cart-page-container">
    <div class="cart-header">
        <h1 class="cart-title">🛒 Mi Carrito</h1>
        <p class="cart-subtitle">
            <?= $isEmpty ? 'Tu carrito está vacío' : $cartDetails['item_count'] . ' artículo' . ($cartDetails['item_count'] != 1 ? 's' : '') . ' en tu carrito' ?>
        </p>
    </div>

    <div class="cart-content">
        <?php if ($isEmpty): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2 class="empty-cart-title">Tu carrito está vacío</h2>
                <p class="empty-cart-text">
                    ¡Descubre nuestras increíbles figuras articuladas!<br>
                    Tenemos productos únicos esperándote.
                </p>
                <a href="index.php?controller=product&action=catalog" class="btn-continue-shopping">
                    <i class="fas fa-shopping-bag"></i> Explorar Catálogo
                </a>
            </div>
        <?php else: ?>
            <div class="cart-items-section">
                <div class="cart-items-header">
                    <div>Producto</div>
                    <div>Precio</div>
                    <div>Cantidad</div>
                    <div>Total</div>
                    <div></div>
                </div>

                <?php foreach ($cartDetails['items'] as $item): ?>
                    <div class="cart-item" data-product-id="<?= $item['id'] ?>">
                        <div class="item-info">
                            <?php if (!empty($item['primary_image'])): ?>
                                <img src="<?= htmlspecialchars($item['primary_image']) ?>" 
                                     alt="<?= htmlspecialchars($item['name']) ?>"
                                     class="item-image">
                            <?php else: ?>
                                <div class="item-image-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="item-details">
                                <h3>
                                    <a href="index.php?controller=product&action=viewProduct&id=<?= $item['id'] ?>" 
                                       style="text-decoration: none; color: inherit;">
                                        <?= htmlspecialchars($item['name']) ?>
                                    </a>
                                </h3>
                                <div class="item-meta">
                                    <span class="item-category"><?= htmlspecialchars($item['category_name']) ?></span>
                                    <?php if ($item['type'] === 'custom_order'): ?>
                                        • <span>Por encargo</span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['size'])): ?>
                                        • <span><?= htmlspecialchars($item['size']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['current_discount'] > 0): ?>
                                    <div class="offer-badge">-<?= $item['current_discount'] ?>% OFF</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="item-price">
                            <span class="current-price">$<?= number_format($item['current_price'], 0) ?></span>
                            <?php if ($item['current_discount'] > 0): ?>
                                <span class="original-price">$<?= number_format($item['price'], 0) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="item-quantity">
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn" 
                                        onclick="updateCartQuantity(<?= $item['id'] ?>, <?= $item['cart_quantity'] - 1 ?>)"
                                        <?= $item['cart_quantity'] <= 1 ? 'disabled' : '' ?>>−</button>
                                <input type="number" class="quantity-input" 
                                       value="<?= $item['cart_quantity'] ?>"
                                       min="1" max="<?= $item['type'] === 'stock' ? $item['stock'] : 99 ?>"
                                       onchange="updateCartQuantity(<?= $item['id'] ?>, this.value)">
                                <button type="button" class="quantity-btn"
                                        onclick="updateCartQuantity(<?= $item['id'] ?>, <?= $item['cart_quantity'] + 1 ?>)"
                                        <?= ($item['type'] === 'stock' && $item['cart_quantity'] >= $item['stock']) ? 'disabled' : '' ?>>+</button>
                            </div>
                        </div>

                        <div class="item-total">
                            $<?= number_format($item['line_total_current'], 0) ?>
                        </div>

                        <div class="item-actions">
                            <button type="button" class="btn-remove" 
                                    onclick="removeFromCart(<?= $item['id'] ?>)"
                                    title="Eliminar producto">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>

                        <!-- Versión móvil -->
                        <div class="mobile-item-row" style="display: none;">
                            <span>Precio unitario:</span>
                            <span class="current-price">$<?= number_format($item['current_price'], 0) ?></span>
                        </div>
                        <div class="mobile-item-row" style="display: none;">
                            <span>Total línea:</span>
                            <span class="item-total">$<?= number_format($item['line_total_current'], 0) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <div class="summary-grid">
                    <div class="cart-actions">
                        <a href="index.php?controller=product&action=catalog" class="btn-continue-shopping">
                            <i class="fas fa-arrow-left"></i> Seguir Comprando
                        </a>
                        <button type="button" class="btn-clear-cart" onclick="clearCart()">
                            <i class="fas fa-trash-alt"></i> Vaciar Carrito
                        </button>
                    </div>

                    <div class="summary-details">
                        <h3 class="summary-title">Resumen del Pedido</h3>
                        
                        <div class="summary-row">
                            <span class="summary-label">Subtotal (<?= $cartDetails['item_count'] ?> artículos):</span>
                            <span class="summary-value">$<?= number_format($cartDetails['totals']['subtotal_current'], 0) ?></span>
                        </div>

                        <?php if ($cartDetails['totals']['total_discount'] > 0): ?>
                            <div class="summary-row">
                                <span class="summary-label">Descuentos aplicados:</span>
                                <span class="summary-value savings-highlight">-$<?= number_format($cartDetails['totals']['total_discount'], 0) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="summary-row">
                            <span class="summary-label">Envío:</span>
                            <span class="summary-value">
                                <?php if ($cartDetails['totals']['shipping_cost'] > 0): ?>
                                    $<?= number_format($cartDetails['totals']['shipping_cost'], 0) ?>
                                <?php else: ?>
                                    <span class="savings-highlight">¡Gratis!</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if ($cartDetails['totals']['subtotal_current'] < 150000 && $cartDetails['totals']['subtotal_current'] > 120000): ?>
                            <div class="shipping-note">
                                <i class="fas fa-truck"></i> 
                                ¡Solo te faltan $<?= number_format(150000 - $cartDetails['totals']['subtotal_current'], 0) ?> para envío gratis!
                            </div>
                        <?php elseif ($cartDetails['totals']['shipping_cost'] == 0): ?>
                            <div class="shipping-note">
                                <i class="fas fa-gift"></i> 
                                ¡Felicidades! Calificaste para envío gratuito.
                            </div>
                        <?php endif; ?>

                        <div class="summary-row total-row">
                            <span class="summary-label">Total:</span>
                            <span class="summary-value">$<?= number_format($cartDetails['totals']['final_total'], 0) ?></span>
                        </div>

                        <?php if (isLoggedIn()): ?>
                            <button type="button" class="btn-checkout" onclick="proceedToCheckout()">
                                <i class="fas fa-credit-card"></i> Proceder al Pago
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-checkout" onclick="loginToCheckout()">
                                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión para Comprar
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript para funcionalidad del carrito -->
<script>
// Actualizar cantidad en carrito
function updateCartQuantity(productId, newQuantity) {
    if (newQuantity < 1) return;
    
    fetch('index.php?controller=cart&action=updateQuantity', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${newQuantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload(); // Recargar para mostrar cambios
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar la cantidad');
    });
}

// Eliminar producto del carrito
function removeFromCart(productId) {
    if (!confirm('¿Estás seguro de que quieres eliminar este producto del carrito?')) {
        return;
    }
    
    fetch('index.php?controller=cart&action=removeFromCart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Animar eliminación
            const item = document.querySelector(`[data-product-id="${productId}"]`);
            item.style.transition = 'all 0.3s ease';
            item.style.opacity = '0';
            item.style.transform = 'translateX(-100%)';
            
            setTimeout(() => {
                location.reload();
            }, 300);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al eliminar el producto');
    });
}

// Vaciar carrito completo
function clearCart() {
    if (!confirm('¿Estás seguro de que quieres vaciar todo el carrito?')) {
        return;
    }
    
    fetch('index.php?controller=cart&action=clearCart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al vaciar el carrito');
    });
}

// Proceder al checkout
function proceedToCheckout() {
    window.location.href = 'index.php?controller=cart&action=checkout';
}

// Redirigir a login
function loginToCheckout() {
    window.location.href = 'index.php?controller=user&action=login';
}

// Responsive para móviles
function adjustForMobile() {
    if (window.innerWidth <= 768) {
        document.querySelectorAll('.mobile-item-row').forEach(row => {
            row.style.display = 'flex';
        });
    }
}

// Ejecutar al cargar y redimensionar
document.addEventListener('DOMContentLoaded', adjustForMobile);
window.addEventListener('resize', adjustForMobile);
</script>