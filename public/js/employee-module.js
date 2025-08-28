/**
 * employee-module.js - Funcionalidades JavaScript para el módulo de empleados
 * HandHeldHearts - Sistema de gestión operativa
 */

class EmployeeModule {
    constructor() {
        this.notifications = [];
        this.chatUpdateInterval = null;
        this.notificationEventSource = null;
        this.lastMessageId = 0;
        this.currentOrderId = null;
        
        this.init();
    }

    /**
     * Inicializar el módulo
     */
    init() {
        this.setupEventListeners();
        this.initializeNotifications();
        this.setupChatFunctionality();
        this.initializeAutoRefresh();
        this.setupKeyboardShortcuts();
        
        console.log('EmployeeModule initialized successfully');
    }

    /**
     * Configurar event listeners
     */
    setupEventListeners() {
        // Listeners para filtros
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-filter')) {
                this.toggleFilters(e.target);
            }
        });

        // Listeners para acciones de pedidos
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-assign')) {
                this.handleOrderAssignment(e);
            }
            
            if (e.target.closest('.btn-update-status')) {
                this.handleStatusUpdate(e);
            }
        });

        // Listeners para mensajes del sistema
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-expand')) {
                this.toggleMessageExpansion(e);
            }
            
            if (e.target.closest('.btn-acknowledge')) {
                this.acknowledgeMessage(e);
            }
        });

        // Listener para chat
        document.addEventListener('submit', (e) => {
            if (e.target.classList.contains('chat-form')) {
                this.handleChatSubmit(e);
            }
        });

        // Listeners para plantillas de chat
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-template')) {
                this.insertChatTemplate(e);
            }
        });
    }

    /**
     * Inicializar sistema de notificaciones
     */
    initializeNotifications() {
        // Verificar soporte para Server-Sent Events
        if (typeof(EventSource) !== "undefined") {
            this.setupRealTimeNotifications();
        } else {
            console.warn('Server-Sent Events no soportados, usando polling');
            this.setupPollingNotifications();
        }

        // Configurar notificaciones del navegador
        this.requestNotificationPermission();
    }

    /**
     * Configurar notificaciones en tiempo real
     */
    setupRealTimeNotifications() {
        try {
            this.notificationEventSource = new EventSource('index.php?controller=employee&action=getNotifications');
            
            this.notificationEventSource.onmessage = (event) => {
                try {
                    const notification = JSON.parse(event.data);
                    this.showNotification(notification);
                    this.playNotificationSound();
                } catch (error) {
                    console.error('Error parsing notification:', error);
                }
            };

            this.notificationEventSource.onerror = (error) => {
                console.error('EventSource error:', error);
                // Reconectar después de 5 segundos
                setTimeout(() => {
                    this.setupRealTimeNotifications();
                }, 5000);
            };
        } catch (error) {
            console.error('Error setting up real-time notifications:', error);
            this.setupPollingNotifications();
        }
    }

    /**
     * Configurar polling para navegadores sin SSE
     */
    setupPollingNotifications() {
        setInterval(() => {
            this.checkForUpdates();
        }, 15000); // Verificar cada 15 segundos
    }

    /**
     * Configurar funcionalidades del chat
     */
    setupChatFunctionality() {
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            this.currentOrderId = this.getOrderIdFromUrl();
            this.scrollChatToBottom();
            this.setupChatAutoUpdate();
            this.setupChatTextarea();
        }
    }

    /**
     * Configurar auto-actualización del chat
     */
    setupChatAutoUpdate() {
        if (this.currentOrderId) {
            this.chatUpdateInterval = setInterval(() => {
                this.updateChatMessages();
            }, 5000); // Actualizar cada 5 segundos
        }
    }

    /**
     * Actualizar mensajes del chat
     */
    async updateChatMessages() {
        try {
            const response = await fetch(
                `index.php?controller=employee&action=getChatMessages&order_id=${this.currentOrderId}&last_message_id=${this.lastMessageId}`
            );
            
            const data = await response.json();
            
            if (data.success && data.messages.length > 0) {
                this.appendNewMessages(data.messages);
                this.lastMessageId = Math.max(...data.messages.map(m => m.id));
            }
        } catch (error) {
            console.error('Error updating chat messages:', error);
        }
    }

    /**
     * Agregar nuevos mensajes al chat
     */
    appendNewMessages(messages) {
        const chatMessages = document.getElementById('chatMessages');
        if (!chatMessages) return;

        messages.forEach(message => {
            const messageElement = this.createMessageElement(message);
            chatMessages.appendChild(messageElement);
        });

        this.scrollChatToBottom();
        
        // Mostrar notificación si hay mensajes del cliente
        const customerMessages = messages.filter(m => m.sender_type === 'customer');
        if (customerMessages.length > 0) {
            this.showBrowserNotification(
                'Nuevo mensaje del cliente',
                `${customerMessages.length} nuevo(s) mensaje(s) en el pedido #${this.currentOrderId}`
            );
        }
    }

    /**
     * Crear elemento HTML para mensaje
     */
    createMessageElement(message) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message-bubble ${message.sender_type}`;
        
        messageDiv.innerHTML = `
            <div class="message-content">
                <p>${this.escapeHtml(message.message).replace(/\n/g, '<br>')}</p>
            </div>
            <div class="message-meta">
                <span class="sender">${this.escapeHtml(message.username)}</span>
                <span class="time">${this.formatTime(message.created_at)}</span>
            </div>
        `;
        
        return messageDiv;
    }

    /**
     * Configurar textarea del chat
     */
    setupChatTextarea() {
        const chatInput = document.getElementById('chatInput');
        if (!chatInput) return;

        // Auto-resize
        chatInput.addEventListener('input', () => {
            chatInput.style.height = 'auto';
            chatInput.style.height = chatInput.scrollHeight + 'px';
        });

        // Envío con Enter (pero no Shift+Enter)
        chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                const form = chatInput.closest('form');
                if (form) form.submit();
            }
        });
    }

    /**
     * Inicializar auto-refresh general
     */
    initializeAutoRefresh() {
        // Auto-refresh de páginas principales cada 30 segundos
        if (this.isEmployeePage() && !this.isDetailPage()) {
            setInterval(() => {
                if (!this.hasActiveModals()) {
                    this.refreshPageData();
                }
            }, 30000);
        }
    }

    /**
     * Configurar atajos de teclado
     */
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + R para refresh manual
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                this.refreshPageData();
            }

            // Escape para cerrar modales
            if (e.key === 'Escape') {
                this.closeActiveModals();
            }

            // F2 para enfocar chat (si está disponible)
            if (e.key === 'F2') {
                e.preventDefault();
                const chatInput = document.getElementById('chatInput');
                if (chatInput) chatInput.focus();
            }
        });
    }

    /**
     * Manejar envío de chat
     */
    handleChatSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const submitButton = form.querySelector('button[type="submit"]');
        const messageInput = form.querySelector('textarea[name="message"]');

        // Deshabilitar botón temporalmente
        submitButton.disabled = true;
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<div class="spinner"></div>';

        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                messageInput.value = '';
                messageInput.style.height = 'auto';
                this.showSuccessMessage('Mensaje enviado');
                // Actualizar chat inmediatamente
                setTimeout(() => this.updateChatMessages(), 500);
            } else {
                this.showErrorMessage('Error al enviar mensaje');
            }
        })
        .catch(error => {
            console.error('Error sending message:', error);
            this.showErrorMessage('Error de conexión');
        })
        .finally(() => {
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
        });
    }

    /**
     * Insertar plantilla en el chat
     */
    insertChatTemplate(e) {
        e.preventDefault();
        const templateType = e.target.textContent.trim().toLowerCase();
        const chatInput = document.getElementById('chatInput');
        
        if (!chatInput) return;

        let template = '';
        
        switch (templateType) {
            case 'solicitar verificación':
                template = '¡Hola! Para continuar con tu pedido, necesitamos que verifiques el pago. ¿Podrías proporcionarnos el comprobante de transferencia o consignación?';
                break;
            case 'actualización de estado':
                template = 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel de cliente.';
                break;
            case 'pedido completado':
                template = '¡Excelente noticia! Tu pedido ha sido completado y está listo para el envío. Te contactaremos pronto con los detalles de entrega. ¡Gracias por confiar en HandHeldHearts!';
                break;
            case 'solicitar aprobación':
                template = 'Hemos terminado la fase de diseño de tu figura. Te hemos enviado las imágenes para tu aprobación. Por favor revísalas y confírmanos si podemos continuar con la manufactura.';
                break;
            case 'fase de creación':
                template = 'Tu pedido ha entrado en la fase de creación. Estaremos trabajando en la manufactura de tu figura personalizada. Te mantendremos informado del progreso.';
                break;
            case 'envío programado':
                template = 'Tu pedido está listo para el envío. Te enviaremos el número de tracking una vez sea despachado. El tiempo estimado de entrega es de 3-5 días hábiles.';
                break;
        }
        
        chatInput.value = template;
        chatInput.focus();
        chatInput.style.height = 'auto';
        chatInput.style.height = chatInput.scrollHeight + 'px';
    }

    /**
     * Manejar asignación de pedidos
     */
    handleOrderAssignment(e) {
        const button = e.target.closest('.btn-assign');
        const orderId = button.closest('form').querySelector('input[name="order_id"]').value;
        
        if (confirm(`¿Estás seguro de que quieres asignarte el pedido #${orderId}?`)) {
            button.disabled = true;
            button.innerHTML = '<div class="spinner"></div> Asignando...';
        }
    }

    /**
     * Confirmar mensaje del sistema
     */
    async acknowledgeMessage(e) {
        e.preventDefault();
        const button = e.target.closest('.btn-acknowledge');
        const messageId = button.dataset.messageId || 
                         button.closest('[data-message-id]').dataset.messageId;

        if (!confirm('¿Marcar este mensaje como leído?')) return;

        try {
            const response = await fetch('index.php?controller=employee&action=acknowledgeMessage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `message_id=${messageId}`
            });

            const data = await response.json();

            if (data.success) {
                const messageCard = button.closest('[data-message-id]');
                messageCard.classList.add('acknowledged');
                button.style.display = 'none';
                this.showSuccessMessage('Mensaje marcado como leído');
            } else {
                this.showErrorMessage('Error al procesar la solicitud');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showErrorMessage('Error de conexión');
        }
    }

    /**
     * Toggle expansión de mensajes
     */
    toggleMessageExpansion(e) {
        e.preventDefault();
        const button = e.target.closest('.btn-expand');
        const messageCard = button.closest('[data-message-id]');
        const buttonText = button.querySelector('span');
        
        messageCard.classList.toggle('expanded');
        buttonText.textContent = messageCard.classList.contains('expanded') ? 'Ver menos' : 'Ver más';
    }

    /**
     * Toggle panel de filtros
     */
    toggleFilters(button) {
        const filtersPanel = document.getElementById('filtersPanel');
        if (filtersPanel) {
            filtersPanel.classList.toggle('active');
            button.classList.toggle('active');
        }
    }

    /**
     * Mostrar notificación en pantalla
     */
    showNotification(notification) {
        const container = this.getOrCreateNotificationContainer();
        
        const notificationElement = document.createElement('div');
        notificationElement.className = `notification notification-${notification.type} show`;
        notificationElement.innerHTML = `
            <div class="notification-content">
                <h4>${this.escapeHtml(notification.title)}</h4>
                <p>${this.escapeHtml(notification.message)}</p>
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">×</button>
        `;
        
        container.appendChild(notificationElement);
        
        // Auto-remover después de 5 segundos
        setTimeout(() => {
            if (notificationElement.parentNode) {
                notificationElement.classList.remove('show');
                setTimeout(() => notificationElement.remove(), 300);
            }
        }, 5000);
    }

    /**
     * Mostrar notificación del navegador
     */
    showBrowserNotification(title, message) {
        if (Notification.permission === 'granted') {
            const notification = new Notification(title, {
                body: message,
                icon: 'public/images/favicon.png',
                tag: 'employee-notification'
            });
            
            setTimeout(() => notification.close(), 5000);
        }
    }

    /**
     * Solicitar permiso para notificaciones del navegador
     */
    requestNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }

    /**
     * Reproducir sonido de notificación
     */
    playNotificationSound() {
        try {
            const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmUdBjyY3vHEeioGJn7M7tuSQAkUYrjp6K1VEwkh');
            audio.volume = 0.3;
            audio.play().catch(() => {}); // Ignorar errores de autoplay
        } catch (error) {
            // Silenciar errores de audio
        }
    }

    /**
     * Verificar actualizaciones
     */
    async checkForUpdates() {
        try {
            const response = await fetch('index.php?controller=employee&action=checkUpdates');
            const data = await response.json();
            
            if (data.hasUpdates) {
                this.showUpdateNotification();
            }
        } catch (error) {
            console.error('Error checking for updates:', error);
        }
    }

    /**
     * Refrescar datos de la página
     */
    refreshPageData() {
        const currentUrl = window.location.href;
        const url = new URL(currentUrl);
        url.searchParams.set('refresh', Date.now());
        
        // Mostrar indicador de carga
        this.showLoadingIndicator();
        
        fetch(url.toString())
            .then(response => response.text())
            .then(html => {
                // Actualizar solo el contenido principal
                const parser = new DOMParser();
                const newDoc = parser.parseFromString(html, 'text/html');
                const newContent = newDoc.querySelector('.employee-dashboard, .employee-orders-management, .system-messages-container');
                const currentContent = document.querySelector('.employee-dashboard, .employee-orders-management, .system-messages-container');
                
                if (newContent && currentContent) {
                    currentContent.innerHTML = newContent.innerHTML;
                    this.reinitializeEventListeners();
                }
            })
            .catch(error => {
                console.error('Error refreshing data:', error);
            })
            .finally(() => {
                this.hideLoadingIndicator();
            });
    }

    /**
     * Utilidades
     */
    getOrderIdFromUrl() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('id');
    }

    isEmployeePage() {
        return window.location.href.includes('controller=employee');
    }

    isDetailPage() {
        return window.location.href.includes('action=viewOrder');
    }

    hasActiveModals() {
        return document.querySelector('.modal.active') !== null;
    }

    closeActiveModals() {
        document.querySelectorAll('.modal.active').forEach(modal => {
            modal.classList.remove('active');
        });
        document.querySelectorAll('.modal-overlay.active').forEach(overlay => {
            overlay.classList.remove('active');
        });
        document.body.style.overflow = 'auto';
    }

    scrollChatToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    getOrCreateNotificationContainer() {
        let container = document.getElementById('notification-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-container';
            container.className = 'notification-container';
            document.body.appendChild(container);
        }
        return container;
    }

    showLoadingIndicator() {
        const indicator = document.createElement('div');
        indicator.id = 'loading-indicator';
        indicator.className = 'loading-indicator';
        indicator.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(indicator);
    }

    hideLoadingIndicator() {
        const indicator = document.getElementById('loading-indicator');
        if (indicator) indicator.remove();
    }

    reinitializeEventListeners() {
        // Reinicializar listeners después de actualizar contenido
        this.setupEventListeners();
    }

    showSuccessMessage(message) {
        this.showNotification({
            type: 'success',
            title: 'Éxito',
            message: message
        });
    }

    showErrorMessage(message) {
        this.showNotification({
            type: 'error',
            title: 'Error',
            message: message
        });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    formatTime(timestamp) {
        const date = new Date(timestamp);
        return date.toLocaleTimeString('es-ES', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    }

    /**
     * Cleanup al salir de la página
     */
    destroy() {
        if (this.chatUpdateInterval) {
            clearInterval(this.chatUpdateInterval);
        }
        
        if (this.notificationEventSource) {
            this.notificationEventSource.close();
        }
        
        // Limpiar otros recursos
        document.querySelectorAll('.notification').forEach(n => n.remove());
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Solo inicializar en páginas de empleados
    if (window.location.href.includes('controller=employee')) {
        window.employeeModule = new EmployeeModule();
        
        // Cleanup al salir de la página
        window.addEventListener('beforeunload', () => {
            if (window.employeeModule) {
                window.employeeModule.destroy();
            }
        });
    }
});

// CSS adicional para las funcionalidades JavaScript
const additionalCSS = `
<style>
.notification-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.notification {
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    padding: 15px;
    min-width: 300px;
    max-width: 400px;
    border-left: 4px solid;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    position: relative;
}

.notification.show {
    transform: translateX(0);
}

.notification-success { border-left-color: #4caf50; }
.notification-error { border-left-color: #f44336; }
.notification-warning { border-left-color: #ff9800; }
.notification-info { border-left-color: #2196f3; }

.notification-content h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
    font-weight: 600;
}

.notification-content p {
    margin: 0;
    font-size: 13px;
    color: #666;
}

.notification-close {
    position: absolute;
    top: 5px;
    right: 10px;
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: #999;
}

.loading-indicator {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(255,255,255,0.9);
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    z-index: 9999;
}

.spinner {
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #9b4dca;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    display: inline-block;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.message-card.expanded .additional-data {
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.acknowledged {
    opacity: 0.7;
    position: relative;
}

.acknowledged::after {
    content: '✓ Leído';
    position: absolute;
    top: 10px;
    right: 10px;
    background: #4caf50;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: bold;
}
</style>
`;

// Insertar CSS adicional
document.head.insertAdjacentHTML('beforeend', additionalCSS);