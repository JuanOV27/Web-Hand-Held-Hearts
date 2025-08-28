<?php
/**
 * SISTEMA DE NOTIFICACIONES POR EMAIL Y GENERACIÓN DE PDF
 * Archivo: utils/email_system.php
 */

class EmailNotificationSystem {
    private $db;
    private $config;
    
    public function __construct($database) {
        $this->db = $database;
        $this->loadConfig();
    }
    
    /**
     * Cargar configuración del sistema
     */
    private function loadConfig() {
        $query = "SELECT setting_key, setting_value FROM system_settings WHERE category IN ('emails', 'general')";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $this->config = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->config[$row['setting_key']] = $row['setting_value'];
        }
        
        // Configuraciones por defecto si no existen
        $defaults = [
            'company_name' => 'HandHeldHearts',
            'company_email' => 'info@handhelhearts.com',
            'email_notifications_enabled' => 'true'
        ];
        
        foreach ($defaults as $key => $value) {
            if (!isset($this->config[$key])) {
                $this->config[$key] = $value;
            }
        }
    }
    
    /**
     * Enviar notificación de pago aprobado con recibo PDF
     */
    public function sendPaymentApprovedNotification($orderData, $pdfPath = null) {
        if ($this->config['email_notifications_enabled'] !== 'true') {
            return false;
        }
        
        try {
            $template = $this->getEmailTemplate('payment_approved');
            
            $variables = [
                'customer_name' => $orderData['customer_name'],
                'order_number' => str_pad($orderData['id'], 8, '0', STR_PAD_LEFT),
                'total_amount' => number_format($orderData['total_amount'], 0),
                'order_date' => date('d/m/Y', strtotime($orderData['created_at']))
            ];
            
            $subject = $this->replaceVariables($template['subject'], $variables);
            $htmlContent = $this->replaceVariables($template['html_content'], $variables);
            
            $attachments = [];
            if ($pdfPath && file_exists($pdfPath)) {
                $attachments[] = [
                    'path' => $pdfPath,
                    'name' => 'Recibo_Orden_' . $variables['order_number'] . '.pdf',
                    'type' => 'application/pdf'
                ];
            }
            
            return $this->sendEmail(
                $orderData['customer_email'],
                $orderData['customer_name'],
                $subject,
                $htmlContent,
                $attachments,
                'payment_approved',
                $orderData['id']
            );
            
        } catch (Exception $e) {
            error_log("Error enviando notificación de pago aprobado: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar notificación de pago rechazado
     */
    public function sendPaymentRejectedNotification($orderData, $rejectionReason) {
        if ($this->config['email_notifications_enabled'] !== 'true') {
            return false;
        }
        
        try {
            $template = $this->getEmailTemplate('payment_rejected');
            
            $variables = [
                'customer_name' => $orderData['customer_name'],
                'order_number' => str_pad($orderData['id'], 8, '0', STR_PAD_LEFT),
                'rejection_reason' => $rejectionReason
            ];
            
            $subject = $this->replaceVariables($template['subject'], $variables);
            $htmlContent = $this->replaceVariables($template['html_content'], $variables);
            
            return $this->sendEmail(
                $orderData['customer_email'],
                $orderData['customer_name'],
                $subject,
                $htmlContent,
                [],
                'payment_rejected',
                $orderData['id']
            );
            
        } catch (Exception $e) {
            error_log("Error enviando notificación de pago rechazado: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar notificación de cambio de estado
     */
    public function sendStatusUpdateNotification($orderData, $newStatus, $statusMessage) {
        if ($this->config['email_notifications_enabled'] !== 'true') {
            return false;
        }
        
        try {
            $template = $this->getEmailTemplate('order_status_update');
            
            $variables = [
                'customer_name' => $orderData['customer_name'],
                'order_number' => str_pad($orderData['id'], 8, '0', STR_PAD_LEFT),
                'new_status' => $this->getStatusLabel($newStatus),
                'status_message' => $statusMessage
            ];
            
            $subject = $this->replaceVariables($template['subject'], $variables);
            $htmlContent = $this->replaceVariables($template['html_content'], $variables);
            
            return $this->sendEmail(
                $orderData['customer_email'],
                $orderData['customer_name'],
                $subject,
                $htmlContent,
                [],
                'order_status_update',
                $orderData['id']
            );
            
        } catch (Exception $e) {
            error_log("Error enviando notificación de cambio de estado: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Método principal para envío de emails
     */
    private function sendEmail($to, $toName, $subject, $htmlContent, $attachments = [], $templateUsed = null, $orderId = null) {
        try {
            // Registrar intento de envío
            $logId = $this->logEmailAttempt($to, $toName, $subject, $templateUsed, $orderId);
            
            // Crear headers HTML completos
            $htmlEmail = $this->createEmailHTML($subject, $htmlContent, $toName);
            
            // Configurar headers
            $headers = $this->buildEmailHeaders($attachments);
            
            // Enviar email usando mail() de PHP (en producción usar PHPMailer o similar)
            if (function_exists('mail')) {
                $sent = mail($to, $subject, $htmlEmail, $headers);
            } else {
                // Simular envío para desarrollo
                $sent = true;
                error_log("EMAIL SIMULADO - Para: {$to}, Asunto: {$subject}");
            }
            
            // Actualizar log
            $this->updateEmailLog($logId, $sent ? 'sent' : 'failed', $sent ? null : 'Error en función mail()');
            
            return $sent;
            
        } catch (Exception $e) {
            if (isset($logId)) {
                $this->updateEmailLog($logId, 'failed', $e->getMessage());
            }
            throw $e;
        }
    }
    
    /**
     * Obtener template de email
     */
    private function getEmailTemplate($templateKey) {
        $query = "SELECT subject, html_content FROM email_templates 
                  WHERE template_key = :key AND is_active = 1 LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':key' => $templateKey]);
        
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            throw new Exception("Template de email no encontrado: {$templateKey}");
        }
        
        return $template;
    }
    
    /**
     * Reemplazar variables en el contenido
     */
    private function replaceVariables($content, $variables) {
        foreach ($variables as $key => $value) {
            $content = str_replace('{' . $key . '}', $value, $content);
        }
        return $content;
    }
    
    /**
     * Crear HTML completo del email
     */
    private function createEmailHTML($subject, $content, $recipientName) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$subject}</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .email-container { max-width: 600px; margin: 0 auto; background: #fff; }
                .email-header { background: linear-gradient(135deg, #9b4dca 0%, #a29bfe 100%); color: white; padding: 30px; text-align: center; }
                .email-body { padding: 30px; }
                .email-footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .btn { display: inline-block; padding: 12px 24px; background: #9b4dca; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
                .highlight { background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='email-header'>
                    <h1>HandHeldHearts</h1>
                    <p>Lleva un pedacito de corazón contigo</p>
                </div>
                <div class='email-body'>
                    {$content}
                    <div class='highlight'>
                        <strong>¿Necesitas ayuda?</strong><br>
                        Contáctanos: {$this->config['company_email']} | WhatsApp: {$this->config['company_phone']}
                    </div>
                </div>
                <div class='email-footer'>
                    <p>&copy; " . date('Y') . " HandHeldHearts. Todos los derechos reservados.</p>
                    <p>Bucaramanga, Santander, Colombia</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Construir headers para email con archivos adjuntos
     */
    private function buildEmailHeaders($attachments = []) {
        $boundary = uniqid('boundary_');
        
        $headers = [
            "MIME-Version: 1.0",
            "Content-Type: multipart/mixed; boundary=\"{$boundary}\"",
            "From: {$this->config['company_name']} <{$this->config['company_email']}>",
            "Reply-To: {$this->config['company_email']}",
            "X-Mailer: PHP/" . phpversion()
        ];
        
        return implode("\r\n", $headers);
    }
    
    /**
     * Obtener etiqueta legible del estado
     */
    private function getStatusLabel($status) {
        $labels = [
            'pending' => 'Pendiente de Pago',
            'paid' => 'Pago Verificado',
            'designing' => 'En Diseño',
            'manufacturing' => 'En Manufactura',
            'finished' => 'Terminado',
            'shipped' => 'Enviado',
            'delivered' => 'Entregado'
        ];
        
        return $labels[$status] ?? ucfirst($status);
    }
    
    /**
     * Registrar intento de envío de email
     */
    private function logEmailAttempt($email, $name, $subject, $template, $orderId) {
        $query = "INSERT INTO email_logs 
                  (recipient_email, recipient_name, subject, template_used, related_order_id, status, created_at)
                  VALUES (:email, :name, :subject, :template, :order_id, 'pending', NOW())";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':email' => $email,
            ':name' => $name,
            ':subject' => $subject,
            ':template' => $template,
            ':order_id' => $orderId
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Actualizar resultado del envío de email
     */
    private function updateEmailLog($logId, $status, $errorMessage = null) {
        $query = "UPDATE email_logs 
                  SET status = :status, error_message = :error, sent_at = :sent_at
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':status' => $status,
            ':error' => $errorMessage,
            ':sent_at' => $status === 'sent' ? date('Y-m-d H:i:s') : null,
            ':id' => $logId
        ]);
    }
}

/**
 * GENERADOR DE PDF PARA RECIBOS
 * Clase para generar recibos en PDF usando HTML2PDF o similar
 */
class PDFReceiptGenerator {
    private $orderData;
    private $orderItems;
    private $config;
    
    public function __construct($orderData, $orderItems, $config = []) {
        $this->orderData = $orderData;
        $this->orderItems = $orderItems;
        $this->config = array_merge([
            'company_name' => 'HandHeldHearts',
            'company_email' => 'info@handhelhearts.com',
            'company_phone' => '+57 300 XXXXXXX',
            'company_address' => 'Bucaramanga, Santander, Colombia'
        ], $config);
    }
    
    /**
     * Generar PDF del recibo
     */
    public function generatePDF() {
        try {
            // Crear directorio si no existe
            $receiptDir = 'public/uploads/receipts/';
            if (!is_dir($receiptDir)) {
                mkdir($receiptDir, 0755, true);
            }
            
            $filename = 'recibo_orden_' . str_pad($this->orderData['id'], 8, '0', STR_PAD_LEFT) . '_' . date('Ymd_His') . '.pdf';
            $filepath = $receiptDir . $filename;
            
            // Generar HTML del recibo
            $html = $this->generateReceiptHTML();
            
            // Intentar generar PDF real (requiere librerías adicionales)
            if (class_exists('TCPDF') || class_exists('mPDF')) {
                $pdfPath = $this->generateRealPDF($html, $filepath);
            } else {
                // Fallback: guardar como HTML (para desarrollo)
                $pdfPath = $this->generateHTMLReceipt($html, $filepath);
            }
            
            return $pdfPath;
            
        } catch (Exception $e) {
            error_log("Error generando PDF: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generar HTML del recibo
     */
    private function generateReceiptHTML() {
        $orderNumber = str_pad($this->orderData['id'], 8, '0', STR_PAD_LEFT);
        
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Recibo - Orden #{$orderNumber}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; color: #333; }
                .receipt { max-width: 800px; margin: 0 auto; }
                .header { text-align: center; border-bottom: 3px solid #9b4dca; padding-bottom: 20px; margin-bottom: 30px; }
                .company-name { color: #9b4dca; font-size: 32px; font-weight: bold; margin: 0; }
                .company-tagline { color: #666; font-size: 16px; margin: 5px 0; }
                .receipt-title { font-size: 24px; color: #333; margin: 20px 0; }
                .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 30px 0; }
                .info-section h3 { color: #9b4dca; border-bottom: 2px solid #9b4dca; padding-bottom: 5px; margin-bottom: 15px; }
                .info-item { margin: 8px 0; display: flex; justify-content: space-between; }
                .info-label { font-weight: bold; }
                .products-table { width: 100%; border-collapse: collapse; margin: 30px 0; }
                .products-table th, .products-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
                .products-table th { background: #f8f9fa; color: #9b4dca; font-weight: bold; }
                .products-table .total-row { background: #f8f9fa; font-weight: bold; }
                .totals { text-align: right; margin: 30px 0; }
                .total-item { display: flex; justify-content: space-between; margin: 8px 0; padding: 5px 0; }
                .total-final { font-size: 20px; font-weight: bold; color: #9b4dca; border-top: 2px solid #9b4dca; padding-top: 10px; margin-top: 15px; }
                .footer { margin-top: 50px; text-align: center; color: #666; font-size: 14px; border-top: 1px solid #eee; padding-top: 20px; }
                .thank-you { background: linear-gradient(135deg, #9b4dca 0%, #a29bfe 100%); color: white; padding: 20px; text-align: center; margin: 30px 0; border-radius: 8px; }
                @media print { body { margin: 0; } .receipt { max-width: none; } }
            </style>
        </head>
        <body>
            <div class='receipt'>
                <div class='header'>
                    <h1 class='company-name'>{$this->config['company_name']}</h1>
                    <p class='company-tagline'>Lleva un pedacito de corazón contigo</p>
                    <h2 class='receipt-title'>RECIBO DE COMPRA</h2>
                    <p><strong>Número de Orden:</strong> #{$orderNumber}</p>
                    <p><strong>Fecha de Emisión:</strong> " . date('d/m/Y H:i') . "</p>
                </div>
                
                <div class='info-grid'>
                    <div class='info-section'>
                        <h3>Información del Pedido</h3>
                        <div class='info-item'>
                            <span class='info-label'>Fecha del Pedido:</span>
                            <span>" . date('d/m/Y H:i', strtotime($this->orderData['created_at'])) . "</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Estado:</span>
                            <span>Pago Verificado ✅</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Método de Pago:</span>
                            <span>Transferencia Bancaria</span>
                        </div>
                    </div>
                    
                    <div class='info-section'>
                        <h3>Información del Cliente</h3>
                        <div class='info-item'>
                            <span class='info-label'>Nombre:</span>
                            <span>" . htmlspecialchars($this->orderData['customer_name']) . "</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Teléfono:</span>
                            <span>" . htmlspecialchars($this->orderData['customer_phone']) . "</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Email:</span>
                            <span>" . htmlspecialchars($this->orderData['customer_email'] ?? 'N/A') . "</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Ciudad:</span>
                            <span>" . htmlspecialchars($this->orderData['municipality'] . ', ' . $this->orderData['department']) . "</span>
                        </div>
                    </div>
                </div>
                
                <div class='info-section'>
                    <h3>Dirección de Envío</h3>
                    <p>" . htmlspecialchars($this->orderData['shipping_address']) . "</p>
                    <p>" . htmlspecialchars($this->orderData['municipality'] . ', ' . $this->orderData['department']) . "</p>
                </div>
                
                <h3>Productos Adquiridos</h3>
                <table class='products-table'>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Unitario</th>
                            <th>Descuento</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>";
        
        foreach ($this->orderItems as $item) {
            $itemTotal = $item['price'] * $item['quantity'];
            $discount = $item['discount_percentage'] ?? 0;
            
            $html .= "
                        <tr>
                            <td><strong>" . htmlspecialchars($item['product_name']) . "</strong></td>
                            <td>{$item['quantity']}</td>
                            <td>$" . number_format($item['original_price'] ?? $item['price'], 0) . "</td>
                            <td>" . ($discount > 0 ? "-{$discount}%" : 'Sin descuento') . "</td>
                            <td>$" . number_format($itemTotal, 0) . "</td>
                        </tr>";
        }
        
        $html .= "
                    </tbody>
                </table>
                
                <div class='totals'>
                    <div class='total-item'>
                        <span>Subtotal:</span>
                        <span>$" . number_format($this->orderData['subtotal'], 0) . "</span>
                    </div>";
        
        if ($this->orderData['discount_amount'] > 0) {
            $html .= "
                    <div class='total-item' style='color: #e74c3c;'>
                        <span>Descuento:</span>
                        <span>-$" . number_format($this->orderData['discount_amount'], 0) . "</span>
                    </div>";
        }
        
        if ($this->orderData['shipping_cost'] > 0) {
            $html .= "
                    <div class='total-item'>
                        <span>Envío:</span>
                        <span>$" . number_format($this->orderData['shipping_cost'], 0) . "</span>
                    </div>";
        }
        
        $html .= "
                    <div class='total-item total-final'>
                        <span>TOTAL PAGADO:</span>
                        <span>$" . number_format($this->orderData['total_amount'], 0) . "</span>
                    </div>
                </div>
                
                <div class='thank-you'>
                    <h3>¡Gracias por tu compra!</h3>
                    <p>Tu pedido está siendo procesado y pronto recibirás actualizaciones sobre su progreso.</p>
                </div>
                
                <div class='footer'>
                    <p><strong>" . $this->config['company_name'] . "</strong></p>
                    <p>" . $this->config['company_address'] . "</p>
                    <p>Email: " . $this->config['company_email'] . " | Teléfono: " . $this->config['company_phone'] . "</p>
                    <p>Para consultas sobre tu pedido, incluye el número de orden en tu mensaje.</p>
                    <p style='margin-top: 20px; font-size: 12px;'>Este recibo es válido como comprobante de compra.</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $html;
    }
    
    /**
     * Generar PDF real usando librería (TCPDF, mPDF, etc.)
     */
    private function generateRealPDF($html, $filepath) {
        // Implementación pendiente - requiere instalación de librerías
        // Por ahora retornamos el HTML como fallback
        return $this->generateHTMLReceipt($html, str_replace('.pdf', '.html', $filepath));
    }
    
    /**
     * Generar recibo como HTML (fallback)
     */
    private function generateHTMLReceipt($html, $filepath) {
        $htmlPath = str_replace('.pdf', '.html', $filepath);
        file_put_contents($htmlPath, $html);
        return $htmlPath;
    }
}

/**
 * FUNCIONES AUXILIARES PARA INTEGRACIÓN
 * Archivo: utils/sales_integration.php
 */

/**
 * Procesar aprobación de pago con todas las integraciones
 */
function processPaymentApproval($orderId, $adminId) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $db->beginTransaction();
        
        // 1. Obtener datos completos de la orden
        $orderQuery = "SELECT o.*, u.email as customer_email, u.first_name, u.last_name
                       FROM orders o
                       LEFT JOIN users u ON o.user_id = u.id
                       WHERE o.id = :order_id AND o.status = 'pending'";
        
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$orderData) {
            throw new Exception('Orden no encontrada o ya procesada');
        }
        
        // 2. Obtener items de la orden
        $itemsQuery = "SELECT * FROM order_details WHERE order_id = :order_id";
        $stmt = $db->prepare($itemsQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 3. Actualizar estado de la orden
        $updateQuery = "UPDATE orders SET status = 'paid', paid_at = NOW(), updated_at = NOW() WHERE id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([':order_id' => $orderId]);
        
        // 4. Actualizar comprobante de pago
        $updatePaymentQuery = "UPDATE payment_confirmations 
                              SET status = 'verified', verified_by = :admin_id, verified_at = NOW() 
                              WHERE order_id = :order_id";
        $stmt = $db->prepare($updatePaymentQuery);
        $stmt->execute([':admin_id' => $adminId, ':order_id' => $orderId]);
        
        // 5. Registrar en historial
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes, created_at)
                        VALUES (:order_id, :admin_id, 'admin', 'paid', 'Pago verificado y aprobado por administrador', NOW())";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([':order_id' => $orderId, ':admin_id' => $adminId]);
        
        $db->commit();
        
        // 6. Generar PDF del recibo
        $pdfGenerator = new PDFReceiptGenerator($orderData, $orderItems);
        $pdfPath = $pdfGenerator->generatePDF();
        
        // 7. Enviar notificación por email
        $emailSystem = new EmailNotificationSystem($db);
        $emailSent = $emailSystem->sendPaymentApprovedNotification($orderData, $pdfPath);
        
        // 8. Crear notificación en la plataforma
        createCustomerNotification(
            $orderData['user_id'],
            '✅ Pago Aprobado - Orden #' . str_pad($orderId, 8, '0', STR_PAD_LEFT),
            'Su pago ha sido verificado exitosamente. Su pedido ahora pasará a la fase de diseño.',
            'success',
            "index.php?controller=user&action=viewOrder&id={$orderId}",
            $orderId
        );
        
        // 9. Log de actividad
        logActivity('Pago Aprobado', "Pago aprobado para orden #{$orderId} por admin ID {$adminId}");
        
        return [
            'success' => true,
            'pdf_generated' => $pdfPath !== false,
            'email_sent' => $emailSent,
            'message' => 'Pago aprobado exitosamente. Recibo generado y cliente notificado.'
        ];
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollback();
        }
        
        error_log("Error en processPaymentApproval: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error procesando aprobación: ' . $e->getMessage()
        ];
    }
}

/**
 * Procesar rechazo de pago con evidencias
 */
function processPaymentRejection($orderId, $adminId, $rejectionReason, $evidenceFiles) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $db->beginTransaction();
        
        // 1. Obtener datos de la orden
        $orderQuery = "SELECT o.*, u.email as customer_email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = :order_id";
        $stmt = $db->prepare($orderQuery);
        $stmt->execute([':order_id' => $orderId]);
        $orderData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // 2. Procesar archivos de evidencia
        $evidencePaths = handleEvidenceUpload($evidenceFiles, $orderId);
        
        // 3. Actualizar comprobante de pago
        $updateQuery = "UPDATE payment_confirmations 
                       SET status = 'rejected', verified_by = :admin_id, verified_at = NOW(), admin_notes = :reason
                       WHERE order_id = :order_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->execute([':admin_id' => $adminId, ':order_id' => $orderId, ':reason' => $rejectionReason]);
        
        // 4. Guardar evidencias
        foreach ($evidencePaths as $evidencePath) {
            $attachmentQuery = "INSERT INTO order_attachments 
                               (order_id, uploaded_by, file_name, file_path, file_size, file_type, attachment_type, description)
                               VALUES (:order_id, :admin_id, :file_name, :file_path, 0, 'image', 'evidence', 'Evidencia de rechazo de pago')";
            $stmt = $db->prepare($attachmentQuery);
            $stmt->execute([
                ':order_id' => $orderId,
                ':admin_id' => $adminId,
                ':file_name' => basename($evidencePath),
                ':file_path' => $evidencePath
            ]);
        }
        
        // 5. Registrar en historial
        $historyQuery = "INSERT INTO order_history (order_id, user_id, user_type, status, notes, created_at)
                        VALUES (:order_id, :admin_id, 'admin', 'payment_rejected', :reason, NOW())";
        $stmt = $db->prepare($historyQuery);
        $stmt->execute([':order_id' => $orderId, ':admin_id' => $adminId, ':reason' => $rejectionReason]);
        
        $db->commit();
        
        // 6. Enviar notificación por email
        $emailSystem = new EmailNotificationSystem($db);
        $emailSent = $emailSystem->sendPaymentRejectedNotification($orderData, $rejectionReason);
        
        // 7. Crear notificación en la plataforma
        createCustomerNotification(
            $orderData['user_id'],
            '❌ Pago Rechazado - Orden #' . str_pad($orderId, 8, '0', STR_PAD_LEFT),
            "Su comprobante de pago ha sido rechazado. Razón: {$rejectionReason}",
            'warning',
            "index.php?controller=user&action=viewOrder&id={$orderId}",
            $orderId
        );
        
        return [
            'success' => true,
            'email_sent' => $emailSent,
            'evidences_uploaded' => count($evidencePaths),
            'message' => 'Pago rechazado. Cliente notificado con evidencias.'
        ];
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollback();
        }
        
        error_log("Error en processPaymentRejection: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error procesando rechazo: ' . $e->getMessage()
        ];
    }
}

/**
 * Crear notificación para cliente
 */
function createCustomerNotification($userId, $title, $message, $type = 'info', $actionUrl = null, $orderId = null) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO notifications (user_id, title, message, type, action_url, related_order_id, created_at)
                  VALUES (:user_id, :title, :message, :type, :action_url, :order_id, NOW())";
        
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title,
            ':message' => $message,
            ':type' => $type,
            ':action_url' => $actionUrl,
            ':order_id' => $orderId
        ]);
        
    } catch (Exception $e) {
        error_log("Error creando notificación: " . $e->getMessage());
        return false;
    }
}

/**
 * Manejar subida de archivos de evidencia
 */
function handleEvidenceUpload($evidenceFiles, $orderId) {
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
            $extension = pathinfo($evidenceFiles['name'][$i], PATHINFO_EXTENSION);
            $filename = 'evidence_order_' . $orderId . '_' . $i . '_' . uniqid() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($evidenceFiles['tmp_name'][$i], $filepath)) {
                $evidencePaths[] = $filepath;
            }
        }
    }
    
    return $evidencePaths;
}
?>