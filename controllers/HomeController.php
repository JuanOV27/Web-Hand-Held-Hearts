<?php
/**
 * Controlador de la página de inicio
 */
class HomeController {

    /**
     * Muestra la página de inicio
     */
    /**
 * Muestra la página de inicio - VERSIÓN ACTUALIZADA
 */
public function index() {
    // Conectar a la base de datos
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener drops públicos activos para el carrusel
    $dropsQuery = "SELECT ad.*, c.name as category_name,
                          (SELECT COUNT(*) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as product_count,
                          (SELECT MIN(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as min_price,
                          (SELECT MAX(p.price) FROM products p WHERE p.drop_id = ad.id AND p.status = 'active') as max_price,
                          u.username as admin_username,
                          CASE 
                              WHEN po.id IS NOT NULL AND po.is_active = 1 
                                   AND NOW() BETWEEN po.start_date AND po.end_date 
                              THEN po.discount_percentage 
                              ELSE 0 
                          END as current_discount
                   FROM admin_drops ad
                   LEFT JOIN categories c ON ad.category_id = c.id
                   LEFT JOIN users u ON ad.admin_id = u.id
                   LEFT JOIN offer_drops od ON ad.id = od.drop_id
                   LEFT JOIN product_offers po ON od.offer_id = po.id 
                                                AND po.is_active = 1 
                                                AND NOW() BETWEEN po.start_date AND po.end_date
                   WHERE ad.status = 'active' 
                   AND (ad.start_date IS NULL OR ad.start_date <= NOW())
                   AND (ad.end_date IS NULL OR ad.end_date >= NOW())
                   AND EXISTS (SELECT 1 FROM products p WHERE p.drop_id = ad.id AND p.status = 'active')
                   ORDER BY ad.created_at DESC
                   LIMIT 8";
    
    $stmt = $db->prepare($dropsQuery);
    $stmt->execute();
    $activeDrops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos destacados para la sección inferior
    $featuredQuery = "SELECT p.*, c.name as category_name,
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
                      AND p.featured = 1
                      AND p.age_restricted = 0
                      GROUP BY p.id
                      ORDER BY p.created_at DESC
                      LIMIT 8";
    
    $stmt = $db->prepare($featuredQuery);
    $stmt->execute();
    $featuredProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener categorías para la sección de categorías
    $categoriesQuery = "SELECT * FROM categories ORDER BY name LIMIT 4";
    $stmt = $db->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos con ofertas activas (para destacar en el home)
    $offersQuery = "SELECT p.*, c.name as category_name,
                           (SELECT pi.image_path FROM product_images pi
                            WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                           po.discounted_price as current_price,
                           po.discount_percentage as current_discount,
                           po.end_date as offer_end_date,
                           COALESCE(AVG(r.rating), 0) as average_rating,
                           COUNT(DISTINCT r.id) as review_count,
                           COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.user_id END) as buyer_count
                    FROM products p
                    INNER JOIN offer_products op ON p.id = op.product_id
                    INNER JOIN product_offers po ON op.offer_id = po.id
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN reviews r ON p.id = r.product_id AND r.approved = 1
                    LEFT JOIN order_details od ON p.id = od.product_id
                    LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'delivered'
                    WHERE p.status = 'active'
                    AND po.is_active = 1
                    AND NOW() BETWEEN po.start_date AND po.end_date
                    AND p.age_restricted = 0
                    GROUP BY p.id
                    ORDER BY po.discount_percentage DESC
                    LIMIT 4";

    $stmt = $db->prepare($offersQuery);
    $stmt->execute();
    $productsWithOffers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener productos nuevos (último mes)
    $newsQuery = "SELECT p.*, c.name as category_name,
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
                  LEFT JOIN offer_products op ON p.id = op.product_id
                  LEFT JOIN product_offers po ON op.offer_id = po.id 
                                               AND po.is_active = 1 
                                               AND NOW() BETWEEN po.start_date AND po.end_date
                  WHERE p.status = 'active' 
                  AND p.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
                  AND p.age_restricted = 0
                  ORDER BY p.created_at DESC
                  LIMIT 6";

    $stmt = $db->prepare($newsQuery);
    $stmt->execute();
    $newProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Incluir las vistas
    include_once VIEWS_PATH . 'templates/header.php';
    include_once VIEWS_PATH . 'home/index.php';
    include_once VIEWS_PATH . 'templates/footer.php';
}
    
    /**
     * Muestra la página de contacto
     */
    public function contact() {
        // Incluir las vistas
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'home/contact.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }
    
    /**
     * Muestra la página "Sobre nosotros"
     */
    public function about() {
        // Incluir las vistas
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'home/about.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }
    
    /**
     * Muestra la página de comunidad
     */
    public function community() {
        // Incluir las vistas
        include_once VIEWS_PATH . 'templates/header.php';
        include_once VIEWS_PATH . 'home/community.php';
        include_once VIEWS_PATH . 'templates/footer.php';
    }

/**
 * Procesar formulario de contacto
 */
public function sendContactMessage() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?controller=home&action=contact');
        return;
    }

    // Obtener y sanitizar datos del formulario
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $subject = sanitizeInput($_POST['subject'] ?? '');
    $message = sanitizeInput($_POST['message'] ?? '');
    $acceptTerms = isset($_POST['accept_terms']) ? 1 : 0;

    // Validaciones básicas
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        setWarningMessage('Por favor, complete todos los campos obligatorios');
        redirect('index.php?controller=home&action=contact');
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setWarningMessage('Por favor, ingrese un email válido');
        redirect('index.php?controller=home&action=contact');
        return;
    }

    if (!$acceptTerms) {
        setWarningMessage('Debe aceptar el tratamiento de datos personales');
        redirect('index.php?controller=home&action=contact');
        return;
    }

    try {
        // Conectar a la base de datos
        $database = new Database();
        $db = $database->getConnection();

        // Insertar mensaje en la base de datos
        $query = "INSERT INTO contact_messages (
                    name, email, phone, subject, message, 
                    ip_address, user_agent, created_at, status
                  ) VALUES (
                    :name, :email, :phone, :subject, :message,
                    :ip_address, :user_agent, NOW(), 'pending'
                  )";

        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':subject' => $subject,
            ':message' => $message,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);

        if ($result) {
            // Preparar contenido del email
            $subjectMap = [
                'pedido_personalizado' => 'Pedido personalizado',
                'consulta_producto' => 'Consulta sobre producto',
                'soporte_tecnico' => 'Soporte técnico',
                'colaboracion' => 'Colaboración',
                'otro' => 'Otro'
            ];

            $subjectText = $subjectMap[$subject] ?? $subject;
            
            // Enviar email al administrador (opcional)
            $this->sendNotificationEmail($name, $email, $phone, $subjectText, $message);

            // Mensaje de éxito
            setSuccessMessage('¡Mensaje enviado exitosamente! Nos pondremos en contacto contigo pronto.');
            
            // Registrar actividad
            if (function_exists('logActivity')) {
                logActivity('Mensaje de Contacto', "Nuevo mensaje de: {$name} ({$email}) - Asunto: {$subjectText}");
            }
            
        } else {
            setWarningMessage('Error al enviar el mensaje. Por favor, intenta nuevamente.');
        }

    } catch (Exception $e) {
        error_log("Error al procesar mensaje de contacto: " . $e->getMessage());
        setWarningMessage('Error al procesar el mensaje. Por favor, contáctanos directamente por WhatsApp o email.');
    }

    redirect('index.php?controller=home&action=contact');
}

/**
 * Enviar email de notificación al administrador
 */
private function sendNotificationEmail($name, $email, $phone, $subject, $message) {
    try {
        $to = 'handheldhearts3h@gmail.com';
        $emailSubject = "Nuevo mensaje de contacto - HandHeldHearts: {$subject}";
        
        $emailBody = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .info-box { background: white; padding: 15px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                .label { font-weight: bold; color: #667eea; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h2>HandHeldHearts - Nuevo Mensaje de Contacto</h2>
            </div>
            <div class='content'>
                <div class='info-box'>
                    <p><span class='label'>Nombre:</span> {$name}</p>
                    <p><span class='label'>Email:</span> {$email}</p>
                    <p><span class='label'>Teléfono:</span> " . ($phone ?: 'No proporcionado') . "</p>
                    <p><span class='label'>Asunto:</span> {$subject}</p>
                </div>
                <div class='info-box'>
                    <p><span class='label'>Mensaje:</span></p>
                    <p>" . nl2br(htmlspecialchars($message)) . "</p>
                </div>
                <div class='info-box'>
                    <p><span class='label'>Fecha:</span> " . date('d/m/Y H:i:s') . "</p>
                    <p><span class='label'>IP:</span> " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "</p>
                </div>
            </div>
            <div class='footer'>
                <p>Este mensaje fue enviado desde el formulario de contacto de HandHeldHearts</p>
            </div>
        </body>
        </html>
        ";

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $email,
            'Reply-To: ' . $email,
            'X-Mailer: PHP/' . phpversion()
        ];

        // Intentar enviar email
        mail($to, $emailSubject, $emailBody, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        error_log("Error al enviar email de notificación: " . $e->getMessage());
        // No mostrar error al usuario, el mensaje se guardó en BD
    }
}

}