<?php
/**
 * Controlador de Productos - Sistema de Catálogo Completo
 * Maneja productos, drops, ofertas y restricciones de edad
 */

// Incluir modelos necesarios
require_once MODELS_PATH . 'Product.php';
require_once MODELS_PATH . 'User.php';

class ProductController {

    /**
     * Obtiene la edad del usuario actual
     */
    private function getUserAge() {
        if (!isLoggedIn()) {
            return null;
        }

        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT YEAR(CURDATE()) - YEAR(birthdate) - 
                  (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(birthdate, '%m%d')) as age 
                  FROM users WHERE id = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['age'];
        }
        
        return null;
    }

    /**
     * Verificar permisos de administrador
     */
    private function checkAdminAccess() {
        if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
            setWarningMessage('No tienes permisos para acceder a esta sección');
            redirect('index.php');
            return false;
        }
        return true;
    }
    /**
 * Obtener productos independientes recientes (AJAX)
 */
public function getIndependentProducts() {
    // Verificar permisos de administrador
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener productos independientes del administrador actual
        $query = "SELECT p.*, c.name as category_name,
                         (SELECT image_path FROM product_images pi 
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
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN product_offers po ON p.id = po.product_id 
                                               AND po.is_active = 1 
                                               AND NOW() BETWEEN po.start_date AND po.end_date
                  WHERE p.admin_id = :admin_id 
                  AND p.is_independent = 1 
                  AND p.status = 'active'
                  ORDER BY p.created_at DESC
                  LIMIT 10";

        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'products' => $products
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al cargar productos: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Obtener estadísticas del catálogo (AJAX)
 */
public function getCatalogStats() {
    // Verificar permisos de administrador
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $stats = [];
        $adminId = $_SESSION['user_id'];

        // Total de drops
        $query = "SELECT COUNT(*) as count FROM admin_drops WHERE admin_id = :admin_id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['total_drops'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Total de productos
        $query = "SELECT COUNT(*) as count FROM products WHERE admin_id = :admin_id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Productos con stock bajo
        $query = "SELECT COUNT(*) as count FROM products 
                  WHERE admin_id = :admin_id AND status = 'active' AND type = 'stock' AND stock <= min_stock";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['low_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Ofertas activas
        $query = "SELECT COUNT(*) as count FROM product_offers 
                  WHERE admin_id = :admin_id AND is_active = 1 AND NOW() BETWEEN start_date AND end_date";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['active_offers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Productos por categoría
        $query = "SELECT c.name, COUNT(p.id) as count 
                  FROM categories c
                  LEFT JOIN products p ON c.id = p.category_id AND p.admin_id = :admin_id AND p.status = 'active'
                  GROUP BY c.id, c.name
                  ORDER BY count DESC";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['by_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
 * Exportar catálogo a CSV
 */
public function exportCatalog() {
    // Verificar permisos de administrador
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        setWarningMessage('No tienes permisos para exportar el catálogo');
        redirect('index.php?controller=product&action=manageCatalog');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener productos del administrador actual
        $query = "SELECT p.*, c.name as category_name, ad.drop_name, ad.drop_code
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN admin_drops ad ON p.drop_id = ad.id
                  WHERE p.admin_id = :admin_id AND p.status = 'active'
                  ORDER BY p.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Configurar headers para descarga
        $filename = "catalogo_productos_" . date('Y-m-d_H-i-s') . ".csv";
        
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");

        // Headers del CSV
        $headers = [
            'ID', 'Nombre', 'Descripción', 'Precio', 'Stock', 'Categoría', 
            'Tipo', 'Drop', 'Código Drop', 'Restricción Edad', 'Destacado',
            'Tamaño', 'Material', 'Estado', 'Fecha Creación'
        ];
        fputcsv($output, $headers);

        // Datos de productos
        foreach ($products as $product) {
            $row = [
                $product['id'],
                $product['name'],
                substr($product['description'], 0, 100) . '...',
                '$' . number_format($product['price'], 0),
                $product['stock'],
                $product['category_name'],
                ucfirst($product['type']),
                $product['drop_name'] ?? 'Independiente',
                $product['drop_code'] ?? '',
                $product['age_restricted'] ? 'Sí' : 'No',
                $product['featured'] ? 'Sí' : 'No',
                $product['size'] ?? '',
                $product['material'] ?? '',
                ucfirst($product['status']),
                date('d/m/Y H:i', strtotime($product['created_at']))
            ];
            
            fputcsv($output, $row);
        }

        fclose($output);
        
        // Log de actividad
        logActivity('Exportación Catálogo', "Catálogo exportado: " . count($products) . " productos");
        
    } catch (Exception $e) {
        setWarningMessage('Error al exportar catálogo: ' . $e->getMessage());
        redirect('index.php?controller=product&action=manageCatalog');
    }
    exit;
}

/**
 * Eliminar drop (AJAX)
 */
public function deleteDrop() {
    // Verificar permisos de administrador
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $dropId = intval($_POST['drop_id'] ?? 0);

    if (!$dropId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de drop no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Verificar que el drop pertenece al administrador actual
        $query = "SELECT drop_name FROM admin_drops WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $dropId, ':admin_id' => $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Drop no encontrado o sin permisos');
        }

        $dropData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Eliminar productos del drop (soft delete)
        $query = "UPDATE products SET status = 'inactive' WHERE drop_id = :drop_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':drop_id' => $dropId]);

        // Eliminar drop (soft delete)
        $query = "UPDATE admin_drops SET status = 'inactive' WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $dropId]);

        $db->commit();

        // Log de actividad
        logActivity('Eliminación de Drop', "Drop eliminado: {$dropData['drop_name']} (ID: {$dropId})");

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Drop eliminado exitosamente'
        ]);

    } catch (Exception $e) {
        $db->rollback();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar drop: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Verificar disponibilidad de producto (AJAX)
 */
public function checkProductAvailability() {
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if (!$productId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de producto no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();
    $product = new Product($db);

    $availability = $product->checkAvailability($productId, $quantity);

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'available' => $availability['available'],
        'message' => $availability['reason']
    ]);
    exit;
}

/**
 * Obtener productos con filtros (AJAX)
 */
public function getProducts() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener parámetros de filtro
    $filters = [
        'category_id' => intval($_GET['category'] ?? 0) ?: null,
        'search' => sanitizeInput($_GET['search'] ?? ''),
        'type' => $_GET['type'] ?? null,
        'featured' => isset($_GET['featured']) ? 1 : null,
        'admin_id' => isLoggedIn() && $_SESSION['user_role'] === 'admin' ? $_SESSION['user_id'] : null,
        'limit' => intval($_GET['limit'] ?? 12),
        'offset' => intval($_GET['offset'] ?? 0)
    ];

    try {
        $product = new Product($db);
        $productsStmt = $product->readWithFilters($filters);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'products' => $products
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al cargar productos: ' . $e->getMessage()
        ]);
    }
    exit;
}
    /**
     * Vista principal del catálogo (para administradores)
     */
    public function manageCatalog() {
        if (!$this->checkAdminAccess()) return;

        $database = new Database();
        $db = $database->getConnection();

        // Obtener drops del administrador actual
        $dropsQuery = "SELECT ad.*, c.name as category_name,
                              (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count
                       FROM admin_drops ad
                       LEFT JOIN categories c ON ad.category_id = c.id
                       WHERE ad.admin_id = :admin_id AND ad.status = 'active'
                       ORDER BY ad.created_at DESC";
        
        $stmt = $db->prepare($dropsQuery);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener estadísticas
        $product = new Product($db);
        $stats = $product->getProductStats();

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/manage_catalog.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

    /**
     * Crear nuevo drop
     */
    public function createDrop() {
        if (!$this->checkAdminAccess()) return;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processCreateDrop();
            // Importante: agregar return para evitar que siga ejecutando el resto del método
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        // Obtener categorías
        $categoriesQuery = "SELECT * FROM categories ORDER BY name";
        $stmt = $db->prepare($categoriesQuery);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'admin/create_drop.php';
        include_once VIEWS_PATH . 'templates/footer.php';

         if (!file_exists($view)) {
        die("Error: La vista 'create_drop.php' no existe en: $view");
    }
        if (!file_exists(VIEWS_PATH . 'templates/header.php')) {
            die("Error: La vista 'header.php' no existe en: " . VIEWS_PATH . 'templates/header.php');
        }
        if (!file_exists(VIEWS_PATH . 'templates/footer.php')) {
            die("Error: La vista 'footer.php' no existe en: " . VIEWS_PATH . 'templates/footer.php');
        }
    }

    /**
     * Procesar creación de drop
     */
    private function processCreateDrop() {
        $dropName = sanitizeInput($_POST['drop_name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $categoryId = intval($_POST['category_id'] ?? 0);
        $startDate = $_POST['start_date'] ?? null;
        $endDate = $_POST['end_date'] ?? null;

        // Validaciones
        if (empty($dropName) || empty($categoryId)) {
            setWarningMessage('Por favor, complete todos los campos obligatorios');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            // Generar código único para el drop
            $dropCode = $this->generateDropCode();

            // Manejar imagen si se subió
            $imagePath = $this->handleImageUpload('drop_image', 'drops');

            $query = "INSERT INTO admin_drops (
                        admin_id, drop_name, drop_code, category_id, description, 
                        image, start_date, end_date, status, created_at
                      ) VALUES (
                        :admin_id, :drop_name, :drop_code, :category_id, :description,
                        :image, :start_date, :end_date, 'active', NOW()
                      )";

            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                ':admin_id' => $_SESSION['user_id'],
                ':drop_name' => $dropName,
                ':drop_code' => $dropCode,
                ':category_id' => $categoryId,
                ':description' => $description,
                ':image' => $imagePath,
                ':start_date' => $startDate ?: null,
                ':end_date' => $endDate ?: null
            ]);

            if ($result) {
                $dropId = $db->lastInsertId();
                setSuccessMessage('Drop creado exitosamente');
                logActivity('Creación de Drop', "Nuevo drop creado: {$dropName} ({$dropCode})");
                redirect('index.php?controller=product&action=manageDrop&id=' . $dropId);
            } else {
                setWarningMessage('Error al crear el drop');
            }

        } catch (Exception $e) {
            setWarningMessage('Error en la base de datos: ' . $e->getMessage());
        }
    }

    /**
 * Gestionar productos de un drop específico - MÉTODO CORREGIDO
 * Agrega esta corrección al ProductController.php
 */
public function manageDrop() {
    if (!$this->checkAdminAccess()) return;

    $dropId = intval($_GET['id'] ?? 0);
    if (!$dropId) {
        setWarningMessage('ID de drop no válido');
        redirect('index.php?controller=product&action=manageCatalog');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Verificar que el drop pertenece al administrador actual
    $dropQuery = "SELECT ad.*, c.name as category_name 
                  FROM admin_drops ad
                  LEFT JOIN categories c ON ad.category_id = c.id
                  WHERE ad.id = :drop_id AND ad.admin_id = :admin_id AND ad.status = 'active'";
    
    $stmt = $db->prepare($dropQuery);
    $stmt->execute([
        ':drop_id' => $dropId,
        ':admin_id' => $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() === 0) {
        setWarningMessage('Drop no encontrado o no tienes permisos para acceder');
        redirect('index.php?controller=product&action=manageCatalog');
        return;
    }

    $drop = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener productos del drop CON IMAGEN PRINCIPAL - ESTA ES LA PARTE CORREGIDA
    $productsQuery = "SELECT p.*, c.name as category_name,
                             (SELECT pi.image_path FROM product_images pi 
                              WHERE pi.product_id = p.id AND pi.is_primary = 1 
                              LIMIT 1) as primary_image,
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
                      LEFT JOIN categories c ON p.category_id = c.id
                      LEFT JOIN product_offers po ON p.id = po.product_id 
                                                   AND po.is_active = 1 
                                                   AND NOW() BETWEEN po.start_date AND po.end_date
                      WHERE p.drop_id = :drop_id 
                      AND p.status = 'active'
                      ORDER BY p.created_at DESC";

    $stmt = $db->prepare($productsQuery);
    $stmt->execute([':drop_id' => $dropId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Log para debug
    error_log("Drop ID: $dropId, Products found: " . count($products));
    foreach ($products as $product) {
        error_log("Product ID: {$product['id']}, Primary image: " . ($product['primary_image'] ?? 'NULL'));
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/manage_drop.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}




    /**
 * Método createProduct modificado para manejar el contexto triple
 */
public function createProduct() {
    if (!$this->checkAdminAccess()) return;

    $dropId = intval($_GET['drop_id'] ?? 0);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processCreateProduct();
        return; // Importante: evitar que siga ejecutando
    }

    $database = new Database();
    $db = $database->getConnection();
    
    $drop = null;
    $categories = [];

    if ($dropId) {
        // Obtener información del drop
        $dropQuery = "SELECT ad.*, c.name as category_name 
                      FROM admin_drops ad
                      LEFT JOIN categories c ON ad.category_id = c.id
                      WHERE ad.id = :drop_id AND ad.admin_id = :admin_id";
        
        $stmt = $db->prepare($dropQuery);
        $stmt->execute([
            ':drop_id' => $dropId,
            ':admin_id' => $_SESSION['user_id']
        ]);

        if ($stmt->rowCount() > 0) {
            $drop = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            setWarningMessage('Drop no encontrado');
            redirect('index.php?controller=product&action=manageCatalog');
            return;
        }
    } else {
        // Para productos independientes, obtener todas las categorías
        $categoriesQuery = "SELECT * FROM categories ORDER BY name";
        $stmt = $db->prepare($categoriesQuery);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/create_product.php'; // Reutilizamos el mismo archivo
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Función processCreateProduct simplificada
 * Reemplaza la función processCreateProduct() en ProductController.php
 */
private function processCreateProduct() {
    // Obtener datos del formulario
    $dropId = intval($_POST['drop_id'] ?? 0);
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $type = $_POST['type'] ?? 'stock';
    $stock = intval($_POST['stock'] ?? 0);
    $minStock = intval($_POST['min_stock'] ?? 5);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $ageRestricted = intval($_POST['age_restricted'] ?? 0);
    $featured = intval($_POST['featured'] ?? 0);
    $size = sanitizeInput($_POST['size'] ?? '');
    $material = sanitizeInput($_POST['material'] ?? '');
    $estimatedDays = intval($_POST['estimated_delivery_days'] ?? 0);
    $weight = floatval($_POST['weight'] ?? 0);
    $dimensions = sanitizeInput($_POST['dimensions'] ?? '');
    $metaTitle = sanitizeInput($_POST['meta_title'] ?? '');
    $metaDescription = sanitizeInput($_POST['meta_description'] ?? '');

    $database = new Database();
    $db = $database->getConnection();

    try {
        // TRANSACCIÓN SOLO PARA EL PRODUCTO
        $db->beginTransaction();

        // Si es para un drop, obtener la categoría del drop
        if ($dropId) {
            $dropQuery = "SELECT category_id FROM admin_drops WHERE id = ? AND admin_id = ?";
            $stmt = $db->prepare($dropQuery);
            $stmt->execute([$dropId, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Drop no encontrado');
            }
            
            $dropData = $stmt->fetch(PDO::FETCH_ASSOC);
            $categoryId = $dropData['category_id'];
        }

        // Validaciones básicas
        if (empty($name) || empty($description) || $price < 1000 || empty($categoryId)) {
            throw new Exception('Por favor, complete todos los campos obligatorios correctamente');
        }

        // Crear producto
        $product = new Product($db);
        $product->name = $name;
        $product->description = $description;
        $product->price = $price;
        $product->stock = ($type === 'stock') ? $stock : 0;
        $product->min_stock = $minStock;
        $product->category_id = $categoryId;
        $product->type = $type;
        $product->drop_id = $dropId ?: null;
        $product->age_restricted = $ageRestricted;
        $product->featured = $featured;
        $product->size = $size;
        $product->material = $material;
        $product->estimated_delivery_days = ($type === 'custom_order') ? $estimatedDays : null;
        $product->is_independent = $dropId ? 0 : 1;
        $product->status = 'active';
        $product->admin_id = $_SESSION['user_id'];
        $product->weight = $weight ?: null;
        $product->dimensions = $dimensions;
        $product->meta_title = $metaTitle;
        $product->meta_description = $metaDescription;

        if (!$product->create()) {
            throw new Exception('Error al crear el producto');
        }

        $productId = $product->id;

        // COMMIT DE LA TRANSACCIÓN DEL PRODUCTO
        $db->commit();

        // MANEJAR IMÁGENES DESPUÉS DEL COMMIT (SIN TRANSACCIÓN)
        $imageSuccess = true;
        $imageMessage = '';
        
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            try {
                error_log("INFO: Procesando imágenes para producto ID: $productId");
                $imageSuccess = $this->handleProductImages($productId, $_FILES['images']);
                if (!$imageSuccess) {
                    $imageMessage = 'Algunas imágenes no se pudieron procesar';
                }
            } catch (Exception $e) {
                error_log("ERROR: Error en imágenes: " . $e->getMessage());
                $imageMessage = 'Error al procesar imágenes: ' . $e->getMessage();
                $imageSuccess = false;
            }
        }

        // Mensajes de éxito
        if ($imageSuccess && isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            setSuccessMessage('Producto e imágenes creados exitosamente');
        } elseif (!empty($imageMessage)) {
            setWarningMessage('Producto creado exitosamente. ' . $imageMessage);
        } else {
            setSuccessMessage('Producto creado exitosamente');
        }
        
        logActivity('Creación de Producto', "Nuevo producto creado: {$name}");

        // Redireccionar
        if ($dropId) {
            redirect('index.php?controller=product&action=manageDrop&id=' . $dropId);
        } else {
            redirect('index.php?controller=product&action=manageCatalog');
        }

    } catch (Exception $e) {
        // Solo hacer rollback si la transacción está activa
        if ($db->inTransaction()) {
            $db->rollback();
        }
        error_log("ERROR: Error al crear producto: " . $e->getMessage());
        setWarningMessage('Error al crear producto: ' . $e->getMessage());
    }
}
public function clearDatabaseLocks() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    try {
        $database = new Database();
        $db = $database->getConnection();

        // Mostrar procesos activos
        $query = "SHOW PROCESSLIST";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $processes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Información de bloqueos
        $query = "SELECT * FROM information_schema.INNODB_LOCKS";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $locks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'processes' => $processes,
            'locks' => $locks,
            'message' => 'Información de bloqueos obtenida'
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al obtener información: ' . $e->getMessage()
        ]);
    }
    exit;
}
    /**
 * NUEVO MÉTODO: editProduct para manejar la edición
 */
public function editProduct() {
    if (!$this->checkAdminAccess()) return;

    $productId = intval($_GET['id'] ?? 0);
    if (!$productId) {
        setWarningMessage('ID de producto no válido');
        redirect('index.php?controller=product&action=manageCatalog');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processEditProduct($productId);
        return; // Importante: evitar que siga ejecutando
    }

    // Obtener datos del producto CON información del drop si aplica
    $productQuery = "SELECT p.*, c.name as category_name,
                            ad.id as drop_id, ad.drop_name, ad.drop_code,
                            dc.name as drop_category_name
                     FROM products p
                     LEFT JOIN categories c ON p.category_id = c.id
                     LEFT JOIN admin_drops ad ON p.drop_id = ad.id
                     LEFT JOIN categories dc ON ad.category_id = dc.id
                     WHERE p.id = :product_id AND p.admin_id = :admin_id";
    
    $stmt = $db->prepare($productQuery);
    $stmt->execute([
        ':product_id' => $productId,
        ':admin_id' => $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() === 0) {
        setWarningMessage('Producto no encontrado');
        redirect('index.php?controller=product&action=manageCatalog');
        return;
    }

    $productData = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si el producto pertenece a un drop, cargar información del drop
    $drop = null;
    if ($productData['drop_id']) {
        $drop = [
            'id' => $productData['drop_id'],
            'drop_name' => $productData['drop_name'],
            'drop_code' => $productData['drop_code'],
            'category_name' => $productData['drop_category_name'],
            'category_id' => $productData['category_id']
        ];
    }

    // Obtener categorías (para productos independientes)
    $categories = [];
    if (!$productData['drop_id']) {
        $categoriesQuery = "SELECT * FROM categories ORDER BY name";
        $stmt = $db->prepare($categoriesQuery);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener imágenes existentes del producto
    $imagesQuery = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order";
    $stmt = $db->prepare($imagesQuery);
    $stmt->execute([':product_id' => $productId]);
    $existingImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Usar la MISMA vista que create_product.php
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/create_product.php'; // REUTILIZAMOS
    include_once VIEWS_PATH . 'templates/footer.php';
}

    /**
 * NUEVO MÉTODO: processEditProduct para procesar la edición
 */
private function processEditProduct($productId) {
    // Obtener datos del formulario (misma lógica que processCreateProduct pero adaptada)
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $type = $_POST['type'] ?? 'stock';
    $stock = intval($_POST['stock'] ?? 0);
    $minStock = intval($_POST['min_stock'] ?? 5);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $ageRestricted = intval($_POST['age_restricted'] ?? 0);
    $featured = intval($_POST['featured'] ?? 0);
    $size = sanitizeInput($_POST['size'] ?? '');
    $material = sanitizeInput($_POST['material'] ?? '');
    $estimatedDays = intval($_POST['estimated_delivery_days'] ?? 0);
    $weight = floatval($_POST['weight'] ?? 0);
    $dimensions = sanitizeInput($_POST['dimensions'] ?? '');

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Obtener datos actuales del producto
        $currentQuery = "SELECT * FROM products WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($currentQuery);
        $stmt->execute([':id' => $productId, ':admin_id' => $_SESSION['user_id']]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Producto no encontrado o sin permisos');
        }
        
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Si el producto pertenece a un drop, mantener la categoría del drop
        if ($currentData['drop_id']) {
            $dropQuery = "SELECT category_id FROM admin_drops WHERE id = :drop_id";
            $stmt = $db->prepare($dropQuery);
            $stmt->execute([':drop_id' => $currentData['drop_id']]);
            
            if ($stmt->rowCount() > 0) {
                $dropData = $stmt->fetch(PDO::FETCH_ASSOC);
                $categoryId = $dropData['category_id'];
            }
        }

        // Validaciones
        if (empty($name) || empty($description) || $price < 1000) {
            throw new Exception('Por favor, complete todos los campos obligatorios correctamente');
        }

        // Actualizar producto
        $updateQuery = "UPDATE products SET 
                            name = :name,
                            description = :description,
                            price = :price,
                            stock = :stock,
                            min_stock = :min_stock,
                            category_id = :category_id,
                            type = :type,
                            age_restricted = :age_restricted,
                            featured = :featured,
                            size = :size,
                            material = :material,
                            estimated_delivery_days = :estimated_days,
                            weight = :weight,
                            dimensions = :dimensions,
                            updated_at = NOW()
                        WHERE id = :id AND admin_id = :admin_id";

        $stmt = $db->prepare($updateQuery);
        $result = $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
            ':stock' => ($type === 'stock') ? $stock : 0,
            ':min_stock' => $minStock,
            ':category_id' => $categoryId,
            ':type' => $type,
            ':age_restricted' => $ageRestricted,
            ':featured' => $featured,
            ':size' => $size,
            ':material' => $material,
            ':estimated_days' => ($type === 'custom_order') ? $estimatedDays : null,
            ':weight' => $weight ?: null,
            ':dimensions' => $dimensions,
            ':id' => $productId,
            ':admin_id' => $_SESSION['user_id']
        ]);

        if (!$result) {
            throw new Exception('Error al actualizar el producto');
        }

        $db->commit();

        // Manejar nuevas imágenes (sin transacción)
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            try {
                $this->handleProductImages($productId, $_FILES['images']);
                setSuccessMessage('Producto e imágenes actualizados exitosamente');
            } catch (Exception $e) {
                setWarningMessage('Producto actualizado exitosamente. Error al procesar imágenes: ' . $e->getMessage());
            }
        } else {
            setSuccessMessage('Producto actualizado exitosamente');
        }

        logActivity('Edición de Producto', "Producto editado: {$name} (ID: {$productId})");

        // Redireccionar según el contexto
        if ($currentData['drop_id']) {
            redirect('index.php?controller=product&action=manageDrop&id=' . $currentData['drop_id']);
        } else {
            redirect('index.php?controller=product&action=manageCatalog');
        }

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        error_log("ERROR: Error al editar producto: " . $e->getMessage());
        setWarningMessage('Error al actualizar producto: ' . $e->getMessage());
    }
}

/**
 * Crear oferta (AJAX) - MÉTODO PRINCIPAL CORREGIDO
 */
public function createOffer() {
    // Verificar permisos de administrador
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    // Solo procesar peticiones POST para AJAX
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        exit;
    }

    try {
        $this->processCreateOfferFixed();
    } catch (Exception $e) {
        error_log("ERROR en createOffer: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

/**
 * Procesar creación de oferta - VERSIÓN COMPLETAMENTE CORREGIDA
 */
private function processCreateOfferFixed() {
    $database = new Database();
    $db = $database->getConnection();

    // Obtener y validar datos del formulario
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $discountPercentage = floatval($_POST['discount_percentage'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $offerType = $_POST['offer_type'] ?? '';

    // Log para debugging
    error_log("DEBUG: Datos recibidos - Type: $offerType, Title: $title, Discount: $discountPercentage");

    // Validaciones básicas
    if (empty($title) || $discountPercentage <= 0 || $discountPercentage > 90) {
        throw new Exception('Por favor, complete todos los campos correctamente. El descuento debe estar entre 1% y 90%');
    }

    if (empty($startDate) || empty($endDate)) {
        throw new Exception('Las fechas de inicio y fin son obligatorias');
    }

    if (strtotime($endDate) <= strtotime($startDate)) {
        throw new Exception('La fecha de fin debe ser posterior a la fecha de inicio');
    }

    // Comenzar transacción
    $db->beginTransaction();

    try {
        $offerId = null;

        switch ($offerType) {
            case 'product':
                $productId = intval($_POST['product_id'] ?? 0);
                if (!$productId) {
                    throw new Exception('Debe seleccionar un producto');
                }
                error_log("DEBUG: Creando oferta para producto ID: $productId");
                $offerId = $this->createSingleProductOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $productId);
                break;

            case 'drop':
                $dropId = intval($_POST['drop_id'] ?? 0);
                if (!$dropId) {
                    throw new Exception('Debe seleccionar un drop');
                }
                error_log("DEBUG: Creando oferta para drop ID: $dropId");
                $offerId = $this->createSingleDropOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $dropId);
                break;

            case 'multiple_products':
                $productIds = $_POST['product_ids'] ?? [];
                if (empty($productIds) || !is_array($productIds)) {
                    throw new Exception('Debe seleccionar al menos un producto');
                }
                error_log("DEBUG: Creando oferta para productos IDs: " . implode(',', $productIds));
                $offerId = $this->createMultipleProductsOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $productIds);
                break;

            case 'multiple_drops':
                $dropIds = $_POST['drop_ids'] ?? [];
                if (empty($dropIds) || !is_array($dropIds)) {
                    throw new Exception('Debe seleccionar al menos un drop');
                }
                error_log("DEBUG: Creando oferta para drops IDs: " . implode(',', $dropIds));
                $offerId = $this->createMultipleDropsOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $dropIds);
                break;

            case 'general':
                $categoryIds = $_POST['category_ids'] ?? [];
                $includeIndependent = intval($_POST['include_independent'] ?? 1);
                $includeDrops = intval($_POST['include_drops'] ?? 1);
                error_log("DEBUG: Creando oferta general");
                $offerId = $this->createGeneralOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $categoryIds, $includeIndependent, $includeDrops);
                break;

            default:
                throw new Exception('Tipo de oferta no válido');
        }

        if (!$offerId) {
            throw new Exception('Error al crear la oferta');
        }

        // Commit de la transacción
        $db->commit();
        
        error_log("SUCCESS: Oferta creada con ID: $offerId");

        // Log de actividad
        logActivity('Creación de Oferta', "Nueva oferta creada: {$title} (ID: {$offerId})");

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Oferta creada exitosamente',
            'offer_id' => $offerId
        ]);

    } catch (Exception $e) {
        $db->rollback();
        error_log("ERROR en transacción: " . $e->getMessage());
        throw $e;
    }
}


/**
 * Crear oferta general - VERSIÓN CORREGIDA
 */
private function createGeneralOfferFixed($db, $title, $description, $discountPercentage, $startDate, $endDate, $categoryIds = [], $includeIndependent = 1, $includeDrops = 1) {
    // Verificar que hay productos para aplicar la oferta
    $whereConditions = ["p.admin_id = ?", "p.status = 'active'"];
    $params = [$_SESSION['user_id']];

    // Filtrar por categorías si se especifica
    if (!empty($categoryIds)) {
        $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
        $whereConditions[] = "p.category_id IN ($placeholders)";
        $params = array_merge($params, $categoryIds);
    }

    // Filtrar por tipo de producto
    $typeConditions = [];
    if ($includeIndependent) {
        $typeConditions[] = "p.is_independent = 1";
    }
    if ($includeDrops) {
        $typeConditions[] = "p.is_independent = 0";
    }

    if (!empty($typeConditions)) {
        $whereConditions[] = "(" . implode(" OR ", $typeConditions) . ")";
    }

    $whereClause = implode(" AND ", $whereConditions);

    // Obtener precio promedio
    $query = "SELECT AVG(p.price) as avg_price, COUNT(*) as total_products
              FROM products p 
              WHERE $whereClause";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total_products'] == 0) {
        throw new Exception('No se encontraron productos que coincidan con los criterios');
    }

    $originalPrice = $result['avg_price'];
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'general', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    $offerId = $db->lastInsertId();

    // INMEDIATAMENTE crear la configuración general
    $query = "INSERT INTO offer_general_config (
                offer_id, category_ids, include_independent, include_drops, created_at
              ) VALUES (
                :offer_id, :category_ids, :include_independent, :include_drops, NOW()
              )";

    $stmt = $db->prepare($query);
    $stmt->execute([
        ':offer_id' => $offerId,
        ':category_ids' => json_encode($categoryIds),
        ':include_independent' => $includeIndependent,
        ':include_drops' => $includeDrops
    ]);

    return $offerId;
}
/**
 * Crear oferta para un solo producto - VERSIÓN CORREGIDA
 */
private function createSingleProductOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $productId) {
    // Verificar que el producto pertenece al admin y obtener precio
    $query = "SELECT price FROM products WHERE id = :id AND admin_id = :admin_id AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $productId, ':admin_id' => $_SESSION['user_id']]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Producto no encontrado o sin permisos');
    }
    
    $productData = $stmt->fetch(PDO::FETCH_ASSOC);
    $originalPrice = $productData['price'];
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    error_log("DEBUG: Producto encontrado - Precio original: $originalPrice, Precio con descuento: $discountedPrice");

    // Verificar conflictos de fechas
    $this->checkOfferConflictsFixed($db, 'product', $productId, $startDate, $endDate);

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'single_product', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    if (!$result) {
        throw new Exception('Error al crear la oferta principal');
    }

    $offerId = $db->lastInsertId();
    error_log("DEBUG: Oferta principal creada con ID: $offerId");

    // Asociar producto INMEDIATAMENTE
    $query = "INSERT INTO offer_products (offer_id, product_id, created_at) VALUES (:offer_id, :product_id, NOW())";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([':offer_id' => $offerId, ':product_id' => $productId]);

    if (!$result) {
        throw new Exception('Error al asociar el producto con la oferta');
    }

    error_log("DEBUG: Producto asociado correctamente a la oferta");

    return $offerId;
}

/**
 * Crear oferta para un solo drop - VERSIÓN CORREGIDA
 */
private function createSingleDropOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $dropId) {
    // Verificar que el drop pertenece al admin
    $query = "SELECT id FROM admin_drops WHERE id = :id AND admin_id = :admin_id AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $dropId, ':admin_id' => $_SESSION['user_id']]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Drop no encontrado o sin permisos');
    }

    // Obtener precio promedio del drop
    $query = "SELECT AVG(p.price) as avg_price, COUNT(*) as product_count
              FROM products p 
              WHERE p.drop_id = :drop_id AND p.status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([':drop_id' => $dropId]);
    
    $dropData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($dropData['product_count'] == 0) {
        throw new Exception('El drop no tiene productos activos');
    }
    
    $originalPrice = $dropData['avg_price'];
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    error_log("DEBUG: Drop encontrado - Precio promedio: $originalPrice, Productos: {$dropData['product_count']}");

    // Verificar conflictos de fechas
    $this->checkOfferConflictsFixed($db, 'drop', $dropId, $startDate, $endDate);

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'single_drop', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    if (!$result) {
        throw new Exception('Error al crear la oferta principal');
    }

    $offerId = $db->lastInsertId();
    error_log("DEBUG: Oferta principal creada con ID: $offerId");

    // Asociar drop INMEDIATAMENTE
    $query = "INSERT INTO offer_drops (offer_id, drop_id, created_at) VALUES (:offer_id, :drop_id, NOW())";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([':offer_id' => $offerId, ':drop_id' => $dropId]);

    if (!$result) {
        throw new Exception('Error al asociar el drop con la oferta');
    }

    error_log("DEBUG: Drop asociado correctamente a la oferta");

    return $offerId;
}

/**
 * Crear oferta para múltiples productos - VERSIÓN CORREGIDA
 */
private function createMultipleProductsOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $productIds) {
    // Validar productos
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    $query = "SELECT id, price FROM products 
              WHERE id IN ($placeholders) AND admin_id = ? AND status = 'active'";
    
    $params = array_merge($productIds, [$_SESSION['user_id']]);
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($products) !== count($productIds)) {
        throw new Exception('Algunos productos no fueron encontrados o no tienes permisos');
    }

    // Calcular precio promedio
    $totalPrice = array_sum(array_column($products, 'price'));
    $originalPrice = $totalPrice / count($products);
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    error_log("DEBUG: Múltiples productos - Total: " . count($products) . ", Precio promedio: $originalPrice");

    // Verificar conflictos para cada producto
    foreach ($productIds as $productId) {
        $this->checkOfferConflictsFixed($db, 'product', $productId, $startDate, $endDate);
    }

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'multiple_products', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    if (!$result) {
        throw new Exception('Error al crear la oferta principal');
    }

    $offerId = $db->lastInsertId();
    error_log("DEBUG: Oferta principal creada con ID: $offerId");

    // Asociar todos los productos INMEDIATAMENTE
    $query = "INSERT INTO offer_products (offer_id, product_id, created_at) VALUES (?, ?, NOW())";
    $stmt = $db->prepare($query);
    
    $associatedCount = 0;
    foreach ($productIds as $productId) {
        $result = $stmt->execute([$offerId, $productId]);
        if ($result) {
            $associatedCount++;
        }
    }

    if ($associatedCount !== count($productIds)) {
        throw new Exception("Solo se asociaron $associatedCount de " . count($productIds) . " productos");
    }

    error_log("DEBUG: $associatedCount productos asociados correctamente");

    return $offerId;
}

/**
 * Crear oferta para múltiples drops - VERSIÓN CORREGIDA
 */
private function createMultipleDropsOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $dropIds) {
    // Validar drops
    $placeholders = str_repeat('?,', count($dropIds) - 1) . '?';
    $query = "SELECT ad.id, AVG(p.price) as avg_price, COUNT(p.id) as product_count
              FROM admin_drops ad
              LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
              WHERE ad.id IN ($placeholders) AND ad.admin_id = ? AND ad.status = 'active'
              GROUP BY ad.id";
    
    $params = array_merge($dropIds, [$_SESSION['user_id']]);
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($drops) !== count($dropIds)) {
        throw new Exception('Algunos drops no fueron encontrados o no tienes permisos');
    }

    // Calcular precio promedio
    $prices = array_filter(array_column($drops, 'avg_price'));
    $originalPrice = count($prices) > 0 ? array_sum($prices) / count($prices) : 0;
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    error_log("DEBUG: Múltiples drops - Total: " . count($drops) . ", Precio promedio: $originalPrice");

    // Verificar conflictos para cada drop
    foreach ($dropIds as $dropId) {
        $this->checkOfferConflictsFixed($db, 'drop', $dropId, $startDate, $endDate);
    }

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'multiple_drops', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    if (!$result) {
        throw new Exception('Error al crear la oferta principal');
    }

    $offerId = $db->lastInsertId();
    error_log("DEBUG: Oferta principal creada con ID: $offerId");

    // Asociar todos los drops INMEDIATAMENTE
    $query = "INSERT INTO offer_drops (offer_id, drop_id, created_at) VALUES (?, ?, NOW())";
    $stmt = $db->prepare($query);
    
    $associatedCount = 0;
    foreach ($dropIds as $dropId) {
        $result = $stmt->execute([$offerId, $dropId]);
        if ($result) {
            $associatedCount++;
        }
    }

    if ($associatedCount !== count($dropIds)) {
        throw new Exception("Solo se asociaron $associatedCount de " . count($dropIds) . " drops");
    }

    error_log("DEBUG: $associatedCount drops asociados correctamente");

    return $offerId;
}


/**
 * Crear oferta general - VERSIÓN SIMPLIFICADA sin JSON
 */
private function createGeneralOfferCorrected($db, $title, $description, $discountPercentage, $startDate, $endDate, $categoryIds = [], $includeIndependent = 1, $includeDrops = 1) {
    // Verificar que hay productos para aplicar la oferta
    $whereConditions = ["p.admin_id = ?", "p.status = 'active'"];
    $params = [$_SESSION['user_id']];

    // Filtrar por categorías si se especifica
    if (!empty($categoryIds)) {
        $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
        $whereConditions[] = "p.category_id IN ($placeholders)";
        $params = array_merge($params, $categoryIds);
    }

    // Filtrar por tipo de producto
    $typeConditions = [];
    if ($includeIndependent) {
        $typeConditions[] = "p.is_independent = 1";
    }
    if ($includeDrops) {
        $typeConditions[] = "p.is_independent = 0";
    }

    if (!empty($typeConditions)) {
        $whereConditions[] = "(" . implode(" OR ", $typeConditions) . ")";
    }

    $whereClause = implode(" AND ", $whereConditions);

    // Obtener precio promedio
    $query = "SELECT AVG(p.price) as avg_price, COUNT(*) as total_products
              FROM products p 
              WHERE $whereClause";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total_products'] == 0) {
        throw new Exception('No se encontraron productos que coincidan con los criterios');
    }

    $originalPrice = $result['avg_price'];
    $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

    error_log("DEBUG: Oferta general - Productos encontrados: {$result['total_products']}, Precio promedio: $originalPrice");

    // Crear oferta principal
    $query = "INSERT INTO product_offers (
                admin_id, title, description, offer_type, discount_percentage, 
                original_price, discounted_price, start_date, end_date, 
                is_active, created_at
              ) VALUES (
                :admin_id, :title, :description, 'general', :discount_percentage,
                :original_price, :discounted_price, :start_date, :end_date,
                1, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':title' => $title,
        ':description' => $description,
        ':discount_percentage' => $discountPercentage,
        ':original_price' => $originalPrice,
        ':discounted_price' => $discountedPrice,
        ':start_date' => $startDate,
        ':end_date' => $endDate
    ]);

    if (!$result) {
        throw new Exception('Error al crear la oferta principal');
    }

    $offerId = $db->lastInsertId();
    error_log("DEBUG: Oferta principal creada con ID: $offerId");

    // Crear la configuración general usando CSV en lugar de JSON
    $categoryIdsStr = !empty($categoryIds) ? implode(',', $categoryIds) : '';
    
    $query = "INSERT INTO offer_general_config (
                offer_id, category_ids, include_independent, include_drops, created_at
              ) VALUES (
                :offer_id, :category_ids, :include_independent, :include_drops, NOW()
              )";

    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':offer_id' => $offerId,
        ':category_ids' => $categoryIdsStr, // Usar CSV en lugar de JSON
        ':include_independent' => $includeIndependent,
        ':include_drops' => $includeDrops
    ]);

    if (!$result) {
        throw new Exception('Error al crear la configuración de la oferta general');
    }

    error_log("DEBUG: Configuración general asociada correctamente");

    return $offerId;
}



/**
 * Verificar conflictos de ofertas - VERSIÓN CORREGIDA
 */
private function checkOfferConflictsFixed($db, $type, $targetId, $startDate, $endDate, $excludeOfferId = null) {
    $query = "";
    $params = [
        ':start_date1' => $startDate,
        ':end_date1' => $endDate,
        ':start_date2' => $startDate,
        ':end_date2' => $endDate,
        ':admin_id' => $_SESSION['user_id']
    ];

    if ($type === 'product') {
        $query = "SELECT po.id, po.title 
                  FROM product_offers po
                  INNER JOIN offer_products op ON po.id = op.offer_id
                  WHERE op.product_id = :target_id
                  AND po.admin_id = :admin_id
                  AND po.is_active = 1
                  AND (
                      (:start_date1 BETWEEN po.start_date AND po.end_date) OR
                      (:end_date1 BETWEEN po.start_date AND po.end_date) OR
                      (po.start_date BETWEEN :start_date2 AND :end_date2)
                  )";
        $params[':target_id'] = $targetId;
    } else if ($type === 'drop') {
        $query = "SELECT po.id, po.title 
                  FROM product_offers po
                  INNER JOIN offer_drops od ON po.id = od.offer_id
                  WHERE od.drop_id = :target_id
                  AND po.admin_id = :admin_id
                  AND po.is_active = 1
                  AND (
                      (:start_date1 BETWEEN po.start_date AND po.end_date) OR
                      (:end_date1 BETWEEN po.start_date AND po.end_date) OR
                      (po.start_date BETWEEN :start_date2 AND :end_date2)
                  )";
        $params[':target_id'] = $targetId;
    }

    if ($excludeOfferId) {
        $query .= " AND po.id != :exclude_id";
        $params[':exclude_id'] = $excludeOfferId;
    }

    $stmt = $db->prepare($query);
    $stmt->execute($params);

    if ($stmt->rowCount() > 0) {
        $conflict = $stmt->fetch(PDO::FETCH_ASSOC);
        throw new Exception("Ya existe una oferta activa en el período seleccionado: {$conflict['title']}");
    }
}

/**
 * Obtener productos para ofertas múltiples (AJAX)
 */
public function getProductsForMultipleOffer() {
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $categoryId = intval($_GET['category_id'] ?? 0) ?: null;
        $search = sanitizeInput($_GET['search'] ?? '');

        $whereConditions = ["admin_id = ?", "status = 'active'"];
        $params = [$_SESSION['user_id']];

        if ($categoryId) {
            $whereConditions[] = "category_id = ?";
            $params[] = $categoryId;
        }

        if ($search) {
            $whereConditions[] = "(name LIKE ? OR description LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(" AND ", $whereConditions);

        $query = "SELECT p.id, p.name, p.price, p.stock_quantity, p.is_independent,
                         c.name as category_name,
                         ad.drop_name,
                         (SELECT pi.image_path FROM product_images pi 
                          WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN admin_drops ad ON p.drop_id = ad.id
                  WHERE $whereClause
                  ORDER BY p.created_at DESC
                  LIMIT 50";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'products' => $products
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Obtener drops para ofertas múltiples (AJAX)
 */
public function getDropsForMultipleOffer() {
    if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $categoryId = intval($_GET['category_id'] ?? 0) ?: null;
        $search = sanitizeInput($_GET['search'] ?? '');

        $whereConditions = ["ad.admin_id = ?", "ad.status = 'active'"];
        $params = [$_SESSION['user_id']];

        if ($categoryId) {
            $whereConditions[] = "ad.category_id = ?";
            $params[] = $categoryId;
        }

        if ($search) {
            $whereConditions[] = "(ad.drop_name LIKE ? OR ad.description LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(" AND ", $whereConditions);

        $query = "SELECT ad.id, ad.drop_name, ad.drop_code, ad.image,
                         c.name as category_name,
                         COUNT(p.id) as product_count,
                         AVG(p.price) as avg_price
                  FROM admin_drops ad
                  LEFT JOIN categories c ON ad.category_id = c.id
                  LEFT JOIN products p ON ad.id = p.drop_id AND p.status = 'active'
                  WHERE $whereClause
                  GROUP BY ad.id
                  ORDER BY ad.created_at DESC
                  LIMIT 50";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'drops' => $drops
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

    /**
     * Procesar creación de oferta
     */
    private function processCreateOffer() {
        $productId = intval($_POST['product_id'] ?? 0) ?: null;
        $dropId = intval($_POST['drop_id'] ?? 0) ?: null;
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $discountPercentage = floatval($_POST['discount_percentage'] ?? 0);
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';

        // Validaciones
        if (empty($title) || $discountPercentage <= 0 || $discountPercentage > 90) {
            setWarningMessage('Por favor, complete todos los campos correctamente. El descuento debe estar entre 1% y 90%');
            return;
        }

        if (empty($startDate) || empty($endDate)) {
            setWarningMessage('Las fechas de inicio y fin son obligatorias');
            return;
        }

        if (strtotime($endDate) <= strtotime($startDate)) {
            setWarningMessage('La fecha de fin debe ser posterior a la fecha de inicio');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            $db->beginTransaction();

            // Calcular precios
            $originalPrice = 0;
            
            if ($productId) {
                $query = "SELECT price FROM products WHERE id = :id AND admin_id = :admin_id";
                $stmt = $db->prepare($query);
                $stmt->execute([':id' => $productId, ':admin_id' => $_SESSION['user_id']]);
                
                if ($stmt->rowCount() === 0) {
                    throw new Exception('Producto no encontrado');
                }
                
                $productData = $stmt->fetch(PDO::FETCH_ASSOC);
                $originalPrice = $productData['price'];
            } else {
                // Para drops, usar el precio promedio de los productos
                $query = "SELECT AVG(p.price) as avg_price 
                          FROM products p 
                          INNER JOIN admin_drops ad ON p.drop_id = ad.id 
                          WHERE ad.id = :drop_id AND ad.admin_id = :admin_id AND p.status = 'active'";
                $stmt = $db->prepare($query);
                $stmt->execute([':drop_id' => $dropId, ':admin_id' => $_SESSION['user_id']]);
                
                if ($stmt->rowCount() === 0) {
                    throw new Exception('Drop no encontrado o sin productos');
                }
                
                $dropData = $stmt->fetch(PDO::FETCH_ASSOC);
                $originalPrice = $dropData['avg_price'];
            }

            // Calcular precio con descuento (redondeado lógicamente)
            $discountAmount = ($originalPrice * $discountPercentage) / 100;
            $discountedPrice = $originalPrice - $discountAmount;
            
            // Redondeo lógico para pesos colombianos
            $discountedPrice = $this->roundToColombian($discountedPrice);

            // Verificar que no haya ofertas activas conflictivas
            $conflictQuery = "SELECT id FROM product_offers 
                              WHERE (product_id = :product_id OR drop_id = :drop_id)
                              AND is_active = 1 
                              AND (
                                  (:start_date BETWEEN start_date AND end_date) OR
                                  (:end_date BETWEEN start_date AND end_date) OR
                                  (start_date BETWEEN :start_date2 AND :end_date2)
                              )";
            
            $stmt = $db->prepare($conflictQuery);
            $stmt->execute([
                ':product_id' => $productId,
                ':drop_id' => $dropId,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':start_date2' => $startDate,
                ':end_date2' => $endDate
            ]);

            if ($stmt->rowCount() > 0) {
                throw new Exception('Ya existe una oferta activa en el período seleccionado');
            }

            // Crear oferta
            $query = "INSERT INTO product_offers (
                        product_id, drop_id, discount_percentage, original_price, discounted_price,
                        start_date, end_date, title, description, is_active, admin_id, created_at
                      ) VALUES (
                        :product_id, :drop_id, :discount_percentage, :original_price, :discounted_price,
                        :start_date, :end_date, :title, :description, 1, :admin_id, NOW()
                      )";

            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                ':product_id' => $productId,
                ':drop_id' => $dropId,
                ':discount_percentage' => $discountPercentage,
                ':original_price' => $originalPrice,
                ':discounted_price' => $discountedPrice,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':title' => $title,
                ':description' => $description,
                ':admin_id' => $_SESSION['user_id']
            ]);

            if (!$result) {
                throw new Exception('Error al crear la oferta');
            }

            $db->commit();

            setSuccessMessage('Oferta creada exitosamente');
            logActivity('Creación de Oferta', "Nueva oferta creada: {$title} ({$discountPercentage}% descuento)");
            redirect('index.php?controller=product&action=manageOffers');

        } catch (Exception $e) {
            $db->rollback();
            setWarningMessage('Error al crear oferta: ' . $e->getMessage());
        }
    }

/**
 * Ofertas - MÉTODO CORREGIDO sin funciones JSON
 */
public function offers() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener edad del usuario para restricciones
    $userAge = $this->getUserAge();

    // Obtener filtros
    $categoryFilter = intval($_GET['category'] ?? 0) ?: null;
    $discountMinFilter = intval($_GET['discount_min'] ?? 0) ?: null;
    $sortFilter = $_GET['sort'] ?? 'discount_desc';

    // Obtener drops con ofertas activas - CONSULTA SIMPLIFICADA
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          po.discount_percentage, po.title as offer_title,
                          po.end_date as offer_end_date, po.start_date as offer_start_date,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as total_products,
                          (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                          (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price
                   FROM admin_drops ad
                   INNER JOIN offer_drops od ON ad.id = od.drop_id
                   INNER JOIN product_offers po ON od.offer_id = po.id
                   LEFT JOIN categories c ON ad.category_id = c.id
                   WHERE ad.status = 'active'
                   AND po.is_active = 1 
                   AND NOW() BETWEEN po.start_date AND po.end_date
                   AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')";

    if ($categoryFilter) {
        $dropsQuery .= " AND ad.category_id = $categoryFilter";
    }

    if ($discountMinFilter) {
        $dropsQuery .= " AND po.discount_percentage >= $discountMinFilter";
    }

    // Ordenamiento para drops
    switch ($sortFilter) {
        case 'discount_asc':
            $dropsQuery .= " ORDER BY po.discount_percentage ASC";
            break;
        case 'ending_soon':
            $dropsQuery .= " ORDER BY po.end_date ASC";
            break;
        default:
            $dropsQuery .= " ORDER BY po.discount_percentage DESC";
    }

    $stmt = $db->prepare($dropsQuery);
    $stmt->execute();
    $dropsWithOffers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos individuales con ofertas activas - CONSULTA SIMPLIFICADA
    $productsQuery = "SELECT p.*, c.name as category_name,
                             (SELECT pi.image_path FROM product_images pi 
                              WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                             po.discounted_price as current_price,
                             po.discount_percentage as current_discount,
                             po.title as offer_title,
                             po.end_date as offer_end_date
                      FROM products p
                      INNER JOIN offer_products op ON p.id = op.product_id
                      INNER JOIN product_offers po ON op.offer_id = po.id
                      LEFT JOIN categories c ON p.category_id = c.id
                      WHERE p.status = 'active'
                      AND po.is_active = 1 
                      AND NOW() BETWEEN po.start_date AND po.end_date";

    if ($categoryFilter) {
        $productsQuery .= " AND p.category_id = $categoryFilter";
    }

    if ($discountMinFilter) {
        $productsQuery .= " AND po.discount_percentage >= $discountMinFilter";
    }

    if ($userAge !== null && $userAge < 18) {
        $productsQuery .= " AND p.age_restricted = 0";
    }

    // Ordenamiento para productos
    switch ($sortFilter) {
        case 'discount_asc':
            $productsQuery .= " ORDER BY po.discount_percentage ASC";
            break;
        case 'price_asc':
            $productsQuery .= " ORDER BY po.discounted_price ASC";
            break;
        case 'price_desc':
            $productsQuery .= " ORDER BY po.discounted_price DESC";
            break;
        case 'ending_soon':
            $productsQuery .= " ORDER BY po.end_date ASC";
            break;
        default:
            $productsQuery .= " ORDER BY po.discount_percentage DESC";
    }

    $productsQuery .= " LIMIT 24";

    $stmt = $db->prepare($productsQuery);
    $stmt->execute();
    $productsWithOffers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener categorías para filtros
    $categoriesQuery = "SELECT * FROM categories ORDER BY name";
    $stmt = $db->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/offers.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Obtener productos con ofertas activas (método auxiliar)
 */
private function getProductsWithActiveOffers($userAge = null, $limit = null) {
    $database = new Database();
    $db = $database->getConnection();

    $query = "SELECT p.*, c.name as category_name,
                     (SELECT pi.image_path FROM product_images pi 
                      WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                     po.discounted_price as current_price,
                     po.discount_percentage as current_discount,
                     po.title as offer_title,
                     po.end_date as offer_end_date
              FROM products p
              INNER JOIN offer_products op ON p.id = op.product_id
              INNER JOIN product_offers po ON op.offer_id = po.id
              LEFT JOIN categories c ON p.category_id = c.id
              WHERE p.status = 'active'
              AND po.is_active = 1 
              AND NOW() BETWEEN po.start_date AND po.end_date";

    if ($userAge !== null && $userAge < 18) {
        $query .= " AND p.age_restricted = 0";
    }

    $query .= " ORDER BY po.discount_percentage DESC";

    if ($limit) {
        $query .= " LIMIT " . intval($limit);
    }

    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}



    /**
     * Gestionar ofertas
     */
    public function manageOffers() {
    if (!$this->checkAdminAccess()) return;

    $database = new Database();
    $db = $database->getConnection();

    // CONSULTA CORREGIDA - Incluye JOINs con las tablas de relaciones
    $query = "SELECT 
                po.*,
                -- Información de producto individual
                p.name as product_name,
                p.id as product_id,
                -- Información de drop individual  
                ad.drop_name,
                ad.id as drop_id,
                -- Determinar estado actual
                CASE 
                    WHEN NOW() < po.start_date THEN 'scheduled'
                    WHEN NOW() BETWEEN po.start_date AND po.end_date THEN 'active'
                    ELSE 'expired'
                END as current_status,
                -- Información adicional para ofertas múltiples
                (SELECT GROUP_CONCAT(p2.name SEPARATOR ', ') 
                 FROM offer_products op2 
                 INNER JOIN products p2 ON op2.product_id = p2.id 
                 WHERE op2.offer_id = po.id 
                 LIMIT 3) as multiple_product_names,
                (SELECT COUNT(*) 
                 FROM offer_products op3 
                 WHERE op3.offer_id = po.id) as total_products,
                (SELECT GROUP_CONCAT(ad2.drop_name SEPARATOR ', ') 
                 FROM offer_drops od2 
                 INNER JOIN admin_drops ad2 ON od2.drop_id = ad2.id 
                 WHERE od2.offer_id = po.id 
                 LIMIT 3) as multiple_drop_names,
                (SELECT COUNT(*) 
                 FROM offer_drops od3 
                 WHERE od3.offer_id = po.id) as total_drops,
                -- Para ofertas generales
                ogc.category_ids,
                ogc.include_independent,
                ogc.include_drops
              FROM product_offers po
              -- LEFT JOINs para productos individuales
              LEFT JOIN offer_products op ON po.id = op.offer_id AND po.offer_type IN ('single_product')
              LEFT JOIN products p ON op.product_id = p.id
              -- LEFT JOINs para drops individuales
              LEFT JOIN offer_drops od ON po.id = od.offer_id AND po.offer_type IN ('single_drop')
              LEFT JOIN admin_drops ad ON od.drop_id = ad.id
              -- LEFT JOIN para configuración general
              LEFT JOIN offer_general_config ogc ON po.id = ogc.offer_id AND po.offer_type = 'general'
              WHERE po.admin_id = :admin_id
              ORDER BY po.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Post-procesar ofertas para agregar información de nombres según el tipo
    foreach ($offers as &$offer) {
        switch ($offer['offer_type']) {
            case 'single_product':
                // Ya tiene product_name del JOIN
                break;
                
            case 'single_drop':
                // Ya tiene drop_name del JOIN
                break;
                
            case 'multiple_products':
                if ($offer['total_products'] > 3) {
                    $offer['display_name'] = $offer['multiple_product_names'] . " y " . ($offer['total_products'] - 3) . " más";
                } else {
                    $offer['display_name'] = $offer['multiple_product_names'];
                }
                break;
                
            case 'multiple_drops':
                if ($offer['total_drops'] > 3) {
                    $offer['display_name'] = $offer['multiple_drop_names'] . " y " . ($offer['total_drops'] - 3) . " más";
                } else {
                    $offer['display_name'] = $offer['multiple_drop_names'];
                }
                break;
                
            case 'general':
                $categoryNames = [];
                if (!empty($offer['category_ids'])) {
                    $categoryIds = json_decode($offer['category_ids'], true);
                    if (!empty($categoryIds)) {
                        $categoryQuery = "SELECT name FROM categories WHERE id IN (" . implode(',', array_map('intval', $categoryIds)) . ")";
                        $categoryStmt = $db->prepare($categoryQuery);
                        $categoryStmt->execute();
                        $categoryNames = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
                    }
                }
                
                if (empty($categoryNames)) {
                    $offer['display_name'] = "Todas las categorías";
                } else {
                    $offer['display_name'] = "Categorías: " . implode(', ', $categoryNames);
                }
                break;
        }
    }

    // Log para debugging
    error_log("DEBUG manageOffers: Se obtuvieron " . count($offers) . " ofertas");
    if (!empty($offers)) {
        $firstOffer = $offers[0];
        error_log("DEBUG: Primera oferta - ID: {$firstOffer['id']}, Tipo: {$firstOffer['offer_type']}, Producto: " . ($firstOffer['product_name'] ?? 'NULL') . ", Drop: " . ($firstOffer['drop_name'] ?? 'NULL'));
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/manage_offers.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

    /**
 * Vista principal del catálogo - MÉTODO CORREGIDO
 * Muestra tanto drops como productos independientes
 */
public function catalog() {
    $database = new Database();
    $db = $database->getConnection();

    // Obtener edad del usuario para restricciones
    $userAge = $this->getUserAge();

    // Verificar si se están aplicando filtros explícitamente
    $applyFilters = isset($_GET['apply_filters']);

    // Obtener filtros de la URL solo si se activaron explícitamente
    $filters = [
        'category_id' => $applyFilters && isset($_GET['category']) ? (intval($_GET['category']) ?: null) : null,
        'search' => $applyFilters && isset($_GET['search']) ? sanitizeInput($_GET['search']) : '',
        'type' => $applyFilters && isset($_GET['type']) ? $_GET['type'] : null,
        'price_min' => $applyFilters && isset($_GET['price_min']) ? (floatval($_GET['price_min']) ?: null) : null,
        'price_max' => $applyFilters && isset($_GET['price_max']) ? (floatval($_GET['price_max']) ?: null) : null,
        'featured' => $applyFilters && isset($_GET['featured']) ? 1 : null,
        'in_stock' => $applyFilters && isset($_GET['in_stock']) ? 1 : null,
        'order_by' => $_GET['order_by'] ?? 'created_at',
        'order_dir' => $_GET['order_dir'] ?? 'DESC',
        'limit' => 24,
        'offset' => (intval($_GET['page'] ?? 1) - 1) * 24
    ];

    // Aplicar restricción de edad
    if ($userAge !== null && $userAge < 18) {
        $filters['age_restricted'] = 0;
    }

    // Obtener drops activos
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count,
                          (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                          (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price,
                          CASE 
                              WHEN po.id IS NOT NULL AND po.is_active = 1 
                                   AND NOW() BETWEEN po.start_date AND po.end_date 
                              THEN po.discount_percentage 
                              ELSE 0 
                          END as current_discount
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   LEFT JOIN offer_drops od ON ad.id = od.drop_id
                   LEFT JOIN product_offers po ON od.offer_id = po.id 
                                                AND po.is_active = 1 
                                                AND NOW() BETWEEN po.start_date AND po.end_date
                   WHERE ad.status = 'active' 
                   AND (ad.start_date IS NULL OR ad.start_date <= NOW())
                   AND (ad.end_date IS NULL OR ad.end_date >= NOW())
                   AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')";

    // Aplicar filtros a drops
    if ($filters['category_id']) {
        $dropsQuery .= " AND ad.category_id = " . $filters['category_id'];
    }

    // Mostrar drops siempre, excepto si se filtró específicamente por productos independientes
    if (!$filters['type'] || $filters['type'] !== 'independent') {
        $dropsQuery .= " ORDER BY ad.created_at DESC LIMIT 12";
        $stmt = $db->prepare($dropsQuery);
        $stmt->execute();
        $activeDrops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $activeDrops = [];
    }

    // Obtener productos independientes
    $productsQuery = "SELECT p.*, c.name as category_name,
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
                             END as current_discount,
                             COALESCE(AVG(r.rating), 0) as average_rating,
                             COUNT(DISTINCT r.id) as review_count,
                             COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.user_id END) as buyer_count
                      FROM products p
                      LEFT JOIN categories c ON p.category_id = c.id
                      LEFT JOIN offer_products op ON p.id = op.product_id
                      LEFT JOIN product_offers po ON op.offer_id = po.id
                                                   AND po.is_active = 1
                                                   AND NOW() BETWEEN po.start_date AND po.end_date
                      LEFT JOIN reviews r ON p.id = r.product_id AND r.approved = 1
                      LEFT JOIN order_details od ON p.id = od.product_id
                      LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'delivered'
                      WHERE p.status = 'active' AND p.is_independent = 1";

    // Aplicar filtros a productos
    $params = [];
    if ($filters['category_id']) {
        $productsQuery .= " AND p.category_id = ?";
        $params[] = $filters['category_id'];
    }

    if ($filters['price_min']) {
        $productsQuery .= " AND p.price >= ?";
        $params[] = $filters['price_min'];
    }

    if ($filters['price_max']) {
        $productsQuery .= " AND p.price <= ?";
        $params[] = $filters['price_max'];
    }

    if ($filters['featured']) {
        $productsQuery .= " AND p.featured = 1";
    }

    if ($userAge !== null && $userAge < 18) {
        $productsQuery .= " AND p.age_restricted = 0";
    }

    // Agrupar por producto
    $productsQuery .= " GROUP BY p.id";

    // Mostrar productos siempre, excepto si se filtró específicamente por drops
    if (!$filters['type'] || $filters['type'] !== 'drops') {
        $productsQuery .= " ORDER BY p." . $filters['order_by'] . " " . $filters['order_dir'];
        $productsQuery .= " LIMIT " . $filters['limit'] . " OFFSET " . $filters['offset'];

        $stmt = $db->prepare($productsQuery);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $products = [];
    }

    // Obtener categorías para filtros
    $categoriesQuery = "SELECT * FROM categories ORDER BY name";
    $stmt = $db->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcular total de páginas para paginación
    $totalCountQuery = "SELECT COUNT(*) as total FROM products p WHERE p.status = 'active' AND p.is_independent = 1";
    if ($filters['category_id']) {
        $totalCountQuery .= " AND p.category_id = " . $filters['category_id'];
    }
    
    $stmt = $db->prepare($totalCountQuery);
    $stmt->execute();
    $totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalProducts / $filters['limit']);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/catalog.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Vista de novedades - Solo productos del último mes
 */
public function news() {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener edad del usuario para restricciones
    $userAge = $this->getUserAge();

    // Obtener filtros
    $categoryFilter = intval($_GET['category'] ?? 0) ?: null;
    $periodFilter = $_GET['period'] ?? 'month';
    
    // Calcular fecha límite según el período
    $dateLimit = ($periodFilter === 'week') ? '1 WEEK' : '1 MONTH';

    // Obtener drops recientes con sus productos
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   WHERE ad.status = 'active' 
                   AND ad.created_at >= DATE_SUB(NOW(), INTERVAL $dateLimit)
                   AND (ad.start_date IS NULL OR ad.start_date <= NOW())
                   AND (ad.end_date IS NULL OR ad.end_date >= NOW())
                   AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')";

    if ($categoryFilter) {
        $dropsQuery .= " AND ad.category_id = $categoryFilter";
    }

    $dropsQuery .= " ORDER BY ad.created_at DESC LIMIT 10";

    $stmt = $db->prepare($dropsQuery);
    $stmt->execute();
    $recentDrops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Para cada drop, obtener sus productos recientes
    foreach ($recentDrops as &$drop) {
        $productsQuery = "SELECT p.*, c.name as category_name,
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
                                 END as current_discount,
                                 COALESCE(AVG(r.rating), 0) as average_rating,
                                 COUNT(DISTINCT r.id) as review_count,
                                 COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.user_id END) as buyer_count
                          FROM products p
                          LEFT JOIN categories c ON p.category_id = c.id
                          LEFT JOIN offer_products op ON p.id = op.product_id
                          LEFT JOIN product_offers po ON op.offer_id = po.id
                                                       AND po.is_active = 1
                                                       AND NOW() BETWEEN po.start_date AND po.end_date
                          LEFT JOIN reviews r ON p.id = r.product_id AND r.approved = 1
                          LEFT JOIN order_details od ON p.id = od.product_id
                          LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'delivered'
                          WHERE p.drop_id = ? AND p.status = 'active'";

        if ($userAge !== null && $userAge < 18) {
            $productsQuery .= " AND p.age_restricted = 0";
        }

        $productsQuery .= " GROUP BY p.id ORDER BY p.featured DESC, p.created_at DESC LIMIT 4";

        $stmt = $db->prepare($productsQuery);
        $stmt->execute([$drop['id']]);
        $drop['products'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener productos independientes recientes
    $independentQuery = "SELECT p.*, c.name as category_name,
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
                                END as current_discount,
                                COALESCE(AVG(r.rating), 0) as average_rating,
                                COUNT(DISTINCT r.id) as review_count,
                                COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.user_id END) as buyer_count
                         FROM products p
                         LEFT JOIN categories c ON p.category_id = c.id
                         LEFT JOIN offer_products op ON p.id = op.product_id
                         LEFT JOIN product_offers po ON op.offer_id = po.id
                                                      AND po.is_active = 1
                                                      AND NOW() BETWEEN po.start_date AND po.end_date
                         LEFT JOIN reviews r ON p.id = r.product_id AND r.approved = 1
                         LEFT JOIN order_details od ON p.id = od.product_id
                         LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'delivered'
                         WHERE p.status = 'active'
                         AND p.is_independent = 1
                         AND p.created_at >= DATE_SUB(NOW(), INTERVAL $dateLimit)";

    if ($categoryFilter) {
        $independentQuery .= " AND p.category_id = $categoryFilter";
    }

    if ($userAge !== null && $userAge < 18) {
        $independentQuery .= " AND p.age_restricted = 0";
    }

    $independentQuery .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT 12";

    $stmt = $db->prepare($independentQuery);
    $stmt->execute();
    $recentIndependentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener categorías para filtros
    $categoriesQuery = "SELECT * FROM categories ORDER BY name";
    $stmt = $db->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/news.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}



    /**
     * Ver producto individual
     */

public function viewProduct() {
    $productId = intval($_GET['id'] ?? 0);
    if (!$productId) {
        setWarningMessage('Producto no encontrado');
        redirect('index.php?controller=product&action=catalog');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();
    $product = new Product($db);

    // Obtener edad del usuario
    $userAge = $this->getUserAge();

    // Obtener datos del producto
    $productData = $product->getById($productId, $userAge);

    if (!$productData) {
        setWarningMessage('Producto no disponible o restringido por edad');
        redirect('index.php?controller=product&action=catalog');
        return;
    }

    // Obtener imágenes del producto
    $imagesQuery = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order";
    $stmt = $db->prepare($imagesQuery);
    $stmt->execute([':product_id' => $productId]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos relacionados (misma categoría o drop)
    $relatedFilters = ['limit' => 8];
    if ($productData['drop_id']) {
        $relatedFilters['drop_id'] = $productData['drop_id'];
    } else {
        $relatedFilters['category_id'] = $productData['category_id'];
    }
    if ($userAge !== null && $userAge < 18) {
        $relatedFilters['age_restricted'] = 0;
    }
    $relatedStmt = $product->readWithFilters($relatedFilters);
    $relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
    $relatedProducts = array_filter($relatedProducts, function($p) use ($productId) {
        return $p['id'] != $productId;
    });

    // NUEVO: Cargar reseñas aprobadas de usuarios que compraron el producto
    $reviewsQuery = "SELECT r.*, u.first_name, u.last_name, u.username,
                           r.created_at, r.rating, r.comment, r.image, r.video
                    FROM reviews r
                    INNER JOIN users u ON r.user_id = u.id
                    INNER JOIN (
                        SELECT DISTINCT od.product_id, o.user_id
                        FROM order_details od
                        INNER JOIN orders o ON od.order_id = o.id
                        WHERE o.status = 'delivered'
                        AND od.product_id = ?
                    ) verified_purchases ON r.user_id = verified_purchases.user_id 
                                        AND r.product_id = verified_purchases.product_id
                    WHERE r.product_id = ? 
                    AND r.approved = 1
                    ORDER BY r.created_at DESC
                    LIMIT 20";
    $stmt = $db->prepare($reviewsQuery);
    $stmt->execute([$productId, $productId]);
    $productReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // NUEVO: Calcular estadísticas de reseñas
    $reviewStatsQuery = "SELECT 
                            COUNT(*) as total_reviews,
                            AVG(r.rating) as average_rating,
                            COUNT(CASE WHEN r.rating = 5 THEN 1 END) as rating_5,
                            COUNT(CASE WHEN r.rating = 4 THEN 1 END) as rating_4,
                            COUNT(CASE WHEN r.rating = 3 THEN 1 END) as rating_3,
                            COUNT(CASE WHEN r.rating = 2 THEN 1 END) as rating_2,
                            COUNT(CASE WHEN r.rating = 1 THEN 1 END) as rating_1
                        FROM reviews r
                        INNER JOIN (
                            SELECT DISTINCT od.product_id, o.user_id
                            FROM order_details od
                            INNER JOIN orders o ON od.order_id = o.id
                            WHERE o.status = 'delivered'
                            AND od.product_id = ?
                        ) verified_purchases ON r.user_id = verified_purchases.user_id 
                                            AND r.product_id = verified_purchases.product_id
                        WHERE r.product_id = ? AND r.approved = 1";
    $stmt = $db->prepare($reviewStatsQuery);
    $stmt->execute([$productId, $productId]);
    $reviewStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // NUEVO: Verificar si el usuario actual puede dejar reseña
    $canUserReview = false;
    $userHasReview = false;
    if (isLoggedIn()) {
        $userId = $_SESSION['user_id'];
        // Verificar si compró y recibió el producto
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM order_details od
            INNER JOIN orders o ON od.order_id = o.id
            WHERE o.user_id = ? 
            AND od.product_id = ? 
            AND o.status = 'delivered'
        ");
        $stmt->execute([$userId, $productId]);
        $hasPurchased = $stmt->fetchColumn() > 0;
        // Verificar si ya tiene reseña
        $stmt = $db->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $userHasReview = $stmt->fetchColumn() > 0;
        $canUserReview = $hasPurchased && !$userHasReview;
    }

    // Pasar datos a la vista
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/view_product.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

    /**
     * Ver drop completo
     */
    public function viewDrop() {
        $dropId = intval($_GET['id'] ?? 0);
        if (!$dropId) {
            setWarningMessage('Drop no encontrado');
            redirect('index.php?controller=product&action=catalog');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        // Obtener información del drop
        $query = "SELECT ad.*, c.name as category_name, u.username as admin_username,
                         (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as total_products,
                         (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                         (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price,
                         CASE 
                             WHEN po.id IS NOT NULL AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date 
                             THEN po.discount_percentage 
                             ELSE 0 
                         END as current_discount
                  FROM admin_drops ad
                  LEFT JOIN categories c ON ad.category_id = c.id
                  LEFT JOIN users u ON ad.admin_id = u.id
                  LEFT JOIN product_offers po ON ad.id = po.drop_id AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date
                  WHERE ad.id = :drop_id AND ad.status = 'active'";

        $stmt = $db->prepare($query);
        $stmt->execute([':drop_id' => $dropId]);

        if ($stmt->rowCount() === 0) {
            setWarningMessage('Drop no encontrado');
            redirect('index.php?controller=product&action=catalog');
            return;
        }

        $drop = $stmt->fetch(PDO::FETCH_ASSOC);

        // Obtener edad del usuario
        $userAge = $this->getUserAge();

        // Obtener productos del drop
        $product = new Product($db);
        $productsStmt = $product->getProductsByDrop($dropId, $userAge);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener imágenes del drop
        $imagesQuery = "SELECT * FROM drop_images WHERE drop_id = :drop_id ORDER BY is_primary DESC, sort_order";
        $stmt = $db->prepare($imagesQuery);
        $stmt->execute([':drop_id' => $dropId]);
        $dropImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'product/view_drop.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

/**
 * Buscar productos y drops
 * MÉTODO CORREGIDO para incluir búsqueda en drops
 */
public function search() {
    $searchTerm = sanitizeInput($_GET['query'] ?? '');
    
    if (empty($searchTerm)) {
        redirect('index.php?controller=product&action=catalog');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener edad del usuario
    $userAge = $this->getUserAge();

    // Buscar en productos
    $productsQuery = "SELECT p.*, c.name as category_name,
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
                             END as current_discount,
                             COALESCE(AVG(r.rating), 0) as average_rating,
                             COUNT(DISTINCT r.id) as review_count,
                             COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.user_id END) as buyer_count,
                             MATCH(p.name, p.description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
                      FROM products p
                      LEFT JOIN categories c ON p.category_id = c.id
                      LEFT JOIN offer_products op ON p.id = op.product_id
                      LEFT JOIN product_offers po ON op.offer_id = po.id
                                                   AND po.is_active = 1
                                                   AND NOW() BETWEEN po.start_date AND po.end_date
                      LEFT JOIN reviews r ON p.id = r.product_id AND r.approved = 1
                      LEFT JOIN order_details od ON p.id = od.product_id
                      LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'delivered'
                      WHERE p.status = 'active'
                      AND (MATCH(p.name, p.description) AGAINST(? IN NATURAL LANGUAGE MODE)
                           OR p.name LIKE ?
                           OR p.description LIKE ?)";

    $searchParams = [$searchTerm, $searchTerm, "%{$searchTerm}%", "%{$searchTerm}%"];

    if ($userAge !== null && $userAge < 18) {
        $productsQuery .= " AND p.age_restricted = 0";
    }

    $productsQuery .= " GROUP BY p.id ORDER BY relevance DESC, p.featured DESC, p.created_at DESC LIMIT 24";

    $stmt = $db->prepare($productsQuery);
    $stmt->execute($searchParams);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Buscar en drops
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as total_products,
                          (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                          (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price,
                          MATCH(ad.drop_name, ad.description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   WHERE ad.status = 'active' 
                   AND (MATCH(ad.drop_name, ad.description) AGAINST(? IN NATURAL LANGUAGE MODE)
                        OR ad.drop_name LIKE ?
                        OR ad.description LIKE ?)
                   AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')
                   ORDER BY relevance DESC, ad.created_at DESC
                   LIMIT 12";

    $stmt = $db->prepare($dropsQuery);
    $stmt->execute($searchParams);
    $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener categorías para filtros
    $categoriesQuery = "SELECT * FROM categories ORDER BY name";
    $stmt = $db->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/search_results.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

   /**
     * Actualizar stock de producto (AJAX)
     */
    public function updateStock() {
        if (!$this->checkAdminAccess()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos']);
            exit;
        }

        $productId = intval($_POST['product_id'] ?? 0);
        $newStock = intval($_POST['new_stock'] ?? 0);
        $reason = sanitizeInput($_POST['reason'] ?? 'Actualización manual');

        $database = new Database();
        $db = $database->getConnection();
        $product = new Product($db);
        $product->id = $productId;

        if ($product->updateStock($newStock, $reason, $_SESSION['user_id'])) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Stock actualizado correctamente',
                'new_stock' => $newStock
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Error al actualizar stock'
            ]);
        }
        exit;
    }

    /**
     * Eliminar producto (AJAX)
     */
    public function deleteProduct() {
        if (!$this->checkAdminAccess()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos']);
            exit;
        }

        $productId = intval($_POST['product_id'] ?? 0);

        $database = new Database();
        $db = $database->getConnection();

        // Verificar permisos
        $query = "SELECT name, admin_id FROM products WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $productId]);

        if ($stmt->rowCount() === 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
            exit;
        }

        $productData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($productData['admin_id'] != $_SESSION['user_id']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos para eliminar este producto']);
            exit;
        }

        $product = new Product($db);
        $product->id = $productId;

        if ($product->delete()) {
            logActivity('Eliminación de Producto', "Producto eliminado: {$productData['name']} (ID: {$productId})");
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Producto eliminado correctamente'
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Error al eliminar producto'
            ]);
        }
        exit;
    }

    /**
     * Eliminar imagen de producto (AJAX)
     */
    public function deleteProductImage() {
        if (!$this->checkAdminAccess()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos']);
            exit;
        }

        $imageId = intval($_POST['image_id'] ?? 0);

        $database = new Database();
        $db = $database->getConnection();

        // Verificar permisos
        $query = "SELECT pi.*, p.admin_id 
                  FROM product_images pi
                  INNER JOIN products p ON pi.product_id = p.id
                  WHERE pi.id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $imageId]);

        if ($stmt->rowCount() === 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Imagen no encontrada']);
            exit;
        }

        $imageData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($imageData['admin_id'] != $_SESSION['user_id']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos']);
            exit;
        }

        try {
            // Eliminar archivo físico
            if (file_exists($imageData['image_path'])) {
                unlink($imageData['image_path']);
            }

            // Eliminar registro de la base de datos
            $query = "DELETE FROM product_images WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $imageId]);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Imagen eliminada correctamente'
            ]);

        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Error al eliminar imagen'
            ]);
        }
        exit;
    }

    /**
     * Activar/Desactivar oferta (AJAX)
     */
    public function toggleOffer() {
        if (!$this->checkAdminAccess()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permisos']);
            exit;
        }

        $offerId = intval($_POST['offer_id'] ?? 0);
        $isActive = intval($_POST['is_active'] ?? 0);

        $database = new Database();
        $db = $database->getConnection();

        // Verificar permisos
        $query = "SELECT title FROM product_offers WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Oferta no encontrada']);
            exit;
        }

        $offerData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Actualizar estado
        $query = "UPDATE product_offers SET is_active = :is_active, updated_at = NOW() WHERE id = :id";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([':is_active' => $isActive, ':id' => $offerId])) {
            $status = $isActive ? 'activada' : 'desactivada';
            logActivity('Cambio de Estado de Oferta', "Oferta {$status}: {$offerData['title']} (ID: {$offerId})");
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => "Oferta {$status} correctamente"
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Error al actualizar oferta'
            ]);
        }
        exit;
    }

    /**
     * Generar código único para drop
     */
    private function generateDropCode() {
        $database = new Database();
        $db = $database->getConnection();

        do {
            $code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 3)) . '-' . 
                    rand(10, 99);
            
            $query = "SELECT id FROM admin_drops WHERE drop_code = :code";
            $stmt = $db->prepare($query);
            $stmt->execute([':code' => $code]);
        } while ($stmt->rowCount() > 0);

        return $code;
    }

    /**
     * Manejar subida de imagen única
     */
    private function handleImageUpload($fieldName, $folder = 'products') {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file = $_FILES[$fieldName];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        // Validar tipo
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Tipo de archivo no permitido. Solo JPG, PNG, GIF y WebP');
        }

        // Validar tamaño
        if ($file['size'] > $maxSize) {
            throw new Exception('El archivo es demasiado grande (máximo 5MB)');
        }

        // Crear directorio si no existe
        $uploadDir = "public/uploads/{$folder}/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generar nombre único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid($folder . '_') . '.' . $extension;
        $uploadPath = $uploadDir . $fileName;

        // Mover archivo
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $uploadPath;
        } else {
            throw new Exception('Error al subir la imagen');
        }
    }

/**
 * Función simplificada para manejar imágenes de producto
 * Reemplaza la función handleProductImages() en ProductController.php
 */

private function handleProductImages($productId, $files) {
    // Si no hay archivos, no es un error
    if (empty($files) || empty($files['name']) || empty($files['name'][0])) {
        return true;
    }

    // Crear directorio si no existe
    $uploadDir = 'public/uploads/products/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            throw new Exception("No se pudo crear el directorio de imágenes");
        }
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $uploadedCount = 0;
    $errors = [];

    // NUEVA CONEXIÓN SEPARADA PARA EVITAR BLOQUEOS
    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar si ya hay imagen principal (SIN TRANSACCIÓN)
        $query = "SELECT COUNT(*) as count FROM product_images WHERE product_id = ? AND is_primary = 1";
        $stmt = $db->prepare($query);
        $stmt->execute([$productId]);
        $hasPrimary = $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;

        // Procesar cada archivo
        for ($i = 0; $i < count($files['name']); $i++) {
            // Verificar errores de subida
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "Error en archivo: " . $this->getUploadErrorMessage($files['error'][$i]);
                continue;
            }

            $fileName = $files['name'][$i];
            $fileType = $files['type'][$i];
            $fileSize = $files['size'][$i];
            $fileTmp = $files['tmp_name'][$i];

            // Validaciones básicas
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = "Tipo de archivo no válido: $fileName";
                continue;
            }

            if ($fileSize > $maxSize) {
                $errors[] = "Archivo muy grande: $fileName";
                continue;
            }

            if (!file_exists($fileTmp) || !is_uploaded_file($fileTmp)) {
                $errors[] = "Archivo temporal no válido: $fileName";
                continue;
            }

            // Generar nombre único
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $uniqueName = 'product_' . $productId . '_' . uniqid() . '.' . $extension;
            $uploadPath = $uploadDir . $uniqueName;

            // Mover archivo ANTES de la base de datos
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                // Verificar que el archivo se movió
                if (file_exists($uploadPath)) {
                    // Determinar si es imagen principal
                    $isPrimary = ($uploadedCount === 0 && !$hasPrimary) ? 1 : 0;

                    // INSERCIÓN INDIVIDUAL SIN TRANSACCIÓN LARGA
                    try {
                        $query = "INSERT INTO product_images (product_id, image_path, is_primary, sort_order, created_at) 
                                  VALUES (?, ?, ?, ?, NOW())";
                        
                        $stmt = $db->prepare($query);
                        if ($stmt->execute([$productId, $uploadPath, $isPrimary, $uploadedCount])) {
                            $uploadedCount++;
                            if ($isPrimary) {
                                $hasPrimary = true;
                            }
                            error_log("SUCCESS: Imagen guardada: $uploadPath");
                        } else {
                            $errors[] = "Error al guardar imagen en BD: $fileName";
                            // Eliminar archivo si falla la BD
                            if (file_exists($uploadPath)) {
                                unlink($uploadPath);
                            }
                        }
                    } catch (Exception $e) {
                        $errors[] = "Error BD para $fileName: " . $e->getMessage();
                        // Eliminar archivo si falla la BD
                        if (file_exists($uploadPath)) {
                            unlink($uploadPath);
                        }
                    }
                } else {
                    $errors[] = "Archivo no se guardó correctamente: $fileName";
                }
            } else {
                $errors[] = "Error al mover archivo: $fileName";
            }
        }

        // Si hay errores pero se subieron algunas imágenes
        if (!empty($errors) && $uploadedCount > 0) {
            error_log("WARNING: Errores durante subida: " . implode('; ', $errors));
        } elseif (!empty($errors)) {
            throw new Exception("Errores en subida: " . implode(', ', array_slice($errors, 0, 2)));
        }

        return $uploadedCount > 0;

    } catch (Exception $e) {
        error_log("ERROR en handleProductImages: " . $e->getMessage());
        throw $e;
    }
}
/**
 * Verificar y crear directorio si no existe
 */
private function ensureDirectoryExists($dir) {
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) {
            error_log("ERROR: No se pudo crear directorio: $dir");
            return false;
        }
        error_log("INFO: Directorio creado: $dir");
    }
    
    if (!is_writable($dir)) {
        if (!chmod($dir, 0755)) {
            error_log("ERROR: No se pudieron establecer permisos en: $dir");
            return false;
        }
        error_log("INFO: Permisos establecidos en: $dir");
    }
    
    return true;
}
public function testImageUpload() {
    if (!$this->checkAdminAccess()) return;
    
    echo "<h3>Test de Configuración</h3>";
    echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
    echo "post_max_size: " . ini_get('post_max_size') . "<br>";
    echo "max_file_uploads: " . ini_get('max_file_uploads') . "<br>";
    echo "Directorio existe: " . (is_dir('public/uploads/products/') ? 'Sí' : 'No') . "<br>";
    echo "Directorio escribible: " . (is_writable('public/uploads/products/') ? 'Sí' : 'No') . "<br>";
    
    // Test de base de datos
    try {
        $database = new Database();
        $db = $database->getConnection();
        $query = "SELECT COUNT(*) as count FROM product_images";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo "Tabla product_images: Funciona<br>";
    } catch (Exception $e) {
        echo "Error en tabla: " . $e->getMessage() . "<br>";
    }
}
/**
 * Obtener mensaje de error de subida
 */
private function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return 'El archivo excede el tamaño máximo permitido por el servidor';
        case UPLOAD_ERR_FORM_SIZE:
            return 'El archivo excede el tamaño máximo del formulario';
        case UPLOAD_ERR_PARTIAL:
            return 'El archivo se subió parcialmente';
        case UPLOAD_ERR_NO_FILE:
            return 'No se subió ningún archivo';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Falta el directorio temporal';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Error al escribir archivo en disco';
        case UPLOAD_ERR_EXTENSION:
            return 'Subida detenida por extensión';
        default:
            return 'Error desconocido en la subida';
    }
}

/**
 * Formatear bytes a formato legible
 */
private function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Método de depuración para verificar configuración del servidor
 */
public function debugUploadConfig() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $uploadDir = 'public/uploads/products/';
    
    $info = [
        'php_version' => PHP_VERSION,
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_file_uploads' => ini_get('max_file_uploads'),
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'temp_dir' => sys_get_temp_dir(),
        'temp_dir_writable' => is_writable(sys_get_temp_dir()),
        'upload_dir_exists' => is_dir($uploadDir),
        'upload_dir_writable' => is_writable($uploadDir),
        'upload_dir_permissions' => is_dir($uploadDir) ? substr(sprintf('%o', fileperms($uploadDir)), -4) : 'N/A',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'N/A',
        'current_working_dir' => getcwd(),
        'file_uploads_enabled' => ini_get('file_uploads') ? 'Yes' : 'No'
    ];

    // Crear directorio si no existe para la prueba
    if (!is_dir($uploadDir)) {
        $info['directory_creation_attempt'] = mkdir($uploadDir, 0755, true) ? 'Success' : 'Failed';
    }

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'info' => $info
    ]);
    exit;
}
/**
 * Método auxiliar para verificar permisos del directorio
 * Agregar este método también al ProductController.php
 */
private function checkDirectoryPermissions() {
    $uploadDir = 'public/uploads/products/';
    
    // Crear directorio si no existe
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            error_log("Directorio creado: $uploadDir");
        } else {
            error_log("Error al crear directorio: $uploadDir");
            return false;
        }
    }
    
    // Verificar permisos
    if (!is_writable($uploadDir)) {
        error_log("Directorio sin permisos de escritura: $uploadDir");
        
        // Intentar cambiar permisos
        if (chmod($uploadDir, 0755)) {
            error_log("Permisos cambiados para: $uploadDir");
        } else {
            error_log("No se pudieron cambiar permisos: $uploadDir");
            return false;
        }
    }
    
    return true;
}
/**
 * Métodos adicionales para agregar al ProductController.php
 * Agregar estos métodos después de los existentes
 */

/**
 * Obtener drops para ofertas (AJAX)
 */
public function getDropsForOffer() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "SELECT ad.*, c.name as category_name,
                         (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count,
                         (SELECT AVG(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as avg_price
                  FROM admin_drops ad
                  LEFT JOIN categories c ON ad.category_id = c.id
                  WHERE ad.admin_id = :admin_id AND ad.status = 'active'
                  ORDER BY ad.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $_SESSION['user_id']]);
        $drops = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'drops' => $drops
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al cargar drops: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Eliminar oferta (AJAX)
 */
public function deleteOffer() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $offerId = intval($_POST['offer_id'] ?? 0);

    if (!$offerId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de oferta no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verificar permisos
        $query = "SELECT title FROM product_offers WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Oferta no encontrada o sin permisos');
        }

        $offerData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Eliminar oferta
        $query = "DELETE FROM product_offers WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

        logActivity('Eliminación de Oferta', "Oferta eliminada: {$offerData['title']} (ID: {$offerId})");

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Oferta eliminada exitosamente'
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar oferta: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Editar oferta existente
 */
public function editOffer() {
    if (!$this->checkAdminAccess()) return;

    $offerId = intval($_GET['id'] ?? 0);
    if (!$offerId) {
        setWarningMessage('ID de oferta no válido');
        redirect('index.php?controller=product&action=manageOffers');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processEditOffer($offerId);
        return;
    }

    // Obtener datos de la oferta
    $query = "SELECT po.*, 
                     p.name as product_name,
                     ad.drop_name,
                     CASE 
                         WHEN po.product_id IS NOT NULL THEN 'product'
                         ELSE 'drop'
                     END as offer_type
              FROM product_offers po
              LEFT JOIN products p ON po.product_id = p.id
              LEFT JOIN admin_drops ad ON po.drop_id = ad.id
              WHERE po.id = :id AND po.admin_id = :admin_id";

    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

    if ($stmt->rowCount() === 0) {
        setWarningMessage('Oferta no encontrada');
        redirect('index.php?controller=product&action=manageOffers');
        return;
    }

    $offerData = $stmt->fetch(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'admin/edit_offer.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Procesar edición de oferta
 */
private function processEditOffer($offerId) {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $discountPercentage = floatval($_POST['discount_percentage'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';

    // Validaciones
    if (empty($title) || $discountPercentage <= 0 || $discountPercentage > 90) {
        setWarningMessage('Por favor, complete todos los campos correctamente');
        return;
    }

    if (empty($startDate) || empty($endDate)) {
        setWarningMessage('Las fechas son obligatorias');
        return;
    }

    if (strtotime($endDate) <= strtotime($startDate)) {
        setWarningMessage('La fecha de fin debe ser posterior a la fecha de inicio');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener datos actuales
        $query = "SELECT * FROM product_offers WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Oferta no encontrada');
        }

        $currentOffer = $stmt->fetch(PDO::FETCH_ASSOC);

        // Recalcular precios
        $originalPrice = 0;
        
        if ($currentOffer['product_id']) {
            $query = "SELECT price FROM products WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $currentOffer['product_id']]);
            $productData = $stmt->fetch(PDO::FETCH_ASSOC);
            $originalPrice = $productData['price'];
        } else {
            $query = "SELECT AVG(p.price) as avg_price FROM products p WHERE p.drop_id = :drop_id AND p.status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->execute([':drop_id' => $currentOffer['drop_id']]);
            $dropData = $stmt->fetch(PDO::FETCH_ASSOC);
            $originalPrice = $dropData['avg_price'];
        }

        $discountedPrice = $this->roundToColombian($originalPrice * (1 - $discountPercentage / 100));

        // Verificar conflictos de fechas (excluyendo la oferta actual)
        $conflictQuery = "SELECT id FROM product_offers 
                          WHERE id != :current_id
                          AND (product_id = :product_id OR drop_id = :drop_id)
                          AND is_active = 1 
                          AND (
                              (:start_date BETWEEN start_date AND end_date) OR
                              (:end_date BETWEEN start_date AND end_date) OR
                              (start_date BETWEEN :start_date2 AND :end_date2)
                          )";
        
        $stmt = $db->prepare($conflictQuery);
        $stmt->execute([
            ':current_id' => $offerId,
            ':product_id' => $currentOffer['product_id'],
            ':drop_id' => $currentOffer['drop_id'],
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':start_date2' => $startDate,
            ':end_date2' => $endDate
        ]);

        if ($stmt->rowCount() > 0) {
            throw new Exception('Ya existe una oferta activa en el período seleccionado');
        }

        // Actualizar oferta
        $query = "UPDATE product_offers SET 
                    title = :title,
                    description = :description,
                    discount_percentage = :discount_percentage,
                    original_price = :original_price,
                    discounted_price = :discounted_price,
                    start_date = :start_date,
                    end_date = :end_date,
                    updated_at = NOW()
                  WHERE id = :id AND admin_id = :admin_id";

        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':discount_percentage' => $discountPercentage,
            ':original_price' => $originalPrice,
            ':discounted_price' => $discountedPrice,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':id' => $offerId,
            ':admin_id' => $_SESSION['user_id']
        ]);

        if ($result) {
            setSuccessMessage('Oferta actualizada exitosamente');
            logActivity('Edición de Oferta', "Oferta editada: {$title} (ID: {$offerId})");
            redirect('index.php?controller=product&action=manageOffers');
        } else {
            throw new Exception('Error al actualizar la oferta');
        }

    } catch (Exception $e) {
        setWarningMessage('Error al actualizar oferta: ' . $e->getMessage());
    }
}

/**
 * Duplicar oferta existente
 */
public function duplicateOffer() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $offerId = intval($_POST['offer_id'] ?? 0);

    if (!$offerId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID de oferta no válido']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener datos de la oferta original
        $query = "SELECT * FROM product_offers WHERE id = :id AND admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $offerId, ':admin_id' => $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Oferta no encontrada');
        }

        $originalOffer = $stmt->fetch(PDO::FETCH_ASSOC);

        // Crear nueva oferta con datos duplicados
        $newTitle = $originalOffer['title'] . ' (Copia)';
        
        // Establecer nuevas fechas (comenzar en 1 hora, durar lo mismo)
        $now = date('Y-m-d H:i:s');
        $originalDuration = strtotime($originalOffer['end_date']) - strtotime($originalOffer['start_date']);
        $newStartDate = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $newEndDate = date('Y-m-d H:i:s', strtotime($newStartDate) + $originalDuration);

        $query = "INSERT INTO product_offers (
                    product_id, drop_id, discount_percentage, original_price, discounted_price,
                    start_date, end_date, title, description, is_active, admin_id, created_at
                  ) VALUES (
                    :product_id, :drop_id, :discount_percentage, :original_price, :discounted_price,
                    :start_date, :end_date, :title, :description, 0, :admin_id, NOW()
                  )";

        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':product_id' => $originalOffer['product_id'],
            ':drop_id' => $originalOffer['drop_id'],
            ':discount_percentage' => $originalOffer['discount_percentage'],
            ':original_price' => $originalOffer['original_price'],
            ':discounted_price' => $originalOffer['discounted_price'],
            ':start_date' => $newStartDate,
            ':end_date' => $newEndDate,
            ':title' => $newTitle,
            ':description' => $originalOffer['description'],
            ':admin_id' => $_SESSION['user_id']
        ]);

        if ($result) {
            $newOfferId = $db->lastInsertId();
            logActivity('Duplicación de Oferta', "Oferta duplicada: {$newTitle} (ID: {$newOfferId})");

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Oferta duplicada exitosamente',
                'new_offer_id' => $newOfferId
            ]);
        } else {
            throw new Exception('Error al duplicar la oferta');
        }

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al duplicar oferta: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Obtener estadísticas de ofertas (AJAX)
 */
public function getOffersStats() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $stats = [];
        $adminId = $_SESSION['user_id'];

        // Ofertas activas
        $query = "SELECT COUNT(*) as count FROM product_offers 
                  WHERE admin_id = :admin_id AND is_active = 1 
                  AND NOW() BETWEEN start_date AND end_date";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Ofertas programadas
        $query = "SELECT COUNT(*) as count FROM product_offers 
                  WHERE admin_id = :admin_id AND is_active = 1 
                  AND start_date > NOW()";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['scheduled'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Ofertas vencidas
        $query = "SELECT COUNT(*) as count FROM product_offers 
                  WHERE admin_id = :admin_id AND end_date < NOW()";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $stats['expired'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Ahorro total de ofertas activas
        $query = "SELECT SUM(original_price - discounted_price) as total_savings 
                  FROM product_offers 
                  WHERE admin_id = :admin_id AND is_active = 1 
                  AND NOW() BETWEEN start_date AND end_date";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $adminId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_savings'] = $result['total_savings'] ?: 0;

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
 * Validar disponibilidad de fechas para ofertas
 */
public function validateOfferDates() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $productId = intval($_POST['product_id'] ?? 0) ?: null;
    $dropId = intval($_POST['drop_id'] ?? 0) ?: null;
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $excludeOfferId = intval($_POST['exclude_offer_id'] ?? 0) ?: null;

    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "SELECT id, title FROM product_offers 
                  WHERE (product_id = :product_id OR drop_id = :drop_id)
                  AND is_active = 1";
        
        if ($excludeOfferId) {
            $query .= " AND id != :exclude_offer_id";
        }
        
        $query .= " AND (
                      (:start_date BETWEEN start_date AND end_date) OR
                      (:end_date BETWEEN start_date AND end_date) OR
                      (start_date BETWEEN :start_date2 AND :end_date2)
                    )";
        
        $stmt = $db->prepare($query);
        $params = [
            ':product_id' => $productId,
            ':drop_id' => $dropId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':start_date2' => $startDate,
            ':end_date2' => $endDate
        ];
        
        if ($excludeOfferId) {
            $params[':exclude_offer_id'] = $excludeOfferId;
        }
        
        $stmt->execute($params);
        $conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'has_conflicts' => count($conflicts) > 0,
            'conflicts' => $conflicts
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error al validar fechas: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Redondeo lógico para pesos colombianos
 */
private function roundToColombian($price) {
    if ($price >= 10000) {
        return round($price / 100) * 100;
    }
    
    if ($price >= 1000) {
        return round($price / 50) * 50;
    }
    
    return round($price / 10) * 10;
}

/**
 * Ver drop público (sin restricciones de administrador)
 */
public function viewDropPublic() {
    $dropId = intval($_GET['id'] ?? 0);
    if (!$dropId) {
        setWarningMessage('Drop no encontrado');
        redirect('index.php');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Obtener información del drop (versión pública)
    $query = "SELECT ad.*, c.name as category_name, u.username as admin_username,
                     (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as total_products,
                     (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                     (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price,
                     (SELECT AVG(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as avg_price,
                     CASE 
                         WHEN po.id IS NOT NULL AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date 
                         THEN po.discount_percentage 
                         ELSE 0 
                     END as current_discount,
                     CASE 
                         WHEN po.id IS NOT NULL AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date 
                         THEN po.title 
                         ELSE NULL 
                     END as offer_title,
                     CASE 
                         WHEN po.id IS NOT NULL AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date 
                         THEN po.end_date 
                         ELSE NULL 
                     END as offer_end_date
              FROM admin_drops ad
              LEFT JOIN categories c ON ad.category_id = c.id
              LEFT JOIN users u ON ad.admin_id = u.id
              LEFT JOIN product_offers po ON ad.id = po.drop_id AND po.is_active = 1 AND NOW() BETWEEN po.start_date AND po.end_date
              WHERE ad.id = :drop_id 
              AND ad.status = 'active'
              AND (ad.start_date IS NULL OR ad.start_date <= NOW())
              AND (ad.end_date IS NULL OR ad.end_date >= NOW())";

    $stmt = $db->prepare($query);
    $stmt->execute([':drop_id' => $dropId]);

    if ($stmt->rowCount() === 0) {
        setWarningMessage('Drop no encontrado o no disponible');
        redirect('index.php');
        return;
    }

    $drop = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar que tenga productos
    if ($drop['total_products'] == 0) {
        setWarningMessage('Este drop no tiene productos disponibles');
        redirect('index.php');
        return;
    }

    // Obtener edad del usuario para restricciones
    $userAge = $this->getUserAge();

    // Obtener productos del drop con filtros de edad
    $productsQuery = "SELECT p.*, c.name as category_name,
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
                      LEFT JOIN categories c ON p.category_id = c.id
                      LEFT JOIN product_offers po ON p.id = po.product_id 
                                                   AND po.is_active = 1 
                                                   AND NOW() BETWEEN po.start_date AND po.end_date
                      WHERE p.drop_id = :drop_id 
                      AND p.status = 'active'";

    // Aplicar filtro de edad si el usuario está logueado y es menor de edad
    if ($userAge !== null && $userAge < 18) {
        $productsQuery .= " AND p.age_restricted = 0";
    }

    $productsQuery .= " ORDER BY p.featured DESC, p.created_at DESC";

    $stmt = $db->prepare($productsQuery);
    $stmt->execute([':drop_id' => $dropId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener drops relacionados (misma categoría, excluyendo el actual)
    $relatedDropsQuery = "SELECT ad.*, 
                                 (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count,
                                 (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                                 (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price
                          FROM admin_drops ad
                          WHERE ad.category_id = :category_id 
                          AND ad.id != :current_drop_id
                          AND ad.status = 'active'
                          AND (ad.start_date IS NULL OR ad.start_date <= NOW())
                          AND (ad.end_date IS NULL OR ad.end_date >= NOW())
                          AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')
                          ORDER BY ad.created_at DESC
                          LIMIT 6";

    $stmt = $db->prepare($relatedDropsQuery);
    $stmt->execute([
        ':category_id' => $drop['category_id'],
        ':current_drop_id' => $dropId
    ]);
    $relatedDrops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener estadísticas adicionales del drop
    $statsQuery = "SELECT 
                          COUNT(CASE WHEN p.type = 'stock' THEN 1 END) as stock_products,
                          COUNT(CASE WHEN p.type = 'custom_order' THEN 1 END) as custom_products,
                          COUNT(CASE WHEN p.featured = 1 THEN 1 END) as featured_products,
                          AVG(CASE WHEN p.type = 'custom_order' THEN p.estimated_delivery_days END) as avg_delivery_days
                   FROM products p 
                   WHERE p.drop_id = :drop_id AND p.status = 'active'";

    $stmt = $db->prepare($statsQuery);
    $stmt->execute([':drop_id' => $dropId]);
    $dropStats = $stmt->fetch(PDO::FETCH_ASSOC);

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'product/view_drop_public.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}
/**
 * HERRAMIENTA DE DIAGNÓSTICO PARA OFERTAS
 * Agregar estos métodos al ProductController.php para debugging
 */

/**
 * Diagnóstico completo del sistema de ofertas
 */
public function diagnosticOffers() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $diagnostic = [];

        // 1. Verificar estructura de tablas
        $diagnostic['table_structure'] = $this->checkTableStructure($db);

        // 2. Obtener todas las ofertas
        $diagnostic['all_offers'] = $this->getAllOffersWithRelations($db);

        // 3. Verificar ofertas huérfanas (sin relaciones)
        $diagnostic['orphan_offers'] = $this->getOrphanOffers($db);

        // 4. Verificar foreign keys
        $diagnostic['foreign_keys'] = $this->checkForeignKeys($db);

        // 5. Estadísticas generales
        $diagnostic['stats'] = $this->getOfferStats($db);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'diagnostic' => $diagnostic
        ], JSON_PRETTY_PRINT);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error en diagnóstico: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Verificar estructura de tablas relacionadas con ofertas
 */
private function checkTableStructure($db) {
    $tables = ['product_offers', 'offer_products', 'offer_drops', 'offer_general_config'];
    $structure = [];

    foreach ($tables as $table) {
        try {
            $query = "DESCRIBE $table";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $structure[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $structure[$table] = "ERROR: " . $e->getMessage();
        }
    }

    return $structure;
}

/**
 * Obtener todas las ofertas con sus relaciones
 */
private function getAllOffersWithRelations($db) {
    $query = "SELECT 
                po.*,
                (SELECT COUNT(*) FROM offer_products op WHERE op.offer_id = po.id) as product_count,
                (SELECT COUNT(*) FROM offer_drops od WHERE od.offer_id = po.id) as drop_count,
                (SELECT COUNT(*) FROM offer_general_config ogc WHERE ogc.offer_id = po.id) as general_config_count,
                (SELECT GROUP_CONCAT(op2.product_id) FROM offer_products op2 WHERE op2.offer_id = po.id) as product_ids,
                (SELECT GROUP_CONCAT(od2.drop_id) FROM offer_drops od2 WHERE od2.offer_id = po.id) as drop_ids
              FROM product_offers po 
              WHERE po.admin_id = :admin_id
              ORDER BY po.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Encontrar ofertas huérfanas (sin relaciones)
 */
private function getOrphanOffers($db) {
    $query = "SELECT po.* 
              FROM product_offers po
              LEFT JOIN offer_products op ON po.id = op.offer_id
              LEFT JOIN offer_drops od ON po.id = od.offer_id
              LEFT JOIN offer_general_config ogc ON po.id = ogc.offer_id
              WHERE po.admin_id = :admin_id
              AND op.offer_id IS NULL 
              AND od.offer_id IS NULL 
              AND ogc.offer_id IS NULL";

    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Verificar foreign keys
 */
private function checkForeignKeys($db) {
    $query = "SELECT 
                TABLE_NAME,
                COLUMN_NAME,
                CONSTRAINT_NAME,
                REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
              FROM information_schema.KEY_COLUMN_USAGE 
              WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME IN ('offer_products', 'offer_drops', 'offer_general_config')";

    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtener estadísticas de ofertas
 */
private function getOfferStats($db) {
    $stats = [];

    // Total de ofertas por tipo
    $query = "SELECT offer_type, COUNT(*) as count 
              FROM product_offers 
              WHERE admin_id = :admin_id 
              GROUP BY offer_type";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ofertas con y sin relaciones
    $query = "SELECT 
                SUM(CASE WHEN (SELECT COUNT(*) FROM offer_products op WHERE op.offer_id = po.id) > 0 THEN 1 ELSE 0 END) as with_products,
                SUM(CASE WHEN (SELECT COUNT(*) FROM offer_drops od WHERE od.offer_id = po.id) > 0 THEN 1 ELSE 0 END) as with_drops,
                SUM(CASE WHEN (SELECT COUNT(*) FROM offer_general_config ogc WHERE ogc.offer_id = po.id) > 0 THEN 1 ELSE 0 END) as with_general_config,
                COUNT(*) as total
              FROM product_offers po
              WHERE po.admin_id = :admin_id";
    $stmt = $db->prepare($query);
    $stmt->execute([':admin_id' => $_SESSION['user_id']]);
    $stats['relations'] = $stmt->fetch(PDO::FETCH_ASSOC);

    return $stats;
}

/**
 * Reparar ofertas huérfanas (intenta crear las relaciones faltantes)
 */
public function repairOrphanOffers() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $repaired = 0;
        $errors = [];

        // Obtener ofertas huérfanas
        $orphans = $this->getOrphanOffers($db);

        foreach ($orphans as $offer) {
            try {
                $db->beginTransaction();

                switch ($offer['offer_type']) {
                    case 'single_product':
                        if ($offer['product_id']) {
                            $query = "INSERT IGNORE INTO offer_products (offer_id, product_id, created_at) VALUES (?, ?, NOW())";
                            $stmt = $db->prepare($query);
                            $stmt->execute([$offer['id'], $offer['product_id']]);
                            $repaired++;
                        }
                        break;

                    case 'single_drop':
                        if ($offer['drop_id']) {
                            $query = "INSERT IGNORE INTO offer_drops (offer_id, drop_id, created_at) VALUES (?, ?, NOW())";
                            $stmt = $db->prepare($query);
                            $stmt->execute([$offer['id'], $offer['drop_id']]);
                            $repaired++;
                        }
                        break;

                    case 'general':
                        $query = "INSERT IGNORE INTO offer_general_config (offer_id, category_ids, include_independent, include_drops, created_at) 
                                  VALUES (?, '[]', 1, 1, NOW())";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$offer['id']]);
                        $repaired++;
                        break;
                }

                $db->commit();

            } catch (Exception $e) {
                $db->rollback();
                $errors[] = "Oferta ID {$offer['id']}: " . $e->getMessage();
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => "Reparación completada. $repaired ofertas reparadas.",
            'repaired' => $repaired,
            'errors' => $errors
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error en reparación: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Limpiar ofertas huérfanas (elimina ofertas sin relaciones válidas)
 */
public function cleanOrphanOffers() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener ofertas huérfanas
        $orphans = $this->getOrphanOffers($db);
        $cleaned = 0;

        foreach ($orphans as $offer) {
            $query = "DELETE FROM product_offers WHERE id = ? AND admin_id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$offer['id'], $_SESSION['user_id']])) {
                $cleaned++;
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => "$cleaned ofertas huérfanas eliminadas",
            'cleaned' => $cleaned
        ]);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error en limpieza: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * Test de creación de oferta simple (para debugging)
 */
public function testOfferCreation() {
    if (!$this->checkAdminAccess()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sin permisos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Obtener un producto del admin para testing
        $query = "SELECT id, name, price FROM products WHERE admin_id = ? AND status = 'active' LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception('No tienes productos activos para testing');
        }

        // Crear oferta de prueba
        $title = "Test Oferta " . date('Y-m-d H:i:s');
        $description = "Oferta de prueba para diagnóstico";
        $discountPercentage = 10;
        $startDate = date('Y-m-d H:i:s');
        $endDate = date('Y-m-d H:i:s', strtotime('+1 day'));

        $offerId = $this->createSingleProductOfferCorrected(
            $db, $title, $description, $discountPercentage, 
            $startDate, $endDate, $product['id']
        );

        // Verificar que se creó correctamente
        $verifyQuery = "SELECT po.*, 
                               (SELECT COUNT(*) FROM offer_products op WHERE op.offer_id = po.id) as product_relations
                        FROM product_offers po 
                        WHERE po.id = ?";
        $stmt = $db->prepare($verifyQuery);
        $stmt->execute([$offerId]);
        $createdOffer = $stmt->fetch(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Test completado exitosamente',
            'test_product' => $product,
            'created_offer' => $createdOffer,
            'offer_id' => $offerId
        ], JSON_PRETTY_PRINT);

    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error en test: ' . $e->getMessage()
        ]);
    }
    exit;
}
}