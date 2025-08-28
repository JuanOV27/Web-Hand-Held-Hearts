<div class="admin-management">
    <div class="management-header">
        <h1>Mi Perfil</h1>
        <a href="index.php?controller=admin&action=dashboard" class="btn-back">
            <img src="public/icons/cancelar.png" alt="Volver">
            Volver al Dashboard
        </a>
    </div>

    <div class="profile-container">
        <!-- Información del perfil -->
        <div class="profile-info">
            <div class="profile-avatar">
                <img src="public/icons/jefe-de-equipo.png" alt="Avatar">
                <div class="profile-badge">ADMIN</div>
            </div>
            
            <div class="profile-details">
                <h2><?php echo htmlspecialchars($userData['username']); ?></h2>
                <p class="profile-email"><?php echo htmlspecialchars($userData['email']); ?></p>
                <p class="profile-role">Administrador del Sistema</p>
                <p class="profile-since">Miembro desde: <?php echo date('d/m/Y', strtotime($userData['created_at'])); ?></p>
            </div>
        </div>

        <!-- Formulario de edición -->
        <div class="profile-edit">
            <h3>Editar Información</h3>
            
            <form action="index.php?controller=admin&action=profile" method="POST" class="profile-form">
                <div class="form-section">
                    <h4>Información Personal</h4>
                    
                    <div class="form-group">
                        <label for="username">Nombre de Usuario</label>
                        <input type="text" id="username" name="username" 
                               value="<?php echo htmlspecialchars($userData['username']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Correo Electrónico</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($userData['email']); ?>" required>
                    </div>
                </div>

                <div class="form-section">
                    <h4>Cambiar Contraseña</h4>
                    <p class="form-note">Deja los campos vacíos si no deseas cambiar la contraseña</p>
                    
                    <div class="form-group">
                        <label for="current_password">Contraseña Actual</label>
                        <input type="password" id="current_password" name="current_password" 
                               placeholder="Ingresa tu contraseña actual">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">Nueva Contraseña</label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Ingresa tu nueva contraseña">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Nueva Contraseña</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Confirma tu nueva contraseña">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-save-profile">
                        <img src="public/icons/marca-de-verificacion.png" alt="Guardar">
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Estadísticas del administrador -->
    <div class="admin-stats">
        <h3>Estadísticas de Actividad</h3>
        
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-icon">
                    <img src="public/icons/empleado.png" alt="Empleados">
                </div>
                <div class="stat-content">
                    <h4>Empleados Gestionados</h4>
                    <span class="stat-number">12</span>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <img src="public/icons/agregar-producto.png" alt="Productos">
                </div>
                <div class="stat-content">
                    <h4>Productos Añadidos</h4>
                    <span class="stat-number">45</span>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <img src="public/icons/ventas.png" alt="Ventas">
                </div>
                <div class="stat-content">
                    <h4>Ventas Supervisadas</h4>
                    <span class="stat-number">234</span>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <img src="public/icons/auditoria.png" alt="Reportes">
                </div>
                <div class="stat-content">
                    <h4>Reportes Generados</h4>
                    <span class="stat-number">18</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Actividad reciente del admin -->
    <div class="admin-recent-activity">
        <h3>Tu Actividad Reciente</h3>
        
        <div class="activity-timeline">
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <h5>Nuevo empleado registrado</h5>
                    <p>Registraste al empleado "juan_empleado" en el sistema</p>
                    <span class="timeline-date">Hace 2 horas</span>
                </div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <h5>Producto actualizado</h5>
                    <p>Modificaste el stock del producto "Figura Premium"</p>
                    <span class="timeline-date">Hace 4 horas</span>
                </div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <h5>Reporte de ventas generado</h5>
                    <p>Generaste el reporte de ventas mensual</p>
                    <span class="timeline-date">Hace 1 día</span>
                </div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <h5>Configuración actualizada</h5>
                    <p>Actualizaste las configuraciones del sistema</p>
                    <span class="timeline-date">Hace 2 días</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validación del formulario de perfil
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.profile-form');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const currentPassword = document.getElementById('current_password');

    form.addEventListener('submit', function(e) {
        // Validar contraseñas si se está intentando cambiar
        if (newPassword.value || confirmPassword.value || currentPassword.value) {
            if (!currentPassword.value) {
                e.preventDefault();
                systemMessages.showWarning('Debes ingresar tu contraseña actual para cambiarla');
                return;
            }

            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                systemMessages.showWarning('Las nuevas contraseñas no coinciden');
                return;
            }

            if (newPassword.value.length < 6) {
                e.preventDefault();
                systemMessages.showWarning('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }
        }
    });
});
</script>

<style>
/* Estilos específicos para el perfil */
.profile-container {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 30px;
    margin-bottom: 30px;
}

.profile-info {
    background: var(--admin-card-bg);
    padding: 30px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    text-align: center;
    height: fit-content;
}

.profile-avatar {
    position: relative;
    display: inline-block;
    margin-bottom: 20px;
}

.profile-avatar img {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--admin-primary), var(--admin-secondary));
    padding: 20px;
    filter: brightness(0) invert(1);
}

.profile-badge {
    position: absolute;
    bottom: 0;
    right: 0;
    background: var(--admin-warning);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: bold;
}

.profile-details h2 {
    margin: 0 0 10px 0;
    color: var(--admin-text);
    font-size: 1.8rem;
}

.profile-email {
    color: var(--admin-primary);
    font-weight: 500;
    margin: 0 0 5px 0;
}

.profile-role {
    color: var(--admin-warning);
    font-weight: 600;
    margin: 0 0 10px 0;
}

.profile-since {
    color: var(--admin-text-light);
    font-size: 0.9rem;
    margin: 0;
}

.profile-edit {
    background: var(--admin-card-bg);
    padding: 30px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
}

.profile-edit h3 {
    margin: 0 0 25px 0;
    color: var(--admin-text);
    font-size: 1.5rem;
}

.form-section {
    margin-bottom: 30px;
    padding-bottom: 25px;
    border-bottom: 1px solid var(--admin-border);
}

.form-section:last-of-type {
    border-bottom: none;
}

.form-section h4 {
    margin: 0 0 15px 0;
    color: var(--admin-text);
    font-size: 1.2rem;
}

.form-note {
    margin: 0 0 20px 0;
    color: var(--admin-text-light);
    font-size: 0.9rem;
    font-style: italic;
}

.btn-save-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px 30px;
    background: var(--admin-success);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-save-profile:hover {
    background: #059669;
}

.btn-save-profile img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.admin-stats {
    background: var(--admin-card-bg);
    padding: 30px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
    margin-bottom: 30px;
}

.admin-stats h3 {
    margin: 0 0 25px 0;
    color: var(--admin-text);
    font-size: 1.5rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: var(--admin-bg);
    border-radius: 8px;
    border-left: 4px solid var(--admin-primary);
}

.stat-item .stat-icon {
    width: 50px;
    height: 50px;
    background: var(--admin-primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-item .stat-icon img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.stat-content h4 {
    margin: 0 0 5px 0;
    color: var(--admin-text);
    font-size: 1rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: var(--admin-primary);
}

.admin-recent-activity {
    background: var(--admin-card-bg);
    padding: 30px;
    border-radius: var(--admin-radius);
    box-shadow: var(--admin-shadow);
}

.admin-recent-activity h3 {
    margin: 0 0 25px 0;
    color: var(--admin-text);
    font-size: 1.5rem;
}

.activity-timeline {
    position: relative;
    padding-left: 30px;
}

.activity-timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--admin-border);
}

.timeline-item {
    position: relative;
    margin-bottom: 25px;
    padding-bottom: 25px;
}

.timeline-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
}

.timeline-dot {
    position: absolute;
    left: -37px;
    top: 5px;
    width: 12px;
    height: 12px;
    background: var(--admin-primary);
    border-radius: 50%;
    border: 3px solid var(--admin-card-bg);
}

.timeline-content h5 {
    margin: 0 0 5px 0;
    color: var(--admin-text);
    font-size: 1.1rem;
}

.timeline-content p {
    margin: 0 0 8px 0;
    color: var(--admin-text-light);
    font-size: 0.95rem;
}

.timeline-date {
    font-size: 0.8rem;
    color: var(--admin-text-light);
    font-style: italic;
}

/* Responsive para perfil */
@media (max-width: 768px) {
    .profile-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-item {
        flex-direction: column;
        text-align: center;
    }
    
    .activity-timeline {
        padding-left: 20px;
    }
    
    .timeline-dot {
        left: -27px;
    }
}
</style>