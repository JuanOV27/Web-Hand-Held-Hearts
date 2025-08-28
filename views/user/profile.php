<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();
?>

<link rel="stylesheet" href="public/css/style-auth.css">

<div class="profile-container">
    <!-- Header del perfil -->
    <div class="profile-header">
        <div class="header-content">
            <div class="user-avatar">
                <img src="public/icons/usuario.png" alt="Avatar" class="avatar-icon">
                <div class="avatar-overlay">
                    <span>👋</span>
                </div>
            </div>
            <div class="user-info">
                <h1>¡Hola, <?php echo htmlspecialchars($userData['username']); ?>!</h1>
                <p>Gestiona tu información personal y revisa tu actividad</p>
                <div class="member-since">
                    Miembro desde: <?php echo date('F Y', strtotime($userData['created_at'])); ?>
                </div>
            </div>
        </div>
        
        <div class="profile-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/hacer-un-pedido.png" alt="Pedidos">
                </div>
                <div class="stat-info">
                    <span class="stat-number"><?php echo $userStats['total_orders']; ?></span>
                    <span class="stat-label">Pedidos Realizados</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/tarjeta-de-credito.png" alt="Gastado">
                </div>
                <div class="stat-info">
                    <span class="stat-number">$<?php echo number_format($userStats['total_spent'], 0); ?></span>
                    <span class="stat-label">Total Gastado</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <img src="public/icons/me-gusta.png" alt="Promedio">
                </div>
                <div class="stat-info">
                    <span class="stat-number">$<?php echo number_format($userStats['avg_order'], 0); ?></span>
                    <span class="stat-label">Promedio por Pedido</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenido principal -->
    <div class="profile-content">
        <!-- Navegación de pestañas -->
        <div class="profile-tabs">
            <button class="tab-btn active" onclick="showTab('personal-info')">
                <img src="public/icons/usuario.png" alt="Info">
                Información Personal
            </button>
            <button class="tab-btn" onclick="showTab('activity')">
                <img src="public/icons/expediente.png" alt="Actividad">
                Mi Actividad
            </button>
            <button class="tab-btn" onclick="showTab('security')">
                <img src="public/icons/llave-inglesa.png" alt="Seguridad">
                Seguridad
            </button>
        </div>

        <!-- Pestaña de Información Personal -->
        <div id="personal-info" class="tab-content active">
            <div class="section-card">
                <div class="section-header">
                    <h2>
                        <img src="public/icons/boton-editar.png" alt="Editar">
                        Editar Información Personal
                    </h2>
                    <p>Mantén tu información actualizada para un mejor servicio</p>
                </div>

                <form method="POST" class="profile-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Nombre de Usuario</label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($userData['username']); ?>" 
                                   required minlength="3">
                            <span class="field-hint">Mínimo 3 caracteres</span>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Correo Electrónico</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($userData['email']); ?>" 
                                   required>
                            <span class="field-hint">Usado para notificaciones importantes</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="birthdate">Fecha de Nacimiento</label>
                        <input type="date" id="birthdate" name="birthdate" 
                               value="<?php echo $userData['birthdate']; ?>" 
                               readonly>
                        <span class="field-hint">La fecha de nacimiento no se puede modificar</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <img src="public/icons/marca-de-verificacion.png" alt="Guardar">
                            Guardar Cambios
                        </button>
                        <button type="reset" class="btn-cancel">
                            <img src="public/icons/cancelar.png" alt="Cancelar">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Pestaña de Mi Actividad -->
        <div id="activity" class="tab-content">
            <div class="section-card">
                <div class="section-header">
                    <h2>
                        <img src="public/icons/expediente.png" alt="Actividad">
                        Mi Actividad Reciente
                    </h2>
                    <p>Resumen de tu actividad en HandHeldHearts</p>
                </div>

                <div class="activity-section">
                    <h3>Pedidos por Estado</h3>
                    <div class="status-distribution">
                        <?php if (!empty($userStats['by_status'])): ?>
                            <?php foreach ($userStats['by_status'] as $status => $count): ?>
                                <div class="status-item">
                                    <span class="status-badge <?php echo $status; ?>">
                                        <?php 
                                        $statusLabels = [
                                            'pending' => 'Pendiente',
                                            'assigned' => 'Asignado',
                                            'payment_verified' => 'Pago Verificado',
                                            'design' => 'Diseño',
                                            'creation' => 'Creación',
                                            'finishing' => 'Terminación',
                                            'shipping' => 'Envío',
                                            'completed' => 'Completado'
                                        ];
                                        echo $statusLabels[$status] ?? $status;
                                        ?>
                                    </span>
                                    <span class="status-count"><?php echo $count; ?> pedido(s)</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-activity">No hay actividad registrada aún</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="activity-section">
                    <h3>Acciones Rápidas</h3>
                    <div class="quick-actions">
                        <a href="index.php?controller=user&action=orders" class="action-card">
                            <img src="public/icons/hacer-un-pedido.png" alt="Pedidos">
                            <span>Ver Mis Pedidos</span>
                        </a>
                        <a href="index.php?controller=product&action=catalog" class="action-card">
                            <img src="public/icons/catalog-icon.png" alt="Catálogo">
                            <span>Explorar Catálogo</span>
                        </a>
                        <a href="index.php?controller=cart&action=view" class="action-card">
                            <img src="public/icons/carrito-de-compras (1).png" alt="Carrito">
                            <span>Mi Carrito</span>
                        </a>
                        <a href="index.php?controller=home&action=contact" class="action-card">
                            <img src="public/icons/contact-icon.png" alt="Contacto">
                            <span>Contactar Soporte</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pestaña de Seguridad -->
        <div id="security" class="tab-content">
            <div class="section-card">
                <div class="section-header">
                    <h2>
                        <img src="public/icons/llave-inglesa.png" alt="Seguridad">
                        Seguridad de la Cuenta
                    </h2>
                    <p>Protege tu cuenta con una contraseña segura</p>
                </div>

                <form method="POST" class="security-form">
                    <div class="form-group">
                        <label for="current_password">Contraseña Actual</label>
                        <input type="password" id="current_password" name="current_password" 
                               placeholder="Ingresa tu contraseña actual">
                        <span class="field-hint">Requerida para cambiar la contraseña</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">Nueva Contraseña</label>
                            <input type="password" id="new_password" name="new_password" 
                                   placeholder="Nueva contraseña" minlength="6">
                            <span class="field-hint">Mínimo 6 caracteres</span>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirmar Nueva Contraseña</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   placeholder="Confirma la nueva contraseña">
                            <span class="field-hint">Debe coincidir con la nueva contraseña</span>
                        </div>
                    </div>

                    <div class="security-tips">
                        <h4>Consejos de Seguridad:</h4>
                        <ul>
                            <li>Usa al menos 8 caracteres</li>
                            <li>Incluye letras mayúsculas y minúsculas</li>
                            <li>Agrega números y símbolos</li>
                            <li>No uses información personal obvia</li>
                        </ul>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">
                            <img src="public/icons/llave-inglesa.png" alt="Cambiar">
                            Cambiar Contraseña
                        </button>
                    </div>
                </form>

                <!-- Información adicional de seguridad -->
                <div class="security-info">
                    <div class="info-item">
                        <img src="public/icons/marca-de-verificacion.png" alt="Verificado">
                        <div>
                            <strong>Cuenta Verificada</strong>
                            <p>Tu cuenta ha sido verificada exitosamente</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <img src="public/icons/correo-electronico.png" alt="Email">
                        <div>
                            <strong>Notificaciones por Email</strong>
                            <p>Recibirás notificaciones importantes en <?php echo htmlspecialchars($userData['email']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para el perfil del usuario */
.profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.profile-header {
    background: linear-gradient(135deg, #9b4dca 0%, #c8aa39 100%);
    color: white;
    border-radius: 20px;
    padding: 40px;
    margin-bottom: 30px;
    box-shadow: 0 15px 35px rgba(155, 77, 202, 0.3);
}

.header-content {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 30px;
}

.user-avatar {
    position: relative;
    width: 100px;
    height: 100px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(10px);
}

.avatar-icon {
    width: 50px;
    height: 50px;
    filter: brightness(0) invert(1);
}

.avatar-overlay {
    position: absolute;
    bottom: -5px;
    right: -5px;
    width: 35px;
    height: 35px;
    background: linear-gradient(135deg, #f8d52a 0%, #c8aa39 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    border: 3px solid white;
}

.user-info h1 {
    margin: 0 0 10px 0;
    font-size: 2.5rem;
    font-weight: 700;
}

.user-info p {
    margin: 0 0 15px 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.member-since {
    background: rgba(255,255,255,0.2);
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    display: inline-block;
}

.profile-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: all 0.3s ease;
}

.stat-card:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-3px);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: rgba(255,255,255,0.2);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-icon img {
    width: 25px;
    height: 25px;
    filter: brightness(0) invert(1);
}

.stat-info {
    display: flex;
    flex-direction: column;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

/* Pestañas */
.profile-tabs {
    display: flex;
    background: white;
    border-radius: 15px;
    padding: 8px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.tab-btn {
    flex: 1;
    padding: 15px 20px;
    background: none;
    border: none;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
    color: #666;
}

.tab-btn.active {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.3);
}

.tab-btn img {
    width: 20px;
    height: 20px;
}

.tab-btn.active img {
    filter: brightness(0) invert(1);
}

/* Contenido de pestañas */
.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.section-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.section-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f5f5f5;
}

.section-header h2 {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.8rem;
}

.section-header img {
    width: 24px;
    height: 24px;
}

.section-header p {
    margin: 0;
    color: #666;
    font-size: 1.1rem;
}

/* Formularios */
.profile-form, .security-form {
    max-width: 600px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.form-group input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.form-group input:focus {
    border-color: #9b4dca;
    outline: none;
    box-shadow: 0 0 0 3px rgba(155, 77, 202, 0.1);
}

.form-group input[readonly] {
    background-color: #f5f5f5;
    color: #666;
    cursor: not-allowed;
}

.field-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
    color: #666;
    font-style: italic;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.btn-save, .btn-cancel {
    padding: 12px 25px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-save {
    background: linear-gradient(135deg, #9b4dca 0%, #7b2cbf 100%);
    color: white;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(155, 77, 202, 0.4);
}

.btn-cancel {
    background: #f5f5f5;
    color: #666;
}

.btn-cancel:hover {
    background: #e0e0e0;
}

.btn-save img, .btn-cancel img {
    width: 16px;
    height: 16px;
}

.btn-save img {
    filter: brightness(0) invert(1);
}

/* Sección de actividad */
.activity-section {
    margin-bottom: 30px;
}

.activity-section h3 {
    margin-bottom: 15px;
    color: #333;
    font-size: 1.3rem;
}

.status-distribution {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.status-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    background: #f9f9f9;
    border-radius: 10px;
}

.status-count {
    font-weight: 600;
    color: #333;
}

.no-activity {
    text-align: center;
    color: #666;
    font-style: italic;
    padding: 40px;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.action-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 12px;
    text-decoration: none;
    color: #333;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.action-card:hover {
    background: #9b4dca;
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(155, 77, 202, 0.3);
}

.action-card img {
    width: 30px;
    height: 30px;
    transition: filter 0.3s ease;
}

.action-card:hover img {
    filter: brightness(0) invert(1);
}

/* Sección de seguridad */
.security-tips {
    background: #f0f9ff;
    border: 2px solid #e0f2fe;
    border-radius: 10px;
    padding: 20px;
    margin: 20px 0;
}

.security-tips h4 {
    margin: 0 0 10px 0;
    color: #0369a1;
}

.security-tips ul {
    margin: 0;
    padding-left: 20px;
    color: #0369a1;
}

.security-tips li {
    margin-bottom: 5px;
}

.security-info {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #f5f5f5;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    padding: 15px;
    background: #f9f9f9;
    border-radius: 10px;
}

.info-item img {
    width: 24px;
    height: 24px;
}

.info-item strong {
    display: block;
    margin-bottom: 5px;
    color: #333;
}

.info-item p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .profile-header {
        padding: 30px 20px;
    }

    .header-content {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }

    .user-info h1 {
        font-size: 2rem;
    }

    .profile-tabs {
        flex-direction: column;
        gap: 5px;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .form-actions {
        flex-direction: column;
    }

    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }

    .status-distribution {
        flex-direction: column;
    }
}
</style>

<script>
function showTab(tabName) {
    // Ocultar todas las pestañas
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.classList.remove('active'));
    
    // Remover clase active de todos los botones
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    // Mostrar la pestaña seleccionada
    document.getElementById(tabName).classList.add('active');
    
    // Agregar clase active al botón correspondiente
    event.target.closest('.tab-btn').classList.add('active');
}

// Validación de contraseñas
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (newPassword && confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Las contraseñas no coinciden');
    } else {
        this.setCustomValidity('');
    }
});

// Validación de formulario de seguridad
document.querySelector('.security-form').addEventListener('submit', function(e) {
    const currentPassword = document.getElementById('current_password').value;
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword && !currentPassword) {
        e.preventDefault();
        alert('Debes proporcionar tu contraseña actual para cambiarla');
        return;
    }
    
    if (newPassword && newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Las contraseñas nuevas no coinciden');
        return;
    }
    
    if (newPassword && newPassword.length < 6) {
        e.preventDefault();
        alert('La nueva contraseña debe tener al menos 6 caracteres');
        return;
    }
});

// Mostrar/ocultar contraseña
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
}
</script>