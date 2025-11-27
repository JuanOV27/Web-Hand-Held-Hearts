/**
 * FUNCIONALIDAD PARA LAS TARJETAS DE PRODUCTOS
 * Maneja el agregar productos al carrito con el botón rápido
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Seleccionar todos los botones de "Agregar al carrito rápido"
    const quickAddButtons = document.querySelectorAll('.quick-add-cart');
    
    quickAddButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.getAttribute('data-product-id');
            const productName = this.getAttribute('data-product-name');
            
            // Agregar al carrito
            addToCartQuick(productId, productName, this);
        });
    });
    
    /**
     * Función para agregar producto al carrito de forma rápida
     */
    function addToCartQuick(productId, productName, button) {
        // Prevenir clicks múltiples
        if (button.classList.contains('adding')) {
            return;
        }
        
        // Agregar clase de animación
        button.classList.add('adding');
        
        // Crear FormData
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', 1);
        
        // Enviar petición AJAX
        fetch('index.php?controller=cart&action=addToCart', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mostrar notificación de éxito
                showNotification('✓ Producto agregado al carrito', 'success');
                
                // Actualizar contador del carrito si existe
                updateCartCounter();
                
                // Cambiar temporalmente el ícono a un check
                const originalHTML = button.innerHTML;
                button.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                `;
                button.style.background = '#4caf50';
                
                // Restaurar después de 1.5 segundos
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.style.background = '#ffdd00';
                    button.classList.remove('adding');
                }, 1500);
            } else {
                showNotification(data.message || 'Error al agregar producto', 'error');
                button.classList.remove('adding');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error al agregar producto al carrito', 'error');
            button.classList.remove('adding');
        });
    }
    
    /**
     * Mostrar notificación temporal
     */
    function showNotification(message, type = 'success') {
        // Eliminar notificaciones anteriores
        const existingNotification = document.querySelector('.quick-notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        // Crear elemento de notificación
        const notification = document.createElement('div');
        notification.className = `quick-notification ${type}`;
        notification.textContent = message;
        
        // Estilos inline
        Object.assign(notification.style, {
            position: 'fixed',
            top: '20px',
            right: '20px',
            background: type === 'success' ? '#4caf50' : '#f44336',
            color: 'white',
            padding: '15px 25px',
            borderRadius: '8px',
            boxShadow: '0 4px 20px rgba(0,0,0,0.2)',
            zIndex: '10000',
            fontWeight: '600',
            fontSize: '14px',
            animation: 'slideInRight 0.3s ease',
            maxWidth: '300px'
        });
        
        document.body.appendChild(notification);
        
        // Eliminar después de 3 segundos
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    
    /**
     * Actualizar contador del carrito en el navbar
     */
    function updateCartCounter() {
        // Buscar el contador del carrito
        const cartCounter = document.querySelector('.cart-count');
        const cartBadge = document.querySelector('.cart-badge');
        
        // Hacer petición para obtener el número actualizado de items
        fetch('index.php?controller=cart&action=getCount')
            .then(response => response.json())
            .then(data => {
                if (data.count !== undefined) {
                    if (cartCounter) {
                        cartCounter.textContent = data.count;
                    }
                    if (cartBadge) {
                        cartBadge.textContent = data.count;
                        if (data.count > 0) {
                            cartBadge.style.display = 'flex';
                        }
                    }
                }
            })
            .catch(error => console.error('Error actualizando contador:', error));
    }
    
    /**
     * Prevenir que el click en el botón de carrito active el overlay
     */
    document.querySelectorAll('.quick-add-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
});

// Agregar estilos de animación al head
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);