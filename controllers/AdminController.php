<?php
/**
 * Controlador de Administrador - Versión Corregida Sin Duplicados
 */

// Incluir modelos necesarios
require_once MODELS_PATH . 'User.php';
require_once UTILS_PATH . 'csv_config.php';

class AdminController {

    /**
     * Verifica que el usuario sea administrador activo
     */
/**
 * Exporta la lista de administradores a CSV con formato mejorado
 */
    private function checkAdminAccess() {
        if (!isLoggedIn()) {
            setWarningMessage('Debe iniciar sesión para acceder a esta sección');
            redirect('index.php?controller=user&action=login');
            return false;
        }

        if ($_SESSION['user_role'] !== 'admin') {
            setWarningMessage('No tienes permisos para acceder a esta sección');
            redirect('index.php');
            return false;
        }

        // Verificar que el admin siga activo en la base de datos
        if (!$this->isAdminActiveInDB($_SESSION['user_id'])) {
            // El admin fue eliminado/desactivado, cerrar sesión
            session_destroy();
            setWarningMessage('Su cuenta de administrador ha sido desactivada. Por favor, contacte al administrador principal.');
            redirect('index.php?controller=user&action=login');
            return false;
        }

        return true;
    }

    /**
     * Verifica si un administrador sigue activo en la base de datos
     */
    private function isAdminActiveInDB($userId) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT id FROM users 
                      WHERE id = :user_id AND role = 'admin' AND status = 'active' 
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetch() !== false;
        } catch (Exception $e) {
            error_log("Error verificando estado del administrador: " . $e->getMessage());
            return false; // En caso de error, asumir que no está activo por seguridad
        }
    }

    /**
     * Dashboard principal del administrador
     */
    public function dashboard() {
        if (!$this->checkAdminAccess()) return;

        // Obtener estadísticas para el dashboard
        $database = new Database();
        $db = $database->getConnection();
        $stats = $this->getDashboardStats($db);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/dashboard.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Gestión de administradores - Vista principal
     */
    public function manageAdmins() {
        if (!$this->checkAdminAccess()) return;

        $database = new Database();
        $db = $database->getConnection();

        // Procesar acciones si se envió formulario
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processAdminAction($db);
        }

        // Obtener lista de administradores
        $admins = $this->getAdminsList($db);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/manage_admins.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Obtiene la lista de administradores
     */
    private function getAdminsList($db) {
        try {
            $query = "SELECT u.*, 
                             COALESCE(ast.total_sales, 0) as total_sales,
                             COALESCE(ast.successful_sales, 0) as successful_sales,
                             COALESCE(ast.drops_created, 0) as drops_created,
                             ast.last_updated as stats_updated
                      FROM users u
                      LEFT JOIN admin_sales_tracking ast ON u.id = ast.admin_id
                      WHERE u.role = 'admin' AND u.status = 'active'
                      ORDER BY u.created_at DESC";
            
            $stmt = $db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error obteniendo lista de administradores: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene un administrador por ID
     */
    private function getAdminById($db, $adminId) {
        try {
            $query = "SELECT u.*, 
                             COALESCE(ast.total_sales, 0) as total_sales,
                             COALESCE(ast.successful_sales, 0) as successful_sales,
                             COALESCE(ast.drops_created, 0) as drops_created,
                             ast.last_updated as stats_updated
                      FROM users u
                      LEFT JOIN admin_sales_tracking ast ON u.id = ast.admin_id
                      WHERE u.id = :admin_id AND u.role = 'admin' 
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->execute([':admin_id' => $adminId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error obteniendo administrador por ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene los drops de un administrador
     */
    private function getAdminDropsList($db, $adminId) {
        try {
            $query = "SELECT * FROM admin_drops 
                      WHERE admin_id = :admin_id AND status = 'active'
                      ORDER BY created_at DESC";
            
            $stmt = $db->prepare($query);
            $stmt->execute([':admin_id' => $adminId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error obteniendo drops del administrador: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Maneja la subida de fotos
     */
    private function handlePhotoUpload() {
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        // Validar tipo de archivo
        if (!in_array($file['type'], $allowedTypes)) {
            setWarningMessage('Solo se permiten archivos JPG, PNG y GIF');
            return null;
        }

        // Validar tamaño
        if ($file['size'] > $maxSize) {
            setWarningMessage('El archivo no puede superar los 5MB');
            return null;
        }

        // Crear directorio si no existe
        $uploadDir = 'public/uploads/admin_photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generar nombre único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('admin_') . '.' . $extension;
        $uploadPath = $uploadDir . $fileName;

        // Mover archivo
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $uploadPath;
        } else {
            setWarningMessage('Error al subir la imagen');
            return null;
        }
    }

    /**
     * Elimina un administrador (degradando su rol a cliente)
     */
    private function deleteAdmin($db) {
        $adminId = $_POST['admin_id'] ?? 0;
        
        if (!$adminId) {
            setWarningMessage('ID de administrador no válido');
            return;
        }

        // No permitir eliminar el administrador actual
        if ($adminId == $_SESSION['user_id']) {
            setWarningMessage('No puedes eliminar tu propia cuenta');
            return;
        }

        try {
            // Iniciar transacción para asegurar consistencia
            $db->beginTransaction();

            // Obtener datos del admin antes de eliminarlo (para logging)
            $query = "SELECT first_name, last_name, username FROM users WHERE id = :admin_id AND role = 'admin' LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute([':admin_id' => $adminId]);
            $adminData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$adminData) {
                $db->rollback();
                setWarningMessage('Administrador no encontrado');
                return;
            }

            // Soft Delete - cambiar status a inactive Y degradar rol a client
            $query = "UPDATE users 
                      SET status = 'inactive', 
                          role = 'client',
                          updated_at = NOW() 
                      WHERE id = :admin_id AND role = 'admin'";
            
            $stmt = $db->prepare($query);
            $result = $stmt->execute([':admin_id' => $adminId]);

            if ($result && $stmt->rowCount() > 0) {
                // Inactivar todos sus drops (sin updated_at ya que la tabla no la tiene)
                $query = "UPDATE admin_drops SET status = 'inactive' WHERE admin_id = :admin_id";
                $stmt = $db->prepare($query);
                $stmt->execute([':admin_id' => $adminId]);

                // Eliminar o limpiar sus estadísticas de admin (opcional)
                $query = "DELETE FROM admin_sales_tracking WHERE admin_id = :admin_id";
                $stmt = $db->prepare($query);
                $stmt->execute([':admin_id' => $adminId]);

                // Si el usuario eliminado está actualmente logueado, cerrar su sesión
                $this->forceLogoutUser($adminId);

                // Confirmar transacción
                $db->commit();

                $fullName = $adminData['first_name'] . ' ' . $adminData['last_name'];
                setSuccessMessage("Administrador '{$fullName}' eliminado exitosamente. Su cuenta ha sido degradada a cliente.");
                
                logActivity('Eliminación de Administrador', 
                    "Administrador eliminado: {$fullName} (ID: {$adminId}, Usuario: {$adminData['username']}). Rol cambiado a cliente."
                );
            } else {
                $db->rollback();
                setWarningMessage('No se pudo eliminar el administrador');
            }
        } catch (Exception $e) {
            $db->rollback();
            setWarningMessage('Error al eliminar: ' . $e->getMessage());
            error_log("Error eliminando administrador ID {$adminId}: " . $e->getMessage());
        }
    }

    /**
     * Vista de registro de nuevo administrador
     */
    public function registerAdmin() {
    if (!$this->checkAdminAccess()) return;

    // Si se envió el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processRegisterAdmin();
    }

    // CAMBIO: Usar la vista unificada sin pasar $adminData
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/admin_form.php';  // ← NUEVA VISTA UNIFICADA
    include_once VIEWS_PATH . 'templates/footer.php';
}
    /**
     * Vista individual de administrador
     */
    public function viewAdmin() {
        if (!$this->checkAdminAccess()) return;

        $adminId = $_GET['id'] ?? 0;
        if (!$adminId) {
            setWarningMessage('ID de administrador no válido');
            redirect('index.php?controller=admin&action=manageAdmins');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        $adminData = $this->getAdminById($db, $adminId);
        if (!$adminData) {
            setWarningMessage('Administrador no encontrado');
            redirect('index.php?controller=admin&action=manageAdmins');
            return;
        }

        // Obtener drops del administrador
        $adminDrops = $this->getAdminDropsList($db, $adminId);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/view_admin.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Vista de edición de administrador
     */
    public function editAdmin() {
    if (!$this->checkAdminAccess()) return;

    $adminId = $_GET['id'] ?? 0;
    if (!$adminId) {
        setWarningMessage('ID de administrador no válido');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Si se envió el formulario de edición
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processEditAdmin($db, $adminId);
    }

    $adminData = $this->getAdminById($db, $adminId);
    if (!$adminData) {
        setWarningMessage('Administrador no encontrado');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    // CAMBIO: Usar la vista unificada pasando $adminData (modo edición)
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/admin_form.php';  // ← MISMA VISTA UNIFICADA
    include_once VIEWS_PATH . 'templates/footer.php';
}
    /**
     * Vista de drops del administrador
     */
    public function adminDrops() {
    if (!$this->checkAdminAccess()) return;

    $adminId = $_GET['id'] ?? 0;
    if (!$adminId) {
        setWarningMessage('ID de administrador no válido');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener datos del administrador
    $adminData = $this->getAdminById($db, $adminId);
    if (!$adminData) {
        setWarningMessage('Administrador no encontrado');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    // Obtener drops del administrador con estadísticas detalladas
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          COUNT(p.id) as total_products,
                          COALESCE(AVG(p.price), 0) as avg_price,
                          COALESCE(MIN(p.price), 0) as min_price,
                          COALESCE(MAX(p.price), 0) as max_price,
                          COALESCE(SUM(CASE WHEN p.stock > 0 THEN 1 ELSE 0 END), 0) as products_in_stock,
                          COALESCE(SUM(p.stock), 0) as total_stock,
                          -- Verificar si tiene ofertas activas
                          CASE 
                              WHEN EXISTS(
                                  SELECT 1 FROM product_offers po 
                                  WHERE po.drop_id = ad.id 
                                  AND po.is_active = 1 
                                  AND NOW() BETWEEN po.start_date AND po.end_date
                              ) THEN 1 
                              ELSE 0 
                          END as has_active_offer,
                          -- Obtener imagen principal del drop
                          (SELECT image_path FROM drop_images di 
                           WHERE di.drop_id = ad.id AND di.is_primary = 1 
                           LIMIT 1) as primary_image
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
                   WHERE ad.admin_id = :admin_id AND ad.status = 'active'
                   GROUP BY ad.id
                   ORDER BY ad.created_at DESC";
    
    $stmt = $db->prepare($dropsQuery);
    $stmt->execute([':admin_id' => $adminId]);
    $adminDrops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos independientes del administrador
    $independentProductsQuery = "SELECT p.*, c.name as category_name,
                                        'independent' as item_type,
                                        p.stock as total_stock,
                                        CASE WHEN p.stock > 0 THEN 1 ELSE 0 END as products_in_stock,
                                        -- Verificar si tiene ofertas activas
                                        CASE 
                                            WHEN EXISTS(
                                                SELECT 1 FROM product_offers po 
                                                WHERE po.product_id = p.id 
                                                AND po.is_active = 1 
                                                AND NOW() BETWEEN po.start_date AND po.end_date
                                            ) THEN 1 
                                            ELSE 0 
                                        END as has_active_offer,
                                        -- Obtener imagen principal del producto
                                        (SELECT pi.image_path FROM product_images pi 
                                         WHERE pi.product_id = p.id AND pi.is_primary = 1 
                                         LIMIT 1) as primary_image
                                 FROM products p
                                 LEFT JOIN categories c ON p.category_id = c.id
                                 WHERE p.admin_id = :admin_id 
                                 AND p.is_independent = 1 
                                 AND p.status = 'active'
                                 ORDER BY p.created_at DESC";
    
    $stmt = $db->prepare($independentProductsQuery);
    $stmt->execute([':admin_id' => $adminId]);
    $independentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener estadísticas generales
    $statsQuery = "SELECT 
                       COUNT(DISTINCT ad.id) as total_drops,
                       COUNT(DISTINCT CASE WHEN p.is_independent = 1 THEN p.id END) as total_independent_products,
                       COUNT(DISTINCT CASE WHEN p.is_independent = 0 THEN p.id END) as total_drop_products,
                       COUNT(DISTINCT p.id) as total_products,
                       COALESCE(AVG(p.price), 0) as overall_avg_price,
                       COALESCE(SUM(p.stock), 0) as total_inventory_stock,
                       COUNT(DISTINCT CASE WHEN po.id IS NOT NULL AND po.is_active = 1 
                                          AND NOW() BETWEEN po.start_date AND po.end_date 
                                          THEN po.id END) as active_offers
                   FROM admin_drops ad
                   LEFT JOIN products p ON (ad.id = p.drop_id OR (p.admin_id = ad.admin_id AND p.is_independent = 1))
                                        AND p.status = 'active'
                   LEFT JOIN product_offers po ON (po.drop_id = ad.id OR po.product_id = p.id)
                   WHERE ad.admin_id = :admin_id AND ad.status = 'active'";
    
    $stmt = $db->prepare($statsQuery);
    $stmt->execute([':admin_id' => $adminId]);
    $generalStats = $stmt->fetch(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/admin_drops.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

    /**
     * Obtiene drops de administrador vía AJAX (método público para peticiones AJAX)
     */
    public function getAdminItemsAjax() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $adminId = $_GET['id'] ?? 0;
    $search = sanitizeInput($_GET['search'] ?? '');
    $type = $_GET['type'] ?? 'all'; // 'drops', 'independent', 'all'

    if (!$adminId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de administrador no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $items = [];

        // Obtener drops si se solicita
        if ($type === 'drops' || $type === 'all') {
            $dropsQuery = "SELECT ad.*, c.name as category_name, 'drop' as item_type,
                                  COUNT(p.id) as total_products,
                                  COALESCE(AVG(p.price), 0) as avg_price,
                                  COALESCE(MIN(p.price), 0) as min_price,
                                  COALESCE(MAX(p.price), 0) as max_price,
                                  COALESCE(SUM(p.stock), 0) as total_stock
                           FROM admin_drops ad
                           LEFT JOIN categories c ON ad.category_id = c.id
                           LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
                           WHERE ad.admin_id = :admin_id AND ad.status = 'active'";
            
            if ($search) {
                $dropsQuery .= " AND (ad.drop_name LIKE :search OR ad.drop_code LIKE :search2)";
            }
            
            $dropsQuery .= " GROUP BY ad.id ORDER BY ad.created_at DESC";
            
            $stmt = $db->prepare($dropsQuery);
            $params = [':admin_id' => $adminId];
            if ($search) {
                $params[':search'] = "%{$search}%";
                $params[':search2'] = "%{$search}%";
            }
            $stmt->execute($params);
            $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $items = array_merge($items, $drops);
        }

        // Obtener productos independientes si se solicita
        if ($type === 'independent' || $type === 'all') {
            $independentQuery = "SELECT p.*, c.name as category_name, 'independent' as item_type,
                                        1 as total_products,
                                        p.price as avg_price,
                                        p.price as min_price,
                                        p.price as max_price,
                                        p.stock as total_stock
                                 FROM products p
                                 LEFT JOIN categories c ON p.category_id = c.id
                                 WHERE p.admin_id = :admin_id 
                                 AND p.is_independent = 1 
                                 AND p.status = 'active'";
            
            if ($search) {
                $independentQuery .= " AND (p.name LIKE :search OR p.description LIKE :search2)";
            }
            
            $independentQuery .= " ORDER BY p.created_at DESC";
            
            $stmt = $db->prepare($independentQuery);
            $params = [':admin_id' => $adminId];
            if ($search) {
                $params[':search'] = "%{$search}%";
                $params[':search2'] = "%{$search}%";
            }
            $stmt->execute($params);
            $independent = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $items = array_merge($items, $independent);
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'items' => $items
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al cargar elementos: ' . $e->getMessage()
        ]);
    }
    exit;
}
/**
 * OPCIONAL: Método auxiliar para limpiar archivos antiguos
 * Puedes ejecutar esto una vez y luego eliminarlo
 */
public function cleanupOldAdminViews() {
    if (!$this->checkAdminAccess()) return;
    
    $oldFiles = [
        VIEWS_PATH . 'admin/register_admin.php',
        VIEWS_PATH . 'admin/edit_admin.php'
    ];
    
    $removed = 0;
    foreach ($oldFiles as $file) {
        if (file_exists($file)) {
            // Crear backup antes de eliminar
            $backupFile = $file . '.backup.' . date('Y-m-d');
            if (copy($file, $backupFile)) {
                unlink($file);
                $removed++;
            }
        }
    }
    
    setSuccessMessage("Limpieza completada. Se removieron {$removed} archivos obsoletos y se crearon backups.");
    redirect('index.php?controller=admin&action=manageAdmins');
}
    /**
     * Procesa las acciones de administradores
     */
    private function processAdminAction($db) {
         $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'delete':
            $this->deleteAdmin($db);
            break;
        case 'bulk_delete':
            $this->bulkDeleteAdmins($db);
            break;
        default:
            setWarningMessage('Acción no válida');
            break;
    }
    }

    /**
     * Procesa el registro de nuevo administrador
     */
    private function processRegisterAdmin() {
        // Validar datos
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $identification = sanitizeInput($_POST['identification'] ?? '');
        
        // Fecha de nacimiento
        $day = $_POST['day'] ?? '';
        $month = $_POST['month'] ?? '';
        $year = $_POST['year'] ?? '';
        $birthdate = '';
        
        if ($day && $month && $year) {
            $birthdate = sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        $paymentMethod = sanitizeInput($_POST['payment_method'] ?? '');

        // Validaciones
        if (empty($firstName) || empty($lastName) || empty($email) || empty($username) || empty($password)) {
            setWarningMessage('Por favor, complete todos los campos obligatorios');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setWarningMessage('Por favor, ingrese un email válido');
            return;
        }

        if (strlen($password) < 6) {
            setWarningMessage('La contraseña debe tener al menos 6 caracteres');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        // Verificar si el email o username ya existen
        $user = new User($db);
        if ($user->userExists('email', $email)) {
            setWarningMessage('Este email ya está registrado');
            return;
        }

        if ($user->userExists('username', $username)) {
            setWarningMessage('Este nombre de usuario ya está en uso');
            return;
        }

        // Calcular edad si se proporcionó fecha de nacimiento
        $age = null;
        if ($birthdate) {
            $birthdateObj = new DateTime($birthdate);
            $now = new DateTime();
            $age = $birthdateObj->diff($now)->y;
        }

        // Manejar subida de foto
        $photoPath = $this->handlePhotoUpload();

        // Crear el administrador
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        $query = "INSERT INTO users (
            email, username, password, first_name, last_name, phone, 
            identification, birthdate, age, photo, payment_method, role, status, created_at
        ) VALUES (
            :email, :username, :password, :first_name, :last_name, :phone,
            :identification, :birthdate, :age, :photo, :payment_method, 'admin', 'active', NOW()
        )";

        try {
            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                ':email' => $email,
                ':username' => $username,
                ':password' => $hashedPassword,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':phone' => $phone,
                ':identification' => $identification,
                ':birthdate' => $birthdate ?: null,
                ':age' => $age,
                ':photo' => $photoPath,
                ':payment_method' => $paymentMethod
            ]);

            if ($result) {
                setSuccessMessage('Administrador registrado exitosamente');
                logActivity('Registro de Administrador', "Nuevo administrador registrado: {$firstName} {$lastName}");
                redirect('index.php?controller=admin&action=manageAdmins');
            } else {
                setWarningMessage('Error al registrar el administrador');
            }
        } catch (Exception $e) {
            setWarningMessage('Error en la base de datos: ' . $e->getMessage());
        }
    }

    /**
     * Procesa la edición de administrador
     */
    private function processEditAdmin($db, $adminId) {
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $username = sanitizeInput($_POST['username'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $identification = sanitizeInput($_POST['identification'] ?? '');
        $paymentMethod = sanitizeInput($_POST['payment_method'] ?? '');
        $newPassword = $_POST['password'] ?? '';

        // Validaciones básicas
        if (empty($firstName) || empty($lastName) || empty($email) || empty($username)) {
            setWarningMessage('Por favor, complete todos los campos obligatorios');
            return;
        }

        // Validar formato de email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setWarningMessage('Por favor, ingrese un email válido');
            return;
        }

        // Fecha de nacimiento
        $day = $_POST['day'] ?? '';
        $month = $_POST['month'] ?? '';
        $year = $_POST['year'] ?? '';
        $birthdate = '';
        
        if ($day && $month && $year) {
            $birthdate = sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        // Calcular edad
        $age = null;
        if ($birthdate) {
            $birthdateObj = new DateTime($birthdate);
            $now = new DateTime();
            $age = $birthdateObj->diff($now)->y;
        }

        // Verificar si el email o username ya están en uso por otro usuario
        $checkQuery = "SELECT id FROM users WHERE (email = :email OR username = :username) AND id != :current_id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([
            ':email' => $email,
            ':username' => $username,
            ':current_id' => $adminId
        ]);
        
        if ($checkStmt->fetch()) {
            setWarningMessage('El email o nombre de usuario ya están en uso por otro administrador');
            return;
        }

        // Manejar foto si se subió una nueva
        $photoPath = $this->handlePhotoUpload();

        // Construir query de actualización
        $updateFields = [
            'first_name = :first_name',
            'last_name = :last_name',
            'email = :email',
            'username = :username',
            'phone = :phone',
            'identification = :identification',
            'payment_method = :payment_method',
            'updated_at = NOW()'
        ];

        $params = [
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':username' => $username,
            ':phone' => $phone,
            ':identification' => $identification,
            ':payment_method' => $paymentMethod,
            ':id' => $adminId
        ];

        // Añadir fecha de nacimiento y edad si se proporcionaron
        if ($birthdate) {
            $updateFields[] = 'birthdate = :birthdate';
            $updateFields[] = 'age = :age';
            $params[':birthdate'] = $birthdate;
            $params[':age'] = $age;
        }

        // Añadir foto si se subió una nueva
        if ($photoPath) {
            $updateFields[] = 'photo = :photo';
            $params[':photo'] = $photoPath;
        }

        // Añadir contraseña si se proporcionó una nueva
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                setWarningMessage('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }
            $updateFields[] = 'password = :password';
            $params[':password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        $query = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id AND role = 'admin'";

        try {
            $stmt = $db->prepare($query);
            $result = $stmt->execute($params);

            if ($result) {
                // Actualizar sesión si el usuario está editando su propio perfil
                if ($adminId == $_SESSION['user_id']) {
                    $_SESSION['username'] = $username;
                }

                setSuccessMessage('Administrador actualizado exitosamente');
                logActivity('Edición de Administrador', "Administrador editado: {$firstName} {$lastName} (ID: {$adminId})");
                redirect('index.php?controller=admin&action=viewAdmin&id=' . $adminId);
            } else {
                setWarningMessage('Error al actualizar el administrador');
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Violación de integridad (duplicado)
                setWarningMessage('El email o nombre de usuario ya están registrados');
            } else {
                setWarningMessage('Error en la base de datos: ' . $e->getMessage());
            }
        } catch (Exception $e) {
            setWarningMessage('Error inesperado: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene estadísticas para el dashboard
     */
    private function getDashboardStats($db) {
        $stats = [
            'total_users' => 0,
            'total_employees' => 0,
            'total_products' => 0,
            'monthly_sales' => 0
        ];

        try {
            // Total usuarios
            $query = "SELECT COUNT(*) as count FROM users WHERE status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Total empleados
            $query = "SELECT COUNT(*) as count FROM users WHERE role = 'employee' AND status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $stats['total_employees'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Total productos (si existe la tabla)
            if ($this->tableExists($db, 'products')) {
                $query = "SELECT COUNT(*) as count FROM products WHERE status = 'active'";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            }

            // Ventas del mes (si existe la tabla)
            if ($this->tableExists($db, 'sales')) {
                $query = "SELECT COUNT(*) as count FROM sales 
                          WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                          AND YEAR(created_at) = YEAR(CURRENT_DATE())";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $stats['monthly_sales'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            }

        } catch (Exception $e) {
            error_log("Error obteniendo estadísticas del dashboard: " . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Fuerza el cierre de sesión de un usuario específico
     */
    private function forceLogoutUser($userId) {
        // Si es el usuario actual (aunque no debería llegar aquí), no hacer nada
        if ($userId == $_SESSION['user_id']) {
            return;
        }

        // En un sistema más avanzado, aquí invalidarías tokens de sesión
        // Por ahora, solo registramos la acción
        try {
            logActivity('Cierre de Sesión Forzado', "Sesión forzada a cerrar para usuario ID: {$userId}");
        } catch (Exception $e) {
            error_log("Error registrando cierre de sesión forzado: " . $e->getMessage());
        }
    }

    /**
     * Verifica si una tabla existe en la base de datos
     */
    private function tableExists($db, $tableName) {
        try {
            $query = "SHOW TABLES LIKE :table_name";
            $stmt = $db->prepare($query);
            $stmt->execute([':table_name' => $tableName]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Perfil del administrador
     */
    public function profile() {
        if (!$this->checkAdminAccess()) return;

        $database = new Database();
        $db = $database->getConnection();

        // Si se envió el formulario de actualización
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processProfileUpdate($db);
        }

        // Obtener datos del usuario actual
        $userData = $this->getAdminById($db, $_SESSION['user_id']);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/profile.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Procesa la actualización del perfil
     */
    private function processProfileUpdate($db) {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validaciones básicas
        if (empty($username) || empty($email)) {
            setWarningMessage('Por favor, complete todos los campos obligatorios');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setWarningMessage('Por favor, ingrese un email válido');
            return;
        }

        // Validar cambio de contraseña si se proporcionó
        if (!empty($newPassword) || !empty($currentPassword)) {
            if (empty($currentPassword)) {
                setWarningMessage('Debe ingresar su contraseña actual para cambiarla');
                return;
            }

            if ($newPassword !== $confirmPassword) {
                setWarningMessage('Las nuevas contraseñas no coinciden');
                return;
            }

            if (strlen($newPassword) < 6) {
                setWarningMessage('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }

            // Verificar contraseña actual
            $query = "SELECT password FROM users WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$userData || !password_verify($currentPassword, $userData['password'])) {
                setWarningMessage('La contraseña actual es incorrecta');
                return;
            }
        }

        // Verificar si el email o username ya están en uso por otro usuario
        $checkQuery = "SELECT id FROM users WHERE (email = :email OR username = :username) AND id != :current_id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([
            ':email' => $email,
            ':username' => $username,
            ':current_id' => $_SESSION['user_id']
        ]);
        
        if ($checkStmt->fetch()) {
            setWarningMessage('El email o nombre de usuario ya están en uso');
            return;
        }

        // Construir query de actualización
        $updateFields = [
            'username = :username',
            'email = :email',
            'updated_at = NOW()'
        ];

        $params = [
            ':username' => $username,
            ':email' => $email,
            ':id' => $_SESSION['user_id']
        ];

        // Añadir contraseña si se cambió
        if (!empty($newPassword)) {
            $updateFields[] = 'password = :password';
            $params[':password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        $query = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id";

        try {
            $stmt = $db->prepare($query);
            $result = $stmt->execute($params);

            if ($result) {
                // Actualizar sesión
                $_SESSION['username'] = $username;
                
                setSuccessMessage('Perfil actualizado exitosamente');
                logActivity('Actualización de Perfil', "Perfil actualizado");
            } else {
                setWarningMessage('Error al actualizar el perfil');
            }
        } catch (Exception $e) {
            setWarningMessage('Error en la base de datos: ' . $e->getMessage());
        }
    }

    /**
     * Reactiva un administrador (convierte cliente de vuelta a admin)
     */
    public function reactivateAdmin() {
        if (!$this->checkAdminAccess()) return;

        $userId = $_POST['user_id'] ?? 0;
        if (!$userId) {
            setWarningMessage('ID de usuario no válido');
            redirect('index.php?controller=admin&action=manageAdmins');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Verificar que el usuario existe y es cliente inactivo
            $query = "SELECT first_name, last_name, username, email FROM users 
                      WHERE id = :user_id AND role = 'client' AND status = 'inactive' 
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$userData) {
                setWarningMessage('Usuario no encontrado o no es elegible para reactivación');
                redirect('index.php?controller=admin&action=manageAdmins');
                return;
            }

            // Reactivar como administrador
            $query = "UPDATE users 
                      SET role = 'admin', status = 'active', updated_at = NOW() 
                      WHERE id = :user_id";
            
            $stmt = $db->prepare($query);
            $result = $stmt->execute([':user_id' => $userId]);

            if ($result) {
                $fullName = $userData['first_name'] . ' ' . $userData['last_name'];
                setSuccessMessage("Usuario '{$fullName}' reactivado como administrador exitosamente");
                
                logActivity('Reactivación de Administrador', 
                    "Usuario reactivado como admin: {$fullName} (ID: {$userId}, Usuario: {$userData['username']})"
                );
            } else {
                setWarningMessage('Error al reactivar el usuario');
            }

        } catch (Exception $e) {
            setWarningMessage('Error en la base de datos: ' . $e->getMessage());
            error_log("Error reactivando usuario ID {$userId}: " . $e->getMessage());
        }

        redirect('index.php?controller=admin&action=manageAdmins');
    }

/**
 * Descargar reporte de drop en PDF
 */
public function downloadDropReport() {
    if (!$this->checkAdminAccess()) return;

    $dropId = $_GET['id'] ?? 0;
    if (!$dropId) {
        setWarningMessage('ID de drop no válido');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información completa del drop
        $dropQuery = "SELECT ad.*, c.name as category_name, u.first_name, u.last_name, u.username,
                             COUNT(p.id) as total_products,
                             COALESCE(AVG(p.price), 0) as avg_price,
                             COALESCE(MIN(p.price), 0) as min_price,
                             COALESCE(MAX(p.price), 0) as max_price,
                             COALESCE(SUM(p.stock), 0) as total_stock,
                             COALESCE(SUM(CASE WHEN p.stock > 0 THEN 1 ELSE 0 END), 0) as products_in_stock
                      FROM admin_drops ad
                      LEFT JOIN categories c ON ad.category_id = c.id
                      LEFT JOIN users u ON ad.admin_id = u.id
                      LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
                      WHERE ad.id = :drop_id AND ad.status = 'active'
                      GROUP BY ad.id";
        
        $stmt = $db->prepare($dropQuery);
        $stmt->execute([':drop_id' => $dropId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Drop no encontrado');
        }
        
        $dropData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Obtener productos del drop
        $productsQuery = "SELECT p.*, 
                                 (SELECT pi.image_path FROM product_images pi 
                                  WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                                 CASE 
                                     WHEN po.id IS NOT NULL AND po.is_active = 1 
                                          AND NOW() BETWEEN po.start_date AND po.end_date 
                                     THEN po.discounted_price 
                                     ELSE p.price 
                                 END as current_price,
                                 CASE 
                                     WHEN po.id IS NOT NULL AND po.is_active = 1 
                                          AND NOW() BETWEEN po.start_date AND po.end_date 
                                     THEN po.discount_percentage 
                                     ELSE 0 
                                 END as current_discount
                          FROM products p
                          LEFT JOIN product_offers po ON p.id = po.product_id 
                                                       AND po.is_active = 1 
                                                       AND NOW() BETWEEN po.start_date AND po.end_date
                          WHERE p.drop_id = :drop_id AND p.status = 'active'
                          ORDER BY p.created_at DESC";
        
        $stmt = $db->prepare($productsQuery);
        $stmt->execute([':drop_id' => $dropId]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generar CSV en lugar de PDF para simplicidad
        $filename = "reporte_drop_" . $dropData['drop_code'] . "_" . date('Y-m-d') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");

        // Información del drop
        fputcsv($output, ['REPORTE DE DROP - ' . $dropData['drop_name']]);
        fputcsv($output, []);
        fputcsv($output, ['Información General']);
        fputcsv($output, ['Código del Drop', $dropData['drop_code']]);
        fputcsv($output, ['Nombre', $dropData['drop_name']]);
        fputcsv($output, ['Categoría', $dropData['category_name']]);
        fputcsv($output, ['Administrador', $dropData['first_name'] . ' ' . $dropData['last_name'] . ' (@' . $dropData['username'] . ')']);
        fputcsv($output, ['Fecha de Creación', date('d/m/Y H:i', strtotime($dropData['created_at']))]);
        fputcsv($output, []);
        
        // Estadísticas
        fputcsv($output, ['Estadísticas']);
        fputcsv($output, ['Total de Productos', $dropData['total_products']]);
        fputcsv($output, ['Productos en Stock', $dropData['products_in_stock']]);
        fputcsv($output, ['Precio Promedio', '$' . number_format($dropData['avg_price'], 0)]);
        fputcsv($output, ['Rango de Precios', '$' . number_format($dropData['min_price'], 0) . ' - $' . number_format($dropData['max_price'], 0)]);
        fputcsv($output, ['Stock Total', $dropData['total_stock'] . ' unidades']);
        fputcsv($output, []);

        // Headers de productos
        fputcsv($output, ['PRODUCTOS DEL DROP']);
        fputcsv($output, [
            'ID', 'Nombre', 'Descripción', 'Precio Original', 'Precio Actual', 
            'Descuento %', 'Tipo', 'Stock', 'Stock Mínimo', 'Estado Stock',
            'Destacado', 'Restricción Edad', 'Tamaño', 'Material', 
            'Fecha Creación', 'Última Actualización'
        ]);

        // Datos de productos
        foreach ($products as $product) {
            $stockStatus = '';
            if ($product['type'] === 'stock') {
                if ($product['stock'] <= 0) {
                    $stockStatus = 'Agotado';
                } elseif ($product['stock'] <= $product['min_stock']) {
                    $stockStatus = 'Stock Bajo';
                } else {
                    $stockStatus = 'Disponible';
                }
            } else {
                $stockStatus = 'Bajo Pedido';
            }

            fputcsv($output, [
                $product['id'],
                $product['name'],
                substr($product['description'], 0, 100) . '...',
                '$' . number_format($product['price'], 0),
                '$' . number_format($product['current_price'], 0),
                $product['current_discount'] . '%',
                ucfirst($product['type']),
                $product['stock'],
                $product['min_stock'],
                $stockStatus,
                $product['featured'] ? 'Sí' : 'No',
                $product['age_restricted'] ? 'Sí (+18)' : 'No',
                $product['size'] ?? '',
                $product['material'] ?? '',
                date('d/m/Y H:i', strtotime($product['created_at'])),
                $product['updated_at'] ? date('d/m/Y H:i', strtotime($product['updated_at'])) : 'Nunca'
            ]);
        }

        fclose($output);
        
        // Log de actividad
        logActivity('Descarga Reporte Drop', "Reporte generado para drop: {$dropData['drop_name']} ({$dropData['drop_code']})");

    } catch (Exception $e) {
        setWarningMessage('Error al generar reporte: ' . $e->getMessage());
        redirect('index.php?controller=admin&action=adminDrops&id=' . ($_GET['admin_id'] ?? $_SESSION['user_id']));
    }
    exit;
}

/**
 * Descargar reporte de producto independiente
 */
public function downloadProductReport() {
    if (!$this->checkAdminAccess()) return;

    $productId = $_GET['id'] ?? 0;
    if (!$productId) {
        setWarningMessage('ID de producto no válido');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información completa del producto
        $productQuery = "SELECT p.*, c.name as category_name, u.first_name, u.last_name, u.username,
                                CASE 
                                    WHEN po.id IS NOT NULL AND po.is_active = 1 
                                         AND NOW() BETWEEN po.start_date AND po.end_date 
                                    THEN po.discounted_price 
                                    ELSE p.price 
                                END as current_price,
                                CASE 
                                    WHEN po.id IS NOT NULL AND po.is_active = 1 
                                         AND NOW() BETWEEN po.start_date AND po.end_date 
                                    THEN po.discount_percentage 
                                    ELSE 0 
                                END as current_discount,
                                po.title as offer_title,
                                po.end_date as offer_end_date
                         FROM products p
                         LEFT JOIN categories c ON p.category_id = c.id
                         LEFT JOIN users u ON p.admin_id = u.id
                         LEFT JOIN product_offers po ON p.id = po.product_id 
                                                      AND po.is_active = 1 
                                                      AND NOW() BETWEEN po.start_date AND po.end_date
                         WHERE p.id = :product_id AND p.status = 'active' AND p.is_independent = 1";
        
        $stmt = $db->prepare($productQuery);
        $stmt->execute([':product_id' => $productId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Producto independiente no encontrado');
        }
        
        $productData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Obtener imágenes del producto
        $imagesQuery = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order";
        $stmt = $db->prepare($imagesQuery);
        $stmt->execute([':product_id' => $productId]);
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generar reporte CSV
        $filename = "reporte_producto_" . $productId . "_" . date('Y-m-d') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");

        // Información del producto
        fputcsv($output, ['REPORTE DE PRODUCTO INDEPENDIENTE - ' . $productData['name']]);
        fputcsv($output, []);
        fputcsv($output, ['Información General']);
        fputcsv($output, ['ID del Producto', $productData['id']]);
        fputcsv($output, ['Nombre', $productData['name']]);
        fputcsv($output, ['Categoría', $productData['category_name']]);
        fputcsv($output, ['Tipo', ucfirst($productData['type'])]);
        fputcsv($output, ['Administrador', $productData['first_name'] . ' ' . $productData['last_name'] . ' (@' . $productData['username'] . ')']);
        fputcsv($output, ['Fecha de Creación', date('d/m/Y H:i', strtotime($productData['created_at']))]);
        fputcsv($output, ['Última Actualización', $productData['updated_at'] ? date('d/m/Y H:i', strtotime($productData['updated_at'])) : 'Nunca']);
        fputcsv($output, []);
        
        // Descripción
        fputcsv($output, ['Descripción']);
        fputcsv($output, [$productData['description']]);
        fputcsv($output, []);
        
        // Precios y ofertas
        fputcsv($output, ['Precios y Ofertas']);
        fputcsv($output, ['Precio Original', '$' . number_format($productData['price'], 0)]);
        fputcsv($output, ['Precio Actual', '$' . number_format($productData['current_price'], 0)]);
        
        if ($productData['current_discount'] > 0) {
            fputcsv($output, ['Descuento Activo', $productData['current_discount'] . '%']);
            fputcsv($output, ['Título de Oferta', $productData['offer_title']]);
            fputcsv($output, ['Fin de Oferta', date('d/m/Y H:i', strtotime($productData['offer_end_date']))]);
        } else {
            fputcsv($output, ['Descuento Activo', 'No']);
        }
        fputcsv($output, []);
        
        // Stock y disponibilidad
        fputcsv($output, ['Stock y Disponibilidad']);
        if ($productData['type'] === 'stock') {
            fputcsv($output, ['Stock Actual', $productData['stock'] . ' unidades']);
            fputcsv($output, ['Stock Mínimo', $productData['min_stock'] . ' unidades']);
            $stockStatus = '';
            if ($productData['stock'] <= 0) {
                $stockStatus = 'Agotado';
            } elseif ($productData['stock'] <= $productData['min_stock']) {
                $stockStatus = 'Stock Bajo';
            } else {
                $stockStatus = 'Disponible';
            }
            fputcsv($output, ['Estado de Stock', $stockStatus]);
        } else {
            fputcsv($output, ['Tipo de Producto', 'Bajo Pedido']);
            fputcsv($output, ['Días Estimados de Entrega', $productData['estimated_delivery_days'] . ' días']);
        }
        fputcsv($output, []);
        
        // Características adicionales
        fputcsv($output, ['Características Adicionales']);
        fputcsv($output, ['Producto Destacado', $productData['featured'] ? 'Sí' : 'No']);
        fputcsv($output, ['Restricción de Edad', $productData['age_restricted'] ? 'Sí (+18)' : 'No']);
        fputcsv($output, ['Tamaño', $productData['size'] ?? 'No especificado']);
        fputcsv($output, ['Material', $productData['material'] ?? 'No especificado']);
        fputcsv($output, ['Peso', $productData['weight'] ? $productData['weight'] . ' kg' : 'No especificado']);
        fputcsv($output, ['Dimensiones', $productData['dimensions'] ?? 'No especificado']);
        fputcsv($output, []);
        
        // SEO
        fputcsv($output, ['SEO']);
        fputcsv($output, ['Meta Título', $productData['meta_title'] ?? 'No especificado']);
        fputcsv($output, ['Meta Descripción', $productData['meta_description'] ?? 'No especificado']);
        fputcsv($output, []);
        
        // Imágenes
        fputcsv($output, ['Imágenes del Producto']);
        fputcsv($output, ['Total de Imágenes', count($images)]);
        if (!empty($images)) {
            fputcsv($output, ['Ruta de Imagen', 'Es Principal', 'Orden']);
            foreach ($images as $image) {
                fputcsv($output, [
                    $image['image_path'],
                    $image['is_primary'] ? 'Sí' : 'No',
                    $image['sort_order']
                ]);
            }
        }

        fclose($output);
        
        // Log de actividad
        logActivity('Descarga Reporte Producto', "Reporte generado para producto: {$productData['name']} (ID: {$productId})");

    } catch (Exception $e) {
        setWarningMessage('Error al generar reporte: ' . $e->getMessage());
        redirect('index.php?controller=product&action=viewProduct&id=' . $productId);
    }
    exit;
}

/**
 * Obtener estadísticas avanzadas del administrador
 */
public function getAdminAdvancedStats() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $adminId = $_GET['id'] ?? 0;
    if (!$adminId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de administrador no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $stats = [];

        // Estadísticas por categoría
        $categoryStatsQuery = "SELECT c.name as category_name,
                                      COUNT(DISTINCT ad.id) as drops_count,
                                      COUNT(DISTINCT CASE WHEN p.is_independent = 1 THEN p.id END) as independent_count,
                                      COUNT(DISTINCT p.id) as total_products,
                                      COALESCE(AVG(p.price), 0) as avg_price,
                                      COALESCE(SUM(p.stock), 0) as total_stock
                               FROM categories c
                               LEFT JOIN admin_drops ad ON c.id = ad.category_id AND ad.admin_id = :admin_id AND ad.status = 'active'
                               LEFT JOIN products p ON (c.id = p.category_id AND p.admin_id = :admin_id2 AND p.status = 'active')
                               GROUP BY c.id, c.name
                               HAVING (drops_count > 0 OR independent_count > 0)
                               ORDER BY total_products DESC";
        
        $stmt = $db->prepare($categoryStatsQuery);
        $stmt->execute([':admin_id' => $adminId, ':admin_id2' => $adminId]);
        $stats['by_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Evolución temporal (últimos 6 meses)
        $timelineQuery = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                                 COUNT(CASE WHEN is_independent = 1 THEN 1 END) as independent_products,
                                 COUNT(CASE WHEN is_independent = 0 THEN 1 END) as drop_products
                          FROM products 
                          WHERE admin_id = :admin_id 
                          AND status = 'active' 
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                          GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                          ORDER BY month";
        
        $stmt = $db->prepare($timelineQuery);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['timeline'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Productos más y menos caros
        $priceExtremes = "SELECT 
                            (SELECT CONCAT(name, ' - $', FORMAT(price, 0)) FROM products 
                             WHERE admin_id = :admin_id AND status = 'active' 
                             ORDER BY price DESC LIMIT 1) as most_expensive,
                            (SELECT CONCAT(name, ' - $', FORMAT(price, 0)) FROM products 
                             WHERE admin_id = :admin_id AND status = 'active' 
                             ORDER BY price ASC LIMIT 1) as least_expensive";
        
        $stmt = $db->prepare($priceExtremes);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['price_extremes'] = $stmt->fetch(PDO::FETCH_ASSOC);

        // Estado de stock
        $stockStats = "SELECT 
                         COUNT(CASE WHEN type = 'stock' AND stock > min_stock THEN 1 END) as good_stock,
                         COUNT(CASE WHEN type = 'stock' AND stock <= min_stock AND stock > 0 THEN 1 END) as low_stock,
                         COUNT(CASE WHEN type = 'stock' AND stock = 0 THEN 1 END) as out_of_stock,
                         COUNT(CASE WHEN type = 'custom_order' THEN 1 END) as custom_order
                       FROM products 
                       WHERE admin_id = :admin_id AND status = 'active'";
        
        $stmt = $db->prepare($stockStats);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['stock_distribution'] = $stmt->fetch(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al cargar estadísticas: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Exportar catálogo completo del administrador
 */
public function exportAdminCatalog() {
    if (!$this->checkAdminAccess()) return;

    $adminId = $_GET['id'] ?? 0;
    if (!$adminId) {
        setWarningMessage('ID de administrador no válido');
        redirect('index.php?controller=admin&action=manageAdmins');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información del administrador
        $adminData = $this->getAdminById($db, $adminId);
        if (!$adminData) {
            throw new Exception('Administrador no encontrado');
        }

        // Obtener todos los drops y productos
        $catalogQuery = "SELECT 
                            'drop' as item_type,
                            ad.id,
                            ad.drop_name as name,
                            ad.drop_code as code,
                            ad.description,
                            c.name as category_name,
                            NULL as price,
                            NULL as stock,
                            ad.created_at,
                            ad.updated_at,
                            COUNT(p.id) as related_products
                         FROM admin_drops ad
                         LEFT JOIN categories c ON ad.category_id = c.id
                         LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
                         WHERE ad.admin_id = :admin_id AND ad.status = 'active'
                         GROUP BY ad.id
                         
                         UNION ALL
                         
                         SELECT 
                            'product' as item_type,
                            p.id,
                            p.name,
                            CAST(p.id AS CHAR) as code,
                            p.description,
                            c.name as category_name,
                            p.price,
                            p.stock,
                            p.created_at,
                            p.updated_at,
                            1 as related_products
                         FROM products p
                         LEFT JOIN categories c ON p.category_id = c.id
                         WHERE p.admin_id = :admin_id2 AND p.is_independent = 1 AND p.status = 'active'
                         
                         ORDER BY item_type, created_at DESC";
        
        $stmt = $db->prepare($catalogQuery);
        $stmt->execute([':admin_id' => $adminId, ':admin_id2' => $adminId]);
        $catalogItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generar archivo CSV
        $filename = "catalogo_completo_" . $adminData['username'] . "_" . date('Y-m-d') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");

        // Encabezado del reporte
        fputcsv($output, ['CATÁLOGO COMPLETO - ' . $adminData['first_name'] . ' ' . $adminData['last_name']]);
        fputcsv($output, ['Usuario: @' . $adminData['username']]);
        fputcsv($output, ['Generado el: ' . date('d/m/Y H:i:s')]);
        fputcsv($output, []);

        // Headers de la tabla
        fputcsv($output, [
            'Tipo', 'ID', 'Nombre', 'Código', 'Categoría', 'Precio', 'Stock', 
            'Productos Relacionados', 'Fecha Creación', 'Última Actualización'
        ]);

        // Datos del catálogo
        foreach ($catalogItems as $item) {
            fputcsv($output, [
                strtoupper($item['item_type']),
                $item['id'],
                $item['name'],
                $item['code'],
                $item['category_name'],
                $item['price'] ? '$' . number_format($item['price'], 0) : 'N/A',
                $item['stock'] ?? 'N/A',
                $item['related_products'],
                date('d/m/Y H:i', strtotime($item['created_at'])),
                $item['updated_at'] ? date('d/m/Y H:i', strtotime($item['updated_at'])) : 'Nunca'
            ]);
        }

        fclose($output);
        
        // Log de actividad
        logActivity('Exportación Catálogo Completo', "Catálogo exportado para admin: {$adminData['username']} - " . count($catalogItems) . " elementos");

    } catch (Exception $e) {
        setWarningMessage('Error al exportar catálogo: ' . $e->getMessage());
        redirect('index.php?controller=admin&action=adminDrops&id=' . $adminId);
    }
    exit;
}
    /**
     * Método para gestión de empleados (placeholder)
     */
    public function manageEmployees() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // Procesar acciones si se envió formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processEmployeeAction($db);
    }

    // Obtener lista de empleados con estadísticas de ventas
    $employees = $this->getEmployeesList($db);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/manage_employees.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Página de gestión de pagos pendientes (NUEVA)
 * URL: index.php?controller=admin&action=salesReport&filter=pending_payments
 */
public function salesReport() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // Filtro especial para pagos pendientes
    $filter = $_GET['filter'] ?? 'all';

    $orders = [];
    $stats = [];

    if ($filter === 'pending_payments') {
        // Solo pagos pendientes
        $query = "SELECT o.*, u.username, u.email, 
                         pc.payment_image, pc.uploaded_at, pc.status as payment_status
                  FROM orders o
                  INNER JOIN payment_confirmations pc ON o.id = pc.order_id
                  LEFT JOIN users u ON o.user_id = u.id
                  WHERE pc.status = 'pending'
                  ORDER BY pc.uploaded_at ASC, o.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Estadística de pagos pendientes
        $pendingQuery = "SELECT COUNT(*) as count FROM payment_confirmations WHERE status = 'pending'";
        $stmt = $db->prepare($pendingQuery);
        $stmt->execute();
        $stats['pending_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } else {
        // Vista normal: todas las ventas del período
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        $orders = $this->getSalesForReport($db, $startDate, $endDate);
        $stats = $this->getSalesStatistics($db, $startDate, $endDate);
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/sales_report.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Página de gestión de catálogo y stock bajo (adaptada)
 * URL: index.php?controller=admin&action=manageCatalog&filter=low_stock
 */
public function manageCatalog() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // Filtro especial para stock bajo
    $filter = $_GET['filter'] ?? 'all';

    // Si el filtro es low_stock, mostrar solo productos con stock bajo
    if ($filter === 'low_stock') {
        $query = "SELECT p.*, c.name as category_name
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.admin_id = :admin_id
                    AND p.status = 'active'
                    AND p.type = 'stock'
                    AND p.stock <= p.min_stock
                  ORDER BY
                    CASE WHEN p.stock = 0 THEN 0 ELSE 1 END,
                    p.stock ASC,
                    p.name";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Estadísticas rápidas
        $stats = [];
        $lowStockQuery = "SELECT COUNT(*) as count FROM products WHERE admin_id = :admin_id AND status = 'active' AND type = 'stock' AND stock <= min_stock AND stock > 0";
        $stmt = $db->prepare($lowStockQuery);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $stats['low_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        $outOfStockQuery = "SELECT COUNT(*) as count FROM products WHERE admin_id = :admin_id AND status = 'active' AND type = 'stock' AND stock = 0";
        $stmt = $db->prepare($outOfStockQuery);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $stats['out_of_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/manage_catalog.php';
        include_once VIEWS_PATH . 'templates/footer.php';
        return;
    }

    // Vista normal: mostrar drops y estadísticas generales
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   WHERE ad.admin_id = :admin_id AND ad.status = 'active'
                   ORDER BY ad.created_at DESC";
    $stmt = $db->prepare($dropsQuery);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas básicas
    $stats = [];
    $query = "SELECT COUNT(*) as total FROM products WHERE admin_id = :admin_id AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $query = "SELECT COUNT(*) as count FROM products 
              WHERE admin_id = :admin_id AND status = 'active' AND type = 'stock' AND stock <= min_stock";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['low_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $query = "SELECT COUNT(*) as count FROM products 
              WHERE admin_id = :admin_id AND status = 'active' AND featured = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['featured'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $query = "SELECT COUNT(*) as count FROM product_offers 
              WHERE admin_id = :admin_id AND is_active = 1 AND NOW() BETWEEN start_date AND end_date";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['active_offers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/manage_catalog.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

    public function downloadCSVTemplate() {
    if (!$this->checkAdminAccess()) return;

    try {
        // Usar la configuración CSV para generar la plantilla
        $template = CSVConfig::generateAdminTemplate();
        $filename = "plantilla_administradores.csv";
        
        // Configurar headers para descarga
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Abrir output stream
        $output = fopen('php://output', 'w');
        
        // Agregar BOM para UTF-8 (compatibilidad con Excel)
        fputs($output, "\xEF\xBB\xBF");

        // Escribir datos de la plantilla
        foreach ($template as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        
        // Registrar actividad
        logActivity('Descarga Plantilla CSV', "Plantilla CSV descargada para importación de administradores");
        
        exit; // Importante: salir para no agregar contenido adicional

    } catch (Exception $e) {
        error_log("Error generando plantilla CSV: " . $e->getMessage());
        setWarningMessage('Error al generar la plantilla CSV: ' . $e->getMessage());
        redirect('index.php?controller=admin&action=manageAdmins');
    }

    
}

    public function exportAdminsCSV() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener lista completa de administradores con estadísticas
        $query = "SELECT u.id, u.first_name, u.last_name, u.username, u.email, 
                         u.phone, u.identification, u.birthdate, u.age, 
                         u.payment_method, u.status, u.created_at, u.updated_at,
                         COALESCE(ast.total_sales, 0) as total_sales,
                         COALESCE(ast.successful_sales, 0) as successful_sales,
                         COALESCE(ast.drops_created, 0) as drops_created
                  FROM users u
                  LEFT JOIN admin_sales_tracking ast ON u.id = ast.admin_id
                  WHERE u.role = 'admin' AND u.status = 'active'
                  ORDER BY u.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Configurar headers para descarga CSV
        $filename = "administradores_" . date('Y-m-d_H-i-s') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Abrir output stream
        $output = fopen('php://output', 'w');

        // Agregar BOM para UTF-8 (compatibilidad con Excel)
        fputs($output, "\xEF\xBB\xBF");

        // Headers del CSV usando configuración
        fputcsv($output, CSVConfig::ADMIN_CSV_HEADERS);

        // Datos de administradores
        foreach ($admins as $admin) {
            $row = [
                $admin['id'],
                $admin['first_name'] ?? '',
                $admin['last_name'] ?? '',
                $admin['username'],
                $admin['email'],
                $admin['phone'] ?? '',
                $admin['identification'] ?? '',
                $admin['birthdate'] ? date('d/m/Y', strtotime($admin['birthdate'])) : '',
                $admin['age'] ?? '',
                $admin['payment_method'] ?? '',
                ucfirst($admin['status']),
                date('d/m/Y H:i', strtotime($admin['created_at'])),
                $admin['updated_at'] ? date('d/m/Y H:i', strtotime($admin['updated_at'])) : 'Nunca',
                $admin['total_sales'],
                $admin['successful_sales'], 
                $admin['drops_created']
            ];
            
            fputcsv($output, $row);
        }

        fclose($output);
        
        // Registrar actividad
        logActivity('Exportación CSV', "Exportados " . count($admins) . " administradores a CSV");
        
        exit; // Importante: salir para no agregar contenido adicional

    } catch (Exception $e) {
        error_log("Error exportando CSV: " . $e->getMessage());
        header('HTTP/1.1 500 Internal Server Error');
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Error al generar el archivo CSV']);
        exit;
    }
}

/**
 * Importa administradores desde archivo CSV con validaciones mejoradas
 */
public function importAdminsCSV() {
    if (!$this->checkAdminAccess()) return;

    // Solo procesar si es POST con archivo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file'])) {
        $this->returnJsonResponse(['success' => false, 'message' => 'No se recibió archivo CSV']);
        return;
    }

    $file = $_FILES['csv_file'];

    // Validar archivo usando configuración
    $validation = $this->validateCSVFileAdvanced($file);
    if (!$validation['valid']) {
        $this->returnJsonResponse(['success' => false, 'message' => $validation['error']]);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $results = $this->processCSVImportAdvanced($file['tmp_name'], $db);
        
        // Registrar actividad detallada
        $logMessage = sprintf(
            "CSV procesado - Importados: %d, Omitidos: %d, Errores: %d",
            $results['imported'],
            $results['skipped'], 
            $results['errors']
        );
        
        if (!empty($results['temp_passwords'])) {
            $logMessage .= " | Contraseñas temporales generadas: " . count($results['temp_passwords']);
        }
        
        logActivity('Importación CSV', $logMessage);

        // Preparar respuesta detallada
        $response = [
            'success' => true,
            'message' => sprintf(
                "Proceso completado: %d administradores importados, %d omitidos",
                $results['imported'],
                $results['skipped']
            ),
            'details' => [
                'imported' => $results['imported'],
                'skipped' => $results['skipped'],
                'errors' => $results['errors']
            ]
        ];

        // Incluir errores si los hay (pero no detener el proceso)
        if (!empty($results['error_details'])) {
            $response['warnings'] = array_slice($results['error_details'], 0, 5); // Máximo 5 errores
        }

        // Incluir información de contraseñas temporales
        if (!empty($results['temp_passwords'])) {
            $response['temp_passwords_info'] = count($results['temp_passwords']) . " contraseñas temporales generadas";
        }

        $this->returnJsonResponse($response);

    } catch (Exception $e) {
        error_log("Error importando CSV: " . $e->getMessage());
        $this->returnJsonResponse([
            'success' => false, 
            'message' => 'Error al procesar el archivo: ' . $e->getMessage()
        ]);
    }
}

/**
 * Validación avanzada del archivo CSV
 */
private function validateCSVFileAdvanced($file) {
    // Validaciones básicas
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'Error al subir el archivo'];
    }

    if ($file['size'] > CSVConfig::MAX_FILE_SIZE) {
        $maxMB = CSVConfig::MAX_FILE_SIZE / (1024 * 1024);
        return ['valid' => false, 'error' => "El archivo es demasiado grande (máximo {$maxMB}MB)"];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, CSVConfig::ALLOWED_EXTENSIONS)) {
        return ['valid' => false, 'error' => 'Solo se permiten archivos CSV'];
    }

    if (!in_array($file['type'], CSVConfig::ALLOWED_MIME_TYPES)) {
        return ['valid' => false, 'error' => 'Tipo de archivo no válido'];
    }

    // Validar contenido del CSV
    try {
        $csvInfo = CSVConfig::getCSVInfo($file['tmp_name']);
        
        if (empty($csvInfo['headers'])) {
            return ['valid' => false, 'error' => 'El archivo CSV está vacío o no tiene encabezados'];
        }

        // Verificar que tenga las columnas requeridas
        $missingRequired = [];
        foreach (CSVConfig::REQUIRED_FIELDS as $required) {
            if (!in_array($required, $csvInfo['headers'])) {
                $missingRequired[] = $required;
            }
        }

        if (!empty($missingRequired)) {
            return [
                'valid' => false, 
                'error' => 'Faltan columnas requeridas: ' . implode(', ', $missingRequired)
            ];
        }

        if ($csvInfo['total_rows'] == 0) {
            return ['valid' => false, 'error' => 'El archivo CSV no contiene datos'];
        }

        if ($csvInfo['total_rows'] > 1000) {
            return ['valid' => false, 'error' => 'El archivo tiene demasiadas filas (máximo 1000)'];
        }

    } catch (Exception $e) {
        return ['valid' => false, 'error' => 'Error leyendo el archivo CSV: ' . $e->getMessage()];
    }

    return ['valid' => true, 'error' => null];
}

/**
 * Procesamiento avanzado de importación CSV
 */
private function processCSVImportAdvanced($filePath, $db) {
    $imported = 0;
    $skipped = 0;
    $errors = 0;
    $errorDetails = [];
    $tempPasswords = [];

    // Convertir CSV a array usando configuración
    $csvData = CSVConfig::csvToArray($filePath);
    
    if (empty($csvData)) {
        throw new Exception('No se pudieron leer datos del archivo CSV');
    }

    $db->beginTransaction();

    try {
        foreach ($csvData as $rowIndex => $rowData) {
            $rowNumber = $rowIndex + 2; // +2 porque empezamos en 0 y hay header
            
            try {
                $result = $this->processCSVRowAdvanced($rowData, $db, $rowNumber);
                
                if ($result['action'] === 'imported') {
                    $imported++;
                    if (!empty($result['temp_password'])) {
                        $tempPasswords[] = [
                            'username' => $result['username'],
                            'email' => $result['email'],
                            'password' => $result['temp_password']
                        ];
                    }
                } elseif ($result['action'] === 'skipped') {
                    $skipped++;
                }
                
            } catch (Exception $e) {
                $errors++;
                $errorDetails[] = "Fila {$rowNumber}: " . $e->getMessage();
                
                // Si hay demasiados errores, detener
                if ($errors > 50) {
                    throw new Exception('Demasiados errores en el archivo. Proceso detenido.');
                }
            }
        }

        $db->commit();

    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }

    return [
        'imported' => $imported,
        'skipped' => $skipped,
        'errors' => $errors,
        'error_details' => $errorDetails,
        'temp_passwords' => $tempPasswords
    ];
}

/**
 * Procesa una fila individual del CSV con validaciones avanzadas
 */
private function processCSVRowAdvanced($rowData, $db, $rowNumber) {
    // Extraer y validar datos usando configuración
    $adminData = [];
    
    foreach (CSVConfig::FIELD_MAPPING as $csvField => $dbField) {
        $adminData[$dbField] = isset($rowData[$csvField]) ? trim($rowData[$csvField]) : '';
    }

    // Validaciones usando CSVConfig
    
    // Campos obligatorios
    $requiredFields = ['first_name', 'last_name', 'username', 'email'];
    foreach ($requiredFields as $field) {
        if (empty($adminData[$field])) {
            throw new Exception("Campo obligatorio vacío: " . array_search($field, CSVConfig::FIELD_MAPPING));
        }
    }

    // Sanitizar y validar username
    $adminData['username'] = CSVConfig::sanitizeUsername($adminData['username']);
    if (empty($adminData['username'])) {
        throw new Exception('Nombre de usuario inválido después de sanitización');
    }

    // Validar email
    $emailValidation = CSVConfig::validateEmail($adminData['email']);
    if (!$emailValidation['valid']) {
        throw new Exception($emailValidation['error']);
    }
    $adminData['email'] = $emailValidation['email'];

    // Validar teléfono
    if (!empty($adminData['phone'])) {
        $phoneValidation = CSVConfig::validatePhone($adminData['phone']);
        if (!$phoneValidation['valid']) {
            throw new Exception($phoneValidation['error']);
        }
        $adminData['phone'] = $phoneValidation['phone'];
    }

    // Validar identificación
    if (!empty($adminData['identification'])) {
        $idValidation = CSVConfig::validateIdentification($adminData['identification']);
        if (!$idValidation['valid']) {
            throw new Exception($idValidation['error']);
        }
        $adminData['identification'] = $idValidation['identification'];
    }

    // Validar y procesar fecha de nacimiento
    if (!empty($adminData['birthdate'])) {
        $dateValidation = CSVConfig::validateDate($adminData['birthdate']);
        if (!$dateValidation['valid']) {
            throw new Exception($dateValidation['error']);
        }
        $adminData['birthdate'] = $dateValidation['date'];
    }

    // Validar edad
    $ageValidation = CSVConfig::validateAge($adminData['age'], $adminData['birthdate']);
    if (!$ageValidation['valid']) {
        throw new Exception($ageValidation['error']);
    }
    $adminData['age'] = $ageValidation['age'];

    // Verificar si ya existe el usuario
    $checkQuery = "SELECT id FROM users WHERE (email = :email OR username = :username) AND status = 'active'";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([
        ':email' => $adminData['email'],
        ':username' => $adminData['username']
    ]);

    if ($checkStmt->fetch()) {
        return [
            'action' => 'skipped', 
            'reason' => 'Usuario ya existe (email o username duplicado)'
        ];
    }

    // Generar contraseña temporal segura
    $tempPassword = CSVConfig::generateSecurePassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

    // Insertar administrador
    $insertQuery = "INSERT INTO users (
        first_name, last_name, username, email, phone, identification,
        birthdate, age, payment_method, password, role, status, created_at
    ) VALUES (
        :first_name, :last_name, :username, :email, :phone, :identification,
        :birthdate, :age, :payment_method, :password, 'admin', 'active', NOW()
    )";

    $insertStmt = $db->prepare($insertQuery);
    $result = $insertStmt->execute([
        ':first_name' => $adminData['first_name'],
        ':last_name' => $adminData['last_name'],
        ':username' => $adminData['username'],
        ':email' => $adminData['email'],
        ':phone' => $adminData['phone'] ?: null,
        ':identification' => $adminData['identification'] ?: null,
        ':birthdate' => $adminData['birthdate'] ?: null,
        ':age' => $adminData['age'] ?: null,
        ':payment_method' => $adminData['payment_method'] ?: null,
        ':password' => $hashedPassword
    ]);

    if (!$result) {
        throw new Exception('Error al insertar en base de datos');
    }

    // Inicializar tracking de estadísticas para el nuevo admin
    $newAdminId = $db->lastInsertId();
    $trackingQuery = "INSERT INTO admin_sales_tracking (admin_id, total_sales, successful_sales, drops_created) 
                      VALUES (:admin_id, 0, 0, 0)";
    $trackingStmt = $db->prepare($trackingQuery);
    $trackingStmt->execute([':admin_id' => $newAdminId]);

    return [
        'action' => 'imported',
        'username' => $adminData['username'],
        'email' => $adminData['email'],
        'temp_password' => $tempPassword
    ];
}


/**
 * Obtiene información previa del CSV antes de importar
 */
public function previewCSV() {
    if (!$this->checkAdminAccess()) return;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file'])) {
        $this->returnJsonResponse(['success' => false, 'message' => 'No se recibió archivo CSV']);
        return;
    }

    $file = $_FILES['csv_file'];
    $validation = $this->validateCSVFileAdvanced($file);
    
    if (!$validation['valid']) {
        $this->returnJsonResponse(['success' => false, 'message' => $validation['error']]);
        return;
    }

    try {
        $csvInfo = CSVConfig::getCSVInfo($file['tmp_name']);
        
        $this->returnJsonResponse([
            'success' => true,
            'preview' => [
                'total_rows' => $csvInfo['total_rows'],
                'headers' => $csvInfo['headers'],
                'sample_data' => array_slice($csvInfo['sample_data'], 0, 5), // Máximo 5 filas de muestra
                'required_fields' => CSVConfig::REQUIRED_FIELDS,
                'missing_required' => array_diff(CSVConfig::REQUIRED_FIELDS, $csvInfo['headers'])
            ]
        ]);

    } catch (Exception $e) {
        $this->returnJsonResponse([
            'success' => false,
            'message' => 'Error procesando vista previa: ' . $e->getMessage()
        ]);
    }
    }
    /**
     * Devuelve una respuesta JSON y termina la ejecución
     */
    private function returnJsonResponse($data) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data);
        exit;
    }
/**
* Procesa la eliminación múltiple de administradores
*/
private function bulkDeleteAdmins($db) {
    $adminIds = $_POST['admin_ids'] ?? [];
    
    if (empty($adminIds)) {
        setWarningMessage('No se seleccionaron administradores para eliminar');
        return;
    }

    // Validar que los IDs sean números enteros
    $adminIds = array_filter(array_map('intval', $adminIds));
    
    if (empty($adminIds)) {
        setWarningMessage('IDs de administradores no válidos');
        return;
    }

    // No permitir eliminar el administrador actual
    $currentUserId = $_SESSION['user_id'];
    $adminIds = array_filter($adminIds, function($id) use ($currentUserId) {
        return $id != $currentUserId;
    });

    if (empty($adminIds)) {
        setWarningMessage('No se puede eliminar su propia cuenta o no hay administradores válidos seleccionados');
        return;
    }

    $successCount = 0;
    $errorCount = 0;
    $processedNames = [];
    
    try {
        // Iniciar transacción para garantizar consistencia
        $db->beginTransaction();

        foreach ($adminIds as $adminId) {
            try {
                // Obtener datos del admin antes de eliminarlo
                $query = "SELECT first_name, last_name, username FROM users 
                         WHERE id = :admin_id AND role = 'admin' AND status = 'active' 
                         LIMIT 1";
                
                $stmt = $db->prepare($query);
                $stmt->execute([':admin_id' => $adminId]);
                $adminData = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$adminData) {
                    $errorCount++;
                    continue;
                }

                // Realizar soft delete - cambiar status a inactive Y degradar rol a client
                $query = "UPDATE users 
                         SET status = 'inactive', 
                             role = 'client',
                             updated_at = NOW() 
                         WHERE id = :admin_id AND role = 'admin'";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([':admin_id' => $adminId]);

                if ($result && $stmt->rowCount() > 0) {
                    // Inactivar todos sus drops
                    $query = "UPDATE admin_drops SET status = 'inactive' WHERE admin_id = :admin_id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':admin_id' => $adminId]);

                    // Limpiar sus estadísticas de admin
                    $query = "DELETE FROM admin_sales_tracking WHERE admin_id = :admin_id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':admin_id' => $adminId]);

                    // Forzar cierre de sesión si el usuario está logueado
                    $this->forceLogoutUser($adminId);

                    $successCount++;
                    $fullName = $adminData['first_name'] . ' ' . $adminData['last_name'];
                    $processedNames[] = $fullName;
                    
                } else {
                    $errorCount++;
                }

            } catch (Exception $e) {
                $errorCount++;
                error_log("Error eliminando administrador ID {$adminId}: " . $e->getMessage());
            }
        }

        if ($successCount > 0) {
            $db->commit();
            
            $message = "Eliminación múltiple completada: {$successCount} administrador" . 
                      ($successCount > 1 ? 'es eliminados' : ' eliminado') . ' exitosamente.';
            
            if (!empty($processedNames)) {
                $displayNames = array_slice($processedNames, 0, 5);
                $message .= "\n\nAdministradores eliminados:\n• " . implode("\n• ", $displayNames);
                
                if (count($processedNames) > 5) {
                    $remaining = count($processedNames) - 5;
                    $message .= "\n• y {$remaining} más...";
                }
            }
            
            if ($errorCount > 0) {
                $message .= "\n\n{$errorCount} administrador" . 
                           ($errorCount > 1 ? 'es no pudieron' : ' no pudo') . ' ser eliminado' .
                           ($errorCount > 1 ? 's' : '') . '.';
            }
            
            setSuccessMessage($message);
            
            logActivity('Eliminación Múltiple de Administradores', 
                "Eliminación múltiple exitosa: {$successCount} administradores. Errores: {$errorCount}. " . 
                "IDs procesados: " . implode(', ', array_slice($adminIds, 0, 10))
            );
            
        } else {
            $db->rollback();
            setWarningMessage('No se pudo eliminar ningún administrador. Verifique que los administradores seleccionados sean válidos.');
        }

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error durante la eliminación múltiple: ' . $e->getMessage());
        error_log("Error en eliminación múltiple de administradores: " . $e->getMessage());
    }
}

/**
 * Obtiene la lista de empleados con estadísticas de ventas
 */
private function getEmployeesList($db) {
    try {
        $query = "SELECT u.*, 
                         COALESCE(est.total_sales_assisted, 0) as total_sales_assisted,
                         COALESCE(est.successful_sales, 0) as successful_sales,
                         COALESCE(est.pending_orders, 0) as pending_orders,
                         COALESCE(est.customer_rating, 0.0) as customer_rating,
                         est.last_updated as stats_updated
                  FROM users u
                  LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
                  WHERE u.role = 'employee' AND u.status = 'active'
                  ORDER BY u.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo lista de empleados: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene un empleado por ID con estadísticas
 */
private function getEmployeeById($db, $employeeId) {
    try {
        $query = "SELECT u.*, 
                         COALESCE(est.total_sales_assisted, 0) as total_sales_assisted,
                         COALESCE(est.successful_sales, 0) as successful_sales,
                         COALESCE(est.pending_orders, 0) as pending_orders,
                         COALESCE(est.customer_rating, 0.0) as customer_rating,
                         est.last_updated as stats_updated
                  FROM users u
                  LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
                  WHERE u.id = :employee_id AND u.role = 'employee' 
                  LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':employee_id' => $employeeId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo empleado por ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene las ventas asistidas por un empleado
 */
private function getEmployeeSalesList($db, $employeeId) {
    try {
        $query = "SELECT s.*, c.username as customer_name, c.email as customer_email,
                         p.name as product_name
                  FROM sales s
                  LEFT JOIN users c ON s.customer_id = c.id
                  LEFT JOIN products p ON s.product_id = p.id
                  WHERE s.employee_id = :employee_id
                  ORDER BY s.created_at DESC
                  LIMIT 50";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':employee_id' => $employeeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo ventas del empleado: " . $e->getMessage());
        return [];
    }
}

/**
 * Registro de nuevo empleado
 */
public function registerEmployee() {
    if (!$this->checkAdminAccess()) return;

    // Si se envió el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processRegisterEmployee();
    }

    // CAMBIO: Usar la vista unificada sin pasar $employeeData
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/employee_form.php';  // ← NUEVA VISTA UNIFICADA
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Vista individual de empleado
 */
public function viewEmployee() {
    if (!$this->checkAdminAccess()) return;

    $employeeId = $_GET['id'] ?? 0;
    if (!$employeeId) {
        setWarningMessage('ID de empleado no válido');
        redirect('index.php?controller=admin&action=manageEmployees');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    $employeeData = $this->getEmployeeById($db, $employeeId);
    if (!$employeeData) {
        setWarningMessage('Empleado no encontrado');
        redirect('index.php?controller=admin&action=manageEmployees');
        return;
    }

    // Obtener ventas del empleado
    $employeeSales = $this->getEmployeeSalesList($db, $employeeId);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/view_employee.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Edición de empleado
 */
public function editEmployee() {
    if (!$this->checkAdminAccess()) return;

    $employeeId = $_GET['id'] ?? 0;
    if (!$employeeId) {
        setWarningMessage('ID de empleado no válido');
        redirect('index.php?controller=admin&action=manageEmployees');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Si se envió el formulario de edición
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processEditEmployee($db, $employeeId);
    }

    $employeeData = $this->getEmployeeById($db, $employeeId);
    if (!$employeeData) {
        setWarningMessage('Empleado no encontrado');
        redirect('index.php?controller=admin&action=manageEmployees');
        return;
    }

    // CAMBIO: Usar la vista unificada pasando $employeeData (modo edición)
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/employee_form.php';  // ← MISMA VISTA UNIFICADA
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Vista de ventas del empleado
 */
public function employeeSales() {
    if (!$this->checkAdminAccess()) return;

    $employeeId = $_GET['id'] ?? 0;
    if (!$employeeId) {
        setWarningMessage('ID de empleado no válido');
        redirect('index.php?controller=admin&action=manageEmployees');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    $employeeData = $this->getEmployeeById($db, $employeeId);
    $employeeSales = $this->getEmployeeSalesList($db, $employeeId);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/employee_sales.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

public function cleanupOldEmployeeViews() {
    if (!$this->checkAdminAccess()) return;
    
    $oldFiles = [
        VIEWS_PATH . 'admin/register_employee.php',
        VIEWS_PATH . 'admin/edit_employee.php'
    ];
    
    $removed = 0;
    foreach ($oldFiles as $file) {
        if (file_exists($file)) {
            // Crear backup antes de eliminar
            $backupFile = $file . '.backup.' . date('Y-m-d');
            if (copy($file, $backupFile)) {
                unlink($file);
                $removed++;
            }
        }
    }
    
    setSuccessMessage("Limpieza de empleados completada. Se removieron {$removed} archivos obsoletos y se crearon backups.");
    redirect('index.php?controller=admin&action=manageEmployees');
}

/**
 * Procesa las acciones de empleados
 */
private function processEmployeeAction($db) {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'delete':
            $this->deleteEmployee($db);
            break;
        case 'bulk_delete':
            $this->bulkDeleteEmployees($db);
            break;
        case 'change_department':
            $this->changeEmployeeDepartment($db);
            break;
        case 'bulk_change_department':
            $this->bulkChangeEmployeeDepartment($db);
            break;
        default:
            setWarningMessage('Acción no válida');
            break;
    }
}

// --- Mover el método fuera de processEmployeeAction ---

/**
 * Procesa el registro de nuevo empleado
 */
private function processRegisterEmployee() {
    // Validar datos
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $identification = sanitizeInput($_POST['identification'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? 'ventas');
    
    // Fecha de nacimiento
    $day = $_POST['day'] ?? '';
    $month = $_POST['month'] ?? '';
    $year = $_POST['year'] ?? '';
    $birthdate = '';
    
    if ($day && $month && $year) {
        $birthdate = sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    $paymentMethod = sanitizeInput($_POST['payment_method'] ?? '');

    // Validaciones
    if (empty($firstName) || empty($lastName) || empty($email) || empty($username) || empty($password)) {
        setWarningMessage('Por favor, complete todos los campos obligatorios');
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setWarningMessage('Por favor, ingrese un email válido');
        return;
    }

    if (strlen($password) < 6) {
        setWarningMessage('La contraseña debe tener al menos 6 caracteres');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Verificar si el email o username ya existen
    $user = new User($db);
    if ($user->userExists('email', $email)) {
        setWarningMessage('Este email ya está registrado');
        return;
    }

    if ($user->userExists('username', $username)) {
        setWarningMessage('Este nombre de usuario ya está en uso');
        return;
    }

    // Calcular edad si se proporcionó fecha de nacimiento
    $age = null;
    if ($birthdate) {
        $birthdateObj = new DateTime($birthdate);
        $now = new DateTime();
        $age = $birthdateObj->diff($now)->y;
    }

    // Manejar subida de foto
    $photoPath = $this->handlePhotoUpload();

    // Crear el empleado
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    $query = "INSERT INTO users (
        email, username, password, first_name, last_name, phone, 
        identification, birthdate, age, photo, payment_method, 
        department, role, status, created_at
    ) VALUES (
        :email, :username, :password, :first_name, :last_name, :phone,
        :identification, :birthdate, :age, :photo, :payment_method, 
        :department, 'employee', 'active', NOW()
    )";

    try {
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':email' => $email,
            ':username' => $username,
            ':password' => $hashedPassword,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':phone' => $phone,
            ':identification' => $identification,
            ':birthdate' => $birthdate ?: null,
            ':age' => $age,
            ':photo' => $photoPath,
            ':payment_method' => $paymentMethod,
            ':department' => $department
        ]);

        if ($result) {
            // Inicializar estadísticas del empleado
            $newEmployeeId = $db->lastInsertId();
            $this->initializeEmployeeStats($db, $newEmployeeId);
            
            setSuccessMessage('Empleado registrado exitosamente');
            logActivity('Registro de Empleado', "Nuevo empleado registrado: {$firstName} {$lastName}");
            redirect('index.php?controller=admin&action=manageEmployees');
        } else {
            setWarningMessage('Error al registrar el empleado');
        }
    } catch (Exception $e) {
        setWarningMessage('Error en la base de datos: ' . $e->getMessage());
    }
}

/**
 * Inicializa las estadísticas de un empleado nuevo
 */
private function initializeEmployeeStats($db, $employeeId) {
    try {
        $query = "INSERT INTO employee_sales_tracking (
            employee_id, total_sales_assisted, successful_sales, 
            pending_orders, customer_rating, created_at
        ) VALUES (
            :employee_id, 0, 0, 0, 0.0, NOW()
        )";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':employee_id' => $employeeId]);
    } catch (Exception $e) {
        error_log("Error inicializando estadísticas del empleado: " . $e->getMessage());
    }
}

/**
 * Procesa la edición de empleado
 */
private function processEditEmployee($db, $employeeId) {
     $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $identification = sanitizeInput($_POST['identification'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? 'ventas'); // NUEVO
    $paymentMethod = sanitizeInput($_POST['payment_method'] ?? '');
    $newPassword = $_POST['password'] ?? '';

    // Validaciones básicas
    if (empty($firstName) || empty($lastName) || empty($email) || empty($username)) {
        setWarningMessage('Por favor, complete todos los campos obligatorios');
        return;
    }

    // Validar formato de email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setWarningMessage('Por favor, ingrese un email válido');
        return;
    }

    // Fecha de nacimiento
    $day = $_POST['day'] ?? '';
    $month = $_POST['month'] ?? '';
    $year = $_POST['year'] ?? '';
    $birthdate = '';
    
    if ($day && $month && $year) {
        $birthdate = sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    // Calcular edad
    $age = null;
    if ($birthdate) {
        $birthdateObj = new DateTime($birthdate);
        $now = new DateTime();
        $age = $birthdateObj->diff($now)->y;
    }

    // Verificar si el email o username ya están en uso por otro usuario
    $checkQuery = "SELECT id FROM users WHERE (email = :email OR username = :username) AND id != :current_id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([
        ':email' => $email,
        ':username' => $username,
        ':current_id' => $employeeId
    ]);
    
    if ($checkStmt->fetch()) {
        setWarningMessage('El email o nombre de usuario ya están en uso por otro empleado');
        return;
    }

    // Manejar foto si se subió una nueva
    $photoPath = $this->handlePhotoUpload();

    // Construir query de actualización
    $updateFields = [
        'first_name = :first_name',
        'last_name = :last_name',
        'email = :email',
        'username = :username',
        'phone = :phone',
        'identification = :identification',
        'department = :department',
        'payment_method = :payment_method',
        'updated_at = NOW()'
    ];

    $params = [
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':username' => $username,
        ':phone' => $phone,
        ':identification' => $identification,
        ':department' => $department,
        ':payment_method' => $paymentMethod,
        ':id' => $employeeId
    ];

    // Añadir fecha de nacimiento y edad si se proporcionaron
    if ($birthdate) {
        $updateFields[] = 'birthdate = :birthdate';
        $updateFields[] = 'age = :age';
        $params[':birthdate'] = $birthdate;
        $params[':age'] = $age;
    }

    // Añadir foto si se subió una nueva
    if ($photoPath) {
        $updateFields[] = 'photo = :photo';
        $params[':photo'] = $photoPath;
    }

    // Añadir contraseña si se proporcionó una nueva
    if (!empty($newPassword)) {
        if (strlen($newPassword) < 6) {
            setWarningMessage('La nueva contraseña debe tener al menos 6 caracteres');
            return;
        }
        $updateFields[] = 'password = :password';
        $params[':password'] = password_hash($newPassword, PASSWORD_BCRYPT);
    }

    $query = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :id AND role = 'employee'";

    try {
        $stmt = $db->prepare($query);
        $result = $stmt->execute($params);

        if ($result) {
            setSuccessMessage('Empleado actualizado exitosamente');
            logActivity('Edición de Empleado', "Empleado editado: {$firstName} {$lastName} (ID: {$employeeId})");
            redirect('index.php?controller=admin&action=viewEmployee&id=' . $employeeId);
        } else {
            setWarningMessage('Error al actualizar el empleado');
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Violación de integridad (duplicado)
            setWarningMessage('El email o nombre de usuario ya están registrados');
        } else {
            setWarningMessage('Error en la base de datos: ' . $e->getMessage());
        }
    } catch (Exception $e) {
        setWarningMessage('Error inesperado: ' . $e->getMessage());
    }
}

/**
 * Elimina un empleado (degradando su rol a cliente)
 */
private function deleteEmployee($db) {
    $employeeId = $_POST['employee_id'] ?? 0;
    
    if (!$employeeId) {
        setWarningMessage('ID de empleado no válido');
        return;
    }

    try {
        // Iniciar transacción para asegurar consistencia
        $db->beginTransaction();

        // Obtener datos del empleado antes de eliminarlo
        $query = "SELECT first_name, last_name, username FROM users WHERE id = :employee_id AND role = 'employee' LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute([':employee_id' => $employeeId]);
        $employeeData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$employeeData) {
            $db->rollback();
            setWarningMessage('Empleado no encontrado');
            return;
        }

        // Soft Delete - cambiar status a inactive Y degradar rol a client
        $query = "UPDATE users 
                  SET status = 'inactive', 
                      role = 'client',
                      updated_at = NOW() 
                  WHERE id = :employee_id AND role = 'employee'";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([':employee_id' => $employeeId]);

        if ($result && $stmt->rowCount() > 0) {
            // Limpiar sus estadísticas de empleado
            $query = "DELETE FROM employee_sales_tracking WHERE employee_id = :employee_id";
            $stmt = $db->prepare($query);
            $stmt->execute([':employee_id' => $employeeId]);

            // Confirmar transacción
            $db->commit();

            $fullName = $employeeData['first_name'] . ' ' . $employeeData['last_name'];
            setSuccessMessage("Empleado '{$fullName}' eliminado exitosamente. Su cuenta ha sido degradada a cliente.");
            
            logActivity('Eliminación de Empleado', 
                "Empleado eliminado: {$fullName} (ID: {$employeeId}, Usuario: {$employeeData['username']}). Rol cambiado a cliente."
            );
        } else {
            $db->rollback();
            setWarningMessage('No se pudo eliminar el empleado');
        }
    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error al eliminar: ' . $e->getMessage());
        error_log("Error eliminando empleado ID {$employeeId}: " . $e->getMessage());
    }
}

/**
 * Eliminación múltiple de empleados
 */


/**
 * Cambia el departamento de un empleado
 */
private function changeEmployeeDepartment($db) {
    $employeeId = $_POST['employee_id'] ?? 0;
    $newDepartment = sanitizeInput($_POST['new_department'] ?? '');
    
    if (!$employeeId || !$newDepartment) {
        setWarningMessage('Datos incompletos para cambio de departamento');
        return;
    }

    $validDepartments = ['ventas', 'produccion', 'atencion_cliente', 'logistica'];
    if (!in_array($newDepartment, $validDepartments)) {
        setWarningMessage('Departamento no válido');
        return;
    }

    try {
        $query = "UPDATE users SET department = :department, updated_at = NOW() 
                  WHERE id = :employee_id AND role = 'employee'";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':department' => $newDepartment,
            ':employee_id' => $employeeId
        ]);

        if ($result && $stmt->rowCount() > 0) {
            setSuccessMessage('Departamento actualizado exitosamente');
            logActivity('Cambio de Departamento', "Empleado ID {$employeeId} movido a departamento: {$newDepartment}");
        } else {
            setWarningMessage('No se pudo cambiar el departamento');
        }
    } catch (Exception $e) {
        setWarningMessage('Error al cambiar departamento: ' . $e->getMessage());
        error_log("Error cambiando departamento del empleado ID {$employeeId}: " . $e->getMessage());
    }
}

/**
 * Exporta empleados a CSV
 */


/**
 * Eliminación múltiple de empleados mejorada
 */
private function bulkDeleteEmployees($db) {
    $employeeIds = $_POST['employee_ids'] ?? [];
    
    if (empty($employeeIds)) {
        setWarningMessage('No se seleccionaron empleados para eliminar');
        return;
    }

    // Validar que los IDs sean números enteros
    $employeeIds = array_filter(array_map('intval', $employeeIds));
    
    if (empty($employeeIds)) {
        setWarningMessage('IDs de empleados no válidos');
        return;
    }

    $successCount = 0;
    $errorCount = 0;
    $processedNames = [];
    
    try {
        $db->beginTransaction();

        foreach ($employeeIds as $employeeId) {
            try {
                // Obtener datos del empleado antes de eliminarlo
                $query = "SELECT first_name, last_name, username, department FROM users 
                         WHERE id = :employee_id AND role = 'employee' AND status = 'active' 
                         LIMIT 1";
                
                $stmt = $db->prepare($query);
                $stmt->execute([':employee_id' => $employeeId]);
                $employeeData = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$employeeData) {
                    $errorCount++;
                    continue;
                }

                // Realizar soft delete - cambiar status a inactive Y degradar rol a client
                $query = "UPDATE users 
                         SET status = 'inactive', 
                             role = 'client',
                             updated_at = NOW() 
                         WHERE id = :employee_id AND role = 'employee'";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([':employee_id' => $employeeId]);

                if ($result && $stmt->rowCount() > 0) {
                    // Limpiar estadísticas del empleado
                    $query = "DELETE FROM employee_sales_tracking WHERE employee_id = :employee_id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([':employee_id' => $employeeId]);

                    $successCount++;
                    $fullName = $employeeData['first_name'] . ' ' . $employeeData['last_name'];
                    $processedNames[] = $fullName . ' (' . ucfirst($employeeData['department']) . ')';
                    
                } else {
                    $errorCount++;
                }

            } catch (Exception $e) {
                $errorCount++;
                error_log("Error eliminando empleado ID {$employeeId}: " . $e->getMessage());
            }
        }

        if ($successCount > 0) {
            $db->commit();
            
            $message = "Eliminación múltiple completada: {$successCount} empleado" . 
                      ($successCount > 1 ? 's eliminados' : ' eliminado') . ' exitosamente.';
            
            if (!empty($processedNames)) {
                $displayNames = array_slice($processedNames, 0, 5);
                $message .= "\n\nEmpleados eliminados:\n• " . implode("\n• ", $displayNames);
                
                if (count($processedNames) > 5) {
                    $remaining = count($processedNames) - 5;
                    $message .= "\n• y {$remaining} más...";
                }
            }
            
            if ($errorCount > 0) {
                $message .= "\n\n{$errorCount} empleado" . 
                           ($errorCount > 1 ? 's no pudieron' : ' no pudo') . ' ser eliminado' .
                           ($errorCount > 1 ? 's' : '') . '.';
            }
            
            setSuccessMessage($message);
            
            logActivity('Eliminación Múltiple de Empleados', 
                "Eliminación múltiple exitosa: {$successCount} empleados. Errores: {$errorCount}. " . 
                "IDs procesados: " . implode(', ', array_slice($employeeIds, 0, 10))
            );
            
        } else {
            $db->rollback();
            setWarningMessage('No se pudo eliminar ningún empleado. Verifique que los empleados seleccionados sean válidos.');
        }

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error durante la eliminación múltiple: ' . $e->getMessage());
        error_log("Error en eliminación múltiple de empleados: " . $e->getMessage());
    }
}

/**
 * Cambio masivo de departamento
 */
private function bulkChangeEmployeeDepartment($db) {
    $employeeIds = $_POST['employee_ids'] ?? [];
    $newDepartment = sanitizeInput($_POST['new_department'] ?? '');
    
    if (empty($employeeIds) || !$newDepartment) {
        setWarningMessage('Datos incompletos para cambio masivo de departamento');
        return;
    }

    // Validar departamento
    $validDepartments = ['ventas', 'produccion', 'atencion_cliente', 'logistica'];
    if (!in_array($newDepartment, $validDepartments)) {
        setWarningMessage('Departamento no válido');
        return;
    }

    // Validar IDs
    $employeeIds = array_filter(array_map('intval', $employeeIds));
    if (empty($employeeIds)) {
        setWarningMessage('IDs de empleados no válidos');
        return;
    }

    $successCount = 0;
    $errorCount = 0;
    $processedNames = [];
    
    $departmentNames = [
        'ventas' => 'Ventas',
        'produccion' => 'Producción',
        'atencion_cliente' => 'Atención al Cliente',
        'logistica' => 'Logística'
    ];

    try {
        $db->beginTransaction();

        foreach ($employeeIds as $employeeId) {
            try {
                // Obtener datos del empleado
                $query = "SELECT first_name, last_name, department FROM users 
                         WHERE id = :employee_id AND role = 'employee' AND status = 'active' 
                         LIMIT 1";
                
                $stmt = $db->prepare($query);
                $stmt->execute([':employee_id' => $employeeId]);
                $employeeData = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$employeeData) {
                    $errorCount++;
                    continue;
                }

                // No cambiar si ya está en ese departamento
                if ($employeeData['department'] === $newDepartment) {
                    continue;
                }

                // Actualizar departamento
                $query = "UPDATE users SET department = :department, updated_at = NOW() 
                         WHERE id = :employee_id AND role = 'employee'";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    ':department' => $newDepartment,
                    ':employee_id' => $employeeId
                ]);

                if ($result && $stmt->rowCount() > 0) {
                    $successCount++;
                    $fullName = $employeeData['first_name'] . ' ' . $employeeData['last_name'];
                    $oldDept = $departmentNames[$employeeData['department']] ?? $employeeData['department'];
                    $processedNames[] = "{$fullName} ({$oldDept} → {$departmentNames[$newDepartment]})";
                } else {
                    $errorCount++;
                }

            } catch (Exception $e) {
                $errorCount++;
                error_log("Error cambiando departamento del empleado ID {$employeeId}: " . $e->getMessage());
            }
        }

        if ($successCount > 0) {
            $db->commit();
            
            $message = "Cambio de departamento completado: {$successCount} empleado" . 
                      ($successCount > 1 ? 's cambiados' : ' cambiado') . 
                      " exitosamente al departamento de {$departmentNames[$newDepartment]}.";
            
            if (!empty($processedNames)) {
                $displayNames = array_slice($processedNames, 0, 5);
                $message .= "\n\nCambios realizados:\n• " . implode("\n• ", $displayNames);
                
                if (count($processedNames) > 5) {
                    $remaining = count($processedNames) - 5;
                    $message .= "\n• y {$remaining} más...";
                }
            }
            
            if ($errorCount > 0) {
                $message .= "\n\n{$errorCount} empleado" . 
                           ($errorCount > 1 ? 's no pudieron' : ' no pudo') . ' ser actualizado' .
                           ($errorCount > 1 ? 's' : '') . '.';
            }
            
            setSuccessMessage($message);
            
            logActivity('Cambio Masivo de Departamento', 
                "Cambio masivo al departamento {$newDepartment}: {$successCount} empleados. Errores: {$errorCount}"
            );
            
        } else {
            $db->rollback();
            setWarningMessage('No se pudo cambiar el departamento de ningún empleado. Verifique que los empleados seleccionados sean válidos o que no estén ya en ese departamento.');
        }

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error durante el cambio masivo de departamento: ' . $e->getMessage());
        error_log("Error en cambio masivo de departamento: " . $e->getMessage());
    }
}

/**
 * Descarga plantilla CSV específica para empleados
 */
public function downloadEmployeeCSVTemplate() {
    if (!$this->checkAdminAccess()) return;

    try {
        // Generar plantilla específica para empleados
        $template = $this->generateEmployeeCSVTemplate();
        $filename = "plantilla_empleados.csv";
        
        // Configurar headers para descarga
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Abrir output stream
        $output = fopen('php://output', 'w');
        
        // Agregar BOM para UTF-8 (compatibilidad con Excel)
        fputs($output, "\xEF\xBB\xBF");

        // Escribir datos de la plantilla
        foreach ($template as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        
        // Registrar actividad
        logActivity('Descarga Plantilla CSV Empleados', "Plantilla CSV descargada para importación de empleados");
        
        exit;

    } catch (Exception $e) {
        error_log("Error generando plantilla CSV de empleados: " . $e->getMessage());
        setWarningMessage('Error al generar la plantilla CSV: ' . $e->getMessage());
        redirect('index.php?controller=admin&action=manageEmployees');
    }
}

/**
 * Genera plantilla CSV específica para empleados
 */
private function generateEmployeeCSVTemplate() {
    $template = [];
    
    // Headers específicos para empleados
    $headers = [
        'ID', 'Nombres', 'Apellidos', 'Usuario', 'Email', 'Teléfono', 'Identificación',
        'Fecha Nacimiento', 'Edad', 'Departamento', 'Método de Pago', 'Estado',
        'Fecha Registro', 'Última Actualización', 'Ventas Asistidas', 'Ventas Exitosas',
        'Pedidos Pendientes', 'Calificación Cliente'
    ];
    
    $template[] = $headers;
    
    // Datos de ejemplo para empleados
    $template[] = [
        '', // ID (se genera automáticamente)
        'Carlos Eduardo',
        'Ramírez Torres',
        'cramirezt',
        'carlos.ramirez@empresa.com',
        '+57 300 456 7890',
        '98765432',
        '10/05/1992',
        '32',
        'ventas', // Departamento obligatorio
        'Nequi: 300-456-7890 - Bancolombia: 9876543210',
        '', // Estado (se establece automáticamente)
        '', // Fecha Registro (se establece automáticamente)
        '', // Última Actualización
        '0', // Ventas Asistidas (se inicializa en 0)
        '0', // Ventas Exitosas
        '0', // Pedidos Pendientes
        '0.0' // Calificación Cliente
    ];
    
    $template[] = [
        '',
        'Ana Sofía',
        'Herrera Castillo',
        'aherrerac',
        'ana.herrera@empresa.com',
        '+57 301 789 0123',
        '45678901',
        '28/11/1988',
        '36',
        'produccion',
        'Daviplata: 301-789-0123',
        '',
        '',
        '',
        '0',
        '0',
        '0',
        '0.0'
    ];
    
    $template[] = [
        '',
        'Miguel Ángel',
        'Vargas Ruiz',
        'mvargasr',
        'miguel.vargas@empresa.com',
        '+57 302 234 5678',
        '23456789',
        '15/01/1995',
        '29',
        'atencion_cliente',
        'Nequi: 302-234-5678 - Banco Popular: 2345678901',
        '',
        '',
        '',
        '0',
        '0',
        '0',
        '0.0'
    ];
    
    return $template;
}

/**
 * Importa empleados desde archivo CSV
 */
public function importEmployeesCSV() {
    if (!$this->checkAdminAccess()) return;

    // Solo procesar si es POST con archivo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file'])) {
        $this->returnJsonResponse(['success' => false, 'message' => 'No se recibió archivo CSV']);
        return;
    }

    $file = $_FILES['csv_file'];

    // Validar archivo
    $validation = $this->validateCSVFileAdvanced($file);
    if (!$validation['valid']) {
        $this->returnJsonResponse(['success' => false, 'message' => $validation['error']]);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $results = $this->processEmployeeCSVImport($file['tmp_name'], $db);
        
        // Registrar actividad detallada
        $logMessage = sprintf(
            "CSV de empleados procesado - Importados: %d, Omitidos: %d, Errores: %d",
            $results['imported'],
            $results['skipped'], 
            $results['errors']
        );
        
        if (!empty($results['temp_passwords'])) {
            $logMessage .= " | Contraseñas temporales: " . count($results['temp_passwords']);
        }
        
        logActivity('Importación CSV Empleados', $logMessage);

        // Preparar respuesta detallada
        $response = [
            'success' => true,
            'message' => sprintf(
                "Importación de empleados completada: %d empleados importados, %d omitidos",
                $results['imported'],
                $results['skipped']
            ),
            'details' => [
                'imported' => $results['imported'],
                'skipped' => $results['skipped'],
                'errors' => $results['errors']
            ]
        ];

        // Incluir errores si los hay
        if (!empty($results['error_details'])) {
            $response['warnings'] = array_slice($results['error_details'], 0, 5);
        }

        // Incluir información de contraseñas temporales
        if (!empty($results['temp_passwords'])) {
            $response['temp_passwords_info'] = count($results['temp_passwords']) . " contraseñas temporales generadas para empleados";
        }

        $this->returnJsonResponse($response);

    } catch (Exception $e) {
        error_log("Error importando CSV de empleados: " . $e->getMessage());
        $this->returnJsonResponse([
            'success' => false, 
            'message' => 'Error al procesar el archivo de empleados: ' . $e->getMessage()
        ]);
    }
}

/**
 * Procesamiento específico de importación CSV para empleados
 */
private function processEmployeeCSVImport($filePath, $db) {
    $imported = 0;
    $skipped = 0;
    $errors = 0;
    $errorDetails = [];
    $tempPasswords = [];

    // Convertir CSV a array
    $csvData = CSVConfig::csvToArray($filePath);
    
    if (empty($csvData)) {
        throw new Exception('No se pudieron leer datos del archivo CSV de empleados');
    }

    $db->beginTransaction();

    try {
        foreach ($csvData as $rowIndex => $rowData) {
            $rowNumber = $rowIndex + 2;
            
            try {
                $result = $this->processEmployeeCSVRow($rowData, $db, $rowNumber);
                
                if ($result['action'] === 'imported') {
                    $imported++;
                    if (!empty($result['temp_password'])) {
                        $tempPasswords[] = [
                            'username' => $result['username'],
                            'email' => $result['email'],
                            'department' => $result['department'],
                            'password' => $result['temp_password']
                        ];
                    }
                } elseif ($result['action'] === 'skipped') {
                    $skipped++;
                }
                
            } catch (Exception $e) {
                $errors++;
                $errorDetails[] = "Fila {$rowNumber}: " . $e->getMessage();
                
                if ($errors > 50) {
                    throw new Exception('Demasiados errores en el archivo CSV de empleados. Proceso detenido.');
                }
            }
        }

        $db->commit();

    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }

    return [
        'imported' => $imported,
        'skipped' => $skipped,
        'errors' => $errors,
        'error_details' => $errorDetails,
        'temp_passwords' => $tempPasswords
    ];
}

/**
 * Procesa una fila individual del CSV de empleados
 */
private function processEmployeeCSVRow($rowData, $db, $rowNumber) {
    // Extraer y validar datos
    $employeeData = [];
    
    // Mapeo específico para empleados
    $employeeMapping = [
        'Nombres' => 'first_name',
        'Apellidos' => 'last_name', 
        'Usuario' => 'username',
        'Email' => 'email',
        'Teléfono' => 'phone',
        'Identificación' => 'identification',
        'Fecha Nacimiento' => 'birthdate',
        'Edad' => 'age',
        'Departamento' => 'department',
        'Método de Pago' => 'payment_method'
    ];
    
    foreach ($employeeMapping as $csvField => $dbField) {
        $employeeData[$dbField] = isset($rowData[$csvField]) ? trim($rowData[$csvField]) : '';
    }

    // Validaciones específicas para empleados
    
    // Campos obligatorios para empleados
    $requiredFields = ['first_name', 'last_name', 'username', 'email', 'department'];
    foreach ($requiredFields as $field) {
        if (empty($employeeData[$field])) {
            throw new Exception("Campo obligatorio vacío: " . array_search($field, $employeeMapping));
        }
    }

    // Validar departamento específicamente
    $validDepartments = ['ventas', 'produccion', 'atencion_cliente', 'logistica'];
    if (!in_array($employeeData['department'], $validDepartments)) {
        throw new Exception('Departamento inválido: ' . $employeeData['department'] . '. Valores válidos: ' . implode(', ', $validDepartments));
    }

    // Validaciones usando CSVConfig (reutilizar funciones existentes)
    $employeeData['username'] = CSVConfig::sanitizeUsername($employeeData['username']);
    if (empty($employeeData['username'])) {
        throw new Exception('Nombre de usuario inválido después de sanitización');
    }

    // Validar email
    $emailValidation = CSVConfig::validateEmail($employeeData['email']);
    if (!$emailValidation['valid']) {
        throw new Exception($emailValidation['error']);
    }
    $employeeData['email'] = $emailValidation['email'];

    // Validar teléfono
    if (!empty($employeeData['phone'])) {
        $phoneValidation = CSVConfig::validatePhone($employeeData['phone']);
        if (!$phoneValidation['valid']) {
            throw new Exception($phoneValidation['error']);
        }
        $employeeData['phone'] = $phoneValidation['phone'];
    }

    // Validar identificación
    if (!empty($employeeData['identification'])) {
        $idValidation = CSVConfig::validateIdentification($employeeData['identification']);
        if (!$idValidation['valid']) {
            throw new Exception($idValidation['error']);
        }
        $employeeData['identification'] = $idValidation['identification'];
    }

    // Validar fecha de nacimiento
    if (!empty($employeeData['birthdate'])) {
        $dateValidation = CSVConfig::validateDate($employeeData['birthdate']);
        if (!$dateValidation['valid']) {
            throw new Exception($dateValidation['error']);
        }
        $employeeData['birthdate'] = $dateValidation['date'];
    }

    // Validar edad
    $ageValidation = CSVConfig::validateAge($employeeData['age'], $employeeData['birthdate']);
    if (!$ageValidation['valid']) {
        throw new Exception($ageValidation['error']);
    }
    $employeeData['age'] = $ageValidation['age'];

    // Verificar si ya existe
    $checkQuery = "SELECT id FROM users WHERE (email = :email OR username = :username) AND status = 'active'";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([
        ':email' => $employeeData['email'],
        ':username' => $employeeData['username']
    ]);

    if ($checkStmt->fetch()) {
        return [
            'action' => 'skipped', 
            'reason' => 'Empleado ya existe (email o username duplicado)'
        ];
    }

    // Generar contraseña temporal
    $tempPassword = CSVConfig::generateSecurePassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

    // Insertar empleado
    $insertQuery = "INSERT INTO users (
        first_name, last_name, username, email, phone, identification,
        birthdate, age, department, payment_method, password, role, status, created_at
    ) VALUES (
        :first_name, :last_name, :username, :email, :phone, :identification,
        :birthdate, :age, :department, :payment_method, :password, 'employee', 'active', NOW()
    )";

    $insertStmt = $db->prepare($insertQuery);
    $result = $insertStmt->execute([
        ':first_name' => $employeeData['first_name'],
        ':last_name' => $employeeData['last_name'],
        ':username' => $employeeData['username'],
        ':email' => $employeeData['email'],
        ':phone' => $employeeData['phone'] ?: null,
        ':identification' => $employeeData['identification'] ?: null,
        ':birthdate' => $employeeData['birthdate'] ?: null,
        ':age' => $employeeData['age'] ?: null,
        ':department' => $employeeData['department'],
        ':payment_method' => $employeeData['payment_method'] ?: null,
        ':password' => $hashedPassword
    ]);

    if (!$result) {
        throw new Exception('Error al insertar empleado en base de datos');
    }

    // Inicializar estadísticas del empleado
    $newEmployeeId = $db->lastInsertId();
    $this->initializeEmployeeStats($db, $newEmployeeId);

    return [
        'action' => 'imported',
        'username' => $employeeData['username'],
        'email' => $employeeData['email'],
        'department' => $employeeData['department'],
        'temp_password' => $tempPassword
    ];
}

/**
 * Exporta empleados a CSV (ya existente pero mejorado)
 */
public function exportEmployeesCSV() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener lista completa de empleados con estadísticas
        $query = "SELECT u.id, u.first_name, u.last_name, u.username, u.email, 
                         u.phone, u.identification, u.birthdate, u.age, 
                         u.department, u.payment_method, u.status, u.created_at, u.updated_at,
                         COALESCE(est.total_sales_assisted, 0) as total_sales_assisted,
                         COALESCE(est.successful_sales, 0) as successful_sales,
                         COALESCE(est.pending_orders, 0) as pending_orders,
                         COALESCE(est.customer_rating, 0.0) as customer_rating
                  FROM users u
                  LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
                  WHERE u.role = 'employee' AND u.status = 'active'
                  ORDER BY u.department, u.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Headers del CSV específicos para empleados
        $csvHeaders = [
            'ID', 'Nombres', 'Apellidos', 'Usuario', 'Email', 'Teléfono', 'Identificación',
            'Fecha Nacimiento', 'Edad', 'Departamento', 'Método de Pago', 'Estado',
            'Fecha Registro', 'Última Actualización', 'Ventas Asistidas', 'Ventas Exitosas',
            'Pedidos Pendientes', 'Calificación Cliente'
        ];

        // Configurar headers para descarga CSV
        $filename = "empleados_" . date('Y-m-d_H-i-s') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF"); // BOM para UTF-8

        // Escribir headers
        fputcsv($output, $csvHeaders);

        // Departamentos para mejor legibilidad
        $departmentNames = [
            'ventas' => 'Ventas',
            'produccion' => 'Producción',
            'atencion_cliente' => 'Atención al Cliente',
            'logistica' => 'Logística'
        ];

        // Escribir datos de empleados
        foreach ($employees as $employee) {
            $row = [
                $employee['id'],
                $employee['first_name'] ?? '',
                $employee['last_name'] ?? '',
                $employee['username'],
                $employee['email'],
                $employee['phone'] ?? '',
                $employee['identification'] ?? '',
                $employee['birthdate'] ? date('d/m/Y', strtotime($employee['birthdate'])) : '',
                $employee['age'] ?? '',
                $departmentNames[$employee['department']] ?? ucfirst($employee['department']),
                $employee['payment_method'] ?? '',
                ucfirst($employee['status']),
                date('d/m/Y H:i', strtotime($employee['created_at'])),
                $employee['updated_at'] ? date('d/m/Y H:i', strtotime($employee['updated_at'])) : 'Nunca',
                $employee['total_sales_assisted'],
                $employee['successful_sales'],
                $employee['pending_orders'],
                number_format($employee['customer_rating'], 1)
            ];
            
            fputcsv($output, $row);
        }

        fclose($output);
        
        logActivity('Exportación CSV Empleados', "Exportados " . count($employees) . " empleados a CSV por departamentos");
        
        exit;

    } catch (Exception $e) {
        error_log("Error exportando empleados a CSV: " . $e->getMessage());
        header('HTTP/1.1 500 Internal Server Error');
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Error al generar el archivo CSV de empleados']);
        exit;
    }
}

/**
 * Obtiene estadísticas avanzadas de empleados por departamento
 */
public function getEmployeeStatsByDepartment() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "SELECT 
                    u.department,
                    COUNT(u.id) as total_employees,
                    AVG(COALESCE(est.total_sales_assisted, 0)) as avg_sales_assisted,
                    AVG(COALESCE(est.successful_sales, 0)) as avg_successful_sales,
                    AVG(COALESCE(est.customer_rating, 0)) as avg_rating,
                    SUM(COALESCE(est.total_sales_assisted, 0)) as total_department_sales
                  FROM users u
                  LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
                  WHERE u.role = 'employee' AND u.status = 'active'
                  GROUP BY u.department
                  ORDER BY total_department_sales DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);
        exit;

    } catch (Exception $e) {
        error_log("Error obteniendo estadísticas por departamento: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al obtener estadísticas'
        ]);
        exit;
    }
}

/**
 * Método para generar reporte detallado de empleados
 */
public function generateEmployeeReport() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener estadísticas generales
        $generalStats = $this->getEmployeeGeneralStats($db);
        
        // Obtener estadísticas por departamento
        $departmentStats = $this->getEmployeeDepartmentStats($db);
        
        // Obtener top performers
        $topPerformers = $this->getTopPerformingEmployees($db);
        
        // Obtener empleados que necesitan atención
        $needsAttention = $this->getEmployeesNeedingAttention($db);

        // Generar reporte HTML o JSON según se requiera
        $report = [
            'general_stats' => $generalStats,
            'department_stats' => $departmentStats,
            'top_performers' => $topPerformers,
            'needs_attention' => $needsAttention,
            'generated_at' => date('Y-m-d H:i:s')
        ];

        header('Content-Type: application/json');
        echo json_encode($report);
        exit;

    } catch (Exception $e) {
        error_log("Error generando reporte de empleados: " . $e->getMessage());
        setWarningMessage('Error al generar el reporte de empleados');
        redirect('index.php?controller=admin&action=manageEmployees');
    }
}

/**
 * Obtiene estadísticas generales de empleados
 */
private function getEmployeeGeneralStats($db) {
    $query = "SELECT 
                COUNT(*) as total_employees,
                COUNT(CASE WHEN COALESCE(est.total_sales_assisted, 0) > 10 THEN 1 END) as high_performers,
                COUNT(CASE WHEN COALESCE(est.total_sales_assisted, 0) BETWEEN 5 AND 10 THEN 1 END) as medium_performers,
                COUNT(CASE WHEN COALESCE(est.total_sales_assisted, 0) < 5 THEN 1 END) as low_performers,
                AVG(COALESCE(est.customer_rating, 0)) as avg_rating,
                SUM(COALESCE(est.total_sales_assisted, 0)) as total_sales_company
              FROM users u
              LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
              WHERE u.role = 'employee' AND u.status = 'active'";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Obtiene estadísticas por departamento
 */
private function getEmployeeDepartmentStats($db) {
    $query = "SELECT 
                u.department,
                COUNT(*) as employees_count,
                AVG(COALESCE(est.total_sales_assisted, 0)) as avg_sales,
                AVG(COALESCE(est.customer_rating, 0)) as avg_rating,
                MAX(COALESCE(est.total_sales_assisted, 0)) as max_sales,
                MIN(COALESCE(est.total_sales_assisted, 0)) as min_sales
              FROM users u
              LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
              WHERE u.role = 'employee' AND u.status = 'active'
              GROUP BY u.department
              ORDER BY avg_sales DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene empleados con mejor rendimiento
 */
private function getTopPerformingEmployees($db, $limit = 10) {
    $query = "SELECT 
                u.id, u.first_name, u.last_name, u.department,
                COALESCE(est.total_sales_assisted, 0) as sales_assisted,
                COALESCE(est.successful_sales, 0) as successful_sales,
                COALESCE(est.customer_rating, 0) as rating
              FROM users u
              LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
              WHERE u.role = 'employee' AND u.status = 'active'
              ORDER BY est.total_sales_assisted DESC, est.customer_rating DESC
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene empleados que necesitan atención
 */
private function getEmployeesNeedingAttention($db) {
    $query = "SELECT 
                u.id, u.first_name, u.last_name, u.department,
                COALESCE(est.total_sales_assisted, 0) as sales_assisted,
                COALESCE(est.customer_rating, 0) as rating,
                DATEDIFF(NOW(), u.created_at) as days_employed
              FROM users u
              LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
              WHERE u.role = 'employee' AND u.status = 'active'
              AND (
                COALESCE(est.total_sales_assisted, 0) < 3 
                OR COALESCE(est.customer_rating, 0) < 3.0
                OR (DATEDIFF(NOW(), u.created_at) > 30 AND COALESCE(est.total_sales_assisted, 0) = 0)
              )
              ORDER BY sales_assisted ASC, rating ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Método auxiliar para validar estructura de tabla employee_sales_tracking
 */
private function ensureEmployeeTrackingTableExists($db) {
    try {
        // Verificar si la tabla existe
        $query = "SHOW TABLES LIKE 'employee_sales_tracking'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            // Crear la tabla si no existe
            $createTableQuery = "
                CREATE TABLE employee_sales_tracking (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    employee_id INT NOT NULL,
                    total_sales_assisted INT DEFAULT 0,
                    successful_sales INT DEFAULT 0,
                    pending_orders INT DEFAULT 0,
                    customer_rating DECIMAL(3,2) DEFAULT 0.00,
                    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_employee (employee_id)
                )
            ";
            
            $db->exec($createTableQuery);
            logActivity('Tabla Creada', 'Se creó la tabla employee_sales_tracking automáticamente');
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error verificando/creando tabla employee_sales_tracking: " . $e->getMessage());
        return false;
    }
}

/**
 * Gestión principal de ventas
 */
public function salesManagement() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // Procesar filtros
    $status = $_GET['status'] ?? 'all';
    $startDate = $_GET['start_date'] ?? date('Y-01-01'); // Primer día del año
    $endDate = $_GET['end_date'] ?? date('Y-12-31'); // Último día del año
    $search = $_GET['search'] ?? '';
    $employeeId = $_GET['employee_id'] ?? 'all';

    // DEBUG: Log de filtros
    error_log("=== SALES MANAGEMENT DEBUG ===");
    error_log("Status: " . $status);
    error_log("Start Date: " . $startDate);
    error_log("End Date: " . $endDate);
    error_log("Search: " . $search);
    error_log("Employee ID: " . $employeeId);

    // Obtener ventas con filtros
    $sales = $this->getSalesWithDetails($db, $status, $startDate, $endDate, $search, $employeeId);
    error_log("Total sales encontradas: " . count($sales));

    // Obtener estadísticas de ventas
    $salesStats = $this->getSalesStatistics($db, $startDate, $endDate);
    error_log("Sales Stats: " . json_encode($salesStats));

    // Obtener empleados activos para filtro
    $employees = $this->getActiveEmployees($db);
    error_log("Total employees: " . count($employees));

    // Obtener pagos pendientes de verificación
    $pendingPayments = $this->getPendingPaymentVerifications($db);

    // Obtener datos para gráficos
    $salesByStatus = $this->getSalesByStatus($db, $startDate, $endDate);
    $topProducts = $this->getTopProducts($db, 10, $startDate, $endDate);
    $salesByEmployee = $this->getSalesByEmployee($db, $startDate, $endDate);
    $dailySales = $this->getDailySales($db, 30);

    error_log("Sales by status: " . count($salesByStatus));
    error_log("Top products: " . count($topProducts));
    error_log("Sales by employee: " . count($salesByEmployee));
    error_log("Daily sales: " . count($dailySales));

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/sales_management.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Genera reporte de ventas en PDF
 */
public function generateSalesReport() {
    if (!$this->checkAdminAccess()) return;

    // Obtener parámetros
    $reportType = $_GET['type'] ?? 'monthly';

    // Calcular fechas según el tipo de reporte
    if ($reportType === 'weekly') {
        // Reporte semanal: últimos 7 días
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime('-7 days'));
    } elseif ($reportType === 'monthly') {
        // Reporte mensual: mes actual completo
        $startDate = date('Y-m-01'); // Primer día del mes
        $endDate = date('Y-m-t');    // Último día del mes
    } else {
        // Reporte personalizado: usar fechas del filtro
        $startDate = $_GET['start_date'] ?? date('Y-01-01');
        $endDate = $_GET['end_date'] ?? date('Y-12-31');
    }

    try {
        $database = new Database();
        $db = $database->getConnection();

        // Cargar el generador de reportes
        require_once __DIR__ . '/../utils/SalesReportGenerator.php';

        // Crear instancia del generador
        $pdf = new SalesReportGenerator($db, $startDate, $endDate, $reportType);

        // Generar el reporte
        $pdf->generateReport();

        // Nombre del archivo
        $fileName = 'Reporte_Ventas_' . ucfirst($reportType) . '_' . $startDate . '_a_' . $endDate . '.pdf';

        // Enviar el PDF al navegador
        $pdf->Output('D', $fileName); // 'D' = Download, 'I' = Inline
        exit;

    } catch (Exception $e) {
        error_log("Error generando reporte PDF: " . $e->getMessage());
        setWarningMessage('Error al generar el reporte. Por favor, intente nuevamente.');
        redirect('index.php?controller=admin&action=salesManagement');
    }
}

/**
 * Visor de comprobantes de pago
 */
public function paymentProofViewer() {
    if (!$this->checkAdminAccess()) return;

    $orderId = $_GET['order_id'] ?? 0;
    if (!$orderId) {
        setWarningMessage('ID de orden no válido');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener detalles del comprobante de pago
    $paymentProof = $this->getPaymentProofDetails($db, $orderId);
    
    if (!$paymentProof) {
        setWarningMessage('Comprobante de pago no encontrado');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    // Obtener detalles básicos de la orden
    $orderDetails = $this->getBasicOrderDetails($db, $orderId);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/payment_proof_viewer.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Obtener detalles del comprobante de pago
 */
private function getPaymentProofDetails($db, $orderId) {
    try {
        $query = "SELECT pc.*, o.customer_name, o.total_amount, o.created_at as order_date,
                         u.username as customer_username, u.email as customer_email
                  FROM payment_confirmations pc
                  LEFT JOIN orders o ON pc.order_id = o.id
                  LEFT JOIN users u ON o.user_id = u.id
                  WHERE pc.order_id = :order_id
                  ORDER BY pc.uploaded_at DESC
                  LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo comprobante de pago: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener detalles básicos de la orden
 */
private function getBasicOrderDetails($db, $orderId) {
    try {
        $query = "SELECT o.*, u.username as customer_username, u.email as customer_email,
                         e.username as employee_username, e.first_name as employee_first_name,
                         e.last_name as employee_last_name
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :order_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo detalles básicos de orden: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener detalles completos de la orden
 */
private function getCompleteOrderDetails($db, $orderId) {
    try {
        $query = "SELECT o.*, u.username as customer_username, u.email as customer_email,
                         u.phone as customer_personal_phone, u.first_name as customer_first_name,
                         u.last_name as customer_last_name,
                         e.username as employee_username, e.first_name as employee_first_name,
                         e.last_name as employee_last_name, e.email as employee_email
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  WHERE o.id = :order_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo detalles completos de orden: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener items de la orden con detalles
 */
private function getOrderItemsDetails($db, $orderId) {
    try {
        $query = "SELECT od.*, p.name as product_name, p.description as product_description,
                         p.image as product_image, c.name as category_name,
                         (SELECT pi.image_path FROM product_images pi 
                          WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image
                  FROM order_details od
                  LEFT JOIN products p ON od.product_id = p.id
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE od.order_id = :order_id
                  ORDER BY od.id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo items de orden: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener información de pago
 */
private function getPaymentInformation($db, $orderId) {
    try {
        $query = "SELECT pc.*, 
                         v.username as verified_by_username,
                         v.first_name as verified_by_first_name,
                         v.last_name as verified_by_last_name
                  FROM payment_confirmations pc
                  LEFT JOIN users v ON pc.verified_by = v.id
                  WHERE pc.order_id = :order_id
                  ORDER BY pc.uploaded_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo información de pago: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener información del empleado asignado
 */
private function getAssignedEmployeeInfo($db, $employeeId) {
    if (!$employeeId) return null;
    
    try {
        $query = "SELECT u.*, est.total_sales_assisted, est.successful_sales, est.customer_rating
                  FROM users u
                  LEFT JOIN employee_sales_tracking est ON u.id = est.employee_id
                  WHERE u.id = :employee_id AND u.role = 'employee'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':employee_id' => $employeeId]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo info del empleado: " . $e->getMessage());
        return null;
    }
}

/**
 * Obtener historial completo de la orden
 */
private function getCompleteOrderHistory($db, $orderId) {
    try {
        $query = "SELECT oh.*, u.username, u.first_name, u.last_name,
                         CASE 
                             WHEN oh.user_type = 'admin' THEN 'Administrador'
                             WHEN oh.user_type = 'employee' THEN 'Empleado'
                             WHEN oh.user_type = 'customer' THEN 'Cliente'
                             ELSE 'Sistema'
                         END as user_type_display
                  FROM order_history oh
                  LEFT JOIN users u ON oh.user_id = u.id
                  WHERE oh.order_id = :order_id
                  ORDER BY oh.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo historial completo: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener archivos adjuntos de la orden
 */
private function getOrderAttachments($db, $orderId) {
    try {
        $query = "SELECT oa.*, u.username as uploaded_by_username,
                         u.first_name as uploaded_by_first_name,
                         u.last_name as uploaded_by_last_name
                  FROM order_attachments oa
                  LEFT JOIN users u ON oa.uploaded_by = u.id
                  WHERE oa.order_id = :order_id
                  ORDER BY oa.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo archivos adjuntos: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener historial de chat de la orden
 */
private function getOrderChatHistory($db, $orderId) {
    try {
        $query = "SELECT oc.*, u.username, u.first_name, u.last_name,
                         CASE 
                             WHEN oc.sender_type = 'admin' THEN 'Administrador'
                             WHEN oc.sender_type = 'employee' THEN 'Empleado'
                             WHEN oc.sender_type = 'customer' THEN 'Cliente'
                             ELSE 'Sistema'
                         END as sender_type_display
                  FROM order_chat oc
                  LEFT JOIN users u ON oc.sender_id = u.id
                  WHERE oc.order_id = :order_id
                  ORDER BY oc.created_at ASC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':order_id' => $orderId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo historial de chat: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener ventas para el reporte
 */
private function getSalesForReport($db, $startDate, $endDate) {
    try {
        $query = "SELECT o.*, u.username as customer_username,
                         e.username as employee_name,
                         pc.status as payment_status
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN users e ON o.assigned_employee_id = e.id
                  LEFT JOIN payment_confirmations pc ON o.id = pc.order_id
                  WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
                  ORDER BY o.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo ventas para reporte: " . $e->getMessage());
        return [];
    }
}

/**
 * Visor de detalles de órdenes
 */
public function orderDetailsViewer() {
    if (!$this->checkAdminAccess()) return;

    $orderId = $_GET['order_id'] ?? 0;
    if (!$orderId) {
        setWarningMessage('ID de orden no válido');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener detalles completos de la orden
    $orderData = $this->getCompleteOrderDetails($db, $orderId);
    
    if (!$orderData) {
        setWarningMessage('Orden no encontrada');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    // Obtener productos de la orden
    $orderItems = $this->getOrderItemsDetails($db, $orderId);
    
    // Obtener información de pago
    $paymentInfo = $this->getPaymentInformation($db, $orderId);
    
    // Obtener empleado asignado
    $assignedEmployee = $this->getAssignedEmployeeInfo($db, $orderData['assigned_employee_id']);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/order_details_viewer.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Visor de historial de órdenes
 */
public function orderHistoryViewer() {
    if (!$this->checkAdminAccess()) return;

    $orderId = $_GET['order_id'] ?? 0;
    if (!$orderId) {
        setWarningMessage('ID de orden no válido');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener información básica de la orden
    $orderInfo = $this->getBasicOrderDetails($db, $orderId);
    
    if (!$orderInfo) {
        setWarningMessage('Orden no encontrada');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    // Obtener historial completo
    $orderHistory = $this->getCompleteOrderHistory($db, $orderId);
    
    // Obtener archivos adjuntos
    $attachments = $this->getOrderAttachments($db, $orderId);
    
    // Obtener chat de la orden
    $chatMessages = $this->getOrderChatHistory($db, $orderId);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/order_history_viewer.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}


/**
 * Procesa la verificación de pagos (aprobar/rechazar)
 */
public function processPaymentVerification() {
    if (!$this->checkAdminAccess()) return;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        setWarningMessage('Método no permitido');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    $adminId = $_SESSION['user_id'];

    $database = new Database();
    $db = $database->getConnection();

    try {
        if ($action === 'approve') {
            $this->approvePayment($db, $orderId, $adminId);
        } elseif ($action === 'reject') {
            $rejectionReason = $_POST['rejection_reason'] ?? '';
            $evidenceFiles = $_FILES['evidence'] ?? [];
            
            if (empty($rejectionReason)) {
                setWarningMessage('Debe proporcionar una razón para el rechazo del pago');
                redirect('index.php?controller=admin&action=salesManagement');
                return;
            }
            
            $this->rejectPayment($db, $orderId, $adminId, $rejectionReason, $evidenceFiles);
        }
    } catch (Exception $e) {
        setWarningMessage('Error procesando verificación: ' . $e->getMessage());
    }

    redirect('index.php?controller=admin&action=salesManagement');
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
    if (!isLoggedIn() || !isAdmin()) {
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
    if (!isLoggedIn() || !isAdmin()) {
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
 * Ejecutar verificaciones de notificaciones manualmente
 */
public function runNotificationChecks() {
    if (!isLoggedIn() || !isAdmin()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }
    
    require_once 'utils/notification_functions_simple.php';
    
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
 * Aprueba pago desde notificación (AJAX)
 */
public function approvePayment() {
    header('Content-Type: application/json');
    if (!isLoggedIn() || !isAdmin()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }

    $orderId = $_POST['order_id'] ?? null;
    if (!$orderId) {
        echo json_encode(['success' => false, 'message' => 'ID de orden requerido']);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que existe el comprobante
        $checkQuery = "SELECT id FROM payment_confirmations WHERE order_id = :order_id";
        $stmt = $db->prepare($checkQuery);
        $stmt->execute([':order_id' => $orderId]);
        if (!$stmt->fetch()) {
            throw new Exception('No se encontró comprobante de pago para esta orden');
        }

        // Aprobar el pago
        $updatePayment = "UPDATE payment_confirmations 
                         SET status = 'verified', verified_by = :admin_id, verified_at = NOW() 
                         WHERE order_id = :order_id";
        $stmt = $db->prepare($updatePayment);
        $stmt->execute([':admin_id' => getUserId(), ':order_id' => $orderId]);

        // Obtener estado actual y empleado asignado
        $orderQuery = "SELECT assigned_employee_id, status FROM orders WHERE id = :order_id";
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        $newStatus = 'paid';
        if ($order && $order['assigned_employee_id']) {
            $newStatus = 'ready';
        }

        // Actualizar estado de la orden
        $updateOrder = "UPDATE orders SET status = :new_status, paid_at = NOW(), updated_at = NOW() WHERE id = :order_id";
        $stmt = $db->prepare($updateOrder);
        $stmt->execute([':new_status' => $newStatus, ':order_id' => $orderId]);

        // Registrar en historial
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes, created_at)
                        VALUES (:order_id, :admin_id, 'admin', :new_status, :notes, NOW())";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':admin_id' => getUserId(),
            ':new_status' => $newStatus,
            ':notes' => "✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción."
        ]);

        $db->commit();

        // Obtener datos completos de la orden antes de generar el recibo
        $orderDataQuery = "SELECT o.*, u.email as customer_email, u.phone as customer_phone
                          FROM orders o
                          LEFT JOIN users u ON o.user_id = u.id
                          WHERE o.id = :order_id";
        $stmt = $db->prepare($orderDataQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Notificar aprobación y enviar recibo
        if ($orderData) {
            $this->generateAndSendReceipt($orderData);
        }

        logActivity('Pago Aprobado - Pedido Desbloqueado', "Pago aprobado para orden #{$orderId}. Estado: {$newStatus}");

        echo json_encode(['success' => true, 'message' => 'Pago aprobado correctamente. El pedido ha sido desbloqueado.']);

    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al aprobar pago: ' . $e->getMessage()]);
    }
}

/**
 * Asigna un empleado a una orden desde admin (CON BLOQUEO POR PAGO RECHAZADO)
 */
public function assignEmployeeToOrder() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $employeeId = $_POST['employee_id'] ?? 0;
    $adminId = getUserId();

    // 🔒 VALIDACIÓN CRÍTICA: Verificar si hay pago rechazado
    if (hasRejectedPayment($orderId)) {
        $rejectionReason = getLastRejectionReason($orderId);
        setWarningMessage('❌ No se puede asignar empleado. Este pedido tiene un pago RECHAZADO y está bloqueado. 
                          El cliente debe subir un nuevo comprobante de pago válido antes de continuar.
                          Motivo del rechazo: ' . ($rejectionReason ?? 'No especificado'));
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que la orden existe
        $orderQuery = "SELECT o.*, pc.status as payment_status
                      FROM orders o
                      LEFT JOIN payment_confirmations pc ON o.id = pc.order_id
                      WHERE o.id = :order_id";
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no encontrada');
        }

        // Verificar que el empleado existe y está activo
        $employeeQuery = "SELECT id, username FROM users 
                         WHERE id = :employee_id AND role = 'employee' AND status = 'active'";
        $stmt = $db->prepare($employeeQuery);
        $stmt->execute([':employee_id' => $employeeId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$employee) {
            throw new Exception('Empleado no válido');
        }

        // Determinar el nuevo estado
        $newStatus = 'assigned';
        if ($order['payment_status'] === 'verified') {
            $newStatus = 'ready'; // Pago verificado + Empleado = Listo
        }

        // Asignar empleado
        $assignQuery = "UPDATE orders 
                       SET assigned_employee_id = :employee_id,
                           status = :new_status,
                           assigned_at = NOW()
                       WHERE id = :order_id";
        $stmt = $db->prepare($assignQuery);
        $stmt->execute([
            ':employee_id' => $employeeId, 
            ':new_status' => $newStatus,
            ':order_id' => $orderId
        ]);

        // Registrar en historial
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes, created_at)
                        VALUES (:order_id, :admin_id, 'admin', :new_status, :notes, NOW())";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':admin_id' => $adminId,
            ':new_status' => $newStatus,
            ':notes' => "Empleado asignado por administrador: " . $employee['username']
        ]);

        $db->commit();

        $message = ($newStatus === 'ready') 
            ? "✅ Empleado asignado exitosamente. La orden está lista para iniciar diseño."
            : "✅ Empleado asignado exitosamente. Esperando verificación de pago.";
            
        setSuccessMessage($message);
        logActivity('Empleado Asignado', "Empleado {$employee['username']} asignado a orden #{$orderId}");

    } catch (Exception $e) {
        $db->rollback();
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=admin&action=salesManagement');
}

/**
 * Rechaza un pago con evidencias y BLOQUEA COMPLETAMENTE EL PEDIDO
 */
private function rejectPayment($db, $orderId, $adminId, $rejectionReason, $evidenceFiles) {
    try {
        $db->beginTransaction();

        // Procesar archivos de evidencia
        $evidencePaths = $this->handleEvidenceUpload($evidenceFiles, $orderId);

        // Actualizar estado del comprobante de pago
        $updateQuery = "UPDATE payment_confirmations 
                       SET status = 'rejected', 
                           verified_by = :admin_id, 
                           verified_at = NOW(),
                           admin_notes = :rejection_reason
                       WHERE order_id = :order_id";
        
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([
            ':admin_id' => $adminId,
            ':order_id' => $orderId,
            ':rejection_reason' => $rejectionReason
        ]);

        // 🔒 BLOQUEAR PEDIDO: Cambiar estado a un estado de bloqueo si no está ya bloqueado
        $orderUpdateQuery = "UPDATE orders 
                            SET status = CASE 
                                WHEN status IN ('designing', 'manufacturing', 'finished', 'shipped') 
                                THEN status  -- Mantener fase actual pero se bloqueará por hasRejectedPayment()
                                ELSE 'pending'  -- Volver a pendiente si está en estados iniciales
                            END,
                            updated_at = NOW()
                            WHERE id = :order_id";
        
        $stmt = $db->prepare($orderUpdateQuery);
        $stmt->execute([':order_id' => $orderId]);

        // Registrar evidencias si las hay
        if (!empty($evidencePaths)) {
            foreach ($evidencePaths as $evidencePath) {
                $evidenceQuery = "INSERT INTO order_attachments 
                                 (order_id, uploaded_by, file_name, file_path, file_size, file_type, attachment_type, description)
                                 VALUES (:order_id, :admin_id, :file_name, :file_path, 0, 'image', 'evidence', 'Evidencia de rechazo de pago')";
                
                $stmt = $db->prepare($evidenceQuery);
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':admin_id' => $adminId,
                    ':file_name' => basename($evidencePath),
                    ':file_path' => $evidencePath
                ]);
            }
        }

        // Registrar en historial con mensaje de bloqueo
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes, created_at)
                        VALUES (:order_id, :admin_id, 'admin', 'payment_rejected', :rejection_reason, NOW())";
        
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([
            ':order_id' => $orderId, 
            ':admin_id' => $adminId, 
            ':rejection_reason' => "🚫 PAGO RECHAZADO - PEDIDO BLOQUEADO\n\nMotivo: {$rejectionReason}\n\n⚠️ Este pedido queda completamente bloqueado hasta que se apruebe un nuevo comprobante de pago válido."
        ]);

        $db->commit();

        // Notificar al cliente sobre el rechazo
        $this->notifyPaymentRejection($orderId, $rejectionReason);

        setWarningMessage('🚫 Pago RECHAZADO y pedido BLOQUEADO. El cliente ha sido notificado y debe subir un nuevo comprobante válido. Todas las operaciones del pedido quedan suspendidas hasta nueva aprobación.');
        logActivity('Pago Rechazado - Pedido Bloqueado', "Pago rechazado para orden #{$orderId}. PEDIDO COMPLETAMENTE BLOQUEADO. Razón: {$rejectionReason}");

    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Ver reportes de proceso disponibles
 */
public function processReports() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener todos los reportes generados
        $reportsQuery = "SELECT opr.*, o.customer_name, o.total_amount, o.status,
                               e.first_name as employee_first_name, e.last_name as employee_last_name,
                               e.username as employee_username
                        FROM order_process_reports opr
                        JOIN orders o ON opr.order_id = o.id
                        LEFT JOIN users e ON opr.generated_by = e.id
                        ORDER BY opr.generated_at DESC";
        
        $stmt = $db->prepare($reportsQuery);
        $stmt->execute();
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Estadísticas de reportes
        $statsQuery = "SELECT 
                         COUNT(*) as total_reports,
                         COUNT(CASE WHEN DATE(generated_at) = CURDATE() THEN 1 END) as today_reports,
                         COUNT(CASE WHEN generated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as week_reports,
                         COUNT(CASE WHEN generated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as month_reports
                       FROM order_process_reports";
        $stmt = $db->prepare($statsQuery);
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        include 'views/admin/process_reports.php';

    } catch (Exception $e) {
        error_log("Error cargando reportes: " . $e->getMessage());
        setWarningMessage('Error cargando los reportes.');
        redirect('index.php?controller=admin&action=dashboard');
    }
}

/**
 * Descargar reporte desde admin
 */
public function downloadProcessReport() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $orderId = $_GET['order_id'] ?? 0;

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que existe el reporte
        $reportQuery = "SELECT * FROM order_process_reports WHERE order_id = :order_id";
        $stmt = $db->prepare($reportQuery);
        $stmt->execute([':order_id' => $orderId]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            setWarningMessage('Reporte no encontrado.');
            redirect('index.php?controller=admin&action=processReports');
            return;
        }

        // Verificar que existe el archivo
        if (file_exists($report['report_path'])) {
            // Configurar headers para descarga
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="reporte_proceso_orden_' . str_pad($orderId, 5, '0', STR_PAD_LEFT) . '.pdf"');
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

    redirect('index.php?controller=admin&action=processReports');
}

/**
 * Regenerar reporte de proceso
 */
public function regenerateProcessReport() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;
    $adminId = getUserId();

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar que la orden existe y está completada
        $orderQuery = "SELECT * FROM orders WHERE id = :order_id AND status = 'delivered'";
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Orden no encontrada o no está completada.');
        }

        // Usar el mismo método que el empleado para generar el reporte
        require_once 'controllers/EmployeeController.php';
        $employeeController = new EmployeeController();
        
        // Usar reflection para acceder al método privado
        $reflection = new ReflectionClass($employeeController);
        $method = $reflection->getMethod('generateProcessReport');
        $method->setAccessible(true);
        
        $reportPath = $method->invoke($employeeController, $orderId, $adminId, $db);

        // Actualizar o insertar en la base de datos
        $updateQuery = "INSERT INTO order_process_reports (order_id, generated_by, report_path) 
                       VALUES (:order_id, :generated_by, :report_path)
                       ON DUPLICATE KEY UPDATE 
                       generated_by = VALUES(generated_by), 
                       report_path = VALUES(report_path), 
                       generated_at = NOW()";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([
            ':order_id' => $orderId,
            ':generated_by' => $adminId,
            ':report_path' => $reportPath
        ]);

        setSuccessMessage('Reporte regenerado exitosamente.');
        logActivity('Reporte Regenerado', "Reporte de proceso regenerado para orden #{$orderId}");

    } catch (Exception $e) {
        error_log("Error regenerando reporte: " . $e->getMessage());
        setWarningMessage('Error: ' . $e->getMessage());
    }

    redirect('index.php?controller=admin&action=processReports');
}

/**
 * Eliminar reporte de proceso
 */
public function deleteProcessReport() {
    if (!isLoggedIn() || !isAdmin()) {
        setWarningMessage('Acceso denegado.');
        redirect('index.php');
        return;
    }

    $orderId = $_POST['order_id'] ?? 0;

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información del reporte
        $reportQuery = "SELECT * FROM order_process_reports WHERE order_id = :order_id";
        $stmt = $db->prepare($reportQuery);
        $stmt->execute([':order_id' => $orderId]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($report) {
            // Eliminar archivo físico
            if (file_exists($report['report_path'])) {
                unlink($report['report_path']);
            }

            // Eliminar registro de base de datos
            $deleteQuery = "DELETE FROM order_process_reports WHERE order_id = :order_id";
            $stmt = $db->prepare($deleteQuery);
            $stmt->execute([':order_id' => $orderId]);

            setSuccessMessage('Reporte eliminado exitosamente.');
            logActivity('Reporte Eliminado', "Reporte de proceso eliminado para orden #{$orderId}");
        } else {
            setWarningMessage('Reporte no encontrado.');
        }

    } catch (Exception $e) {
        error_log("Error eliminando reporte: " . $e->getMessage());
        setWarningMessage('Error eliminando el reporte.');
    }

    redirect('index.php?controller=admin&action=processReports');
}

/**
 * Página de gestión de reseñas (NUEVA)
 * URL: index.php?controller=admin&action=manageReviews
 */
public function manageReviews() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // Paginación
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Obtener total de reseñas pendientes
    $countQuery = "SELECT COUNT(*) as total FROM reviews WHERE approved = 0";
    $stmt = $db->prepare($countQuery);
    $stmt->execute();
    $totalPending = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = max(1, ceil($totalPending / $limit));
    $currentPage = $page;

    // Obtener reseñas pendientes de aprobación (paginadas)
    $pendingQuery = "SELECT r.*, u.first_name, u.last_name, u.username, p.name as product_name
                     FROM reviews r
                     JOIN users u ON r.user_id = u.id
                     JOIN products p ON r.product_id = p.id
                     WHERE r.approved = 0
                     ORDER BY r.created_at DESC
                     LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($pendingQuery);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/manage_reviews.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}



/**
 * Aprobar reseña (Solo Admin)
 */
public function approveReview() {
    header('Content-Type: application/json');
    
    if (!isLoggedIn() || !isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }

    // Verificación desde DB
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || $user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Sin permisos de administrador']);
        return;
    }

    $reviewId = $_POST['review_id'] ?? null;
    $notes = trim($_POST['notes'] ?? '');

    if (!$reviewId) {
        echo json_encode(['success' => false, 'message' => 'ID de reseña requerido']);
        return;
    }

    try {
        // Actualizar estado de la reseña
        $stmt = $db->prepare("UPDATE reviews SET approved = 1, updated_at = NOW() WHERE id = ?");
        $success = $stmt->execute([$reviewId]);

        if ($success) {
            // Registrar acción en logs
            $stmt = $db->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, 'Review Aprobado', ?, NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], "Reseña ID: $reviewId aprobada"]);

            echo json_encode(['success' => true, 'message' => 'Reseña aprobada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al aprobar la reseña']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

/**
 * Rechazar reseña (Solo Admin)
 */
public function rejectReview() {
    header('Content-Type: application/json');
    
    if (!isLoggedIn() || !isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }

    // Verificación desde DB
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || $user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Sin permisos de administrador']);
        return;
    }

    $reviewId = $_POST['review_id'] ?? null;
    $reason = trim($_POST['reason'] ?? '');

    if (!$reviewId || !$reason) {
        echo json_encode(['success' => false, 'message' => 'ID de reseña y razón son requeridos']);
        return;
    }

    try {
        // Actualizar estado de la reseña
        $stmt = $db->prepare("UPDATE reviews SET approved = -1, updated_at = NOW() WHERE id = ?");
        $success = $stmt->execute([$reviewId]);

        if ($success) {
            // Registrar acción en logs
            $stmt = $db->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, 'Review Rechazado', ?, NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], "Reseña ID: $reviewId rechazada. Razón: $reason"]);

            echo json_encode(['success' => true, 'message' => 'Reseña rechazada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al rechazar la reseña']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

/**
 * Genera y envía recibo en PDF al cliente
 */
private function generateAndSendReceipt($orderData) {
    try {
        // Obtener detalles completos de la orden
        $database = new Database();
        $db = $database->getConnection();
        
        $detailsQuery = "SELECT od.*, p.name as product_name 
                        FROM order_details od
                        LEFT JOIN products p ON od.product_id = p.id
                        WHERE od.order_id = :order_id";
        
        $stmt = $db->prepare($detailsQuery);
        $stmt->execute([':order_id' => $orderData['id']]);
        $orderDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generar PDF del recibo
        $pdfPath = $this->generateReceiptPDF($orderData, $orderDetails);
        
        // Enviar por email al cliente
        $this->sendReceiptEmail($orderData, $pdfPath);

    } catch (Exception $e) {
        error_log("Error generando recibo: " . $e->getMessage());
        // No lanzar excepción para no interrumpir el proceso de aprobación
    }
}

/**
 * Genera el PDF del recibo
 */
private function generateReceiptPDF($orderData, $orderDetails) {
    // Crear directorio si no existe
    $receiptDir = 'public/uploads/receipts/';
    if (!is_dir($receiptDir)) {
        mkdir($receiptDir, 0755, true);
    }

    $filename = "recibo_" . str_pad($orderData['id'], 8, '0', STR_PAD_LEFT) . "_" . date('Ymd') . ".pdf";
    $filepath = $receiptDir . $filename;

    // Generar contenido HTML del recibo
    $html = $this->generateReceiptHTML($orderData, $orderDetails);

    // Aquí podrías usar una librería como TCPDF o mPDF
    // Por simplicidad, voy a mostrar cómo generar un HTML que se puede convertir a PDF
    
    // Crear archivo HTML temporal
    $htmlFile = $receiptDir . "temp_" . $orderData['id'] . ".html";
    file_put_contents($htmlFile, $html);

    // Simular generación de PDF (en producción usar una librería real)
    // copy($htmlFile, $filepath);
    
    return $filepath;
}

/**
 * Genera el HTML del recibo
 */
private function generateReceiptHTML($orderData, $orderDetails) {
    $subtotal = $orderData['subtotal'];
    $shipping = $orderData['shipping_cost'];
    $discount = $orderData['discount_amount'];
    $total = $orderData['total_amount'];

    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Recibo de Compra - HandHeldHearts</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
            .header { text-align: center; border-bottom: 2px solid #9b4dca; padding-bottom: 20px; margin-bottom: 30px; }
            .company-name { color: #9b4dca; font-size: 28px; font-weight: bold; margin: 0; }
            .receipt-title { color: #666; font-size: 18px; margin: 10px 0; }
            .order-info { display: flex; justify-content: space-between; margin-bottom: 30px; }
            .info-section { width: 48%; }
            .info-title { color: #9b4dca; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
            .products-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .products-table th, .products-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
            .products-table th { background-color: #f8f9fa; color: #9b4dca; font-weight: bold; }
            .totals-section { margin-top: 30px; text-align: right; }
            .total-row { display: flex; justify-content: space-between; margin: 8px 0; padding: 5px 0; }
            .total-final { font-size: 18px; font-weight: bold; color: #9b4dca; border-top: 2px solid #9b4dca; padding-top: 10px; }
            .footer { margin-top: 40px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #eee; padding-top: 20px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1 class="company-name">HandHeldHearts</h1>
            <p class="receipt-title">Recibo de Compra</p>
            <p>Fecha: ' . date('d/m/Y H:i') . '</p>
        </div>

        <div class="order-info">
            <div class="info-section">
                <div class="info-title">Información del Pedido</div>
                <p><strong>Número de Orden:</strong> #' . str_pad($orderData['id'], 8, '0', STR_PAD_LEFT) . '</p>
                <p><strong>Fecha del Pedido:</strong> ' . date('d/m/Y H:i', strtotime($orderData['created_at'])) . '</p>
                <p><strong>Estado:</strong> Pago Verificado</p>
            </div>
            
            <div class="info-section">
                <div class="info-title">Información del Cliente</div>
                <p><strong>Nombre:</strong> ' . htmlspecialchars($orderData['customer_name']) . '</p>
                <p><strong>Teléfono:</strong> ' . htmlspecialchars($orderData['customer_phone']) . '</p>
                <p><strong>Dirección:</strong> ' . htmlspecialchars($orderData['shipping_address']) . '</p>
                <p><strong>Ciudad:</strong> ' . htmlspecialchars($orderData['municipality'] . ', ' . $orderData['department']) . '</p>
            </div>
        </div>

        <div class="products-section">
            <div class="info-title">Productos Adquiridos</div>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>';

    foreach ($orderDetails as $detail) {
        $html .= '
                    <tr>
                        <td>' . htmlspecialchars($detail['product_name']) . '</td>
                        <td>' . $detail['quantity'] . '</td>
                        <td>$' . number_format($detail['price'], 0) . '</td>
                        <td>$' . number_format($detail['price'] * $detail['quantity'], 0) . '</td>
                    </tr>';
    }

    $html .= '
                </tbody>
            </table>
        </div>

        <div class="totals-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>$' . number_format($subtotal, 0) . '</span>
            </div>';
    
    if ($discount > 0) {
        $html .= '
            <div class="total-row">
                <span>Descuento:</span>
                <span>-$' . number_format($discount, 0) . '</span>
            </div>';
    }
    
    if ($shipping > 0) {
        $html .= '
            <div class="total-row">
                <span>Envío:</span>
                <span>$' . number_format($shipping, 0) . '</span>
            </div>';
    }

    $html .= '
            <div class="total-row total-final">
                <span>TOTAL:</span>
                <span>$' . number_format($total, 0) . '</span>
            </div>
        </div>

        <div class="footer">
            <p><strong>¡Gracias por tu compra!</strong></p>
            <p>HandHeldHearts - Lleva un pedacito de corazón contigo</p>
            <p>Para cualquier consulta, contáctanos: info@handhelhearts.com | WhatsApp: +57 300 XXXXXXX</p>
        </div>
    </body>
    </html>';

    return $html;
}

/**
 * Obtiene ventas con detalles completos
 */
private function getSalesWithDetails($db, $status, $startDate, $endDate, $search, $employeeId) {
    $conditions = ["DATE(o.created_at) BETWEEN :start_date AND :end_date"];
    $params = [':start_date' => $startDate, ':end_date' => $endDate];

    if ($status !== 'all') {
        $conditions[] = "o.status = :status";
        $params[':status'] = $status;
    }

    if (!empty($search)) {
        $conditions[] = "(o.customer_name LIKE :search OR o.id LIKE :search2)";
        $params[':search'] = "%{$search}%";
        $params[':search2'] = "%{$search}%";
    }

    if ($employeeId !== 'all') {
        $conditions[] = "o.assigned_employee_id = :employee_id";
        $params[':employee_id'] = $employeeId;
    }

    $whereClause = "WHERE " . implode(" AND ", $conditions);

    $query = "SELECT o.*,
                     u.username as customer_username,
                     e.username as employee_name,
                     pc.status as payment_status,
                     pc.payment_image,
                     pc.uploaded_at as payment_uploaded_at
              FROM orders o
              LEFT JOIN users u ON o.user_id = u.id
              LEFT JOIN users e ON o.assigned_employee_id = e.id
              LEFT JOIN payment_confirmations pc ON o.id = pc.order_id
              {$whereClause}
              ORDER BY o.created_at DESC";

    // DEBUG
    error_log("SQL Query: " . $query);
    error_log("Params: " . json_encode($params));

    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Rows returned: " . count($results));
        if (count($results) > 0) {
            error_log("First row sample: " . json_encode($results[0]));
        }
        return $results;
    } catch (PDOException $e) {
        error_log("ERROR in getSalesWithDetails: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene estadísticas de ventas
 */
private function getSalesStatistics($db, $startDate, $endDate) {
    $query = "SELECT 
                COUNT(*) as total_orders,
                SUM(total_amount) as total_revenue,
                AVG(total_amount) as average_order,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_orders,
                COUNT(CASE WHEN status IN ('designing', 'manufacturing', 'finished') THEN 1 END) as in_process,
                COUNT(CASE WHEN status = 'delivered' THEN 1 END) as completed_orders
              FROM orders 
              WHERE DATE(created_at) BETWEEN :start_date AND :end_date";

    $stmt = $db->prepare($query);
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Obtiene empleados activos
 */
private function getActiveEmployees($db) {
    $query = "SELECT id, first_name, last_name, username 
              FROM users 
              WHERE role = 'employee' AND status = 'active'
              ORDER BY first_name, last_name";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene pagos pendientes de verificación
 */
private function getPendingPaymentVerifications($db) {
    $query = "SELECT o.*, pc.payment_image, pc.uploaded_at
              FROM orders o
              JOIN payment_confirmations pc ON o.id = pc.order_id
              WHERE o.status = 'pending' AND pc.status = 'pending'
              ORDER BY pc.uploaded_at ASC";

    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene datos para gráfico de ventas por estado
 */
private function getSalesByStatus($db, $startDate, $endDate) {
    $query = "SELECT
                status,
                COUNT(*) as order_count,
                COALESCE(SUM(total_amount), 0) as total_amount
              FROM orders
              WHERE DATE(created_at) BETWEEN :start_date AND :end_date
              GROUP BY status
              ORDER BY order_count DESC";

    $stmt = $db->prepare($query);
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene top productos más vendidos
 */
private function getTopProducts($db, $limit, $startDate, $endDate) {
    $query = "SELECT
                od.product_id,
                COALESCE(od.product_name, p.name, 'Producto Desconocido') as product_name,
                SUM(od.quantity) as total_quantity,
                COALESCE(SUM(od.quantity * od.price), 0) as total_sales,
                COUNT(DISTINCT od.order_id) as order_count
              FROM order_details od
              LEFT JOIN orders o ON od.order_id = o.id
              LEFT JOIN products p ON od.product_id = p.id
              WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
              GROUP BY od.product_id, product_name
              ORDER BY total_quantity DESC
              LIMIT :limit";

    $stmt = $db->prepare($query);
    $stmt->bindValue(':start_date', $startDate, PDO::PARAM_STR);
    $stmt->bindValue(':end_date', $endDate, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene ventas por empleado
 */
private function getSalesByEmployee($db, $startDate, $endDate) {
    $query = "SELECT
                u.id as employee_id,
                u.username as employee_name,
                COUNT(DISTINCT o.id) as total_orders,
                COALESCE(SUM(o.total_amount), 0) as total_sales,
                COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders
              FROM orders o
              LEFT JOIN users u ON o.assigned_employee_id = u.id
              WHERE o.assigned_employee_id IS NOT NULL
                AND DATE(o.created_at) BETWEEN :start_date AND :end_date
              GROUP BY u.id, u.username
              ORDER BY total_sales DESC";

    $stmt = $db->prepare($query);
    $stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene ventas diarias para gráfico de tendencia
 */
private function getDailySales($db, $days) {
    $query = "SELECT
                DATE(created_at) as sale_date,
                COUNT(*) as order_count,
                COALESCE(SUM(total_amount), 0) as daily_total
              FROM orders
              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
              GROUP BY DATE(created_at)
              ORDER BY sale_date ASC";

    $stmt = $db->prepare($query);
    $stmt->bindValue(':days', $days, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Maneja la subida de archivos de evidencia
 */
private function handleEvidenceUpload($evidenceFiles, $orderId) {
    $evidencePaths = [];
    
    if (empty($evidenceFiles['name'][0])) {
        return $evidencePaths;
    }

    $uploadDir = 'public/uploads/evidence/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    for ($i = 0; $i < count($evidenceFiles['name']); $i++) {
        if ($evidenceFiles['error'][$i] === UPLOAD_ERR_OK) {
            $filename = 'evidence_order_' . $orderId . '_' . $i . '_' . uniqid() . '.jpg';
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($evidenceFiles['tmp_name'][$i], $filepath)) {
                $evidencePaths[] = $filepath;
            }
        }
    }

    return $evidencePaths;
}

/**
 * Notifica al cliente sobre el rechazo del pago
 */
private function notifyPaymentRejection($orderId, $rejectionReason) {
    // Aquí implementarías el envío de email/notificación al cliente
    // Por ahora solo registramos la actividad
    logActivity('Notificación Rechazo Pago', "Cliente notificado sobre rechazo de pago para orden #{$orderId}");
}

/**
 * Envía el recibo por email
 */
private function sendReceiptEmail($orderData, $pdfPath) {
    // Aquí implementarías el envío del email con el PDF adjunto
    // Por ahora solo registramos la actividad
    logActivity('Recibo Enviado', "Recibo enviado para orden #{$orderData['id']} a {$orderData['customer_email']}");
}

/**
 * Muestra la vista de gestión de productos con stock bajo
 */
public function lowStockProducts($db) {
    try {
        // Verificar que tenemos una conexión válida
        if (!$db) {
            throw new Exception("No hay conexión a la base de datos");
        }
        
        // Obtener filtros
        $categoryFilter = $_GET['category_filter'] ?? '';
        $urgencyFilter = $_GET['urgency_filter'] ?? '';
        
        // Obtener productos con stock bajo
        $lowStockProducts = $this->getLowStockProductsWithStats($db, $categoryFilter, $urgencyFilter);
        
        // Obtener categorías para el filtro
        $categories = $this->getAllCategories($db);
        
        // Calcular estadísticas generales
        $totalValueAtRisk = $this->calculateTotalValueAtRisk($lowStockProducts);
        $averageDaysOutOfStock = $this->calculateAverageDaysOutOfStock($lowStockProducts);
        
        // Cargar la vista
        require_once 'views/admin/low_stock_management.php';
        
    } catch (Exception $e) {
        error_log("Error en lowStockProducts: " . $e->getMessage());
        $_SESSION['error'] = "Error al cargar productos con stock bajo: " . $e->getMessage();
        header('Location: index.php?controller=Admin&action=manageCatalog');
        exit;
    }
}

/**
 * Actualizar stock de producto (acción rápida desde notificación)
 */
public function updateStock() {
    header('Content-Type: application/json');
    if (!isLoggedIn() || !isAdmin()) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        return;
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $newStock = (int)($_POST['new_stock'] ?? -1);

    if ($productId <= 0 || $newStock < 0) {
        echo json_encode(['success' => false, 'message' => 'Datos requeridos faltantes o inválidos']);
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener información actual del producto
        $stmt = $db->prepare("SELECT name, stock FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Producto no encontrado");
        }

        $oldStock = $product['stock'];

        // Actualizar stock
        $stmt = $db->prepare("UPDATE products SET stock = ?, updated_at = NOW() WHERE id = ?");
        $success = $stmt->execute([$newStock, $productId]);

        // Registrar en activity_logs
        if ($success) {
            $this->logStockActivity($db, $_SESSION['user_id'], 'Actualización de Stock Notificación',
                "Stock actualizado para '{$product['name']}' (ID: {$productId}): {$oldStock} → {$newStock}");
        }

        echo json_encode([
            'success' => $success,
            'message' => $success ? 'Stock actualizado correctamente' : 'Error al actualizar stock'
        ]);
    } catch (Exception $e) {
        error_log("Error en updateStock (notificación): " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

/**
 * Actualiza el stock de múltiples productos en lote
 */
public function bulkStockUpdate($db) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['error'] = "Método no permitido";
        header('Location: index.php?controller=Admin&action=lowStockProducts');
        exit;
    }
    
    try {
        if (!$db) {
            throw new Exception("No hay conexión a la base de datos");
        }
        
        $bulkStockAmount = (int)($_POST['bulk_stock_amount'] ?? 0);
        $selectedProducts = $_POST['selected_products'] ?? [];
        
        if ($bulkStockAmount <= 0) {
            throw new Exception("La cantidad debe ser mayor a 0");
        }
        
        if (empty($selectedProducts)) {
            throw new Exception("No se seleccionaron productos");
        }
        
        $db->beginTransaction();
        
        $updatedCount = 0;
        $productNames = [];
        
        foreach ($selectedProducts as $productId) {
            $productId = (int)$productId;
            if ($productId <= 0) continue;
            
            // Obtener stock actual y nombre
            $stmt = $db->prepare("SELECT name, stock FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                $newStock = $product['stock'] + $bulkStockAmount;
                
                // Actualizar stock
                $stmt = $db->prepare("
                    UPDATE products 
                    SET stock = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$newStock, $productId]);
                
                $productNames[] = $product['name'];
                $updatedCount++;
            }
        }
        
        // Registrar actividad
        $this->logStockActivity($db, $_SESSION['user_id'], 'Actualización Masiva de Stock',
            "Stock actualizado en lote: +{$bulkStockAmount} unidades para {$updatedCount} productos");
        
        $db->commit();
        
        $_SESSION['success'] = "Stock actualizado correctamente para {$updatedCount} productos";
        
    } catch (Exception $e) {
        if ($db) {
            $db->rollBack();
        }
        error_log("Error en bulkStockUpdate: " . $e->getMessage());
        $_SESSION['error'] = "Error en actualización masiva: " . $e->getMessage();
    }
    
    header('Location: index.php?controller=Admin&action=lowStockProducts');
    exit;
}

/**
 * Método AJAX para actualizar stock
 */
public function ajaxUpdateStock($db) {
    header('Content-Type: application/json');
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
    }
    
    try {
        if (!$db) {
            throw new Exception("No hay conexión a la base de datos");
        }
        
        $productId = (int)($_POST['product_id'] ?? 0);
        $newStock = (int)($_POST['new_stock'] ?? 0);
        
        if ($productId <= 0 || $newStock < 0) {
            throw new Exception("Datos inválidos");
        }
        
        // Actualizar stock
        $stmt = $db->prepare("
            UPDATE products 
            SET stock = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$newStock, $productId]);
        
        // Obtener información actualizada
        $stmt = $db->prepare("
            SELECT name, stock, min_stock, price 
            FROM products 
            WHERE id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Registrar actividad
        $this->logStockActivity($db, $_SESSION['user_id'], 'Actualización de Stock AJAX',
            "Stock actualizado para '{$product['name']}' a {$newStock} unidades");
        
        echo json_encode([
            'success' => true,
            'message' => 'Stock actualizado correctamente',
            'product' => $product
        ]);
        
    } catch (Exception $e) {
        error_log("Error en ajaxUpdateStock: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Método AJAX para obtener estadísticas de stock
 */
public function ajaxGetStockStats($db) {
    header('Content-Type: application/json');
    
    try {
        if (!$db) {
            throw new Exception("No hay conexión a la base de datos");
        }
        
        // Obtener estadísticas rápidas de stock
        $stmt = $db->query("
            SELECT 
                COUNT(CASE WHEN stock <= min_stock THEN 1 END) as low_stock,
                COUNT(CASE WHEN stock = 0 THEN 1 END) as out_of_stock,
                COUNT(*) as total_products,
                SUM(stock * price) as total_inventory_value
            FROM products 
            WHERE status = 'active'
        ");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);
        
    } catch (Exception $e) {
        error_log("Error en ajaxGetStockStats: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Obtiene productos con stock bajo incluyendo estadísticas de rendimiento
 */
private function getLowStockProductsWithStats($db, $categoryFilter = '', $urgencyFilter = '') {
    $query = "
        SELECT 
            p.*,
            c.name as category_name,
            
            -- Estadísticas de ventas (últimos 30 días)
            COALESCE(sales_stats.sales_last_30_days, 0) as sales_last_30_days,
            COALESCE(sales_stats.avg_daily_sales, 0) as avg_daily_sales,
            
            -- Estadísticas de reviews
            COALESCE(review_stats.avg_rating, 0) as avg_rating,
            COALESCE(review_stats.total_reviews, 0) as total_reviews,
            
            -- Cálculo de días sin stock (estimado)
            CASE 
                WHEN p.stock = 0 THEN DATEDIFF(NOW(), p.updated_at)
                ELSE 0 
            END as days_out_of_stock,
            
            -- Nivel de urgencia
            CASE 
                WHEN p.stock = 0 THEN 'critical'
                WHEN p.stock < p.min_stock THEN 'warning'
                ELSE 'normal'
            END as urgency_level,
            
            -- Stock recomendado basado en ventas
            GREATEST(
                p.min_stock,
                CEILING(COALESCE(sales_stats.avg_daily_sales, 0) * 7)
            ) as recommended_stock
            
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        
        -- Subconsulta para estadísticas de ventas
        LEFT JOIN (
            SELECT 
                od.product_id,
                COUNT(DISTINCT o.id) as sales_last_30_days,
                COUNT(DISTINCT o.id) / 30.0 as avg_daily_sales
            FROM order_details od
            JOIN orders o ON od.order_id = o.id
            WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND o.status IN ('delivered', 'shipped', 'finished')
            GROUP BY od.product_id
        ) sales_stats ON p.id = sales_stats.product_id
        
        -- Subconsulta para estadísticas de reviews
        LEFT JOIN (
            SELECT 
                product_id,
                AVG(rating) as avg_rating,
                COUNT(*) as total_reviews
            FROM reviews 
            WHERE approved = 1
            GROUP BY product_id
        ) review_stats ON p.id = review_stats.product_id
        
        WHERE p.stock <= p.min_stock 
            AND p.status = 'active'
    ";
    
    // Agregar filtros
    if (!empty($categoryFilter)) {
        $query .= " AND p.category_id = :category_filter";
    }
    
    if (!empty($urgencyFilter)) {
        if ($urgencyFilter === 'critical') {
            $query .= " AND p.stock = 0";
        } elseif ($urgencyFilter === 'warning') {
            $query .= " AND p.stock > 0 AND p.stock < p.min_stock";
        }
    }
    
    $query .= " ORDER BY 
        CASE 
            WHEN p.stock = 0 THEN 0 
            ELSE 1 
        END,
        COALESCE(sales_stats.avg_daily_sales, 0) DESC,
        p.price DESC
    ";
    
    $stmt = $db->prepare($query);
    
    if (!empty($categoryFilter)) {
        $stmt->bindParam(':category_filter', $categoryFilter, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Calcula el valor total en riesgo por productos sin stock
 */
private function calculateTotalValueAtRisk($lowStockProducts) {
    $totalValue = 0;
    foreach ($lowStockProducts as $product) {
        if ($product['stock'] == 0) {
            // Valor estimado basado en ventas promedio y precio
            $estimatedLoss = $product['avg_daily_sales'] * $product['price'] * 7; // 7 días
            $totalValue += $estimatedLoss;
        }
    }
    return $totalValue;
}

/**
 * Calcula el promedio de días sin stock
 */
private function calculateAverageDaysOutOfStock($lowStockProducts) {
    $outOfStockProducts = array_filter($lowStockProducts, function($p) {
        return $p['stock'] == 0;
    });
    
    if (empty($outOfStockProducts)) {
        return 0;
    }
    
    $totalDays = array_sum(array_column($outOfStockProducts, 'days_out_of_stock'));
    return round($totalDays / count($outOfStockProducts), 1);
}

/**
 * Obtiene todas las categorías para el filtro
 */
private function getAllCategories($db) {
    $stmt = $db->query("SELECT id, name FROM categories ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Registra actividad en el log del sistema
 */
private function logStockActivity($db, $userId, $action, $description) {
    try {
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        error_log("Error al registrar actividad: " . $e->getMessage());
    }
}

/**
 * Genera un reporte PDF completo de la orden
 */
public function generateOrderReport() {
    if (!$this->checkAdminAccess()) return;

    $orderId = $_GET['order_id'] ?? 0;
    if (!$orderId) {
        setWarningMessage('ID de orden no válido');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener toda la información necesaria
    $orderInfo = $this->getBasicOrderDetails($db, $orderId);

    if (!$orderInfo) {
        setWarningMessage('Orden no encontrada');
        redirect('index.php?controller=admin&action=salesManagement');
        return;
    }

    $orderHistory = $this->getCompleteOrderHistory($db, $orderId);
    $chatMessages = $this->getOrderChatHistory($db, $orderId);
    $orderItems = $this->getOrderItems($db, $orderId);
    $phaseEvidences = $this->getOrderPhaseEvidences($db, $orderId);
    $paymentInfo = $this->getPaymentVerificationInfo($db, $orderId);

    // Generar PDF
    require_once __DIR__ . '/../vendor/autoload.php';

    $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Configuración del documento
    $pdf->SetCreator('HandHeldHearts');
    $pdf->SetAuthor('Sistema HandHeldHearts');
    $pdf->SetTitle('Reporte de Orden #' . str_pad($orderId, 8, '0', STR_PAD_LEFT));
    $pdf->SetSubject('Reporte completo de producción y entrega');

    // Remover header y footer por defecto
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    // Configuración de página
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);
    $pdf->AddPage();

    // Fuentes
    $pdf->SetFont('helvetica', '', 10);

    // Generar contenido del PDF
    $html = $this->generatePDFContent($orderInfo, $orderHistory, $chatMessages, $orderItems, $phaseEvidences, $paymentInfo);

    $pdf->writeHTML($html, true, false, true, false, '');

    // Salida del PDF
    $filename = 'Reporte_Orden_' . str_pad($orderId, 8, '0', STR_PAD_LEFT) . '_' . date('Ymd_His') . '.pdf';
    $pdf->Output($filename, 'D');
    exit;
}

/**
 * Genera el contenido HTML para el PDF
 */
private function generatePDFContent($orderInfo, $orderHistory, $chatMessages, $orderItems, $phaseEvidences, $paymentInfo) {
    ob_start();

    $statusLabels = [
        'pending' => 'Pendiente',
        'assigned' => 'Asignado',
        'paid' => 'Pago Verificado',
        'ready' => 'Listo para Diseño',
        'designing' => 'En Diseño',
        'manufacturing' => 'En Producción',
        'finished' => 'Terminado',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado'
    ];

    ?>
    <style>
        h1 { color: #9b4dca; font-size: 24px; margin-bottom: 5px; }
        h2 { color: #9b4dca; font-size: 18px; margin-top: 15px; margin-bottom: 10px; border-bottom: 2px solid #9b4dca; padding-bottom: 5px; }
        h3 { color: #666; font-size: 14px; margin-top: 10px; margin-bottom: 5px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 15px; }
        th { background-color: #f0e6ff; color: #9b4dca; padding: 8px; text-align: left; font-weight: bold; border: 1px solid #ddd; }
        td { padding: 8px; border: 1px solid #ddd; }
        .info-box { background-color: #f9f9f9; padding: 10px; margin-bottom: 10px; border-left: 4px solid #9b4dca; }
        .phase-box { background-color: #f0f8ff; padding: 10px; margin-bottom: 10px; border-left: 4px solid #2196f3; }
        .chat-message { background-color: #fff; padding: 8px; margin-bottom: 5px; border-left: 3px solid #ccc; }
        .chat-employee { border-left-color: #9b4dca; }
        .chat-customer { border-left-color: #4caf50; }
        .header-logo { text-align: center; margin-bottom: 20px; }
        .footer { text-align: center; font-size: 9px; color: #999; margin-top: 20px; }
        .status-badge { padding: 3px 8px; border-radius: 3px; font-weight: bold; color: white; }
        .evidence-item { background-color: #f5f5f5; padding: 8px; margin-bottom: 5px; }
    </style>

    <!-- PORTADA -->
    <div class="header-logo">
        <h1>HAND HELD HEARTS</h1>
        <p style="font-size: 12px; color: #666;">Reporte Completo de Producción y Entrega</p>
        <p style="font-size: 16px; font-weight: bold; color: #9b4dca;">
            Orden #<?php echo str_pad($orderInfo['id'], 8, '0', STR_PAD_LEFT); ?>
        </p>
        <p style="font-size: 10px; color: #999;">
            Generado el <?php echo date('d/m/Y H:i:s'); ?>
        </p>
    </div>

    <hr style="border: 1px solid #9b4dca; margin: 20px 0;">

    <!-- INFORMACIÓN GENERAL -->
    <h2>Informacion General del Pedido</h2>
    <table>
        <tr>
            <th style="width: 30%;">Campo</th>
            <th>Información</th>
        </tr>
        <tr>
            <td><strong>ID de Orden</strong></td>
            <td><?php echo str_pad($orderInfo['id'], 8, '0', STR_PAD_LEFT); ?></td>
        </tr>
        <tr>
            <td><strong>Estado Actual</strong></td>
            <td><?php echo $statusLabels[$orderInfo['status']] ?? $orderInfo['status']; ?></td>
        </tr>
        <tr>
            <td><strong>Monto Total</strong></td>
            <td><strong>$<?php echo number_format($orderInfo['total_amount'], 0); ?></strong></td>
        </tr>
        <tr>
            <td><strong>Fecha de Creación</strong></td>
            <td><?php echo date('d/m/Y H:i:s', strtotime($orderInfo['created_at'])); ?></td>
        </tr>
        <tr>
            <td><strong>Fecha de Asignación</strong></td>
            <td><?php echo $orderInfo['assigned_at'] ? date('d/m/Y H:i:s', strtotime($orderInfo['assigned_at'])) : 'No asignado'; ?></td>
        </tr>
    </table>

    <!-- INFORMACIÓN DEL CLIENTE -->
    <h2>Informacion del Cliente</h2>
    <table>
        <tr>
            <th style="width: 30%;">Campo</th>
            <th>Información</th>
        </tr>
        <tr>
            <td><strong>Nombre</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['customer_name']); ?></td>
        </tr>
        <tr>
            <td><strong>Email</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['customer_email']); ?></td>
        </tr>
        <tr>
            <td><strong>Teléfono</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['contact_phone'] ?? 'No proporcionado'); ?></td>
        </tr>
        <tr>
            <td><strong>Dirección de Envío</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['shipping_address'] ?? 'No especificada'); ?></td>
        </tr>
    </table>

    <!-- INFORMACIÓN DEL EMPLEADO -->
    <h2>Informacion del Empleado Asignado</h2>
    <table>
        <tr>
            <th style="width: 30%;">Campo</th>
            <th>Información</th>
        </tr>
        <tr>
            <td><strong>Nombre del Empleado</strong></td>
            <td><?php echo $orderInfo['employee_first_name'] && $orderInfo['employee_last_name']
                ? htmlspecialchars($orderInfo['employee_first_name'] . ' ' . $orderInfo['employee_last_name'])
                : 'Sin asignar'; ?></td>
        </tr>
        <tr>
            <td><strong>Usuario</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['employee_username'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td><strong>Email del Empleado</strong></td>
            <td><?php echo htmlspecialchars($orderInfo['employee_email'] ?? 'N/A'); ?></td>
        </tr>
    </table>

    <!-- PRODUCTOS DEL PEDIDO -->
    <h2>Productos del Pedido</h2>
    <table>
        <tr>
            <th style="width: 50%;">Producto</th>
            <th style="width: 15%;">Cantidad</th>
            <th style="width: 20%;">Precio Unit.</th>
            <th style="width: 15%;">Subtotal</th>
        </tr>
        <?php foreach ($orderItems as $item): ?>
        <tr>
            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
            <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
            <td style="text-align: right;">$<?php echo number_format($item['price'], 0); ?></td>
            <td style="text-align: right;"><strong>$<?php echo number_format($item['quantity'] * $item['price'], 0); ?></strong></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3" style="text-align: right;"><strong>TOTAL:</strong></td>
            <td style="text-align: right; background-color: #f0e6ff;"><strong>$<?php echo number_format($orderInfo['total_amount'], 0); ?></strong></td>
        </tr>
    </table>

    <!-- INFORMACIÓN DE PAGO -->
    <?php if ($paymentInfo): ?>
    <h2>Informacion de Verificacion de Pago</h2>
    <table>
        <tr>
            <th style="width: 30%;">Campo</th>
            <th>Información</th>
        </tr>
        <tr>
            <td><strong>Estado del Pago</strong></td>
            <td><?php
                if ($paymentInfo['status'] === 'verified') {
                    echo 'Verificado';
                } elseif ($paymentInfo['status'] === 'rejected') {
                    echo 'Rechazado';
                } else {
                    echo 'Pendiente';
                }
            ?></td>
        </tr>
        <tr>
            <td><strong>Verificado por</strong></td>
            <td><?php echo isset($paymentInfo['admin_name']) && $paymentInfo['admin_name'] ? htmlspecialchars($paymentInfo['admin_name']) : 'N/A'; ?></td>
        </tr>
        <tr>
            <td><strong>Fecha de Verificacion</strong></td>
            <td><?php echo isset($paymentInfo['verified_at']) && $paymentInfo['verified_at'] ? date('d/m/Y H:i:s', strtotime($paymentInfo['verified_at'])) : 'N/A'; ?></td>
        </tr>
        <?php if (isset($paymentInfo['payment_proof']) && $paymentInfo['payment_proof']): ?>
        <tr>
            <td colspan="2"><strong>Comprobante de Pago:</strong></td>
        </tr>
        <tr>
            <td colspan="2" style="text-align:center;">
                <img src="<?php echo htmlspecialchars($paymentInfo['payment_proof']); ?>" style="max-width:400px; max-height:300px; border:1px solid #ccc;"/>
            </td>
        </tr>
        <?php endif; ?>
        <?php if (isset($paymentInfo['admin_notes']) && $paymentInfo['admin_notes']): ?>
        <tr>
            <td><strong>Motivo de Rechazo</strong></td>
            <td><?php echo htmlspecialchars($paymentInfo['admin_notes']); ?></td>
        </tr>
        <?php endif; ?>
    </table>
    <?php endif; ?>

    <!-- EVIDENCIAS POR FASE -->
    <?php if (!empty($phaseEvidences)): ?>
    <h2>Evidencias de Produccion por Fase</h2>
    <?php
    $phaseNames = [
        'designing' => 'FASE DE DISENO',
        'manufacturing' => 'FASE DE PRODUCCION',
        'finished' => 'FASE DE TERMINADO',
        'shipped' => 'FASE DE ENVIO'
    ];

    $groupedEvidences = [];
    foreach ($phaseEvidences as $evidence) {
        $groupedEvidences[$evidence['phase']][] = $evidence;
    }

    foreach ($groupedEvidences as $phase => $evidences):
    ?>
    <h3><?php echo $phaseNames[$phase] ?? strtoupper($phase); ?></h3>
    <?php foreach ($evidences as $evidence):
        $filePath = htmlspecialchars($evidence['file_path']);
        $fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif']);
    ?>
    <div style="margin-bottom:15px; padding:10px; background:#f9f9f9; border:1px solid #ddd;">
        <p style="margin:0 0 5px 0;"><strong>Descripcion:</strong> <?php echo htmlspecialchars($evidence['description']); ?></p>
        <p style="margin:0 0 10px 0; font-size:9px; color:#666;">Subido: <?php echo date('d/m/Y H:i', strtotime($evidence['created_at'])); ?></p>
        <?php if ($isImage && file_exists($filePath)): ?>
            <div style="text-align:center;">
                <img src="<?php echo $filePath; ?>" style="max-width:500px; max-height:400px; border:2px solid #9b4dca;"/>
            </div>
        <?php else: ?>
            <p style="margin:5px 0; font-style:italic;">Archivo: <?php echo htmlspecialchars($evidence['file_name']); ?></p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- HISTORIAL DE LA ORDEN -->
    <h2>Historial Completo de Cambios de Estado</h2>
    <?php
    // Calcular tiempo total del proceso
    if (!empty($orderHistory)) {
        $firstEntry = end($orderHistory);
        $lastEntry = reset($orderHistory);
        $startDate = new DateTime($firstEntry['created_at']);
        $endDate = new DateTime($lastEntry['created_at']);
        $interval = $startDate->diff($endDate);

        $timeElapsed = '';
        if ($interval->d > 0) $timeElapsed .= $interval->d . ' dias ';
        if ($interval->h > 0) $timeElapsed .= $interval->h . ' horas ';
        if ($interval->i > 0) $timeElapsed .= $interval->i . ' minutos';
    ?>
    <div class="info-box">
        <strong>Tiempo Total del Proceso:</strong> <?php echo $timeElapsed ?: 'Menos de 1 minuto'; ?>
    </div>
    <?php } ?>

    <table>
        <tr>
            <th style="width: 25%;">Estado</th>
            <th style="width: 35%;">Notas</th>
            <th style="width: 20%;">Usuario</th>
            <th style="width: 20%;">Fecha</th>
        </tr>
        <?php foreach ($orderHistory as $entry): ?>
        <tr>
            <td><strong><?php
                $historyStatusLabels = [
                    'pending' => 'Pendiente',
                    'assigned' => 'Asignado',
                    'paid' => 'Pago Verificado',
                    'ready' => 'Listo',
                    'designing' => 'Diseno',
                    'manufacturing' => 'Produccion',
                    'finished' => 'Terminado',
                    'shipped' => 'Enviado',
                    'delivered' => 'Entregado',
                    'payment_rejected' => 'Pago Rechazado'
                ];
                echo $historyStatusLabels[$entry['status']] ?? ucfirst($entry['status']);
            ?></strong></td>
            <td><?php echo isset($entry['notes']) && $entry['notes'] ? htmlspecialchars($entry['notes']) : '-'; ?></td>
            <td><?php echo isset($entry['first_name']) && isset($entry['last_name']) && $entry['first_name'] && $entry['last_name']
                ? htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name'])
                : 'Sistema'; ?></td>
            <td><?php echo date('d/m/Y H:i', strtotime($entry['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <!-- COMUNICACIONES (CHAT) -->
    <?php if (!empty($chatMessages)): ?>
    <h2>Historial de Chat Cliente-Empleado</h2>
    <p style="font-size: 9px; color: #666; margin-bottom: 10px;">
        Total de mensajes intercambiados: <strong><?php echo count($chatMessages); ?></strong>
    </p>
    <?php foreach ($chatMessages as $msg): ?>
    <div class="chat-message <?php echo $msg['sender_type'] === 'employee' ? 'chat-employee' : 'chat-customer'; ?>">
        <p style="margin: 0; font-size: 9px; color: #666;">
            <strong><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?></strong>
            (<?php echo $msg['sender_type'] === 'employee' ? 'Empleado' : 'Cliente'; ?>)
            - <?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
        </p>
        <p style="margin: 5px 0 0 0; font-size: 10px;">
            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
        </p>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- FOOTER -->
    <div class="footer">
        <hr style="border: 0.5px solid #ccc; margin: 20px 0 10px 0;">
        <p>
            <strong>HandHeldHearts</strong> - Sistema de Gestión de Pedidos<br>
            Reporte generado automáticamente el <?php echo date('d/m/Y H:i:s'); ?><br>
            Este documento es confidencial y de uso exclusivo para fines administrativos.
        </p>
    </div>

    <?php
    return ob_get_clean();
}

/**
 * Obtiene los items de una orden
 */
private function getOrderItems($db, $orderId) {
    $query = "SELECT oi.*, p.name as product_name
              FROM order_items oi
              JOIN products p ON oi.product_id = p.id
              WHERE oi.order_id = :order_id
              ORDER BY oi.id";

    $stmt = $db->prepare($query);
    $stmt->execute([':order_id' => $orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene las evidencias de fases de una orden
 */
private function getOrderPhaseEvidences($db, $orderId) {
    $query = "SELECT * FROM order_phase_evidence
              WHERE order_id = :order_id
              ORDER BY phase, created_at";

    $stmt = $db->prepare($query);
    $stmt->execute([':order_id' => $orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la información de verificación de pago
 */
private function getPaymentVerificationInfo($db, $orderId) {
    $query = "SELECT pc.*,
              CONCAT(u.first_name, ' ', u.last_name) as admin_name,
              pc.payment_image as payment_proof
              FROM payment_confirmations pc
              LEFT JOIN users u ON pc.verified_by = u.id
              WHERE pc.order_id = :order_id
              ORDER BY pc.uploaded_at DESC
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->execute([':order_id' => $orderId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

}