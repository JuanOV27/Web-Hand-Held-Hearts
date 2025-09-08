<?php
/**
 * Configuración de la base de datos para XAMPP
 */
class Database {
    private $host = 'localhost';
    private $db_name = 'handheldhearts_db';
    private $username = 'root';
    private $password = '';
    private $port = 3307; // Puerto específico de XAMPP
    private $conn;

    /**
     * Obtener la conexión a la base de datos
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Cadena de conexión PDO con puerto específico
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8";
            
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
                ]
            );
            
        } catch(PDOException $e) {
            // Log del error para depuración
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            
            // En desarrollo, mostrar el error (remover en producción)
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                echo "Error de conexión: " . $e->getMessage();
            }
            
            return null;
        }

        return $this->conn;
    }

    /**
     * Probar la conexión a la base de datos
     */
    public function testConnection() {
        $conn = $this->getConnection();
        if ($conn !== null) {
            try {
                $stmt = $conn->query("SELECT 1");
                return true;
            } catch(PDOException $e) {
                error_log("Error en test de conexión: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }
}
?>