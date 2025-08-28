<?php
/**
 * Fragmento para agregar al header.php o navbar
 * REEMPLAZA las verificaciones de rol existentes con estas
 */

// Al inicio del header.php, después de session_start() y includes
require_once 'utils/functions.php';

// Verificaciones para mostrar elementos de navegación
$showAdminMenu = isLoggedIn() && isAdmin();
$showEmployeeMenu = isLoggedIn() && isEmployee();
$showUserMenu = isLoggedIn();
$userInfo = isLoggedIn() ? $_SESSION['user'] : null;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hand Held Hearts</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Si no lo tienes, agregar en header.php -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- CSS personalizado -->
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


    
    <!-- Favicon -->
    <link rel="icon" href="public/images/favicon.png" type="image/x-icon">
    
    <!-- Script para el modo oscuro que verifica localStorage -->
    <script>
        // Verificar si hay un tema guardado en localStorage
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
            <!-- Opción de inicio de sesión/registro o nombre de usuario si está logueado -->
            <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                <!-- Si está logueado, muestra el dropdown de Bootstrap -->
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
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=profile">
                                    <img src="public/icons/usuario.png" alt="Perfil" class="menu-item-icon">
                                    Mi Perfil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=dashboard">
                                    <img src="public/icons/informe.png" alt="Dashboard" class="menu-item-icon">
                                    Escritorio
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=manageAdmins">
                                    <img src="public/icons/jefe-de-equipo.png" alt="Administradores" class="menu-item-icon">
                                    Gestión de Administradores
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=manageEmployees">
                                    <img src="public/icons/empleado.png" alt="Empleados" class="menu-item-icon">
                                    Gestión de Empleados
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=manageCatalog">
                                    <img src="public/icons/agregar-producto.png" alt="Catálogo" class="menu-item-icon">
                                    Gestión de Catálogo
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item admin-item" href="index.php?controller=admin&action=salesReport">
                                    <img src="public/icons/ventas.png" alt="Ventas" class="menu-item-icon">
                                    Registro de Ventas
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li class="dropdown-header">
                                <img src="public/icons/usuario.png" alt="Usuario" class="menu-header-icon">
                                Opciones de Usuario
                            </li>
                        <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee'): ?>
                            <!-- Menú de empleado -->
                            <li class="dropdown-header">
                                <img src="public/icons/empleado.png" alt="Empleado" class="menu-header-icon">
                                Panel de Empleado
                            </li>
                            <li>
                                <a class="dropdown-item employee-item" href="index.php?controller=employee&action=profile">
                                    <img src="public/icons/usuario.png" alt="Perfil" class="menu-item-icon">
                                    Mi Perfil
                                </a>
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
                            <li class="dropdown-header">
                                <img src="public/icons/usuario.png" alt="Usuario" class="menu-header-icon">
                                Opciones de Usuario
                            </li>
                        <?php endif; ?>
                        
                        <!-- Opciones comunes para todos los usuarios -->
                        <li>
                            <a class="dropdown-item" href="index.php?controller=user&action=profile">
                                <img src="public/icons/usuario.png" alt="Perfil" class="menu-item-icon">
                                <?php echo (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'employee')) ? 'Perfil de Cliente' : 'Perfil'; ?>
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
                <!-- Si no está logueado, muestra el botón de login/registro -->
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
        
        <!-- Menú móvil desplegable -->
        <div class="mobile-menu" id="mobileMenu">
            <div class="user-options-mobile">
                <!-- Usuario móvil -->
                <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                    <a href="index.php?controller=user&action=profile" class="mobile-menu-item">
                        <div class="user-container">
                            <img src="public/icons/usuario.png" alt="Usuario" class="user-icon">
                            <div class="user-info">
                                <span class="login-text"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </div>
                        </div>
                    </a>
                    
                    <!-- Opciones de administrador en móvil -->
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <a href="index.php?controller=admin&action=dashboard" class="mobile-menu-item admin-mobile">
                            <div class="user-container">
                                <img src="public/icons/informe.png" alt="Dashboard" class="user-icon">
                                <div class="user-info">
                                    <span class="login-text">Panel Admin</span>
                                </div>
                            </div>
                        </a>
                    <?php endif; ?>
                    
                    <a href="index.php?controller=order&action=history" class="mobile-menu-item">
                        <div class="user-container">
                            <img src="public/icons/papel.png" alt="Pedidos" class="user-icon">
                            <div class="user-info">
                                <span class="login-text">Mis Pedidos</span>
                            </div>
                        </div>
                    </a>
                    <a href="index.php?controller=user&action=logout" class="mobile-menu-item">
                        <div class="user-container">
                            <img src="public/icons/cancelar.png" alt="Cerrar sesión" class="user-icon">
                            <div class="user-info">
                                <span class="login-text">Cerrar sesión</span>
                            </div>
                        </div>
                    </a>
                <?php else: ?>
                    <a href="index.php?controller=user&action=login" class="mobile-menu-item">
                        <div class="user-container">
                            <img src="public/icons/usuario.png" alt="Usuario" class="user-icon">
                            <div class="user-info">
                                <span class="welcome-text">¡Bienvenido!</span>
                                <span class="login-text">Identifícate/Regístrate</span>
                            </div>
                        </div>
                    </a>
                <?php endif; ?>
                
                <!-- Carrito móvil -->
                <a href="index.php?controller=cart&action=view" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/cart-icon.png" alt="Carrito" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Carrito</span>
                            <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                                <span class="mobile-cart-count"><?php echo count($_SESSION['cart']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </div>
            
            <!-- Navegación principal en móvil -->
            <div class="main-nav-mobile">
                <!-- Catálogo -->
                <a href="index.php?controller=product&action=catalog" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/catalog-icon.png" alt="Catálogo" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Catálogo</span>
                        </div>
                    </div>
                </a>
                
                <!-- Novedades -->
                <a href="index.php?controller=product&action=news" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/news-icon.png" alt="Novedades" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Novedades</span>
                        </div>
                    </div>
                </a>
                
                <!-- Ofertas -->
                <a href="index.php?controller=product&action=offers" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/offers-icon.png" alt="Ofertas" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Ofertas</span>
                        </div>
                    </div>
                </a>
                
                <!-- Contacto -->
                <a href="index.php?controller=home&action=contact" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/contact-icon.png" alt="Contacto" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Contacto</span>
                        </div>
                    </div>
                </a>
                
                <!-- Comunidad -->
                <!-- <a href="index.php?controller=home&action=community" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/community-icon.png" alt="Comunidad" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Comunidad</span>
                        </div>
                    </div>
                </a> -->
                
                <!-- Sobre nosotros -->
                <a href="index.php?controller=home&action=about" class="mobile-menu-item">
                    <div class="user-container">
                        <img src="public/icons/about-icon.png" alt="Sobre nosotros" class="user-icon">
                        <div class="user-info">
                            <span class="login-text">Sobre Nosotros</span>
                        </div>
                    </div>
                </a>
                
                <!-- Modo oscuro móvil -->
                <div class="dark-mode-mobile" id="darkModeMobile">
                    <span class="nav-icon">🌙</span>
                    Modo oscuro
                </div>
            </div>
        </div>
    </div>
    
    <!-- Navegación principal (escritorio) -->
    <nav class="main-nav">
        <!-- Catálogo -->
        <a href="index.php?controller=product&action=catalog" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'product' && isset($_GET['action']) && $_GET['action'] == 'catalog') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="catalogo">
                <img src="public/icons/catalog-icon.png" alt="Catálogo" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Catálogo</span>
                </div>
            </div>
        </a>
        
        <!-- Novedades -->
        <a href="index.php?controller=product&action=news" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'product' && isset($_GET['action']) && $_GET['action'] == 'news') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="novedades">
                <img src="public/icons/news-icon.png" alt="Novedades" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Novedades</span>
                </div>
            </div>
        </a>
        
        <!-- Ofertas -->
        <a href="index.php?controller=product&action=offers" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'product' && isset($_GET['action']) && $_GET['action'] == 'offers') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="ofertas">
                <img src="public/icons/offers-icon.png" alt="Ofertas" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Ofertas</span>
                </div>
            </div>
        </a>
        
        <!-- Contacto -->
        <a href="index.php?controller=home&action=contact" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'home' && isset($_GET['action']) && $_GET['action'] == 'contact') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="contacto">
                <img src="public/icons/contact-icon.png" alt="Contacto" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Contacto</span>
                </div>
            </div>
        </a>
        
        <!-- Comunidad -->
        <!-- <a href="index.php?controller=home&action=community" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'home' && isset($_GET['action']) && $_GET['action'] == 'community') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="comunidad">
                <img src="public/icons/community-icon.png" alt="Comunidad" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Comunidad</span>
                </div>
            </div>
        </a> -->
        
        <!-- Sobre nosotros -->
        <a href="index.php?controller=home&action=about" class="nav-item" <?php echo (isset($_GET['controller']) && $_GET['controller'] == 'home' && isset($_GET['action']) && $_GET['action'] == 'about') ? 'style="background-color: rgba(255,255,255,0.2);"' : ''; ?>>
            <div class="opcions-container" id="sobreNosotros">
                <img src="public/icons/about-icon.png" alt="Sobre nosotros" class="option-icon">
                <div class="user-info">
                    <span class="options-text">Sobre Nosotros</span>
                </div>
            </div>
        </a>
        
        <!-- Botón de modo oscuro (escritorio) -->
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


<!-- HTML del Slider del Carrito (agregar antes del cierre del body en header.php) -->
<div class="cart-slider-overlay" id="cartSliderOverlay" onclick="closeCartSlider()"></div>

<div class="cart-slider" id="cartSlider">
    <div class="cart-slider-header">
        <h3 class="cart-slider-title">
            <i class="fas fa-shopping-cart"></i> Mi Carrito
        </h3>
        <button class="cart-slider-close" onclick="closeCartSlider()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="cart-slider-content" id="cartSliderContent">
        <div class="cart-empty" id="cartEmptyMessage">
            <div class="cart-empty-icon">🛒</div>
            <p>Tu carrito está vacío</p>
            <small>Agrega productos para comenzar</small>
        </div>
        
        <div id="cartItemsSlider"></div>
    </div>
    
    <div class="cart-slider-footer" id="cartSliderFooter" style="display: none;">
        <div class="cart-summary-slider" id="cartSummarySlider">
            <!-- Los totales se cargarán dinámicamente -->
        </div>
        
        <div class="cart-slider-actions">
            <a href="index.php?controller=cart&action=view" class="btn-view-cart-slider">
                Ver Carrito Completo
            </a>
            <button class="btn-checkout-slider" onclick="goToCheckout()">
                Proceder al Pago
            </button>
        </div>
    </div>
</div>

<style>
/* Estilos para el menú de administrador */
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
    transform: translateX(5px);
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
    transform: translateX(5px);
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

.admin-mobile {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border-radius: 8px;
    margin: 2px;
}

/* Animaciones para el dropdown */
.user-dropdown-menu {
    animation: slideDown 0.3s ease-out;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    border-radius: 15px;
    padding: 10px;
    min-width: 280px;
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
/* Slider del carrito */
.cart-slider {
    position: fixed;
    top: 0;
    right: -450px;
    width: 450px;
    height: 100vh;
    background: white;
    box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    transition: right 0.3s ease;
    display: flex;
    flex-direction: column;
}

.cart-slider.open {
    right: 0;
}

.cart-slider-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.cart-slider-overlay.show {
    opacity: 1;
    visibility: visible;
}

.cart-slider-header {
    background: linear-gradient(135deg, #9b4dca 0%, #7d2eae 100%);
    color: white;
    padding: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.cart-slider-title {
    font-size: 1.3rem;
    font-weight: 600;
    margin: 0;
}

.cart-slider-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.cart-slider-close:hover {
    background: rgba(255, 255, 255, 0.1);
}

.cart-slider-content {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
}

.cart-empty {
    text-align: center;
    padding: 3rem 1rem;
    color: #718096;
}

.cart-empty-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.cart-item-slider {
    display: flex;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #f1f5f9;
}

.cart-item-image-slider {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
}

.cart-item-image-placeholder-slider {
    width: 60px;
    height: 60px;
    background: #f1f5f9;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    flex-shrink: 0;
}

.cart-item-details-slider {
    flex: 1;
    min-width: 0;
}

.cart-item-name-slider {
    font-size: 0.9rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 0.3rem;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.cart-item-price-slider {
    color: #27ae60;
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.3rem;
}

.cart-item-quantity-slider {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: #718096;
}

.quantity-mini-controls {
    display: flex;
    align-items: center;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
}

.quantity-mini-btn {
    background: #f7fafc;
    border: none;
    padding: 0.2rem 0.5rem;
    cursor: pointer;
    font-size: 0.8rem;
    color: #4a5568;
    transition: background-color 0.3s ease;
}

.quantity-mini-btn:hover {
    background: #edf2f7;
}

.quantity-mini-input {
    border: none;
    text-align: center;
    width: 30px;
    padding: 0.2rem;
    font-size: 0.8rem;
    background: white;
}

.cart-item-remove-slider {
    background: none;
    border: none;
    color: #e53e3e;
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 4px;
    transition: background-color 0.3s ease;
    margin-left: 0.5rem;
}

.cart-item-remove-slider:hover {
    background: #fed7d7;
}

.cart-slider-footer {
    border-top: 1px solid #e2e8f0;
    padding: 1.5rem;
    background: #f8fafc;
}

.cart-summary-slider {
    margin-bottom: 1.5rem;
}

.cart-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.cart-total-row.main {
    font-size: 1.1rem;
    font-weight: 700;
    padding-top: 0.5rem;
    border-top: 1px solid #e2e8f0;
}

.cart-slider-actions {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.btn-view-cart-slider {
    background: white;
    border: 2px solid #9b4dca;
    color: #9b4dca;
    padding: 0.75rem 1rem;
    border-radius: 6px;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    transition: all 0.3s ease;
}

.btn-view-cart-slider:hover {
    background: #9b4dca;
    color: white;
}

.btn-checkout-slider {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border: none;
    padding: 0.75rem 1rem;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-checkout-slider:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(72, 187, 120, 0.3);
}

/* Responsive - ocultar en móviles */
@media (max-width: 768px) {
    .cart-slider {
        display: none;
    }
    
    .cart-slider-overlay {
        display: none;
    }
}
</style>
<!-- JavaScript para el Slider del Carrito -->
<script>
let cartSliderOpen = false;

// Abrir slider del carrito
function openCartSlider() {
    if (window.innerWidth <= 768) {
        // En móviles, ir a la página del carrito
        window.location.href = 'index.php?controller=cart&action=view';
        return;
    }
    
    document.getElementById('cartSlider').classList.add('open');
    document.getElementById('cartSliderOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
    cartSliderOpen = true;
    
    // Cargar contenido del carrito
    loadCartSliderContent();
}

// Cerrar slider del carrito
function closeCartSlider() {
    document.getElementById('cartSlider').classList.remove('open');
    document.getElementById('cartSliderOverlay').classList.remove('show');
    document.body.style.overflow = '';
    cartSliderOpen = false;
}

// Cargar contenido del carrito en el slider
function loadCartSliderContent() {
    fetch('index.php?controller=cart&action=getCartContent')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderCartSlider(data.cart);
            } else {
                console.error('Error al cargar carrito:', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Renderizar carrito en el slider
function renderCartSlider(cart) {
    const emptyMessage = document.getElementById('cartEmptyMessage');
    const itemsContainer = document.getElementById('cartItemsSlider');
    const footer = document.getElementById('cartSliderFooter');
    const summaryContainer = document.getElementById('cartSummarySlider');
    
    if (!cart.items || cart.items.length === 0) {
        emptyMessage.style.display = 'block';
        itemsContainer.innerHTML = '';
        footer.style.display = 'none';
        return;
    }
    
    emptyMessage.style.display = 'none';
    footer.style.display = 'block';
    
    // Renderizar items
    let itemsHTML = '';
    cart.items.forEach(item => {
        itemsHTML += `
            <div class="cart-item-slider" data-product-id="${item.id}">
                ${item.primary_image ? 
                    `<img src="${item.primary_image}" alt="${item.name}" class="cart-item-image-slider">` :
                    `<div class="cart-item-image-placeholder-slider"><i class="fas fa-image"></i></div>`
                }
                
                <div class="cart-item-details-slider">
                    <div class="cart-item-name-slider" title="${item.name}">${item.name}</div>
                    <div class="cart-item-price-slider">
                        $${Number(item.current_price).toLocaleString('es-CO')}
                        ${item.current_discount > 0 ? 
                            `<span style="color: #a0aec0; text-decoration: line-through; font-size: 0.8rem; margin-left: 0.5rem;">
                                $${Number(item.price).toLocaleString('es-CO')}
                            </span>` : ''
                        }
                    </div>
                    <div class="cart-item-quantity-slider">
                        <span>Cantidad:</span>
                        <div class="quantity-mini-controls">
                            <button class="quantity-mini-btn" onclick="updateCartQuantitySlider(${item.id}, ${item.cart_quantity - 1})" 
                                    ${item.cart_quantity <= 1 ? 'disabled' : ''}>−</button>
                            <input type="number" class="quantity-mini-input" value="${item.cart_quantity}" 
                                   min="1" max="${item.type === 'stock' ? item.stock : 99}"
                                   onchange="updateCartQuantitySlider(${item.id}, this.value)">
                            <button class="quantity-mini-btn" onclick="updateCartQuantitySlider(${item.id}, ${item.cart_quantity + 1})"
                                    ${(item.type === 'stock' && item.cart_quantity >= item.stock) ? 'disabled' : ''}>+</button>
                        </div>
                        <button class="cart-item-remove-slider" onclick="removeFromCartSlider(${item.id})" 
                                title="Eliminar producto">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    itemsContainer.innerHTML = itemsHTML;
    
    // Renderizar resumen
    const totals = cart.totals;
    let summaryHTML = `
        <div class="cart-total-row">
            <span>Subtotal (${cart.item_count} artículos):</span>
            <span>$${Number(totals.subtotal_current).toLocaleString('es-CO')}</span>
        </div>
    `;
    
    if (totals.total_discount > 0) {
        summaryHTML += `
            <div class="cart-total-row">
                <span>Descuentos:</span>
                <span style="color: #38a169;">-$${Number(totals.total_discount).toLocaleString('es-CO')}</span>
            </div>
        `;
    }
    
    summaryHTML += `
        <div class="cart-total-row">
            <span>Envío:</span>
            <span>${totals.shipping_cost > 0 ? 
                '$' + Number(totals.shipping_cost).toLocaleString('es-CO') : 
                '<span style="color: #38a169;">¡Gratis!</span>'
            }</span>
        </div>
        <div class="cart-total-row main">
            <span>Total:</span>
            <span>$${Number(totals.final_total).toLocaleString('es-CO')}</span>
        </div>
    `;
    
    summaryContainer.innerHTML = summaryHTML;
}

// Actualizar cantidad en el slider
function updateCartQuantitySlider(productId, newQuantity) {
    if (newQuantity < 1) return;
    
    fetch('index.php?controller=cart&action=updateQuantity', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${newQuantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartSliderContent();
            updateCartCount(data.cart_count);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar la cantidad');
    });
}

// Eliminar producto del slider
function removeFromCartSlider(productId) {
    if (!confirm('¿Eliminar este producto del carrito?')) {
        return;
    }
    
    fetch('index.php?controller=cart&action=removeFromCart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartSliderContent();
            updateCartCount(data.cart_count);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al eliminar el producto');
    });
}

// Ir al checkout desde el slider
function goToCheckout() {
    if (<?= isLoggedIn() ? 'true' : 'false' ?>) {
        window.location.href = 'index.php?controller=cart&action=checkout';
    } else {
        if (confirm('Debes iniciar sesión para continuar con la compra. ¿Deseas ir al login?')) {
            window.location.href = 'index.php?controller=user&action=login';
        }
    }
}

// Cerrar slider con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && cartSliderOpen) {
        closeCartSlider();
    }
});

// Función para actualizar el contador del carrito
function updateCartCount(count) {
    const cartCounts = document.querySelectorAll('.cart-count, .mobile-cart-count');
    cartCounts.forEach(element => {
        element.textContent = count;
        element.style.display = count > 0 ? 'flex' : 'none';
    });
}
</script>