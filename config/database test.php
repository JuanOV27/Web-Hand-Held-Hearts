<?php

/**
 * Clase Database - Adaptada para handheldhearts_db en XAMPP
 * 
 * Maneja la conexión a la base de datos usando PDO
 * 
 * CONFIGURACIÓN PARA XAMPP:
 * - Host: localhost o 127.0.0.1:3307 (según tu configuración)
 * - Usuario: root (por defecto en XAMPP)
 * - Contraseña: vacía por defecto (o la que hayas configurado)
 * - Base de datos: handheldhearts_db
 */
class Database {
    // Parámetros de conexión para XAMPP
    private $host = '127.0.0.1:3307';           // TU CONFIGURACIÓN usa puerto 3307
    private $db_name = 'handheldhearts_db';     // Tu base de datos
    private $username = 'root';                  // Usuario por defecto de XAMPP
    private $password = '';                      // Sin contraseña por defecto en XAMPP
    private $charset = 'utf8mb4';
    private $conn;
    
    /**
     * Conectar a la base de datos
     * 
     * NOTA: Si tu XAMPP usa el puerto estándar 3306, cambia:
     * private $host = 'localhost';
     * 
     * @return PDO|null
     */
    public function connect() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $e) {
            echo "Error de conexión: " . $e->getMessage();
            echo "<br>Verifica que XAMPP esté corriendo (Apache y MySQL)";
            echo "<br>Y que la base de datos 'handheldhearts_db' exista en phpMyAdmin";
            exit;
        }
        
        return $this->conn;
    }
    
    /**
     * Cerrar conexión
     */
    public function disconnect() {
        $this->conn = null;
    }
    
    /**
     * Probar conexión (útil para debugging)
     * 
     * Uso: 
     * $db = new Database();
     * $db->testConnection();
     */
    public function testConnection() {
        $conn = $this->connect();
        if ($conn) {
            echo "✅ Conexión exitosa a la base de datos!<br>";
            echo "📊 Base de datos: " . $this->db_name . "<br>";
            echo "🖥️ Host: " . $this->host . "<br>";
            
            // Probar consulta simple
            try {
                $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
                $result = $stmt->fetch();
                echo "✅ Productos en BD: " . $result['total'] . "<br>";
            } catch(PDOException $e) {
                echo "❌ Error al consultar: " . $e->getMessage();
            }
        } else {
            echo "❌ No se pudo conectar a la base de datos";
        }
    }
}

// DESCOMENTAR LA SIGUIENTE LÍNEA PARA PROBAR LA CONEXIÓN:
// $db = new Database();
// $db->testConnection();