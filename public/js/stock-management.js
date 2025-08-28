// public/js/stock-management.js

/**
 * Gestión de Stock - Funcionalidades interactivas
 */
class StockManager {
    constructor() {
        this.initializeEventListeners();
        this.setupAjaxHandlers();
        this.setupRealTimeUpdates();
    }

    /**
     * Inicializa todos los event listeners
     */
    initializeEventListeners() {
        // Seleccionar todos los checkboxes
        const selectAllCheckbox = document.getElementById('select-all');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', this.handleSelectAll.bind(this));
        }

        // Formularios de actualización de stock individual
        document.querySelectorAll('.stock-update-form').forEach(form => {
            form.addEventListener('submit', this.handleStockUpdate.bind(this));
        });

        // Formulario de actualización masiva
        const bulkForm = document.querySelector('.bulk-form');
        if (bulkForm) {
            bulkForm.addEventListener('submit', this.handleBulkUpdate.bind(this));
        }

        // Botones de stock recomendado
        document.querySelectorAll('[onclick*="setRecommendedStock"]').forEach(button => {
            // Reemplazar onclick con event listener más limpio
            const match = button.getAttribute('onclick').match(/setRecommendedStock\((\d+),\s*(\d+)\)/);
            if (match) {
                const productId = match[1];
                const recommendedStock = match[2];
                button.removeAttribute('onclick');
                button.addEventListener('click', () => {
                    this.setRecommendedStock(productId, recommendedStock);
                });
            }
        });

        // Auto-actualización de inputs numéricos
        document.querySelectorAll('.stock-input').forEach(input => {
            input.addEventListener('input', this.validateStockInput.bind(this));
            input.addEventListener('blur', this.formatStockInput.bind(this));
        });

        // Filtros con actualización automática
        document.querySelectorAll('.filters-form select').forEach(select => {
            select.addEventListener('change', this.handleFilterChange.bind(this));
        });
    }

    /**
     * Configura handlers para peticiones AJAX
     */
    setupAjaxHandlers() {
        // Habilitar actualizaciones AJAX opcionales
        if (this.isAjaxEnabled()) {
            document.querySelectorAll('.stock-update-form').forEach(form => {
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.textContent = 'Actualizar';
                    submitButton.classList.add('ajax-enabled');
                }
            });
        }
    }

    /**
     * Configura actualizaciones en tiempo real
     */
    setupRealTimeUpdates() {
        // Actualizar estadísticas cada 30 segundos
        setInterval(() => {
            this.updateStockStats();
        }, 30000);

        // Verificar cambios en el stock cada minuto
        setInterval(() => {
            this.checkStockChanges();
        }, 60000);
    }

    /**
     * Maneja la selección/deselección de todos los productos
     */
    handleSelectAll(event) {
        const isChecked = event.target.checked;
        const checkboxes = document.querySelectorAll('.product-row input[type="checkbox"]');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = isChecked;
            this.toggleRowSelection(checkbox.closest('.product-row'), isChecked);
        });

        this.updateBulkActionButton();
    }

    /**
     * Maneja la actualización de stock individual
     */
    async handleStockUpdate(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        const productId = formData.get('product_id');
        const newStock = formData.get('new_stock');
        const productName = form.closest('tr').querySelector('h4').textContent;

        // Validaciones
        if (!this.validateStock(newStock)) {
            this.showAlert('Por favor ingresa un stock válido (0-9999)', 'error');
            return;
        }

        // Confirmación
        if (!confirm(`¿Actualizar stock de "${productName}" a ${newStock} unidades?`)) {
            return;
        }

        // Mostrar loading
        const submitButton = form.querySelector('button[type="submit"]');
        const originalText = submitButton.textContent;
        submitButton.textContent = 'Actualizando...';
        submitButton.disabled = true;
        form.classList.add('loading');

        try {
            if (this.isAjaxEnabled()) {
                // Actualización AJAX
                await this.updateStockAjax(productId, newStock);
                this.showAlert(`Stock actualizado correctamente para ${productName}`, 'success');
                
                // Actualizar la fila en tiempo real
                this.updateProductRow(form.closest('tr'), {
                    stock: newStock,
                    urgency_level: newStock === '0' ? 'critical' : 'warning'
                });
            } else {
                // Envío normal del formulario
                form.submit();
                return;
            }
        } catch (error) {
            this.showAlert(`Error al actualizar stock: ${error.message}`, 'error');
        } finally {
            // Restaurar botón
            submitButton.textContent = originalText;
            submitButton.disabled = false;
            form.classList.remove('loading');
        }
    }

    /**
     * Maneja la actualización masiva de stock
     */
    handleBulkUpdate(event) {
        const selectedCheckboxes = document.querySelectorAll('.product-row input[type="checkbox"]:checked');
        const bulkAmount = document.querySelector('input[name="bulk_stock_amount"]').value;

        if (selectedCheckboxes.length === 0) {
            event.preventDefault();
            this.showAlert('Por favor selecciona al menos un producto.', 'warning');
            return;
        }

        if (!this.validateStock(bulkAmount) || parseInt(bulkAmount) <= 0) {
            event.preventDefault();
            this.showAlert('Por favor ingresa una cantidad válida mayor a 0.', 'error');
            return;
        }

        if (!confirm(`¿Estás seguro de agregar ${bulkAmount} unidades al stock de ${selectedCheckboxes.length} productos?`)) {
            event.preventDefault();
            return;
        }

        // Agregar IDs de productos seleccionados al formulario
        selectedCheckboxes.forEach((checkbox, index) => {
            const productId = checkbox.closest('tr').querySelector('input[name="product_id"]').value;
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'selected_products[]';
            hiddenInput.value = productId;
            event.target.appendChild(hiddenInput);
        });
    }

    /**
     * Establece el stock recomendado para un producto
     */
    setRecommendedStock(productId, recommendedStock) {
        const productRow = document.querySelector(`input[value="${productId}"]`).closest('tr');
        const stockInput = productRow.querySelector('.stock-input');
        
        if (stockInput) {
            stockInput.value = recommendedStock;
            stockInput.focus();
            stockInput.select();
            
            // Animación visual
            stockInput.style.background = '#e8f5e8';
            setTimeout(() => {
                stockInput.style.background = '';
            }, 1000);
        }
    }

    /**
     * Valida el input de stock
     */
    validateStockInput(event) {
        const input = event.target;
        let value = input.value;

        // Remover caracteres no numéricos
        value = value.replace(/[^0-9]/g, '');
        
        // Limitar a 4 dígitos
        if (value.length > 4) {
            value = value.substring(0, 4);
        }

        input.value = value;

        // Validación visual
        if (this.validateStock(value)) {
            input.classList.remove('error');
            input.classList.add('valid');
        } else {
            input.classList.remove('valid');
            input.classList.add('error');
        }
    }

    /**
     * Formatea el input de stock al perder el foco
     */
    formatStockInput(event) {
        const input = event.target;
        const value = parseInt(input.value) || 0;
        input.value = value;
    }

    /**
     * Maneja cambios en los filtros
     */
    handleFilterChange(event) {
        const form = event.target.closest('form');
        
        // Mostrar loading en la tabla
        const tableContainer = document.querySelector('.products-table-container');
        if (tableContainer) {
            tableContainer.classList.add('loading');
        }

        // Enviar formulario
        setTimeout(() => {
            form.submit();
        }, 100);
    }

    /**
     * Actualiza las estadísticas de stock vía AJAX
     */
    async updateStockStats() {
        try {
            const response = await fetch('?action=ajax_get_stock_stats', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    this.updateStatsDisplay(data.stats);
                }
            }
        } catch (error) {
            console.warn('Error actualizando estadísticas:', error);
        }
    }

    /**
     * Verifica cambios en el stock de productos
     */
    async checkStockChanges() {
        // Implementar verificación periódica si es necesario
        // Por ejemplo, verificar si hay nuevos productos con stock bajo
    }

    /**
     * Actualiza la visualización de estadísticas
     */
    updateStatsDisplay(stats) {
        const statsCards = document.querySelectorAll('.stats-summary .stat-card');
        
        statsCards.forEach(card => {
            const h3 = card.querySelector('h3');
            const p = card.querySelector('p');
            
            if (p.textContent.includes('Stock Bajo')) {
                h3.textContent = stats.low_stock;
            } else if (p.textContent.includes('Valor en Riesgo')) {
                h3.textContent = new Intl.NumberFormat('es-CO').format(stats.total_inventory_value || 0);
            }
        });
    }

    /**
     * Actualiza una fila de producto específica
     */
    updateProductRow(row, data) {
        if (data.stock !== undefined) {
            const stockBadge = row.querySelector('.stock-badge');
            if (stockBadge) {
                stockBadge.textContent = data.stock;
                stockBadge.className = `stock-badge ${data.urgency_level}`;
            }
        }

        if (data.urgency_level) {
            row.className = `product-row ${data.urgency_level}`;
        }
    }

    /**
     * Actualiza stock vía AJAX
     */
    async updateStockAjax(productId, newStock) {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('new_stock', newStock);

        const response = await fetch('?action=ajax_update_stock', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.error || 'Error desconocido');
        }

        return data;
    }

    /**
     * Muestra una alerta personalizada
     */
    showAlert(message, type = 'info') {
        // Crear elemento de alerta
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <span class="alert-message">${message}</span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        `;

        // Estilos para la alerta
        alert.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            min-width: 300px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            animation: slideIn 0.3s ease;
        `;

        // Colores según el tipo
        const colors = {
            success: { bg: '#d4edda', color: '#155724', border: '#27ae60' },
            error: { bg: '#f8d7da', color: '#721c24', border: '#e74c3c' },
            warning: { bg: '#fff3cd', color: '#856404', border: '#f39c12' },
            info: { bg: '#d1ecf1', color: '#0c5460', border: '#3498db' }
        };

        const style = colors[type] || colors.info;
        alert.style.backgroundColor = style.bg;
        alert.style.color = style.color;
        alert.style.borderLeft = `4px solid ${style.border}`;

        document.body.appendChild(alert);

        // Auto-remover después de 5 segundos
        setTimeout(() => {
            if (alert.parentElement) {
                alert.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    }

    /**
     * Alterna la selección visual de una fila
     */
    toggleRowSelection(row, isSelected) {
        if (isSelected) {
            row.classList.add('selected');
        } else {
            row.classList.remove('selected');
        }
    }

    /**
     * Actualiza el estado del botón de acciones masivas
     */
    updateBulkActionButton() {
        const selectedCount = document.querySelectorAll('.product-row input[type="checkbox"]:checked').length;
        const bulkButton = document.querySelector('.bulk-form button[type="submit"]');
        
        if (bulkButton) {
            bulkButton.disabled = selectedCount === 0;
            bulkButton.textContent = selectedCount > 0 
                ? `Actualizar ${selectedCount} Productos` 
                : 'Actualizar Seleccionados';
        }
    }

    /**
     * Valida si un valor de stock es válido
     */
    validateStock(value) {
        const num = parseInt(value);
        return !isNaN(num) && num >= 0 && num <= 9999;
    }

    /**
     * Verifica si AJAX está habilitado
     */
    isAjaxEnabled() {
        return true; // Cambiar a false para deshabilitar AJAX
    }
}

// CSS adicional para animaciones
const additionalCSS = `
@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
}

.stock-input.valid {
    border-color: #27ae60;
    background-color: #eafaf1;
}

.stock-input.error {
    border-color: #e74c3c;
    background-color: #fdeaea;
}

.product-row.selected {
    background-color: #f0f7ff !important;
    border-left: 4px solid #3498db !important;
}

.alert-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0;
    margin-left: 1rem;
    opacity: 0.7;
}

.alert-close:hover {
    opacity: 1;
}
`;

// Agregar CSS adicional al documento
const style = document.createElement('style');
style.textContent = additionalCSS;
document.head.appendChild(style);

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    new StockManager();
});

// Exportar para uso global si es necesario
window.StockManager = StockManager;