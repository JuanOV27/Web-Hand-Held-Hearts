<div class="admin-management">
    <div class="management-header">
        <h1>Registro de Ventas</h1>
        <a href="index.php?controller=admin&action=dashboard" class="btn-back">
            <img src="public/icons/cancelar.png" alt="Volver">
            Volver al Dashboard
        </a>
    </div>

    <!-- Filtros de fecha -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <input type="hidden" name="controller" value="admin">
            <input type="hidden" name="action" value="salesReport">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Fecha de Inicio</label>
                    <input type="date" id="start_date" name="start_date" 
                           value="<?php echo $_GET['start_date'] ?? date('Y-m-01'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_date">Fecha de Fin</label>
                    <input type="date" id="end_date" name="end_date" 
                           value="<?php echo $_GET['end_date'] ?? date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-filter">
                        <img src="public/icons/filtrar.png" alt="Filtrar">
                        Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Estadísticas de ventas -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/hacer-un-pedido.png" alt="Pedidos">
            </div>
            <div class="stat-info">
                <h3><?php echo $salesStats['total_orders'] ?? 0; ?></h3>
                <p>Total de Pedidos</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/tarjeta-de-credito.png" alt="Ingresos">
            </div>
            <div class="stat-info">
                <h3>$<?php echo number_format($salesStats['total_revenue'] ?? 0, 0); ?></h3>
                <p>Ingresos Totales</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <img src="public/icons/celebracion.png" alt="Promedio">
            </div>
            <div class="stat-info">
                <h3>$<?php echo number_format($salesStats['average_order'] ?? 0, 0); ?></h3>
                <p>Pedido Promedio</p>
            </div>
        </div>
    </div>

    <!-- Lista de ventas -->
    <div class="sales-list">
        <h2>Ventas del Período</h2>
        
        <?php if (!empty($sales)): ?>
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID Pedido</th>
                            <th>Cliente</th>
                            <th>Monto</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td>#<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($sale['username'] ?? 'Cliente eliminado'); ?></td>
                                <td>$<?php echo number_format($sale['total_amount'], 0); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $sale['status']; ?>">
                                        <?php echo ucfirst($sale['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                <td>
                                    <button class="btn-view" onclick="viewSale(<?php echo $sale['id']; ?>)">
                                        <img src="public/icons/ojo.png" alt="Ver">
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <img src="public/icons/ventas.png" alt="Sin ventas">
                <h3>No hay ventas en el período seleccionado</h3>
                <p>Selecciona un rango de fechas diferente.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<style>
    .btn-view img{
        width: 20px;
        height: 20px;
    }
</style>
<script>
function viewSale(saleId) {
    // Redirigir a vista detallada de la venta
    window.location.href = `index.php?controller=admin&action=viewSale&id=${saleId}`;
}
</script>