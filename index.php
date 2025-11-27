<?php
/**
 * Front Controller - Punto de entrada principal
 * 
 * Este archivo manejará todas las solicitudes y las dirigirá 
 * al controlador y acción apropiados
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// Iniciar sesión
session_start();


// Definir constantes para rutas
define('ROOT_PATH', dirname(__FILE__));
define('CONTROLLERS_PATH', ROOT_PATH . '/controllers/');
define('VIEWS_PATH', ROOT_PATH . '/views/');
define('MODELS_PATH', ROOT_PATH . '/models/');
define('CONFIG_PATH', ROOT_PATH . '/config/');
define('UTILS_PATH', ROOT_PATH . '/utils/');

// Incluir archivos necesarios
require_once CONFIG_PATH . 'database.php';
require_once UTILS_PATH . 'functions.php';
require_once UTILS_PATH . 'system_messages.php';
require_once UTILS_PATH . 'location_helper.php';

// Cargar modelos básicos
if (file_exists(MODELS_PATH . 'User.php')) {
    require_once MODELS_PATH . 'User.php';
}

if (file_exists(MODELS_PATH . 'Product.php')) {
    require_once MODELS_PATH . 'Product.php';
}

if (file_exists(MODELS_PATH . 'Order.php')) {
    require_once MODELS_PATH . 'Order.php';
}

// AGREGADO: Cargar modelo Review si existe
if (file_exists(MODELS_PATH . 'Review.php')) {
    require_once MODELS_PATH . 'Review.php';
}

// URL por defecto: controlador=Home, acción=index
$controller = isset($_GET['controller']) ? ucfirst($_GET['controller']) : 'Home';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';


// --- INICIO: Inicializar conexión de base de datos ---
// Crear instancia de la base de datos si no existe
if (!isset($database)) {
    $database = new Database();
    $pdo = $database->getConnection();
}
// --- FIN: Inicializar conexión de base de datos ---


// Lista de controladores válidos
$validControllers = [
    'Home',
    'User', 
    'Admin',
    'Product',
    'Cart',
    'Employee' // Nuevo controlador agregado
];

// Verificar que el controlador sea válido
if (!in_array($controller, $validControllers)) {
    $controller = 'Home';
    $action = 'index';
}

// Verificación de seguridad para controladores que requieren autenticación
$protectedControllers = [
    'Admin' => 'admin',
    'Employee' => 'employee'
];

// 🆕 NUEVAS ACCIONES PROTEGIDAS - Verificación específica para ciertas acciones
$protectedActions = [
    'User' => [
        'confirmReceipt' => 'client', // Solo clientes pueden confirmar recepción
        'viewOrder' => 'client'       // Solo clientes pueden ver sus pedidos
    ],
    'Employee' => [
        'confirmDelivery' => 'employee', // Solo empleados pueden confirmar entregas
        'advancePhase' => 'employee',    // Solo empleados pueden avanzar fases
        'viewOrder' => 'employee'        // Solo empleados pueden ver pedidos asignados
    ]
];

// --- INICIO: Soporte para controlador Review ---
if ($controller === 'Review') {
    $controllerFile = CONTROLLERS_PATH . 'ReviewController.php';
    if (file_exists($controllerFile)) {
                // Obtener argumentos necesarios para el reporte
                $orderId = isset($_GET['order_id']) ? $_GET['order_id'] : null;
                $employeeId = function_exists('getUserId') ? getUserId() : null;
                $db = isset($pdo) ? $pdo : (isset($database) ? $database->getConnection() : null);
                if ($orderId && $employeeId && $db) {
                    $controllerObj->generateProcessReport($orderId, $employeeId, $db);
                } else {
                    echo '<div class="error-page">';
                    echo '<h1>Error de argumentos</h1>';
                    echo '<p>No se pudo obtener orderId, employeeId o la conexión a la base de datos.</p>';
                    echo '</div>';
                }
        $controllerClass = 'ReviewController';
        if (class_exists($controllerClass)) {
            $controllerObj = new $controllerClass();
            switch ($action) {
                case 'create':
                    $controllerObj->create();
                    break;
                case 'store':
                    $controllerObj->store();
                    break;
                case 'managePending':
                    $controllerObj->managePending();
                    break;
                case 'approve':
                    $controllerObj->approve();
                    break;
                case 'reject':
                    $controllerObj->reject();
                    break;
                case 'getProductReviews':
                    $controllerObj->getProductReviews();
                    break;
                default:
                    $controllerObj->create();
                    break;
            }
        } else {
            // Clase del controlador no encontrada
            header('HTTP/1.0 500 Internal Server Error');
            include_once VIEWS_PATH . 'templates/header.php';
            echo '<div class="error-page">';
            echo '<h1>Error de controlador</h1>';
            echo '<p>La clase ReviewController no se pudo cargar correctamente.</p>';
            echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
            echo '</div>';
            include_once VIEWS_PATH . 'templates/footer.php';
        }
    } else {
        // Archivo del controlador no encontrado
        header('HTTP/1.0 404 Not Found');
        include_once VIEWS_PATH . 'templates/header.php';
        echo '<div class="error-page">';
        echo '<h1>Página no encontrada</h1>';
        echo '<p>El controlador "Review" no existe.</p>';
        echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
        echo '</div>';
        include_once VIEWS_PATH . 'templates/footer.php';
    }
    exit;
}
// --- FIN: Soporte para controlador Review ---

// 🆕 VERIFICACIÓN ADICIONAL PARA ACCIONES ESPECÍFICAS
if (isset($protectedActions[$controller][$action])) {
    $requiredRole = $protectedActions[$controller][$action];
    
    if (!isLoggedIn() || !hasRole($requiredRole)) {
        error_log("Acceso denegado a acción específica - Controller: $controller, Action: $action, Rol requerido: $requiredRole");
        
        setWarningMessage('No tienes permisos para realizar esta acción.');
        
        // Redirigir según el rol actual
        if (isLoggedIn()) {
            $currentRole = getUserRole();
            switch ($currentRole) {
                case 'admin':
                    redirect('index.php?controller=admin&action=dashboard');
                    break;
                case 'employee':
                    redirect('index.php?controller=employee&action=dashboard');
                    break;
                default:
                    redirect('index.php?controller=user&action=orders');
            }
        } else {
            redirect('index.php?controller=user&action=login');
        }
        exit;
    }
}

// --- INICIO: Soporte para nuevas acciones de gestión de stock ---
if ($controller === 'Admin') {
    // Definir acciones específicas que requieren manejo especial
    $stockManagementActions = [
        'lowStockProducts',
        'updateStock', 
        'bulkStockUpdate',
        'ajaxUpdateStock',
        'ajaxGetStockStats'
    ];
    
    if (in_array($action, $stockManagementActions)) {
        $controllerFile = CONTROLLERS_PATH . 'AdminController.php';
        if (file_exists($controllerFile)) {
            require_once $controllerFile;
            $controllerClass = 'AdminController';
            if (class_exists($controllerClass)) {
                $controllerObj = new $controllerClass();
                
                // Verificar autenticación para acciones de stock
                if (!isLoggedIn() || !hasRole('admin')) {
                    setWarningMessage('Acceso denegado. Debes tener permisos de administrador.');
                    redirect('index.php?controller=User&action=login');
                    exit;
                }
                
                try {
                    // Asegurar que tenemos una conexión válida
                    if (!$pdo || $pdo === null) {
                        $database = new Database();
                        $pdo = $database->getConnection();
                    }
                    
                    switch ($action) {
                        case 'lowStockProducts':
                            $controllerObj->lowStockProducts($pdo);
                            break;
                        case 'updateStock':
                            $controllerObj->updateStock($pdo);
                            break;
                        case 'bulkStockUpdate':
                            $controllerObj->bulkStockUpdate($pdo);
                            break;
                        case 'ajaxUpdateStock':
                            $controllerObj->ajaxUpdateStock($pdo);
                            break;
                        case 'ajaxGetStockStats':
                            $controllerObj->ajaxGetStockStats($pdo);
                            break;
                        default:
                            // Redirigir a manage_catalog si la acción no existe
                            redirect('index.php?controller=Admin&action=manageCatalog');
                    }
                } catch (Exception $e) {
                    error_log("Error en gestión de stock - Controller: $controller, Action: $action: " . $e->getMessage());
                    $_SESSION['error'] = "Error en la gestión de stock: " . $e->getMessage();
                    redirect('index.php?controller=Admin&action=manageCatalog');
                }
                exit; // Importante: salir aquí para evitar el procesamiento normal
            } else {
                error_log("AdminController class not found");
                $_SESSION['error'] = "Error interno: Controlador no encontrado";
                redirect('index.php?controller=Admin&action=manageCatalog');
                exit;
            }
        } else {
            error_log("AdminController.php file not found: " . $controllerFile);
            $_SESSION['error'] = "Error interno: Archivo de controlador no encontrado";
            redirect('index.php?controller=Admin&action=manageCatalog');
            exit;
        }
    }
}


if (array_key_exists($controller, $protectedControllers)) {
    $requiredRole = $protectedControllers[$controller];
    
    // 🔥 CORREGIDO: Verificar usando las funciones actualizadas
    if (!isLoggedIn() || !hasRole($requiredRole)) {
        // Mostrar información de debug para ayudar a diagnosticar
        error_log("Acceso denegado - Logueado: " . (isLoggedIn() ? 'SÍ' : 'NO') . 
                  " - Rol requerido: $requiredRole - Rol actual: " . (getUserRole() ?? 'ninguno'));
        
        // Redirigir a login con mensaje de error
        setWarningMessage('Acceso denegado. Debes tener permisos de ' . $requiredRole . ' para acceder.');
        $controller = 'User';
        $action = 'login';
    }
}

// Comprobar si el controlador existe
$controllerFile = CONTROLLERS_PATH . $controller . 'Controller.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    
    $controllerClass = $controller . 'Controller';
    
    // Verificar que la clase existe
    if (class_exists($controllerClass)) {
        $controllerObj = new $controllerClass();
        
        // Comprobar si la acción existe
        if (method_exists($controllerObj, $action)) {
            try {
                // Llamar al método correspondiente
                $controllerObj->$action();
            } catch (Exception $e) {
                // Log del error
                error_log("Error en controlador {$controller}, acción {$action}: " . $e->getMessage());
                
                // Mostrar página de error genérica
                header('HTTP/1.0 500 Internal Server Error');
                include_once VIEWS_PATH . 'templates/header.php';
                echo '<div class="error-page">';
                echo '<h1>Error interno del servidor</h1>';
                echo '<p>Ha ocurrido un error inesperado. Por favor, intenta nuevamente.</p>';
                echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
                echo '</div>';
                include_once VIEWS_PATH . 'templates/footer.php';
            }
        } else {
            // Acción no encontrada
            header('HTTP/1.0 404 Not Found');
            include_once VIEWS_PATH . 'templates/header.php';
            echo '<div class="error-page">';
            echo '<h1>Acción no encontrada</h1>';
            echo '<p>La acción "' . htmlspecialchars($action) . '" no existe en el controlador "' . htmlspecialchars($controller) . '".</p>';
            echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
            echo '</div>';
            include_once VIEWS_PATH . 'templates/footer.php';
        }
    } else {
        // Clase del controlador no encontrada
        header('HTTP/1.0 500 Internal Server Error');
        include_once VIEWS_PATH . 'templates/header.php';
        echo '<div class="error-page">';
        echo '<h1>Error de controlador</h1>';
        echo '<p>La clase del controlador no se pudo cargar correctamente.</p>';
        echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
        echo '</div>';
        include_once VIEWS_PATH . 'templates/footer.php';
    }
} else {
    // Controlador no encontrado
    header('HTTP/1.0 404 Not Found');
    include_once VIEWS_PATH . 'templates/header.php';
    echo '<div class="error-page">';
    echo '<h1>Página no encontrada</h1>';
    echo '<p>El controlador "' . htmlspecialchars($controller) . '" no existe.</p>';
    echo '<a href="index.php" class="btn-primary">Volver al inicio</a>';
    echo '</div>';
    include_once VIEWS_PATH . 'templates/footer.php';
}
?>