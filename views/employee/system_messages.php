<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<link rel="stylesheet" href="public/css/style-employee.css">

<div class="system-messages-container">
    <!-- Header de mensajes del sistema -->
    <div class="messages-header">
        <div class="header-left">
            <h1>
                <img src="public/icons/mensaje.png" alt="Mensajes del sistema" class="page-icon">
                Gestión de Mensajes
            </h1>
            <p>Listado de mensajes del sistemas</p>
        </div>
        
        <div class="header-actions">
            <a href="index.php?controller=employee&action=index" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver al Dashboard
            </a>
            
            <button class="btn-filter" id="toggleFilters">
                <img src="public/icons/filtrar.png" alt="Filtrar">
                Filtrar
            </button>
        </div>
    </div>

    <!-- Panel de filtros -->
    <div class="filters-panel" id="filtersPanel">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="employee">
            <input type="hidden" name="action" value="systemMessages">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="type">Tipo de Mensaje</label>
                    <select id="type" name="type">
                        <option value="all" <?php echo ($type ?? 'all') === 'all' ? 'selected' : ''; ?>>Todos los tipos</option>
                        <option value="review" <?php echo ($type ?? '') === 'review' ? 'selected' : ''; ?>>Solicitud de reseña</option>
                        <option value="purchase" <?php echo ($type ?? '') === 'purchase' ? 'selected' : ''; ?>>Registro de Compra</option>
                        <option value="analysis" <?php echo ($type ?? '') === 'analysis' ? 'selected' : ''; ?>>Análisis de Venta</option>
                        <option value="maintenance" <?php echo ($type ?? '') === 'maintenance' ? 'selected' : ''; ?>>Mantenimiento del sistema</option>
                        <option value="moderation" <?php echo ($type ?? '') === 'moderation' ? 'selected' : ''; ?>>Reporte de moderación</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-apply-filter">
                        Aplicar Filtros
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Lista de mensajes -->
    <div class="messages-content">
        <div class="messages-list">
            <?php if (!empty($messages)): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message-card message-<?php echo $message['type']; ?>" data-message-id="<?php echo $message['id']; ?>">
                        <div class="message-icon">
                            <?php
                            $icons = [
                                'review' => 'buenos-comentarios.png',
                                'purchase' => 'bolsa-de-la-compra.png',
                                'analysis' => 'informe.png',
                                'maintenance' => 'llave-inglesa.png',
                                'moderation' => 'informe-seo.png'
                            ];
                            $icon = $icons[$message['type']] ?? 'mensaje.png';
                            ?>
                            <img src="public/icons/<?php echo $icon; ?>" alt="<?php echo $message['type']; ?>">
                        </div>
                        
                        <div class="message-content">
                            <div class="message-header">
                                <h3><?php echo htmlspecialchars($message['title']); ?></h3>
                                <div class="message-meta">
                                    <span class="message-type type-<?php echo $message['type']; ?>">
                                        <?php 
                                        $typeLabels = [
                                            'review' => 'Solicitud de reseña',
                                            'purchase' => 'Registro de Compra',
                                            'analysis' => 'Análisis de Venta',
                                            'maintenance' => 'Mantenimiento del sistema',
                                            'moderation' => 'Reporte de moderación'
                                        ];
                                        echo $typeLabels[$message['type']] ?? $message['type'];
                                        ?>
                                    </span>
                                    <span class="message-date">
                                        <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="message-body">
                                <p><?php echo nl2br(htmlspecialchars($message['content'])); ?></p>
                                
                                <?php if (!empty($message['additional_data'])): ?>
                                    <div class="additional-data">
                                        <?php 
                                        $data = json_decode($message['additional_data'], true);
                                        if ($data):
                                        ?>
                                            <div class="data-grid">
                                                <?php foreach ($data as $key => $value): ?>
                                                    <div class="data-item">
                                                        <strong><?php echo ucfirst(str_replace('_', ' ', $key)); ?>:</strong>
                                                        <span><?php echo htmlspecialchars($value); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="message-actions">
                                <button class="btn-expand" onclick="toggleMessageExpansion(<?php echo $message['id']; ?>)">
                                    <img src="public/icons/ojo.png" alt="Ver más">
                                    <span>Ver más</span>
                                </button>
                                
                                <?php if ($message['type'] === 'review'): ?>
                                    <button class="btn-action btn-approve" onclick="handleReviewAction(<?php echo $message['id']; ?>, 'approve')">
                                        <img src="public/icons/marca-de-verificacion.png" alt="Aprobar">
                                        Aprobar
                                    </button>
                                    <button class="btn-action btn-reject" onclick="handleReviewAction(<?php echo $message['id']; ?>, 'reject')">
                                        <img src="public/icons/cancelar.png" alt="Rechazar">
                                        Rechazar
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (in_array($message['type'], ['maintenance', 'moderation'])): ?>
                                    <button class="btn-action btn-acknowledge" onclick="acknowledgeMessage(<?php echo $message['id']; ?>)">
                                        <img src="public/icons/marca-de-verificacion.png" alt="Marcar como leído">
                                        Leído
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Paginación -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?controller=employee&action=systemMessages&type=<?php echo $type; ?>&page=<?php echo $i; ?>" 
                               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="empty-state">
                    <img src="public/icons/mensaje.png" alt="Sin mensajes">
                    <h3>No hay mensajes del sistema</h3>
                    <p>Los mensajes aparecerán aquí cuando se generen.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para acciones de reseña -->
<div id="reviewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Gestión de Reseña</h3>
            <button class="btn-close-modal" onclick="closeReviewModal()">
                <img src="public/icons/cancelar.png" alt="Cerrar">
            </button>
        </div>
        
        <div class="modal-body">
            <div id="reviewDetails"></div>
            
            <form id="reviewForm" method="POST" action="index.php?controller=employee&action=handleReview">
                <input type="hidden" id="reviewMessageId" name="message_id">
                <input type="hidden" id="reviewAction" name="action">
                
                <div class="form-group">
                    <label for="reviewReason">Motivo de la decisión</label>
                    <textarea id="reviewReason" name="reason" rows="4" 
                             placeholder="Explica el motivo de tu decisión..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeReviewModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-primary" id="reviewSubmitBtn">
                        Confirmar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Overlay del modal -->
<div id="modalOverlay" class="modal-overlay" onclick="closeReviewModal()"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle de filtros
    const toggleFilters = document.getElementById('toggleFilters');
    const filtersPanel = document.getElementById('filtersPanel');
    
    toggleFilters.addEventListener('click', function() {
        filtersPanel.classList.toggle('active');
    });

    // Auto-refresh cada 30 segundos
    setInterval(function() {
        if (!document.getElementById('reviewModal').classList.contains('active')) {
            location.reload();
        }
    }, 30000);
});

// Expandir/contraer mensaje
function toggleMessageExpansion(messageId) {
    const messageCard = document.querySelector(`[data-message-id="${messageId}"]`);
    const button = messageCard.querySelector('.btn-expand span');
    
    messageCard.classList.toggle('expanded');
    button.textContent = messageCard.classList.contains('expanded') ? 'Ver menos' : 'Ver más';
}

// Manejar acciones de reseña
function handleReviewAction(messageId, action) {
    const messageCard = document.querySelector(`[data-message-id="${messageId}"]`);
    const messageTitle = messageCard.querySelector('h3').textContent;
    
    document.getElementById('reviewMessageId').value = messageId;
    document.getElementById('reviewAction').value = action;
    
    // Mostrar detalles en el modal
    const reviewDetails = document.getElementById('reviewDetails');
    reviewDetails.innerHTML = `
        <div class="review-info">
            <h4>${messageTitle}</h4>
            <p><strong>Acción:</strong> ${action === 'approve' ? 'Aprobar reseña' : 'Rechazar reseña'}</p>
        </div>
    `;
    
    // Actualizar botón
    const submitBtn = document.getElementById('reviewSubmitBtn');
    submitBtn.textContent = action === 'approve' ? 'Aprobar' : 'Rechazar';
    submitBtn.className = action === 'approve' ? 'btn-primary' : 'btn-danger';
    
    // Mostrar modal
    document.getElementById('reviewModal').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Cerrar modal de reseña
function closeReviewModal() {
    document.getElementById('reviewModal').classList.remove('active');
    document.getElementById('modalOverlay').classList.remove('active');
    document.body.style.overflow = 'auto';
    document.getElementById('reviewForm').reset();
}

// Marcar mensaje como leído
function acknowledgeMessage(messageId) {
    if (confirm('¿Marcar este mensaje como leído?')) {
        // Enviar petición AJAX
        fetch('index.php?controller=employee&action=acknowledgeMessage', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `message_id=${messageId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const messageCard = document.querySelector(`[data-message-id="${messageId}"]`);
                messageCard.classList.add('acknowledged');
                
                // Mostrar mensaje de éxito
                showNotification('Mensaje marcado como leído', 'success');
            } else {
                showNotification('Error al procesar la solicitud', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error de conexión', 'error');
        });
    }
}

// Mostrar notificaciones
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeReviewModal();
    }
});
</script>

<style>
/* Estilos para la gestión de mensajes del sistema */
.system-messages-container {
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.messages-content {
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    padding: 25px;
    box-shadow: var(--shadow);
}

.messages-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.message-card {
    display: flex;
    background-color: var(--bg-light);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    transition: all 0.3s ease;
    border-left: 5px solid;
    position: relative;
}

.message-card.message-review {
    border-left-color: var(--msg-review);
}

.message-card.message-purchase {
    border-left-color: var(--msg-purchase);
}

.message-card.message-analysis {
    border-left-color: var(--msg-analysis);
}

.message-card.message-maintenance {
    border-left-color: var(--msg-maintenance);
}

.message-card.message-moderation {
    border-left-color: var(--msg-moderation);
}

.message-card:hover {
    box-shadow: var(--shadow);
    transform: translateY(-2px);
}

.message-card.acknowledged {
    opacity: 0.7;
}

.message-card.acknowledged::after {
    content: '✓ Leído';
    position: absolute;
    top: 10px;
    right: 10px;
    background-color: var(--employee-success);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: bold;
}

.message-icon {
    width: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: rgba(255,255,255,0.5);
}

.message-icon img {
    width: 40px;
    height: 40px;
}

.message-content {
    flex: 1;
    padding: 20px;
}

.message-header {
    margin-bottom: 15px;
}

.message-header h3 {
    margin: 0 0 8px 0;
    color: var(--text-dark);
    font-size: 18px;
}

.message-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.message-type {
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.type-review { background-color: rgba(108, 117, 125, 0.2); color: var(--msg-review); }
.type-purchase { background-color: rgba(155, 77, 202, 0.2); color: var(--msg-purchase); }
.type-analysis { background-color: rgba(40, 167, 69, 0.2); color: var(--msg-analysis); }
.type-maintenance { background-color: rgba(255, 193, 7, 0.2); color: var(--msg-maintenance); }
.type-moderation { background-color: rgba(220, 53, 69, 0.2); color: var(--msg-moderation); }

.message-date {
    font-size: 14px;
    color: var(--text-muted);
}

.message-body {
    margin-bottom: 20px;
}

.message-body p {
    margin: 0 0 15px 0;
    color: var(--text-dark);
    line-height: 1.6;
}

.additional-data {
    background-color: rgba(255,255,255,0.7);
    padding: 15px;
    border-radius: var(--border-radius);
    margin-top: 15px;
    display: none;
}

.message-card.expanded .additional-data {
    display: block;
}

.data-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
}

.data-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.data-item strong {
    font-size: 12px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-item span {
    color: var(--text-dark);
    font-weight: 500;
}

.message-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-expand {
    background-color: var(--employee-primary);
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.btn-expand:hover {
    background-color: #7b2cbf;
}

.btn-expand img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

.btn-action {
    border: none;
    padding: 8px 15px;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-approve {
    background-color: var(--employee-success);
    color: white;
}

.btn-approve:hover {
    background-color: #45a049;
}

.btn-reject {
    background-color: var(--employee-danger);
    color: white;
}

.btn-reject:hover {
    background-color: #da190b;
}

.btn-acknowledge {
    background-color: var(--employee-info);
    color: white;
}

.btn-acknowledge:hover {
    background-color: #0056b3;
}

.btn-action img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Modal específico para reseñas */
.review-info {
    background-color: var(--bg-light);
    padding: 15px;
    border-radius: var(--border-radius);
    margin-bottom: 20px;
}

.review-info h4 {
    margin: 0 0 10px 0;
    color: var(--text-dark);
}

.review-info p {
    margin: 5px 0;
    color: var(--text-muted);
}

.btn-danger {
    background-color: var(--employee-danger);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
}

.btn-danger:hover {
    background-color: #da190b;
}

/* Paginación */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 30px;
}

.page-link {
    padding: 10px 15px;
    background-color: var(--bg-light);
    color: var(--text-dark);
    text-decoration: none;
    border-radius: var(--border-radius);
    transition: all 0.3s ease;
}

.page-link:hover,
.page-link.active {
    background-color: var(--employee-primary);
    color: white;
    text-decoration: none;
}

/* Notificaciones */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: var(--border-radius);
    color: white;
    font-weight: 500;
    z-index: 9999;
    transform: translateX(100%);
    transition: transform 0.3s ease;
}

.notification.show {
    transform: translateX(0);
}

.notification-success {
    background-color: var(--employee-success);
}

.notification-error {
    background-color: var(--employee-danger);
}

/* Responsive */
@media (max-width: 768px) {
    .message-card {
        flex-direction: column;
    }
    
    .message-icon {
        width: 100%;
        height: 60px;
    }
    
    .message-meta {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .message-actions {
        justify-content: center;
    }
    
    .data-grid {
        grid-template-columns: 1fr;
    }
}
</style>