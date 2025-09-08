<?php
/**
 * Controlador de Checkout - MODIFICADO con funcionalidad de datos recordados
 */

class CheckoutController {
    
    /**
     * Procesa el checkout con datos recordados
     */
    public function processCheckout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?controller=cart&action=view');
            return;
        }

        $database = new Database();
        $db = $database->getConnection();

        try {
            $db->beginTransaction();

            // 🔥 NUEVO: Manejar datos del cliente
            $customerData = $this->handleCustomerData($db);
            
            // 🔥 NUEVO: Manejar dirección
            $addressData = $this->handleAddressData($db, $customerData['user_id'] ?? null);
            
            // Procesar orden (lógica existente)
            $orderId = $this->createOrder($db, $customerData, $addressData);
            
            $db->commit();
            
            // Redirigir a confirmación
            redirect("index.php?controller=order&action=confirmation&order_id=" . $orderId);
            
        } catch (Exception $e) {
            $db->rollback();
            error_log("Error en checkout: " . $e->getMessage());
            setErrorMessage('Error procesando el pedido. Por favor, intenta nuevamente.');
            redirect('index.php?controller=cart&action=checkout');
        }
    }

    /**
     * 🔥 NUEVO: Maneja los datos del cliente (logueado o no)
     */
    private function handleCustomerData($db) {
        $customerName = sanitizeInput($_POST['customer_name'] ?? '');
        $customerPhone = sanitizeInput($_POST['customer_phone'] ?? '');
        $saveData = isset($_POST['save_data']) && $_POST['save_data'] === '1';
        
        $customerData = [
            'name' => $customerName,
            'phone' => $customerPhone,
            'user_id' => null
        ];

        if (isLoggedIn()) {
            // Usuario logueado: actualizar datos si han cambiado
            $customerData['user_id'] = $_SESSION['user_id'];
            $this->updateUserDataIfChanged($db, $_SESSION['user_id'], $customerName, $customerPhone);
            
        } elseif ($saveData) {
            // Usuario no logueado que quiere guardar datos: crear cuenta temporal o cookie
            $this->saveGuestCustomerData($customerName, $customerPhone);
        }

        return $customerData;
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
                
                logActivity('Actualización de Datos', "Datos de usuario actualizados desde checkout");
            }
        }
    }

    /**
     * 🔥 NUEVO: Guarda datos de cliente invitado (cookies)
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
     * 🔥 NUEVO: Maneja los datos de dirección
     */
    private function handleAddressData($db, $userId = null) {
        $savedAddressId = $_POST['saved_address_id'] ?? null;
        
        if ($savedAddressId && $savedAddressId !== 'new' && $userId) {
            // Usar dirección guardada
            return $this->getSavedAddressData($db, $savedAddressId, $userId);
        } else {
            // Usar dirección nueva
            $addressData = [
                'department' => sanitizeInput($_POST['department'] ?? ''),
                'municipality' => sanitizeInput($_POST['municipality'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];

            // Guardar nueva dirección si el usuario está logueado y lo solicita
            if ($userId && isset($_POST['save_address']) && $_POST['save_address'] === '1') {
                $this->saveNewAddress($db, $userId, $addressData);
            }

            return $addressData;
        }
    }

    /**
     * 🔥 NUEVO: Obtiene datos de dirección guardada
     */
    private function getSavedAddressData($db, $addressId, $userId) {
        $query = "SELECT department, municipality, address 
                  FROM user_addresses 
                  WHERE id = :address_id AND user_id = :user_id";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':address_id' => $addressId,
            ':user_id' => $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * 🔥 NUEVO: Guarda nueva dirección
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

        logActivity('Nueva Dirección', "Dirección guardada: {$alias}");
    }

    /**
     * 🔥 NUEVO: Obtiene datos de cliente invitado guardados
     */
    public static function getGuestCheckoutData() {
        if (!isset($_COOKIE['guest_checkout_data'])) {
            return null;
        }

        try {
            $data = json_decode(base64_decode($_COOKIE['guest_checkout_data']), true);
            
            // Verificar que los datos no sean muy antiguos (30 días)
            if (!isset($data['saved_at']) || (time() - $data['saved_at']) > (30 * 24 * 60 * 60)) {
                // Eliminar cookie expirada
                setcookie('guest_checkout_data', '', time() - 3600, '/');
                return null;
            }

            return $data;
        } catch (Exception $e) {
            // Si hay error decodificando, eliminar cookie
            setcookie('guest_checkout_data', '', time() - 3600, '/');
            return null;
        }
    }

    /**
     * Crea la orden (lógica existente con modificaciones menores)
     */
    private function createOrder($db, $customerData, $addressData) {
        // Obtener detalles del carrito
        $cartDetails = CartModel::getCartDetails();
        
        if (empty($cartDetails['items'])) {
            throw new Exception('El carrito está vacío');
        }

        // Crear orden principal
        $orderQuery = "INSERT INTO orders (
            customer_name, customer_phone, 
            department, municipality, address,
            user_id, subtotal, shipping_cost, total_amount, 
            status, created_at
        ) VALUES (
            :customer_name, :customer_phone,
            :department, :municipality, :address,
            :user_id, :subtotal, :shipping_cost, :total_amount,
            'pending', NOW()
        )";

        $stmt = $db->prepare($orderQuery);
        $stmt->execute([
            ':customer_name' => $customerData['name'],
            ':customer_phone' => $customerData['phone'],
            ':department' => $addressData['department'],
            ':municipality' => $addressData['municipality'],
            ':address' => $addressData['address'],
            ':user_id' => $customerData['user_id'],
            ':subtotal' => $cartDetails['totals']['subtotal_current'],
            ':shipping_cost' => $cartDetails['totals']['shipping_cost'],
            ':total_amount' => $cartDetails['totals']['final_total']
        ]);

        $orderId = $db->lastInsertId();

        // Insertar items de la orden
        $this->insertOrderItems($db, $orderId, $cartDetails['items']);

        // Limpiar carrito
        CartModel::clearCart();

        logActivity('Nueva Orden', "Orden #{$orderId} creada por {$customerData['name']}");

        return $orderId;
    }

    /**
     * Inserta los items de la orden
     */
    private function insertOrderItems($db, $orderId, $cartItems) {
        $itemQuery = "INSERT INTO order_items (
            order_id, product_id, quantity, price, 
            original_price, discount_amount, subtotal
        ) VALUES (
            :order_id, :product_id, :quantity, :price,
            :original_price, :discount_amount, :subtotal
        )";

        $stmt = $db->prepare($itemQuery);

        foreach ($cartItems as $item) {
            $stmt->execute([
                ':order_id' => $orderId,
                ':product_id' => $item['product_id'],
                ':quantity' => $item['quantity'],
                ':price' => $item['current_price'],
                ':original_price' => $item['original_price'],
                ':discount_amount' => $item['original_price'] - $item['current_price'],
                ':subtotal' => $item['subtotal']
            ]);
        }
    }
}

/**
 * 🔥 NUEVO: Clase para gestionar direcciones de usuario
 */
class UserAddressManager {
    
    /**
     * Obtiene todas las direcciones de un usuario
     */
    public static function getUserAddresses($userId) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM user_addresses 
                  WHERE user_id = :user_id 
                  ORDER BY is_default DESC, created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $userId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Establece una dirección como predeterminada
     */
    public static function setDefaultAddress($userId, $addressId) {
        $database = new Database();
        $db = $database->getConnection();
        
        try {
            $db->beginTransaction();
            
            // Quitar default de todas las direcciones del usuario
            $query1 = "UPDATE user_addresses SET is_default = 0 WHERE user_id = :user_id";
            $stmt1 = $db->prepare($query1);
            $stmt1->execute([':user_id' => $userId]);
            
            // Establecer la nueva dirección como default
            $query2 = "UPDATE user_addresses SET is_default = 1 
                       WHERE id = :address_id AND user_id = :user_id";
            $stmt2 = $db->prepare($query2);
            $stmt2->execute([
                ':address_id' => $addressId,
                ':user_id' => $userId
            ]);
            
            $db->commit();
            return true;
            
        } catch (Exception $e) {
            $db->rollback();
            error_log("Error estableciendo dirección por defecto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina una dirección
     */
    public static function deleteAddress($userId, $addressId) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "DELETE FROM user_addresses 
                  WHERE id = :address_id AND user_id = :user_id";
        
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':address_id' => $addressId,
            ':user_id' => $userId
        ]);
    }

    /**
     * Edita una dirección existente
     */
    public static function updateAddress($userId, $addressId, $addressData) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "UPDATE user_addresses SET 
                    alias = :alias,
                    department = :department,
                    municipality = :municipality,
                    address = :address,
                    updated_at = NOW()
                  WHERE id = :address_id AND user_id = :user_id";
        
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':alias' => $addressData['alias'],
            ':department' => $addressData['department'],
            ':municipality' => $addressData['municipality'],
            ':address' => $addressData['address'],
            ':address_id' => $addressId,
            ':user_id' => $userId
        ]);
    }
}

/**
 * 🔥 NUEVO: Helper para datos de checkout
 */
class CheckoutDataHelper {
    
    /**
     * Prepara datos para el checkout (usuario logueado + invitado)
     */
    public static function prepareCheckoutData() {
        $data = [
            'user_data' => null,
            'guest_data' => null,
            'saved_addresses' => []
        ];

        if (isLoggedIn()) {
            // Obtener datos de usuario logueado
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT first_name, last_name, phone, email FROM users WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $data['user_data'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Obtener direcciones guardadas
            $data['saved_addresses'] = UserAddressManager::getUserAddresses($_SESSION['user_id']);
            
        } else {
            // Obtener datos de invitado guardados
            $data['guest_data'] = CheckoutController::getGuestCheckoutData();
        }

        return $data;
    }
}
?>