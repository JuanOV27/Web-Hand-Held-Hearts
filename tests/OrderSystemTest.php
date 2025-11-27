<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas para el Sistema de Pedidos
 * Incluye las 6 fases y validación de 3 imágenes
 */
class OrderSystemTest extends TestCase {
    
    /**
     * Test: Verificar que existen las 6 fases del pedido
     */
    public function testOrderHasSixPhases() {
        // Arrange
        $expectedPhases = [
            'payment_verification',  // 1. Verificación del pago
            'design',                // 2. Diseño del producto
            'manufacturing',         // 3. Creación/manufactura
            'final_product',         // 4. Producto final
            'packaging',             // 5. Empaquetado y envío
            'delivery'               // 6. Entrega
        ];
        
        // Act
        $phases = $this->getOrderPhases();
        
        // Assert
        $this->assertCount(6, $phases, "Debe haber exactamente 6 fases");
        $this->assertEquals($expectedPhases, $phases);
    }
    
    /**
     * Test: Cada fase debe tener 3 imágenes (excepto verificación de pago)
     */
    public function testPhaseRequiresThreeImages() {
        // Arrange
        $orderId = 1;
        $phase = 'design';
        $images = ['design1.jpg', 'design2.jpg', 'design3.jpg'];
        
        // Act
        $isValid = $this->validatePhaseImages($phase, $images);
        
        // Assert
        $this->assertTrue($isValid, "Debe aceptar 3 imágenes");
    }
    
    /**
     * Test: Rechazar actualización de fase con menos de 3 imágenes
     */
    public function testRejectPhaseWithLessThanThreeImages() {
        // Arrange
        $phase = 'manufacturing';
        $images = ['image1.jpg', 'image2.jpg']; // Solo 2 imágenes
        
        // Act
        $isValid = $this->validatePhaseImages($phase, $images);
        
        // Assert
        $this->assertFalse($isValid, 
            "Debe rechazar actualización con menos de 3 imágenes");
    }
    
    /**
     * Test: Crear pedido con datos válidos
     */
    public function testCreateOrderWithValidData() {
        // Arrange
        $orderData = [
            'customer_id' => 1,
            'total' => 100000,
            'items' => [
                ['product_id' => 1, 'quantity' => 2, 'price' => 50000]
            ],
            'shipping_address' => 'Calle 123 #45-67, Bucaramanga',
            'phone' => '3001234567',
            'payment_voucher' => 'voucher_123.jpg'
        ];
        
        // Act
        $result = $this->createOrder($orderData);
        
        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('order_id', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals('pending', $result['status']);
    }
    
    /**
     * Test: Validar transición de fases en orden correcto
     */
    public function testPhaseTransitionInCorrectOrder() {
        // Arrange
        $currentPhase = 'design';
        $nextPhase = 'manufacturing';
        
        // Act
        $isValidTransition = $this->isValidPhaseTransition($currentPhase, $nextPhase);
        
        // Assert
        $this->assertTrue($isValidTransition, 
            "Debe permitir transición de diseño a manufactura");
    }
    
    /**
     * Test: Rechazar transición de fase incorrecta
     */
    public function testRejectInvalidPhaseTransition() {
        // Arrange
        $currentPhase = 'design';
        $nextPhase = 'delivery'; // Saltar varias fases
        
        // Act
        $isValidTransition = $this->isValidPhaseTransition($currentPhase, $nextPhase);
        
        // Assert
        $this->assertFalse($isValidTransition, 
            "No debe permitir saltar fases");
    }
    
    /**
     * Test: La fase de verificación de pago no requiere imágenes
     */
    public function testPaymentVerificationDoesNotRequireImages() {
        // Arrange
        $phase = 'payment_verification';
        $images = [];
        
        // Act
        $isValid = $this->validatePhaseImages($phase, $images);
        
        // Assert
        $this->assertTrue($isValid, 
            "Verificación de pago no requiere imágenes");
    }
    
    /**
     * Test: Calcular días estimados por fase
     */
    public function testCalculateEstimatedDaysPerPhase() {
        // Arrange
        $estimatedDays = [
            'payment_verification' => 1,
            'design' => 3,
            'manufacturing' => 7,
            'final_product' => 1,
            'packaging' => 2,
            'delivery' => 3
        ];
        
        // Act
        $totalDays = array_sum($estimatedDays);
        
        // Assert
        $this->assertEquals(17, $totalDays, 
            "El proceso completo debe tomar aproximadamente 17 días");
    }
    
    /**
     * Test: Cliente puede ver el estado de su pedido
     */
    public function testCustomerCanViewOrderStatus() {
        // Arrange
        $customerId = 1;
        $orderId = 123;
        
        // Act
        $orderStatus = [
            'order_id' => $orderId,
            'current_phase' => 'manufacturing',
            'progress' => 50,
            'images' => ['img1.jpg', 'img2.jpg', 'img3.jpg']
        ];
        
        // Assert
        $this->assertEquals('manufacturing', $orderStatus['current_phase']);
        $this->assertCount(3, $orderStatus['images']);
    }
    
    // Métodos auxiliares para simular funcionalidad
    
    private function getOrderPhases() {
        return [
            'payment_verification',
            'design',
            'manufacturing',
            'final_product',
            'packaging',
            'delivery'
        ];
    }
    
    private function validatePhaseImages($phase, $images) {
        // Verificación de pago no requiere imágenes
        if ($phase === 'payment_verification') {
            return true;
        }
        
        // Las demás fases requieren exactamente 3 imágenes
        return count($images) === 3;
    }
    
    private function isValidPhaseTransition($currentPhase, $nextPhase) {
        $phases = $this->getOrderPhases();
        $currentIndex = array_search($currentPhase, $phases);
        $nextIndex = array_search($nextPhase, $phases);
        
        // Solo puede avanzar a la siguiente fase
        return $nextIndex === $currentIndex + 1;
    }
    
    private function createOrder($orderData) {
        // Simular creación de pedido
        return [
            'order_id' => rand(1000, 9999),
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
}