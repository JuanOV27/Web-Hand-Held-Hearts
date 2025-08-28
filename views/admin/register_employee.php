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
            <h1 class="admin-title">Registro de Empleado</h1>
        </div>

        <!-- Formulario de registro -->
        <form action="index.php?controller=admin&action=registerEmployee" method="POST" enctype="multipart/form-data" class="admin-register-form">
            <!-- Lado izquierdo - Datos personales -->
            <div class="form-left">
                <!-- Datos personales -->
                <div class="form-section">
                    <h3>Datos personales</h3>
                    
                    <div class="form-group">
                        <label for="first_name">Nombres</label>
                        <input type="text" id="first_name" name="first_name" 
                               placeholder="Ingrese los nombres del empleado" required
                               value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name">Apellidos</label>
                        <input type="text" id="last_name" name="last_name" 
                               placeholder="Ingrese los apellidos del empleado" required
                               value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Fecha de Nacimiento</label>
                            <div class="date-row">
                                <select name="day" required>
                                    <option value="">Día</option>
                                    <?php for ($i = 1; $i <= 31; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo (isset($_POST['day']) && $_POST['day'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>

                                <select name="month" required>
                                    <option value="">Mes</option>
                                    <?php 
                                        $months = [
                                            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                                            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                                            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                                        ];
                                        
                                        foreach ($months as $num => $name):
                                    ?>
                                        <option value="<?php echo $num; ?>" <?php echo (isset($_POST['month']) && $_POST['month'] == $num) ? 'selected' : ''; ?>>
                                            <?php echo $name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="year" required>
                                    <option value="">Año</option>
                                    <?php 
                                        $currentYear = date('Y');
                                        for ($i = $currentYear; $i >= $currentYear - 80; $i--):
                                    ?>
                                        <option value="<?php echo $i; ?>" <?php echo (isset($_POST['year']) && $_POST['year'] == $i) ? 'selected' : ''; ?>>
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
                               value="<?php echo isset($_POST['identification']) ? htmlspecialchars($_POST['identification']) : ''; ?>">
                    </div>
                </div>

                <!-- Contacto -->
                <div class="form-section">
                    <h3>Contacto</h3>
                    
                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone" name="phone" 
                               placeholder="Ingrese el teléfono del empleado" required
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               placeholder="Ingrese el email del empleado" required
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <!-- Información laboral -->
                <div class="form-section employee-work-section">
                    <h3>Información Laboral</h3>
                    
                    <div class="form-group">
                        <label for="department">Departamento</label>
                        <select id="department" name="department" required>
                            <option value="">Seleccionar departamento</option>
                            <option value="ventas" <?php echo (isset($_POST['department']) && $_POST['department'] == 'ventas') ? 'selected' : ''; ?>>
                                Ventas
                            </option>
                            <option value="produccion" <?php echo (isset($_POST['department']) && $_POST['department'] == 'produccion') ? 'selected' : ''; ?>>
                                Producción
                            </option>
                            <option value="atencion_cliente" <?php echo (isset($_POST['department']) && $_POST['department'] == 'atencion_cliente') ? 'selected' : ''; ?>>
                                Atención al Cliente
                            </option>
                            <option value="logistica" <?php echo (isset($_POST['department']) && $_POST['department'] == 'logistica') ? 'selected' : ''; ?>>
                                Logística
                            </option>
                        </select>
                    </div>

                    <div class="department-info" id="department-info">
                        <div class="department-description" id="department-description">
                            Seleccione un departamento para ver su descripción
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
                        <img id="photo-preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px; display: none;">
                        <div class="photo-placeholder" id="photo-placeholder">
                            <div class="photo-icon">👨‍💼</div>
                            <div class="photo-text">Haga clic para subir foto</div>
                        </div>
                    </div>
                </div>

                <!-- Datos Bancarios -->
                <div class="form-section bank-section">
                    <h3>Datos Bancarios</h3>
                    
                    <div class="form-group">
                        <label for="payment_method">Método de pago</label>
                        <textarea id="payment_method" name="payment_method" 
                                  placeholder="Ingresar toda la información referente a las cuentas bancarias o plataformas de pago que tenga el empleado"
                                  rows="4"><?php echo isset($_POST['payment_method']) ? htmlspecialchars($_POST['payment_method']) : ''; ?></textarea>
                    </div>
                </div>

                <!-- Datos de cuenta -->
                <div class="form-section">
                    <h3>Datos de cuenta</h3>
                    
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input type="text" id="username" name="username" 
                               placeholder="Ingrese el usuario del empleado" required
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" 
                               placeholder="Ingrese la contraseña del empleado" required>
                    </div>

                    <div class="password-strength" id="password-strength">
                        <div class="strength-meter">
                            <div class="strength-bar" id="strength-bar"></div>
                        </div>
                        <div class="strength-text" id="strength-text">Ingrese una contraseña</div>
                    </div>
                </div>

                <!-- Botón de registro -->
                <button type="submit" class="register-btn employee-register-btn">Registrar Empleado</button>
            </div>
        </form>

        <!-- Botón para volver -->
        <div style="margin-top: 30px;">
            <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=manageEmployees'">
                ← Volver a la lista
            </button>
        </div>
    </div>
</div>

<style>
/* Estilos específicos para registro de empleados */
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

.employee-register-btn {
    background: linear-gradient(135deg, #10b981, #059669);
}

.employee-register-btn:hover {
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
.strength-weak {
    background-color: #ef4444;
    width: 25%;
}

.strength-fair {
    background-color: #f59e0b;
    width: 50%;
}

.strength-good {
    background-color: #3b82f6;
    width: 75%;
}

.strength-strong {
    background-color: #10b981;
    width: 100%;
}
</style>

<script>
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
            placeholder.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
});

// Información de departamentos
const departmentDescriptions = {
    'ventas': 'Responsable de atender clientes, gestionar pedidos y brindar asesoría sobre productos. Requiere habilidades de comunicación y conocimiento del catálogo.',
    'produccion': 'Encargado de la fabricación artesanal de figuras, control de calidad y gestión de materiales. Requiere habilidades manuales y atención al detalle.',
    'atencion_cliente': 'Maneja consultas, quejas y solicitudes de clientes a través de diferentes canales. Requiere paciencia y habilidades de resolución de problemas.',
    'logistica': 'Gestiona inventario, empaque y envíos. Coordina con proveedores y transportistas. Requiere organización y atención a los detalles.'
};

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
    const strengthBar = document.getElementById('strength-bar');
    const strengthText = document.getElementById('strength-text');
    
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

    if (password.length < 6) {
        e.preventDefault();
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('La contraseña debe tener al menos 6 caracteres');
        } else {
            alert('La contraseña debe tener al menos 6 caracteres');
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

// Confirmación antes de registrar
document.querySelector('.employee-register-btn').addEventListener('click', function(e) {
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
    
    const confirmMessage = `¿Está seguro de que desea registrar al empleado "${firstName} ${lastName}" en el departamento de ${departmentNames[department]}?`;
    
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showMessage(
            'Confirmar Registro',
            confirmMessage,
            'default',
            false,
            0,
            {
                confirmText: 'Registrar',
                cancelText: 'Cancelar',
                onConfirm: function() {
                    document.querySelector('.admin-register-form').submit();
                },
                onCancel: null
            }
        );
    } else {
        if (confirm(confirmMessage)) {
            document.querySelector('.admin-register-form').submit();
        }
    }
});
</script>