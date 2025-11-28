<?php
/**
 * Controlador de Empleados - Módulo Operativo
 */
class EmployeeController {
    /**
     * Dashboard principal del empleado (método index)
     */
    public function index() {
        $this->dashboard();
    }
    
    /**
     * Dashboard principal del empleado
     */
    public function dashboard() {
        // 🔥 CORREGIDO: Usar las funciones de autenticación actualizadas
        if (!isLoggedIn() || !isEmployee()) {
            setWarningMessage('Acceso denegado. Debe ser un empleado.');
            redirect('index.php?controller=user&action=login');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();
        $employeeId = getUserId();

        // Obtener estadísticas del empleado
        $stats = $this->getEmployeeStats($db, $employeeId);
        
        // Obtener pedidos asignados al empleado
        $assignedOrders = $this->getAssignedOrders($db, $employeeId);
        
        // Obtener mensajes del sistema recientes
        $systemMessages = $this->getSystemMessages($db, 5);

        // Debug: Verificar que todo esté cargado correctamente
        error_log("EmployeeController::dashboard - Usuario ID: " . $employeeId);
        error_log("EmployeeController::dashboard - Stats: " . print_r($stats, true));
        error_log("EmployeeController::dashboard - Assigned Orders: " . count($assignedOrders));

        // Incluir vistas
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'employee/dashboard.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Gestión de pedidos del empleado
     */
    public function manageOrders() {
        // 🔥 CORREGIDO: Usar las funciones de autenticación actualizadas
        if (!isLoggedIn() || !isEmployee()) {
            setWarningMessage('Acceso denegado.');
            redirect('index.php?controller=user&action=login');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();
        $employeeId = getUserId();

        // Filtros
        $status = $_GET['status'] ?? 'all';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        // Obtener pedidos según filtros
        $orders = $this->getFilteredOrders($db, $employeeId, $status, $dateFrom, $dateTo);
        
        // Obtener pedidos disponibles para asignar
        $availableOrders = $this->getAvailableOrders($db);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'employee/manage_orders.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Asignar un pedido al empleado (sistema de comisión)
     */
    public function assignOrder() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $employeeId = getUserId();

    $database = new Database();
    $db = $database->getConnection();

    try {
        // CORREGIDO: Verificar que el pedido esté disponible (incluyendo órdenes con pago ya verificado)
        $checkQuery = "SELECT o.id, o.status, o.assigned_employee_id, pc.status as payment_status
                      FROM orders o
                      LEFT JOIN payment_confirmations pc ON o.id = pc.order_id
                      WHERE o.id = :order_id AND o.status IN ('pending', 'paid')";
        $stmt = $db->prepare($checkQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            setWarningMessage('El pedido no está disponible para asignación.');
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        if ($order['assigned_employee_id']) {
            setWarningMessage('Este pedido ya está asignado a otro empleado.');
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        // Determinar el nuevo estado según el pago
        $newStatus = 'assigned';
        if ($order['payment_status'] === 'verified') {
            $newStatus = 'ready'; // Pago + Empleado = Listo para diseño
        }

        // Asignar el pedido al empleado
        $assignQuery = "UPDATE orders 
                       SET assigned_employee_id = :employee_id,
                           status = :new_status,
                           assigned_at = NOW()
                       WHERE id = :order_id";
        $stmt = $db->prepare($assignQuery);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->bindParam(':new_status', $newStatus);
        $stmt->bindParam(':order_id', $orderId);
        
        if ($stmt->execute()) {
            // Registrar en historial
            $this->logOrderHistory($db, $orderId, $employeeId, $newStatus, 'Pedido asignado al empleado');
            
            $message = ($newStatus === 'ready') 
                ? 'Pedido asignado exitosamente. ¡El pago está verificado, puedes iniciar el diseño!'
                : 'Pedido asignado exitosamente. Esperando verificación de pago para continuar.';
                
            setSuccessMessage($message);
        } else {
            setWarningMessage('Error al asignar el pedido.');
        }

    } catch (Exception $e) {
        error_log("Error al asignar pedido: " . $e->getMessage());
        setWarningMessage('Error interno del servidor.');
    }

    redirect('index.php?controller=employee&action=manageOrders');
}

/**
 * Ver todas las notificaciones del administrador
 */
public function notifications() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php?controller=user&action=login');
        return;
    }

    require_once 'utils/notification_functions.php';
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $filter = $_GET['filter'] ?? 'all'; // all, unread, read
    $type = $_GET['type'] ?? 'all'; // all, low_stock, payment_review, review_request, etc.
    
    $userId = getUserId();
    
    // Construir consulta base
    $database = new Database();
    $db = $database->getConnection();
    
    $whereConditions = ["user_id = :user_id"];
    $params = [':user_id' => $userId];
    
    // Aplicar filtros
    if ($filter === 'unread') {
        $whereConditions[] = "read_at IS NULL";
    } elseif ($filter === 'read') {
        $whereConditions[] = "read_at IS NOT NULL";
    }
    
    if ($type !== 'all') {
        $whereConditions[] = "type = :type";
        $params[':type'] = $type;
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    // Obtener total
    $countQuery = "SELECT COUNT(*) as total FROM notifications {$whereClause}";
    $stmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Configuración de paginación
    $limit = 20;
    $totalPages = ceil($total / $limit);
    $offset = ($page - 1) * $limit;
    
    // Obtener notificaciones
    $query = "SELECT id, title, message, type, action_url, created_at, read_at 
              FROM notifications 
              {$whereClause} 
              ORDER BY created_at DESC 
              LIMIT {$limit} OFFSET {$offset}";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas
    $stats = getNotificationStats($userId);
    
    // Obtener tipos de notificaciones disponibles
    $typesQuery = "SELECT DISTINCT type FROM notifications WHERE user_id = :user_id ORDER BY type";
    $stmt = $db->prepare($typesQuery);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $availableTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/notifications.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Marcar notificación como leída (AJAX)
 */
public function markNotificationRead() {
    if (!isLoggedIn() || !isEmployee()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }
    
    $notificationId = $_POST['notification_id'] ?? null;
    
    if (!$notificationId) {
        echo json_encode(['success' => false, 'message' => 'ID de notificación requerido']);
        return;
    }
    
    require_once 'utils/notification_functions_simple.php';
    
    $success = markNotificationAsRead($notificationId, getUserId());
    
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Notificación marcada como leída' : 'Error al marcar notificación'
    ]);
}
/**
 * Marcar todas las notificaciones como leídas (AJAX)
 */
public function markAllNotificationsRead() {
    if (!isLoggedIn() || !isEmployee()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }
    
    require_once 'utils/notification_functions_simple.php';
    
    $success = markAllNotificationsAsRead(getUserId());
    
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Todas las notificaciones marcadas como leídas' : 'Error al marcar notificaciones'
    ]);
}

/**
 * Obtener conteo de notificaciones (AJAX)
 */
public function getNotificationCount() {
    if (!isLoggedIn() || !isEmployee()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }
    
    require_once 'utils/notification_functions_simple.php';
    
    $stats = getNotificationStats(getUserId());
    
    echo json_encode([
        'success' => true,
        'count' => $stats['unread']
    ]);
}

/**
 * Stream de notificaciones en tiempo real (SSE)
 */
public function notificationStream() {
    if (!isLoggedIn() || !isAdmin()) {
        http_response_code(403);
        exit;
    }
    
    // Configurar headers para SSE
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no'); // Para nginx
    
    // Función para enviar datos
    function sendNotificationData($data) {
        echo "data: " . json_encode($data) . "\n\n";
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }
    
    require_once 'utils/notification_functions.php';
    
    $userId = getUserId();
    $lastCheck = time();
    
    // Enviar heartbeat inicial
    sendNotificationData(['type' => 'heartbeat', 'timestamp' => time()]);
    
    // Loop para verificar nuevas notificaciones
    $maxIterations = 300; // 5 minutos máximo
    $iteration = 0;
    
    while ($iteration < $maxIterations && connection_status() == CONNECTION_NORMAL) {
        $iteration++;
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Verificar nuevas notificaciones desde la última verificación
            $query = "SELECT id, title, message, type, action_url, created_at 
                      FROM notifications 
                      WHERE user_id = :user_id 
                      AND created_at > FROM_UNIXTIME(:last_check)
                      AND read_at IS NULL
                      ORDER BY created_at DESC";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':last_check', $lastCheck);
            $stmt->execute();
            
            $newNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($newNotifications as $notification) {
                sendNotificationData([
                    'type' => 'new_notification',
                    'id' => $notification['id'],
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'notification_type' => $notification['type'],
                    'action_url' => $notification['action_url'],
                    'timestamp' => strtotime($notification['created_at'])
                ]);
            }
            
            $lastCheck = time();
            
            // Enviar heartbeat cada 30 segundos
            if ($iteration % 30 == 0) {
                sendNotificationData(['type' => 'heartbeat', 'timestamp' => time()]);
            }
            
            sleep(1); // Esperar 1 segundo
            
        } catch (Exception $e) {
            error_log("Error en notification stream: " . $e->getMessage());
            sendNotificationData(['type' => 'error', 'message' => 'Error interno']);
            break;
        }
        
        // Verificar si la conexión está cerrada
        if (connection_aborted()) {
            break;
        }
    }
    
    exit;
}

/**
 * Ejecutar verificaciones automáticas de notificaciones (para cron job)
 */
public function runNotificationChecks() {
    // Esta función puede ser llamada desde un cron job
    // Solo permitir acceso desde localhost o con token especial
    
    $allowedIps = ['127.0.0.1', '::1'];
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
    $token = $_GET['token'] ?? '';
    
    // Token secreto para acceso desde cron
    $validToken = md5('notification_check_' . date('Y-m-d'));
    
    if (!in_array($clientIp, $allowedIps) && $token !== $validToken) {
        http_response_code(403);
        echo json_encode(['error' => 'Acceso denegado']);
        return;
    }
    
    require_once 'utils/notification_functions.php';
    
    $success = runNotificationChecks();
    
    echo json_encode([
        'success' => $success,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => $success ? 'Verificaciones completadas' : 'Error en verificaciones'
    ]);
}

/**
 * Eliminar notificación
 */
public function deleteNotification() {
    if (!isLoggedIn() || !isAdmin()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }
    
    $notificationId = $_POST['notification_id'] ?? null;
    
    if (!$notificationId) {
        echo json_encode(['success' => false, 'message' => 'ID de notificación requerido']);
        return;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "DELETE FROM notifications 
              WHERE id = :notification_id AND user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':notification_id', $notificationId);
    $stmt->bindParam(':user_id', getUserId());
    
    $success = $stmt->execute();
    
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Notificación eliminada' : 'Error al eliminar notificación'
    ]);
}

/**
 * Configurar preferencias de notificaciones
 */
public function notificationSettings() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php?controller=user&action=login');
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Guardar configuraciones
        $settings = [
            'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
            'low_stock_alerts' => isset($_POST['low_stock_alerts']) ? 1 : 0,
            'payment_alerts' => isset($_POST['payment_alerts']) ? 1 : 0,
            'review_alerts' => isset($_POST['review_alerts']) ? 1 : 0,
            'order_alerts' => isset($_POST['order_alerts']) ? 1 : 0
        ];
        
        $database = new Database();
        $db = $database->getConnection();
        $userId = getUserId();
        
        foreach ($settings as $key => $value) {
            $query = "INSERT INTO user_preferences (user_id, preference_key, preference_value) 
                      VALUES (:user_id, :key, :value) 
                      ON DUPLICATE KEY UPDATE preference_value = :value";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':key', $key);
            $stmt->bindParam(':value', $value);
            $stmt->execute();
        }
        
        setSuccessMessage('Configuraciones de notificaciones guardadas correctamente');
        redirect('index.php?controller=admin&action=notificationSettings');
        return;
    }
    
    // Obtener configuraciones actuales
    $database = new Database();
    $db = $database->getConnection();
    $userId = getUserId();
    
    $query = "SELECT preference_key, preference_value 
              FROM user_preferences 
              WHERE user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    $preferences = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $preferences[$row['preference_key']] = $row['preference_value'];
    }
    
    // Valores por defecto
    $defaultSettings = [
        'email_notifications' => 1,
        'low_stock_alerts' => 1,
        'payment_alerts' => 1,
        'review_alerts' => 1,
        'order_alerts' => 1
    ];
    
    foreach ($defaultSettings as $key => $value) {
        if (!isset($preferences[$key])) {
            $preferences[$key] = $value;
        }
    }
    
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/notification_settings.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Dashboard de notificaciones con estadísticas
 */
public function notificationDashboard() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php?controller=user&action=login');
        return;
    }
    
    require_once 'utils/notification_functions.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Estadísticas generales del sistema
    $stats = [];
    
    // Productos con stock bajo
    $query = "SELECT COUNT(*) as count FROM products 
              WHERE type = 'stock' AND status = 'active' 
              AND stock <= min_stock AND stock > 0";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['low_stock_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Productos agotados
    $query = "SELECT COUNT(*) as count FROM products 
              WHERE type = 'stock' AND status = 'active' AND stock = 0";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['out_of_stock_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pagos pendientes
    $query = "SELECT COUNT(*) as count FROM orders 
              WHERE payment_status = 'pending' 
              AND payment_proof IS NOT NULL 
              AND status != 'cancelled'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['pending_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pedidos entregados sin reseñas
    $query = "SELECT COUNT(DISTINCT o.id) as count 
              FROM orders o
              LEFT JOIN reviews r ON r.order_id = o.id
              WHERE o.status = 'delivered' 
              AND r.id IS NULL
              AND o.delivered_at < DATE_SUB(NOW(), INTERVAL 3 DAY)
              AND o.delivered_at > DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['review_opportunities'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Notificaciones por tipo en los últimos 7 días
    $query = "SELECT type, COUNT(*) as count 
              FROM notifications 
              WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
              GROUP BY type
              ORDER BY count DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $notificationsByType = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Actividad de notificaciones por día (últimos 30 días)
    $query = "SELECT DATE(created_at) as date, COUNT(*) as count 
              FROM notifications 
              WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY DATE(created_at)
              ORDER BY date";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $dailyActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/notification_dashboard.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * MÉTODO ALTERNATIVO: Si el anterior no funciona, usar este que es más directo
 */
private function getOrderDetailsDebug($db, $orderId, $employeeId) {
    try {
        // Primero verificar que el pedido existe y está asignado al empleado
        $checkQuery = "SELECT COUNT(*) as total FROM orders 
                       WHERE id = :order_id AND assigned_employee_id = :employee_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($count == 0) {
            error_log("DEBUG: No se encontró pedido $orderId para empleado $employeeId");
            
            // Verificar si el pedido existe
            $existsQuery = "SELECT id, assigned_employee_id FROM orders WHERE id = :order_id";
            $stmt = $db->prepare($existsQuery);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            $orderCheck = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($orderCheck) {
                error_log("DEBUG: Pedido existe pero está asignado al empleado ID: " . $orderCheck['assigned_employee_id']);
            } else {
                error_log("DEBUG: Pedido no existe en la base de datos");
            }
            
            return false;
        }
        
        // Si llegamos aquí, el pedido existe y está asignado al empleado
        $query = "SELECT o.*, 
                         u.username as customer_name, 
                         u.email as customer_email,
                         e.username as employee_name
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :order_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error en getOrderDetailsDebug: " . $e->getMessage());
        return false;
    }
}

/**
 * Ver detalles de un pedido específico - MÉTODO ACTUALIZADO CON DEBUG
 */
public function viewOrder() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $orderId = $_GET['id'] ?? 0;
    $employeeId = getUserId();

    // Log para debug
    error_log("DEBUG viewOrder: Intentando acceder al pedido $orderId con empleado $employeeId");

    $database = new Database();
    $db = $database->getConnection();

    // Usar método debug para obtener más información
    $order = $this->getOrderDetailsDebug($db, $orderId, $employeeId);
    
    if (!$order) {
        // Proporcionar mensaje más específico
        setWarningMessage('Pedido no encontrado o no tienes permisos para verlo. (ID: ' . $orderId . ', Empleado: ' . $employeeId . ')');
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    // Resto del código igual...
    $orderItems = $this->getOrderItems($db, $orderId);
    $orderHistory = $this->getOrderHistory($db, $orderId);
    $chatMessages = $this->getChatMessagesInternal($db, $orderId);
    
    $productReviews = [];
    if ($order['status'] === 'delivered') {
        try {
            $productReviews = $this->getOrderProductReviewsSafe($orderId, $order['user_id']);
        } catch (Exception $e) {
            error_log("Error cargando reseñas en viewOrder: " . $e->getMessage());
            $productReviews = [];
        }
    }
    
    $processReport = null;
    if ($order['status'] === 'delivered') {
        try {
            $reportQuery = "SELECT * FROM order_process_reports WHERE order_id = :order_id";
            $stmt = $db->prepare($reportQuery);
            $stmt->execute([':order_id' => $orderId]);
            $processReport = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error cargando reporte: " . $e->getMessage());
            $processReport = null;
        }
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'employee/view_order.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}


/**
 * Valida si un empleado puede avanzar a la siguiente fase
 */
private function canAdvanceToDesigning($orderId) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT o.status, pc.status as payment_status
              FROM orders o
              LEFT JOIN payment_confirmations pc ON o.id = pc.order_id
              WHERE o.id = :order_id";
              
    $stmt = $db->prepare($query);
    $stmt->execute([':order_id' => $orderId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Solo puede avanzar a designing si:
    // 1. La orden está en estado 'ready' (empleado + pago confirmado)
    // 2. O el pago está verificado
    return ($data['status'] === 'ready') || ($data['payment_status'] === 'verified');
}

/**
 * Actualiza el estado de una orden con validaciones (CON BLOQUEO POR PAGO RECHAZADO)
 */
public function updateOrderStatus() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $newStatus = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $employeeId = getUserId();

    // 🔒 VALIDACIÓN CRÍTICA: Verificar si hay pago rechazado
    if (hasRejectedPayment($orderId)) {
        $rejectionReason = getLastRejectionReason($orderId);
        setWarningMessage('🚫 PEDIDO BLOQUEADO: No puedes cambiar el estado porque este pedido tiene un pago RECHAZADO. 
                          Contacta al administrador para que verifique un nuevo comprobante de pago.
                          
                          📋 Motivo del rechazo: ' . ($rejectionReason ?? 'No especificado'));
        redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
        return;
    }

    // VALIDACIÓN CRÍTICA: No permitir avance a designing sin pago verificado
    if ($newStatus === 'designing' && !canAdvanceToDesigning($orderId)) {
        setWarningMessage('❌ No puedes iniciar el diseño hasta que el pago sea verificado por un administrador.');
        redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que la orden está asignada al empleado
        $checkQuery = "SELECT id, status, assigned_employee_id 
                      FROM orders 
                      WHERE id = :order_id AND assigned_employee_id = :employee_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            setWarningMessage('No tienes permiso para actualizar esta orden.');
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        // Actualizar el estado
        $updateQuery = "UPDATE orders 
                       SET status = :status, updated_at = NOW()
                       WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->bindParam(':status', $newStatus);
        $stmt->bindParam(':order_id', $orderId);
        
        if ($stmt->execute()) {
            // Registrar en historial
            $historyNotes = $notes ? $notes : "Estado actualizado a: " . $newStatus;
            $this->logOrderHistory($db, $orderId, $employeeId, $newStatus, $historyNotes);
            
            setSuccessMessage('✅ Estado del pedido actualizado exitosamente.');
        } else {
            setWarningMessage('Error al actualizar el estado del pedido.');
        }

    } catch (Exception $e) {
        error_log("Error al actualizar estado: " . $e->getMessage());
        setWarningMessage('Error interno del servidor.');
    }

    redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
}

    /**
     * Enviar mensaje de chat al cliente
     */
    public function sendChatMessage() {
        // 🔥 CORREGIDO: Usar las funciones de autenticación actualizadas
        if (!isLoggedIn() || !isEmployee()) {
            setWarningMessage('Acceso denegado.');
            redirect('index.php');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        $orderId = $_POST['order_id'] ?? 0;
        $message = trim($_POST['message'] ?? '');
        $employeeId = getUserId();

        if (empty($message)) {
            setWarningMessage('El mensaje no puede estar vacío.');
            redirect("index.php?controller=employee&action=viewOrder&id={$orderId}");
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Insertar mensaje
            $insertQuery = "INSERT INTO order_chat (
                              order_id, sender_id, sender_type, message, created_at
                            ) VALUES (
                              :order_id, :sender_id, 'employee', :message, NOW()
                            )";
            $stmt = $db->prepare($insertQuery);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':sender_id', $employeeId);
            $stmt->bindParam(':message', $message);
            
            if ($stmt->execute()) {
                setSuccessMessage('Mensaje enviado al cliente.');
            } else {
                setWarningMessage('Error al enviar el mensaje.');
            }

        } catch (Exception $e) {
            error_log("Error al enviar mensaje: " . $e->getMessage());
            setWarningMessage('Error interno del servidor.');
        }

        redirect("index.php?controller=employee&action=viewOrder&id={$orderId}");
    }

/**
 * Sube evidencia para una fase específica (CON BLOQUEO POR PAGO RECHAZADO)
 */
public function uploadPhaseEvidence() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $phase = $_POST['phase'] ?? '';
    $description = $_POST['evidence_description'] ?? '';
    $employeeId = getUserId();

    // 🔒 VALIDACIÓN CRÍTICA: Verificar si hay pago rechazado
    if (hasRejectedPayment($orderId)) {
        $rejectionReason = getLastRejectionReason($orderId);
        setWarningMessage('🚫 PEDIDO BLOQUEADO: No puedes subir evidencias porque este pedido tiene un pago RECHAZADO. 
                          El cliente debe corregir el comprobante de pago según las indicaciones del administrador.
                          
                          📋 Motivo del rechazo: ' . ($rejectionReason ?? 'No especificado') . '
                          
                          ⏳ Espera a que se apruebe un nuevo comprobante válido.');
        redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
        return;
    }

    // Validar que la fase sea válida
    $validPhases = ['designing', 'manufacturing', 'finished', 'shipped'];
    if (!in_array($phase, $validPhases)) {
        setWarningMessage('Fase no válida.');
        redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que la orden pertenece al empleado y está en la fase correcta
        $checkQuery = "SELECT id, status FROM orders 
                      WHERE id = :order_id AND assigned_employee_id = :employee_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId, ':employee_id' => $employeeId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order || $order['status'] !== $phase) {
            setWarningMessage('No puedes subir evidencia para esta fase en este momento.');
            redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
            return;
        }

        // Procesar archivo subido
        if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = "public/uploads/evidence/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = $_FILES['evidence_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];

            if (!in_array($fileExtension, $allowedExtensions)) {
                setWarningMessage('Tipo de archivo no permitido.');
                redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
                return;
            }

            // Generar nombre único
            $uniqueFileName = "evidence_{$orderId}_{$phase}_" . uniqid() . "." . $fileExtension;
            $filePath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($_FILES['evidence_file']['tmp_name'], $filePath)) {
                // Guardar en base de datos
                $insertQuery = "INSERT INTO order_phase_evidence 
                               (order_id, phase, evidence_type, file_path, file_name, description, uploaded_by) 
                               VALUES (:order_id, :phase, :evidence_type, :file_path, :file_name, :description, :uploaded_by)";
                
                $evidenceType = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif']) ? 'image' : 'document';
                
                $stmt = $db->prepare($insertQuery);
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':phase' => $phase,
                    ':evidence_type' => $evidenceType,
                    ':file_path' => $filePath,
                    ':file_name' => $fileName,
                    ':description' => $description,
                    ':uploaded_by' => $employeeId
                ]);

                // Registrar en historial
                $this->logOrderHistory($db, $orderId, $employeeId, $phase, 
                    "Evidencia subida para fase {$phase}: {$description}");

                setSuccessMessage('✅ Evidencia subida exitosamente.');
            } else {
                setWarningMessage('Error al subir el archivo.');
            }
        } else {
            setWarningMessage('No se pudo procesar el archivo.');
        }

    } catch (Exception $e) {
        error_log("Error subiendo evidencia: " . $e->getMessage());
        setWarningMessage('Error interno del servidor.');
    }

    redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
}

/**
 * Avanza a la siguiente fase del pedido (CON BLOQUEO POR PAGO RECHAZADO)
 */
public function advanceToNextPhase() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $nextPhase = $_POST['next_phase'] ?? '';
    $employeeId = getUserId();

    // 🔒 VALIDACIÓN CRÍTICA: Verificar si hay pago rechazado
    if (hasRejectedPayment($orderId)) {
        $rejectionReason = getLastRejectionReason($orderId);
        setWarningMessage('🚫 PEDIDO BLOQUEADO: No puedes avanzar fases porque este pedido tiene un pago RECHAZADO. 
                          El administrador debe aprobar un nuevo comprobante de pago válido antes de continuar.
                          
                          📋 Motivo del rechazo: ' . ($rejectionReason ?? 'No especificado') . '
                          
                          💡 Solicita al cliente que suba un nuevo comprobante de pago correcto.');
        redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que la orden pertenece al empleado
        $checkQuery = "SELECT id, status FROM orders 
                      WHERE id = :order_id AND assigned_employee_id = :employee_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId, ':employee_id' => $employeeId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no encontrada o no tienes permisos.');
        }

        // Verificar que existen evidencias para la fase actual
        $currentPhase = $order['status'];
        if (in_array($currentPhase, ['designing', 'manufacturing', 'finished'])) {
            $evidenceQuery = "SELECT COUNT(*) as evidence_count FROM order_phase_evidence 
                             WHERE order_id = :order_id AND phase = :phase";
            $stmt = $db->prepare($evidenceQuery);
            $stmt->execute([':order_id' => $orderId, ':phase' => $currentPhase]);
            $evidenceResult = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($evidenceResult['evidence_count'] == 0) {
                throw new Exception('Debes subir al menos una evidencia antes de avanzar.');
            }
        }

        // Actualizar estado de la orden
        $updateQuery = "UPDATE orders SET status = :new_status, updated_at = NOW() WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([':new_status' => $nextPhase, ':order_id' => $orderId]);

        // Registrar en historial
        $phaseNames = [
            'designing' => 'Diseño',
            'manufacturing' => 'Producción',
            'finished' => 'Terminado',
            'shipped' => 'Enviado'
        ];
        
        $phaseName = $phaseNames[$nextPhase] ?? $nextPhase;
        $this->logOrderHistory($db, $orderId, $employeeId, $nextPhase, 
            "Fase avanzada a: {$phaseName}");

        $db->commit();
        setSuccessMessage("✅ Pedido avanzado a fase: {$phaseName}");

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
}
// DENTRO DE EmployeeController.php - REEMPLAZAR el método generateProcessReport

/**
 * Genera el reporte PDF del proceso (CORREGIDO)
 */
public function generateProcessReport($orderId, $employeeId, $db) {
    require_once UTILS_PATH . 'pdf_generator.php';

    try {
        // Obtener datos completos de la orden
        $orderQuery = "SELECT o.*, 
                             u.username as customer_username, 
                             u.email as customer_email,
                             u.phone as customer_phone,
                             e.first_name as employee_first_name, 
                             e.last_name as employee_last_name,
                             e.username as employee_username
                       FROM orders o
                       LEFT JOIN users u ON o.user_id = u.id
                       LEFT JOIN users e ON o.assigned_employee_id = e.id
                       WHERE o.id = :order_id";
        
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$orderData) {
            throw new Exception("No se encontró la orden con ID: {$orderId}");
        }

        // Obtener items del pedido
        $itemsQuery = "SELECT od.*, 
                             p.name as product_name, 
                             p.description as product_description,
                             c.name as category_name
                       FROM order_details od
                       LEFT JOIN products p ON od.product_id = p.id
                       LEFT JOIN categories c ON p.category_id = c.id
                       WHERE od.order_id = :order_id";
        
        $stmt = $db->prepare($itemsQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener historial
        $historyQuery = "SELECT oh.*, 
                               u.first_name, 
                               u.last_name, 
                               u.username, 
                               oh.user_type
                        FROM order_history oh
                        LEFT JOIN users u ON oh.user_id = u.id
                        WHERE oh.order_id = :order_id
                        ORDER BY oh.created_at ASC";
        
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener evidencias
        $evidenceQuery = "SELECT ope.*, 
                                u.first_name, 
                                u.last_name
                         FROM order_phase_evidence ope
                         LEFT JOIN users u ON ope.uploaded_by = u.id
                         WHERE ope.order_id = :order_id
                         ORDER BY ope.phase, ope.created_at";
        
        $stmt = $db->prepare($evidenceQuery);
        $stmt->execute([':order_id' => $orderId]);
        $evidences = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Crear directorio si no existe
        $reportsDir = "public/uploads/reports/";
        if (!is_dir($reportsDir)) {
            mkdir($reportsDir, 0755, true);
        }

        // Generar nombre de archivo
        $fileName = "reporte_proceso_orden_" . str_pad($orderId, 8, '0', STR_PAD_LEFT) . "_" . date('Ymd_His') . ".pdf";
        $filePath = $reportsDir . $fileName;

        // Generar reporte
        $pdfGenerator = new PDFGenerator();
        $generatedPath = $pdfGenerator->generateProcessReport(
            $orderData, 
            $orderItems, 
            $orderHistory, 
            $evidences, 
            $filePath
        );

        // Verificar que el archivo se creó
        if (!file_exists($generatedPath)) {
            throw new Exception("El archivo de reporte no se generó correctamente");
        }

        return $generatedPath;

    } catch (Exception $e) {
        error_log("Error generando reporte para orden {$orderId}: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        throw new Exception("Error al generar el reporte: " . $e->getMessage());
    }
}

/**
 * Confirmar entrega por parte del empleado
 */
public function confirmDelivery() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $notes = $_POST['delivery_notes'] ?? '';
    $employeeId = getUserId();

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que la orden está en estado "shipped"
        $checkQuery = "SELECT id, status, customer_confirmed_at FROM orders 
                      WHERE id = :order_id AND assigned_employee_id = :employee_id AND status = 'shipped'";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId, ':employee_id' => $employeeId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no válida para confirmar entrega.');
        }

        // Registrar confirmación del empleado
        $confirmQuery = "INSERT INTO delivery_confirmations 
                        (order_id, confirmed_by, confirmation_type, notes, ip_address) 
                        VALUES (:order_id, :confirmed_by, 'employee', :notes, :ip_address)";
        $stmt = $db->prepare($confirmQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':confirmed_by' => $employeeId,
            ':notes' => $notes,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);

        // Actualizar orden
        $updateFields = [
            'employee_confirmed_at = NOW()',
            'delivery_confirmation_type = CASE 
                WHEN customer_confirmed_at IS NOT NULL THEN "both" 
                ELSE "employee" 
            END'
        ];

        // Si el cliente ya confirmó O si solo confirmamos como empleado, marcar como delivered
        if ($order['customer_confirmed_at'] || !$order['customer_confirmed_at']) {
            $updateFields[] = 'status = "delivered"';
            $updateFields[] = 'delivered_at = NOW()';
        }

        $updateQuery = "UPDATE orders SET " . implode(', ', $updateFields) . " WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([':order_id' => $orderId]);

        // Registrar en historial
        $this->logOrderHistory($db, $orderId, $employeeId, 'delivered', 
            'Entrega confirmada por empleado: ' . $notes);

        // Si se marcó como delivered, generar reporte
        if ($order['customer_confirmed_at'] || !$order['customer_confirmed_at']) {
            try {
                $reportPath = $this->generateProcessReport($orderId, $employeeId, $db);
                // Guardar referencia del reporte en la BD
                $reportQuery = "INSERT INTO order_process_reports (order_id, generated_by, report_path) 
                               VALUES (:order_id, :generated_by, :report_path)
                               ON DUPLICATE KEY UPDATE 
                               generated_by = VALUES(generated_by), 
                               report_path = VALUES(report_path), 
                               generated_at = NOW()";
                $stmt = $db->prepare($reportQuery);
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':generated_by' => $employeeId,
                    ':report_path' => $reportPath
                ]);
            } catch (Exception $e) {
                // No fallar si el reporte falla
                error_log("Error generando reporte para orden $orderId: " . $e->getMessage());
            }
        }

        $db->commit();
        setSuccessMessage('Entrega confirmada exitosamente.');

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
}

/**
 * Verificar el estado de progreso de la orden (CORREGIDO)
 */
private function checkPhaseTransition($currentStatus, $newStatus) {
    $validTransitions = [
        'pending' => ['assigned'],
        'assigned' => ['paid'],
        'paid' => ['ready'],
        'ready' => ['designing'],
        'designing' => ['manufacturing'],
        'manufacturing' => ['finished'],
        'finished' => ['shipped'],
        'shipped' => ['delivered'], // ← ESTA ES LA LÍNEA IMPORTANTE
        'delivered' => [] // Estado final
    ];

    return isset($validTransitions[$currentStatus]) && 
           in_array($newStatus, $validTransitions[$currentStatus]);
}

/**
 * Avanzar fase del pedido (MÉTODO CORREGIDO)
 */
public function advancePhase() {
    if (!isLoggedIn() || !isEmployee()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $newPhase = $_POST['new_phase'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $employeeId = getUserId();

    if (!$orderId || !$newPhase) {
        setWarningMessage('Datos incompletos.');
        redirect('index.php?controller=employee&action=manageOrders');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Obtener estado actual
        $checkQuery = "SELECT id, status FROM orders 
                      WHERE id = :order_id AND assigned_employee_id = :employee_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId, ':employee_id' => $employeeId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no encontrada o no asignada a este empleado.');
        }

        // Verificar transición válida
        if (!$this->checkPhaseTransition($order['status'], $newPhase)) {
            throw new Exception('Transición de fase no válida: ' . $order['status'] . ' → ' . $newPhase);
        }

        // Actualizar orden
        $updateQuery = "UPDATE orders SET status = :new_status, updated_at = NOW() WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([':new_status' => $newPhase, ':order_id' => $orderId]);

        // Registrar en historial
        $this->logOrderHistory($db, $orderId, $employeeId, $newPhase, 
            'Fase avanzada a: ' . ucfirst($newPhase) . ($notes ? ' - ' . $notes : ''));

        $db->commit();
        setSuccessMessage('Fase actualizada exitosamente a: ' . ucfirst($newPhase));

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=employee&action=viewOrder&id=' . $orderId);
}

/**
 * Obtener reseñas de productos de una orden de forma segura
 */
private function getOrderProductReviewsSafe($orderId, $userId = null) {
    try {
        // Si no se proporciona userId, usar el del usuario actual
        if ($userId === null) {
            $userId = getUserId();
        }
        
        // Verificar que el modelo Review esté disponible
        if (!class_exists('Review')) {
            if (file_exists(MODELS_PATH . 'Review.php')) {
                require_once MODELS_PATH . 'Review.php';
            } else {
                error_log("Modelo Review no encontrado");
                return [];
            }
        }
        
        // Crear instancia del modelo Review
        $reviewModel = new Review();
        
        // Obtener reseñas
        return $reviewModel->getOrderProductReviews($userId, $orderId);
        
    } catch (Exception $e) {
        error_log("Error obteniendo reseñas de productos: " . $e->getMessage());
        return [];
    }
}

/**
 * Verificar si un usuario puede crear reseñas para una orden
 */
private function canCreateReviewsForOrder($orderId, $userId = null) {
    try {
        if ($userId === null) {
            $userId = getUserId();
        }
        
        $database = new Database();
        $db = $database->getConnection();
        
        // Verificar que la orden esté entregada y pertenezca al usuario
        $query = "SELECT COUNT(*) as count 
                  FROM orders 
                  WHERE id = :order_id 
                  AND user_id = :user_id 
                  AND status = 'delivered'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
        
    } catch (Exception $e) {
        error_log("Error verificando permisos de reseña: " . $e->getMessage());
        return false;
    }
}

/**
 * Descarga el reporte de proceso
 */
public function downloadProcessReport() {
    if (!isLoggedIn() || (!isEmployee() && !isAdmin())) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $orderId = $_GET['order_id'] ?? 0;
    $userId = getUserId();

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que existe el reporte
        $reportQuery = "SELECT opr.*, o.assigned_employee_id 
                       FROM order_process_reports opr
                       JOIN orders o ON opr.order_id = o.id
                       WHERE opr.order_id = :order_id";
        $stmt = $db->prepare($reportQuery);
        $stmt->execute([':order_id' => $orderId]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            setWarningMessage('Reporte no encontrado.');
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        // Verificar permisos
        if (isEmployee() && $report['assigned_employee_id'] != $userId) {
            setWarningMessage('No tienes permisos para descargar este reporte.');
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        // Verificar que existe el archivo
        if (file_exists($report['report_path'])) {
            // Configurar headers para descarga
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="reporte_pedido_' . str_pad($orderId, 5, '0', STR_PAD_LEFT) . '.pdf"');
            header('Content-Length: ' . filesize($report['report_path']));
            
            // Enviar archivo
            readfile($report['report_path']);
            exit;
        } else {
            setWarningMessage('Archivo de reporte no encontrado.');
        }

    } catch (Exception $e) {
        error_log("Error descargando reporte: " . $e->getMessage());
        setWarningMessage('Error al descargar el reporte.');
    }

    redirect('index.php?controller=employee&action=manageOrders');
}




    /**
     * Gestión de mensajes del sistema
     */
    public function systemMessages() {
        // 🔥 CORREGIDO: Usar las funciones de autenticación actualizadas
        if (!isLoggedIn() || !isEmployee()) {
            setWarningMessage('Acceso denegado.');
            redirect('index.php');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        // Filtros
        $type = $_GET['type'] ?? 'all';
        $page = max(1, $_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;

        // Obtener mensajes del sistema
        $messages = $this->getSystemMessagesPaginated($db, $type, $limit, $offset);
        
        // Obtener total para paginación
        $totalMessages = $this->getSystemMessagesCount($db, $type);
        $totalPages = ceil($totalMessages / $limit);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'employee/system_messages.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    // =================== MÉTODOS PRIVADOS ===================

    /**
     * Obtener estadísticas del empleado
     */
    private function getEmployeeStats($db, $employeeId) {
        $stats = [
            'assigned_orders' => 0,
            'completed_orders' => 0,
            'pending_orders' => 0,
            'total_commission' => 0
        ];

        try {
            // Pedidos asignados
            $query = "SELECT COUNT(*) as count FROM orders WHERE assigned_employee_id = :employee_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            $stats['assigned_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Pedidos completados
            $query = "SELECT COUNT(*) as count FROM orders WHERE assigned_employee_id = :employee_id AND status = 'completed'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            $stats['completed_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Pedidos pendientes
            $query = "SELECT COUNT(*) as count FROM orders WHERE assigned_employee_id = :employee_id AND status IN ('assigned', 'design', 'creation', 'finishing', 'shipping')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            $stats['pending_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas del empleado: " . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Obtener pedidos asignados al empleado
     */
    private function getAssignedOrders($db, $employeeId) {
        try {
            $query = "SELECT o.*, u.username as customer_name 
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      WHERE o.assigned_employee_id = :employee_id
                      ORDER BY o.created_at DESC
                      LIMIT 10";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener pedidos asignados: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener pedidos disponibles para asignar
     */
    private function getAvailableOrders($db) {
        try {
            $query = "SELECT o.*, u.username as customer_name 
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      WHERE o.assigned_employee_id IS NULL AND o.status = 'pending'
                      ORDER BY o.created_at ASC";
            
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener pedidos disponibles: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Registrar evento en el historial del pedido
     */
    private function logOrderHistory($db, $orderId, $employeeId, $status, $notes) {
        try {
            $query = "INSERT INTO order_history (
                        order_id, user_id, user_type, status, notes, created_at
                      ) VALUES (
                        :order_id, :user_id, 'employee', :status, :notes, NOW()
                      )";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':user_id', $employeeId);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':notes', $notes);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error al registrar historial: " . $e->getMessage());
            return false;
        }
    }

      /**
     * Verificar si el empleado tiene autorización de admin para este pedido
     */
    private function hasAdminAuthorization($db, $orderId, $employeeId) {
        try {
            $query = "SELECT id FROM order_authorizations 
                      WHERE order_id = :order_id 
                      AND authorized_employee_id = :employee_id 
                      AND is_active = 1";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al verificar autorización: " . $e->getMessage());
            return false;
        }
    }

    /**
 * Obtener detalles completos del pedido - MÉTODO CORREGIDO
 */
private function getOrderDetails($db, $orderId, $employeeId) {
    try {
        // CORREGIR: Usar el nombre correcto del campo según orders.sql
        $query = "SELECT o.*, 
                         u.username as customer_name, 
                         u.email as customer_email,
                         e.username as employee_name
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id  -- Campo correcto según orders.sql
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :order_id 
                  AND o.assigned_employee_id = :employee_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Log para debug
        error_log("DEBUG: Query ejecutada para order_id: $orderId, employee_id: $employeeId");
        error_log("DEBUG: Resultado: " . ($result ? "ENCONTRADO" : "NO ENCONTRADO"));
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error al obtener detalles del pedido: " . $e->getMessage());
        return false;
    }
}
    /**
     * Obtener items del pedido
     */
    private function getOrderItems($db, $orderId) {
        try {
            $query = "SELECT oi.*, p.name as product_name, p.price as product_price
                      FROM order_items oi
                      LEFT JOIN products p ON oi.product_id = p.id
                      WHERE oi.order_id = :order_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener items del pedido: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener historial del pedido
     */
    private function getOrderHistory($db, $orderId) {
        try {
            $query = "SELECT oh.*, u.username
                      FROM order_history oh
                      LEFT JOIN users u ON oh.user_id = u.id
                      WHERE oh.order_id = :order_id
                      ORDER BY oh.created_at DESC";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener historial del pedido: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener mensajes del chat (para uso interno)
     */
    private function getChatMessagesInternal($db, $orderId) {
        try {
            $query = "SELECT oc.*, u.username
                      FROM order_chat oc
                      LEFT JOIN users u ON oc.sender_id = u.id
                      WHERE oc.order_id = :order_id
                      ORDER BY oc.created_at ASC";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener mensajes del chat: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener mensajes del sistema
     */
    private function getSystemMessages($db, $limit = 10) {
        try {
            $query = "SELECT * FROM system_messages 
                      ORDER BY created_at DESC 
                      LIMIT :limit";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener mensajes del sistema: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener mensajes del sistema paginados
     */
    private function getSystemMessagesPaginated($db, $type, $limit, $offset) {
        try {
            $whereClause = $type !== 'all' ? "WHERE type = :type" : "";
            
            $query = "SELECT * FROM system_messages 
                      {$whereClause}
                      ORDER BY created_at DESC 
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $db->prepare($query);
            
            if ($type !== 'all') {
                $stmt->bindParam(':type', $type);
            }
            
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener mensajes paginados: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Contar mensajes del sistema
     */
    private function getSystemMessagesCount($db, $type) {
        try {
            $whereClause = $type !== 'all' ? "WHERE type = :type" : "";
            
            $query = "SELECT COUNT(*) as count FROM system_messages {$whereClause}";
            
            $stmt = $db->prepare($query);
            
            if ($type !== 'all') {
                $stmt->bindParam(':type', $type);
            }
            
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        } catch (Exception $e) {
            error_log("Error al contar mensajes: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener pedidos filtrados
     */
    private function getFilteredOrders($db, $employeeId, $status, $dateFrom, $dateTo) {
        try {
            $conditions = ["o.assigned_employee_id = :employee_id"];
            $params = [':employee_id' => $employeeId];

            if ($status !== 'all') {
                $conditions[] = "o.status = :status";
                $params[':status'] = $status;
            }

            if (!empty($dateFrom)) {
                $conditions[] = "DATE(o.created_at) >= :date_from";
                $params[':date_from'] = $dateFrom;
            }

            if (!empty($dateTo)) {
                $conditions[] = "DATE(o.created_at) <= :date_to";
                $params[':date_to'] = $dateTo;
            }

            $whereClause = "WHERE " . implode(" AND ", $conditions);

            $query = "SELECT o.*, u.username as customer_name 
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      {$whereClause}
                      ORDER BY o.created_at DESC";

            $stmt = $db->prepare($query);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener pedidos filtrados: " . $e->getMessage());
            return [];
        }
    }



    
   /**
     * Manejar acciones de reseñas
     */
    public function handleReview() {
        if (!isLoggedIn() || !isEmployee()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }

        $messageId = $_POST['message_id'] ?? 0;
        $action = $_POST['action'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        $employeeId = getUserId();

        if (!in_array($action, ['approve', 'reject'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Obtener detalles del mensaje
            $messageQuery = "SELECT * FROM system_messages WHERE id = :message_id AND type = 'review'";
            $stmt = $db->prepare($messageQuery);
            $stmt->bindParam(':message_id', $messageId);
            $stmt->execute();
            
            $message = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$message) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Mensaje no encontrado']);
                return;
            }

            // Marcar mensaje como leído
            $updateQuery = "UPDATE system_messages 
                           SET read_status = 1 
                           WHERE id = :message_id";
            $stmt = $db->prepare($updateQuery);
            $stmt->bindParam(':message_id', $messageId);
            $stmt->execute();

            // Registrar la acción
            $logQuery = "INSERT INTO review_actions 
                        (message_id, employee_id, action, reason, created_at)
                        VALUES (:message_id, :employee_id, :action, :reason, NOW())";
            $stmt = $db->prepare($logQuery);
            $stmt->bindParam(':message_id', $messageId);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':reason', $reason);
            $stmt->execute();

            // Si es aprobación, publicar la reseña
            if ($action === 'approve') {
                $this->publishReview($db, $message);
            }

            $actionText = $action === 'approve' ? 'aprobada' : 'rechazada';
            setSuccessMessage("Reseña {$actionText} exitosamente.");

            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => "Reseña {$actionText} exitosamente"]);

        } catch (Exception $e) {
            error_log("Error al manejar reseña: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
        }
    }

    /**
     * Marcar mensaje como leído
     */
    public function acknowledgeMessage() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            return;
        }

        $messageId = $_POST['message_id'] ?? 0;
        $employeeId = $_SESSION['user']['id'];

        $database = new Database();
        $db = $database->getConnection();

        try {
            $query = "UPDATE system_messages 
                     SET is_read = 1, read_at = NOW() 
                     WHERE id = :message_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':message_id', $messageId);
            
            if ($stmt->execute()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Mensaje marcado como leído']);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Error al actualizar mensaje']);
            }

        } catch (Exception $e) {
            error_log("Error al marcar mensaje como leído: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
        }
    }

    /**
     * Obtener nuevos mensajes de chat (AJAX)
     */
    public function getChatMessages() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'messages' => []]);
            return;
        }

        $orderId = $_GET['order_id'] ?? 0;
        $lastMessageId = $_GET['last_message_id'] ?? 0;
        $employeeId = $_SESSION['user']['id'];

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Verificar permisos sobre el pedido
            if (!$this->canAccessOrder($db, $orderId, $employeeId)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'messages' => []]);
                return;
            }

            // Obtener mensajes nuevos
            $query = "SELECT oc.*, u.username
                      FROM order_chat oc
                      LEFT JOIN users u ON oc.sender_id = u.id
                      WHERE oc.order_id = :order_id 
                      AND oc.id > :last_message_id
                      ORDER BY oc.created_at ASC";

            $stmt = $db->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':last_message_id', $lastMessageId);
            $stmt->execute();

            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'messages' => $messages]);

        } catch (Exception $e) {
            error_log("Error al obtener mensajes de chat: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'messages' => []]);
        }
    }

    /**
     * Obtener notificaciones en tiempo real
     */
    public function getNotifications() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee') {
            header('Content-Type: text/event-stream');
            echo "data: " . json_encode(['error' => 'Acceso denegado']) . "\n\n";
            return;
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        $employeeId = $_SESSION['user']['id'];
        $database = new Database();
        $db = $database->getConnection();

        // Enviar notificaciones cada 10 segundos
        while (true) {
            try {
                // Verificar nuevos pedidos asignados
                $newOrdersQuery = "SELECT COUNT(*) as count 
                                  FROM orders 
                                  WHERE assigned_employee_id = :employee_id 
                                  AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)";
                
                $stmt = $db->prepare($newOrdersQuery);
                $stmt->bindParam(':employee_id', $employeeId);
                $stmt->execute();
                
                $newOrders = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

                if ($newOrders > 0) {
                    $notification = [
                        'type' => 'new_order',
                        'title' => 'Nuevo pedido asignado',
                        'message' => "Tienes {$newOrders} nuevo(s) pedido(s) asignado(s)",
                        'timestamp' => time()
                    ];

                    echo "data: " . json_encode($notification) . "\n\n";
                    ob_flush();
                    flush();
                }

                // Verificar nuevos mensajes de chat
                $newMessagesQuery = "SELECT COUNT(*) as count 
                                    FROM order_chat oc
                                    JOIN orders o ON oc.order_id = o.id
                                    WHERE o.assigned_employee_id = :employee_id 
                                    AND oc.sender_type = 'customer'
                                    AND oc.created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)";
                
                $stmt = $db->prepare($newMessagesQuery);
                $stmt->bindParam(':employee_id', $employeeId);
                $stmt->execute();
                
                $newMessages = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

                if ($newMessages > 0) {
                    $notification = [
                        'type' => 'new_message',
                        'title' => 'Nuevos mensajes',
                        'message' => "Tienes {$newMessages} nuevo(s) mensaje(s) de clientes",
                        'timestamp' => time()
                    ];

                    echo "data: " . json_encode($notification) . "\n\n";
                    ob_flush();
                    flush();
                }

                sleep(10); // Esperar 10 segundos

            } catch (Exception $e) {
                error_log("Error en notificaciones: " . $e->getMessage());
                break;
            }

            // Verificar si la conexión está cerrada
            if (connection_aborted()) {
                break;
            }
        }
    }

    /**
     * Generar reporte de productividad del empleado
     */
    public function productivityReport() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee') {
            setWarningMessage('Acceso denegado.');
            redirect('index.php');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();
        $employeeId = $_SESSION['user']['id'];

        // Obtener estadísticas del último mes
        $startDate = date('Y-m-01'); // Primer día del mes actual
        $endDate = date('Y-m-d'); // Fecha actual

        // Estadísticas generales
        $stats = $this->getProductivityStats($db, $employeeId, $startDate, $endDate);
        
        // Pedidos por día
        $dailyStats = $this->getDailyStats($db, $employeeId, $startDate, $endDate);
        
        // Tiempo promedio por estado
        $stateStats = $this->getStateTimeStats($db, $employeeId, $startDate, $endDate);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'employee/productivity_report.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Transferir pedido a otro empleado (requiere autorización admin)
     */
    public function transferOrder() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employee') {
            setWarningMessage('Acceso denegado.');
            redirect('index.php');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?controller=employee&action=manageOrders');
            return;
        }

        $orderId = $_POST['order_id'] ?? 0;
        $targetEmployeeId = $_POST['target_employee_id'] ?? 0;
        $reason = trim($_POST['reason'] ?? '');
        $currentEmployeeId = $_SESSION['user']['id'];

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Verificar que el pedido pertenece al empleado actual
            $checkQuery = "SELECT id FROM orders 
                          WHERE id = :order_id 
                          AND assigned_employee_id = :current_employee_id";
            
            $stmt = $db->prepare($checkQuery);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':current_employee_id', $currentEmployeeId);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                setWarningMessage('No tienes permisos para transferir este pedido.');
                redirect('index.php?controller=employee&action=manageOrders');
                return;
            }

            // Crear solicitud de transferencia
            $transferQuery = "INSERT INTO order_transfer_requests 
                             (order_id, from_employee_id, to_employee_id, reason, status, created_at)
                             VALUES (:order_id, :from_employee, :to_employee, :reason, 'pending', NOW())";
            
            $stmt = $db->prepare($transferQuery);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':from_employee', $currentEmployeeId);
            $stmt->bindParam(':to_employee', $targetEmployeeId);
            $stmt->bindParam(':reason', $reason);

            if ($stmt->execute()) {
                // Notificar a administradores
                $this->notifyAdminsTransferRequest($db, $orderId, $currentEmployeeId, $targetEmployeeId);
                
                setSuccessMessage('Solicitud de transferencia enviada. Un administrador debe aprobarla.');
            } else {
                setWarningMessage('Error al crear la solicitud de transferencia.');
            }

        } catch (Exception $e) {
            error_log("Error al transferir pedido: " . $e->getMessage());
            setWarningMessage('Error interno del servidor.');
        }

        redirect('index.php?controller=employee&action=manageOrders');
    }

    // =================== MÉTODOS PRIVADOS ADICIONALES ===================

       /**
     * Publicar reseña aprobada
     */
    private function publishReview($db, $message) {
        try {
            $additionalData = json_decode($message['message'], true);
            
            $query = "INSERT INTO published_reviews 
                     (content, rating, customer_name, status, published_at)
                     VALUES (:content, :rating, :customer_name, 'published', NOW())";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':content', $message['message']);
            $stmt->bindParam(':rating', '⭐⭐⭐⭐⭐');
            $stmt->bindParam(':customer_name', 'Cliente verificado');
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error al publicar reseña: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Verificar si un empleado puede acceder a un pedido
     */
    private function canAccessOrder($db, $orderId, $employeeId) {
        $query = "SELECT id FROM orders 
                  WHERE id = :order_id 
                  AND (assigned_employee_id = :employee_id 
                       OR EXISTS(
                           SELECT 1 FROM order_authorizations 
                           WHERE order_id = :order_id 
                           AND authorized_employee_id = :employee_id 
                           AND is_active = 1
                       ))";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Obtener estadísticas de productividad
     */
    private function getProductivityStats($db, $employeeId, $startDate, $endDate) {
        $stats = [];

        // Pedidos completados
        $query = "SELECT 
                    COUNT(*) as completed_orders,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as avg_order_value,
                    AVG(TIMESTAMPDIFF(HOUR, assigned_at, updated_at)) as avg_completion_time
                  FROM orders 
                  WHERE assigned_employee_id = :employee_id 
                  AND status = 'completed'
                  AND DATE(created_at) BETWEEN :start_date AND :end_date";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener estadísticas diarias
     */
    private function getDailyStats($db, $employeeId, $startDate, $endDate) {
        $query = "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as orders_count,
                    SUM(total_amount) as daily_revenue
                  FROM orders 
                  WHERE assigned_employee_id = :employee_id 
                  AND DATE(created_at) BETWEEN :start_date AND :end_date
                  GROUP BY DATE(created_at)
                  ORDER BY date ASC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener estadísticas de tiempo por estado
     */
    private function getStateTimeStats($db, $employeeId, $startDate, $endDate) {
        $query = "SELECT 
                    oh1.status,
                    AVG(TIMESTAMPDIFF(HOUR, oh1.created_at, oh2.created_at)) as avg_hours
                  FROM order_history oh1
                  JOIN order_history oh2 ON oh1.order_id = oh2.order_id 
                  JOIN orders o ON oh1.order_id = o.id
                  WHERE o.assigned_employee_id = :employee_id
                  AND oh1.id < oh2.id
                  AND DATE(oh1.created_at) BETWEEN :start_date AND :end_date
                  GROUP BY oh1.status";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Notificar a administradores sobre solicitud de transferencia
     */
    private function notifyAdminsTransferRequest($db, $orderId, $fromEmployeeId, $toEmployeeId) {
        // Obtener todos los administradores
        $adminQuery = "SELECT id FROM users WHERE role = 'admin' AND status = 'active'";
        $stmt = $db->prepare($adminQuery);
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Crear notificación para cada administrador
        $notificationQuery = "INSERT INTO notifications 
                             (user_id, title, message, type, action_url, created_at)
                             VALUES (:user_id, :title, :message, 'warning', :action_url, NOW())";
        
        $stmt = $db->prepare($notificationQuery);
        
        foreach ($admins as $admin) {
            $stmt->bindParam(':user_id', $admin['id']);
            $stmt->bindValue(':title', 'Solicitud de transferencia de pedido');
            $stmt->bindValue(':message', "El empleado solicita transferir el pedido #{$orderId}");
            $stmt->bindValue(':action_url', "index.php?controller=admin&action=transferRequests");
            $stmt->execute();
        }
    }
}
