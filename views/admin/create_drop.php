<div class="admin-management">
    <div class="management-header">
        <h1>Crear Nuevo Drop</h1>
        <a href="index.php?controller=product&action=manageCatalog" class="btn-back">
            <img src="public/icons/cancelar.png" alt="Volver">
            Volver al Catálogo
        </a>
    </div>

    <div class="create-drop-container">
        <div class="drop-form-section">
            <h2>Información del Drop</h2>
            <p class="section-description">
                Un drop es una colección temática de productos. Todos los productos de un drop compartirán la misma categoría.
            </p>

            <form action="index.php?controller=product&action=createDrop" method="POST" enctype="multipart/form-data" class="drop-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="drop_name">Nombre del Drop <span class="required">*</span></label>
                        <input type="text" id="drop_name" name="drop_name" required 
                               placeholder="Ej: Cuerpos Celestes, Héroes Legendarios..."
                               value="<?php echo isset($_POST['drop_name']) ? htmlspecialchars($_POST['drop_name']) : ''; ?>">
                        <small class="field-help">Este será el nombre principal de tu colección</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Categoría Temática <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Selecciona una categoría</option>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="field-help">Todos los productos del drop pertenecerán a esta categoría</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Descripción del Drop</label>
                    <textarea id="description" name="description" rows="4" 
                              placeholder="Describe la temática y concepto de tu drop..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <small class="field-help">Opcional: Explica el concepto y lo que hace especial a esta colección</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Fecha de Inicio</label>
                        <input type="date" id="start_date" name="start_date" 
                               value="<?php echo isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d'); ?>">
                        <small class="field-help">Opcional: Cuándo estará disponible el drop</small>
                    </div>

                    <div class="form-group">
                        <label for="end_date">Fecha de Fin</label>
                        <input type="date" id="end_date" name="end_date" 
                               value="<?php echo isset($_POST['end_date']) ? $_POST['end_date'] : ''; ?>">
                        <small class="field-help">Opcional: Cuándo finalizará la disponibilidad</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="drop_image">Imagen Principal del Drop</label>
                    <div class="image-upload-area" id="imageUploadArea">
                        <input type="file" id="drop_image" name="drop_image" accept="image/*" style="display: none;">
                        <div class="upload-placeholder" onclick="document.getElementById('drop_image').click()">
                            <img src="public/icons/imagen.png" alt="Subir imagen">
                            <h4>Haz clic para subir imagen</h4>
                            <p>JPG, PNG o GIF • Máximo 5MB</p>
                        </div>
                        <div class="image-preview" id="imagePreview" style="display: none;">
                            <img id="previewImage" src="" alt="Vista previa">
                            <button type="button" class="remove-image" onclick="removeImage()">
                                <img src="public/icons/cancelar.png" alt="Eliminar">
                            </button>
                        </div>
                    </div>
                    <small class="field-help">Imagen representativa de tu drop que se mostrará en el catálogo</small>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="window.history.back()">
                        <img src="public/icons/cancelar.png" alt="Cancelar">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-create-drop">
                        <img src="public/icons/agregar-producto.png" alt="Crear">
                        Crear Drop
                    </button>
                </div>
            </form>
        </div>

        <div class="drop-preview-section">
            <h3>Vista Previa</h3>
            <div class="drop-preview-card" id="dropPreview">
                <div class="preview-image">
                    <img id="previewDropImage" src="public/icons/logotipo-de-dropbox.png" alt="Vista previa">
                    <div class="preview-overlay">
                        <span class="preview-code" id="previewCode">XXX-XX</span>
                    </div>
                </div>
                <div class="preview-info">
                    <div class="preview-header">
                        <h4 id="previewName">Nombre del Drop</h4>
                        <span class="preview-category" id="previewCategory">Categoría</span>
                    </div>
                    <p class="preview-description" id="previewDescription">
                        La descripción de tu drop aparecerá aquí...
                    </p>
                    <div class="preview-stats">
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">0</span>
                            <span class="stat-label">Diseños</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="next-steps">
                <h4>Próximos Pasos</h4>
                <div class="steps-list">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h5>Crear el Drop</h5>
                            <p>Completa el formulario y crea tu drop</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h5>Agregar Productos</h5>
                            <p>Añade los productos que formarán parte de esta colección</p>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h5>Configurar Ofertas</h5>
                            <p>Opcionalmente, crea ofertas especiales para el drop</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.create-drop-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.drop-form-section {
    background: var(--admin-card-bg);
    padding: 30px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
}

.drop-form-section h2 {
    margin: 0 0 10px 0;
    color: var(--admin-text);
    font-size: 1.5rem;
}

.section-description {
    margin: 0 0 25px 0;
    color: var(--admin-text-light);
    font-size: 0.95rem;
    line-height: 1.5;
    padding: 15px;
    background: var(--admin-light);
    border-radius: 8px;
    border-left: 4px solid var(--admin-info);
}

.drop-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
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
    transition: border-color 0.2s ease;
    background: white;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--admin-primary);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.field-help {
    font-size: 0.8rem;
    color: var(--admin-text-light);
    margin-top: 2px;
}

.image-upload-area {
    position: relative;
    border: 2px dashed var(--admin-border);
    border-radius: 12px;
    background: var(--admin-light);
    transition: all 0.3s ease;
}

.image-upload-area:hover {
    border-color: var(--admin-primary);
    background: rgba(99, 102, 241, 0.05);
}

.upload-placeholder {
    padding: 40px 20px;
    text-align: center;
    cursor: pointer;
}

.upload-placeholder img {
    width: 48px;
    height: 48px;
    opacity: 0.6;
    margin-bottom: 15px;
}

.upload-placeholder h4 {
    margin: 0 0 8px 0;
    color: var(--admin-text);
    font-size: 1.1rem;
}

.upload-placeholder p {
    margin: 0;
    color: var(--admin-text-light);
    font-size: 0.9rem;
}

.image-preview {
    position: relative;
    padding: 20px;
}

.image-preview img {
    width: 100%;
    max-height: 200px;
    object-fit: cover;
    border-radius: 8px;
}

.remove-image {
    position: absolute;
    top: 25px;
    right: 25px;
    background: rgba(0, 0, 0, 0.7);
    border: none;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.remove-image:hover {
    background: rgba(0, 0, 0, 0.9);
}

.remove-image img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--admin-border);
}

.btn-cancel,
.btn-create-drop {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.btn-cancel {
    background: var(--admin-light);
    color: var(--admin-text);
    border: 2px solid var(--admin-border);
}

.btn-cancel:hover {
    background: var(--admin-border);
}

.btn-create-drop {
    background: var(--admin-success);
    color: white;
}

.btn-create-drop:hover {
    background: #059669;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.btn-cancel img,
.btn-create-drop img {
    width: 16px;
    height: 16px;
}

.btn-cancel img {
    opacity: 0.7;
}

.btn-create-drop img {
    filter: brightness(0) invert(1);
}

/* Sección de vista previa */
.drop-preview-section {
    background: var(--admin-card-bg);
    padding: 25px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    height: fit-content;
    position: sticky;
    top: 20px;
}

.drop-preview-section h3 {
    margin: 0 0 20px 0;
    color: var(--admin-text);
    font-size: 1.3rem;
}

.drop-preview-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.preview-image {
    position: relative;
    height: 120px;
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    display: flex;
    align-items: center;
    justify-content: center;
}

.preview-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-overlay {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 4px 8px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
}

.preview-info {
    padding: 15px;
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
    font-size: 1rem;
    font-weight: 600;
    color: var(--admin-text);
    flex: 1;
}

.preview-category {
    background: var(--admin-primary);
    color: white;
    padding: 3px 6px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 500;
    white-space: nowrap;
}

.preview-description {
    margin: 0 0 12px 0;
    font-size: 0.85rem;
    color: var(--admin-text-light);
    line-height: 1.4;
    font-style: italic;
}

.preview-stats {
    display: flex;
    gap: 15px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--admin-primary);
}

.stat-label {
    font-size: 0.7rem;
    color: var(--admin-text-light);
}

/* Próximos pasos */
.next-steps {
    background: var(--admin-light);
    padding: 20px;
    border-radius: 12px;
}

.next-steps h4 {
    margin: 0 0 15px 0;
    color: var(--admin-text);
    font-size: 1.1rem;
}

.steps-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.step-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}

.step-number {
    width: 28px;
    height: 28px;
    background: var(--admin-primary);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: bold;
    flex-shrink: 0;
}

.step-content h5 {
    margin: 0 0 4px 0;
    font-size: 0.9rem;
    color: var(--admin-text);
}

.step-content p {
    margin: 0;
    font-size: 0.8rem;
    color: var(--admin-text-light);
    line-height: 1.3;
}

/* Responsive */
@media (max-width: 768px) {
    .create-drop-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .drop-preview-section {
        position: static;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Configurar vista previa en tiempo real
    setupRealTimePreview();
    
    // Configurar subida de imagen
    setupImageUpload();
    
    // Validaciones del formulario
    setupFormValidation();
});

// Configurar vista previa en tiempo real
function setupRealTimePreview() {
    const nameInput = document.getElementById('drop_name');
    const categorySelect = document.getElementById('category_id');
    const descriptionTextarea = document.getElementById('description');
    
    // Actualizar nombre
    nameInput.addEventListener('input', function() {
        const previewName = document.getElementById('previewName');
        previewName.textContent = this.value || 'Nombre del Drop';
    });
    
    // Actualizar categoría
    categorySelect.addEventListener('change', function() {
        const previewCategory = document.getElementById('previewCategory');
        const selectedOption = this.options[this.selectedIndex];
        previewCategory.textContent = selectedOption.text === 'Selecciona una categoría' ? 'Categoría' : selectedOption.text;
    });
    
    // Actualizar descripción
    descriptionTextarea.addEventListener('input', function() {
        const previewDescription = document.getElementById('previewDescription');
        const text = this.value || 'La descripción de tu drop aparecerá aquí...';
        previewDescription.textContent = text.length > 100 ? text.substring(0, 100) + '...' : text;
    });
}

// Configurar subida de imagen
function setupImageUpload() {
    const fileInput = document.getElementById('drop_image');
    const uploadArea = document.getElementById('imageUploadArea');
    const placeholder = uploadArea.querySelector('.upload-placeholder');
    const preview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImage');
    const previewDropImg = document.getElementById('previewDropImage');
    
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        // Validar tipo de archivo
        if (!file.type.startsWith('image/')) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('Por favor, selecciona un archivo de imagen válido.');
            } else {
                alert('Por favor, selecciona un archivo de imagen válido.');
            }
            return;
        }
        
        // Validar tamaño (5MB)
        if (file.size > 5 * 1024 * 1024) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('La imagen es demasiado grande. El tamaño máximo es 5MB.');
            } else {
                alert('La imagen es demasiado grande. El tamaño máximo es 5MB.');
            }
            return;
        }
        
        // Mostrar vista previa
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            previewDropImg.src = e.target.result;
            placeholder.style.display = 'none';
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
    
    // Configurar drag and drop
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--admin-primary)';
        uploadArea.style.background = 'rgba(99, 102, 241, 0.1)';
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--admin-border)';
        uploadArea.style.background = 'var(--admin-light)';
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--admin-border)';
        uploadArea.style.background = 'var(--admin-light)';
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
}

// Remover imagen
function removeImage() {
    const fileInput = document.getElementById('drop_image');
    const placeholder = document.querySelector('.upload-placeholder');
    const preview = document.getElementById('imagePreview');
    const previewDropImg = document.getElementById('previewDropImage');
    
    fileInput.value = '';
    placeholder.style.display = 'block';
    preview.style.display = 'none';
    previewDropImg.src = 'public/icons/logotipo-de-dropbox.png';
}

// Configurar validaciones del formulario
function setupFormValidation() {
    const form = document.querySelector('.drop-form');
    
    form.addEventListener('submit', function(e) {
        const nameInput = document.getElementById('drop_name');
        const categorySelect = document.getElementById('category_id');
        
        // Validar nombre
        if (!nameInput.value.trim()) {
            e.preventDefault();
            nameInput.focus();
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('El nombre del drop es obligatorio.');
            } else {
                alert('El nombre del drop es obligatorio.');
            }
            return;
        }
        
        // Validar categoría
        if (!categorySelect.value) {
            e.preventDefault();
            categorySelect.focus();
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('Debes seleccionar una categoría para el drop.');
            } else {
                alert('Debes seleccionar una categoría para el drop.');
            }
            return;
        }
        
        // Validar fechas si están presentes
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;
        
        if (startDate && endDate && new Date(endDate) <= new Date(startDate)) {
            e.preventDefault();
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('La fecha de fin debe ser posterior a la fecha de inicio.');
            } else {
                alert('La fecha de fin debe ser posterior a la fecha de inicio.');
            }
            return;
        }
        
        // Mostrar mensaje de procesamiento
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Creando drop...', false);
        }
    });
}
</script>