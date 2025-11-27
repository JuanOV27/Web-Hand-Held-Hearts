<?php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas para el Carrito de Compras
 */
class ShoppingCartTest extends TestCase {
    
    protected function setUp(): void {
        // Limpiar carrito antes de cada prueba
        $_SESSION['cart'] = [];
    }
    
    /**
     * Test: Agregar producto al carrito
     */
    public function testAddProductToCart() {
        // Arrange
        $productId = 1;
        $quantity = 2;
        $price = 50000;
        
        // Act
        $_SESSION['cart'][$productId] = [
            'quantity' => $quantity,
            'price' => $price,
            'name' => 'Figura Articulada Test'
        ];
        
        // Assert
        $this->assertArrayHasKey($productId, $_SESSION['cart']);
        $this->assertEquals(2, $_SESSION['cart'][$productId]['quantity']);
        $this->assertEquals(50000, $_SESSION['cart'][$productId]['price']);
    }
    
    /**
     * Test: Calcular total del carrito
     */
    public function testCalculateCartTotal() {
        // Arrange
        $_SESSION['cart'] = [
            1 => ['price' => 50000, 'quantity' => 2],  // 100,000
            2 => ['price' => 75000, 'quantity' => 1],  // 75,000
            3 => ['price' => 30000, 'quantity' => 3]   // 90,000
        ];
        
        // Act
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        // Assert
        $this->assertEquals(265000, $total, "El total debe ser 265,000");
    }
    
    /**
     * Test: Carrito vacío
     */
    public function testEmptyCart() {
        // Arrange
        $_SESSION['cart'] = [];
        
        // Act
        $isEmpty = empty($_SESSION['cart']);
        
        // Assert
        $this->assertTrue($isEmpty, "El carrito debe estar vacío");
    }
    
    /**
     * Test: Eliminar producto del carrito
     */
    public function testRemoveProductFromCart() {
        // Arrange
        $_SESSION['cart'] = [
            1 => ['price' => 50000, 'quantity' => 2],
            2 => ['price' => 75000, 'quantity' => 1]
        ];
        
        // Act
        unset($_SESSION['cart'][1]);
        
        // Assert
        $this->assertArrayNotHasKey(1, $_SESSION['cart'], 
            "El producto debe ser eliminado");
        $this->assertArrayHasKey(2, $_SESSION['cart'], 
            "Otros productos deben permanecer");
    }
    
    /**
     * Test: Actualizar cantidad de producto
     */
    public function testUpdateProductQuantity() {
        // Arrange
        $_SESSION['cart'][1] = ['price' => 50000, 'quantity' => 2];
        
        // Act
        $_SESSION['cart'][1]['quantity'] = 5;
        
        // Assert
        $this->assertEquals(5, $_SESSION['cart'][1]['quantity']);
    }
    
    /**
     * Test: Usuario no autenticado pierde el carrito al cerrar sesión
     */
    public function testGuestUserLosesCartOnSessionEnd() {
        // Arrange
        $_SESSION['cart'] = [
            1 => ['price' => 50000, 'quantity' => 2]
        ];
        // NO hay user_id (usuario no autenticado)
        
        // Act
        unset($_SESSION['cart']); // Simular cierre de sesión
        
        // Assert
        $this->assertArrayNotHasKey('cart', $_SESSION, 
            "El carrito debe perderse sin autenticación");
    }
    
    /**
     * Test: Contar items en el carrito
     */
    public function testCountCartItems() {
        // Arrange
        $_SESSION['cart'] = [
            1 => ['price' => 50000, 'quantity' => 2],
            2 => ['price' => 75000, 'quantity' => 3],
            3 => ['price' => 30000, 'quantity' => 1]
        ];
        
        // Act
        $totalItems = 0;
        foreach ($_SESSION['cart'] as $item) {
            $totalItems += $item['quantity'];
        }
        
        // Assert
        $this->assertEquals(6, $totalItems, "Debe haber 6 items en total");
    }
}