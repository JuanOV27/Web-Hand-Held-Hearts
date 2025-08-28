/**
 * Sistema de mensajes personalizados
 * Este script maneja la creación, visualización y cierre de mensajes del sistema
 */

class SystemMessages {
    constructor() {
        this.activeMessages = [];
        this.messageCount = 0;
        this.initEventListeners();
    }
    
    /**
     * Inicializa los listeners para mensajes existentes
     */
    initEventListeners() {
        document.addEventListener('DOMContentLoaded', () => {
            // Agregar listeners para los botones de cierre de mensajes existentes
            document.querySelectorAll('.message-close').forEach(button => {
                button.addEventListener('click', (e) => {
                    const messageId = e.target.closest('.system-message').getAttribute('data-message-id');
                    this.closeMessage(messageId);
                });
            });
        });
    }
    
    /**
     * Crea un ícono SVG basado en el tipo de mensaje
     */
    createIcon(type) {
        let iconSvg = '';
        
        switch(type) {
            case 'warning':
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v7h-2zm0 8h2v2h-2z"/></svg>';
                break;
            case 'success':
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-2-13l-3 3 1.4 1.4L10 9.8l4.6 4.6L16 13l-6-6z"/></svg>';
                break;
            case 'purchase':
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2zm-7 5h5v2h-5z"/></svg>';
                break;
            case 'update':
                // Nuevo icono para actualización (icono de actualización/refresh)
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>';
                break;
            case 'delete':
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>';
                break;
            default:
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v7h-2zm0 8h2v2h-2z"/></svg>';
        }
        
        return iconSvg;
    }
    
    /**
     * Agrega un nuevo mensaje al DOM
     */
    showMessage(title, message, type = 'default', autoClose = true, duration = 5000, actions = null) {
        // Crear un ID único para este mensaje
        const messageId = `msg-${Date.now()}-${this.messageCount++}`;
        
        // Crear el elemento del mensaje
        const messageElement = document.createElement('div');
        messageElement.className = `system-message message-${type}`;
        messageElement.setAttribute('data-message-id', messageId);
        messageElement.setAttribute('role', 'alert');
        
        // Crear el contenido del mensaje
        let actionsHtml = '';
        if (actions) {
            actionsHtml = `
                <div class="message-actions">
                    <button class="btn-cancel">${actions.cancelText || 'Cancelar'}</button>
                    <button class="btn-confirm">${actions.confirmText || 'Aceptar'}</button>
                </div>
            `;
        }
        
        messageElement.innerHTML = `
            <div class="message-header">
                ${title}
                <button class="message-close" aria-label="Cerrar mensaje">×</button>
            </div>
            <div class="message-content">
                <div class="message-text">
                    ${message}
                    ${actionsHtml}
                </div>
                <div class="message-icon">
                    ${this.createIcon(type)}
                </div>
            </div>
        `;
        
        // Añadir al DOM
        document.body.appendChild(messageElement);
        
        // Ajustar la posición vertical si hay múltiples mensajes
        const activeMessages = document.querySelectorAll('.system-message');
        if (activeMessages.length > 1) {
            let offsetTop = 20;
            activeMessages.forEach((msg, index) => {
                if (index > 0) {
                    const prevMsg = activeMessages[index - 1];
                    offsetTop += prevMsg.offsetHeight + 10;
                }
                msg.style.top = `${offsetTop}px`;
            });
        }
        
        // Agregar evento al botón de cierre
        const closeButton = messageElement.querySelector('.message-close');
        closeButton.addEventListener('click', () => {
            this.closeMessage(messageId);
        });
        
        // Agregar eventos a los botones de acción si existen
        if (actions) {
            const cancelButton = messageElement.querySelector('.btn-cancel');
            const confirmButton = messageElement.querySelector('.btn-confirm');
            
            cancelButton.addEventListener('click', () => {
                if (actions.onCancel) actions.onCancel();
                this.closeMessage(messageId);
            });
            
            confirmButton.addEventListener('click', () => {
                if (actions.onConfirm) actions.onConfirm();
                this.closeMessage(messageId);
            });
        }
        
        // Guardar referencia al mensaje
        this.activeMessages.push({
            id: messageId,
            element: messageElement,
            timeoutId: autoClose ? setTimeout(() => this.closeMessage(messageId), duration) : null
        });
        
        return messageId;
    }
    
    /**
     * Cierra un mensaje específico
     */
    closeMessage(messageId) {
        const messageIndex = this.activeMessages.findIndex(msg => msg.id === messageId);
        
        if (messageIndex !== -1) {
            const message = this.activeMessages[messageIndex];
            
            // Cancelar el timeout si existe
            if (message.timeoutId) {
                clearTimeout(message.timeoutId);
            }
            
            // Animar la salida
            message.element.classList.add('fade-out');
            
            // Eliminar del DOM después de la animación
            setTimeout(() => {
                if (message.element.parentNode) {
                    message.element.parentNode.removeChild(message.element);
                }
                
                // Eliminar de la lista
                this.activeMessages.splice(messageIndex, 1);
                
                // Reajustar la posición de los mensajes restantes
                this.repositionMessages();
            }, 300);
        }
    }
    
    /**
     * Cierra todos los mensajes activos
     */
    closeAllMessages() {
        [...this.activeMessages].forEach(message => {
            this.closeMessage(message.id);
        });
    }
    
    /**
     * Reajusta la posición vertical de los mensajes activos
     */
    repositionMessages() {
        let offsetTop = 20;
        this.activeMessages.forEach(message => {
            message.element.style.top = `${offsetTop}px`;
            offsetTop += message.element.offsetHeight + 10;
        });
    }
    
    // Métodos para mostrar diferentes tipos de mensajes
    
    /**
     * Muestra un mensaje de advertencia
     */
    showWarning(message, autoClose = true, duration = 5000) {
        return this.showMessage('Aviso', message, 'warning', autoClose, duration);
    }
    
    /**
     * Muestra un mensaje de éxito
     */
    showSuccess(message, autoClose = true, duration = 5000) {
        return this.showMessage('Proceso Completado', message, 'success', autoClose, duration);
    }
    
    /**
     * Muestra un mensaje de compra exitosa
     */
    showPurchase(message, autoClose = true, duration = 5000) {
        return this.showMessage('Compra con éxito', message, 'purchase', autoClose, duration);
    }
    
    /**
     * Muestra un mensaje de confirmación de eliminación
     */
    showDelete(message, onConfirm, onCancel = null) {
        const actions = {
            confirmText: 'Eliminar',
            cancelText: 'Cancelar',
            onConfirm: onConfirm,
            onCancel: onCancel
        };
        
        return this.showMessage('Eliminación', message, 'delete', false, 0, actions);
    }

    /**
     * NUEVO: Muestra un mensaje de confirmación de actualización
     */
    showUpdate(message, onConfirm, onCancel = null) {
        const actions = {
            confirmText: 'Actualizar',
            cancelText: 'Cancelar',
            onConfirm: onConfirm,
            onCancel: onCancel
        };
        
        return this.showMessage('Actualizar', message, 'update', false, 0, actions);
    }
}

// Inicializar el sistema de mensajes
const systemMessages = new SystemMessages();

// Exportar para uso global (window)
window.systemMessages = systemMessages;