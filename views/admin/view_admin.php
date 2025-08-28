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
            <h1 class="admin-title">Gestión de Admin</h1>
            
            <div class="admin-search">
                <input type="text" placeholder="Busque el usuario del admin" readonly value="<?php echo htmlspecialchars($adminData['username']); ?>">
                <button type="button">🔍</button>
            </div>
        </div>

        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php?controller=admin&action=manageAdmins">Listado de admins</a>
            <span>/</span>
            <span>Admin#<?php echo $adminData['id']; ?></span>
            <span>/</span>
            <span class="current">Perfil</span>
        </div>

        <!-- Vista del perfil del administrador mejorada -->
        <div class="admin-profile-container">
            <!-- Sección principal del perfil -->
            <div class="profile-main-section">
                <!-- Avatar y información básica -->
                <div class="profile-header">
                    <div class="profile-avatar-large">
                        <?php if (!empty($adminData['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($adminData['photo']); ?>" 
                                 alt="<?php echo htmlspecialchars($adminData['first_name']); ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder-large">
                                <?php echo strtoupper(substr($adminData['first_name'], 0, 1) . substr($adminData['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="profile-badge">ADMIN</div>
                    </div>
                    
                    <div class="profile-basic-info">
                        <h1 class="profile-name">
                            <?php echo htmlspecialchars($adminData['first_name'] . ' ' . $adminData['last_name']); ?>
                        </h1>
                        <div class="profile-role">Administrador del Sistema</div>
                        <div class="profile-username">@<?php echo htmlspecialchars($adminData['username']); ?></div>
                        <div class="profile-id">ID: <?php echo $adminData['id']; ?></div>
                    </div>
                </div>

                <!-- Información detallada en tarjetas -->
                <div class="profile-details-grid">
                    <!-- Información Personal -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">👤</div>
                            <h3>Información Personal</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Nombre Completo:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($adminData['first_name'] . ' ' . $adminData['last_name']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Identificación:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($adminData['identification'] ?? 'No registrada'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Edad:</span>
                                <span class="detail-value"><?php echo $adminData['age'] ?? 'No registrada'; ?> años</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Fecha de Nacimiento:</span>
                                <span class="detail-value">
                                    <?php 
                                        if (!empty($adminData['birthdate'])) {
                                            echo date('d/m/Y', strtotime($adminData['birthdate']));
                                        } else {
                                            echo 'No registrada';
                                        }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información de Contacto -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">📧</div>
                            <h3>Contacto</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Correo Electrónico:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($adminData['email']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Teléfono:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($adminData['phone'] ?? 'No registrado'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Estadísticas -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">📊</div>
                            <h3>Estadísticas</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Ventas Exitosas:</span>
                                <span class="detail-value highlight"><?php echo number_format($adminData['successful_sales']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Total de Ventas:</span>
                                <span class="detail-value"><?php echo number_format($adminData['total_sales']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Drops Creados:</span>
                                <span class="detail-value highlight"><?php echo number_format($adminData['drops_created']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Información del Sistema -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">⚙️</div>
                            <h3>Sistema</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row">
                                <span class="detail-label">Fecha de Ingreso:</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($adminData['created_at'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Última Actualización:</span>
                                <span class="detail-value">
                                    <?php 
                                        if (!empty($adminData['updated_at'])) {
                                            echo date('d/m/Y H:i', strtotime($adminData['updated_at']));
                                        } else {
                                            echo 'Nunca';
                                        }
                                    ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Estado:</span>
                                <span class="detail-value">
                                    <span class="status-badge status-active">Activo</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información Bancaria -->
                    <div class="detail-card">
                        <div class="card-header">
                            <div class="card-icon">💳</div>
                            <h3>Datos Bancarios</h3>
                        </div>
                        <div class="card-content">
                            <div class="detail-row full-width">
                                <span class="detail-label">Método de Pago:</span>
                                <div class="detail-value-large">
                                    <?php 
                                        $paymentMethod = $adminData['payment_method'] ?? 'No registrado';
                                        if (strlen($paymentMethod) > 100) {
                                            echo htmlspecialchars(substr($paymentMethod, 0, 100)) . '...';
                                        } else {
                                            echo htmlspecialchars($paymentMethod);
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de acción principales -->
        <div class="profile-actions">
            <button class="action-btn-profile btn-drops" 
                    onclick="window.location.href='index.php?controller=admin&action=adminDrops&id=<?php echo $adminData['id']; ?>'">
                📊 Ver Drops y Ventas
            </button>
            
            <button class="action-btn-profile btn-edit-profile" 
                    onclick="window.location.href='index.php?controller=admin&action=editAdmin&id=<?php echo $adminData['id']; ?>'">
                ✏️ Editar Perfil
            </button>
            
            <?php if ($adminData['id'] != $_SESSION['user_id']): ?>
                <button class="action-btn-profile btn-delete-profile" 
                        onclick="deleteAdmin(<?php echo $adminData['id']; ?>, '<?php echo htmlspecialchars($adminData['first_name'] . ' ' . $adminData['last_name']); ?>')">
                    🗑️ Eliminar Administrador
                </button>
            <?php endif; ?>
            
            <button class="action-btn-profile btn-back" 
                    onclick="window.location.href='index.php?controller=admin&action=manageAdmins'">
                ← Volver a la Lista
            </button>
        </div>
    </div>
</div>

<style>
/* Estilos para la vista de perfil mejorada */
.breadcrumb {
    margin-bottom: 30px;
    font-size: 14px;
    color: #666;
    display: flex;
    align-items: center;
    gap: 8px;
}

.breadcrumb a {
    color: #6366f1;
    text-decoration: none;
    transition: color 0.2s ease;
}

.breadcrumb a:hover {
    color: #4f46e5;
}

.breadcrumb .current {
    color: #333;
    font-weight: 500;
}

.admin-profile-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 4px 25px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 30px;
}

.profile-main-section {
    padding: 40px;
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 40px;
    padding-bottom: 30px;
    border-bottom: 2px solid #f1f5f9;
}

.profile-avatar-large {
    position: relative;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 30px rgba(99, 102, 241, 0.3);
}

.profile-avatar-large img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder-large {
    font-size: 36px;
    font-weight: bold;
    color: white;
}

.profile-badge {
    position: absolute;
    bottom: -5px;
    right: -5px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    border: 3px solid white;
}

.profile-basic-info {
    flex: 1;
}

.profile-name {
    font-size: 36px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 10px 0;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.profile-role {
    font-size: 18px;
    color: #64748b;
    font-weight: 500;
    margin-bottom: 8px;
}

.profile-username {
    font-size: 16px;
    color: #6366f1;
    font-weight: 600;
    margin-bottom: 8px;
}

.profile-id {
    font-size: 14px;
    color: #94a3b8;
    font-weight: 500;
}

.profile-details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
}

.detail-card {
    background: #f8fafc;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    transition: all 0.3s ease;
}

.detail-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.card-header {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.card-icon {
    font-size: 24px;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.card-content {
    padding: 25px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.detail-row:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.detail-row.full-width {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
}

.detail-label {
    font-weight: 600;
    color: #374151;
    font-size: 14px;
}

.detail-value {
    color: #6b7280;
    font-weight: 500;
    text-align: right;
}

.detail-value.highlight {
    background: linear-gradient(135deg, #10b981, #059669);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 700;
    font-size: 16px;
}

.detail-value-large {
    background: #f1f5f9;
    padding: 15px;
    border-radius: 10px;
    color: #374151;
    font-size: 14px;
    line-height: 1.5;
    width: 100%;
    word-wrap: break-word;
}

.status-badge {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.profile-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 20px;
}

.action-btn-profile {
    padding: 15px 30px;
    border: none;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: white;
}

.btn-drops {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
}

.btn-edit-profile {
    background: linear-gradient(135deg, #84cc16, #65a30d);
}

.btn-delete-profile {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.btn-back {
    background: linear-gradient(135deg, #6b7280, #4b5563);
}

.action-btn-profile:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

/* Responsive */
@media (max-width: 768px) {
    .profile-header {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
    
    .profile-basic-info {
        text-align: center;
    }
    
    .profile-details-grid {
        grid-template-columns: 1fr;
    }
    
    .profile-actions {
        flex-direction: column;
    }
    
    .action-btn-profile {
        justify-content: center;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .detail-value {
        text-align: left;
    }
}
</style>

<script>
// Eliminar administrador con confirmación
function deleteAdmin(adminId, adminName) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showDelete(
            `¿Estás seguro de que quieres eliminar al administrador "${adminName}"? Esta acción cambiará su rol a cliente y no podrá acceder al panel de administración.`,
            function() {
                // Crear formulario para eliminar
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php?controller=admin&action=manageAdmins';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'admin_id';
                idInput.value = adminId;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        );
    } else {
        if (confirm(`¿Estás seguro de que quieres eliminar al administrador "${adminName}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'index.php?controller=admin&action=manageAdmins';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'admin_id';
            idInput.value = adminId;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
}
</script>