<?php
/**
 * Sistema de Notificaciones Simplificado
 * Archivo: utils/notification_functions_simple.php
 * Solo incluye: Stock bajo, Confirmación de pago, Solicitud de reseña
 */

require_once 'config/database.php';

/**
 * Obtener notificaciones no leídas (simplificado, sin SSE)
 */
function getUnreadNotifications($limit = 5) {
    if (!isLoggedIn()) {
        return [];
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $userId = getUserId();
    
    $query = "SELECT id, title, message, type, action_url, created_at 
              FROM notifications 
              WHERE user_id = :user_id AND is_read = 0 
              ORDER BY created_at DESC 
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Crear nueva notificación
 */
function createNotification($userId, $title, $message, $type = 'info', $actionUrl = null) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO notifications (user_id, title, message, type, action_url, is_read, created_at) 
              VALUES (:user_id, :title, :message, :type, :action_url, 0, NOW())";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':type', $type);
    $stmt->bindParam(':action_url', $actionUrl);
    
    return $stmt->execute();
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
              SET is_read = 1, read_at = NOW() 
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
              SET is_read = 1, read_at = NOW() 
              WHERE user_id = :user_id AND is_read = 0";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    
    return $stmt->execute();
}

/**
 * Notificar a todos los administradores
 */
function notifyAllAdmins($title, $message, $type = 'info', $actionUrl = null) {
    $database = new Database();
    $db = $database->getConnection();
    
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
 * FUNCIÓN 1: Verificar productos con stock bajo
 * Acción: Ir a manage_catalog con filtro de stock bajo
 */
function checkLowStockProducts() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificar si ya enviamos notificaciones hoy para evitar spam
    $todayCheck = "SELECT COUNT(*) as count FROM notifications 
                   WHERE type = 'low_stock' 
                   AND DATE(created_at) = CURDATE()";
    $stmt = $db->prepare($todayCheck);
    $stmt->execute();
    $sentToday = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($sentToday > 0) {
        return; // Ya se enviaron notificaciones hoy
    }
    
    // Obtener productos con stock bajo o agotados
    $query = "SELECT COUNT(*) as low_count
              FROM products 
              WHERE type = 'stock' 
              AND status = 'active' 
              AND stock <= min_stock";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $lowStockCount = $result['low_count'];
    
    if ($lowStockCount > 0) {
        $title = "Productos con Stock Bajo";
        $message = "Hay {$lowStockCount} producto(s) con stock bajo o agotado que requieren atención";
        $actionUrl = "index.php?controller=admin&action=manageCatalog&filter=low_stock";
        
        notifyAllAdmins($title, $message, 'warning', $actionUrl);
    }
}

/**
 * FUNCIÓN 2: Verificar pagos pendientes de confirmación
 * Acción: Ir a salesReport con filtro de pagos pendientes
 */
function checkPendingPayments() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificar si ya enviamos notificaciones en las últimas 6 horas
    $recentCheck = "SELECT COUNT(*) as count FROM notifications 
                    WHERE type = 'payment_review' 
                    AND created_at > DATE_SUB(NOW(), INTERVAL 6 HOUR)";
    $stmt = $db->prepare($recentCheck);
    $stmt->execute();
    $sentRecently = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($sentRecently > 0) {
        return; // Ya se enviaron notificaciones recientemente
    }
    
    // Contar pagos pendientes
    $query = "SELECT COUNT(*) as pending_count
              FROM payment_confirmations 
              WHERE status = 'pending'";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pendingCount = $result['pending_count'];
    
    if ($pendingCount > 0) {
        $title = "Pagos Pendientes de Revisión";
        $message = "Hay {$pendingCount} comprobante(s) de pago pendiente(s) de verificación";
        $actionUrl = "index.php?controller=admin&action=salesReport&filter=pending_payments";
        
        notifyAllAdmins($title, $message, 'info', $actionUrl);
    }
}

/**
 * FUNCIÓN 3: Verificar solicitudes de reseñas
 * Acción: Ir a manageReviews
 */
function checkReviewRequests() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificar si ya enviamos notificaciones en las últimas 24 horas
    $recentCheck = "SELECT COUNT(*) as count FROM notifications 
                    WHERE type = 'review_request' 
                    AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $stmt = $db->prepare($recentCheck);
    $stmt->execute();
    $sentRecently = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($sentRecently > 0) {
        return; // Ya se enviaron notificaciones recientemente
    }
    
    // Contar pedidos entregados sin reseñas (últimos 30 días)
    $query = "SELECT COUNT(DISTINCT o.id) as review_count
              FROM orders o
              LEFT JOIN reviews r ON r.order_id = o.id
              WHERE o.status = 'delivered' 
              AND r.id IS NULL
              AND o.delivered_at BETWEEN DATE_SUB(NOW(), INTERVAL 30 DAY) AND DATE_SUB(NOW(), INTERVAL 3 DAY)";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $reviewCount = $result['review_count'];
    
    if ($reviewCount > 0) {
        $title = "Solicitudes de Reseñas Pendientes";
        $message = "Hay {$reviewCount} pedido(s) entregado(s) que pueden generar reseñas";
        $actionUrl = "index.php?controller=admin&action=manageReviews";
        
        notifyAllAdmins($title, $message, 'success', $actionUrl);
    }
}

/**
 * Ejecutar todas las verificaciones (simplificado)
 */
function runNotificationChecks() {
    try {
        checkLowStockProducts();
        checkPendingPayments();
        checkReviewRequests();
        
        return true;
    } catch (Exception $e) {
        error_log("Error en verificaciones de notificaciones: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener estadísticas simples de notificaciones
 */
function getNotificationStats($userId = null) {
    if (!$userId) {
        $userId = getUserId();
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today
              FROM notifications 
              WHERE user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Formatear tiempo relativo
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
 * Limpiar notificaciones antigas (ejecutar una vez por semana)
 */
function cleanOldNotifications($daysOld = 30) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "DELETE FROM notifications 
              WHERE is_read = 1 
              AND created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':days', $daysOld, PDO::PARAM_INT);
    
    return $stmt->execute();
}
?>