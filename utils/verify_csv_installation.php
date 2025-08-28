<?php
/**
 * Script de verificación para funcionalidades CSV
 * Ejecutar desde navegador: /utils/verify_csv_installation.php
 */

// Solo ejecutar si es administrador o en desarrollo
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    if (!in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'])) {
        die('Acceso denegado');
    }
}

// Incluir archivos necesarios
require_once '../config/database.php';
require_once '../utils/functions.php';
require_once '../utils/csv_config.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación CSV - HandHeldHearts</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .check { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .test-results { background: #f9f9f9; padding: 10px; margin: 10px 0; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔍 Verificación de Instalación CSV</h1>
    
    <?php
    $checks = [];
    $errors = [];
    $warnings = [];
    
    // 1. Verificar archivos necesarios
    echo "<div class='section'>";
    echo "<h2>📁 Verificación de Archivos</h2>";
    
    $requiredFiles = [
        '../utils/csv_config.php' => 'Configuración CSV',
        '../controllers/AdminController.php' => 'Controlador Admin',
        '../views/admin/manage_admins.php' => 'Vista de gestión'
    ];
    
    foreach ($requiredFiles as $file => $description) {
        if (file_exists($file)) {
            echo "<div class='check'>✅ {$description}: Existe</div>";
            $checks[] = $description;
        } else {
            echo "<div class='error'>❌ {$description}: No encontrado ({$file})</div>";
            $errors[] = $description;
        }
    }
    echo "</div>";
    
    // 2. Verificar clase CSVConfig
    echo "<div class='section'>";
    echo "<h2>🔧 Verificación de Clases</h2>";
    
    if (class_exists('CSVConfig')) {
        echo "<div class='check'>✅ Clase CSVConfig: Disponible</div>";
        
        // Verificar métodos críticos
        $methods = ['generateAdminTemplate', 'validateEmail', 'validateDate', 'csvToArray'];
        foreach ($methods as $method) {
            if (method_exists('CSVConfig', $method)) {
                echo "<div class='check'>✅ Método {$method}: Disponible</div>";
            } else {
                echo "<div class='error'>❌ Método {$method}: No encontrado</div>";
                $errors[] = "CSVConfig::{$method}";
            }
        }
        
        // Probar generación de plantilla
        try {
            $template = CSVConfig::generateAdminTemplate();
            if (!empty($template)) {
                echo "<div class='check'>✅ Generación de plantilla: Funcional</div>";
            } else {
                echo "<div class='warning'>⚠️ Generación de plantilla: Vacía</div>";
                $warnings[] = 'Plantilla CSV vacía';
            }
        } catch (Exception $e) {
            echo "<div class='error'>❌ Generación de plantilla: Error - {$e->getMessage()}</div>";
            $errors[] = 'Error en plantilla CSV';
        }
        
    } else {
        echo "<div class='error'>❌ Clase CSVConfig: No encontrada</div>";
        $errors[] = 'CSVConfig class';
    }
    echo "</div>";
    
    // 3. Verificar base de datos
    echo "<div class='section'>";
    echo "<h2>🗃️ Verificación de Base de Datos</h2>";
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            echo "<div class='check'>✅ Conexión a BD: OK</div>";
            
            // Verificar tablas necesarias
            $requiredTables = [
                'users' => 'Usuarios',
                'admin_sales_tracking' => 'Estadísticas Admin',
                'admin_drops' => 'Drops Admin',
                'activity_logs' => 'Logs de Actividad'
            ];
            
            foreach ($requiredTables as $table => $description) {
                $query = "SHOW TABLES LIKE '{$table}'";
                $stmt = $db->prepare($query);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    echo "<div class='check'>✅ Tabla {$description}: Existe</div>";
                    
                    // Verificar estructura específica para users
                    if ($table === 'users') {
                        $query = "DESCRIBE {$table}";
                        $stmt = $db->prepare($query);
                        $stmt->execute();
                        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        
                        $requiredColumns = ['first_name', 'last_name', 'phone', 'identification', 'payment_method'];
                        $missingColumns = array_diff($requiredColumns, $columns);
                        
                        if (empty($missingColumns)) {
                            echo "<div class='check'>✅ Estructura de users: Completa</div>";
                        } else {
                            echo "<div class='warning'>⚠️ Columnas faltantes en users: " . implode(', ', $missingColumns) . "</div>";
                            $warnings[] = 'Estructura de tabla users incompleta';
                        }
                    }
                    
                } else {
                    echo "<div class='error'>❌ Tabla {$description}: No existe</div>";
                    $errors[] = "Tabla {$table}";
                }
            }
            
        } else {
            echo "<div class='error'>❌ Conexión a BD: Fallida</div>";
            $errors[] = 'Conexión BD';
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error de BD: {$e->getMessage()}</div>";
        $errors[] = 'Error BD: ' . $e->getMessage();
    }
    echo "</div>";
    
    // 4. Verificar permisos de directorio
    echo "<div class='section'>";
    echo "<h2>📂 Verificación de Permisos</h2>";
    
    $directories = [
        '../public/uploads/' => 'Uploads generales',
        '../public/uploads/admin_photos/' => 'Fotos de admin'
    ];
    
    foreach ($directories as $dir => $description) {
        if (is_dir($dir)) {
            if (is_writable($dir)) {
                echo "<div class='check'>✅ {$description}: Escribible</div>";
            } else {
                echo "<div class='warning'>⚠️ {$description}: Sin permisos de escritura</div>";
                $warnings[] = "Permisos en {$dir}";
            }
        } else {
            echo "<div class='warning'>⚠️ {$description}: Directorio no existe</div>";
            $warnings[] = "Directorio {$dir}";
        }
    }
    echo "</div>";
    
    // 5. Pruebas funcionales
    echo "<div class='section'>";
    echo "<h2>🧪 Pruebas Funcionales</h2>";
    
    // Probar validación de email
    try {
        $emailTest = CSVConfig::validateEmail('test@example.com');
        if ($emailTest['valid']) {
            echo "<div class='check'>✅ Validación de email: OK</div>";
        } else {
            echo "<div class='error'>❌ Validación de email: Falla</div>";
            $errors[] = 'Validación email';
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Validación de email: Error - {$e->getMessage()}</div>";
        $errors[] = 'Error validación email';
    }
    
    // Probar validación de fecha
    try {
        $dateTest = CSVConfig::validateDate('15/03/1990');
        if ($dateTest['valid']) {
            echo "<div class='check'>✅ Validación de fecha: OK</div>";
        } else {
            echo "<div class='error'>❌ Validación de fecha: Falla</div>";
            $errors[] = 'Validación fecha';
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Validación de fecha: Error - {$e->getMessage()}</div>";
        $errors[] = 'Error validación fecha';
    }
    
    // Probar generación de contraseña
    try {
        $password = CSVConfig::generateSecurePassword();
        if (strlen($password) >= 12) {
            echo "<div class='check'>✅ Generación de contraseña: OK</div>";
        } else {
            echo "<div class='warning'>⚠️ Generación de contraseña: Muy corta</div>";
            $warnings[] = 'Contraseña corta';
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Generación de contraseña: Error - {$e->getMessage()}</div>";
        $errors[] = 'Error generación contraseña';
    }
    
    echo "</div>";
    
    // Resumen final
    echo "<div class='section'>";
    echo "<h2>📊 Resumen de Verificación</h2>";
    
    $totalChecks = count($checks);
    $totalErrors = count($errors);
    $totalWarnings = count($warnings);
    
    echo "<div class='test-results'>";
    echo "<strong>Resultados:</strong><br>";
    echo "<span class='check'>✅ Verificaciones exitosas: {$totalChecks}</span><br>";
    echo "<span class='warning'>⚠️ Advertencias: {$totalWarnings}</span><br>";
    echo "<span class='error'>❌ Errores: {$totalErrors}</span><br>";
    echo "</div>";
    
    if ($totalErrors === 0) {
        echo "<div class='check'>";
        echo "<h3>🎉 ¡Instalación Completa!</h3>";
        echo "<p>Todas las funcionalidades CSV están correctamente instaladas y funcionando.</p>";
        echo "</div>";
    } else {
        echo "<div class='error'>";
        echo "<h3>🚨 Errores Encontrados</h3>";
        echo "<p>Se encontraron {$totalErrors} errores que deben ser corregidos:</p>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>{$error}</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    if ($totalWarnings > 0) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Advertencias</h3>";
        echo "<p>Se encontraron {$totalWarnings} advertencias que deberían ser revisadas:</p>";
        echo "<ul>";
        foreach ($warnings as $warning) {
            echo "<li>{$warning}</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    echo "</div>";
    
    // Información adicional
    echo "<div class='section'>";
    echo "<h2>📋 Información del Sistema</h2>";
    echo "<pre>";
    echo "PHP Version: " . PHP_VERSION . "\n";
    echo "Max Upload Size: " . ini_get('upload_max_filesize') . "\n";
    echo "Max Post Size: " . ini_get('post_max_size') . "\n";
    echo "Memory Limit: " . ini_get('memory_limit') . "\n";
    echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
    echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
    echo "</pre>";
    echo "</div>";
    ?>
    
    <div class='section'>
        <h2>🔗 Enlaces Útiles</h2>
        <ul>
            <li><a href="../index.php?controller=admin&action=manageAdmins">Gestión de Administradores</a></li>
            <li><a href="../index.php?controller=admin&action=exportAdminsCSV">Exportar CSV</a></li>
            <li><a href="../index.php?controller=admin&action=downloadCSVTemplate">Descargar Plantilla</a></li>
        </ul>
    </div>
    
    <div class='section'>
        <h2>🎯 Próximos Pasos</h2>
        <?php if ($totalErrors === 0): ?>
            <ol>
                <li>Probar exportación de CSV desde la gestión de administradores</li>
                <li>Descargar plantilla CSV y completar datos de prueba</li>
                <li>Probar importación con datos de prueba</li>
                <li>Verificar que se generen contraseñas temporales</li>
                <li>Confirmar que se registren las actividades en logs</li>
            </ol>
        <?php else: ?>
            <ol>
                <li>Corregir los errores listados arriba</li>
                <li>Ejecutar nuevamente este script de verificación</li>
                <li>Consultar la guía de instalación (INSTALACION_CSV.md)</li>
                <li>Verificar estructura de base de datos</li>
            </ol>
        <?php endif; ?>
    </div>

</body>
</html>