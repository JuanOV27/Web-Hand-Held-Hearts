<?php
// Obtener y mostrar mensajes del sistema
$systemMessages = getSystemMessages();
?>

<div class="auth-container">
    <?php if (!empty($systemMessages)): ?>
        <div class="messages-container">
            <?php foreach ($systemMessages as $message): ?>
                <div class="alert alert-<?php echo $message['type']; ?>" role="alert">
                    <div class="alert-content">
                        <strong><?php echo htmlspecialchars($message['title']); ?>:</strong>
                        <span><?php echo $message['message']; ?></span>
                    </div>
                    <button type="button" class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="auth-form register-form">
        <div class="auth-logo">
            <img src="public/images/favicon.png" alt="Logo 3H♥">
            <h2>¡Bienvenido!</h2>
            <p>Crea tu cuenta para comenzar</p>
        </div>
        
        <form action="index.php?controller=user&action=register" method="POST" id="registerForm" novalidate>
            <div class="form-group">
                <label for="email">Correo electrónico *</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       placeholder="ejemplo@correo.com" 
                       required
                       autocomplete="email"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       class="<?php echo (isset($has_errors) && empty($_POST['email'])) ? 'error' : ''; ?>">
                <small class="form-help">Usaremos este email para comunicarnos contigo</small>
                <div class="field-error" id="email-error"></div>
            </div>
            
            <div class="form-group">
                <label for="username">Nombre de usuario *</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       placeholder="mi_usuario_genial" 
                       required
                       autocomplete="username"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       class="<?php echo (isset($has_errors) && empty($_POST['username'])) ? 'error' : ''; ?>">
                <small class="form-help">Mínimo 3 caracteres, solo letras, números y guiones</small>
                <div class="field-error" id="username-error"></div>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña *</label>
                <div class="password-input-container">
                    <input type="password" 
                           id="password" 
                           name="password" 
                           placeholder="Mínimo 6 caracteres" 
                           required
                           autocomplete="new-password"
                           class="<?php echo (isset($has_errors) && empty($_POST['password'])) ? 'error' : ''; ?>">
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                        <span class="toggle-text">Mostrar</span>
                    </button>
                </div>
                <div class="password-strength" id="password-strength"></div>
                <div class="field-error" id="password-error"></div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña *</label>
                <div class="password-input-container">
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           placeholder="Repite tu contraseña" 
                           required
                           autocomplete="new-password">
                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                        <span class="toggle-text">Mostrar</span>
                    </button>
                </div>
                <div class="field-error" id="confirm-password-error"></div>
            </div>
            
            <div class="form-group">
                <label>Fecha de Nacimiento *</label>
                <div class="date-inputs">
                    <select name="day" id="birth_day" required class="<?php echo (isset($has_errors) && empty($_POST['day'])) ? 'error' : ''; ?>">
                        <option value="" disabled selected>Día</option>
                        <?php for ($i = 1; $i <= 31; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo (isset($_POST['day']) && $_POST['day'] == $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <select name="month" id="birth_month" required class="<?php echo (isset($has_errors) && empty($_POST['month'])) ? 'error' : ''; ?>">
                        <option value="" disabled selected>Mes</option>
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
                    
                    <select name="year" id="birth_year" required class="<?php echo (isset($has_errors) && empty($_POST['year'])) ? 'error' : ''; ?>">
                        <option value="" disabled selected>Año</option>
                        <?php 
                            $currentYear = date('Y');
                            for ($i = $currentYear; $i >= $currentYear - 100; $i--):
                        ?>
                            <option value="<?php echo $i; ?>" <?php echo (isset($_POST['year']) && $_POST['year'] == $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <small class="form-help">Debes tener al menos 14 años para registrarte</small>
                <div class="field-error" id="birthdate-error"></div>
            </div>
            
            <div class="form-group terms">
                <label class="checkbox-container">
                    <input type="checkbox" 
                           name="terms" 
                           id="terms" 
                           required 
                           <?php echo isset($_POST['terms']) ? 'checked' : ''; ?>>
                    <span class="checkmark"></span>
                    Acepto los <a href="index.php?controller=home&action=terms" target="_blank">términos y condiciones</a> y la <a href="index.php?controller=home&action=privacy" target="_blank">política de privacidad</a> *
                </label>
                <div class="field-error" id="terms-error"></div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary" id="submitBtn">
                    <span class="btn-text">Crear cuenta</span>
                    <span class="btn-loading" style="display: none;">Creando cuenta...</span>
                </button>
            </div>
            
            <div class="auth-links">
                <p>¿Ya tienes una cuenta? <a href="index.php?controller=user&action=login">Inicia sesión aquí</a></p>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registerForm');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const email = document.getElementById('email');
    const username = document.getElementById('username');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn.querySelector('.btn-text');
    const btnLoading = submitBtn.querySelector('.btn-loading');
    
    // Validaciones en tiempo real
    function showError(fieldId, message) {
        const errorDiv = document.getElementById(fieldId + '-error');
        const field = document.getElementById(fieldId);
        
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = message ? 'block' : 'none';
        }
        
        if (field) {
            if (message) {
                field.classList.add('error');
            } else {
                field.classList.remove('error');
            }
        }
    }
    
    function hideError(fieldId) {
        showError(fieldId, '');
    }
    
    // Validar email
    function validateEmail() {
        const emailValue = email.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailValue) {
            showError('email', 'El email es obligatorio');
            return false;
        } else if (!emailRegex.test(emailValue)) {
            showError('email', 'El formato del email no es válido');
            return false;
        } else {
            hideError('email');
            return true;
        }
    }
    
    // Validar username
    function validateUsername() {
        const usernameValue = username.value.trim();
        const usernameRegex = /^[a-zA-Z0-9_-]+$/;
        
        if (!usernameValue) {
            showError('username', 'El nombre de usuario es obligatorio');
            return false;
        } else if (usernameValue.length < 3) {
            showError('username', 'Debe tener al menos 3 caracteres');
            return false;
        } else if (usernameValue.length > 50) {
            showError('username', 'No puede tener más de 50 caracteres');
            return false;
        } else if (!usernameRegex.test(usernameValue)) {
            showError('username', 'Solo letras, números, guiones y guiones bajos');
            return false;
        } else {
            hideError('username');
            return true;
        }
    }
    
    // Validar contraseña
    function validatePassword() {
        const passwordValue = password.value;
        const strengthDiv = document.getElementById('password-strength');
        
        if (!passwordValue) {
            showError('password', 'La contraseña es obligatoria');
            strengthDiv.textContent = '';
            return false;
        } else if (passwordValue.length < 6) {
            showError('password', 'Debe tener al menos 6 caracteres');
            strengthDiv.textContent = 'Muy débil';
            strengthDiv.className = 'password-strength weak';
            return false;
        } else {
            hideError('password');
            
            // Mostrar fortaleza de contraseña
            let strength = 0;
            if (passwordValue.length >= 8) strength++;
            if (/[A-Z]/.test(passwordValue)) strength++;
            if (/[a-z]/.test(passwordValue)) strength++;
            if (/[0-9]/.test(passwordValue)) strength++;
            if (/[^A-Za-z0-9]/.test(passwordValue)) strength++;
            
            if (strength <= 2) {
                strengthDiv.textContent = 'Débil';
                strengthDiv.className = 'password-strength weak';
            } else if (strength <= 3) {
                strengthDiv.textContent = 'Media';
                strengthDiv.className = 'password-strength medium';
            } else {
                strengthDiv.textContent = 'Fuerte';
                strengthDiv.className = 'password-strength strong';
            }
            
            return true;
        }
    }
    
    // Validar confirmación de contraseña
    function validateConfirmPassword() {
        const confirmValue = confirmPassword.value;
        const passwordValue = password.value;
        
        if (!confirmValue) {
            showError('confirm-password', 'Debes confirmar tu contraseña');
            return false;
        } else if (confirmValue !== passwordValue) {
            showError('confirm-password', 'Las contraseñas no coinciden');
            return false;
        } else {
            hideError('confirm-password');
            return true;
        }
    }
    
    // Validar fecha de nacimiento
    function validateBirthdate() {
        const day = document.getElementById('birth_day').value;
        const month = document.getElementById('birth_month').value;
        const year = document.getElementById('birth_year').value;
        
        if (!day || !month || !year) {
            showError('birthdate', 'La fecha de nacimiento es obligatoria');
            return false;
        }
        
        const birthDate = new Date(year, month - 1, day);
        const today = new Date();
        const age = Math.floor((today - birthDate) / (365.25 * 24 * 60 * 60 * 1000));
        
        if (age < 14) {
            showError('birthdate', 'Debes tener al menos 14 años');
            return false;
        } else if (age > 120) {
            showError('birthdate', 'La edad no puede ser mayor a 120 años');
            return false;
        } else {
            hideError('birthdate');
            return true;
        }
    }
    
    // Validar términos
    function validateTerms() {
        const terms = document.getElementById('terms');
        if (!terms.checked) {
            showError('terms', 'Debes aceptar los términos y condiciones');
            return false;
        } else {
            hideError('terms');
            return true;
        }
    }
    
    // Event listeners
    email.addEventListener('blur', validateEmail);
    username.addEventListener('blur', validateUsername);
    password.addEventListener('input', validatePassword);
    confirmPassword.addEventListener('blur', validateConfirmPassword);
    document.getElementById('birth_day').addEventListener('change', validateBirthdate);
    document.getElementById('birth_month').addEventListener('change', validateBirthdate);
    document.getElementById('birth_year').addEventListener('change', validateBirthdate);
    document.getElementById('terms').addEventListener('change', validateTerms);
    
    // Validación al enviar
    form.addEventListener('submit', function(e) {
        const emailValid = validateEmail();
        const usernameValid = validateUsername();
        const passwordValid = validatePassword();
        const confirmPasswordValid = validateConfirmPassword();
        const birthdateValid = validateBirthdate();
        const termsValid = validateTerms();
        
        if (!emailValid || !usernameValid || !passwordValid || !confirmPasswordValid || !birthdateValid || !termsValid) {
            e.preventDefault();
            return false;
        }
        
        // Mostrar loading
        submitBtn.disabled = true;
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline';
    });
    
    // Auto-ocultar alertas después de 5 segundos
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 300);
        }, 5000);
    });
});

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.parentElement.querySelector('.password-toggle');
    const toggleText = button.querySelector('.toggle-text');
    
    if (input.type === 'password') {
        input.type = 'text';
        toggleText.textContent = 'Ocultar';
    } else {
        input.type = 'password';
        toggleText.textContent = 'Mostrar';
    }
}
</script>

<style>
.date-inputs {
    display: flex;
    gap: 10px;
}

.date-inputs select {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.form-group {
    margin-bottom: 20px;
}

.hint {
    display: block;
    color: #666;
    font-size: 12px;
    margin-top: 5px;
}

.terms {
    margin: 25px 0;
}

.checkbox-container {
    display: flex;
    align-items: flex-start;
    cursor: pointer;
    font-size: 14px;
    line-height: 1.4;
}

.checkbox-container input[type="checkbox"] {
    margin-right: 10px;
    margin-top: 2px;
}

.form-actions {
    margin-top: 30px;
}

.btn-primary {
    width: 100%;
    padding: 15px;
    background-color: #9b4dca;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s;
}

.btn-primary:hover {
    background-color: #8e44ad;
}

.btn-primary:disabled {
    background-color: #bdc3c7;
    cursor: not-allowed;
}

.auth-links {
    text-align: center;
    margin-top: 20px;
}

.auth-links a {
    color: #9b4dca;
    text-decoration: none;
}

.auth-links a:hover {
    text-decoration: underline;
}

.auth-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}

.auth-form {
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 450px;
}

.auth-logo {
    text-align: center;
    margin-bottom: 30px;
}

.auth-logo img {
    width: 60px;
    height: 60px;
    margin-bottom: 15px;
}

.auth-logo h2 {
    color: #333;
    margin-bottom: 5px;
}

.auth-logo p {
    color: #666;
    font-size: 14px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 500;
}

.form-group input[type="email"],
.form-group input[type="text"],
.form-group input[type="password"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: #9b4dca;
}

.form-group input:invalid {
    border-color: #e74c3c;
}

/* Estilos para errores de campo */
.field-error {
    display: none;
    color: #dc3545;
    font-size: 12px;
    margin-top: 4px;
    font-weight: 500;
}

/* Estilos para fecha de nacimiento */
.date-inputs {
    display: flex;
    gap: 10px;
}

.date-inputs select {
    flex: 1;
    padding: 12px 8px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    background-color: white;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.date-inputs select:focus {
    outline: none;
    border-color: #9b4dca;
    box-shadow: 0 0 0 0.2rem rgba(155, 77, 202, 0.25);
}

.date-inputs select.error {
    border-color: #dc3545;
    background-color: #fff5f5;
}

/* Estilos para fortaleza de contraseña */
.password-strength {
    margin-top: 4px;
    font-size: 12px;
    font-weight: 500;
    transition: color 0.3s;
}

.password-strength.weak {
    color: #dc3545;
}

.password-strength.medium {
    color: #ffc107;
}

.password-strength.strong {
    color: #28a745;
}

/* Estilos para términos y condiciones */
.terms {
    margin: 25px 0;
}

.checkbox-container {
    display: flex;
    align-items: flex-start;
    cursor: pointer;
    font-size: 14px;
    line-height: 1.4;
    gap: 10px;
}

.checkbox-container input[type="checkbox"] {
    margin-top: 2px;
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.checkbox-container a {
    color: #9b4dca;
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

/* Ajustes para formulario de registro */
.register-form {
    max-width: 500px;
}

/* Responsive para registro */
@media (max-width: 768px) {
    .date-inputs {
        flex-direction: column;
        gap: 8px;
    }
    
    .register-form {
        padding: 30px 20px;
    }
}

</style>