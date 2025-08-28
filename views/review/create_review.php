<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<div class="create-review-container">
    <div class="review-header">
        <div class="header-content">
            <h1>
                <img src="public/icons/buenos-comentarios.png" alt="Reseña" class="page-icon">
                💭 Deja tu Reseña
            </h1>
            <p>Comparte tu experiencia con otros clientes</p>
        </div>
        <a href="index.php?controller=user&action=viewOrder&id=<?php echo $order['id']; ?>" class="btn-back">
            <img src="public/icons/cancelar.png" alt="Volver">
            Volver al Pedido
        </a>
    </div>

    <div class="review-content">
        <!-- Información del producto -->
        <div class="product-info-card">
            <div class="product-details">
                <?php if (!empty($product['primary_image'])): ?>
                    <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="product-image">
                <?php else: ?>
                    <div class="product-image-placeholder">
                        <img src="public/icons/imagen.png" alt="Sin imagen" class="placeholder-icon">
                    </div>
                <?php endif; ?>
                
                <div class="product-text">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Producto'); ?></p>
                    <p class="order-info">
                        <img src="public/icons/papel.png" alt="Pedido" class="inline-icon">
                        Pedido #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
                    </p>
                    <p class="order-date">
                        <img src="public/icons/entrega-de-pedidos.png" alt="Entregado" class="inline-icon">
                        Entregado el <?php echo date('d/m/Y', strtotime($order['delivered_at'])); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Formulario de reseña -->
        <div class="review-form-card">
            <form id="reviewForm" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">

                <!-- Calificación con estrellas -->
                <div class="rating-section">
                    <h4>
                        <img src="public/icons/insignia.png" alt="Calificación" class="section-icon">
                        ⭐ ¿Qué te pareció el producto?
                    </h4>
                    <div class="star-rating">
                        <input type="radio" name="rating" value="5" id="star5" required>
                        <label for="star5" class="star">★</label>
                        <input type="radio" name="rating" value="4" id="star4">
                        <label for="star4" class="star">★</label>
                        <input type="radio" name="rating" value="3" id="star3">
                        <label for="star3" class="star">★</label>
                        <input type="radio" name="rating" value="2" id="star2">
                        <label for="star2" class="star">★</label>
                        <input type="radio" name="rating" value="1" id="star1">
                        <label for="star1" class="star">★</label>
                    </div>
                    <div class="rating-labels">
                        <span class="rating-text" id="ratingText">Selecciona una calificación</span>
                    </div>
                </div>

                <!-- Comentario -->
                <div class="comment-section">
                    <h4>
                        <img src="public/icons/mensaje.png" alt="Comentario" class="section-icon">
                        💬 Cuéntanos tu experiencia
                    </h4>
                    <textarea name="comment" id="commentInput" rows="6" 
                              placeholder="¿Qué te gustó más del producto? ¿Cumplió tus expectativas? ¿Lo recomendarías? Comparte tu experiencia..." 
                              required minlength="10" maxlength="2000"></textarea>
                    <div class="character-count">
                        <span id="charCount">0</span> / 2000 caracteres
                        <span class="min-chars">(Mínimo 10 caracteres)</span>
                    </div>
                </div>

                <!-- Subir imágenes -->
                <div class="media-section">
                    <h4>
                        <img src="public/icons/imagen.png" alt="Imágenes" class="section-icon">
                        📸 Agrega fotos de tu producto (Opcional)
                    </h4>
                    <div class="image-upload-area" onclick="document.getElementById('reviewImage').click()">
                        <div class="upload-content">
                            <img src="public/icons/carga-en-la-nube.png" alt="Subir" class="upload-icon">
                            <p><strong>Haz clic para subir una imagen</strong></p>
                            <span class="file-info">JPG, PNG, GIF - Máximo 10MB</span>
                        </div>
                    </div>
                    <input type="file" id="reviewImage" name="review_image" accept="image/*" style="display: none;" onchange="previewImage(this)">
                    
                    <div id="imagePreview" class="media-preview" style="display: none;">
                        <img id="previewImg" src="" alt="Preview">
                        <button type="button" onclick="removeImage()" class="remove-media">
                            <img src="public/icons/cancelar.png" alt="Eliminar">
                        </button>
                    </div>
                </div>

                <!-- Subir video -->
                <div class="media-section">
                    <h4>
                        <img src="public/icons/video.png" alt="Video" class="section-icon">
                        🎥 Agrega un video de tu producto (Opcional)
                    </h4>
                    <div class="video-upload-area" onclick="document.getElementById('reviewVideo').click()">
                        <div class="upload-content">
                            <img src="public/icons/carga-en-la-nube.png" alt="Subir" class="upload-icon">
                            <p><strong>Haz clic para subir un video</strong></p>
                            <span class="file-info">MP4, AVI, MOV - Máximo 50MB</span>
                        </div>
                    </div>
                    <input type="file" id="reviewVideo" name="review_video" accept="video/*" style="display: none;" onchange="previewVideo(this)">
                    
                    <div id="videoPreview" class="media-preview" style="display: none;">
                        <video id="previewVid" controls></video>
                        <button type="button" onclick="removeVideo()" class="remove-media">
                            <img src="public/icons/cancelar.png" alt="Eliminar">
                        </button>
                    </div>
                </div>

                <!-- Términos y condiciones -->
                <div class="terms-section">
                    <label class="checkbox-container">
                        <input type="checkbox" id="agreeTerms" required>
                        <span class="checkmark"></span>
                        Al enviar esta reseña, acepto que:
                    </label>
                    <ul class="terms-list">
                        <li>✅ Mi reseña es honesta y basada en mi experiencia real</li>
                        <li>✅ No contiene información falsa o engañosa</li>
                        <li>✅ Respeta las normas de la comunidad</li>
                        <li>✅ Puede ser moderada antes de publicarse</li>
                    </ul>
                </div>

                <!-- Botones de acción -->
                <div class="form-actions">
                    <button type="button" onclick="history.back()" class="btn-cancel">
                        <img src="public/icons/cancelar.png" alt="Cancelar">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <img src="public/icons/enviar.png" alt="Enviar">
                        📝 Enviar Reseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de confirmación -->
<div id="confirmModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <img src="public/icons/celebracion.png" alt="Éxito" class="modal-icon">
                🎉 ¡Reseña Enviada!
            </h3>
        </div>
        <div class="modal-body">
            <p>Tu reseña ha sido enviada exitosamente y está en proceso de moderación.</p>
            <p>Una vez aprobada, aparecerá en la página del producto para ayudar a otros clientes.</p>
            <div class="success-animation">
                <img src="public/icons/me-gusta.png" alt="Éxito" class="success-icon">
            </div>
        </div>
        <div class="modal-actions">
            <a href="index.php?controller=user&action=viewOrder&id=<?php echo $order['id']; ?>" class="btn-modal-primary">
                Volver al Pedido
            </a>
            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $productId; ?>" class="btn-modal-secondary">
                Ver Producto
            </a>
        </div>
    </div>
</div>

<style>
.create-review-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 30px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(155, 77, 202, 0.3);
}

.header-content h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 8px 0;
    font-size: 2rem;
}

.page-icon {
    width: 35px;
    height: 35px;
    filter: brightness(0) invert(1);
}

.header-content p {
    margin: 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.btn-back {
    background: rgba(255,255,255,0.2);
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.btn-back:hover {
    background: rgba(255,255,255,0.3);
    transform: translateY(-2px);
    color: white;
}

.btn-back img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

.review-content {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.product-info-card,
.review-form-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.product-details {
    display: flex;
    gap: 20px;
    align-items: center;
}

.product-image {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.product-image-placeholder {
    width: 100px;
    height: 100px;
    background: #f1f5f9;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.placeholder-icon {
    width: 40px;
    height: 40px;
    opacity: 0.5;
}

.product-text h3 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 1.3rem;
}

.product-category {
    color: #9b4dca;
    font-weight: 600;
    margin: 0 0 8px 0;
}

.order-info,
.order-date {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 4px 0;
    font-size: 0.9rem;
    color: #666;
}

.inline-icon {
    width: 16px;
    height: 16px;
}

.section-icon {
    width: 20px;
    height: 20px;
    margin-right: 8px;
}

.rating-section,
.comment-section,
.media-section,
.terms-section {
    margin-bottom: 30px;
}

.rating-section h4,
.comment-section h4,
.media-section h4 {
    display: flex;
    align-items: center;
    margin: 0 0 15px 0;
    color: #333;
    font-size: 1.2rem;
}

/* Sistema de estrellas */
.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: center;
    gap: 5px;
    margin-bottom: 10px;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 3rem;
    color: #ddd;
    cursor: pointer;
    transition: all 0.3s ease;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #ffd700;
    transform: scale(1.1);
}

.star-rating label:hover {
    text-shadow: 0 0 10px rgba(255, 215, 0, 0.8);
}

.rating-labels {
    text-align: center;
}

.rating-text {
    font-size: 1.1rem;
    color: #666;
    font-weight: 500;
}

/* Área de comentario */
#commentInput {
    width: 100%;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-family: inherit;
    font-size: 1rem;
    resize: vertical;
    transition: border-color 0.3s ease;
}

#commentInput:focus {
    border-color: #9b4dca;
    outline: none;
    box-shadow: 0 0 0 3px rgba(155, 77, 202, 0.1);
}

.character-count {
    display: flex;
    justify-content: space-between;
    margin-top: 8px;
    font-size: 0.9rem;
    color: #666;
}

.min-chars {
    color: #999;
}

/* Áreas de subida de archivos */
.image-upload-area,
.video-upload-area {
    border: 2px dashed #c8aa39;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #fafafa;
}

.image-upload-area:hover,
.video-upload-area:hover {
    border-color: #9b4dca;
    background: #f7f3ff;
    transform: scale(1.02);
}

.upload-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.upload-icon {
    width: 48px;
    height: 48px;
    opacity: 0.7;
}

.upload-content p {
    margin: 0;
    color: #333;
    font-size: 1.1rem;
}

.file-info {
    color: #666;
    font-size: 0.9rem;
}

/* Preview de medios */
.media-preview {
    position: relative;
    margin-top: 15px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.media-preview img {
    max-width: 100%;
    max-height: 200px;
    border-radius: 12px;
}

.media-preview video {
    max-width: 100%;
    max-height: 200px;
    border-radius: 12px;
}

.remove-media {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255, 0, 0, 0.8);
    border: none;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.remove-media:hover {
    background: rgba(255, 0, 0, 1);
    transform: scale(1.1);
}

.remove-media img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Términos y condiciones */
.checkbox-container {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    font-weight: 600;
    margin-bottom: 15px;
}

.checkbox-container input {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid #9b4dca;
    border-radius: 4px;
    position: relative;
    transition: all 0.3s ease;
    flex-shrink: 0;
    margin-top: 2px;
}

.checkbox-container input:checked + .checkmark {
    background: #9b4dca;
}

.checkbox-container input:checked + .checkmark::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-weight: bold;
    font-size: 14px;
}

.terms-list {
    list-style: none;
    padding: 0 0 0 32px;
    margin: 0;
}

.terms-list li {
    margin: 8px 0;
    color: #666;
    font-size: 0.9rem;
}

/* Botones de acción */
.form-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 30px;
}

.btn-cancel,
.btn-submit {
    padding: 15px 30px;
    border: none;
    border-radius: 12px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-cancel {
    background: #f1f5f9;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-cancel:hover {
    background: #e2e8f0;
    transform: translateY(-2px);
}

.btn-submit {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
}

.btn-submit:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(155, 77, 202, 0.4);
}

.btn-cancel img,
.btn-submit img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.btn-cancel img {
    filter: none;
    opacity: 0.7;
}

/* Modal */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(5px);
}

.modal-content {
    background: white;
    border-radius: 20px;
    max-width: 500px;
    width: 90%;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from { transform: scale(0.8); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.modal-header {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 25px;
    text-align: center;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    font-size: 1.5rem;
}

.modal-icon {
    width: 30px;
    height: 30px;
    filter: brightness(0) invert(1);
}

.modal-body {
    padding: 30px;
    text-align: center;
}

.modal-body p {
    margin: 0 0 15px 0;
    color: #666;
    line-height: 1.6;
}

.success-animation {
    margin: 20px 0;
}

.success-icon {
    width: 60px;
    height: 60px;
    animation: successPulse 2s infinite;
}

@keyframes successPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.modal-actions {
    display: flex;
    gap: 15px;
    padding: 0 30px 30px 30px;
}

.btn-modal-primary,
.btn-modal-secondary {
    flex: 1;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    text-align: center;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-modal-primary {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
}

.btn-modal-secondary {
    background: #f1f5f9;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-modal-primary:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px);
    color: white;
}

.btn-modal-secondary:hover {
    background: #e2e8f0;
    color: #333;
}

/* Responsive */
@media (max-width: 768px) {
    .review-header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .header-content h1 {
        font-size: 1.5rem;
    }
    
    .product-details {
        flex-direction: column;
        text-align: center;
    }
    
    .star-rating label {
        font-size: 2.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .modal-actions {
        flex-direction: column;
    }
}

/* Estados de carga */
.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.loading {
    position: relative;
    overflow: hidden;
}

.loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    animation: loading 1.5s infinite;
}

@keyframes loading {
    0% { left: -100%; }
    100% { left: 100%; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reviewForm');
    const commentInput = document.getElementById('commentInput');
    const charCount = document.getElementById('charCount');
    const submitBtn = document.getElementById('submitBtn');
    const ratingInputs = document.querySelectorAll('input[name="rating"]');
    const ratingText = document.getElementById('ratingText');

    // Configurar etiquetas de calificación
    const ratingLabels = {
        5: '⭐⭐⭐⭐⭐ ¡Excelente! Me encantó',
        4: '⭐⭐⭐⭐ Muy bueno, lo recomiendo',
        3: '⭐⭐⭐ Bueno, cumple expectativas',
        2: '⭐⭐ Regular, mejorable',
        1: '⭐ No me gustó'
    };

    // Actualizar contador de caracteres
    commentInput.addEventListener('input', function() {
        const count = this.value.length;
        charCount.textContent = count;
        
        if (count < 10) {
            charCount.style.color = '#ff6b7a';
        } else if (count > 1800) {
            charCount.style.color = '#ff8b94';
        } else {
            charCount.style.color = '#4caf50';
        }
    });

    // Actualizar etiqueta de calificación
    ratingInputs.forEach(input => {
        input.addEventListener('change', function() {
            ratingText.textContent = ratingLabels[this.value];
            ratingText.style.color = '#9b4dca';
            ratingText.style.fontWeight = '600';
        });
    });

    // Manejar envío del formulario
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        submitReview();
    });
});

// REEMPLAZAR LA FUNCIÓN submitReview() EN create_review.php

function submitReview() {
    const form = document.getElementById('reviewForm');
    const submitBtn = document.getElementById('submitBtn');
    const agreeTerms = document.getElementById('agreeTerms');

    // Validaciones
    if (!agreeTerms.checked) {
        showNotification('Debes aceptar los términos y condiciones', 'error');
        return;
    }

    const rating = document.querySelector('input[name="rating"]:checked');
    if (!rating) {
        showNotification('Por favor selecciona una calificación', 'error');
        return;
    }

    const comment = document.getElementById('commentInput').value.trim();
    if (comment.length < 10) {
        showNotification('El comentario debe tener al menos 10 caracteres', 'error');
        return;
    }

    // Deshabilitar botón y mostrar carga
    submitBtn.disabled = true;
    submitBtn.classList.add('loading');
    submitBtn.innerHTML = '<img src="public/icons/carga-en-la-nube.png" alt="Enviando"> 📤 Enviando...';

    // Crear FormData
    const formData = new FormData(form);

    // CAMBIADO: Ahora envía a UserController
    fetch('index.php?controller=user&action=storeReview', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar modal de éxito
            document.getElementById('confirmModal').style.display = 'flex';
        } else {
            showNotification(data.message, 'error');
            resetSubmitButton();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error de conexión. Intenta de nuevo.', 'error');
    resetSubmitButton();
    });
}
function resetSubmitButton() {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = false;
    submitBtn.classList.remove('loading');
    submitBtn.innerHTML = '<img src="public/icons/enviar.png" alt="Enviar"> 📝 Enviar Reseña';
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            previewImg.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeImage() {
    const fileInput = document.getElementById('reviewImage');
    const preview = document.getElementById('imagePreview');
    fileInput.value = '';
    preview.style.display = 'none';
}

function previewVideo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('videoPreview');
            const previewVid = document.getElementById('previewVid');
            previewVid.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeVideo() {
    const fileInput = document.getElementById('reviewVideo');
    const preview = document.getElementById('videoPreview');
    fileInput.value = '';
    preview.style.display = 'none';
}

// Función para mostrar notificaciones
function showNotification(message, type) {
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
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 4000);
}

// CSS para animaciones de notificación
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>