
<link rel="stylesheet" href="public/css/style-admin-sales.css">

<?php
// 🔒 Función para verificar pedidos bloqueados en la vista de administrador
function displayBlockedOrderIndicator($order) {
    if (hasRejectedPayment($order['id'])) {
        $rejectionReason = getLastRejectionReason($order['id']);
        ?>
        <div class="blocked-order-indicator">
            <div class="blocked-badge">
                <img src="public/icons/advertencia.png" alt="Bloqueado" class="blocked-icon">
                <span class="blocked-text">BLOQUEADO</span>
            </div>
            <div class="blocked-tooltip">
                <h4>🚫 Pedido Bloqueado por Pago Rechazado</h4>
                <p><strong>Motivo:</strong> <?php echo htmlspecialchars($rejectionReason ?? 'No especificado'); ?></p>
                <p><strong>Acción requerida:</strong> El cliente debe subir un nuevo comprobante válido</p>
                <small>Todas las operaciones están suspendidas hasta nueva aprobación</small>
            </div>
        </div>
        <?php
    }
}
?>

<div class="sales-management">
    <div class="management-header">
        <h1>Gestión de Ventas</h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=dashboard" class="btn-back">
                <img src="public/icons/cancelar.png" alt="Volver">
                Volver al Dashboard
            </a>
            <button onclick="exportSalesData()" class="btn-export">
                <img src="/handhelhearts/public/icons/exportar.png" alt="Exportar">
                Exportar Datos
            </button>
        </div>
    </div>

    <!-- Alertas de pagos pendientes -->
    <?php if (!empty($pendingPayments)): ?>
    <div class="pending-payments-alert">
        <div class="alert-header">
            <img src="public/icons/advertencia.png" alt="Alerta">
            <h3>Pagos Pendientes de Verificación</h3>
            <span class="count-badge"><?php echo count($pendingPayments); ?></span>
        </div>
        <div class="pending-payments-list">
            <?php foreach (array_slice($pendingPayments, 0, 3) as $payment): ?>
            <div class="pending-payment-item">
                <div class="payment-info">
                    <strong>Orden #<?php echo str_pad($payment['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                    <span class="customer"><?php echo htmlspecialchars($payment['customer_name']); ?></span>
                    <span class="amount">$<?php echo number_format($payment['total_amount'], 0); ?></span>
                    <span class="time">
                        <?php if (!empty($payment['payment_uploaded_at'])): ?>
                            Subido <?php echo date('d/m/Y H:i', strtotime($payment['payment_uploaded_at'])); ?>
                        <?php else: ?>
                            Fecha no disponible
                        <?php endif; ?>
                    </span>
                </div>
                <div class="payment-actions">
                    <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $payment['id']; ?>" 
                       class="btn-view-payment">
                        <img src="public/icons/ojo.png" alt="Ver">
                        Verificar
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (count($pendingPayments) > 3): ?>
            <div class="show-more">
                <a href="#" onclick="toggleAllPendingPayments()">
                    Ver todos los <?php echo count($pendingPayments); ?> pagos pendientes
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filtros de búsqueda -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="salesManagement">
            
            <div class="form-row">
                    <div class="form-group">
                        <label for="status">Estado</label>
                        <select id="status" name="status">
                            <option value="all" <?php echo ($status ?? 'all') == 'all' ? 'selected' : ''; ?>>Todos los Estados</option>
                            <option value="pending" <?php echo ($status ?? '') == 'pending' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="assigned" <?php echo ($status ?? '') == 'assigned' ? 'selected' : ''; ?>>Asignado (Sin Pago)</option>
                            <option value="paid" <?php echo ($status ?? '') == 'paid' ? 'selected' : ''; ?>>Pago Verificado (Sin Empleado)</option>
                            <option value="ready" <?php echo ($status ?? '') == 'ready' ? 'selected' : ''; ?>>Listo para Diseño</option>
                            <option value="designing" <?php echo ($status ?? '') == 'designing' ? 'selected' : ''; ?>>En Diseño</option>
                            <option value="manufacturing" <?php echo ($status ?? '') == 'manufacturing' ? 'selected' : ''; ?>>En Producción</option>
                            <option value="finished" <?php echo ($status ?? '') == 'finished' ? 'selected' : ''; ?>>Terminado</option>
                            <option value="shipped" <?php echo ($status ?? '') == 'shipped' ? 'selected' : ''; ?>>Enviado</option>
                            <option value="delivered" <?php echo ($status ?? '') == 'delivered' ? 'selected' : ''; ?>>Entregado</option>
                        </select>
                    </div>
                                    <div class="form-group">
                    <label for="start_date">Fecha de Inicio</label>
                    <input type="date" id="start_date" name="start_date" 
                           value="<?php echo $_GET['start_date'] ?? date('Y-m-01'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_date">Fecha de Fin</label>
                    <input type="date" id="end_date" name="end_date" 
                           value="<?php echo $_GET['end_date'] ?? date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="employee_id">Empleado</label>
                    <select id="employee_id" name="employee_id">
                        <option value="all">Todos los Empleados</option>
                        <?php foreach ($employees as $employee): ?>
                        <option value="<?php echo $employee['id']; ?>" 
                                <?php echo ($employeeId ?? '') == $employee['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="search">Buscar</label>
                    <input type="text" id="search" name="search" 
                           placeholder="Cliente, orden #..."
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-filter">
                        <img src="public/icons/filtrar.png" alt="Filtrar">
                        Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Estadísticas de ventas -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/hacer-un-pedido.png" alt="Pedidos">
            </div>
            <div class="stat-info">
                <h3><?php echo $salesStats['total_orders'] ?? 0; ?></h3>
                <p>Total de Pedidos</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/tarjeta-de-credito.png" alt="Ingresos">
            </div>
            <div class="stat-info">
                <h3>$<?php echo number_format($salesStats['total_revenue'] ?? 0, 0); ?></h3>
                <p>Ingresos Totales</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/celebracion.png" alt="Promedio">
            </div>
            <div class="stat-info">
                <h3>$<?php echo number_format($salesStats['average_order'] ?? 0, 0); ?></h3>
                <p>Pedido Promedio</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/entrega-de-pedidos.png" alt="Completados">
            </div>
            <div class="stat-info">
                <h3><?php echo $salesStats['completed_orders'] ?? 0; ?></h3>
                <p>Pedidos Completados</p>
            </div>
        </div>
    </div>

    <!-- Lista de ventas mejorada -->
<div class="sales-list">
    <div class="sales-header">
        <h2>
            <img src="public/icons/ventas.png" alt="Ventas" class="section-icon">
            Ventas del Período
        </h2>
        
        <!-- Controles de la tabla -->
        <div class="table-controls">
            <div class="search-box">
                <input type="text" id="searchOrders" placeholder="Buscar por cliente o ID..." onkeyup="filterOrders()">
                <img src="public/icons/search-icon.png" alt="Buscar">
            </div>
            
            <div class="filter-buttons">
                <button class="filter-btn" onclick="filterByStatus('all')" data-status="all">
                    📋 Todos
                </button>
                <button class="filter-btn filter-blocked-orders" onclick="toggleBlockedOrdersFilter()">
                    🚫 Ver Solo Bloqueados
                </button>
                <button class="filter-btn" onclick="filterByStatus('pending')" data-status="pending">
                    ⏳ Pendientes
                </button>
                <button class="filter-btn" onclick="filterByStatus('ready')" data-status="ready">
                    ✅ Listos
                </button>
                <button class="filter-btn" onclick="filterByStatus('delivered')" data-status="delivered">
                    📦 Entregados
                </button>
            </div>
        </div>
    </div>
    
    <?php if (!empty($sales)): ?>
        <div class="table-container">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th class="col-id">
                            <span>ID</span>
                            <img src="public/icons/papel.png" alt="ID" class="th-icon">
                        </th>
                        <th class="col-customer">
                            <span>Cliente</span>
                            <img src="public/icons/usuario.png" alt="Cliente" class="th-icon">
                        </th>
                        <th class="col-employee">
                            <span>Empleado</span>
                            <img src="public/icons/empleado.png" alt="Empleado" class="th-icon">
                        </th>
                        <th class="col-amount">
                            <span>Monto</span>
                            <img src="public/icons/tarjeta-de-credito.png" alt="Monto" class="th-icon">
                        </th>
                        <th class="col-status">
                            <span>Estado</span>
                            <img src="public/icons/controlar.png" alt="Estado" class="th-icon">
                        </th>
                        <th class="col-payment">
                            <span>Pago</span>
                            <img src="public/icons/marca-de-verificacion.png" alt="Pago" class="th-icon">
                        </th>
                        <th class="col-date">
                            <span>Fecha</span>
                            <img src="public/icons/papel.png" alt="Fecha" class="th-icon">
                        </th>
                        <th class="col-actions">
                            <span>Acciones</span>
                            <img src="public/icons/llave-inglesa.png" alt="Acciones" class="th-icon">
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $sale): ?>
                        <?php $isBlocked = hasRejectedPayment($sale['id']); ?>
                        <tr class="order-row <?php echo $isBlocked ? 'blocked-order' : ''; ?>" 
                            data-status="<?php echo $sale['status']; ?>" 
                            data-customer="<?php echo strtolower(htmlspecialchars($sale['customer_name'] ?? '')); ?>"
                            data-order-id="<?php echo $sale['id']; ?>">
                            
                            <!-- ID del Pedido -->
                            <td class="col-id">
                                <div class="order-id-container">
                                    <span class="order-number">#<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                    <?php if ($isBlocked): ?>
                                        <?php displayBlockedOrderIndicator($sale); ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <!-- Cliente -->
                            <td class="col-customer">
                                <div class="customer-info">
                                    <div class="customer-main">
                                        <strong class="customer-name">
                                            <?php echo htmlspecialchars($sale['customer_name'] ?? 'Cliente eliminado'); ?>
                                        </strong>
                                        <small class="customer-username">
                                            @<?php echo htmlspecialchars($sale['customer_username'] ?? 'N/A'); ?>
                                        </small>
                                    </div>
                                    
                                    <?php if ($isBlocked): ?>
                                        <div class="customer-blocked-notice">
                                            <img src="public/icons/advertencia.png" alt="Atención">
                                            <small>⚠️ Requiere nuevo comprobante</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <!-- Empleado -->
                            <td class="col-employee">
                                <?php if ($sale['employee_name']): ?>
                                    <div class="employee-assigned">
                                        <img src="public/icons/empleado.png" alt="Empleado" class="employee-icon">
                                        <span><?php echo htmlspecialchars($sale['employee_name']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="employee-unassigned">
                                        <img src="public/icons/usuario.png" alt="Sin asignar" class="employee-icon">
                                        <span>Sin asignar</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Monto -->
                            <td class="col-amount">
                                <div class="amount-container">
                                    <strong class="amount-value">$<?php echo number_format($sale['total_amount'], 0); ?></strong>
                                    <?php if (!empty($sale['discount_amount']) && $sale['discount_amount'] > 0): ?>
                                        <small class="discount-info">
                                            <img src="public/icons/celebracion.png" alt="Descuento">
                                            Desc: $<?php echo number_format($sale['discount_amount'], 0); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <!-- Estado -->
                            <td class="col-status">
                                <?php 
                                $statusLabels = [
                                    'pending' => 'Pendiente',
                                    'assigned' => 'Asignado',
                                    'paid' => 'Pago Verificado',
                                    'ready' => 'Listo para Diseño',
                                    'designing' => 'En Diseño',
                                    'manufacturing' => 'En Producción',
                                    'finished' => 'Terminado',
                                    'shipped' => 'Enviado',
                                    'delivered' => 'Entregado'
                                ];
                                ?>
                                <span class="status-badge <?php echo $sale['status']; ?> <?php echo $isBlocked ? 'blocked' : ''; ?>">
                                    <?php if ($isBlocked): ?>
                                        <img src="public/icons/advertencia.png" alt="Bloqueado" class="status-icon">
                                        🚫 Bloqueado (<?php echo $statusLabels[$sale['status']] ?? $sale['status']; ?>)
                                    <?php else: ?>
                                        <?php echo $statusLabels[$sale['status']] ?? ucfirst($sale['status']); ?>
                                    <?php endif; ?>
                                </span>
                            </td>
                            
                            <!-- Estado del Pago -->
                            <td class="col-payment">
                                <?php if ($sale['payment_status']): ?>
                                    <span class="payment-status <?php echo $sale['payment_status']; ?>">
                                        <?php 
                                        $paymentLabels = [
                                            'pending' => '⏳ Pendiente',
                                            'verified' => '✅ Verificado',
                                            'rejected' => '❌ Rechazado'
                                        ];
                                        echo $paymentLabels[$sale['payment_status']] ?? ucfirst($sale['payment_status']);
                                        ?>
                                    </span>
                                <?php else: ?>
                                    <span class="payment-status none">
                                        <img src="public/icons/advertencia.png" alt="Sin comprobante">
                                        Sin comprobante
                                    </span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Fecha -->
                            <td class="col-date">
                                <div class="date-info">
                                    <strong><?php echo date('d/m/Y', strtotime($sale['created_at'])); ?></strong>
                                    <small><?php echo date('H:i', strtotime($sale['created_at'])); ?></small>
                                </div>
                            </td>
                            
                            <!-- Acciones -->
                            <td class="col-actions">
                                <?php if ($isBlocked): ?>
                                    <!-- Acciones para pedidos bloqueados -->
                                    <div class="blocked-actions">
                                        <div class="blocked-action-notice">
                                            <img src="public/icons/advertencia.png" alt="Bloqueado">
                                            <span>🚫 Acciones limitadas</span>
                                        </div>
                                        <div class="action-buttons limited">
                                            <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $sale['id']; ?>" 
                                               class="btn-view-proof priority" title="Ver comprobante rechazado">
                                                <img src="public/icons/ojo.png" alt="Ver">
                                                <span>Ver Comprobante</span>
                                            </a>
                                            <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $sale['id']; ?>" 
                                               class="btn-view" title="Ver detalles">
                                                <img src="public/icons/expediente.png" alt="Ver">
                                                <span>Detalles</span>
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Acciones normales -->
                                    <div class="action-buttons">
                                        <a href="index.php?controller=admin&action=orderDetailsViewer&order_id=<?php echo $sale['id']; ?>" 
                                           class="btn-view" title="Ver detalles completos">
                                            <img src="public/icons/ojo.png" alt="Ver">
                                        </a>
                                        
                                        <?php if ($sale['payment_status'] === 'pending'): ?>
                                            <a href="index.php?controller=admin&action=paymentProofViewer&order_id=<?php echo $sale['id']; ?>" 
                                               class="btn-payment" title="Verificar pago">
                                                <img src="public/icons/tarjeta-de-credito.png" alt="Pago">
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ((!isset($sale['assigned_employee_id']) || !$sale['assigned_employee_id']) && $sale['payment_status'] === 'verified'): ?>
                                            <button onclick="showAssignModal(<?php echo $sale['id']; ?>)" 
                                                    class="btn-assign" title="Asignar empleado">
                                                <img src="public/icons/empleado.png" alt="Asignar">
                                            </button>
                                        <?php endif; ?>
                                        
                                        <div class="dropdown">
                                            <button class="btn-more" onclick="toggleDropdown(this)" title="Más opciones">
                                                <img src="public/icons/masoptions.png" alt="Más">
                                            </button>
                                            <div class="dropdown-content">
                                                <a href="index.php?controller=admin&action=orderHistoryViewer&order_id=<?php echo $sale['id']; ?>">
                                                    <img src="public/icons/expediente.png" alt="Historial">
                                                    Ver Historial
                                                </a>
                                                <a href="#" onclick="sendEmailToCustomer(<?php echo $sale['id']; ?>)">
                                                    <img src="public/icons/correo-electronico.png" alt="Email">
                                                    Enviar Email
                                                </a>
                                                <a href="#" onclick="generateInvoice(<?php echo $sale['id']; ?>)">
                                                    <img src="public/icons/folleto.png" alt="Factura">
                                                    Generar Factura
                                                </a>
                                                <?php if ($sale['status'] !== 'delivered'): ?>
                                                    <a href="#" onclick="updateOrderStatus(<?php echo $sale['id']; ?>)">
                                                        <img src="public/icons/marca-de-verificacion.png" alt="Actualizar">
                                                        Actualizar Estado
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Resumen de la tabla -->
        <div class="table-summary">
            <div class="summary-stats">
                <div class="stat-item">
                    <span class="stat-label">Total de pedidos:</span>
                    <span class="stat-value" id="totalOrders"><?php echo count($sales); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Pedidos bloqueados:</span>
                    <span class="stat-value blocked" id="blockedOrders">
                        <?php echo count(array_filter($sales, function($sale) { return hasRejectedPayment($sale['id']); })); ?>
                    </span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Ingresos totales:</span>
                    <span class="stat-value">$<?php echo number_format(array_sum(array_column($sales, 'total_amount')), 0); ?></span>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <div class="empty-state">
            <img src="public/icons/ventas.png" alt="Sin ventas" class="empty-icon">
            <h3>No hay ventas en el período seleccionado</h3>
            <p>Ajusta los filtros de fecha para ver más resultados.</p>
            <button onclick="resetFilters()" class="btn-reset-filters">
                <img src="public/icons/marca-de-verificacion.png" alt="Reset">
                Restablecer Filtros
            </button>
        </div>
    <?php endif; ?>
</div>

    <!-- Modal para verificación de pagos -->
    <div id="paymentVerificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Verificar Pago</h3>
                <span class="close" onclick="closePaymentModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="paymentVerificationForm" method="POST" action="index.php?controller=admin&action=processPaymentVerification">
                    <input type="hidden" id="modal_order_id" name="order_id">
                    
                    <div class="payment-proof-preview">
                        <img id="proof_image" src="" alt="Comprobante de pago" style="max-width: 100%; height: auto;">
                    </div>
                    
                    <div class="verification-actions">
                        <button type="button" class="btn-approve" onclick="submitPaymentAction('approve')">
                            <img src="public/icons/marca-de-verificacion.png" alt="Aprobar">
                            Aprobar Pago
                        </button>
                        
                        <button type="button" class="btn-reject" onclick="showRejectionForm()">
                            <img src="public/icons/cancelar.png" alt="Rechazar">
                            Rechazar Pago
                        </button>
                    </div>
                    
                    <div id="rejectionForm" style="display: none;">
                        <div class="form-group">
                            <label for="rejection_reason">Razón del rechazo:</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" 
                                      placeholder="Especifica por qué se rechaza este comprobante..."></textarea>
                        </div>
                        <button type="button" class="btn-confirm-reject" onclick="submitPaymentAction('reject')">
                            Confirmar Rechazo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<style>
/* Estilos mejorados para la tabla de ventas */
.sales-list {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    overflow: hidden;
    margin: 20px 0;
}

.sales-header {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.sales-header h2 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0;
    font-size: 1.8rem;
}

.section-icon {
    width: 32px;
    height: 32px;
    filter: brightness(0) invert(1);
}

.table-controls {
    display: flex;
    gap: 20px;
    align-items: center;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    display: flex;
    align-items: center;
}

.search-box input {
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.3);
    border-radius: 25px;
    padding: 10px 15px 10px 40px;
    color: white;
    font-size: 14px;
    min-width: 250px;
    transition: all 0.3s ease;
}

.search-box input::placeholder {
    color: rgba(255,255,255,0.8);
}

.search-box input:focus {
    background: rgba(255,255,255,0.3);
    border-color: rgba(255,255,255,0.6);
    outline: none;
}

.search-box img {
    position: absolute;
    left: 12px;
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
    opacity: 0.8;
}

.filter-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.3);
    color: white;
    padding: 8px 16px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.filter-btn:hover, .filter-btn.active {
    background: rgba(255,255,255,0.3);
    border-color: rgba(255,255,255,0.6);
    transform: translateY(-2px);
}

.filter-blocked-orders {
    background: rgba(244, 67, 54, 0.8) !important;
    border-color: rgba(244, 67, 54, 0.9) !important;
}

.filter-blocked-orders:hover, .filter-blocked-orders.active {
    background: rgba(244, 67, 54, 1) !important;
    border-color: #f44336 !important;
}

/* Tabla mejorada */
.table-container {
    overflow-x: auto;
    max-height: 70vh;
    overflow-y: auto;
}

.sales-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.sales-table thead {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    position: sticky;
    top: 0;
    z-index: 10;
}

.sales-table th {
    padding: 15px 12px;
    text-align: left;
    font-weight: 600;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    white-space: nowrap;
}

.sales-table th span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.th-icon {
    width: 16px;
    height: 16px;
    opacity: 0.7;
}

/* Columnas específicas */
.col-id { width: 8%; min-width: 100px; }
.col-customer { width: 20%; min-width: 180px; }
.col-employee { width: 15%; min-width: 140px; }
.col-amount { width: 12%; min-width: 100px; }
.col-status { width: 15%; min-width: 140px; }
.col-payment { width: 12%; min-width: 120px; }
.col-date { width: 10%; min-width: 90px; }
.col-actions { width: 8%; min-width: 120px; }

/* Filas de la tabla */
.sales-table tbody tr {
    border-bottom: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.sales-table tbody tr:hover {
    background-color: #f8f9fa;
    transform: translateX(3px);
}

.sales-table td {
    padding: 15px 12px;
    vertical-align: middle;
}

/* Pedidos bloqueados */
.blocked-order {
    background: linear-gradient(135deg, #ffebee 0%, #fff 100%) !important;
    border-left: 4px solid #f44336 !important;
    position: relative;
}

.blocked-order::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #f44336 0%, #d32f2f 100%);
}

/* ID del Pedido */
.order-id-container {
    display: flex;
    align-items: center;
    gap: 10px;
}

.order-number {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    color: #495057;
    font-size: 14px;
}

/* Indicador de bloqueo */
.blocked-order-indicator {
    position: relative;
    display: inline-block;
}

.blocked-badge {
    display: flex;
    align-items: center;
    gap: 4px;
    background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
    color: white;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 9px;
    font-weight: bold;
    cursor: help;
    animation: blockPulse 2s infinite;
}

.blocked-icon {
    width: 10px;
    height: 10px;
    filter: brightness(0) invert(1);
}

.blocked-text {
    font-size: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.blocked-tooltip {
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    border: 2px solid #f44336;
    border-radius: 8px;
    padding: 15px;
    box-shadow: 0 8px 25px rgba(244, 67, 54, 0.3);
    z-index: 100;
    min-width: 300px;
    display: none;
}

.blocked-order-indicator:hover .blocked-tooltip {
    display: block;
}

.blocked-tooltip h4 {
    color: #d32f2f;
    margin: 0 0 10px 0;
    font-size: 13px;
}

.blocked-tooltip p {
    margin: 5px 0;
    font-size: 12px;
    color: #5d4037;
}

.blocked-tooltip small {
    color: #757575;
    font-style: italic;
}

/* Información del cliente */
.customer-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.customer-main {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.customer-name {
    color: #495057;
    font-size: 14px;
}

.customer-username {
    color: #6c757d;
    font-size: 12px;
    font-style: italic;
}

.customer-blocked-notice {
    display: flex;
    align-items: center;
    gap: 5px;
    background: rgba(244, 67, 54, 0.1);
    padding: 3px 8px;
    border-radius: 10px;
    border: 1px solid rgba(244, 67, 54, 0.3);
}

.customer-blocked-notice img {
    width: 12px;
    height: 12px;
}

.customer-blocked-notice small {
    color: #d32f2f;
    font-weight: 600;
    font-size: 10px;
}

/* Empleado */
.employee-assigned, .employee-unassigned {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    border-radius: 8px;
}

.employee-assigned {
    background: rgba(76, 175, 80, 0.1);
    border: 1px solid rgba(76, 175, 80, 0.3);
    color: #2e7d32;
}

.employee-unassigned {
    background: rgba(158, 158, 158, 0.1);
    border: 1px solid rgba(158, 158, 158, 0.3);
    color: #616161;
}

.employee-icon {
    width: 14px;
    height: 14px;
}

/* Monto */
.amount-container {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.amount-value {
    color: #2e7d32;
    font-size: 15px;
    font-weight: bold;
}

.discount-info {
    display: flex;
    align-items: center;
    gap: 4px;
    color: #ff9800;
    font-size: 11px;
}

.discount-info img {
    width: 12px;
    height: 12px;
}

/* Estados */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.status-badge.pending { background: #fff3cd; color: #856404; }
.status-badge.assigned { background: #cce5ff; color: #0056b3; }
.status-badge.paid { background: #d4edda; color: #155724; }
.status-badge.ready { background: #d1ecf1; color: #0c5460; }
.status-badge.designing { background: #e2e3e5; color: #383d41; }
.status-badge.manufacturing { background: #ffeaa7; color: #b7950b; }
.status-badge.finished { background: #a8e6cf; color: #27ae60; }
.status-badge.shipped { background: #74b9ff; color: #0984e3; }
.status-badge.delivered { background: #00b894; color: white; }

.status-badge.blocked {
    background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%) !important;
    color: white !important;
    position: relative;
    animation: blockPulse 2s infinite;
}

.status-icon {
    width: 14px;
    height: 14px;
    filter: brightness(0) invert(1);
}

/* Estados de pago */
.payment-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}

.payment-status.pending { background: #fff3cd; color: #856404; }
.payment-status.verified { background: #d4edda; color: #155724; }
.payment-status.rejected { background: #f8d7da; color: #721c24; }
.payment-status.none { background: #e2e3e5; color: #6c757d; }

.payment-status img {
    width: 12px;
    height: 12px;
}

/* Fecha */
.date-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    text-align: center;
}

.date-info strong {
    color: #495057;
    font-size: 13px;
}

.date-info small {
    color: #6c757d;
    font-size: 11px;
}

/* Acciones */
.action-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
}

.action-buttons.limited {
    flex-direction: column;
    gap: 5px;
}

.btn-view, .btn-payment, .btn-assign, .btn-more {
    background: #007bff;
    border: none;
    border-radius: 6px;
    padding: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-view { background: #17a2b8; }
.btn-payment { background: #28a745; }
.btn-assign { background: #ffc107; }
.btn-more { background: #6c757d; }

.btn-view:hover { background: #138496; transform: scale(1.1); }
.btn-payment:hover { background: #218838; transform: scale(1.1); }
.btn-assign:hover { background: #e0a800; transform: scale(1.1); }
.btn-more:hover { background: #5a6268; transform: scale(1.1); }

.btn-view img, .btn-payment img, .btn-assign img, .btn-more img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Acciones para pedidos bloqueados */
.blocked-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: center;
}

.blocked-action-notice {
    display: flex;
    align-items: center;
    gap: 5px;
    background: #ffcdd2;
    color: #d32f2f;
    padding: 4px 8px;
    border-radius: 8px;
    font-size: 10px;
    font-weight: bold;
    text-align: center;
}

.blocked-action-notice img {
    width: 12px;
    height: 12px;
}

.btn-view-proof.priority {
    background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
    color: white;
    padding: 6px 12px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(255, 152, 0, 0.3);
}

.btn-view-proof.priority:hover {
    background: linear-gradient(135deg, #f57c00 0%, #ef6c00 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(255, 152, 0, 0.4);
    color: white;
}

.btn-view-proof.priority img {
    width: 14px;
    height: 14px;
    filter: brightness(0) invert(1);
}

/* Dropdown */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-content {
    display: none;
    position: absolute;
    right: 0;
    background-color: white;
    min-width: 180px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.2);
    border-radius: 8px;
    z-index: 1000;
    border: 1px solid #dee2e6;
}

.dropdown-content a {
    color: #495057;
    padding: 10px 15px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    transition: all 0.3s ease;
}

.dropdown-content a:hover {
    background-color: #f8f9fa;
    color: #007bff;
}

.dropdown-content a img {
    width: 16px;
    height: 16px;
}

.dropdown.show .dropdown-content {
    display: block;
}

/* Resumen de la tabla */
.table-summary {
    background: #f8f9fa;
    padding: 20px;
    border-top: 1px solid #dee2e6;
}

.summary-stats {
    display: flex;
    gap: 30px;
    justify-content: center;
    flex-wrap: wrap;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
}

.stat-label {
    color: #6c757d;
    font-size: 13px;
    font-weight: 500;
}

.stat-value {
    color: #495057;
    font-size: 18px;
    font-weight: bold;
}

.stat-value.blocked {
    color: #f44336;
}

/* Estado vacío */
.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 60px 20px;
    text-align: center;
    color: #6c757d;
}

.empty-icon {
    width: 80px;
    height: 80px;
    opacity: 0.5;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin: 0 0 15px 0;
    color: #495057;
}

.empty-state p {
    margin: 0 0 25px 0;
    max-width: 400px;
    line-height: 1.5;
}

.btn-reset-filters {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.btn-reset-filters:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.4);
}

.btn-reset-filters img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Animaciones */
@keyframes blockPulse {
    0%, 100% { 
        box-shadow: 0 0 5px rgba(244, 67, 54, 0.4);
        transform: scale(1);
    }
    50% { 
        box-shadow: 0 0 15px rgba(244, 67, 54, 0.6);
        transform: scale(1.02);
    }
}

/* Responsive */
@media (max-width: 1200px) {
    .sales-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .table-controls {
        justify-content: center;
    }
    
    .search-box input {
        min-width: 200px;
    }
}

@media (max-width: 768px) {
    .sales-table {
        font-size: 12px;
    }
    
    .sales-table th,
    .sales-table td {
        padding: 10px 8px;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
    
    .filter-buttons {
        justify-content: center;
    }
    
    .summary-stats {
        flex-direction: column;
        gap: 15px;
    }
    
    .blocked-tooltip {
        min-width: 250px;
        right: 0;
        left: auto;
    }
}

@media (max-width: 576px) {
    .sales-header {
        padding: 20px 15px;
    }
    
    .sales-header h2 {
        font-size: 1.5rem;
    }
    
    .search-box input {
        min-width: 180px;
    }
    
    .table-container {
        font-size: 11px;
    }
    
    .col-customer,
    .col-employee {
        min-width: 120px;
    }
}
</style>

<script>
// JavaScript para funcionalidad de la página
function toggleDropdown(button) {
    const dropdown = button.parentElement;
    const content = dropdown.querySelector('.dropdown-content');
    
    // Cerrar otros dropdowns
    document.querySelectorAll('.dropdown-content').forEach(other => {
        if (other !== content) {
            other.style.display = 'none';
        }
    });
    
    // Toggle actual dropdown
    content.style.display = content.style.display === 'block' ? 'none' : 'block';
}

// Función para asignar empleado
function assignEmployeeToOrder(orderId) {
    // Crear modal dinámico para seleccionar empleado
    const employeeModal = `
        <div id="employeeModal" class="modal" style="display: block;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Asignar Empleado a la Orden</h3>
                    <span class="close" onclick="closeEmployeeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <form id="assignEmployeeForm" method="POST" action="index.php?controller=admin&action=assignEmployeeToOrder">
                        <input type="hidden" name="order_id" value="${orderId}">
                        <div class="form-group">
                            <label for="employee_select">Seleccionar Empleado:</label>
                            <select id="employee_select" name="employee_id" required>
                                <option value="">-- Seleccionar empleado --</option>
                                <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo $employee['id']; ?>">
                                    <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                                    (<?php echo ucfirst($employee['department']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn-cancel" onclick="closeEmployeeModal()">Cancelar</button>
                            <button type="submit" class="btn-primary">Asignar Empleado</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', employeeModal);
}

function closeEmployeeModal() {
    const modal = document.getElementById('employeeModal');
    if (modal) {
        modal.remove();
    }
}


function verifyPayment(orderId, imageUrl) {
    document.getElementById('modal_order_id').value = orderId;
    document.getElementById('proof_image').src = imageUrl;
    document.getElementById('paymentVerificationModal').style.display = 'block';
}

function closePaymentModal() {
    document.getElementById('paymentVerificationModal').style.display = 'none';
    document.getElementById('rejectionForm').style.display = 'none';
}

function showRejectionForm() {
    document.getElementById('rejectionForm').style.display = 'block';
}

function submitPaymentAction(action) {
    const form = document.getElementById('paymentVerificationForm');
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'action';
    input.value = action;
    form.appendChild(input);
    form.submit();
}

function exportSalesData() {
    const params = new URLSearchParams(window.location.search);
    params.set('controller', 'admin');
    params.set('action', 'exportSalesData');
    window.location.href = 'index.php?' + params.toString();
}

function sendEmailToCustomer(orderId) {
    if (confirm('¿Enviar email de actualización al cliente?')) {
        fetch('index.php?controller=admin&action=sendCustomerEmail', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'order_id=' + orderId
        }).then(response => response.json())
          .then(data => {
              alert(data.message);
          });
    }
}

// JavaScript para filtrar pedidos bloqueados
function toggleBlockedOrdersFilter() {
    const rows = document.querySelectorAll('.order-row');
    const filterBtn = document.querySelector('.filter-blocked-orders');
    const isActive = filterBtn.classList.contains('active');
    
    if (isActive) {
        // Mostrar todos
        rows.forEach(row => row.style.display = '');
        filterBtn.classList.remove('active');
        filterBtn.textContent = '🚫 Ver Solo Bloqueados';
    } else {
        // Mostrar solo bloqueados
        rows.forEach(row => {
            if (row.classList.contains('blocked-order')) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        filterBtn.classList.add('active');
        filterBtn.textContent = '👁️ Ver Todos';
    }
}

// JavaScript para funcionalidades de la tabla
document.addEventListener('DOMContentLoaded', function() {
    initializeTableFeatures();
});

// Agregar botón de filtro al panel de controles
document.addEventListener('DOMContentLoaded', function() {
    const controlsPanel = document.querySelector('.filters-section') || document.querySelector('.sales-controls');
    if (controlsPanel) {
        const filterBtn = document.createElement('button');
        filterBtn.className = 'filter-blocked-orders';
        filterBtn.textContent = '🚫 Ver Solo Bloqueados';
        filterBtn.onclick = toggleBlockedOrdersFilter;
        controlsPanel.appendChild(filterBtn);
    }
});

function generateInvoice(orderId) {
    window.open('index.php?controller=admin&action=generateInvoice&order_id=' + orderId, '_blank');
}

function updateOrderStatus(orderId) {
    const newStatus = prompt('Nuevo estado (pending, paid, designing, manufacturing, finished, shipped, delivered):');
    if (newStatus) {
        fetch('index.php?controller=admin&action=updateOrderStatus', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'order_id=' + orderId + '&status=' + newStatus
        }).then(response => response.json())
          .then(data => {
              alert(data.message);
              if (data.success) location.reload();
          });
    }
}

function toggleAllPendingPayments() {
    const hiddenItems = document.querySelectorAll('.pending-payment-item.hidden');
    hiddenItems.forEach(item => item.classList.remove('hidden'));
    event.target.style.display = 'none';
}

// Cerrar dropdowns al hacer clic fuera
document.addEventListener('click', function(event) {
    if (!event.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-content').forEach(dropdown => {
            dropdown.style.display = 'none';
        });
    }
});

function initializeTableFeatures() {
    // Cerrar dropdowns al hacer clic fuera
    document.addEventListener('click', function(event) {
        if (!event.target.matches('.btn-more')) {
            closeAllDropdowns();
        }
    });
}

// Búsqueda en tiempo real
function filterOrders() {
    const searchTerm = document.getElementById('searchOrders').value.toLowerCase();
    const rows = document.querySelectorAll('.order-row');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const customerName = row.dataset.customer || '';
        const orderId = row.dataset.orderId || '';
        
        if (customerName.includes(searchTerm) || orderId.includes(searchTerm)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    updateVisibleCount(visibleCount);
}

// Filtrar por estado
function filterByStatus(status) {
    const rows = document.querySelectorAll('.order-row');
    const filterBtns = document.querySelectorAll('.filter-btn[data-status]');
    let visibleCount = 0;
    
    // Actualizar botones activos
    filterBtns.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.status === status) {
            btn.classList.add('active');
        }
    });
    
    rows.forEach(row => {
        if (status === 'all' || row.dataset.status === status) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    updateVisibleCount(visibleCount);
}

// Filtrar pedidos bloqueados
function toggleBlockedOrdersFilter() {
    const rows = document.querySelectorAll('.order-row');
    const filterBtn = document.querySelector('.filter-blocked-orders');
    const isActive = filterBtn.classList.contains('active');
    let visibleCount = 0;
    
    // Desactivar otros filtros
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    if (isActive) {
        // Mostrar todos
        rows.forEach(row => {
            row.style.display = '';
            visibleCount++;
        });
        filterBtn.classList.remove('active');
        filterBtn.textContent = '🚫 Ver Solo Bloqueados';
    } else {
        // Mostrar solo bloqueados
        rows.forEach(row => {
            if (row.classList.contains('blocked-order')) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        filterBtn.classList.add('active');
        filterBtn.textContent = '👁️ Ver Todos';
    }
    
    updateVisibleCount(visibleCount);
}

// Actualizar contadores
function updateVisibleCount(count) {
    const totalElement = document.getElementById('totalOrders');
    if (totalElement) {
        totalElement.textContent = count;
    }
}

// Dropdown funcionalidad
function toggleDropdown(button) {
    closeAllDropdowns();
    button.parentNode.classList.toggle('show');
}

function closeAllDropdowns() {
    document.querySelectorAll('.dropdown').forEach(dropdown => {
        dropdown.classList.remove('show');
    });
}

// Restablecer filtros
function resetFilters() {
    document.getElementById('searchOrders').value = '';
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector('.filter-btn[data-status="all"]').classList.add('active');
    
    document.querySelectorAll('.order-row').forEach(row => {
        row.style.display = '';
    });
    
    updateVisibleCount(document.querySelectorAll('.order-row').length);
}

// Funcionalidades específicas (implementar según necesidades)
function showAssignModal(orderId) {
    // Implementar modal de asignación
    console.log('Asignar empleado a orden:', orderId);
}

function sendEmailToCustomer(orderId) {
    // Implementar envío de email
    console.log('Enviar email para orden:', orderId);
}

function generateInvoice(orderId) {
    // Implementar generación de factura
    console.log('Generar factura para orden:', orderId);
}

function updateOrderStatus(orderId) {
    // Implementar actualización de estado
    console.log('Actualizar estado de orden:', orderId);
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('paymentVerificationModal');
    if (event.target === modal) {
        closePaymentModal();
    }
}
</script>