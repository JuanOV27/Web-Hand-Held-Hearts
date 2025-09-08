<?php
/**
 * Vista unificada para registro y edición de empleados
 * Detecta automáticamente el modo basado en la existencia de $employeeData
 */

// Detectar modo: edición si existe $employeeData, registro si no existe
$isEdit = isset($employeeData) && !empty($employeeData);
$pageTitle = $isEdit ? 'Gestión de Empleado' : 'Registro de Empleado';
$submitButtonText = $isEdit ? 'Completar edición' : 'Registrar Empleado';
$submitButtonClass = $isEdit ? 'employee-btn' : 'employee-register-btn';
$formAction = $isEdit ? "index.php?controller=admin&action=editEmployee&id=" . $employeeData['id'] : "index.php?controller=admin&action=registerEmployee";

// Función auxiliar para obtener valor del campo
function getEmployeeFieldValue($fieldName, $employeeData = null, $postData = null) {
    if ($postData && isset($postData[$fieldName])) {
        return htmlspecialchars($postData[$fieldName]);
    }
    if ($employeeData && isset($employeeData[$fieldName])) {
        return htmlspecialchars($employeeData[$fieldName]);
    }
    return '';
}

// Función para manejar fecha de nacimiento en modo edición
function getEmployeeBirthDateValues($employeeData = null) {
    $currentDay = $currentMonth = $currentYear = '';
    
    if ($employeeData && !empty($employeeData['birthdate'])) {
        $birthdate = new DateTime($employeeData['birthdate']);
        $currentDay = $birthdate->format('j');
        $currentMonth = $birthdate->format('n');
        $currentYear = $birthdate->format('Y');
    }
    
    return [$currentDay, $currentMonth, $currentYear];
}

// Configuración de departamentos
$departments = [
    'ventas' => 'Ventas',
    'produccion' => 'Producción', 
    'atencion_cliente' => 'Atención al Cliente',
    'logistica' => 'Logística'
];

$departmentDescriptions = [
    'ventas' => 'Responsable de atender clientes, gestionar pedidos y brindar asesoría sobre productos. Requiere habilidades de comunicación y conocimiento del catálogo.',
    'produccion' => 'Encargado de la fabricación artesanal de figuras, control de calidad y gestión de materiales. Requiere habilidades manuales y atención al detalle.',
    'atencion_cliente' => 'Maneja consultas, quejas y solicitudes de clientes a través de diferentes canales. Requiere paciencia y habilidades de resolución de problemas.',
    'logistica' => 'Gestiona inventario, empaque y envíos. Coordina con proveedores y transportistas. Requiere organización y atención a los detalles.'
];

list($currentDay, $currentMonth, $currentYear) = getEmployeeBirthDateValues($employeeData ?? null);

// Obtener departamento actual
$currentDepartment = '';
if (isset($employeeData) && isset($employeeData['department'])) {
    $currentDepartment = $employeeData['department'];
} elseif (isset($_POST['department'])) {
    $currentDepartment = $_POST['department'];
}
?>

<div class="admin-main-container">
    <!-- Sidebar izquierdo -->
    <div class="admin-sidebar">
        <h2>Manager estudio</h2>
        <ul class="sidebar-menu">
            <li><a href="index.php?controller=admin&action=manageAdmins">Gestión de administradores</a></li>
            <li><a href="index.php?controller=admin&action=manageEmployees" class="active">Gestión de empleados</a></li>
            <li><a href="index.php?controller=admin&action=salesReport">Registro de Ventas</a></li>
            <li><a href="index.php?controller=admin&action=manageCatalog">Gestión de Catálogo</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="admin-content">
        <!-- Header -->
        <div class="admin-content-header">
            <div class="admin-icon">👨‍💼</div>
            <h1 class="admin-title"><?php echo $pageTitle; ?></h1>
            
            <?php if ($isEdit): ?>
            <div class="admin-search">
                <input type="text" placeholder="Usuario del empleado" readonly value="<?php echo htmlspecialchars($employeeData['username']); ?>">
                <button type="button">🔍</button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Subtítulo para modo edición -->
        <?php if ($isEdit): ?>
        <h2 style="margin-bottom: 20px; font-size: 16px; color: #333;">
            Listado de empleados/empleado#<?php echo $employeeData['id']; ?>/Edición de registro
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
                               placeholder="Ingrese los nombres del empleado" required
                               value="<?php echo getEmployeeFieldValue('first_name', $employeeData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name">Apellidos</label>
                        <input type="text" id="last_name" name="last_name" 
                               placeholder="Ingrese los apellidos del empleado" required
                               value="<?php echo getEmployeeFieldValue('last_name', $employeeData ?? null, $_POST ?? null); ?>">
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
                               placeholder="Ingrese la cédula del empleado" required
                               value="<?php echo getEmployeeFieldValue('identification', $employeeData ?? null, $_POST ?? null); ?>">
                    </div>
                </div>

                <!-- Contacto -->
                <div class="form-section">
                    <h3>Contacto</h3>
                    
                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone" name="phone" 
                               placeholder="Ingrese el teléfono del empleado" required
                               value="<?php echo getEmployeeFieldValue('phone', $employeeData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               placeholder="Ingrese el email del empleado" required
                               value="<?php echo getEmployeeFieldValue('email', $employeeData ?? null, $_POST ?? null); ?>">
                    </div>
                </div>

                <!-- Información laboral -->
                <div class="form-section employee-work-section">
                    <h3>Información Laboral</h3>
                    
                    <div class="form-group">
                        <label for="department">Departamento</label>
                        <select id="department" name="department" required>
                            <option value="">Seleccionar departamento</option>
                            <?php foreach ($departments as $value => $label): ?>
                                <option value="<?php echo $value; ?>" <?php echo ($currentDepartment == $value) ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="department-info" id="department-info">
                        <div class="department-description" id="department-description">
                            <?php 
                                if ($currentDepartment && isset($departmentDescriptions[$currentDepartment])) {
                                    echo $departmentDescriptions[$currentDepartment];
                                } else {
                                    echo 'Seleccione un departamento para ver su descripción';
                                }
                            ?>
                        </div>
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
                        <?php if ($isEdit && !empty($employeeData['photo'])): ?>
                            <img id="photo-preview" src="<?php echo htmlspecialchars($employeeData['photo']); ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px;">
                        <?php else: ?>
                            <img id="photo-preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px; display: none;">
                            <div class="photo-placeholder" id="photo-placeholder">
                                <div class="photo-icon">👨‍💼</div>
                                <div class="photo-text">Haga clic para subir foto</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Datos Bancarios -->
                <div class="form-section bank-section">
                    <h3>Datos Bancarios</h3>
                    
                    <div class="form-group">
                        <label for="payment_method">Método de pago</label>
                        <textarea id="payment_method" name="payment_method" 
                                  placeholder="Ingresar toda la información referente a las cuentas bancarias o plataformas de pago que tenga el empleado"
                                  rows="4"><?php echo getEmployeeFieldValue('payment_method', $employeeData ?? null, $_POST ?? null); ?></textarea>
                    </div>
                </div>

                <!-- Datos de cuenta -->
                <div class="form-section">
                    <h3>Datos de cuenta</h3>
                    
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input type="text" id="username" name="username" 
                               placeholder="Ingrese el usuario del empleado" required
                               value="<?php echo getEmployeeFieldValue('username', $employeeData ?? null, $_POST ?? null); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" 
                               placeholder="<?php echo $isEdit ? 'Dejar vacío para mantener la contraseña actual' : 'Ingrese la contraseña del empleado'; ?>" 
                               <?php echo !$isEdit ? 'required' : ''; ?>>
                        <?php if ($isEdit): ?>
                        <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                            Solo ingrese una contraseña si desea cambiarla
                        </small>
                        <?php endif; ?>
                    </div>

                    <div class="password-strength" id="password-strength" style="<?php echo $isEdit ? 'display: none;' : ''; ?>">
                        <div class="strength-meter">
                            <div class="strength-bar" id="strength-bar"></div>
                        </div>
                        <div class="strength-text" id="strength-text"><?php echo $isEdit ? '' : 'Ingrese una contraseña'; ?></div>
                    </div>
                </div>

                <!-- Botón de acción -->
                <button type="submit" class="register-btn <?php echo $submitButtonClass; ?>"><?php echo $submitButtonText; ?></button>
            </div>
        </form>

        <!-- Botones adicionales -->
        <div style="margin-top: 30px;">
            <?php if ($isEdit): ?>
                <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=viewEmployee&id=<?php echo $employeeData['id']; ?>'">
                    ← Volver al perfil
                </button>
            <?php else: ?>
                <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=manageEmployees'">
                    ← Volver a la lista
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Estilos específicos para empleados */
.employee-work-section {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border-left: 4px solid #10b981;
}

.department-info {
    margin-top: 15px;
    padding: 15px;
    background: white;
    border-radius: 8px;
    border: 1px solid #d1fae5;
}

.department-description {
    font-size: 14px;
    color: #059669;
    line-height: 1.4;
}

.employee-btn, .employee-register-btn {
    background: linear-gradient(135deg, #10b981, #059669);
}

.employee-btn:hover, .employee-register-btn:hover {
    background: linear-gradient(135deg, #059669, #047857);
}

.photo-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #059669;
    cursor: pointer;
}

.photo-icon {
    font-size: 40px;
    margin-bottom: 10px;
}

.photo-text {
    font-size: 14px;
    text-align: center;
}

.password-strength {
    margin-top: 10px;
}

.strength-meter {
    width: 100%;
    height: 4px;
    background: #e5e7eb;
    border-radius: 2px;
    overflow: hidden;
    margin-bottom: 5px;
}

.strength-bar {
    height: 100%;
    width: 0%;
    transition: all 0.3s ease;
    border-radius: 2px;
}

.strength-text {
    font-size: 12px;
    color: #6b7280;
}

/* Estados de fuerza de contraseña */
.strength-weak { background-color: #ef4444; width: 25%; }
.strength-fair { background-color: #f59e0b; width: 50%; }
.strength-good { background-color: #3b82f6; width: 75%; }
.strength-strong { background-color: #10b981; width: 100%; }
</style>

<script>
// Configuración de departamentos
const departmentDescriptions = <?php echo json_encode($departmentDescriptions); ?>;
const isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;

// Preview de la foto
document.getElementById('photo-input').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photo-preview');
            const placeholder = document.getElementById('photo-placeholder');
            
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        };
        reader.readAsDataURL(file);
    }
});

// Cambio de departamento
document.getElementById('department').addEventListener('change', function() {
    const selectedDepartment = this.value;
    const descriptionElement = document.getElementById('department-description');
    
    if (selectedDepartment && departmentDescriptions[selectedDepartment]) {
        descriptionElement.textContent = departmentDescriptions[selectedDepartment];
        descriptionElement.style.color = '#059669';
    } else {
        descriptionElement.textContent = 'Seleccione un departamento para ver su descripción';
        descriptionElement.style.color = '#6b7280';
    }
});

// Validación de fuerza de contraseña
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthContainer = document.getElementById('password-strength');
    const strengthBar = document.getElementById('strength-bar');
    const strengthText = document.getElementById('strength-text');
    
    if (isEdit && password.length === 0) {
        strengthContainer.style.display = 'none';
        return;
    }
    
    if (!isEdit || password.length > 0) {
        strengthContainer.style.display = 'block';
    }
    
    let strength = 0;
    let strengthClass = '';
    let strengthLabel = '';
    
    if (password.length >= 8) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    // Limpiar clases anteriores
    strengthBar.className = 'strength-bar';
    
    switch(strength) {
        case 0:
        case 1:
            strengthClass = 'strength-weak';
            strengthLabel = 'Muy débil';
            break;
        case 2:
            strengthClass = 'strength-fair';
            strengthLabel = 'Débil';
            break;
        case 3:
            strengthClass = 'strength-good';
            strengthLabel = 'Buena';
            break;
        case 4:
        case 5:
            strengthClass = 'strength-strong';
            strengthLabel = 'Fuerte';
            break;
    }
    
    if (password.length === 0) {
        strengthLabel = 'Ingrese una contraseña';
        strengthClass = '';
    }
    
    strengthBar.classList.add(strengthClass);
    strengthText.textContent = strengthLabel;
});

// Validación del formulario
document.querySelector('.admin-register-form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const phone = document.getElementById('phone').value;
    const identification = document.getElementById('identification').value;
    const department = document.getElementById('department').value;

    // Validar contraseña
    if (!isEdit && password.length < 6) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('La contraseña debe tener al menos 6 caracteres');
        } else {
            alert('La contraseña debe tener al menos 6 caracteres');
        }
        return;
    }
    
    if (isEdit && password && password.length < 6) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Si desea cambiar la contraseña, debe tener al menos 6 caracteres');
        } else {
            alert('Si desea cambiar la contraseña, debe tener al menos 6 caracteres');
        }
        return;
    }

    if (identification.length < 8) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('La identificación debe tener al menos 8 dígitos');
        } else {
            alert('La identificación debe tener al menos 8 dígitos');
        }
        return;
    }

    if (phone.length < 10) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('El teléfono debe tener al menos 10 dígitos');
        } else {
            alert('El teléfono debe tener al menos 10 dígitos');
        }
        return;
    }

    if (!department) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Por favor, seleccione un departamento');
        } else {
            alert('Por favor, seleccione un departamento');
        }
        return;
    }
});

// Confirmación antes de enviar
document.querySelector('.employee-btn, .employee-register-btn').addEventListener('click', function(e) {
    e.preventDefault();
    
    const firstName = document.getElementById('first_name').value;
    const lastName = document.getElementById('last_name').value;
    const department = document.getElementById('department').value;
    
    if (!firstName || !lastName || !department) {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Por favor, complete todos los campos obligatorios antes de continuar.');
        } else {
            alert('Por favor, complete todos los campos obligatorios antes de continuar.');
        }
        return;
    }
    
    const departmentNames = {
        'ventas': 'Ventas',
        'produccion': 'Producción',
        'atencion_cliente': 'Atención al Cliente',
        'logistica': 'Logística'
    };
    
    let confirmMessage;
    if (isEdit) {
        confirmMessage = `¿Estás seguro de que quieres guardar los cambios realizados al empleado "${firstName} ${lastName}"?`;
    } else {
        confirmMessage = `¿Está seguro de que desea registrar al empleado "${firstName} ${lastName}" en el departamento de ${departmentNames[department]}?`;
    }
    
    // ✅ CÓDIGO CORREGIDO
if (typeof systemMessages !== 'undefined') {
    if (isEdit) {
        // Modo edición: modal amarillo de actualización
        systemMessages.showUpdate(
            confirmMessage,
            function() {
                document.querySelector('.admin-register-form').submit();
            },
            function() {
                console.log('Edición cancelada');
            }
        );
    } else {
        // Modo registro: modal verde de confirmación
        systemMessages.showSuccess(
            confirmMessage,
            function() {
                document.querySelector('.admin-register-form').submit();
            },
            function() {
                console.log('Registro cancelado');
            }
        );
    }
} else {
    // Fallback si systemMessages no está disponible
    if (confirm(confirmMessage)) {
        document.querySelector('.admin-register-form').submit();
    }
}
});
</script>