<?php
/**
 * Vista unificada para registro y edición de administradores
 * Detecta automáticamente el modo basado en la existencia de $adminData
 */

// Detectar modo: edición si existe $adminData, registro si no existe
$isEdit = isset($adminData) && !empty($adminData);
$pageTitle = $isEdit ? 'Edición de Admin' : 'Registro de Admin';
$submitButtonText = $isEdit ? 'Completar edición' : 'Registrar Admin';
$formAction = $isEdit ? "index.php?controller=admin&action=editAdmin&id=" . $adminData['id'] : "index.php?controller=admin&action=registerAdmin";

// Función auxiliar para obtener valor del campo
function getFieldValue($fieldName, $adminData = null, $postData = null) {
    if ($postData && isset($postData[$fieldName])) {
        return htmlspecialchars($postData[$fieldName]);
    }
    if ($adminData && isset($adminData[$fieldName])) {
        return htmlspecialchars($adminData[$fieldName]);
    }
    return '';
}

// Función para manejar fecha de nacimiento en modo edición
function getBirthDateValues($adminData = null) {
    $currentDay = $currentMonth = $currentYear = '';
    
    if ($adminData && !empty($adminData['birthdate'])) {
        $birthdate = new DateTime($adminData['birthdate']);
        $currentDay = $birthdate->format('j');
        $currentMonth = $birthdate->format('n');
        $currentYear = $birthdate->format('Y');
    }
    
    return [$currentDay, $currentMonth, $currentYear];
}

list($currentDay, $currentMonth, $currentYear) = getBirthDateValues($adminData ?? null);
?>

<div class="admin-main-container">
    <!-- Sidebar izquierdo -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins" class="active">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=admin&action=manageCatalog">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header -->
        <div class="admin-content-header">
            <div class="admin-icon">👤</div>
            <h1 class="admin-title"><?php echo $pageTitle; ?></h1>
            
            <?php if ($isEdit): ?>
            <div class="admin-search">
                <input type="text" placeholder="Usuario del admin" readonly value="<?php echo htmlspecialchars($adminData['username']); ?>">
                <button type="button">🔍</button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Subtítulo para modo edición -->
        <?php if ($isEdit): ?>
        <h2 style="margin-bottom: 20px; font-size: 16px; color: #333;">
            Listado de admins/admin#<?php echo $adminData['id']; ?>/Edición de registro
        </h2>
        <?php endif; ?>

        <!-- Formulario unificado -->
        <form action="<?php echo $formAction; ?>" method="POST" enctype="multipart/form-data" class="admin-register-form">
            <!-- Lado izquierdo - Datos personales -->
            <div class="form-left">
                <!-- Datos personales -->
                <div class="form-section">
                    <h3>Datos personales</h3>
                    
                    <div class="form-group">
                        <label for="first_name">Nombres</label>
                        <input type="text" id="first_name" name="first_name" 
                               placeholder="Ingrese los nombres del admin" required
                               value="<?php echo getFieldValue('first_name', $adminData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name">Apellidos</label>
                        <input type="text" id="last_name" name="last_name" 
                               placeholder="Ingrese los apellidos del admin" required
                               value="<?php echo getFieldValue('last_name', $adminData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Fecha de Nacimiento</label>
                            <div class="date-row">
                                <select name="day" <?php echo !$isEdit ? 'required' : ''; ?>>
                                    <option value="">Día</option>
                                    <?php for ($i = 1; $i <= 31; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($currentDay == $i || (isset($_POST['day']) && $_POST['day'] == $i)) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>

                                <select name="month" <?php echo !$isEdit ? 'required' : ''; ?>>
                                    <option value="">Mes</option>
                                    <?php 
                                        $months = [
                                            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                                            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                                            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                                        ];
                                        
                                        foreach ($months as $num => $name):
                                    ?>
                                        <option value="<?php echo $num; ?>" <?php echo ($currentMonth == $num || (isset($_POST['month']) && $_POST['month'] == $num)) ? 'selected' : ''; ?>>
                                            <?php echo $name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="year" <?php echo !$isEdit ? 'required' : ''; ?>>
                                    <option value="">Año</option>
                                    <?php 
                                        $yearNow = date('Y');
                                        for ($i = $yearNow; $i >= $yearNow - 80; $i--):
                                    ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($currentYear == $i || (isset($_POST['year']) && $_POST['year'] == $i)) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="identification">ID</label>
                        <input type="text" id="identification" name="identification" 
                               placeholder="Ingrese la cédula del admin" required
                               value="<?php echo getFieldValue('identification', $adminData ?? null, $_POST ?? null); ?>">
                    </div>
                </div>

                <!-- Contacto -->
                <div class="form-section">
                    <h3>Contacto</h3>
                    
                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone" name="phone" 
                               placeholder="Ingrese el teléfono del admin" required
                               value="<?php echo getFieldValue('phone', $adminData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               placeholder="Ingrese el email del admin" required
                               value="<?php echo getFieldValue('email', $adminData ?? null, $_POST ?? null); ?>">
                    </div>
                </div>
            </div>

            <!-- Lado derecho - Foto y datos bancarios -->
            <div class="form-right">
                <!-- Foto del empleado -->
                <div class="form-section photo-section">
                    <h3>Foto del empleado</h3>
                    <div class="photo-upload" onclick="document.getElementById('photo-input').click()">
                        <input type="file" id="photo-input" name="photo" accept="image/*" style="display: none;">
                        <?php if ($isEdit && !empty($adminData['photo'])): ?>
                            <img id="photo-preview" src="public/uploads/admin_photos/<?php echo $adminData['photo']; ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px;">
                        <?php else: ?>
                            <img id="photo-preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px; display: none;">
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Datos Bancarios -->
                <div class="form-section bank-section">
                    <h3>Datos Bancarios</h3>
                    
                    <div class="form-group">
                        <label for="payment_method">Método de pago</label>
                        <textarea id="payment_method" name="payment_method" 
                                  placeholder="Ingresar toda la información referente a las cuentas bancarias o plataformas de pago que tenga el admin"
                                  rows="4"><?php echo getFieldValue('payment_method', $adminData ?? null, $_POST ?? null); ?></textarea>
                    </div>
                </div>

                <!-- Datos de cuenta -->
                <div class="form-section">
                    <h3>Datos de cuenta</h3>
                    
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input type="text" id="username" name="username" 
                               placeholder="Ingrese el usuario del admin" required
                               value="<?php echo getFieldValue('username', $adminData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" 
                               placeholder="<?php echo $isEdit ? 'Dejar vacío para mantener la contraseña actual' : 'Ingrese la contraseña del admin'; ?>" 
                               <?php echo !$isEdit ? 'required' : ''; ?>>
                        <?php if ($isEdit): ?>
                        <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                            Solo ingrese una contraseña si desea cambiarla
                        </small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Botón de acción -->
                <button type="submit" class="register-btn"><?php echo $submitButtonText; ?></button>
            </div>
        </form>

        <!-- Botón adicional para modo edición -->
        <?php if ($isEdit): ?>
        <div style="margin-top: 30px;">
            <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=viewAdmin&id=<?php echo $adminData['id']; ?>'">
                ← Volver al perfil
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Preview de la foto
document.getElementById('photo-input').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photo-preview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Validación del formulario
document.querySelector('.admin-register-form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const phone = document.getElementById('phone').value;
    const identification = document.getElementById('identification').value;
    const isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;

    // Validar contraseña solo si es requerida o se está cambiando
    if (!isEdit && password.length < 6) {
        e.preventDefault();
        systemMessages.showWarning('La contraseña debe tener al menos 6 caracteres');
        return;
    }
    
    if (isEdit && password && password.length < 6) {
        e.preventDefault();
        systemMessages.showWarning('Si desea cambiar la contraseña, debe tener al menos 6 caracteres');
        return;
    }

    if (identification.length < 8) {
        e.preventDefault();
        systemMessages.showWarning('La identificación debe tener al menos 8 dígitos');
        return;
    }

    if (phone.length < 10) {
        e.preventDefault();
        systemMessages.showWarning('El teléfono debe tener al menos 10 dígitos');
        return;
    }
});

// Confirmación antes de guardar cambios (solo en modo edición)
<?php if ($isEdit): ?>
document.querySelector('.register-btn[type="submit"]').addEventListener('click', function(e) {
    e.preventDefault();
    
    systemMessages.showUpdate(
        '¿Estás seguro de que quieres guardar los cambios realizados al administrador?',
        function() {
            document.querySelector('.admin-register-form').submit();
        }
    );
});
<?php endif; ?>
</script>