<link rel="stylesheet" href="public/css/style-admin-sales.css">

<div class="order-details-viewer">
    <div class="viewer-header">
        <h1>Detalles de la Orden #<?php echo str_pad($orderData['id'], 5, '0', STR_PAD_LEFT); ?></h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=salesManagement" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver a Ventas
            </a>
            
            <?php if (!empty($paymentInfo) && $paymentInfo[0]['status'] === 'pending'): ?>
            <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $orderData['id']; ?>" 
               class="btn-payment urgent">
                <img src="public/icons/tarjeta-de-credito.png" alt="Verificar pago">
                Verificar Pago
            </a>
            <?php endif; ?>
            
            <a href="index.php?controller=admin&action=orderHistoryViewer&order_id=<?php echo $orderData['id']; ?>"
               class="btn-history">
                <img src="public/icons/expediente.png" alt="Historial">
                Ver Historial
            </a>

            <button onclick="generateReport()" class="btn-report">
                <img src="public/icons/papel.png" alt="Reporte">
                Generar Reporte
            </button>

            <div class="dropdown">
                <button class="btn-more">
                    <img src="public/icons/masoptions.png" alt="Más opciones">
                    Más Opciones
                </button>
                <div class="dropdown-content">
                    <a href="#" onclick="generateInvoice(<?php echo $orderData['id']; ?>)">
                        <img src="public/icons/folleto.png" alt="Factura">
                        Generar Factura
                    </a>
                    <a href="#" onclick="sendCustomerEmail(<?php echo $orderData['id']; ?>)">
                        <img src="public/icons/correo-electronico.png" alt="Email">
                        Enviar Email
                    </a>
                    <a href="#" onclick="printOrder()">
                        <img src="public/icons/papel.png" alt="Imprimir">
                        Imprimir Orden
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Estado actual de la orden -->
    <div class="order-status-banner">
        <div class="status-indicator <?php echo $orderData['status']; ?>">
            <div class="status-icon">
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
                        'delivered' => 'celebracion.png'
                    ];
                    $icon = $statusIcons[$orderData['status']] ?? 'expediente.png';
                    ?>
                <img src="public/icons/<?php echo $icon; ?>" alt="<?php echo $orderData['status']; ?>">
            </div>
            <div class="status-info">
                <h3><?php echo ucfirst($orderData['status']); ?></h3>
                <p>Última actualización: <?php echo date('d/m/Y H:i', strtotime($orderData['updated_at'])); ?></p>
                
                <?php if ($orderData['status'] === 'pending' && !empty($paymentInfo)): ?>
                    <p class="status-detail">⚠️ Esperando verificación de pago</p>
                <?php elseif ($orderData['status'] === 'paid'): ?>
                    <p class="status-detail">✅ Pago verificado - Listo para producción</p>
                <?php elseif ($orderData['status'] === 'shipped' && $orderData['shipped_at']): ?>
                    <p class="status-detail">📦 Enviado el <?php echo date('d/m/Y', strtotime($orderData['shipped_at'])); ?></p>
                <?php elseif ($orderData['status'] === 'delivered' && $orderData['delivered_at']): ?>
                    <p class="status-detail">🎉 Entregado el <?php echo date('d/m/Y', strtotime($orderData['delivered_at'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Progreso visual -->
        <div class="progress-timeline">
    <?php
    $statuses = ['pending', 'assigned', 'paid', 'ready', 'designing', 'manufacturing', 'finished', 'shipped', 'delivered'];
    $statusNames = [
        'pending' => 'Pendiente',
        'assigned' => 'Asignado',
        'paid' => 'Pago Verificado',
        'ready' => 'Listo',
        'designing' => 'Diseño', 
        'manufacturing' => 'Producción',
        'finished' => 'Terminado',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado'
    ];
    $currentIndex = array_search($orderData['status'], $statuses);
    ?>
            
            <?php foreach ($statuses as $index => $status): ?>
            <div class="timeline-step <?php echo $index <= $currentIndex ? 'completed' : 'pending'; ?>">
                <div class="step-indicator">
                    <?php if ($index < $currentIndex): ?>
                        <img src="public/icons/marca-de-verificacion.png" alt="Completado">
                    <?php elseif ($index === $currentIndex): ?>
                        <img src="public/icons/<?php echo $statusIcons[$status]; ?>" alt="Actual">
                    <?php else: ?>
                        <span class="step-number"><?php echo $index + 1; ?></span>
                    <?php endif; ?>
                </div>
                <span class="step-label"><?php echo $statusNames[$status]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Layout principal mejorado -->
    <div class="main-content-layout">
        
        <!-- Sección superior: Información básica -->
        <div class="info-header-section">
            
            <!-- Información del cliente (más prominente) -->
            <div class="customer-card-enhanced">
                <div class="card-header">
                    <h3>
                        <img src="public/icons/usuario.png" alt="Cliente">
                        Información del Cliente
                    </h3>
                </div>
                
                <div class="customer-info-enhanced">
                    <div class="customer-avatar-enhanced">
                        <img src="public/icons/usuario.png" alt="Avatar del cliente">
                        <div class="customer-status-indicator">
                            <span class="online-status"></span>
                        </div>
                    </div>
                    
                    <div class="customer-details-enhanced">
                        <div class="customer-primary-info">
                            <h4 class="customer-name-enhanced"><?php echo htmlspecialchars($orderData['customer_name']); ?></h4>
                            <span class="customer-username">@<?php echo htmlspecialchars($orderData['customer_username']); ?></span>
                        </div>
                        
                        <div class="customer-contact-info">
                            <div class="contact-item">
                                <img src="public/icons/correo-electronico.png" alt="Email">
                                <a href="mailto:<?php echo htmlspecialchars($orderData['customer_email']); ?>">
                                    <?php echo htmlspecialchars($orderData['customer_email']); ?>
                                </a>
                            </div>
                            <div class="contact-item">
                                <img src="public/icons/telefono.png" alt="Teléfono">
                                <a href="tel:<?php echo htmlspecialchars($orderData['customer_phone']); ?>">
                                    <?php echo htmlspecialchars($orderData['customer_phone']); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información de envío y empleado (lado a lado) -->
            <div class="secondary-info-row">
                
                <!-- Información de envío -->
                <div class="shipping-card-enhanced">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/entrega-de-pedidos.png" alt="Envío">
                            Información de Envío
                        </h3>
                    </div>
                    
                    <div class="shipping-details-enhanced">
                        <div class="address-info">
                            <div class="address-line">
                                <strong><?php echo htmlspecialchars($orderData['shipping_address']); ?></strong>
                            </div>
                            <div class="location-line">
                                <?php echo htmlspecialchars($orderData['municipality'] . ', ' . $orderData['department']); ?>
                            </div>
                            <?php if ($orderData['postal_code']): ?>
                            <div class="postal-line">
                                CP: <?php echo htmlspecialchars($orderData['postal_code']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="contact-phone">
                            <img src="public/icons/telefono.png" alt="Contacto">
                            <span><?php echo htmlspecialchars($orderData['contact_phone']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Empleado asignado -->
                <div class="employee-card-enhanced">
                    <div class="card-header">
                        <h3>
                            <img src="public/icons/empleado.png" alt="Empleado">
                            Empleado Asignado
                        </h3>
                    </div>
                    
                    <?php if ($assignedEmployee): ?>
                    <div class="employee-info-enhanced">
                        <div class="employee-avatar-enhanced">
                            <?php if ($assignedEmployee['photo']): ?>
                                <img src="<?php echo htmlspecialchars($assignedEmployee['photo']); ?>" alt="Foto del empleado">
                            <?php else: ?>
                                <img src="public/icons/empleado.png" alt="Empleado">
                            <?php endif; ?>
                        </div>
                        
                        <div class="employee-details-enhanced">
                            <div class="employee-name">
                                <?php echo htmlspecialchars($assignedEmployee['first_name'] . ' ' . $assignedEmployee['last_name']); ?>
                            </div>
                            <div class="employee-username">
                                @<?php echo htmlspecialchars($assignedEmployee['username']); ?>
                            </div>
                            <div class="employee-department">
                                <?php echo ucfirst($assignedEmployee['department']); ?>
                            </div>
                            <div class="employee-stats">
                                <span class="stat">
                                    <?php echo $assignedEmployee['successful_sales'] ?? 0; ?> ventas
                                </span>
                                <span class="stat rating">
                                    ⭐ <?php echo number_format($assignedEmployee['customer_rating'] ?? 0, 1); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                        <div class="no-employee-enhanced">
                            <img src="public/icons/advertencia.png" alt="Sin asignar">
                            <div class="no-employee-text">
                                <p>No hay empleado asignado</p>
                                <button onclick="showAssignEmployeeModal(<?php echo $orderData['id']; ?>)" class="btn-assign-enhanced">
                                    Asignar Empleado
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
            </div>
            
        </div>

        <!-- Productos de la orden (mejorado) -->
        <div class="order-items-section-enhanced">
            <div class="section-header">
                <h3>
                    <img src="/handheldhearts/public/icons/ProductosP.png" alt="Productos">
                    Productos Pedidos
                </h3>
                <div class="items-summary">
                    <span class="items-count"><?php echo count($orderItems); ?> productos</span>
                </div>
            </div>
            
            <div class="items-grid-enhanced">
                <?php foreach ($orderItems as $item): ?>
                <div class="item-card-enhanced">
                    <div class="item-image-section">
                        <?php if ($item['primary_image']): ?>
                            <img src="<?php echo htmlspecialchars($item['primary_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                 class="item-image">
                        <?php else: ?>
                            <div class="item-image-placeholder">
                                <img src="public/icons/agregar-producto.png" alt="Producto">
                            </div>
                        <?php endif; ?>
                        
                        <div class="item-badge">
                            <span class="category-badge"><?php echo htmlspecialchars($item['category_name']); ?></span>
                        </div>
                    </div>
                    
                    <div class="item-content">
                        <div class="item-header">
                            <h4 class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $item['product_id']; ?>" 
                               class="btn-view-item" target="_blank" title="Ver producto">
                                <img src="public/icons/ojo.png" alt="Ver">
                            </a>
                        </div>
                        
                        <?php if ($item['product_description']): ?>
                        <div class="item-description">
                            <p><?php echo substr(htmlspecialchars($item['product_description']), 0, 120); ?>...</p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($item['custom_specifications']): ?>
                        <div class="custom-specs">
                            <strong>Personalizaciones:</strong>
                            <p><?php echo htmlspecialchars($item['custom_specifications']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($item['notes']): ?>
                        <div class="item-notes">
                            <strong>Notas:</strong>
                            <p><?php echo htmlspecialchars($item['notes']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="item-pricing">
                            <div class="pricing-row">
                                <span class="pricing-label">Precio unitario:</span>
                                <div class="pricing-value">
                                    <?php if ($item['original_price'] && $item['original_price'] != $item['price']): ?>
                                        <span class="original-price">$<?php echo number_format($item['original_price'], 0); ?></span>
                                    <?php endif; ?>
                                    <span class="current-price">$<?php echo number_format($item['price'], 0); ?></span>
                                </div>
                            </div>
                            
                            <div class="pricing-row">
                                <span class="pricing-label">Cantidad:</span>
                                <span class="quantity-value"><?php echo $item['quantity']; ?> unidades</span>
                            </div>
                            
                            <?php if ($item['discount_percentage'] > 0): ?>
                            <div class="pricing-row discount-row">
                                <span class="pricing-label">Descuento:</span>
                                <span class="discount-badge">-<?php echo $item['discount_percentage']; ?>%</span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="pricing-row total-row">
                                <span class="pricing-label">Total:</span>
                                <span class="total-price">$<?php echo number_format($item['price'] * $item['quantity'], 0); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Resumen financiero (rediseñado) -->
            <div class="financial-summary-enhanced">
                <div class="summary-header">
                    <h4>Resumen Financiero</h4>
                </div>
                
                <div class="summary-content">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($orderData['subtotal'], 0); ?></span>
                    </div>
                    
                    <?php if ($orderData['discount_amount'] > 0): ?>
                    <div class="summary-row discount">
                        <span>Descuento aplicado:</span>
                        <span>-$<?php echo number_format($orderData['discount_amount'], 0); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Costo de envío:</span>
                        <span><?php echo $orderData['shipping_cost'] > 0 ? '$' . number_format($orderData['shipping_cost'], 0) : 'GRATIS'; ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total a pagar:</span>
                        <span>$<?php echo number_format($orderData['total_amount'], 0); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información de pago y timeline (lado a lado) -->
        <div class="bottom-info-section">
            
            <!-- Información de pago -->
            <?php if (!empty($paymentInfo)): ?>
            <div class="payment-section-enhanced">
                <div class="section-header">
                    <h3>
                        <img src="public/icons/tarjeta-de-credito.png" alt="Pago">
                        Información de Pago
                    </h3>
                </div>
                
                <?php foreach ($paymentInfo as $payment): ?>
                <div class="payment-card-enhanced <?php echo $payment['status']; ?>">
                    <div class="payment-status-header">
                        <span class="status-badge <?php echo $payment['status']; ?>">
                            <?php echo ucfirst($payment['status']); ?>
                        </span>
                        <span class="payment-date">
                            <?php echo date('d/m/Y H:i', strtotime($payment['uploaded_at'])); ?>
                        </span>
                    </div>
                    
                    <div class="payment-method-info">
                        <strong>Método:</strong>
                        <?php 
                        $methods = [
                            'bank_transfer' => 'Transferencia Bancaria',
                            'nequi' => 'Nequi', 
                            'daviplata' => 'Daviplata',
                            'cash' => 'Efectivo',
                            'other' => 'Otro'
                        ];
                        echo $methods[$payment['payment_method']] ?? 'No especificado';
                        ?>
                    </div>
                    
                    <?php if ($payment['payment_reference']): ?>
                    <div class="payment-reference">
                        <strong>Referencia:</strong> <?php echo htmlspecialchars($payment['payment_reference']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($payment['payment_amount']): ?>
                    <div class="payment-amount">
                        <strong>Monto declarado:</strong> $<?php echo number_format($payment['payment_amount'], 0); ?>
                        <?php if ($payment['payment_amount'] != $orderData['total_amount']): ?>
                            <span class="amount-warning">⚠️ No coincide</span>
                        <?php else: ?>
                            <span class="amount-ok">✅ Correcto</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($payment['verified_at']): ?>
                    <div class="verification-info">
                        <strong>Verificado por:</strong> <?php echo htmlspecialchars($payment['verified_by_first_name'] . ' ' . $payment['verified_by_last_name']); ?>
                        <br>
                        <strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($payment['verified_at'])); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($payment['payment_image']): ?>
                    <div class="payment-proof-enhanced">
                        <img src="<?php echo htmlspecialchars($payment['payment_image']); ?>" 
                             alt="Comprobante de pago"
                             onclick="viewPaymentProof('<?php echo htmlspecialchars($payment['payment_image']); ?>')"
                             class="proof-thumbnail">
                        <span class="view-proof-text">Ver comprobante completo</span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Timeline de la orden -->
            <div class="timeline-section-enhanced">
                <div class="section-header">
                    <h3>
                        <img src="public/icons/expediente.png" alt="Timeline">
                        Timeline de la Orden
                    </h3>
                </div>
                
                <div class="order-timeline-enhanced">
                    <div class="timeline-item-enhanced">
                        <div class="timeline-icon-enhanced">
                            <img src="public/icons/agregar-producto.png" alt="Creada">
                        </div>
                        <div class="timeline-content-enhanced">
                            <strong>Orden creada</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($orderData['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($orderData['paid_at']): ?>
                    <div class="timeline-item-enhanced">
                        <div class="timeline-icon-enhanced">
                            <img src="public/icons/tarjeta-de-credito.png" alt="Pagada">
                        </div>
                        <div class="timeline-content-enhanced">
                            <strong>Pago verificado</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($orderData['paid_at'])); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($orderData['assigned_at']): ?>
                    <div class="timeline-item-enhanced">
                        <div class="timeline-icon-enhanced">
                            <img src="public/icons/empleado.png" alt="Asignada">
                        </div>
                        <div class="timeline-content-enhanced">
                            <strong>Asignada a empleado</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($orderData['assigned_at'])); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($orderData['shipped_at']): ?>
                    <div class="timeline-item-enhanced">
                        <div class="timeline-icon-enhanced">
                            <img src="public/icons/entrega-de-pedidos.png" alt="Enviada">
                        </div>
                        <div class="timeline-content-enhanced">
                            <strong>Orden enviada</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($orderData['shipped_at'])); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($orderData['delivered_at']): ?>
                    <div class="timeline-item-enhanced">
                        <div class="timeline-icon-enhanced">
                            <img src="public/icons/celebracion.png" alt="Entregada">
                        </div>
                        <div class="timeline-content-enhanced">
                            <strong>Orden entregada</strong>
                            <span><?php echo date('d/m/Y H:i', strtotime($orderData['delivered_at'])); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
        
    </div>
</div>

<!-- Modal para ver comprobante de pago -->
<div id="paymentProofModal" class="modal">
    <span class="close">&times;</span>
    <img class="modal-content" id="proofImage">
</div>

<!-- Modal de asignación de empleado -->
<div id="assignEmployeeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Asignar Empleado a la Orden</h3>
            <span class="close" onclick="closeAssignEmployeeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="index.php?controller=admin&action=assignEmployeeToOrder">
                <input type="hidden" name="order_id" value="<?php echo $orderData['id']; ?>">
                
                <div class="form-group">
                    <label for="employee_id">Empleado:</label>
                    <select name="employee_id" required>
                        <option value="">-- Seleccionar empleado --</option>
                        <?php 
                        // Obtener empleados disponibles
                        $database = new Database();
                        $db = $database->getConnection();
                        $query = "SELECT id, first_name, last_name, department FROM users 
                                 WHERE role = 'employee' AND status = 'active' 
                                 ORDER BY first_name, last_name";
                        $stmt = $db->prepare($query);
                        $stmt->execute();
                        $availableEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($availableEmployees as $employee): ?>
                        <option value="<?php echo $employee['id']; ?>">
                            <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                            (<?php echo ucfirst($employee['department']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeAssignEmployeeModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-primary">
                        Asignar Empleado
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Botón de reporte */
.btn-report {
    background: var(--success-color);
    color: white;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    font-weight: 500;
    transition: var(--transition);
}

.btn-report:hover {
    background: #27ae60;
    transform: translateY(-2px);
    box-shadow: var(--shadow-medium);
}

.btn-report img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Estilos para la distribución mejorada */
.main-content-layout {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Sección superior de información */
.info-header-section {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

/* Card del cliente mejorada */
.customer-card-enhanced {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
    border-left: 4px solid var(--primary-color);
}

.customer-info-enhanced {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
}

.customer-avatar-enhanced {
    position: relative;
    flex-shrink: 0;
}

.customer-avatar-enhanced img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--border-color);
}

.customer-status-indicator {
    position: absolute;
    bottom: 5px;
    right: 5px;
}

.online-status {
    width: 16px;
    height: 16px;
    background: var(--success-color);
    border-radius: 50%;
    border: 2px solid white;
    display: block;
}

.customer-details-enhanced {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.customer-primary-info {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.customer-name-enhanced {
    margin: 0;
    color: var(--text-primary);
    font-size: 1.5rem;
    font-weight: 700;
}

.customer-username {
    color: var(--primary-color);
    font-weight: 500;
    font-size: 1rem;
}

.customer-contact-info {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.contact-item img {
    width: 20px;
    height: 20px;
}

.contact-item a {
    color: var(--text-primary);
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s ease;
}

.contact-item a:hover {
    color: var(--primary-color);
}

/* Fila secundaria de información */
.secondary-info-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.shipping-card-enhanced,
.employee-card-enhanced {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
}

/* Información de envío mejorada */
.shipping-details-enhanced {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.address-info {
    background: var(--secondary-color);
    padding: 1rem;
    border-radius: var(--border-radius);
    border-left: 3px solid var(--info-color);
}

.address-line {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.location-line {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.postal-line {
    color: var(--text-light);
    font-size: 0.8rem;
    margin-top: 0.25rem;
}

.contact-phone {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--text-primary);
    font-weight: 500;
}

/* Información del empleado mejorada */
.employee-info-enhanced {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.employee-avatar-enhanced {
    flex-shrink: 0;
}

.employee-avatar-enhanced img {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--border-color);
}

.employee-details-enhanced {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.employee-name {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 1.1rem;
}

.employee-username {
    color: var(--primary-color);
    font-size: 0.9rem;
    font-weight: 500;
}

.employee-department {
    background: var(--info-color);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-block;
    width: fit-content;
}

.employee-stats {
    display: flex;
    gap: 0.75rem;
    margin-top: 0.5rem;
}

.stat {
    background: var(--secondary-color);
    padding: 0.25rem 0.5rem;
    border-radius: 8px;
    font-size: 0.8rem;
    color: var(--text-secondary);
}

.stat.rating {
    background: #fff3cd;
    color: #856404;
}

.no-employee-enhanced {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #fff3cd;
    border-radius: var(--border-radius);
    border: 1px solid #ffeaa7;
}

.no-employee-enhanced img {
    width: 40px;
    height: 40px;
    opacity: 0.7;
}

.no-employee-text p {
    margin: 0 0 0.5rem 0;
    color: #856404;
    font-weight: 500;
}

.btn-assign-enhanced {
    background: var(--warning-color);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    font-size: 0.9rem;
    font-weight: 500;
}

.btn-assign-enhanced:hover {
    background: #f57c00;
}

/* Sección de productos mejorada */
.order-items-section-enhanced {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.section-header h3 {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0;
    color: var(--text-primary);
    font-size: 1.2rem;
}

.items-summary {
    background: var(--secondary-color);
    padding: 0.5rem 1rem;
    border-radius: 20px;
    color: var(--text-secondary);
    font-size: 0.9rem;
    font-weight: 500;
}

/* Grid de productos */
.items-grid-enhanced {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.item-card-enhanced {
    background: var(--secondary-color);
    border-radius: var(--border-radius);
    padding: 1rem;
    border: 1px solid var(--border-color);
    transition: var(--transition);
}

.item-card-enhanced:hover {
    box-shadow: var(--shadow-medium);
    transform: translateY(-2px);
}

.item-image-section {
    position: relative;
    margin-bottom: 1rem;
}

.item-image {
    width: 100%;
    height: 120px;
    object-fit: cover;
    border-radius: var(--border-radius);
}

.item-image-placeholder {
    width: 100%;
    height: 120px;
    background: white;
    border-radius: var(--border-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px dashed var(--border-color);
}

.item-image-placeholder img {
    width: 40px;
    height: 40px;
    opacity: 0.5;
}

.item-badge {
    position: absolute;
    top: 0.5rem;
    left: 0.5rem;
}

.category-badge {
    background: rgba(155, 77, 202, 0.9);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 500;
}

.item-content {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.item-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
}

.item-name {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
    line-height: 1.3;
    flex: 1;
}

.btn-view-item {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    background: var(--primary-color);
    border-radius: 50%;
    text-decoration: none;
    transition: var(--transition);
    flex-shrink: 0;
}

.btn-view-item:hover {
    background: var(--primary-dark);
    transform: scale(1.1);
}

.btn-view-item img {
    width: 14px;
    height: 14px;
    filter: brightness(0) invert(1);
}

.item-description {
    color: var(--text-secondary);
    font-size: 0.9rem;
    line-height: 1.4;
}

.custom-specs,
.item-notes {
    background: white;
    padding: 0.75rem;
    border-radius: var(--border-radius);
    border-left: 3px solid var(--primary-color);
    font-size: 0.9rem;
}

.custom-specs strong,
.item-notes strong {
    color: var(--primary-color);
    display: block;
    margin-bottom: 0.25rem;
}

.item-pricing {
    background: white;
    padding: 1rem;
    border-radius: var(--border-radius);
    border: 1px solid var(--border-color);
}

.pricing-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.pricing-row:last-child {
    margin-bottom: 0;
}

.pricing-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.pricing-value {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.original-price {
    text-decoration: line-through;
    color: var(--text-light);
    font-size: 0.8rem;
}

.current-price {
    font-weight: 600;
    color: var(--text-primary);
}

.quantity-value {
    font-weight: 500;
    color: var(--text-primary);
}

.discount-badge {
    background: var(--error-color);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
}

.total-row {
    border-top: 1px solid var(--border-color);
    padding-top: 0.5rem;
    margin-top: 0.5rem;
}

.total-price {
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--primary-color);
}

/* Resumen financiero mejorado */
.financial-summary-enhanced {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    border: 2px solid var(--primary-color);
}

.summary-header {
    margin-bottom: 1rem;
}

.summary-header h4 {
    margin: 0;
    color: var(--text-primary);
    font-size: 1.1rem;
    font-weight: 600;
}

.summary-content {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
}

.summary-row:not(.total) {
    border-bottom: 1px solid rgba(155, 77, 202, 0.2);
}

.summary-row.discount span:last-child {
    color: var(--error-color);
    font-weight: 600;
}

.summary-row.total {
    background: white;
    padding: 1rem;
    border-radius: var(--border-radius);
    border: 2px solid var(--primary-color);
    font-weight: 700;
    font-size: 1.2rem;
    color: var(--primary-color);
}

/* Sección inferior */
.bottom-info-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}

/* Información de pago mejorada */
.payment-section-enhanced {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
}

.payment-card-enhanced {
    border-radius: var(--border-radius);
    padding: 1rem;
    margin-bottom: 1rem;
    border: 1px solid var(--border-color);
}

.payment-card-enhanced.pending {
    background: #fff3cd;
    border-left: 4px solid var(--warning-color);
}

.payment-card-enhanced.verified {
    background: #d4edda;
    border-left: 4px solid var(--success-color);
}

.payment-card-enhanced.rejected {
    background: #f8d7da;
    border-left: 4px solid var(--error-color);
}

.payment-status-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.payment-method-info,
.payment-reference,
.payment-amount,
.verification-info {
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.amount-warning {
    color: var(--error-color);
    font-size: 0.8rem;
    margin-left: 0.5rem;
}

.amount-ok {
    color: var(--success-color);
    font-size: 0.8rem;
    margin-left: 0.5rem;
}

.payment-proof-enhanced {
    text-align: center;
    margin-top: 1rem;
}

.proof-thumbnail {
    max-width: 200px;
    height: auto;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    border: 2px solid var(--border-color);
}

.proof-thumbnail:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-medium);
}

.view-proof-text {
    display: block;
    margin-top: 0.5rem;
    color: var(--text-secondary);
    font-size: 0.8rem;
}

/* Timeline mejorado */
.timeline-section-enhanced {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--shadow-light);
}

.order-timeline-enhanced {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.timeline-item-enhanced {
    display: flex;
    gap: 1rem;
    align-items: center;
    padding: 0.75rem;
    background: var(--secondary-color);
    border-radius: var(--border-radius);
    border-left: 3px solid var(--primary-color);
}

.timeline-icon-enhanced {
    width: 40px;
    height: 40px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--primary-color);
    flex-shrink: 0;
}

.timeline-icon-enhanced img {
    width: 20px;
    height: 20px;
}

.timeline-content-enhanced {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.timeline-content-enhanced strong {
    color: var(--text-primary);
    font-weight: 600;
}

.timeline-content-enhanced span {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .secondary-info-row,
    .bottom-info-section {
        grid-template-columns: 1fr;
    }
    
    .customer-info-enhanced {
        flex-direction: column;
        text-align: center;
    }
    
    .employee-info-enhanced {
        flex-direction: column;
        text-align: center;
    }
    
    .items-grid-enhanced {
        grid-template-columns: 1fr;
    }
    
    .item-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
}
</style>

<script>
function viewPaymentProof(imageSrc) {
    const modal = document.getElementById('paymentProofModal');
    const img = document.getElementById('proofImage');
    modal.style.display = 'block';
    img.src = imageSrc;
}

function showAssignEmployeeModal(orderId) {
    document.getElementById('assignEmployeeModal').style.display = 'block';
}

function generateInvoice(orderId) {
    window.open('index.php?controller=admin&action=generateInvoice&order_id=' + orderId, '_blank');
}

function closeAssignEmployeeModal() {
    document.getElementById('assignEmployeeModal').style.display = 'none';
}

function sendCustomerEmail(orderId) {
    if (confirm('¿Enviar email de actualización al cliente?')) {
        fetch('index.php?controller=admin&action=sendCustomerEmail', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'order_id=' + orderId
        }).then(response => response.json())
          .then(data => alert(data.message));
    }
}

function printOrder() {
    window.print();
}

function generateReport() {
    window.open('index.php?controller=admin&action=generateOrderReport&order_id=<?php echo $orderData['id']; ?>', '_blank');
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const paymentModal = document.getElementById('paymentProofModal');
    const assignModal = document.getElementById('assignEmployeeModal');
    
    if (event.target === paymentModal) {
        paymentModal.style.display = 'none';
    }
    if (event.target === assignModal) {
        assignModal.style.display = 'none';
    }
}

// Cerrar modal con la X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.onclick = function() {
        this.closest('.modal').style.display = 'none';
    }
});
</script>