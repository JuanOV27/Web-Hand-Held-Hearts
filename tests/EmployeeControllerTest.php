<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas para EmployeeController
 */
class EmployeeControllerTest extends TestCase {
    
    private $controller;
    
    protected function setUp(): void {
        // Se ejecuta antes de cada prueba
        $this->controller = new EmployeeController();
        
        // Simular sesión de empleado
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = 'employee';
    }
    
    protected function tearDown(): void {
        // Se ejecuta después de cada prueba
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
    }
    
    /**
     * Test: Verificar que el empleado puede acceder al dashboard
     */
    public function testEmployeeCanAccessDashboard() {
        // Arrange (Preparar)
        $_SESSION['user_role'] = 'employee';
        
        // Act (Actuar)
        ob_start();
        $this->controller->dashboard();
        $output = ob_get_clean();
        
        // Assert (Verificar)
        $this->assertNotEmpty($output, "El dashboard debe mostrar contenido");
        $this->assertStringContainsString('dashboard', $output);
    }
    
    /**
     * Test: Un usuario sin autenticar no puede acceder
     */
    public function testUnauthenticatedUserCannotAccessDashboard() {
        // Arrange
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
        
        // Act
        ob_start();
        $this->controller->dashboard();
        $output = ob_get_clean();
        
        // Assert
        $this->assertStringContainsString('login', $output, 
            "Debe redirigir al login");
    }
    
    /**
     * Test: Asignar un pedido correctamente
     */
    public function testAssignOrderSuccessfully() {
        // Arrange
        $_POST['order_id'] = 101;
        $_SESSION['user_id'] = 1;
        
        // Act
        ob_start();
        $this->controller->assignOrder();
        $output = ob_get_clean();
        
        // Assert
        $this->assertNotEmpty($_SESSION['success_message'], 
            "Debe mostrar mensaje de éxito");
    }
    
    /**
     * Test: Filtrar pedidos por estado
     */
    public function testFilterOrdersByStatus() {
        // Arrange
        $_GET['status'] = 'pending';
        
        // Act
        ob_start();
        $this->controller->manageOrders();
        $output = ob_get_clean();
        
        // Assert
        $this->assertStringContainsString('pending', $output);
    }
}