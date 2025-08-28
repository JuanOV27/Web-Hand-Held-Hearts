<?php
/**
 * Vista TRIPLE para productos - Crear Independiente / Crear Drop / Editar Existente
 * Detecta automáticamente el contexto y adapta la interfaz
 */

// Detectar el modo de operación
$isEditMode = isset($productData) && !empty($productData);
$isDropMode = isset($drop) && !empty($drop);

// Determinar contexto
if ($isEditMode) {
    $pageMode = 'edit';
    $pageTitle = $isDropMode ? 'Editar Producto del Drop' : 'Editar Producto Independiente';
    $pageIcon = 'boton-editar.png';
    $primaryColor = '#f59e0b'; // Naranja para edición
    $secondaryColor = '#d97706';
} else {
    $pageMode = 'create';
    $pageTitle = $isDropMode ? 'Agregar Producto al Drop' : 'Crear Producto Independiente';
    $pageIcon = $isDropMode ? 'logotipo-de-dropbox.png' : 'agregar-producto.png';
    $primaryColor = $isDropMode ? 'var(--admin-purple)' : 'var(--admin-success)';
    $secondaryColor = $isDropMode ? '#9639e0' : '#059669';
}

// Para edición, determinar si el producto pertenece a un drop
if ($isEditMode && !$isDropMode && !empty($productData['drop_id'])) {
    $isDropMode = true;
    // Aquí deberías cargar la información del drop si es necesario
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

                <!-- SECCIÓN DE IMÁGENES MEJORADA PARA EDICIÓN -->
                <div class="form-section">
                    <h3>📸 Imágenes del Producto</h3>
                    
                    <?php if ($isEditMode && !empty($existingImages)): ?>
                        <!-- Imágenes existentes -->
                        <div class="existing-images-section">
                            <h4>Imágenes Actuales</h4>
                            <div class="existing-images-grid" id="existingImagesGrid">
                                <?php foreach ($existingImages as $image): ?>
                                    <div class="existing-image-item" data-image-id="<?php echo $image['id']; ?>">
                                        <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Imagen existente">
                                        <?php if ($image['is_primary']): ?>
                                            <span class="primary-badge">Principal</span>
                                        <?php endif; ?>
                                        <div class="image-actions">
                                            <?php if (!$image['is_primary']): ?>
                                                <button type="button" class="btn-set-primary" onclick="setPrimaryImage(<?php echo $image['id']; ?>)" title="Establecer como principal">
                                                    ⭐
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn-delete-image" onclick="deleteExistingImage(<?php echo $image['id']; ?>)" title="Eliminar">
                                                ❌
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Subir nuevas imágenes -->
                    <div class="new-images-section">
                        <h4><?php echo $isEditMode ? 'Agregar Nuevas Imágenes' : 'Imágenes del Producto'; ?></h4>
                        <p class="section-description">
                            <?php if ($isEditMode): ?>
                                Agrega nuevas imágenes al producto. Las imágenes existentes se mantendrán.
                            <?php else: ?>
                                Sube hasta 5 imágenes de alta calidad. 
                                <?php if ($isDropMode): ?>
                                    Estas imágenes mostrarán las características específicas de este diseño dentro del drop.
                                <?php else: ?>
                                    Las imágenes se mostrarán en el orden que las selecciones.
                                <?php endif; ?>
                            <?php endif; ?>
                        </p>
                        
                        <div class="image-upload-simple">
                            <label for="images" class="file-upload-label">
                                <div class="upload-area <?php echo $isDropMode ? 'drop-upload' : 'independent-upload'; ?> <?php echo $isEditMode ? 'edit-upload' : ''; ?>">
                                    <img src="public/icons/imagen.png" alt="Subir imagen" class="upload-icon">
                                    <h4><?php echo $isEditMode ? 'Agregar Más Imágenes' : 'Seleccionar Imágenes'; ?></h4>
                                    <p>JPG, PNG, GIF o WebP • Máximo 5MB cada una • Hasta 5 imágenes <?php echo $isEditMode ? 'adicionales' : ''; ?></p>
                                </div>
                            </label>
                            <input type="file" id="images" name="images[]" multiple accept="image/jpeg,image/png,image/gif,image/webp" class="file-input">
                            
                            <!-- Vista previa de nuevas imágenes -->
                            <div class="image-preview-simple" id="imagePreviewSimple" style="display: none;">
                                <h4>Nuevas imágenes seleccionadas:</h4>
                                <div class="preview-grid" id="previewGrid">
                                    <!-- Las imágenes aparecerán aquí -->
                                </div>
                                <button type="button" class="btn-clear" onclick="clearImages()">Limpiar Selección</button>
                            </div>
                        </div>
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
                         src="<?php 
                            if ($isEditMode && !empty($existingImages)) {
                                foreach ($existingImages as $img) {
                                    if ($img['is_primary']) {
                                        echo htmlspecialchars($img['image_path']);
                                        break;
                                    }
                                }
                            } else {
                                echo 'public/icons/' . $pageIcon;
                            }
                         ?>" 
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

<style>
/* Variables CSS dinámicas basadas en el modo */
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
.edit-info {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 5px;
}

.product-id-badge,
.edit-mode-badge,
.drop-context-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}
.product-id-badge {
    background: var(--mode-primary);
    color: white;
}

/* Clases base para los modos */
.dual-mode {
    transition: all 0.3s ease;
}

.drop-mode {
    --mode-primary: var(--admin-purple);
    --mode-secondary: #9639e0;
    --mode-accent: #e879f9;
    --mode-bg: linear-gradient(135deg, #f3e8ff, #e879f9);
}

.independent-mode {
    --mode-primary: var(--admin-success);
    --mode-secondary: #059669;
    --mode-accent: #34d399;
    --mode-bg: linear-gradient(135deg, #ecfdf5, #34d399);
}

/* Clases para el modo edición */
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

.drop-mode .header-icon {
    filter: drop-shadow(0 4px 8px rgba(139, 92, 246, 0.3));
}

.independent-mode .header-icon {
    filter: drop-shadow(0 4px 8px rgba(16, 185, 129, 0.3));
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

/* Información del drop */
.drop-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 5px;
}

.drop-badge {
    background: var(--mode-primary);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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

/* Botón volver adaptativo */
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
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
}

.btn-back img {
    width: 16px;
    height: 16px;
    transition: filter 0.2s ease;
}

.btn-back:hover img {
    filter: brightness(0) invert(1);
}

/* Container dual */
.dual-container {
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
    margin-bottom: 4px;
}

.indicator-text p {
    margin: 0;
    color: var(--admin-text-light);
    font-size: 0.95rem;
    line-height: 1.4;
}

/* Estilos del formulario */
.dual-form {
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
    box-shadow: 0 0 0 3px rgba(var(--mode-primary), 0.1);
}

.field-help {
    font-size: 0.8rem;
    color: var(--admin-text-light);
    margin-top: 2px;
}

/* Display de categoría para modo drop */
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
    filter: contrast(0) sepia(1) hue-rotate(248deg) saturate(2);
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

/* Precio input */
.price-input {
    position: relative;
    display: flex;
    align-items: center;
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

/* Checkboxes personalizados */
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
    transform: translateY(-1px);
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
    line-height: 1.3;
}

/* Subida de imágenes */
.image-upload-simple {
    margin-top: 10px;
}

.file-upload-label {
    display: block;
    cursor: pointer;
}

.upload-area {
    border: 2px dashed var(--admin-border);
    border-radius: 12px;
    background: var(--admin-light);
    padding: 40px 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.upload-area:hover {
    border-color: var(--mode-primary);
    background: rgba(var(--mode-primary), 0.05);
}

.drop-upload:hover {
    background: rgba(139, 92, 246, 0.05);
}

.independent-upload:hover {
    background: rgba(16, 185, 129, 0.05);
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

.preview-item .remove-btn {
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
    line-height: 1;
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

.drop-actions {
    background: linear-gradient(135deg, #f3e8ff, rgba(139, 92, 246, 0.1));
}

.independent-actions {
    background: linear-gradient(135deg, #ecfdf5, rgba(16, 185, 129, 0.1));
}

.btn-cancel,
.btn-create-product {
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

.btn-create-product {
    color: white;
}

.btn-drop {
    background: linear-gradient(135deg, var(--admin-purple), #9639e0);
}

.btn-independent {
    background: linear-gradient(135deg, var(--admin-success), #059669);
}

.btn-cancel:hover {
    background: var(--admin-light);
    transform: translateY(-1px);
}

.btn-create-product:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
}

.btn-drop:hover {
    background: linear-gradient(135deg, #9639e0, #7c3aed);
}

.btn-independent:hover {
    background: linear-gradient(135deg, #059669, #047857);
}

.btn-cancel img,
.btn-create-product img {
    width: 18px;
    height: 18px;
}

.btn-cancel img {
    opacity: 0.7;
}

.btn-create-product img {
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

.drop-preview {
    border-top: 4px solid var(--admin-purple);
}

.independent-preview {
    border-top: 4px solid var(--admin-success);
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
}

.drop-badge-small {
    background: var(--admin-purple);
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
    filter: contrast(0) sepia(1) hue-rotate(248deg) saturate(2);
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
}

.drop-card-preview {
    border: 2px solid rgba(139, 92, 246, 0.2);
}

.independent-card-preview {
    border: 2px solid rgba(16, 185, 129, 0.2);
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

.drop-context-badge {
    background: var(--admin-purple);
    color: white;
}

/* Sección de imágenes existentes */
.existing-images-section {
    margin-bottom: 25px;
    padding: 20px;
    background: var(--edit-light);
    border-radius: 12px;
    border-left: 4px solid var(--edit-primary);
}

.existing-images-section h4 {
    margin: 0 0 15px 0;
    color: var(--edit-primary);
    font-size: 1.1rem;
    font-weight: 600;
}

.existing-images-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 15px;
}

.existing-image-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: 8px;
    overflow: hidden;
    background: white;
    border: 2px solid var(--admin-border);
    transition: all 0.2s ease;
}

.existing-image-item:hover {
    border-color: var(--edit-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.existing-image-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.primary-badge {
    position: absolute;
    top: 5px;
    left: 5px;
    background: var(--admin-success);
    color: white;
    padding: 2px 6px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 600;
}

.image-actions {
    position: absolute;
    top: 5px;
    right: 5px;
    display: flex;
    flex-direction: column;
    gap: 3px;
    opacity: 0;
    transition: opacity 0.2s ease;
}

.existing-image-item:hover .image-actions {
    opacity: 1;
}

.btn-set-primary,
.btn-delete-image {
    width: 24px;
    height: 24px;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.btn-set-primary {
    background: rgba(245, 158, 11, 0.9);
    color: white;
}

.btn-delete-image {
    background: rgba(239, 68, 68, 0.9);
    color: white;
}

.btn-set-primary:hover,
.btn-delete-image:hover {
    transform: scale(1.1);
}

/* Sección de nuevas imágenes */
.new-images-section h4 {
    margin: 0 0 10px 0;
    color: var(--admin-text);
    font-size: 1.1rem;
    font-weight: 600;
}

/* Upload area para modo edición */
.edit-upload {
    border-color: var(--edit-primary);
}

.edit-upload:hover {
    border-color: var(--edit-secondary);
    background: rgba(245, 158, 11, 0.05);
}

/* Badges de vista previa para edición */
.edit-badge-small,
.edit-badge-preview {
    background: var(--edit-primary);
    color: white;
}

/* Botones de acción para modo edición */
.edit-btn {
    background: linear-gradient(135deg, var(--edit-primary), var(--edit-secondary));
}

.edit-btn:hover {
    background: linear-gradient(135deg, var(--edit-secondary), #b45309);
}

.age-badge,
.featured-badge,
.drop-badge-preview {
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

/* Acciones de preview para drops */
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
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.btn-view-drop:hover {
    background: linear-gradient(135deg, #9639e0, #7c3aed);
    color: white;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(139, 92, 246, 0.4);
}

.btn-view-drop img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Responsive */
@media (max-width: 1024px) {
    .dual-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .product-preview-section {
        position: static;
        order: -1;
    }
    
    .header-content {
        flex-direction: column;
        gap: 15px;
    }
    
    .header-main {
        width: 100%;
    }
    
    .drop-info {
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .preview-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    .edit-info {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 8px;
    }
    
    .existing-images-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .header-main {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .header-text h1 {
        font-size: 1.5rem;
    }
    
    .dual-form,
    .form-actions {
        padding: 20px;
    }
}

@media (max-width: 480px) {
    .product-form-section {
        margin: 0 -10px;
    }
    .existing-images-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .form-section {
        padding: 20px;
        margin: 0 -10px 15px -10px;
    }
    
    .preview-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .drop-info {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 8px;
    }
}
</style>

<!-- JAVASCRIPT COMPLETO Y MEJORADO -->
<script>
console.log('🚀 Iniciando create_product.php - Versión Dual');
console.log('📊 Modo detectado:', <?php echo $isDropMode ? "'DROP'" : "'INDEPENDIENTE'"; ?>);

// Variables globales del contexto
const IS_DROP_MODE = <?php echo $isDropMode ? 'true' : 'false'; ?>;
const DROP_INFO = <?php echo $isDropMode ? json_encode($drop) : 'null'; ?>;

console.log('🚀 Iniciando create_product.php - Versión Triple');

// Variables globales del contexto
const IS_EDIT_MODE = <?php echo $isEditMode ? 'true' : 'false'; ?>;
const IS_DROP_MODE = <?php echo $isDropMode ? 'true' : 'false'; ?>;
const PRODUCT_DATA = <?php echo $isEditMode ? json_encode($productData) : 'null'; ?>;
const DROP_INFO = <?php echo $isDropMode ? json_encode($drop ?? $productData ?? []) : 'null'; ?>;

console.log('📊 Modo detectado:', IS_EDIT_MODE ? 'EDICIÓN' : 'CREACIÓN', IS_DROP_MODE ? '(DROP)' : '(INDEPENDIENTE)');

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 DOM cargado, configurando funcionalidades...');
    
    // Configurar vista previa en tiempo real
    setupRealTimePreview();
    
    // Configurar subida de imágenes
    setupImageUpload();
    
    // Configurar campos dinámicos
    setupDynamicFields();
    
    // Configurar validaciones del formulario
    setupFormValidation();
    
    // Configuraciones específicas del modo
    if (IS_EDIT_MODE) {
        setupEditModeFeatures();
    }
    
    if (IS_DROP_MODE) {
        setupDropModeFeatures();
    } else {
        setupIndependentModeFeatures();
    }
    
    console.log('✅ Configuración completada');
});

// Configuración específica del modo edición
function setupEditModeFeatures() {
    console.log('🔧 Configurando características específicas del modo Edición');
    
    // Configurar gestión de imágenes existentes
    setupExistingImagesManagement();
    
    // Configurar colores dinámicos para edición
    document.documentElement.style.setProperty('--current-primary', 'var(--edit-primary)');
    document.documentElement.style.setProperty('--current-secondary', 'var(--edit-secondary)');
    
    // Inicializar campos con datos existentes
    initializeExistingData();
    
    console.log('🔧 Edición configurada para producto:', PRODUCT_DATA);
}

// Gestión de imágenes existentes (solo en modo edición)
function setupExistingImagesManagement() {
    console.log('📸 Configurando gestión de imágenes existentes');
    
    // Esta funcionalidad se activará cuando tengamos el endpoint correspondiente
    window.setPrimaryImage = function(imageId) {
        console.log('⭐ Estableciendo imagen principal:', imageId);
        // Implementar llamada AJAX para establecer imagen principal
        showMessage('Función de imagen principal en desarrollo...', 'info');
    };
    
    window.deleteExistingImage = function(imageId) {
        console.log('🗑️ Eliminando imagen existente:', imageId);
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showDelete(
                '¿Estás seguro de que quieres eliminar esta imagen?',
                function() {
                    // Implementar llamada AJAX para eliminar imagen
                    showMessage('Función de eliminación de imagen en desarrollo...', 'info');
                }
            );
        } else {
            if (confirm('¿Estás seguro de que quieres eliminar esta imagen?')) {
                showMessage('Función de eliminación de imagen en desarrollo...', 'info');
            }
        }
    };
}

// Inicializar datos existentes en los campos
function initializeExistingData() {
    if (!IS_EDIT_MODE || !PRODUCT_DATA) return;
    
    console.log('📋 Inicializando campos con datos existentes');
    
    // Los campos ya tienen los valores cargados desde PHP
    // Pero necesitamos disparar los eventos para actualizar la vista previa
    setTimeout(function() {
        // Disparar eventos en campos clave
        const fields = ['name', 'description', 'price', 'size', 'material', 'type'];
        fields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element && element.value) {
                const eventType = element.tagName === 'SELECT' ? 'change' : 'input';
                element.dispatchEvent(new Event(eventType));
            }
        });
        
        // Actualizar checkboxes
        ['age_restricted', 'featured'].forEach(checkboxId => {
            const element = document.getElementById(checkboxId);
            if (element && element.checked) {
                element.dispatchEvent(new Event('change'));
            }
        });
    }, 100);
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
    
    // Actualizar nombre
    if (elements.name) {
        elements.name.addEventListener('input', function() {
            const preview = document.getElementById('previewName');
            if (preview) {
                const defaultText = IS_DROP_MODE ? 'Nombre del Diseño' : 'Nombre del Producto';
                preview.textContent = this.value || defaultText;
            }
        });
    }
    
    // Actualizar categoría (solo para modo independiente)
    if (elements.category && !IS_DROP_MODE) {
        elements.category.addEventListener('change', function() {
            const preview = document.getElementById('previewCategory');
            if (preview) {
                const option = this.options[this.selectedIndex];
                preview.textContent = option.text === 'Selecciona una categoría' ? 'Categoría' : option.text;
            }
        });
    }
    
    // Actualizar descripción
    if (elements.description) {
        elements.description.addEventListener('input', function() {
            const preview = document.getElementById('previewDescription');
            if (preview) {
                const defaultText = IS_DROP_MODE ? 
                    'La descripción del diseño aparecerá aquí...' : 
                    'La descripción del producto aparecerá aquí...';
                const text = this.value || defaultText;
                preview.textContent = text.length > 120 ? text.substring(0, 120) + '...' : text;
            }
        });
    }
    
    // Actualizar precio
    if (elements.price) {
        elements.price.addEventListener('input', function() {
            const preview = document.getElementById('previewPrice');
            if (preview) {
                const price = parseFloat(this.value) || 0;
                preview.textContent = '$' + price.toLocaleString('es-CO');
            }
        });
    }
    
    // Actualizar tamaño
    if (elements.size) {
        elements.size.addEventListener('input', function() {
            const preview = document.getElementById('previewSize');
            if (preview) {
                if (this.value) {
                    preview.style.display = 'block';
                    const span = preview.querySelector('span');
                    if (span) span.textContent = this.value;
                } else {
                    preview.style.display = 'none';
                }
            }
        });
    }
    
    // Actualizar material
    if (elements.material) {
        elements.material.addEventListener('input', function() {
            const preview = document.getElementById('previewMaterial');
            if (preview) {
                if (this.value) {
                    preview.style.display = 'block';
                    const span = preview.querySelector('span');
                    if (span) span.textContent = this.value;
                } else {
                    preview.style.display = 'none';
                }
            }
        });
    }
    
    // Actualizar tipo
    if (elements.type) {
        elements.type.addEventListener('change', function() {
            const preview = document.getElementById('previewType');
            if (preview) {
                preview.textContent = this.value === 'custom_order' ? 'Por encargo' : 'Con stock';
            }
        });
    }
    
    // Actualizar badge de edad
    if (elements.ageRestricted) {
        elements.ageRestricted.addEventListener('change', function() {
            const badge = document.getElementById('ageBadge');
            if (badge) {
                badge.style.display = this.checked ? 'block' : 'none';
            }
        });
    }
    
    // Actualizar badge destacado
    if (elements.featured) {
        elements.featured.addEventListener('change', function() {
            const badge = document.getElementById('featuredBadge');
            if (badge) {
                badge.style.display = this.checked ? 'block' : 'none';
            }
        });
    }
    
    // Inicializar valores
    setTimeout(initializePreviewValues, 100);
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
        const preview = document.getElementById('previewCategory');
        if (preview) {
            preview.textContent = DROP_INFO.category_name;
        }
    }
}

// Configurar subida de imágenes simple
function setupSimpleImageUpload() {
    console.log('📸 Configurando subida de imágenes simple');
    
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
            hidePreview();
            return;
        }
        
        // Validar archivos
        const validFiles = validateFiles(files);
        if (validFiles.length === 0) {
            return;
        }
        
        // Mostrar vista previa
        showPreview(validFiles);
        
        // Actualizar imagen principal del producto
        if (validFiles.length > 0 && previewImage) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
            };
            reader.readAsDataURL(validFiles[0]);
        }
    });
    
    function validateFiles(files) {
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
    
    function showPreview(files) {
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
    
    function hidePreview() {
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
    const typeSelect = document.getElementById('type');
    const stockFields = document.getElementById('stockFields');
    const customOrderFields = document.getElementById('customOrderFields');
    
    if (!typeSelect || !stockFields || !customOrderFields) return;
    
    typeSelect.addEventListener('change', function() {
        if (this.value === 'stock') {
            stockFields.style.display = 'block';
            customOrderFields.style.display = 'none';
        } else {
            stockFields.style.display = 'none';
            customOrderFields.style.display = 'block';
        }
    });
    
    // Ejecutar al cargar para establecer estado inicial
    if (typeSelect.value === 'stock') {
        stockFields.style.display = 'block';
        customOrderFields.style.display = 'none';
    } else {
        stockFields.style.display = 'none';
        customOrderFields.style.display = 'block';
    }
}

// Configurar validaciones del formulario
function setupFormValidation() {
    const form = document.getElementById('productForm');
    
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        console.log('📋 Validando formulario...');
        
        const name = document.getElementById('name')?.value?.trim();
        const description = document.getElementById('description')?.value?.trim();
        const price = parseFloat(document.getElementById('price')?.value || 0);
        
        // Validación de categoría solo para modo independiente
        let categoryId = null;
        if (!IS_DROP_MODE) {
            categoryId = document.getElementById('category_id')?.value;
        }
        
        if (!name) {
            e.preventDefault();
            const fieldLabel = IS_DROP_MODE ? 'nombre del diseño' : 'nombre del producto';
            showMessage(`El ${fieldLabel} es obligatorio.`, 'error');
            document.getElementById('name')?.focus();
            return;
        }
        
        if (!description) {
            e.preventDefault();
            const fieldLabel = IS_DROP_MODE ? 'descripción del diseño' : 'descripción del producto';
            showMessage(`La ${fieldLabel} es obligatoria.`, 'error');
            document.getElementById('description')?.focus();
            return;
        }
        
        if (!price || price < 1000) {
            e.preventDefault();
            showMessage('El precio debe ser de al menos $1,000 COP.', 'error');
            document.getElementById('price')?.focus();
            return;
        }
        
        // Solo validar categoría en modo independiente
        if (!IS_DROP_MODE && !categoryId) {
            e.preventDefault();
            showMessage('Debes seleccionar una categoría para el producto.', 'error');
            document.getElementById('category_id')?.focus();
            return;
        }
        
        console.log('✅ Formulario válido, enviando...');
        
        // Deshabilitar botón para evitar doble envío
        const submitBtn = form.querySelector('button[type="submit"]');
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
        
        const actionText = IS_DROP_MODE ? 'Agregando al drop...' : 'Creando producto...';
        showMessage(actionText, 'info');
    });
}

// Configuraciones específicas del modo drop
function setupDropModeFeatures() {
    console.log('🎨 Configurando características específicas del modo Drop');
    
    // Agregar animaciones especiales para modo drop
    const modeIndicator = document.querySelector('.drop-indicator');
    if (modeIndicator) {
        modeIndicator.style.animation = 'pulse 2s infinite';
    }
    
    // Configurar colores dinámicos específicos del drop
    document.documentElement.style.setProperty('--current-primary', 'var(--admin-purple)');
    document.documentElement.style.setProperty('--current-secondary', '#9639e0');
    
    console.log('🎨 Drop configurado:', DROP_INFO);
}

// Configuraciones específicas del modo independiente  
function setupIndependentModeFeatures() {
    console.log('⭐ Configurando características específicas del modo Independiente');
    
    // Agregar validaciones adicionales para productos independientes
    const categorySelect = document.getElementById('category_id');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            console.log('🔄 Categoría seleccionada:', this.value);
        });
    }
    
    // Configurar colores dinámicos específicos independiente
    document.documentElement.style.setProperty('--current-primary', 'var(--admin-success)');
    document.documentElement.style.setProperty('--current-secondary', '#059669');
}

// Funciones globales para los botones de imagen
window.removeImagePreview = function(index) {
    console.log('🗑️ Eliminando imagen:', index);
    
    const fileInput = document.getElementById('images');
    if (!fileInput) return;
    
    const dt = new DataTransfer();
    const files = Array.from(fileInput.files);
    
    files.forEach((file, i) => {
        if (i !== index) {
            dt.items.add(file);
        }
    });
    
    fileInput.files = dt.files;
    fileInput.dispatchEvent(new Event('change'));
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

// Función auxiliar para mostrar mensajes (igual que antes)
function showMessage(message, type) {
    console.log(`💬 ${type}: ${message}`);
    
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
        }
    } else {
        alert(message);
    }
}

// Agregar CSS para animaciones
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.02); }
        100% { transform: scale(1); }
    }
    
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    .mode-indicator {
        animation: slideInRight 0.6s ease-out;
    }
`;
document.head.appendChild(style);


console.log('📜 Script dual completo cargado para modo:', IS_DROP_MODE ? 'DROP' : 'INDEPENDIENTE');
</script>