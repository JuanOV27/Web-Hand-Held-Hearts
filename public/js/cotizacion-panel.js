/**
 * Sistema de Panel Lateral Desplegable para Cotización
 * Integrado con el módulo de creación de productos
 */

class CotizacionPanel {
    constructor() {
        this.panel = null;
        this.overlay = null;
        this.toggleBtn = null;
        this.iframe = null;
        this.isOpen = false;

        this.init();
    }

    /**
     * Inicializar el sistema del panel
     */
    init() {
        // Esperar a que el DOM esté completamente cargado
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }
    }

    /**
     * Configurar todos los elementos del panel
     */
    setup() {
        this.createPanelElements();
        this.bindEvents();
        this.setupMessageListener();
        console.log('✅ Sistema de panel de cotización inicializado');
    }

    /**
     * Crear todos los elementos HTML del panel
     */
    createPanelElements() {
        // Crear overlay
        this.overlay = document.createElement('div');
        this.overlay.className = 'cotizacion-overlay';
        document.body.appendChild(this.overlay);

        // Crear botón flotante
        this.toggleBtn = document.createElement('button');
        this.toggleBtn.className = 'cotizacion-toggle-btn';
        this.toggleBtn.innerHTML = `
            <span class="toggle-icon">💰</span>
            <span class="toggle-text">COTIZACIÓN</span>
        `;
        document.body.appendChild(this.toggleBtn);

        // Crear panel lateral
        this.panel = document.createElement('div');
        this.panel.className = 'cotizacion-sidebar-panel';
        this.panel.innerHTML = `
            <div class="cotizacion-panel-header">
                <h2>
                    <span class="header-icon">💰</span>
                    Sistema de Cotización 3D
                </h2>
                <div class="cotizacion-panel-header-actions">
                    <button class="btn-sync-data" title="Sincronizar precio al formulario">
                        <span class="sync-icon">🔄</span>
                        <span>Sincronizar Precio</span>
                    </button>
                    <button class="btn-close-panel" title="Cerrar panel">×</button>
                </div>
            </div>
            <div class="cotizacion-panel-content">
                <div class="cotizacion-loading">
                    <div class="spinner"></div>
                    <p id="loadingMessage">Cargando sistema de cotización...</p>
                    <p style="font-size: 0.85rem; color: #6b7280; margin-top: 10px;">Por favor espera unos segundos ⏱️</p>
                </div>
                <iframe class="cotizacion-iframe" style="display: none;"></iframe>
            </div>
        `;
        document.body.appendChild(this.panel);

        // Guardar referencias a elementos internos
        this.iframe = this.panel.querySelector('.cotizacion-iframe');
        this.loadingIndicator = this.panel.querySelector('.cotizacion-loading');
        this.loadingMessage = this.panel.querySelector('#loadingMessage');
        this.closeBtn = this.panel.querySelector('.btn-close-panel');
        this.syncBtn = this.panel.querySelector('.btn-sync-data');
    }

    /**
     * Vincular eventos a los botones
     */
    bindEvents() {
        // Toggle del panel
        this.toggleBtn.addEventListener('click', () => this.toggle());

        // Cerrar panel
        this.closeBtn.addEventListener('click', () => this.close());

        // Cerrar al hacer click en el overlay
        this.overlay.addEventListener('click', () => this.close());

        // Sincronizar datos
        this.syncBtn.addEventListener('click', () => this.syncPriceToForm());

        // Cerrar con tecla ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });

        // Evento cuando el iframe termina de cargar el HTML
        this.iframe.addEventListener('load', () => {
            console.log('📄 Iframe HTML cargado, esperando que los scripts se inicialicen...');

            // NO ocultar el loading aquí - esperar el mensaje 'cotizacion-ready' del bridge
            // El bridge enviará el mensaje cuando TODO esté completamente listo

            this.updateLoadingMessage('Inicializando sistema...');

            // Timeout de seguridad: si no recibimos el mensaje en 8 segundos, ocultar el loading de todas formas
            this.safetyTimeout = setTimeout(() => {
                if (this.loadingIndicator && this.loadingIndicator.style.display !== 'none') {
                    console.warn('⚠️ No se recibió mensaje de confirmación del bridge, mostrando de todas formas...');
                    this.hideLoading();
                }
            }, 8000);
        });

        // NO usar timeout - dejar que el evento load lo maneje
        // El iframe carga correctamente, solo tarda unos segundos
    }

    /**
     * Configurar listener para mensajes del iframe
     */
    setupMessageListener() {
        window.addEventListener('message', (event) => {
            // Verificar origen del mensaje (opcional, por seguridad)
            // if (event.origin !== 'http://localhost') return;

            if (event.data && event.data.type === 'cotizacion-ready') {
                console.log('✅ Sistema de cotización confirmó que está listo:', event.data.message);

                // Limpiar el timeout de seguridad
                if (this.safetyTimeout) {
                    clearTimeout(this.safetyTimeout);
                }

                // Ocultar loading cuando recibimos confirmación de que está listo
                this.hideLoading();
            }

            if (event.data && event.data.type === 'cotizacion-data') {
                console.log('📊 Datos recibidos del sistema de cotización:', event.data);
                this.handleCotizacionData(event.data);
            }
        });
    }

    /**
     * Abrir el panel
     */
    open() {
        if (this.isOpen) return;

        // Cargar el iframe si aún no tiene la URL correcta
        const cotizacionUrl = 'http://localhost/gestion3d/cotizacion.html';
        const currentSrc = this.iframe.getAttribute('src');

        console.log('📥 Abriendo panel de cotización...');
        console.log('🔍 iframe.src actual:', this.iframe.src || '(vacío)');
        console.log('🔍 getAttribute("src"):', currentSrc || '(null)');

        // Si no tiene src o no es la URL correcta, establecerla
        if (!currentSrc || !currentSrc.includes('gestion3d/cotizacion.html')) {
            console.log('📥 Cargando sistema de cotización en iframe...');
            console.log('🌐 Estableciendo URL:', cotizacionUrl);

            // Mostrar mensaje de progreso
            this.updateLoadingMessage('Conectando al sistema de cotización...');

            // Establecer la URL del iframe
            this.iframe.setAttribute('src', cotizacionUrl);

            // Log de errores del iframe
            this.iframe.onerror = () => {
                console.error('❌ Error al cargar el iframe de cotización');
                this.showNotification('Error', 'No se pudo cargar el sistema de cotización', 'error');
            };

            // Simular progreso mientras carga
            let loadingStep = 0;
            const loadingSteps = [
                'Cargando interfaz...',
                'Cargando módulos de cálculo...',
                'Inicializando herramientas...',
                'Casi listo...'
            ];

            this.loadingInterval = setInterval(() => {
                if (loadingStep < loadingSteps.length && this.loadingIndicator.style.display !== 'none') {
                    this.updateLoadingMessage(loadingSteps[loadingStep]);
                    loadingStep++;
                } else {
                    clearInterval(this.loadingInterval);
                }
            }, 1000);
        }

        this.panel.classList.add('active');
        this.overlay.classList.add('active');
        this.toggleBtn.classList.add('active');
        this.isOpen = true;

        // Bloquear scroll del body
        document.body.style.overflow = 'hidden';

        this.showNotification('Panel de cotización abierto', 'Calcula el precio de tu producto', 'info');
    }

    /**
     * Cerrar el panel
     */
    close() {
        if (!this.isOpen) return;

        this.panel.classList.remove('active');
        this.overlay.classList.remove('active');
        this.toggleBtn.classList.remove('active');
        this.isOpen = false;

        // Restaurar scroll del body
        document.body.style.overflow = '';
    }

    /**
     * Alternar estado del panel
     */
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    /**
     * Actualizar mensaje de carga
     */
    updateLoadingMessage(message) {
        if (this.loadingMessage) {
            this.loadingMessage.textContent = message;
            console.log('📝', message);
        }
    }

    /**
     * Ocultar indicador de carga
     */
    hideLoading() {
        console.log('🔄 Ocultando loading y mostrando iframe...');

        // Limpiar el intervalo de progreso si existe
        if (this.loadingInterval) {
            clearInterval(this.loadingInterval);
        }

        this.loadingIndicator.style.display = 'none';
        this.iframe.style.display = 'block';

        // Verificar que el iframe sea visible
        const iframeStyles = window.getComputedStyle(this.iframe);
        console.log('📐 Iframe display:', iframeStyles.display);
        console.log('📐 Iframe width:', iframeStyles.width);
        console.log('📐 Iframe height:', iframeStyles.height);
        console.log('📐 Iframe visibility:', iframeStyles.visibility);
        console.log('📐 Iframe opacity:', iframeStyles.opacity);
    }

    /**
     * Manejar datos recibidos del sistema de cotización
     */
    handleCotizacionData(data) {
        // Guardar los datos en una variable global o localStorage
        window.cotizacionData = data;
        localStorage.setItem('cotizacionData', JSON.stringify(data));

        console.log('💾 Datos de cotización guardados:', data);
    }

    /**
     * Sincronizar precio al formulario de producto
     */
    syncPriceToForm() {
        // Intentar obtener datos de la cotización
        let cotizacionData = window.cotizacionData;

        // Si no hay datos en memoria, intentar desde localStorage
        if (!cotizacionData) {
            const storedData = localStorage.getItem('cotizacionData');
            if (storedData) {
                cotizacionData = JSON.parse(storedData);
            }
        }

        // Si aún no hay datos, intentar obtenerlos del iframe
        if (!cotizacionData) {
            // Enviar mensaje al iframe para solicitar datos
            this.iframe.contentWindow.postMessage({ type: 'get-cotizacion-data' }, '*');

            this.showNotification(
                'Calculando precio...',
                'Primero calcula una cotización en el panel',
                'info'
            );
            return;
        }

        // Buscar el campo de precio en el formulario
        const priceInput = document.getElementById('price') ||
                          document.querySelector('input[name="price"]');

        if (!priceInput) {
            this.showNotification(
                'Error',
                'No se encontró el campo de precio en el formulario',
                'error'
            );
            return;
        }

        // Determinar qué precio usar (minorista por defecto)
        const precioMinorista = cotizacionData.precioMinorista || cotizacionData.price || 0;
        const precioBase = cotizacionData.precioBase || 0;

        // Asignar el precio al formulario
        priceInput.value = precioMinorista;

        // Disparar evento de cambio para actualizar cualquier listener
        priceInput.dispatchEvent(new Event('input', { bubbles: true }));
        priceInput.dispatchEvent(new Event('change', { bubbles: true }));

        // Resaltar el campo temporalmente
        this.highlightField(priceInput);

        // Mostrar notificación de éxito
        this.showNotification(
            '✅ Precio sincronizado',
            `Precio aplicado: $${this.formatCurrency(precioMinorista)}`,
            'success'
        );

        // También intentar sincronizar otros campos si existen
        this.syncAdditionalFields(cotizacionData);
    }

    /**
     * Sincronizar campos adicionales del formulario
     */
    syncAdditionalFields(data) {
        // Nombre de la pieza
        const nameInput = document.getElementById('name') ||
                         document.querySelector('input[name="name"]');
        if (nameInput && data.nombrePieza && !nameInput.value) {
            nameInput.value = data.nombrePieza;
            this.highlightField(nameInput);
        }

        // Descripción (si incluye detalles de la cotización)
        const descriptionInput = document.getElementById('description') ||
                                document.querySelector('textarea[name="description"]');
        if (descriptionInput && data.detalles) {
            const detallesCotizacion = `
Detalles de cotización:
- Peso: ${data.pesoPieza || 'N/A'}g
- Tiempo de impresión: ${data.tiempoImpresion || 'N/A'} min
- Material: ${data.material || 'N/A'}
- Precio base: $${this.formatCurrency(data.precioBase || 0)}
- Precio minorista: $${this.formatCurrency(data.precioMinorista || 0)}
            `.trim();

            // Agregar detalles solo si la descripción está vacía o si el usuario lo permite
            if (!descriptionInput.value) {
                descriptionInput.value = detallesCotizacion;
                this.highlightField(descriptionInput);
            }
        }
    }

    /**
     * Resaltar campo temporalmente
     */
    highlightField(field) {
        const originalBorder = field.style.border;
        const originalBackground = field.style.background;

        field.style.border = '3px solid #10b981';
        field.style.background = '#d1fae5';

        setTimeout(() => {
            field.style.border = originalBorder;
            field.style.background = originalBackground;
        }, 2000);
    }

    /**
     * Formatear moneda
     */
    formatCurrency(value) {
        return new Intl.NumberFormat('es-CO', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(value);
    }

    /**
     * Mostrar notificación
     */
    showNotification(title, message, type = 'info') {
        // Crear elemento de notificación
        const notification = document.createElement('div');
        notification.className = `cotizacion-notification ${type}`;

        const iconMap = {
            success: '✅',
            error: '❌',
            info: 'ℹ️',
            warning: '⚠️'
        };

        notification.innerHTML = `
            <div class="notification-icon">${iconMap[type]}</div>
            <div class="notification-content">
                <p class="notification-title">${title}</p>
                <p class="notification-message">${message}</p>
            </div>
        `;

        document.body.appendChild(notification);

        // Mostrar con animación
        setTimeout(() => notification.classList.add('show'), 100);

        // Ocultar y remover después de 4 segundos
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 400);
        }, 4000);
    }

    /**
     * Obtener datos actuales de cotización
     */
    getCotizacionData() {
        return window.cotizacionData || JSON.parse(localStorage.getItem('cotizacionData') || '{}');
    }

    /**
     * Limpiar datos de cotización
     */
    clearCotizacionData() {
        window.cotizacionData = null;
        localStorage.removeItem('cotizacionData');
        this.showNotification('Datos limpiados', 'Datos de cotización eliminados', 'info');
    }
}

// Inicializar el panel cuando se cargue el script
const cotizacionPanel = new CotizacionPanel();

// Exponer funciones globales para fácil acceso
window.cotizacionPanel = cotizacionPanel;
window.openCotizacionPanel = () => cotizacionPanel.open();
window.closeCotizacionPanel = () => cotizacionPanel.close();
window.syncCotizacionPrice = () => cotizacionPanel.syncPriceToForm();
