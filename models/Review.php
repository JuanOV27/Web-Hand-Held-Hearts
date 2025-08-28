<?php
/**
 * Modelo para el manejo de reseñas/reviews de productos
 */

class Review {
    private $pdo;

   public function __construct() {
        // CORREGIDO: Usar la clase Database en lugar de global $pdo
        try {
            $database = new Database();
            $this->pdo = $database->getConnection();
        } catch (Exception $e) {
            error_log("Error al conectar a la base de datos en Review: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
        }
    }


    /**
     * Crear una nueva reseña
     */
    public function create($data) {
        try {
            $this->checkConnection();
            
            $stmt = $this->pdo->prepare("
                INSERT INTO reviews (user_id, product_id, rating, comment, image, video, approved, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['product_id'],
                $data['rating'],
                $data['comment'],
                $data['image'],
                $data['video'],
                $data['approved']
            ]);

            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating review: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verificar si un usuario puede hacer reseña de un producto específico
     */
    public function canUserReviewProduct($userId, $productId, $orderId) {
        try {
            $this->checkConnection();
            
            // Verificar que el usuario compró el producto y la orden está entregada
            $stmt = $this->pdo->prepare("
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
                return [
                    'can_review' => false,
                    'message' => 'Solo puedes reseñar productos que hayas comprado y recibido.'
                ];
            }

            // Verificar que no haya hecho una reseña previamente
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) 
                FROM reviews 
                WHERE user_id = ? AND product_id = ?
            ");
            $stmt->execute([$userId, $productId]);
            $existingReview = $stmt->fetchColumn();

            if ($existingReview > 0) {
                return [
                    'can_review' => false,
                    'message' => 'Ya has enviado una reseña para este producto.'
                ];
            }

            return ['can_review' => true];

        } catch (PDOException $e) {
            error_log("Error checking review permissions: " . $e->getMessage());
            return [
                'can_review' => false,
                'message' => 'Error al verificar permisos de reseña.'
            ];
        }
    }

    /**
     * Verificar si la conexión está disponible
     */
    private function checkConnection() {
        if ($this->pdo === null) {
            throw new Exception("No hay conexión a la base de datos disponible");
        }
    }

    /**
     * Obtener reseña existente de un usuario para un producto
     */
    public function getUserProductReview($userId, $productId) {
        try {
            $this->checkConnection();
            
            $stmt = $this->pdo->prepare("
                SELECT * FROM reviews 
                WHERE user_id = ? AND product_id = ?
            ");
            $stmt->execute([$userId, $productId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user review: " . $e->getMessage());
            return false;
        }
    }
 /**
     * Obtener reseñas de productos de una orden específica para un usuario
     * Versión mejorada que incluye información del producto
     */
    public function getOrderProductReviews($userId, $orderId) {
        try {
            $this->checkConnection();
            
            $stmt = $this->pdo->prepare("
                SELECT r.*, od.product_id, p.name as product_name
                FROM order_details od
                LEFT JOIN reviews r ON (r.user_id = ? AND r.product_id = od.product_id)
                LEFT JOIN products p ON od.product_id = p.id
                WHERE od.order_id = ?
            ");
            $stmt->execute([$userId, $orderId]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $reviews = [];
            foreach ($results as $result) {
                if ($result['id']) { // Si existe una reseña
                    $reviews[$result['product_id']] = $result;
                }
            }
            
            return $reviews;
        } catch (PDOException $e) {
            error_log("Error getting order reviews: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Obtener reseñas aprobadas de un producto
     */
    public function getApprovedReviewsByProduct($productId, $limit = 20, $offset = 0) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT r.*, u.first_name, u.last_name, u.username
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                WHERE r.product_id = ? AND r.approved = 1
                ORDER BY r.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$productId, $limit, $offset]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting approved reviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener estadísticas de reseñas de un producto
     */
    public function getProductReviewStats($productId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_reviews,
                    AVG(rating) as average_rating,
                    COUNT(CASE WHEN rating = 5 THEN 1 END) as rating_5,
                    COUNT(CASE WHEN rating = 4 THEN 1 END) as rating_4,
                    COUNT(CASE WHEN rating = 3 THEN 1 END) as rating_3,
                    COUNT(CASE WHEN rating = 2 THEN 1 END) as rating_2,
                    COUNT(CASE WHEN rating = 1 THEN 1 END) as rating_1
                FROM reviews 
                WHERE product_id = ? AND approved = 1
            ");
            $stmt->execute([$productId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting product review stats: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener reseñas pendientes de moderación
     */
    public function getPendingReviews($limit = 10, $offset = 0) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT r.*, u.first_name, u.last_name, u.username, u.email,
                       p.name as product_name, p.id as product_id
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                INNER JOIN products p ON r.product_id = p.id
                WHERE r.approved = 0
                ORDER BY r.created_at ASC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting pending reviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Contar reseñas pendientes de moderación
     */
    public function countPendingReviews() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM reviews WHERE approved = 0
            ");
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error counting pending reviews: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Actualizar estado de aprobación de una reseña
     */
    public function updateStatus($reviewId, $approved) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE reviews 
                SET approved = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([$approved, $reviewId]);
        } catch (PDOException $e) {
            error_log("Error updating review status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener detalles completos de una reseña
     */
    public function getReviewWithDetails($reviewId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT r.*, u.first_name, u.last_name, u.username, u.email,
                       p.name as product_name, p.id as product_id,
                       pi.image_path as product_image
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                INNER JOIN products p ON r.product_id = p.id
                LEFT JOIN product_images pi ON (pi.product_id = p.id AND pi.is_primary = 1)
                WHERE r.id = ?
            ");
            $stmt->execute([$reviewId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting review details: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Registrar acción de moderación
     */
    public function logModerationAction($reviewId, $employeeId, $action, $reason = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO review_actions (message_id, employee_id, action, reason, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$reviewId, $employeeId, $action, $reason]);
        } catch (PDOException $e) {
            error_log("Error logging moderation action: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener reseña por ID
     */
    public function getById($reviewId) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM reviews WHERE id = ?");
            $stmt->execute([$reviewId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting review by ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar una reseña
     */
    public function delete($reviewId) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM reviews WHERE id = ?");
            return $stmt->execute([$reviewId]);
        } catch (PDOException $e) {
            error_log("Error deleting review: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener estadísticas generales de reseñas
     */
    public function getReviewStats() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_reviews,
                    COUNT(CASE WHEN approved = 0 THEN 1 END) as pending_reviews,
                    COUNT(CASE WHEN approved = 1 THEN 1 END) as approved_reviews,
                    COUNT(CASE WHEN approved = -1 THEN 1 END) as rejected_reviews,
                    AVG(CASE WHEN approved = 1 THEN rating END) as average_rating,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as reviews_this_week,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as reviews_this_month
                FROM reviews
            ");
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting review stats: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener reseñas destacadas (rating alto y con contenido rico)
     */
    public function getFeaturedReviews($limit = 6) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT r.*, u.first_name, u.last_name, u.username,
                       p.name as product_name, p.id as product_id,
                       pi.image_path as product_image
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                INNER JOIN products p ON r.product_id = p.id
                LEFT JOIN product_images pi ON (pi.product_id = p.id AND pi.is_primary = 1)
                WHERE r.approved = 1 
                AND r.rating >= 4
                AND (r.image IS NOT NULL OR LENGTH(r.comment) > 100)
                ORDER BY r.rating DESC, r.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting featured reviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener resumen de reseñas por producto para dashboard
     */
    public function getProductsReviewSummary($limit = 10) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.id, p.name,
                       COUNT(r.id) as total_reviews,
                       AVG(r.rating) as average_rating,
                       COUNT(CASE WHEN r.approved = 0 THEN 1 END) as pending_reviews
                FROM products p
                LEFT JOIN reviews r ON p.id = r.product_id
                WHERE p.status = 'active'
                GROUP BY p.id, p.name
                HAVING total_reviews > 0
                ORDER BY average_rating DESC, total_reviews DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting products review summary: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Buscar reseñas por criterios
     */
    public function searchReviews($criteria = [], $limit = 20, $offset = 0) {
        try {
            $where = ["r.approved = 1"];
            $params = [];

            if (isset($criteria['product_id']) && $criteria['product_id']) {
                $where[] = "r.product_id = ?";
                $params[] = $criteria['product_id'];
            }

            if (isset($criteria['rating']) && $criteria['rating']) {
                $where[] = "r.rating = ?";
                $params[] = $criteria['rating'];
            }

            if (isset($criteria['has_media']) && $criteria['has_media']) {
                $where[] = "(r.image IS NOT NULL OR r.video IS NOT NULL)";
            }

            if (isset($criteria['keyword']) && $criteria['keyword']) {
                $where[] = "r.comment LIKE ?";
                $params[] = '%' . $criteria['keyword'] . '%';
            }

            $whereClause = implode(' AND ', $where);
            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare("
                SELECT r.*, u.first_name, u.last_name, u.username,
                       p.name as product_name, p.id as product_id
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                INNER JOIN products p ON r.product_id = p.id
                WHERE $whereClause
                ORDER BY r.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error searching reviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Verificar si una reseña tiene contenido apropiado (validación básica)
     */
    public function validateReviewContent($comment) {
        // Lista básica de palabras no permitidas
        $bannedWords = [
            'spam', 'fake', 'bot', 'scam', 'fraude',
            // Agregar más palabras según las políticas de la empresa
        ];

        $lowerComment = strtolower($comment);
        
        foreach ($bannedWords as $word) {
            if (strpos($lowerComment, $word) !== false) {
                return [
                    'valid' => false,
                    'reason' => 'El comentario contiene contenido no permitido'
                ];
            }
        }

        // Verificar longitud mínima y máxima
        if (strlen(trim($comment)) < 10) {
            return [
                'valid' => false,
                'reason' => 'El comentario es demasiado corto'
            ];
        }

        if (strlen($comment) > 2000) {
            return [
                'valid' => false,
                'reason' => 'El comentario es demasiado largo'
            ];
        }

        return ['valid' => true];
    }
}