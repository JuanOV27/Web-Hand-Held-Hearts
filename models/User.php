<?php
/**
 * Modelo de Usuario - Versión Corregida
 */
class User {
    // Conexión a la base de datos y nombre de la tabla
    private $conn;
    private $table_name = "users";

    // Propiedades del objeto
    public $id;
    public $email;
    public $username;
    public $password;
    public $birthdate;
    public $role;
    public $created_at;
    

    /**
     * Constructor con $db como conexión a la base de datos
     *
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Registra un nuevo usuario - CORREGIDO
     *
     * @return int|false ID del usuario creado o false en caso de error
     */
    public function register() {
        try {
            // Sanear los datos
            $this->email = htmlspecialchars(strip_tags($this->email));
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->birthdate = htmlspecialchars(strip_tags($this->birthdate));
            
            // Encriptar la contraseña
            $password_hash = password_hash($this->password, PASSWORD_BCRYPT);
            
            // Consulta para insertar el nuevo usuario
            $query = "INSERT INTO " . $this->table_name . "
                      SET email = :email,
                          username = :username,
                          password = :password,
                          birthdate = :birthdate,
                          role = :role,
                          created_at = NOW()";
            
            // Preparar la consulta
            $stmt = $this->conn->prepare($query);
            
            // Vincular los valores
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":password", $password_hash);
            $stmt->bindParam(":birthdate", $this->birthdate);
            $stmt->bindParam(":role", $this->role);
            
            // Ejecutar la consulta
            if ($stmt->execute()) {
                // CORREGIDO: Obtener y retornar el ID del usuario creado
                $this->id = $this->conn->lastInsertId();
                return $this->id;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en User::register(): " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("Error general en User::register(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verifica si un usuario existe por su email o username
     *
     * @param string $field Campo a verificar (email o username)
     * @param string $value Valor a buscar
     * @return boolean
     */
    public function userExists($field, $value) {
        try {
            // Sanear el valor
            $value = htmlspecialchars(strip_tags($value));
            
            // Validar el campo
            if (!in_array($field, ['email', 'username'])) {
                return false;
            }
            
            // Consulta para verificar si el usuario existe
            $query = "SELECT id FROM " . $this->table_name . " WHERE " . $field . " = :value LIMIT 1";
            
            // Preparar la consulta
            $stmt = $this->conn->prepare($query);
            
            // Vincular el valor
            $stmt->bindParam(":value", $value);
            
            // Ejecutar la consulta
            $stmt->execute();
            
            // Verificar si se encontró alguna fila
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            error_log("Error en User::userExists(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verifica las credenciales del usuario para el inicio de sesión
     *
     * @param string $username Nombre de usuario o email
     * @param string $password Contraseña
     * @return array|false Datos del usuario o false si las credenciales son incorrectas
     */
    public function login($username, $password) {
        try {
            // Sanear los datos
            $username = htmlspecialchars(strip_tags($username));
            
            // Consulta para obtener el usuario
            $query = "SELECT id, email, username, password, role, birthdate, status
                      FROM " . $this->table_name . " 
                      WHERE (username = :username OR email = :email) 
                      AND status = 'active'
                      LIMIT 1";
            
            // Preparar la consulta
            $stmt = $this->conn->prepare($query);
            
            // Vincular los valores
            $stmt->bindParam(":username", $username);
            $stmt->bindParam(":email", $username);
            
            // Ejecutar la consulta
            $stmt->execute();
            
            // Verificar si se encontró el usuario
            if ($stmt->rowCount() > 0) {
                // Obtener los datos del usuario
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verificar la contraseña
                if (password_verify($password, $row['password'])) {
                    // Actualizar último login
                    $this->updateLastLogin($row['id']);
                    
                    // Devolver los datos del usuario (excepto la contraseña)
                    unset($row['password']);
                    return $row;
                }
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en User::login(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene los datos de un usuario por su ID
     *
     * @param integer $id ID del usuario
     * @return array|false Datos del usuario o false si no se encuentra
     */
    public function getById($id) {
        try {
            // Consulta para obtener el usuario
            $query = "SELECT id, email, username, first_name, last_name, phone, 
                             role, birthdate, created_at, status, last_login
                      FROM " . $this->table_name . " 
                      WHERE id = :id 
                      LIMIT 1";
            
            // Preparar la consulta
            $stmt = $this->conn->prepare($query);
            
            // Vincular el ID
            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
            
            // Ejecutar la consulta
            $stmt->execute();
            
            // Verificar si se encontró el usuario
            if ($stmt->rowCount() > 0) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en User::getById(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza el último login del usuario
     *
     * @param int $userId ID del usuario
     * @return boolean
     */
    private function updateLastLogin($userId) {
        try {
            $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en User::updateLastLogin(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene todos los usuarios por rol
     *
     * @param string $role Rol a filtrar (admin, employee, client)
     * @return array Lista de usuarios
     */
    public function getUsersByRole($role) {
        try {
            $query = "SELECT id, email, username, first_name, last_name, role, 
                             department, status, created_at, last_login
                      FROM " . $this->table_name . " 
                      WHERE role = :role 
                      ORDER BY created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':role', $role);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en User::getUsersByRole(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Actualiza un usuario existente
     *
     * @param int $id ID del usuario
     * @param array $data Datos a actualizar
     * @return boolean
     */
    public function updateUser($id, $data) {
        try {
            $setClause = [];
            $params = [':id' => $id];
            
            // Construir cláusula SET dinámicamente
            if (isset($data['email'])) {
                $setClause[] = "email = :email";
                $params[':email'] = htmlspecialchars(strip_tags($data['email']));
            }
            
            if (isset($data['username'])) {
                $setClause[] = "username = :username";
                $params[':username'] = htmlspecialchars(strip_tags($data['username']));
            }
            
            if (isset($data['first_name'])) {
                $setClause[] = "first_name = :first_name";
                $params[':first_name'] = htmlspecialchars(strip_tags($data['first_name']));
            }
            
            if (isset($data['last_name'])) {
                $setClause[] = "last_name = :last_name";
                $params[':last_name'] = htmlspecialchars(strip_tags($data['last_name']));
            }
            
            if (isset($data['phone'])) {
                $setClause[] = "phone = :phone";
                $params[':phone'] = htmlspecialchars(strip_tags($data['phone']));
            }
            
            if (isset($data['password'])) {
                $setClause[] = "password = :password";
                $params[':password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            }
            
            if (isset($data['department'])) {
                $setClause[] = "department = :department";
                $params[':department'] = htmlspecialchars(strip_tags($data['department']));
            }
            
            if (isset($data['status'])) {
                $setClause[] = "status = :status";
                $params[':status'] = $data['status'];
            }
            
            if (isset($data['role'])) {
                $setClause[] = "role = :role";
                $params[':role'] = $data['role'];
            }
            
            if (empty($setClause)) {
                return false;
            }
            
            $setClause[] = "updated_at = NOW()";
            
            $query = "UPDATE " . $this->table_name . " SET " . implode(", ", $setClause) . " WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            return $stmt->execute($params);
            
        } catch (PDOException $e) {
            error_log("Error en User::updateUser(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina un usuario (soft delete)
     *
     * @param int $id ID del usuario
     * @return boolean
     */
    public function deleteUser($id) {
        try {
            $query = "UPDATE " . $this->table_name . " SET status = 'inactive', updated_at = NOW() WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error en User::deleteUser(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene estadísticas de usuarios
     *
     * @return array Estadísticas
     */
    public function getUserStats() {
        try {
            $stats = [];
            
            // Total por rol
            $query = "SELECT role, COUNT(*) as count FROM " . $this->table_name . " WHERE status = 'active' GROUP BY role";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats['total_' . $row['role']] = $row['count'];
            }
            
            // Usuarios nuevos este mes
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                      AND YEAR(created_at) = YEAR(CURRENT_DATE())
                      AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['new_this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Total de usuarios activos
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " WHERE status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_active'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("Error en User::getUserStats(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Buscar usuarios con filtros
     *
     * @param array $filters Filtros de búsqueda
     * @param int $limit Límite de resultados
     * @param int $offset Offset para paginación
     * @return array Lista de usuarios
     */
    public function searchUsers($filters = [], $limit = 50, $offset = 0) {
        try {
            $conditions = ["status = 'active'"];
            $params = [];
            
            if (!empty($filters['role'])) {
                $conditions[] = "role = :role";
                $params[':role'] = $filters['role'];
            }
            
            if (!empty($filters['search'])) {
                $conditions[] = "(username LIKE :search OR email LIKE :search OR first_name LIKE :search OR last_name LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            if (!empty($filters['department'])) {
                $conditions[] = "department = :department";
                $params[':department'] = $filters['department'];
            }
            
            $whereClause = "WHERE " . implode(" AND ", $conditions);
            
            $query = "SELECT id, email, username, first_name, last_name, role, 
                             department, status, created_at, last_login
                      FROM " . $this->table_name . "
                      {$whereClause}
                      ORDER BY created_at DESC
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en User::searchUsers(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Verifica si una contraseña actual es correcta para un usuario
     *
     * @param int $userId ID del usuario
     * @param string $currentPassword Contraseña actual
     * @return boolean
     */
    public function verifyCurrentPassword($userId, $currentPassword) {
        try {
            $query = "SELECT password FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return password_verify($currentPassword, $row['password']);
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en User::verifyCurrentPassword(): " . $e->getMessage());
            return false;
        }
    }
}