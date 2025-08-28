/**
 * navbar.js - Funcionalidad para la barra de navegación con Bootstrap
 */
document.addEventListener('DOMContentLoaded', function() {
    // Referencias a elementos del DOM
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const darkModeButton = document.getElementById('darkMode');
    const darkModeMobileButton = document.getElementById('darkModeMobile');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    
    // Comprobar si hay un tema guardado en localStorage
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        enableDarkMode();
    }
    
    // Funcionalidad del toggler del menú móvil
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
            // Cambiar el icono del toggler
            mobileMenuToggle.textContent = mobileMenu.classList.contains('active') ? '✕' : '☰';
        });
    }
    
    // Funcionalidad del botón de tema oscuro en la navegación principal
    if (darkModeButton) {
        darkModeButton.addEventListener('click', toggleDarkMode);
    }
    
    // Funcionalidad del botón de tema oscuro en el menú móvil
    if (darkModeMobileButton) {
        darkModeMobileButton.addEventListener('click', toggleDarkMode);
    }
    
    // Función para alternar entre tema claro y oscuro
    function toggleDarkMode() {
        if (body.classList.contains('dark-theme')) {
            disableDarkMode();
        } else {
            enableDarkMode();
        }
    }
    
    // Función para activar el tema oscuro
    function enableDarkMode() {
        body.classList.add('dark-theme');
        if (themeIcon) {
            themeIcon.textContent = '☀️';
        }
        localStorage.setItem('theme', 'dark');
        document.cookie = "darkMode=enabled; path=/; max-age=2592000"; // 30 días
        
        // Actualizar los iconos de tema en ambos lugares
        const mobileThemeIcon = darkModeMobileButton ? darkModeMobileButton.querySelector('.nav-icon') : null;
        if (mobileThemeIcon) {
            mobileThemeIcon.textContent = '☀️';
        }
    }
    
    // Función para desactivar el tema oscuro
    function disableDarkMode() {
        body.classList.remove('dark-theme');
        if (themeIcon) {
            themeIcon.textContent = '🌙';
        }
        localStorage.setItem('theme', 'light');
        document.cookie = "darkMode=disabled; path=/; max-age=2592000"; // 30 días
        
        // Actualizar los iconos de tema en ambos lugares
        const mobileThemeIcon = darkModeMobileButton ? darkModeMobileButton.querySelector('.nav-icon') : null;
        if (mobileThemeIcon) {
            mobileThemeIcon.textContent = '🌙';
        }
    }
    
    // Cerrar menú móvil al hacer clic en un enlace
    const mobileMenuItems = document.querySelectorAll('.mobile-menu-item');
    mobileMenuItems.forEach(item => {
        item.addEventListener('click', function() {
            if (mobileMenu && mobileMenu.classList.contains('active')) {
                mobileMenu.classList.remove('active');
                if (mobileMenuToggle) {
                    mobileMenuToggle.textContent = '☰';
                }
            }
        });
    });
    
    // Cerrar mensajes flash
    const closeButtons = document.querySelectorAll('.close-message');
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            this.parentElement.style.display = 'none';
        });
    });
});