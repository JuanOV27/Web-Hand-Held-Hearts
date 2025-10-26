<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<link rel="stylesheet" href="public/css/style-catalog.css">

<div class="user-order-detail">
    <!-- Header del pedido -->
    <div class="order-header">
        <div class="header-left">
            <h1>
                <img src="public/icons/ojo.png" alt="Ver pedido" class="page-icon">
                Pedido #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
            </h1>
            <div class="order-meta">
                <span class="order-date">
                    <img src="public/icons/papel.png" alt="Fecha">
                    <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                </span>
                <span class="status-badge <?php echo $order['status']; ?>">
                    <?php 
                    $statusLabels = [
                        'pending' => 'Pendiente',
                        'assigned' => 'Asignado',
                        'payment_verified' => 'Pago Verificado',
                        'design' => 'Diseño',
                        'creation' => 'Creación',
                        'finishing' => 'Terminación',
                        'shipping' => 'Envío',
                        'completed' => 'Completado'
                    ];
                    echo $statusLabels[$order['status']] ?? $order['status'];
                    ?>
                </span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="index.php?controller=user&action=orders" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver a Mis Pedidos
            </a>
        </div>
    </div>

    <!-- Layout principal -->
    <div class="order-layout">
        <!-- Panel izquierdo: Información del pedido -->
        <div class="order-info-panel">
            <!-- Barra de progreso -->
            <div class="progress-section">
                <h3>Progreso del Pedido</h3>
                <div class="progress-steps">
                    <?php 
                    $steps = [
                        'pending' => ['icon' => 'papel.png', 'label' => 'Pendiente'],
                        'assigned' => ['icon' => 'empleado.png', 'label' => 'Asignado'],
                        'payment_verified' => ['icon' => 'marca-de-verificacion.png', 'label' => 'Pago Verificado'],
                        'design' => ['icon' => 'boton-editar.png', 'label' => 'Diseño'],
                        'creation' => ['icon' => 'llave-inglesa.png', 'label' => 'Creación'],
                        'finishing' => ['icon' => 'celebracion.png', 'label' => 'Terminación'],
                        'shipping' => ['icon' => 'entrega-de-pedidos.png', 'label' => 'Envío'],
                        'completed' => ['icon' => 'me-gusta.png', 'label' => 'Completado']
                    ];
                    
                    $stepKeys = array_keys($steps);
                    $currentStepIndex = array_search($order['status'], $stepKeys);
                    ?>
                    
                    <?php foreach ($steps as $stepKey => $step): ?>
                        <?php 
                        $stepIndex = array_search($stepKey, $stepKeys);
                        $isCompleted = $stepIndex <= $currentStepIndex;
                        $isCurrent = $stepIndex === $currentStepIndex;
                        ?>
                        <div class="progress-step <?php echo $isCompleted ? 'completed' : ''; ?> <?php echo $isCurrent ? 'current' : ''; ?>">
                            <div class="step-icon">
                                <img src="public/icons/<?php echo $step['icon']; ?>" alt="<?php echo $step['label']; ?>">
                            </div>
                            <div class="step-label"><?php echo $step['label']; ?></div>
                            <?php if ($stepIndex < count($steps) - 1): ?>
                                <div class="step-connector <?php echo $stepIndex < $currentStepIndex ? 'completed' : ''; ?>"></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Información del pedido -->
            <div class="order-details">
                <h3>Detalles del Pedido</h3>
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="label">Total:</span>
                        <span class="value amount">$<?php echo number_format($order['total_amount'], 0); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <span class="label">Subtotal:</span>
                        <span class="value">$<?php echo number_format($order['subtotal'], 0); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <span class="label">Envío:</span>
                        <span class="value">$<?php echo number_format($order['shipping_cost'], 0); ?></span>
                    </div>
                    
                    <?php if ($order['discount_amount'] > 0): ?>
                        <div class="detail-item">
                            <span class="label">Descuento:</span>
                            <span class="value discount">-$<?php echo number_format($order['discount_amount'], 0); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($order['employee_name']): ?>
                        <div class="detail-item full-width">
                            <span class="label">Empleado asignado:</span>
                            <span class="value employee-name">
                                <img src="public/icons/empleado.png" alt="Empleado" class="inline-icon">
                                <?php echo htmlspecialchars($order['employee_name']); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dirección de envío -->
            <div class="shipping-info">
                <h3>Dirección de Envío</h3>
                <div class="address-card">
                    <div class="address-header">
                        <img src="public/icons/entrega-de-pedidos.png" alt="Dirección">
                        <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="address-details">
                        <p><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                        <p><?php echo htmlspecialchars($order['municipality'] . ', ' . $order['department']); ?></p>
                        <?php if ($order['postal_code']): ?>
                            <p>CP: <?php echo htmlspecialchars($order['postal_code']); ?></p>
                        <?php endif; ?>
                        <?php if ($order['customer_phone']): ?>
                            <p>
                                <img src="public/icons/telefono.png" alt="Teléfono" class="inline-icon">
                                <?php echo htmlspecialchars($order['customer_phone']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Productos del pedido -->
            <div class="order-items">
                <h3>Productos (<?php echo count($orderItems); ?>)</h3>
                <div class="items-list">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="item-card">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($item['product_name'] ?? 'Producto'); ?></h4>
                                <div class="item-details">
                                    <span>Cantidad: <?php echo $item['quantity']; ?></span>
                                    <span>Precio: $<?php echo number_format($item['price'], 0); ?></span>
                                    <?php if (isset($item['original_price']) && $item['original_price'] > $item['price']): ?>
                                        <span class="original-price">$<?php echo number_format($item['original_price'], 0); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- NUEVA SECCIÓN: Botón para dejar review -->
                                <?php if ($order['status'] === 'delivered' && isset($item['product_id'])): ?>
    <div class="review-actions">
        <?php
        // Verificar si ya existe un review para este producto del usuario
        $existingReview = null;
        if (isset($productReviews[$item['product_id']])) {
            $existingReview = $productReviews[$item['product_id']];
        }
        ?>
        
        <?php if (!$existingReview): ?>
            <!-- CAMBIADO: Ahora usa UserController -->
            <a href="index.php?controller=user&action=createReview&product_id=<?php echo $item['product_id']; ?>&order_id=<?php echo $order['id']; ?>" 
               class="btn-review">
                <img src="public/icons/buenos-comentarios.png" alt="Review">
                💭 Dejar Reseña
            </a>
        <?php else: ?>
            <div class="review-status">
                <?php if ($existingReview['approved'] == 0): ?>
                    <span class="review-pending">
                        <img src="public/icons/alerta.png" alt="Pendiente">
                        ⏳ Reseña pendiente de moderación
                    </span>
                <?php elseif ($existingReview['approved'] == 1): ?>
                    <span class="review-approved">
                        <img src="public/icons/me-gusta.png" alt="Aprobada">
                        ✅ Reseña publicada
                    </span>
                    <a href="index.php?controller=product&action=viewProduct&id=<?php echo $item['product_id']; ?>#reviews" 
                       class="btn-view-review">Ver mi reseña</a>
                <?php else: ?>
                    <span class="review-rejected">
                        <img src="public/icons/cancelar.png" alt="Rechazada">
                        ❌ Reseña rechazada
                    </span>
                    <!-- CAMBIADO: Ahora usa UserController -->
                    <a href="index.php?controller=user&action=createReview&product_id=<?php echo $item['product_id']; ?>&order_id=<?php echo $order['id']; ?>" 
                       class="btn-review-retry">Intentar de nuevo</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
                            </div>
                            <div class="item-total">
                                $<?php echo number_format($item['quantity'] * $item['price'], 0); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Panel derecho: Chat con empleado -->
        <div class="chat-panel">
            <div class="chat-header">
                <h3>
                    <img src="public/icons/bot-conversacional.png" alt="Chat">
                    Chat con el Empleado
                </h3>
                <?php if ($order['employee_name']): ?>
                    <div class="employee-info">
                        <img src="public/icons/empleado.png" alt="Empleado" class="employee-icon">
                        <span><?php echo htmlspecialchars($order['employee_name']); ?></span>
                        <div class="status-indicator online"></div>
                    </div>
                <?php else: ?>
                    <div class="no-employee">
                        <span>En espera de asignación</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <?php if (!empty($chatMessages)): ?>
                    <?php foreach ($chatMessages as $message): ?>
                        <div class="message-bubble <?php echo $message['sender_type']; ?>">
                            <div class="message-content">
                                <p><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            </div>
                            <div class="message-meta">
                                <span class="sender"><?php echo htmlspecialchars($message['username']); ?></span>
                                <span class="time"><?php echo date('H:i', strtotime($message['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-messages">
                        <img src="public/icons/mensaje.png" alt="Sin mensajes">
                        <h4>No hay mensajes aún</h4>
                        <p>Una vez que tu pedido sea asignado a un empleado, podrás chatear aquí para hacer seguimiento</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($order['employee_name']): ?>
                <div class="chat-input-section">
                    <form id="chatForm" class="chat-form">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        
                        <div class="input-group">
                            <textarea name="message" id="chatInput" rows="2" 
                                     placeholder="Escribe tu mensaje..." required></textarea>
                            <button type="submit" class="btn-send" id="sendButton">
                                <img src="public/icons/enviar.png" alt="Enviar">
                            </button>
                        </div>
                    </form>
                    
                    <!-- Mensajes rápidos -->
                    <div class="quick-messages">
                        <button class="quick-msg-btn" onclick="insertQuickMessage('¿Cómo va el progreso de mi pedido?')">
                            ¿Cómo va mi pedido?
                        </button>
                        <button class="quick-msg-btn" onclick="insertQuickMessage('¿Cuándo estará listo?')">
                            ¿Cuándo estará listo?
                        </button>
                        <button class="quick-msg-btn" onclick="insertQuickMessage('¿Puedo hacer algún cambio?')">
                            ¿Puedo hacer cambios?
                        </button>
                        <button class="quick-msg-btn" onclick="insertQuickMessage('Gracias por el update')">
                            Gracias por el update
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="chat-disabled">
                    <img src="public/icons/empleado.png" alt="Empleado">
                    <p>El chat estará disponible una vez que tu pedido sea asignado a un empleado</p>
                </div>
            <?php endif; ?>
        </div>

         <!-- Panel de confirmación de entrega (NUEVO) -->
    <?php if ($order['status'] === 'shipped' && !$order['customer_confirmed_at']): ?>
        <div class="delivery-confirmation-panel">
            <div class="confirmation-header">
                <h3>
                    <img src="public/icons/entrega-de-pedidos.png" alt="Entrega">
                    📦 ¡Tu pedido ha sido enviado!
                </h3>
                <p>Cuando recibas tu pedido, confirma la entrega para completar el proceso</p>
            </div>
            
            <div class="confirmation-options">
                <!-- Confirmación simple -->
                <div class="confirm-option simple-confirm">
                    <h4>✅ Confirmación Rápida</h4>
                    <p>Confirma que recibiste tu pedido</p>
                    <form method="POST" action="index.php?controller=user&action=confirmReceipt" class="inline-form">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <input type="hidden" name="confirm_method" value="button">
                        <textarea name="customer_notes" placeholder="Comentarios opcionales..." rows="2"></textarea>
                        <button type="submit" class="btn-confirm-simple" onclick="return confirm('¿Confirmas que recibiste tu pedido?')">
                            <img src="public/icons/me-gusta.png" alt="Confirmar">
                            ✅ Confirmar Recepción
                        </button>
                    </form>
                </div>
                
                <!-- Confirmación con foto -->
                <div class="confirm-option photo-confirm">
                    <h4>📸 Confirmación con Foto</h4>
                    <p>Sube una foto de tu pedido recibido (opcional)</p>
                    <form method="POST" action="index.php?controller=user&action=confirmReceipt" 
                          enctype="multipart/form-data" class="photo-form">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <input type="hidden" name="confirm_method" value="photo">
                        
                        <div class="file-upload-area" onclick="document.getElementById('deliveryPhoto').click()">
                            <img src="public/icons/imagen.png" alt="Subir foto" class="upload-icon">
                            <p>Haz clic para subir una foto</p>
                            <span class="file-info">JPG, PNG, GIF - Máx. 5MB</span>
                        </div>
                        <input type="file" id="deliveryPhoto" name="delivery_proof" 
                               accept="image/*" style="display: none;" onchange="previewPhoto(this)">
                        
                        <div id="photoPreview" class="photo-preview" style="display: none;">
                            <img id="previewImage" src="" alt="Preview">
                            <button type="button" onclick="removePhoto()" class="remove-photo">❌</button>
                        </div>
                        
                        <textarea name="customer_notes" placeholder="Comentarios sobre la entrega..." rows="2"></textarea>
                        <button type="submit" class="btn-confirm-photo">
                            <img src="public/icons/celebracion.png" alt="Confirmar">
                            🎉 Confirmar con Foto
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Estado de confirmación (si ya está confirmado) -->
    <?php if ($order['customer_confirmed_at'] || $order['employee_confirmed_at']): ?>
        <div class="delivery-status-panel">
            <h3>
                <img src="public/icons/me-gusta.png" alt="Confirmado" style="width:18px;height:18px;">
                📋 Estado de Confirmación de Entrega
            </h3>
            
            <div class="confirmation-panel-organized">
                <div class="confirmation-row">
                    <?php if ($order['customer_confirmed_at']): ?>
                        <div class="confirmation-item customer-confirmed">
                            <div class="confirmation-icon">
                                <img src="public/icons/usuario.png" alt="Cliente" style="width:22px;height:22px;">
                            </div>
                            <div class="confirmation-details">
                                <h4 style="margin-bottom:6px;">✅ Confirmado por Cliente</h4>
                                <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($order['customer_confirmed_at'])); ?></p>
                                <?php if ($order['customer_delivery_notes']): ?>
                                    <p><strong>Comentarios:</strong> <?php echo htmlspecialchars($order['customer_delivery_notes']); ?></p>
                                <?php endif; ?>
                                <?php if ($order['delivery_proof_image']): ?>
                                    <p>
                                        <strong>Foto adjunta:</strong> 
                                        <a href="<?php echo $order['delivery_proof_image']; ?>" target="_blank" class="photo-link">
                                            <img src="public/icons/imagen.png" alt="Foto" style="width:18px;height:18px;vertical-align:middle;"> Ver foto de entrega
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($order['employee_confirmed_at']): ?>
                        <div class="confirmation-item employee-confirmed">
                            <div class="confirmation-icon">
                                <img src="public/icons/empleado.png" alt="Empleado" style="width:22px;height:22px;">
                            </div>
                            <div class="confirmation-details">
                                <h4 style="margin-bottom:6px;">✅ Confirmado por Empleado</h4>
                                <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($order['employee_confirmed_at'])); ?></p>
                                <p><strong>Empleado:</strong> <?php echo htmlspecialchars($order['employee_name']); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <style>
            .confirmation-panel-organized {
                background: #f9f9f9;
                border-radius: 12px;
                padding: 22px 18px;
                box-shadow: 0 2px 10px rgba(155,77,202,0.06);
                margin-bottom: 18px;
            }
            .confirmation-row {
                display: flex;
                gap: 30px;
                flex-wrap: wrap;
                justify-content: flex-start;
            }
            .confirmation-item {
                background: #fff;
                border-radius: 10px;
                box-shadow: 0 1px 6px rgba(0,0,0,0.07);
                padding: 16px 14px;
                display: flex;
                align-items: flex-start;
                min-width: 260px;
                flex: 1 1 260px;
                margin-bottom: 10px;
            }
            .confirmation-icon {
                margin-right: 14px;
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 22px;
            }
            .confirmation-details h4 {
                font-size: 1rem;
                color: #9b4dca;
                margin: 0 0 6px 0;
            }
            .confirmation-details p {
                margin: 4px 0;
                font-size: 0.97rem;
                color: #333;
            }
            .photo-link {
                color: #c8aa39;
                text-decoration: underline;
                font-size: 0.95rem;
                margin-left: 2px;
            }
            .photo-link img {
                vertical-align: middle;
                margin-right: 4px;
            }
            @media (max-width: 700px) {
                .confirmation-row {
                    flex-direction: column;
                    gap: 14px;
                }
                .confirmation-item {
                    min-width: 0;
                    width: 100%;
                }
            }
            </style>
            </div>
            
            <?php if ($order['delivery_confirmation_type'] === 'both'): ?>
                <div class="both-confirmed">
                    <p>🎉 <strong>¡Entrega completamente confirmada!</strong> Tanto el cliente como el empleado han confirmado la entrega.</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    </div>

    <!-- Historial del pedido -->
    <div class="order-history">
        <h3>
            <img src="public/icons/expediente.png" alt="Historial">
            Historial del Pedido
        </h3>
        
        <?php if (!empty($orderHistory)): ?>
            <div class="history-timeline">
                <?php foreach (array_reverse($orderHistory) as $history): ?>
                    <div class="timeline-item">
                        <div class="timeline-marker <?php echo $history['status']; ?>">
                            <img src="public/icons/<?php echo $steps[$history['status']]['icon'] ?? 'papel.png'; ?>" alt="Estado">
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-header">
                                <span class="status-label">
                                    <?php echo $statusLabels[$history['status']] ?? $history['status']; ?>
                                </span>
                                <span class="timeline-date">
                                    <?php echo date('d/m/Y H:i', strtotime($history['created_at'])); ?>
                                </span>
                            </div>
                            <?php if (!empty($history['notes'])): ?>
                                <p class="timeline-notes"><?php echo nl2br(htmlspecialchars($history['notes'])); ?></p>
                            <?php endif; ?>
                            <span class="timeline-user">
                                por <?php echo htmlspecialchars($history['username']); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-history">
                <img src="public/icons/expediente.png" alt="Sin historial">
                <p>No hay historial disponible aún</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Estilos para la vista detallada del pedido del usuario */
.user-order-detail {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.order-header {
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

.header-left h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 10px 0;
    font-size: 2.2rem;
}

.page-icon {
    width: 35px;
    height: 35px;
    filter: brightness(0) invert(1);
}

.order-meta {
    display: flex;
    align-items: center;
    gap: 20px;
}

.order-date {
    display: flex;
    align-items: center;
    gap: 8px;
    opacity: 0.9;
}

.order-date img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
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
}

.btn-back img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Layout principal */
.order-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

/* Panel de información */
.order-info-panel {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.progress-section, .order-details, .shipping-info, .order-items {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.progress-section h3, .order-details h3, .shipping-info h3, .order-items h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.4rem;
}

/* Barra de progreso */
.progress-steps {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    padding: 10px 0;
}

.progress-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 80px;
    position: relative;
}

.step-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background-color: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    transition: all 0.3s ease;
}

.progress-step.completed .step-icon {
    background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
}

.progress-step.current .step-icon {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    box-shadow: 0 0 20px rgba(155, 77, 202, 0.5);
}

.step-icon img {
    width: 24px;
    height: 24px;
}

.progress-step.completed .step-icon img,
.progress-step.current .step-icon img {
    filter: brightness(0) invert(1);
}

.step-label {
    font-size: 0.85rem;
    text-align: center;
    color: #666;
    font-weight: 500;
}

.progress-step.completed .step-label,
.progress-step.current .step-label {
    color: #333;
    font-weight: 600;
}

.step-connector {
    position: absolute;
    top: 25px;
    left: 60px;
    width: 30px;
    height: 3px;
    background-color: #e0e0e0;
}

.step-connector.completed {
    background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);
}

/* Detalles del pedido */
.details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.detail-item.full-width {
    grid-column: 1 / -1;
}

.detail-item .label {
    color: #666;
    font-weight: 500;
}

.detail-item .value {
    color: #333;
    font-weight: 600;
}

.amount {
    color: #9b4dca;
    font-size: 1.3rem;
}

.discount {
    color: #4caf50;
}

.employee-name {
    display: flex;
    align-items: center;
    gap: 8px;
}

.inline-icon {
    width: 16px;
    height: 16px;
}

/* Información de envío */
.address-card {
    background-color: #f9f9f9;
    border-radius: 10px;
    padding: 20px;
}

.address-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    font-weight: 600;
    color: #333;
}

.address-header img {
    width: 20px;
    height: 20px;
}

.address-details p {
    margin: 5px 0;
    color: #666;
    line-height: 1.4;
}

/* Items del pedido */
.items-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.item-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background-color: #f9f9f9;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.item-card:hover {
    background-color: #f0f0f0;
    transform: translateX(5px);
}

.item-info h4 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 1.1rem;
}

.item-details {
    display: flex;
    gap: 15px;
    font-size: 0.9rem;
    color: #666;
}

.original-price {
    text-decoration: line-through;
    color: #999;
}

.confirmation-header h3 img, .btn-confirm-simple img, .upload-icon, .btn-confirm-photo img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.delivery-confirmation-panel {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    padding: 30px;
    margin-top: 30px;
    margin-bottom: 30px;
}

.confirmation-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border-radius: 10px;
    padding: 18px 22px;
}

.confirmation-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 1.2rem;
    color: white;
}

.confirmation-header img {
    width: 28px;
    height: 28px;
    filter: brightness(0) invert(1);
}

.confirmation-header p {
    margin: 0 0 0 10px;
    font-size: 1rem;
    color: #fffbe7;
    opacity: 0.95;
}

.confirmation-options {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.confirm-option {
    flex: 1 1 300px;
    background: #f9f9f9;
    border-radius: 12px;
    padding: 22px 18px 18px 18px;
    box-shadow: 0 2px 10px rgba(155,77,202,0.06);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    margin-bottom: 10px;
}

.confirm-option h4 {
    margin: 0 0 10px 0;
    color: #9b4dca;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.confirm-option p {
    margin: 0 0 12px 0;
    color: #666;
    font-size: 0.98rem;
}

.inline-form,
.photo-form {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn-confirm-simple,
.btn-confirm-photo {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px 20px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background 0.3s, transform 0.2s;
    margin-top: 6px;
}

.btn-confirm-simple:hover,
.btn-confirm-photo:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px) scale(1.03);
}

.file-upload-area {
    background: #f0f0f0;
    border: 2px dashed #c8aa39;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
    cursor: pointer;
    margin-bottom: 8px;
    transition: border-color 0.3s;
}

.file-upload-area:hover {
    border-color: #9b4dca;
    background: #f7f3ff;
}

.upload-icon {
    width: 32px;
    height: 32px;
    margin-bottom: 6px;
    filter: brightness(0.7) invert(0.5);
}

.file-info {
    display: block;
    font-size: 0.85rem;
    color: #888;
    margin-top: 4px;
}

.photo-preview {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}

.photo-preview img {
    max-width: 80px;
    max-height: 80px;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.07);
}

.remove-photo {
    background: #ff8b94;
    color: white;
    border: none;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    font-size: 1.1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 5px;
    transition: background 0.2s;
}

.remove-photo:hover {
    background: #e57373;
}

.confirm-option textarea {
    width: 100%;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    padding: 10px;
    font-family: inherit;
    font-size: 0.98rem;
    resize: vertical;
    min-height: 38px;
    transition: border-color 0.3s;
}

.confirm-option textarea:focus {
    border-color: #9b4dca;
    outline: none;
}

/* Responsive for confirmation panel */
@media (max-width: 900px) {
    .confirmation-options {
        flex-direction: column;
        gap: 18px;
    }
    .confirm-option {
        width: 100%;
    }
}




.item-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #9b4dca;
}

/* Panel de chat */
.chat-panel {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    height: fit-content;
    max-height: 600px;
    position: sticky;
    top: 20px;
}

.chat-header {
    padding: 20px;
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border-radius: 15px 15px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 1.2rem;
}

.chat-header img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.employee-info {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.employee-icon {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #4caf50;
}

.no-employee {
    font-size: 0.9rem;
    opacity: 0.8;
}

.chat-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    min-height: 200px;
    max-height: 350px;
}

.message-bubble {
    margin-bottom: 15px;
    max-width: 80%;
}

.message-bubble.customer {
    align-self: flex-end;
    margin-left: auto;
}

.message-bubble.employee {
    align-self: flex-start;
}

.message-content {
    padding: 12px 15px;
    border-radius: 15px;
    word-wrap: break-word;
}

.message-bubble.customer .message-content {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border-bottom-right-radius: 5px;
}

.message-bubble.employee .message-content {
    background-color: #f0f0f0;
    color: #333;
    border-bottom-left-radius: 5px;
}

.message-content p {
    margin: 0;
    line-height: 1.4;
}

.message-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.75rem;
    margin-top: 5px;
    opacity: 0.7;
}

.message-bubble.customer .message-meta {
    color: #9b4dca;
}

.message-bubble.employee .message-meta {
    color: #666;
}

.no-messages {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 200px;
    text-align: center;
    color: #666;
}

.no-messages img {
    width: 50px;
    height: 50px;
    opacity: 0.5;
    margin-bottom: 15px;
}

.no-messages h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.no-messages p {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.4;
}

.chat-input-section {
    padding: 20px;
    border-top: 1px solid #f0f0f0;
}

.input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.input-group textarea {
    flex: 1;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    resize: none;
    font-family: inherit;
    transition: border-color 0.3s ease;
}

.input-group textarea:focus {
    border-color: #9b4dca;
    outline: none;
}

.btn-send {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    min-width: 50px;
}

.btn-send:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.4);
}

.btn-send:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-send img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.quick-messages {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.quick-msg-btn {
    background-color: #f0f0f0;
    border: none;
    border-radius: 15px;
    padding: 6px 12px;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #666;
}

.quick-msg-btn:hover {
    background-color: #9b4dca;
    color: white;
}

.chat-disabled {
    padding: 40px 20px;
    text-align: center;
    color: #666;
}

.chat-disabled img {
    width: 40px;
    height: 40px;
    opacity: 0.5;
    margin-bottom: 15px;
}

/* Historial del pedido */
.order-history {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.order-history h3 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 25px 0;
    color: #333;
    font-size: 1.4rem;
}

.order-history h3 img {
    width: 24px;
    height: 24px;
}

.history-timeline {
    position: relative;
}

.history-timeline::before {
    content: '';
    position: absolute;
    left: 25px;
    top: 0;
    bottom: 0;
    width: 2px;
    background-color: #e0e0e0;
}

.timeline-item {
    position: relative;
    padding-left: 70px;
    margin-bottom: 30px;
}

.timeline-marker {
    position: absolute;
    left: 10px;
    top: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: white;
    border: 3px solid #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.timeline-marker.pending { border-color: #ffd93d; background-color: #fffbf0; }
.timeline-marker.assigned { border-color: #a8e6cf; background-color: #f0fdf4; }
.timeline-marker.payment_verified { border-color: #88d8b0; background-color: #f0fdf4; }
.timeline-marker.design { border-color: #ffaaa5; background-color: #fef2f2; }
.timeline-marker.creation { border-color: #ff8b94; background-color: #fef2f2; }
.timeline-marker.finishing { border-color: #b4a7d6; background-color: #faf5ff; }
.timeline-marker.shipping { border-color: #87ceeb; background-color: #f0f9ff; }
.timeline-marker.completed { border-color: #90ee90; background-color: #f0fdf4; }

.timeline-marker img {
    width: 20px;
    height: 20px;
}

.timeline-content {
    background-color: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
}

.timeline-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.status-label {
    font-weight: 600;
    color: #333;
    font-size: 1.1rem;
}

.timeline-date {
    font-size: 0.9rem;
    color: #666;
}

.timeline-notes {
    margin: 10px 0;
    color: #333;
    line-height: 1.5;
}

.timeline-user {
    font-size: 0.85rem;
    color: #666;
    font-style: italic;
}

.empty-history {
    text-align: center;
    padding: 40px;
    color: #666;
}

.empty-history img {
    width: 50px;
    height: 50px;
    opacity: 0.5;
    margin-bottom: 15px;
}

/* Responsive */
@media (max-width: 1200px) {
    .order-layout {
        grid-template-columns: 1fr;
    }
    
    .chat-panel {
        position: static;
        max-height: 500px;
    }
}

@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .header-left h1 {
        font-size: 1.8rem;
    }
    
    .order-meta {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .progress-steps {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .timeline-item {
        padding-left: 50px;
    }
    
    .timeline-marker {
        width: 30px;
        height: 30px;
        left: 5px;
    }
    
    .timeline-marker img {
        width: 16px;
        height: 16px;
    }
    
    .quick-messages {
        justify-content: center;
    }
}

/* NUEVOS ESTILOS PARA REVIEWS */
.review-actions {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #e0e0e0;
}

.btn-review {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    text-decoration: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-review:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px);
    color: white;
}

.btn-review img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

.review-status {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.review-pending,
.review-approved,
.review-rejected {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
}

.review-pending {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.review-approved {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.review-rejected {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.review-pending img,
.review-approved img,
.review-rejected img {
    width: 16px;
    height: 16px;
}

.btn-view-review {
    color: #9b4dca;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 500;
    padding: 4px 8px;
    border: 1px solid #9b4dca;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.btn-view-review:hover {
    background-color: #9b4dca;
    color: white;
}

.btn-review-retry {
    background: linear-gradient(135deg, #ff8b94 0%, #ff6b7a 100%);
    color: white;
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-review-retry:hover {
    background: linear-gradient(135deg, #e57373 0%, #ef5350 100%);
    color: white;
}

/* Responsive para reviews */
@media (max-width: 768px) {
    .review-actions {
        text-align: center;
    }
    
    .btn-review {
        width: 100%;
        justify-content: center;
    }
    
    .review-status {
        align-items: center;
        text-align: center;
    }
}

/* Resto de estilos existentes... */
.user-order-detail {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.order-header {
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

.header-left h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 10px 0;
    font-size: 2.2rem;
}

.page-icon {
    width: 35px;
    height: 35px;
    filter: brightness(0) invert(1);
}

.order-meta {
    display: flex;
    align-items: center;
    gap: 20px;
}

.order-date {
    display: flex;
    align-items: center;
    gap: 8px;
    opacity: 0.9;
}

.order-date img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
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
}

.btn-back img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Layout principal */
.order-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

/* Panel de información */
.order-info-panel {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.progress-section, .order-details, .shipping-info, .order-items {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.progress-section h3, .order-details h3, .shipping-info h3, .order-items h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.4rem;
}

/* Barra de progreso */
.progress-steps {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    padding: 10px 0;
}

.progress-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 80px;
    position: relative;
}

.step-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background-color: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
    transition: all 0.3s ease;
}

.progress-step.completed .step-icon {
    background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
}

.progress-step.current .step-icon {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    box-shadow: 0 0 20px rgba(155, 77, 202, 0.5);
}

.step-icon img {
    width: 24px;
    height: 24px;
}

.progress-step.completed .step-icon img,
.progress-step.current .step-icon img {
    filter: brightness(0) invert(1);
}

.step-label {
    font-size: 0.85rem;
    text-align: center;
    color: #666;
    font-weight: 500;
}

.progress-step.completed .step-label,
.progress-step.current .step-label {
    color: #333;
    font-weight: 600;
}

.step-connector {
    position: absolute;
    top: 25px;
    left: 60px;
    width: 30px;
    height: 3px;
    background-color: #e0e0e0;
}

.step-connector.completed {
    background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);
}

/* Detalles del pedido */
.details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.detail-item.full-width {
    grid-column: 1 / -1;
}

.detail-item .label {
    color: #666;
    font-weight: 500;
}

.detail-item .value {
    color: #333;
    font-weight: 600;
}

.amount {
    color: #9b4dca;
    font-size: 1.3rem;
}

.discount {
    color: #4caf50;
}

.employee-name {
    display: flex;
    align-items: center;
    gap: 8px;
}

.inline-icon {
    width: 16px;
    height: 16px;
}

/* Información de envío */
.address-card {
    background-color: #f9f9f9;
    border-radius: 10px;
    padding: 20px;
}

.address-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    font-weight: 600;
    color: #333;
}

.address-header img {
    width: 20px;
    height: 20px;
}

.address-details p {
    margin: 5px 0;
    color: #666;
    line-height: 1.4;
}

/* Items del pedido */
.items-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.item-card {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 20px;
    background-color: #f9f9f9;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.item-card:hover {
    background-color: #f0f0f0;
    transform: translateX(5px);
}

.item-info {
    flex: 1;
}

.item-info h4 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 1.1rem;
}

.item-details {
    display: flex;
    gap: 15px;
    font-size: 0.9rem;
    color: #666;
}

.original-price {
    text-decoration: line-through;
    color: #999;
}

.item-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: #9b4dca;
    margin-left: 20px;
}

/* Panel de chat */
.chat-panel {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    height: fit-content;
    max-height: 600px;
    position: sticky;
    top: 20px;
}

.chat-header {
    padding: 20px;
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border-radius: 15px 15px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 1.2rem;
}

.chat-header img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.employee-info {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.employee-icon {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #4caf50;
}

.no-employee {
    font-size: 0.9rem;
    opacity: 0.8;
}

.chat-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    min-height: 200px;
    max-height: 350px;
}

.message-bubble {
    margin-bottom: 15px;
    max-width: 80%;
}

.message-bubble.customer {
    align-self: flex-end;
    margin-left: auto;
}

.message-bubble.employee {
    align-self: flex-start;
}

.message-content {
    padding: 12px 15px;
    border-radius: 15px;
    word-wrap: break-word;
}

.message-bubble.customer .message-content {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border-bottom-right-radius: 5px;
}

.message-bubble.employee .message-content {
    background-color: #f0f0f0;
    color: #333;
    border-bottom-left-radius: 5px;
}

.message-content p {
    margin: 0;
    line-height: 1.4;
}

.message-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.75rem;
    margin-top: 5px;
    opacity: 0.7;
}

.message-bubble.customer .message-meta {
    color: #9b4dca;
}

.message-bubble.employee .message-meta {
    color: #666;
}

.no-messages {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 200px;
    text-align: center;
    color: #666;
}

.no-messages img {
    width: 50px;
    height: 50px;
    opacity: 0.5;
    margin-bottom: 15px;
}

.no-messages h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.no-messages p {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.4;
}

.chat-input-section {
    padding: 20px;
    border-top: 1px solid #f0f0f0;
}

.input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.input-group textarea {
    flex: 1;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    resize: none;
    font-family: inherit;
    transition: border-color 0.3s ease;
}

.input-group textarea:focus {
    border-color: #9b4dca;
    outline: none;
}

.btn-send {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    min-width: 50px;
}

.btn-send:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.4);
}

.btn-send:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-send img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.quick-messages {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.quick-msg-btn {
    background-color: #f0f0f0;
    border: none;
    border-radius: 15px;
    padding: 6px 12px;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #666;
}

.quick-msg-btn:hover {
    background-color: #9b4dca;
    color: white;
}

.chat-disabled {
    padding: 40px 20px;
    text-align: center;
    color: #666;
}

.chat-disabled img {
    width: 40px;
    height: 40px;
    opacity: 0.5;
    margin-bottom: 15px;
}

/* Responsive */
@media (max-width: 1200px) {
    .order-layout {
        grid-template-columns: 1fr;
    }
    
    .chat-panel {
        position: static;
        max-height: 500px;
    }
}

@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .header-left h1 {
        font-size: 1.8rem;
    }
    
    .order-meta {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .progress-steps {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .item-card {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .item-total {
        margin-left: 0;
        margin-top: 10px;
    }
    
    .quick-messages {
        justify-content: center;
    }
}

/* Resto de estilos del archivo original para confirmación de entrega... */
.confirmation-header h3 img, .btn-confirm-simple img, .upload-icon, .btn-confirm-photo img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.delivery-confirmation-panel {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    padding: 30px;
    margin-top: 30px;
    margin-bottom: 30px;
}

.confirmation-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border-radius: 10px;
    padding: 18px 22px;
}

.confirmation-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 1.2rem;
    color: white;
}

.confirmation-header img {
    width: 28px;
    height: 28px;
    filter: brightness(0) invert(1);
}

.confirmation-header p {
    margin: 0 0 0 10px;
    font-size: 1rem;
    color: #fffbe7;
    opacity: 0.95;
}

.confirmation-options {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.confirm-option {
    flex: 1 1 300px;
    background: #f9f9f9;
    border-radius: 12px;
    padding: 22px 18px 18px 18px;
    box-shadow: 0 2px 10px rgba(155,77,202,0.06);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    margin-bottom: 10px;
}

.confirm-option h4 {
    margin: 0 0 10px 0;
    color: #9b4dca;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.confirm-option p {
    margin: 0 0 12px 0;
    color: #666;
    font-size: 0.98rem;
}

.inline-form,
.photo-form {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn-confirm-simple,
.btn-confirm-photo {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px 20px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background 0.3s, transform 0.2s;
    margin-top: 6px;
}

.btn-confirm-simple:hover,
.btn-confirm-photo:hover {
    background: linear-gradient(135deg, #7b2cbf 0%, #bfa52a 100%);
    transform: translateY(-2px) scale(1.03);
}

.file-upload-area {
    background: #f0f0f0;
    border: 2px dashed #c8aa39;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
    cursor: pointer;
    margin-bottom: 8px;
    transition: border-color 0.3s;
}

.file-upload-area:hover {
    border-color: #9b4dca;
    background: #f7f3ff;
}

.upload-icon {
    width: 32px;
    height: 32px;
    margin-bottom: 6px;
    filter: brightness(0.7) invert(0.5);
}

.file-info {
    display: block;
    font-size: 0.85rem;
    color: #888;
    margin-top: 4px;
}

.photo-preview {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}

.photo-preview img {
    max-width: 80px;
    max-height: 80px;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.07);
}

.remove-photo {
    background: #ff8b94;
    color: white;
    border: none;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    font-size: 1.1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 5px;
    transition: background 0.2s;
}

.remove-photo:hover {
    background: #e57373;
}

.confirm-option textarea {
    width: 100%;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    padding: 10px;
    font-family: inherit;
    font-size: 0.98rem;
    resize: vertical;
    min-height: 38px;
    transition: border-color 0.3s;
}

.confirm-option textarea:focus {
    border-color: #9b4dca;
    outline: none;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatForm = document.getElementById('chatForm');
    const chatInput = document.getElementById('chatInput');
    const chatMessages = document.getElementById('chatMessages');
    const sendButton = document.getElementById('sendButton');
    
    // Auto-scroll del chat hacia abajo
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Auto-resize del textarea
    if (chatInput) {
        chatInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Envío con Enter (pero no Shift+Enter)
        chatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (chatForm) {
                    chatForm.dispatchEvent(new Event('submit'));
                }
            }
        });
    }
    
    // Manejar envío del formulario de chat
    if (chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            sendMessage();
        });
    }
    
    // Actualizar chat cada 15 segundos
    <?php if ($order['employee_name']): ?>
        setInterval(function() {
            loadNewMessages();
        }, 15000);
    <?php endif; ?>
});

function sendMessage() {
    const chatInput = document.getElementById('chatInput');
    const sendButton = document.getElementById('sendButton');
    const message = chatInput.value.trim();
    
    if (!message) {
        return;
    }
    
    // Deshabilitar botón y textarea
    sendButton.disabled = true;
    chatInput.disabled = true;
    
    const formData = new FormData();
    formData.append('order_id', <?php echo $order['id']; ?>);
    formData.append('message', message);
    
    fetch('index.php?controller=user&action=sendMessage', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Limpiar input
            chatInput.value = '';
            chatInput.style.height = 'auto';
            
            // Agregar mensaje a la interfaz inmediatamente
            addMessageToChat(message, 'customer', 'Tú', new Date());
            
            // Scroll hacia abajo
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        } else {
            alert('Error al enviar mensaje: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al enviar el mensaje');
    })
    .finally(() => {
        // Re-habilitar controles
        sendButton.disabled = false;
        chatInput.disabled = false;
        chatInput.focus();
    });
}

function addMessageToChat(message, senderType, senderName, timestamp) {
    const chatMessages = document.getElementById('chatMessages');
    
    // Remover mensaje "sin mensajes" si existe
    const noMessages = chatMessages.querySelector('.no-messages');
    if (noMessages) {
        noMessages.remove();
    }
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message-bubble ${senderType}`;
    
    const timeString = timestamp.toLocaleTimeString('es-ES', { 
        hour: '2-digit', 
        minute: '2-digit' 
    });
    
    messageDiv.innerHTML = `
        <div class="message-content">
            <p>${message.replace(/\n/g, '<br>')}</p>
        </div>
        <div class="message-meta">
            <span class="sender">${senderName}</span>
            <span class="time">${timeString}</span>
        </div>
    `;
    
    chatMessages.appendChild(messageDiv);
}

function loadNewMessages() {
    const chatMessages = document.getElementById('chatMessages');
    const lastMessage = chatMessages.querySelector('.message-bubble:last-child');
    let lastMessageId = 0;
    
    // En una implementación real, necesitarías almacenar el ID del último mensaje
    // Por ahora usamos un timestamp como aproximación
    if (lastMessage) {
        lastMessageId = Date.now() - 60000; // Últimos 60 segundos como ejemplo
    }
    
    fetch(`index.php?controller=user&action=getMessages&order_id=<?php echo $order['id']; ?>&last_message_id=${lastMessageId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success && data.messages.length > 0) {
            data.messages.forEach(message => {
                const timestamp = new Date(message.created_at);
                addMessageToChat(
                    message.message, 
                    message.sender_type, 
                    message.username, 
                    timestamp
                );
            });
            
            // Scroll hacia abajo
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    })
    .catch(error => {
        console.error('Error al cargar mensajes:', error);
    });
}

function insertQuickMessage(message) {
    const chatInput = document.getElementById('chatInput');
    chatInput.value = message;
    chatInput.focus();
    chatInput.style.height = 'auto';
    chatInput.style.height = chatInput.scrollHeight + 'px';
}

// Notificación de nuevos mensajes (opcional)
function checkForNewMessages() {
    // Esta función se puede expandir para mostrar notificaciones
    // cuando hay nuevos mensajes del empleado
}

// NUEVAS FUNCIONES PARA PREVIEW DE FOTOS EN CONFIRMACIÓN DE ENTREGA
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            const previewImage = document.getElementById('previewImage');
            previewImage.src = e.target.result;
            preview.style.display = 'flex';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removePhoto() {
    const photoInput = document.getElementById('deliveryPhoto');
    const preview = document.getElementById('photoPreview');
    photoInput.value = '';
    preview.style.display = 'none';
}

</script>