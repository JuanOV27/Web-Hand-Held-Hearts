<?php
/**
 * Vista de Notificaciones para Administradores
 * Archivo: views/admin/notifications.php
 */
?>

<div class="admin-content">
    <div class="admin-header">
        <h1>
            <i class="fas fa-bell"></i>
            Gestión de Notificaciones
        </h1>
        <div class="header-actions">
            <a href="index.php?controller=admin&action=notificationDashboard" class="btn btn-info">
                <i class="fas fa-chart-bar"></i> Dashboard
            </a>
            <a href="index.php?controller=admin&action=notificationSettings" class="btn btn-secondary">
                <i class="fas fa-cog"></i> Configuraciones
            </a>
        </div>
    </div>

    <!-- Estadísticas rápidas -->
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
                    <h3><?= $stats['total'] ?></h3>
                    <p>Total</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($stats['by_type']) ?></h3>
                    <p>Tipos activos</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['total'] - $stats['unread'] ?></h3>
                    <p>Leídas</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros y acciones -->
    <div class="notification-controls">
        <div class="filters-section">
            <form method="GET" action="index.php" class="notification-filters">
                <input type="hidden" name="controller" value="admin">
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
            
            <button onclick="runNotificationCheck()" class="btn btn-warning">
                <i class="fas fa-search"></i> Verificar sistema
            </button>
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
                    <a href="index.php?controller=admin&action=notifications" class="btn btn-primary">
                        Ver todas las notificaciones
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="notifications-list">
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-card <?= $notification['read_at'] ? 'read' : 'unread' ?>" 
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
                                case 'low_stock':
                                    $iconClass = 'fas fa-exclamation-triangle';
                                    $iconColor = '#f59e0b';
                                    break;
                                case 'payment_review':
                                    $iconClass = 'fas fa-credit-card';
                                    $iconColor = '#3b82f6';
                                    break;
                                case 'review_request':
                                    $iconClass = 'fas fa-star';
                                    $iconColor = '#10b981';
                                    break;
                                case 'error':
                                    $iconClass = 'fas fa-times-circle';
                                    $iconColor = '#ef4444';
                                    break;
                                case 'success':
                                    $iconClass = 'fas fa-check-circle';
                                    $iconColor = '#10b981';
                                    break;
                                case 'warning':
                                    $iconClass = 'fas fa-exclamation-triangle';
                                    $iconColor = '#f59e0b';
                                    break;
                            }
                            ?>
                            <i class="<?= $iconClass ?>" style="color: <?= $iconColor ?>"></i>
                        </div>
                        
                        <div class="notification-content">
                            <div class="notification-header">
                                <h4 class="notification-title"><?= htmlspecialchars($notification['title']) ?></h4>
                                <div class="notification-meta">
                                    <span class="notification-type"><?= ucfirst(str_replace('_', ' ', $notification['type'])) ?></span>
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
                                    <a class="page-link" href="?controller=admin&action=notifications&page=<?= $page - 1 ?>&filter=<?= $filter ?>&type=<?= $type ?>">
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
                                    <a class="page-link" href="?controller=admin&action=notifications&page=<?= $i ?>&filter=<?= $filter ?>&type=<?= $type ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?controller=admin&action=notifications&page=<?= $page + 1 ?>&filter=<?= $filter ?>&type=<?= $type ?>">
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

<!-- Estilos CSS -->
<style>
.notification-stats-cards {
    margin-bottom: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
}

.stat-card.urgent { border-left: 4px solid #ef4444; }
.stat-card.info { border-left: 4px solid #3b82f6; }
.stat-card.success { border-left: 4px solid #10b981; }
.stat-card.warning { border-left: 4px solid #f59e0b; }

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-card.urgent .stat-icon { background: #fee2e2; color: #ef4444; }
.stat-card.info .stat-icon { background: #dbeafe; color: #3b82f6; }
.stat-card.success .stat-icon { background: #d1fae5; color: #10b981; }
.stat-card.warning .stat-icon { background: #fef3c7; color: #f59e0b; }

.stat-content h3 {
    font-size: 2rem;
    font-weight: bold;
    margin: 0;
    color: #1f2937;
}

.stat-content p {
    margin: 0;
    color: #6b7280;
    font-size: 0.9rem;
}

.notification-controls {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.notification-filters {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-group label {
    font-weight: 500;
    color: #374151;
    margin: 0;
}

.filter-group select {
    padding: 0.5rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: white;
}

.actions-section {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.notifications-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.notification-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.notification-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.notification-card.unread {
    border-left: 4px solid #ef4444;
    background: #fefefe;
}

.notification-card.read {
    opacity: 0.8;
}

.notification-indicator {
    position: absolute;
    top: 1rem;
    left: 0.5rem;
}

.unread-dot {
    width: 8px;
    height: 8px;
    background: #ef4444;
    border-radius: 50%;
}

.notification-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}

.notification-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin: 0;
    color: #1f2937;
    line-height: 1.3;
}

.notification-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.25rem;
}

.notification-type {
    background: #e5e7eb;
    color: #374151;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 500;
    text-transform: uppercase;
}

.notification-time {
    font-size: 0.8rem;
    color: #9ca3af;
}

.notification-message {
    margin: 0;
    color: #6b7280;
    line-height: 1.5;
    margin-bottom: 0.5rem;
}

.notification-action {
    margin-top: 0.5rem;
}

.notification-actions {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.action-btn {
    background: none;
    border: none;
    padding: 0.5rem;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    color: #6b7280;
}

.action-btn:hover {
    background: #f3f4f6;
}

.action-btn.mark-read:hover {
    background: #dcfce7;
    color: #16a34a;
}

.action-btn.delete:hover {
    background: #fee2e2;
    color: #dc2626;
}

.no-notifications-found {
    background: white;
    border-radius: 12px;
    padding: 3rem;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.empty-state {
    max-width: 400px;
    margin: 0 auto;
}

.empty-state i {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 1rem;
}

.empty-state h3 {
    color: #374151;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: #6b7280;
    margin-bottom: 1.5rem;
}

.pagination-container {
    margin-top: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.pagination {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 0.25rem;
}

.page-item {
    border-radius: 6px;
    overflow: hidden;
}

.page-link {
    padding: 0.75rem 1rem;
    text-decoration: none;
    color: #374151;
    background: white;
    border: 1px solid #d1d5db;
    transition: all 0.3s ease;
}

.page-item.active .page-link {
    background: #9b4dca;
    color: white;
    border-color: #9b4dca;
}

.page-link:hover {
    background: #f3f4f6;
}

.pagination-info {
    color: #6b7280;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .notification-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .notification-filters {
        justify-content: center;
    }
    
    .actions-section {
        justify-content: center;
    }
    
    .notification-card {
        padding: 1rem;
    }
    
    .notification-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .notification-meta {
        flex-direction: row;
        align-items: center;
        gap: 0.5rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- JavaScript -->
<script>
// Manejar clic en notificación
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

// Marcar una notificación como leída
function markSingleAsRead(notificationId) {
    fetch('index.php?controller=admin&action=markNotificationRead', {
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
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Marcar todas como leídas con confirmación
function markAllAsReadConfirm() {
    if (confirm('¿Marcar todas las notificaciones como leídas?')) {
        fetch('index.php?controller=admin&action=markAllNotificationsRead', {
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

// Eliminar notificación
function deleteNotification(notificationId) {
    if (confirm('¿Eliminar esta notificación?')) {
        fetch('index.php?controller=admin&action=deleteNotification', {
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

// Ejecutar verificación del sistema
function runNotificationCheck() {
    const btn = event.target;
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
    btn.disabled = true;
    
    fetch('index.php?controller=admin&action=runNotificationChecks')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Verificación completada exitosamente');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                alert('Error en la verificación: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al ejecutar la verificación');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
}

// Animación CSS para fadeOut
const style = document.createElement('style');
style.textContent = `
@keyframes fadeOut {
    from { opacity: 1; transform: translateX(0); }
    to { opacity: 0; transform: translateX(-20px); }
}
`;
document.head.appendChild(style);
</script>