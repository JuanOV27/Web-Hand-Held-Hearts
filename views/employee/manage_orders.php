<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<link rel="stylesheet" href="public/css/style-employee.css">

<div class="employee-orders-management">
    <!-- Header de la gestión de pedidos -->
    <div class="orders-header">
        <div class="header-left">
            <h1>
                <img src="public/icons/hacer-un-pedido.png" alt="Gestión de pedidos" class="page-icon">
                Gestión de pedidos
            </h1>
            <p>Listado de pedidos</p>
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
            <input type="hidden" name="action" value="manageOrders">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="status">Estado del Pedido</label>
                    <select id="status" name="status">
                        <option value="all" <?php echo ($status ?? 'all') === 'all' ? 'selected' : ''; ?>>Todos los estados</option>
                        <option value="assigned" <?php echo ($status ?? '') === 'assigned' ? 'selected' : ''; ?>>Asignado</option>
                        <option value="payment_verified" <?php echo ($status ?? '') === 'payment_verified' ? 'selected' : ''; ?>>Pago Verificado</option>
                        <option value="design" <?php echo ($status ?? '') === 'design' ? 'selected' : ''; ?>>Diseño</option>
                        <option value="creation" <?php echo ($status ?? '') === 'creation' ? 'selected' : ''; ?>>Creación</option>
                        <option value="finishing" <?php echo ($status ?? '') === 'finishing' ? 'selected' : ''; ?>>Terminación</option>
                        <option value="shipping" <?php echo ($status ?? '') === 'shipping' ? 'selected' : ''; ?>>Envío</option>
                        <option value="completed" <?php echo ($status ?? '') === 'completed' ? 'selected' : ''; ?>>Completado</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_from">Fecha Desde</label>
                    <input type="date" id="date_from" name="date_from" 
                           value="<?php echo $_GET['date_from'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_to">Fecha Hasta</label>
                    <input type="date" id="date_to" name="date_to" 
                           value="<?php echo $_GET['date_to'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-apply-filter">
                        Aplicar Filtros
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Contenido principal -->
    <div class="orders-content">
        <!-- Panel de pedidos disponibles -->
        <?php if (!empty($availableOrders)): ?>
        <div class="available-orders-panel">
            <div class="panel-header">
                <h3>
                    <img src="public/icons/agregar-producto.png" alt="Disponibles">
                    Pedidos Disponibles para Asignar
                </h3>
                <span class="badge-count"><?php echo count($availableOrders); ?></span>
            </div>
            
            <div class="available-orders-grid">
                <?php foreach ($availableOrders as $order): ?>
                    <div class="available-order-card">
                        <div class="order-header">
                            <span class="order-id">#<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></span>
                            <span class="order-amount">$<?php echo number_format($order['total_amount'], 0); ?></span>
                        </div>
                        
                        <div class="order-info">
                            <p class="customer-name">
                                <img src="public/icons/usuario.png" alt="Cliente">
                                <?php echo htmlspecialchars($order['customer_name']); ?>
                            </p>
                            <p class="order-date">
                                <img src="public/icons/campana.png" alt="Fecha">
                                <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                            </p>
                        </div>
                        
                        <div class="order-actions">
                            <form method="POST" action="index.php?controller=employee&action=assignOrder" 
                                  onsubmit="return confirm('¿Estás seguro de que quieres asignarte este pedido?');">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn-assign">
                                    <img src="public/icons/agregar-usuario.png" alt="Asignar">
                                    Asignarme este pedido
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Panel de mis pedidos asignados -->
        <div class="assigned-orders-panel">
            <div class="panel-header">
                <h3>
                    <img src="public/icons/controlar.png" alt="Mis pedidos">
                    Mis Pedidos Asignados
                </h3>
                <span class="badge-count"><?php echo count($orders ?? []); ?></span>
            </div>

            <?php if (!empty($orders)): ?>
                <div class="orders-table-container">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>ID Pedido</th>
                                <th>Cliente</th>
                                <th>Monto</th>
                                <th>Estado</th>
                                <th>Fecha Asignación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr class="order-row" data-status="<?php echo $order['status']; ?>">
                                    <td class="order-id-cell">
                                        #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    
                                    <td class="customer-cell">
                                        <div class="customer-info">
                                            <img src="public/icons/usuario.png" alt="Cliente" class="customer-avatar">
                                            <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="amount-cell">
                                        $<?php echo number_format($order['total_amount'], 0); ?>
                                    </td>
                                    
                                    <td class="status-cell">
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
                                    </td>
                                    
                                    <td class="date-cell">
                                        <?php echo date('d/m/Y H:i', strtotime($order['assigned_at'] ?? $order['created_at'])); ?>
                                    </td>
                                    
                                    <td class="actions-cell">
                                        <div class="action-buttons">
                                            <a href="index.php?controller=employee&action=viewOrder&id=<?php echo $order['id']; ?>" 
                                               class="btn-action btn-view" title="Ver detalles">
                                                <img src="public/icons/ojo.png" alt="Ver">
                                            </a>
                                            
                                            <?php if (in_array($order['status'], ['assigned', 'design', 'creation', 'finishing', 'shipping'])): ?>
                                                <button class="btn-action btn-update" 
                                                        onclick="openStatusModal(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')"
                                                        title="Actualizar estado">
                                                    <img src="public/icons/boton-editar.png" alt="Editar">
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <img src="public/icons/hacer-un-pedido.png" alt="Sin pedidos">
                    <h3>No tienes pedidos asignados</h3>
                    <p>Los pedidos que te asignes aparecerán aquí. Revisa la sección de pedidos disponibles.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para actualizar estado -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Actualizar Estado del Pedido</h3>
            <button class="btn-close-modal" onclick="closeStatusModal()">
                <img src="public/icons/cancelar.png" alt="Cerrar">
            </button>
        </div>
        
        <form id="statusForm" method="POST" action="index.php?controller=employee&action=updateOrderStatus">
            <input type="hidden" id="modalOrderId" name="order_id">
            
            <div class="form-group">
                <label for="modalStatus">Nuevo Estado</label>
                <select id="modalStatus" name="status" required>
                    <option value="">Seleccionar estado</option>
                    <option value="design">Diseño</option>
                    <option value="creation">Creación</option>
                    <option value="finishing">Terminación</option>
                    <option value="shipping">Envío</option>
                    <option value="completed">Completado</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="modalNotes">Notas (opcional)</label>
                <textarea id="modalNotes" name="notes" rows="3" 
                         placeholder="Agregar comentarios sobre la actualización..."></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeStatusModal()">
                    Cancelar
                </button>
                <button type="submit" class="btn-primary">
                    Actualizar Estado
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Overlay del modal -->
<div id="modalOverlay" class="modal-overlay" onclick="closeStatusModal()"></div>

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
        // Solo refrescar si no hay modales abiertos
        if (!document.getElementById('statusModal').classList.contains('active')) {
            location.reload();
        }
    }, 30000);
});

// Funciones del modal
function openStatusModal(orderId, currentStatus) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalStatus').value = '';
    document.getElementById('modalNotes').value = '';
    
    // Mostrar modal
    document.getElementById('statusModal').classList.add('active');
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('active');
    document.getElementById('modalOverlay').classList.remove('active');
    document.body.style.overflow = 'auto';
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeStatusModal();
    }
});
</script>

<style>
/* Estilos adicionales para la gestión de pedidos */
.employee-orders-management {
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.orders-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: linear-gradient(135deg, var(--employee-primary) 0%, #7b2cbf 100%);
    color: white;
    padding: 25px;
    border-radius: var(--border-radius-lg);
}

.header-left h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0;
    font-size: 28px;
}

.page-icon {
    width: 40px;
    height: 40px;
    filter: brightness(0) invert(1);
}

.header-left p {
    margin: 5px 0 0 55px;
    opacity: 0.9;
}

.header-actions {
    display: flex;
    gap: 15px;
}

.btn-back, .btn-filter {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    background-color: rgba(255,255,255,0.2);
    color: white;
    text-decoration: none;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-back:hover, .btn-filter:hover {
    background-color: rgba(255,255,255,0.3);
    text-decoration: none;
    color: white;
}

.btn-back img, .btn-filter img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

/* Panel de filtros */
.filters-panel {
    background-color: var(--bg-white);
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
    display: none;
}

.filters-panel.active {
    display: block;
}

.filters-form .form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    align-items: end;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--text-dark);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius);
    font-size: 14px;
}

.btn-apply-filter {
    background-color: var(--employee-primary);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    font-weight: 500;
}

/* Pedidos disponibles */
.available-orders-panel {
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: var(--shadow);
    border-left: 5px solid var(--employee-secondary);
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--border-light);
}

.panel-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    color: var(--text-dark);
}

.panel-header img {
    width: 24px;
    height: 24px;
}

.badge-count {
    background-color: var(--employee-primary);
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.available-orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.available-order-card {
    background-color: var(--bg-light);
    border-radius: var(--border-radius);
    padding: 20px;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.available-order-card:hover {
    border-color: var(--employee-secondary);
    box-shadow: var(--shadow);
    transform: translateY(-3px);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.order-id {
    font-weight: bold;
    color: var(--employee-primary);
    font-size: 16px;
}

.order-amount {
    font-size: 18px;
    font-weight: bold;
    color: var(--employee-success);
}

.order-info p {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 8px 0;
    font-size: 14px;
    color: var(--text-muted);
}

.order-info img {
    width: 16px;
    height: 16px;
}

.btn-assign {
    width: 100%;
    background: linear-gradient(135deg, var(--employee-secondary) 0%, #f9c23c 100%);
    color: var(--text-dark);
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.btn-assign:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(248, 213, 42, 0.4);
}

.btn-assign img {
    width: 20px;
    height: 20px;
}

/* Tabla de pedidos asignados */
.assigned-orders-panel {
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    padding: 25px;
    box-shadow: var(--shadow);
}

.orders-table-container {
    overflow-x: auto;
}

.orders-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.orders-table th,
.orders-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid var(--border-light);
}

.orders-table th {
    background-color: var(--bg-light);
    font-weight: 600;
    color: var(--text-dark);
}

.customer-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.customer-avatar {
    width: 24px;
    height: 24px;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-action {
    padding: 8px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: all 0.3s ease;
    background-color: var(--bg-light);
}

.btn-action:hover {
    transform: scale(1.1);
}

.btn-view:hover {
    background-color: var(--employee-primary);
}

.btn-update:hover {
    background-color: var(--employee-secondary);
}

.btn-action img {
    width: 16px;
    height: 16px;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: white;
    border-radius: var(--border-radius-lg);
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    z-index: 1001;
    width: 90%;
    max-width: 500px;
}

.modal.active {
    display: block;
}

.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    z-index: 1000;
}

.modal-overlay.active {
    display: block;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid var(--border-light);
}

.modal-header h3 {
    margin: 0;
    color: var(--text-dark);
}

.btn-close-modal {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    border-radius: var(--border-radius);
}

.btn-close-modal:hover {
    background-color: var(--bg-light);
}

.btn-close-modal img {
    width: 20px;
    height: 20px;
}

.modal-content form {
    padding: 25px;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 25px;
}

.btn-secondary {
    background-color: var(--bg-light);
    color: var(--text-dark);
    padding: 12px 24px;
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius);
    cursor: pointer;
}

.btn-primary {
    background-color: var(--employee-primary);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
}

textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius);
    resize: vertical;
    font-family: inherit;
}
</style>