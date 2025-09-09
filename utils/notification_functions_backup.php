<?php
/**
 * Funciones del Sistema de Notificaciones
 * Archivo: utils/notification_functions.php
 */

require_once 'config/database.php';

/**
 * Obtener notificaciones no leídas para el usuario actual
 */
function getUnreadNotifications($limit = 10) {
    if (!isLoggedIn()) {
        return [];
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $userId = getUserId();
    
    $query = "SELECT id, title, message, type, action_url, created_at, read_at 
              FROM notifications 
              WHERE user_id = :user_id AND read_at IS NULL 
              ORDER BY created_at DESC 
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtener todas las notificaciones para el usuario actual
 */
function getAllNotifications($page = 1, $limit = 20) {
    if (!isLoggedIn()) {
        return ['notifications' => [], 'total' => 0];
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $userId = getUserId();
    $offset = ($page - 1) * $limit;
    
    // Obtener total de notificaciones
    $countQuery = "SELECT COUNT(*) as total FROM notifications WHERE user_id = :user_id";
    $stmt = $db->prepare($countQuery);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Obtener notificaciones paginadas
    $query = "SELECT id, title, message, type, action_url, created_at, read_at 
              FROM notifications 
              WHERE user_id = :user_id 
              ORDER BY created_at DESC 
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'notifications' => $notifications,
        'total' => $total,
        'page' => $page,
        'total_pages' => ceil($total / $limit)
    ];
}

/**
 * Marcar notificación como leída
 */
function markNotificationAsRead($notificationId, $userId = null) {
    if (!$userId) {
        $userId = getUserId();
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "UPDATE notifications 
              SET read_at = NOW() 
              WHERE id = :notification_id AND user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':notification_id', $notificationId);
    $stmt->bindParam(':user_id', $userId);
    
    return $stmt->execute();
}

/**
 * Marcar todas las notificaciones como leídas
 */
function markAllNotificationsAsRead($userId = null) {
    if (!$userId) {
        $userId = getUserId();
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "UPDATE notifications 
              SET read_at = NOW() 
              WHERE user_id = :user_id AND read_at IS NULL";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    
    return $stmt->execute();
}

/**
 * Crear nueva notificación
 */
function createNotification($userId, $title, $message, $type = 'info', $actionUrl = null) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO notifications (user_id, title, message, type, action_url, created_at) 
              VALUES (:user_id, :title, :message, :type, :action_url, NOW())";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':type', $type);
    $stmt->bindParam(':action_url', $actionUrl);
    
    return $stmt->execute();
}

/**
 * Notificar a todos los administradores
 */
function notifyAllAdmins($title, $message, $type = 'info', $actionUrl = null) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener todos los administradores activos
    $adminQuery = "SELECT id FROM users WHERE role = 'admin' AND status = 'active'";
    $stmt = $db->prepare($adminQuery);
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $success = true;
    foreach ($admins as $admin) {
        if (!createNotification($admin['id'], $title, $message, $type, $actionUrl)) {
            $success = false;
        }
    }
    
    return $success;
}

/**
 * Notificar a todos los empleados
 */
function notifyAllEmployees($title, $message, $type = 'info', $actionUrl = null) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener todos los empleados activos
    $employeeQuery = "SELECT id FROM users WHERE role = 'employee' AND status = 'active'";
    $stmt = $db->prepare($employeeQuery);
    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $success = true;
    foreach ($employees as $employee) {
        if (!createNotification($employee['id'], $title, $message, $type, $actionUrl)) {
            $success = false;
        }
    }
    
    return $success;
}

/**
 * Verificar y notificar productos con stock bajo
 */
function checkLowStockProducts() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener productos con stock bajo
    $query = "SELECT id, name, stock, min_stock 
              FROM products 
              WHERE type = 'stock' 
              AND status = 'active' 
              AND stock <= min_stock 
              AND stock > 0";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($lowStockProducts as $product) {
        $title = "Stock Bajo: {$product['name']}";
        $message = "El producto '{$product['name']}' tiene stock bajo ({$product['stock']} unidades). Stock mínimo: {$product['min_stock']}";
        $actionUrl = "index.php?controller=admin&action=manageCatalog&highlight={$product['id']}";
        
        // Verificar si ya existe una notificación reciente para este producto
        $checkQuery = "SELECT id FROM notifications 
                       WHERE title = :title 
                       AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':title', $title);
        $checkStmt->execute();
        
        // Solo crear notificación si no existe una reciente
        if ($checkStmt->rowCount() == 0) {
            notifyAllAdmins($title, $message, 'warning', $actionUrl);
        }
    }
    
    // Verificar productos agotados
    $outOfStockQuery = "SELECT id, name 
                        FROM products 
                        WHERE type = 'stock' 
                        AND status = 'active' 
                        AND stock = 0";
    
    $stmt = $db->prepare($outOfStockQuery);
    $stmt->execute();
    $outOfStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($outOfStockProducts as $product) {
        $title = "Producto Agotado: {$product['name']}";
        $message = "El producto '{$product['name']}' está completamente agotado";
        $actionUrl = "index.php?controller=admin&action=manageCatalog&highlight={$product['id']}";
        
        // Verificar si ya existe una notificación reciente
        $checkQuery = "SELECT id FROM notifications 
                       WHERE title = :title 
                       AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':title', $title);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() == 0) {
            notifyAllAdmins($title, $message, 'error', $actionUrl);
        }
    }
}

/**
 * Notificar sobre pagos pendientes de revisión
 */
function checkPendingPayments() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener pedidos con pagos pendientes de revisión
    $query = "SELECT o.id, o.order_code, u.first_name, u.last_name, o.payment_proof 
              FROM orders o
              JOIN users u ON o.user_id = u.id
              WHERE o.payment_status = 'pending' 
              AND o.payment_proof IS NOT NULL 
              AND o.status != 'cancelled'
              ORDER BY o.created_at ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $pendingPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($pendingPayments as $order) {
        $title = "Pago Pendiente de Revisión";
        $message = "El pedido #{$order['order_code']} de {$order['first_name']} {$order['last_name']} tiene un comprobante de pago pendiente de revisión";
        $actionUrl = "index.php?controller=admin&action=salesReport&order_id={$order['id']}";
        
        // Verificar si ya existe una notificación reciente para este pedido
        $checkQuery = "SELECT id FROM notifications 
                       WHERE message LIKE :pattern 
                       AND created_at > DATE_SUB(NOW(), INTERVAL 6 HOUR)";
        $pattern = "%{$order['order_code']}%";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':pattern', $pattern);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() == 0) {
            notifyAllAdmins($title, $message, 'payment_review', $actionUrl);
        }
    }
}

/**
 * Notificar sobre solicitudes de reseñas
 */
function checkReviewRequests() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener pedidos entregados sin reseñas que sean elegibles
    $query = "SELECT DISTINCT o.id as order_id, o.order_code, u.first_name, u.last_name, u.id as user_id
              FROM orders o
              JOIN users u ON o.user_id = u.id
              LEFT JOIN reviews r ON r.order_id = o.id
              WHERE o.status = 'delivered' 
              AND r.id IS NULL
              AND o.delivered_at < DATE_SUB(NOW(), INTERVAL 3 DAY)
              AND o.delivered_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reviewRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($reviewRequests as $order) {
        $title = "Solicitud de Reseña Pendiente";
        $message = "El cliente {$order['first_name']} {$order['last_name']} puede dejar una reseña para el pedido #{$order['order_code']}";
        $actionUrl = "index.php?controller=admin&action=salesReport&filter=delivered";
        
        // Verificar si ya existe una notificación reciente
        $checkQuery = "SELECT id FROM notifications 
                       WHERE message LIKE :pattern 
                       AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $pattern = "%{$order['order_code']}%reseña%";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':pattern', $pattern);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() == 0) {
            // Notificar a administradores
            notifyAllAdmins($title, $message, 'review_request', $actionUrl);
            
            // También crear notificación para el cliente
            $clientTitle = "¡Comparte tu experiencia!";
            $clientMessage = "Tu pedido #{$order['order_code']} fue entregado. ¿Qué tal si nos cuentas tu experiencia?";
            $clientActionUrl = "index.php?controller=user&action=orders&review={$order['order_id']}";
            
            createNotification($order['user_id'], $clientTitle, $clientMessage, 'review_request', $clientActionUrl);
        }
    }
}

/**
 * Ejecutar todas las verificaciones automáticas
 */
function runNotificationChecks() {
    try {
        checkLowStockProducts();
        checkPendingPayments();
        checkReviewRequests();
        
        // Log de éxito
        error_log("Verificaciones de notificaciones completadas: " . date('Y-m-d H:i:s'));
        
        return true;
    } catch (Exception $e) {
        error_log("Error en verificaciones de notificaciones: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener estadísticas de notificaciones para el dashboard
 */
function getNotificationStats($userId = null) {
    if (!$userId) {
        $userId = getUserId();
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $stats = [];
    
    // Total de notificaciones
    $query = "SELECT COUNT(*) as total FROM notifications WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Notificaciones no leídas
    $query = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = :user_id AND read_at IS NULL";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $stats['unread'] = $stmt->fetch(PDO::FETCH_ASSOC)['unread'];
    
    // Notificaciones por tipo
    $query = "SELECT type, COUNT(*) as count 
              FROM notifications 
              WHERE user_id = :user_id AND read_at IS NULL 
              GROUP BY type";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $stats;
}

/**
 * Limpiar notificaciones antiguas
 */
function cleanOldNotifications($daysOld = 30) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "DELETE FROM notifications 
              WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY) 
              AND read_at IS NOT NULL";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':days', $daysOld, PDO::PARAM_INT);
    
    return $stmt->execute();
}

/**
 * Formatear tiempo relativo para mostrar en notificaciones
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Hace unos segundos';
    if ($time < 3600) return 'Hace ' . floor($time / 60) . ' minutos';
    if ($time < 86400) return 'Hace ' . floor($time / 3600) . ' horas';
    if ($time < 2629746) return 'Hace ' . floor($time / 86400) . ' días';
    
    return date('d/m/Y', strtotime($datetime));
}

/**
 * Verificar si el usuario puede recibir notificaciones de cierto tipo
 */
function canReceiveNotification($userId, $type) {
    // Aquí puedes implementar lógica de preferencias de usuario
    // Por ahora, todos los admin y empleados pueden recibir todas las notificaciones
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT role FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) return false;
    
    // Solo admin y empleados reciben notificaciones del sistema
    return in_array($user['role'], ['admin', 'employee']);
}
?>