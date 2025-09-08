<?php
/**
 * ARCHIVO DE DEBUG PARA VERIFICAR CONEXIONES
 * Nombre: debug_checkout.php
 * Ubicar en la raíz del proyecto (mismo nivel que index.php)
 * 
 * USAR SOLO PARA TESTING - ELIMINAR EN PRODUCCIÓN
 */

session_start();

// Definir constantes si no existen
if (!defined('UTILS_PATH')) {
    define('UTILS_PATH', 'utils/');
}
if (!defined('CONTROLLERS_PATH')) {
    define('CONTROLLERS_PATH', 'controllers/');
}
if (!defined('MODELS_PATH')) {
    define('MODELS_PATH', 'models/');
}

// Incluir archivos necesarios
require_once 'config/database.php';
require_once UTILS_PATH . 'functions.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Checkout - Verificación de Conexiones</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
        .warning { background-color: #fff3cd; border-color: #ffeaa7; color: #856404; }
        .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        .status { display: inline-block; width: 20px; height: 20px; border-radius: 50%; margin-right: 10px; }
        .status.ok { background-color: #28a745; }
        .status.error { background-color: #dc3545; }
        .status.warning { background-color: #ffc107; }
    </style>
</head>
<body>
    <h1>🔧 Debug Checkout - Verificación de Conexiones</h1>
    
    <?php
    $errors = [];
    $warnings = [];
    $success = [];
    
    // 1. Verificar funciones básicas
    echo '<div class="section">';
    echo '<h2>1. Verificación de Funciones Básicas</h2>';
    
    $functions_to_check = [
        'isLoggedIn', 'getUserId', 'requireLogin', 'isAdmin', 'isEmployee', 'isCustomer',
        'sanitizeInput', 'validateEmail', 'validatePhone', 'formatPrice', 'calculateAge',
        'generateCSRFToken', 'verifyCSRFToken', 'validateUploadedFile', 'logActivity'
    ];
    
    foreach ($functions_to_check as $func) {
        if (function_exists($func)) {
            echo '<span class="status ok"></span>' . $func . '() ✅<br>';
            $success[] = "Función $func existe";
        } else {
            echo '<span class="status error"></span>' . $func . '() ❌<br>';
            $errors[] = "Función $func no existe";
        }
    }
    echo '</div>';
    
    // 2. Verificar estado de sesión
    echo '<div class="section">';
    echo '<h2>2. Estado de Sesión</h2>';
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        echo '<span class="status ok"></span>Sesión activa ✅<br>';
        $success[] = "Sesión PHP activa";
        
        if (function_exists('isLoggedIn')) {
            if (isLoggedIn()) {
                echo '<span class="status ok"></span>Usuario logueado ✅<br>';
                if (function_exists('getUserId')) {
                    echo '<span class="status ok"></span>User ID: ' . getUserId() . '<br>';
                }
                if (isset($_SESSION['user_role'])) {
                    echo '<span class="status ok"></span>Rol: ' . $_SESSION['user_role'] . '<br>';
                }
            } else {
                echo '<span class="status warning"></span>Usuario NO logueado ⚠️<br>';
                $warnings[] = "Usuario no está logueado (normal si no has iniciado sesión)";
            }
        }
        
        echo '<h4>Variables de sesión:</h4>';
        echo '<pre>' . print_r($_SESSION, true) . '</pre>';
    } else {
        echo '<span class="status error"></span>Sesión no activa ❌<br>';
        $errors[] = "Sesión PHP no está activa";
    }
    echo '</div>';
    
    // 3. Verificar conexión a base de datos
    echo '<div class="section">';
    echo '<h2>3. Conexión a Base de Datos</h2>';
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            echo '<span class="status ok"></span>Conexión a BD exitosa ✅<br>';
            $success[] = "Conexión a base de datos establecida";
            
            // Verificar tablas importantes
            $tables = ['users', 'products', 'orders', 'order_details', 'cart_items'];
            
            foreach ($tables as $table) {
                try {
                    $stmt = $db->query("SELECT 1 FROM $table LIMIT 1");
                    echo '<span class="status ok"></span>Tabla ' . $table . ' existe ✅<br>';
                } catch (Exception $e) {
                    echo '<span class="status error"></span>Tabla ' . $table . ' NO existe ❌<br>';
                    $errors[] = "Tabla $table no existe o no es accesible";
                }
            }
            
            // Verificar tabla user_addresses (opcional)
            try {
                $stmt = $db->query("SELECT 1 FROM user_addresses LIMIT 1");
                echo '<span class="status ok"></span>Tabla user_addresses existe ✅<br>';
            } catch (Exception $e) {
                echo '<span class="status warning"></span>Tabla user_addresses NO existe ⚠️<br>';
                $warnings[] = "Tabla user_addresses no existe (funcionalidad de direcciones guardadas no disponible)";
            }
            
        } else {
            echo '<span class="status error"></span>Error en conexión a BD ❌<br>';
            $errors[] = "No se pudo establecer conexión a la base de datos";
        }
    } catch (Exception $e) {
        echo '<span class="status error"></span>Error: ' . $e->getMessage() . ' ❌<br>';
        $errors[] = "Error de base de datos: " . $e->getMessage();
    }
    echo '</div>';
    
    // 4. Verificar archivos y directorios
    echo '<div class="section">';
    echo '<h2>4. Archivos y Directorios</h2>';
    
    $files_to_check = [
        'utils/functions.php',
        'controllers/CartController.php',
        'views/cart/checkout.php',
        'utils/location_helper.php',
        'config/database.php'
    ];
    
    foreach ($files_to_check as $file) {
        if (file_exists($file)) {
            echo '<span class="status ok"></span>' . $file . ' ✅<br>';
            $success[] = "Archivo $file existe";
        } else {
            echo '<span class="status error"></span>' . $file . ' ❌<br>';
            $errors[] = "Archivo $file no existe";
        }
    }
    
    // Verificar directorios de uploads
    $upload_dirs = ['uploads/', 'uploads/payment_proofs/'];
    foreach ($upload_dirs as $dir) {
        if (is_dir($dir)) {
            if (is_writable($dir)) {
                echo '<span class="status ok"></span>' . $dir . ' (escribible) ✅<br>';
                $success[] = "Directorio $dir existe y es escribible";
            } else {
                echo '<span class="status warning"></span>' . $dir . ' (no escribible) ⚠️<br>';
                $warnings[] = "Directorio $dir existe pero no es escribible";
            }
        } else {
            echo '<span class="status warning"></span>' . $dir . ' (no existe) ⚠️<br>';
            $warnings[] = "Directorio $dir no existe";
        }
    }
    echo '</div>';
    
    // 5. Test de funciones específicas
    echo '<div class="section">';
    echo '<h2>5. Test de Funciones Específicas</h2>';
    
    // Test formatPrice
    if (function_exists('formatPrice')) {
        $test_price = formatPrice(1234.56);
        echo '<span class="status ok"></span>formatPrice(1234.56) = ' . $test_price . ' ✅<br>';
    }
    
    // Test sanitizeInput
    if (function_exists('sanitizeInput')) {
        $test_input = sanitizeInput('<script>alert("test")</script>');
        echo '<span class="status ok"></span>sanitizeInput test: ' . htmlspecialchars($test_input) . ' ✅<br>';
    }
    
    // Test validateEmail
    if (function_exists('validateEmail')) {
        $email_test = validateEmail('test@example.com') ? 'válido' : 'inválido';
        echo '<span class="status ok"></span>validateEmail("test@example.com") = ' . $email_test . ' ✅<br>';
    }
    
    // Test CSRF Token
    if (function_exists('generateCSRFToken')) {
        $csrf_token = generateCSRFToken();
        echo '<span class="status ok"></span>CSRF Token generado: ' . substr($csrf_token, 0, 10) . '... ✅<br>';
    }
    
    echo '</div>';
    
    // 6. Verificar configuración PHP
    echo '<div class="section">';
    echo '<h2>6. Configuración PHP</h2>';
    
    $php_settings = [
        'file_uploads' => ini_get('file_uploads'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'session.auto_start' => ini_get('session.auto_start'),
        'session.use_cookies' => ini_get('session.use_cookies')
    ];
    
    foreach ($php_settings as $setting => $value) {
        echo '<strong>' . $setting . ':</strong> ' . ($value ? $value : '0') . '<br>';
    }
    
    echo '</div>';
    
    // 7. Resumen final
    echo '<div class="section">';
    echo '<h2>7. Resumen Final</h2>';
    
    if (!empty($success)) {
        echo '<div class="success">';
        echo '<h4>✅ Elementos funcionando correctamente (' . count($success) . '):</h4>';
        foreach ($success as $s) {
            echo '• ' . $s . '<br>';
        }
        echo '</div>';
    }
    
    if (!empty($warnings)) {
        echo '<div class="warning">';
        echo '<h4>⚠️ Advertencias (' . count($warnings) . '):</h4>';
        foreach ($warnings as $w) {
            echo '• ' . $w . '<br>';
        }
        echo '</div>';
    }
    
    if (!empty($errors)) {
        echo '<div class="error">';
        echo '<h4>❌ Errores encontrados (' . count($errors) . '):</h4>';
        foreach ($errors as $e) {
            echo '• ' . $e . '<br>';
        }
        echo '</div>';
    }
    
    if (empty($errors)) {
        echo '<div class="success">';
        echo '<h3>🎉 ¡Todo parece estar funcionando correctamente!</h3>';
        echo '<p>Las conexiones entre checkout, usuario y carrito deberían funcionar sin problemas.</p>';
        echo '</div>';
    } else {
        echo '<div class="error">';
        echo '<h3>🔧 Se encontraron problemas que necesitan atención</h3>';
        echo '<p>Revisa los errores listados arriba y corrígelos antes de usar el sistema en producción.</p>';
        echo '</div>';
    }
    
    echo '</div>';
    ?>
    
    <div class="section info">
        <h3>📝 Instrucciones</h3>
        <p><strong>1.</strong> Ejecuta este archivo visitando: <code>tu-dominio.com/debug_checkout.php</code></p>
        <p><strong>2.</strong> Revisa todos los elementos marcados con ❌ y corrígelos</p>
        <p><strong>3.</strong> Las advertencias ⚠️ son opcionales pero recomendables</p>
        <p><strong>4.</strong> Una vez todo esté ✅, elimina este archivo por seguridad</p>
        <p><strong>5.</strong> Si necesitas ayuda, copia el output de este debug</p>
    </div>
    
    <div class="section warning">
        <h3>⚠️ IMPORTANTE</h3>
        <p><strong>Este archivo contiene información sensible del sistema.</strong></p>
        <p><strong>ELIMÍNALO después de completar las verificaciones.</strong></p>
        <p>No lo dejes en el servidor de producción.</p>
    </div>
    
    <script>
    // Agregar funcionalidad de copia
    function copyDebugInfo() {
        const debugInfo = document.body.innerText;
        navigator.clipboard.writeText(debugInfo).then(() => {
            alert('Información de debug copiada al portapapeles');
        });
    }
    </script>
    
    <button onclick="copyDebugInfo()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 20px 0;">
        📋 Copiar información de debug
    </button>
    
</body>
</html>