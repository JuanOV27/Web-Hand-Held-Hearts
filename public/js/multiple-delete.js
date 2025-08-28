/**
 * Sistema de Eliminación Múltiple de Administradores
 * Maneja la selección múltiple y eliminación en lote
 */

class MultipleDeleteManager {
    constructor() {
        this.selectedAdmins = new Set();
        this.isMultiSelectMode = false;
        this.currentUserId = null;
        this.init();
    }

    /**
     * Inicializa el sistema de eliminación múltiple
     */
    init() {
        this.setupEventListeners();
        this.getCurrentUserId();
        this.createMultiSelectUI();
    }

    /**
     * Obtiene el ID del usuario actual desde la sesión
     */
    getCurrentUserId() {
        // Intentar obtener desde elemento oculto en el DOM
        const userIdElement = document.querySelector('#current-user-id');
        if (userIdElement) {
            this.currentUserId = parseInt(userIdElement.value);
        } else {
            // Fallback: obtener desde atributo data en el body
            const userId = document.body.getAttribute('data-current-user-id');
            if (userId) {
                this.currentUserId = parseInt(userId);
            }
        }
        
        console.log('Current User ID:', this.currentUserId);
    }

    /**
     * Crea la interfaz de selección múltiple
     */
    createMultiSelectUI() {
        const container = document.getElementById('admins-container');
        if (!container) return;

        // Crear contenedor de switch de selección múltiple
        const multiSelectContainer = document.createElement('div');
        multiSelectContainer.className = 'multi-select-container';
        multiSelectContainer.innerHTML = `
            <label class="multi-select-switch">
                <input type="checkbox" id="multiSelectToggle">
                <span class="multi-select-slider"></span>
            </label>
            <label for="multiSelectToggle" class="multi-select-label">
                Selección múltiple para eliminación
            </label>
        `;

        // Crear indicador de selección
        const selectionIndicator = document.createElement('div');
        selectionIndicator.className = 'selection-indicator';
        selectionIndicator.id = 'selection-indicator';
        selectionIndicator.innerHTML = `
            <div class="selection-count">
                <span id="selected-count">0</span> administradores seleccionados
            </div>
            <div class="bulk-actions">
                <button class="bulk-select-all-btn" onclick="multiDeleteManager.selectAll()">
                    Seleccionar todos
                </button>
                <button class="bulk-delete-btn" id="bulk-delete-btn" disabled onclick="multiDeleteManager.confirmBulkDelete()">
                    🗑️ Eliminar seleccionados
                </button>
            </div>
        `;

        // Insertar antes del contenedor de administradores
        container.parentNode.insertBefore(multiSelectContainer, container);
        container.parentNode.insertBefore(selectionIndicator, container);

        this.addCheckboxesToAdminCards();
    }

    /**
     * Agrega checkboxes a las tarjetas de administradores
     */
    addCheckboxesToAdminCards() {
        const adminCards = document.querySelectorAll('.admin-card-improved');
        
        adminCards.forEach(card => {
            const adminInfo = card.querySelector('.admin-info-improved');
            const adminId = parseInt(adminInfo.dataset.id);
            
            // No permitir seleccionar al usuario actual
            if (adminId === this.currentUserId) {
                card.classList.add('non-deletable');
                return;
            }

            // Crear checkbox de selección
            const checkboxContainer = document.createElement('div');
            checkboxContainer.className = 'selection-checkbox';
            checkboxContainer.innerHTML = `
                <input type="checkbox" id="select-admin-${adminId}" data-admin-id="${adminId}">
                <div class="selection-checkbox-custom"></div>
            `;

            card.appendChild(checkboxContainer);
            
            // Evento para selección individual
            const checkbox = checkboxContainer.querySelector('input');
            checkbox.addEventListener('change', (e) => {
                this.handleIndividualSelection(e);
            });

            // Evento para clic en la tarjeta (solo en modo selección)
            card.addEventListener('click', (e) => {
                if (this.isMultiSelectMode && !e.target.closest('.admin-actions-improved') && !e.target.closest('.admin-name-improved') && !e.target.closest('.admin-avatar-improved')) {
                    e.preventDefault();
                    checkbox.checked = !checkbox.checked;
                    this.handleIndividualSelection({ target: checkbox });
                }
            });
        });
    }

    /**
     * Configura los event listeners
     */
    setupEventListeners() {
        document.addEventListener('DOMContentLoaded', () => {
            // Listener para el toggle de selección múltiple
            document.addEventListener('change', (e) => {
                if (e.target.id === 'multiSelectToggle') {
                    this.toggleMultiSelectMode(e.target.checked);
                }
            });
        });
    }

    /**
     * Activa/desactiva el modo de selección múltiple
     */
    toggleMultiSelectMode(enabled) {
        this.isMultiSelectMode = enabled;
        const container = document.querySelector('.multi-select-container');
        const indicator = document.getElementById('selection-indicator');
        const adminCards = document.querySelectorAll('.admin-card-improved');

        if (enabled) {
            // Activar modo selección múltiple
            container.classList.add('active');
            indicator.classList.add('show');
            
            adminCards.forEach(card => {
                if (!card.classList.contains('non-deletable')) {
                    card.classList.add('selectable');
                }
            });

            // Mostrar mensaje informativo
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showSuccess('Modo de selección múltiple activado. Haga clic en las tarjetas para seleccionar administradores.', true, 3000);
            }

        } else {
            // Desactivar modo selección múltiple
            container.classList.remove('active');
            indicator.classList.remove('show');
            
            adminCards.forEach(card => {
                card.classList.remove('selectable', 'selected');
            });

            // Limpiar selección
            this.clearSelection();
        }
    }

    /**
     * Maneja la selección individual de administradores
     */
    handleIndividualSelection(event) {
        const checkbox = event.target;
        const adminId = parseInt(checkbox.dataset.adminId);
        const card = checkbox.closest('.admin-card-improved');

        if (checkbox.checked) {
            this.selectedAdmins.add(adminId);
            card.classList.add('selected');
        } else {
            this.selectedAdmins.delete(adminId);
            card.classList.remove('selected');
        }

        this.updateSelectionIndicator();
    }

    /**
     * Actualiza el indicador de selección
     */
    updateSelectionIndicator() {
        const countElement = document.getElementById('selected-count');
        const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
        
        if (countElement) {
            countElement.textContent = this.selectedAdmins.size;
        }

        if (bulkDeleteBtn) {
            bulkDeleteBtn.disabled = this.selectedAdmins.size === 0;
        }
    }

    /**
     * Selecciona todos los administradores (excepto el usuario actual)
     */
    selectAll() {
        const checkboxes = document.querySelectorAll('.selection-checkbox input[type="checkbox"]');
        
        checkboxes.forEach(checkbox => {
            const adminId = parseInt(checkbox.dataset.adminId);
            if (adminId !== this.currentUserId && !checkbox.checked) {
                checkbox.checked = true;
                this.selectedAdmins.add(adminId);
                checkbox.closest('.admin-card-improved').classList.add('selected');
            }
        });

        this.updateSelectionIndicator();

        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess(`${this.selectedAdmins.size} administradores seleccionados.`, true, 2000);
        }
    }

    /**
     * Limpia toda la selección
     */
    clearSelection() {
        this.selectedAdmins.clear();
        
        const checkboxes = document.querySelectorAll('.selection-checkbox input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
            checkbox.closest('.admin-card-improved').classList.remove('selected');
        });

        this.updateSelectionIndicator();
    }

    /**
     * Confirma la eliminación múltiple
     */
    confirmBulkDelete() {
        if (this.selectedAdmins.size === 0) {
            if (typeof systemMessages !== 'undefined') {
                systemMessages.showWarning('No hay administradores seleccionados para eliminar.');
            } else {
                alert('No hay administradores seleccionados para eliminar.');
            }
            return;
        }

        // Obtener nombres de los administradores seleccionados
        const selectedNames = this.getSelectedAdminNames();
        const count = this.selectedAdmins.size;
        
        const message = `¿Está seguro de que desea eliminar ${count} administrador${count > 1 ? 'es' : ''}?\n\n` +
                       `Los siguientes administradores serán eliminados:\n\n${selectedNames.join(', ')}\n\n` +
                       `Esta acción cambiará su rol a cliente y no podrán acceder al panel de administración.`;

        if (typeof systemMessages !== 'undefined') {
            systemMessages.showDelete(
                message,
                () => this.executeBulkDelete(),
                () => {
                    if (typeof systemMessages !== 'undefined') {
                        systemMessages.showSuccess('Eliminación cancelada.', true, 2000);
                    }
                }
            );
        } else {
            if (confirm(message)) {
                this.executeBulkDelete();
            }
        }
    }

    /**
     * Obtiene los nombres de los administradores seleccionados
     */
    getSelectedAdminNames() {
        const names = [];
        
        this.selectedAdmins.forEach(adminId => {
            const card = document.querySelector(`[data-admin-id="${adminId}"]`).closest('.admin-card-improved');
            const nameElement = card.querySelector('.admin-name-improved');
            if (nameElement) {
                names.push(nameElement.textContent.trim());
            }
        });

        return names;
    }

    /**
     * Ejecuta la eliminación múltiple
     */
    executeBulkDelete() {
        const adminIds = Array.from(this.selectedAdmins);
        
        if (typeof systemMessages !== 'undefined') {
            systemMessages.showSuccess('Procesando eliminación múltiple...', false);
        }

        // Crear formulario para envío
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'index.php?controller=admin&action=manageAdmins';
        form.style.display = 'none';

        // Agregar campo de acción
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'bulk_delete';
        form.appendChild(actionInput);

        // Agregar IDs de administradores
        adminIds.forEach(adminId => {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'admin_ids[]';
            idInput.value = adminId;
            form.appendChild(idInput);
        });

        // Enviar formulario
        document.body.appendChild(form);
        form.submit();
    }

    /**
     * Deselecciona un administrador específico
     */
    deselectAdmin(adminId) {
        this.selectedAdmins.delete(adminId);
        const checkbox = document.querySelector(`[data-admin-id="${adminId}"]`);
        if (checkbox) {
            checkbox.checked = false;
            checkbox.closest('.admin-card-improved').classList.remove('selected');
        }
        this.updateSelectionIndicator();
    }

    /**
     * Obtiene la lista de administradores seleccionados
     */
    getSelectedAdmins() {
        return Array.from(this.selectedAdmins);
    }

    /**
     * Verifica si un administrador está seleccionado
     */
    isAdminSelected(adminId) {
        return this.selectedAdmins.has(adminId);
    }
}

// Inicializar el sistema de eliminación múltiple
let multiDeleteManager;

document.addEventListener('DOMContentLoaded', function() {
    // Verificar si estamos en la página de gestión de administradores
    if (document.getElementById('admins-container')) {
        multiDeleteManager = new MultipleDeleteManager();
    }
});

// Funciones auxiliares para compatibilidad
window.multiDeleteManager = {
    selectAll: function() {
        if (multiDeleteManager) {
            multiDeleteManager.selectAll();
        }
    },
    confirmBulkDelete: function() {
        if (multiDeleteManager) {
            multiDeleteManager.confirmBulkDelete();
        }
    }
};