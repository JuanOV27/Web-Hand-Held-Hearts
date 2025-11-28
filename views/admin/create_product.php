<?php
/**
 * Vista TRIPLE para productos - Crear Independiente / Crear Drop / Editar Existente
 * VERSIÓN CORREGIDA - Funcionalidad visual restaurada
 */

// Detectar el modo de operación
$isEditMode = isset($productData) && !empty($productData);
$isDropMode = isset($drop) && !empty($drop);

// Determinar contexto
if ($isEditMode) {
    $pageMode = 'edit';
    $pageTitle = $isDropMode ? 'Editar Producto del Drop' : 'Editar Producto Independiente';
    $pageIcon = 'boton-editar.png';
    $primaryColor = '#f59e0b';
    $secondaryColor = '#d97706';
} else {
    $pageMode = 'create';
    $pageTitle = $isDropMode ? 'Agregar Producto al Drop' : 'Crear Producto Independiente';
    $pageIcon = $isDropMode ? 'logotipo-de-dropbox.png' : 'agregar-producto.png';
    $primaryColor = $isDropMode ? 'var(--admin-purple)' : 'var(--admin-success)';
    $secondaryColor = $isDropMode ? '#9639e0' : '#059669';
}
?>

<div class="admin-management triple-mode <?php echo $pageMode; ?>-mode <?php echo $isDropMode ? 'drop-context' : 'independent-context'; ?>">
    <!-- Header dinámico adaptativo -->
    <div class="management-header <?php echo $pageMode; ?>-header">
        <div class="header-content">
            <div class="header-main">
                <img src="public/icons/<?php echo $pageIcon; ?>" alt="<?php echo $pageTitle; ?>" class="header-icon">
                <div class="header-text">
                    <h1><?php echo $pageTitle; ?></h1>
                    
                    <?php if ($isEditMode): ?>
                        <div class="edit-info">
                            <span class="product-id-badge">ID: #<?php echo $productData['id']; ?></span>
                            <span class="edit-mode-badge">Modo Edición</span>
                            <?php if ($isDropMode && isset($drop)): ?>
                                <span class="drop-context-badge"><?php echo htmlspecialchars($drop['drop_code']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($isDropMode): ?>
                        <div class="drop-info">
                            <span class="drop-badge"><?php echo htmlspecialchars($drop['drop_code']); ?></span>
                            <span class="drop-name"><?php echo htmlspecialchars($drop['drop_name']); ?></span>
                            <span class="drop-category">Categoría: <?php echo htmlspecialchars($drop['category_name']); ?></span>
                        </div>
                    <?php else: ?>
                        <p class="header-subtitle">Producto que no pertenece a ninguna colección específica</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <a href="<?php 
                if ($isEditMode && $isDropMode) {
                    echo 'index.php?controller=product&action=manageDrop&id=' . $productData['drop_id'];
                } elseif ($isDropMode) {
                    echo 'index.php?controller=product&action=manageDrop&id=' . $drop['id'];
                } else {
                    echo 'index.php?controller=product&action=manageCatalog';
                }
            ?>" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver <?php 
                    if ($isEditMode && $isDropMode) {
                        echo 'al Drop';
                    } elseif ($isDropMode) {
                        echo 'al Drop';
                    } else {
                        echo 'al Catálogo';
                    }
                ?>
            </a>
        </div>
    </div>

    <div class="create-product-container triple-container">
        <!-- Panel principal del formulario -->
        <div class="product-form-section <?php echo $pageMode; ?>-form <?php echo $isDropMode ? 'drop-form' : 'independent-form'; ?>">
            <div class="form-header">
                <h2>
                    <?php if ($isEditMode): ?>
                        🔧 Modificar Producto
                    <?php elseif ($isDropMode): ?>
                        📦 Nuevo Producto para Drop
                    <?php else: ?>
                        🎯 Producto Independiente
                    <?php endif; ?>
                </h2>
                <div class="mode-indicator <?php echo $pageMode; ?>-indicator <?php echo $isDropMode ? 'drop-indicator' : 'independent-indicator'; ?>">
                    <?php if ($isEditMode): ?>
                        <span class="indicator-icon">🔧</span>
                        <div class="indicator-text">
                            <strong>Modo Edición</strong>
                            <p>Modificando: "<?php echo htmlspecialchars($productData['name']); ?>"</p>
                        </div>
                    <?php elseif ($isDropMode): ?>
                        <span class="indicator-icon">🎨</span>
                        <div class="indicator-text">
                            <strong>Modo Drop</strong>
                            <p>Este producto será parte de la colección "<?php echo htmlspecialchars($drop['drop_name']); ?>"</p>
                        </div>
                    <?php else: ?>
                        <span class="indicator-icon">⭐</span>
                        <div class="indicator-text">
                            <strong>Modo Independiente</strong>
                            <p>Este producto existirá como una pieza única en tu catálogo</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- FORMULARIO ADAPTATIVO -->
            <form action="index.php?controller=product&action=<?php echo $isEditMode ? 'editProduct&id=' . $productData['id'] : 'createProduct'; ?><?php echo ($isDropMode && !$isEditMode) ? '&drop_id=' . $drop['id'] : ''; ?>" 
                  method="POST" enctype="multipart/form-data" class="product-form triple-form" id="productForm">
                
                <?php if ($isDropMode && !$isEditMode): ?>
                    <input type="hidden" name="drop_id" value="<?php echo $drop['id']; ?>">
                    <input type="hidden" name="category_id" value="<?php echo $drop['category_id']; ?>">
                <?php elseif ($isEditMode): ?>
                    <input type="hidden" name="product_id" value="<?php echo $productData['id']; ?>">
                    <?php if (!empty($productData['drop_id'])): ?>
                        <input type="hidden" name="drop_id" value="<?php echo $productData['drop_id']; ?>">
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Información básica -->
                <div class="form-section">
                    <h3>
                        <?php if ($isEditMode): ?>
                            🔧 Información del Producto
                        <?php elseif ($isDropMode): ?>
                            🎨 Información del Diseño
                        <?php else: ?>
                            📦 Información Básica
                        <?php endif; ?>
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">
                                <?php echo ($isDropMode && !$isEditMode) ? 'Nombre del Diseño' : 'Nombre del Producto'; ?> 
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="name" name="name" required 
                                   placeholder="<?php echo ($isDropMode && !$isEditMode) ? 'Ej: Versión Dorada, Edición Especial...' : 'Ej: Figura Articulada Premium, Dragón Místico...'; ?>"
                                   value="<?php echo isset($productData['name']) ? htmlspecialchars($productData['name']) : (isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''); ?>">
                            <small class="field-help">
                                <?php echo ($isDropMode && !$isEditMode) ? 'Nombre específico de esta variante dentro del drop' : 'Nombre distintivo y atractivo para tu producto'; ?>
                            </small>
                        </div>

                        <?php if (!$isDropMode || ($isEditMode && empty($productData['drop_id']))): ?>
                            <div class="form-group">
                                <label for="category_id">Categoría <span class="required">*</span></label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Selecciona una categoría</option>
                                    <?php if (!empty($categories)): ?>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"
                                                    <?php 
                                                    $selectedCategory = isset($productData['category_id']) ? $productData['category_id'] : (isset($_POST['category_id']) ? $_POST['category_id'] : '');
                                                    echo ($selectedCategory == $category['id']) ? 'selected' : ''; 
                                                    ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="field-help">Categoría temática del producto</small>
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label>Categoría del Drop</label>
                                <div class="category-display">
                                    <img src="public/icons/logotipo-de-dropbox.png" alt="Drop" class="category-icon">
                                    <span class="category-name">
                                        <?php echo isset($drop['category_name']) ? htmlspecialchars($drop['category_name']) : htmlspecialchars($productData['category_name']); ?>
                                    </span>
                                    <span class="category-note">Heredada del drop</span>
                                </div>
                                <small class="field-help">La categoría se toma automáticamente del drop padre</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="description">
                            <?php echo ($isDropMode && !$isEditMode) ? 'Descripción del Diseño' : 'Descripción Detallada'; ?> 
                            <span class="required">*</span>
                        </label>
                        <textarea id="description" name="description" rows="4" required
                                  placeholder="<?php echo ($isDropMode && !$isEditMode) ? 'Describe las características específicas de esta variante, materiales especiales, detalles únicos...' : 'Describe las características, materiales, detalles especiales del producto...'; ?>"><?php echo isset($productData['description']) ? htmlspecialchars($productData['description']) : (isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''); ?></textarea>
                        <small class="field-help">
                            <?php echo ($isDropMode && !$isEditMode) ? 'Incluye qué hace único a este diseño dentro del drop' : 'Incluye materiales, dimensiones y características especiales'; ?>
                        </small>
                    </div>
                </div>

                <!-- Precio y disponibilidad -->
                <div class="form-section">
                    <h3>💰 Precio y Disponibilidad</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Precio (COP) <span class="required">*</span></label>
                            <div class="price-input">
                                <span class="currency">$</span>
                                <input type="number" id="price" name="price" required min="1000" step="100"
                                       placeholder="95000"
                                       value="<?php echo isset($productData['price']) ? $productData['price'] : (isset($_POST['price']) ? $_POST['price'] : ''); ?>">
                            </div>
                            <small class="field-help">Precio en pesos colombianos (mínimo $1,000)</small>
                        </div>

                        <div class="form-group">
                            <label for="type">Tipo de Producto <span class="required">*</span></label>
                            <select id="type" name="type" required>
                                <?php 
                                $currentType = isset($productData['type']) ? $productData['type'] : (isset($_POST['type']) ? $_POST['type'] : 'stock');
                                ?>
                                <option value="stock" <?php echo ($currentType == 'stock') ? 'selected' : ''; ?>>
                                    🏪 Con Stock Disponible
                                </option>
                                <option value="custom_order" <?php echo ($currentType == 'custom_order') ? 'selected' : ''; ?>>
                                    🎨 Por Encargo
                                </option>
                            </select>
                            <small class="field-help">Define si tienes existencias o se fabrica bajo pedido</small>
                        </div>
                    </div>

                    <!-- Campos de stock -->
                    <div class="stock-fields" id="stockFields">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="stock">Cantidad en Stock</label>
                                <input type="number" id="stock" name="stock" min="0" 
                                       value="<?php echo isset($productData['stock']) ? $productData['stock'] : (isset($_POST['stock']) ? $_POST['stock'] : '10'); ?>">
                                <small class="field-help">Unidades disponibles para venta inmediata</small>
                            </div>

                            <div class="form-group">
                                <label for="min_stock">Stock Mínimo (Alerta)</label>
                                <input type="number" id="min_stock" name="min_stock" min="0"
                                       value="<?php echo isset($productData['min_stock']) ? $productData['min_stock'] : (isset($_POST['min_stock']) ? $_POST['min_stock'] : '5'); ?>">
                                <small class="field-help">Cantidad mínima antes de mostrar alerta</small>
                            </div>
                        </div>
                    </div>

                    <!-- Campos de encargo personalizado -->
                    <div class="custom-order-fields" id="customOrderFields" style="display: none;">
                        <div class="form-group">
                            <label for="estimated_delivery_days">Días Estimados de Entrega</label>
                            <input type="number" id="estimated_delivery_days" name="estimated_delivery_days" min="1" max="90"
                                   value="<?php echo isset($productData['estimated_delivery_days']) ? $productData['estimated_delivery_days'] : (isset($_POST['estimated_delivery_days']) ? $_POST['estimated_delivery_days'] : '21'); ?>">
                            <small class="field-help">Tiempo estimado para completar el producto por encargo (1-90 días)</small>
                        </div>
                    </div>
                </div>

                <!-- Características físicas -->
                <div class="form-section">
                    <h3>📏 Características del Producto</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="size">Tamaño/Dimensiones</label>
                            <input type="text" id="size" name="size" 
                                   placeholder="Ej: 15 cm altura, 20x15x8 cm..."
                                   value="<?php echo isset($productData['size']) ? htmlspecialchars($productData['size']) : (isset($_POST['size']) ? htmlspecialchars($_POST['size']) : ''); ?>">
                            <small class="field-help">Dimensiones principales del producto</small>
                        </div>

                        <div class="form-group">
                            <label for="material">Material Principal</label>
                            <input type="text" id="material" name="material" 
                                   placeholder="Ej: Resina, PVC, Metal, Cerámica..."
                                   value="<?php echo isset($productData['material']) ? htmlspecialchars($productData['material']) : (isset($_POST['material']) ? htmlspecialchars($_POST['material']) : ''); ?>">
                            <small class="field-help">Material principal de fabricación</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="weight">Peso (gramos)</label>
                            <input type="number" id="weight" name="weight" min="1" step="0.1"
                                   placeholder="250"
                                   value="<?php echo isset($productData['weight']) ? $productData['weight'] : (isset($_POST['weight']) ? $_POST['weight'] : ''); ?>">
                            <small class="field-help">Peso aproximado del producto</small>
                        </div>

                        <div class="form-group">
                            <label for="dimensions">Dimensiones de Empaque</label>
                            <input type="text" id="dimensions" name="dimensions" 
                                   placeholder="Ej: 18x12x10 cm"
                                   value="<?php echo isset($productData['dimensions']) ? htmlspecialchars($productData['dimensions']) : (isset($_POST['dimensions']) ? htmlspecialchars($_POST['dimensions']) : ''); ?>">
                            <small class="field-help">Dimensiones del empaque para envío</small>
                        </div>
                    </div>
                </div>

                <!-- Configuraciones especiales -->
                <div class="form-section">
                    <h3>⚙️ Configuraciones Especiales</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="age_restricted" name="age_restricted" value="1"
                                           <?php echo (isset($productData['age_restricted']) && $productData['age_restricted']) || (isset($_POST['age_restricted']) && $_POST['age_restricted']) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    <div class="checkbox-content">
                                        <strong>🔞 Restricción de Edad (+18)</strong>
                                        <p>Solo visible para usuarios mayores de 18 años</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="featured" name="featured" value="1"
                                           <?php echo (isset($productData['featured']) && $productData['featured']) || (isset($_POST['featured']) && $_POST['featured']) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    <div class="checkbox-content">
                                        <strong>⭐ Producto Destacado</strong>
                                        <p><?php echo ($isDropMode && !$isEditMode) ? 'Destacar dentro del drop y en el catálogo general' : 'Aparecerá en la sección de productos destacados'; ?></p>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="improved-image-section">
        <h3>
            📸 Imágenes del Producto
            <span class="loading-spinner" id="uploadSpinner" style="display: none;"></span>
        </h3>
        
        <p class="section-description">
            Sube hasta 5 imágenes de alta calidad. Haz clic en cualquier imagen para establecerla como principal. 
            Las imágenes se optimizan automáticamente para mejor visualización en el catálogo.
        </p>
        
        <!-- Área de subida mejorada -->
        <div class="enhanced-upload-area" id="enhancedUploadArea">
            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='currentColor'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12'/%3E%3C/svg%3E" alt="Upload" class="upload-icon-enhanced">
            
            <div class="upload-title">Seleccionar Imágenes</div>
            <div class="upload-subtitle">Arrastra y suelta archivos aquí o haz clic para seleccionar</div>
            
            <div class="upload-features">
                <div class="upload-feature">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Hasta 5 imágenes
                </div>
                <div class="upload-feature">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    Máximo 5MB cada una
                </div>
                <div class="upload-feature">
                    <svg class="feature-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    JPG, PNG, GIF, WebP
                </div>
            </div>
            
            <input type="file" id="enhancedImageInput" name="images[]" multiple accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
        </div>

        <!-- Grid de imágenes mejorado -->
        <div class="enhanced-image-grid" id="enhancedImageGrid" style="display: none;">
            <div class="grid-header">
                <div class="grid-title">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"></path>
                    </svg>
                    Imágenes Seleccionadas
                    <span class="image-count" id="imageCount">0</span>
                </div>
                <div class="grid-actions">
                    <button type="button" class="grid-action-btn btn-reorder" id="btnToggleReorder" title="Activar reordenamiento">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z"></path>
                        </svg>
                        Reordenar
                    </button>
                    <button type="button" class="grid-action-btn btn-clear-all" id="btnClearAll" title="Limpiar todas las imágenes">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" clip-rule="evenodd"></path>
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                        </svg>
                        Limpiar Todo
                    </button>
                </div>
            </div>
            
            <div class="enhanced-grid" id="enhancedImageContainer">
                <!-- Las imágenes aparecerán aquí dinámicamente -->
            </div>
        </div>

        <!-- Vista previa de actualización -->
        <div class="enhanced-preview-update" id="previewUpdate" style="display: none;">
            <div class="preview-update-title">✨ Vista previa actualizada</div>
            <div class="preview-update-text">La imagen principal del producto se ha actualizado en la vista previa lateral.</div>
        </div>
    </div>

                <!-- Botones de acción -->
                <div class="form-actions <?php echo $pageMode; ?>-actions <?php echo $isDropMode ? 'drop-actions' : 'independent-actions'; ?>">
                    <button type="button" class="btn-cancel" onclick="window.history.back()">
                        <img src="public/icons/cancelar.png" alt="Cancelar">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-submit <?php echo $pageMode; ?>-btn <?php echo $isDropMode ? 'btn-drop' : 'btn-independent'; ?>">
                        <img src="public/icons/<?php echo $pageIcon; ?>" alt="<?php echo $isEditMode ? 'Guardar' : 'Crear'; ?>">
                        <?php if ($isEditMode): ?>
                            Guardar Cambios
                        <?php elseif ($isDropMode): ?>
                            Agregar al Drop
                        <?php else: ?>
                            Crear Producto
                        <?php endif; ?>
                    </button>
                </div>
            </form>
            <?php if ($isEditMode && !empty($productImages)): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.imageManager && Array.isArray(<?php echo json_encode($productImages); ?>)) {
                    const images = <?php echo json_encode($productImages); ?>;
                    images.forEach(function(img, idx) {
                        // Simular estructura de subida
                        window.imageManager.images.push({
                            src: img.image_path,
                            name: img.name || 'Imagen ' + (idx + 1),
                            size: img.size || 0,
                            id: Date.now() + Math.random(),
                            file: null // No hay File real, pero se puede dejar null
                        });
                    });
                    window.imageManager.primaryIndex = images.findIndex(i => i.is_primary) !== -1 ? images.findIndex(i => i.is_primary) : 0;
                    window.imageManager.updateDisplay();
                    window.imageManager.updateProductPreview(window.imageManager.images[window.imageManager.primaryIndex].src);
                }
            });
            </script>
            <?php endif; ?>
        </div>

        <!-- Panel de vista previa adaptativo MEJORADO -->
<div class="product-preview-section <?php echo $pageMode; ?>-preview <?php echo $isDropMode ? 'drop-preview' : 'independent-preview'; ?>">
    <h3>
        👁️ Vista Previa
        <?php if ($isDropMode): ?>
            <span class="preview-badge drop-badge-small">
                <?php echo isset($drop['drop_code']) ? htmlspecialchars($drop['drop_code']) : (isset($productData['drop_code']) ? htmlspecialchars($productData['drop_code']) : ''); ?>
            </span>
        <?php endif; ?>
        <?php if ($isEditMode): ?>
            <span class="preview-badge edit-badge-small">Editando</span>
        <?php endif; ?>
    </h3>
    
    <?php if ($isDropMode): ?>
        <div class="drop-context">
            <div class="context-header">
                <img src="public/icons/logotipo-de-dropbox.png" alt="Drop" class="context-icon">
                <div class="context-info">
                    <h4><?php echo isset($drop['drop_name']) ? htmlspecialchars($drop['drop_name']) : (isset($productData['drop_name']) ? htmlspecialchars($productData['drop_name']) : 'Drop'); ?></h4>
                    <p><?php echo isset($drop['category_name']) ? htmlspecialchars($drop['category_name']) : (isset($productData['category_name']) ? htmlspecialchars($productData['category_name']) : ''); ?></p>
                </div>
            </div>
            <p class="context-description">
                <?php echo $isEditMode ? 'Editando producto de esta colección' : 'Tu producto será parte de esta colección'; ?>
            </p>
        </div>
    <?php endif; ?>
    
    <!-- NUEVA TARJETA ESTILO CATÁLOGO -->
    <div class="modern-product-card-preview">
        <!-- Contenedor de imagen con editor -->
        <div class="preview-image-container">
            <!-- Herramientas de edición de imagen -->
            <div class="image-editor-tools" id="imageEditorTools" style="display: none;">
                <button type="button" class="tool-btn" id="btnZoomIn" title="Acercar">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M8 4a.5.5 0 01.5.5v3h3a.5.5 0 010 1h-3v3a.5.5 0 01-1 0v-3h-3a.5.5 0 010-1h3v-3A.5.5 0 018 4z"/>
                    </svg>
                </button>
                <button type="button" class="tool-btn" id="btnZoomOut" title="Alejar">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M4.5 7.5a.5.5 0 000 1h7a.5.5 0 000-1h-7z"/>
                    </svg>
                </button>
                <button type="button" class="tool-btn" id="btnResetPosition" title="Restablecer">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
            
            <!-- Imagen con capacidad de arrastre -->
            <div class="preview-image-wrapper" id="previewImageWrapper">
                <img id="previewMainImage" 
                     src="public/icons/<?php echo $pageIcon; ?>" 
                     alt="Vista previa"
                     class="preview-draggable-image">
            </div>
            
            <!-- Badges superpuestos -->
            <div class="preview-badges-overlay">
                <?php if ($isDropMode): ?>
                    <span class="drop-badge-preview">
                        <?php echo isset($drop['drop_code']) ? htmlspecialchars($drop['drop_code']) : (isset($productData['drop_code']) ? htmlspecialchars($productData['drop_code']) : 'DROP'); ?>
                    </span>
                <?php endif; ?>
                <span class="age-badge-preview" id="ageBadgePreview" style="display: none;">+18</span>
                <span class="discount-badge-preview" id="discountBadgePreview" style="display: none;">-20%</span>
            </div>
            
            <!-- Botón de carrito flotante -->
            <button type="button" class="quick-add-cart-preview" title="Agregar al carrito">
                <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
                </svg>
            </button>
            
            <!-- Overlay hover -->
            <div class="preview-hover-overlay">
                <div class="btn-view-product-preview">VISUALIZAR</div>
            </div>
        </div>
        
        <!-- Información del producto -->
        <div class="preview-info-container">
            <h4 class="preview-product-name" id="previewProductName">
                <?php 
                if ($isEditMode) {
                    echo htmlspecialchars($productData['name']);
                } elseif ($isDropMode) {
                    echo 'Nombre del Diseño';
                } else {
                    echo 'Nombre del Producto';
                }
                ?>
            </h4>
            
            <!-- Rating y reseñas -->
            <div class="preview-rating-container">
                <div class="preview-stars">
                    <span class="star filled">★</span>
                    <span class="star filled">★</span>
                    <span class="star filled">★</span>
                    <span class="star filled">★</span>
                    <span class="star half">★</span>
                </div>
                <div class="preview-review-count">0</div>
            </div>
            
            <!-- Precio -->
            <div class="preview-price-container">
                <span class="preview-price-current" id="previewPriceCurrent">$0</span>
            </div>
        </div>
    </div>
    
    <!-- Instrucciones -->
    <div class="preview-instructions">
        <p><strong>💡 Tip:</strong> Una vez que subas una imagen, podrás ajustar su posición y zoom arrastrándola o usando los controles.</p>
    </div>
</div>
    </div>
</div>

<!-- CSS CORREGIDO Y MEJORADO -->
<style>
/* Variables CSS dinámicas */
:root {
    --edit-primary: #f59e0b;
    --edit-secondary: #d97706;
    --edit-accent: #fbbf24;
    --edit-light: #fef3c7;
    --current-primary: <?php echo $primaryColor; ?>;
    --current-secondary: <?php echo $secondaryColor; ?>;
    --admin-primary: #6366f1;
    --admin-secondary: #8b5cf6;
    --admin-success: #10b981;
    --admin-warning: #f59e0b;
    --admin-danger: #ef4444;
    --admin-info: #06b6d4;
    --admin-purple: #8b5cf6;
    --admin-text: #1f2937;
    --admin-text-light: #6b7280;
    --admin-border: #d1d5db;
    --admin-light: #f9fafb;
    --admin-card-bg: #ffffff;
    --admin-radius: 12px;
    --admin-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.modern-product-card-preview {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    margin: 20px 25px;
    transition: transform 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.modern-product-card-preview:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
}

/* Contenedor de imagen con editor */
.preview-image-container {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #f8f9fa;
    overflow: hidden;
}

/* Herramientas de edición */
.image-editor-tools {
    position: absolute;
    top: 10px;
    left: 10px;
    display: flex;
    gap: 5px;
    z-index: 15;
    background: rgba(255, 255, 255, 0.95);
    padding: 5px;
    border-radius: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.tool-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    color: #333;
}

.tool-btn:hover {
    background: #f0f0f0;
    color: #ff4081;
}

.tool-btn:active {
    transform: scale(0.95);
}

/* Wrapper de imagen draggable */
.preview-image-wrapper {
    width: 100%;
    height: 100%;
    position: relative;
    overflow: hidden;
    cursor: move;
}

.preview-draggable-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.1s ease;
    user-select: none;
    -webkit-user-drag: none;
}

/* Badges superpuestos */
.preview-badges-overlay {
    position: absolute;
    top: 12px;
    right: 12px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    z-index: 10;
}

.drop-badge-preview,
.age-badge-preview,
.discount-badge-preview {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.85rem;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.drop-badge-preview {
    background: linear-gradient(135deg, #9b4dca 0%, #b968e0 100%);
    color: white;
}

.age-badge-preview {
    background: linear-gradient(135deg, #e74c3c 0%, #ff6b6b 100%);
    color: white;
}

.discount-badge-preview {
    background: linear-gradient(135deg, #ff4081 0%, #ff6b9d 100%);
    color: white;
}

/* Botón de carrito */
.quick-add-cart-preview {
    position: absolute;
    bottom: 12px;
    right: 12px;
    width: 48px;
    height: 48px;
    background: #ffdd00;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(255, 221, 0, 0.4);
    z-index: 10;
}

.quick-add-cart-preview:hover {
    transform: scale(1.15);
    box-shadow: 0 6px 20px rgba(255, 221, 0, 0.6);
    background: #ffed4e;
}

.quick-add-cart-preview svg {
    color: #1a1a1a;
}

/* Overlay hover */
.preview-hover-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 8;
    pointer-events: none;
}

.modern-product-card-preview:hover .preview-hover-overlay {
    opacity: 1;
}

.btn-view-product-preview {
    background: white;
    color: #1a1a1a;
    padding: 12px 32px;
    border-radius: 25px;
    font-weight: 700;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    transform: translateY(10px);
}

.modern-product-card-preview:hover .btn-view-product-preview {
    transform: translateY(0);
}

/* Información del producto */
.preview-info-container {
    padding: 1.25rem 1rem 1rem 1rem;
}

.preview-product-name {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    margin: 0 0 0.75rem 0;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    min-height: 2.6rem;
}

/* Rating */
.preview-rating-container {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.preview-stars {
    display: flex;
    gap: 2px;
}

.preview-stars .star {
    font-size: 1rem;
    line-height: 1;
}

.preview-stars .star.filled {
    color: #ffc107;
}

.preview-stars .star.half {
    background: linear-gradient(90deg, #ffc107 50%, #e0e0e0 50%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.preview-review-count {
    background: #2196f3;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 700;
}

/* Precio */
.preview-price-container {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.preview-price-current {
    font-size: 1.4rem;
    font-weight: 800;
    color: #2d3748;
}

/* Instrucciones */
.preview-instructions {
    padding: 15px 25px;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.preview-instructions p {
    margin: 0;
    font-size: 0.85rem;
    color: #666;
    line-height: 1.4;
}

/* Estados activos */
.preview-image-wrapper.dragging {
    cursor: grabbing;
}

.preview-draggable-image.dragging {
    transition: none;
}

/* Responsive */
@media (max-width: 768px) {
    .image-editor-tools {
        top: 8px;
        left: 8px;
    }
    
    .tool-btn {
        width: 28px;
        height: 28px;
    }
    
    .quick-add-cart-preview {
        width: 42px;
        height: 42px;
    }
}

/* Clases base para los modos */
.triple-mode {
    transition: all 0.3s ease;
}

.drop-context {
    --mode-primary: var(--admin-purple);
    --mode-secondary: #9639e0;
    --mode-accent: #e879f9;
    --mode-bg: linear-gradient(135deg, #f3e8ff, #e879f9);
}

.independent-context {
    --mode-primary: var(--admin-success);
    --mode-secondary: #059669;
    --mode-accent: #34d399;
    --mode-bg: linear-gradient(135deg, #ecfdf5, #34d399);
}

.edit-mode {
    --mode-primary: var(--edit-primary);
    --mode-secondary: var(--edit-secondary);
    --mode-accent: var(--edit-accent);
    --mode-bg: linear-gradient(135deg, var(--edit-light), var(--edit-accent));
}

/* Header adaptativo */
.management-header {
    background: var(--mode-bg);
    border-bottom: 3px solid var(--mode-primary);
    margin-bottom: 30px;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 25px 30px;
}

.header-main {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    flex: 1;
}

.header-icon {
    width: 60px;
    height: 60px;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
}

.header-text h1 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0 0 10px 0;
    color: var(--mode-primary);
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header-subtitle {
    color: var(--admin-text-light);
    font-size: 1.1rem;
    margin: 0;
    font-style: italic;
}

/* Información específica */
.edit-info,
.drop-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 5px;
}

.product-id-badge,
.edit-mode-badge,
.drop-context-badge,
.drop-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.product-id-badge,
.drop-badge {
    background: var(--mode-primary);
    color: white;
}

.edit-mode-badge {
    background: var(--edit-primary);
    color: white;
}

.drop-context-badge {
    background: var(--admin-purple);
    color: white;
}

.drop-name {
    font-weight: 600;
    color: var(--admin-text);
    font-size: 1.1rem;
}

.drop-category {
    color: var(--admin-text-light);
    font-size: 0.95rem;
}

/* Botón volver */
.btn-back {
    background: rgba(255,255,255,0.9);
    color: var(--mode-primary);
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
    border: 2px solid var(--mode-primary);
}

.btn-back:hover {
    background: var(--mode-primary);
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
}

.btn-back img {
    width: 16px;
    height: 16px;
    transition: filter 0.2s ease;
}

.btn-back:hover img {
    filter: brightness(0) invert(1);
}

/* Container principal */
.triple-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    max-width: 1400px;
    margin: 0 auto;
}

/* Sección del formulario */
.product-form-section {
    background: var(--admin-card-bg);
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    overflow: hidden;
}

.drop-form {
    border-top: 4px solid var(--admin-purple);
}

.independent-form {
    border-top: 4px solid var(--admin-success);
}

.edit-form {
    border-top: 4px solid var(--edit-primary);
}

/* Header del formulario */
.form-header {
    background: var(--mode-bg);
    padding: 25px 30px;
    border-bottom: 1px solid var(--admin-border);
}

.form-header h2 {
    margin: 0 0 15px 0;
    color: var(--mode-primary);
    font-size: 1.6rem;
    font-weight: 700;
}

/* Indicador de modo */
.mode-indicator {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px;
    background: rgba(255,255,255,0.7);
    border-radius: 12px;
    border-left: 4px solid var(--mode-primary);
}

.indicator-icon {
    font-size: 2rem;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

.indicator-text strong {
    color: var(--mode-primary);
    font-size: 1.1rem;
    display: block;
}

.indicator-text p {
    margin: 4px 0 0 0;
    color: var(--admin-text-light);
    font-size: 0.95rem;
}

/* Formulario */
.triple-form {
    padding: 30px;
}

.form-section {
    padding: 25px;
    background: var(--admin-light);
    border-radius: 12px;
    margin-bottom: 20px;
    border-left: 4px solid var(--mode-primary);
}

.form-section h3 {
    margin: 0 0 20px 0;
    color: var(--admin-text);
    font-size: 1.2rem;
    font-weight: 600;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-group label {
    font-weight: 600;
    color: var(--admin-text);
    font-size: 0.9rem;
}

.required {
    color: var(--admin-danger);
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 12px 15px;
    border: 2px solid var(--admin-border);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: all 0.2s ease;
    background: white;
    font-family: inherit;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--mode-primary);
    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
}

.field-help {
    font-size: 0.8rem;
    color: var(--admin-text-light);
}

/* Display de categoría */
.category-display {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    background: var(--mode-bg);
    border: 2px solid var(--mode-primary);
    border-radius: 8px;
}

.category-icon {
    width: 20px;
    height: 20px;
}

.category-name {
    font-weight: 600;
    color: var(--mode-primary);
    flex: 1;
}

.category-note {
    font-size: 0.8rem;
    color: var(--admin-text-light);
    font-style: italic;
}

/* Precio */
.price-input {
    position: relative;
}

.currency {
    position: absolute;
    left: 12px;
    font-weight: bold;
    color: var(--admin-text);
    z-index: 1;
}

.price-input input {
    padding-left: 30px;
}

/* Checkboxes */
.checkbox-group {
    background: white;
    padding: 15px;
    border-radius: 8px;
    border: 2px solid var(--admin-border);
    transition: all 0.2s ease;
    cursor: pointer;
}

.checkbox-group:hover {
    border-color: var(--mode-primary);
}

.checkbox-label {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    margin: 0;
}

.checkbox-label input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    background-color: white;
    border: 2px solid var(--admin-border);
    border-radius: 4px;
    position: relative;
    flex-shrink: 0;
    margin-top: 2px;
    transition: all 0.2s ease;
}

.checkbox-label input:checked ~ .checkmark {
    background-color: var(--mode-primary);
    border-color: var(--mode-primary);
}

.checkmark:after {
    content: "";
    position: absolute;
    display: none;
    left: 6px;
    top: 2px;
    width: 6px;
    height: 12px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.checkbox-label input:checked ~ .checkmark:after {
    display: block;
}

.checkbox-content strong {
    color: var(--admin-text);
    font-size: 0.95rem;
}

.checkbox-content p {
    margin: 2px 0 0 0;
    font-size: 0.85rem;
    color: var(--admin-text-light);
}

/* Subida de imágenes */
.image-upload-simple {
    margin-top: 10px;
}

.upload-area {
    border: 2px dashed var(--admin-border);
    border-radius: 12px;
    background: var(--admin-light);
    padding: 40px 20px;
    text-align: center;
    transition: all 0.3s ease;
    cursor: pointer;
}

.upload-area:hover {
    border-color: var(--mode-primary);
    background: rgba(139, 92, 246, 0.05);
}

.upload-icon {
    width: 48px;
    height: 48px;
    opacity: 0.6;
    margin-bottom: 15px;
}

.upload-area h4 {
    margin: 0 0 8px 0;
    color: var(--admin-text);
    font-size: 1.1rem;
}

.upload-area p {
    margin: 0;
    color: var(--admin-text-light);
    font-size: 0.9rem;
}

.file-input {
    display: none;
}

/* Vista previa de imágenes */
.image-preview-simple {
    margin-top: 20px;
    padding: 20px;
    background: white;
    border-radius: 8px;
    border: 1px solid var(--admin-border);
}

.image-preview-simple h4 {
    margin: 0 0 15px 0;
    color: var(--admin-text);
    font-size: 1rem;
}

.preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 10px;
    margin-bottom: 15px;
}

.preview-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: 8px;
    overflow: hidden;
    background: var(--admin-light);
    border: 2px solid var(--admin-border);
}

.preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.remove-btn {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    border: none;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    cursor: pointer;
    font-size: 14px;
}

.btn-clear {
    background: var(--admin-danger);
    color: white;
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
}

/* Botones de acción */
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 15px;
    padding: 25px 30px;
    background: white;
    border-top: 1px solid var(--admin-border);
    margin: 0 -30px -30px -30px;
}

.btn-cancel,
.btn-submit {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 14px 24px;
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.95rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.btn-cancel {
    background: white;
    color: var(--admin-text);
    border: 2px solid var(--admin-border);
}

.btn-submit {
    color: white;
    background: var(--mode-primary);
}

.btn-cancel:hover {
    background: var(--admin-light);
}

.btn-submit:hover {
    transform: translateY(-2px);
    filter: brightness(1.1);
}

.btn-cancel img,
.btn-submit img {
    width: 18px;
    height: 18px;
}

.btn-submit img {
    filter: brightness(0) invert(1);
}

/* Vista previa del producto */
.product-preview-section {
    height: fit-content;
    position: sticky;
    top: 20px;
    background: var(--admin-card-bg);
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    overflow: hidden;
}

.product-preview-section h3 {
    margin: 0;
    color: var(--mode-primary);
    font-size: 1.3rem;
    font-weight: 700;
    padding: 20px 25px;
    background: var(--mode-bg);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.preview-badge {
    font-size: 0.7rem;
    padding: 4px 8px;
    border-radius: 12px;
    background: var(--mode-primary);
    color: white;
}

/* Contexto del drop */
.drop-context {
    padding: 20px 25px;
    background: rgba(139, 92, 246, 0.05);
    border-bottom: 1px solid var(--admin-border);
}

.context-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}

.context-icon {
    width: 24px;
    height: 24px;
}

.context-info h4 {
    margin: 0;
    color: var(--admin-purple);
    font-size: 1rem;
    font-weight: 600;
}

.context-info p {
    margin: 2px 0 0 0;
    color: var(--admin-text-light);
    font-size: 0.85rem;
}

.context-description {
    margin: 0;
    color: var(--admin-text-light);
    font-size: 0.9rem;
    font-style: italic;
}

/* Tarjeta de vista previa */
.product-preview-card {
    background: white;
    margin: 20px 25px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 2px solid rgba(139, 92, 246, 0.2);
}

.preview-image {
    position: relative;
    height: 200px;
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    display: flex;
    align-items: center;
    justify-content: center;
}

.preview-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 20px;
}

.preview-badges {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.age-badge,
.featured-badge,
.drop-badge-preview,
.edit-badge-preview {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: bold;
    text-align: center;
    min-width: 30px;
}

.age-badge {
    background: var(--admin-danger);
    color: white;
}

.featured-badge {
    background: var(--admin-warning);
    color: white;
}

.drop-badge-preview {
    background: var(--admin-purple);
    color: white;
}

.edit-badge-preview {
    background: var(--edit-primary);
    color: white;
}

.preview-info {
    padding: 20px;
}

.preview-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
    gap: 10px;
}

.preview-header h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--admin-text);
    flex: 1;
}

.preview-category {
    background: var(--mode-primary);
    color: white;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 500;
    white-space: nowrap;
}

.preview-price {
    margin: 0 0 12px 0;
    font-size: 1.4rem;
    font-weight: bold;
    color: var(--admin-success);
}

.preview-description {
    margin: 0 0 15px 0;
    font-size: 0.9rem;
    color: var(--admin-text-light);
    line-height: 1.4;
    font-style: italic;
}

.preview-details {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.detail-item {
    font-size: 0.85rem;
    color: var(--admin-text);
}

.detail-item strong {
    color: var(--admin-text);
}

/* Acciones drop */
.drop-actions-preview {
    padding: 15px 25px 25px 25px;
}

.btn-view-drop {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px;
    background: linear-gradient(135deg, var(--admin-purple), #9639e0);
    color: white;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-view-drop:hover {
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
}

.btn-view-drop img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Responsive */
@media (max-width: 1024px) {
    .triple-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .product-preview-section {
        position: static;
        order: -1;
    }
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .header-content {
        flex-direction: column;
        gap: 15px;
    }
    
    .preview-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 480px) {
    .edit-info,
    .drop-info {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 8px;
    }
    
    .preview-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}


 /* Estilos específicos para el módulo de imágenes mejorado */
        .improved-image-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid var(--admin-purple);
        }

        .improved-image-section h3 {
            margin: 0 0 20px 0;
            color: var(--admin-text);
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-description {
            color: var(--admin-text-light);
            margin-bottom: 20px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        /* Área de subida mejorada */
        .enhanced-upload-area {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            background: linear-gradient(135deg, #f9fafb, #f3f4f6);
            padding: 40px 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .enhanced-upload-area:hover {
            border-color: var(--admin-purple);
            background: linear-gradient(135deg, #f3e8ff, #e879f9);
            transform: translateY(-2px);
        }

        .enhanced-upload-area::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .enhanced-upload-area:hover::before {
            opacity: 1;
        }

        .upload-icon-enhanced {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            opacity: 0.7;
            transition: all 0.3s ease;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
        }

        .enhanced-upload-area:hover .upload-icon-enhanced {
            opacity: 1;
            transform: scale(1.1);
        }

        .upload-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--admin-text);
            margin-bottom: 8px;
        }

        .upload-subtitle {
            font-size: 0.95rem;
            color: var(--admin-text-light);
            margin-bottom: 20px;
        }

        .upload-features {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .upload-feature {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: var(--admin-text-light);
        }

        .feature-icon {
            width: 16px;
            height: 16px;
            color: var(--admin-success);
        }

        /* Grid de imágenes mejorado */
        .enhanced-image-grid {
            margin-top: 25px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .grid-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f3f4f6;
        }

        .grid-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--admin-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .image-count {
            background: var(--admin-purple);
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .grid-actions {
            display: flex;
            gap: 10px;
        }

        .grid-action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-clear-all {
            background: #ef4444;
            color: white;
        }

        .btn-clear-all:hover {
            background: #dc2626;
        }

        .btn-reorder {
            background: var(--admin-info);
            color: white;
        }

        .btn-reorder:hover {
            background: #0891b2;
        }

        .enhanced-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            min-height: 100px;
        }

        /* Elemento de imagen mejorado */
        .enhanced-image-item {
            position: relative;
            aspect-ratio: 1;
            border-radius: 12px;
            overflow: hidden;
            background: #f9fafb;
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
            cursor: pointer;
            group: image-item;
        }

        .enhanced-image-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: var(--admin-purple);
        }

        .enhanced-image-item.is-primary {
            border-color: var(--admin-success);
            border-width: 3px;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        .enhanced-image-item.is-dragging {
            opacity: 0.5;
            transform: rotate(5deg);
            z-index: 1000;
        }

        .image-container {
            width: 100%;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .enhanced-image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .enhanced-image-item:hover img {
            transform: scale(1.05);
        }

        /* Overlay de imagen */
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.1), transparent, rgba(0,0,0,0.7));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .enhanced-image-item:hover .image-overlay {
            opacity: 1;
        }

        /* Badges de imagen */
        .image-badges {
            position: absolute;
            top: 8px;
            left: 8px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            z-index: 10;
        }

        .image-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-align: center;
            min-width: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .badge-primary {
            background: var(--admin-success);
            color: white;
        }

        .badge-order {
            background: var(--admin-purple);
            color: white;
        }

        /* Controles de imagen */
        .image-controls {
            position: absolute;
            bottom: 8px;
            right: 8px;
            display: flex;
            gap: 5px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .enhanced-image-item:hover .image-controls {
            opacity: 1;
        }

        .control-btn {
            width: 28px;
            height: 28px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .btn-make-primary {
            background: var(--admin-success);
            color: white;
        }

        .btn-make-primary:hover {
            background: #059669;
            transform: scale(1.1);
        }

        .btn-remove {
            background: #ef4444;
            color: white;
        }

        .btn-remove:hover {
            background: #dc2626;
            transform: scale(1.1);
        }

        /* Indicador de hacer principal */
        .make-primary-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(16, 185, 129, 0.95);
            color: white;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 20;
            pointer-events: none;
        }

        .enhanced-image-item:hover .make-primary-indicator {
            opacity: 1;
        }

        .enhanced-image-item.is-primary .make-primary-indicator {
            background: rgba(139, 92, 246, 0.95);
        }

        .enhanced-image-item.is-primary:hover .make-primary-indicator::after {
            content: "Principal";
        }

        .enhanced-image-item:not(.is-primary):hover .make-primary-indicator::after {
            content: "Hacer Principal";
        }

        /* Estados de drop */
        .drop-zone {
            border: 2px dashed var(--admin-info);
            background: rgba(6, 182, 212, 0.1);
        }

        .drag-over {
            border-color: var(--admin-success);
            background: rgba(16, 185, 129, 0.1);
            transform: scale(1.02);
        }

        /* Spinner de carga */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--admin-purple);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Vista previa mejorada */
        .enhanced-preview-update {
            margin-top: 20px;
            padding: 15px;
            background: linear-gradient(135deg, #f3e8ff, #e879f9);
            border-radius: 8px;
            border-left: 4px solid var(--admin-purple);
        }

        .preview-update-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--admin-purple);
            margin-bottom: 5px;
        }

        .preview-update-text {
            font-size: 0.8rem;
            color: var(--admin-text-light);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .enhanced-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 10px;
            }

            .upload-features {
                flex-direction: column;
                gap: 10px;
            }

            .grid-header {
                flex-direction: column;
                gap: 10px;
                align-items: stretch;
            }

            .grid-actions {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .enhanced-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }


/* ==========================================
   ESTILOS ADICIONALES PARA VISTA PREVIA MEJORADA
   Agregar estos estilos en style-admin.css o en create_product.php
   ========================================== */

/* Mejoras al contenedor principal de vista previa */
.product-preview-section {
    height: fit-content;
    position: sticky;
    top: 20px;
    background: var(--admin-card-bg, #ffffff);
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
    overflow: hidden;
    transition: all 0.3s ease;
}

.product-preview-section:hover {
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.18);
}

/* Header de la vista previa */
.product-preview-section h3 {
    margin: 0;
    color: var(--mode-primary, #9b4dca);
    font-size: 1.3rem;
    font-weight: 700;
    padding: 20px 25px;
    background: linear-gradient(135deg, 
        rgba(155, 77, 202, 0.1) 0%, 
        rgba(155, 77, 202, 0.05) 100%);
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 2px solid rgba(155, 77, 202, 0.1);
}

/* Badges en el header */
.preview-badge {
    font-size: 0.7rem;
    padding: 4px 10px;
    border-radius: 12px;
    font-weight: 700;
    animation: fadeInScale 0.3s ease;
}

.drop-badge-small {
    background: linear-gradient(135deg, #9b4dca, #b968e0);
    color: white;
}

.edit-badge-small {
    background: linear-gradient(135deg, #3498db, #5dade2);
    color: white;
}

@keyframes fadeInScale {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* Contexto del Drop mejorado */
.drop-context {
    padding: 20px 25px;
    background: linear-gradient(135deg, 
        rgba(139, 92, 246, 0.08) 0%, 
        rgba(139, 92, 246, 0.03) 100%);
    border-bottom: 1px solid rgba(139, 92, 246, 0.15);
    position: relative;
    overflow: hidden;
}

.drop-context::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, 
        rgba(139, 92, 246, 0.1) 0%, 
        transparent 70%);
    border-radius: 50%;
}

.context-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
}

.context-icon {
    width: 28px;
    height: 28px;
    filter: drop-shadow(0 2px 4px rgba(139, 92, 246, 0.3));
}

.context-info h4 {
    margin: 0;
    color: #8b5cf6;
    font-size: 1.05rem;
    font-weight: 700;
}

.context-info p {
    margin: 2px 0 0 0;
    color: #6b7280;
    font-size: 0.85rem;
    font-weight: 500;
}

.context-description {
    margin: 0;
    color: #6b7280;
    font-size: 0.9rem;
    font-style: italic;
    position: relative;
    z-index: 1;
}

/* Animaciones de carga */
@keyframes shimmer {
    0% {
        background-position: -1000px 0;
    }
    100% {
        background-position: 1000px 0;
    }
}

.preview-loading {
    background: linear-gradient(
        90deg,
        #f0f0f0 0%,
        #f8f8f8 50%,
        #f0f0f0 100%
    );
    background-size: 1000px 100%;
    animation: shimmer 2s infinite;
}

/* Mejoras para los controles de zoom */
.tool-btn {
    position: relative;
    overflow: hidden;
}

.tool-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(255, 64, 129, 0.2);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.3s ease, height 0.3s ease;
}

.tool-btn:active::before {
    width: 100%;
    height: 100%;
}

/* Indicador de arrastre */
.preview-image-wrapper::after {
    content: '↔️ Arrastra para ajustar';
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
    z-index: 20;
}

.preview-image-wrapper:hover::after {
    opacity: 1;
}

.preview-image-wrapper.has-image::after {
    content: '↔️ Arrastra para ajustar';
}

.preview-image-wrapper.dragging::after {
    opacity: 0 !important;
}

/* Efecto de enfoque en la imagen */
.preview-draggable-image {
    filter: brightness(1);
    transition: filter 0.3s ease;
}

.modern-product-card-preview:hover .preview-draggable-image {
    filter: brightness(1.05);
}

/* Pulse animation para el botón de carrito */
@keyframes pulse {
    0%, 100% {
        box-shadow: 0 4px 15px rgba(255, 221, 0, 0.4);
    }
    50% {
        box-shadow: 0 4px 25px rgba(255, 221, 0, 0.7);
    }
}

.quick-add-cart-preview {
    animation: pulse 2s infinite;
}

.quick-add-cart-preview:hover {
    animation: none;
}

/* Efecto de brillo en badges */
@keyframes badgeShine {
    0% {
        background-position: -200px 0;
    }
    100% {
        background-position: 200px 0;
    }
}

.discount-badge-preview::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 50%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent,
        rgba(255, 255, 255, 0.3),
        transparent
    );
    animation: badgeShine 3s infinite;
}

/* Mejorar las estrellas de rating */
.preview-stars .star {
    position: relative;
    display: inline-block;
    transition: all 0.2s ease;
}

.preview-stars .star.filled {
    animation: starPop 0.5s ease backwards;
}

@keyframes starPop {
    0% {
        transform: scale(0);
        opacity: 0;
    }
    50% {
        transform: scale(1.2);
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

/* Delay secuencial para las estrellas */
.preview-stars .star:nth-child(1) { animation-delay: 0s; }
.preview-stars .star:nth-child(2) { animation-delay: 0.1s; }
.preview-stars .star:nth-child(3) { animation-delay: 0.2s; }
.preview-stars .star:nth-child(4) { animation-delay: 0.3s; }
.preview-stars .star:nth-child(5) { animation-delay: 0.4s; }

/* Efecto hover en el precio */
.preview-price-current {
    position: relative;
    display: inline-block;
    transition: all 0.3s ease;
}

.modern-product-card-preview:hover .preview-price-current {
    color: #ff4081;
    transform: scale(1.05);
}

/* Tooltip para instrucciones */
.preview-instructions {
    position: relative;
}

.preview-instructions::before {
    content: '';
    position: absolute;
    top: 0;
    left: 25px;
    right: 25px;
    height: 1px;
    background: linear-gradient(
        90deg,
        transparent,
        #e9ecef,
        transparent
    );
}

.preview-instructions p strong {
    color: #ff4081;
}

/* Estado cuando no hay imagen */
.preview-image-container.no-image {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.preview-image-container.no-image::before {
    content: '📸';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 4rem;
    opacity: 0.3;
    z-index: 1;
}

/* Indicador de carga de imagen */
.preview-image-wrapper.loading::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.9);
    z-index: 100;
}

.preview-image-wrapper.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 40px;
    height: 40px;
    margin: -20px 0 0 -20px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #ff4081;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    z-index: 101;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive adicional */
@media (max-width: 1200px) {
    .product-preview-section {
        position: relative;
        top: 0;
        margin-bottom: 30px;
    }
}

@media (max-width: 768px) {
    .product-preview-section h3 {
        font-size: 1.1rem;
        padding: 15px 20px;
    }
    
    .drop-context {
        padding: 15px 20px;
    }
    
    .context-icon {
        width: 24px;
        height: 24px;
    }
    
    .preview-instructions {
        padding: 12px 20px;
    }
    
    .preview-instructions p {
        font-size: 0.8rem;
    }
}

/* Transición suave al cambiar de imagen */
.preview-draggable-image.transitioning {
    animation: imageTransition 0.5s ease;
}

@keyframes imageTransition {
    0% {
        opacity: 0;
        transform: scale(0.95);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}

/* Cursor personalizado durante el arrastre */
.preview-image-wrapper {
    cursor: grab;
}

.preview-image-wrapper.dragging {
    cursor: grabbing;
}

.preview-image-wrapper.dragging * {
    cursor: grabbing !important;
}

/* Grid de referencia (opcional, mostrar solo en hover) */
.preview-image-wrapper.show-grid::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        repeating-linear-gradient(0deg, transparent, transparent 24px, rgba(0,0,0,0.05) 24px, rgba(0,0,0,0.05) 25px),
        repeating-linear-gradient(90deg, transparent, transparent 24px, rgba(0,0,0,0.05) 24px, rgba(0,0,0,0.05) 25px);
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.preview-image-wrapper.show-grid:hover::before {
    opacity: 1;
}

/* Mejora de accesibilidad */
.tool-btn:focus {
    outline: 2px solid #ff4081;
    outline-offset: 2px;
}

.quick-add-cart-preview:focus {
    outline: 3px solid #ffdd00;
    outline-offset: 2px;
}

/* Modo oscuro (opcional) */
@media (prefers-color-scheme: dark) {
    .modern-product-card-preview {
        background: #1a1a1a;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
    }
    
    .preview-product-name {
        color: #f0f0f0;
    }
    
    .preview-price-current {
        color: #f0f0f0;
    }
    
    .preview-instructions {
        background: #2a2a2a;
        border-top-color: #333;
    }
    
    .preview-instructions p {
        color: #a0a0a0;
    }
}
</style>

<!-- JAVASCRIPT CORREGIDO Y OPTIMIZADO -->
<script>
console.log('🚀 Iniciando create_product.php - Versión CORREGIDA');

// Variables globales del contexto
const IS_EDIT_MODE = <?php echo $isEditMode ? 'true' : 'false'; ?>;
const IS_DROP_MODE = <?php echo $isDropMode ? 'true' : 'false'; ?>;
const PRODUCT_DATA = <?php echo $isEditMode ? json_encode($productData) : 'null'; ?>;
const DROP_INFO = <?php echo $isDropMode ? json_encode($drop ?? $productData ?? []) : 'null'; ?>;

console.log('📊 Contexto:', {
    editMode: IS_EDIT_MODE,
    dropMode: IS_DROP_MODE,
    hasProduct: !!PRODUCT_DATA,
    hasDrop: !!DROP_INFO
});



document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 DOM cargado, configurando funcionalidades...');
    
    try {
        // Configurar funcionalidades principales
        setupRealTimePreview();
        setupImageUpload();
        setupDynamicFields();
        setupFormValidation();
        
        // Configuraciones específicas
        if (IS_EDIT_MODE) {
            setupEditModeFeatures();
        }
        
        if (IS_DROP_MODE) {
            setupDropModeFeatures();
        } else {
            setupIndependentModeFeatures();
        }
        
        console.log('✅ Configuración completada exitosamente');
    } catch (error) {
        console.error('❌ Error en configuración:', error);
    }
});

  // Sistema mejorado de manejo de imágenes
        class EnhancedImageManager {
            constructor() {
                this.images = [];
                this.primaryIndex = 0;
                this.maxImages = 5;
                this.maxSize = 5 * 1024 * 1024; // 5MB
                this.allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                this.isReorderMode = false;
                
                this.initializeElements();
                this.bindEvents();
                this.setupDragAndDrop();
            }

            initializeElements() {
                this.uploadArea = document.getElementById('enhancedUploadArea');
                this.fileInput = document.getElementById('enhancedImageInput');
                this.imageGrid = document.getElementById('enhancedImageGrid');
                this.imageContainer = document.getElementById('enhancedImageContainer');
                this.imageCount = document.getElementById('imageCount');
                this.btnClearAll = document.getElementById('btnClearAll');
                this.btnToggleReorder = document.getElementById('btnToggleReorder');
                this.previewUpdate = document.getElementById('previewUpdate');
                this.uploadSpinner = document.getElementById('uploadSpinner');

                // Verificación de input de archivos
                if (!this.fileInput) {
                    console.error('❌ Input de archivos no encontrado: #enhancedImageInput');
                    if (typeof showMessage === 'function') {
                        showMessage('No se encontró el input de archivos (#enhancedImageInput). Verifica el HTML.', 'error');
                    } else {
                        alert('No se encontró el input de archivos (#enhancedImageInput). Verifica el HTML.');
                    }
                }
            }

            bindEvents() {
                // Eventos de área de subida
                this.uploadArea.addEventListener('click', () => this.fileInput.click());
                this.fileInput.addEventListener('change', (e) => this.handleFileSelect(e));
                
                // Eventos de botones
                this.btnClearAll.addEventListener('click', () => this.clearAllImages());
                this.btnToggleReorder.addEventListener('click', () => this.toggleReorderMode());
                
                // Prevenir comportamiento por defecto en drag and drop
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    this.uploadArea.addEventListener(eventName, this.preventDefaults, false);
                    document.body.addEventListener(eventName, this.preventDefaults, false);
                });

                // Efectos visuales para drag and drop
                ['dragenter', 'dragover'].forEach(eventName => {
                    this.uploadArea.addEventListener(eventName, () => this.highlightUploadArea(), false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    this.uploadArea.addEventListener(eventName, () => this.unhighlightUploadArea(), false);
                });

                this.uploadArea.addEventListener('drop', (e) => this.handleDrop(e), false);
            }

            setupDragAndDrop() {
                // Implementar drag and drop para reordenar imágenes
                this.imageContainer.addEventListener('dragstart', (e) => this.handleDragStart(e));
                this.imageContainer.addEventListener('dragover', (e) => this.handleDragOver(e));
                this.imageContainer.addEventListener('drop', (e) => this.handleImageDrop(e));
            }

            preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            highlightUploadArea() {
                this.uploadArea.classList.add('drag-over');
            }

            unhighlightUploadArea() {
                this.uploadArea.classList.remove('drag-over');
            }

            handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                this.processFiles(files);
            }

            handleFileSelect(e) {
                this.processFiles(e.target.files);
            }

            async processFiles(files) {
                this.showSpinner(true);
                
                const validFiles = this.validateFiles(files);
                if (validFiles.length === 0) {
                    this.showSpinner(false);
                    return;
                }

                for (const file of validFiles) {
                    await this.addImage(file);
                }

                this.updateDisplay();
                this.updateFileInput();
                this.showSpinner(false);
            }

            validateFiles(files) {
                const validFiles = [];
                const fileArray = Array.from(files);

                if (this.images.length + fileArray.length > this.maxImages) {
                    this.showMessage(`Solo se permiten máximo ${this.maxImages} imágenes. ${this.maxImages - this.images.length} disponibles.`, 'warning');
                    return [];
                }

                for (const file of fileArray) {
                    if (!this.allowedTypes.includes(file.type)) {
                        this.showMessage(`Tipo de archivo no válido: ${file.name}`, 'error');
                        continue;
                    }

                    if (file.size > this.maxSize) {
                        this.showMessage(`Archivo muy grande: ${file.name} (máximo 5MB)`, 'error');
                        continue;
                    }

                    validFiles.push(file);
                }

                return validFiles;
            }

            async addImage(file) {
                return new Promise((resolve) => {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const imageData = {
                            file: file,
                            src: e.target.result,
                            name: file.name,
                            size: file.size,
                            id: Date.now() + Math.random()
                        };

                        this.images.push(imageData);
                        
                        // Si es la primera imagen, marcarla como principal
                        if (this.images.length === 1) {
                            this.primaryIndex = 0;
                            this.updateProductPreview(imageData.src);
                        }

                        resolve();
                    };
                    reader.readAsDataURL(file);
                });
            }

            updateDisplay() {
                // Mostrar/ocultar grid
                if (this.images.length > 0) {
                    this.imageGrid.style.display = 'block';
                    this.renderImages();
                } else {
                    this.imageGrid.style.display = 'none';
                }

                // Actualizar contador
                this.imageCount.textContent = this.images.length;
            }

            renderImages() {
                this.imageContainer.innerHTML = '';

                this.images.forEach((image, index) => {
                    const imageElement = this.createImageElement(image, index);
                    this.imageContainer.appendChild(imageElement);
                });
            }

            createImageElement(image, index) {
                const isPrimary = index === this.primaryIndex;
                
                const div = document.createElement('div');
                div.className = `enhanced-image-item ${isPrimary ? 'is-primary' : ''}`;
                div.draggable = this.isReorderMode;
                div.dataset.index = index;
                div.dataset.imageId = image.id;

                div.innerHTML = `
                    <div class="image-container">
                        <img src="${image.src}" alt="${image.name}" loading="lazy">
                        <div class="image-overlay"></div>
                        
                        <div class="image-badges">
                            ${isPrimary ? '<div class="image-badge badge-primary">Principal</div>' : ''}
                            <div class="image-badge badge-order">#${index + 1}</div>
                        </div>
                        
                        <div class="image-controls">
                            ${!isPrimary ? `
                                <button type="button" class="control-btn btn-make-primary"
                                        onclick="if(window.imageManager && window.imageManager.setPrimary) window.imageManager.setPrimary(${index})"
                                        title="Hacer principal">
                                    ⭐
                                </button>
                            ` : ''}
                            <button type="button" class="control-btn btn-remove"
                                    onclick="if(window.imageManager && window.imageManager.removeImage) window.imageManager.removeImage(${index})"
                                    title="Eliminar">
                                ✕
                            </button>
                        </div>
                        
                        <div class="make-primary-indicator"></div>
                    </div>
                `;

                // Evento para hacer principal al hacer clic en la imagen
                div.addEventListener('click', (e) => {
                    if (!e.target.closest('.image-controls') && !isPrimary) {
                        this.setPrimary(index);
                    }
                });

                return div;
            }

            setPrimary(index) {
                if (index >= 0 && index < this.images.length && index !== this.primaryIndex) {
                    this.primaryIndex = index;
                    this.updateDisplay();
                    this.updateProductPreview(this.images[index].src);
                    this.updateFileInput();
                    this.showPreviewUpdate();
                    this.showMessage('Imagen principal actualizada', 'success');
                }
            }

            removeImage(index) {
                if (index >= 0 && index < this.images.length) {
                    // Si eliminamos la imagen principal, establecer nueva principal
                    if (index === this.primaryIndex) {
                        this.primaryIndex = index > 0 ? index - 1 : 0;
                        if (this.images.length === 1) {
                            this.resetProductPreview();
                        } else if (this.images.length > 1) {
                            const newPrimaryIndex = index === 0 ? 0 : index - 1;
                            this.updateProductPreview(this.images[newPrimaryIndex].src);
                        }
                    } else if (index < this.primaryIndex) {
                        this.primaryIndex--;
                    }

                    this.images.splice(index, 1);
                    this.updateDisplay();
                    this.updateFileInput();
                    this.showMessage('Imagen eliminada', 'info');
                }
            }

            clearAllImages() {
                this.images = [];
                this.primaryIndex = 0;
                this.updateDisplay();
                this.updateFileInput();
                this.resetProductPreview();
                this.showMessage('Todas las imágenes eliminadas', 'info');
            }

            toggleReorderMode() {
                this.isReorderMode = !this.isReorderMode;
                this.btnToggleReorder.textContent = this.isReorderMode ? 'Finalizar' : 'Reordenar';
                this.btnToggleReorder.style.background = this.isReorderMode ? '#ef4444' : '#06b6d4';
                
                // Actualizar elementos para permitir drag
                const items = this.imageContainer.querySelectorAll('.enhanced-image-item');
                items.forEach(item => {
                    item.draggable = this.isReorderMode;
                    if (this.isReorderMode) {
                        item.style.cursor = 'grab';
                    } else {
                        item.style.cursor = 'pointer';
                    }
                });

                this.showMessage(
                    this.isReorderMode ? 'Modo reordenamiento activado - Arrastra las imágenes' : 'Reordenamiento finalizado',
                    'info'
                );
            }

            updateFileInput() {
                // Crear nuevo FileList para el input
                const dt = new DataTransfer();
                this.images.forEach(image => {
                    dt.items.add(image.file);
                });
                this.fileInput.files = dt.files;
            }

            updateProductPreview(imageSrc) {
                // Actualizar imagen en vista previa del producto
                const previewImage = document.getElementById('previewMainImage');
                if (previewImage) {
                    previewImage.src = imageSrc;
                }
            }

            resetProductPreview() {
                const previewImage = document.getElementById('previewImage');
                if (previewImage) {
                    const defaultIcon = window.IS_DROP_MODE ? 'logotipo-de-dropbox.png' : 'agregar-producto.png';
                    previewImage.src = `public/icons/${defaultIcon}`;
                }
            }

            showPreviewUpdate() {
                this.previewUpdate.style.display = 'block';
                setTimeout(() => {
                    this.previewUpdate.style.display = 'none';
                }, 3000);
            }

            showSpinner(show) {
                this.uploadSpinner.style.display = show ? 'inline-block' : 'none';
            }

            showMessage(message, type) {
                // Usar el sistema de mensajes existente si está disponible
                if (typeof showMessage === 'function') {
                    showMessage(message, type);
                } else {
                    console.log(`${type.toUpperCase()}: ${message}`);
                }
            }

            // Métodos para drag and drop de reordenamiento
            handleDragStart(e) {
                if (!this.isReorderMode) return;
                
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', e.target.outerHTML);
                e.dataTransfer.setData('text/plain', e.target.dataset.index);
                e.target.classList.add('is-dragging');
            }

            handleDragOver(e) {
                if (!this.isReorderMode) return;
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
            }

            handleImageDrop(e) {
                if (!this.isReorderMode) return;
                e.preventDefault();
                
                const draggedIndex = parseInt(e.dataTransfer.getData('text/plain'));
                const targetElement = e.target.closest('.enhanced-image-item');
                
                if (targetElement && targetElement.dataset.index) {
                    const targetIndex = parseInt(targetElement.dataset.index);
                    
                    if (draggedIndex !== targetIndex) {
                        this.reorderImages(draggedIndex, targetIndex);
                    }
                }

                // Limpiar clases de drag
                const items = this.imageContainer.querySelectorAll('.enhanced-image-item');
                items.forEach(item => item.classList.remove('is-dragging'));
            }

            reorderImages(fromIndex, toIndex) {
                const movedImage = this.images.splice(fromIndex, 1)[0];
                this.images.splice(toIndex, 0, movedImage);
                
                // Actualizar índice principal
                if (fromIndex === this.primaryIndex) {
                    this.primaryIndex = toIndex;
                } else if (fromIndex < this.primaryIndex && toIndex >= this.primaryIndex) {
                    this.primaryIndex--;
                } else if (fromIndex > this.primaryIndex && toIndex <= this.primaryIndex) {
                    this.primaryIndex++;
                }

                this.updateDisplay();
                this.updateFileInput();
                this.showMessage('Orden de imágenes actualizado', 'success');
            }
        }

        // Inicializar el gestor de imágenes cuando el DOM esté listo

        let imageManager;

        // Crear un placeholder temporal para evitar errores antes de la inicialización
        window.imageManager = {
            setPrimary: function() { console.warn('⚠️ imageManager aún no está listo'); },
            removeImage: function() { console.warn('⚠️ imageManager aún no está listo'); },
            clearAllImages: function() { console.warn('⚠️ imageManager aún no está listo'); }
        };

        function initImageManagerAndGlobals() {
            imageManager = new EnhancedImageManager();
            window.imageManager = imageManager;
            window.setPrimaryImage = function(index) {
                imageManager.setPrimary(index);
            };
            window.removeImageEnhanced = function(index) {
                imageManager.removeImage(index);
            };
            window.clearAllImagesEnhanced = function() {
                imageManager.clearAllImages();
            };
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initImageManagerAndGlobals);
        } else {
            initImageManagerAndGlobals();
        }


// Configurar vista previa en tiempo real
function setupRealTimePreview() {
    console.log('🔄 Configurando vista previa en tiempo real');
    
    const elements = {
        name: document.getElementById('name'),
        category: document.getElementById('category_id'),
        description: document.getElementById('description'),
        price: document.getElementById('price'),
        size: document.getElementById('size'),
        material: document.getElementById('material'),
        type: document.getElementById('type'),
        ageRestricted: document.getElementById('age_restricted'),
        featured: document.getElementById('featured')
    };
    
    // Configurar event listeners
    setupPreviewUpdaters(elements);
    
    // Inicializar valores existentes
    setTimeout(initializePreviewValues, 100);
}

function setupPreviewUpdaters(elements) {
    // Actualizar nombre
    if (elements.name) {
        elements.name.addEventListener('input', function() {
            updatePreviewName(this.value);
        });
    }
    
    // Actualizar categoría (solo para modo independiente)
    if (elements.category && !IS_DROP_MODE) {
        elements.category.addEventListener('change', function() {
            updatePreviewCategory(this.options[this.selectedIndex].text);
        });
    }
    
    // Actualizar descripción
    if (elements.description) {
        elements.description.addEventListener('input', function() {
            updatePreviewDescription(this.value);
        });
    }
    
    // Actualizar precio
    if (elements.price) {
        elements.price.addEventListener('input', function() {
            updatePreviewPrice(this.value);
        });
    }
    
    // Actualizar características
    if (elements.size) {
        elements.size.addEventListener('input', function() {
            updatePreviewSize(this.value);
        });
    }
    
    if (elements.material) {
        elements.material.addEventListener('input', function() {
            updatePreviewMaterial(this.value);
        });
    }
    
    if (elements.type) {
        elements.type.addEventListener('change', function() {
            updatePreviewType(this.value);
        });
    }
    
    // Actualizar badges
    if (elements.ageRestricted) {
        elements.ageRestricted.addEventListener('change', function() {
            updatePreviewBadge('ageBadge', this.checked);
        });
    }
    
    if (elements.featured) {
        elements.featured.addEventListener('change', function() {
            updatePreviewBadge('featuredBadge', this.checked);
        });
    }
}

// Funciones de actualización de vista previa
function updatePreviewName(value) {
    const preview = document.getElementById('previewName');
    if (preview) {
        const defaultText = IS_DROP_MODE ? 'Nombre del Diseño' : 'Nombre del Producto';
        preview.textContent = value || defaultText;
    }
}

function updatePreviewCategory(text) {
    const preview = document.getElementById('previewCategory');
    if (preview) {
        preview.textContent = text === 'Selecciona una categoría' ? 'Categoría' : text;
    }
}

function updatePreviewDescription(value) {
    const preview = document.getElementById('previewDescription');
    if (preview) {
        const defaultText = IS_DROP_MODE ? 
            'La descripción del diseño aparecerá aquí...' : 
            'La descripción del producto aparecerá aquí...';
        const text = value || defaultText;
        preview.textContent = text.length > 120 ? text.substring(0, 120) + '...' : text;
    }
}

function updatePreviewPrice(value) {
    const preview = document.getElementById('previewPrice');
    if (preview) {
        const price = parseFloat(value) || 0;
        preview.textContent = '$' + price.toLocaleString('es-CO');
    }
}

function updatePreviewSize(value) {
    const preview = document.getElementById('previewSize');
    if (preview) {
        if (value) {
            preview.style.display = 'block';
            const span = preview.querySelector('span');
            if (span) span.textContent = value;
        } else {
            preview.style.display = 'none';
        }
    }
}

function updatePreviewMaterial(value) {
    const preview = document.getElementById('previewMaterial');
    if (preview) {
        if (value) {
            preview.style.display = 'block';
            const span = preview.querySelector('span');
            if (span) span.textContent = value;
        } else {
            preview.style.display = 'none';
        }
    }
}

function updatePreviewType(value) {
    const preview = document.getElementById('previewType');
    if (preview) {
        preview.textContent = value === 'custom_order' ? 'Por encargo' : 'Con stock';
    }
}

function updatePreviewBadge(badgeId, show) {
    const badge = document.getElementById(badgeId);
    if (badge) {
        badge.style.display = show ? 'block' : 'none';
    }
}

// Inicializar valores de vista previa
function initializePreviewValues() {
    const elements = ['name', 'category_id', 'description', 'price', 'size', 'material', 'type', 'age_restricted', 'featured'];
    
    elements.forEach(elementId => {
        const element = document.getElementById(elementId);
        if (element && element.value) {
            const eventType = element.type === 'checkbox' ? 'change' : 
                            (element.tagName === 'SELECT' ? 'change' : 'input');
            element.dispatchEvent(new Event(eventType));
        }
    });
    
    // Para modo drop, inicializar categoría manualmente
    if (IS_DROP_MODE && DROP_INFO) {
        updatePreviewCategory(DROP_INFO.category_name || '');
    }
}

// Configurar subida de imágenes
function setupImageUpload() {
    console.log('📸 Configurando subida de imágenes');
    
    const fileInput = document.getElementById('images');
    const previewContainer = document.getElementById('imagePreviewSimple');
    const previewGrid = document.getElementById('previewGrid');
    const previewImage = document.getElementById('previewImage');
    
    if (!fileInput) {
        console.error('❌ Input de archivos no encontrado');
        return;
    }
    
    fileInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        console.log('📁 Archivos seleccionados:', files.length);
        
        if (files.length === 0) {
            hideImagePreview();
            return;
        }
        
        // Validar archivos
        const validFiles = validateImageFiles(files);
        if (validFiles.length === 0) {
            return;
        }
        
        // Mostrar vista previa
        showImagePreview(validFiles);
        
        // Actualizar imagen principal del producto
        if (validFiles.length > 0 && previewImage) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
            };
            reader.readAsDataURL(validFiles[0]);
        }
    });
    
    function validateImageFiles(files) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        const maxSize = 5 * 1024 * 1024; // 5MB
        const maxFiles = 5;
        
        if (files.length > maxFiles) {
            showMessage(`Solo se permiten máximo ${maxFiles} imágenes.`, 'error');
            return [];
        }
        
        const validFiles = [];
        
        files.forEach((file, index) => {
            if (!allowedTypes.includes(file.type)) {
                showMessage(`El archivo ${file.name} no es un tipo de imagen válido.`, 'error');
                return;
            }
            
            if (file.size > maxSize) {
                showMessage(`La imagen ${file.name} es demasiado grande (máximo 5MB).`, 'error');
                return;
            }
            
            validFiles.push(file);
        });
        
        return validFiles;
    }
    
    function showImagePreview(files) {
        if (!previewContainer || !previewGrid) return;
        
        previewContainer.style.display = 'block';
        previewGrid.innerHTML = '';
        
        files.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewItem = document.createElement('div');
                previewItem.className = 'preview-item';
                previewItem.innerHTML = `
                    <img src="${e.target.result}" alt="Vista previa ${index + 1}">
                    <button type="button" class="remove-btn" onclick="removeImagePreview(${index})" title="Eliminar">×</button>
                    ${index === 0 ? '<div style="position: absolute; bottom: 2px; left: 2px; background: var(--mode-primary); color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 2px;">Principal</div>' : ''}
                `;
                previewGrid.appendChild(previewItem);
            };
            reader.readAsDataURL(file);
        });
    }
    
    function hideImagePreview() {
        if (previewContainer) {
            previewContainer.style.display = 'none';
        }
        if (previewImage) {
            const defaultIcon = IS_DROP_MODE ? 'logotipo-de-dropbox.png' : 'agregar-producto.png';
            previewImage.src = `public/icons/${defaultIcon}`;
        }
    }
}

// Configurar campos dinámicos
function setupDynamicFields() {
    console.log('⚙️ Configurando campos dinámicos');
    
    const typeSelect = document.getElementById('type');
    const stockFields = document.getElementById('stockFields');
    const customOrderFields = document.getElementById('customOrderFields');
    
    if (!typeSelect || !stockFields || !customOrderFields) {
        console.warn('⚠️ Algunos campos dinámicos no encontrados');
        return;
    }
    
    typeSelect.addEventListener('change', function() {
        if (this.value === 'stock') {
            stockFields.style.display = 'block';
            customOrderFields.style.display = 'none';
        } else {
            stockFields.style.display = 'none';
            customOrderFields.style.display = 'block';
        }
    });
    
    // Establecer estado inicial
    const currentType = typeSelect.value || 'stock';
    if (currentType === 'stock') {
        stockFields.style.display = 'block';
        customOrderFields.style.display = 'none';
    } else {
        stockFields.style.display = 'none';
        customOrderFields.style.display = 'block';
    }
}

// Configurar validaciones del formulario
function setupFormValidation() {
    console.log('✅ Configurando validaciones del formulario');
    
    const form = document.getElementById('productForm');
    
    if (!form) {
        console.error('❌ Formulario no encontrado');
        return;
    }
    
    form.addEventListener('submit', function(e) {
        console.log('📋 Validando formulario...');
        
        if (!validateForm()) {
            e.preventDefault();
            return false;
        }
        
        console.log('✅ Formulario válido, enviando...');
        
        // Deshabilitar botón para evitar doble envío
        disableSubmitButton();
        
        const actionText = IS_EDIT_MODE ? 'Guardando cambios...' : 
                          (IS_DROP_MODE ? 'Agregando al drop...' : 'Creando producto...');
        showMessage(actionText, 'info');
    });
}

function validateForm() {
    const name = document.getElementById('name')?.value?.trim();
    const description = document.getElementById('description')?.value?.trim();
    const price = parseFloat(document.getElementById('price')?.value || 0);
    
    // Validación de categoría solo para modo independiente
    let categoryId = null;
    if (!IS_DROP_MODE) {
        categoryId = document.getElementById('category_id')?.value;
    }
    
    if (!name) {
        const fieldLabel = IS_DROP_MODE ? 'nombre del diseño' : 'nombre del producto';
        showMessage(`El ${fieldLabel} es obligatorio.`, 'error');
        document.getElementById('name')?.focus();
        return false;
    }
    
    if (!description) {
        const fieldLabel = IS_DROP_MODE ? 'descripción del diseño' : 'descripción del producto';
        showMessage(`La ${fieldLabel} es obligatoria.`, 'error');
        document.getElementById('description')?.focus();
        return false;
    }
    
    if (!price || price < 1000) {
        showMessage('El precio debe ser de al menos $1,000 COP.', 'error');
        document.getElementById('price')?.focus();
        return false;
    }
    
    // Solo validar categoría en modo independiente
    if (!IS_DROP_MODE && !categoryId) {
        showMessage('Debes seleccionar una categoría para el producto.', 'error');
        document.getElementById('category_id')?.focus();
        return false;
    }
    
    return true;
}

function disableSubmitButton() {
    const form = document.getElementById('productForm');
    const submitBtn = form?.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<img src="public/icons/agregar-producto.png" alt="Procesando" style="width: 18px; height: 18px; filter: brightness(0) invert(1);"> Procesando...';
        
        // Restaurar botón después de 10 segundos en caso de error
        setTimeout(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }, 10000);
    }
}

// Configuraciones específicas del modo edición
function setupEditModeFeatures() {
    console.log('🔧 Configurando características del modo Edición');
    
    // Configurar colores dinámicos
    document.documentElement.style.setProperty('--current-primary', 'var(--edit-primary)');
    document.documentElement.style.setProperty('--current-secondary', 'var(--edit-secondary)');
    
    console.log('🔧 Edición configurada para producto:', PRODUCT_DATA?.name);
}

// Configuraciones específicas del modo drop
function setupDropModeFeatures() {
    console.log('🎨 Configurando características del modo Drop');
    
    // Configurar colores dinámicos
    document.documentElement.style.setProperty('--current-primary', 'var(--admin-purple)');
    document.documentElement.style.setProperty('--current-secondary', '#9639e0');
    
    console.log('🎨 Drop configurado:', DROP_INFO?.drop_name);
}

// Configuraciones específicas del modo independiente  
function setupIndependentModeFeatures() {
    console.log('⭐ Configurando características del modo Independiente');
    
    // Configurar colores dinámicos
    document.documentElement.style.setProperty('--current-primary', 'var(--admin-success)');
    document.documentElement.style.setProperty('--current-secondary', '#059669');
}

// Funciones globales para manejo de imágenes
window.removeImagePreview = function(index) {
    console.log('🗑️ Eliminando imagen:', index);
    
    const fileInput = document.getElementById('images');
    if (!fileInput) return;
    
    try {
        const dt = new DataTransfer();
        const files = Array.from(fileInput.files);
        
        files.forEach((file, i) => {
            if (i !== index) {
                dt.items.add(file);
            }
        });
        
        fileInput.files = dt.files;
        fileInput.dispatchEvent(new Event('change'));
    } catch (error) {
        console.error('Error al remover imagen:', error);
        showMessage('Error al remover la imagen. Intenta de nuevo.', 'error');
    }
};

window.clearImages = function() {
    console.log('🧹 Limpiando todas las imágenes');
    
    const fileInput = document.getElementById('images');
    const previewContainer = document.getElementById('imagePreviewSimple');
    const previewImage = document.getElementById('previewImage');
    
    if (fileInput) {
        fileInput.value = '';
    }
    
    if (previewContainer) {
        previewContainer.style.display = 'none';
    }
    
    if (previewImage) {
        const defaultIcon = IS_DROP_MODE ? 'logotipo-de-dropbox.png' : 'agregar-producto.png';
        previewImage.src = `public/icons/${defaultIcon}`;
    }
};

// Función auxiliar para mostrar mensajes
function showMessage(message, type) {
    console.log(`💬 ${type.toUpperCase()}: ${message}`);
    
    if (typeof systemMessages !== 'undefined') {
        switch(type) {
            case 'success':
                systemMessages.showSuccess(message);
                break;
            case 'error':
                systemMessages.showWarning(message);
                break;
            case 'info':
                systemMessages.showSuccess(message, false);
                break;
            default:
                systemMessages.showSuccess(message);
        }
    } else {
        alert(message);
    }
}

// ===========================================
// SISTEMA DE EDICIÓN DE IMAGEN EN VISTA PREVIA
// ===========================================

class ImagePreviewEditor {
    constructor() {
        this.imageWrapper = document.getElementById('previewImageWrapper');
        this.image = document.getElementById('previewMainImage');
        this.tools = document.getElementById('imageEditorTools');
        
        this.scale = 1;
        this.posX = 0;
        this.posY = 0;
        this.isDragging = false;
        this.startX = 0;
        this.startY = 0;
        
        this.init();
    }
    
    init() {
        if (!this.image || !this.imageWrapper) return;
        
        // Botones de control
        document.getElementById('btnZoomIn')?.addEventListener('click', () => this.zoomIn());
        document.getElementById('btnZoomOut')?.addEventListener('click', () => this.zoomOut());
        document.getElementById('btnResetPosition')?.addEventListener('click', () => this.reset());
        
        // Eventos de arrastre
        this.imageWrapper.addEventListener('mousedown', (e) => this.startDrag(e));
        document.addEventListener('mousemove', (e) => this.drag(e));
        document.addEventListener('mouseup', () => this.endDrag());
        
        // Touch events para móviles
        this.imageWrapper.addEventListener('touchstart', (e) => this.startDrag(e.touches[0]));
        document.addEventListener('touchmove', (e) => this.drag(e.touches[0]));
        document.addEventListener('touchend', () => this.endDrag());
        
        // Scroll para zoom (opcional)
        this.imageWrapper.addEventListener('wheel', (e) => {
            e.preventDefault();
            if (e.deltaY < 0) {
                this.zoomIn();
            } else {
                this.zoomOut();
            }
        });
    }
    
    showTools() {
        if (this.tools) {
            this.tools.style.display = 'flex';
        }
    }
    
    hideTools() {
        if (this.tools) {
            this.tools.style.display = 'none';
        }
    }
    
    zoomIn() {
        this.scale = Math.min(this.scale + 0.1, 3);
        this.updateTransform();
    }
    
    zoomOut() {
        this.scale = Math.max(this.scale - 0.1, 0.5);
        this.updateTransform();
    }
    
    reset() {
        this.scale = 1;
        this.posX = 0;
        this.posY = 0;
        this.updateTransform();
    }
    
    startDrag(e) {
        this.isDragging = true;
        this.startX = e.clientX - this.posX;
        this.startY = e.clientY - this.posY;
        this.imageWrapper.classList.add('dragging');
        this.image.classList.add('dragging');
    }
    
    drag(e) {
        if (!this.isDragging) return;
        
        e.preventDefault();
        this.posX = e.clientX - this.startX;
        this.posY = e.clientY - this.startY;
        this.updateTransform();
    }
    
    endDrag() {
        this.isDragging = false;
        this.imageWrapper.classList.remove('dragging');
        this.image.classList.remove('dragging');
    }
    
    updateTransform() {
        if (!this.image) return;
        
        this.image.style.transform = `translate(${this.posX}px, ${this.posY}px) scale(${this.scale})`;
    }
    
    setNewImage(src) {
        if (!this.image) return;
        
        this.image.src = src;
        this.reset();
        this.showTools();
    }
}

// Instancia global del editor
let imagePreviewEditor;

// Inicializar cuando el documento esté listo
document.addEventListener('DOMContentLoaded', function() {
    imagePreviewEditor = new ImagePreviewEditor();
    
    // Actualizar vista previa cuando se sube una imagen
    const fileInput = document.getElementById('images');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const files = e.target.files;
            if (files && files.length > 0) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    imagePreviewEditor.setNewImage(event.target.result);
                };
                reader.readAsDataURL(files[0]);
            }
        });
    }
    
    // Actualizar nombre en tiempo real
    const nameInput = document.getElementById('name');
    const namePreview = document.getElementById('previewProductName');
    if (nameInput && namePreview) {
        nameInput.addEventListener('input', function() {
            const defaultText = IS_DROP_MODE ? 'Nombre del Diseño' : 'Nombre del Producto';
            namePreview.textContent = this.value || defaultText;
        });
    }
    
    // Actualizar precio en tiempo real
    const priceInput = document.getElementById('price');
    const pricePreview = document.getElementById('previewPriceCurrent');
    if (priceInput && pricePreview) {
        priceInput.addEventListener('input', function() {
            const price = parseFloat(this.value) || 0;
            pricePreview.textContent = '$' + price.toLocaleString('es-CO');
        });
    }
    
    // Actualizar badge de edad
    const ageCheck = document.getElementById('age_restricted');
    const ageBadge = document.getElementById('ageBadgePreview');
    if (ageCheck && ageBadge) {
        ageCheck.addEventListener('change', function() {
            ageBadge.style.display = this.checked ? 'block' : 'none';
        });
    }
});

// ===========================================
// INTEGRACIÓN DEL EDITOR DE VISTA PREVIA CON IMAGE MANAGER
// Agregar este código en create_product.php después del ImageManager existente
// ===========================================

// Extender el ImageManager para actualizar la vista previa
const originalSetPrimary = imageManager.setPrimary.bind(imageManager);
imageManager.setPrimary = function(index) {
    originalSetPrimary(index);
    
    // Actualizar la vista previa con la nueva imagen principal
    const primaryImage = this.images[index];
    if (primaryImage && imagePreviewEditor) {
        imagePreviewEditor.setNewImage(primaryImage.src);
        
        // Mostrar notificación
        showPreviewUpdateNotification();
    }
};

const originalRemoveImage = imageManager.removeImage.bind(imageManager);
imageManager.removeImage = function(index) {
    originalRemoveImage(index);
    
    // Si eliminamos la imagen principal, actualizar con la siguiente
    if (this.images.length > 0 && imagePreviewEditor) {
        imagePreviewEditor.setNewImage(this.images[0].src);
    } else if (this.images.length === 0 && imagePreviewEditor) {
        // Si no hay más imágenes, volver al placeholder
        const pageMode = document.body.dataset.pageMode || 'independent';
        const iconMap = {
            'independent': 'objetivo.png',
            'drop': 'logotipo-de-dropbox.png',
            'edit': 'editar.png'
        };
        imagePreviewEditor.setNewImage('public/icons/' + iconMap[pageMode]);
        imagePreviewEditor.hideTools();
    }
};

// Función para mostrar notificación de actualización
function showPreviewUpdateNotification() {
    const notification = document.createElement('div');
    notification.className = 'preview-update-notification';
    notification.innerHTML = `
        <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <span>Vista previa actualizada</span>
    `;
    
    document.body.appendChild(notification);
    
    // Animar entrada
    setTimeout(() => notification.classList.add('show'), 10);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Mejorar la función de subida de archivos existente
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('images');
    
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const files = Array.from(e.target.files);
            
            if (files.length > 0) {
                // La primera imagen se muestra automáticamente en la vista previa
                const reader = new FileReader();
                reader.onload = function(event) {
                    if (imagePreviewEditor) {
                        imagePreviewEditor.setNewImage(event.target.result);
                        showPreviewUpdateNotification();
                    }
                };
                reader.readAsDataURL(files[0]);
            }
        });
    }
    
    // Sincronizar descuentos si existen
    const discountInput = document.getElementById('discount_percentage');
    const discountBadge = document.getElementById('discountBadgePreview');
    
    if (discountInput && discountBadge) {
        discountInput.addEventListener('input', function() {
            const discount = parseInt(this.value) || 0;
            if (discount > 0) {
                discountBadge.textContent = `-${discount}%`;
                discountBadge.style.display = 'block';
            } else {
                discountBadge.style.display = 'none';
            }
        });
        
        // Inicializar valor existente
        if (discountInput.value) {
            discountInput.dispatchEvent(new Event('input'));
        }
    }
});

// Sistema de guardado de posición de imagen
class ImagePositionSaver {
    constructor() {
        this.positions = {};
        this.currentProductId = document.getElementById('product_id')?.value || 'new';
    }
    
    savePosition(imageUrl, transform) {
        this.positions[imageUrl] = transform;
        
        // Guardar en localStorage para persistencia
        try {
            const saved = JSON.parse(localStorage.getItem('imagePositions') || '{}');
            saved[this.currentProductId] = this.positions;
            localStorage.setItem('imagePositions', JSON.stringify(saved));
        } catch (e) {
            console.warn('No se pudo guardar la posición de la imagen:', e);
        }
    }
    
    loadPosition(imageUrl) {
        try {
            const saved = JSON.parse(localStorage.getItem('imagePositions') || '{}');
            const productPositions = saved[this.currentProductId] || {};
            return productPositions[imageUrl] || null;
        } catch (e) {
            console.warn('No se pudo cargar la posición de la imagen:', e);
            return null;
        }
    }
    
    clearPositions() {
        this.positions = {};
        try {
            const saved = JSON.parse(localStorage.getItem('imagePositions') || '{}');
            delete saved[this.currentProductId];
            localStorage.setItem('imagePositions', JSON.stringify(saved));
        } catch (e) {
            console.warn('No se pudo limpiar las posiciones:', e);
        }
    }
}

// Instancia global del guardador de posiciones
let imagePositionSaver;

// Extender ImagePreviewEditor para incluir guardado de posición
if (typeof ImagePreviewEditor !== 'undefined') {
    const originalUpdateTransform = ImagePreviewEditor.prototype.updateTransform;
    
    ImagePreviewEditor.prototype.updateTransform = function() {
        originalUpdateTransform.call(this);
        
        // Guardar la posición actual
        if (imagePositionSaver && this.image) {
            const transform = {
                scale: this.scale,
                posX: this.posX,
                posY: this.posY
            };
            imagePositionSaver.savePosition(this.image.src, transform);
        }
    };
    
    const originalSetNewImage = ImagePreviewEditor.prototype.setNewImage;
    
    ImagePreviewEditor.prototype.setNewImage = function(src) {
        originalSetNewImage.call(this, src);
        
        // Intentar cargar posición guardada
        if (imagePositionSaver) {
            const savedPosition = imagePositionSaver.loadPosition(src);
            if (savedPosition) {
                this.scale = savedPosition.scale;
                this.posX = savedPosition.posX;
                this.posY = savedPosition.posY;
                this.updateTransform();
            }
        }
    };
}

// Inicializar el guardador de posiciones
document.addEventListener('DOMContentLoaded', function() {
    imagePositionSaver = new ImagePositionSaver();
    
    // Agregar campo oculto para guardar las transformaciones en el formulario
    const form = document.getElementById('productForm');
    if (form) {
        const transformInput = document.createElement('input');
        transformInput.type = 'hidden';
        transformInput.name = 'image_transform';
        transformInput.id = 'imageTransform';
        form.appendChild(transformInput);
        
        // Antes de enviar el formulario, guardar la transformación actual
        form.addEventListener('submit', function(e) {
            if (imagePreviewEditor && imagePreviewEditor.image) {
                const transform = {
                    scale: imagePreviewEditor.scale,
                    posX: imagePreviewEditor.posX,
                    posY: imagePreviewEditor.posY
                };
                transformInput.value = JSON.stringify(transform);
            }
        });
    }
});

// CSS para la notificación
const notificationStyles = document.createElement('style');
notificationStyles.textContent = `
.preview-update-notification {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: linear-gradient(135deg, #4caf50, #66bb6a);
    color: white;
    padding: 16px 24px;
    border-radius: 50px;
    box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 600;
    font-size: 0.95rem;
    z-index: 10000;
    transform: translateY(100px);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.preview-update-notification.show {
    transform: translateY(0);
    opacity: 1;
}

.preview-update-notification svg {
    flex-shrink: 0;
}

@media (max-width: 768px) {
    .preview-update-notification {
        bottom: 20px;
        right: 20px;
        left: 20px;
        padding: 14px 20px;
        font-size: 0.9rem;
    }
}
`;
document.head.appendChild(notificationStyles);


// ==========================================
// CARACTERÍSTICAS AVANZADAS OPCIONALES
// Agregar según necesites funcionalidades extra
// ==========================================

// 1. SISTEMA DE FILTROS DE IMAGEN
// ==========================================
class ImageFilters {
    constructor(imageElement) {
        this.image = imageElement;
        this.filters = {
            brightness: 100,
            contrast: 100,
            saturation: 100,
            blur: 0
        };
    }
    
    applyFilters() {
        const filterString = `
            brightness(${this.filters.brightness}%)
            contrast(${this.filters.contrast}%)
            saturate(${this.filters.saturation}%)
            blur(${this.filters.blur}px)
        `.trim();
        
        this.image.style.filter = filterString;
    }
    
    setBrightness(value) {
        this.filters.brightness = Math.max(0, Math.min(200, value));
        this.applyFilters();
    }
    
    setContrast(value) {
        this.filters.contrast = Math.max(0, Math.min(200, value));
        this.applyFilters();
    }
    
    setSaturation(value) {
        this.filters.saturation = Math.max(0, Math.min(200, value));
        this.applyFilters();
    }
    
    reset() {
        this.filters = {
            brightness: 100,
            contrast: 100,
            saturation: 100,
            blur: 0
        };
        this.applyFilters();
    }
}

// Uso: Agregar panel de filtros en el HTML
function addFiltersPanel() {
    const filtersHTML = `
        <div class="image-filters-panel" id="filtersPanel" style="display: none;">
            <h5>Ajustar Imagen</h5>
            <div class="filter-control">
                <label>Brillo</label>
                <input type="range" id="filterBrightness" min="0" max="200" value="100">
            </div>
            <div class="filter-control">
                <label>Contraste</label>
                <input type="range" id="filterContrast" min="0" max="200" value="100">
            </div>
            <div class="filter-control">
                <label>Saturación</label>
                <input type="range" id="filterSaturation" min="0" max="200" value="100">
            </div>
            <button type="button" id="btnResetFilters">Restablecer Filtros</button>
        </div>
    `;
    
    // Insertar después de las herramientas de edición
    const tools = document.getElementById('imageEditorTools');
    if (tools) {
        tools.insertAdjacentHTML('afterend', filtersHTML);
    }
}

// Inicializar filtros
let imageFilters;
document.addEventListener('DOMContentLoaded', function() {
    const previewImage = document.getElementById('previewMainImage');
    if (previewImage) {
        imageFilters = new ImageFilters(previewImage);
        
        // Event listeners para los controles
        document.getElementById('filterBrightness')?.addEventListener('input', (e) => {
            imageFilters.setBrightness(e.target.value);
        });
        
        document.getElementById('filterContrast')?.addEventListener('input', (e) => {
            imageFilters.setContrast(e.target.value);
        });
        
        document.getElementById('filterSaturation')?.addEventListener('input', (e) => {
            imageFilters.setSaturation(e.target.value);
        });
        
        document.getElementById('btnResetFilters')?.addEventListener('click', () => {
            imageFilters.reset();
            document.getElementById('filterBrightness').value = 100;
            document.getElementById('filterContrast').value = 100;
            document.getElementById('filterSaturation').value = 100;
        });
    }
});


// 2. MODO DE COMPARACIÓN ANTES/DESPUÉS
// ==========================================
class BeforeAfterComparison {
    constructor() {
        this.originalImage = null;
        this.isComparing = false;
    }
    
    saveOriginal(imageSrc) {
        this.originalImage = imageSrc;
    }
    
    toggleComparison() {
        const image = document.getElementById('previewMainImage');
        if (!image || !this.originalImage) return;
        
        this.isComparing = !this.isComparing;
        
        if (this.isComparing) {
            // Mostrar original
            image.dataset.editedSrc = image.src;
            image.src = this.originalImage;
        } else {
            // Volver a la editada
            if (image.dataset.editedSrc) {
                image.src = image.dataset.editedSrc;
            }
        }
    }
}

// Agregar botón de comparación
function addComparisonButton() {
    const tools = document.getElementById('imageEditorTools');
    if (!tools) return;
    
    const compareBtn = document.createElement('button');
    compareBtn.type = 'button';
    compareBtn.className = 'tool-btn';
    compareBtn.id = 'btnCompare';
    compareBtn.title = 'Comparar con original';
    compareBtn.innerHTML = `
        <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
            <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
        </svg>
    `;
    tools.appendChild(compareBtn);
}


// 3. CAPTURA Y DESCARGA DE LA VISTA PREVIA
// ==========================================
class PreviewCapture {
    async capturePreview() {
        const card = document.querySelector('.modern-product-card-preview');
        if (!card) return;
        
        try {
            // Usar html2canvas si está disponible
            if (typeof html2canvas !== 'undefined') {
                const canvas = await html2canvas(card, {
                    backgroundColor: '#ffffff',
                    scale: 2,
                    logging: false
                });
                
                return canvas.toDataURL('image/png');
            } else {
                console.warn('html2canvas no está disponible');
                return null;
            }
        } catch (error) {
            console.error('Error al capturar preview:', error);
            return null;
        }
    }
    
    async downloadPreview() {
        const dataUrl = await this.capturePreview();
        if (!dataUrl) return;
        
        const link = document.createElement('a');
        link.download = `preview_${Date.now()}.png`;
        link.href = dataUrl;
        link.click();
    }
}

// Agregar botón de descarga
function addDownloadButton() {
    const previewSection = document.querySelector('.product-preview-section h3');
    if (!previewSection) return;
    
    const downloadBtn = document.createElement('button');
    downloadBtn.type = 'button';
    downloadBtn.className = 'btn-download-preview';
    downloadBtn.title = 'Descargar vista previa';
    downloadBtn.innerHTML = `
        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/>
        </svg>
    `;
    
    downloadBtn.addEventListener('click', async () => {
        const capture = new PreviewCapture();
        await capture.downloadPreview();
    });
    
    previewSection.appendChild(downloadBtn);
}


// 4. HISTORIAL DE CAMBIOS (UNDO/REDO)
// ==========================================
class ImageHistory {
    constructor() {
        this.history = [];
        this.currentIndex = -1;
        this.maxHistory = 10;
    }
    
    saveState(state) {
        // Eliminar estados futuros si estamos en medio del historial
        this.history = this.history.slice(0, this.currentIndex + 1);
        
        // Agregar nuevo estado
        this.history.push(JSON.parse(JSON.stringify(state)));
        
        // Limitar tamaño del historial
        if (this.history.length > this.maxHistory) {
            this.history.shift();
        } else {
            this.currentIndex++;
        }
    }
    
    undo() {
        if (this.currentIndex > 0) {
            this.currentIndex--;
            return this.history[this.currentIndex];
        }
        return null;
    }
    
    redo() {
        if (this.currentIndex < this.history.length - 1) {
            this.currentIndex++;
            return this.history[this.currentIndex];
        }
        return null;
    }
    
    canUndo() {
        return this.currentIndex > 0;
    }
    
    canRedo() {
        return this.currentIndex < this.history.length - 1;
    }
}

// Integrar con ImagePreviewEditor
let imageHistory;

function enhanceEditorWithHistory() {
    imageHistory = new ImageHistory();
    
    if (!imagePreviewEditor) return;
    
    // Override updateTransform para guardar en historial
    const originalUpdate = imagePreviewEditor.updateTransform.bind(imagePreviewEditor);
    imagePreviewEditor.updateTransform = function() {
        originalUpdate();
        
        // Guardar estado actual
        imageHistory.saveState({
            scale: this.scale,
            posX: this.posX,
            posY: this.posY
        });
        
        // Actualizar botones
        updateHistoryButtons();
    };
}

function updateHistoryButtons() {
    const undoBtn = document.getElementById('btnUndo');
    const redoBtn = document.getElementById('btnRedo');
    
    if (undoBtn) undoBtn.disabled = !imageHistory.canUndo();
    if (redoBtn) redoBtn.disabled = !imageHistory.canRedo();
}

// Agregar botones de undo/redo
function addHistoryButtons() {
    const tools = document.getElementById('imageEditorTools');
    if (!tools) return;
    
    const undoBtn = document.createElement('button');
    undoBtn.type = 'button';
    undoBtn.className = 'tool-btn';
    undoBtn.id = 'btnUndo';
    undoBtn.title = 'Deshacer';
    undoBtn.innerHTML = `
        <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/>
        </svg>
    `;
    
    const redoBtn = document.createElement('button');
    redoBtn.type = 'button';
    redoBtn.className = 'tool-btn';
    redoBtn.id = 'btnRedo';
    redoBtn.title = 'Rehacer';
    redoBtn.innerHTML = `
        <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10.293 16.707a1 1 0 001.414 0l6-6a1 1 0 000-1.414l-6-6a1 1 0 00-1.414 1.414L14.586 9H3a1 1 0 100 2h11.586l-4.293 4.293a1 1 0 000 1.414z" clip-rule="evenodd"/>
        </svg>
    `;
    
    undoBtn.addEventListener('click', () => {
        const state = imageHistory.undo();
        if (state && imagePreviewEditor) {
            imagePreviewEditor.scale = state.scale;
            imagePreviewEditor.posX = state.posX;
            imagePreviewEditor.posY = state.posY;
            imagePreviewEditor.updateTransform();
        }
    });
    
    redoBtn.addEventListener('click', () => {
        const state = imageHistory.redo();
        if (state && imagePreviewEditor) {
            imagePreviewEditor.scale = state.scale;
            imagePreviewEditor.posX = state.posX;
            imagePreviewEditor.posY = state.posY;
            imagePreviewEditor.updateTransform();
        }
    });
    
    tools.appendChild(undoBtn);
    tools.appendChild(redoBtn);
}


// 5. PREVISUALIZACIÓN EN DIFERENTES TAMAÑOS
// ==========================================
class ResponsivePreview {
    constructor() {
        this.sizes = {
            desktop: { width: 280, label: 'Desktop' },
            tablet: { width: 240, label: 'Tablet' },
            mobile: { width: 160, label: 'Móvil' }
        };
        this.currentSize = 'desktop';
    }
    
    changeSize(size) {
        const card = document.querySelector('.modern-product-card-preview');
        if (!card) return;
        
        this.currentSize = size;
        const width = this.sizes[size].width;
        
        card.style.width = `${width}px`;
        card.style.transition = 'width 0.3s ease';
    }
    
    showSizeSelector() {
        const container = document.querySelector('.product-preview-section');
        if (!container) return;
        
        const selector = document.createElement('div');
        selector.className = 'size-selector';
        selector.innerHTML = `
            <label>Vista:</label>
            ${Object.entries(this.sizes).map(([key, value]) => `
                <button type="button" class="size-btn ${key === this.currentSize ? 'active' : ''}" 
                        data-size="${key}">
                    ${value.label}
                </button>
            `).join('')}
        `;
        
        container.insertBefore(selector, container.querySelector('.modern-product-card-preview'));
        
        // Event listeners
        selector.querySelectorAll('.size-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                selector.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                this.changeSize(e.target.dataset.size);
            });
        });
    }
}


// 6. ATAJOS DE TECLADO
// ==========================================
class KeyboardShortcuts {
    constructor() {
        this.shortcuts = {
            'ctrl+z': () => document.getElementById('btnUndo')?.click(),
            'ctrl+y': () => document.getElementById('btnRedo')?.click(),
            'ctrl+0': () => document.getElementById('btnResetPosition')?.click(),
            'ctrl++': () => document.getElementById('btnZoomIn')?.click(),
            'ctrl+-': () => document.getElementById('btnZoomOut')?.click(),
        };
        
        this.init();
    }
    
    init() {
        document.addEventListener('keydown', (e) => {
            const key = (e.ctrlKey ? 'ctrl+' : '') + e.key.toLowerCase();
            
            if (this.shortcuts[key]) {
                e.preventDefault();
                this.shortcuts[key]();
            }
        });
    }
    
    showHelp() {
        const helpModal = document.createElement('div');
        helpModal.className = 'shortcuts-help-modal';
        helpModal.innerHTML = `
            <div class="shortcuts-help-content">
                <h4>⌨️ Atajos de Teclado</h4>
                <ul>
                    <li><kbd>Ctrl</kbd> + <kbd>Z</kbd> - Deshacer</li>
                    <li><kbd>Ctrl</kbd> + <kbd>Y</kbd> - Rehacer</li>
                    <li><kbd>Ctrl</kbd> + <kbd>0</kbd> - Restablecer</li>
                    <li><kbd>Ctrl</kbd> + <kbd>+</kbd> - Acercar</li>
                    <li><kbd>Ctrl</kbd> + <kbd>-</kbd> - Alejar</li>
                </ul>
                <button type="button" onclick="this.parentElement.parentElement.remove()">Cerrar</button>
            </div>
        `;
        
        document.body.appendChild(helpModal);
    }
}


// 7. VALIDACIÓN DE IMAGEN ANTES DE SUBIR
// ==========================================
class ImageValidator {
    constructor() {
        this.rules = {
            minWidth: 400,
            minHeight: 400,
            maxWidth: 4000,
            maxHeight: 4000,
            maxFileSize: 5 * 1024 * 1024, // 5MB
            allowedFormats: ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
        };
    }
    
    async validate(file) {
        const errors = [];
        
        // Validar formato
        if (!this.rules.allowedFormats.includes(file.type)) {
            errors.push(`Formato no permitido. Use: JPG, PNG, WebP o GIF`);
        }
        
        // Validar tamaño
        if (file.size > this.rules.maxFileSize) {
            const maxMB = this.rules.maxFileSize / (1024 * 1024);
            errors.push(`Archivo muy grande. Máximo ${maxMB}MB`);
        }
        
        // Validar dimensiones
        try {
            const dimensions = await this.getImageDimensions(file);
            
            if (dimensions.width < this.rules.minWidth || dimensions.height < this.rules.minHeight) {
                errors.push(`Imagen muy pequeña. Mínimo ${this.rules.minWidth}x${this.rules.minHeight}px`);
            }
            
            if (dimensions.width > this.rules.maxWidth || dimensions.height > this.rules.maxHeight) {
                errors.push(`Imagen muy grande. Máximo ${this.rules.maxWidth}x${this.rules.maxHeight}px`);
            }
        } catch (error) {
            errors.push('No se pudo leer la imagen');
        }
        
        return {
            valid: errors.length === 0,
            errors: errors
        };
    }
    
    getImageDimensions(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    resolve({ width: img.width, height: img.height });
                };
                img.onerror = reject;
                img.src = e.target.result;
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }
}


// INICIALIZACIÓN DE CARACTERÍSTICAS AVANZADAS
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando características avanzadas...');
    
    // Descomentar las que quieras activar:
    
    // addFiltersPanel();
    // addComparisonButton();
    // addDownloadButton();
    // addHistoryButtons();
    // enhanceEditorWithHistory();
    
    // const responsivePreview = new ResponsivePreview();
    // responsivePreview.showSizeSelector();
    
    // const keyboard = new KeyboardShortcuts();
    
    // Agregar botón de ayuda
    // const helpBtn = document.createElement('button');
    // helpBtn.textContent = '❓';
    // helpBtn.onclick = () => keyboard.showHelp();
    // document.body.appendChild(helpBtn);
});


// ESTILOS ADICIONALES PARA CARACTERÍSTICAS AVANZADAS
// ==========================================
const advancedStyles = `
<style>
/* Panel de filtros */
.image-filters-panel {
    position: absolute;
    top: 50px;
    left: 10px;
    background: rgba(255, 255, 255, 0.95);
    padding: 15px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    z-index: 20;
    min-width: 200px;
}

.image-filters-panel h5 {
    margin: 0 0 10px 0;
    font-size: 0.9rem;
    color: #333;
}

.filter-control {
    margin-bottom: 10px;
}

.filter-control label {
    display: block;
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 4px;
}

.filter-control input[type="range"] {
    width: 100%;
}

/* Selector de tamaño */
.size-selector {
    padding: 15px 25px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    gap: 10px;
}

.size-selector label {
    font-weight: 600;
    color: #666;
    font-size: 0.9rem;
}

.size-btn {
    padding: 6px 12px;
    border: 2px solid #e9ecef;
    background: white;
    border-radius: 8px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.size-btn:hover {
    border-color: #ff4081;
    color: #ff4081;
}

.size-btn.active {
    background: #ff4081;
    color: white;
    border-color: #ff4081;
}

/* Botón de descarga */
.btn-download-preview {
    padding: 6px 12px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-download-preview:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Modal de ayuda */
.shortcuts-help-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
}

.shortcuts-help-content {
    background: white;
    padding: 30px;
    border-radius: 16px;
    max-width: 400px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
}

.shortcuts-help-content h4 {
    margin: 0 0 20px 0;
    color: #333;
}

.shortcuts-help-content ul {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}

.shortcuts-help-content li {
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.shortcuts-help-content kbd {
    padding: 2px 6px;
    background: #f0f0f0;
    border-radius: 4px;
    font-family: monospace;
    font-size: 0.9em;
}

.shortcuts-help-content button {
    width: 100%;
    padding: 10px;
    background: #ff4081;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}
</style>
`;

console.log('📜 Script corregido cargado exitosamente para modo:',
    IS_EDIT_MODE ? 'EDICIÓN' : (IS_DROP_MODE ? 'DROP' : 'INDEPENDIENTE'));
</script>

<!-- ============================================ -->
<!-- INTEGRACIÓN DEL SISTEMA DE COTIZACIÓN 3D -->
<!-- ============================================ -->

<!-- Estilos del panel lateral de cotización -->
<link rel="stylesheet" href="public/css/cotizacion-panel.css">

<!-- Script del panel lateral de cotización -->
<script src="public/js/cotizacion-panel.js"></script>

<script>
// Mensaje de bienvenida para el sistema de cotización
console.log('💰 Sistema de cotización 3D integrado y listo para usar');
console.log('📌 Presiona el botón flotante lateral para abrir el panel de cotización');
</script>