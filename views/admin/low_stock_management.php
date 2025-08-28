<?php
// views/admin/low_stock_management.php
require_once 'views/templates/header.php';
?>

<div class="admin-container">
    <div class="admin-header">
        <h1>Gestión de Stock Bajo</h1>
        <a href="index.php?controller=Admin&action=manageCatalog" class="btn btn-secondary">
            <img src="public/icons/cancelar.png" alt="Volver" style="width: 16px; height: 16px;">
            Volver al Catálogo
        </a>
    </div>

    <!-- Estadísticas Generales -->
    <div class="stats-summary">
        <div class="stat-card alert">
            <h3><?php echo count($lowStockProducts); ?></h3>
            <p>Productos con Stock Bajo</p>
        </div>
        <div class="stat-card warning">
            <h3><?php echo number_format($totalValueAtRisk, 0); ?></h3>
            <p>Valor en Riesgo (COP)</p>
        </div>
        <div class="stat-card info">
            <h3><?php echo $averageDaysOutOfStock; ?></h3>
            <p>Días Promedio Sin Stock</p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="Admin">
            <input type="hidden" name="action" value="lowStockProducts">
            
            <select name="category_filter" onchange="this.form.submit()">
                <option value="">Todas las Categorías</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                            <?php echo ($categoryFilter == $category['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="urgency_filter" onchange="this.form.submit()">
                <option value="">Todos los Niveles</option>
                <option value="critical" <?php echo ($urgencyFilter == 'critical') ? 'selected' : ''; ?>>
                    Crítico (Stock = 0)
                </option>
                <option value="warning" <?php echo ($urgencyFilter == 'warning') ? 'selected' : ''; ?>>
                    Advertencia (Stock < Min)
                </option>
            </select>
        </form>
    </div>

    <!-- Tabla de Productos con Stock Bajo -->
    <div class="products-table-container">
        <table class="products-table">
            <thead>
                <tr>
                    <th>
                        <input type="checkbox" id="select-all-header">
                    </th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Stock Actual</th>
                    <th>Stock Mínimo</th>
                    <th>Estado</th>
                    <th>Estadísticas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lowStockProducts as $product): ?>
                    <tr class="product-row <?php echo $product['urgency_level']; ?>">
                        <!-- Checkbox para selección -->
                        <td>
                            <input type="checkbox" 
                                   name="product_checkbox" 
                                   value="<?php echo $product['id']; ?>"
                                   class="product-checkbox">
                        </td>
                        
                        <!-- Información del Producto -->
                        <td class="product-info">
                            <div class="product-details">
                                <?php if ($product['image']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="product-thumbnail">
                                <?php endif; ?>
                                <div>
                                    <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                    <p class="product-price">$<?php echo number_format($product['price'], 0); ?></p>
                                </div>
                            </div>
                        </td>

                        <!-- Categoría -->
                        <td><?php echo htmlspecialchars($product['category_name']); ?></td>

                        <!-- Stock Actual -->
                        <td>
                            <span class="stock-badge <?php echo $product['stock'] == 0 ? 'critical' : 'warning'; ?>">
                                <?php echo $product['stock']; ?>
                            </span>
                        </td>

                        <!-- Stock Mínimo -->
                        <td><?php echo $product['min_stock']; ?></td>

                        <!-- Estado -->
                        <td>
                            <?php if ($product['stock'] == 0): ?>
                                <span class="status-badge critical">Sin Stock</span>
                            <?php else: ?>
                                <span class="status-badge warning">Stock Bajo</span>
                            <?php endif; ?>
                        </td>

                        <!-- Estadísticas de Rendimiento -->
                        <td class="performance-stats">
                            <div class="stat-item">
                                <strong>Ventas (30d):</strong> <?php echo $product['sales_last_30_days']; ?>
                            </div>
                            <div class="stat-item">
                                <strong>Promedio/día:</strong> <?php echo round($product['avg_daily_sales'], 1); ?>
                            </div>
                            <div class="stat-item">
                                <strong>Rating:</strong> 
                                <span class="rating">
                                    <?php echo str_repeat('⭐', round($product['avg_rating'] ?? 0)); ?>
                                    (<?php echo round($product['avg_rating'] ?? 0, 1); ?>)
                                </span>
                            </div>
                            <div class="stat-item">
                                <strong>Días agotado:</strong> 
                                <span class="days-out"><?php echo $product['days_out_of_stock']; ?></span>
                            </div>
                        </td>

                        <!-- Acciones -->
                        <td class="actions">
                            <form method="POST" class="stock-update-form" style="display: inline-block;" 
                                  action="index.php?controller=Admin&action=updateStock">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                
                                <div class="stock-input-group">
                                    <input type="number" 
                                           name="new_stock" 
                                           min="0" 
                                           max="9999"
                                           value="<?php echo max($product['min_stock'], $product['recommended_stock']); ?>"
                                           class="stock-input">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        Actualizar
                                    </button>
                                </div>
                            </form>

                            <div class="quick-actions">
                                <button class="btn btn-sm btn-outline" 
                                        onclick="setRecommendedStock(<?php echo $product['id']; ?>, <?php echo $product['recommended_stock']; ?>)">
                                    Sugerido: <?php echo $product['recommended_stock']; ?>
                                </button>
                                
                                <a href="index.php?controller=Product&action=viewProduct&id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-outline">
                                    Ver Producto
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Acciones en Lote -->
    <div class="bulk-actions">
        <h3>Acciones en Lote</h3>
        <form method="POST" class="bulk-form" action="index.php?controller=Admin&action=bulkStockUpdate">
            
            <div class="bulk-options">
                <label>
                    <input type="checkbox" id="select-all"> Seleccionar Todos
                </label>
                
                <div class="bulk-input-group">
                    <input type="number" name="bulk_stock_amount" 
                           placeholder="Cantidad a agregar" min="1" required>
                    <button type="submit" class="btn btn-warning">
                        Actualizar Seleccionados
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- CSS específico para esta vista -->
<style>
.stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card.alert { border-left: 4px solid #e74c3c; }
.stat-card.warning { border-left: 4px solid #f39c12; }
.stat-card.info { border-left: 4px solid #3498db; }

.filters-section {
    background: white;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.filters-form {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.filters-form select {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    min-width: 200px;
}

.products-table-container {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.products-table {
    width: 100%;
    border-collapse: collapse;
}

.products-table th,
.products-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.products-table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.product-row.critical {
    background-color: #fff5f5;
    border-left: 4px solid #e74c3c;
}

.product-row.warning {
    background-color: #fffdf5;
    border-left: 4px solid #f39c12;
}

.product-info {
    min-width: 250px;
}

.product-details {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.product-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.product-details h4 {
    margin: 0;
    font-size: 0.9rem;
    color: #333;
}

.product-price {
    margin: 0.25rem 0 0 0;
    color: #666;
    font-weight: 600;
}

.stock-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
    color: white;
}

.stock-badge.critical { background-color: #e74c3c; }
.stock-badge.warning { background-color: #f39c12; }

.status-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    color: white;
}

.status-badge.critical { background-color: #e74c3c; }
.status-badge.warning { background-color: #f39c12; }

.performance-stats {
    font-size: 0.85rem;
    min-width: 200px;
}

.stat-item {
    margin-bottom: 0.25rem;
}

.rating {
    color: #f39c12;
}

.days-out {
    color: #e74c3c;
    font-weight: 600;
}

.stock-input-group {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    margin-bottom: 0.5rem;
}

.stock-input {
    width: 80px;
    padding: 0.25rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-align: center;
}

.quick-actions {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
}

.btn-outline {
    background: transparent;
    border: 1px solid #ddd;
    color: #666;
}

.btn-outline:hover {
    background: #f8f9fa;
}

.bulk-actions {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    margin-top: 2rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.bulk-options {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.bulk-input-group {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.bulk-input-group input {
    width: 200px;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
}
</style>

<!-- JavaScript para funcionalidades interactivas -->
<script>
function setRecommendedStock(productId, recommendedStock) {
    const input = document.querySelector(`input[name="new_stock"][form*="${productId}"]`) || 
                 document.querySelector(`tr:has(input[value="${productId}"]) .stock-input`);
    if (input) {
        input.value = recommendedStock;
    }
}

// Seleccionar todos los checkboxes
document.getElementById('select-all')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.product-row input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

// Confirmación para actualizaciones en lote
document.querySelector('.bulk-form')?.addEventListener('submit', function(e) {
    const selectedCount = document.querySelectorAll('.product-row input[type="checkbox"]:checked').length;
    if (selectedCount === 0) {
        e.preventDefault();
        alert('Por favor selecciona al menos un producto.');
        return;
    }
    
    if (!confirm(`¿Estás seguro de actualizar el stock de ${selectedCount} productos?`)) {
        e.preventDefault();
    }
});

// Auto-submit en cambios de stock individuales con confirmación
document.querySelectorAll('.stock-update-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const productName = this.closest('tr').querySelector('h4').textContent;
        const newStock = this.querySelector('input[name="new_stock"]').value;
        
        if (!confirm(`¿Actualizar stock de "${productName}" a ${newStock} unidades?`)) {
            e.preventDefault();
        }
    });
});
</script>

<?php require_once 'views/templates/footer.php'; ?>