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
    <!-- Información de la orden -->
    <div class="order-summary">
        <div class="summary-card">
            <h3>Información de la Orden</h3>
            <div class="info-grid">
                <div class="info-item">
                    <label>Número de Orden:</label>
                    <span class="order-number">#<?php echo str_pad($orderDetails['id'], 5, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="info-item">
                    <label>Cliente:</label>
                    <span><?php echo htmlspecialchars($paymentProof['customer_name']); ?></span>
                </div>
                <div class="info-item">
                    <label>Email:</label>
                    <span><?php echo htmlspecialchars($paymentProof['customer_email']); ?></span>
                </div>
                <div class="info-item">
                    <label>Usuario:</label>
                    <span><?php echo htmlspecialchars($paymentProof['customer_username']); ?></span>
                </div>
                <div class="info-item">
                    <label>Monto Total:</label>
                    <span class="amount">$<?php echo number_format($paymentProof['total_amount'], 0); ?></span>
                </div>
                <div class="info-item">
                    <label>Fecha del Pedido:</label>
                    <span><?php echo date('d/m/Y H:i', strtotime($paymentProof['order_date'])); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Información del comprobante -->
    <div class="payment-info">
        <div class="payment-card">
            <h3>Información del Comprobante</h3>
            <div class="payment-details">
                <div class="detail-item">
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
                
                <?php if ($paymentProof['payment_reference']): ?>
                <div class="detail-item">
                    <label>Referencia:</label>
                    <span><?php echo htmlspecialchars($paymentProof['payment_reference']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($paymentProof['payment_amount']): ?>
                <div class="detail-item">
                    <label>Monto Declarado:</label>
                    <span class="declared-amount">$<?php echo number_format($paymentProof['payment_amount'], 0); ?></span>
                    <?php if ($paymentProof['payment_amount'] != $paymentProof['total_amount']): ?>
                        <span class="amount-mismatch">⚠️ No coincide</span>
                    <?php else: ?>
                        <span class="amount-match">✅ Coincide</span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <label>Subido el:</label>
                    <span><?php echo date('d/m/Y H:i', strtotime($paymentProof['uploaded_at'])); ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Estado Actual:</label>
                    <span class="status-badge <?php echo $paymentProof['status']; ?>">
                        <?php echo ucfirst($paymentProof['status']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Visualizador del comprobante -->
    <div class="proof-viewer">
        <div class="viewer-card">
            <h3>Comprobante de Pago</h3>
            <div class="image-viewer">
                <div class="image-container">
                    <img id="proofImage" 
                         src="<?php echo htmlspecialchars($paymentProof['payment_image']); ?>" 
                         alt="Comprobante de pago"
                         onclick="openImageModal()">
                    <div class="image-tools">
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
                
                <div class="image-info">
                    <p><strong>Nombre del archivo:</strong> <?php echo basename($paymentProof['payment_image']); ?></p>
                    <p><strong>Tamaño estimado:</strong> <span id="fileSize">Calculando...</span></p>
                    <p><strong>Haga clic en la imagen para ver en pantalla completa</strong></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Acciones de verificación -->
    <?php if ($paymentProof['status'] === 'pending'): ?>
    <div class="verification-actions">
        <div class="actions-card">
            <h3>Acciones de Verificación</h3>
            
            <form id="verificationForm" method="POST" action="index.php?controller=admin&action=processPaymentVerification" enctype="multipart/form-data">
                <input type="hidden" name="order_id" value="<?php echo $orderDetails['id']; ?>">
                
                <div class="action-buttons">
                    <button type="button" class="btn-approve" onclick="approvePayment()">
                        <img src="public/icons/marca-de-verificacion.png" alt="Aprobar">
                        <span>Aprobar Pago</span>
                        <small>El pedido se marcará como "Pago Verificado"</small> <!-- ← CAMBIADO -->
                    </button>
                    
                    <button type="button" class="btn-reject" onclick="showRejectionForm()">
                        <img src="public/icons/cancelar.png" alt="Rechazar">
                        <span>Rechazar Pago</span>
                        <small>Se notificará al cliente</small>
                    </button>
                </div>
                
                <!-- Formulario de rechazo -->
                <div id="rejectionForm" class="rejection-form" style="display: none;">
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
    <div class="verification-status">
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
    .btn-details img{
    width: 32px;
    height: 32px;

}
</style>

<script>
let currentZoom = 1;
const zoomStep = 0.2;

function approvePayment() {
    if (confirm('¿Estás seguro de que quieres aprobar este pago?\n\nEsta acción verificará el pago y permitirá continuar con la producción.')) { // ← CAMBIADO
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
    document.querySelector('.btn-reject').style.display = 'none';
    document.querySelector('.btn-approve').style.display = 'none';
}

function hideRejectionForm() {
    document.getElementById('rejectionForm').style.display = 'none';
    document.querySelector('.btn-reject').style.display = 'flex';
    document.querySelector('.btn-approve').style.display = 'flex';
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