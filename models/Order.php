<?php
/**
 * Modelo de Pedidos
 */
class Order {
    // Conexión a la base de datos y nombre de la tabla
    private $conn;
    private $table_name = "orders";

    // Propiedades del objeto
    public $id;
    public $customer_id;
    public $assigned_employee_id;
    public $total_amount;
    public $status;
    public $phone;
    public $address;
    public $special_instructions;
    public $created_at;
    public $updated_at;
    public $assigned_at;

    /**
     * Constructor con $db como conexión a la base de datos
     *
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crear un nuevo pedido
     *
     * @return int|false ID del pedido creado o false en caso de error
     */
    public function create() {
        // Sanear los datos
        $this->customer_id = htmlspecialchars(strip_tags($this->customer_id));
        $this->total_amount = floatval($this->total_amount);
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->special_instructions = htmlspecialchars(strip_tags($this->special_instructions));
        $this->status = 'pending'; // Estado inicial

        // Consulta para insertar el nuevo pedido
        $query = "INSERT INTO " . $this->table_name . "
                  SET customer_id = :customer_id,
                      total_amount = :total_amount,
                      status = :status,
                      phone = :phone,
                      address = :address,
                      special_instructions = :special_instructions,
                      created_at = NOW(),
                      updated_at = NOW()";

        // Preparar la consulta
        $stmt = $this->conn->prepare($query);

        // Vincular los valores
        $stmt->bindParam(":customer_id", $this->customer_id);
        $stmt->bindParam(":total_amount", $this->total_amount);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":special_instructions", $this->special_instructions);

        // Ejecutar la consulta
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Obtener un pedido por su ID
     *
     * @param int $id ID del pedido
     * @return array|false Datos del pedido o false si no se encuentra
     */
    public function getById($id) {
        $query = "SELECT o.*, 
                         u.username as customer_name, 
                         u.email as customer_email,
                         e.username as employee_name
                  FROM " . $this->table_name . " o
                  LEFT JOIN users u ON o.customer_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :id 
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return false;
    }

    /**
     * Obtener pedidos por estado
     *
     * @param string $status Estado del pedido
     * @param int $limit Límite de resultados
     * @return array Lista de pedidos
     */
    public function getByStatus($status, $limit = 50) {
        $query = "SELECT o.*, u.username as customer_name
                  FROM " . $this->table_name . " o
                  LEFT JOIN users u ON o.customer_id = u.id
                  WHERE o.status = :status
                  ORDER BY o.created_at DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener pedidos asignados a un empleado
     *
     * @param int $employeeId ID del empleado
     * @param string $status Estado específico (opcional)
     * @return array Lista de pedidos
     */
    public function getByEmployee($employeeId, $status = null) {
        $whereClause = "WHERE o.assigned_employee_id = :employee_id";
        $params = [':employee_id' => $employeeId];

        if ($status) {
            $whereClause .= " AND o.status = :status";
            $params[':status'] = $status;
        }

        $query = "SELECT o.*, u.username as customer_name
                  FROM " . $this->table_name . " o
                  LEFT JOIN users u ON o.customer_id = u.id
                  {$whereClause}
                  ORDER BY o.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Asignar un pedido a un empleado
     *
     * @param int $orderId ID del pedido
     * @param int $employeeId ID del empleado
     * @return bool
     */
    public function assignToEmployee($orderId, $employeeId) {
        $query = "UPDATE " . $this->table_name . "
                  SET assigned_employee_id = :employee_id,
                      status = 'assigned',
                      assigned_at = NOW(),
                      updated_at = NOW()
                  WHERE id = :order_id AND assigned_employee_id IS NULL";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);

        return $stmt->execute();
    }

    /**
     * Actualizar el estado de un pedido
     *
     * @param int $orderId ID del pedido
     * @param string $newStatus Nuevo estado
     * @param int $userId ID del usuario que realiza el cambio
     * @param string $userType Tipo de usuario (admin, employee)
     * @param string $notes Notas adicionales
     * @return bool
     */
public function updateStatus($orderId, $newStatus, $userId, $notes = '') {
        try {
            $this->conn->beginTransaction();

            // Actualizar el estado del pedido
            $updateQuery = "UPDATE " . $this->table_name . "
                           SET status = :status,
                               updated_at = NOW()
                           WHERE id = :order_id";

            $stmt = $this->conn->prepare($updateQuery);
            $stmt->bindParam(':status', $newStatus);
            $stmt->bindParam(':order_id', $orderId);
            
            if (!$stmt->execute()) {
                $this->conn->rollBack();
                return false;
            }

            // Registrar en el historial
$historyQuery = "INSERT INTO order_history 
                (order_id, user_id, status, notes, created_at)
                VALUES (:order_id, :user_id, :status, :notes, NOW())";

$stmt = $this->conn->prepare($historyQuery);
$stmt->bindParam(':order_id', $orderId);
$stmt->bindParam(':user_id', $userId);
$stmt->bindParam(':status', $newStatus);
$stmt->bindParam(':notes', $notes);
            // Ejecutar la inserción en el historial
            if (!$stmt->execute()) {
                $this->conn->rollBack();
                return false;
            }

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error al actualizar estado del pedido: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener estadísticas de pedidos
     *
     * @param int $employeeId ID del empleado (opcional)
     * @return array Estadísticas
     */
    public function getStatistics($employeeId = null) {
        $stats = [];
        $whereClause = $employeeId ? "WHERE assigned_employee_id = :employee_id" : "";
        $params = $employeeId ? [':employee_id' => $employeeId] : [];

        // Total de pedidos
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " " . $whereClause;
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Pedidos por estado
        $query = "SELECT status, COUNT(*) as count 
                  FROM " . $this->table_name . " " . $whereClause . "
                  GROUP BY status";
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats['by_status'][$row['status']] = $row['count'];
        }

        // Ingresos totales
        $query = "SELECT SUM(total_amount) as total_revenue 
                  FROM " . $this->table_name . " " . $whereClause . "
                  AND status = 'completed'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

        return $stats;
    }

    /**
     * Obtener historial de un pedido
     *
     * @param int $orderId ID del pedido
     * @return array Lista del historial
     */
    public function getHistory($orderId) {
        $query = "SELECT oh.*, u.username
                  FROM order_history oh
                  LEFT JOIN users u ON oh.user_id = u.id
                  WHERE oh.order_id = :order_id
                  ORDER BY oh.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener items de un pedido
     *
     * @param int $orderId ID del pedido
     * @return array Lista de items
     */
    public function getItems($orderId) {
        $query = "SELECT oi.*, p.name as product_name, p.price as product_price
                  FROM order_items oi
                  LEFT JOIN products p ON oi.product_id = p.id
                  WHERE oi.order_id = :order_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Agregar item a un pedido
     *
     * @param int $orderId ID del pedido
     * @param int $productId ID del producto
     * @param int $quantity Cantidad
     * @param float $unitPrice Precio unitario
     * @return bool
     */
    public function addItem($orderId, $productId, $quantity, $unitPrice) {
        $query = "INSERT INTO order_items 
                  (order_id, product_id, quantity, unit_price, created_at)
                  VALUES (:order_id, :product_id, :quantity, :unit_price, NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':product_id', $productId);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':unit_price', $unitPrice);

        return $stmt->execute();
    }

    /**
     * Obtener pedidos con filtros
     *
     * @param array $filters Filtros a aplicar
     * @param int $limit Límite de resultados
     * @param int $offset Offset para paginación
     * @return array Lista de pedidos
     */
    public function getWithFilters($filters = [], $limit = 20, $offset = 0) {
        $conditions = [];
        $params = [];

        // Aplicar filtros
        if (!empty($filters['status'])) {
            $conditions[] = "o.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['employee_id'])) {
            $conditions[] = "o.assigned_employee_id = :employee_id";
            $params[':employee_id'] = $filters['employee_id'];
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "o.customer_id = :customer_id";
            $params[':customer_id'] = $filters['customer_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(o.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(o.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $query = "SELECT o.*, 
                         u.username as customer_name,
                         e.username as employee_name
                  FROM " . $this->table_name . " o
                  LEFT JOIN users u ON o.customer_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  {$whereClause}
                  ORDER BY o.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        // Bind de parámetros de filtros
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        // Bind de parámetros de paginación
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar pedidos con filtros
     *
     * @param array $filters Filtros a aplicar
     * @return int Número total de pedidos
     */
    public function countWithFilters($filters = []) {
        $conditions = [];
        $params = [];

        // Aplicar los mismos filtros que en getWithFilters
        if (!empty($filters['status'])) {
            $conditions[] = "status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['employee_id'])) {
            $conditions[] = "assigned_employee_id = :employee_id";
            $params[':employee_id'] = $filters['employee_id'];
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "customer_id = :customer_id";
            $params[':customer_id'] = $filters['customer_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " " . $whereClause;

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    /**
     * Verificar si un empleado tiene autorización para un pedido
     *
     * @param int $orderId ID del pedido
     * @param int $employeeId ID del empleado
     * @return bool
     */
    public function hasEmployeeAuthorization($orderId, $employeeId) {
        $query = "SELECT id FROM order_authorizations 
                  WHERE order_id = :order_id 
                  AND authorized_employee_id = :employee_id 
                  AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Autorizar a un empleado para gestionar un pedido
     *
     * @param int $orderId ID del pedido
     * @param int $employeeId ID del empleado a autorizar
     * @param int $adminId ID del administrador que autoriza
     * @return bool
     */
    public function authorizeEmployee($orderId, $employeeId, $adminId) {
        $query = "INSERT INTO order_authorizations 
                  (order_id, authorized_employee_id, authorized_by_admin_id, is_active, created_at)
                  VALUES (:order_id, :employee_id, :admin_id, 1, NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->bindParam(':admin_id', $adminId);

        return $stmt->execute();
    }

    /**
     * Obtener pedidos para reporte de ventas
     *
     * @param string $startDate Fecha de inicio
     * @param string $endDate Fecha de fin
     * @return array Lista de pedidos para el reporte
     */
    public function getSalesReport($startDate, $endDate) {
        $query = "SELECT o.*, 
                         u.username as customer_name,
                         e.username as employee_name
                  FROM " . $this->table_name . " o
                  LEFT JOIN users u ON o.customer_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                  AND o.status IN ('completed', 'shipping')
                  ORDER BY o.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener estadísticas de ventas para un período
     *
     * @param string $startDate Fecha de inicio
     * @param string $endDate Fecha de fin
     * @return array Estadísticas de ventas
     */
    public function getSalesStats($startDate, $endDate) {
        $stats = [];

        // Total de pedidos
        $query = "SELECT COUNT(*) as total_orders,
                         SUM(total_amount) as total_revenue,
                         AVG(total_amount) as average_order
                  FROM " . $this->table_name . "
                  WHERE DATE(created_at) BETWEEN :start_date AND :end_date
                  AND status IN ('completed', 'shipping')";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_orders'] = $result['total_orders'] ?? 0;
        $stats['total_revenue'] = $result['total_revenue'] ?? 0;
        $stats['average_order'] = $result['average_order'] ?? 0;

        return $stats;
    }


    
}