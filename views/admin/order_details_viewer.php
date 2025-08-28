<link rel="stylesheet" href="public/css/style-admin-sales.css">

<?php if ($orderData['status'] === 'delivered'): ?>
    <!-- Verificar si existe reporte -->
    <?php
    $reportQuery = "SELECT * FROM order_process_reports WHERE order_id = :order_id";
    $stmt = $db->prepare($reportQuery);
    $stmt->execute([':order_id' => $orderData['id']]);
    $processReport = $stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <?php if ($processReport): ?>
    <div class="process-report-section">
        <h3>
            <img src="public/icons/informe.png" alt="Reporte">
            Reporte de Proceso
        </h3>
        <div class="report-card">
            <div class="report-info">
                <p><strong>Reporte generado el:</strong> <?php echo date('d/m/Y H:i', strtotime($processReport['generated_at'])); ?></p>
                <p><strong>Tamaño:</strong> <?php echo file_exists($processReport['report_path']) ? round(filesize($processReport['report_path']) / 1024, 2) . ' KB' : 'Archivo no encontrado'; ?></p>
            </div>
            <div class="report-actions">
                <a href="index.php?controller=admin&action=downloadProcessReport&order_id=<?php echo $orderData['id']; ?>" 
                   class="btn-download-report">
                    <img src="public/icons/carga-en-la-nube.png" alt="Descargar">
                    Descargar Reporte
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endif; ?>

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

    <!-- Información de la orden -->
    <div class="order-info-section">
        <div class="info-cards">
            <!-- Información del cliente -->
            <div class="info-card customer-info">
                <h3>
                    <img src="public/icons/usuario.png" alt="Cliente">
                    Información del Cliente
                </h3>
                <div class="customer-details">
                    <div class="customer-avatar">
                        <img src="public/icons/usuario.png" alt="Avatar del cliente">
                    </div>
                    <div class="customer-data">
                        <div class="detail-row">
                            <label>Nombre:</label>
                            <span class="customer-name"><?php echo htmlspecialchars($orderData['customer_name']); ?></span>
                        </div>
                        <div class="detail-row">
                            <label>Usuario:</label>
                            <span><?php echo htmlspecialchars($orderData['customer_username']); ?></span>
                        </div>
                        <div class="detail-row">
                            <label>Email:</label>
                            <span>
                                <a href="mailto:<?php echo htmlspecialchars($orderData['customer_email']); ?>">
                                    <?php echo htmlspecialchars($orderData['customer_email']); ?>
                                </a>
                            </span>
                        </div>
                        <div class="detail-row">
                            <label>Teléfono:</label>
                            <span>
                                <a href="tel:<?php echo htmlspecialchars($orderData['customer_phone']); ?>">
                                    <?php echo htmlspecialchars($orderData['customer_phone']); ?>
                                </a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información de envío -->
            <div class="info-card shipping-info">
                <h3>
                    <img src="public/icons/entrega-de-pedidos.png" alt="Envío">
                    Información de Envío
                </h3>
                <div class="shipping-details">
                    <div class="detail-row">
                        <label>Dirección:</label>
                        <span><?php echo htmlspecialchars($orderData['shipping_address']); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Ciudad:</label>
                        <span><?php echo htmlspecialchars($orderData['municipality']); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Departamento:</label>
                        <span><?php echo htmlspecialchars($orderData['department']); ?></span>
                    </div>
                    <?php if ($orderData['postal_code']): ?>
                    <div class="detail-row">
                        <label>Código Postal:</label>
                        <span><?php echo htmlspecialchars($orderData['postal_code']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <label>Teléfono de contacto:</label>
                        <span><?php echo htmlspecialchars($orderData['contact_phone']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Empleado asignado -->
            <div class="info-card employee-info">
                <h3>
                    <img src="public/icons/empleado.png" alt="Empleado">
                    Empleado Asignado
                </h3>
                
                <?php if ($assignedEmployee): ?>
                <div class="employee-details">
                    <div class="employee-avatar">
                        <?php if ($assignedEmployee['photo']): ?>
                            <img src="<?php echo htmlspecialchars($assignedEmployee['photo']); ?>" alt="Foto del empleado">
                        <?php else: ?>
                            <img src="public/icons/empleado.png" alt="Empleado">
                        <?php endif; ?>
                    </div>
                    <div class="employee-data">
                        <div class="detail-row">
                            <label>Nombre:</label>
                            <span><?php echo htmlspecialchars($assignedEmployee['first_name'] . ' ' . $assignedEmployee['last_name']); ?></span>
                        </div>
                        <div class="detail-row">
                            <label>Usuario:</label>
                            <span><?php echo htmlspecialchars($assignedEmployee['username']); ?></span>
                        </div>
                        <div class="detail-row">
                            <label>Departamento:</label>
                            <span><?php echo ucfirst($assignedEmployee['department']); ?></span>
                        </div>
                        <div class="detail-row">
                            <label>Estadísticas:</label>
                            <span>
                                <?php echo $assignedEmployee['successful_sales'] ?? 0; ?> ventas exitosas |
                                ⭐ <?php echo number_format($assignedEmployee['customer_rating'] ?? 0, 1); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                    <div class="no-employee">
                        <img src="public/icons/advertencia.png" alt="Sin asignar">
                        <p>No hay empleado asignado a esta orden</p>
                        <button onclick="showAssignEmployeeModal(<?php echo $orderData['id']; ?>)" class="btn-assign">
                            Asignar Empleado
                        </button>
                    </div>
                    <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Productos de la orden -->
    <div class="order-items-section">
        <h3>
            <img src="/handheldhearts/public/icons/ProductosP.png" alt="Productos">
            Productos Pedidos
        </h3>
        
        <div class="items-table-container">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Descripción</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Descuento</th>
                        <th>Total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <div class="product-image">
                                    <?php if ($item['primary_image']): ?>
                                        <img src="<?php echo htmlspecialchars($item['primary_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                    <?php else: ?>
                                        <img src="public/icons/agregar-producto.png" alt="Producto">
                                    <?php endif; ?>
                                </div>
                                <div class="product-details">
                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                    <small><?php echo htmlspecialchars($item['category_name']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="product-description">
                                <?php if ($item['product_description']): ?>
                                    <p><?php echo substr(htmlspecialchars($item['product_description']), 0, 100); ?>...</p>
                                <?php endif; ?>
                                
                                <?php if ($item['custom_specifications']): ?>
                                    <div class="custom-specs">
                                        <strong>Especificaciones personalizadas:</strong>
                                        <p><?php echo htmlspecialchars($item['custom_specifications']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($item['notes']): ?>
                                    <div class="item-notes">
                                        <strong>Notas:</strong>
                                        <p><?php echo htmlspecialchars($item['notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="quantity"><?php echo $item['quantity']; ?></td>
                        <td class="price">
                            <?php if ($item['original_price'] && $item['original_price'] != $item['price']): ?>
                                <span class="original-price">$<?php echo number_format($item['original_price'], 0); ?></span>
                            <?php endif; ?>
                            <span class="current-price">$<?php echo number_format($item['price'], 0); ?></span>
                        </td>
                        <td class="discount">
                            <?php if ($item['discount_percentage'] > 0): ?>
                                <span class="discount-badge">-<?php echo $item['discount_percentage']; ?>%</span>
                            <?php else: ?>
                                <span class="no-discount">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="total">
                            <strong>$<?php echo number_format($item['price'] * $item['quantity'], 0); ?></strong>
                        </td>
                        <td class="actions">
                            <a href="index.php?controller=product&action=viewProduct&id=<?php echo $item['product_id']; ?>" 
                               class="btn-view-product" target="_blank" title="Ver producto">
                                <img src="public/icons/ojo.png" alt="Ver">
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Resumen financiero -->
        <div class="order-summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>$<?php echo number_format($orderData['subtotal'], 0); ?></span>
            </div>
            
            <?php if ($orderData['discount_amount'] > 0): ?>
            <div class="summary-row discount">
                <span>Descuento:</span>
                <span>-$<?php echo number_format($orderData['discount_amount'], 0); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="summary-row">
                <span>Envío:</span>
                <span>$<?php echo number_format($orderData['shipping_cost'], 0); ?></span>
            </div>
            
            <div class="summary-row total">
                <span>Total:</span>
                <span>$<?php echo number_format($orderData['total_amount'], 0); ?></span>
            </div>
        </div>
    </div>

    <!-- Información de pago -->
    <?php if (!empty($paymentInfo)): ?>
    <div class="payment-section">
        <h3>
            <img src="public/icons/tarjeta-de-credito.png" alt="Pago">
            Información de Pago
        </h3>
        
        <?php foreach ($paymentInfo as $payment): ?>
        <div class="payment-card <?php echo $payment['status']; ?>">
            <div class="payment-header">
                <div class="payment-status">
                    <span class="status-badge <?php echo $payment['status']; ?>">
                        <?php echo ucfirst($payment['status']); ?>
                    </span>
                    <span class="payment-date">
                        <?php echo date('d/m/Y H:i', strtotime($payment['uploaded_at'])); ?>
                    </span>
                </div>
                
                <?php if ($payment['status'] === 'pending'): ?>
                <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $orderData['id']; ?>" 
                   class="btn-verify-payment">
                    Verificar Pago
                </a>
                <?php endif; ?>
            </div>
            
            <div class="payment-details">
                <div class="detail-item">
                    <label>Método:</label>
                    <span><?php 
                        $methods = [
                            'bank_transfer' => 'Transferencia Bancaria',
                            'nequi' => 'Nequi', 
                            'daviplata' => 'Daviplata',
                            'cash' => 'Efectivo',
                            'other' => 'Otro'
                        ];
                        echo $methods[$payment['payment_method']] ?? 'No especificado';
                    ?></span>
                </div>
                
                <?php if ($payment['payment_reference']): ?>
                <div class="detail-item">
                    <label>Referencia:</label>
                    <span><?php echo htmlspecialchars($payment['payment_reference']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($payment['payment_amount']): ?>
                <div class="detail-item">
                    <label>Monto declarado:</label>
                    <span>$<?php echo number_format($payment['payment_amount'], 0); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($payment['verified_at']): ?>
                <div class="detail-item">
                    <label>Verificado por:</label>
                    <span><?php echo htmlspecialchars($payment['verified_by_first_name'] . ' ' . $payment['verified_by_last_name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Fecha de verificación:</label>
                    <span><?php echo date('d/m/Y H:i', strtotime($payment['verified_at'])); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($payment['admin_notes']): ?>
                <div class="detail-item notes">
                    <label>Notas del administrador:</label>
                    <span><?php echo nl2br(htmlspecialchars($payment['admin_notes'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($payment['payment_image']): ?>
            <div class="payment-proof">
                <img src="<?php echo htmlspecialchars($payment['payment_image']); ?>" 
                     alt="Comprobante de pago"
                     onclick="viewPaymentProof('<?php echo htmlspecialchars($payment['payment_image']); ?>')">
                <span class="view-proof-text">Clic para ver comprobante</span>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Fechas importantes -->
    <div class="timeline-section">
        <h3>
            <img src="public/icons/expediente.png" alt="Timeline">
            Timeline de la Orden
        </h3>
        
        <div class="order-timeline">
            <div class="timeline-item">
                <div class="timeline-icon">
                    <img src="public/icons/agregar-producto.png" alt="Creada">
                </div>
                <div class="timeline-content">
                    <strong>Orden creada</strong>
                    <span><?php echo date('d/m/Y H:i', strtotime($orderData['created_at'])); ?></span>
                </div>
            </div>
            
            <?php if ($orderData['paid_at']): ?>
            <div class="timeline-item">
                <div class="timeline-icon">
                    <img src="public/icons/tarjeta-de-credito.png" alt="Pagada">
                </div>
                <div class="timeline-content">
                    <strong>Pago verificado</strong>
                    <span><?php echo date('d/m/Y H:i', strtotime($orderData['paid_at'])); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($orderData['assigned_at']): ?>
            <div class="timeline-item">
                <div class="timeline-icon">
                    <img src="public/icons/empleado.png" alt="Asignada">
                </div>
                <div class="timeline-content">
                    <strong>Asignada a empleado</strong>
                    <span><?php echo date('d/m/Y H:i', strtotime($orderData['assigned_at'])); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($orderData['shipped_at']): ?>
            <div class="timeline-item">
                <div class="timeline-icon">
                    <img src="public/icons/entrega-de-pedidos.png" alt="Enviada">
                </div>
                <div class="timeline-content">
                    <strong>Orden enviada</strong>
                    <span><?php echo date('d/m/Y H:i', strtotime($orderData['shipped_at'])); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($orderData['delivered_at']): ?>
            <div class="timeline-item">
                <div class="timeline-icon">
                    <img src="public/icons/celebracion.png" alt="Entregada">
                </div>
                <div class="timeline-content">
                    <strong>Orden entregada</strong>
                    <span><?php echo date('d/m/Y H:i', strtotime($orderData['delivered_at'])); ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para ver comprobante de pago -->
<div id="paymentProofModal" class="modal">
    <span class="close">&times;</span>
    <img class="modal-content" id="proofImage">
</div>

<!-- Agregar modal de asignación de empleado -->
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
.payment-section h3 img {
    width: 24px;
    height: 24px;
}

    .timeline-section h3 img {
    width: 24px;
    height: 24px;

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

function assignEmployee(orderId) {
    showAssignEmployeeModal(orderId);
}

function printOrder() {
    window.print();
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('paymentProofModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}

// Cerrar modal con la X
document.querySelector('.close').onclick = function() {
    document.getElementById('paymentProofModal').style.display = 'none';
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

</script>