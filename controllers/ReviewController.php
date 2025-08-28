<?php
/**
 * Controlador para el manejo de reseñas/reviews de productos
 */

require_once 'models/Review.php';
require_once 'models/Product.php';
require_once 'models/Order.php';
require_once 'utils/functions.php';

class ReviewController {
    private $reviewModel;
    private $productModel;
    private $orderModel;

    public function __construct() {
        $this->reviewModel = new Review();
        global $pdo;
        $this->productModel = new Product($pdo);
        $this->orderModel = new Order($pdo);
    }



    
    /**
     * Mostrar formulario para crear una nueva reseña
     */
    public function create() {
        // Verificar autenticación
        if (!isLoggedIn()) {
            redirect('index.php?controller=user&action=login');
            return;
        }

        $userId = $_SESSION['user_id'];
        $productId = $_GET['product_id'] ?? null;
        $orderId = $_GET['order_id'] ?? null;

        if (!$productId || !$orderId) {
            setSystemMessage('Datos incompletos para crear la reseña.', 'error');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Verificar que el usuario puede hacer review de este producto
        $canReview = $this->reviewModel->canUserReviewProduct($userId, $productId, $orderId);
        
        if (!$canReview['can_review']) {
            setSystemMessage($canReview['message'], 'error');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Obtener información del producto
        $product = $this->productModel->getById($productId);
        if (!$product) {
            setSystemMessage('Producto no encontrado.', 'error');
            redirect('index.php?controller=user&action=orders');
            return;
        }

        // Obtener información de la orden
        $order = $this->orderModel->getById($orderId);
        
        $data = [
            'product' => $product,
            'order' => $order,
            'productId' => $productId,
            'orderId' => $orderId
        ];

        include 'views/review/create_review.php';
    }

    /**
     * Procesar el envío de una nueva reseña
     */
    public function store() {
        // Verificar autenticación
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

        // Verificar que el usuario puede hacer review de este producto
        $canReview = $this->reviewModel->canUserReviewProduct($userId, $productId, $orderId);
        
        if (!$canReview['can_review']) {
            echo json_encode(['success' => false, 'message' => $canReview['message']]);
            return;
        }

        // Procesar archivos subidos (imagen y video opcionales)
        $imagePath = null;
        $videoPath = null;

        // Procesar imagen
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
            $imageResult = $this->processUploadedFile($_FILES['review_image'], 'image');
            if ($imageResult['success']) {
                $imagePath = $imageResult['path'];
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al subir imagen: ' . $imageResult['message']]);
                return;
            }
        }

        // Procesar video
        if (isset($_FILES['review_video']) && $_FILES['review_video']['error'] === UPLOAD_ERR_OK) {
            $videoResult = $this->processUploadedFile($_FILES['review_video'], 'video');
            if ($videoResult['success']) {
                $videoPath = $videoResult['path'];
            } else {
                // Si la imagen se subió pero el video falló, eliminar la imagen
                if ($imagePath && file_exists($imagePath)) {
                    unlink($imagePath);
                }
                echo json_encode(['success' => false, 'message' => 'Error al subir video: ' . $videoResult['message']]);
                return;
            }
        }

        // Crear la reseña
        $reviewData = [
            'user_id' => $userId,
            'product_id' => $productId,
            'rating' => $rating,
            'comment' => $comment,
            'image' => $imagePath,
            'video' => $videoPath,
            'approved' => 0 // Pendiente de moderación
        ];

        $reviewId = $this->reviewModel->create($reviewData);

        if ($reviewId) {
            // Crear notificación para administradores
            $this->createModerationNotification($reviewId, $productId);
            
            // Log de actividad
            logActivity($userId, 'Review Creado', "Nueva reseña creada para producto ID: $productId");

            echo json_encode([
                'success' => true, 
                'message' => 'Reseña enviada exitosamente. Será revisada por nuestro equipo antes de ser publicada.',
                'review_id' => $reviewId
            ]);
        } else {
            // Limpiar archivos si falla la creación
            if ($imagePath && file_exists($imagePath)) unlink($imagePath);
            if ($videoPath && file_exists($videoPath)) unlink($videoPath);
            
            echo json_encode(['success' => false, 'message' => 'Error al guardar la reseña']);
        }
    }

    /**
     * Obtener reseñas de un producto (para mostrar en la página del producto)
     */
    public function getProductReviews() {
        $productId = $_GET['product_id'] ?? null;
        
        if (!$productId) {
            echo json_encode(['success' => false, 'message' => 'ID de producto requerido']);
            return;
        }

        $reviews = $this->reviewModel->getApprovedReviewsByProduct($productId);
        $stats = $this->reviewModel->getProductReviewStats($productId);

        echo json_encode([
            'success' => true,
            'reviews' => $reviews,
            'stats' => $stats
        ]);
    }

    /**
     * Panel de administración - Listar reseñas pendientes de moderación
     */
    public function managePending() {
        // Verificar permisos de administrador/empleado
        if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
            redirect('index.php');
            return;
        }

        $page = $_GET['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $pendingReviews = $this->reviewModel->getPendingReviews($limit, $offset);
        $totalPending = $this->reviewModel->countPendingReviews();
        $totalPages = ceil($totalPending / $limit);

        $data = [
            'reviews' => $pendingReviews,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalPending' => $totalPending
        ];

        include 'views/admin/manage_reviews.php';
    }

    /**
     * Aprobar una reseña
     */
    public function approve() {
        if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        $reviewId = $_POST['review_id'] ?? null;
        $notes = trim($_POST['notes'] ?? '');

        if (!$reviewId) {
            echo json_encode(['success' => false, 'message' => 'ID de reseña requerido']);
            return;
        }

        $success = $this->reviewModel->updateStatus($reviewId, 1); // 1 = aprobado

        if ($success) {
            // Registrar acción de moderación
            $this->reviewModel->logModerationAction($reviewId, $_SESSION['user_id'], 'approve', $notes);
            
            // Log de actividad
            logActivity($_SESSION['user_id'], 'Review Aprobado', "Reseña ID: $reviewId aprobada");

            echo json_encode(['success' => true, 'message' => 'Reseña aprobada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al aprobar la reseña']);
        }
    }

    /**
     * Rechazar una reseña
     */
    public function reject() {
        if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        $reviewId = $_POST['review_id'] ?? null;
        $reason = trim($_POST['reason'] ?? '');

        if (!$reviewId || !$reason) {
            echo json_encode(['success' => false, 'message' => 'ID de reseña y razón son requeridos']);
            return;
        }

        $success = $this->reviewModel->updateStatus($reviewId, -1); // -1 = rechazado

        if ($success) {
            // Registrar acción de moderación
            $this->reviewModel->logModerationAction($reviewId, $_SESSION['user_id'], 'reject', $reason);
            
            // Log de actividad
            logActivity($_SESSION['user_id'], 'Review Rechazado', "Reseña ID: $reviewId rechazada. Razón: $reason");

            echo json_encode(['success' => true, 'message' => 'Reseña rechazada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al rechazar la reseña']);
        }
    }

    /**
     * Ver detalles de una reseña (para moderación)
     */
    public function viewDetails() {
        if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        $reviewId = $_GET['review_id'] ?? null;
        
        if (!$reviewId) {
            echo json_encode(['success' => false, 'message' => 'ID de reseña requerido']);
            return;
        }

        $review = $this->reviewModel->getReviewWithDetails($reviewId);
        
        if ($review) {
            echo json_encode(['success' => true, 'review' => $review]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Reseña no encontrada']);
        }
    }

    /**
     * Procesar archivos subidos (imágenes y videos)
     */
    private function processUploadedFile($file, $type) {
        // Validar tipo de archivo
        $allowedTypes = [
            'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            'video' => ['video/mp4', 'video/avi', 'video/mov', 'video/wmv']
        ];

        if (!in_array($file['type'], $allowedTypes[$type])) {
            return ['success' => false, 'message' => "Tipo de $type no permitido"];
        }

        // Validar tamaño (max 10MB para imágenes, 50MB para videos)
        $maxSizes = ['image' => 10 * 1024 * 1024, 'video' => 50 * 1024 * 1024];
        
        if ($file['size'] > $maxSizes[$type]) {
            $maxMB = $maxSizes[$type] / (1024 * 1024);
            return ['success' => false, 'message' => "El $type no debe superar {$maxMB}MB"];
        }

        // Crear directorio si no existe
        $uploadDir = "public/uploads/reviews/" . ($type === 'image' ? 'images' : 'videos') . "/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generar nombre único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = $type . '_' . uniqid() . '.' . $extension;
        $filePath = $uploadDir . $fileName;

        // Mover archivo
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return ['success' => true, 'path' => $filePath];
        } else {
            return ['success' => false, 'message' => "Error al guardar el $type"];
        }
    }

    /**
     * Crear notificación para moderadores sobre nueva reseña
     */
    private function createModerationNotification($reviewId, $productId) {
        try {
            global $pdo;
            
            // Obtener información del producto
            $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product) {
                // Crear mensaje del sistema para moderación
                $message = "Nueva reseña pendiente de moderación para el producto: " . $product['name'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO system_messages (type, priority, message, read_status, created_at) 
                    VALUES ('review', 2, ?, 0, NOW())
                ");
                $stmt->execute([$message]);
            }
        } catch (PDOException $e) {
            // Log error pero no interrumpir el flujo
            error_log("Error creating moderation notification: " . $e->getMessage());
        }
    }

    /**
     * Eliminar una reseña (solo administradores)
     */
    public function delete() {
        if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        $reviewId = $_POST['review_id'] ?? null;
        
        if (!$reviewId) {
            echo json_encode(['success' => false, 'message' => 'ID de reseña requerido']);
            return;
        }

        // Obtener información de la reseña antes de eliminarla
        $review = $this->reviewModel->getById($reviewId);
        
        if (!$review) {
            echo json_encode(['success' => false, 'message' => 'Reseña no encontrada']);
            return;
        }

        // Eliminar archivos asociados
        if ($review['image'] && file_exists($review['image'])) {
            unlink($review['image']);
        }
        if ($review['video'] && file_exists($review['video'])) {
            unlink($review['video']);
        }

        // Eliminar reseña de la base de datos
        $success = $this->reviewModel->delete($reviewId);

        if ($success) {
            logActivity($_SESSION['user_id'], 'Review Eliminado', "Reseña ID: $reviewId eliminada");
            echo json_encode(['success' => true, 'message' => 'Reseña eliminada exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar la reseña']);
        }
    }

    /**
     * Obtener estadísticas de reseñas para el dashboard
     */
    public function getStats() {
        if (!isLoggedIn() || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'employee')) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }

        $stats = $this->reviewModel->getReviewStats();
        echo json_encode(['success' => true, 'stats' => $stats]);
    }
}