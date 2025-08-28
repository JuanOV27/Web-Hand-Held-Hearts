<?php
/**
 * Modelo de Producto - Versión mejorada con funciones de carrito
 */
class Product {
    // Conexión a la base de datos y nombre de la tabla
    private $conn;
    private $table_name = "products";

    // Propiedades del objeto
    public $id;
    public $name;
    public $description;
    public $price;
    public $stock;
    public $min_stock;
    public $category_id;
    public $image;
    public $age_restricted;
    public $featured;
    public $type;
    public $drop_id;
    public $size;
    public $material;
    public $estimated_delivery_days;
    public $is_independent;
    public $status;
    public $admin_id;
    public $weight;
    public $dimensions;
    public $meta_title;
    public $meta_description;
    public $created_at;
    public $updated_at;

    /**
     * Constructor con $db como conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }


    /**
 * Redondeo lógico para pesos colombianos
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
     * Verificar disponibilidad de producto para carrito
     */
    public function checkAvailability($productId, $quantity = 1) {
        $query = "SELECT id, name, type, stock, status, age_restricted FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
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
            $userAge = $this->getUserAge($_SESSION['user_id']);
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
     * Obtener edad del usuario
     */
    private function getUserAge($userId) {
        $query = "SELECT YEAR(CURDATE()) - YEAR(birthdate) - 
                  (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(birthdate, '%m%d')) as age 
                  FROM users WHERE id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        
        if ($stmt->rowCount() > 0) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['age'];
        }
        
        return null;
    }

    /**
 * Obtener producto por ID con información de ofertas - VERSIÓN CORREGIDA
 * Compatible con MariaDB 10.0+ y MySQL 5.6+
 */
public function getById($productId, $userAge = null) {
    $query = "SELECT p.*, c.name as category_name,
                     ad.drop_name, ad.drop_code,
                     -- Verificar ofertas de producto individual
                     CASE 
                         WHEN po_product.id IS NOT NULL AND po_product.is_active = 1 
                              AND NOW() BETWEEN po_product.start_date AND po_product.end_date 
                         THEN po_product.discounted_price 
                         WHEN po_drop.id IS NOT NULL AND po_drop.is_active = 1 
                              AND NOW() BETWEEN po_drop.start_date AND po_drop.end_date 
                         THEN ROUND(p.price * (1 - po_drop.discount_percentage / 100), -1)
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
                     COALESCE(po_product.title, po_drop.title, po_general.title) as offer_title,
                     COALESCE(po_product.end_date, po_drop.end_date, po_general.end_date) as offer_end_date
              FROM " . $this->table_name . " p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN admin_drops ad ON p.drop_id = ad.id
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
              WHERE p.id = :id AND p.status = 'active'";

    // Aplicar filtro de edad si es necesario
    if ($userAge !== null && $userAge < 18) {
        $query .= " AND p.age_restricted = 0";
    }

    $query .= " LIMIT 1";

    $stmt = $this->conn->prepare($query);
    $stmt->execute([':id' => $productId]);

    if ($stmt->rowCount() > 0) {
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    return false;
}

    /**
     * Crear producto
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET name = :name,
                      description = :description,
                      price = :price,
                      stock = :stock,
                      min_stock = :min_stock,
                      category_id = :category_id,
                      type = :type,
                      drop_id = :drop_id,
                      age_restricted = :age_restricted,
                      featured = :featured,
                      size = :size,
                      material = :material,
                      estimated_delivery_days = :estimated_delivery_days,
                      is_independent = :is_independent,
                      status = :status,
                      admin_id = :admin_id,
                      weight = :weight,
                      dimensions = :dimensions,
                      meta_title = :meta_title,
                      meta_description = :meta_description,
                      created_at = NOW()";

        $stmt = $this->conn->prepare($query);

        // Sanitizar datos
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->size = htmlspecialchars(strip_tags($this->size));
        $this->material = htmlspecialchars(strip_tags($this->material));

        // Vincular valores
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":stock", $this->stock);
        $stmt->bindParam(":min_stock", $this->min_stock);
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":drop_id", $this->drop_id);
        $stmt->bindParam(":age_restricted", $this->age_restricted);
        $stmt->bindParam(":featured", $this->featured);
        $stmt->bindParam(":size", $this->size);
        $stmt->bindParam(":material", $this->material);
        $stmt->bindParam(":estimated_delivery_days", $this->estimated_delivery_days);
        $stmt->bindParam(":is_independent", $this->is_independent);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":admin_id", $this->admin_id);
        $stmt->bindParam(":weight", $this->weight);
        $stmt->bindParam(":dimensions", $this->dimensions);
        $stmt->bindParam(":meta_title", $this->meta_title);
        $stmt->bindParam(":meta_description", $this->meta_description);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Actualizar stock
     */
    public function updateStock($newStock, $reason = '', $userId = null) {
        $query = "UPDATE " . $this->table_name . " 
                  SET stock = :stock, updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':stock', $newStock);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    /**
     * Eliminar producto (soft delete)
     */
    public function delete() {
        $query = "UPDATE " . $this->table_name . " 
                  SET status = 'inactive', updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    /**
     * Leer productos con filtros
     */
    public function readWithFilters($filters = []) {
        $query = "SELECT p.*, c.name as category_name,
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
                  FROM " . $this->table_name . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN product_offers po ON p.id = po.product_id 
                                               AND po.is_active = 1 
                                               AND NOW() BETWEEN po.start_date AND po.end_date
                  WHERE p.status = 'active'";

        $params = [];

        // Aplicar filtros
        if (!empty($filters['category_id'])) {
            $query .= " AND p.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['type'])) {
            $query .= " AND p.type = :type";
            $params[':type'] = $filters['type'];
        }

        if (!empty($filters['featured'])) {
            $query .= " AND p.featured = 1";
        }

        if (!empty($filters['admin_id'])) {
            $query .= " AND p.admin_id = :admin_id";
            $params[':admin_id'] = $filters['admin_id'];
        }

        if (!empty($filters['drop_id'])) {
            $query .= " AND p.drop_id = :drop_id";
            $params[':drop_id'] = $filters['drop_id'];
        }

        if (isset($filters['age_restricted'])) {
            $query .= " AND p.age_restricted = :age_restricted";
            $params[':age_restricted'] = $filters['age_restricted'];
        }

        // Ordenamiento
        $query .= " ORDER BY p.created_at DESC";

        // Límite
        if (!empty($filters['limit'])) {
            $query .= " LIMIT " . intval($filters['limit']);
            if (!empty($filters['offset'])) {
                $query .= " OFFSET " . intval($filters['offset']);
            }
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Obtener productos por drop
     */
    public function getProductsByDrop($dropId, $userAge = null) {
        $query = "SELECT p.*, c.name as category_name,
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
                  FROM " . $this->table_name . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  LEFT JOIN product_offers po ON p.id = po.product_id 
                                               AND po.is_active = 1 
                                               AND NOW() BETWEEN po.start_date AND po.end_date
                  WHERE p.drop_id = :drop_id AND p.status = 'active'";

        if ($userAge !== null && $userAge < 18) {
            $query .= " AND p.age_restricted = 0";
        }

        $query .= " ORDER BY p.featured DESC, p.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':drop_id' => $dropId]);

        return $stmt;
    }

    /**
     * Obtener estadísticas de productos
     */
    public function getProductStats() {
        $stats = [];

        // Total de productos activos
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total_active'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Productos con stock bajo
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE status = 'active' AND type = 'stock' AND stock <= min_stock";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['low_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Productos destacados
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE status = 'active' AND featured = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['featured'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Productos por categoría
        $query = "SELECT c.name, COUNT(p.id) as total 
                  FROM categories c
                  LEFT JOIN " . $this->table_name . " p ON c.id = p.category_id AND p.status = 'active'
                  GROUP BY c.id, c.name
                  ORDER BY total DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['by_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }

    /**
 * Verificar disponibilidad de producto - VERSIÓN SIMPLIFICADA
 */
public function checkAvailabilitySimple($productId, $quantity = 1) {
    $query = "SELECT id, name, type, stock, status, age_restricted FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
    $stmt = $this->conn->prepare($query);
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
 * Método readWithFilters simplificado - SIN FUNCIONES JSON
 */
public function readWithFiltersSimple($filters = []) {
    $query = "SELECT p.*, c.name as category_name,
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
              FROM " . $this->table_name . " p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN offer_products op ON p.id = op.product_id
              LEFT JOIN product_offers po ON op.offer_id = po.id 
                                           AND po.is_active = 1 
                                           AND NOW() BETWEEN po.start_date AND po.end_date
              WHERE p.status = 'active'";

    $params = [];

    // Aplicar filtros
    if (!empty($filters['category_id'])) {
        $query .= " AND p.category_id = :category_id";
        $params[':category_id'] = $filters['category_id'];
    }

    if (!empty($filters['search'])) {
        $query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    if (!empty($filters['type'])) {
        $query .= " AND p.type = :type";
        $params[':type'] = $filters['type'];
    }

    if (!empty($filters['featured'])) {
        $query .= " AND p.featured = 1";
    }

    if (!empty($filters['admin_id'])) {
        $query .= " AND p.admin_id = :admin_id";
        $params[':admin_id'] = $filters['admin_id'];
    }

    if (!empty($filters['drop_id'])) {
        $query .= " AND p.drop_id = :drop_id";
        $params[':drop_id'] = $filters['drop_id'];
    }

    if (isset($filters['age_restricted'])) {
        $query .= " AND p.age_restricted = :age_restricted";
        $params[':age_restricted'] = $filters['age_restricted'];
    }

    // Ordenamiento
    $query .= " ORDER BY p.created_at DESC";

    // Límite
    if (!empty($filters['limit'])) {
        $query .= " LIMIT " . intval($filters['limit']);
        if (!empty($filters['offset'])) {
            $query .= " OFFSET " . intval($filters['offset']);
        }
    }

    $stmt = $this->conn->prepare($query);
    $stmt->execute($params);

    return $stmt;
}
}