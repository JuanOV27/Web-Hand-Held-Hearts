<?php
// 🔥 CORREGIDO: Verificaciones adicionales de seguridad
if (!isLoggedIn() || !isEmployee()) {
    setWarningMessage('Acceso denegado. Debe ser un empleado.');
    redirect('index.php?controller=user&action=login');
    exit();
}

// Renderizar mensajes del sistema
echo renderSystemMessages();

// 🔥 CORREGIDO: Verificar que las variables necesarias están definidas
$stats = $stats ?? ['assigned_orders' => 0, 'completed_orders' => 0, 'pending_orders' => 0];
$assignedOrders = $assignedOrders ?? [];
$systemMessages = $systemMessages ?? [];
$currentUser = $_SESSION['user'] ?? ['username' => 'Usuario'];
?>

<link rel="stylesheet" href="public/css/style-employee.css">

<div class="employee-dashboard">
    <!-- Header del Dashboard -->
    <div class="dashboard-header">
        <div class="employee-info">
            <div class="employee-avatar">
                <img src="public/icons/empleado.png" alt="Empleado">
            </div>
            <div class="employee-details">
                <h2>¡Bienvenido, <?php echo htmlspecialchars($currentUser['username']); ?>!</h2>
                <p class="employee-role">Empleado <?php echo htmlspecialchars($_SESSION['user']['department'] ?? 'general'); ?></p>
                <p class="current-date"><?php echo date('d/m/Y H:i'); ?></p>
            </div>
        </div>
        
        <div class="quick-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/hacer-un-pedido.png" alt="Pedidos">
                </div>
                <div class="stat-info">
                    <h3><?php echo intval($stats['assigned_orders']); ?></h3>
                    <p>Pedidos Asignados</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/celebracion.png" alt="Completados">
                </div>
                <div class="stat-info">
                    <h3><?php echo intval($stats['completed_orders']); ?></h3>
                    <p>Completados</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/entrega-de-pedidos.png" alt="Pendientes">
                </div>
                <div class="stat-info">
                    <h3><?php echo intval($stats['pending_orders']); ?></h3>
                    <p>En Proceso</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Menú Principal -->
    <div class="main-menu">
        <div class="menu-section">
            <h3>Módulo Operativo</h3>
            <div class="menu-buttons">
                <a href="index.php?controller=employee&action=manageOrders" class="menu-button orders-btn">
                    <div class="button-content">
                        <img src="public/icons/hacer-un-pedido.png" alt="Gestión pedidos">
                        <span>Gestión pedidos</span>
                    </div>
                </a>
                
                <a href="index.php?controller=employee&action=systemMessages" class="menu-button messages-btn">
                    <div class="button-content">
                        <img src="public/icons/mensaje.png" alt="Mensajes">
                        <span>Mensajes del sistema</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- Contenido Principal -->
    <div class="dashboard-content">
        <!-- Panel de Pedidos Asignados -->
        <div class="content-panel orders-panel">
            <div class="panel-header">
                <h3>Mis Pedidos Recientes</h3>
                <a href="index.php?controller=employee&action=manageOrders" class="view-all-btn">Ver todos</a>
            </div>
            
            <div class="orders-list">
                <?php if (!empty($assignedOrders)): ?>
                    <?php foreach (array_slice($assignedOrders, 0, 5) as $order): ?>
                        <div class="order-item" data-status="<?php echo htmlspecialchars($order['status'] ?? 'pending'); ?>">
                            <div class="order-info">
                                <div class="order-id">
                                    <strong>#<?php echo str_pad($order['id'] ?? 0, 8, '0', STR_PAD_LEFT); ?></strong>
                                </div>
                                <div class="order-details">
                                    <p class="customer-name"><?php echo htmlspecialchars($order['customer_name'] ?? 'Cliente desconocido'); ?></p>
                                    <p class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'] ?? 'now')); ?></p>
                                </div>
                            </div>
                            
                            <div class="order-status">
                                <span class="status-badge <?php echo htmlspecialchars($order['status'] ?? 'pending'); ?>">
                                    <?php 
                                    $statusLabels = [
                                        'pending' => 'Pendiente',
                                        'assigned' => 'Asignado',
                                        'paid' => 'Pagado',
                                        'designing' => 'Diseño',
                                        'manufacturing' => 'Creación',
                                        'finished' => 'Terminado',
                                        'shipped' => 'Enviado',
                                        'delivered' => 'Entregado'
                                    ];
                                    $currentStatus = $order['status'] ?? 'pending';
                                    echo $statusLabels[$currentStatus] ?? ucfirst($currentStatus);
                                    ?>
                                </span>
                            </div>
                            
                            <div class="order-actions">
                                <a href="index.php?controller=employee&action=viewOrder&id=<?php echo $order['id'] ?? 0; ?>" 
                                   class="btn-view-order" title="Ver detalles del pedido">
                                    <img src="public/icons/ojo.png" alt="Ver">
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <img src="public/icons/hacer-un-pedido.png" alt="Sin pedidos">
                        <p>No tienes pedidos asignados actualmente</p>
                        <a href="index.php?controller=employee&action=manageOrders" class="btn-primary">
                            Ver pedidos disponibles
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panel de Mensajes del Sistema -->
        <div class="content-panel messages-panel">
            <div class="panel-header">
                <h3>Mensajes del Sistema</h3>
                <a href="index.php?controller=employee&action=systemMessages" class="view-all-btn">Ver todos</a>
            </div>
            
            <div class="messages-list">
                <?php if (!empty($systemMessages)): ?>
                    <?php foreach (array_slice($systemMessages, 0, 4) as $message): ?>
                        <div class="message-item message-<?php echo htmlspecialchars($message['type'] ?? 'info'); ?>">
                            <div class="message-icon">
                                <?php
                                $icons = [
                                    'review' => 'buenos-comentarios.png',
                                    'order' => 'hacer-un-pedido.png',
                                    'stock' => 'bolsa-de-la-compra.png',
                                    'drop' => 'logotipo-de-dropbox.png',
                                    'system' => 'mensaje.png'
                                ];
                                $messageType = $message['type'] ?? 'system';
                                $icon = $icons[$messageType] ?? 'mensaje.png';
                                ?>
                                <img src="public/icons/<?php echo $icon; ?>" alt="<?php echo htmlspecialchars($messageType); ?>">
                            </div>
                            
                            <div class="message-content">
                                <h4><?php echo htmlspecialchars(substr($message['message'] ?? 'Sin mensaje', 0, 50)) . '...'; ?></h4>
                                <p><?php echo htmlspecialchars(substr($message['message'] ?? '', 0, 100)) . (strlen($message['message'] ?? '') > 100 ? '...' : ''); ?></p>
                                <span class="message-time"><?php echo date('d/m/Y H:i', strtotime($message['created_at'] ?? 'now')); ?></span>
                            </div>
                            
                            <div class="message-actions">
                                <button class="btn-view-message" data-message-id="<?php echo $message['id'] ?? 0; ?>" title="Ver mensaje">
                                    <img src="public/icons/ojo.png" alt="Ver">
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <img src="public/icons/mensaje.png" alt="Sin mensajes">
                        <p>No hay mensajes del sistema</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Guía de Procesos (Sidebar) -->
    <div class="process-guide">
        <h3>Guía de procesos</h3>
        
        <div class="process-steps">
            <div class="process-step" data-step="paid">
                <div class="step-indicator">
                    <img src="public/icons/marca-de-verificacion.png" alt="Verificación">
                </div>
                <div class="step-content">
                    <h4>Verificación de pago</h4>
                    <p>Se verifica que el pago haya sido recibido</p>
                    <small>Solo Administradores</small>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>

            <div class="process-step" data-step="designing">
                <div class="step-indicator">
                    <img src="public/icons/papel.png" alt="Diseño">
                </div>
                <div class="step-content">
                    <h4>Diseño</h4>
                    <p>Se verifica el diseño antes de la manufactura</p>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>

            <div class="process-step" data-step="manufacturing">
                <div class="step-indicator">
                    <img src="public/icons/llave-inglesa.png" alt="Creación">
                </div>
                <div class="step-content">
                    <h4>Creación</h4>
                    <p>Se hace el proceso de manufacturación del producto</p>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>

            <div class="process-step" data-step="finished">
                <div class="step-indicator">
                    <img src="public/icons/imagen.png" alt="Terminación">
                </div>
                <div class="step-content">
                    <h4>Terminación</h4>
                    <p>Se le muestra al cliente cómo quedó el producto</p>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>

            <div class="process-step" data-step="shipped">
                <div class="step-indicator">
                    <img src="public/icons/entrega-de-pedidos.png" alt="Envío">
                </div>
                <div class="step-content">
                    <h4>Envío</h4>
                    <p>Se realizan todos los trámites para el envío</p>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>

            <div class="process-step" data-step="delivered">
                <div class="step-indicator">
                    <img src="public/icons/celebracion.png" alt="Completado">
                </div>
                <div class="step-content">
                    <h4>Pedido Entregado</h4>
                    <p>Se verifica que el usuario haya recibido su pedido</p>
                </div>
                <div class="step-status">
                    <input type="checkbox" disabled>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts específicos del dashboard -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 🔥 CORREGIDO: Manejo de errores mejorado
    
    // Funcionalidad para ver mensajes
    document.querySelectorAll('.btn-view-message').forEach(button => {
        button.addEventListener('click', function() {
            const messageId = this.dataset.messageId;
            if (messageId && messageId !== '0') {
                // Aquí puedes implementar un modal o redirigir
                window.location.href = `index.php?controller=employee&action=systemMessages#message-${messageId}`;
            } else {
                console.warn('ID de mensaje no válido');
            }
        });
    });

    // Actualizar estados en tiempo real (opcional)
    let updateInterval;
    
    function startRealTimeUpdates() {
        updateInterval = setInterval(function() {
            // Implementar WebSocket o AJAX para actualizar estados
            console.log('Actualizando datos...');
            // fetch('index.php?controller=employee&action=getUpdates')...
        }, 30000); // 30 segundos
    }
    
    function stopRealTimeUpdates() {
        if (updateInterval) {
            clearInterval(updateInterval);
        }
    }
    
    // Iniciar actualizaciones solo si hay pedidos
    const hasOrders = document.querySelectorAll('.order-item').length > 0;
    if (hasOrders) {
        startRealTimeUpdates();
    }
    
    // Limpiar al salir de la página
    window.addEventListener('beforeunload', stopRealTimeUpdates);
    
    // Debug: Mostrar información en consola
    console.log('Dashboard de empleado cargado correctamente');
    console.log('Estadísticas:', <?php echo json_encode($stats); ?>);
    console.log('Pedidos asignados:', <?php echo count($assignedOrders); ?>);
    console.log('Mensajes del sistema:', <?php echo count($systemMessages); ?>);
});
</script>

<!-- Estilos adicionales si es necesario -->
<style>
/* Asegurar que los elementos se vean correctamente */
.employee-dashboard {
    min-height: 100vh;
    padding: 20px;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-state img {
    width: 64px;
    opacity: 0.5;
    margin-bottom: 16px;
}

.order-item, .message-item {
    transition: all 0.3s ease;
}

.order-item:hover, .message-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.btn-view-order, .btn-view-message {
    transition: all 0.3s ease;
}

.btn-view-order:hover, .btn-view-message:hover {
    transform: scale(1.1);
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard-header {
        flex-direction: column;
        text-align: center;
    }
    
    .quick-stats {
        width: 100%;
        margin-top: 20px;
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .process-guide {
        order: -1;
        margin-bottom: 20px;
    }
}
</style>