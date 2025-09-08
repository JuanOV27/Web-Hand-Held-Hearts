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
        </div>

        <!-- Panel de vista previa adaptativo -->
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
            
            <div class="product-preview-card <?php echo $pageMode; ?>-card-preview <?php echo $isDropMode ? 'drop-card-preview' : 'independent-card-preview'; ?>">
                <div class="preview-image">
                    <img id="previewImage" 
                         src="public/icons/<?php echo $pageIcon; ?>" 
                         alt="Vista previa">
                    <div class="preview-badges">
                        <span class="age-badge" id="ageBadge" style="display: none;">+18</span>
                        <span class="featured-badge" id="featuredBadge" style="display: none;">⭐</span>
                        <?php if ($isDropMode): ?>
                            <span class="drop-badge-preview">
                                <?php echo isset($drop['drop_code']) ? htmlspecialchars($drop['drop_code']) : (isset($productData['drop_code']) ? htmlspecialchars($productData['drop_code']) : 'DROP'); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($isEditMode): ?>
                            <span class="edit-badge-preview">✏️</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="preview-info">
                    <div class="preview-header">
                        <h4 id="previewName">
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
                        <span class="preview-category" id="previewCategory">
                            <?php 
                            if ($isDropMode) {
                                echo isset($drop['category_name']) ? htmlspecialchars($drop['category_name']) : (isset($productData['category_name']) ? htmlspecialchars($productData['category_name']) : 'Categoría');
                            } else {
                                echo 'Categoría';
                            }
                            ?>
                        </span>
                    </div>
                    <p class="preview-price" id="previewPrice">
                        $<?php echo isset($productData['price']) ? number_format($productData['price'], 0) : '0'; ?>
                    </p>
                    <p class="preview-description" id="previewDescription">
                        <?php 
                        if ($isEditMode && !empty($productData['description'])) {
                            echo htmlspecialchars(substr($productData['description'], 0, 120)) . (strlen($productData['description']) > 120 ? '...' : '');
                        } elseif ($isDropMode) {
                            echo 'La descripción del diseño aparecerá aquí...';
                        } else {
                            echo 'La descripción del producto aparecerá aquí...';
                        }
                        ?>
                    </p>
                    <div class="preview-details">
                        <div class="detail-item" id="previewSize" style="<?php echo (!$isEditMode || empty($productData['size'])) ? 'display: none;' : ''; ?>">
                            <strong>Tamaño:</strong> <span><?php echo isset($productData['size']) ? htmlspecialchars($productData['size']) : ''; ?></span>
                        </div>
                        <div class="detail-item" id="previewMaterial" style="<?php echo (!$isEditMode || empty($productData['material'])) ? 'display: none;' : ''; ?>">
                            <strong>Material:</strong> <span><?php echo isset($productData['material']) ? htmlspecialchars($productData['material']) : ''; ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Disponibilidad:</strong> 
                            <span id="previewType">
                                <?php echo (isset($productData['type']) && $productData['type'] === 'custom_order') ? 'Por encargo' : 'Con stock'; ?>
                            </span>
                        </div>
                        <?php if ($isDropMode): ?>
                            <div class="detail-item">
                                <strong>Colección:</strong> 
                                <?php echo isset($drop['drop_name']) ? htmlspecialchars($drop['drop_name']) : (isset($productData['drop_name']) ? htmlspecialchars($productData['drop_name']) : 'Drop'); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($isEditMode): ?>
                            <div class="detail-item">
                                <strong>ID:</strong> #<?php echo $productData['id']; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($isDropMode): ?>
                <div class="drop-actions-preview">
                    <a href="<?php echo $isEditMode && !empty($productData['drop_id']) ? 'index.php?controller=product&action=manageDrop&id=' . $productData['drop_id'] : (isset($drop['id']) ? 'index.php?controller=product&action=manageDrop&id=' . $drop['id'] : '#'); ?>" class="btn-view-drop">
                        <img src="public/icons/logotipo-de-dropbox.png" alt="Ver Drop">
                        Ver Drop Completo
                    </a>
                </div>
            <?php endif; ?>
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
                                        onclick="imageManager.setPrimary(${index})" 
                                        title="Hacer principal">
                                    ⭐
                                </button>
                            ` : ''}
                            <button type="button" class="control-btn btn-remove" 
                                    onclick="imageManager.removeImage(${index})" 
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
                const previewImage = document.getElementById('previewImage');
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
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                imageManager = new EnhancedImageManager();
            });
        } else {
            imageManager = new EnhancedImageManager();
        }

        // Exponer funciones globalmente para compatibilidad
        window.setPrimaryImage = function(index) {
            imageManager.setPrimary(index);
        };

        window.removeImageEnhanced = function(index) {
            imageManager.removeImage(index);
        };

        window.clearAllImagesEnhanced = function() {
            imageManager.clearAllImages();
        };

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

console.log('📜 Script corregido cargado exitosamente para modo:', 
    IS_EDIT_MODE ? 'EDICIÓN' : (IS_DROP_MODE ? 'DROP' : 'INDEPENDIENTE'));
</script>