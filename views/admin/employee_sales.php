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
            <h1 class="admin-title">Gestión de Empleados</h1>
            
            <div class="admin-search">
                <input type="text" placeholder="Busque el código de venta" readonly value="<?php echo htmlspecialchars($employeeData['username']); ?>">
                <button type="button">🔍</button>
            </div>
        </div>

        <!-- Subtítulo -->
        <h2 style="margin-bottom: 20px; font-size: 16px; color: #333;">
            Listado de empleados/Empleado#<?php echo $employeeData['id']; ?>/Ventas
        </h2>

        <!-- Información del empleado -->
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px; background-color: #f8f9fa; padding: 20px; border-radius: 10px;">
            <div class="employee-avatar" style="width: 60px; height: 60px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 24px;">
                <?php if (!empty($employeeData['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($employeeData['photo']); ?>" 
                         alt="<?php echo htmlspecialchars($employeeData['first_name']); ?>"
                         style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    👨‍💼
                <?php endif; ?>
            </div>
            <div>
                <div class="employee-name" style="font-size: 18px; font-weight: 600; margin-bottom: 5px;">
                    <?php echo htmlspecialchars($employeeData['first_name'] . ' ' . $employeeData['last_name']); ?>
                </div>
                <div style="color: #666; font-size: 14px;">
                    <?php 
                        $departmentNames = [
                            'ventas' => 'Departamento de Ventas',
                            'produccion' => 'Departamento de Producción',
                            'atencion_cliente' => 'Atención al Cliente',
                            'logistica' => 'Departamento de Logística'
                        ];
                        echo $departmentNames[$employeeData['department'] ?? 'ventas'] ?? 'Empleado';
                    ?>
                </div>
            </div>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="quick-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="stat-card" style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; margin-bottom: 5px;">
                    <?php echo $employeeData['total_sales_assisted']; ?>
                </div>
                <div style="opacity: 0.9;">Ventas Asistidas</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; margin-bottom: 5px;">
                    <?php echo $employeeData['successful_sales']; ?>
                </div>
                <div style="opacity: 0.9;">Ventas Exitosas</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; margin-bottom: 5px;">
                    <?php echo $employeeData['pending_orders']; ?>
                </div>
                <div style="opacity: 0.9;">Pedidos Pendientes</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                <div style="font-size: 2rem; font-weight: bold; margin-bottom: 5px;">
                    <?php echo $employeeData['customer_rating'] > 0 ? number_format($employeeData['customer_rating'], 1) : '0.0'; ?>
                </div>
                <div style="opacity: 0.9;">Calificación</div>
            </div>
        </div>

        <!-- Registro de Ventas -->
        <div style="margin-bottom: 20px;">
            <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 15px;">Registro de Ventas</h3>
            
            <div class="admin-search" style="margin-bottom: 20px;">
                <input type="text" id="search-sales" placeholder="Busque el código de venta" autocomplete="off">
                <button type="button" onclick="searchSales()">🔍</button>
            </div>
        </div>

        <!-- Lista de ventas -->
        <div class="sales-list" id="sales-container">
            <?php if (!empty($employeeSales)): ?>
                <?php foreach ($employeeSales as $sale): ?>
                    <div class="sale-item">
                        <div class="sale-icon"><?php echo strtoupper(substr($sale['product_name'] ?? 'VENTA', 0, 2)); ?></div>
                        
                        <div class="sale-info">
                            <div class="sale-code"><?php echo htmlspecialchars($sale['sale_code'] ?? 'VENTA-' . $sale['id']); ?></div>
                            <div class="sale-details">
                                <strong>Cliente:</strong> <?php echo htmlspecialchars($sale['customer_name'] ?? 'Cliente no disponible'); ?>
                                <br>
                                <strong>Producto:</strong> <?php echo htmlspecialchars($sale['product_name'] ?? 'Producto no disponible'); ?>
                                <br>
                                <strong>Monto:</strong> $<?php echo number_format($sale['amount'] ?? 0, 0); ?>
                                <br>
                                <strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?>
                            </div>
                        </div>

                        <div class="sale-status">
                            <?php 
                                $status = $sale['status'] ?? 'pending';
                                $statusClass = '';
                                $statusText = '';
                                
                                switch($status) {
                                    case 'completed':
                                        $statusClass = 'status-completed';
                                        $statusText = 'Completada';
                                        break;
                                    case 'pending':
                                        $statusClass = 'status-pending';
                                        $statusText = 'Pendiente';
                                        break;
                                    case 'cancelled':
                                        $statusClass = 'status-cancelled';
                                        $statusText = 'Cancelada';
                                        break;
                                    default:
                                        $statusClass = 'status-unknown';
                                        $statusText = ucfirst($status);
                                }
                            ?>
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </div>

                        <button class="download-btn" onclick="downloadSaleInfo(<?php echo $sale['id']; ?>)">
                            📄 Ver Detalles
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <h3>No hay ventas registradas</h3>
                    <p>Este empleado aún no ha asistido ninguna venta.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Botones de navegación -->
        <div style="display: flex; gap: 15px; margin-top: 30px; justify-content: center; flex-wrap: wrap;">
            <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=viewEmployee&id=<?php echo $employeeData['id']; ?>'">
                ← Volver al perfil
            </button>
            
            <button class="register-btn" onclick="window.location.href='index.php?controller=admin&action=manageEmployees'">
                📋 Ver todos los empleados
            </button>
            
            <button class="register-btn export-btn" onclick="exportEmployeeSales(<?php echo $employeeData['id']; ?>)">
                💾 Exportar Ventas
            </button>
        </div>
    </div>
</div>

<style>
/* Estilos específicos para el historial de ventas */
.sales-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.sale-item {
    display: flex;
    align-items: center;
    gap: 20px;
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border-left: 4px solid #10b981;
}

.sale-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.sale-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    color: white;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 14px;
}

.sale-info {
    flex: 1;
}

.sale-code {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

.sale-details {
    font-size: 14px;
    color: #666;
    line-height: 1.5;
}

.sale-status {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-completed {
    background: #dcfce7;
    color: #166534;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.status-unknown {
    background: #f3f4f6;
    color: #374151;
}

.download-btn {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    padding: 10px 16px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}

.download-btn:hover {
    background: linear-gradient(135deg, #7c3aed, #6d28d9);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.export-btn {
    background: linear-gradient(135deg, #059669, #047857);
}

.export-btn:hover {
    background: linear-gradient(135deg, #047857, #065f46);
}

/* Responsive para ventas */
@media (max-width: 768px) {
    .sale-item {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .sale-info {
        text-align: center;
    }
    
    .quick-stats {
        grid-template-columns: repeat(2, 1fr) !important;
    }
    
    .download-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .quick-stats {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
// Búsqueda de ventas
let searchTimeout;
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-sales');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchSales();
            }, 300);
        });
    }
});

function searchSales() {
    const searchTerm = document.getElementById('search-sales').value.toLowerCase();
    const saleItems = document.querySelectorAll('.sale-item');
    let visibleCount = 0;
    
    saleItems.forEach(item => {
        const saleCode = item.querySelector('.sale-code').textContent.toLowerCase();
        const saleDetails = item.querySelector('.sale-details').textContent.toLowerCase();
        
        const isVisible = saleCode.includes(searchTerm) || saleDetails.includes(searchTerm);
        
        if (isVisible) {
            item.style.display = 'flex';
            item.classList.add('search-highlight');
            visibleCount++;
        } else {
            item.style.display = 'none';
            item.classList.remove('search-highlight');
        }
    });
    
    // Mostrar mensaje si no hay resultados
    updateNoResultsMessage(visibleCount, searchTerm);
}

function updateNoResultsMessage(visibleCount, searchTerm) {
    const container = document.getElementById('sales-container');
    const existingMessage = container.querySelector('.no-results-message');
    
    if (existingMessage) {
        existingMessage.remove();
    }
    
    if (visibleCount === 0 && searchTerm.trim() !== '') {
        const noResultsMessage = document.createElement('div');
        noResultsMessage.className = 'no-results-message';
        noResultsMessage.style.cssText = 'text-align: center; padding: 40px; color: #666;';
        noResultsMessage.innerHTML = `
            <h3>No se encontraron ventas</h3>
            <p>No hay ventas que coincidan con "${searchTerm}".</p>
            <button onclick="clearSearch()" style="margin-top: 15px; padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Limpiar Búsqueda
            </button>
        `;
        container.appendChild(noResultsMessage);
    }
}

function clearSearch() {
    document.getElementById('search-sales').value = '';
    searchSales();
}

// Ver detalles de venta
function downloadSaleInfo(saleId) {
    if (typeof systemMessages !== 'undefined') {
        systemMessages.showSuccess('Cargando detalles de la venta...');
    }
    
    // Simular carga de detalles (implementar según necesidades)
    setTimeout(() => {
        window.open(`index.php?controller=admin&action=viewSaleDetails&id=${saleId}`, '_blank');
    }, 1000);
}

// Exportar ventas del empleado
function exportEmployeeSales(employeeId) {
    try {
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Generando reporte de ventas...', true, 3000);
        }
        
        const link = document.createElement('a');
        link.href = `index.php?controller=admin&action=exportEmployeeSalesCSV&id=${employeeId}`;
        link.download = `ventas_empleado_${employeeId}_${new Date().toISOString().slice(0,10)}.csv`;
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        setTimeout(() => {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Reporte de ventas descargado exitosamente.');
            }
        }, 2000);
        
    } catch (error) {
        console.error('Error exportando ventas:', error);
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showWarning('Error al generar el reporte. Intente nuevamente.');
        }
    }
}

// Animación de las estadísticas al cargar
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Animar números
    const statNumbers = document.querySelectorAll('.stat-card > div:first-child');
    statNumbers.forEach(stat => {
        const finalNumber = parseFloat(stat.textContent);
        let currentNumber = 0;
        const increment = finalNumber / 30;
        
        const timer = setInterval(() => {
            currentNumber += increment;
            if (currentNumber >= finalNumber) {
                stat.textContent = finalNumber % 1 === 0 ? finalNumber : finalNumber.toFixed(1);
                clearInterval(timer);
            } else {
                stat.textContent = Math.floor(currentNumber);
            }
        }, 30);
    });
});

// Highlight de búsqueda
const style = document.createElement('style');
style.textContent = `
    .search-highlight {
        background: linear-gradient(135deg, #fef3c7, #fde68a) !important;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1); 
        }
        50% { 
            box-shadow: 0 4px 20px rgba(245, 158, 11, 0.3); 
        }
    }
`;
document.head.appendChild(style);
</script>