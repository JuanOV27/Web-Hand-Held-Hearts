<link rel="stylesheet" href="public/css/style-admin-sales.css">

<div class="order-history-viewer">
    <div class="viewer-header">
        <h1>Historial de la Orden #<?php echo str_pad($orderInfo['id'], 5, '0', STR_PAD_LEFT); ?></h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=salesManagement" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver" style="width:20px;height:20px;">
                Volver a Ventas
            </a>
            <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $orderInfo['id']; ?>" 
               class="btn-details">
                <img src="public/icons/ojo.png" alt="Detalles" style="width:20px;height:20px;">
                Ver Detalles
            </a>
            <button onclick="exportHistory()" class="btn-export">
                <img src="public/icons/carga-en-la-nube.png" alt="Exportar" style="width:20px;height:20px;">
                Exportar Historial
            </button>
        </div>
    </div>

    <!-- Resumen de la orden -->
    <div class="order-summary-banner">
        <div class="summary-info">
            <div class="summary-item">
                <label>Cliente:</label>
                <span><?php echo htmlspecialchars($orderInfo['customer_name']); ?></span>
            </div>
            <div class="summary-item">
                <label>Estado Actual:</label>
                <span class="status-badge <?php echo $orderInfo['status']; ?>">
                    <?php echo ucfirst($orderInfo['status']); ?>
                </span>
            </div>
            <div class="summary-item">
                <label>Monto Total:</label>
                <span class="amount">$<?php echo number_format($orderInfo['total_amount'], 0); ?></span>
            </div>
            <div class="summary-item">
                <label>Empleado:</label>
                <span>
                    <?php if ($orderInfo['employee_username']): ?>
                        <?php echo htmlspecialchars($orderInfo['employee_first_name'] . ' ' . $orderInfo['employee_last_name']); ?>
                        <small>(<?php echo htmlspecialchars($orderInfo['employee_username']); ?>)</small>
                    <?php else: ?>
                        <em>Sin asignar</em>
                    <?php endif; ?>
                </span>
            </div>
            <div class="summary-item">
                <label>Creada:</label>
                <span><?php echo date('d/m/Y H:i', strtotime($orderInfo['created_at'])); ?></span>
            </div>
        </div>
    </div>

    <!-- Historial de cambios de estado -->
    <div class="history-section">
        <h3>
            <img src="public/icons/expediente.png" alt="Historial" style="width:20px;height:20px;">
            Historial de Cambios
        </h3>
        
        <?php if (!empty($orderHistory)): ?>
        <div class="history-timeline">
            <?php foreach ($orderHistory as $entry): ?>
            <div class="timeline-entry">
                <div class="timeline-marker">
                    <div class="marker-icon <?php echo $entry['status']; ?>">
                        <?php
                        $statusIcons = [
                            'pending' => 'expediente.png',
                            'assigned' => 'empleado.png',
                            'paid' => 'tarjeta-de-credito.png',
                            'ready' => 'marca-de-verificacion.png',
                            'designing' => 'boton-editar.png',
                            'manufacturing' => 'llave-inglesa.png',
                            'finished' => 'marca-de-verificacion.png',
                            'shipped' => 'entrega-de-pedidos.png',
                            'delivered' => 'celebracion.png',
                            'payment_rejected' => 'cancelar.png'
                        ];
                        $icon = $statusIcons[$entry['status']] ?? 'expediente.png';
                        ?>
                        <img src="public/icons/<?php echo $icon; ?>" alt="<?php echo $entry['status']; ?>">
                    </div>
                    <div class="timeline-line"></div>
                </div>
                
                <div class="timeline-content">
                    <div class="entry-header">
                        <h4 class="entry-status">
                            <?php
                            $statusNames = [
                                'pending' => 'Orden Pendiente',
                                'assigned' => 'Empleado Asignado',
                                'paid' => 'Pago Verificado',
                                'ready' => 'Listo para Diseño',
                                'designing' => 'En Fase de Diseño',
                                'manufacturing' => 'En Producción',
                                'finished' => 'Orden Completada',
                                'shipped' => 'Orden Enviada',
                                'delivered' => 'Orden Entregada',
                                'payment_rejected' => 'Pago Rechazado'
                            ];
                            echo $statusNames[$entry['status']] ?? ucfirst($entry['status']);
                            ?>
                        </h4>
                        
                        <div class="entry-meta">
                            <span class="entry-date">
                                <?php echo date('d/m/Y H:i', strtotime($entry['created_at'])); ?>
                            </span>
                            
                            <span class="entry-user">
                                <?php if ($entry['username']): ?>
                                    por <?php echo htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']); ?>
                                    <small>(<?php echo htmlspecialchars($entry['user_type_display']); ?>)</small>
                                <?php else: ?>
                                    <em>Sistema</em>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($entry['notes']): ?>
                    <div class="entry-notes">
                        <p><?php echo nl2br(htmlspecialchars($entry['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php else: ?>
        <div class="empty-history">
            <img src="public/icons/expediente.png" alt="Sin historial">
            <p>No hay entradas en el historial para esta orden.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Archivos adjuntos -->
    <?php if (!empty($attachments)): ?>
    <div class="attachments-section">
        <h3>
            <img src="public/icons/imagen.png" alt="Archivos">
            Archivos Adjuntos
        </h3>
        
        <div class="attachments-grid">
            <?php foreach ($attachments as $attachment): ?>
            <div class="attachment-card">
                <div class="attachment-icon">
                    <?php
                    $extension = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
                    $iconMap = [
                        'jpg' => 'imagen.png', 'jpeg' => 'imagen.png', 'png' => 'imagen.png', 'gif' => 'imagen.png',
                        'pdf' => 'folleto.png',
                        'doc' => 'papel.png', 'docx' => 'papel.png',
                        'txt' => 'papel.png'
                    ];
                    $icon = $iconMap[$extension] ?? 'papel.png';
                    ?>
                    <img src="public/icons/<?php echo $icon; ?>" alt="<?php echo $extension; ?>">
                </div>
                
                <div class="attachment-info">
                    <h4><?php echo htmlspecialchars($attachment['file_name']); ?></h4>
                    <p class="attachment-type">
                        <?php
                        $typeNames = [
                            'design' => 'Diseño',
                            'reference' => 'Referencia',
                            'evidence' => 'Evidencia',
                            'documentation' => 'Documentación',
                            'other' => 'Otro'
                        ];
                        echo $typeNames[$attachment['attachment_type']] ?? 'Archivo';
                        ?>
                    </p>
                    
                    <?php if ($attachment['description']): ?>
                    <p class="attachment-description">
                        <?php echo htmlspecialchars($attachment['description']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="attachment-meta">
                        <span>Subido por: <?php echo htmlspecialchars($attachment['uploaded_by_first_name'] . ' ' . $attachment['uploaded_by_last_name']); ?></span>
                        <span><?php echo date('d/m/Y H:i', strtotime($attachment['created_at'])); ?></span>
                    </div>
                </div>
                
                <div class="attachment-actions">
                    <a href="<?php echo htmlspecialchars($attachment['file_path']); ?>" 
                       target="_blank" class="btn-view" title="Ver archivo">
                        <img src="public/icons/ojo.png" alt="Ver">
                    </a>
                    <a href="<?php echo htmlspecialchars($attachment['file_path']); ?>" 
                       download class="btn-download" title="Descargar">
                        <img src="public/icons/carga-en-la-nube.png" alt="Descargar">
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Chat de la orden -->
    <?php if (!empty($chatMessages)): ?>
    <div class="chat-section">
        <h3>
            <img src="public/icons/bot-conversacional.png" alt="Chat" style="width:20px;height:20px;">
            Chat de la Orden
        </h3>
        
        <div class="chat-container">
            <div class="chat-messages">
                <?php foreach ($chatMessages as $message): ?>
                <div class="chat-message <?php echo $message['sender_type']; ?>">
                    <div class="message-header">
                        <div class="sender-info">
                            <strong>
                                <?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?>
                            </strong>
                            <span class="sender-type">(<?php echo $message['sender_type_display']; ?>)</span>
                        </div>
                        <span class="message-time">
                            <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                        </span>
                    </div>
                    
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    </div>
                    
                    <?php if (!$message['is_read'] && $message['sender_type'] === 'customer'): ?>
                    <div class="message-status unread">
                        <span>No leído</span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Formulario para nuevo mensaje -->
            <div class="chat-input">
                <form id="chatForm" method="POST" action="index.php?controller=admin&action=sendOrderMessage">
                    <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                    
                    <div class="input-group">
                        <textarea name="message" placeholder="Escribir mensaje al cliente..." 
                                  rows="2" required></textarea>
                        <button type="submit" class="btn-send">
                            <img src="public/icons/enviar.png" alt="Enviar">
                            Enviar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="no-chat">
        <div class="no-chat-card">
            <img src="public/icons/bot-conversacional.png" alt="Sin chat">
            <h4>No hay mensajes de chat</h4>
            <p>No se han intercambiado mensajes para esta orden.</p>
            
            <!-- Formulario para iniciar chat -->
            <div class="start-chat">
                <form method="POST" action="index.php?controller=admin&action=sendOrderMessage">
                    <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                    <textarea name="message" placeholder="Enviar primer mensaje al cliente..." 
                              rows="3" required></textarea>
                    <button type="submit" class="btn-start-chat">
                        <img src="public/icons/enviar.png" alt="Enviar">
                        Iniciar Comunicación
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Acciones adicionales -->
    <div class="additional-actions">
        <h3>Acciones Adicionales</h3>
        
        <div class="action-buttons">
            <button onclick="addNote()" class="btn-action">
                <img src="public/icons/papel.png" alt="Nota">
                Agregar Nota
            </button>
            
            <button onclick="uploadFile()" class="btn-action">
                <img src="public/icons/imagen.png" alt="Archivo">
                Subir Archivo
            </button>
            
            <button onclick="changeStatus()" class="btn-action">
                <img src="public/icons/marca-de-verificacion.png" alt="Estado">
                Cambiar Estado
            </button>
            
            <button onclick="reassignOrder()" class="btn-action">
                <img src="public/icons/empleado.png" alt="Reasignar">
                Reasignar Empleado
            </button>
            
            <button onclick="generateReport()" class="btn-action">
                <img src="public/icons/informe.png" alt="Reporte">
                Generar Reporte
            </button>
        </div>
    </div>
</div>

<!-- Modal para agregar nota -->
<div id="noteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Agregar Nota al Historial</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form id="noteForm" method="POST" action="index.php?controller=admin&action=addOrderNote">
                <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                
                <div class="form-group">
                    <label for="note_type">Tipo de nota:</label>
                    <select id="note_type" name="note_type" required>
                        <option value="general">Nota general</option>
                        <option value="customer_contact">Contacto con cliente</option>
                        <option value="production_update">Actualización de producción</option>
                        <option value="quality_check">Control de calidad</option>
                        <option value="shipping_info">Información de envío</option>
                        <option value="issue">Problema reportado</option>
                        <option value="resolution">Resolución</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="note_content">Contenido de la nota:</label>
                    <textarea id="note_content" name="note_content" rows="4" 
                              placeholder="Describe el evento, actualización o nota importante..." required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeNoteModal()">Cancelar</button>
                    <button type="submit" class="btn-save">Guardar Nota</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para subir archivo -->
<div id="fileModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Subir Archivo</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form id="fileForm" method="POST" action="index.php?controller=admin&action=uploadOrderFile" enctype="multipart/form-data">
                <input type="hidden" name="order_id" value="<?php echo $orderInfo['id']; ?>">
                
                <div class="form-group">
                    <label for="file_type">Tipo de archivo:</label>
                    <select id="file_type" name="file_type" required>
                        <option value="design">Diseño</option>
                        <option value="reference">Referencia</option>
                        <option value="evidence">Evidencia</option>
                        <option value="documentation">Documentación</option>
                        <option value="other">Otro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="file_upload">Seleccionar archivo:</label>
                    <input type="file" id="file_upload" name="file_upload" required>
                    <small>Máximo 10MB. Formatos: JPG, PNG, PDF, DOC, DOCX, TXT</small>
                </div>
                
                <div class="form-group">
                    <label for="file_description">Descripción:</label>
                    <textarea id="file_description" name="file_description" rows="3" 
                              placeholder="Describe el contenido o propósito del archivo..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeFileModal()">Cancelar</button>
                    <button type="submit" class="btn-upload">Subir Archivo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function exportHistory() {
    window.open('index.php?controller=admin&action=exportOrderHistory&order_id=<?php echo $orderInfo['id']; ?>', '_blank');
}

function addNote() {
    document.getElementById('noteModal').style.display = 'block';
}

function closeNoteModal() {
    document.getElementById('noteModal').style.display = 'none';
}

function uploadFile() {
    document.getElementById('fileModal').style.display = 'block';
}

function closeFileModal() {
    document.getElementById('fileModal').style.display = 'none';
}

function changeStatus() {
    const statuses = {
        'pending': 'Pendiente',
        'assigned': 'Asignado (Sin Pago)',
        'paid': 'Pago Verificado (Sin Empleado)',
        'ready': 'Listo para Diseño',
        'designing': 'En Diseño',
        'manufacturing': 'En Producción', 
        'finished': 'Terminado',
        'shipped': 'Enviado',
        'delivered': 'Entregado'
    };
    
    const currentStatus = '<?php echo $orderInfo['status']; ?>';
    const statusOptions = Object.entries(statuses)
        .map(([key, value]) => `${key}: ${value}`)
        .join('\n');
    
    const input = prompt(`Estado actual: ${statuses[currentStatus] || currentStatus}\n\nIngrese el nuevo estado:\n\n${statusOptions}\n\nEscriba el código del estado:`);
    
    if (input && statuses[input]) {
        updateOrderStatus(input);
    } else if (input) {
        alert('Estado no válido. Use uno de los códigos mostrados.');
    }
}


function updateOrderStatus(status) {
    const notes = prompt('Notas sobre el cambio de estado (opcional):');
    
    fetch('index.php?controller=admin&action=updateOrderStatus', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `order_id=<?php echo $orderInfo['id']; ?>&status=${status}&notes=${encodeURIComponent(notes || '')}`
    }).then(response => response.json())
      .then(data => {
          alert(data.message);
          if (data.success) location.reload();
      });
}

function reassignOrder() {
    const employeeId = prompt('ID del nuevo empleado:');
    if (employeeId) {
        fetch('index.php?controller=admin&action=reassignOrder', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `order_id=<?php echo $orderInfo['id']; ?>&employee_id=${employeeId}`
        }).then(response => response.json())
          .then(data => {
              alert(data.message);
              if (data.success) location.reload();
          });
    }
}

function generateReport() {
    window.open('index.php?controller=admin&action=generateOrderReport&order_id=<?php echo $orderInfo['id']; ?>', '_blank');
}

// Cerrar modales al hacer clic fuera
window.onclick = function(event) {
    const noteModal = document.getElementById('noteModal');
    const fileModal = document.getElementById('fileModal');
    
    if (event.target === noteModal) {
        closeNoteModal();
    }
    if (event.target === fileModal) {
        closeFileModal();
    }
}

// Cerrar modales con la X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.onclick = function() {
        this.closest('.modal').style.display = 'none';
    }
});

// Auto-scroll del chat al final
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});
</script>