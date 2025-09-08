<link rel="stylesheet" href="public/css/style-admin-sales.css">

<div class="payment-proof-viewer">
    <div class="viewer-header">
        <h1>Verificación de Comprobante de Pago</h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=salesManagement" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver a Ventas
            </a>
            <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $orderDetails['id']; ?>" 
               class="btn-details">
                <img src="public/icons/expediente.png" alt="Detalles">
                Ver Detalles Completos
            </a>
        </div>
    </div>

    <?php if ($paymentProof): ?>
    
    <!-- Layout principal mejorado -->
    <div class="main-content-layout">
        
        <!-- Columna izquierda: Información -->
        <div class="info-column">
            
            <!-- Información compacta de la orden -->
            <div class="order-summary-compact">
                <div class="summary-card">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/expediente.png" alt="Orden">
                            Información de la Orden
                        </h3>
                        <span class="order-number">#<?php echo str_pad($orderDetails['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="info-grid-compact">
                        <div class="info-row">
                            <div class="info-pair">
                                <label>Cliente:</label>
                                <span><?php echo htmlspecialchars($paymentProof['customer_name']); ?></span>
                            </div>
                            <div class="info-pair">
                                <label>Usuario:</label>
                                <span><?php echo htmlspecialchars($paymentProof['customer_username']); ?></span>
                            </div>
                        </div>
                        
                        <div class="info-row">
                            <div class="info-pair">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($paymentProof['customer_email']); ?></span>
                            </div>
                            <div class="info-pair">
                                <label>Fecha del Pedido:</label>
                                <span><?php echo date('d/m/Y H:i', strtotime($paymentProof['order_date'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="info-row">
                            <div class="info-pair total-amount">
                                <label>Monto Total:</label>
                                <span class="amount">$<?php echo number_format($paymentProof['total_amount'], 0); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información del comprobante -->
            <div class="payment-info-compact">
                <div class="payment-card">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/tarjeta-de-credito.png" alt="Pago">
                            Información del Comprobante
                        </h3>
                        <span class="status-badge <?php echo $paymentProof['status']; ?>">
                            <?php echo ucfirst($paymentProof['status']); ?>
                        </span>
                    </div>
                    
                    <div class="payment-details-grid">
                        <div class="detail-row">
                            <div class="detail-pair">
                                <label>Método de Pago:</label>
                                <span class="payment-method">
                                    <?php 
                                    $methodNames = [
                                        'bank_transfer' => 'Transferencia Bancaria',
                                        'nequi' => 'Nequi',
                                        'daviplata' => 'Daviplata',
                                        'cash' => 'Efectivo',
                                        'other' => 'Otro'
                                    ];
                                    echo $methodNames[$paymentProof['payment_method']] ?? 'No especificado';
                                    ?>
                                </span>
                            </div>
                            
                            <div class="detail-pair">
                                <label>Subido el:</label>
                                <span><?php echo date('d/m/Y H:i', strtotime($paymentProof['uploaded_at'])); ?></span>
                            </div>
                        </div>
                        
                        <?php if ($paymentProof['payment_reference']): ?>
                        <div class="detail-row">
                            <div class="detail-pair">
                                <label>Referencia:</label>
                                <span><?php echo htmlspecialchars($paymentProof['payment_reference']); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($paymentProof['payment_amount']): ?>
                        <div class="detail-row">
                            <div class="detail-pair amount-comparison">
                                <label>Monto Declarado:</label>
                                <span class="declared-amount">$<?php echo number_format($paymentProof['payment_amount'], 0); ?></span>
                                <?php if ($paymentProof['payment_amount'] != $paymentProof['total_amount']): ?>
                                    <span class="amount-mismatch">⚠️ No coincide</span>
                                <?php else: ?>
                                    <span class="amount-match">✅ Coincide</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        </div>

        <!-- Columna derecha: Imagen y acciones -->
        <div class="image-column">
            
            <!-- Visualizador del comprobante -->
            <div class="proof-viewer-enhanced">
                <div class="viewer-card">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/imagen.png" alt="Comprobante">
                            Comprobante de Pago
                        </h3>
                        
                        <div class="image-tools-header">
                            <button onclick="zoomIn()" class="tool-btn" title="Acercar">
                                <img src="public/icons/mas.png" alt="Acercar">
                            </button>
                            <button onclick="zoomOut()" class="tool-btn" title="Alejar">
                                <img src="public/icons/menos.png" alt="Alejar">
                            </button>
                            <button onclick="resetZoom()" class="tool-btn" title="Tamaño original">
                                <img src="public/icons/marca-de-verificacion.png" alt="Reset">
                            </button>
                            <button onclick="downloadImage()" class="tool-btn" title="Descargar">
                                <img src="public/icons/carga-en-la-nube.png" alt="Descargar">
                            </button>
                        </div>
                    </div>
                    
                    <div class="image-container-enhanced">
                        <img id="proofImage" 
                             src="<?php echo htmlspecialchars($paymentProof['payment_image']); ?>" 
                             alt="Comprobante de pago"
                             onclick="openImageModal()">
                        
                        <div class="image-overlay">
                            <span>Clic para ver en pantalla completa</span>
                        </div>
                    </div>
                    
                    <div class="image-info-footer">
                        <div class="file-info">
                            <span><strong>Archivo:</strong> <?php echo basename($paymentProof['payment_image']); ?></span>
                            <span><strong>Tamaño:</strong> <span id="fileSize">Calculando...</span></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones de verificación -->
            <?php if ($paymentProof['status'] === 'pending'): ?>
            <div class="verification-actions-enhanced">
                <div class="actions-card">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/llave-inglesa.png" alt="Acciones">
                            Acciones de Verificación
                        </h3>
                    </div>
                    
                    <form id="verificationForm" method="POST" action="index.php?controller=admin&action=processPaymentVerification" enctype="multipart/form-data">
                        <input type="hidden" name="order_id" value="<?php echo $orderDetails['id']; ?>">
                        
                        <div class="action-buttons-enhanced">
                            <button type="button" class="btn-approve-enhanced" onclick="approvePayment()">
                                <img src="public/icons/marca-de-verificacion.png" alt="Aprobar">
                                <div class="btn-content">
                                    <span>Aprobar Pago</span>
                                    <small>El pedido se marcará como "Pago Verificado"</small>
                                </div>
                            </button>
                            
                            <button type="button" class="btn-reject-enhanced" onclick="showRejectionForm()">
                                <img src="public/icons/cancelar.png" alt="Rechazar">
                                <div class="btn-content">
                                    <span>Rechazar Pago</span>
                                    <small>Se notificará al cliente</small>
                                </div>
                            </button>
                        </div>
                        
                        <!-- Formulario de rechazo -->
                        <div id="rejectionForm" class="rejection-form-enhanced" style="display: none;">
                            <h4>Motivo del Rechazo</h4>
                            
                            <div class="rejection-reasons">
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="image_quality">
                                    <span>Imagen poco clara o ilegible</span>
                                </label>
                                
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="amount_mismatch">
                                    <span>El monto no coincide</span>
                                </label>
                                
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="invalid_method">
                                    <span>Método de pago no válido</span>
                                </label>
                                
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="incomplete_info">
                                    <span>Información incompleta</span>
                                </label>
                                
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="fraudulent">
                                    <span>Sospecha de fraude</span>
                                </label>
                                
                                <label class="reason-option">
                                    <input type="radio" name="rejection_type" value="other">
                                    <span>Otro motivo</span>
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label for="rejection_reason">Explicación detallada:</label>
                                <textarea id="rejection_reason" name="rejection_reason" rows="4" 
                                          placeholder="Proporciona una explicación detallada del motivo del rechazo para que el cliente pueda corregir el problema..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="evidence_files">Evidencia de soporte (opcional):</label>
                                <input type="file" id="evidence_files" name="evidence[]" multiple accept="image/*">
                                <small>Puedes subir capturas de pantalla o imágenes que respalden tu decisión</small>
                            </div>
                            
                            <div class="rejection-actions">
                                <button type="button" class="btn-cancel" onclick="hideRejectionForm()">
                                    Cancelar
                                </button>
                                <button type="button" class="btn-confirm-reject" onclick="rejectPayment()">
                                    Confirmar Rechazo
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Estado del comprobante ya procesado -->
            <div class="verification-status-enhanced">
                <div class="status-card <?php echo $paymentProof['status']; ?>">
                    <?php if ($paymentProof['status'] === 'verified'): ?>
                        <div class="status-icon success">
                            <img src="public/icons/marca-de-verificacion.png" alt="Aprobado">
                        </div>
                        <h3>Pago Aprobado</h3>
                        <p>Este comprobante fue verificado y aprobado exitosamente.</p>
                        
                    <?php elseif ($paymentProof['status'] === 'rejected'): ?>
                        <div class="status-icon error">
                            <img src="public/icons/cancelar.png" alt="Rechazado">
                        </div>
                        <h3>Pago Rechazado</h3>
                        <p>Este comprobante fue rechazado.</p>
                        
                        <?php if ($paymentProof['admin_notes']): ?>
                        <div class="rejection-details">
                            <strong>Motivo del rechazo:</strong>
                            <p><?php echo nl2br(htmlspecialchars($paymentProof['admin_notes'])); ?></p>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if ($paymentProof['verified_at']): ?>
                    <div class="verification-info">
                        <p><strong>Procesado el:</strong> <?php echo date('d/m/Y H:i', strtotime($paymentProof['verified_at'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
        
    </div>

    <?php else: ?>
    <!-- No hay comprobante de pago -->
    <div class="no-proof">
        <div class="no-proof-card">
            <img src="public/icons/advertencia.png" alt="Sin comprobante">
            <h3>No hay comprobante de pago</h3>
            <p>Esta orden no tiene un comprobante de pago cargado.</p>
            
            <div class="no-proof-actions">
                <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $orderDetails['id']; ?>" 
                   class="btn-view-order">
                    Ver Detalles de la Orden
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal para imagen en pantalla completa -->
<div id="imageModal" class="image-modal">
    <span class="close-modal" onclick="closeImageModal()">&times;</span>
    <img class="modal-content" id="modalImage">
    <div class="modal-nav">
        <button onclick="previousImage()" class="nav-btn prev">&#10094;</button>
        <button onclick="nextImage()" class="nav-btn next">&#10095;</button>
    </div>
</div>

<style>
.btn-details img {
    width: 32px;
    height: 32px;
}

/* Estilos mejorados para la nueva distribución */
.main-content-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Columna de información */
.info-column {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-summary-compact .summary-card,
.payment-info-compact .payment-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
    border-left: 4px solid var(--primary-color);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.card-header h3 {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0;
    color: var(--text-primary);
    font-size: 1.1rem;
}

.card-header h3 img {
    width: 20px;
    height: 20px;
}

.order-number {
    background: var(--primary-color);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.info-grid-compact {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.info-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.info-row.total-amount {
    grid-template-columns: 1fr;
    text-align: center;
    background: var(--secondary-color);
    padding: 1rem;
    border-radius: var(--border-radius);
    border: 2px solid var(--primary-color);
}

.info-pair {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-pair label {
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.info-pair span {
    color: var(--text-primary);
    font-weight: 500;
}

.total-amount .amount {
    color: var(--primary-color);
    font-size: 1.5rem;
    font-weight: 700;
}

/* Información del comprobante */
.payment-details-grid {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.detail-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.detail-pair {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-pair label {
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.detail-pair span {
    color: var(--text-primary);
    font-weight: 500;
}

.amount-comparison {
    grid-column: 1 / -1;
    background: var(--secondary-color);
    padding: 1rem;
    border-radius: var(--border-radius);
    text-align: center;
}

.declared-amount {
    font-weight: 600;
    font-size: 1.1rem;
}

.amount-mismatch {
    color: var(--error-color);
    font-size: 0.8rem;
    margin-left: 0.5rem;
}

.amount-match {
    color: var(--success-color);
    font-size: 0.8rem;
    margin-left: 0.5rem;
}

/* Columna de imagen */
.image-column {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.proof-viewer-enhanced .viewer-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    overflow: hidden;
}

.image-tools-header {
    display: flex;
    gap: 0.25rem;
}

.tool-btn {
    width: 32px;
    height: 32px;
    background: var(--secondary-color);
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}

.tool-btn:hover {
    background: var(--primary-color);
    border-color: var(--primary-color);
}

.tool-btn:hover img {
    filter: brightness(0) invert(1);
}

.tool-btn img {
    width: 14px;
    height: 14px;
}

.image-container-enhanced {
    position: relative;
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
}

.image-container-enhanced img {
    max-width: 100%;
    height: auto;
    max-height: 400px;
    border-radius: var(--border-radius);
    border: 2px solid var(--border-color);
    cursor: pointer;
    transition: var(--transition);
}

.image-container-enhanced img:hover {
    box-shadow: var(--shadow-medium);
    transform: scale(1.02);
}

.image-overlay {
    position: absolute;
    bottom: 1.5rem;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    opacity: 0;
    transition: var(--transition);
}

.image-container-enhanced:hover .image-overlay {
    opacity: 1;
}

.image-info-footer {
    padding: 1rem;
    background: var(--secondary-color);
    border-top: 1px solid var(--border-color);
}

.file-info {
    display: flex;
    justify-content: space-between;
    font-size: 0.9rem;
    color: var(--text-secondary);
}

/* Acciones de verificación mejoradas */
.verification-actions-enhanced .actions-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    padding: 1.5rem;
}

.action-buttons-enhanced {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.btn-approve-enhanced,
.btn-reject-enhanced {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border: 2px solid;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    background: white;
    text-align: left;
}

.btn-approve-enhanced {
    border-color: var(--success-color);
    color: var(--success-color);
}

.btn-approve-enhanced:hover {
    background: var(--success-color);
    color: white;
}

.btn-reject-enhanced {
    border-color: var(--error-color);
    color: var(--error-color);
}

.btn-reject-enhanced:hover {
    background: var(--error-color);
    color: white;
}

.btn-approve-enhanced img,
.btn-reject-enhanced img {
    width: 24px;
    height: 24px;
    flex-shrink: 0;
}

.btn-approve-enhanced:hover img,
.btn-reject-enhanced:hover img {
    filter: brightness(0) invert(1);
}

.btn-content {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.btn-content span {
    font-weight: 600;
    font-size: 1rem;
}

.btn-content small {
    opacity: 0.8;
    font-size: 0.8rem;
}

.rejection-form-enhanced {
    background: #fafafa;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-top: 1rem;
}

.verification-status-enhanced .status-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-light);
    text-align: center;
}

/* Responsive */
@media (max-width: 768px) {
    .main-content-layout {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .info-row {
        grid-template-columns: 1fr;
    }
    
    .detail-row {
        grid-template-columns: 1fr;
    }
    
    .file-info {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .action-buttons-enhanced {
        gap: 0.75rem;
    }
    
    .btn-approve-enhanced,
    .btn-reject-enhanced {
        padding: 0.75rem;
    }
}

@media (max-width: 480px) {
    .image-tools-header {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .image-container-enhanced img {
        max-height: 300px;
    }
}
</style>

<script>
let currentZoom = 1;
const zoomStep = 0.2;

function approvePayment() {
    if (confirm('¿Estás seguro de que quieres aprobar este pago?\n\nEsta acción verificará el pago y permitirá continuar con la producción.')) {
        const form = document.getElementById('verificationForm');
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'approve';
        form.appendChild(actionInput);
        form.submit();
    }
}

function showRejectionForm() {
    document.getElementById('rejectionForm').style.display = 'block';
    document.querySelector('.btn-reject-enhanced').style.display = 'none';
    document.querySelector('.btn-approve-enhanced').style.display = 'none';
}

function hideRejectionForm() {
    document.getElementById('rejectionForm').style.display = 'none';
    document.querySelector('.btn-reject-enhanced').style.display = 'flex';
    document.querySelector('.btn-approve-enhanced').style.display = 'flex';
}

function rejectPayment() {
    const selectedReason = document.querySelector('input[name="rejection_type"]:checked');
    const reasonText = document.getElementById('rejection_reason').value.trim();
    
    if (!selectedReason) {
        alert('Por favor selecciona un motivo para el rechazo.');
        return;
    }
    
    if (!reasonText) {
        alert('Por favor proporciona una explicación detallada del rechazo.');
        return;
    }
    
    if (confirm('¿Estás seguro de que quieres rechazar este pago?\n\nEl cliente será notificado y deberá subir un nuevo comprobante.')) {
        const form = document.getElementById('verificationForm');
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'reject';
        form.appendChild(actionInput);
        form.submit();
    }
}

function zoomIn() {
    currentZoom += zoomStep;
    updateImageZoom();
}

function zoomOut() {
    currentZoom = Math.max(0.2, currentZoom - zoomStep);
    updateImageZoom();
}

function resetZoom() {
    currentZoom = 1;
    updateImageZoom();
}

function updateImageZoom() {
    const image = document.getElementById('proofImage');
    image.style.transform = `scale(${currentZoom})`;
}

function downloadImage() {
    const image = document.getElementById('proofImage');
    const link = document.createElement('a');
    link.href = image.src;
    link.download = 'comprobante_pago_orden_<?php echo $orderDetails['id']; ?>.jpg';
    link.click();
}

function openImageModal() {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const img = document.getElementById('proofImage');
    
    modal.style.display = 'block';
    modalImg.src = img.src;
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}

// Calcular tamaño del archivo
function calculateFileSize() {
    const img = document.getElementById('proofImage');
    
    img.onload = function() {
        // Estimación aproximada del tamaño
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = this.naturalWidth;
        canvas.height = this.naturalHeight;
        ctx.drawImage(this, 0, 0);
        
        canvas.toBlob(function(blob) {
            const size = blob.size;
            let sizeText;
            
            if (size < 1024) {
                sizeText = size + ' bytes';
            } else if (size < 1024 * 1024) {
                sizeText = Math.round(size / 1024) + ' KB';
            } else {
                sizeText = Math.round(size / (1024 * 1024)) + ' MB';
            }
            
            document.getElementById('fileSize').textContent = sizeText;
        }, 'image/jpeg', 0.8);
    };
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeImageModal();
    }
});

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    calculateFileSize();
    
    // Auto-seleccionar motivo si se detecta inconsistencia
    <?php if (isset($paymentProof['payment_amount']) && $paymentProof['payment_amount'] != $paymentProof['total_amount']): ?>
    document.querySelector('input[value="amount_mismatch"]').checked = true;
    <?php endif; ?>
});
</script>