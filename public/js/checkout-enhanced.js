/**
 * 🔥 CHECKOUT CON DATOS RECORDADOS - JavaScript Mejorado
 * Este script maneja la funcionalidad avanzada de recordar datos del cliente
 */

class CheckoutDataManager {
    constructor() {
        this.isLoggedIn = window.userLoggedIn || false;
        this.savedAddresses = window.savedAddresses || [];
        this.guestData = this.loadGuestData();
        this.editMode = false;
        
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadSavedGuestData();
        this.setupFormValidation();
        this.setupAddressManagement();
    }

    /**
     * Carga datos de invitado desde localStorage/cookies
     */
    loadGuestData() {
        try {
            const saved = localStorage.getItem('checkout_guest_data');
            if (saved) {
                const data = JSON.parse(saved);
                // Verificar que no sean muy antiguos (30 días)
                if (Date.now() - data.timestamp < 30 * 24 * 60 * 60 * 1000) {
                    return data;
                }
                // Si son antiguos, eliminar
                localStorage.removeItem('checkout_guest_data');
            }
        } catch (e) {
            console.warn('Error cargando datos de invitado:', e);
        }
        return null;
    }

    /**
     * Guarda datos de invitado
     */
    saveGuestData(name, phone) {
        if (this.isLoggedIn) return; // No guardar si está logueado

        const data = {
            name: name,
            phone: phone,
            timestamp: Date.now()
        };

        try {
            localStorage.setItem('checkout_guest_data', JSON.stringify(data));
            this.showNotification('Datos guardados para futuras compras', 'success');
        } catch (e) {
            console.warn('Error guardando datos de invitado:', e);
        }
    }

    /**
     * Carga datos guardados de invitado en el formulario
     */
    loadSavedGuestData() {
        if (this.isLoggedIn || !this.guestData) return;

        const nameInput = document.getElementById('customer_name');
        const phoneInput = document.getElementById('customer_phone');
        const saveCheckbox = document.getElementById('save_data');

        if (nameInput && !nameInput.value) {
            nameInput.value = this.guestData.name || '';
        }
        
        if (phoneInput && !phoneInput.value) {
            phoneInput.value = this.guestData.phone || '';
        }

        if (saveCheckbox) {
            saveCheckbox.checked = true;
        }

        // Mostrar banner informativo
        this.showGuestDataBanner();
    }

    /**
     * Muestra banner para usuarios invitados con datos guardados
     */
    showGuestDataBanner() {
        if (this.isLoggedIn || !this.guestData) return;

        const formSection = document.querySelector('.checkout-form-section');
        if (!formSection) return;

        const banner = document.createElement('div');
        banner.className = 'guest-data-banner';
        banner.innerHTML = `
            <div class="guest-data-info">
                <i class="fas fa-history"></i>
                <span>Hemos rellenado tus datos de la última compra.</span>
            </div>
            <div class="guest-data-actions">
                <button type="button" class="btn-small" onclick="checkoutDataManager.clearGuestData()">
                    <i class="fas fa-times"></i> Limpiar
                </button>
                <button type="button" class="btn-small" onclick="checkoutDataManager.showRegisterPrompt()">
                    <i class="fas fa-user-plus"></i> Crear cuenta
                </button>
            </div>
        `;

        // Agregar estilos si no existen
        if (!document.querySelector('#guest-banner-styles')) {
            const style = document.createElement('style');
            style.id = 'guest-banner-styles';
            style.textContent = `
                .guest-data-banner {
                    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                    color: white;
                    padding: 1rem;
                    border-radius: 8px;
                    margin-bottom: 1.5rem;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    animation: slideInDown 0.5s ease;
                }
                @keyframes slideInDown {
                    from { transform: translateY(-20px); opacity: 0; }
                    to { transform: translateY(0); opacity: 1; }
                }
            `;
            document.head.appendChild(style);
        }

        formSection.insertBefore(banner, formSection.firstChild);
    }

    /**
     * Limpia datos de invitado guardados
     */
    clearGuestData() {
        localStorage.removeItem('checkout_guest_data');
        this.guestData = null;
        
        // Limpiar formulario
        document.getElementById('customer_name').value = '';
        document.getElementById('customer_phone').value = '';
        document.getElementById('save_data').checked = false;
        
        // Eliminar banner
        const banner = document.querySelector('.guest-data-banner');
        if (banner) banner.remove();
        
        this.showNotification('Datos limpiados', 'info');
    }

    /**
     * Muestra prompt para crear cuenta
     */
    showRegisterPrompt() {
        const modal = this.createModal(`
            <h3 style="margin-bottom: 1rem; color: #2d3748;">¿Crear una cuenta?</h3>
            <p style="margin-bottom: 1.5rem; color: #4a5568; line-height: 1.5;">
                Al crear una cuenta podrás:
                <br>• Guardar múltiples direcciones
                <br>• Ver el historial de tus pedidos
                <br>• Recibir ofertas exclusivas
                <br>• Proceso de compra más rápido
            </p>
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">
                    Ahora no
                </button>
                <a href="index.php?controller=user&action=register" class="btn-primary">
                    Crear cuenta
                </a>
            </div>
        `);
        
        document.body.appendChild(modal);
    }

    /**
     * Configura event listeners
     */
    setupEventListeners() {
        // Listener para guardar datos de invitado
        const saveDataCheckbox = document.getElementById('save_data');
        if (saveDataCheckbox) {
            saveDataCheckbox.addEventListener('change', (e) => {
                if (e.target.checked) {
                    this.showDataSaveInfo();
                }
            });
        }

        // Listener para cambios en datos personales
        const nameInput = document.getElementById('customer_name');
        const phoneInput = document.getElementById('customer_phone');
        
        if (nameInput) {
            nameInput.addEventListener('blur', () => this.handleDataChange());
        }
        
        if (phoneInput) {
            phoneInput.addEventListener('blur', () => this.handleDataChange());
        }

        // Listener para departamentos
        const deptSelect = document.getElementById('department');
        if (deptSelect) {
            deptSelect.addEventListener('change', (e) => {
                this.loadMunicipalities(e.target.value);
            });
        }

        // Auto-guardado para invitados
        if (!this.isLoggedIn) {
            this.setupAutoSave();
        }
    }

    /**
     * Maneja cambios en los datos del usuario
     */
    handleDataChange() {
        if (this.isLoggedIn && !this.editMode) {
            this.showEditPrompt();
        }
    }

    /**
     * Muestra prompt para editar datos de usuario logueado
     */
    showEditPrompt() {
        const existingPrompt = document.querySelector('.edit-prompt');
        if (existingPrompt) return;

        const nameInput = document.getElementById('customer_name');
        const prompt = document.createElement('div');
        prompt.className = 'edit-prompt';
        prompt.innerHTML = `
            <small style="color: #e53e3e; font-weight: 600;">
                <i class="fas fa-info-circle"></i>
                Haz clic en "Editar" para modificar tus datos guardados
            </small>
        `;
        
        nameInput.parentNode.appendChild(prompt);
        
        setTimeout(() => prompt.remove(), 5000);
    }

    /**
     * Configura auto-guardado para usuarios invitados
     */
    setupAutoSave() {
        let saveTimeout;
        
        const autoSave = () => {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                const nameInput = document.getElementById('customer_name');
                const phoneInput = document.getElementById('customer_phone');
                const saveCheckbox = document.getElementById('save_data');
                
                if (saveCheckbox && saveCheckbox.checked && nameInput.value && phoneInput.value) {
                    this.saveGuestData(nameInput.value, phoneInput.value);
                }
            }, 2000);
        };

        document.getElementById('customer_name')?.addEventListener('input', autoSave);
        document.getElementById('customer_phone')?.addEventListener('input', autoSave);
    }

    /**
     * Carga municipios vía AJAX
     */
    async loadMunicipalities(department, selectedMunicipality = null) {
        const municipalitySelect = document.getElementById('municipality');
        
        if (!department) {
            municipalitySelect.innerHTML = '<option value="">Primero selecciona un departamento</option>';
            municipalitySelect.disabled = true;
            return;
        }
        
        municipalitySelect.innerHTML = '<option value="">Cargando municipios...</option>';
        municipalitySelect.disabled = true;
        
        try {
            const response = await fetch('get_municipalities.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `department=${encodeURIComponent(department)}`
            });
            
            const data = await response.json();
            
            municipalitySelect.innerHTML = '<option value="">Selecciona un municipio</option>';
            
            if (data.success && data.municipalities) {
                data.municipalities.forEach(municipality => {
                    const option = document.createElement('option');
                    option.value = municipality;
                    option.textContent = municipality;
                    if (selectedMunicipality && municipality === selectedMunicipality) {
                        option.selected = true;
                    }
                    municipalitySelect.appendChild(option);
                });
                municipalitySelect.disabled = false;
                
                // Animación suave
                municipalitySelect.style.opacity = '0.5';
                setTimeout(() => {
                    municipalitySelect.style.opacity = '1';
                    municipalitySelect.style.transition = 'opacity 0.3s ease';
                }, 100);
            }
        } catch (error) {
            console.error('Error cargando municipios:', error);
            municipalitySelect.innerHTML = '<option value="">Error cargando municipios</option>';
            this.showNotification('Error cargando municipios. Inténtalo de nuevo.', 'error');
        }
    }

    /**
     * Configura gestión de direcciones para usuarios logueados
     */
    setupAddressManagement() {
        if (!this.isLoggedIn) return;

        // Event listeners para selección de direcciones
        document.querySelectorAll('input[name="saved_address_id"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.value === 'new') {
                    this.showNewAddressFields();
                } else {
                    this.selectSavedAddress(e.target.value);
                }
            });
        });

        // Verificar si hay dirección por defecto seleccionada
        const defaultAddress = document.querySelector('input[name="saved_address_id"]:checked');
        if (defaultAddress && defaultAddress.value !== 'new') {
            this.selectSavedAddress(defaultAddress.value);
        }
    }

    /**
     * Selecciona una dirección guardada
     */
    selectSavedAddress(addressId) {
        const address = this.savedAddresses.find(addr => addr.id == addressId);
        if (!address) return;

        // Llenar campos
        const deptSelect = document.getElementById('department');
        const addressInput = document.getElementById('address');
        
        deptSelect.value = address.department;
        this.loadMunicipalities(address.department, address.municipality);
        addressInput.value = address.address;
        
        // Ocultar campos de nueva dirección
        const addressFields = document.getElementById('address-fields');
        if (addressFields) {
            addressFields.style.display = 'none';
            addressFields.style.opacity = '0';
        }
        
        this.showNotification(`Dirección "${address.alias}" seleccionada`, 'success');
    }

    /**
     * Muestra campos para nueva dirección
     */
    showNewAddressFields() {
        const addressFields = document.getElementById('address-fields');
        if (addressFields) {
            addressFields.style.display = 'block';
            addressFields.style.opacity = '0';
            
            setTimeout(() => {
                addressFields.style.opacity = '1';
                addressFields.style.transition = 'opacity 0.3s ease';
            }, 50);
        }
        
        // Limpiar campos
        document.getElementById('department').value = '';
        document.getElementById('municipality').innerHTML = '<option value="">Primero selecciona un departamento</option>';
        document.getElementById('address').value = '';
        document.getElementById('address_alias').value = '';
    }

    /**
     * Configura validación del formulario
     */
    setupFormValidation() {
        const form = document.getElementById('checkout-form');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            if (!this.validateForm()) {
                e.preventDefault();
            }
        });
    }

    /**
     * Valida el formulario completo
     */
    validateForm() {
        const errors = [];

        // Validar datos personales
        const name = document.getElementById('customer_name').value.trim();
        const phone = document.getElementById('customer_phone').value.trim();

        if (!name) errors.push('El nombre es requerido');
        if (!phone) errors.push('El teléfono es requerido');

        // Validar dirección
        const savedAddressSelected = document.querySelector('input[name="saved_address_id"]:checked');
        
        if (this.isLoggedIn && savedAddressSelected && savedAddressSelected.value !== 'new') {
            // Dirección guardada seleccionada, OK
        } else {
            // Validar campos de dirección manual
            const department = document.getElementById('department').value;
            const municipality = document.getElementById('municipality').value;
            const address = document.getElementById('address').value.trim();

            if (!department) errors.push('Selecciona un departamento');
            if (!municipality) errors.push('Selecciona un municipio');
            if (!address) errors.push('Ingresa la dirección completa');
        }

        // Mostrar errores
        if (errors.length > 0) {
            this.showNotification(errors.join('<br>'), 'error');
            return false;
        }

        // Guardar datos de invitado si está marcado
        const saveCheckbox = document.getElementById('save_data');
        if (!this.isLoggedIn && saveCheckbox && saveCheckbox.checked) {
            this.saveGuestData(name, phone);
        }

        return true;
    }

    /**
     * Muestra información sobre guardado de datos
     */
    showDataSaveInfo() {
        this.showNotification(
            'Tus datos se guardarán de forma segura para futuras compras. ' +
            'También puedes crear una cuenta para más beneficios.',
            'info',
            5000
        );
    }

    /**
     * Crea un modal genérico
     */
    createModal(content) {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.3s ease;
        `;

        const modal = document.createElement('div');
        modal.className = 'modal-content';
        modal.style.cssText = `
            background: white;
            padding: 2rem;
            border-radius: 12px;
            max-width: 400px;
            width: 90%;
            animation: slideInUp 0.3s ease;
        `;
        modal.innerHTML = content;

        // Agregar estilos de animación
        if (!document.querySelector('#modal-animations')) {
            const style = document.createElement('style');
            style.id = 'modal-animations';
            style.textContent = `
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes slideInUp {
                    from { transform: translateY(30px); opacity: 0; }
                    to { transform: translateY(0); opacity: 1; }
                }
                .btn-primary, .btn-secondary {
                    padding: 0.75rem 1.5rem;
                    border-radius: 6px;
                    text-decoration: none;
                    font-weight: 600;
                    border: none;
                    cursor: pointer;
                    transition: all 0.3s ease;
                }
                .btn-primary {
                    background: #48bb78;
                    color: white;
                }
                .btn-primary:hover {
                    background: #38a169;
                }
                .btn-secondary {
                    background: #e2e8f0;
                    color: #4a5568;
                }
                .btn-secondary:hover {
                    background: #cbd5e0;
                }
            `;
            document.head.appendChild(style);
        }

        overlay.appendChild(modal);
        
        // Cerrar al hacer clic fuera del modal
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.remove();
            }
        });

        return overlay;
    }

    /**
     * Muestra notificaciones al usuario
     */
    showNotification(message, type = 'info', duration = 3000) {
        // Crear contenedor de notificaciones si no existe
        let container = document.getElementById('notification-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-container';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10001;
                pointer-events: none;
            `;
            document.body.appendChild(container);
        }

        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        
        const colors = {
            success: '#48bb78',
            error: '#e53e3e',
            warning: '#ed8936',
            info: '#4299e1'
        };

        notification.style.cssText = `
            background: ${colors[type] || colors.info};
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            pointer-events: auto;
            max-width: 350px;
            word-wrap: break-word;
        `;

        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;

        container.appendChild(notification);

        // Animar entrada
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 10);

        // Auto-remover
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, duration);

        // Remover al hacer clic
        notification.addEventListener('click', () => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => notification.remove(), 300);
        });
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    window.checkoutDataManager = new CheckoutDataManager();
});

// Funciones globales para compatibilidad con el HTML existente
function toggleEditMode() {
    if (window.checkoutDataManager) {
        window.checkoutDataManager.editMode = !window.checkoutDataManager.editMode;
        
        const inputs = ['customer_name', 'customer_phone'];
        inputs.forEach(inputId => {
            const input = document.getElementById(inputId);
            if (window.checkoutDataManager.editMode) {
                input.removeAttribute('readonly');
                input.style.background = 'white';
            } else {
                input.setAttribute('readonly', true);
                input.style.background = '#f7fafc';
            }
        });
        
        const btn = event.target.closest('button');
        if (window.checkoutDataManager.editMode) {
            btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
        } else {
            btn.innerHTML = '<i class="fas fa-edit"></i> Editar';
        }
    }
}

function clearUserData() {
    if (window.checkoutDataManager) {
        window.checkoutDataManager.clearGuestData();
    }
}

function selectAddress(addressId) {
    if (window.checkoutDataManager) {
        window.checkoutDataManager.selectSavedAddress(addressId);
    }
}

function selectNewAddress() {
    if (window.checkoutDataManager) {
        window.checkoutDataManager.showNewAddressFields();
    }
}