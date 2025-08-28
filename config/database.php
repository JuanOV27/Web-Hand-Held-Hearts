<?php
/**
 * Configuración de la base de datos
 */
class Database {
    private $host = 'localhost';
    private $db_name = 'handheldhearts_db';
    private $username = 'root';
    private $password = '';
    private $port = 3307; // <<--- ¡Añade esta línea!
    private $conn;

    /**
     * Obtener la conexión a la base de datos
     *
     * @return PDO
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Modifica la cadena de conexión PDO para incluir el puerto
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name, // <<--- ¡Modifica esta línea!
                $this->username,
                $this->password
            );
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo "Error de conexión: " . $e->getMessage();
        }

        return $this->conn;
    }
}