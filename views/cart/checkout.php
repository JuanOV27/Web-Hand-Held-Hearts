<?php
/**
 * Vista del proceso de checkout - MODIFICADO con selects conectados
 */

// Incluir helper de ubicaciones
require_once UTILS_PATH . 'location_helper.php';

// 🔥 NUEVO: Incluir helpers de checkout
require_once CONTROLLERS_PATH . 'CheckoutController.php';

if (!isset($cartDetails)) {
    redirect('index.php?controller=cart&action=view');
    return;
}

$isEmpty = empty($cartDetails['items']);
if ($isEmpty) {
    redirect('index.php?controller=cart&action=view');
    return;
}

// Obtener departamentos para el select
$departments = LocationHelper::getDepartments();

// 🔥 NUEVO: Preparar datos de checkout (usuarios logueados + invitados)
$checkoutData = CheckoutDataHelper::prepareCheckoutData();
$userData = $checkoutData['user_data'] ?? null;
$guestData = $checkoutData['guest_data'] ?? null;
$savedAddresses = $checkoutData['saved_addresses'] ?? [];

// Preparar valores por defecto para los campos
$defaultName = '';
$defaultPhone = '';
$defaultDepartment = '';
$defaultMunicipality = '';
$defaultAddress = '';

if ($userData) {
    // Usuario logueado
    $defaultName = trim(($userData['first_name'] ?? '') . ' ' . ($userData['last_name'] ?? ''));
    $defaultPhone = $userData['phone'] ?? '';

    // Si tiene una dirección por defecto, usar esos datos
    $defaultAddressArray = array_filter($savedAddresses, fn($addr) => $addr['is_default'] == 1);
    if (!empty($defaultAddressArray)) {
        $defaultAddressData = array_values($defaultAddressArray)[0];
        $defaultDepartment = $defaultAddressData['department'] ?? '';
        $defaultMunicipality = $defaultAddressData['municipality'] ?? '';
        $defaultAddress = $defaultAddressData['address'] ?? '';
    }
} elseif ($guestData) {
    // Usuario invitado con datos guardados
    $defaultName = $guestData['name'] ?? '';
    $defaultPhone = $guestData['phone'] ?? '';
}
?>

<!-- CSS específico para checkout -->
<style>
.checkout-container {
    max-width: 1200px;
    margin: 2rem auto;
    padding: 0 1rem;
}

.checkout-header {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    padding: 2rem;
    border-radius: 15px 15px 0 0;
    text-align: center;
}

.checkout-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.checkout-steps {
    display: flex;
    justify-content: center;
    gap: 2rem;
    margin-top: 1rem;
}

.step {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    opacity: 0.7;
}

.step.active {
    opacity: 1;
    font-weight: 600;
}

.step-number {
    background: rgba(255, 255, 255, 0.3);
    width: 25px;
    height: 25px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
}

.step.active .step-number {
    background: white;
    color: #38a169;
}

.checkout-content {
    background: white;
    border-radius: 0 0 15px 15px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 0;
}

.checkout-form-section {
    padding: 2rem;
    background: #f8fafc;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #4a5568;
    margin-bottom: 0.5rem;
}

.form-label.required::after {
    content: " *";
    color: #e53e3e;
}

.form-input, .form-select {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
    background: white;
}

.form-input:focus, .form-select:focus {
    outline: none;
    border-color: #9b4dca;
    box-shadow: 0 0 0 3px rgba(155, 77, 202, 0.1);
}

.form-input.error, .form-select.error {
    border-color: #e53e3e;
    box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.1);
}

.form-select {
    cursor: pointer;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1rem;
    padding-right: 3rem;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
}

.form-select:disabled {
    background-color: #f7fafc;
    color: #a0aec0;
    cursor: not-allowed;
    border-color: #e2e8f0;
}

.select-loading {
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg width='24' height='24' viewBox='0 0 24 24' xmlns='http://www.w3.org/2000/svg'%3e%3cstyle%3e.spinner_V8m1%7btransform-origin:center;animation:spinner_zKoa 2s linear infinite%7d.spinner_V8m1 circle%7bstroke-linecap:round;animation:spinner_YpZS 1.5s ease-in-out infinite%7d@keyframes spinner_zKoa%7b100%25%7btransform:rotate(360deg)%7d%7d@keyframes spinner_YpZS%7b0%25%7bstroke-dasharray:0 150;stroke-dashoffset:0%7d47.5%25%7bstroke-dasharray:42 150;stroke-dashoffset:-16%7d95%25,100%25%7bstroke-dasharray:42 150;stroke-dashoffset:-59%7d%7d%3c/style%3e%3cg class='spinner_V8m1'%3e%3ccircle cx='12' cy='12' r='9.5' fill='none' stroke='%239b4dca' stroke-width='3'%3e%3c/circle%3e%3c/g%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important;
    background-position: right 1rem center !important;
    background-size: 1rem !important;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-textarea {
    min-height: 100px;
    resize: vertical;
}

.file-upload-section {
    background: linear-gradient(135deg, #fffaf0 0%, #feebc8 100%);
    border: 2px dashed #f6ad55;
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    margin: 2rem 0;
    transition: all 0.3s ease;
}

.file-upload-section:hover {
    border-color: #ed8936;
    background: linear-gradient(135deg, #fff5f0 0%, #fed7c3 100%);
}

.file-upload-icon {
    font-size: 3rem;
    color: #ed8936;
    margin-bottom: 1rem;
}

.file-upload-title {
    font-size: 1.3rem;
    font-weight: 600;
    color: #c05621;
    margin-bottom: 0.5rem;
}

.file-upload-text {
    color: #9c4221;
    margin-bottom: 1rem;
    line-height: 1.5;
}

.file-input-wrapper {
    position: relative;
    display: inline-block;
}

.file-input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.file-input-btn {
    background: linear-gradient(135deg, #ed8936 0%, #c05621 100%);
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: transform 0.3s ease;
    display: inline-block;
}

.file-input-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(237, 137, 54, 0.3);
}

.file-preview {
    margin-top: 1rem;
    padding: 1rem;
    background: white;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.preview-image {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.payment-info {
    background: linear-gradient(135deg, #e6fffa 0%, #b2f5ea 100%);
    border: 1px solid #81e6d9;
    border-radius: 12px;
    padding: 1.5rem;
    margin: 1.5rem 0;
}

.payment-title {
    font-weight: 600;
    color: #234e52;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.qr-container {
    text-align: center;
    margin: 1rem 0;
}

.qr-code {
    max-width: 200px;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.payment-instructions {
    color: #2d5a5a;
    line-height: 1.6;
    font-size: 0.9rem;
}

.order-summary {
    padding: 2rem;
    background: white;
    border-left: 1px solid #e2e8f0;
}

.summary-item {
    display: flex;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #f1f5f9;
}

.summary-item:last-child {
    border-bottom: none;
}

.summary-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
}

.summary-image-placeholder {
    width: 60px;
    height: 60px;
    background: #f1f5f9;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    flex-shrink: 0;
}

.summary-details h4 {
    font-size: 0.9rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 0.3rem;
    line-height: 1.3;
}

.summary-meta {
    font-size: 0.8rem;
    color: #718096;
    margin-bottom: 0.3rem;
}

.summary-price {
    font-weight: 600;
    color: #27ae60;
}

.summary-totals {
    border-top: 2px solid #e2e8f0;
    padding-top: 1.5rem;
    margin-top: 1.5rem;
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
}

.total-row:last-child {
    margin-bottom: 0;
    padding-top: 0.75rem;
    border-top: 1px solid #e2e8f0;
    font-size: 1.2rem;
    font-weight: 700;
}

.total-label {
    color: #4a5568;
}

.total-value {
    font-weight: 600;
    color: #2d3748;
}

.savings-text {
    color: #38a169;
}

.checkout-actions {
    background: #f8fafc;
    padding: 2rem;
    border-top: 1px solid #e2e8f0;
    display: flex;
    gap: 1rem;
    justify-content: space-between;
    align-items: center;
}

.btn-back {
    background: #f7fafc;
    border: 2px solid #e2e8f0;
    color: #4a5568;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-back:hover {
    border-color: #9b4dca;
    color: #9b4dca;
}

.btn-submit {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    min-width: 200px;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
}

.btn-submit:disabled {
    background: #cbd5e0;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.data-usage-info {
    background: linear-gradient(135deg, #f0f4ff 0%, #dbeafe 100%);
    border: 1px solid #93c5fd;
    border-radius: 8px;
    padding: 1rem;
    margin: 1rem 0;
    font-size: 0.85rem;
    color: #1e40af;
    line-height: 1.5;
}

.location-help {
    background: linear-gradient(135deg, #f0fff4 0%, #dcfce7 100%);
    border: 1px solid #86efac;
    border-radius: 8px;
    padding: 1rem;
    margin: 0.5rem 0;
    font-size: 0.85rem;
    color: #166534;
    line-height: 1.4;
}

.location-help strong {
    color: #15803d;
}

/* 🔥 NUEVO: Estilos para direcciones guardadas */
.saved-addresses-section {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
    border: 1px solid #7dd3fc;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.saved-addresses-title {
    font-weight: 600;
    color: #0369a1;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.address-option {
    background: white;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 0.75rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: start;
    gap: 0.75rem;
}

.address-option:hover {
    border-color: #9b4dca;
    box-shadow: 0 2px 8px rgba(155, 77, 202, 0.1);
}

.address-option.selected {
    border-color: #9b4dca;
    background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);
}

.address-option input[type="radio"] {
    margin-top: 0.25rem;
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.address-details {
    flex: 1;
}

.address-alias {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 0.25rem;
}

.address-text {
    color: #4a5568;
    font-size: 0.9rem;
    line-height: 1.4;
}

.address-default-badge {
    display: inline-block;
    background: #38a169;
    color: white;
    padding: 0.15rem 0.5rem;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 600;
    margin-left: 0.5rem;
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);
    border: 1px solid #fde047;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 1rem;
}

.checkbox-group input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.checkbox-group label {
    margin: 0;
    cursor: pointer;
    color: #713f12;
    font-weight: 500;
}

/* Responsive */
@media (max-width: 768px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
    
    .order-summary {
        border-left: none;
        border-top: 1px solid #e2e8f0;
    }
    
    .checkout-steps {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .checkout-actions {
        flex-direction: column;
        gap: 1rem;
    }
    
    .btn-back,
    .btn-submit {
        width: 100%;
        text-align: center;
    }
}
</style>

<?php
// Verificar si es compra directa
$isBuyNow = isset($_SESSION['buy_now_data']);
$checkoutTitle = $isBuyNow ? 'Compra Directa' : 'Finalizar Compra';
$checkoutIcon = $isBuyNow ? '⚡' : '🛒';
?>

<div class="checkout-container">
    <div class="checkout-header">
        <h1 class="checkout-title"><?= $checkoutIcon ?> <?= $checkoutTitle ?></h1>
        <div class="checkout-steps">
            <div class="step active">
                <span class="step-number">1</span>
                <span>Información</span>
            </div>
            <div class="step active">
                <span class="step-number">2</span>
                <span>Pago</span>
            </div>
            <div class="step">
                <span class="step-number">3</span>
                <span>Confirmación</span>
            </div>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" id="checkout-form">
        <div class="checkout-content">
            <div class="checkout-grid">
                <!-- Formulario -->
                <div class="checkout-form-section">
                    <!-- Información de contacto -->
                    <div class="section-title">
                        <i class="fas fa-user"></i>
                        Información de Contacto
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_name" class="form-label required">Nombre Completo</label>
                            <input type="text" id="customer_name" name="customer_name" class="form-input"
                                   placeholder="Ingrese su nombre completo"
                                   value="<?= htmlspecialchars($defaultName) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="customer_phone" class="form-label required">Teléfono</label>
                            <input type="tel" id="customer_phone" name="customer_phone" class="form-input"
                                   placeholder="Ej: 300 123 4567"
                                   value="<?= htmlspecialchars($defaultPhone) ?>" required>
                        </div>
                    </div>

                    <?php if (!isLoggedIn()): ?>
                        <!-- Checkbox para guardar datos (solo invitados) -->
                        <div class="checkbox-group">
                            <input type="checkbox" id="save_data" name="save_data" value="1">
                            <label for="save_data">
                                <i class="fas fa-bookmark"></i> Recordar mis datos para futuras compras
                            </label>
                        </div>
                    <?php endif; ?>

                    <!-- Información de envío -->
                    <div class="section-title" style="margin-top: 2rem;">
                        <i class="fas fa-shipping-fast"></i>
                        Información de Envío
                    </div>

                    <?php if (!empty($savedAddresses)): ?>
                        <!-- Selector de direcciones guardadas para usuarios logueados -->
                        <div class="saved-addresses-section">
                            <div class="saved-addresses-title">
                                <i class="fas fa-map-marked-alt"></i>
                                Mis Direcciones Guardadas
                            </div>

                            <?php foreach ($savedAddresses as $address): ?>
                                <label class="address-option" for="address_<?= $address['id'] ?>">
                                    <input type="radio"
                                           id="address_<?= $address['id'] ?>"
                                           name="saved_address_id"
                                           value="<?= $address['id'] ?>"
                                           data-department="<?= htmlspecialchars($address['department']) ?>"
                                           data-municipality="<?= htmlspecialchars($address['municipality']) ?>"
                                           data-address="<?= htmlspecialchars($address['address']) ?>"
                                           <?= $address['is_default'] == 1 ? 'checked' : '' ?>>
                                    <div class="address-details">
                                        <div class="address-alias">
                                            <?= htmlspecialchars($address['alias']) ?>
                                            <?php if ($address['is_default'] == 1): ?>
                                                <span class="address-default-badge">Predeterminada</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="address-text">
                                            <?= htmlspecialchars($address['address']) ?><br>
                                            <?= htmlspecialchars($address['municipality']) ?>, <?= htmlspecialchars($address['department']) ?>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>

                            <label class="address-option" for="address_new">
                                <input type="radio" id="address_new" name="saved_address_id" value="new">
                                <div class="address-details">
                                    <div class="address-alias">
                                        <i class="fas fa-plus-circle"></i> Usar una nueva dirección
                                    </div>
                                    <div class="address-text">
                                        Ingresa una dirección diferente para este pedido
                                    </div>
                                </div>
                            </label>
                        </div>
                    <?php endif; ?>

                    <!-- 🔥 NUEVO: Selects conectados para departamento y municipio -->
                    <div class="form-row" id="address-fields">
                        <div class="form-group">
                            <label for="department" class="form-label required">Departamento</label>
                            <select id="department" name="department" class="form-select" required>
                                <option value="">Seleccione un departamento</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"
                                            <?= $defaultDepartment === $dept ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="municipality" class="form-label required">Municipio</label>
                            <select id="municipality" name="municipality" class="form-select" required
                                    <?= empty($defaultDepartment) ? 'disabled' : '' ?>>
                                <option value="">Primero seleccione un departamento</option>
                            </select>
                        </div>
                    </div>

                    <!-- Ayuda para ubicación -->
                    <div class="location-help">
                        <strong>💡 Ayuda:</strong> Primero selecciona tu departamento y luego aparecerán los municipios disponibles. 
                        Si no encuentras tu ubicación, contáctanos por WhatsApp.
                    </div>

                    <div class="form-group">
                        <label for="shipping_address" class="form-label required">Dirección de Envío</label>
                        <textarea id="shipping_address" name="shipping_address" class="form-input form-textarea"
                                  placeholder="Ingrese su dirección completa de envío (calle, número, barrio, referencias)"
                                  required><?= htmlspecialchars($defaultAddress) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="postal_code" class="form-label">Código Postal</label>
                        <input type="text" id="postal_code" name="postal_code" class="form-input"
                               placeholder="Código postal (opcional)">
                    </div>

                    <?php if (isLoggedIn() && empty($savedAddresses)): ?>
                        <!-- Checkbox para guardar dirección (usuarios logueados sin direcciones) -->
                        <div class="checkbox-group">
                            <input type="checkbox" id="save_address" name="save_address" value="1" checked>
                            <label for="save_address">
                                <i class="fas fa-save"></i> Guardar esta dirección para futuras compras
                            </label>
                        </div>
                    <?php elseif (isLoggedIn()): ?>
                        <!-- Checkbox para guardar dirección nueva (usuarios logueados con direcciones) -->
                        <div class="checkbox-group" id="save-address-group" style="display: none;">
                            <input type="checkbox" id="save_address" name="save_address" value="1">
                            <label for="save_address">
                                <i class="fas fa-save"></i> Guardar esta dirección para futuras compras
                            </label>
                        </div>
                    <?php endif; ?>

                    <!-- Información de uso de datos -->
                    <div class="data-usage-info">
                        <strong>¿Por qué pedimos estos datos?</strong><br>
                        Recolectamos esta información para evitar fallos en la entrega del producto y mantener contacto directo en caso de cambios. Los datos son tratados con total confidencialidad según nuestra política de privacidad.
                    </div>

                    <!-- Método de pago -->
                    <div class="section-title" style="margin-top: 2rem;">
                        <i class="fas fa-credit-card"></i>
                        Método de Pago
                    </div>

                    <div class="payment-info">
                        <div class="payment-title">
                            <i class="fas fa-qrcode"></i>
                            Pago por Nequi - QR
                        </div>
                        <div class="qr-container">
                            <img src="public/images/nequi-qr.png" alt="Código QR Nequi" class="qr-code" 
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <div style="display: none; padding: 2rem; background: #f1f5f9; border-radius: 8px;">
                                QR no disponible - Contactar por WhatsApp
                            </div>
                        </div>
                        <div class="payment-instructions">
                            <strong>Instrucciones de pago:</strong><br>
                            1. Escanea el código QR con tu app Nequi<br>
                            2. Ingresa el monto total: <strong>$<?= number_format($cartDetails['totals']['final_total'], 0) ?></strong><br>
                            3. Completa el pago<br>
                            4. Toma captura de pantalla del comprobante<br>
                            5. Sube la imagen del comprobante abajo
                        </div>
                    </div>

                    <!-- Subida de comprobante -->
                    <div class="section-title" style="margin-top: 2rem;">
                        <i class="fas fa-receipt"></i>
                        Comprobante de Pago
                    </div>

                    <div class="file-upload-section" id="file-upload-section">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="file-upload-title">Subir Comprobante de Pago</div>
                        <div class="file-upload-text">
                            Sube una imagen clara de tu comprobante de pago.<br>
                            Formatos aceptados: JPG, PNG, GIF, WebP (máximo 5MB)
                        </div>
                        <div class="file-input-wrapper">
                            <input type="file" id="payment_proof" name="payment_proof" class="file-input" 
                                   accept="image/jpeg,image/png,image/gif,image/webp" required>
                            <label for="payment_proof" class="file-input-btn">
                                <i class="fas fa-upload"></i> Seleccionar Archivo
                            </label>
                        </div>
                        <div id="file-preview" class="file-preview" style="display: none;">
                            <strong>Archivo seleccionado:</strong>
                            <div id="preview-content"></div>
                        </div>
                    </div>
                </div>

                <!-- Resumen del pedido -->
                <div class="order-summary">
                    <div class="section-title">
                        <i class="fas fa-receipt"></i>
                        Resumen del Pedido
                    </div>

                    <!-- Items -->
                    <?php foreach ($cartDetails['items'] as $item): ?>
                        <div class="summary-item">
                            <?php if (!empty($item['primary_image'])): ?>
                                <img src="<?= htmlspecialchars($item['primary_image']) ?>" 
                                     alt="<?= htmlspecialchars($item['name']) ?>"
                                     class="summary-image">
                            <?php else: ?>
                                <div class="summary-image-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="summary-details">
                                <h4><?= htmlspecialchars($item['name']) ?></h4>
                                <div class="summary-meta">
                                    <?= htmlspecialchars($item['category_name']) ?>
                                    • Cantidad: <?= $item['cart_quantity'] ?>
                                    <?php if ($item['current_discount'] > 0): ?>
                                        • <span style="color: #38a169;">-<?= $item['current_discount'] ?>% OFF</span>
                                    <?php endif; ?>
                                </div>
                                <div class="summary-price">
                                    $<?= number_format($item['line_total_current'], 0) ?>
                                    <?php if ($item['current_discount'] > 0): ?>
                                        <small style="text-decoration: line-through; color: #a0aec0;">
                                            $<?= number_format($item['line_total_original'], 0) ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Totales -->
                    <div class="summary-totals">
                        <div class="total-row">
                            <span class="total-label">Subtotal:</span>
                            <span class="total-value">$<?= number_format($cartDetails['totals']['subtotal_current'], 0) ?></span>
                        </div>

                        <?php if ($cartDetails['totals']['total_discount'] > 0): ?>
                            <div class="total-row">
                                <span class="total-label">Descuentos:</span>
                                <span class="total-value savings-text">-$<?= number_format($cartDetails['totals']['total_discount'], 0) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="total-row">
                            <span class="total-label">Envío:</span>
                            <span class="total-value">
                                <?php if ($cartDetails['totals']['shipping_cost'] > 0): ?>
                                    $<?= number_format($cartDetails['totals']['shipping_cost'], 0) ?>
                                <?php else: ?>
                                    <span class="savings-text">¡Gratis!</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="total-row">
                            <span class="total-label">Total:</span>
                            <span class="total-value">$<?= number_format($cartDetails['totals']['final_total'], 0) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones -->
            <div class="checkout-actions">
                <a href="index.php?controller=cart&action=view" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Carrito
                </a>
                <button type="submit" class="btn-submit" id="submit-btn">
                    <i class="fas fa-check"></i> Completar Pedido
                </button>
            </div>
        </div>
    </form>
</div>

<!-- 🔥 JavaScript mejorado con funcionalidad de selects conectados -->
<script>
// 🔥 NUEVO: Configuración global
const LOCATION_CONFIG = {
    endpointUrl: 'get_municipalities.php',
    loadingText: 'Cargando municipios...',
    errorText: 'Error al cargar municipios',
    noMunicipalitiesText: 'No hay municipios disponibles'
};

// 🔥 NUEVO: Clase para manejar selects de ubicación
class LocationSelector {
    constructor(departmentSelect, municipalitySelect) {
        this.departmentSelect = departmentSelect;
        this.municipalitySelect = municipalitySelect;
        this.isLoading = false;
        
        this.init();
    }
    
    init() {
        this.departmentSelect.addEventListener('change', (e) => {
            this.handleDepartmentChange(e.target.value);
        });
    }
    
    async handleDepartmentChange(department) {
        if (!department) {
            this.resetMunicipalitySelect();
            return;
        }
        
        if (this.isLoading) return;
        
        try {
            this.setLoadingState(true);
            const municipalities = await this.fetchMunicipalities(department);
            this.populateMunicipalities(municipalities);
        } catch (error) {
            console.error('Error loading municipalities:', error);
            this.showError();
        } finally {
            this.setLoadingState(false);
        }
    }
    
    async fetchMunicipalities(department) {
        const response = await fetch(LOCATION_CONFIG.endpointUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ department: department })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Error desconocido');
        }
        
        return data.municipalities || [];
    }
    
    populateMunicipalities(municipalities) {
        this.municipalitySelect.innerHTML = '<option value="">Seleccione un municipio</option>';
        
        if (municipalities.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = LOCATION_CONFIG.noMunicipalitiesText;
            option.disabled = true;
            this.municipalitySelect.appendChild(option);
        } else {
            municipalities.forEach(municipality => {
                const option = document.createElement('option');
                option.value = municipality;
                option.textContent = municipality;
                this.municipalitySelect.appendChild(option);
            });
        }
        
        this.municipalitySelect.disabled = false;
        this.municipalitySelect.classList.remove('error');
    }
    
    resetMunicipalitySelect() {
        this.municipalitySelect.innerHTML = '<option value="">Primero seleccione un departamento</option>';
        this.municipalitySelect.disabled = true;
        this.municipalitySelect.value = '';
        this.municipalitySelect.classList.remove('error');
    }
    
    showError() {
        this.municipalitySelect.innerHTML = `<option value="">${LOCATION_CONFIG.errorText}</option>`;
        this.municipalitySelect.disabled = true;
    }
    
    setLoadingState(isLoading) {
        this.isLoading = isLoading;
        
        if (isLoading) {
            this.municipalitySelect.innerHTML = `<option value="">${LOCATION_CONFIG.loadingText}</option>`;
            this.municipalitySelect.disabled = true;
            this.municipalitySelect.classList.add('select-loading');
        } else {
            this.municipalitySelect.classList.remove('select-loading');
        }
    }
}

// 🔥 NUEVO: Clase para manejar direcciones guardadas
class SavedAddressHandler {
    constructor() {
        this.addressRadios = document.querySelectorAll('input[name="saved_address_id"]');
        this.departmentSelect = document.getElementById('department');
        this.municipalitySelect = document.getElementById('municipality');
        this.addressTextarea = document.getElementById('shipping_address');
        this.saveAddressGroup = document.getElementById('save-address-group');
        this.addressFields = document.getElementById('address-fields');

        this.init();
    }

    init() {
        this.addressRadios.forEach(radio => {
            radio.addEventListener('change', (e) => this.handleAddressChange(e.target));

            // Marcar la opción seleccionada visualmente
            radio.closest('.address-option').addEventListener('click', function() {
                document.querySelectorAll('.address-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
            });
        });

        // Si hay una dirección por defecto seleccionada, cargarla
        const defaultSelected = document.querySelector('input[name="saved_address_id"]:checked');
        if (defaultSelected) {
            defaultSelected.closest('.address-option').classList.add('selected');
            this.handleAddressChange(defaultSelected);
        }
    }

    async handleAddressChange(radio) {
        if (radio.value === 'new') {
            // Nueva dirección: habilitar campos y mostrar checkbox de guardar
            this.enableAddressFields();
            this.clearAddressFields();
            if (this.saveAddressGroup) {
                this.saveAddressGroup.style.display = 'flex';
            }
        } else {
            // Dirección guardada: llenar campos y ocultar checkbox
            const department = radio.dataset.department;
            const municipality = radio.dataset.municipality;
            const address = radio.dataset.address;

            await this.fillAddressFields(department, municipality, address);

            if (this.saveAddressGroup) {
                this.saveAddressGroup.style.display = 'none';
            }
        }
    }

    enableAddressFields() {
        if (this.addressFields) {
            this.addressFields.style.opacity = '1';
            this.addressFields.style.pointerEvents = 'auto';
        }
        this.departmentSelect.disabled = false;
        this.addressTextarea.disabled = false;
        this.addressTextarea.required = true;
    }

    clearAddressFields() {
        this.departmentSelect.value = '';
        this.municipalitySelect.value = '';
        this.municipalitySelect.disabled = true;
        this.municipalitySelect.innerHTML = '<option value="">Primero seleccione un departamento</option>';
        this.addressTextarea.value = '';
    }

    async fillAddressFields(department, municipality, address) {
        // Llenar departamento
        this.departmentSelect.value = department;

        // Cargar municipios para ese departamento
        if (window.locationSelector) {
            await window.locationSelector.handleDepartmentChange(department);

            // Esperar un poco para asegurar que los municipios se cargaron
            setTimeout(() => {
                this.municipalitySelect.value = municipality;
            }, 300);
        }

        // Llenar dirección
        this.addressTextarea.value = address;
    }
}

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // 🔥 NUEVO: Inicializar selector de ubicación
    const departmentSelect = document.getElementById('department');
    const municipalitySelect = document.getElementById('municipality');

    if (departmentSelect && municipalitySelect) {
        window.locationSelector = new LocationSelector(departmentSelect, municipalitySelect);

        // 🔥 NUEVO: Si hay un municipio por defecto, cargarlo
        <?php if (!empty($defaultDepartment) && !empty($defaultMunicipality)): ?>
            setTimeout(async () => {
                await window.locationSelector.handleDepartmentChange('<?= addslashes($defaultDepartment) ?>');
                setTimeout(() => {
                    municipalitySelect.value = '<?= addslashes($defaultMunicipality) ?>';
                }, 300);
            }, 100);
        <?php endif; ?>
    }

    // 🔥 NUEVO: Inicializar manejador de direcciones guardadas
    if (document.querySelector('input[name="saved_address_id"]')) {
        new SavedAddressHandler();
    }
    
    // Preview del archivo seleccionado
    document.getElementById('payment_proof').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const preview = document.getElementById('file-preview');
        const content = document.getElementById('preview-content');
        
        if (file) {
            preview.style.display = 'block';
            
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.className = 'preview-image';
                img.onload = () => URL.revokeObjectURL(img.src);
                
                content.innerHTML = `
                    <div style="margin-top: 0.5rem;">
                        <div><strong>${file.name}</strong> (${(file.size / 1024 / 1024).toFixed(2)} MB)</div>
                    </div>
                `;
                content.appendChild(img);
            } else {
                content.innerHTML = `
                    <div style="margin-top: 0.5rem;">
                        <div><strong>${file.name}</strong> (${(file.size / 1024 / 1024).toFixed(2)} MB)</div>
                        <div style="color: #718096;">Formato no soportado para vista previa</div>
                    </div>
                `;
            }
            
            // Cambiar estilo del área de subida
            const uploadSection = document.getElementById('file-upload-section');
            uploadSection.style.borderColor = '#38a169';
            uploadSection.style.background = 'linear-gradient(135deg, #f0fff4 0%, #c6f6d5 100%)';
        } else {
            preview.style.display = 'none';
        }
    });

    // 🔥 MEJORADO: Validación del formulario
    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('submit-btn');
        
        // Verificar que se haya seleccionado departamento y municipio
        const department = document.getElementById('department').value;
        const municipality = document.getElementById('municipality').value;
        
        if (!department) {
            e.preventDefault();
            alert('Por favor, selecciona un departamento.');
            document.getElementById('department').focus();
            return;
        }
        
        if (!municipality) {
            e.preventDefault();
            alert('Por favor, selecciona un municipio.');
            document.getElementById('municipality').focus();
            return;
        }
        
        // Verificar que se haya subido el comprobante
        const paymentProof = document.getElementById('payment_proof');
        if (!paymentProof.files || paymentProof.files.length === 0) {
            e.preventDefault();
            alert('Por favor, sube el comprobante de pago antes de continuar.');
            paymentProof.focus();
            return;
        }
        
        // Verificar tamaño del archivo
        const file = paymentProof.files[0];
        if (file.size > 5 * 1024 * 1024) { // 5MB
            e.preventDefault();
            alert('El archivo es demasiado grande. El tamaño máximo es 5MB.');
            return;
        }
        
        // Verificar tipo de archivo
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            e.preventDefault();
            alert('Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG, GIF y WebP.');
            return;
        }
        
        // Deshabilitar botón y mostrar carga
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando Pedido...';
        
        // Permitir envío del formulario
        return true;
    });

    // Validación en tiempo real mejorada
    document.querySelectorAll('.form-input[required], .form-select[required]').forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                this.classList.add('error');
            } else {
                this.classList.remove('error');
            }
        });
        
        input.addEventListener('input', function() {
            if (this.classList.contains('error') && this.value.trim() !== '') {
                this.classList.remove('error');
            }
        });
        
        input.addEventListener('change', function() {
            if (this.classList.contains('error') && this.value.trim() !== '') {
                this.classList.remove('error');
            }
        });
    });

    // Formatear teléfono
    document.getElementById('customer_phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 10) value = value.slice(0, 10);
        
        if (value.length >= 3) {
            value = value.replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
        }
        
        e.target.value = value;
    });

    // Drag and drop para archivo
    const uploadSection = document.getElementById('file-upload-section');

    uploadSection.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.borderColor = '#38a169';
        this.style.background = 'linear-gradient(135deg, #f0fff4 0%, #c6f6d5 100%)';
    });

    uploadSection.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.style.borderColor = '#f6ad55';
        this.style.background = 'linear-gradient(135deg, #fffaf0 0%, #feebc8 100%)';
    });

    uploadSection.addEventListener('drop', function(e) {
        e.preventDefault();
        this.style.borderColor = '#f6ad55';
        this.style.background = 'linear-gradient(135deg, #fffaf0 0%, #feebc8 100%)';
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            document.getElementById('payment_proof').files = files;
            document.getElementById('payment_proof').dispatchEvent(new Event('change'));
        }
    });
});
</script>