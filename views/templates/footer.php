</main>
    
    <!-- Footer corregido -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                
                <!-- Sección de la marca -->
                <div class="footer-section footer-brand">
                    <div class="footer-logo">
                        <i class="fas fa-heart"></i>
                        HandHeldHearts
                    </div>
                    <p class="footer-description">
                        Creamos figuras articuladas premium artesanales únicas. Cada pieza es diseñada con pasión y dedicación para los verdaderos coleccionistas.
                    </p>
                    <div class="footer-social">
                        <a href="https://wa.me/57300XXXXXXX" class="social-link" target="_blank" title="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="https://facebook.com/handhelhearts" class="social-link" target="_blank" title="Facebook">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="https://instagram.com/handhelhearts" class="social-link" target="_blank" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="mailto:info@handhelhearts.com" class="social-link" title="Email">
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                    <div class="status-badge">
                        <i class="fas fa-circle"></i>
                        Tienda en línea activa
                    </div>
                </div>

                <!-- Sección de navegación -->
                <div class="footer-section">
                    <h3>Navegación</h3>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-home"></i>Inicio</a></li>
                        <li><a href="index.php?controller=product&action=catalog"><i class="fas fa-th-large"></i>Catálogo</a></li>
                        <li><a href="index.php?controller=product&action=offers"><i class="fas fa-tags"></i>Ofertas</a></li>
                        <li><a href="index.php?controller=home&action=about"><i class="fas fa-info-circle"></i>Sobre nosotros</a></li>
                        <li><a href="index.php?controller=home&action=contact"><i class="fas fa-envelope"></i>Contacto</a></li>
                    </ul>
                </div>

                <!-- Sección de categorías -->
                <div class="footer-section">
                    <h3>Categorías</h3>
                    <ul>
                        <li><a href="index.php?controller=product&action=catalog&category=1"><i class="fas fa-dragon"></i>Anime</a></li>
                        <li><a href="index.php?controller=product&action=catalog&category=2"><i class="fas fa-gamepad"></i>Videojuegos</a></li>
                        <li><a href="index.php?controller=product&action=catalog&category=3"><i class="fas fa-mask"></i>Cómics</a></li>
                        <li><a href="index.php?controller=product&action=catalog&category=4"><i class="fas fa-film"></i>Películas</a></li>
                    </ul>
                </div>

                <!-- Sección de contacto -->
                <div class="footer-section">
                    <h3>Contacto</h3>
                    <div class="contact-info">
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:info@handhelhearts.com">info@handhelhearts.com</a>
                    </div>
                    <div class="contact-info">
                        <i class="fab fa-whatsapp"></i>
                        <a href="https://wa.me/573175310271" target="_blank">+57 317 531 0271</a>
                    </div>
                    <div class="contact-info">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Aguachica, Cesar</span>
                    </div>
                    <ul style="margin-top: 20px;">
                        <li><a href="index.php?controller=user&action=login"><i class="fas fa-sign-in-alt"></i>Iniciar sesión</a></li>
                        <li><a href="index.php?controller=user&action=register"><i class="fas fa-user-plus"></i>Registrarse</a></li>
                    </ul>
                </div>
                
            </div>

            <div class="footer-bottom">
                <div class="footer-copyright">
                    &copy; <?php echo date('Y'); ?> HandHeldHearts - Todos los derechos reservados
                </div>
                <div class="footer-links">
                    <a href="#privacy">Política de privacidad</a>
                    <a href="#terms">Términos de servicio</a>
                    <a href="#shipping">Envíos</a>
                    <a href="#returns">Devoluciones</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts JS existentes -->
    <script src="public/js/main.js"></script>
    <script src="public/js/dark-mode.js"></script>
    <script src="public/js/mobile-menu.js"></script>
    <script>
        // Script para cerrar mensajes flash
        document.querySelectorAll('.close-message').forEach(button => {
            button.addEventListener('click', () => {
                button.parentElement.style.display = 'none';
            });
        });
    </script>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Scripts personalizados -->
    <script src="public/js/navbar.js"></script>
    <script src="public/js/multiple-delete.js"></script>
    <script src="public/js/system-messages.js"></script>
</body>
</html>