<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<link rel="stylesheet" href="public/css/style-catalog.css">

<div class="user-orders-container">
    <!-- Header de la página -->
    <div class="orders-header">
        <div class="header-content">
            <h1>
                <img src="public/icons/hacer-un-pedido.png" alt="Mis pedidos" class="page-icon">
                Mis Pedidos
            </h1>
            <p>Aquí puedes ver el estado y detalles de todos tus pedidos</p>
        </div>
        
        <div class="header-stats">
            <div class="stat-item">
                <span class="stat-number"><?php echo $userStats['total_orders']; ?></span>
                <span class="stat-label">Total Pedidos</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">$<?php echo number_format($userStats['total_spent'], 0); ?></span>
                <span class="stat-label">Total Gastado</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">$<?php echo number_format($userStats['avg_order'], 0); ?></span>
                <span class="stat-label">Promedio por Pedido</span>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="user">
            <input type="hidden" name="action" value="orders">
            
            <div class="filter-group">
                <label for="status">Estado del Pedido</label>
                <select id="status" name="status" onchange="this.form.submit()">
                    <option value="all" <?php echo ($status === 'all') ? 'selected' : ''; ?>>Todos los estados</option>
                    <option value="pending" <?php echo ($status === 'pending') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="assigned" <?php echo ($status === 'assigned') ? 'selected' : ''; ?>>Asignado</option>
                    <option value="payment_verified" <?php echo ($status === 'payment_verified') ? 'selected' : ''; ?>>Pago Verificado</option>
                    <option value="design" <?php echo ($status === 'design') ? 'selected' : ''; ?>>Diseño</option>
                    <option value="creation" <?php echo ($status === 'creation') ? 'selected' : ''; ?>>Creación</option>
                    <option value="finishing" <?php echo ($status === 'finishing') ? 'selected' : ''; ?>>Terminación</option>
                    <option value="shipping" <?php echo ($status === 'shipping') ? 'selected' : ''; ?>>Envío</option>
                    <option value="completed" <?php echo ($status === 'completed') ? 'selected' : ''; ?>>Completado</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Lista de pedidos -->
    <div class="orders-grid">
        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header-card">
                        <div class="order-id">
                            <h3>Pedido #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></h3>
                            <span class="order-date"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></span>
                        </div>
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

                    <div class="order-info">
                        <div class="info-row">
                            <span class="label">Total:</span>
                            <span class="value amount">$<?php echo number_format($order['total_amount'], 0); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="label">Productos:</span>
                            <span class="value"><?php echo $order['item_count']; ?> artículo(s)</span>
                        </div>
                        
                        <?php if ($order['employee_name']): ?>
                            <div class="info-row">
                                <span class="label">Empleado asignado:</span>
                                <span class="value employee-name">
                                    <img src="public/icons/empleado.png" alt="Empleado" class="inline-icon">
                                    <?php echo htmlspecialchars($order['employee_name']); ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order['shipping_address'])): ?>
                            <div class="info-row">
                                <span class="label">Dirección:</span>
                                <span class="value"><?php echo htmlspecialchars($order['shipping_address']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Barra de progreso del pedido -->
                    <div class="progress-section">
                        <div class="progress-bar">
                            <?php 
                            $progressSteps = ['pending', 'assigned', 'payment_verified', 'design', 'creation', 'finishing', 'shipping', 'completed'];
                            $currentStep = array_search($order['status'], $progressSteps);
                            $progress = $currentStep !== false ? (($currentStep + 1) / count($progressSteps)) * 100 : 0;
                            ?>
                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <div class="progress-label">
                            Progreso: <?php echo round($progress); ?>%
                        </div>
                    </div>

                    <div class="order-actions">
                        <a href="index.php?controller=user&action=viewOrder&id=<?php echo $order['id']; ?>" 
                           class="btn-view-order">
                            <img src="public/icons/ojo.png" alt="Ver">
                            Ver Detalles
                        </a>
                        
                        <?php if (in_array($order['status'], ['assigned', 'design', 'creation', 'finishing', 'shipping'])): ?>
                            <button class="btn-chat" onclick="openQuickChat(<?php echo $order['id']; ?>)">
                                <img src="public/icons/bot-conversacional.png" alt="Chat">
                                Chat
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-content">
                    <img src="public/icons/hacer-un-pedido.png" alt="Sin pedidos" class="empty-icon">
                    <h3>No tienes pedidos aún</h3>
                    <p>¡Explora nuestro catálogo y realiza tu primer pedido!</p>
                    <a href="index.php?controller=product&action=catalog" class="btn-primary">
                        Ver Catálogo
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Paginación -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?controller=user&action=orders&status=<?php echo $status; ?>&page=<?php echo $page - 1; ?>" 
                   class="pagination-btn">
                    ← Anterior
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?controller=user&action=orders&status=<?php echo $status; ?>&page=<?php echo $i; ?>" 
                   class="pagination-btn <?php echo ($i === $page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?controller=user&action=orders&status=<?php echo $status; ?>&page=<?php echo $page + 1; ?>" 
                   class="pagination-btn">
                    Siguiente →
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal de chat rápido -->
<div id="quickChatModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Chat Rápido</h3>
            <button class="modal-close" onclick="closeQuickChat()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="quickChatMessages" class="quick-chat-messages"></div>
            <div class="quick-chat-input">
                <textarea id="quickChatText" placeholder="Escribe tu mensaje..." rows="2"></textarea>
                <button onclick="sendQuickMessage()" class="btn-send-quick">
                    <img src="public/icons/enviar.png" alt="Enviar">
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para la página de pedidos del usuario */
.user-orders-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.orders-header {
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
    margin: 0 0 10px 0;
    font-size: 2.5rem;
}

.page-icon {
    width: 40px;
    height: 40px;
    filter: brightness(0) invert(1);
}

.header-content p {
    margin: 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.header-stats {
    display: flex;
    gap: 30px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

/* Filtros */
.filters-section {
    margin-bottom: 25px;
    padding: 20px;
    background-color: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.filters-form {
    display: flex;
    gap: 20px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.filter-group label {
    font-weight: 600;
    color: #333;
}

.filter-group select {
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background-color: white;
    cursor: pointer;
}

/* Grid de pedidos */
.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.order-card {
    background-color: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border: 1px solid #f0f0f0;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.order-header-card {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f5f5f5;
}

.order-id h3 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1.3rem;
}

.order-date {
    color: #666;
    font-size: 0.9rem;
}

.status-badge {
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-badge.pending { background-color: #ffd93d; color: #8a6914; }
.status-badge.assigned { background-color: #a8e6cf; color: #2d5a3d; }
.status-badge.payment_verified { background-color: #88d8b0; color: #1d4e3a; }
.status-badge.design { background-color: #ffaaa5; color: #8b2635; }
.status-badge.creation { background-color: #ff8b94; color: #8b2635; }
.status-badge.finishing { background-color: #b4a7d6; color: #4a3f6b; }
.status-badge.shipping { background-color: #87ceeb; color: #2c5f7a; }
.status-badge.completed { background-color: #90ee90; color: #2d5a2d; }

.order-info {
    margin-bottom: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    align-items: center;
}

.info-row .label {
    color: #666;
    font-weight: 500;
}

.info-row .value {
    color: #333;
    font-weight: 600;
}

.amount {
    color: #9b4dca;
    font-size: 1.2rem;
}

.employee-name {
    display: flex;
    align-items: center;
    gap: 5px;
}

.inline-icon {
    width: 16px;
    height: 16px;
}

/* Barra de progreso */
.progress-section {
    margin-bottom: 20px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background-color: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 8px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #9b4dca 0%, #c8aa39 100%);
    transition: width 0.3s ease;
}

.progress-label {
    text-align: center;
    font-size: 0.9rem;
    color: #666;
    font-weight: 500;
}

/* Acciones del pedido */
.order-actions {
    display: flex;
    gap: 12px;
}

.btn-view-order, .btn-chat {
    flex: 1;
    padding: 12px 15px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-view-order {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
}

.btn-view-order:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.4);
}

.btn-chat {
    background: linear-gradient(135deg, #c8aa39 0%, #f8d52a 100%);
    color: #333;
}

.btn-chat:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(200, 170, 57, 0.4);
}

.btn-view-order img, .btn-chat img {
    width: 16px;
    height: 16px;
}

.btn-view-order img {
    filter: brightness(0) invert(1);
}

/* Estado vacío */
.empty-state {
    grid-column: 1 / -1;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 400px;
}

.empty-content {
    text-align: center;
    max-width: 400px;
}

.empty-icon {
    width: 80px;
    height: 80px;
    opacity: 0.5;
    margin-bottom: 20px;
}

.empty-content h3 {
    margin-bottom: 15px;
    color: #333;
}

.empty-content p {
    color: #666;
    margin-bottom: 25px;
}

.btn-primary {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    padding: 15px 30px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    display: inline-block;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(155, 77, 202, 0.4);
}

/* Paginación */
.pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 30px;
}

.pagination-btn {
    padding: 10px 15px;
    background-color: white;
    color: #9b4dca;
    text-decoration: none;
    border-radius: 8px;
    border: 2px solid #9b4dca;
    transition: all 0.3s ease;
}

.pagination-btn:hover, .pagination-btn.active {
    background-color: #9b4dca;
    color: white;
}

/* Modal de chat rápido */
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 0;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 80vh;
    overflow: hidden;
}

.modal-header {
    padding: 20px;
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-close {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
}

.modal-body {
    padding: 20px;
    max-height: 60vh;
    overflow-y: auto;
}

.quick-chat-messages {
    min-height: 200px;
    max-height: 300px;
    overflow-y: auto;
    margin-bottom: 15px;
    padding: 15px;
    background-color: #f9f9f9;
    border-radius: 10px;
}

.quick-chat-input {
    display: flex;
    gap: 10px;
}

.quick-chat-input textarea {
    flex: 1;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    resize: none;
}

.btn-send-quick {
    background-color: #9b4dca;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-send-quick img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

/* Responsive */
@media (max-width: 768px) {
    .orders-header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }

    .header-stats {
        justify-content: center;
    }

    .orders-grid {
        grid-template-columns: 1fr;
    }

    .order-actions {
        flex-direction: column;
    }

    .info-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>

<script>
let currentOrderId = null;

function openQuickChat(orderId) {
    currentOrderId = orderId;
    document.getElementById('quickChatModal').style.display = 'block';
    loadChatMessages(orderId);
}

function closeQuickChat() {
    document.getElementById('quickChatModal').style.display = 'none';
    currentOrderId = null;
}

function loadChatMessages(orderId) {
    // Implementar carga de mensajes vía AJAX
    const messagesContainer = document.getElementById('quickChatMessages');
    messagesContainer.innerHTML = '<p style="text-align: center; color: #666;">Cargando mensajes...</p>';
    
    // Aquí iría la llamada AJAX para cargar mensajes
    // Por ahora mostramos un mensaje placeholder
    setTimeout(() => {
        messagesContainer.innerHTML = '<p style="text-align: center; color: #666;">No hay mensajes recientes. ¡Inicia la conversación!</p>';
    }, 1000);
}

function sendQuickMessage() {
    const textarea = document.getElementById('quickChatText');
    const message = textarea.value.trim();
    
    if (!message || !currentOrderId) {
        return;
    }
    
    // Implementar envío vía AJAX
    console.log('Enviando mensaje:', message, 'para pedido:', currentOrderId);
    
    // Limpiar textarea
    textarea.value = '';
    
    // Aquí iría la llamada AJAX para enviar el mensaje
    alert('Funcionalidad de chat en desarrollo. Tu mensaje: ' + message);
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('quickChatModal');
    if (event.target === modal) {
        closeQuickChat();
    }
}

// Auto-resize textarea
document.getElementById('quickChatText').addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = this.scrollHeight + 'px';
});

// Envío con Enter
document.getElementById('quickChatText').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendQuickMessage();
    }
});
</script>