<?php
/**
 * Controlador del Carrito de Compras
 * Maneja todas las operaciones del carrito y proceso de checkout
 */

require_once MODELS_PATH . 'Product.php';
require_once MODELS_PATH . 'User.php';

class CartController {

    /**
     * Inicializar carrito en sesión si no existe
     */
    private function initializeCart() {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
 * Obtener productos del carrito con detalles completos - VERSIÓN CORREGIDA
 */
private function getCartDetails() {
    $this->initializeCart();
    
    if (empty($_SESSION['cart'])) {
        return [];
    }

    $database = new Database();
    $db = $database->getConnection();
    
    $cartDetails = [];
    $totalOriginal = 0;
    $totalWithDiscounts = 0;
    $totalDiscount = 0;

    foreach ($_SESSION['cart'] as $productId => $quantity) {
        // Obtener datos completos del producto con ofertas - CONSULTA CORREGIDA
        $query = "SELECT p.*, c.name as category_name,
                         (SELECT pi.image_path FROM product_images pi 
                          WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                         -- Verificar ofertas de producto individual
                         CASE 
                             WHEN po_product.id IS NOT NULL AND po_product.is_active = 1 
                                  AND NOW() BETWEEN po_product.start_date AND po_product.end_date 
                             THEN po_product.discounted_price 
                             -- Verificar ofertas de drop
                             WHEN po_drop.id IS NOT NULL AND po_drop.is_active = 1 
                                  AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date 
                             THEN ROUND(p.price * (1 - po_drop.discount_percentage / 100), -1)
                             -- Verificar ofertas generales
                             WHEN po_general.id IS NOT NULL AND po_general.is_active = 1 
                                  AND NOW() BETWEEN po_general.start_date AND po_general.end_date
                                  AND (
                                      (ogc.include_independent = 1 AND p.is_independent = 1) OR
                                      (ogc.include_drops = 1 AND p.is_independent = 0)
                                  )
                                  AND (
                                      ogc.category_ids IS NULL OR 
                                      ogc.category_ids = '' OR
                                      FIND_IN_SET(p.category_id, REPLACE(REPLACE(REPLACE(ogc.category_ids, '[', ''), ']', ''), '\"', '')) > 0
                                  )
                             THEN ROUND(p.price * (1 - po_general.discount_percentage / 100), -1)
                             ELSE p.price 
                         END as current_price,
                         CASE 
                             WHEN po_product.id IS NOT NULL AND po_product.is_active = 1 
                                  AND NOW() BETWEEN po_product.start_date AND po_product.end_date 
                             THEN po_product.discount_percentage
                             WHEN po_drop.id IS NOT NULL AND po_drop.is_active = 1 
                                  AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date 
                             THEN po_drop.discount_percentage
                             WHEN po_general.id IS NOT NULL AND po_general.is_active = 1 
                                  AND NOW() BETWEEN po_general.start_date AND po_general.end_date
                                  AND (
                                      (ogc.include_independent = 1 AND p.is_independent = 1) OR
                                      (ogc.include_drops = 1 AND p.is_independent = 0)
                                  )
                                  AND (
                                      ogc.category_ids IS NULL OR 
                                      ogc.category_ids = '' OR
                                      FIND_IN_SET(p.category_id, REPLACE(REPLACE(REPLACE(ogc.category_ids, '[', ''), ']', ''), '\"', '')) > 0
                                  )
                             THEN po_general.discount_percentage
                             ELSE 0 
                         END as current_discount,
                         -- Título de la oferta activa
                         COALESCE(po_product.title, po_drop.title, po_general.title) as offer_title
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  -- Ofertas de producto individual
                  LEFT JOIN offer_products op ON p.id = op.product_id
                  LEFT JOIN product_offers po_product ON op.offer_id = po_product.id 
                                                       AND po_product.is_active = 1 
                                                       AND NOW() BETWEEN po_product.start_date AND po_product.end_date
                  -- Ofertas de drop
                  LEFT JOIN offer_drops od ON p.drop_id = od.drop_id
                  LEFT JOIN product_offers po_drop ON od.offer_id = po_drop.id 
                                                    AND po_drop.is_active = 1 
                                                    AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date
                  -- Ofertas generales
                  LEFT JOIN offer_general_config ogc ON (ogc.include_independent = 1 OR ogc.include_drops = 1)
                  LEFT JOIN product_offers po_general ON ogc.offer_id = po_general.id 
                                                       AND po_general.is_active = 1 
                                                       AND NOW() BETWEEN po_general.start_date AND po_general.end_date
                  WHERE p.id = :product_id AND p.status = 'active'
                  LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':product_id' => $productId]);
        
        if ($stmt->rowCount() > 0) {
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verificar disponibilidad
            if ($product['type'] === 'stock' && $product['stock'] < $quantity) {
                // Ajustar cantidad si no hay suficiente stock
                $quantity = max($product['stock'], 0);
                $_SESSION['cart'][$productId] = $quantity;
                
                if ($quantity === 0) {
                    unset($_SESSION['cart'][$productId]);
                    continue;
                }
            }
            
            $product['cart_quantity'] = $quantity;
            $product['line_total_original'] = $product['price'] * $quantity;
            $product['line_total_current'] = $product['current_price'] * $quantity;
            $product['line_discount'] = $product['line_total_original'] - $product['line_total_current'];
            
            $totalOriginal += $product['line_total_original'];
            $totalWithDiscounts += $product['line_total_current'];
            $totalDiscount += $product['line_discount'];
            
            $cartDetails[] = $product;
        } else {
            // Producto no disponible, eliminar del carrito
            unset($_SESSION['cart'][$productId]);
        }
    }

    return [
        'items' => $cartDetails,
        'totals' => [
            'subtotal_original' => $totalOriginal,
            'subtotal_current' => $totalWithDiscounts,
            'total_discount' => $totalDiscount,
            'shipping_cost' => $totalWithDiscounts >= 150000 ? 0 : 15000,
            'final_total' => $totalWithDiscounts + ($totalWithDiscounts >= 150000 ? 0 : 15000)
        ],
        'item_count' => array_sum($_SESSION['cart'])
    ];
}

/**
 * Agregar producto al carrito (AJAX) - CON PERSISTENCIA
 */
public function addToCart() {
    header('Content-Type: application/json');
    
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if (!$productId || $quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    // Verificar disponibilidad del producto
    $availability = $this->checkProductAvailabilitySimple($db, $productId, $quantity);
    
    if (!$availability['available']) {
        echo json_encode(['success' => false, 'message' => $availability['reason']]);
        exit;
    }

    $this->initializeCart();

    // Agregar o actualizar cantidad
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] += $quantity;
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }

    // Verificar límites de stock después de agregar
    $productData = $this->getProductDataSimple($db, $productId);
    if ($productData && $productData['type'] === 'stock') {
        if ($_SESSION['cart'][$productId] > $productData['stock']) {
            $_SESSION['cart'][$productId] = $productData['stock'];
            $quantity = $productData['stock'];
        }
    }

    // 🔥 GUARDAR EN BASE DE DATOS SI ESTÁ LOGUEADO
    if (isLoggedIn()) {
        $this->saveCartToDatabase();
    }

    $cartDetails = $this->getCartDetails();
    
    echo json_encode([
        'success' => true,
        'message' => 'Producto agregado al carrito',
        'cart_count' => $cartDetails['item_count'],
        'product_name' => $productData['name'] ?? 'Producto',
        'is_persistent' => isLoggedIn() // Indicar si se guardó permanentemente
    ]);
    exit;
}

/**
 * Obtener detalles para compra directa (sin afectar el carrito)
 */
private function getBuyNowDetails($productId, $quantity, $includeCart = false) {
    $database = new Database();
    $db = $database->getConnection();
    
    $buyNowItems = [];
    $totalOriginal = 0;
    $totalWithDiscounts = 0;
    $totalDiscount = 0;

    // Obtener datos del producto específico con ofertas
    $query = "SELECT p.*, c.name as category_name,
                     (SELECT pi.image_path FROM product_images pi 
                      WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                     -- Verificar ofertas de producto individual
                     CASE 
                         WHEN po_product.id IS NOT NULL AND po_product.is_active = 1 
                              AND NOW() BETWEEN po_product.start_date AND po_product.end_date 
                         THEN po_product.discounted_price 
                         -- Verificar ofertas de drop
                         WHEN po_drop.id IS NOT NULL AND po_drop.is_active = 1 
                              AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date 
                         THEN ROUND(p.price * (1 - po_drop.discount_percentage / 100), -1)
                         ELSE p.price 
                     END as current_price,
                     CASE 
                         WHEN po_product.id IS NOT NULL AND po_product.is_active = 1 
                              AND NOW() BETWEEN po_product.start_date AND po_product.end_date 
                         THEN po_product.discount_percentage
                         WHEN po_drop.id IS NOT NULL AND po_drop.is_active = 1 
                              AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date 
                         THEN po_drop.discount_percentage
                         ELSE 0 
                     END as current_discount
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              -- Ofertas de producto individual
              LEFT JOIN offer_products op ON p.id = op.product_id
              LEFT JOIN product_offers po_product ON op.offer_id = po_product.id 
                                                   AND po_product.is_active = 1 
                                                   AND NOW() BETWEEN po_product.start_date AND po_product.end_date
              -- Ofertas de drop
              LEFT JOIN offer_drops od ON p.drop_id = od.drop_id
              LEFT JOIN product_offers po_drop ON od.offer_id = po_drop.id 
                                                AND po_drop.is_active = 1 
                                                AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date
              WHERE p.id = :product_id AND p.status = 'active'
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':product_id' => $productId]);
    
    if ($stmt->rowCount() > 0) {
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verificar disponibilidad
        $availability = $this->checkProductAvailabilitySimple($db, $productId, $quantity);
        if (!$availability['available']) {
            throw new Exception($availability['reason']);
        }
        
        $product['cart_quantity'] = $quantity;
        $product['line_total_original'] = $product['price'] * $quantity;
        $product['line_total_current'] = $product['current_price'] * $quantity;
        $product['line_discount'] = $product['line_total_original'] - $product['line_total_current'];
        
        $totalOriginal += $product['line_total_original'];
        $totalWithDiscounts += $product['line_total_current'];
        $totalDiscount += $product['line_discount'];
        
        $buyNowItems[] = $product;
    } else {
        throw new Exception('Producto no disponible');
    }

    // Si se incluye el carrito, agregar sus items
    if ($includeCart && !empty($_SESSION['cart'])) {
        $cartDetails = $this->getCartDetails();
        foreach ($cartDetails['items'] as $cartItem) {
            if ($cartItem['id'] != $productId) { // Evitar duplicados
                $buyNowItems[] = $cartItem;
                $totalOriginal += $cartItem['line_total_original'];
                $totalWithDiscounts += $cartItem['line_total_current'];
                $totalDiscount += $cartItem['line_discount'];
            }
        }
    }

    return [
        'items' => $buyNowItems,
        'totals' => [
            'subtotal_original' => $totalOriginal,
            'subtotal_current' => $totalWithDiscounts,
            'total_discount' => $totalDiscount,
            'shipping_cost' => $totalWithDiscounts >= 150000 ? 0 : 15000,
            'final_total' => $totalWithDiscounts + ($totalWithDiscounts >= 150000 ? 0 : 15000)
        ],
        'item_count' => array_sum(array_column($buyNowItems, 'cart_quantity'))
    ];
}

/**
 * Establecer datos para compra directa (AJAX)
 */
public function setBuyNowData() {
    header('Content-Type: application/json');
    
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    $includeCart = isset($_POST['include_cart']) ? (bool)$_POST['include_cart'] : false;

    if (!$productId || $quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
        exit;
    }

    // Verificar disponibilidad del producto
    $database = new Database();
    $db = $database->getConnection();
    $availability = $this->checkProductAvailabilitySimple($db, $productId, $quantity);
    
    if (!$availability['available']) {
        echo json_encode(['success' => false, 'message' => $availability['reason']]);
        exit;
    }

    // Guardar datos en sesión
    $_SESSION['buy_now_data'] = [
        'product_id' => $productId,
        'quantity' => $quantity,
        'include_cart' => $includeCart,
        'timestamp' => time()
    ];

    echo json_encode(['success' => true, 'message' => 'Redirigiendo al checkout...']);
    exit;
}

/**
 * Actualizar cantidad en carrito (AJAX) - CON PERSISTENCIA
 */
public function updateQuantity() {
    header('Content-Type: application/json');
    
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);

    if (!$productId) {
        echo json_encode(['success' => false, 'message' => 'ID de producto inválido']);
        exit;
    }

    $this->initializeCart();

    if ($quantity <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        // Verificar disponibilidad
        $database = new Database();
        $db = $database->getConnection();
        
        $availability = $this->checkProductAvailabilitySimple($db, $productId, $quantity);
        
        if (!$availability['available']) {
            echo json_encode(['success' => false, 'message' => $availability['reason']]);
            exit;
        }

        $_SESSION['cart'][$productId] = $quantity;
    }

    // 🔥 GUARDAR EN BASE DE DATOS SI ESTÁ LOGUEADO
    if (isLoggedIn()) {
        $this->saveCartToDatabase();
    }

    $cartDetails = $this->getCartDetails();
    
    echo json_encode([
        'success' => true,
        'cart_count' => $cartDetails['item_count'],
        'cart_totals' => $cartDetails['totals'],
        'is_persistent' => isLoggedIn()
    ]);
    exit;
}


 /**
 * Eliminar producto del carrito (AJAX) - CON PERSISTENCIA
 */
public function removeFromCart() {
    header('Content-Type: application/json');
    
    $productId = intval($_POST['product_id'] ?? 0);

    if (!$productId) {
        echo json_encode(['success' => false, 'message' => 'ID de producto inválido']);
        exit;
    }

    $this->initializeCart();
    unset($_SESSION['cart'][$productId]);

    // 🔥 GUARDAR EN BASE DE DATOS SI ESTÁ LOGUEADO
    if (isLoggedIn()) {
        $this->saveCartToDatabase();
    }

    $cartDetails = $this->getCartDetails();
    
    echo json_encode([
        'success' => true,
        'message' => 'Producto eliminado del carrito',
        'cart_count' => $cartDetails['item_count'],
        'cart_totals' => $cartDetails['totals'],
        'is_persistent' => isLoggedIn()
    ]);
    exit;
}

    /**
 * Verificar disponibilidad de producto de forma simplificada
 */
private function checkProductAvailabilitySimple($db, $productId, $quantity = 1) {
    $query = "SELECT id, name, type, stock, status, age_restricted 
              FROM products 
              WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $productId]);

    if ($stmt->rowCount() === 0) {
        return [
            'available' => false,
            'reason' => 'Producto no encontrado'
        ];
    }

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar si está activo
    if ($product['status'] !== 'active') {
        return [
            'available' => false,
            'reason' => 'Producto no disponible'
        ];
    }

    // Verificar restricción de edad si el usuario está logueado
    if ($product['age_restricted'] && isLoggedIn()) {
        $userAge = $this->getUserAgeSimple($db, $_SESSION['user_id']);
        if ($userAge !== null && $userAge < 18) {
            return [
                'available' => false,
                'reason' => 'Producto restringido por edad'
            ];
        }
    }

    // Verificar stock para productos de inventario
    if ($product['type'] === 'stock') {
        if ($product['stock'] < $quantity) {
            if ($product['stock'] <= 0) {
                return [
                    'available' => false,
                    'reason' => 'Producto agotado'
                ];
            } else {
                return [
                    'available' => false,
                    'reason' => "Solo quedan {$product['stock']} unidades disponibles"
                ];
            }
        }
    }

    return [
        'available' => true,
        'reason' => 'Producto disponible'
    ];
}

/**
 * Obtener datos básicos del producto
 */
private function getProductDataSimple($db, $productId) {
    $query = "SELECT id, name, type, stock, status FROM products WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $productId]);
    
    if ($stmt->rowCount() > 0) {
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    return false;
}
    /**
 * Limpiar carrito completo (AJAX) - CON PERSISTENCIA
 */
public function clearCart() {
    header('Content-Type: application/json');
    
    $_SESSION['cart'] = [];

    // 🔥 LIMPIAR BASE DE DATOS SI ESTÁ LOGUEADO
    if (isLoggedIn()) {
        $this->clearDatabaseCart();
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Carrito vaciado',
        'cart_count' => 0,
        'is_persistent' => isLoggedIn()
    ]);
    exit;
}

/**
 * Obtener edad del usuario de forma simplificada
 */
private function getUserAgeSimple($db, $userId) {
    $query = "SELECT YEAR(CURDATE()) - YEAR(birthdate) - 
              (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(birthdate, '%m%d')) as age 
              FROM users WHERE id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':user_id' => $userId]);
    
    if ($stmt->rowCount() > 0) {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['age'];
    }
    
    return null;
}


    /**
     * Obtener contenido del carrito (AJAX) - Para el slider
     */
    public function getCartContent() {
        header('Content-Type: application/json');
        
        $cartDetails = $this->getCartDetails();
        
        echo json_encode([
            'success' => true,
            'cart' => $cartDetails
        ]);
        exit;
    }

    /**
     * Vista principal del carrito
     */
    public function view() {
        $cartDetails = $this->getCartDetails();
        
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'cart/view.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

/**
 * Modificar el método checkout() existente para detectar compra directa
 */
public function checkout() {
    // Verificar si es compra directa
    if (isset($_GET['buy_now']) && $_GET['buy_now'] == '1') {
        return $this->checkoutBuyNow();
    }
    
    // Código existente para checkout normal...
    $cartDetails = $this->getCartDetails();

    if (empty($cartDetails['items'])) {
        setWarningMessage('Tu carrito está vacío');
        redirect('index.php?controller=cart&action=view');
        return;
    }

    // 🔥 MODIFICADO: Permitir checkout sin login (comentado el requisito de login)
    // Los usuarios invitados ahora pueden comprar sin crear una cuenta
    /*
    if (!isLoggedIn()) {
        setWarningMessage('Debes iniciar sesión para continuar con la compra');
        redirect('index.php?controller=user&action=login');
        return;
    }
    */

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processCheckout();
        return;
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'cart/checkout.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Proceso de checkout para compra directa
 */
private function checkoutBuyNow() {
    if (!isset($_SESSION['buy_now_data'])) {
        setWarningMessage('No hay datos de compra directa');
        redirect('index.php');
        return;
    }

    $buyNowData = $_SESSION['buy_now_data'];
    
    // Verificar que los datos no sean muy antiguos (30 minutos)
    if (time() - $buyNowData['timestamp'] > 1800) {
        unset($_SESSION['buy_now_data']);
        setWarningMessage('La sesión de compra ha expirado');
        redirect('index.php');
        return;
    }

    try {
        $cartDetails = $this->getBuyNowDetails(
            $buyNowData['product_id'], 
            $buyNowData['quantity'], 
            $buyNowData['include_cart'] ?? false
        );
    } catch (Exception $e) {
        setWarningMessage($e->getMessage());
        redirect("index.php?controller=product&action=viewProduct&id=" . $buyNowData['product_id']);
        return;
    }

    if (empty($cartDetails['items'])) {
        setWarningMessage('Producto no disponible');
        redirect('index.php');
        return;
    }

    // Verificar que el usuario esté logueado
    if (!isLoggedIn()) {
        setWarningMessage('Debes iniciar sesión para continuar con la compra');
        redirect('index.php?controller=user&action=login');
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $this->processBuyNowCheckout($cartDetails);
        return;
    }

    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'cart/checkout.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}

/**
 * Procesar checkout para compra directa
 */
private function processBuyNowCheckout($cartDetails) {
    // Usar el mismo proceso que el checkout normal pero sin afectar el carrito
    
    // Validar datos del formulario (mismo código que processCheckout)
    $customerName = sanitizeInput($_POST['customer_name'] ?? '');
    $customerPhone = sanitizeInput($_POST['customer_phone'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? '');
    $municipality = sanitizeInput($_POST['municipality'] ?? '');
    $postalCode = sanitizeInput($_POST['postal_code'] ?? '');
    $shippingAddress = sanitizeInput($_POST['shipping_address'] ?? '');

    // Validaciones
    if (empty($customerName) || empty($customerPhone) || empty($department) || 
        empty($municipality) || empty($shippingAddress)) {
        setWarningMessage('Por favor, complete todos los campos obligatorios');
        return;
    }

    // Validar archivo de comprobante
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        setWarningMessage('Debe subir el comprobante de pago');
        return;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        $db->beginTransaction();

        // Crear orden (mismo proceso)
        $query = "INSERT INTO orders (
                    user_id, customer_name, customer_phone, department, municipality, 
                    postal_code, shipping_address, contact_phone, subtotal, discount_amount, 
                    shipping_cost, total_amount, status, created_at
                  ) VALUES (
                    :user_id, :customer_name, :customer_phone, :department, :municipality,
                    :postal_code, :shipping_address, :contact_phone, :subtotal, :discount_amount,
                    :shipping_cost, :total_amount, 'pending', NOW()
                  )";

        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':customer_name' => $customerName,
            ':customer_phone' => $customerPhone,
            ':department' => $department,
            ':municipality' => $municipality,
            ':postal_code' => $postalCode,
            ':shipping_address' => $shippingAddress,
            ':contact_phone' => $customerPhone,
            ':subtotal' => $cartDetails['totals']['subtotal_current'],
            ':discount_amount' => $cartDetails['totals']['total_discount'],
            ':shipping_cost' => $cartDetails['totals']['shipping_cost'],
            ':total_amount' => $cartDetails['totals']['final_total']
        ]);

        if (!$result) {
            throw new Exception('Error al crear la orden');
        }

        $orderId = $db->lastInsertId();

        // Agregar items de la orden
        foreach ($cartDetails['items'] as $item) {
            // Usar solo los campos disponibles en order_details
            $query = "INSERT INTO order_details (
                        order_id, product_id, quantity, price, created_at
                      ) VALUES (
                        :order_id, :product_id, :quantity, :price, NOW()
                      )";

            $stmt = $db->prepare($query);
            $stmt->execute([
                ':order_id' => $orderId,
                ':product_id' => $item['id'],
                ':quantity' => $item['cart_quantity'],
                ':price' => $item['current_price']
            ]);

            // Actualizar stock si es producto de stock
            if ($item['type'] === 'stock') {
                $query = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':quantity' => $item['cart_quantity'],
                    ':product_id' => $item['id']
                ]);
            }
        }

        // Manejar comprobante de pago
        $paymentImagePath = $this->handlePaymentProof($_FILES['payment_proof'], $orderId);
        
        if (!$paymentImagePath) {
            throw new Exception('Error al subir el comprobante de pago');
        }

        // Guardar comprobante
        $query = "INSERT INTO payment_confirmations (order_id, payment_image, uploaded_at, status) 
                  VALUES (:order_id, :payment_image, NOW(), 'pending')";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':order_id' => $orderId,
            ':payment_image' => $paymentImagePath
        ]);

        $db->commit();

        // ¡IMPORTANTE! NO limpiar el carrito en compra directa
        // $_SESSION['cart'] = []; // NO hacer esto

        // Limpiar solo los datos de compra directa
        unset($_SESSION['buy_now_data']);

        // Log de actividad
        if (function_exists('logActivity')) {
            logActivity('Compra Directa', "Orden creada por compra directa: #{$orderId} por {$customerName}");
        }

        setPurchaseMessage("¡Compra realizada exitosamente! Número de orden: #{$orderId}. Tu carrito permanece intacto.");
        redirect('index.php?controller=user&action=orders');

    } catch (Exception $e) {
        $db->rollback();
        error_log("Error en compra directa: " . $e->getMessage());
        setWarningMessage('Error al procesar el pedido: ' . $e->getMessage());
    }
}

    /**
     * Procesar checkout - Crear orden
     */
    private function processCheckout() {
        // 🔥 NUEVO: Manejar datos guardados del usuario/invitado
        $saveData = isset($_POST['save_data']) && $_POST['save_data'] === '1';
        $saveAddress = isset($_POST['save_address']) && $_POST['save_address'] === '1';
        $savedAddressId = $_POST['saved_address_id'] ?? null;

        // Validar datos del formulario
        $customerName = sanitizeInput($_POST['customer_name'] ?? '');
        $customerPhone = sanitizeInput($_POST['customer_phone'] ?? '');
        $department = sanitizeInput($_POST['department'] ?? '');
        $municipality = sanitizeInput($_POST['municipality'] ?? '');
        $postalCode = sanitizeInput($_POST['postal_code'] ?? '');
        $shippingAddress = sanitizeInput($_POST['shipping_address'] ?? '');

        // Validaciones
        if (empty($customerName) || empty($customerPhone) || empty($department) ||
            empty($municipality) || empty($shippingAddress)) {
            setWarningMessage('Por favor, complete todos los campos obligatorios');
            return;
        }

        // Validar archivo de comprobante
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            setWarningMessage('Debe subir el comprobante de pago');
            return;
        }

        $cartDetails = $this->getCartDetails();
        
        if (empty($cartDetails['items'])) {
            setWarningMessage('El carrito está vacío');
            redirect('index.php?controller=cart&action=view');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            $db->beginTransaction();

            // Crear orden
            $query = "INSERT INTO orders (
                        user_id, customer_name, customer_phone, department, municipality, 
                        postal_code, shipping_address, contact_phone, subtotal, discount_amount, 
                        shipping_cost, total_amount, status, created_at
                      ) VALUES (
                        :user_id, :customer_name, :customer_phone, :department, :municipality,
                        :postal_code, :shipping_address, :contact_phone, :subtotal, :discount_amount,
                        :shipping_cost, :total_amount, 'pending', NOW()
                      )";

            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                ':user_id' => isLoggedIn() ? $_SESSION['user_id'] : null,  // 🔥 MODIFICADO: Permitir null para invitados
                ':customer_name' => $customerName,
                ':customer_phone' => $customerPhone,
                ':department' => $department,
                ':municipality' => $municipality,
                ':postal_code' => $postalCode,
                ':shipping_address' => $shippingAddress,
                ':contact_phone' => $customerPhone,
                ':subtotal' => $cartDetails['totals']['subtotal_current'],
                ':discount_amount' => $cartDetails['totals']['total_discount'],
                ':shipping_cost' => $cartDetails['totals']['shipping_cost'],
                ':total_amount' => $cartDetails['totals']['final_total']
            ]);

            if (!$result) {
                throw new Exception('Error al crear la orden');
            }

            $orderId = $db->lastInsertId();

            // Agregar items de la orden
            foreach ($cartDetails['items'] as $item) {
                $query = "INSERT INTO order_details (
                            order_id, product_id, product_name, quantity, price, 
                            original_price, discount_percentage, created_at
                          ) VALUES (
                            :order_id, :product_id, :product_name, :quantity, :price,
                            :original_price, :discount_percentage, NOW()
                          )";

                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['id'],
                    ':product_name' => $item['name'],
                    ':quantity' => $item['cart_quantity'],
                    ':price' => $item['current_price'],
                    ':original_price' => $item['price'],
                    ':discount_percentage' => $item['current_discount']
                ]);

                // Actualizar stock si es producto de stock
                if ($item['type'] === 'stock') {
                    $query = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                    $stmt = $db->prepare($query);
                    $stmt->execute([
                        ':quantity' => $item['cart_quantity'],
                        ':product_id' => $item['id']
                    ]);
                }
            }

            // Manejar comprobante de pago
            $paymentImagePath = $this->handlePaymentProof($_FILES['payment_proof'], $orderId);
            
            if (!$paymentImagePath) {
                throw new Exception('Error al subir el comprobante de pago');
            }

            // Guardar comprobante
            $query = "INSERT INTO payment_confirmations (order_id, payment_image, uploaded_at, status) 
                      VALUES (:order_id, :payment_image, NOW(), 'pending')";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':order_id' => $orderId,
                ':payment_image' => $paymentImagePath
            ]);

            $db->commit();

            // 🔥 NUEVO: Guardar datos del usuario si es necesario
            if (isLoggedIn()) {
                // Actualizar datos del usuario si han cambiado
                $this->updateUserDataIfChanged($db, $_SESSION['user_id'], $customerName, $customerPhone);

                // Guardar nueva dirección si se solicitó
                if ($saveAddress && (!$savedAddressId || $savedAddressId === 'new')) {
                    $this->saveNewAddress($db, $_SESSION['user_id'], [
                        'department' => $department,
                        'municipality' => $municipality,
                        'address' => $shippingAddress
                    ]);
                }
            } elseif ($saveData) {
                // Guardar datos de invitado en cookies
                $this->saveGuestCustomerData($customerName, $customerPhone);
            }

            // Limpiar carrito
            $_SESSION['cart'] = [];

            // Log de actividad
            if (function_exists('logActivity')) {
                logActivity('Nueva Orden', "Orden creada: #{$orderId} por {$customerName}");
            }

            setPurchaseMessage("¡Pedido realizado exitosamente! Número de orden: #{$orderId}. Nos contactaremos contigo pronto.");

            // 🔥 MODIFICADO: Redirigir según tipo de usuario
            if (isLoggedIn()) {
                redirect('index.php?controller=user&action=orders');
            } else {
                redirect('index.php'); // Invitados van al home
            }

        } catch (Exception $e) {
            $db->rollback();
            error_log("Error en checkout: " . $e->getMessage());
            setWarningMessage('Error al procesar el pedido: ' . $e->getMessage());
        }
    }

    /**
     * Manejar subida de comprobante de pago
     */
    private function handlePaymentProof($file, $orderId) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Tipo de archivo no permitido. Solo JPG, PNG, GIF y WebP');
        }

        if ($file['size'] > $maxSize) {
            throw new Exception('El archivo es demasiado grande (máximo 5MB)');
        }

        $uploadDir = 'public/uploads/payment_proofs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'payment_' . $orderId . '_' . uniqid() . '.' . $extension;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return $uploadPath;
        } else {
            throw new Exception('Error al subir el comprobante');
        }
    }

/**
 * Función auxiliar para redondeo de precios colombianos
 */
private function roundToColombian($price) {
    if ($price >= 10000) {
        return round($price / 100) * 100; // Redondear a centenas
    }
    
    if ($price >= 1000) {
        return round($price / 50) * 50; // Redondear a 50
    }
    
    return round($price / 10) * 10; // Redondear a decenas
}

    /**
     * Verificar si un producto está en el carrito
     */
    public function isInCart() {
        header('Content-Type: application/json');
        
        $productId = intval($_GET['product_id'] ?? 0);
        
        $this->initializeCart();
        $inCart = isset($_SESSION['cart'][$productId]);
        $quantity = $inCart ? $_SESSION['cart'][$productId] : 0;
        
        echo json_encode([
            'in_cart' => $inCart,
            'quantity' => $quantity
        ]);
        exit;
    }

    /**
 * Guardar carrito de sesión en base de datos
 */
public function saveCartToDatabase() {
    if (!isLoggedIn()) {
        return false;
    }

    $this->initializeCart();
    
    if (empty($_SESSION['cart'])) {
        // Si el carrito está vacío, limpiar la base de datos
        $this->clearDatabaseCart();
        return true;
    }

    $database = new Database();
    $db = $database->getConnection();
    $userId = $_SESSION['user_id'];

    try {
        $db->beginTransaction();

        // Primero eliminar items existentes del usuario
        $query = "DELETE FROM user_cart WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);

        // Insertar items actuales del carrito
        $query = "INSERT INTO user_cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
        $stmt = $db->prepare($query);

        foreach ($_SESSION['cart'] as $productId => $quantity) {
            if ($quantity > 0) {
                $stmt->execute([
                    ':user_id' => $userId,
                    ':product_id' => $productId,
                    ':quantity' => $quantity
                ]);
            }
        }

        $db->commit();
        return true;

    } catch (Exception $e) {
        $db->rollback();
        error_log("Error al guardar carrito en BD: " . $e->getMessage());
        return false;
    }
}

/**
 * Cargar carrito desde base de datos a sesión
 */
private function loadCartFromDatabase() {
    if (!isLoggedIn()) {
        return false;
    }

    $database = new Database();
    $db = $database->getConnection();
    $userId = $_SESSION['user_id'];

    try {
        // Obtener items del carrito desde la base de datos
        $query = "SELECT uc.product_id, uc.quantity 
                  FROM user_cart uc
                  INNER JOIN products p ON uc.product_id = p.id
                  WHERE uc.user_id = :user_id AND p.status = 'active'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($cartItems)) {
            $this->initializeCart();
            
            foreach ($cartItems as $item) {
                $_SESSION['cart'][$item['product_id']] = intval($item['quantity']);
            }
            
            return true;
        }

        return false;

    } catch (Exception $e) {
        error_log("Error al cargar carrito desde BD: " . $e->getMessage());
        return false;
    }
}

/**
 * Acción para sincronizar carrito manualmente (AJAX)
 */
public function syncCartAction() {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Debe estar logueado']);
        exit;
    }

    $result = $this->syncCart();
    $cartDetails = $this->getCartDetails();
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'Carrito sincronizado' : 'Error al sincronizar carrito',
        'cart_count' => $cartDetails['item_count'],
        'cart_totals' => $cartDetails['totals']
    ]);
    exit;
}

/**
 * Sincronizar carrito: fusionar carrito de sesión con carrito de base de datos
 */
public function syncCart() {
    if (!isLoggedIn()) {
        return false;
    }

    $database = new Database();
    $db = $database->getConnection();
    $userId = $_SESSION['user_id'];

    try {
        // Obtener carrito existente de la base de datos
        $query = "SELECT uc.product_id, uc.quantity 
                  FROM user_cart uc
                  INNER JOIN products p ON uc.product_id = p.id
                  WHERE uc.user_id = :user_id AND p.status = 'active'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $dbCartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->initializeCart();
        $sessionCart = $_SESSION['cart'];
        $fusionedCart = [];

        // Agregar items de la base de datos
        foreach ($dbCartItems as $item) {
            $productId = $item['product_id'];
            $dbQuantity = intval($item['quantity']);
            $fusionedCart[$productId] = $dbQuantity;
        }

        // Fusionar con items de la sesión (sumar cantidades)
        foreach ($sessionCart as $productId => $sessionQuantity) {
            if (isset($fusionedCart[$productId])) {
                // Si el producto ya existe en BD, sumar cantidades
                $fusionedCart[$productId] += $sessionQuantity;
            } else {
                // Si es nuevo, agregarlo
                $fusionedCart[$productId] = $sessionQuantity;
            }
        }

        // Verificar límites de stock para productos de inventario
        foreach ($fusionedCart as $productId => $quantity) {
            $availability = $this->checkProductAvailabilitySimple($db, $productId, $quantity);
            if (!$availability['available']) {
                // Ajustar cantidad según disponibilidad
                $productData = $this->getProductDataSimple($db, $productId);
                if ($productData && $productData['type'] === 'stock') {
                    $fusionedCart[$productId] = max($productData['stock'], 0);
                    if ($fusionedCart[$productId] === 0) {
                        unset($fusionedCart[$productId]);
                    }
                }
            }
        }

        // Actualizar carrito de sesión
        $_SESSION['cart'] = $fusionedCart;

        // Guardar carrito fusionado en base de datos
        $this->saveCartToDatabase();

        return true;

    } catch (Exception $e) {
        error_log("Error al sincronizar carrito: " . $e->getMessage());
        return false;
    }
}

/**
 * Limpiar carrito de base de datos para el usuario actual
 */
private function clearDatabaseCart() {
    if (!isLoggedIn()) {
        return false;
    }

    $database = new Database();
    $db = $database->getConnection();
    $userId = $_SESSION['user_id'];

    try {
        $query = "DELETE FROM user_cart WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        return $stmt->execute([':user_id' => $userId]);

    } catch (Exception $e) {
        error_log("Error al limpiar carrito de BD: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener estadísticas del carrito del usuario
 */
public function getCartStats() {
    if (!isLoggedIn()) {
        return null;
    }

    $database = new Database();
    $db = $database->getConnection();
    $userId = $_SESSION['user_id'];

    try {
        $query = "SELECT 
                    COUNT(*) as total_items,
                    SUM(uc.quantity) as total_quantity,
                    MAX(uc.updated_at) as last_modified
                  FROM user_cart uc
                  INNER JOIN products p ON uc.product_id = p.id
                  WHERE uc.user_id = :user_id AND p.status = 'active'";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        error_log("Error al obtener estadísticas del carrito: " . $e->getMessage());
        return null;
    }
}

/**
 * Limpiar carritos antiguos (opcional - para mantenimiento)
 */
public static function cleanOldCarts($daysOld = 30) {
    $database = new Database();
    $db = $database->getConnection();

    try {
        $query = "DELETE FROM user_cart 
                  WHERE updated_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        $stmt = $db->prepare($query);
        return $stmt->execute([':days' => $daysOld]);

    } catch (Exception $e) {
        error_log("Error al limpiar carritos antiguos: " . $e->getMessage());
        return false;
    }
}


/**
 * Obtener el conteo de items en el carrito (AJAX)
 * Agregar este método al CartController.php
 */
public function getCount() {
    header('Content-Type: application/json');
    
    $cartDetails = $this->getCartDetails();
    
    echo json_encode([
        'success' => true,
        'count' => $cartDetails['item_count'],
        'totals' => $cartDetails['totals']
    ]);
    exit;
}

    /**
     * 🔥 NUEVO: Actualiza datos de usuario si han cambiado
     */
    private function updateUserDataIfChanged($db, $userId, $newName, $newPhone) {
        // Obtener datos actuales
        $query = "SELECT first_name, last_name, phone FROM users WHERE id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$currentData) return;

        $currentFullName = trim($currentData['first_name'] . ' ' . $currentData['last_name']);
        $currentPhone = $currentData['phone'] ?? '';

        // Verificar si hay cambios
        $nameChanged = $currentFullName !== $newName;
        $phoneChanged = $currentPhone !== $newPhone;

        if ($nameChanged || $phoneChanged) {
            $updateFields = [];
            $params = [':user_id' => $userId];

            if ($nameChanged) {
                // Dividir nombre completo en nombre y apellido
                $nameParts = explode(' ', $newName, 2);
                $firstName = $nameParts[0];
                $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

                $updateFields[] = "first_name = :first_name";
                $updateFields[] = "last_name = :last_name";
                $params[':first_name'] = $firstName;
                $params[':last_name'] = $lastName;
            }

            if ($phoneChanged) {
                $updateFields[] = "phone = :phone";
                $params[':phone'] = $newPhone;
            }

            if (!empty($updateFields)) {
                $updateQuery = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = :user_id";
                $stmt = $db->prepare($updateQuery);
                $stmt->execute($params);

                if (function_exists('logActivity')) {
                    logActivity('Actualización de Datos', "Datos de usuario actualizados desde checkout");
                }
            }
        }
    }

    /**
     * 🔥 NUEVO: Guarda datos de cliente invitado en cookies
     */
    private function saveGuestCustomerData($name, $phone) {
        $guestData = [
            'name' => $name,
            'phone' => $phone,
            'saved_at' => time()
        ];

        // Guardar en cookie por 30 días
        $cookieValue = base64_encode(json_encode($guestData));
        setcookie('guest_checkout_data', $cookieValue, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }

    /**
     * 🔥 NUEVO: Guarda nueva dirección de usuario
     */
    private function saveNewAddress($db, $userId, $addressData) {
        $alias = sanitizeInput($_POST['address_alias'] ?? '');

        // Si no hay alias, crear uno automático
        if (empty($alias)) {
            $alias = 'Dirección ' . date('Y-m-d H:i');
        }

        // Verificar si es la primera dirección (será por defecto)
        $countQuery = "SELECT COUNT(*) FROM user_addresses WHERE user_id = :user_id";
        $stmt = $db->prepare($countQuery);
        $stmt->execute([':user_id' => $userId]);
        $isFirstAddress = $stmt->fetchColumn() == 0;

        $insertQuery = "INSERT INTO user_addresses (user_id, alias, department, municipality, address, is_default, created_at)
                        VALUES (:user_id, :alias, :department, :municipality, :address, :is_default, NOW())";

        $stmt = $db->prepare($insertQuery);
        $stmt->execute([
            ':user_id' => $userId,
            ':alias' => $alias,
            ':department' => $addressData['department'],
            ':municipality' => $addressData['municipality'],
            ':address' => $addressData['address'],
            ':is_default' => $isFirstAddress ? 1 : 0
        ]);

        if (function_exists('logActivity')) {
            logActivity('Nueva Dirección', "Dirección guardada: {$alias}");
        }
    }
}