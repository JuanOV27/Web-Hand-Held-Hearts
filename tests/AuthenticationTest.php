<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas para el sistema de autenticación
 */
class AuthenticationTest extends TestCase {
    
    protected function setUp(): void {
        // Limpiar sesión antes de cada prueba
        $_SESSION = [];
    }
    
    /**
     * Test: Usuario autenticado
     */
    public function testUserIsLoggedIn() {
        // Arrange
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = 'employee';
        
        // Act
        $isLogged = isLoggedIn();
        
        // Assert
        $this->assertTrue($isLogged, "El usuario debe estar autenticado");
    }
    
    /**
     * Test: Usuario NO autenticado
     */
    public function testUserIsNotLoggedIn() {
        // Arrange
        // Sesión vacía
        
        // Act
        $isLogged = isLoggedIn();
        
        // Assert
        $this->assertFalse($isLogged, "El usuario NO debe estar autenticado");
    }
    
    /**
     * Test: Verificar rol de empleado
     */
    public function testUserIsEmployee() {
        // Arrange
        $_SESSION['user_id'] = 1;
        $_SESSION['user_role'] = 'employee';
        
        // Act
        $isEmployee = isEmployee();
        
        // Assert
        $this->assertTrue($isEmployee, "Debe identificar correctamente al empleado");
    }
    
    /**
     * Test: Verificar rol de administrador
     */
    public function testUserIsAdmin() {
        // Arrange
        $_SESSION['user_id'] = 2;
        $_SESSION['user_role'] = 'admin';
        
        // Act
        $isAdmin = isAdmin();
        
        // Assert
        $this->assertTrue($isAdmin, "Debe identificar correctamente al admin");
    }
    
    /**
     * Test: Verificar rol de cliente
     */
    public function testUserIsClient() {
        // Arrange
        $_SESSION['user_id'] = 3;
        $_SESSION['user_role'] = 'client';
        
        // Act
        $isClient = isClient();
        
        // Assert
        $this->assertTrue($isClient, "Debe identificar correctamente al cliente");
    }
    
    /**
     * Test: Obtener ID del usuario
     */
    public function testGetUserId() {
        // Arrange
        $_SESSION['user_id'] = 42;
        
        // Act
        $userId = getUserId();
        
        // Assert
        $this->assertEquals(42, $userId, "Debe retornar el ID correcto");
    }
    
    /**
     * Test: getUserId retorna null si no hay sesión
     */
    public function testGetUserIdReturnsNullWhenNotLoggedIn() {
        // Arrange
        // Sesión vacía
        
        // Act
        $userId = getUserId();
        
        // Assert
        $this->assertNull($userId, "Debe retornar null si no hay usuario");
    }
}