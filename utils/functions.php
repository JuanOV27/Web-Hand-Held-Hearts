<?php
/**
 * Funciones auxiliares para la aplicación - Versión Sin Duplicados
 */
require_once 'system_messages.php';


/**
 * Muestra un mensaje flash
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}
/**
 * Obtiene y elimina el mensaje flash actual
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}


/**
 * Requiere que el usuario esté autenticado
 */
function requireLogin($redirectTo = 'index.php?controller=user&action=login') {
    if (!isLoggedIn()) {
        // Guardar la URL actual para redireccionar después del login
        if (!isset($_SESSION['redirect_after_login'])) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? $redirectTo;
        }
        setWarningMessage('Debes iniciar sesión para continuar');
        redirect($redirectTo);
        exit;
    }
}

/**
 * Requiere que el usuario tenga un rol específico
 */
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        setFlashMessage('error', 'No tiene permisos para acceder a esta página');
        redirect('index.php');
    }
}



/**
 * Genera un token CSRF para formularios
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica un token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ========================================
// FUNCIONES AUXILIARES (SIN DUPLICAR SYSTEM_MESSAGES)
// ========================================

/**
 * Formatea un número con separadores de miles
 */
function formatNumber($number) {
    return number_format($number, 0, ',', '.');
}

/**
 * Formatea una fecha en formato legible
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return 'N/A';
    
    try {
        $dateObj = new DateTime($date);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return 'Fecha inválida';
    }
}

/**
 * Formatea fecha y hora
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    return formatDate($datetime, $format);
}


/**
 * Valida un teléfono (formato básico)
 */
function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return strlen($phone) >= 10;
}

/**
 * Genera una contraseña aleatoria
 */
function generateRandomPassword($length = 8) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $password;
}

/**
 * Trunca un texto manteniendo palabras completas
 */
function truncateText($text, $maxLength = 100, $suffix = '...') {
    if (strlen($text) <= $maxLength) {
        return $text;
    }
    
    $truncated = substr($text, 0, $maxLength);
    $lastSpace = strrpos($truncated, ' ');
    
    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }
    
    return $truncated . $suffix;
}

/**
 * Obtiene la IP del cliente
 */
function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, 
                    FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Genera un slug URL-friendly
 */
function generateSlug($text) {
    // Reemplazar caracteres especiales
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    
    // Convertir a minúsculas
    $text = strtolower($text);
    
    // Reemplazar espacios y caracteres no alfanuméricos con guiones
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    
    // Eliminar guiones al inicio y final
    $text = trim($text, '-');
    
    return $text;
}

/**
 * Valida que una fecha esté en el rango correcto
 */
function isValidDateRange($date, $minYear = 1900, $maxYear = null) {
    if (!$maxYear) $maxYear = date('Y');
    
    try {
        $dateObj = new DateTime($date);
        $year = (int)$dateObj->format('Y');
        
        return $year >= $minYear && $year <= $maxYear;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Escapa HTML para prevenir XSS
 */
function escapeHtml($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Limpia y valida un número de teléfono
 */
function cleanPhone($phone) {
    // Remover todo excepto números
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Si empieza con código de país colombiano, mantenerlo
    if (strlen($phone) === 12 && substr($phone, 0, 2) === '57') {
        return $phone;
    }
    
    // Si es un número de 10 dígitos, asumir que es colombiano
    if (strlen($phone) === 10) {
        return '57' . $phone;
    }
    
    return $phone;
}

/**
 * Formatea un número de teléfono para mostrar
 */
function formatPhone($phone) {
    $phone = cleanPhone($phone);
    
    // Formato colombiano: +57 (XXX) XXX-XXXX
    if (strlen($phone) === 12 && substr($phone, 0, 2) === '57') {
        $area = substr($phone, 2, 3);
        $first = substr($phone, 5, 3);
        $second = substr($phone, 8, 4);
        return "+57 ({$area}) {$first}-{$second}";
    }
    
    return $phone;
}



/**
 * Crea directorios de forma recursiva si no existen
 */
function ensureDirectoryExists($path, $permissions = 0755) {
    if (!is_dir($path)) {
        return mkdir($path, $permissions, true);
    }
    return true;
}

/**
 * Funciones auxiliares del sistema
 */

function isLoggedIn() {
    // Verificar que la sesión esté iniciada
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }
    
    // Verificar variables básicas de sesión
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        return false;
    }
    
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return false;
    }
    
    // Verificar que la sesión no haya expirado (opcional)
    if (isset($_SESSION['last_activity'])) {
        $sessionTimeout = 7200; // 2 horas
        if (time() - $_SESSION['last_activity'] > $sessionTimeout) {
            // Limpiar sesión expirada
            session_unset();
            session_destroy();
            return false;
        }
    }
    
    // Actualizar tiempo de última actividad
    $_SESSION['last_activity'] = time();
    return true;
}


/**
 * Obtiene el rol del usuario actual
 * 
 * @return string|null
 */
function getUserRole() {
    if (isLoggedIn()) {
        return $_SESSION['user']['role'] ?? null;
    }
    return null;
}

/**
 * Obtiene el ID del usuario actual
 * 
 * @return int|null
 */
function getUserId() {
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

/**
 * Obtiene el nombre de usuario actual
 * 
 * @return string|null
 */
function getUsername() {
    if (isLoggedIn()) {
        return $_SESSION['user']['username'] ?? null;
    }
    return null;
}

/**
 * Verifica si el usuario tiene un rol específico
 * 
 * @param string $role
 * @return boolean
 */
function hasRole($role) {
    return isLoggedIn() && getUserRole() === $role;
}

/**
 * Verifica si el usuario es administrador
 * 
 * @return boolean
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Verifica si el usuario es empleado
 * 
 * @return boolean
 */
function isEmployee() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee';
}
/**
 * 🔥 NUEVA FUNCIÓN: Verificar si el usuario es cliente
 */
function isCustomer() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'client';
}

/**
 * Limpia y valida input del usuario
 *
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Redirecciona a una URL
 *
 * @param string $url
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * 🔥 NUEVA FUNCIÓN: Validar email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * 🔥 NUEVA FUNCIÓN: Validar teléfono
 */
function validatePhone($phone) {
    // Permitir números, espacios, guiones, paréntesis y signo +
    return preg_match('/^[0-9+\-\s()]{8,15}$/', $phone);
}

/**
 * Genera una cadena aleatoria
 *
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}



/**
 * Registra actividad en los logs
 *
 * @param string $action
 * @param string $description
 * @param string $ipAddress
 */
/**
 * 🔥 FUNCIÓN MEJORADA: Logs de actividad mejorados
 */
function logActivity($action, $description, $userId = null) {
    try {
        if ($userId === null) {
            $userId = getUserId();
        }
        
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        error_log("ACTIVITY LOG: " . json_encode($logData));
        
        // Si tienes una tabla de logs en la BD, podrías guardar aquí también
        
    } catch (Exception $e) {
        error_log("Error en logActivity: " . $e->getMessage());
    }
}

/**
 * 🔥 NUEVA FUNCIÓN: Verificar fortaleza de contraseña
 */
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'La contraseña debe contener al menos una letra mayúscula';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'La contraseña debe contener al menos una letra minúscula';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'La contraseña debe contener al menos un número';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * 🔥 NUEVA FUNCIÓN: Formatear mensajes para el sistema
 */
function formatSystemMessage($message, $type = 'info') {
    $icons = [
        'success' => '✅',
        'error' => '❌',
        'warning' => '⚠️',
        'info' => 'ℹ️'
    ];
    
    $icon = $icons[$type] ?? $icons['info'];
    return $icon . ' ' . $message;
}

/**
 * 🔥 NUEVA FUNCIÓN: Limpiar datos antiguos de sesión
 */
function cleanupSession() {
    // Limpiar datos temporales antiguos
    $temporaryKeys = ['buy_now_data', 'temp_cart', 'redirect_after_login'];
    
    foreach ($temporaryKeys as $key) {
        if (isset($_SESSION[$key])) {
            // Si es buy_now_data, verificar si ha expirado
            if ($key === 'buy_now_data' && isset($_SESSION[$key]['timestamp'])) {
                if (time() - $_SESSION[$key]['timestamp'] > 1800) { // 30 minutos
                    unset($_SESSION[$key]);
                }
            }
        }
    }
}

/**
 * 🔥 NUEVA FUNCIÓN: Verificar permisos de archivo/directorio
 */
function checkDirectoryPermissions($path) {
    try {
        // Crear directorio si no existe
        if (!is_dir($path)) {
            if (!mkdir($path, 0755, true)) {
                return false;
            }
        }
        
        // Verificar permisos de escritura
        if (!is_writable($path)) {
            // Intentar cambiar permisos
            if (!chmod($path, 0755)) {
                return false;
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error verificando permisos de directorio: " . $e->getMessage());
        return false;
    }
}

/**
 * 🔥 NUEVA FUNCIÓN: Formatear precio para mostrar
 */
function formatPrice($price) {
    return '$' . number_format((float)$price, 2, '.', ',');
}

/**
 * 🔥 NUEVA FUNCIÓN: Verificar edad de usuario
 */
function calculateAge($birthdate) {
    try {
        $birth = new DateTime($birthdate);
        $today = new DateTime();
        return $today->diff($birth)->y;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * 🔥 NUEVA FUNCIÓN: Verificar si el usuario puede comprar un producto (restricciones de edad)
 */
function canUserBuyProduct($userBirthdate, $productAgeRestriction) {
    if ($productAgeRestriction <= 0) {
        return true; // No hay restricción
    }
    
    $userAge = calculateAge($userBirthdate);
    return $userAge !== null && $userAge >= $productAgeRestriction;
}

/**
 * 🔥 NUEVA FUNCIÓN: Validar archivo subido
 */
function validateUploadedFile($file, $allowedTypes = [], $maxSize = 5242880) { // 5MB por defecto
    $errors = [];
    
    // Verificar que no hay errores en la subida
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Error en la subida del archivo';
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Verificar tamaño
    if ($file['size'] > $maxSize) {
        $errors[] = 'El archivo es demasiado grande (máximo ' . ($maxSize / 1024 / 1024) . 'MB)';
    }
    
    // Verificar tipo MIME si se especificaron tipos permitidos
    if (!empty($allowedTypes)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = 'Tipo de archivo no permitido';
        }
    }
    
    // Verificar que no sea un archivo vacío
    if ($file['size'] < 100) { // Menos de 100 bytes
        $errors[] = 'El archivo parece estar vacío o dañado';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * 🔥 NUEVA FUNCIÓN: Redirigir con mensaje después del login
 */
function redirectAfterLogin() {
    $redirectTo = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    redirect($redirectTo);
}

/**
 * 🔥 NUEVA FUNCIÓN: Debug seguro (solo en desarrollo)
 */
function debugLog($data, $label = 'DEBUG') {
    // Solo activar en desarrollo
    if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
        error_log($label . ": " . print_r($data, true));
    }
}

/**
 * Verifica si un archivo es una imagen válida
 *
 * @param array $file
 * @return boolean
 */
function isValidImage($file) {
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }
    
    if ($file['size'] > $maxSize) {
        return false;
    }
    
    return true;
}

/**
 * Obtiene extensión de archivo
 *
 * @param string $filename
 * @return string
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Genera un nombre único para archivo
 *
 * @param string $originalName
 * @param string $prefix
 * @return string
 */
function generateUniqueFilename($originalName, $prefix = '') {
    $extension = getFileExtension($originalName);
    $timestamp = uniqid();
    return $prefix . $timestamp . '.' . $extension;
}

/**
 * Valida formato de email
 *
 * @param string $email
 * @return boolean
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}



/**
 * Formatea fecha en español
 *
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDateSpanish($date, $format = 'd/m/Y H:i') {
    $months = [
        'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo',
        'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio',
        'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre',
        'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
    ];
    
    $days = [
        'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado',
        'Sunday' => 'Domingo'
    ];
    
    $formatted = date($format, strtotime($date));
    
    foreach ($months as $eng => $esp) {
        $formatted = str_replace($eng, $esp, $formatted);
    }
    
    foreach ($days as $eng => $esp) {
        $formatted = str_replace($eng, $esp, $formatted);
    }
    
    return $formatted;
}

/**
 * Elimina archivo de forma segura
 *
 * @param string $filePath
 * @return boolean
 */
function safeDeleteFile($filePath) {
    if (file_exists($filePath) && is_file($filePath)) {
        return unlink($filePath);
    }
    return false;
}

/**
 * Crear directorio de forma segura
 *
 * @param string $path
 * @param int $permissions
 * @return boolean
 */
function safeCreateDirectory($path, $permissions = 0755) {
    if (!is_dir($path)) {
        return mkdir($path, $permissions, true);
    }
    return true;
}

/**
 * Verifica si una orden está lista para ser confirmada por el cliente
 */
function canCustomerConfirmDelivery($orderStatus, $customerConfirmedAt) {
    return $orderStatus === 'shipped' && is_null($customerConfirmedAt);
}

/**
 * Verifica si una orden está lista para ser confirmada por el empleado
 */
function canEmployeeConfirmDelivery($orderStatus, $employeeConfirmedAt) {
    return $orderStatus === 'shipped' && is_null($employeeConfirmedAt);
}

/**
 * Obtiene el estado de confirmación de entrega
 */
function getDeliveryConfirmationStatus($order) {
    $customerConfirmed = !is_null($order['customer_confirmed_at']);
    $employeeConfirmed = !is_null($order['employee_confirmed_at']);
    
    if ($customerConfirmed && $employeeConfirmed) {
        return [
            'status' => 'both_confirmed',
            'message' => 'Entrega confirmada por ambas partes',
            'icon' => '🎉',
            'class' => 'both-confirmed'
        ];
    } elseif ($customerConfirmed) {
        return [
            'status' => 'customer_only',
            'message' => 'Confirmado por el cliente',
            'icon' => '👤',
            'class' => 'customer-confirmed'
        ];
    } elseif ($employeeConfirmed) {
        return [
            'status' => 'employee_only',
            'message' => 'Confirmado por el empleado',
            'icon' => '👷',
            'class' => 'employee-confirmed'
        ];
    } else {
        return [
            'status' => 'pending',
            'message' => 'Pendiente de confirmación',
            'icon' => '⏳',
            'class' => 'pending-confirmation'
        ];
    }
}

/**
 * Genera nombre de archivo único para evidencias
 */
function generateEvidenceFileName($orderId, $phase, $originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    return "evidence_{$orderId}_{$phase}_" . uniqid() . ".{$extension}";
}

/**
 * Valida archivo de imagen para evidencias
 */
function validateImageFile($file, $maxSize = 5242880) { // 5MB por defecto
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $errors = [];
    
    // Verificar que el archivo fue subido
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Error al subir el archivo.';
        return $errors;
    }
    
    // Verificar tipo MIME
    if (!in_array($file['type'], $allowedTypes)) {
        $errors[] = 'Formato no válido. Solo se permiten JPG, PNG y GIF.';
    }
    
    // Verificar tamaño
    if ($file['size'] > $maxSize) {
        $errors[] = 'El archivo es demasiado grande. Máximo ' . formatBytes($maxSize) . '.';
    }
    
    // Verificar que es realmente una imagen
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $errors[] = 'El archivo no es una imagen válida.';
    }
    
    return $errors;
}

/**
 * Formatea bytes en unidades legibles
 */
function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}

/**
 * Obtiene estadísticas de confirmaciones de entrega
 */
function getDeliveryConfirmationStats($db, $startDate = null, $endDate = null) {
    $whereClause = "";
    $params = [];
    
    if ($startDate && $endDate) {
        $whereClause = "WHERE o.created_at BETWEEN :start_date AND :end_date";
        $params = [':start_date' => $startDate, ':end_date' => $endDate];
    }
    
    $query = "
        SELECT 
            COUNT(*) as total_shipped,
            COUNT(o.customer_confirmed_at) as customer_confirmations,
            COUNT(o.employee_confirmed_at) as employee_confirmations,
            COUNT(CASE WHEN o.customer_confirmed_at IS NOT NULL AND o.employee_confirmed_at IS NOT NULL THEN 1 END) as both_confirmations,
            COUNT(CASE WHEN o.status = 'delivered' THEN 1 END) as completed_deliveries,
            AVG(CASE WHEN o.delivered_at IS NOT NULL THEN 
                TIMESTAMPDIFF(HOUR, o.shipped_at, o.delivered_at) 
            END) as avg_delivery_confirmation_hours
        FROM orders o 
        WHERE o.status IN ('shipped', 'delivered')
        {$whereClause}
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Registra actividad de confirmación de entrega
 */
function logDeliveryConfirmation($db, $orderId, $userId, $confirmationType, $notes = '') {
    $query = "INSERT INTO activity_logs (user_id, action, description, created_at) 
              VALUES (:user_id, :action, :description, NOW())";
    
    $action = ucfirst($confirmationType) . ' Confirmation';
    $description = "Confirmación de entrega ({$confirmationType}) para orden #{$orderId}";
    if ($notes) {
        $description .= " - " . substr($notes, 0, 100);
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':user_id' => $userId,
        ':action' => $action,
        ':description' => $description
    ]);
}

/**
 * Envía notificación de confirmación de entrega
 */
function sendDeliveryConfirmationNotification($db, $orderId, $confirmationType) {
    try {
        // Obtener información del pedido
        $orderQuery = "SELECT o.*, u.email as customer_email, u.first_name as customer_name,
                             e.email as employee_email, e.first_name as employee_name
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      LEFT JOIN users e ON o.assigned_employee_id = e.id
                      WHERE o.id = :order_id";
        
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) return false;
        
        // Determinar destinatario y mensaje
        if ($confirmationType === 'customer') {
            // Notificar al empleado que el cliente confirmó
            $recipient = $order['employee_email'];
            $subject = "Cliente confirmó entrega - Orden #" . str_pad($orderId, 5, '0', STR_PAD_LEFT);
            $message = "El cliente {$order['customer_name']} ha confirmado la recepción del pedido.";
        } else {
            // Notificar al cliente que el empleado confirmó
            $recipient = $order['customer_email'];
            $subject = "Entrega confirmada - Orden #" . str_pad($orderId, 5, '0', STR_PAD_LEFT);
            $message = "El empleado {$order['employee_name']} ha confirmado la entrega de tu pedido.";
        }
        
        // Aquí integrarías con tu sistema de emails
        // Por ahora solo registramos en logs
        error_log("Notificación de entrega: {$subject} para {$recipient}");
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error enviando notificación de entrega: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene el progreso de confirmación para un pedido
 */
function getOrderConfirmationProgress($order) {
    $progress = [
        'shipped' => !is_null($order['shipped_at']),
        'customer_confirmed' => !is_null($order['customer_confirmed_at']),
        'employee_confirmed' => !is_null($order['employee_confirmed_at']),
        'delivered' => $order['status'] === 'delivered'
    ];
    
    $completed = array_sum($progress);
    $total = count($progress);
    
    return [
        'progress' => $progress,
        'percentage' => round(($completed / $total) * 100),
        'completed_steps' => $completed,
        'total_steps' => $total
    ];
}

/**
 * Limpia archivos de evidencia antiguos
 */
function cleanupOldEvidenceFiles($daysOld = 90) {
    $evidenceDir = 'public/uploads/delivery_proofs/';
    
    if (!is_dir($evidenceDir)) {
        return 0;
    }
    
    $cutoffTime = time() - ($daysOld * 24 * 60 * 60);
    $deletedCount = 0;
    
    $files = glob($evidenceDir . '*');
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $cutoffTime) {
            if (unlink($file)) {
                $deletedCount++;
            }
        }
    }
    
    return $deletedCount;
}




/**
 * Verifica si un usuario puede ver un reporte de proceso
 */
function canAccessProcessReport($userId, $userRole, $orderId, $db) {
    // Admins pueden ver cualquier reporte
    if ($userRole === 'admin') {
        return true;
    }
    
    // Empleados pueden ver reportes de órdenes asignadas a ellos
    if ($userRole === 'employee') {
        $query = "SELECT id FROM orders WHERE id = :order_id AND assigned_employee_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
        return $stmt->fetch() !== false;
    }
    
    // Clientes pueden ver reportes de sus propias órdenes
    if ($userRole === 'client') {
        $query = "SELECT id FROM orders WHERE id = :order_id AND user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
        return $stmt->fetch() !== false;
    }
    
    return false;
}

/**
 * Genera URL segura para descarga de reportes
 */
function generateSecureReportUrl($orderId, $userId) {
    $token = hash('sha256', $orderId . $userId . date('Y-m-d') . 'report_salt_key_2025');
    return "index.php?controller=admin&action=downloadReport&order_id={$orderId}&token={$token}";
}

/**
 * Valida token de descarga de reporte
 */
function validateReportToken($orderId, $userId, $token) {
    $expectedToken = hash('sha256', $orderId . $userId . date('Y-m-d') . 'report_salt_key_2025');
    return hash_equals($expectedToken, $token);
}



/**
 * Verifica si una orden tiene un pago rechazado activo
 * @param int $orderId ID de la orden
 * @return bool true si tiene pago rechazado, false si no
 */
function hasRejectedPayment($orderId) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT COUNT(*) as rejected_count 
                 FROM payment_confirmations 
                 WHERE order_id = :order_id AND status = 'rejected'
                 ORDER BY created_at DESC 
                 LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['rejected_count'] > 0;
        
    } catch (Exception $e) {
        error_log("Error verificando pago rechazado: " . $e->getMessage());
        return false; // En caso de error, no bloquear
    }
}

/**
 * Verifica si una orden puede avanzar a diseño
 * (debe tener pago verificado y no tener pagos rechazados pendientes)
 * @param int $orderId ID de la orden
 * @return bool true si puede avanzar, false si no
 */
function canAdvanceToDesigning($orderId) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Verificar el último estado de pago
        $query = "SELECT status 
                 FROM payment_confirmations 
                 WHERE order_id = :order_id 
                 ORDER BY created_at DESC 
                 LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Solo puede avanzar si el último pago está verificado
        return $result && $result['status'] === 'verified';
        
    } catch (Exception $e) {
        error_log("Error verificando capacidad de avance: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene el motivo del último rechazo de pago
 * @param int $orderId ID de la orden
 * @return string|null Motivo del rechazo o null si no hay
 */
function getLastRejectionReason($orderId) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT admin_notes 
                 FROM payment_confirmations 
                 WHERE order_id = :order_id AND status = 'rejected'
                 ORDER BY created_at DESC 
                 LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? $result['admin_notes'] : null;
        
    } catch (Exception $e) {
        error_log("Error obteniendo motivo de rechazo: " . $e->getMessage());
        return null;
    }
}

?>