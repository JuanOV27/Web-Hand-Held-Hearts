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

    <div class="auth-form login-form">
        <div class="auth-logo">
            <img src="public/images/favicon.png" alt="Logo 3H♥">
            <h2>¡Bienvenido!</h2>
            <p>Inicia sesión para continuar</p>
        </div>
        
        <form action="index.php?controller=user&action=login" method="POST" id="loginForm" novalidate>
            <div class="form-group">
                <label for="username">Usuario o Email</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       placeholder="Ingrese su usuario o email" 
                       required 
                       autocomplete="username"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       class="<?php echo (isset($has_errors) && empty($_POST['username'])) ? 'error' : ''; ?>">
                <small class="form-help">Puedes usar tu nombre de usuario o email</small>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña</label>
                <div class="password-input-container">
                    <input type="password" 
                           id="password" 
                           name="password" 
                           placeholder="Ingrese su contraseña" 
                           required 
                           autocomplete="current-password"
                           class="<?php echo (isset($has_errors) && empty($_POST['password'])) ? 'error' : ''; ?>">
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                        <span class="toggle-text">Mostrar</span>
                    </button>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary" id="loginBtn">
                    <span class="btn-text">Iniciar sesión</span>
                    <span class="btn-loading" style="display: none;">Iniciando...</span>
                </button>
            </div>
            
            <div class="auth-links">
                <p>¿No tienes cuenta? <a href="index.php?controller=user&action=register">¡Crea una aquí!</a></p>
                <p><a href="index.php?controller=user&action=forgot">¿Olvidaste tu contraseña?</a></p>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const btnText = loginBtn.querySelector('.btn-text');
    const btnLoading = loginBtn.querySelector('.btn-loading');
    
    // Validación en tiempo real
    const username = document.getElementById('username');
    const password = document.getElementById('password');
    
    function validateField(field) {
        if (field.value.trim() === '') {
            field.classList.add('error');
            return false;
        } else {
            field.classList.remove('error');
            return true;
        }
    }
    
    username.addEventListener('blur', () => validateField(username));
    password.addEventListener('blur', () => validateField(password));
    
    // Validación antes del envío
    form.addEventListener('submit', function(e) {
        const usernameValid = validateField(username);
        const passwordValid = validateField(password);
        
        if (!usernameValid || !passwordValid) {
            e.preventDefault();
            return false;
        }
        
        // Mostrar loading
        loginBtn.disabled = true;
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
/* Estilos para mensajes de error */
.messages-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1000;
    max-width: 400px;
}

.alert {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    margin-bottom: 10px;
    border-radius: 6px;
    font-size: 14px;
    line-height: 1.4;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    animation: slideInRight 0.3s ease-out;
    transition: opacity 0.3s ease;
}

.alert-warning {
    background-color: #fff3cd;
    border: 1px solid #ffeaa7;
    color: #856404;
}

.alert-success {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
}

.alert-content {
    flex-grow: 1;
}

.alert-close {
    background: none;
    border: none;
    font-size: 18px;
    font-weight: bold;
    color: inherit;
    cursor: pointer;
    margin-left: 10px;
    opacity: 0.7;
    transition: opacity 0.2s;
}

.alert-close:hover {
    opacity: 1;
}

/* Estilos para campos con error */
.form-group input.error {
    border-color: #dc3545;
    background-color: #fff5f5;
}

.form-group input.error:focus {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

/* Estilos para el toggle de contraseña */
.password-input-container {
    position: relative;
    display: flex;
    align-items: center;
}

.password-toggle {
    position: absolute;
    right: 10px;
    background: none;
    border: none;
    color: #6c757d;
    cursor: pointer;
    font-size: 12px;
    padding: 4px 8px;
    border-radius: 4px;
    transition: background-color 0.2s;
}

.password-toggle:hover {
    background-color: #f8f9fa;
    color: #495057;
}

/* Estilos para texto de ayuda */
.form-help {
    display: block;
    margin-top: 4px;
    font-size: 12px;
    color: #6c757d;
}

/* Animación para mensajes */
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Estilos responsivos */
@media (max-width: 768px) {
    .messages-container {
        position: relative;
        top: auto;
        right: auto;
        max-width: 100%;
        margin-bottom: 20px;
    }
    
    .alert {
        animation: none;
    }
}

/* Estilos base para el formulario */
.auth-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.auth-form {
    background: white;
    padding: 40px;
    border-radius: 30px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 400px;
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
    font-size: 24px;
}

.auth-logo p {
    color: #666;
    font-size: 14px;
    margin: 0;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #333;
    font-weight: 500;
    font-size: 14px;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"] {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #ddd;
    border-radius: 60px;
    font-size: 14px;
    transition: border-color 0.3s, box-shadow 0.3s;
    box-sizing: border-box;
}

.form-group input:focus {
    outline: none;
    border-color: #9b4dca;
    box-shadow: 0 0 0 0.2rem rgba(155, 77, 202, 0.25);
}

.btn-primary {
    width: 100%;
    padding: 14px;
    background-color: #9b4dca;
    color: white;
    border: none;
    border-radius: 60px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s;
    position: relative;
}

.btn-primary:hover:not(:disabled) {
    background-color: #8e44ad;
}

.btn-primary:disabled {
    background-color: #bdc3c7;
    cursor: not-allowed;
}

.auth-links {
    text-align: center;
    margin-top: 25px;
}

.auth-links p {
    margin: 8px 0;
    font-size: 14px;
    color: #666;
}

.auth-links a {
    color: #9b4dca;
    text-decoration: none;
    font-weight: 500;
}

.auth-links a:hover {
    text-decoration: underline;
}
</style>