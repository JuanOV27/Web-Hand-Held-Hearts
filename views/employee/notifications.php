<?php
/**
 * Vista de Notificaciones para Empleados
 * Archivo: views/employee/notifications.php
 */
?>

<div class="employee-content">
    <div class="employee-header">
        <h1>
            <i class="fas fa-bell"></i>
            Mis Notificaciones
        </h1>
        <div class="header-actions">
            <a href="index.php?controller=employee&action=notificationDashboard" class="btn btn-info">
                <i class="fas fa-chart-bar"></i> Dashboard
            </a>
            <a href="index.php?controller=employee&action=notificationSettings" class="btn btn-secondary">
                <i class="fas fa-cog"></i> Configuraciones
            </a>
        </div>
    </div>

    <!-- Estadísticas rápidas del empleado -->
    <div class="notification-stats-cards">
        <div class="stats-grid">
            <div class="stat-card urgent">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['unread'] ?></h3>
                    <p>Sin leer</p>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['today'] ?? 0 ?></h3>
                    <p>Hoy</p>
                </div>
            </div>
            
            <div class="stat-card employee">
                <div class="stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($stats['by_type'] ?? []) ?></h3>
                    <p>Tipos activos</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['total'] ?></h3>
                    <p>Total</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen de notificaciones por tipo (solo si hay no leídas) -->
    <?php if (!empty($stats['by_type'])): ?>
        <div class="notification-summary">
            <h3>Resumen por Tipo</h3>
            <div class="type-summary-grid">
                <?php foreach ($stats['by_type'] as $typeStats): ?>
                    <div class="type-summary-card">
                        <div class="type-icon">
                            <?php
                            switch($typeStats['type']) {
                                case 'order_assigned':
                                    echo '<i class="fas fa-clipboard-list" style="color: #3b82f6;"></i>';
                                    break;
                                case 'new_message':
                                    echo '<i class="fas fa-comments" style="color: #10b981;"></i>';
                                    break;
                                case 'payment_update':
                                    echo '<i class="fas fa-credit-card" style="color: #f59e0b;"></i>';
                                    break;
                                case 'deadline_reminder':
                                    echo '<i class="fas fa-clock" style="color: #ef4444;"></i>';
                                    break;
                                case 'commission_update':
                                    echo '<i class="fas fa-dollar-sign" style="color: #10b981;"></i>';
                                    break;
                                default:
                                    echo '<i class="fas fa-info-circle" style="color: #6366f1;"></i>';
                            }
                            ?>
                        </div>
                        <div class="type-content">
                            <span class="type-count"><?= $typeStats['count'] ?></span>
                            <span class="type-name"><?= ucfirst(str_replace('_', ' ', $typeStats['type'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filtros y acciones -->
    <div class="notification-controls">
        <div class="filters-section">
            <form method="GET" action="index.php" class="notification-filters">
                <input type="hidden" name="controller" value="employee">
                <input type="hidden" name="action" value="notifications">
                
                <div class="filter-group">
                    <label for="filter">Estado:</label>
                    <select name="filter" id="filter" onchange="this.form.submit()">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Todas</option>
                        <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Sin leer</option>
                        <option value="read" <?= $filter === 'read' ? 'selected' : '' ?>>Leídas</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="type">Tipo:</label>
                    <select name="type" id="type" onchange="this.form.submit()">
                        <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>Todos los tipos</option>
                        <?php foreach ($availableTypes as $availableType): ?>
                            <option value="<?= htmlspecialchars($availableType) ?>" 
                                    <?= $type === $availableType ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $availableType)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="button" onclick="refreshNotifications()" class="btn btn-outline-primary">
                    <i class="fas fa-sync-alt"></i> Actualizar
                </button>
            </form>
        </div>
        
        <div class="actions-section">
            <?php if ($stats['unread'] > 0): ?>
                <button onclick="markAllAsReadConfirm()" class="btn btn-success">
                    <i class="fas fa-check-double"></i> Marcar todas como leídas
                </button>
            <?php endif; ?>
            
            <a href="index.php?controller=employee&action=dashboard" class="btn btn-primary">
                <i class="fas fa-tachometer-alt"></i> Ir al Panel
            </a>
        </div>
    </div>

    <!-- Lista de notificaciones -->
    <div class="notifications-container">
        <?php if (empty($notifications)): ?>
            <div class="no-notifications-found">
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>No hay notificaciones</h3>
                    <p>No se encontraron notificaciones con los filtros seleccionados.</p>
                    <a href="index.php?controller=employee&action=notifications" class="btn btn-primary">
                        Ver todas las notificaciones
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="notifications-list">
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-card employee-card <?= $notification['read_at'] ? 'read' : 'unread' ?>" 
                         data-id="<?= $notification['id'] ?>"
                         onclick="handleNotificationClick(<?= $notification['id'] ?>, '<?= $notification['action_url'] ?? '' ?>')">
                        
                        <div class="notification-indicator">
                            <?php if (!$notification['read_at']): ?>
                                <div class="unread-dot"></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-icon">
                            <?php
                            $iconClass = 'fas fa-info-circle';
                            $iconColor = '#6366f1';
                            
                            switch($notification['type']) {
                                case 'order_assigned':
                                    $iconClass = 'fas fa-clipboard-list';
                                    $iconColor = '#3b82f6';
                                    break;
                                case 'new_message':
                                    $iconClass = 'fas fa-comments';
                                    $iconColor = '#10b981';
                                    break;
                                case 'payment_update':
                                    $iconClass = 'fas fa-credit-card';
                                    $iconColor = '#f59e0b';
                                    break;
                                case 'deadline_reminder':
                                    $iconClass = 'fas fa-clock';
                                    $iconColor = '#ef4444';
                                    break;
                                case 'commission_update':
                                    $iconClass = 'fas fa-dollar-sign';
                                    $iconColor = '#10b981';
                                    break;
                                case 'system_alert':
                                    $iconClass = 'fas fa-exclamation-triangle';
                                    $iconColor = '#f59e0b';
                                    break;
                                case 'success':
                                    $iconClass = 'fas fa-check-circle';
                                    $iconColor = '#10b981';
                                    break;
                                case 'error':
                                    $iconClass = 'fas fa-times-circle';
                                    $iconColor = '#ef4444';
                                    break;
                            }
                            ?>
                            <i class="<?= $iconClass ?>" style="color: <?= $iconColor ?>"></i>
                        </div>
                        
                        <div class="notification-content">
                            <div class="notification-header">
                                <h4 class="notification-title"><?= htmlspecialchars($notification['title']) ?></h4>
                                <div class="notification-meta">
                                    <span class="notification-type employee-type"><?= ucfirst(str_replace('_', ' ', $notification['type'])) ?></span>
                                    <span class="notification-time"><?= timeAgo($notification['created_at']) ?></span>
                                </div>
                            </div>
                            
                            <p class="notification-message"><?= htmlspecialchars($notification['message']) ?></p>
                            
                            <?php if ($notification['action_url']): ?>
                                <div class="notification-action">
                                    <small class="text-muted">
                                        <i class="fas fa-external-link-alt"></i> Hacer clic para ver detalles
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-actions">
                            <?php if (!$notification['read_at']): ?>
                                <button class="action-btn mark-read" 
                                        onclick="event.stopPropagation(); markSingleAsRead(<?= $notification['id'] ?>)"
                                        title="Marcar como leída">
                                    <i class="fas fa-check"></i>
                                </button>
                            <?php endif; ?>
                            
                            <button class="action-btn delete" 
                                    onclick="event.stopPropagation(); deleteNotification(<?= $notification['id'] ?>)"
                                    title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Paginación -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav aria-label="Navegación de notificaciones">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?controller=employee&action=notifications&page=<?= $page - 1 ?>&filter=<?= $filter ?>&type=<?= $type ?>">
                                        <i class="fas fa-chevron-left"></i> Anterior
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            ?>
                            
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?controller=employee&action=notifications&page=<?= $i ?>&filter=<?= $filter ?>&type=<?= $type ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?controller=employee&action=notifications&page=<?= $page + 1 ?>&filter=<?= $filter ?>&type=<?= $type ?>">
                                        Siguiente <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    
                    <div class="pagination-info">
                        Mostrando <?= ($page - 1) * 20 + 1 ?> - <?= min($page * 20, $total) ?> de <?= $total ?> notificaciones
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Estilos CSS específicos para empleados -->
<style>
.employee-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 2rem;
}

.employee-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.employee-header h1 {
    color: #1e40af;
    margin: 0;
    font-size: 1.8rem;
    font-weight: 600;
}

.employee-header h1 i {
    margin-right: 0.5rem;
    color: #3b82f6;
}

.header-actions {
    display: flex;
    gap: 0.5rem;
}

.stat-card.employee {
    border-left: 4px solid #1e40af;
}

.stat-card.employee .stat-icon {
    background: #dbeafe;
    color: #1e40af;
}

.notification-summary {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.notification-summary h3 {
    margin: 0 0 1rem 0;
    color: #1e40af;
    font-size: 1.2rem;
}

.type-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
}

.type-summary-card {
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    transition: all 0.3s ease;
}

.type-summary-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.type-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.type-content {
    display: flex;
    flex-direction: column;
}

.type-count {
    font-size: 1.5rem;
    font-weight: bold;
    color: #1f2937;
}

.type-name {
    font-size: 0.8rem;
    color: #6b7280;
    font-weight: 500;
}

.notification-card.employee-card {
    border-left: 4px solid #3b82f6;
}

.notification-card.employee-card.unread {
    border-left: 4px solid #1e40af;
    background: linear-gradient(135deg, #fefefe 0%, #f0f9ff 100%);
}

.notification-type.employee-type {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1e40af;
}

/* Estilos específicos por tipo de notificación */
.notification-card[data-type="order_assigned"] {
    border-left-color: #3b82f6;
}

.notification-card[data-type="new_message"] {
    border-left-color: #10b981;
}

.notification-card[data-type="payment_update"] {
    border-left-color: #f59e0b;
}

.notification-card[data-type="deadline_reminder"] {
    border-left-color: #ef4444;
}

.notification-card[data-type="commission_update"] {
    border-left-color: #10b981;
}

/* Botones específicos del empleado */
.btn-employee {
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-employee:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Responsive para empleados */
@media (max-width: 768px) {
    .employee-content {
        padding: 1rem;
    }
    
    .employee-header {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .header-actions {
        justify-content: center;
    }
    
    .type-summary-grid {
        grid-template-columns: 1fr;
    }
}

/* Animaciones para empleados */
@keyframes employeeSlideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.notification-card.employee-card {
    animation: employeeSlideIn 0.3s ease-out;
}

/* Estados de prioridad para empleados */
.notification-card.high-priority {
    border-left-width: 6px;
    border-left-color: #ef4444;
    background: linear-gradient(135deg, #fef2f2, #fee2e2);
}

.notification-card.medium-priority {
    border-left-color: #f59e0b;
}

.notification-card.low-priority {
    border-left-color: #10b981;
}
</style>

<!-- JavaScript específico para empleados -->
<script>
// Manejar clic en notificación (empleado)
function handleNotificationClick(notificationId, actionUrl) {
    // Marcar como leída
    markSingleAsRead(notificationId);
    
    // Redirigir si hay URL
    if (actionUrl && actionUrl.trim() !== '') {
        setTimeout(() => {
            window.location.href = actionUrl;
        }, 300);
    }
}

// Marcar una notificación como leída (empleado)
function markSingleAsRead(notificationId) {
    fetch('index.php?controller=employee&action=markNotificationRead', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${notificationId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notificationElement = document.querySelector(`[data-id="${notificationId}"]`);
            if (notificationElement) {
                notificationElement.classList.remove('unread');
                notificationElement.classList.add('read');
                
                const dot = notificationElement.querySelector('.unread-dot');
                if (dot) {
                    dot.remove();
                }
                
                const markReadBtn = notificationElement.querySelector('.mark-read');
                if (markReadBtn) {
                    markReadBtn.remove();
                }
            }
            
            // Actualizar contador global si existe
            updateNotificationCountDisplay();
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Marcar todas como leídas con confirmación (empleado)
function markAllAsReadConfirm() {
    if (confirm('¿Marcar todas las notificaciones como leídas?')) {
        fetch('index.php?controller=employee&action=markAllNotificationsRead', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al marcar las notificaciones');
        });
    }
}

// Eliminar notificación (empleado)
function deleteNotification(notificationId) {
    if (confirm('¿Eliminar esta notificación?')) {
        fetch('index.php?controller=employee&action=deleteNotification', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `notification_id=${notificationId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const notificationElement = document.querySelector(`[data-id="${notificationId}"]`);
                if (notificationElement) {
                    notificationElement.style.animation = 'fadeOut 0.3s ease-out';
                    setTimeout(() => {
                        notificationElement.remove();
                        updateNotificationCountDisplay();
                    }, 300);
                }
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al eliminar la notificación');
        });
    }
}

// Actualizar notificaciones
function refreshNotifications() {
    location.reload();
}

// Actualizar contador de notificaciones en la UI
function updateNotificationCountDisplay() {
    const unreadCount = document.querySelectorAll('.notification-card.unread').length;
    
    // Actualizar badge en navbar si existe
    const navBadges = document.querySelectorAll('.notification-mini-badge, .mobile-notification-badge');
    navBadges.forEach(badge => {
        if (unreadCount > 0) {
            badge.textContent = unreadCount;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    });
    
    // Actualizar estadísticas en la página
    const unreadStat = document.querySelector('.stat-card.urgent .stat-content h3');
    if (unreadStat) {
        unreadStat.textContent = unreadCount;
    }
}

// Auto-refresh cada 30 segundos para empleados
setInterval(() => {
    // Solo hacer refresh automático si no hay interacción reciente
    if (document.visibilityState === 'visible' && 
        Date.now() - (window.lastUserInteraction || 0) > 30000) {
        
        // Verificar nuevas notificaciones sin recargar la página
        fetch('index.php?controller=employee&action=getNotificationCount')
            .then(response => response.json())
            .then(data => {
                if (data.count > document.querySelectorAll('.notification-card.unread').length) {
                    // Hay nuevas notificaciones
                    const refreshBtn = document.createElement('div');
                    refreshBtn.className = 'notification-refresh-prompt';
                    refreshBtn.innerHTML = `
                        <div class="refresh-content">
                            <i class="fas fa-bell"></i>
                            <span>Nuevas notificaciones disponibles</span>
                            <button onclick="location.reload()" class="btn btn-sm btn-primary">Actualizar</button>
                        </div>
                    `;
                    
                    document.body.appendChild(refreshBtn);
                    
                    setTimeout(() => {
                        refreshBtn.remove();
                    }, 10000);
                }
            })
            .catch(error => {
                console.log('Error checking notifications:', error);
            });
    }
}, 30000);

// Rastrear interacción del usuario
document.addEventListener('click', () => {
    window.lastUserInteraction = Date.now();
});

document.addEventListener('keydown', () => {
    window.lastUserInteraction = Date.now();
});

// CSS para prompt de refresh
const refreshStyle = document.createElement('style');
refreshStyle.textContent = `
.notification-refresh-prompt {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    border: 2px solid #3b82f6;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    z-index: 10000;
    animation: slideInFromRight 0.3s ease-out;
}

.refresh-content {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #1e40af;
    font-weight: 500;
}

@keyframes slideInFromRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
`;
document.head.appendChild(refreshStyle);
</script>