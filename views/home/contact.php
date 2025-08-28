<!-- Banner de contacto -->
<section class="contact-hero">
    <div class="container">
        <div class="contact-hero-content">
            <h1>¿Cómo contactarnos?</h1>
            <p class="contact-subtitle">
                ¿Tienes alguna pregunta, sugerencia o necesitas un pedido personalizado? ¡Estamos aquí 
                para ayudarte! Completa el formulario o utiliza los métodos de contacto disponibles y nos 
                pondremos en contacto contigo lo antes posible.
            </p>
        </div>
    </div>
</section>

<!-- Métodos de contacto -->
<section class="contact-methods">
    <div class="container">
        <div class="contact-grid">
            <!-- Instagram -->
            <div class="contact-card">
                <div class="contact-icon instagram">
                    <i class="fab fa-instagram"></i>
                </div>
                <div class="contact-info">
                    <h3>handheldhearts_</h3>
                    <p>Puedes seguir y contactarnos por nuestro Instagram oficial</p>
                    <a href="https://instagram.com/handheldhearts_" target="_blank" class="contact-btn">
                        Ir a Instagram
                    </a>
                </div>
            </div>

            <!-- Email -->
            <div class="contact-card">
                <div class="contact-icon email">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="contact-info">
                    <h3>handheldhearts3h@gmail.com</h3>
                    <p>Puedes enviarnos un correo para responder cualquier duda o inquietud que poseas</p>
                    <a href="mailto:handheldhearts3h@gmail.com" class="contact-btn">
                        Enviar Email
                    </a>
                </div>
            </div>

            <!-- Teléfono -->
            <div class="contact-card">
                <div class="contact-icon phone">
                    <i class="fas fa-phone"></i>
                </div>
                <div class="contact-info">
                    <h3>+57 3175310271</h3>
                    <p>Puedes contactarte por medio de este número serás atendido lo más pronto posible dependiendo de la disponibilidad</p>
                    <a href="tel:+573175310271" class="contact-btn">
                        Llamar Ahora
                    </a>
                </div>
            </div>

            <!-- WhatsApp -->
            <div class="contact-card">
                <div class="contact-icon whatsapp">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div class="contact-info">
                    <h3>Making of 3H</h3>
                    <p>Puedes observar como se lleva el proceso de creación de cada figura por medio de este canal de WhatsApp</p>
                    <a href="https://wa.me/573175310271" target="_blank" class="contact-btn">
                        Ir a WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Formulario de contacto -->
<section class="contact-form-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="contact-form-container">
                    <h2>Envíanos un mensaje</h2>
                    <p>¿Prefieres escribirnos directamente? Completa el formulario y te responderemos pronto.</p>
                    
                    <form action="index.php?controller=home&action=sendContactMessage" method="POST" class="contact-form">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name">Nombre completo</label>
                                    <input type="text" id="name" name="name" required 
                                           placeholder="Tu nombre completo">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Correo electrónico</label>
                                    <input type="email" id="email" name="email" required 
                                           placeholder="tu@email.com">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="phone">Teléfono (opcional)</label>
                                    <input type="tel" id="phone" name="phone" 
                                           placeholder="+57 300 123 4567">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="subject">Asunto</label>
                                    <select id="subject" name="subject" required>
                                        <option value="">Selecciona un asunto</option>
                                        <option value="pedido_personalizado">Pedido personalizado</option>
                                        <option value="consulta_producto">Consulta sobre producto</option>
                                        <option value="soporte_tecnico">Soporte técnico</option>
                                        <option value="colaboracion">Colaboración</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Mensaje</label>
                            <textarea id="message" name="message" rows="6" required 
                                      placeholder="Escribe tu mensaje aquí..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="accept_terms" required>
                                <span class="checkmark"></span>
                                Acepto el <a href="#" target="_blank">tratamiento de datos personales</a> y las <a href="#" target="_blank">políticas de privacidad</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-send-message">
                            <i class="fas fa-paper-plane"></i>
                            Enviar Mensaje
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Información adicional -->
<section class="contact-info-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4>Horarios de atención</h4>
                    <p>Lunes a Viernes: 9:00 AM - 6:00 PM<br>
                       Sábados: 10:00 AM - 4:00 PM<br>
                       Domingos: Cerrado</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h4>Envíos</h4>
                    <p>Realizamos envíos a todo Colombia<br>
                       Tiempo de entrega: 3-7 días hábiles<br>
                       Envío gratis en compras superiores a $100.000</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-paint-brush"></i>
                    </div>
                    <h4>Pedidos personalizados</h4>
                    <p>Creamos figuras únicas según tus especificaciones<br>
                       Tiempo de elaboración: 7-15 días<br>
                       Consulta disponibilidad por WhatsApp</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mapa o ubicación (opcional) -->
<section class="location-section">
    <div class="container">
        <div class="location-content">
            <h2>Nuestra ubicación</h2>
            <p>Nos encontramos en Bucaramanga, Santander, Colombia. ¡Visítanos o contáctanos para más información!</p>
            
            <div class="location-details">
                <div class="location-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Bucaramanga, Santander, Colombia</span>
                </div>
                <div class="location-item">
                    <i class="fas fa-envelope"></i>
                    <span>handheldhearts3h@gmail.com</span>
                </div>
                <div class="location-item">
                    <i class="fas fa-phone"></i>
                    <span>+57 317 531 0271</span>
                </div>
            </div>
        </div>
    </div>
</section>