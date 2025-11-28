<?php
// Renderizar mensajes del sistema
echo renderSystemMessages();

// 🔒 VERIFICAR SI EL PEDIDO ESTÁ BLOQUEADO POR PAGO RECHAZADO
$isBlocked = hasRejectedPayment($order['id']);
$rejectionReason = $isBlocked ? getLastRejectionReason($order['id']) : null;

echo renderSystemMessages();

// 🚫 MOSTRAR ALERTA DE BLOQUEO SI APLICA
if ($isBlocked): ?>
<div class="payment-blocked-alert">
    <div class="blocked-alert-container">
        <div class="blocked-icon">
            <img src="public/icons/advertencia.png" alt="Bloqueado">
        </div>
        <div class="blocked-content">
            <h3>🚫 PEDIDO BLOQUEADO - PAGO RECHAZADO</h3>
            <p><strong>Este pedido está completamente bloqueado debido a un pago rechazado.</strong></p>
            
            <?php if ($rejectionReason): ?>
            <div class="rejection-reason">
                <h4>📋 Motivo del rechazo:</h4>
                <p><?php echo nl2br(htmlspecialchars($rejectionReason)); ?></p>
            </div>
            <?php endif; ?>
            
            <div class="blocked-actions">
                <h4>🔓 Para desbloquear este pedido:</h4>
                <ol>
                    <li><strong>El cliente debe:</strong> Subir un nuevo comprobante de pago corregido</li>
                    <li><strong>Un administrador debe:</strong> Verificar y aprobar el nuevo comprobante</li>
                    <li><strong>Solo entonces:</strong> El pedido se desbloqueará automáticamente</li>
                </ol>
            </div>
            
            <div class="blocked-restrictions">
                <h4>❌ Acciones bloqueadas:</h4>
                <ul>
                    <li>Avanzar entre fases</li>
                    <li>Cambiar estados del pedido</li>
                    <li>Subir evidencias de trabajo</li>
                    <li>Cualquier progreso en la producción</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.payment-blocked-alert {
    background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
    border: 3px solid #f44336;
    border-radius: 15px;
    margin: 20px 0 30px 0;
    box-shadow: 0 8px 25px rgba(244, 67, 54, 0.3);
    animation: blockPulse 2s infinite;
}

@keyframes blockPulse {
    0%, 100% { box-shadow: 0 8px 25px rgba(244, 67, 54, 0.3); }
    50% { box-shadow: 0 12px 35px rgba(244, 67, 54, 0.5); }
}

.blocked-alert-container {
    display: flex;
    gap: 20px;
    padding: 25px;
    align-items: flex-start;
}

.blocked-icon {
    flex-shrink: 0;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(244, 67, 54, 0.4);
}

.blocked-icon img {
    width: 32px;
    height: 32px;
    filter: brightness(0) invert(1);
}

.blocked-content {
    flex: 1;
}

.blocked-content h3 {
    color: #d32f2f;
    margin: 0 0 15px 0;
    font-size: 1.4rem;
    font-weight: bold;
}

.blocked-content p {
    color: #5d4037;
    margin: 0 0 20px 0;
    font-size: 1.1rem;
}

.rejection-reason {
    background: rgba(244, 67, 54, 0.1);
    border-left: 4px solid #f44336;
    padding: 15px;
    margin: 15px 0;
    border-radius: 0 8px 8px 0;
}

.rejection-reason h4 {
    color: #d32f2f;
    margin: 0 0 10px 0;
    font-size: 1.1rem;
}

.rejection-reason p {
    color: #5d4037;
    margin: 0;
    font-style: italic;
    background: white;
    padding: 10px;
    border-radius: 5px;
}

.blocked-actions, .blocked-restrictions {
    margin: 20px 0;
}

.blocked-actions h4, .blocked-restrictions h4 {
    color: #d32f2f;
    margin: 0 0 10px 0;
    font-size: 1.1rem;
}

.blocked-actions ol {
    color: #5d4037;
    padding-left: 20px;
}

.blocked-actions li {
    margin: 8px 0;
    font-weight: 500;
}

.blocked-restrictions ul {
    color: #5d4037;
    padding-left: 20px;
}

.blocked-restrictions li {
    margin: 5px 0;
}

/* Deshabilitar botones cuando está bloqueado */
.payment-blocked-alert ~ .order-detail-layout .btn-advance-phase,
.payment-blocked-alert ~ .order-detail-layout .btn-upload-evidence,
.payment-blocked-alert ~ .order-detail-layout .btn-update-status,
.payment-blocked-alert ~ .order-detail-layout .btn-start-phase {
    opacity: 0.4;
    pointer-events: none;
    cursor: not-allowed;
    position: relative;
}

.payment-blocked-alert ~ .order-detail-layout .btn-advance-phase::after,
.payment-blocked-alert ~ .order-detail-layout .btn-upload-evidence::after,
.payment-blocked-alert ~ .order-detail-layout .btn-update-status::after,
.payment-blocked-alert ~ .order-detail-layout .btn-start-phase::after {
    content: "🚫 BLOQUEADO";
    position: absolute;
    top: -25px;
    left: 50%;
    transform: translateX(-50%);
    background: #f44336;
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: bold;
    white-space: nowrap;
}

/* Overlay para formularios bloqueados */
.payment-blocked-alert ~ .order-detail-layout .upload-evidence-section,
.payment-blocked-alert ~ .order-detail-layout .advance-phase,
.payment-blocked-alert ~ .order-detail-layout .status-update-section {
    position: relative;
}

.payment-blocked-alert ~ .order-detail-layout .upload-evidence-section::before,
.payment-blocked-alert ~ .order-detail-layout .advance-phase::before,
.payment-blocked-alert ~ .order-detail-layout .status-update-section::before {
    content: "🚫 SECCIÓN BLOQUEADA\APago rechazado - Acción no disponible";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(244, 67, 54, 0.9);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 10;
    border-radius: 8px;
    font-weight: bold;
    text-align: center;
    font-size: 14px;
    line-height: 1.4;
    white-space: pre-line;
}

@media (max-width: 768px) {
    .blocked-alert-container {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .blocked-content h3 {
        font-size: 1.2rem;
    }
}
</style>

<?php endif;

// Verificar si se puede avanzar a la siguiente fase
function canAdvanceToNextPhase($currentPhase, $orderId, $db) {
    // Verificar si hay evidencias para la fase actual
    if (in_array($currentPhase, ['designing', 'manufacturing', 'finished', 'shipped'])) {
        $evidenceQuery = "SELECT COUNT(*) as evidence_count FROM order_phase_evidence
                         WHERE order_id = :order_id AND phase = :phase";
        $stmt = $db->prepare($evidenceQuery);
        $stmt->execute([':order_id' => $orderId, ':phase' => $currentPhase]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['evidence_count'] > 0;
    }
    return true;
}

// Obtener evidencias de fases
$database = new Database();
$db = $database->getConnection();

$evidenceQuery = "SELECT * FROM order_phase_evidence WHERE order_id = :order_id ORDER BY phase, created_at";
$stmt = $db->prepare($evidenceQuery);
$stmt->execute([':order_id' => $order['id']]);
$phaseEvidences = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar evidencias por fase
$evidencesByPhase = [];
foreach ($phaseEvidences as $evidence) {
    $evidencesByPhase[$evidence['phase']][] = $evidence;;
}

// Cargar reseñas existentes del usuario para los productos de esta orden
$productReviews = [];
if ($order['status'] === 'delivered') {
    try {
        require_once 'models/Review.php';
        $reviewModel = new Review();
        
        // CORREGIDO: Usar getUserId() en lugar de $_SESSION['user_id']
        // y verificar que esté disponible la función
        $currentUserId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (function_exists('getUserId') ? getUserId() : $order['user_id']);
        
        $productReviews = $reviewModel->getOrderProductReviews($currentUserId, $order['id']);
        
        error_log("Reseñas cargadas para usuario $currentUserId, orden {$order['id']}: " . count($productReviews) . " productos");
        
    } catch (Exception $e) {
        error_log("Error cargando reseñas: " . $e->getMessage());
        $productReviews = [];
        
        // Opcional: Mostrar mensaje de debug en desarrollo
        if (defined('DEBUG') && DEBUG) {
            echo "<!-- Error cargando reseñas: " . htmlspecialchars($e->getMessage()) . " -->";
        }
    }
}

// Si necesitas verificar que existe al menos un producto para reseñar
$processReport = null;
if ($order['status'] === 'delivered') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Verificar si existe reporte de proceso
        $reportQuery = "SELECT * FROM order_process_reports WHERE order_id = :order_id";
        $stmt = $db->prepare($reportQuery);
        $stmt->execute([':order_id' => $order['id']]);
        $processReport = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error cargando reporte de proceso: " . $e->getMessage());
        $processReport = null;
    }
}
?>

<link rel="stylesheet" href="public/css/style-employee.css">

<div class="order-detail-container">
    <!-- Header del pedido -->
    <div class="order-header">
        <div class="header-left">
            <h1>
                <img src="public/icons/ojo.png" alt="Ver pedido" class="page-icon">
                Pedido #<?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?>
            </h1>
            <p>Gestión completa del pedido</p>
        </div>
        
        <div class="header-actions">
            <a href="index.php?controller=employee&action=manageOrders" class="btn-back">
            <img src="public/icons/cancelar.png" alt="Volver">
            Volver a Pedidos
            </a>
            <!-- <?php if ($order['status'] === 'delivered'): ?>
            <a href="index.php?controller=employee&action=generateProcessReport&order_id=<?php echo $order['id']; ?>" 
               class="btn-download-report">
            <img src="public/icons/informe.png" alt="Generar" style="width:16px;height:16px;">
            Generar Reporte
            </a>
            <a href="index.php?controller=employee&action=downloadProcessReport&order_id=<?php echo $order['id']; ?>" 
               class="btn-download-report">
            <img src="public/icons/carga-en-la-nube.png" alt="Descargar" style="width:16px;height:16px;">
            Descargar Reporte
            </a> 
            <?php endif; ?> -->
        </div>
    </div>

    <!-- Layout principal -->
    <div class="order-detail-layout">
        <!-- Información del pedido -->
        <div class="order-info-panel">
            <div class="panel-header">
                <h3>Información del Pedido</h3>
                <span class="status-badge <?php echo $order['status']; ?>">
                    <?php 
                    $statusLabels = [
                        'pending' => 'Pendiente',
                        'assigned' => 'Asignado (Esperando Pago)',
                        'paid' => 'Pago Verificado (Sin Empleado)',
                        'ready' => 'Listo para Diseño',
                        'designing' => 'Diseño',
                        'manufacturing' => 'Producción',
                        'finished' => 'Terminado',
                        'shipped' => 'Enviado',
                        'delivered' => 'Entregado'
                    ];
                    echo $statusLabels[$order['status']] ?? $order['status'];
                    ?>
                </span>
            </div>

            <div class="order-details-grid">
                <div class="detail-item">
                    <label>ID del Pedido</label>
                    <span><?php echo str_pad($order['id'], 8, '0', STR_PAD_LEFT); ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Cliente</label>
                    <span>
                        <img src="public/icons/usuario.png" alt="Cliente" class="inline-icon">
                        <?php echo htmlspecialchars($order['customer_name']); ?>
                    </span>
                </div>
                
                <div class="detail-item">
                    <label>Email del Cliente</label>
                    <span><?php echo htmlspecialchars($order['customer_email']); ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Fecha de Creación</label>
                    <span><?php echo date('d/m/Y H:i:s', strtotime($order['created_at'])); ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Fecha de Asignación</label>
                    <span><?php echo $order['assigned_at'] ? date('d/m/Y H:i:s', strtotime($order['assigned_at'])) : 'No asignado'; ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Monto Total</label>
                    <span class="amount">$<?php echo number_format($order['total_amount'], 0); ?></span>
                </div>
                
                <div class="detail-item">
                    <label>Teléfono</label>
                    <span>
                        <?php if (!empty($order['contact_phone'])): ?>
                            <a href="tel:<?php echo $order['contact_phone']; ?>" class="phone-link">
                                <img src="public/icons/telefono.png" alt="Teléfono" class="inline-icon">
                                <?php echo htmlspecialchars($order['contact_phone']); ?>
                            </a>
                        <?php else: ?>
                            No proporcionado
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="detail-item">
                    <label>Empleado Asignado</label>
                    <span>
                        <img src="public/icons/empleado.png" alt="Empleado" class="inline-icon">
                        <?php echo htmlspecialchars($order['employee_name']); ?>
                    </span>
                </div>
            </div>

            <div class="order-items">
                <h3>Productos (3)</h3>
                <div class="items-list">
                                            <div class="item-card">
                            <div class="item-info">
                                <h4>Abyss Rex Articulado Premium – Señor de las Profundidades</h4>
                                <div class="item-details">
                                    <span>Cantidad: 1</span>
                                    <span>Precio: $120,000</span>
                                                                    </div>
                                
                                <!-- NUEVA SECCIÓN: Botón para dejar review -->
                                                            </div>
                            <div class="item-total">
                                $120,000                            </div>
                        </div>
                                            <div class="item-card">
                            <div class="item-info">
                                <h4>Pyrodrake Articulado Premium – Dragón Volcánico</h4>
                                <div class="item-details">
                                    <span>Cantidad: 1</span>
                                    <span>Precio: $125,000</span>
                                                                    </div>
                                
                                <!-- NUEVA SECCIÓN: Botón para dejar review -->
                                                            </div>
                            <div class="item-total">
                                $125,000                            </div>
                        </div>
                                            <div class="item-card">
                            <div class="item-info">
                                <h4>Tempest Gigantus Articulado Premium – Titán de las Tormentas</h4>
                                <div class="item-details">
                                    <span>Cantidad: 1</span>
                                    <span>Precio: $130,000</span>
                                                                    </div>
                                
                                <!-- NUEVA SECCIÓN: Botón para dejar review -->
                                                            </div>
                            <div class="item-total">
                                $130,000                            </div>
                        </div>
                                    </div>
            </div>

            <!-- NUEVO: Sistema de progreso de fases -->
            <?php if ($order['status'] === 'ready' || in_array($order['status'], ['designing', 'manufacturing', 'finished', 'shipped'])): ?>
            <div class="phase-progress-section">
                <h4>Progreso de Producción</h4>
                
                <!-- Indicador de progreso visual -->
                <div class="progress-indicator">
                    <?php
                    $allPhases = ['ready', 'designing', 'manufacturing', 'finished', 'shipped'];
                    $currentIndex = array_search($order['status'], $allPhases);
                    $progress = ($currentIndex + 1) / count($allPhases) * 100;
                    ?>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>
                    </div>
                    <p class="progress-text"><?php echo round($progress); ?>% Completado</p>
                </div>
                
                <div class="phases-timeline">
                    <?php
                    $phases = [
                        'ready' => ['name' => 'Listo para Diseño', 'icon' => 'marca-de-verificacion.png'],
                        'designing' => ['name' => 'Diseño', 'icon' => 'boton-editar.png'],
                        'manufacturing' => ['name' => 'Producción', 'icon' => 'llave-inglesa.png'],
                        'finished' => ['name' => 'Terminado', 'icon' => 'marca-de-verificacion.png'],
                        'shipped' => ['name' => 'Enviado', 'icon' => 'entrega-de-pedidos.png']
                    ];
                    
                    $currentPhaseIndex = array_search($order['status'], array_keys($phases));
                    ?>
                    
                    <?php foreach ($phases as $phaseKey => $phaseInfo): ?>
                        <?php 
                        $phaseIndex = array_search($phaseKey, array_keys($phases));
                        $isCompleted = $phaseIndex < $currentPhaseIndex;
                        $isCurrent = $phaseIndex === $currentPhaseIndex;
                        ?>
                        
                        <div class="phase-item <?php echo $isCompleted ? 'completed' : ($isCurrent ? 'current' : 'pending'); ?>">
                            <div class="phase-indicator">
                                <img src="public/icons/<?php echo $phaseInfo['icon']; ?>" alt="<?php echo $phaseInfo['name']; ?>">
                                <?php if ($isCompleted): ?>
                                <div class="completion-badge">✓</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="phase-content">
                                <h5><?php echo $phaseInfo['name']; ?></h5>
                                
                                <?php if ($isCurrent && $phaseKey !== 'ready'): ?>
                                    <!-- Sección de evidencias para la fase actual -->
                                    <div class="phase-evidence-section">
                                        <h6>📎 Evidencias Requeridas</h6>
                                        <p class="evidence-instruction">
                                            Sube al menos una evidencia para completar esta fase y continuar.
                                        </p>
                                        
                                        <!-- Mostrar evidencias existentes -->
                                        <?php if (isset($evidencesByPhase[$phaseKey])): ?>
                                        <div class="existing-evidence">
                                            <h6>📁 Evidencias Subidas (<?php echo count($evidencesByPhase[$phaseKey]); ?>)</h6>
                                            <?php foreach ($evidencesByPhase[$phaseKey] as $evidence): ?>
                                            <div class="evidence-item">
                                                <img src="public/icons/imagen.png" alt="Evidencia" class="evidence-icon">
                                                <div class="evidence-info">
                                                    <span class="evidence-name"><?php echo htmlspecialchars($evidence['file_name']); ?></span>
                                                    <small class="evidence-description"><?php echo htmlspecialchars($evidence['description']); ?></small>
                                                    <small class="evidence-date">Subido: <?php echo date('d/m/Y H:i', strtotime($evidence['created_at'])); ?></small>
                                                </div>
                                                <a href="<?php echo htmlspecialchars($evidence['file_path']); ?>" target="_blank" class="btn-view-evidence">
                                                    <img src="public/icons/ojo.png" alt="Ver">
                                                </a>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <!-- Formulario para subir evidencia -->
                                        <div class="upload-evidence-section">
                                            <h6>⬆️ Subir Nueva Evidencia</h6>
                                            <form method="POST" action="index.php?controller=employee&action=uploadPhaseEvidence" 
                                                  enctype="multipart/form-data" class="evidence-form">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="phase" value="<?php echo $phaseKey; ?>">
                                                
                                                <div class="form-group">
                                                    <label for="evidence_file_<?php echo $phaseKey; ?>">Archivo de Evidencia:</label>
                                                    <input type="file" id="evidence_file_<?php echo $phaseKey; ?>" name="evidence_file" 
                                                           accept="image/*,application/pdf,.doc,.docx" required>
                                                    <small class="file-info">Formatos permitidos: JPG, PNG, PDF, DOC, DOCX (Máx. 10MB)</small>
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label for="evidence_description_<?php echo $phaseKey; ?>">Descripción:</label>
                                                    <textarea id="evidence_description_<?php echo $phaseKey; ?>" name="evidence_description" 
                                                             rows="3" placeholder="Describe qué muestra esta evidencia y qué trabajo realizaste..." required></textarea>
                                                </div>
                                                
                                                <button type="submit" class="btn-upload-evidence">
                                                    <img src="public/icons/carga-en-la-nube.png" alt="Subir">
                                                    Subir Evidencia
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <!-- Botón para avanzar a la siguiente fase -->
                                    <?php if (isset($evidencesByPhase[$phaseKey]) && count($evidencesByPhase[$phaseKey]) > 0): ?>
                                    <div class="advance-phase">
                                        <?php
                                        $nextPhaseKey = array_keys($phases)[$phaseIndex + 1] ?? null;
                                        if ($nextPhaseKey):
                                        ?>
                                        <form method="POST" action="index.php?controller=employee&action=advanceToNextPhase" 
                                              onsubmit="return confirm('¿Estás seguro de que quieres avanzar a la siguiente fase?\n\nUna vez avanzado, no podrás volver atrás.');">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="next_phase" value="<?php echo $nextPhaseKey; ?>">
                                            
                                            <button type="submit" class="btn-advance-phase">
                                                <img src="public/icons/marca-de-verificacion.png" alt="Avanzar">
                                                ✅ Completar <?php echo $phaseInfo['name']; ?> → <?php echo $phases[$nextPhaseKey]['name']; ?>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="evidence-requirement">
                                        <p class="evidence-required">⚠️ Debes subir al menos una evidencia para continuar</p>
                                        <small>La evidencia documenta el trabajo realizado en esta fase.</small>
                                    </div>
                                    <?php endif; ?>
                                    
                                <?php elseif ($isCompleted): ?>
                                    <!-- Mostrar evidencias de fases completadas -->
                                    <?php if (isset($evidencesByPhase[$phaseKey])): ?>
                                    <div class="completed-evidence">
                                        <p class="completion-status">✅ Fase completada con <?php echo count($evidencesByPhase[$phaseKey]); ?> evidencia(s)</p>
                                        <button onclick="toggleEvidences('<?php echo $phaseKey; ?>')" class="btn-toggle-evidence">
                                            📁 Ver Evidencias
                                        </button>
                                        <div id="evidences_<?php echo $phaseKey; ?>" class="evidence-list" style="display: none;">
                                            <?php foreach ($evidencesByPhase[$phaseKey] as $evidence): ?>
                                            <div class="evidence-item completed">
                                                <img src="public/icons/imagen.png" alt="Evidencia" class="evidence-icon">
                                                <div class="evidence-info">
                                                    <a href="<?php echo htmlspecialchars($evidence['file_path']); ?>" target="_blank" class="evidence-link">
                                                        <?php echo htmlspecialchars($evidence['file_name']); ?>
                                                    </a>
                                                    <small><?php echo htmlspecialchars($evidence['description']); ?></small>
                                                    <small class="evidence-date"><?php echo date('d/m/Y H:i', strtotime($evidence['created_at'])); ?></small>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                <?php elseif ($phaseKey === 'ready'): ?>
                                    <p class="ready-status">✅ Todo listo para iniciar el diseño</p>
                                    <?php if ($isCurrent): ?>
                                    <div class="start-design-action">
                                        <form method="POST" action="index.php?controller=employee&action=advanceToNextPhase"
                                              onsubmit="return confirm('¿Estás listo para comenzar la fase de diseño?');">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <input type="hidden" name="next_phase" value="designing">
                                            
                                            <button type="submit" class="btn-start-phase">
                                                <img src="public/icons/boton-editar.png" alt="Iniciar">
                                                🎨 Iniciar Diseño
                                            </button>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                    
                                <?php else: ?>
                                    <p class="phase-pending">⏳ Esperando completar fases anteriores</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- 🆕 REEMPLAZAR COMPLETAMENTE LA SECCIÓN "shipped" CON ESTE CÓDIGO -->
<?php if ($order['status'] === 'shipped'): ?>
<div class="employee-delivery-actions">
    <h5>🚚 Sistema de Confirmación de Entrega</h5>
    <p>El pedido ha sido enviado. Ahora tanto tú como el cliente pueden confirmar la entrega independientemente.</p>
    
    <!-- Estado de confirmación -->
    <div class="delivery-status-info">
        <h6>📋 Estado de Confirmación</h6>
        <div class="confirmation-status">
            <div class="status-item <?php echo !empty($order['customer_confirmed_at']) ? 'confirmed' : 'pending'; ?>">
                <img src="public/icons/usuario.png" alt="Cliente">
                <span>Cliente: <?php echo !empty($order['customer_confirmed_at']) ? '✅ Confirmado' : '⏳ Pendiente'; ?></span>
                <?php if (!empty($order['customer_confirmed_at'])): ?>
                    <small><?php echo date('d/m/Y H:i', strtotime($order['customer_confirmed_at'])); ?></small>
                <?php endif; ?>
            </div>
            
            <div class="status-item <?php echo !empty($order['employee_confirmed_at']) ? 'confirmed' : 'pending'; ?>">
                <img src="public/icons/empleado.png" alt="Empleado">
                <span>Empleado: <?php echo !empty($order['employee_confirmed_at']) ? '✅ Confirmado' : '⏳ Pendiente'; ?></span>
                <?php if (!empty($order['employee_confirmed_at'])): ?>
                    <small><?php echo date('d/m/Y H:i', strtotime($order['employee_confirmed_at'])); ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if (empty($order['employee_confirmed_at'])): ?>
        <!-- Sección de evidencias de entrega -->
        <div class="delivery-evidence-section">
            <h6>📎 Evidencia de Entrega</h6>
            <p class="evidence-instruction-delivery">
                Sube evidencia de que el pedido fue entregado correctamente (fotos, comprobantes, guías de rastreo, etc.)
            </p>

            <!-- Mostrar evidencias existentes para la fase shipped -->
            <?php if (isset($evidencesByPhase['shipped']) && count($evidencesByPhase['shipped']) > 0): ?>
            <div class="existing-evidence-delivery">
                <h6>📁 Evidencias Subidas (<?php echo count($evidencesByPhase['shipped']); ?>)</h6>
                <?php foreach ($evidencesByPhase['shipped'] as $evidence): ?>
                <div class="evidence-item-delivery">
                    <img src="public/icons/imagen.png" alt="Evidencia" class="evidence-icon">
                    <div class="evidence-info">
                        <span class="evidence-name"><?php echo htmlspecialchars($evidence['file_name']); ?></span>
                        <small class="evidence-description"><?php echo htmlspecialchars($evidence['description']); ?></small>
                        <small class="evidence-date">Subido: <?php echo date('d/m/Y H:i', strtotime($evidence['created_at'])); ?></small>
                    </div>
                    <a href="<?php echo htmlspecialchars($evidence['file_path']); ?>" target="_blank" class="btn-view-evidence-delivery">
                        <img src="public/icons/ojo.png" alt="Ver">
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-evidence-delivery">
                <p>⚠️ Aún no has subido evidencia de entrega</p>
            </div>
            <?php endif; ?>

            <!-- Formulario para subir evidencia de entrega -->
            <div class="upload-evidence-delivery">
                <h6>⬆️ Subir Evidencia de Entrega</h6>
                <form method="POST" action="index.php?controller=employee&action=uploadPhaseEvidence"
                      enctype="multipart/form-data" class="evidence-form-delivery">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <input type="hidden" name="phase" value="shipped">

                    <div class="form-group">
                        <label for="evidence_file_shipped">Archivo de Evidencia:</label>
                        <input type="file" id="evidence_file_shipped" name="evidence_file"
                               accept="image/*,application/pdf,.doc,.docx" required>
                        <small class="file-info">Formatos: JPG, PNG, PDF, DOC, DOCX (Máx. 10MB)</small>
                    </div>

                    <div class="form-group">
                        <label for="evidence_description_shipped">Descripción:</label>
                        <textarea id="evidence_description_shipped" name="evidence_description"
                                 rows="3" placeholder="Ej: Foto del paquete entregado, comprobante de entrega firmado, número de guía de rastreo..." required></textarea>
                    </div>

                    <button type="submit" class="btn-upload-evidence-delivery">
                        <img src="public/icons/carga-en-la-nube.png" alt="Subir">
                        Subir Evidencia
                    </button>
                </form>
            </div>
        </div>

        <!-- Formulario de confirmación del empleado -->
        <div class="employee-confirm-form">
            <h6>✅ Confirmar Entrega como Empleado</h6>
            <p>Confirma que el pedido ha sido entregado exitosamente al cliente.</p>

            <form method="POST" action="index.php?controller=employee&action=confirmDelivery" class="confirm-delivery-form">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">

                <div class="form-group">
                    <label for="delivery_notes">Notas de Entrega:</label>
                    <textarea name="delivery_notes" id="delivery_notes" rows="3"
                             placeholder="Detalles sobre la entrega, estado del pedido, etc."></textarea>
                </div>

                <button type="submit" class="btn-confirm-delivery"
                        onclick="return confirm('¿Confirmas que este pedido ha sido entregado exitosamente?')">
                    <img src="public/icons/me-gusta.png" alt="Confirmar">
                    ✅ Confirmar Entrega
                </button>

                <?php if (!empty($order['customer_confirmed_at'])): ?>
                    <div class="info-note">
                        ℹ️ El cliente ya confirmó la recepción. Tu confirmación completará el proceso.
                    </div>
                <?php else: ?>
                    <div class="info-note">
                        ℹ️ Puedes confirmar independientemente del cliente. El pedido se marcará como entregado.
                    </div>
                <?php endif; ?>
            </form>
        </div>
    <?php else: ?>
        <!-- Ya confirmado por empleado -->
        <div class="already-confirmed">
            <div class="success-message">
                <img src="public/icons/celebracion.png" alt="Completado">
                <h6>✅ ¡Entrega Confirmada!</h6>
                <p>Ya confirmaste la entrega de este pedido el <?php echo date('d/m/Y H:i', strtotime($order['employee_confirmed_at'])); ?></p>

                <?php if (!empty($order['customer_confirmed_at']) && !empty($order['employee_confirmed_at'])): ?>
                    <div class="both-confirmed-notice">
                        🎉 <strong>Proceso completado:</strong> Tanto tú como el cliente han confirmado la entrega.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mostrar evidencias de entrega -->
            <?php if (isset($evidencesByPhase['shipped']) && count($evidencesByPhase['shipped']) > 0): ?>
            <div class="confirmed-delivery-evidence">
                <h6>📁 Evidencias de Entrega (<?php echo count($evidencesByPhase['shipped']); ?>)</h6>
                <?php foreach ($evidencesByPhase['shipped'] as $evidence): ?>
                <div class="evidence-item-delivery completed">
                    <img src="public/icons/imagen.png" alt="Evidencia" class="evidence-icon">
                    <div class="evidence-info">
                        <a href="<?php echo htmlspecialchars($evidence['file_path']); ?>" target="_blank" class="evidence-link">
                            <?php echo htmlspecialchars($evidence['file_name']); ?>
                        </a>
                        <small><?php echo htmlspecialchars($evidence['description']); ?></small>
                        <small class="evidence-date"><?php echo date('d/m/Y H:i', strtotime($evidence['created_at'])); ?></small>
                    </div>
                    <a href="<?php echo htmlspecialchars($evidence['file_path']); ?>" target="_blank" class="btn-view-evidence-delivery">
                        <img src="public/icons/ojo.png" alt="Ver">
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
                
                <!-- Mostrar reporte si está disponible -->
                <?php if ($order['status'] === 'delivered' && $processReport): ?>
                <div class="process-report-section">
                    <div class="report-card">
                        <div class="report-icon">
                            <img src="public/icons/informe.png" alt="Reporte">
                        </div>
                        <div class="report-info">
                            <h5>📋 Reporte de Proceso Generado</h5>
                            <p>El reporte completo del proceso de producción está disponible para descarga.</p>
                            <small>Generado: <?php echo date('d/m/Y H:i', strtotime($processReport['generated_at'])); ?></small>
                        </div>
                        <div class="report-actions">
                            <a href="index.php?controller=employee&action=downloadProcessReport&order_id=<?php echo $order['id']; ?>" 
                               class="btn-download-final-report">
                                <img src="public/icons/carga-en-la-nube.png" alt="Descargar">
                                Descargar Reporte
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Sistema de actualización manual (para compatibilidad con estados no automatizados) -->
            <?php if (!in_array($order['status'], ['ready', 'designing', 'manufacturing', 'finished', 'shipped', 'delivered'])): ?>
                <div class="status-update-section">
                    <h4>Actualizar Estado del Pedido</h4>
                    <form method="POST" action="index.php?controller=employee&action=updateOrderStatus" class="status-form">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">Nuevo Estado</label>
                                <select id="status" name="status" required>
                                    <option value="">Seleccionar estado</option>
                                    <?php if ($order['status'] === 'assigned'): ?>
                                        <option value="ready">Listo para Diseño</option>
                                    <?php elseif ($order['status'] === 'paid'): ?>
                                        <option value="ready">Listo para Diseño</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn-update-status">
                                    <img src="public/icons/boton-editar.png" alt="Actualizar">
                                    Actualizar Estado
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notas del Cambio</label>
                            <textarea id="notes" name="notes" rows="3" 
                                     placeholder="Describe los cambios realizados o información relevante..."></textarea>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Chat con el cliente -->
        <div class="chat-panel">
            <div class="chat-header">
                <h3>
                    <img src="public/icons/bot-conversacional.png" alt="Chat">
                    Chat con Cliente
                </h3>
                <div class="customer-status">
                    <span class="customer-name"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    <div class="online-indicator"></div>
                </div>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <?php if (!empty($chatMessages)): ?>
                    <?php foreach ($chatMessages as $message): ?>
                        <div class="message-bubble <?php echo $message['sender_type']; ?>">
                            <div class="message-content">
                                <p><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            </div>
                            <div class="message-meta">
                                <span class="sender"><?php echo htmlspecialchars($message['username']); ?></span>
                                <span class="time"><?php echo date('H:i', strtotime($message['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-messages">
                        <img src="public/icons/mensaje.png" alt="Sin mensajes">
                        <p>No hay mensajes en este chat</p>
                        <small>Inicia la conversación con el cliente</small>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="chat-input-section">
                <form method="POST" action="index.php?controller=employee&action=sendChatMessage" class="chat-form">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    
                    <div class="input-group">
                        <textarea name="message" id="chatInput" rows="3" 
                                 placeholder="Envía un mensaje al cliente..." required></textarea>
                        <button type="submit" class="btn-send">
                            <img src="public/icons/enviar.png" alt="Enviar">
                        </button>
                    </div>
                </form>
                
                <div class="chat-actions">
                    <button class="btn-template" onclick="insertTemplate('verification')">
                        💳 Solicitar verificación
                    </button>
                    <button class="btn-template" onclick="insertTemplate('update')">
                        📋 Actualización de estado
                    </button>
                    <button class="btn-template" onclick="insertTemplate('completion')">
                        ✅ Pedido completado
                    </button>
                </div>
            </div>
        </div>

        <!-- Historial del pedido -->
        <div class="history-panel">
            <div class="panel-header">
                <h3>
                    <img src="public/icons/expediente.png" alt="Historial">
                    Historial del Pedido
                </h3>
            </div>
            
            <div class="history-timeline">
                <?php if (!empty($orderHistory)): ?>
                    <?php foreach ($orderHistory as $history): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker <?php echo $history['status']; ?>"></div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <span class="status-label">
                                        <?php echo $statusLabels[$history['status']] ?? $history['status']; ?>
                                    </span>
                                    <span class="timeline-date">
                                        <?php echo date('d/m/Y H:i', strtotime($history['created_at'])); ?>
                                    </span>
                                </div>
                                <?php if (!empty($history['notes'])): ?>
                                    <p class="timeline-notes"><?php echo nl2br(htmlspecialchars($history['notes'])); ?></p>
                                <?php endif; ?>
                                <span class="timeline-user">
                                    por <?php echo htmlspecialchars($history['username']); ?>
                                    (<?php echo $history['user_type'] === 'admin' ? 'Administrador' : 'Empleado'; ?>)
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-timeline">
                        <img src="public/icons/expediente.png" alt="Sin historial">
                        <p>No hay historial disponible</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>

function toggleEvidences(phase) {
    const evidenceList = document.getElementById('evidences_' + phase);
    evidenceList.style.display = evidenceList.style.display === 'none' ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    // Auto-scroll del chat hacia abajo
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Auto-resize del textarea
    const chatInput = document.getElementById('chatInput');
    if (chatInput) {
        chatInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    }
    
    // Envío con Enter (pero no Shift+Enter)
    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.querySelector('.chat-form').submit();
        }
    });
    
    // Actualizar chat cada 10 segundos
    setInterval(function() {
        // Implementar AJAX para cargar nuevos mensajes
        loadNewMessages();
    }, 10000);
});

// Plantillas de mensajes
function insertTemplate(type) {
    const chatInput = document.getElementById('chatInput');
    let template = '';
    
    switch(type) {
        case 'verification':
            template = 'Hola! Para continuar con tu pedido, necesitamos que verifiques el pago. ¿Podrías proporcionarnos el comprobante?';
            break;
        case 'update':
            template = 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel.';
            break;
        case 'completion':
            template = '¡Excelente noticia! Tu pedido ha sido completado y está listo para el envío. Te contactaremos pronto con los detalles de entrega.';
            break;
    }
    
    chatInput.value = template;
    chatInput.focus();
}

// Cargar nuevos mensajes (AJAX)
function loadNewMessages() {
    // Implementar llamada AJAX para obtener mensajes nuevos
    // Esta función se puede expandir para hacer polling en tiempo real
}

// Confirmación antes de cambios de estado críticos
document.querySelector('.status-form').addEventListener('submit', function(e) {
    const status = document.getElementById('status').value;
    const criticalStatuses = ['completed', 'shipping'];
    
    if (criticalStatuses.includes(status)) {
        if (!confirm('¿Estás seguro de que quieres cambiar a este estado? Esta acción es importante.')) {
            e.preventDefault();
        }
    }
});
</script>

<style>
/* Estilos específicos para la vista de pedido */
.order-detail-container {
    padding: 20px;
    max-width: 1600px;
    margin: 0 auto;
}

.panel-header img {
    width: 24px;
    height: 24px;
    vertical-align: middle;
}

.order-detail-layout {
    display: grid;
    grid-template-columns: 1fr 400px 300px;
    grid-template-areas: 
        "info chat history";
    gap: 25px;
    margin-top: 20px;
}

.header-left img {
    width: 32px;
    height: 32px;
    vertical-align: middle;
}

.order-info-panel {
    grid-area: info;
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    padding: 25px;
    box-shadow: var(--shadow);
    height: fit-content;
}

/* Estilos para el sistema de fases */
.phase-progress-section {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid var(--border-light);
}

.phases-timeline {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.phase-item {
    display: flex;
    gap: 15px;
    padding: 20px;
    border-radius: var(--border-radius);
    border-left: 4px solid var(--border-light);
    background-color: var(--bg-light);
}

.phase-item.completed {
    border-left-color: #4caf50;
    background-color: #e8f5e8;
}

.phase-item.current {
    border-left-color: var(--employee-primary);
    background-color: #f0e6ff;
}

.phase-indicator {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.phase-indicator img {
    width: 24px;
    height: 24px;
}

.phase-content {
    flex: 1;
}

.phase-content h5 {
    margin: 0 0 10px 0;
    color: var(--text-dark);
}

.phase-evidence-section {
    background-color: white;
    padding: 15px;
    border-radius: var(--border-radius);
    margin-top: 15px;
}

.existing-evidence {
    margin-bottom: 15px;
}

.evidence-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background-color: var(--bg-light);
    border-radius: var(--border-radius);
    margin-bottom: 8px;
}

.evidence-icon {
    width: 20px;
    height: 20px;
}

.evidence-info {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.evidence-name {
    font-weight: 500;
    color: var(--text-dark);
}

.evidence-info small {
    color: var(--text-muted);
}

.btn-view-evidence {
    padding: 5px;
    background-color: var(--employee-primary);
    color: white;
    border-radius: var(--border-radius);
    text-decoration: none;
}

.evidence-form {
    display: grid;
    gap: 15px;
}

.btn-upload-evidence {
    background: linear-gradient(135deg, var(--employee-secondary) 0%, #f9c23c 100%);
    color: var(--text-dark);
    padding: 10px 15px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.advance-phase {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid var(--border-light);
}

.btn-advance-phase {
    background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-advance-phase:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(76, 175, 80, 0.4);
}

.evidence-required {
    color: #ff9800;
    font-weight: 500;
    margin-top: 10px;
}

.completed-evidence {
    color: #4caf50;
    font-weight: 500;
}

.btn-toggle-evidence {
    background-color: transparent;
    border: 1px solid var(--border-light);
    padding: 5px 10px;
    border-radius: var(--border-radius);
    cursor: pointer;
    font-size: 12px;
    margin-left: 10px;
}

.evidence-list {
    margin-top: 10px;
    padding: 10px;
    background-color: var(--bg-light);
    border-radius: var(--border-radius);
}

.final-actions {
    margin-top: 30px;
    text-align: center;
}

.btn-complete-order {
    background: linear-gradient(135deg, #ff4081 0%, #e91e63 100%);
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    font-weight: 600;
    font-size: 16px;
    transition: all 0.3s ease;
}

.btn-complete-order:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(233, 30, 99, 0.4);
}

.btn-download-report {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.phase-pending {
    color: var(--text-muted);
    font-style: italic;
}

.order-details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.detail-item label {
    font-weight: 600;
    color: var(--text-muted);
    font-size: 14px;
}

.detail-item span {
    font-size: 16px;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 8px;
}

.inline-icon {
    width: 16px;
    height: 16px;
}

.amount {
    font-size: 20px;
    font-weight: bold;
    color: var(--employee-success);
}

.phone-link {
    color: var(--employee-primary);
    text-decoration: none;
}

.phone-link:hover {
    text-decoration: underline;
}

/* Items del pedido */
.order-items-section {
    margin-bottom: 30px;
    padding-top: 20px;
    border-top: 1px solid var(--border-light);
}

.order-items-section h4 {
    margin-bottom: 15px;
    color: var(--text-dark);
}

.items-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.item-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background-color: var(--bg-light);
    border-radius: var(--border-radius);
}

.item-info h5 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: var(--text-dark);
}

.item-info p {
    margin: 2px 0;
    font-size: 14px;
    color: var(--text-muted);
}

.item-total {
    font-size: 18px;
    font-weight: bold;
    color: var(--employee-success);
}

/* Actualización de estado */
.status-update-section {
    padding-top: 20px;
    border-top: 1px solid var(--border-light);
}

.status-update-section h4 {
    margin-bottom: 15px;
    color: var(--text-dark);
}

.status-form .form-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 15px;
    align-items: end;
    margin-bottom: 15px;
}

.btn-update-status {
    background: linear-gradient(135deg, var(--employee-primary) 0%, #7b2cbf 100%);
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-update-status:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(155, 77, 202, 0.4);
}

.btn-update-status img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

/* Panel de chat */
.chat-panel {
    grid-area: chat;
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    box-shadow: var(--shadow);
    display: flex;
    flex-direction: column;
    height: 600px;
}

.chat-header {
    padding: 20px;
    border-bottom: 1px solid var(--border-light);
    background: linear-gradient(135deg, var(--employee-primary) 0%, #7b2cbf 100%);
    color: white;
    border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
}

.chat-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 10px 0;
}

.chat-header img {
    width: 24px;
    height: 24px;
    filter: brightness(0) invert(1);
}

.customer-status {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}

.online-indicator {
    width: 8px;
    height: 8px;
    background-color: #4caf50;
    border-radius: 50%;
}

.chat-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.message-bubble {
    max-width: 80%;
    padding: 12px 15px;
    border-radius: 15px;
    word-wrap: break-word;
}

.message-bubble.employee {
    align-self: flex-end;
    background: linear-gradient(135deg, var(--employee-primary) 0%, #7b2cbf 100%);
    color: white;
}

.message-bubble.customer {
    align-self: flex-start;
    background-color: var(--bg-light);
    color: var(--text-dark);
}

.message-content p {
    margin: 0;
    line-height: 1.4;
}

.message-meta {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    margin-top: 5px;
    opacity: 0.8;
}

.no-messages {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: var(--text-muted);
    text-align: center;
}

.no-messages img {
    width: 48px;
    height: 48px;
    opacity: 0.5;
    margin-bottom: 15px;
}

.chat-input-section {
    padding: 20px;
    border-top: 1px solid var(--border-light);
}

.input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.input-group textarea {
    flex: 1;
    padding: 12px;
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius);
    resize: none;
    font-family: inherit;
    min-height: 44px;
}

.btn-send {
    background-color: var(--employee-primary);
    color: white;
    border: none;
    border-radius: var(--border-radius);
    padding: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.btn-send:hover {
    background-color: #7b2cbf;
    transform: scale(1.05);
}

.btn-send img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.chat-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.btn-template {
    background-color: var(--bg-light);
    color: var(--text-dark);
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius);
    padding: 6px 12px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-template:hover {
    background-color: var(--employee-primary);
    color: white;
}

/* Panel de historial */
.history-panel {
    grid-area: history;
    background-color: var(--bg-white);
    border-radius: var(--border-radius-lg);
    padding: 25px;
    box-shadow: var(--shadow);
    height: fit-content;
}

.history-timeline {
    position: relative;
}

.history-timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background-color: var(--border-light);
}

.timeline-item {
    position: relative;
    padding-left: 40px;
    margin-bottom: 25px;
}

.timeline-marker {
    position: absolute;
    left: 6px;
    top: 5px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 3px solid white;
    background-color: var(--text-muted);
    box-shadow: 0 0 0 2px var(--border-light);
}

.timeline-marker.assigned { background-color: var(--status-assigned); }
.timeline-marker.payment_verified { background-color: var(--status-verified); }
.timeline-marker.design { background-color: var(--status-design); }
.timeline-marker.creation { background-color: var(--status-creation); }
.timeline-marker.finishing { background-color: var(--status-finishing); }
.timeline-marker.shipping { background-color: var(--status-shipping); }
.timeline-marker.completed { background-color: var(--status-completed); }

.timeline-content {
    background-color: var(--bg-light);
    padding: 15px;
    border-radius: var(--border-radius);
}

.timeline-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.status-label {
    font-weight: 600;
    color: var(--text-dark);
}

.timeline-date {
    font-size: 12px;
    color: var(--text-muted);
}

.timeline-notes {
    margin: 8px 0;
    color: var(--text-dark);
    font-size: 14px;
    line-height: 1.4;
}

.timeline-user {
    font-size: 12px;
    color: var(--text-muted);
    font-style: italic;
}

.empty-timeline {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 40px 20px;
    text-align: center;
    color: var(--text-muted);
}

.empty-timeline img {
    width: 48px;
    height: 48px;
    opacity: 0.5;
    margin-bottom: 15px;
}

/* Responsive */
@media (max-width: 1200px) {
    .order-detail-layout {
        grid-template-columns: 1fr 1fr;
        grid-template-areas: 
            "info chat"
            "history history";
    }
}

@media (max-width: 768px) {
    .order-detail-layout {
        grid-template-columns: 1fr;
        grid-template-areas: 
            "info"
            "chat"
            "history";
    }
    
    .order-details-grid {
        grid-template-columns: 1fr;
    }
    
    .chat-panel {
        height: 500px;
    }
    
    .status-form .form-row {
        grid-template-columns: 1fr;
    }
}

/* Estilos adicionales específicos para el progreso de fases */
.progress-indicator {
    margin-bottom: 20px;
    text-align: center;
}

.progress-bar {
    width: 100%;
    height: 10px;
    background-color: var(--border-light);
    border-radius: 5px;
    overflow: hidden;
    margin-bottom: 10px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--employee-primary) 0%, var(--employee-secondary) 100%);
    transition: width 0.3s ease;
}

.progress-text {
    font-size: 14px;
    font-weight: 600;
    color: var(--employee-primary);
    margin: 0;
}

.completion-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background-color: #4caf50;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
}

.evidence-instruction {
    color: var(--text-muted);
    font-size: 14px;
    margin-bottom: 15px;
    font-style: italic;
}

.upload-evidence-section {
    margin-top: 15px;
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: var(--border-radius);
    border: 2px dashed var(--border-light);
}

.file-info {
    color: var(--text-muted);
    font-size: 12px;
    margin-top: 5px;
}

.evidence-requirement {
    text-align: center;
    padding: 20px;
    background-color: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: var(--border-radius);
    margin-top: 15px;
}

.evidence-date {
    color: var(--text-muted);
    font-size: 11px;
    display: block;
    margin-top: 3px;
}

.btn-start-phase {
    background: linear-gradient(135deg, var(--employee-secondary) 0%, #f9c23c 100%);
    color: var(--text-dark);
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    width: 100%;
    justify-content: center;
    margin-top: 10px;
}

.final-instructions {
    background-color: #e8f5e8;
    padding: 20px;
    border-radius: var(--border-radius);
    margin-bottom: 20px;
    border-left: 4px solid #4caf50;
}

.final-instructions h5 {
    margin: 0 0 10px 0;
    color: #2e7d32;
}

.process-report-section {
    margin-top: 20px;
    padding: 20px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-radius: var(--border-radius);
    border: 1px solid #2196f3;
}

.report-card {
    display: flex;
    align-items: center;
    gap: 15px;
}

.report-icon img {
    width: 40px;
    height: 40px;
}

.report-info {
    flex: 1;
}

.report-info h5 {
    margin: 0 0 5px 0;
    color: #1976d2;
}

.btn-download-final-report {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: var(--border-radius);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-download-final-report:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(33, 150, 243, 0.4);
    text-decoration: none;
    color: white;
}

.evidence-item.completed {
    background-color: #e8f5e8;
    border-left: 3px solid #4caf50;
}

.evidence-link {
    color: var(--employee-primary);
    text-decoration: none;
    font-weight: 500;
}

.evidence-link:hover {
    text-decoration: underline;
}

.ready-status {
    color: #4caf50;
    font-weight: 500;
    margin: 10px 0;
}

.start-design-action {
    margin-top: 15px;
}

.start-design-action img {

    width: 24px;
    height: 24px;
}

.btn-upload-evidence img {
    width: 20px;
    height: 20px;

}

.btn-complete-order img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}
.btn-advance-phase img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.btn-view-evidence img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

.completion-status {
    color: #4caf50;
    font-weight: 600;
    margin-bottom: 10px;
}

/* 🆕 AGREGAR AL FINAL DEL <style> EXISTENTE (después de .completion-status) */

/* Estilos para confirmación de entrega del empleado */
.employee-delivery-actions {
    background: linear-gradient(135deg, #e3f2fd 0%, #f0f4ff 100%);
    border: 2px solid #2196f3;
    border-radius: var(--border-radius);
    padding: 25px;
    margin: 20px 0;
    box-shadow: 0 5px 15px rgba(33, 150, 243, 0.2);
}

.employee-delivery-actions h5 {
    color: #1976d2;
    margin: 0 0 10px 0;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.employee-delivery-actions p {
    color: #666;
    margin: 0 0 20px 0;
}

.delivery-status-info {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.delivery-status-info h6 {
    color: #333;
    margin: 0 0 15px 0;
    font-size: 1.1rem;
}

.confirmation-status {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.status-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    border-radius: var(--border-radius);
    border: 2px solid #e0e0e0;
    background: #f9f9f9;
    transition: all 0.3s ease;
}

.status-item.confirmed {
    border-color: #4caf50;
    background: #f0fdf4;
}

.status-item.pending {
    border-color: #ffa726;
    background: #fff8e1;
}

.status-item img {
    width: 20px;
    height: 20px;
}

.status-item span {
    font-weight: 600;
    flex: 1;
}

.status-item small {
    color: #666;
    font-size: 0.8rem;
    display: block;
    margin-top: 5px;
}

.employee-confirm-form {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.employee-confirm-form h6 {
    color: #1976d2;
    margin: 0 0 10px 0;
    font-size: 1.1rem;
}

.employee-confirm-form p {
    color: #666;
    margin: 0 0 15px 0;
}

.confirm-delivery-form .form-group {
    margin-bottom: 15px;
}

.confirm-delivery-form label {
    display: block;
    color: #333;
    font-weight: 600;
    margin-bottom: 5px;
}

.confirm-delivery-form textarea {
    width: 100%;
    padding: 10px;
    border: 2px solid #e0e0e0;
    border-radius: var(--border-radius);
    font-family: inherit;
    resize: vertical;
}

.confirm-delivery-form textarea:focus {
    border-color: #2196f3;
    outline: none;
}

.btn-confirm-delivery {
    background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    margin-bottom: 15px;
}

.btn-confirm-delivery:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(76, 175, 80, 0.4);
}

.btn-confirm-delivery img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

.info-note {
    background: #e3f2fd;
    border-left: 4px solid #2196f3;
    padding: 10px 15px;
    border-radius: 0 var(--border-radius) var(--border-radius) 0;
    color: #1565c0;
    font-size: 0.9rem;
}

.already-confirmed {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.success-message {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.success-message img {
    width: 40px;
    height: 40px;
}

.success-message h6 {
    color: #2e7d32;
    margin: 0;
    font-size: 1.2rem;
}

.success-message p {
    color: #666;
    margin: 0;
}

.both-confirmed-notice {
    background: linear-gradient(135deg, #fff9c4 0%, #f0f8e8 100%);
    border: 2px solid #f7c73e;
    border-radius: var(--border-radius);
    padding: 15px;
    margin-top: 15px;
    color: #e67e22;
    font-weight: 600;
}

/* Responsive para confirmación */
@media (max-width: 768px) {
    .confirmation-status {
        grid-template-columns: 1fr;
    }

    .status-item {
        flex-direction: column;
        text-align: center;
        gap: 5px;
    }
}

/* Estilos para la sección de evidencia de entrega */
.delivery-evidence-section {
    background: white;
    border-radius: var(--border-radius);
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 2px solid #90caf9;
}

.delivery-evidence-section h6 {
    color: #1976d2;
    margin: 0 0 10px 0;
    font-size: 1.1rem;
}

.evidence-instruction-delivery {
    color: #666;
    font-size: 0.95rem;
    margin: 0 0 15px 0;
    font-style: italic;
}

.existing-evidence-delivery {
    background: #f0f8ff;
    padding: 15px;
    border-radius: var(--border-radius);
    margin-bottom: 15px;
    border: 1px solid #90caf9;
}

.existing-evidence-delivery h6 {
    color: #1565c0;
    margin: 0 0 10px 0;
    font-size: 1rem;
}

.evidence-item-delivery {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    background: white;
    border-radius: var(--border-radius);
    margin-bottom: 10px;
    border: 1px solid #e3f2fd;
    transition: all 0.3s ease;
}

.evidence-item-delivery:hover {
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.2);
    transform: translateY(-2px);
}

.evidence-item-delivery.completed {
    background-color: #e8f5e9;
    border-color: #4caf50;
}

.evidence-item-delivery .evidence-icon {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.evidence-item-delivery .evidence-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.evidence-item-delivery .evidence-name {
    font-weight: 600;
    color: #333;
    font-size: 0.95rem;
}

.evidence-item-delivery .evidence-description {
    color: #666;
    font-size: 0.85rem;
}

.evidence-item-delivery .evidence-date {
    color: #999;
    font-size: 0.8rem;
}

.btn-view-evidence-delivery {
    padding: 8px;
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
    border-radius: var(--border-radius);
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.btn-view-evidence-delivery:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4);
}

.btn-view-evidence-delivery img {
    width: 16px;
    height: 16px;
    filter: brightness(0) invert(1);
}

.no-evidence-delivery {
    background: #fff3cd;
    border: 1px solid #ffc107;
    border-radius: var(--border-radius);
    padding: 15px;
    text-align: center;
    margin-bottom: 15px;
}

.no-evidence-delivery p {
    color: #856404;
    margin: 0;
    font-weight: 500;
}

.upload-evidence-delivery {
    background: #f8f9fa;
    border: 2px dashed #90caf9;
    border-radius: var(--border-radius);
    padding: 20px;
}

.upload-evidence-delivery h6 {
    color: #1976d2;
    margin: 0 0 15px 0;
    font-size: 1rem;
}

.evidence-form-delivery {
    display: grid;
    gap: 15px;
}

.evidence-form-delivery .form-group {
    margin-bottom: 0;
}

.evidence-form-delivery label {
    display: block;
    color: #333;
    font-weight: 600;
    margin-bottom: 5px;
    font-size: 0.95rem;
}

.evidence-form-delivery input[type="file"] {
    width: 100%;
    padding: 10px;
    border: 2px solid #e0e0e0;
    border-radius: var(--border-radius);
    background: white;
    font-family: inherit;
}

.evidence-form-delivery input[type="file"]:focus {
    border-color: #2196f3;
    outline: none;
}

.evidence-form-delivery textarea {
    width: 100%;
    padding: 10px;
    border: 2px solid #e0e0e0;
    border-radius: var(--border-radius);
    font-family: inherit;
    resize: vertical;
}

.evidence-form-delivery textarea:focus {
    border-color: #2196f3;
    outline: none;
}

.btn-upload-evidence-delivery {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: var(--border-radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 1rem;
}

.btn-upload-evidence-delivery:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(33, 150, 243, 0.4);
}

.btn-upload-evidence-delivery img {
    width: 20px;
    height: 20px;
    filter: brightness(0) invert(1);
}

.confirmed-delivery-evidence {
    background: #f0f8ff;
    padding: 20px;
    border-radius: var(--border-radius);
    margin-top: 20px;
    border: 2px solid #90caf9;
}

.confirmed-delivery-evidence h6 {
    color: #1565c0;
    margin: 0 0 15px 0;
    font-size: 1.1rem;
}

/* Responsive para evidencia de entrega */
@media (max-width: 768px) {
    .delivery-evidence-section {
        padding: 15px;
    }

    .evidence-item-delivery {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }

    .btn-view-evidence-delivery {
        width: 100%;
    }
}

</style>