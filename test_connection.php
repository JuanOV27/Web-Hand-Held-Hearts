<?php
/**
 * Script de prueba de conexión a la base de datos
 * Úsalo para verificar que la conexión funciona correctamente
 */

// Habilitar mostrar errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir la configuración de base de datos
require_once 'config/database.php';

echo "<h1>🔍 Prueba de Conexión a la Base de Datos</h1>";

// Información del servidor
echo "<h2>📊 Información del Sistema:</h2>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Servidor:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";

// Probar conexión a MySQL sin base de datos específica
echo "<h2>🔌 Probando conexión a MySQL...</h2>";

try {
    $testConn = new PDO(
        "mysql:host=localhost;port=3307;charset=utf8",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p style='color: green;'>✅ Conexión a MySQL exitosa en puerto 3307</p>";
    
    // Verificar bases de datos disponibles
    $stmt = $testConn->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>📁 Bases de datos disponibles:</h3><ul>";
    foreach ($databases as $db) {
        echo "<li>" . htmlspecialchars($db) . "</li>";
    }
    echo "</ul>";
    
    // Verificar si existe la base de datos del proyecto
    if (in_array('handheldhearts_db', $databases)) {
        echo "<p style='color: green;'>✅ Base de datos 'handheldhearts_db' encontrada</p>";
        
        // Probar conexión específica a la base de datos del proyecto
        echo "<h2>🎯 Probando conexión a handheldhearts_db...</h2>";
        
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn !== null) {
            echo "<p style='color: green;'>✅ Conexión a handheldhearts_db exitosa</p>";
            
            // Verificar tablas
            $stmt = $conn->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($tables)) {
                echo "<h3>📋 Tablas en handheldhearts_db:</h3><ul>";
                foreach ($tables as $table) {
                    echo "<li>" . htmlspecialchars($table) . "</li>";
                }
                echo "</ul>";
            } else {
                echo "<p style='color: orange;'>⚠️ La base de datos existe pero no tiene tablas</p>";
            }
            
            // Probar una consulta simple
            try {
                $stmt = $conn->query("SELECT NOW() as current_time");
                $result = $stmt->fetch();
                echo "<p style='color: green;'>✅ Consulta de prueba exitosa: " . $result['current_time'] . "</p>";
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Error en consulta de prueba: " . $e->getMessage() . "</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Error: No se pudo conectar a handheldhearts_db</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Base de datos 'handheldhearts_db' NO encontrada</p>";
        echo "<p><strong>Solución:</strong> Necesitas crear la base de datos. Ve a phpMyAdmin (http://localhost/phpmyadmin) y crea una base de datos llamada 'handheldhearts_db'</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error de conexión a MySQL: " . $e->getMessage() . "</p>";
    
    // Sugerencias basadas en el error
    if (strpos($e->getMessage(), 'Connection refused') !== false) {
        echo "<p><strong>Sugerencia:</strong> MySQL no está ejecutándose en el puerto 3307. Verifica XAMPP.</p>";
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<p><strong>Sugerencia:</strong> Problema de credenciales. Verifica usuario/contraseña.</p>";
    }
}

echo "<hr>";
echo "<h2>🛠️ Próximos pasos:</h2>";
echo "<ol>";
echo "<li>Si ves errores arriba, <strong>copia el mensaje exacto</strong> y compártelo para ayuda específica</li>";
echo "<li>Si todo está verde, el problema podría estar en otra parte del código</li>";
echo "<li>Revisa los logs de errores de Apache en XAMPP para más detalles</li>";
echo "</ol>";

echo "<p style='margin-top: 20px;'><a href='index.php'>← Volver al sitio principal</a></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h1, h2, h3 { color: #333; }
p { margin: 10px 0; }
ul, ol { margin: 10px 0 10px 20px; }
hr { margin: 20px 0; border: 1px solid #ddd; }
</style>