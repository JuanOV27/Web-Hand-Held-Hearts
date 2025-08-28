<?php
/**
 * UserController - Controlador de Usuario Optimizado y Corregido
 * 
 * @version 2.1 - Corregidos errores de registro
 */

require_once MODELS_PATH . 'User.php';
require_once MODELS_PATH . 'Order.php';

class UserController {

    // =================== MÉTODOS DE AUTENTICACIÓN ===================

    /**
 * Mostrar formulario de inicio de sesión
 */
public function login() {
    // Verificar si ya está logueado
    if (isLoggedIn()) {
        $this->redirectByRole();
        return;
    }

    // Procesar formulario si es POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Intentar procesar el login
        $loginResult = $this->processLogin();
        
        // Si el login falló, renderizar la vista con errores
        if (!$loginResult) {
            $this->renderView('user/login', [
                'title' => 'Iniciar Sesión',
                'has_errors' => true
            ]);
            return;
        }
        // Si fue exitoso, processLogin() ya hizo el redirect
        return;
    }

    // Mostrar vista de login (GET request)
    $this->renderView('user/login', [
        'title' => 'Iniciar Sesión'
    ]);
}
    /**
 * Mostrar formulario de registro
 */
public function register() {
    // Verificar si ya está logueado
    if (isLoggedIn()) {
        $this->redirectByRole();
        return;
    }

    // Procesar formulario si es POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Intentar procesar el registro
        $registerResult = $this->processRegister();
        
        // Si el registro falló, renderizar la vista con errores
        if (!$registerResult) {
            $this->renderView('user/register', [
                'title' => 'Crear Cuenta',
                'has_errors' => true
            ]);
            return;
        }
        // Si fue exitoso, processRegister() ya hizo el redirect
        return;
    }

    // Mostrar vista de registro (GET request)
    $this->renderView('user/register', [
        'title' => 'Crear Cuenta'
    ]);
}

    /**
     * Cerrar sesión del usuario
     */
    public function logout() {
        // Guardar carrito antes del logout
        $this->saveCartBeforeLogout();
        
        // Registrar actividad
        if (isLoggedIn()) {
            $this->logActivity('Cierre de Sesión', 'Usuario cerró sesión correctamente');
        }
        
        // Limpiar sesión
        session_unset();
        session_destroy();
        
        setSuccessMessage('Sesión cerrada correctamente. Tu carrito se ha guardado.');
        redirect('index.php');
    }

    // =================== MÉTODOS DE PERFIL ===================

    /**
     * Mostrar y gestionar perfil del usuario
     */
    public function profile() {
        $this->requireLogin();

        // Procesar actualización si es POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processProfileUpdate();
            return;
        }

        $database = new Database();
        $db = $database->getConnection();
        $userId = getUserId();

        // Obtener datos del usuario
        $user = new User($db);
        $userData = $user->getById($userId);

        if (!$userData) {
            setWarningMessage('Error al cargar el perfil');
            redirect('index.php');
            return;
        }

        // Obtener estadísticas del usuario
        $userStats = $this->getUserStats($db, $userId);

        $this->renderView('user/profile', [
            'title' => 'Mi Perfil',
            'userData' => $userData,
            'userStats' => $userStats
        ]);
    }

    // =================== MÉTODOS DE PEDIDOS ===================

    /**
     * Mostrar lista de pedidos del usuario
     */
    public function orders() {
        $this->requireLogin();

        $database = new Database();
        $db = $database->getConnection();
        $userId = getUserId();

        // Obtener parámetros de filtrado y paginación
        $status = $_GET['status'] ?? 'all';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // Obtener pedidos del usuario
        $orders = $this->getUserOrders($db, $userId, $status, $limit, $offset);
        
        // Obtener total para paginación
        $totalOrders = $this->getUserOrdersCount($db, $userId, $status);
        $totalPages = ceil($totalOrders / $limit);

        // Obtener estadísticas del usuario
        $userStats = $this->getUserStats($db, $userId);

        $this->renderView('user/orders', [
            'title' => 'Mis Pedidos',
            'orders' => $orders,
            'status' => $status,
            'page' => $page,
            'totalPages' => $totalPages,
            'userStats' => $userStats
        ]);
    }

/**
 * Actualizar vista de pedido individual (modificar método existente)
 */
public function viewOrder() {
    if (!isLoggedIn()) {
        setWarningMessage('Debes iniciar sesión para ver tus pedidos.');
        redirect('index.php?controller=user&action=login');
        return;
    }

    $orderId = $_GET['id'] ?? 0;
    $userId = getUserId();

    if (!$orderId) {
        setWarningMessage('ID de pedido no válido.');
        redirect('index.php?controller=user&action=orders');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información del pedido con datos de confirmación
        $orderQuery = "SELECT o.*, 
                             u.username as customer_username,
                             e.username as employee_name,
                             e.first_name as employee_first_name,
                             e.last_name as employee_last_name,
                             o.customer_confirmed_at,
                             o.employee_confirmed_at,
                             o.delivery_confirmation_type,
                             o.delivery_proof_image,
                             o.customer_delivery_notes
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      LEFT JOIN users e ON o.assigned_employee_id = e.id
                      WHERE o.id = :order_id AND o.user_id = :user_id";
        
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            setWarningMessage('Pedido no encontrado.');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Obtener items del pedido
        $itemsQuery = "SELECT od.*, p.name as product_name 
                      FROM order_details od
                      LEFT JOIN products p ON od.product_id = p.id
                      WHERE od.order_id = :order_id";
        $stmt = $db->prepare($itemsQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener mensajes del chat
        $chatQuery = "SELECT oc.*, u.username 
                     FROM order_chat oc
                     JOIN users u ON oc.sender_id = u.id
                     WHERE oc.order_id = :order_id
                     ORDER BY oc.created_at ASC";
        $stmt = $db->prepare($chatQuery);
        $stmt->execute([':order_id' => $orderId]);
        $chatMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener historial
        $historyQuery = "SELECT oh.*, u.username, u.first_name, u.last_name
                        FROM order_history oh
                        LEFT JOIN users u ON oh.user_id = u.id
                        WHERE oh.order_id = :order_id
                        ORDER BY oh.created_at DESC";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener confirmaciones de entrega
        $confirmationsQuery = "SELECT dc.*, u.username, u.first_name, u.last_name
                              FROM delivery_confirmations dc
                              JOIN users u ON dc.confirmed_by = u.id
                              WHERE dc.order_id = :order_id
                              ORDER BY dc.created_at DESC";
        $stmt = $db->prepare($confirmationsQuery);
        $stmt->execute([':order_id' => $orderId]);
        $deliveryConfirmations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // NUEVO: Obtener reseñas existentes si el pedido está entregado
        $productReviews = [];
        if ($order['status'] === 'delivered') {
            $reviewsQuery = "SELECT r.*, od.product_id, p.name as product_name
                            FROM order_details od
                            LEFT JOIN reviews r ON (r.user_id = :user_id AND r.product_id = od.product_id)
                            LEFT JOIN products p ON od.product_id = p.id
                            WHERE od.order_id = :order_id";
            $stmt = $db->prepare($reviewsQuery);
            $stmt->execute([':user_id' => $userId, ':order_id' => $orderId]);
            $reviewResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Organizar reseñas por product_id
            foreach ($reviewResults as $result) {
                if ($result['id']) { // Si existe una reseña
                    $productReviews[$result['product_id']] = $result;
                }
            }
        }

        // Cargar vista
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'user/view_order.php';
        include_once VIEWS_PATH . 'templates/footer.php';

    } catch (Exception $e) {
        setWarningMessage('Error al cargar el pedido: ' . $e->getMessage());
        redirect('index.php?controller=user&action=orders');
    }
}

    // =================== MÉTODOS DE CHAT/MENSAJERÍA ===================

    /**
     * Enviar mensaje en el chat de un pedido (AJAX)
     */
    public function sendMessage() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            exit;
        }

        $orderId = intval($_POST['order_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $userId = getUserId();

        // Validaciones
        if (!$orderId) {
            echo json_encode(['success' => false, 'message' => 'ID de pedido no válido']);
            exit;
        }

        if (empty($message)) {
            echo json_encode(['success' => false, 'message' => 'El mensaje no puede estar vacío']);
            exit;
        }

        if (strlen($message) > 1000) {
            echo json_encode(['success' => false, 'message' => 'El mensaje es demasiado largo']);
            exit;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Verificar que el pedido pertenece al usuario
            $orderCheck = "SELECT id FROM orders WHERE id = :order_id AND user_id = :user_id";
            $stmt = $db->prepare($orderCheck);
            $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
            
            if ($stmt->rowCount() === 0) {
                echo json_encode(['success' => false, 'message' => 'Pedido no válido']);
                exit;
            }

            // Insertar mensaje en el chat
            $insertQuery = "INSERT INTO order_chat (
                              order_id, sender_id, sender_type, message, created_at
                            ) VALUES (
                              :order_id, :sender_id, 'customer', :message, NOW()
                            )";
            
            $stmt = $db->prepare($insertQuery);
            $result = $stmt->execute([
                ':order_id' => $orderId,
                ':sender_id' => $userId,
                ':message' => $message
            ]);

            if ($result) {
                // Registrar actividad
                $this->logActivity('Mensaje Enviado', "Mensaje enviado en pedido #{$orderId}");
                
                echo json_encode(['success' => true, 'message' => 'Mensaje enviado correctamente']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al enviar mensaje']);
            }

        } catch (Exception $e) {
            error_log("Error al enviar mensaje: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
        }
        exit;
    }

    /**
     * Obtener nuevos mensajes del chat (AJAX)
     */
    public function getMessages() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'messages' => []]);
            exit;
        }

        $orderId = intval($_GET['order_id'] ?? 0);
        $lastMessageId = intval($_GET['last_message_id'] ?? 0);
        $userId = getUserId();

        if (!$orderId) {
            echo json_encode(['success' => false, 'messages' => []]);
            exit;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Verificar permisos
            $orderCheck = "SELECT id FROM orders WHERE id = :order_id AND user_id = :user_id";
            $stmt = $db->prepare($orderCheck);
            $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
            
            if ($stmt->rowCount() === 0) {
                echo json_encode(['success' => false, 'messages' => []]);
                exit;
            }

            // Obtener mensajes nuevos
            $query = "SELECT oc.id, oc.message, oc.sender_type, oc.created_at, u.username
                      FROM order_chat oc
                      LEFT JOIN users u ON oc.sender_id = u.id
                      WHERE oc.order_id = :order_id 
                      AND oc.id > :last_message_id
                      ORDER BY oc.created_at ASC";

            $stmt = $db->prepare($query);
            $stmt->execute([
                ':order_id' => $orderId,
                ':last_message_id' => $lastMessageId
            ]);

            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'messages' => $messages]);

        } catch (Exception $e) {
            error_log("Error al obtener mensajes: " . $e->getMessage());
            echo json_encode(['success' => false, 'messages' => []]);
        }
        exit;
    }

    // =================== MÉTODOS PRIVADOS DE PROCESAMIENTO ===================

   /**
 * Procesar formulario de login - CORREGIDO
 * @return bool true si fue exitoso, false si hubo errores
 */
private function processLogin() {
    try {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validaciones básicas
        if (empty($username) || empty($password)) {
            setWarningMessage('Por favor, completa todos los campos');
            return false; // Indica que hubo error
        }

        $database = new Database();
        $db = $database->getConnection();
        $user = new User($db);

        // Intentar login
        $userData = $user->login($username, $password);

        if ($userData) {
            // Crear sesión
            $this->createUserSession($userData);
            
            // Sincronizar carrito
            $this->syncCartAfterLogin();
            
            // Registrar actividad
            $this->logActivity('Inicio de Sesión', 'Usuario inició sesión correctamente');
            
            setSuccessMessage('¡Bienvenido de nuevo, ' . $userData['username'] . '!');
            
            // Redirigir según el rol
            $this->redirectByRole();
            return true; // Indica éxito
        } else {
            setWarningMessage('Credenciales incorrectas. Verifica tu usuario y contraseña.');
            return false; // Indica que hubo error
        }
    } catch (Exception $e) {
        error_log("Error en processLogin: " . $e->getMessage());
        setWarningMessage('Error interno. Intenta nuevamente.');
        return false; // Indica que hubo error
    }
}

/**
 * Procesar formulario de registro - CORREGIDO
 * @return bool true si fue exitoso, false si hubo errores
 */
private function processRegister() {
    try {
        // Obtener y validar datos del formulario
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Los campos se llaman day, month, year
        $day = str_pad($_POST['day'] ?? '', 2, '0', STR_PAD_LEFT);
        $month = str_pad($_POST['month'] ?? '', 2, '0', STR_PAD_LEFT);
        $year = $_POST['year'] ?? '';
        
        // Verificar campos básicos
        if (empty($_POST['email']) || empty($username) || empty($password)) {
            setWarningMessage('Todos los campos marcados con * son obligatorios');
            return false;
        }
        
        // Verificar email válido
        if (!$email) {
            setWarningMessage('El formato del email no es válido');
            return false;
        }
        
        // Verificar confirmación de contraseña
        if ($password !== $confirmPassword) {
            setWarningMessage('Las contraseñas no coinciden');
            return false;
        }
        
        // Verificar fecha de nacimiento
        if (empty($_POST['day']) || empty($_POST['month']) || empty($_POST['year'])) {
            setWarningMessage('La fecha de nacimiento es obligatoria');
            return false;
        }
        
        // Construir fecha de nacimiento
        $birthdate = "{$year}-{$month}-{$day}";

        // Validaciones completas
        $validationErrors = $this->validateRegistrationData($email, $username, $password, $birthdate);
        
        if (!empty($validationErrors)) {
            setWarningMessage(implode('<br>', $validationErrors));
            return false;
        }

        // Verificar términos y condiciones
        if (!isset($_POST['terms'])) {
            setWarningMessage('Debes aceptar los términos y condiciones para continuar');
            return false;
        }

        $database = new Database();
        $db = $database->getConnection();
        $user = new User($db);

        // Verificar si el usuario ya existe
        if ($user->userExists('email', $email)) {
            setWarningMessage('Este email ya está registrado. ¿Ya tienes una cuenta?');
            return false;
        }

        if ($user->userExists('username', $username)) {
            setWarningMessage('Este nombre de usuario ya está en uso. Intenta con otro.');
            return false;
        }

        // Crear usuario
        $user->email = $email;
        $user->username = $username;
        $user->password = $password;
        $user->birthdate = $birthdate;
        $user->role = 'client';

        $userId = $user->register();
        
        if ($userId) {
            // Migrar carrito de invitado si existe
            $this->migrateGuestCart($userId);
            
            setSuccessMessage('¡Cuenta creada exitosamente! Ya puedes iniciar sesión con tus credenciales.');
            redirect('index.php?controller=user&action=login');
            return true; // Indica éxito
        } else {
            setWarningMessage('Error al crear la cuenta. Intenta nuevamente en unos momentos.');
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Error en processRegister: " . $e->getMessage());
        setWarningMessage('Error interno del servidor. Intenta nuevamente.');
        return false;
    }
}

    /**
     * Procesar actualización de perfil
     */
    private function processProfileUpdate() {
        try {
            $userId = getUserId();
            $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            $username = trim($_POST['username'] ?? '');
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            // Validaciones
            $validationErrors = $this->validateProfileUpdate($email, $username, $currentPassword, $newPassword, $confirmPassword);
            
            if (!empty($validationErrors)) {
                setWarningMessage(implode('<br>', $validationErrors));
                return;
            }

            $database = new Database();
            $db = $database->getConnection();
            $user = new User($db);

            // Verificar que email/username no estén en uso por otro usuario
            if ($this->isEmailOrUsernameInUse($db, $email, $username, $userId)) {
                setWarningMessage('El email o nombre de usuario ya están en uso');
                return;
            }

            // Preparar datos para actualizar
            $updateData = [
                'email' => $email,
                'username' => $username
            ];

            // Verificar contraseña actual si se quiere cambiar
            if (!empty($newPassword)) {
                $userData = $user->login($_SESSION['user']['username'], $currentPassword);
                if (!$userData) {
                    setWarningMessage('Contraseña actual incorrecta');
                    return;
                }
                $updateData['password'] = $newPassword;
            }

            // Actualizar usuario
            if ($user->updateUser($userId, $updateData)) {
                // Actualizar sesión
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['username'] = $username;
                $_SESSION['username'] = $username;
                
                // Registrar actividad
                $this->logActivity('Actualización de Perfil', 'Usuario actualizó su información de perfil');
                
                setSuccessMessage('Perfil actualizado exitosamente');
            } else {
                setWarningMessage('Error al actualizar el perfil');
            }

            redirect('index.php?controller=user&action=profile');
            
        } catch (Exception $e) {
            error_log("Error en processProfileUpdate: " . $e->getMessage());
            setWarningMessage('Error interno del servidor.');
        }
    }

    // =================== MÉTODOS DE DATOS PRIVADOS ===================

    /**
     * Obtener pedidos del usuario con filtros
     */
    private function getUserOrders($db, $userId, $status, $limit, $offset) {
        $conditions = ["o.user_id = :user_id"];
        $params = [':user_id' => $userId];

        if ($status !== 'all') {
            $conditions[] = "o.status = :status";
            $params[':status'] = $status;
        }

        $whereClause = "WHERE " . implode(" AND ", $conditions);

        $query = "SELECT o.*, 
                         COUNT(od.id) as item_count,
                         e.username as employee_name
                  FROM orders o
                  LEFT JOIN order_details od ON o.id = od.order_id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  {$whereClause}
                  GROUP BY o.id
                  ORDER BY o.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar total de pedidos del usuario
     */
    private function getUserOrdersCount($db, $userId, $status) {
        $conditions = ["user_id = :user_id"];
        $params = [':user_id' => $userId];

        if ($status !== 'all') {
            $conditions[] = "status = :status";
            $params[':status'] = $status;
        }

        $whereClause = "WHERE " . implode(" AND ", $conditions);
        $query = "SELECT COUNT(*) as count FROM orders {$whereClause}";

        $stmt = $db->prepare($query);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }

    /**
     * Obtener estadísticas del usuario
     */
    private function getUserStats($db, $userId) {
        $stats = [];

        // Estadísticas generales
        $query = "SELECT COUNT(*) as total_orders,
                         COALESCE(SUM(total_amount), 0) as total_spent,
                         COALESCE(AVG(total_amount), 0) as avg_order
                  FROM orders 
                  WHERE user_id = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stats['total_orders'] = $result['total_orders'] ?? 0;
        $stats['total_spent'] = $result['total_spent'] ?? 0;
        $stats['avg_order'] = $result['avg_order'] ?? 0;

        // Pedidos por estado
        $query = "SELECT status, COUNT(*) as count 
                  FROM orders 
                  WHERE user_id = :user_id 
                  GROUP BY status";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        
        $stats['by_status'] = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats['by_status'][$row['status']] = $row['count'];
        }

        return $stats;
    }

    /**
     * Obtener detalles de un pedido específico
     */
    private function getOrderDetails($db, $orderId, $userId) {
        $query = "SELECT o.*, e.username as employee_name, e.id as employee_id
                  FROM orders o
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :order_id AND o.user_id = :user_id";

        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener items de un pedido
     */
    private function getOrderItems($db, $orderId) {
        $query = "SELECT od.*, p.name as product_name
                  FROM order_details od
                  LEFT JOIN products p ON od.product_id = p.id
                  WHERE od.order_id = :order_id";

        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener historial de un pedido
     */
    private function getOrderHistory($db, $orderId) {
        $query = "SELECT oh.*, u.username
                  FROM order_history oh
                  LEFT JOIN users u ON oh.user_id = u.id
                  WHERE oh.order_id = :order_id
                  ORDER BY oh.created_at ASC";

        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener mensajes del chat de un pedido
     */
    private function getChatMessages($db, $orderId) {
        $query = "SELECT oc.*, u.username
                  FROM order_chat oc
                  LEFT JOIN users u ON oc.sender_id = u.id
                  WHERE oc.order_id = :order_id
                  ORDER BY oc.created_at ASC";

        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =================== MÉTODOS DE VALIDACIÓN ===================

    /**
 * Validar datos de registro - MEJORADO
 */
private function validateRegistrationData($email, $username, $password, $birthdate) {
    $errors = [];

    // Validar email
    if (!$email) {
        $errors[] = 'El formato del email no es válido';
    }

    // Validar username
    if (strlen($username) < 3) {
        $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres';
    }
    
    if (strlen($username) > 50) {
        $errors[] = 'El nombre de usuario no puede tener más de 50 caracteres';
    }
    
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
        $errors[] = 'El nombre de usuario solo puede contener letras, números, guiones y guiones bajos';
    }

    // Validar contraseña
    if (strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    }
    
    if (strlen($password) > 255) {
        $errors[] = 'La contraseña es demasiado larga';
    }

    // Validar fecha de nacimiento
    $parts = explode('-', $birthdate);
    
    if (count($parts) !== 3 || empty($parts[0]) || empty($parts[1]) || empty($parts[2])) {
        $errors[] = 'Fecha de nacimiento inválida';
    } else {
        $year = intval($parts[0]);
        $month = intval($parts[1]);
        $day = intval($parts[2]);
        
        // Verificar que la fecha es válida
        if (!checkdate($month, $day, $year)) {
            $errors[] = 'La fecha de nacimiento no es válida';
        } else {
            // Verificar edad mínima
            $birthDate = new DateTime($birthdate);
            $today = new DateTime('today');
            $age = $birthDate->diff($today)->y;
            
            if ($age < 14) {
                $errors[] = 'Debes tener al menos 14 años para registrarte';
            }
            
            if ($age > 120) {
                $errors[] = 'La edad no puede ser mayor a 120 años';
            }
        }
    }

    return $errors;
}

// =================== MÉTODO HELPER PARA DEBUGGING ===================

/**
 * Log de debug para errores de formulario
 */
private function logFormError($form, $error, $data = []) {
    $logData = [
        'form' => $form,
        'error' => $error,
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    if (!empty($data)) {
        $logData['form_data'] = array_keys($data); // Solo las claves, no los valores sensibles
    }
    
    error_log("Form Error: " . json_encode($logData));
}

    /**
     * Validar datos de actualización de perfil
     */
    private function validateProfileUpdate($email, $username, $currentPassword, $newPassword, $confirmPassword) {
        $errors = [];

        if (!$email) {
            $errors[] = 'Email inválido';
        }

        if (strlen($username) < 3) {
            $errors[] = 'El nombre de usuario debe tener al menos 3 caracteres';
        }

        // Validar cambio de contraseña
        if (!empty($newPassword)) {
            if (empty($currentPassword)) {
                $errors[] = 'Debes proporcionar tu contraseña actual';
            }

            if (strlen($newPassword) < 6) {
                $errors[] = 'La nueva contraseña debe tener al menos 6 caracteres';
            }

            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Las contraseñas nuevas no coinciden';
            }
        }

        return $errors;
    }

    /**
     * Verificar si email o username están en uso
     */
    private function isEmailOrUsernameInUse($db, $email, $username, $excludeUserId) {
        $query = "SELECT id FROM users WHERE (email = :email OR username = :username) AND id != :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':email' => $email,
            ':username' => $username,
            ':user_id' => $excludeUserId
        ]);

        return $stmt->rowCount() > 0;
    }

/**
 * Mostrar formulario para crear reseña (Solo Clientes)
 */
public function createReview() {
    if (!isLoggedIn()) {
        setWarningMessage('Debes iniciar sesión para dejar una reseña.');
        redirect('index.php?controller=user&action=login');
        return;
    }

    $userId = $_SESSION['user_id'];
    $productId = $_GET['product_id'] ?? null;
    $orderId = $_GET['order_id'] ?? null;

    if (!$productId || !$orderId) {
        setWarningMessage('Datos incompletos para crear la reseña.');
        redirect('index.php?controller=user&action=orders');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que el usuario compró el producto y la orden está entregada
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM order_details od
            INNER JOIN orders o ON od.order_id = o.id
            WHERE o.user_id = ? 
            AND od.product_id = ? 
            AND o.id = ?
            AND o.status = 'delivered'
        ");
        $stmt->execute([$userId, $productId, $orderId]);
        $purchased = $stmt->fetchColumn();

        if ($purchased == 0) {
            setWarningMessage('Solo puedes reseñar productos que hayas comprado y recibido.');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Verificar que no haya hecho una reseña previamente
        $stmt = $db->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $existingReview = $stmt->fetchColumn();

        if ($existingReview > 0) {
            setWarningMessage('Ya has enviado una reseña para este producto.');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Obtener información del producto
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name,
                   pi.image_path as primary_image
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
            WHERE p.id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            setWarningMessage('Producto no encontrado.');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Obtener información de la orden
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        // Pasar datos a la vista
        $data = [
            'product' => $product,
            'order' => $order,
            'productId' => $productId,
            'orderId' => $orderId
        ];

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'review/create_review.php';
        include_once VIEWS_PATH . 'templates/footer.php';

    } catch (Exception $e) {
        setWarningMessage('Error al cargar el formulario de reseña: ' . $e->getMessage());
        redirect('index.php?controller=user&action=orders');
    }
}

/**
 * Procesar envío de reseña (Solo Clientes)
 */
public function storeReview() {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }

    $userId = $_SESSION['user_id'];
    $productId = $_POST['product_id'] ?? null;
    $orderId = $_POST['order_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $comment = trim($_POST['comment'] ?? '');

    // Validaciones básicas
    if (!$productId || !$orderId || !$rating) {
        echo json_encode(['success' => false, 'message' => 'Datos requeridos faltantes']);
        return;
    }

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Calificación debe estar entre 1 y 5']);
        return;
    }

    if (strlen($comment) < 10) {
        echo json_encode(['success' => false, 'message' => 'El comentario debe tener al menos 10 caracteres']);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar permisos nuevamente
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM order_details od
            INNER JOIN orders o ON od.order_id = o.id
            WHERE o.user_id = ? AND od.product_id = ? AND o.id = ? AND o.status = 'delivered'
        ");
        $stmt->execute([$userId, $productId, $orderId]);
        $canReview = $stmt->fetchColumn();

        if ($canReview == 0) {
            echo json_encode(['success' => false, 'message' => 'No tienes permisos para reseñar este producto']);
            return;
        }

        // Procesar archivos subidos (opcional)
        $imagePath = null;
        $videoPath = null;

        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->processReviewFile($_FILES['review_image'], 'image');
        }

        if (isset($_FILES['review_video']) && $_FILES['review_video']['error'] === UPLOAD_ERR_OK) {
            $videoPath = $this->processReviewFile($_FILES['review_video'], 'video');
        }

        // Crear la reseña
        $stmt = $db->prepare("
            INSERT INTO reviews (user_id, product_id, rating, comment, image, video, approved, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
        ");
        
        $success = $stmt->execute([$userId, $productId, $rating, $comment, $imagePath, $videoPath]);

        if ($success) {
            $reviewId = $db->lastInsertId();
            
            // Log de actividad
            $stmt = $db->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, 'Review Creado', ?, NOW())
            ");
            $stmt->execute([$userId, "Nueva reseña creada para producto ID: $productId"]);

            echo json_encode([
                'success' => true, 
                'message' => 'Reseña enviada exitosamente. Será revisada por nuestro equipo antes de ser publicada.',
                'review_id' => $reviewId
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar la reseña']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

/**
 * Procesar archivos de reseña
 */
private function processReviewFile($file, $type) {
    $allowedTypes = [
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'video' => ['video/mp4', 'video/avi', 'video/mov', 'video/wmv']
    ];

    if (!in_array($file['type'], $allowedTypes[$type])) {
        return null;
    }

    $maxSizes = ['image' => 10 * 1024 * 1024, 'video' => 50 * 1024 * 1024];
    if ($file['size'] > $maxSizes[$type]) {
        return null;
    }

    $uploadDir = "public/uploads/reviews/" . ($type === 'image' ? 'images' : 'videos') . "/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = $type . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return $filePath;
    }

    return null;
}

/**
 * Buscar orden válida del usuario para un producto específico
 */
public function findOrderForProduct() {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }

    $productId = $_POST['product_id'] ?? null;
    $userId = $_SESSION['user_id'];

    if (!$productId) {
        echo json_encode(['success' => false, 'message' => 'ID de producto requerido']);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Buscar la orden más reciente entregada que contenga este producto
        $stmt = $db->prepare("
            SELECT o.id as order_id, o.created_at, o.delivered_at
            FROM orders o
            INNER JOIN order_details od ON o.id = od.order_id
            WHERE o.user_id = ? 
            AND od.product_id = ? 
            AND o.status = 'delivered'
            ORDER BY o.delivered_at DESC
            LIMIT 1
        ");
        
        $stmt->execute([$userId, $productId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($order) {
            echo json_encode([
                'success' => true, 
                'order_id' => $order['order_id'],
                'message' => 'Orden encontrada'
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'No se encontró una orden entregada para este producto'
            ]);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error al buscar la orden: ' . $e->getMessage()
        ]);
    }
}

    // =================== MÉTODOS DE UTILIDAD ===================

    /**
     * Crear sesión de usuario
     */
    private function createUserSession($userData) {
        $_SESSION['user'] = [
            'id' => $userData['id'],
            'username' => $userData['username'],
            'email' => $userData['email'],
            'role' => $userData['role'],
            'birthdate' => $userData['birthdate']
        ];
        
        // Variables adicionales para compatibilidad
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['username'] = $userData['username'];
        $_SESSION['user_role'] = $userData['role'];
        $_SESSION['logged_in'] = true;
    }

    /**
     * Redirigir según el rol del usuario
     */
    private function redirectByRole() {
        if (!isLoggedIn()) {
            redirect('index.php');
            return;
        }

        switch ($_SESSION['user_role']) {
            case 'admin':
                redirect('index.php?controller=admin&action=dashboard');
                break;
            case 'employee':
                redirect('index.php?controller=employee&action=dashboard');
                break;
            default:
                redirect('index.php');
                break;
        }
    }

    /**
     * Requerir que el usuario esté logueado
     */
    private function requireLogin() {
        if (!isLoggedIn()) {
            setWarningMessage('Debes iniciar sesión para acceder a esta página');
            redirect('index.php?controller=user&action=login');
            exit;
        }
    }

    /**
     * Renderizar vista con datos
     */
    private function renderView($viewPath, $data = []) {
        // Extraer variables para la vista
        extract($data);
        
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . $viewPath . '.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Registrar actividad del usuario
     */
    private function logActivity($action, $description) {
        if (function_exists('logActivity')) {
            logActivity($action, $description);
        }
    }

    // =================== MÉTODOS DE CARRITO ===================

    /**
     * Sincronizar carrito después del login
     */
    private function syncCartAfterLogin() {
        try {
            // Verificar si CartController está disponible
            if (file_exists(CONTROLLERS_PATH . 'CartController.php')) {
                require_once CONTROLLERS_PATH . 'CartController.php';
                $cartController = new CartController();
                
                // Método público para sincronizar carrito
                if (method_exists($cartController, 'syncCart')) {
                    $cartController->syncCart();
                }
            }
        } catch (Exception $e) {
            error_log("Error al sincronizar carrito en login: " . $e->getMessage());
        }
    }

    /**
     * Guardar carrito antes del logout
     */
    private function saveCartBeforeLogout() {
        try {
            if (isLoggedIn() && isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                // Verificar si CartController está disponible
                if (file_exists(CONTROLLERS_PATH . 'CartController.php')) {
                    require_once CONTROLLERS_PATH . 'CartController.php';
                    $cartController = new CartController();
                    
                    // Usar reflexión para acceder a métodos privados si es necesario
                    if (method_exists($cartController, 'saveCartToDatabase')) {
                        $cartController->saveCartToDatabase();
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error al guardar carrito en logout: " . $e->getMessage());
        }
    }

    /**
     * Migrar carrito de invitado a usuario registrado - CORREGIDO
     */
    private function migrateGuestCart($userId) {
        try {
            if (isset($_SESSION['cart']) && !empty($_SESSION['cart']) && $userId) {
                // Crear sesión temporal para el nuevo usuario
                $tempSession = $_SESSION;
                $_SESSION['user_id'] = $userId;
                $_SESSION['logged_in'] = true;
                
                // Guardar carrito
                $this->saveCartBeforeLogout();
                
                // Restaurar sesión original
                $_SESSION = $tempSession;
            }
        } catch (Exception $e) {
            error_log("Error al migrar carrito de invitado: " . $e->getMessage());
        }
    }

/**
 * Confirmar recepción del pedido por parte del cliente
 */
public function confirmReceipt() {
    if (!isLoggedIn()) {
        setWarningMessage('Debes iniciar sesión para confirmar la recepción de tu pedido.');
        redirect('index.php?controller=user&action=login');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=user&action=orders');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $notes = $_POST['customer_notes'] ?? '';
    $confirmMethod = $_POST['confirm_method'] ?? 'button';
    $userId = getUserId();

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que la orden pertenece al usuario y está enviada
        $checkQuery = "SELECT id, status, assigned_employee_id, employee_confirmed_at 
                      FROM orders 
                      WHERE id = :order_id AND user_id = :user_id AND status IN ('shipped', 'delivered')";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no válida para confirmar recepción.');
        }

        // Procesar imagen de prueba si se subió
        $proofImagePath = null;
        if ($confirmMethod === 'photo' && isset($_FILES['delivery_proof']) && $_FILES['delivery_proof']['error'] === 0) {
            $proofImagePath = $this->uploadDeliveryProof($_FILES['delivery_proof'], $orderId);
        }

        // Registrar confirmación del cliente
        $confirmQuery = "INSERT INTO delivery_confirmations 
                        (order_id, confirmed_by, confirmation_type, confirmation_method, proof_image, notes, ip_address) 
                        VALUES (:order_id, :confirmed_by, 'customer', :method, :proof_image, :notes, :ip_address)";
        $stmt = $db->prepare($confirmQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':confirmed_by' => $userId,
            ':method' => $confirmMethod,
            ':proof_image' => $proofImagePath,
            ':notes' => $notes,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);

        // Actualizar orden
        $updateFields = [
            'customer_confirmed_at = NOW()',
            'delivery_proof_image = :proof_image',
            'customer_delivery_notes = :notes',
            'delivery_confirmation_type = CASE 
                WHEN employee_confirmed_at IS NOT NULL THEN "both" 
                ELSE "customer" 
            END'
        ];

        // Solo marcar como delivered si también el empleado confirmó, o si es suficiente con cliente
        if ($order['employee_confirmed_at'] || $order['status'] === 'shipped') {
            $updateFields[] = 'status = "delivered"';
            $updateFields[] = 'delivered_at = NOW()';
        }

        $updateQuery = "UPDATE orders SET " . implode(', ', $updateFields) . " WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':proof_image' => $proofImagePath,
            ':notes' => $notes
        ]);

        // Registrar en historial
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes) 
                        VALUES (:order_id, :user_id, 'customer', 'delivered', :notes)";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':user_id' => $userId,
            ':notes' => 'Recepción confirmada por cliente' . ($notes ? ': ' . $notes : '')
        ]);

        $db->commit();
        setSuccessMessage('¡Recepción confirmada! Gracias por confirmar que recibiste tu pedido.');

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=user&action=viewOrder&id=' . $orderId);
}

/**
 * Subir imagen de prueba de entrega
 */
private function uploadDeliveryProof($file, $orderId) {
    $uploadDir = 'public/uploads/delivery_proofs/';
    
    // Crear directorio si no existe
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Validar archivo
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Formato de imagen no válido. Solo se permiten JPG, PNG y GIF.');
    }

    if ($file['size'] > $maxSize) {
        throw new Exception('La imagen es demasiado grande. Máximo 5MB.');
    }

    // Generar nombre único
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = 'delivery_' . $orderId . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Error al subir la imagen de prueba.');
    }

    return $filePath;
}


}