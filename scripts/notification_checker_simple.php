/*
 * Script de Verificación Automática de Notificaciones
 * Archivo: scripts/notification_checker.php
 * 
 * Este script debe ejecutarse periódicamente mediante cron job
 * Ejemplo de cron: */5 * * * * "C:/xampp/htdocs/handhelhearts/scripts/notification_checker.php"
 */

<?php

// Evitar ejecución desde navegador web (solo CLI)
if (php_sapi_name() !== 'cli') {
    die('Este script solo puede ejecutarse desde línea de comandos.');
}

// Definir la ruta base del proyecto
define('PROJECT_ROOT', dirname(__DIR__));
define('CONFIG_PATH', PROJECT_ROOT . '/config/');
define('UTILS_PATH', PROJECT_ROOT . '/utils/');
define('LOGS_PATH', PROJECT_ROOT . '/logs/');

// Crear directorio de logs si no existe
if (!is_dir(LOGS_PATH)) {
    mkdir(LOGS_PATH, 0755, true);
}

// Incluir archivos necesarios
require_once CONFIG_PATH . 'database.php';
require_once UTILS_PATH . 'functions.php';
require_once UTILS_PATH . 'notification_functions.php';

/**
 * Función para escribir logs
 */
function writeLog($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = LOGS_PATH . 'notification_checker_' . date('Y-m-d') . '.log';
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    // También mostrar en consola si es CLI
    echo $logMessage;
}

/**
 * Función para enviar notificación de error crítico a administradores
 */
function notifyCriticalError($error) {
    try {
        $title = "Error Crítico en Sistema de Notificaciones";
        $message = "Se ha producido un error crítico en el sistema de verificación automática: " . $error;
        notifyAllAdmins($title, $message, 'error');
        writeLog("Notificación de error crítico enviada a administradores", 'ERROR');
    } catch (Exception $e) {
        writeLog("Error al enviar notificación crítica: " . $e->getMessage(), 'CRITICAL');
    }
}

/**
 * Verificar productos con stock bajo
 */
function checkProductStock() {
    writeLog("Iniciando verificación de stock de productos...");
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Obtener productos con stock bajo
        $lowStockQuery = "SELECT id, name, stock, min_stock 
                         FROM products 
                         WHERE type = 'stock' 
                         AND status = 'active' 
                         AND stock <= min_stock 
                         AND stock > 0";
        
        $stmt = $db->prepare($lowStockQuery);
        $stmt->execute();
        $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $lowStockCount = 0;
        foreach ($lowStockProducts as $product) {
            // Verificar si ya existe una notificación reciente (últimas 24 horas)
            $checkQuery = "SELECT id FROM notifications 
                          WHERE title LIKE ? 
                          AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            $checkStmt = $db->prepare($checkQuery);
            $titlePattern = "Stock Bajo: {$product['name']}";
            $checkStmt->execute([$titlePattern]);
            
            if ($checkStmt->rowCount() == 0) {
                $title = "Stock Bajo: {$product['name']}";
                $message = "El producto '{$product['name']}' tiene stock bajo ({$product['stock']} unidades). Stock mínimo: {$product['min_stock']}";
                $actionUrl = "index.php?controller=admin&action=manageCatalog&highlight={$product['id']}";
                
                if (notifyAllAdmins($title, $message, 'warning', $actionUrl)) {
                    $lowStockCount++;
                    writeLog("Notificación de stock bajo enviada para producto: {$product['name']}");
                }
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
        
        $outOfStockCount = 0;
        foreach ($outOfStockProducts as $product) {
            $checkQuery = "SELECT id FROM notifications 
                          WHERE title LIKE ? 
                          AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            $checkStmt = $db->prepare($checkQuery);
            $titlePattern = "Producto Agotado: {$product['name']}";
            $checkStmt->execute([$titlePattern]);
            
            if ($checkStmt->rowCount() == 0) {
                $title = "Producto Agotado: {$product['name']}";
                $message = "El producto '{$product['name']}' está completamente agotado";
                $actionUrl = "index.php?controller=admin&action=manageCatalog&highlight={$product['id']}";
                
                if (notifyAllAdmins($title, $message, 'error', $actionUrl)) {
                    $outOfStockCount++;
                    writeLog("Notificación de producto agotado enviada para: {$product['name']}");
                }
            }
        }
        
        writeLog("Verificación de stock completada. Stock bajo: {$lowStockCount}, Agotados: {$outOfStockCount}");
        return true;
        
    } catch (Exception $e) {
        writeLog("Error en verificación de stock: " . $e->getMessage(), 'ERROR');
        notifyCriticalError("Error en verificación de stock: " . $e->getMessage());
        return false;
    }
}

/**
 * Verificar pagos pendientes de revisión
 */
function checkPendingPayments() {
    writeLog("Iniciando verificación de pagos pendientes...");
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT o.id, o.order_code, u.first_name, u.last_name, 
                         o.payment_proof, o.created_at
                  FROM orders o
                  JOIN users u ON o.user_id = u.id
                  WHERE o.payment_status = 'pending' 
                  AND o.payment_proof IS NOT NULL 
                  AND o.status != 'cancelled'
                  ORDER BY o.created_at ASC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $pendingPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $notificationCount = 0;
        foreach ($pendingPayments as $order) {
            // Verificar si ya existe notificación reciente (últimas 6 horas)
            $checkQuery = "SELECT id FROM notifications 
                          WHERE message LIKE ? 
                          AND created_at > DATE_SUB(NOW(), INTERVAL 6 HOUR)";
            $checkStmt = $db->prepare($checkQuery);
            $messagePattern = "%{$order['order_code']}%";
            $checkStmt->execute([$messagePattern]);
            
            if ($checkStmt->rowCount() == 0) {
                $title = "Pago Pendiente de Revisión";
                $message = "El pedido #{$order['order_code']} de {$order['first_name']} {$order['last_name']} tiene un comprobante de pago pendiente de revisión";
                $actionUrl = "index.php?controller=admin&action=salesReport&order_id={$order['id']}";
                
                if (notifyAllAdmins($title, $message, 'payment_review', $actionUrl)) {
                    $notificationCount++;
                    writeLog("Notificación de pago pendiente enviada para pedido: {$order['order_code']}");
                }
            }
        }
        
        writeLog("Verificación de pagos completada. Notificaciones enviadas: {$notificationCount}");
        return true;
        
    } catch (Exception $e) {
        writeLog("Error en verificación de pagos: " . $e->getMessage(), 'ERROR');
        notifyCriticalError("Error en verificación de pagos: " . $e->getMessage());
        return false;
    }
}

/**
 * Verificar solicitudes de reseñas
 */
function checkReviewRequests() {
    writeLog("Iniciando verificación de solicitudes de reseñas...");
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Pedidos entregados sin reseñas, elegibles para solicitud
        $query = "SELECT DISTINCT o.id as order_id, o.order_code, 
                         u.first_name, u.last_name, u.id as user_id, o.delivered_at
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
        
        $notificationCount = 0;
        foreach ($reviewRequests as $order) {
            // Verificar si ya existe notificación reciente (últimas 7 días)
            $checkQuery = "SELECT id FROM notifications 
                          WHERE message LIKE ? 
                          AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $checkStmt = $db->prepare($checkQuery);
            $messagePattern = "%{$order['order_code']}%reseña%";
            $checkStmt->execute([$messagePattern]);
            
            if ($checkStmt->rowCount() == 0) {
                // Notificar a administradores
                $adminTitle = "Solicitud de Reseña Pendiente";
                $adminMessage = "El cliente {$order['first_name']} {$order['last_name']} puede dejar una reseña para el pedido #{$order['order_code']}";
                $adminActionUrl = "index.php?controller=admin&action=salesReport&filter=delivered";
                
                if (notifyAllAdmins($adminTitle, $adminMessage, 'review_request', $adminActionUrl)) {
                    $notificationCount++;
                }
                
                // Notificar al cliente
                $clientTitle = "¡Comparte tu experiencia!";
                $clientMessage = "Tu pedido #{$order['order_code']} fue entregado. ¿Qué tal si nos cuentas tu experiencia?";
                $clientActionUrl = "index.php?controller=user&action=orders&review={$order['order_id']}";
                
                if (createNotification($order['user_id'], $clientTitle, $clientMessage, 'review_request', $clientActionUrl)) {
                    writeLog("Notificación de reseña enviada al cliente para pedido: {$order['order_code']}");
                }
            }
        }
        
        writeLog("Verificación de reseñas completada. Notificaciones enviadas: {$notificationCount}");
        return true;
        
    } catch (Exception $e) {
        writeLog("Error en verificación de reseñas: " . $e->getMessage(), 'ERROR');
        notifyCriticalError("Error en verificación de reseñas: " . $e->getMessage());
        return false;
    }
}

/**
 * Limpiar notificaciones antiguas
 */
function cleanupOldNotifications() {
    writeLog("Iniciando limpieza de notificaciones antiguas...");
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Obtener configuración de días de retención
        $retentionQuery = "SELECT config_value FROM system_config 
                          WHERE config_key = 'notification_cleanup_days'";
        $stmt = $db->prepare($retentionQuery);
        $stmt->execute();
        $retentionDays = $stmt->fetchColumn() ?: 30;
        
        // Eliminar notificaciones leídas antiguas
        $cleanupQuery = "DELETE FROM notifications 
                        WHERE read_at IS NOT NULL 
                        AND read_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        $stmt = $db->prepare($cleanupQuery);
        $stmt->execute([$retentionDays]);
        
        $deletedCount = $stmt->rowCount();
        writeLog("Limpieza completada. {$deletedCount} notificaciones eliminadas (más de {$retentionDays} días)");
        
        return true;
        
    } catch (Exception $e) {
        writeLog("Error en limpieza de notificaciones: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Verificar el estado del sistema
 */
function systemHealthCheck() {
    writeLog("Iniciando verificación de salud del sistema...");
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $issues = [];
        
        // Verificar conexión a base de datos
        if (!$db) {
            $issues[] = "No se puede conectar a la base de datos";
        }
        
        // Verificar que las tablas existen
        $requiredTables = ['notifications', 'notification_logs', 'user_preferences'];
        foreach ($requiredTables as $table) {
            $checkQuery = "SHOW TABLES LIKE ?";
            $stmt = $db->prepare($checkQuery);
            $stmt->execute([$table]);
            if ($stmt->rowCount() == 0) {
                $issues[] = "Tabla requerida '{$table}' no existe";
            }
        }
        
        // Verificar acumulación excesiva de notificaciones no leídas
        $unreadQuery = "SELECT COUNT(*) FROM notifications WHERE read_at IS NULL";
        $stmt = $db->prepare($unreadQuery);
        $stmt->execute();
        $unreadCount = $stmt->fetchColumn();
        
        if ($unreadCount > 1000) {
            $issues[] = "Acumulación excesiva de notificaciones no leídas: {$unreadCount}";
        }
        
        // Verificar notificaciones bloqueadas (muy antiguas sin leer)
        $stuckQuery = "SELECT COUNT(*) FROM notifications 
                      WHERE read_at IS NULL 
                      AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $db->prepare($stuckQuery);
        $stmt->execute();
        $stuckCount = $stmt->fetchColumn();
        
        if ($stuckCount > 50) {
            $issues[] = "Notificaciones bloqueadas sin leer: {$stuckCount}";
        }
        
        if (empty($issues)) {
            writeLog("Sistema de notificaciones funcionando correctamente");
        } else {
            $issueText = implode("; ", $issues);
            writeLog("Problemas detectados en el sistema: " . $issueText, 'WARNING');
            
            // Notificar problemas críticos
            if (count($issues) > 2) {
                notifyCriticalError("Múltiples problemas detectados en el sistema: " . $issueText);
            }
        }
        
        return empty($issues);
        
    } catch (Exception $e) {
        writeLog("Error en verificación del sistema: " . $e->getMessage(), 'ERROR');
        notifyCriticalError("Error en verificación del sistema: " . $e->getMessage());
        return false;
    }
}

/**
 * Función principal del script
 */
function main() {
    writeLog("=== INICIANDO VERIFICACIÓN AUTOMÁTICA DE NOTIFICACIONES ===");
    
    $startTime = microtime(true);
    $successCount = 0;
    $totalChecks = 5;
    
    // Ejecutar todas las verificaciones
    if (checkProductStock()) $successCount++;
    if (checkPendingPayments()) $successCount++;
    if (checkReviewRequests()) $successCount++;
    if (cleanupOldNotifications()) $successCount++;
    if (systemHealthCheck()) $successCount++;
    
    $endTime = microtime(true);
    $executionTime = round($endTime - $startTime, 2);
    
    writeLog("=== VERIFICACIÓN COMPLETADA ===");
    writeLog("Tiempo de ejecución: {$executionTime} segundos");
    writeLog("Verificaciones exitosas: {$successCount}/{$totalChecks}");
    
    if ($successCount < $totalChecks) {
        writeLog("ADVERTENCIA: Algunas verificaciones fallaron", 'WARNING');
        exit(1); // Código de salida de error
    } else {
        writeLog("Todas las verificaciones completadas exitosamente");
        exit(0); // Código de salida exitoso
    }
}

// Ejecutar script principal
try {
    main();
} catch (Exception $e) {
    writeLog("Error crítico en el script: " . $e->getMessage(), 'CRITICAL');
    notifyCriticalError("Error crítico en script de verificación: " . $e->getMessage());
    exit(1);
}
?>