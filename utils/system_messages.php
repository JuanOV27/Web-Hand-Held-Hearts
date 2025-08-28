<?php
/**
 * Funciones para gestionar mensajes del sistema
 */

/**
 * Establece un mensaje para ser mostrado en la próxima carga de página
 * 
 * @param string $type Tipo de mensaje (warning, success, purchase, delete)
 * @param string $message Contenido del mensaje
 * @param string $title Título del mensaje (opcional)
 * @return void
 */
function setSystemMessage($type, $message, $title = null) {
    if (!isset($_SESSION['system_messages'])) {
        $_SESSION['system_messages'] = array();
    }
    
    // Determinar el título según el tipo si no se proporciona
    if ($title === null) {
        switch ($type) {
            case 'warning':
                $title = 'Aviso';
                break;
            case 'success':
                $title = 'Proceso Completado';
                break;
            case 'purchase':
                $title = 'Compra con éxito';
                break;
            case 'delete':
                $title = 'Eliminación';
                break;
            default:
                $title = 'Mensaje';
        }
    }
    
    $_SESSION['system_messages'][] = array(
        'type' => $type,
        'message' => $message,
        'title' => $title
    );
}

/**
 * Establece un mensaje de advertencia
 * 
 * @param string $message Contenido del mensaje
 * @param string $title Título del mensaje (opcional)
 * @return void
 */
function setWarningMessage($message, $title = null) {
    setSystemMessage('warning', $message, $title);
}

/**
 * Establece un mensaje de éxito
 * 
 * @param string $message Contenido del mensaje
 * @param string $title Título del mensaje (opcional)
 * @return void
 */
function setSuccessMessage($message, $title = null) {
    setSystemMessage('success', $message, $title);
}

/**
 * Establece un mensaje de compra exitosa
 * 
 * @param string $message Contenido del mensaje
 * @param string $title Título del mensaje (opcional)
 * @return void
 */
function setPurchaseMessage($message, $title = null) {
    setSystemMessage('purchase', $message, $title);
}

/**
 * Establece un mensaje de confirmación de eliminación
 * 
 * @param string $message Contenido del mensaje
 * @param string $title Título del mensaje (opcional)
 * @return void
 */
function setDeleteMessage($message, $title = null) {
    setSystemMessage('delete', $message, $title);
}

/**
 * Obtiene todos los mensajes pendientes y los elimina de la sesión
 * 
 * @return array Mensajes pendientes
 */
function getSystemMessages() {
    if (!isset($_SESSION['system_messages'])) {
        return array();
    }
    
    $messages = $_SESSION['system_messages'];
    $_SESSION['system_messages'] = array();
    
    return $messages;
}

/**
 * Renderiza mensajes del sistema para ser mostrados en la página
 * 
 * @return string HTML con los mensajes
 */
function renderSystemMessages() {
    $messages = getSystemMessages();
    if (empty($messages)) {
        return '';
    }
    
    $output = '<div id="system-messages-container">';
    
    foreach ($messages as $message) {
        $output .= '<div class="system-message message-' . $message['type'] . '" role="alert">';
        $output .= '<div class="message-header">';
        $output .= $message['title'];
        $output .= '<button class="message-close" aria-label="Cerrar mensaje">×</button>';
        $output .= '</div>';
        $output .= '<div class="message-content">';
        $output .= '<div class="message-text">' . $message['message'] . '</div>';
        $output .= '<div class="message-icon">';
        
        // Agregar el icono según el tipo de mensaje
        switch ($message['type']) {
            case 'warning':
                $output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v7h-2zm0 8h2v2h-2z"/></svg>';
                break;
            case 'success':
                $output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-2-13l-3 3 1.4 1.4L10 9.8l4.6 4.6L16 13l-6-6z"/></svg>';
                break;
            case 'purchase':
                $output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2zm-7 5h5v2h-5z"/></svg>';
                break;
            case 'delete':
                $output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>';
                break;
            default:
                $output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v7h-2zm0 8h2v2h-2z"/></svg>';
        }
        
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    
    // Script para cerrar mensajes automáticamente
    $output .= '
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const messages = document.querySelectorAll(".system-message");
            messages.forEach(function(message, index) {
                // Posicionar mensajes
                if (index > 0) {
                    const prevMessage = messages[index - 1];
                    const offsetTop = parseInt(prevMessage.style.top || 20) + prevMessage.offsetHeight + 10;
                    message.style.top = offsetTop + "px";
                } else {
                    message.style.top = "20px";
                }
                
                // Agregar listener para cerrar
                const closeBtn = message.querySelector(".message-close");
                closeBtn.addEventListener("click", function() {
                    message.classList.add("fade-out");
                    setTimeout(function() {
                        message.remove();
                    }, 300);
                });
                
                // Auto-cerrar después de 5 segundos
                setTimeout(function() {
                    message.classList.add("fade-out");
                    setTimeout(function() {
                        if (message.parentNode) {
                            message.remove();
                        }
                    }, 300);
                }, 5000);
            });
        });
    </script>';
    
    return $output;
}