<?php
/**
 * Header Simplificado para el Sistema de Notificaciones
 * REEMPLAZA el header.php existente
 */

// Solo ejecutar en ambiente local
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
    
    // Archivo para rastrear la última ejecución
    $lastCheckFile = 'logs/last_notification_check.txt';
    $currentTime = time();
    
    // Crear directorio de logs si no existe
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    
    // Leer última ejecución
    $lastCheck = file_exists($lastCheckFile) ? (int)file_get_contents($lastCheckFile) : 0;
    
    // Ejecutar cada 30 minutos (1800 segundos)
    $interval = 1800; // 30 minutos
    
    if (($currentTime - $lastCheck) > $interval) {
        
        // Ejecutar en background para no retrasar la página
        if (function_exists('fastcgi_finish_request')) {
            // Para FastCGI
            fastcgi_finish_request();
        } else {
            // Alternativa para otros SAPI
            ignore_user_abort(true);
            set_time_limit(0);
            
            // Enviar respuesta al navegador
            if (ob_get_level()) {
                ob_end_flush();
            }
            flush();
        }
        
        // Ejecutar verificaciones
        try {
            require_once 'utils/notification_functions.php';
            
            // Log de inicio
            error_log("[" . date('Y-m-d H:i:s') . "] Ejecutando verificaciones automáticas de notificaciones");
            
            // Ejecutar verificaciones
            checkLowStockProducts();
            checkPendingPayments();
            checkReviewRequests();
            
            // Limpiar notificaciones antiguas una vez al día
            $lastCleanupFile = 'logs/last_cleanup.txt';
            $lastCleanup = file_exists($lastCleanupFile) ? file_get_contents($lastCleanupFile) : '';
            
            if (date('Y-m-d') !== $lastCleanup) {
                cleanOldNotifications(30);
                file_put_contents($lastCleanupFile, date('Y-m-d'));
            }
            
            // Actualizar timestamp
            file_put_contents($lastCheckFile, $currentTime);
            
            error_log("[" . date('Y-m-d H:i:s') . "] Verificaciones completadas exitosamente");
            
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] Error en verificaciones: " . $e->getMessage());
        }
    }
}

// Al inicio del header.php, después de session_start() y includes
require_once 'utils/functions.php';

// Verificaciones para mostrar elementos de navegación
$showAdminMenu = isLoggedIn() && isAdmin();
$showEmployeeMenu = isLoggedIn() && isEmployee();
$showUserMenu = isLoggedIn();
$userInfo = isLoggedIn() ? $_SESSION['user'] : null;

// Obtener notificaciones si es admin o empleado (SIMPLIFICADO)
$notifications = [];
$unreadCount = 0;
if ($showAdminMenu || $showEmployeeMenu) {
    require_once 'utils/notification_functions.php';
    $notifications = getUnreadNotifications(5); // Solo las últimas 5
    $unreadCount = count($notifications);
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hand Held Hearts</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- CSS personalizado -->
     <link rel="stylesheet" href="public/css/style-product-cards.css">
    <link rel="stylesheet" href="public/css/styleNavbar.css">
    <link rel="stylesheet" href="public/css/style-footer.css">
    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/style-carrusel.css">
    <link rel="stylesheet" href="public/css/style-improvements.css">
    <link rel="stylesheet" href="public/css/style-auth.css">
    <link rel="stylesheet" href="public/css/style-messages.css">
    <link rel="stylesheet" href="public/css/style-admin.css">
    <link rel="stylesheet" href="public/css/style-admin-exact.css">
    <link rel="stylesheet" href="public/css/style-catalog.css">
    <link rel="stylesheet" href="public/css/style-contact-about.css">
    <link rel="stylesheet" href="public/css/style-catalog-sections.css">
    <link rel="stylesheet" href="public/css/style-drop-public.css">
    <script src="public/js/product-cards.js"></script>
    <!-- Favicon -->
    <link rel="icon" href="public/images/favicon.png" type="image/x-icon">
    
    <!-- Script para el modo oscuro que verifica localStorage -->
    <script>
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.documentElement.classList.add('dark-theme');
        }
    </script>
</head>
<body class="<?php echo (isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'enabled') ? 'dark-theme' : ''; ?>">
    <!-- Barra superior -->
    <div class="header">
        <!-- Logo -->
        <div class="logo">
            <div style="position: relative;">
                <a href="index.php"><img src="public/images/logo.ico" alt="3H♥"></a>          
            </div>
        </div>
        
        <!-- Barra de búsqueda -->
        <div class="search-bar">
            <form action="index.php?controller=product&action=search" method="GET">
                <input type="hidden" name="controller" value="product">
                <input type="hidden" name="action" value="search">
                <input type="text" name="query" placeholder="Buscar...">
                <span class="search-icon"><img src="public/icons/search-icon.png" alt="🔍"></span>
            </form>
        </div>
        
        <!-- Controles de usuario -->
        <div class="user-controls">
            <!-- Notificaciones SIMPLIFICADAS (solo para admin y empleados) -->
            <?php if ($showAdminMenu || $showEmployeeMenu): ?>
                <div class="notification-container">
                    <button class="notification-bell" id="notificationBell" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge" id="notificationBadge"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Panel de notificaciones SIMPLIFICADO -->
                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-header">
                            <h4>Notificaciones</h4>
                            <?php if ($unreadCount > 0): ?>
                                <button class="mark-all-read" onclick="markAllAsRead()">
                                    <i class="fas fa-check-double"></i> Marcar todas
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-list" id="notificationList">
                            <?php if (empty($notifications)): ?>
                                <div class="no-notifications">
                                    <i class="fas fa-bell-slash"></i>
                                    <p>No hay notificaciones</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="notification-item unread" 
                                         data-id="<?php echo $notification['id']; ?>"
                                         onclick="handleNotificationClick(<?php echo $notification['id']; ?>, '<?php echo $notification['action_url'] ?? ''; ?>')">
                                        
                                        <div class="notification-icon">
                                            <?php
                                            $iconClass = 'fas fa-info-circle';
                                            $iconColor = '#6366f1';
                                            
                                            switch($notification['type']) {
                                                case 'warning': // Stock bajo
                                                    $iconClass = 'fas fa-exclamation-triangle';
                                                    $iconColor = '#f59e0b';
                                                    break;
                                                case 'info': // Pagos pendientes
                                                    $iconClass = 'fas fa-credit-card';
                                                    $iconColor = '#3b82f6';
                                                    break;
                                                case 'success': // Solicitud de reseñas
                                                    $iconClass = 'fas fa-star';
                                                    $iconColor = '#10b981';
                                                    break;
                                            }
                                            ?>
                                            <i class="<?php echo $iconClass; ?>" style="color: <?php echo $iconColor; ?>"></i>
                                        </div>
                                        
                                        <div class="notification-content">
                                            <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                            <div class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></div>
                                            <div class="notification-time"><?php echo timeAgo($notification['created_at']); ?></div>
                                        </div>
                                        
                                        <div class="notification-dot"></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Resto del user dropdown (igual que antes) -->
            <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                <div class="dropdown user-dropdown">
                    <a class="dropdown-toggle user-dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-container">
                            <img src="public/icons/usuario.png" alt="Usuario" class="user-icon">
                            <div class="user-info">
                                <span class="welcome-text">¡Hola!</span>
                                <span class="login-text">
                                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                                        <span class="admin-badge">ADMIN</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </a>
                    <ul class="dropdown-menu user-dropdown-menu">
                        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                            <!-- Menú de administrador -->
                            <li class="dropdown-header">
                                <img src="public/icons/jefe-de-equipo.png" alt="Admin" class="menu-header-icon">
                                Panel de Administración
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=dashboard">
                                    <img src="public/icons/informe.png" alt="Dashboard" class="menu-item-icon">
                                    Escritorio
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=manageCatalog&filter=low_stock">
                                    <img src="public/icons/agregar-producto.png" alt="Stock" class="menu-item-icon">
                                    Gestión de Stock
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=salesReport&filter=pending_payments">
                                    <img src="public/icons/ventas.png" alt="Pagos" class="menu-item-icon">
                                    Pagos Pendientes
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=manageReviews">
                                    <img src="public/icons/estrella.png" alt="Reseñas" class="menu-item-icon">
                                    Gestión de Reseñas
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                        <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee'): ?>
                            <!-- Menú de empleado -->
                            <li class="dropdown-header">
                                <img src="public/icons/empleado.png" alt="Empleado" class="menu-header-icon">
                                Panel de Empleado
                            </li>
                            <li>
                                <a class="dropdown-item employee-item" href="index.php?controller=employee&action=dashboard">
                                    <img src="public/icons/informe.png" alt="Dashboard" class="menu-item-icon">
                                    Panel de Trabajo
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item employee-item" href="index.php?controller=employee&action=orders">
                                    <img src="public/icons/hacer-un-pedido.png" alt="Pedidos" class="menu-item-icon">
                                    Gestión de Pedidos
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Opciones comunes -->
                        <li>
                            <a class="dropdown-item" href="index.php?controller=user&action=profile">
                                <img src="public/icons/usuario.png" alt="Perfil" class="menu-item-icon">
                                Mi Perfil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="index.php?controller=user&action=orders">
                                <img src="public/icons/papel.png" alt="Pedidos" class="menu-item-icon">
                                Mis Pedidos
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item logout-item" href="index.php?controller=user&action=logout">
                                <img src="public/icons/cancelar.png" alt="Cerrar sesión" class="menu-item-icon">
                                Cerrar sesión
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <!-- Usuario no logueado -->
                <a href="index.php?controller=user&action=login">
                    <div class="user-container">
                        <img src="public/icons/usuario.png" alt="Usuario" class="user-icon">
                        <div class="user-info">
                          <span class="welcome-text">¡Bienvenido!</span>
                          <span class="login-text">Identifícate/Regístrate</span>
                        </div>
                    </div>
                </a>
            <?php endif; ?>
            
            <!-- Carrito de compras -->
            <a href="index.php?controller=cart&action=view">
                <div class="user-container">
                    <img src="public/icons/cart-icon.png" alt="Carrito" class="user-icon">
                    <div class="user-info">
                      <span class="login-text">Carrito</span>
                      <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                        <span class="cart-count"><?php echo count($_SESSION['cart']); ?></span>
                      <?php endif; ?>
                    </div>
                </div>
            </a>
            
            <!-- Botón de menú móvil -->
            <span class="mobile-toggler" id="mobileMenuToggle">☰</span>
        </div>
    </div>
    
    <!-- Navegación principal -->
    <nav class="main-nav">
        <a href="index.php?controller=product&action=catalog" class="nav-item">
            <div class="opcions-container">
                <img src="public/icons/catalog-icon.png" alt="Catálogo" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Catálogo</span>
                </div>
            </div>
        </a>
        
        <a href="index.php?controller=product&action=news" class="nav-item">
            <div class="opcions-container">
                <img src="public/icons/news-icon.png" alt="Novedades" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Novedades</span>
                </div>
            </div>
        </a>
        
        <a href="index.php?controller=product&action=offers" class="nav-item">
            <div class="opcions-container">
                <img src="public/icons/offers-icon.png" alt="Ofertas" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Ofertas</span>
                </div>
            </div>
        </a>
        
        <a href="index.php?controller=home&action=contact" class="nav-item">
            <div class="opcions-container">
                <img src="public/icons/contact-icon.png" alt="Contacto" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Contacto</span>
                </div>
            </div>
        </a>
        
        <a href="index.php?controller=home&action=about" class="nav-item">
            <div class="opcions-container">
                <img src="public/icons/about-icon.png" alt="Sobre nosotros" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Sobre Nosotros</span>
                </div>
            </div>
        </a>
        
        <!-- Botón de modo oscuro -->
        <div class="dark-mode" id="darkMode">
            <span id="themeIcon"><?php echo (isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'enabled') ? '☀️' : '🌙'; ?></span>
        </div>
    </nav>
    
    <!-- Contenedor de mensajes flash -->
    <?php
    if (function_exists('renderSystemMessages')) {
        echo renderSystemMessages();
    }
    ?>
    
    <main>

<style>
/* Estilos simplificados para notificaciones */
.notification-container {
    position: relative;
    margin-right: 1rem;
}

.notification-bell {
    background: none;
    border: none;
    color: white;
    font-size: 1.3rem;
    cursor: pointer;
    position: relative;
    padding: 0.5rem;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.notification-bell:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: scale(1.1);
}

.notification-badge {
    position: absolute;
    top: -2px;
    right: -2px;
    background: #ef4444;
    color: white;
    font-size: 0.7rem;
    font-weight: bold;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.notification-panel {
    position: absolute;
    top: 100%;
    right: 0;
    width: 350px;
    max-height: 400px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    z-index: 1000;
    display: none;
    overflow: hidden;
    animation: slideDown 0.3s ease-out;
}

.notification-panel.show {
    display: block;
}

.notification-header {
    background: linear-gradient(135deg, #9b4dca 0%, #7d2eae 100%);
    color: white;
    padding: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.notification-header h4 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
}

.mark-all-read {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 4px;
    font-size: 0.8rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.mark-all-read:hover {
    background: rgba(255, 255, 255, 0.3);
}

.notification-list {
    max-height: 280px;
    overflow-y: auto;
    padding: 0.5rem 0;
}

.notification-item {
    display: flex;
    align-items: flex-start;
    padding: 0.8rem;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background-color 0.3s ease;
    position: relative;
}

.notification-item:hover {
    background: #f8fafc;
}

.notification-item.unread {
    background: #fef3f2;
    border-left: 3px solid #ef4444;
}

.notification-icon {
    margin-right: 0.75rem;
    font-size: 1.1rem;
    flex-shrink: 0;
    margin-top: 0.2rem;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.2rem;
    font-size: 0.85rem;
    line-height: 1.3;
}

.notification-message {
    color: #6b7280;
    font-size: 0.75rem;
    line-height: 1.4;
    margin-bottom: 0.2rem;
}

.notification-time {
    color: #9ca3af;
    font-size: 0.7rem;
}

.notification-dot {
    position: absolute;
    top: 0.8rem;
    right: 0.8rem;
    width: 6px;
    height: 6px;
    background: #ef4444;
    border-radius: 50%;
}

.no-notifications {
    text-align: center;
    padding: 2rem;
    color: #6b7280;
}

.no-notifications i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    opacity: 0.5;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Estilos para badges en el menú */
.admin-badge {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 8px;
    margin-left: 5px;
    font-weight: bold;
}

.dropdown-header {
    display: flex !important;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #6366f1 !important;
    background: #f8fafc;
    border-radius: 8px;
    margin: 5px;
    padding: 8px 12px !important;
}

.menu-header-icon {
    width: 16px;
    height: 16px;
}

.admin-item {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e !important;
    margin: 2px 8px;
    border-radius: 6px;
    font-weight: 500;
}

.admin-item:hover {
    background: linear-gradient(135deg, #fde68a, #fbbf24) !important;
    color: #78350f !important;
    transform: translateX(3px);
}

.employee-item {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1e40af !important;
    margin: 2px 8px;
    border-radius: 6px;
    font-weight: 500;
}

.employee-item:hover {
    background: linear-gradient(135deg, #bfdbfe, #93c5fd) !important;
    color: #1e3a8a !important;
    transform: translateX(3px);
}

.logout-item {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #dc2626 !important;
    margin: 2px 8px;
    border-radius: 6px;
    font-weight: 500;
}

.logout-item:hover {
    background: linear-gradient(135deg, #fecaca, #fca5a5) !important;
    color: #b91c1c !important;
}

.menu-item-icon {
    width: 16px;
    height: 16px;
    margin-right: 8px;
}

.user-dropdown-menu {
    animation: slideDown 0.3s ease-out;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    border-radius: 15px;
    padding: 10px;
    min-width: 280px;
}

.dropdown-item {
    padding: 12px 16px;
    border-radius: 8px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
}

.dropdown-item:hover {
    transform: translateX(3px);
}

/* Responsive */
@media (max-width: 768px) {
    .notification-panel {
        width: 95vw;
        right: 2.5vw;
        left: 2.5vw;
    }
}
</style>

<!-- JavaScript simplificado para notificaciones -->
<script>
let notificationPanelOpen = false;

// Toggle panel de notificaciones
function toggleNotifications() {
    const panel = document.getElementById('notificationPanel');
    
    if (notificationPanelOpen) {
        closeNotifications();
    } else {
        openNotifications();
    }
}

// Abrir panel de notificaciones
function openNotifications() {
    const panel = document.getElementById('notificationPanel');
    panel.classList.add('show');
    notificationPanelOpen = true;
}

// Cerrar panel de notificaciones
function closeNotifications() {
    const panel = document.getElementById('notificationPanel');
    panel.classList.remove('show');
    notificationPanelOpen = false;
}

// Manejar clic en notificación
function handleNotificationClick(notificationId, actionUrl) {
    // Marcar como leída
    markNotificationAsRead(notificationId);
    
    // Redirigir si hay URL
    if (actionUrl && actionUrl.trim() !== '') {
        window.location.href = actionUrl;
    }
}

// Marcar notificación como leída
function markNotificationAsRead(notificationId) {
    fetch('index.php?controller=<?= $showAdminMenu ? 'admin' : 'employee' ?>&action=markNotificationRead', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${notificationId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Actualizar visualmente la notificación
            const notificationElement = document.querySelector(`[data-id="${notificationId}"]`);
            if (notificationElement) {
                notificationElement.classList.remove('unread');
                notificationElement.classList.add('read');
                
                // Remover el punto de no leída
                const dot = notificationElement.querySelector('.notification-dot');
                if (dot) {
                    dot.remove();
                }
            }
            
            // Actualizar contador
            updateNotificationCount();
        }
    })
    .catch(error => {
        console.error('Error al marcar notificación como leída:', error);
    });
}

// Marcar todas las notificaciones como leídas
function markAllAsRead() {
    fetch('index.php?controller=<?= $showAdminMenu ? 'admin' : 'employee' ?>&action=markAllNotificationsRead', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Actualizar todas las notificaciones visualmente
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
                item.classList.add('read');
                
                const dot = item.querySelector('.notification-dot');
                if (dot) {
                    dot.remove();
                }
            });
            
            // Ocultar el botón de "marcar todas como leídas"
            const markAllBtn = document.querySelector('.mark-all-read');
            if (markAllBtn) {
                markAllBtn.style.display = 'none';
            }
            
            // Actualizar contador
            updateNotificationCount();
        }
    })
    .catch(error => {
        console.error('Error al marcar todas las notificaciones como leídas:', error);
    });
}

// Actualizar contador de notificaciones
function updateNotificationCount() {
    const unreadCount = document.querySelectorAll('.notification-item.unread').length;
    const badge = document.getElementById('notificationBadge');
    
    if (unreadCount > 0) {
        if (badge) {
            badge.textContent = unreadCount;
            badge.style.display = 'flex';
        }
    } else {
        if (badge) {
            badge.style.display = 'none';
        }
    }
}

// Cerrar panel al hacer clic fuera
document.addEventListener('click', function(event) {
    const panel = document.getElementById('notificationPanel');
    const bell = document.getElementById('notificationBell');
    
    if (notificationPanelOpen && panel && bell) {
        if (!panel.contains(event.target) && !bell.contains(event.target)) {
            closeNotifications();
        }
    }
});

// Cerrar panel con ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && notificationPanelOpen) {
        closeNotifications();
    }
});

// Verificar nuevas notificaciones cada 30 segundos (método simple sin SSE)
setInterval(function() {
    if (<?= ($showAdminMenu || $showEmployeeMenu) ? 'true' : 'false' ?>) {
        checkForNewNotifications();
    }
}, 30000);

// Función para verificar nuevas notificaciones
function checkForNewNotifications() {
    fetch('index.php?controller=<?= $showAdminMenu ? 'admin' : 'employee' ?>&action=getNotificationCount')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.count) {
            const badge = document.getElementById('notificationBadge');
            const currentCount = badge ? parseInt(badge.textContent) || 0 : 0;
            
            if (data.count > currentCount) {
                // Hay nuevas notificaciones, recargar la página o actualizar el panel
                location.reload();
            }
        }
    })
    .catch(error => {
        console.error('Error al verificar notificaciones:', error);
    });
}
</script>