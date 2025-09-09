-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 09-09-2025 a las 01:31:33
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `handheldhearts_db`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `CleanOrphanAddresses` ()   BEGIN
    DELETE FROM user_addresses 
    WHERE user_id NOT IN (SELECT id FROM users);
    
    SELECT ROW_COUNT() as deleted_addresses;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GenerateProductivityReport` (IN `report_start_date` DATE, IN `report_end_date` DATE)   BEGIN
    SELECT 
        u.id as employee_id,
        u.username as employee_name,
        COUNT(o.id) as total_orders,
        COUNT(CASE WHEN o.status = 'completed' THEN 1 END) as completed_orders,
        SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END) as total_revenue,
        AVG(CASE WHEN o.status = 'completed' THEN 
            TIMESTAMPDIFF(HOUR, o.assigned_at, o.updated_at) 
        END) as avg_completion_time_hours,
        COALESCE(AVG(pm.efficiency_score), 0) as avg_efficiency_score
    FROM users u
    LEFT JOIN orders o ON u.id = o.assigned_employee_id 
                       AND DATE(o.created_at) BETWEEN report_start_date AND report_end_date
    LEFT JOIN performance_metrics pm ON u.id = pm.employee_id 
                                     AND pm.metric_date BETWEEN report_start_date AND report_end_date
    WHERE u.role = 'employee' AND u.status = 'active'
    GROUP BY u.id, u.username
    ORDER BY completed_orders DESC, total_revenue DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetAvailableEmployees` ()   BEGIN
    SELECT 
        u.id,
        u.username,
        u.email,
        COUNT(o.id) as current_orders,
        COALESCE(AVG(pm.efficiency_score), 0) as efficiency_score
    FROM users u
    LEFT JOIN orders o ON u.id = o.assigned_employee_id 
                       AND o.status NOT IN ('completed', 'cancelled')
    LEFT JOIN performance_metrics pm ON u.id = pm.employee_id 
                                     AND pm.metric_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    WHERE u.role = 'employee' 
    AND u.status = 'active'
    GROUP BY u.id, u.username, u.email
    ORDER BY current_orders ASC, efficiency_score DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetAvailableOrders` ()   BEGIN
    SELECT 
        o.*,
        u.username as customer_name
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.id
    WHERE o.assigned_employee_id IS NULL 
    AND o.status = 'pending'
    ORDER BY o.created_at ASC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetDashboardStats` (IN `employee_id` INT)   BEGIN
    SELECT 
        COUNT(*) as assigned_orders,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
        COUNT(CASE WHEN status IN ('assigned', 'design', 'creation', 'finishing', 'shipping') THEN 1 END) as pending_orders,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount END), 0) as total_revenue
    FROM orders 
    WHERE assigned_employee_id = employee_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetEmployeePerformanceStats` (IN `employee_id` INT, IN `start_date` DATE, IN `end_date` DATE)   BEGIN
    SELECT 
        SUM(orders_completed) as total_completed,
        SUM(total_revenue) as total_revenue,
        AVG(avg_completion_time) as avg_completion_time,
        AVG(customer_satisfaction) as avg_satisfaction,
        AVG(efficiency_score) as avg_efficiency
    FROM performance_metrics 
    WHERE employee_id = employee_id 
    AND metric_date BETWEEN start_date AND end_date;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `MarkContactMessageAsRead` (IN `message_id` INT, IN `admin_id` INT)   BEGIN
    UPDATE contact_messages 
    SET status = 'read',
        updated_at = NOW()
    WHERE id = message_id AND status = 'pending';
    
    -- Log de actividad (si existe tabla de logs)
    INSERT IGNORE INTO activity_logs (user_id, action, description, created_at)
    VALUES (admin_id, 'Message Read', CONCAT('Mensaje de contacto #', message_id, ' marcado como leído'), NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `ReplyContactMessage` (IN `message_id` INT, IN `admin_id` INT, IN `admin_notes_text` TEXT)   BEGIN
    UPDATE contact_messages 
    SET status = 'replied',
        replied_at = NOW(),
        replied_by = admin_id,
        admin_notes = admin_notes_text,
        updated_at = NOW()
    WHERE id = message_id;
    
    -- Log de actividad (si existe tabla de logs)
    INSERT IGNORE INTO activity_logs (user_id, action, description, created_at)
    VALUES (admin_id, 'Message Replied', CONCAT('Respuesta enviada para mensaje #', message_id), NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_CleanOldData` ()   BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE cleaned_count INT DEFAULT 0;
    
    -- Limpiar notificaciones leídas mayores a 30 días
    DELETE FROM `notifications` 
    WHERE `is_read` = 1 
    AND `read_at` < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    SET cleaned_count = cleaned_count + ROW_COUNT();
    
    -- Limpiar notificaciones no leídas mayores a 90 días
    DELETE FROM `notifications` 
    WHERE `is_read` = 0 
    AND `created_at` < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    SET cleaned_count = cleaned_count + ROW_COUNT();
    
    -- Limpiar logs de email mayores a 6 meses
    DELETE FROM `email_logs` 
    WHERE `created_at` < DATE_SUB(NOW(), INTERVAL 6 MONTH);
    
    SET cleaned_count = cleaned_count + ROW_COUNT();
    
    -- Limpiar logs de actividad mayores a 1 año
    DELETE FROM `activity_logs` 
    WHERE `created_at` < DATE_SUB(NOW(), INTERVAL 1 YEAR);
    
    SET cleaned_count = cleaned_count + ROW_COUNT();
    
    -- Retornar estadísticas de limpieza
    SELECT 
        cleaned_count as total_records_cleaned,
        NOW() as cleanup_date,
        'Limpieza automática completada' as status;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_cleanup_old_notifications_adapted` (IN `retention_days` INT)   BEGIN
    DECLARE affected_rows INT DEFAULT 0;
    
    START TRANSACTION;
    
    -- Eliminar notificaciones leídas más antiguas que el período de retención
    DELETE FROM `notifications` 
    WHERE `is_read` = 1 
    AND `read_at` < DATE_SUB(NOW(), INTERVAL retention_days DAY);
    
    SET affected_rows = ROW_COUNT();
    
    -- Eliminar logs huérfanos
    DELETE FROM `notification_logs` 
    WHERE `notification_id` IS NOT NULL 
    AND `notification_id` NOT IN (SELECT `id` FROM `notifications`);
    
    COMMIT;
    
    SELECT CONCAT('Limpieza completada. ', affected_rows, ' notificaciones eliminadas') AS result;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_notification_from_template_adapted` (IN `template_name_param` VARCHAR(100), IN `user_id_param` INT, IN `variables_json` JSON, IN `action_url_param` VARCHAR(500))   BEGIN
    DECLARE title_final VARCHAR(255);
    DECLARE message_final TEXT;
    DECLARE type_final VARCHAR(50);
    DECLARE template_exists INT DEFAULT 0;
    
    -- Verificar si existe el template
    SELECT COUNT(*) INTO template_exists
    FROM `notification_templates` 
    WHERE `name` = template_name_param AND `is_active` = 1;
    
    IF template_exists > 0 THEN
        -- Obtener template
        SELECT `title_template`, `message_template`, `type`
        INTO title_final, message_final, type_final
        FROM `notification_templates` 
        WHERE `name` = template_name_param AND `is_active` = 1;
        
        -- Insertar notificación
        INSERT INTO `notifications` (
            `user_id`, 
            `title`, 
            `message`, 
            `type`, 
            `action_url`, 
            `metadata`
        ) VALUES (
            user_id_param,
            title_final,
            message_final,
            type_final,
            action_url_param,
            variables_json
        );
        
        SELECT LAST_INSERT_ID() as notification_id, 'success' as status;
    ELSE
        SELECT 0 as notification_id, 'template_not_found' as status;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_GetSalesStatsByPeriod` (IN `p_start_date` DATE, IN `p_end_date` DATE)   BEGIN
    SELECT 
        -- Conteos básicos
        COUNT(*) as total_orders,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_orders,
        COUNT(CASE WHEN status IN ('designing', 'manufacturing', 'finished', 'shipped') THEN 1 END) as in_process_orders,
        COUNT(CASE WHEN status = 'delivered' THEN 1 END) as completed_orders,
        
        -- Métricas financieras
        COALESCE(SUM(total_amount), 0) as total_revenue,
        COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount END), 0) as completed_revenue,
        COALESCE(AVG(total_amount), 0) as average_order_value,
        COALESCE(SUM(shipping_cost), 0) as total_shipping,
        COALESCE(SUM(discount_amount), 0) as total_discounts,
        
        -- Métricas de tiempo
        COALESCE(AVG(CASE 
            WHEN delivered_at IS NOT NULL 
            THEN DATEDIFF(delivered_at, created_at) 
        END), 0) as avg_completion_days,
        
        -- Métricas de pago
        COUNT(CASE WHEN paid_at IS NOT NULL THEN 1 END) as orders_with_verified_payment,
        COALESCE(AVG(CASE 
            WHEN paid_at IS NOT NULL 
            THEN DATEDIFF(paid_at, created_at) 
        END), 0) as avg_payment_verification_days,
        
        -- Empleados activos
        COUNT(DISTINCT assigned_employee_id) as active_employees,
        
        -- Ubicaciones más frecuentes
        COUNT(DISTINCT CONCAT(department, '-', municipality)) as unique_locations
        
    FROM `orders` 
    WHERE DATE(created_at) BETWEEN p_start_date AND p_end_date;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_notification_stats_adapted` (IN `user_id_param` INT)   BEGIN
    SELECT 
        COUNT(*) as total_notifications,
        COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread_notifications,
        COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_notifications,
        COUNT(CASE WHEN priority = 'urgent' AND is_read = 0 THEN 1 END) as urgent_unread
    FROM `notifications` 
    WHERE `user_id` = user_id_param;
    
    SELECT 
        `type`, 
        COUNT(*) as count,
        COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread_count
    FROM `notifications` 
    WHERE `user_id` = user_id_param 
    GROUP BY `type`
    ORDER BY unread_count DESC, count DESC;
END$$

--
-- Funciones
--
CREATE DEFINER=`root`@`localhost` FUNCTION `CalculateEmployeeEfficiency` (`employee_id` INT, `days_back` INT) RETURNS DECIMAL(5,2) DETERMINISTIC READS SQL DATA BEGIN
    DECLARE efficiency DECIMAL(5,2) DEFAULT 0;
    DECLARE completed_orders INT DEFAULT 0;
    DECLARE avg_time DECIMAL(8,2) DEFAULT 0;
    DECLARE revenue DECIMAL(12,2) DEFAULT 0;
    
    -- Obtener métricas del empleado
    SELECT 
        COUNT(CASE WHEN status = 'completed' THEN 1 END),
        AVG(CASE WHEN status = 'completed' THEN 
            TIMESTAMPDIFF(HOUR, assigned_at, updated_at) 
        END),
        SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END)
    INTO completed_orders, avg_time, revenue
    FROM orders 
    WHERE assigned_employee_id = employee_id 
    AND created_at >= DATE_SUB(NOW(), INTERVAL days_back DAY);
    
    -- Calcular eficiencia basada en múltiples factores
    SET efficiency = (
        (completed_orders * 10) +  -- Peso por pedidos completados
        (CASE WHEN avg_time > 0 THEN (168 / avg_time) * 20 ELSE 0 END) +  -- Peso por velocidad
        (LEAST(revenue / 10000, 50))  -- Peso por ingresos (máximo 50 puntos)
    );
    
    -- Normalizar a escala de 0-100
    RETURN LEAST(efficiency, 100.00);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `get_discounted_price` (`original_price` DECIMAL(10,2), `discount_percentage` DECIMAL(5,2)) RETURNS DECIMAL(10,2) DETERMINISTIC READS SQL DATA COMMENT 'Calcula precio con descuento aplicando redondeo lógico colombiano' BEGIN
    DECLARE discounted_price DECIMAL(10,2);
    DECLARE final_price DECIMAL(10,2);
    
    -- Calcular precio con descuento
    SET discounted_price = original_price * (1 - discount_percentage / 100);
    
    -- Aplicar redondeo lógico colombiano
    IF discounted_price >= 10000 THEN
        -- Para precios >= 10,000: redondear a múltiplos de 100
        SET final_price = ROUND(discounted_price / 100) * 100;
    ELSEIF discounted_price >= 1000 THEN
        -- Para precios >= 1,000: redondear a múltiplos de 50
        SET final_price = ROUND(discounted_price / 50) * 50;
    ELSE
        -- Para precios < 1,000: redondear a múltiplos de 10
        SET final_price = ROUND(discounted_price / 10) * 10;
    END IF;
    
    RETURN final_price;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `active_sessions`
--

CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, 3, 'Registro de Administrador', 'Nuevo administrador registrado: william silva', '::1', '2025-05-22 14:37:20'),
(2, 3, 'Edición de Administrador', 'Administrador editado: Juan David Ortiz Vera (ID: 1)', '::1', '2025-05-22 14:39:26'),
(3, 1, 'Eliminación de Administrador', 'Administrador eliminado (ID: 3)', '::1', '2025-05-22 18:52:33'),
(4, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 3', '::1', '2025-05-22 19:40:30'),
(5, 1, 'Eliminación de Administrador', 'Administrador eliminado: Carlos Mario Sánchez Pérez (ID: 3, Usuario: perrateo3000). Rol cambiado a cliente.', '::1', '2025-05-22 19:40:30'),
(6, 1, 'Edición de Administrador', 'Administrador editado: Juan David Ortiz Vera (ID: 1)', '::1', '2025-05-22 20:49:14'),
(7, 1, 'Edición de Administrador', 'Administrador editado: william silva (ID: 9)', '::1', '2025-05-23 19:36:26'),
(8, 1, 'Edición de Administrador', 'Administrador editado: william silva (ID: 9)', '::1', '2025-05-23 19:56:48'),
(9, 1, 'Exportación CSV', 'Exportados 2 administradores a CSV', '::1', '2025-05-24 14:07:16'),
(10, 1, 'Importación CSV', 'CSV procesado - Importados: 8, Omitidos: 2, Errores: 0 | Contraseñas temporales generadas: 8', '::1', '2025-05-24 14:18:53'),
(11, 1, 'Importación CSV', 'CSV procesado - Importados: 0, Omitidos: 10, Errores: 0', '::1', '2025-05-24 14:42:35'),
(12, 1, 'Edición de Administrador', 'Administrador editado: Carolina Vargas Sánchez (ID: 12)', '::1', '2025-05-24 15:07:17'),
(13, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 12', '::1', '2025-05-24 15:09:07'),
(14, 1, 'Eliminación de Administrador', 'Administrador eliminado: Carolina Vargas Sánchez (ID: 12, Usuario: carovargas). Rol cambiado a cliente.', '::1', '2025-05-24 15:09:07'),
(15, 1, 'Exportación CSV', 'Exportados 9 administradores a CSV', '::1', '2025-05-24 15:13:33'),
(16, 1, 'Importación CSV', 'CSV procesado - Importados: 0, Omitidos: 9, Errores: 1', '::1', '2025-05-24 15:16:02'),
(17, 1, 'Descarga Plantilla CSV', 'Plantilla CSV descargada para importación de administradores', '::1', '2025-05-24 18:44:11'),
(18, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 13', '::1', '2025-05-24 19:26:56'),
(19, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 14', '::1', '2025-05-24 19:26:56'),
(20, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 15', '::1', '2025-05-24 19:26:56'),
(21, 1, 'Eliminación Múltiple de Administradores', 'Eliminación múltiple exitosa: 3 administradores. IDs: 13, 14, 15', '::1', '2025-05-24 19:26:56'),
(22, 1, 'Exportación CSV Empleados', 'Exportados 4 empleados a CSV', '::1', '2025-05-24 22:33:42'),
(23, 1, 'Edición de Administrador', 'Administrador editado: Manuel DAvid Castro Tocora (ID: 24)', '::1', '2025-05-25 01:28:36'),
(24, 1, 'Descarga Plantilla CSV', 'Plantilla CSV descargada para importación de administradores', '::1', '2025-05-25 01:30:19'),
(25, 1, 'Exportación CSV Empleados', 'Exportados 4 empleados a CSV', '::1', '2025-05-25 16:28:26'),
(26, 1, 'Edición de Administrador', 'Administrador editado: Juan Carlos Pérez González (ID: 20)', '::1', '2025-05-25 17:00:24'),
(27, 1, 'Edición de Administrador', 'Administrador editado: Juan Carlos Pérez González (ID: 20)', '::1', '2025-05-25 18:41:30'),
(28, 1, 'Edición de Administrador', 'Administrador editado: Juan Carlos Pérez González (ID: 20)', '::1', '2025-05-25 18:53:21'),
(29, 1, 'Edición de Empleado', 'Empleado editado: Juan Carlos Pérez González (ID: 20)', '::1', '2025-05-25 19:27:11'),
(30, 1, 'Edición de Empleado', 'Empleado editado: Juan Carlos Pérez González (ID: 20)', '::1', '2025-05-25 19:45:24'),
(31, 1, 'Registro de Empleado', 'Nuevo empleado registrado: Andres Camilo Sepulveda Moreno', '::1', '2025-05-25 19:50:30'),
(32, 1, 'Eliminación Múltiple de Empleados', 'Eliminación múltiple exitosa: 3 empleados. Errores: 0. IDs procesados: 20, 21, 22', '::1', '2025-05-25 20:50:19'),
(33, 1, 'Descarga Plantilla CSV Empleados', 'Plantilla CSV descargada para importación de empleados', '::1', '2025-05-25 20:50:53'),
(34, 1, 'Exportación CSV Empleados', 'Exportados 2 empleados a CSV por departamentos', '::1', '2025-05-25 20:51:04'),
(35, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 11', '::1', '2025-05-25 22:55:31'),
(36, 1, 'Eliminación de Administrador', 'Administrador eliminado: Luis Carlos Torres Méndez (ID: 11, Usuario: luistorres). Rol cambiado a cliente.', '::1', '2025-05-25 22:55:31'),
(37, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 10', '::1', '2025-05-25 22:55:35'),
(38, 1, 'Eliminación de Administrador', 'Administrador eliminado: Ana María Gómez Rodríguez (ID: 10, Usuario: anagomez). Rol cambiado a cliente.', '::1', '2025-05-25 22:55:35'),
(39, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 16', '::1', '2025-05-25 22:55:39'),
(40, 1, 'Eliminación de Administrador', 'Administrador eliminado: Laura Camila Rojas Peña (ID: 16, Usuario: lauracam). Rol cambiado a cliente.', '::1', '2025-05-25 22:55:39'),
(41, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 17', '::1', '2025-05-25 22:55:43'),
(42, 1, 'Eliminación de Administrador', 'Administrador eliminado: Sofía Alejandra Mendoza Ruiz (ID: 17, Usuario: sofimendoza). Rol cambiado a cliente.', '::1', '2025-05-25 22:55:43'),
(43, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium', '::1', '2025-05-28 02:11:36'),
(44, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V3', '::1', '2025-05-28 02:16:48'),
(45, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V4', '::1', '2025-05-28 02:17:39'),
(46, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V5', '::1', '2025-05-28 02:45:43'),
(47, 1, 'Creación de Drop', 'Nuevo drop creado: Cuerpos Celestes (ZGM-12)', '::1', '2025-05-28 03:01:09'),
(48, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V7', '::1', '2025-05-28 03:58:00'),
(49, 1, 'Creación de Producto', 'Nuevo producto creado: rwewefevfqev (ID: 19)', '::1', '2025-05-28 13:17:10'),
(50, 1, 'Creación de Producto', 'Nuevo producto creado: Spetaditadouta', '::1', '2025-05-28 13:38:20'),
(51, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V8', '::1', '2025-05-28 15:17:41'),
(52, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V8', '::1', '2025-05-28 15:26:35'),
(53, 1, 'Creación de Producto', 'Nuevo producto creado: dfecwefve', '::1', '2025-05-28 15:50:10'),
(54, 1, 'Creación de Producto', 'Nuevo producto creado: wgf rg g g dqdgfe', '::1', '2025-05-28 15:54:47'),
(55, 1, 'Creación de Producto', 'Nuevo producto creado: Luna Articulada Premium V9', '::1', '2025-05-28 15:58:39'),
(56, 1, 'Exportación Catálogo', 'Catálogo exportado: 11 productos', '::1', '2025-05-28 20:01:30'),
(57, 1, 'Creación de Producto', 'Nuevo producto creado: Luna 3 plu', '::1', '2025-05-28 20:11:41'),
(58, 1, 'Exportación Catálogo', 'Catálogo exportado: 12 productos', '::1', '2025-05-28 20:33:05'),
(59, 1, 'Creación de Producto', 'Nuevo producto creado: Luna', '::1', '2025-05-28 23:53:53'),
(60, 1, 'Creación de Producto', 'Nuevo producto creado: Sol Delux', '::1', '2025-05-29 00:34:26'),
(61, 1, 'Creación de Producto', 'Nuevo producto creado: 3rg3rf3rf3r', '::1', '2025-05-29 03:22:56'),
(62, 1, 'Edición de Producto', 'Producto editado: Sol Deluxed (ID: 28)', '::1', '2025-05-29 03:56:42'),
(63, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-05-29 13:35:14'),
(64, 1, 'Edición de Producto', 'Producto editado: Sol Deluxed (ID: 28)', '::1', '2025-05-29 19:58:54'),
(65, 1, 'Creación de Oferta', 'Nueva oferta creada: wfewe (ID: 1)', '::1', '2025-05-29 23:51:03'),
(66, 1, 'Creación de Oferta', 'Nueva oferta creada: Breve (ID: 2)', '::1', '2025-05-29 23:53:21'),
(67, 1, 'Cambio de Estado de Oferta', 'Oferta desactivada: Breve (ID: 2)', '::1', '2025-05-30 00:18:45'),
(68, 1, 'Registro de Administrador', 'Nuevo administrador registrado: Jhosely Fernanda Arias Dodino', '::1', '2025-05-30 00:38:08'),
(69, 1, 'Edición de Administrador', 'Administrador editado: Jhosely Fernanda Arias Dodino (ID: 26)', '::1', '2025-05-30 00:39:09'),
(70, 1, 'Eliminación de Empleado', 'Empleado eliminado: Ana Sofía Rodríguez Vargas (ID: 23, Usuario: ana_logistica). Rol cambiado a cliente.', '::1', '2025-05-30 00:50:54'),
(71, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-05-30 00:52:36'),
(72, 1, 'Descarga Reporte Drop', 'Reporte generado para drop: Cuerpos Celestes (ZGM-12)', '::1', '2025-05-30 01:26:40'),
(73, 1, 'Creación de Drop', 'Nuevo drop creado: Guardianes Elementales (TAR-40)', '::1', '2025-05-30 02:47:21'),
(74, 1, 'Creación de Producto', 'Nuevo producto creado: Ignis Articulada Premium – Guardiana del Fuego', '::1', '2025-05-30 03:02:40'),
(75, 1, 'Creación de Producto', 'Nuevo producto creado: Aeris Articulada Premium – Guardiana del Agua', '::1', '2025-05-30 03:17:17'),
(76, 1, 'Descarga Reporte Drop', 'Reporte generado para drop: Guardianes Elementales (TAR-40)', '::1', '2025-05-30 03:20:37'),
(77, 1, 'Creación de Producto', 'Nuevo producto creado: Terran Articulada Premium – Guardiana de la Tierra', '::1', '2025-05-30 12:46:20'),
(78, 1, 'Edición de Administrador', 'Administrador editado: Jhosely Fernanda Arias Dodino (ID: 26)', '::1', '2025-05-30 12:55:14'),
(79, NULL, 'Creación de Drop', 'Nuevo drop creado: Dream Idols (TZO-99)', '::1', '2025-05-30 12:59:54'),
(80, NULL, 'Creación de Producto', 'Nuevo producto creado: Mika Prism Articulada Premium – Cantante Holográfica', '::1', '2025-05-30 13:09:54'),
(81, NULL, 'Creación de Producto', 'Nuevo producto creado: Rayu Articulada Premium – Bailarín Reflectante', '::1', '2025-05-30 13:32:08'),
(82, NULL, 'Creación de Producto', 'Nuevo producto creado: Aurora Bloom Articulada Premium – Idol Mágica Floral', '::1', '2025-05-30 13:41:28'),
(83, NULL, 'Edición de Producto', 'Producto editado: Mika Prism Articulada Premium – Cantante Holográfica (ID: 33)', '::1', '2025-05-30 13:41:40'),
(84, 1, 'Eliminación de Drop', 'Drop eliminado: Cuerpos Celestes (ID: 6)', '::1', '2025-05-30 15:01:39'),
(85, 1, 'Creación de Drop', 'Nuevo drop creado: Neo-Heroes (PFO-24)', '::1', '2025-05-30 15:08:18'),
(86, 1, 'Creación de Producto', 'Nuevo producto creado: Volt Vixen Articulada Premium – Heroína Eléctrica', '::1', '2025-05-30 15:25:56'),
(87, 1, 'Creación de Producto', 'Nuevo producto creado: Ironette Articulada Premium – Tecnóloga con Armadura Modular', '::1', '2025-05-30 15:43:54'),
(88, 1, 'Creación de Producto', 'Nuevo producto creado: Sombra Azul Articulada Premium – Vigilante Nocturno', '::1', '2025-05-30 15:53:48'),
(89, 1, 'Edición de Producto', 'Producto editado: Volt Vixen Articulada Premium – Heroína Eléctrica (ID: 36)', '::1', '2025-05-30 15:54:06'),
(90, 1, 'Cambio de Estado de Oferta', 'Oferta desactivada: wfewe (ID: 1)', '::1', '2025-05-30 17:46:49'),
(91, 1, 'Eliminación de Oferta', 'Oferta eliminada: Breve (ID: 2)', '::1', '2025-05-30 17:46:58'),
(92, 1, 'Eliminación de Oferta', 'Oferta eliminada: wfewe (ID: 1)', '::1', '2025-05-30 17:46:58'),
(93, 1, 'Creación de Oferta', 'Nueva oferta creada: New Drop (ID: 3)', '::1', '2025-05-30 17:47:59'),
(94, 1, 'Creación de Producto', 'Nuevo producto creado: Selene — Musa Nocturna de 3H', '::1', '2025-05-31 00:20:01'),
(95, 1, 'Eliminación de Producto', 'Producto eliminado: 3rg3rf3rf3r (ID: 29)', '::1', '2025-05-31 12:51:26'),
(96, 1, 'Creación de Producto', 'Nuevo producto creado: Lilith — Reina de la Medianoche', '::1', '2025-05-31 13:53:06'),
(97, 1, 'Creación de Drop', 'Nuevo drop creado: Titan Beasts (Kaiju Collection) (UHJ-56)', '::1', '2025-05-31 14:05:13'),
(98, 1, 'Creación de Producto', 'Nuevo producto creado: Abyss Rex Articulado Premium – Señor de las Profundidades', '::1', '2025-05-31 15:17:44'),
(99, 1, 'Creación de Producto', 'Nuevo producto creado: Pyrodrake Articulado Premium – Dragón Volcánico', '::1', '2025-05-31 16:05:52'),
(100, 1, 'Creación de Producto', 'Nuevo producto creado: Tempest Gigantus Articulado Premium – Titán de las Tormentas', '::1', '2025-05-31 16:16:15'),
(101, 1, 'Descarga Reporte Drop', 'Reporte generado para drop: Dream Idols (TZO-99)', '::1', '2025-05-31 20:00:39'),
(102, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-01 16:40:56'),
(103, 1, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-01 16:47:10'),
(104, 27, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-01 16:47:26'),
(105, 27, 'Nueva Orden', 'Orden creada: #2 por Jititi Erfo', '::1', '2025-06-01 16:57:50'),
(106, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-01 17:43:27'),
(107, 24, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-01 20:16:36'),
(108, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-01 22:17:58'),
(109, 29, 'Compra Directa', 'Orden creada por compra directa: #3 por Tolo Jambo Yuniol', '::1', '2025-06-01 22:21:57'),
(110, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-01 22:23:50'),
(111, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-01 22:24:01'),
(112, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 00:33:54'),
(113, 1, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 01:09:13'),
(114, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 01:09:21'),
(115, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 01:27:59'),
(116, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 03:10:03'),
(117, 1, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 03:10:24'),
(118, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 03:11:38'),
(119, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 03:12:13'),
(120, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 14:30:56'),
(121, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #3', NULL, '2025-06-02 14:47:55'),
(122, 1, 'Pago verified', 'Comprobante de pago para orden #3 verified', NULL, '2025-06-02 14:47:55'),
(123, 1, 'Recibo Enviado', 'Recibo enviado para orden #3 a Jambo@gmail.com', '::1', '2025-06-02 14:47:55'),
(124, 1, 'Pago Aprobado', 'Pago aprobado para orden #3', '::1', '2025-06-02 14:47:55'),
(125, 1, 'Edición de Empleado', 'Empleado editado: Andres Camilo Sepulveda Moreno (ID: 25)', '::1', '2025-06-02 14:56:31'),
(126, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 14:56:42'),
(127, 25, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 14:57:08'),
(128, 25, 'status_change', 'Estado cambiado de pending a  para orden #2', NULL, '2025-06-02 14:57:22'),
(129, 27, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 15:04:54'),
(130, 27, 'Mensaje Enviado', 'Mensaje enviado en pedido #2', '::1', '2025-06-02 15:05:42'),
(131, 24, 'status_change', 'Estado cambiado de paid a ready para orden #3', NULL, '2025-06-02 17:31:28'),
(132, 1, 'Empleado Asignado', 'Empleado manolo asignado a orden #3', '::1', '2025-06-02 17:31:28'),
(133, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-06-02 17:32:32'),
(134, 25, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 17:32:39'),
(135, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 17:32:59'),
(136, 1, 'Creación de Drop', 'Nuevo drop creado: Chrono Spirits (BFX-42)', '::1', '2025-06-02 17:40:53'),
(137, 1, 'Creación de Producto', 'Nuevo producto creado: Veloria Articulada Premium – Guardiana del Pasado', '::1', '2025-06-02 17:42:43'),
(138, 1, 'Creación de Producto', 'Nuevo producto creado: Tempra Articulada Premium – Dama del Presente', '::1', '2025-06-02 17:44:19'),
(139, 1, 'Creación de Producto', 'Nuevo producto creado: Futura Articulada Premium – Oráculo del Futuro', '::1', '2025-06-02 17:46:54'),
(140, 1, 'Eliminación de Oferta', 'Oferta eliminada: New Drop (ID: 3)', '::1', '2025-06-02 17:52:23'),
(141, 1, 'Creación de Oferta', 'Nueva oferta creada: Chrono time (ID: 4)', '::1', '2025-06-02 17:53:32'),
(142, 27, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 19:12:43'),
(143, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 19:13:09'),
(144, 24, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-02 19:13:35'),
(145, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-02 19:13:37'),
(146, 24, 'status_change', 'Estado cambiado de ready a designing para orden #3', NULL, '2025-06-02 20:02:11'),
(147, 29, 'Mensaje Enviado', 'Mensaje enviado en pedido #3', '::1', '2025-06-02 20:05:36'),
(148, 24, 'status_change', 'Estado cambiado de designing a manufacturing para orden #3', NULL, '2025-06-02 20:10:32'),
(149, 29, 'Mensaje Enviado', 'Mensaje enviado en pedido #3', '::1', '2025-06-02 20:12:18'),
(150, 24, 'status_change', 'Estado cambiado de manufacturing a finished para orden #3', NULL, '2025-06-02 20:12:27'),
(151, 24, 'status_change', 'Estado cambiado de finished a shipped para orden #3', NULL, '2025-06-02 20:13:12'),
(153, 29, 'Mensaje Enviado', 'Mensaje enviado en pedido #3', '::1', '2025-06-02 20:22:56'),
(156, 24, 'status_change', 'Estado cambiado de shipped a delivered para orden #3', NULL, '2025-06-02 22:33:10'),
(157, 1, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 02:13:45'),
(158, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 02:13:56'),
(159, 29, 'Review Creado', 'Nueva reseña creada para producto ID: 41', NULL, '2025-06-03 02:33:57'),
(160, 1, 'Review Aprobado', 'Reseña ID: 1 aprobada', NULL, '2025-06-03 05:09:06'),
(161, 29, 'Nueva Orden', 'Orden creada: #4 por Tolo Jambo Yuniol', '::1', '2025-06-03 05:20:48'),
(162, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 05:21:29'),
(163, 24, 'status_change', 'Estado cambiado de pending a assigned para orden #4', NULL, '2025-06-03 05:21:39'),
(164, 24, 'status_change', 'Estado cambiado de assigned a ready para orden #4', NULL, '2025-06-03 05:28:06'),
(165, 1, 'Pago verified', 'Comprobante de pago para orden #4 verified', NULL, '2025-06-03 05:28:06'),
(166, 1, 'Recibo Enviado', 'Recibo enviado para orden #4 a Jambo@gmail.com', '::1', '2025-06-03 05:28:06'),
(167, 1, 'Pago Aprobado', 'Pago aprobado para orden #4. Estado: ready', '::1', '2025-06-03 05:28:06'),
(168, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 05:29:07'),
(169, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 05:29:12'),
(170, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 05:29:25'),
(171, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 05:29:28'),
(172, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 05:29:30'),
(173, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 06:02:46'),
(174, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 06:02:49'),
(175, 31, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 06:08:46'),
(176, 31, 'Compra Directa', 'Orden creada por compra directa: #5 por Carrero adner', '::1', '2025-06-03 06:10:09'),
(177, 1, 'Pago rejected', 'Comprobante de pago para orden #5 rejected', NULL, '2025-06-03 06:11:34'),
(178, 1, 'Notificación Rechazo Pago', 'Cliente notificado sobre rechazo de pago para orden #5', '::1', '2025-06-03 06:11:34'),
(179, 1, 'Pago Rechazado', 'Pago rechazado para orden #5. Razón: debido a que imagen que me acabe de enviar no tiene nada que ver, ni hay rastros de consignaciones el pedido fue rechazado', '::1', '2025-06-03 06:11:34'),
(180, 24, 'status_change', 'Estado cambiado de pending a assigned para orden #5', NULL, '2025-06-03 06:12:23'),
(181, 31, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 15:09:30'),
(182, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 15:13:03'),
(183, 29, 'Mensaje Enviado', 'Mensaje enviado en pedido #4', '::1', '2025-06-03 15:16:14'),
(184, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 15:16:44'),
(185, 24, 'status_change', 'Estado cambiado de assigned a ready para orden #5', NULL, '2025-06-03 15:17:54'),
(186, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 15:40:27'),
(187, 29, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 15:40:44'),
(188, 29, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 15:40:54'),
(189, 32, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 15:43:03'),
(190, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 15:43:44'),
(191, 1, 'Eliminación de Empleado', 'Empleado eliminado:   (ID: 28, Usuario: empleado_test). Rol cambiado a cliente.', '::1', '2025-06-03 15:44:07'),
(192, 1, 'Registro de Empleado', 'Nuevo empleado registrado: Jesus Manuel Chinchilla Molina', '::1', '2025-06-03 15:50:14'),
(193, 1, 'Registro de Administrador', 'Nuevo administrador registrado: Jose Jorge Silva Niebles', '::1', '2025-06-03 15:56:40'),
(194, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-06-03 15:58:43'),
(195, 1, 'Eliminación de Empleado', 'Empleado eliminado: Jesus Manuel Chinchilla Molina (ID: 33, Usuario: JesusM). Rol cambiado a cliente.', '::1', '2025-06-03 15:58:55'),
(196, 1, 'Creación de Producto', 'Nuevo producto creado: Hero fire', '::1', '2025-06-03 16:02:31'),
(197, 1, 'Eliminación de Producto', 'Producto eliminado: Selene — Musa Nocturna de 3H (ID: 39)', '::1', '2025-06-03 16:02:47'),
(198, 1, 'Edición de Producto', 'Producto editado: El Heroe de fuego (ID: 47)', '::1', '2025-06-03 16:03:16'),
(199, 32, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-03 16:04:39'),
(200, 27, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 16:05:02'),
(201, 27, 'Compra Directa', 'Orden creada por compra directa: #6 por jito chikito', '::1', '2025-06-03 16:09:26'),
(202, 1, 'Edición de Producto', 'Producto editado: El Heroe de fuego (ID: 47)', '::1', '2025-06-03 16:10:43'),
(203, 24, 'status_change', 'Estado cambiado de pending a assigned para orden #6', NULL, '2025-06-03 16:11:38'),
(204, 24, 'status_change', 'Estado cambiado de assigned a ready para orden #6', NULL, '2025-06-03 16:13:53'),
(205, 1, 'Pago verified', 'Comprobante de pago para orden #6 verified', NULL, '2025-06-03 16:13:53'),
(206, 1, 'Recibo Enviado', 'Recibo enviado para orden #6 a jitto@gmail.com', '::1', '2025-06-03 16:13:53'),
(207, 1, 'Pago Aprobado', 'Pago aprobado para orden #6. Estado: ready', '::1', '2025-06-03 16:13:53'),
(208, 24, 'status_change', 'Estado cambiado de ready a designing para orden #6', NULL, '2025-06-03 16:14:28'),
(209, 24, 'status_change', 'Estado cambiado de designing a manufacturing para orden #6', NULL, '2025-06-03 16:15:40'),
(210, 24, 'status_change', 'Estado cambiado de manufacturing a finished para orden #6', NULL, '2025-06-03 16:16:08'),
(211, 24, 'status_change', 'Estado cambiado de finished a shipped para orden #6', NULL, '2025-06-03 16:17:03'),
(212, 27, 'Mensaje Enviado', 'Mensaje enviado en pedido #6', '::1', '2025-06-03 16:17:34'),
(213, 24, 'status_change', 'Estado cambiado de shipped a delivered para orden #6', NULL, '2025-06-03 16:18:58'),
(214, 27, 'Review Creado', 'Nueva reseña creada para producto ID: 45', NULL, '2025-06-03 16:21:42'),
(215, 1, 'Review Aprobado', 'Reseña ID: 2 aprobada', NULL, '2025-06-03 16:22:17'),
(216, 27, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-03 23:43:11'),
(217, 27, 'Nueva Orden', 'Orden creada: #7 por Jitto pekeño', '::1', '2025-06-03 23:44:21'),
(218, 24, 'status_change', 'Estado cambiado de pending a assigned para orden #7', NULL, '2025-06-03 23:44:50'),
(219, 1, 'Pago rejected', 'Comprobante de pago para orden #7 rejected', NULL, '2025-06-03 23:45:55'),
(220, 24, 'status_change', 'Estado cambiado de assigned a pending para orden #7', NULL, '2025-06-03 23:45:55'),
(221, 1, 'Notificación Rechazo Pago', 'Cliente notificado sobre rechazo de pago para orden #7', '::1', '2025-06-03 23:45:55'),
(222, 1, 'Pago Rechazado - Pedido Bloqueado', 'Pago rechazado para orden #7. PEDIDO COMPLETAMENTE BLOQUEADO. Razón: Mi viejo el monto que envio no coincide vea haber que hace', '::1', '2025-06-03 23:45:55'),
(223, 1, 'Edición de Administrador', 'Administrador editado: william silva (ID: 9)', '::1', '2025-06-04 08:10:23'),
(224, 1, 'Actualización de Stock', 'Stock actualizado para \'Luna\' (ID: 27): 0 → 6', '::1', '2025-06-04 08:11:15'),
(225, 1, 'Eliminación de Producto', 'Producto eliminado: Lilith — Reina de la Medianoche (ID: 40)', '::1', '2025-06-04 08:12:00'),
(226, 1, 'Edición de Administrador', 'Administrador editado: william silva (ID: 9)', '::1', '2025-06-04 08:31:02'),
(227, 1, 'Edición de Empleado', 'Empleado editado: Andres Camilo Sepulveda Moreno (ID: 25)', '::1', '2025-06-04 08:31:38'),
(228, 1, 'Edición de Administrador', 'Administrador editado: william silva (ID: 9)', '::1', '2025-06-04 13:53:00'),
(229, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-04 13:56:00'),
(230, 35, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-04 14:02:49'),
(231, 35, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-04 14:30:56'),
(232, 35, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-04 14:42:24'),
(233, 1, 'Creación de Oferta', 'Nueva oferta creada: Monster (ID: 5)', '::1', '2025-06-04 15:12:07'),
(234, 1, 'Creación de Oferta', 'Nueva oferta creada: monster (ID: 6)', '::1', '2025-06-04 15:13:29'),
(235, 27, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-04 15:17:46'),
(236, 35, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-06-04 15:19:31'),
(237, 35, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-04 15:19:33'),
(238, 35, 'Nueva Orden', 'Orden creada: #8 por alejandro', '::1', '2025-06-04 15:22:20'),
(239, 1, 'Pago verified', 'Comprobante de pago para orden #8 verified', NULL, '2025-06-04 15:24:20'),
(240, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #8', NULL, '2025-06-04 15:24:20'),
(241, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-06-12 15:43:49'),
(242, 36, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 01:01:21'),
(243, 36, 'Nueva Orden', 'Orden creada: #9 por Juan David Ortiz Vera', '::1', '2025-08-26 01:37:27'),
(244, 35, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 01:41:01'),
(245, 27, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 01:56:45'),
(246, 37, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 20:35:18'),
(247, 37, 'Edición de Administrador', 'Administrador editado: Juan David Ortiz Vera (ID: 1)', '::1', '2025-08-26 20:36:24'),
(248, 37, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-08-26 20:36:42'),
(249, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 20:36:52'),
(250, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-08-26 21:14:46'),
(251, 24, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-26 21:15:02'),
(252, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-28 03:09:48'),
(253, 38, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 15:49:23'),
(254, 38, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-08-29 15:55:59'),
(255, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 15:57:07'),
(256, 1, 'Registro de Empleado', 'Nuevo empleado registrado: Jose Alejandro Lezama suares', '::1', '2025-08-29 16:02:14'),
(257, 1, 'Edición de Empleado', 'Empleado editado: Manuel David Castro Tocora (ID: 24)', '::1', '2025-08-29 16:04:22'),
(258, 1, 'Eliminación de Empleado', 'Empleado eliminado: Manuel David Castro Tocora (ID: 24, Usuario: manolo). Rol cambiado a cliente.', '::1', '2025-08-29 16:20:30'),
(259, 1, 'Creación de Producto', 'Nuevo producto creado: Marceline', '::1', '2025-08-29 16:47:01'),
(260, 1, 'Eliminación de Producto', 'Producto eliminado: El Heroe de fuego (ID: 47)', '::1', '2025-08-29 16:47:40'),
(261, 1, 'Edición de Producto', 'Producto editado: Luna (ID: 27)', '::1', '2025-08-29 16:51:33'),
(262, 38, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 16:52:40'),
(263, 38, 'Compra Directa', 'Orden creada por compra directa: #10 por Yusika', '::1', '2025-08-29 16:57:43'),
(264, 1, 'Pago verified', 'Comprobante de pago para orden #10 verified', NULL, '2025-08-29 16:59:28'),
(265, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #10', NULL, '2025-08-29 16:59:28'),
(266, 39, 'status_change', 'Estado cambiado de paid a ready para orden #10', NULL, '2025-08-29 17:00:44'),
(267, 1, 'Empleado Asignado', 'Empleado Alejo23 asignado a orden #10', '::1', '2025-08-29 17:00:44'),
(268, 1, 'Edición de Producto', 'Producto editado: Abyss Rex Articulado Premium – Señor de las Profundidades (ID: 41)', '::1', '2025-08-29 17:01:54'),
(269, 1, 'Edición de Empleado', 'Empleado editado: Jose Alejandro Lezama suares (ID: 39)', '::1', '2025-08-29 17:57:03'),
(270, 39, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 17:58:54'),
(271, 38, 'Mensaje Enviado', 'Mensaje enviado en pedido #10', '::1', '2025-08-29 17:59:33'),
(272, 39, 'status_change', 'Estado cambiado de ready a designing para orden #10', NULL, '2025-08-29 18:00:44'),
(273, 38, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-08-29 18:05:22'),
(274, 39, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 18:05:37'),
(275, 39, 'Cierre de Sesión', 'Usuario cerró sesión correctamente', '::1', '2025-08-29 18:05:46'),
(276, 38, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 18:05:48'),
(277, 39, 'status_change', 'Estado cambiado de designing a manufacturing para orden #10', NULL, '2025-08-29 18:08:30'),
(278, 39, 'status_change', 'Estado cambiado de manufacturing a finished para orden #10', NULL, '2025-08-29 18:08:54'),
(279, 39, 'status_change', 'Estado cambiado de finished a shipped para orden #10', NULL, '2025-08-29 18:09:43'),
(280, 39, 'status_change', 'Estado cambiado de shipped a delivered para orden #10', NULL, '2025-08-29 18:11:56'),
(281, 38, 'Review Creado', 'Nueva reseña creada para producto ID: 48', NULL, '2025-08-29 18:18:04'),
(282, 1, 'Review Aprobado', 'Reseña ID: 3 aprobada', NULL, '2025-08-29 18:19:20'),
(283, 38, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-08-29 19:56:30'),
(284, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-09-01 16:03:10'),
(285, 38, 'Compra Directa', 'Orden creada por compra directa: #11 por Yusika', '::1', '2025-09-01 16:13:50'),
(286, 1, 'Actualización de Stock', 'Stock actualizado para \'Mika Prism Articulada Premium – Cantante Holográfica\' (ID: 33): 2 → 0', '::1', '2025-09-01 21:48:38'),
(287, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-09-04 00:22:18'),
(288, 1, 'Eliminación Múltiple de Empleados', 'Eliminación múltiple exitosa: 2 empleados. Errores: 0. IDs procesados: 39, 25', '::1', '2025-09-04 00:29:07'),
(289, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 37', '::1', '2025-09-04 02:44:40'),
(290, 1, 'Eliminación de Administrador', 'Administrador eliminado:   (ID: 37, Usuario: JDAdmin). Rol cambiado a cliente.', '::1', '2025-09-04 02:44:40'),
(291, 1, 'Cierre de Sesión Forzado', 'Sesión forzada a cerrar para usuario ID: 34', '::1', '2025-09-04 02:44:47'),
(292, 1, 'Eliminación de Administrador', 'Administrador eliminado: Jose Jorge Silva Niebles (ID: 34, Usuario: Dolimar). Rol cambiado a cliente.', '::1', '2025-09-04 02:44:47'),
(293, 1, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-09-04 22:43:21'),
(294, 1, 'Registro de Administrador', 'Nuevo administrador registrado: Andres Camilo Sepulveda Moreno', '::1', '2025-09-04 22:50:26'),
(295, 1, 'Edición de Administrador', 'Administrador editado: Andres Camilo Sepulveda Moreno (ID: 40)', '::1', '2025-09-04 23:20:04'),
(296, 1, 'Registro de Empleado', 'Nuevo empleado registrado: Andres Camilo wqef', '::1', '2025-09-04 23:43:47'),
(297, 1, 'Edición de Empleado', 'Empleado editado: Andres Camilo yoyoy (ID: 41)', '::1', '2025-09-04 23:50:27'),
(298, 1, 'Edición de Empleado', 'Empleado editado: Andres Camilo yoyoy (ID: 41)', '::1', '2025-09-04 23:51:04'),
(299, 41, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-09-04 23:51:22'),
(300, 38, 'Inicio de Sesión', 'Usuario inició sesión correctamente', '::1', '2025-09-04 23:52:13'),
(301, 1, 'Pago verified', 'Comprobante de pago para orden #11 verified', NULL, '2025-09-07 22:32:40'),
(302, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #11', NULL, '2025-09-07 22:32:41'),
(303, 1, 'Pago verified', 'Comprobante de pago para orden #9 verified', NULL, '2025-09-07 23:03:21'),
(304, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #9', NULL, '2025-09-07 23:03:21'),
(305, 1, 'Pago verified', 'Comprobante de pago para orden #12 verified', NULL, '2025-09-07 23:04:55'),
(306, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #12', NULL, '2025-09-07 23:04:55'),
(307, 1, 'Pago verified', 'Comprobante de pago para orden #13 verified', NULL, '2025-09-07 23:10:18'),
(308, NULL, 'status_change', 'Estado cambiado de pending a paid para orden #13', NULL, '2025-09-07 23:10:18'),
(309, 41, 'status_change', 'Estado cambiado de paid a ready para orden #13', NULL, '2025-09-07 23:18:32'),
(310, 41, 'status_change', 'Estado cambiado de paid a ready para orden #12', NULL, '2025-09-08 23:26:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_drops`
--

CREATE TABLE `admin_drops` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `drop_name` varchar(255) NOT NULL,
  `drop_code` varchar(50) NOT NULL,
  `design_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category_id` int(11) NOT NULL COMMENT 'Categoría del drop',
  `description` text DEFAULT NULL COMMENT 'Descripción del drop',
  `image` varchar(255) DEFAULT NULL COMMENT 'Imagen principal del drop',
  `start_date` date DEFAULT NULL COMMENT 'Fecha de inicio del drop',
  `end_date` date DEFAULT NULL COMMENT 'Fecha de fin del drop',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Drop destacado',
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `admin_drops`
--

INSERT INTO `admin_drops` (`id`, `admin_id`, `drop_name`, `drop_code`, `design_count`, `status`, `created_at`, `updated_at`, `category_id`, `description`, `image`, `start_date`, `end_date`, `is_featured`, `meta_title`, `meta_description`) VALUES
(6, 1, 'Cuerpos Celestes', 'ZGM-12', 0, 'inactive', '2025-05-28 03:01:09', '2025-05-30 15:01:39', 1, 'Estrelas fugases', 'public/uploads/drops/drops_68367c755ce7a.png', '2025-05-28', '2025-05-31', 0, NULL, NULL),
(7, 1, 'Guardianes Elementales', 'TAR-40', 0, 'active', '2025-05-30 02:47:21', '2025-05-30 02:47:21', 1, 'Un set de tres figuras articuladas premium que representan fuerzas naturales: fuego, agua y tierra. Cada figura está diseñada artesanalmente, pintada a mano y viene con accesorios únicos y base temática.', 'public/uploads/drops/drops_68391c393d055.png', '2025-05-30', NULL, 0, NULL, NULL),
(9, 1, 'Neo-Heroes', 'PFO-24', 0, 'active', '2025-05-30 15:08:18', '2025-05-30 15:08:18', 3, 'Un set premium de figuras articuladas inspirado en superhéroes de cómics occidentales, con acabados detallados, accesorios urbanos/futuristas y poses dinámicas listas para combate o patrullaje. Cada figura incluye detalles únicos y bases temáticas.', 'public/uploads/drops/drops_6839c9e20f12b.png', '2025-05-30', NULL, 0, NULL, NULL),
(10, 1, 'Titan Beasts (Kaiju Collection)', 'UHJ-56', 0, 'active', '2025-05-31 14:05:13', '2025-05-31 14:05:13', 4, 'Una colección premium de figuras articuladas inspirada en los míticos kaijus: bestias colosales, antiguas, destructoras o protectoras, llenas de detalles texturizados, partes móviles y accesorios épicos. Cada figura viene con base especial que simula entornos devastados, piezas intercambiables y detalles pintados a mano.', 'public/uploads/drops/drops_683b0c997615c.png', '2025-05-31', NULL, 0, NULL, NULL),
(11, 1, 'Chrono Spirits', 'BFX-42', 0, 'active', '2025-06-02 17:40:53', '2025-06-02 17:40:53', 4, 'Una colección única de figuras articuladas inspiradas en entidades que representan aspectos del tiempo: pasado, presente y futuro. Las figuras tienen detalles translúcidos, accesorios intercambiables y bases con relojes, engranajes o fracturas temporales. Perfectas para displays con luces y efectos especiales.', 'public/uploads/drops/drops_683de2255278a.png', '2025-06-02', NULL, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_sales_tracking`
--

CREATE TABLE `admin_sales_tracking` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `total_sales` int(11) DEFAULT 0,
  `successful_sales` int(11) DEFAULT 0,
  `drops_created` int(11) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `admin_sales_tracking`
--

INSERT INTO `admin_sales_tracking` (`id`, `admin_id`, `total_sales`, `successful_sales`, `drops_created`, `last_updated`) VALUES
(1, 1, 45, 42, 3, '2025-05-22 03:14:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `image`, `created_at`, `updated_at`) VALUES
(1, 'Anime', 'Figuras de tus series y personajes favoritos de anime.', 'anime.jpg', '2025-05-14 15:38:56', '2025-05-14 15:38:56'),
(2, 'Videojuegos', 'Personajes icónicos de los mejores videojuegos.', 'videogames.jpg', '2025-05-14 15:38:56', '2025-05-14 15:38:56'),
(3, 'Cómics', 'Superhéroes y villanos de Marvel, DC y más.', 'comics.jpg', '2025-05-14 15:38:56', '2025-05-14 15:38:56'),
(4, 'Películas', 'Figuras de las sagas más populares del cine.', 'movies.jpg', '2025-05-14 15:38:56', '2025-05-14 15:38:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'Nombre del contacto',
  `email` varchar(150) NOT NULL COMMENT 'Email del contacto',
  `phone` varchar(20) DEFAULT NULL COMMENT 'Teléfono del contacto',
  `subject` varchar(50) NOT NULL COMMENT 'Asunto del mensaje',
  `message` text NOT NULL COMMENT 'Contenido del mensaje',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'Dirección IP del remitente',
  `user_agent` text DEFAULT NULL COMMENT 'User Agent del navegador',
  `status` enum('pending','read','replied','closed') DEFAULT 'pending' COMMENT 'Estado del mensaje',
  `admin_notes` text DEFAULT NULL COMMENT 'Notas internas del administrador',
  `replied_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha de respuesta',
  `replied_by` int(11) DEFAULT NULL COMMENT 'ID del admin que respondió',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de creación',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha de actualización'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mensajes de contacto enviados por los usuarios';

--
-- Volcado de datos para la tabla `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `ip_address`, `user_agent`, `status`, `admin_notes`, `replied_at`, `replied_by`, `created_at`, `updated_at`) VALUES
(1, 'María García', 'maria.garcia@email.com', '+57 300 123 4567', 'pedido_personalizado', 'Hola, me gustaría solicitar una figura personalizada de mi personaje favorito de anime. ¿Podrían enviarme información sobre precios y tiempos de entrega?', NULL, NULL, 'pending', NULL, NULL, NULL, '2025-05-30 16:19:20', '2025-05-30 16:19:20'),
(2, 'Carlos Rodríguez', 'carlos.rodriguez@email.com', '+57 301 234 5678', 'consulta_producto', '¿Tienen disponible la figura de Spider-Man que aparece en el catálogo? Me interesa conocer más detalles sobre el material y el tamaño.', NULL, NULL, 'read', NULL, NULL, NULL, '2025-05-30 16:19:20', '2025-05-30 16:19:20'),
(3, 'Ana Martínez', 'ana.martinez@email.com', NULL, 'soporte_tecnico', 'Tuve un problema con mi pedido #001. La figura llegó con un pequeño defecto en una articulación. ¿Podrían ayudarme con una solución?', NULL, NULL, 'replied', NULL, NULL, NULL, '2025-05-30 16:19:20', '2025-05-30 16:19:20');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `contact_messages_stats`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `contact_messages_stats` (
`total_messages` bigint(21)
,`pending_messages` bigint(21)
,`read_messages` bigint(21)
,`replied_messages` bigint(21)
,`closed_messages` bigint(21)
,`messages_this_week` bigint(21)
,`messages_this_month` bigint(21)
,`avg_response_time_hours` decimal(24,4)
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `delivery_confirmations`
--

CREATE TABLE `delivery_confirmations` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `confirmed_by` int(11) NOT NULL COMMENT 'ID del usuario que confirma',
  `confirmation_type` enum('customer','employee') NOT NULL,
  `confirmation_method` enum('button','photo','both') DEFAULT 'button',
  `proof_image` varchar(255) DEFAULT NULL COMMENT 'Imagen de prueba',
  `notes` text DEFAULT NULL COMMENT 'Notas de la confirmación',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `delivery_confirmations`
--

INSERT INTO `delivery_confirmations` (`id`, `order_id`, `confirmed_by`, `confirmation_type`, `confirmation_method`, `proof_image`, `notes`, `ip_address`, `created_at`) VALUES
(1, 3, 29, 'customer', 'button', NULL, 'Si ya me llego', '::1', '2025-06-02 22:33:10'),
(2, 6, 27, 'customer', 'button', NULL, 'si me llego gracias', '::1', '2025-06-03 16:18:58'),
(3, 10, 38, 'customer', 'button', NULL, 'si llego, muchas gracias', '::1', '2025-08-29 18:11:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `department_changes`
--

CREATE TABLE `department_changes` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `old_department` varchar(50) DEFAULT NULL,
  `new_department` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `drops`
--

CREATE TABLE `drops` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `drop_images`
--

CREATE TABLE `drop_images` (
  `id` int(11) NOT NULL,
  `drop_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `alt_text` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `drop_images`
--

INSERT INTO `drop_images` (`id`, `drop_id`, `image_path`, `is_primary`, `alt_text`, `sort_order`, `created_at`) VALUES
(1, 6, 'public/uploads/drops/drops_68367c755ce7a.png', 1, NULL, 0, '2025-05-28 03:01:09');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `drop_products`
--

CREATE TABLE `drop_products` (
  `id` int(11) NOT NULL,
  `drop_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `recipient_name` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `template_used` varchar(100) DEFAULT NULL,
  `status` enum('pending','sent','failed','bounced') NOT NULL DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `related_order_id` int(11) DEFAULT NULL,
  `sent_by` int(11) DEFAULT NULL COMMENT 'Usuario que envió (puede ser sistema)',
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `email_templates`
--

CREATE TABLE `email_templates` (
  `id` int(11) NOT NULL,
  `template_key` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `html_content` text NOT NULL,
  `text_content` text DEFAULT NULL COMMENT 'Versión texto plano',
  `available_variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Variables JSON disponibles' CHECK (json_valid(`available_variables`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `email_templates`
--

INSERT INTO `email_templates` (`id`, `template_key`, `subject`, `html_content`, `text_content`, `available_variables`, `is_active`, `category`, `created_at`, `updated_at`) VALUES
(1, 'payment_approved', 'Pago Aprobado - Orden #{order_number}', '<!DOCTYPE html>\r\n<html>\r\n<head><meta charset=\"UTF-8\"><title>Pago Aprobado</title></head>\r\n<body style=\"font-family: Arial, sans-serif; line-height: 1.6; color: #333;\">\r\n    <div style=\"max-width: 600px; margin: 0 auto; padding: 20px;\">\r\n        <h2 style=\"color: #9b4dca;\">¡Pago Aprobado! ✅</h2>\r\n        <p>Estimado/a <strong>{customer_name}</strong>,</p>\r\n        <p>Su pago para la orden <strong>#{order_number}</strong> ha sido verificado y aprobado exitosamente.</p>\r\n        \r\n        <div style=\"background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0;\">\r\n            <h3>Detalles de la orden:</h3>\r\n            <ul>\r\n                <li><strong>Número de orden:</strong> #{order_number}</li>\r\n                <li><strong>Monto total:</strong> ${total_amount}</li>\r\n                <li><strong>Fecha:</strong> {order_date}</li>\r\n                <li><strong>Estado:</strong> Pago Verificado</li>\r\n            </ul>\r\n        </div>\r\n        \r\n        <p>Su pedido ahora pasará a la fase de diseño y creación. Le mantendremos informado sobre el progreso a través de notificaciones.</p>\r\n        <p>Puede hacer seguimiento de su pedido en su panel de usuario.</p>\r\n        <p>Gracias por confiar en <strong>HandHeldHearts</strong> 💜</p>\r\n        \r\n        <hr style=\"margin: 30px 0;\">\r\n        <p style=\"font-size: 12px; color: #666;\">\r\n            Este es un email automático. Si tiene preguntas, puede responder a este correo.\r\n        </p>\r\n    </div>\r\n</body>\r\n</html>', NULL, '[\"customer_name\", \"order_number\", \"total_amount\", \"order_date\"]', 1, 'orders', '2025-06-01 17:33:38', '2025-06-01 17:33:38'),
(2, 'payment_rejected', 'Pago Rechazado - Orden #{order_number}', '<!DOCTYPE html>\r\n<html>\r\n<head><meta charset=\"UTF-8\"><title>Pago Rechazado</title></head>\r\n<body style=\"font-family: Arial, sans-serif; line-height: 1.6; color: #333;\">\r\n    <div style=\"max-width: 600px; margin: 0 auto; padding: 20px;\">\r\n        <h2 style=\"color: #f44336;\">Pago Rechazado ❌</h2>\r\n        <p>Estimado/a <strong>{customer_name}</strong>,</p>\r\n        <p>Lamentamos informarle que el comprobante de pago para la orden <strong>#{order_number}</strong> ha sido rechazado.</p>\r\n        \r\n        <div style=\"background: #ffebee; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #f44336;\">\r\n            <h3>Razón del rechazo:</h3>\r\n            <p style=\"margin: 0;\"><em>{rejection_reason}</em></p>\r\n        </div>\r\n        \r\n        <p>Por favor:</p>\r\n        <ol>\r\n            <li>Verifique que el comprobante sea claro y legible</li>\r\n            <li>Confirme que el monto coincida con el total de su pedido</li>\r\n            <li>Suba un nuevo comprobante de pago en su panel de usuario</li>\r\n        </ol>\r\n        \r\n        <p>Si tiene dudas o necesita ayuda, no dude en contactarnos respondiendo a este email.</p>\r\n        <p>Atentamente,<br><strong>Equipo HandHeldHearts</strong></p>\r\n    </div>\r\n</body>\r\n</html>', NULL, '[\"customer_name\", \"order_number\", \"rejection_reason\"]', 1, 'orders', '2025-06-01 17:33:38', '2025-06-01 17:33:38'),
(3, 'order_status_update', 'Actualización de Pedido - Orden #{order_number}', '<!DOCTYPE html>\r\n<html>\r\n<head><meta charset=\"UTF-8\"><title>Actualización de Pedido</title></head>\r\n<body style=\"font-family: Arial, sans-serif; line-height: 1.6; color: #333;\">\r\n    <div style=\"max-width: 600px; margin: 0 auto; padding: 20px;\">\r\n        <h2 style=\"color: #9b4dca;\">Actualización de su Pedido 📦</h2>\r\n        <p>Estimado/a <strong>{customer_name}</strong>,</p>\r\n        <p>Su pedido <strong>#{order_number}</strong> ha sido actualizado:</p>\r\n        \r\n        <div style=\"background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #4caf50;\">\r\n            <h3>Nuevo estado: <span style=\"color: #4caf50;\">{new_status}</span></h3>\r\n            <p style=\"margin: 10px 0 0 0;\">{status_message}</p>\r\n        </div>\r\n        \r\n        <p>Puede ver el progreso completo y detalles de su pedido en su panel de usuario.</p>\r\n        <p>Si tiene alguna pregunta, nuestro equipo está disponible para ayudarle.</p>\r\n        <p>Gracias por su preferencia ❤️</p>\r\n        <p><strong>Equipo HandHeldHearts</strong></p>\r\n    </div>\r\n</body>\r\n</html>', NULL, '[\"customer_name\", \"order_number\", \"new_status\", \"status_message\"]', 1, 'orders', '2025-06-01 17:33:38', '2025-06-01 17:33:38'),
(4, 'order_completed', 'Pedido Completado - Orden #{order_number}', '<!DOCTYPE html>\r\n<html>\r\n<head><meta charset=\"UTF-8\"><title>Pedido Completado</title></head>\r\n<body style=\"font-family: Arial, sans-serif; line-height: 1.6; color: #333;\">\r\n    <div style=\"max-width: 600px; margin: 0 auto; padding: 20px;\">\r\n        <h2 style=\"color: #4caf50;\">¡Pedido Completado! 🎉</h2>\r\n        <p>Estimado/a <strong>{customer_name}</strong>,</p>\r\n        <p>¡Excelentes noticias! Su pedido <strong>#{order_number}</strong> ha sido completado y está listo para el envío.</p>\r\n        \r\n        <div style=\"background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 20px 0;\">\r\n            <h3>Información de envío:</h3>\r\n            <p>Le contactaremos pronto con los detalles específicos de entrega y el código de seguimiento.</p>\r\n            <p><strong>Tiempo estimado de entrega:</strong> 3-5 días hábiles</p>\r\n        </div>\r\n        \r\n        <p>Nos emociona que pronto pueda disfrutar de su nueva figura artesanal premium.</p>\r\n        <p>Una vez reciba su pedido, nos encantaría conocer su experiencia y ver fotos de su figura.</p>\r\n        <p>¡Gracias por confiar en HandHeldHearts! 💜</p>\r\n        \r\n        <p><strong>Equipo HandHeldHearts</strong></p>\r\n    </div>\r\n</body>\r\n</html>', NULL, '[\"customer_name\", \"order_number\", \"estimated_delivery\"]', 1, 'orders', '2025-06-01 17:33:38', '2025-06-01 17:33:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `employee_commissions`
--

CREATE TABLE `employee_commissions` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `commission_percentage` decimal(5,2) NOT NULL DEFAULT 5.00,
  `commission_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  `calculated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `employee_commissions`
--

INSERT INTO `employee_commissions` (`id`, `employee_id`, `order_id`, `commission_percentage`, `commission_amount`, `status`, `calculated_at`, `paid_at`, `notes`) VALUES
(4, 24, 3, 5.00, 6750.00, 'pending', '2025-06-02 22:33:10', NULL, NULL),
(5, 24, 6, 5.00, 5175.00, 'pending', '2025-06-03 16:18:58', NULL, NULL),
(6, 39, 10, 5.00, 12000.00, 'pending', '2025-08-29 18:11:56', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `employee_ratings`
--

CREATE TABLE `employee_ratings` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `employee_sales_tracking`
--

CREATE TABLE `employee_sales_tracking` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `total_sales_assisted` int(11) DEFAULT 0,
  `successful_sales` int(11) DEFAULT 0,
  `pending_orders` int(11) DEFAULT 0,
  `customer_rating` decimal(3,2) DEFAULT 0.00,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `employee_sales_tracking`
--

INSERT INTO `employee_sales_tracking` (`id`, `employee_id`, `total_sales_assisted`, `successful_sales`, `pending_orders`, `customer_rating`, `last_updated`, `created_at`) VALUES
(8, 41, 0, 0, 0, 0.00, '2025-09-04 23:43:47', '2025-09-04 23:43:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `message_templates`
--

CREATE TABLE `message_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('verification','update','completion','support','custom') NOT NULL,
  `template` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `message_templates`
--

INSERT INTO `message_templates` (`id`, `name`, `category`, `template`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Verificación de Pago', 'verification', '¡Hola! Para continuar con tu pedido, necesitamos que verifiques el pago. ¿Podrías proporcionarnos el comprobante de transferencia o consignación?', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(2, 'Actualización General', 'update', 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel de cliente.', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(3, 'Pedido Completado', 'completion', '¡Excelente noticia! Tu pedido ha sido completado y está listo para el envío. Te contactaremos pronto con los detalles de entrega. ¡Gracias por confiar en HandHeldHearts!', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(4, 'Solicitar Aprobación de Diseño', 'verification', 'Hemos terminado la fase de diseño de tu figura. Te hemos enviado las imágenes para tu aprobación. Por favor revísalas y confírmanos si podemos continuar con la manufactura.', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(5, 'Inicio de Creación', 'update', 'Tu pedido ha entrado en la fase de creación. Estaremos trabajando en la manufactura de tu figura personalizada. Te mantendremos informado del progreso.', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(6, 'Envío Programado', 'update', 'Tu pedido está listo para el envío. Te enviaremos el número de tracking una vez sea despachado. El tiempo estimado de entrega es de 3-5 días hábiles.', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(7, 'Solicitar Información', 'support', 'Necesitamos información adicional para procesar tu pedido correctamente. ¿Podrías proporcionarnos los detalles que te hemos solicitado?', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34'),
(8, 'Agradecer Compra', 'completion', '¡Muchas gracias por tu compra! Esperamos que disfrutes mucho tu nueva figura. No olvides dejarnos una reseña para ayudar a otros clientes. 😊', 1, NULL, '2025-05-31 20:42:34', '2025-05-31 20:42:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error','low_stock','payment_review','review_request','order_assigned','new_message','payment_update','deadline_reminder','commission_update','system_alert') DEFAULT 'info',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `category` varchar(100) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `action_url` varchar(500) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(1, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(2, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(3, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(4, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(5, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(6, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(7, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(8, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(9, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(10, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(11, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(12, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(13, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(14, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(15, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(16, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(17, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(18, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(19, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(20, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(21, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:40', NULL),
(22, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(23, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:40', NULL),
(24, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:41', NULL),
(25, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:41', NULL),
(26, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:41', NULL),
(27, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:41', NULL),
(28, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:41', NULL),
(29, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:41', NULL),
(30, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:41', NULL),
(31, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(32, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(33, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(34, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(35, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(36, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(37, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(38, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(39, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(40, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(41, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(42, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(43, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(44, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(45, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(46, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(47, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(48, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(49, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(50, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(51, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:44', NULL),
(52, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(53, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(54, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:44', NULL),
(55, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(56, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(57, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(58, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(59, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(60, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(61, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(62, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(63, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(64, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(65, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(66, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(67, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(68, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(69, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:45', NULL),
(70, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(71, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(72, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:45', NULL),
(73, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:53', NULL),
(74, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:53', NULL),
(75, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:53', NULL),
(76, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:53', NULL),
(77, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:53', NULL),
(78, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:53', NULL),
(79, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(80, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(81, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(82, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(83, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(84, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(85, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(86, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(87, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(88, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(89, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(90, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(91, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(92, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(93, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(94, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(95, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(96, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(97, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(98, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(99, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:10:54', NULL),
(100, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(101, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(102, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:10:54', NULL),
(103, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(104, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(105, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(106, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(107, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(108, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(109, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(110, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(111, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(112, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(113, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(114, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:01', NULL),
(115, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:01', NULL),
(116, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(117, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(118, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(119, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(120, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(121, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(122, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(123, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(124, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(125, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(126, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(127, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(128, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(129, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:02', NULL),
(130, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(131, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(132, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:02', NULL),
(133, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(134, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(135, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(136, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(137, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(138, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(139, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(140, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(141, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(142, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(143, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(144, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:08', NULL),
(145, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(146, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(147, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:08', NULL),
(148, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(149, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(150, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(151, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(152, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(153, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(154, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(155, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(156, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(157, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(158, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(159, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(160, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(161, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(162, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(163, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(164, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(165, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(166, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(167, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(168, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(169, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(170, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(171, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:09', NULL),
(172, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(173, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(174, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:09', NULL),
(175, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(176, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(177, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(178, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(179, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(180, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(181, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(182, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(183, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(184, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(185, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(186, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(187, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(188, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(189, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:10', NULL),
(190, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(191, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(192, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:10', NULL),
(193, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(194, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(195, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(196, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(197, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(198, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(199, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(200, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(201, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:11', NULL),
(202, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(203, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(204, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:11', NULL),
(205, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(206, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(207, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(208, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(209, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(210, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(211, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(212, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(213, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(214, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(215, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(216, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(217, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(218, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(219, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(220, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(221, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(222, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(223, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(224, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(225, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:13', NULL),
(226, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(227, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(228, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:13', NULL),
(229, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:14', NULL),
(230, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:14', NULL),
(231, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:11:14', NULL),
(232, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:14', NULL),
(233, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:14', NULL),
(234, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:11:14', NULL),
(235, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(236, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(237, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(238, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(239, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(240, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(241, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(242, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(243, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(244, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(245, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(246, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(247, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(248, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(249, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(250, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(251, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(252, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:25', NULL),
(253, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(254, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(255, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:25', NULL),
(256, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:26', NULL),
(257, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:26', NULL),
(258, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:26', NULL),
(259, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:27', NULL),
(260, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:27', NULL),
(261, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:27', NULL),
(262, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:27', NULL),
(263, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:27', NULL),
(264, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:27', NULL),
(265, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(266, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(267, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(268, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(269, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(270, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(271, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(272, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(273, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(274, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(275, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(276, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(277, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(278, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(279, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:28', NULL),
(280, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(281, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(282, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:28', NULL),
(283, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:29', NULL),
(284, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:29', NULL),
(285, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:29', NULL),
(286, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:29', NULL),
(287, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:29', NULL),
(288, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(289, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(290, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(291, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(292, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(293, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(294, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(295, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(296, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(297, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(298, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(299, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(300, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(301, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(302, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(303, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:20:30', NULL),
(304, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(305, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(306, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:20:30', NULL),
(307, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:33', NULL),
(308, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:33', NULL),
(309, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:33', NULL),
(310, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:33', NULL),
(311, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:33', NULL),
(312, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:34', NULL),
(313, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(314, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(315, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(316, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:34', NULL),
(317, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:34', NULL),
(318, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:34', NULL),
(319, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(320, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(321, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:34', NULL),
(322, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(323, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(324, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(325, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(326, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(327, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(328, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(329, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(330, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(331, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(332, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(333, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:35', NULL),
(334, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(335, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(336, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:35', NULL),
(337, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(338, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(339, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(340, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(341, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(342, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(343, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(344, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(345, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(346, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(347, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(348, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(349, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(350, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(351, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(352, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(353, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(354, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(355, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(356, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(357, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:41', NULL),
(358, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(359, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(360, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:41', NULL),
(361, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:42', NULL),
(362, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:42', NULL),
(363, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:42', NULL),
(364, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:42', NULL),
(365, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:42', NULL),
(366, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:42', NULL),
(367, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(368, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(369, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(370, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(371, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(372, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(373, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(374, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(375, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(376, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(377, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(378, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(379, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(380, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(381, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:44', NULL),
(382, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(383, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(384, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:44', NULL),
(385, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(386, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(387, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(388, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(389, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(390, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(391, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(392, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(393, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(394, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(395, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(396, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(397, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(398, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(399, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(400, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(401, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(402, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(403, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(404, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(405, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(406, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(407, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(408, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:45', NULL),
(409, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:45', NULL),
(410, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:46', NULL),
(411, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:46', NULL),
(412, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:46', NULL),
(413, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:46', NULL),
(414, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:46', NULL),
(415, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(416, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(417, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(418, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(419, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(420, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(421, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(422, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(423, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(424, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(425, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(426, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(427, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(428, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(429, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(430, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(431, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(432, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(433, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(434, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(435, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:50', NULL),
(436, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(437, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(438, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:50', NULL),
(439, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:51', NULL),
(440, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:51', NULL),
(441, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:21:51', NULL),
(442, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:51', NULL),
(443, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:51', NULL),
(444, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:21:51', NULL),
(445, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(446, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(447, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(448, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(449, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(450, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(451, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(452, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(453, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(454, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(455, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(456, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(457, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(458, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(459, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:05', NULL),
(460, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(461, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(462, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:05', NULL),
(463, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:06', NULL),
(464, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:06', NULL),
(465, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:06', NULL),
(466, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:06', NULL),
(467, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:06', NULL),
(468, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:06', NULL),
(469, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(470, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(471, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(472, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(473, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(474, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(475, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(476, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(477, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:13', NULL),
(478, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(479, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(480, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:13', NULL),
(481, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(482, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(483, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(484, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(485, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(486, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(487, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(488, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(489, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:14', NULL),
(490, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(491, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(492, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:14', NULL),
(493, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(494, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(495, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(496, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(497, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(498, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(499, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(500, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(501, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(502, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(503, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(504, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(505, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(506, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(507, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(508, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(509, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(510, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:16', NULL),
(511, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(512, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:16', NULL),
(513, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:17', NULL),
(514, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(515, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(516, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(517, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:17', NULL),
(518, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:17', NULL),
(519, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:17', NULL),
(520, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(521, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(522, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:17', NULL),
(523, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(524, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(525, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(526, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(527, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(528, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(529, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(530, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(531, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(532, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(533, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(534, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(535, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(536, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(537, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:18', NULL),
(538, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(539, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(540, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:18', NULL),
(541, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(542, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(543, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(544, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(545, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(546, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(547, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(548, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(549, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(550, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(551, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(552, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:22', NULL),
(553, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(554, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:22', NULL),
(555, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:23', NULL),
(556, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(557, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(558, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(559, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:23', NULL),
(560, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:23', NULL),
(561, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:23', NULL),
(562, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(563, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(564, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:23', NULL),
(565, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(566, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(567, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(568, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(569, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(570, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(571, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(572, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(573, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(574, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(575, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(576, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:25', NULL),
(577, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(578, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(579, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:25', NULL),
(580, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(581, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(582, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(583, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:26', NULL),
(584, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:26', NULL),
(585, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:26', NULL),
(586, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(587, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(588, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:26', NULL),
(589, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(590, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(591, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(592, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(593, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(594, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(595, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(596, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(597, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(598, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(599, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(600, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(601, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(602, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(603, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:33', NULL),
(604, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(605, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(606, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:33', NULL),
(607, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:34', NULL),
(608, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:34', NULL),
(609, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:34', NULL),
(610, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:34', NULL),
(611, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:34', NULL),
(612, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:34', NULL),
(613, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:37', NULL),
(614, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:37', NULL),
(615, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:37', NULL),
(616, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:37', NULL),
(617, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:37', NULL),
(618, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:37', NULL),
(619, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(620, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(621, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(622, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(623, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(624, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(625, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(626, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(627, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(628, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(629, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(630, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(631, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(632, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(633, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:22:38', NULL),
(634, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(635, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(636, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:22:38', NULL),
(637, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(638, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(639, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(640, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(641, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(642, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(643, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(644, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(645, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(646, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(647, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(648, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(649, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(650, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(651, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(652, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(653, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(654, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(655, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(656, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(657, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:03', NULL),
(658, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(659, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(660, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:03', NULL),
(661, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(662, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(663, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(664, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(665, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(666, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(667, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(668, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(669, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(670, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(671, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(672, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(673, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(674, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(675, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:07', NULL),
(676, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(677, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(678, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:07', NULL),
(679, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(680, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(681, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(682, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(683, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(684, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(685, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(686, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(687, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:08', NULL),
(688, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(689, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(690, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:08', NULL),
(691, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(692, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(693, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(694, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(695, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(696, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(697, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(698, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(699, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(700, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(701, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(702, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(703, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(704, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(705, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:09', NULL),
(706, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(707, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(708, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:09', NULL),
(709, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:10', NULL),
(710, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:10', NULL),
(711, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:10', NULL),
(712, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:10', NULL),
(713, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:10', NULL),
(714, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:10', NULL),
(715, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(716, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(717, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(718, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(719, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(720, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(721, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(722, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(723, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(724, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(725, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(726, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(727, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(728, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(729, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:11', NULL),
(730, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(731, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(732, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:11', NULL),
(733, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:16', NULL),
(734, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:16', NULL),
(735, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:16', NULL),
(736, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:16', NULL),
(737, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:16', NULL),
(738, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:16', NULL),
(739, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:16', NULL),
(740, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(741, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(742, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(743, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(744, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(745, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(746, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(747, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(748, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(749, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(750, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(751, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(752, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(753, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:17', NULL),
(754, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(755, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(756, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:17', NULL),
(757, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:39', NULL),
(758, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:39', NULL),
(759, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:39', NULL),
(760, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:39', NULL),
(761, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:39', NULL),
(762, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:39', NULL),
(763, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(764, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(765, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(766, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(767, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(768, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(769, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(770, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(771, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(772, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(773, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(774, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(775, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(776, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(777, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:23:40', NULL),
(778, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(779, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(780, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:23:40', NULL),
(781, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(782, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(783, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(784, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(785, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(786, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(787, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(788, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(789, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(790, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(791, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(792, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(793, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(794, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(795, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(796, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(797, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(798, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(799, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(800, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(801, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:01', NULL),
(802, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(803, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(804, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:01', NULL),
(805, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(806, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(807, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(808, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(809, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(810, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(811, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(812, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(813, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:03', NULL),
(814, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(815, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(816, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:03', NULL),
(817, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(818, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(819, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(820, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(821, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(822, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(823, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(824, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(825, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:04', NULL),
(826, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(827, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(828, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:04', NULL),
(829, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:34', NULL),
(830, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:34', NULL),
(831, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:34', NULL),
(832, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:34', NULL),
(833, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:34', NULL),
(834, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:34', NULL),
(835, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(836, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(837, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(838, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(839, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(840, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(841, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(842, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(843, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(844, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(845, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(846, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(847, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(848, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(849, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:24:35', NULL),
(850, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(851, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(852, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:24:35', NULL),
(853, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:05', NULL),
(854, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:05', NULL),
(855, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:05', NULL),
(856, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:05', NULL),
(857, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:05', NULL),
(858, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:05', NULL),
(859, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(860, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(861, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(862, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(863, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(864, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(865, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(866, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(867, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(868, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(869, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(870, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(871, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(872, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(873, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:06', NULL),
(874, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(875, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(876, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:06', NULL),
(877, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:36', NULL),
(878, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:36', NULL),
(879, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:36', NULL),
(880, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:36', NULL),
(881, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:36', NULL),
(882, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:36', NULL),
(883, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(884, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(885, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(886, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(887, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(888, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(889, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(890, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(891, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(892, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(893, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(894, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(895, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(896, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(897, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:37', NULL),
(898, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(899, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(900, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:37', NULL),
(901, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(902, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(903, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(904, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(905, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(906, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(907, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(908, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(909, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(910, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(911, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(912, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:56', NULL),
(913, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(914, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(915, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:56', NULL),
(916, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(917, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(918, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(919, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:57', NULL),
(920, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:57', NULL),
(921, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:25:57', NULL),
(922, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(923, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(924, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:25:57', NULL),
(925, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(926, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(927, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(928, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(929, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(930, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(931, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(932, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(933, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(934, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(935, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(936, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(937, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(938, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(939, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:00', NULL),
(940, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(941, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:00', NULL),
(942, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:01', NULL),
(943, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:01', NULL),
(944, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:01', NULL),
(945, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:01', NULL),
(946, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:01', NULL),
(947, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:01', NULL),
(948, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:01', NULL),
(949, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:11', NULL),
(950, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:11', NULL),
(951, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:11', NULL),
(952, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:11', NULL),
(953, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:11', NULL),
(954, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:11', NULL),
(955, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(956, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(957, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(958, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(959, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(960, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(961, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(962, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(963, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(964, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(965, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(966, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(967, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(968, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(969, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(970, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(971, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(972, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(973, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(974, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(975, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:12', NULL),
(976, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(977, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(978, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:12', NULL),
(979, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(980, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(981, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(982, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(983, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(984, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(985, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(986, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(987, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(988, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(989, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(990, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(991, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(992, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(993, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:14', NULL),
(994, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(995, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:14', NULL),
(996, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(997, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(998, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(999, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1000, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1001, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1002, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1003, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1004, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1005, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1006, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1007, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1008, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1009, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1010, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1011, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1012, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1013, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1014, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1015, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1016, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1017, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1018, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1019, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1020, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1021, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1022, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1023, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:15', NULL),
(1024, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1025, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1026, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:15', NULL),
(1027, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1028, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1029, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1030, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1031, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1032, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1033, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1034, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1035, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:16', NULL),
(1036, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1037, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1038, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:16', NULL),
(1039, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1040, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1041, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1042, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1043, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1044, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1045, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1046, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(1047, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1048, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1049, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1050, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1051, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1052, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1053, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:17', NULL),
(1054, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1055, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1056, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:17', NULL),
(1057, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1058, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1059, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1060, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1061, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1062, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1063, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1064, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1065, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1066, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1067, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1068, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:23', NULL),
(1069, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1070, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1071, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:23', NULL),
(1072, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1073, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1074, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1075, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1076, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1077, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1078, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1079, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1080, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1081, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1082, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1083, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:24', NULL),
(1084, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1085, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1086, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:24', NULL),
(1087, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1088, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1089, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1090, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1091, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1092, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1093, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1094, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1095, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1096, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1097, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1098, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1099, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1100, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1101, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1102, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1103, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1104, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:29', NULL),
(1105, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:29', NULL),
(1106, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:30', NULL),
(1107, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:30', NULL),
(1108, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1109, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1110, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1111, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:30', NULL),
(1112, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:30', NULL),
(1113, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:30', NULL),
(1114, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1115, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1116, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:30', NULL),
(1117, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1118, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1119, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1120, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1121, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1122, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1123, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1124, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1125, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1126, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1127, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1128, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:31', NULL),
(1129, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1130, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1131, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:31', NULL),
(1132, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1133, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1134, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1135, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:32', NULL),
(1136, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:32', NULL),
(1137, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:32', NULL),
(1138, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1139, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1140, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:32', NULL),
(1141, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:36', NULL),
(1142, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:36', NULL),
(1143, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:36', NULL),
(1144, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:36', NULL),
(1145, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:36', NULL),
(1146, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:36', NULL),
(1147, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1148, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1149, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1150, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1151, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1152, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1153, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1154, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1155, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1156, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1157, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1158, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1159, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1160, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1161, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:37', NULL),
(1162, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1163, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1164, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:37', NULL),
(1165, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:38', NULL),
(1166, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:38', NULL),
(1167, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:38', NULL),
(1168, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:38', NULL),
(1169, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:38', NULL),
(1170, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:38', NULL),
(1171, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1172, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1173, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1174, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1175, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1176, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1177, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1178, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1179, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1180, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1181, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1182, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1183, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1184, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1185, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:39', NULL),
(1186, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1187, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1188, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:39', NULL),
(1189, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1190, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1191, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1192, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1193, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1194, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1195, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1196, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1197, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:40', NULL),
(1198, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1199, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1200, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:40', NULL),
(1201, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1202, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1203, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1204, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1205, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1206, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1207, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1208, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1209, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:41', NULL),
(1210, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1211, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1212, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:41', NULL),
(1213, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:47', NULL),
(1214, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:47', NULL),
(1215, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:47', NULL),
(1216, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:47', NULL),
(1217, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:47', NULL),
(1218, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:47', NULL),
(1219, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1220, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1221, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1222, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1223, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1224, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1225, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1226, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1227, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1228, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1229, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1230, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1231, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1232, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1233, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:48', NULL),
(1234, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1235, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1236, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:48', NULL),
(1237, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:49', NULL),
(1238, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:49', NULL),
(1239, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:49', NULL),
(1240, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:49', NULL),
(1241, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:49', NULL),
(1242, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1243, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1244, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1245, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1246, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1247, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1248, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1249, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1250, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1251, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1252, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1253, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1254, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1255, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(1256, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1257, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:26:50', NULL),
(1258, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1259, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1260, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:26:50', NULL),
(1261, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:20', NULL),
(1262, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:20', NULL),
(1263, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:20', NULL),
(1264, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:20', NULL),
(1265, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:20', NULL),
(1266, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:20', NULL),
(1267, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1268, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1269, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1270, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1271, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1272, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1273, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1274, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1275, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1276, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1277, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1278, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1279, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1280, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1281, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:21', NULL),
(1282, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1283, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1284, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:21', NULL),
(1285, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1286, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1287, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1288, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1289, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1290, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1291, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1292, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1293, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1294, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1295, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1296, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1297, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1298, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1299, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1300, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1301, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1302, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1303, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1304, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1305, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:27:52', NULL),
(1306, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1307, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:52', NULL),
(1308, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:27:53', NULL),
(1309, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1310, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1311, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1312, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1313, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1314, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1315, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1316, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1317, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1318, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1319, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1320, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1321, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1322, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1323, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:23', NULL),
(1324, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1325, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1326, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:23', NULL),
(1327, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:24', NULL),
(1328, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:24', NULL),
(1329, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:24', NULL),
(1330, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:24', NULL),
(1331, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:24', NULL),
(1332, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:24', NULL),
(1333, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1334, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1335, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1336, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1337, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1338, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1339, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1340, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1341, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:54', NULL),
(1342, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1343, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1344, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:54', NULL),
(1345, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1346, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1347, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1348, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1349, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1350, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1351, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1352, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1353, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:28:55', NULL),
(1354, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1355, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1356, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:28:55', NULL),
(1357, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1358, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1359, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1360, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1361, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1362, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1363, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1364, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1365, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1366, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1367, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1368, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1369, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1370, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1371, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:26', NULL),
(1372, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1373, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1374, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:26', NULL),
(1375, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:27', NULL),
(1376, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:27', NULL),
(1377, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:27', NULL),
(1378, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:27', NULL),
(1379, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:27', NULL),
(1380, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:27', NULL),
(1381, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1382, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1383, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1384, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1385, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1386, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1387, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1388, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1389, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1390, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1391, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1392, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1393, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1394, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1395, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:58', NULL),
(1396, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1397, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:58', NULL),
(1398, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:59', NULL),
(1399, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:59', NULL),
(1400, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:59', NULL),
(1401, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:29:59', NULL),
(1402, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:59', NULL),
(1403, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:59', NULL),
(1404, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:29:59', NULL),
(1405, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1406, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1407, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1408, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1409, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1410, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1411, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1412, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1413, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1414, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1415, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1416, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1417, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1418, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1419, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1420, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1421, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1422, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:30', NULL),
(1423, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1424, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1425, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:30:30', NULL),
(1426, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:31', NULL),
(1427, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:31', NULL),
(1428, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:30:31', NULL),
(1429, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1430, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1431, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1432, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1433, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1434, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1435, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1436, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1437, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1438, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1439, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1440, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1441, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1442, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1443, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:02', NULL),
(1444, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1445, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1446, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:02', NULL),
(1447, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:03', NULL),
(1448, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:03', NULL),
(1449, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:03', NULL),
(1450, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:03', NULL),
(1451, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:03', NULL),
(1452, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:03', NULL),
(1453, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1454, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1455, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1456, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1457, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1458, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1459, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1460, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1461, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1462, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1463, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1464, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL);
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `priority`, `category`, `is_read`, `action_url`, `metadata`, `created_at`, `read_at`) VALUES
(1465, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1466, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1467, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1468, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1469, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1470, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1471, 1, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1472, 9, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1473, 40, 'Productos con Stock Bajo', 'Hay 5 producto(s) con stock bajo o agotado que requieren atención', 'warning', 'medium', NULL, 0, 'index.php?controller=admin&action=manageCatalog&filter=low_stock', NULL, '2025-09-08 23:31:34', NULL),
(1474, 1, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1475, 9, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL),
(1476, 40, 'Pagos Pendientes de Revisión', 'Hay 1 comprobante(s) de pago pendiente(s) de verificación', 'info', 'medium', NULL, 0, 'index.php?controller=admin&action=salesReport&filter=pending_payments', NULL, '2025-09-08 23:31:34', NULL);

--
-- Disparadores `notifications`
--
DELIMITER $$
CREATE TRIGGER `tr_notification_created_adapted` AFTER INSERT ON `notifications` FOR EACH ROW BEGIN
    INSERT INTO `notification_logs` (
        `notification_id`, 
        `user_id`, 
        `type`, 
        `channel`, 
        `status`, 
        `metadata`
    ) VALUES (
        NEW.id, 
        NEW.user_id, 
        NEW.type, 
        'system', 
        'sent',
        JSON_OBJECT('priority', NEW.priority, 'category', NEW.category)
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_notification_read_adapted` AFTER UPDATE ON `notifications` FOR EACH ROW BEGIN
    IF OLD.is_read = 0 AND NEW.is_read = 1 THEN
        UPDATE `notification_logs` 
        SET `status` = 'read', `sent_at` = NEW.read_at
        WHERE `notification_id` = NEW.id AND `status` = 'sent';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` int(11) NOT NULL,
  `notification_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `channel` enum('system','email','push','sms') NOT NULL DEFAULT 'system',
  `status` enum('pending','sent','failed','read') NOT NULL DEFAULT 'pending',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `error_message` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notification_logs`
--

INSERT INTO `notification_logs` (`id`, `notification_id`, `user_id`, `type`, `channel`, `status`, `metadata`, `error_message`, `sent_at`, `created_at`) VALUES
(1, 1, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(2, 2, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(3, 3, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(4, 4, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(5, 5, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(6, 6, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(7, 7, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(8, 8, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(9, 9, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(10, 10, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(11, 11, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(12, 12, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(13, 13, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(14, 14, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(15, 15, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(16, 16, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(17, 17, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(18, 18, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(19, 19, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(20, 20, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(21, 21, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(22, 22, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(23, 23, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:40'),
(24, 24, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(25, 25, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(26, 26, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(27, 27, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(28, 28, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(29, 29, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(30, 30, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:41'),
(31, 31, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(32, 32, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(33, 33, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(34, 34, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(35, 35, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(36, 36, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(37, 37, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(38, 38, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(39, 39, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(40, 40, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(41, 41, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(42, 42, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(43, 43, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(44, 44, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(45, 45, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(46, 46, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(47, 47, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(48, 48, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(49, 49, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(50, 50, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(51, 51, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(52, 52, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(53, 53, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(54, 54, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:44'),
(55, 55, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(56, 56, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(57, 57, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(58, 58, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(59, 59, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(60, 60, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(61, 61, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(62, 62, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(63, 63, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(64, 64, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(65, 65, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(66, 66, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(67, 67, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(68, 68, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(69, 69, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(70, 70, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(71, 71, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(72, 72, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:45'),
(73, 73, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(74, 74, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(75, 75, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(76, 76, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(77, 77, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(78, 78, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:53'),
(79, 79, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(80, 80, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(81, 81, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(82, 82, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(83, 83, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(84, 84, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(85, 85, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(86, 86, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(87, 87, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(88, 88, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(89, 89, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(90, 90, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(91, 91, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(92, 92, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(93, 93, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(94, 94, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(95, 95, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(96, 96, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(97, 97, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(98, 98, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(99, 99, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(100, 100, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(101, 101, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(102, 102, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:10:54'),
(103, 103, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(104, 104, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(105, 105, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(106, 106, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(107, 107, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(108, 108, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(109, 109, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(110, 110, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(111, 111, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(112, 112, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(113, 113, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(114, 114, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(115, 115, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:01'),
(116, 116, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(117, 117, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(118, 118, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(119, 119, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(120, 120, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(121, 121, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(122, 122, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(123, 123, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(124, 124, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(125, 125, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(126, 126, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(127, 127, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(128, 128, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(129, 129, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(130, 130, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(131, 131, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(132, 132, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:02'),
(133, 133, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(134, 134, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(135, 135, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(136, 136, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(137, 137, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(138, 138, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(139, 139, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(140, 140, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(141, 141, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(142, 142, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(143, 143, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(144, 144, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(145, 145, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(146, 146, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(147, 147, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:08'),
(148, 148, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(149, 149, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(150, 150, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(151, 151, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(152, 152, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(153, 153, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(154, 154, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(155, 155, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(156, 156, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(157, 157, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(158, 158, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(159, 159, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(160, 160, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(161, 161, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(162, 162, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(163, 163, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(164, 164, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(165, 165, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(166, 166, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(167, 167, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(168, 168, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(169, 169, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(170, 170, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(171, 171, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(172, 172, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(173, 173, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(174, 174, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:09'),
(175, 175, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(176, 176, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(177, 177, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(178, 178, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(179, 179, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(180, 180, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(181, 181, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(182, 182, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(183, 183, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(184, 184, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(185, 185, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(186, 186, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(187, 187, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(188, 188, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(189, 189, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(190, 190, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(191, 191, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(192, 192, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:10'),
(193, 193, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(194, 194, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(195, 195, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(196, 196, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(197, 197, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(198, 198, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(199, 199, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(200, 200, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(201, 201, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(202, 202, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(203, 203, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(204, 204, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:11'),
(205, 205, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(206, 206, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(207, 207, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(208, 208, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(209, 209, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(210, 210, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(211, 211, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(212, 212, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(213, 213, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(214, 214, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(215, 215, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(216, 216, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(217, 217, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(218, 218, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(219, 219, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(220, 220, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(221, 221, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(222, 222, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(223, 223, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(224, 224, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(225, 225, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(226, 226, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(227, 227, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(228, 228, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:13'),
(229, 229, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(230, 230, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(231, 231, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(232, 232, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(233, 233, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(234, 234, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:11:14'),
(235, 235, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(236, 236, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(237, 237, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(238, 238, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(239, 239, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(240, 240, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(241, 241, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(242, 242, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(243, 243, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(244, 244, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(245, 245, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(246, 246, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(247, 247, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(248, 248, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(249, 249, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(250, 250, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(251, 251, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(252, 252, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(253, 253, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(254, 254, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(255, 255, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:25'),
(256, 256, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:26'),
(257, 257, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:26'),
(258, 258, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:26'),
(259, 259, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(260, 260, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(261, 261, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(262, 262, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(263, 263, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(264, 264, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:27'),
(265, 265, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(266, 266, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(267, 267, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(268, 268, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(269, 269, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(270, 270, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(271, 271, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(272, 272, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(273, 273, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(274, 274, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(275, 275, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(276, 276, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(277, 277, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(278, 278, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(279, 279, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(280, 280, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(281, 281, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(282, 282, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:28'),
(283, 283, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:29'),
(284, 284, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:29'),
(285, 285, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:29'),
(286, 286, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:29'),
(287, 287, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:29'),
(288, 288, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(289, 289, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(290, 290, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(291, 291, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(292, 292, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(293, 293, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(294, 294, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(295, 295, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(296, 296, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(297, 297, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(298, 298, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(299, 299, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(300, 300, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(301, 301, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(302, 302, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(303, 303, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(304, 304, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(305, 305, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(306, 306, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:20:30'),
(307, 307, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:33'),
(308, 308, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:33'),
(309, 309, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:33'),
(310, 310, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:33'),
(311, 311, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:33'),
(312, 312, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(313, 313, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(314, 314, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(315, 315, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(316, 316, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(317, 317, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(318, 318, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(319, 319, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(320, 320, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(321, 321, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:34'),
(322, 322, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(323, 323, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(324, 324, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(325, 325, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(326, 326, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(327, 327, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(328, 328, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(329, 329, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(330, 330, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(331, 331, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(332, 332, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(333, 333, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(334, 334, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(335, 335, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(336, 336, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:35'),
(337, 337, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(338, 338, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(339, 339, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(340, 340, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(341, 341, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(342, 342, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(343, 343, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(344, 344, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(345, 345, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(346, 346, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(347, 347, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(348, 348, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(349, 349, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(350, 350, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(351, 351, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(352, 352, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(353, 353, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(354, 354, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(355, 355, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(356, 356, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(357, 357, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(358, 358, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(359, 359, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(360, 360, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:41'),
(361, 361, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(362, 362, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(363, 363, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(364, 364, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(365, 365, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(366, 366, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:42'),
(367, 367, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(368, 368, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(369, 369, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(370, 370, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(371, 371, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(372, 372, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(373, 373, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(374, 374, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(375, 375, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(376, 376, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(377, 377, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(378, 378, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(379, 379, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(380, 380, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(381, 381, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(382, 382, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(383, 383, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(384, 384, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:44'),
(385, 385, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(386, 386, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(387, 387, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(388, 388, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(389, 389, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(390, 390, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(391, 391, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(392, 392, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(393, 393, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(394, 394, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(395, 395, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(396, 396, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(397, 397, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45');
INSERT INTO `notification_logs` (`id`, `notification_id`, `user_id`, `type`, `channel`, `status`, `metadata`, `error_message`, `sent_at`, `created_at`) VALUES
(398, 398, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(399, 399, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(400, 400, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(401, 401, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(402, 402, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(403, 403, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(404, 404, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(405, 405, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(406, 406, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(407, 407, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(408, 408, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(409, 409, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:45'),
(410, 410, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:46'),
(411, 411, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:46'),
(412, 412, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:46'),
(413, 413, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:46'),
(414, 414, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:46'),
(415, 415, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(416, 416, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(417, 417, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(418, 418, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(419, 419, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(420, 420, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(421, 421, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(422, 422, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(423, 423, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(424, 424, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(425, 425, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(426, 426, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(427, 427, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(428, 428, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(429, 429, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(430, 430, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(431, 431, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(432, 432, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(433, 433, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(434, 434, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(435, 435, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(436, 436, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(437, 437, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(438, 438, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:50'),
(439, 439, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(440, 440, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(441, 441, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(442, 442, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(443, 443, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(444, 444, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:21:51'),
(445, 445, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(446, 446, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(447, 447, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(448, 448, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(449, 449, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(450, 450, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(451, 451, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(452, 452, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(453, 453, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(454, 454, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(455, 455, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(456, 456, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(457, 457, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(458, 458, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(459, 459, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(460, 460, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(461, 461, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(462, 462, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:05'),
(463, 463, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(464, 464, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(465, 465, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(466, 466, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(467, 467, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(468, 468, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:06'),
(469, 469, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(470, 470, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(471, 471, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(472, 472, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(473, 473, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(474, 474, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(475, 475, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(476, 476, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(477, 477, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(478, 478, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(479, 479, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(480, 480, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:13'),
(481, 481, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(482, 482, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(483, 483, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(484, 484, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(485, 485, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(486, 486, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(487, 487, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(488, 488, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(489, 489, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(490, 490, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(491, 491, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(492, 492, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:14'),
(493, 493, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(494, 494, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(495, 495, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(496, 496, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(497, 497, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(498, 498, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(499, 499, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(500, 500, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(501, 501, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(502, 502, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(503, 503, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(504, 504, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(505, 505, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(506, 506, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(507, 507, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(508, 508, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(509, 509, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(510, 510, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(511, 511, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(512, 512, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:16'),
(513, 513, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(514, 514, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(515, 515, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(516, 516, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(517, 517, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(518, 518, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(519, 519, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(520, 520, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(521, 521, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(522, 522, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:17'),
(523, 523, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(524, 524, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(525, 525, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(526, 526, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(527, 527, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(528, 528, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(529, 529, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(530, 530, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(531, 531, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(532, 532, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(533, 533, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(534, 534, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(535, 535, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(536, 536, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(537, 537, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(538, 538, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(539, 539, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(540, 540, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:18'),
(541, 541, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(542, 542, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(543, 543, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(544, 544, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(545, 545, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(546, 546, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(547, 547, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(548, 548, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(549, 549, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(550, 550, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(551, 551, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(552, 552, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(553, 553, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(554, 554, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:22'),
(555, 555, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(556, 556, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(557, 557, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(558, 558, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(559, 559, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(560, 560, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(561, 561, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(562, 562, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(563, 563, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(564, 564, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:23'),
(565, 565, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(566, 566, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(567, 567, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(568, 568, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(569, 569, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(570, 570, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(571, 571, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(572, 572, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(573, 573, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(574, 574, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(575, 575, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(576, 576, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(577, 577, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(578, 578, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(579, 579, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:25'),
(580, 580, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(581, 581, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(582, 582, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(583, 583, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(584, 584, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(585, 585, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(586, 586, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(587, 587, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(588, 588, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:26'),
(589, 589, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(590, 590, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(591, 591, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(592, 592, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(593, 593, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(594, 594, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(595, 595, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(596, 596, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(597, 597, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(598, 598, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(599, 599, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(600, 600, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(601, 601, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(602, 602, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(603, 603, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(604, 604, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(605, 605, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(606, 606, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:33'),
(607, 607, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(608, 608, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(609, 609, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(610, 610, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(611, 611, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(612, 612, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:34'),
(613, 613, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(614, 614, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(615, 615, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(616, 616, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(617, 617, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(618, 618, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:37'),
(619, 619, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(620, 620, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(621, 621, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(622, 622, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(623, 623, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(624, 624, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(625, 625, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(626, 626, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(627, 627, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(628, 628, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(629, 629, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(630, 630, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(631, 631, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(632, 632, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(633, 633, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(634, 634, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(635, 635, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(636, 636, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:22:38'),
(637, 637, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(638, 638, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(639, 639, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(640, 640, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(641, 641, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(642, 642, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(643, 643, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(644, 644, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(645, 645, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(646, 646, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(647, 647, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(648, 648, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(649, 649, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(650, 650, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(651, 651, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(652, 652, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(653, 653, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(654, 654, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(655, 655, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(656, 656, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(657, 657, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(658, 658, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(659, 659, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(660, 660, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:03'),
(661, 661, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(662, 662, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(663, 663, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(664, 664, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(665, 665, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(666, 666, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(667, 667, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(668, 668, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(669, 669, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(670, 670, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(671, 671, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(672, 672, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(673, 673, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(674, 674, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(675, 675, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(676, 676, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(677, 677, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(678, 678, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:07'),
(679, 679, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(680, 680, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(681, 681, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(682, 682, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(683, 683, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(684, 684, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(685, 685, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(686, 686, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(687, 687, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(688, 688, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(689, 689, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(690, 690, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:08'),
(691, 691, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(692, 692, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(693, 693, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(694, 694, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(695, 695, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(696, 696, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(697, 697, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(698, 698, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(699, 699, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(700, 700, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(701, 701, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(702, 702, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(703, 703, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(704, 704, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(705, 705, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(706, 706, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(707, 707, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(708, 708, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:09'),
(709, 709, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(710, 710, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(711, 711, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(712, 712, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(713, 713, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(714, 714, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:10'),
(715, 715, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(716, 716, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(717, 717, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(718, 718, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(719, 719, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(720, 720, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(721, 721, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(722, 722, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(723, 723, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(724, 724, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(725, 725, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(726, 726, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(727, 727, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(728, 728, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(729, 729, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(730, 730, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(731, 731, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(732, 732, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:11'),
(733, 733, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(734, 734, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(735, 735, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(736, 736, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(737, 737, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(738, 738, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(739, 739, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:16'),
(740, 740, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(741, 741, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(742, 742, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(743, 743, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(744, 744, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(745, 745, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(746, 746, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(747, 747, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(748, 748, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(749, 749, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(750, 750, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(751, 751, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(752, 752, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(753, 753, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(754, 754, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(755, 755, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(756, 756, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:17'),
(757, 757, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(758, 758, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(759, 759, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(760, 760, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(761, 761, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(762, 762, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:39'),
(763, 763, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(764, 764, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(765, 765, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(766, 766, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(767, 767, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(768, 768, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(769, 769, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(770, 770, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(771, 771, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(772, 772, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(773, 773, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(774, 774, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(775, 775, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(776, 776, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(777, 777, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(778, 778, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(779, 779, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(780, 780, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:23:40'),
(781, 781, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(782, 782, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(783, 783, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(784, 784, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(785, 785, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(786, 786, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(787, 787, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(788, 788, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(789, 789, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(790, 790, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(791, 791, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(792, 792, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(793, 793, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01');
INSERT INTO `notification_logs` (`id`, `notification_id`, `user_id`, `type`, `channel`, `status`, `metadata`, `error_message`, `sent_at`, `created_at`) VALUES
(794, 794, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(795, 795, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(796, 796, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(797, 797, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(798, 798, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(799, 799, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(800, 800, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(801, 801, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(802, 802, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(803, 803, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(804, 804, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:01'),
(805, 805, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(806, 806, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(807, 807, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(808, 808, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(809, 809, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(810, 810, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(811, 811, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(812, 812, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(813, 813, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(814, 814, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(815, 815, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(816, 816, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:03'),
(817, 817, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(818, 818, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(819, 819, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(820, 820, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(821, 821, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(822, 822, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(823, 823, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(824, 824, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(825, 825, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(826, 826, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(827, 827, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(828, 828, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:04'),
(829, 829, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(830, 830, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(831, 831, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(832, 832, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(833, 833, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(834, 834, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:34'),
(835, 835, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(836, 836, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(837, 837, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(838, 838, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(839, 839, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(840, 840, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(841, 841, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(842, 842, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(843, 843, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(844, 844, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(845, 845, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(846, 846, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(847, 847, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(848, 848, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(849, 849, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(850, 850, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(851, 851, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(852, 852, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:24:35'),
(853, 853, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(854, 854, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(855, 855, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(856, 856, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(857, 857, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(858, 858, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:05'),
(859, 859, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(860, 860, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(861, 861, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(862, 862, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(863, 863, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(864, 864, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(865, 865, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(866, 866, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(867, 867, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(868, 868, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(869, 869, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(870, 870, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(871, 871, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(872, 872, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(873, 873, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(874, 874, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(875, 875, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(876, 876, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:06'),
(877, 877, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(878, 878, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(879, 879, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(880, 880, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(881, 881, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(882, 882, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:36'),
(883, 883, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(884, 884, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(885, 885, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(886, 886, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(887, 887, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(888, 888, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(889, 889, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(890, 890, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(891, 891, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(892, 892, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(893, 893, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(894, 894, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(895, 895, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(896, 896, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(897, 897, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(898, 898, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(899, 899, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(900, 900, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:37'),
(901, 901, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(902, 902, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(903, 903, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(904, 904, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(905, 905, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(906, 906, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(907, 907, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(908, 908, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(909, 909, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(910, 910, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(911, 911, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(912, 912, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(913, 913, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(914, 914, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(915, 915, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:56'),
(916, 916, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(917, 917, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(918, 918, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(919, 919, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(920, 920, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(921, 921, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(922, 922, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(923, 923, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(924, 924, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:25:57'),
(925, 925, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(926, 926, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(927, 927, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(928, 928, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(929, 929, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(930, 930, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(931, 931, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(932, 932, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(933, 933, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(934, 934, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(935, 935, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(936, 936, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(937, 937, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(938, 938, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(939, 939, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(940, 940, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(941, 941, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:00'),
(942, 942, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(943, 943, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(944, 944, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(945, 945, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(946, 946, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(947, 947, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(948, 948, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:01'),
(949, 949, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(950, 950, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(951, 951, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(952, 952, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(953, 953, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(954, 954, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:11'),
(955, 955, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(956, 956, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(957, 957, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(958, 958, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(959, 959, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(960, 960, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(961, 961, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(962, 962, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(963, 963, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(964, 964, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(965, 965, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(966, 966, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(967, 967, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(968, 968, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(969, 969, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(970, 970, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(971, 971, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(972, 972, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(973, 973, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(974, 974, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(975, 975, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(976, 976, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(977, 977, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(978, 978, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:12'),
(979, 979, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(980, 980, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(981, 981, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(982, 982, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(983, 983, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(984, 984, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(985, 985, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(986, 986, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(987, 987, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(988, 988, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(989, 989, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(990, 990, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(991, 991, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(992, 992, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(993, 993, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(994, 994, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(995, 995, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:14'),
(996, 996, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(997, 997, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(998, 998, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(999, 999, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1000, 1000, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1001, 1001, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1002, 1002, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1003, 1003, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1004, 1004, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1005, 1005, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1006, 1006, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1007, 1007, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1008, 1008, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1009, 1009, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1010, 1010, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1011, 1011, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1012, 1012, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1013, 1013, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1014, 1014, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1015, 1015, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1016, 1016, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1017, 1017, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1018, 1018, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1019, 1019, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1020, 1020, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1021, 1021, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1022, 1022, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1023, 1023, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1024, 1024, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1025, 1025, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1026, 1026, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:15'),
(1027, 1027, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1028, 1028, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1029, 1029, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1030, 1030, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1031, 1031, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1032, 1032, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1033, 1033, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1034, 1034, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1035, 1035, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1036, 1036, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1037, 1037, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1038, 1038, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:16'),
(1039, 1039, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1040, 1040, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1041, 1041, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1042, 1042, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1043, 1043, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1044, 1044, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1045, 1045, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1046, 1046, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1047, 1047, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1048, 1048, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1049, 1049, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1050, 1050, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1051, 1051, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1052, 1052, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1053, 1053, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1054, 1054, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1055, 1055, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1056, 1056, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:17'),
(1057, 1057, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1058, 1058, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1059, 1059, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1060, 1060, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1061, 1061, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1062, 1062, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1063, 1063, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1064, 1064, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1065, 1065, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1066, 1066, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1067, 1067, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1068, 1068, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1069, 1069, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1070, 1070, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1071, 1071, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:23'),
(1072, 1072, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1073, 1073, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1074, 1074, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1075, 1075, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1076, 1076, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1077, 1077, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1078, 1078, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1079, 1079, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1080, 1080, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1081, 1081, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1082, 1082, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1083, 1083, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1084, 1084, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1085, 1085, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1086, 1086, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:24'),
(1087, 1087, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1088, 1088, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1089, 1089, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1090, 1090, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1091, 1091, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1092, 1092, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1093, 1093, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1094, 1094, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1095, 1095, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1096, 1096, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1097, 1097, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1098, 1098, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1099, 1099, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1100, 1100, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1101, 1101, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1102, 1102, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1103, 1103, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1104, 1104, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1105, 1105, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:29'),
(1106, 1106, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1107, 1107, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1108, 1108, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1109, 1109, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1110, 1110, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1111, 1111, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1112, 1112, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1113, 1113, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1114, 1114, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1115, 1115, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1116, 1116, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:30'),
(1117, 1117, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1118, 1118, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1119, 1119, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1120, 1120, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1121, 1121, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1122, 1122, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1123, 1123, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1124, 1124, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1125, 1125, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1126, 1126, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1127, 1127, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1128, 1128, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1129, 1129, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1130, 1130, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1131, 1131, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:31'),
(1132, 1132, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1133, 1133, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1134, 1134, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1135, 1135, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1136, 1136, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1137, 1137, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1138, 1138, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1139, 1139, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1140, 1140, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:32'),
(1141, 1141, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1142, 1142, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1143, 1143, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1144, 1144, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1145, 1145, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1146, 1146, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:36'),
(1147, 1147, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1148, 1148, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1149, 1149, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1150, 1150, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1151, 1151, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1152, 1152, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1153, 1153, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1154, 1154, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1155, 1155, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1156, 1156, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1157, 1157, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1158, 1158, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1159, 1159, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1160, 1160, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1161, 1161, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1162, 1162, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1163, 1163, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1164, 1164, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:37'),
(1165, 1165, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1166, 1166, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1167, 1167, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1168, 1168, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1169, 1169, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1170, 1170, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:38'),
(1171, 1171, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1172, 1172, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1173, 1173, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1174, 1174, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1175, 1175, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1176, 1176, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1177, 1177, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1178, 1178, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1179, 1179, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1180, 1180, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1181, 1181, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1182, 1182, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1183, 1183, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1184, 1184, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1185, 1185, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1186, 1186, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39');
INSERT INTO `notification_logs` (`id`, `notification_id`, `user_id`, `type`, `channel`, `status`, `metadata`, `error_message`, `sent_at`, `created_at`) VALUES
(1187, 1187, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1188, 1188, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:39'),
(1189, 1189, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1190, 1190, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1191, 1191, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1192, 1192, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1193, 1193, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1194, 1194, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1195, 1195, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1196, 1196, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1197, 1197, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1198, 1198, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1199, 1199, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1200, 1200, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:40'),
(1201, 1201, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1202, 1202, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1203, 1203, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1204, 1204, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1205, 1205, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1206, 1206, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1207, 1207, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1208, 1208, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1209, 1209, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1210, 1210, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1211, 1211, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1212, 1212, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:41'),
(1213, 1213, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1214, 1214, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1215, 1215, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1216, 1216, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1217, 1217, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1218, 1218, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:47'),
(1219, 1219, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1220, 1220, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1221, 1221, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1222, 1222, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1223, 1223, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1224, 1224, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1225, 1225, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1226, 1226, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1227, 1227, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1228, 1228, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1229, 1229, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1230, 1230, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1231, 1231, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1232, 1232, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1233, 1233, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1234, 1234, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1235, 1235, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1236, 1236, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:48'),
(1237, 1237, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:49'),
(1238, 1238, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:49'),
(1239, 1239, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:49'),
(1240, 1240, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:49'),
(1241, 1241, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:49'),
(1242, 1242, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1243, 1243, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1244, 1244, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1245, 1245, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1246, 1246, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1247, 1247, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1248, 1248, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1249, 1249, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1250, 1250, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1251, 1251, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1252, 1252, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1253, 1253, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1254, 1254, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1255, 1255, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1256, 1256, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1257, 1257, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1258, 1258, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1259, 1259, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1260, 1260, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:26:50'),
(1261, 1261, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1262, 1262, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1263, 1263, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1264, 1264, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1265, 1265, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1266, 1266, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:20'),
(1267, 1267, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1268, 1268, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1269, 1269, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1270, 1270, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1271, 1271, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1272, 1272, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1273, 1273, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1274, 1274, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1275, 1275, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1276, 1276, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1277, 1277, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1278, 1278, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1279, 1279, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1280, 1280, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1281, 1281, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1282, 1282, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1283, 1283, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1284, 1284, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:21'),
(1285, 1285, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1286, 1286, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1287, 1287, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1288, 1288, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1289, 1289, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1290, 1290, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1291, 1291, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1292, 1292, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1293, 1293, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1294, 1294, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1295, 1295, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1296, 1296, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1297, 1297, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1298, 1298, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1299, 1299, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1300, 1300, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1301, 1301, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1302, 1302, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1303, 1303, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1304, 1304, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1305, 1305, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1306, 1306, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1307, 1307, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:52'),
(1308, 1308, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:27:53'),
(1309, 1309, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1310, 1310, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1311, 1311, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1312, 1312, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1313, 1313, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1314, 1314, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1315, 1315, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1316, 1316, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1317, 1317, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1318, 1318, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1319, 1319, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1320, 1320, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1321, 1321, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1322, 1322, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1323, 1323, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1324, 1324, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1325, 1325, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1326, 1326, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:23'),
(1327, 1327, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1328, 1328, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1329, 1329, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1330, 1330, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1331, 1331, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1332, 1332, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:24'),
(1333, 1333, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1334, 1334, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1335, 1335, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1336, 1336, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1337, 1337, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1338, 1338, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1339, 1339, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1340, 1340, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1341, 1341, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1342, 1342, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1343, 1343, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1344, 1344, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:54'),
(1345, 1345, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1346, 1346, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1347, 1347, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1348, 1348, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1349, 1349, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1350, 1350, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1351, 1351, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1352, 1352, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1353, 1353, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1354, 1354, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1355, 1355, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1356, 1356, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:28:55'),
(1357, 1357, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1358, 1358, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1359, 1359, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1360, 1360, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1361, 1361, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1362, 1362, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1363, 1363, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1364, 1364, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1365, 1365, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1366, 1366, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1367, 1367, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1368, 1368, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1369, 1369, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1370, 1370, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1371, 1371, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1372, 1372, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1373, 1373, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1374, 1374, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:26'),
(1375, 1375, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1376, 1376, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1377, 1377, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1378, 1378, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1379, 1379, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1380, 1380, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:27'),
(1381, 1381, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1382, 1382, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1383, 1383, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1384, 1384, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1385, 1385, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1386, 1386, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1387, 1387, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1388, 1388, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1389, 1389, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1390, 1390, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1391, 1391, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1392, 1392, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1393, 1393, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1394, 1394, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1395, 1395, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1396, 1396, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1397, 1397, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:58'),
(1398, 1398, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1399, 1399, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1400, 1400, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1401, 1401, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1402, 1402, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1403, 1403, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1404, 1404, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:29:59'),
(1405, 1405, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1406, 1406, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1407, 1407, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1408, 1408, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1409, 1409, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1410, 1410, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1411, 1411, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1412, 1412, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1413, 1413, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1414, 1414, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1415, 1415, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1416, 1416, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1417, 1417, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1418, 1418, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1419, 1419, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1420, 1420, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1421, 1421, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1422, 1422, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1423, 1423, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1424, 1424, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1425, 1425, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:30'),
(1426, 1426, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:31'),
(1427, 1427, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:31'),
(1428, 1428, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:30:31'),
(1429, 1429, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1430, 1430, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1431, 1431, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1432, 1432, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1433, 1433, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1434, 1434, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1435, 1435, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1436, 1436, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1437, 1437, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1438, 1438, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1439, 1439, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1440, 1440, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1441, 1441, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1442, 1442, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1443, 1443, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1444, 1444, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1445, 1445, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1446, 1446, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:02'),
(1447, 1447, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1448, 1448, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1449, 1449, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1450, 1450, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1451, 1451, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1452, 1452, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:03'),
(1453, 1453, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1454, 1454, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1455, 1455, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1456, 1456, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1457, 1457, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1458, 1458, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1459, 1459, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1460, 1460, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1461, 1461, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1462, 1462, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1463, 1463, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1464, 1464, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1465, 1465, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1466, 1466, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1467, 1467, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1468, 1468, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1469, 1469, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1470, 1470, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1471, 1471, 1, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1472, 1472, 9, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1473, 1473, 40, 'warning', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1474, 1474, 1, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1475, 1475, 9, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34'),
(1476, 1476, 40, 'info', 'system', 'sent', '{\"priority\": \"medium\", \"category\": null}', NULL, NULL, '2025-09-08 23:31:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notification_settings`
--

CREATE TABLE `notification_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) DEFAULT 'general',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notification_settings`
--

INSERT INTO `notification_settings` (`id`, `setting_key`, `setting_value`, `description`, `category`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'notification_system_enabled', '1', 'Habilitar sistema de notificaciones', 'system', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(2, 'auto_check_interval', '300', 'Intervalo de verificación automática en segundos', 'system', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(3, 'max_notifications_per_user', '1000', 'Máximo número de notificaciones por usuario', 'limits', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(4, 'notification_retention_days', '30', 'Días para mantener notificaciones leídas', 'cleanup', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(5, 'email_notifications_enabled', '1', 'Habilitar notificaciones por email', 'email', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(6, 'low_stock_threshold_check', '1', 'Verificar productos con stock bajo', 'inventory', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(7, 'payment_review_check', '1', 'Verificar pagos pendientes de revisión', 'payments', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(8, 'review_request_check', '1', 'Verificar solicitudes de reseñas', 'reviews', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(9, 'real_time_notifications', '1', 'Notificaciones en tiempo real (SSE)', 'realtime', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(10, 'notification_sound_enabled', '1', 'Sonidos de notificación habilitados', 'ui', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notification_templates`
--

CREATE TABLE `notification_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title_template` varchar(255) NOT NULL,
  `message_template` text NOT NULL,
  `variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`variables`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `name`, `type`, `title_template`, `message_template`, `variables`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'low_stock_alert', 'low_stock', 'Stock Bajo: {product_name}', 'El producto \"{product_name}\" tiene stock bajo ({current_stock} unidades). Stock mínimo: {min_stock}', '[\"product_name\", \"current_stock\", \"min_stock\", \"product_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(2, 'out_of_stock_alert', 'low_stock', 'Producto Agotado: {product_name}', 'El producto \"{product_name}\" está completamente agotado', '[\"product_name\", \"product_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(3, 'payment_review_needed', 'payment_review', 'Pago Pendiente de Revisión', 'El pedido #{order_code} de {customer_name} tiene un comprobante de pago pendiente de revisión', '[\"order_code\", \"customer_name\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(4, 'review_request_reminder', 'review_request', 'Solicitud de Reseña Pendiente', 'El cliente {customer_name} puede dejar una reseña para el pedido #{order_code}', '[\"customer_name\", \"order_code\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(5, 'order_assigned', 'order_assigned', 'Nuevo Pedido Asignado', 'Se te ha asignado el pedido #{order_code} de {customer_name}', '[\"order_code\", \"customer_name\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(6, 'new_message_received', 'new_message', 'Nuevo Mensaje de Cliente', 'Tienes un nuevo mensaje del cliente {customer_name} en el pedido #{order_code}', '[\"customer_name\", \"order_code\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(7, 'payment_status_updated', 'payment_update', 'Estado de Pago Actualizado', 'El pago del pedido #{order_code} ha sido {status}', '[\"order_code\", \"status\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(8, 'commission_earned', 'commission_update', 'Comisión Ganada', 'Has ganado ${commission_amount} por el pedido #{order_code}', '[\"commission_amount\", \"order_code\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(9, 'deadline_reminder', 'deadline_reminder', 'Recordatorio de Fecha Límite', 'El pedido #{order_code} tiene fecha límite próxima: {deadline_date}', '[\"order_code\", \"deadline_date\", \"order_id\"]', 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `offer_drops`
--

CREATE TABLE `offer_drops` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL COMMENT 'ID de la oferta',
  `drop_id` int(11) NOT NULL COMMENT 'ID del drop',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla para asociar ofertas con drops completos';

--
-- Volcado de datos para la tabla `offer_drops`
--

INSERT INTO `offer_drops` (`id`, `offer_id`, `drop_id`, `created_at`) VALUES
(3, 4, 11, '2025-06-02 17:53:32'),
(4, 5, 10, '2025-06-04 15:12:07'),
(5, 6, 10, '2025-06-04 15:13:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `offer_general_config`
--

CREATE TABLE `offer_general_config` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL COMMENT 'ID de la oferta',
  `category_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'IDs de categorías incluidas (null = todas)' CHECK (json_valid(`category_ids`)),
  `include_independent` tinyint(1) DEFAULT 1 COMMENT 'Incluir productos independientes',
  `include_drops` tinyint(1) DEFAULT 1 COMMENT 'Incluir productos de drops',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuración para ofertas generales';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `offer_products`
--

CREATE TABLE `offer_products` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL COMMENT 'ID de la oferta',
  `product_id` int(11) NOT NULL COMMENT 'ID del producto',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla para asociar ofertas con productos específicos';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `assigned_employee_id` int(11) DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `department` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_cost` decimal(10,2) NOT NULL DEFAULT 15000.00,
  `subtotal` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','assigned','paid','ready','designing','manufacturing','finished','shipped','delivered') DEFAULT 'pending',
  `shipping_address` text NOT NULL COMMENT 'Dirección completa de envío',
  `contact_phone` varchar(20) NOT NULL COMMENT 'Teléfono de contacto (duplicado para compatibilidad)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha de pago verificado',
  `shipped_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha de envío',
  `delivered_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha de entrega',
  `customer_confirmed_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha confirmación del cliente',
  `employee_confirmed_at` timestamp NULL DEFAULT NULL COMMENT 'Fecha confirmación del empleado',
  `delivery_confirmation_type` enum('none','customer','employee','both') DEFAULT 'none' COMMENT 'Tipo de confirmación',
  `delivery_proof_image` varchar(255) DEFAULT NULL COMMENT 'Imagen de prueba de entrega del cliente',
  `customer_delivery_notes` text DEFAULT NULL COMMENT 'Notas del cliente sobre la entrega'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `assigned_employee_id`, `assigned_at`, `customer_name`, `customer_phone`, `department`, `municipality`, `postal_code`, `total_amount`, `shipping_cost`, `subtotal`, `discount_amount`, `status`, `shipping_address`, `contact_phone`, `created_at`, `updated_at`, `paid_at`, `shipped_at`, `delivered_at`, `customer_confirmed_at`, `employee_confirmed_at`, `delivery_confirmation_type`, `delivery_proof_image`, `customer_delivery_notes`) VALUES
(2, 27, 25, '2025-06-02 14:57:22', 'Jititi Erfo', '343 243 4343', 'Cesar', 'Aguachica', '', 373000.00, 0.00, 373000.00, 0.00, '', 'Cll 12A #34-87', '343 243 4343', '2025-06-01 16:57:50', '2025-06-02 14:57:22', NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(3, 29, 24, '2025-06-02 17:31:28', 'Tolo Jambo Yuniol', '316 232 3423', 'Norte de Santander', 'Pamplona', '3423234', 135000.00, 15000.00, 120000.00, 0.00, 'delivered', 'Avineda principal', '316 232 3423', '2025-06-01 22:21:57', '2025-06-02 22:33:10', '2025-06-02 14:47:55', '2025-06-02 20:13:12', '2025-06-02 22:33:10', '2025-06-02 22:33:10', NULL, 'customer', NULL, 'Si ya me llego'),
(4, 29, 24, '2025-06-03 05:21:39', 'Tolo Jambo Yuniol', '316 232 3423', 'Santander', 'Bucaramanga', '3423234', 438500.00, 0.00, 438500.00, 29500.00, 'ready', 'Calle vieja', '316 232 3423', '2025-06-03 05:20:48', '2025-06-03 05:28:06', NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(5, 31, 24, '2025-06-03 06:12:23', 'Carrero adner', '347 344 3434', 'La Guajira', 'Maicao', '3423234', 90000.00, 15000.00, 75000.00, 0.00, 'ready', 'por allá en et monte', '347 344 3434', '2025-06-03 06:10:09', '2025-06-03 15:17:54', NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(6, 27, 24, '2025-06-03 16:11:38', 'jito chikito', '316 223 4235', 'Bolívar', 'Magangué', '205010', 103500.00, 15000.00, 88500.00, 29500.00, 'delivered', 'por allá en monte, cll padilla #8-58', '316 223 4235', '2025-06-03 16:09:26', '2025-06-03 16:18:58', NULL, '2025-06-03 16:17:03', '2025-06-03 16:18:58', '2025-06-03 16:18:58', NULL, 'customer', NULL, 'si me llego gracias'),
(7, 27, 24, '2025-06-03 23:44:50', 'Jitto pekeño', '323 132 1231', 'Caquetá', 'Albania', '23423423', 222900.00, 0.00, 222900.00, 0.00, 'pending', 'Por allá en el cerro', '323 132 1231', '2025-06-03 23:44:21', '2025-06-03 23:45:55', NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(8, 35, NULL, NULL, 'alejandro', '317 531 0271', 'Cesar', 'Aguachica', '205055', 250000.00, 0.00, 250000.00, 0.00, 'paid', 'Cll principal', '317 531 0271', '2025-06-04 15:22:20', '2025-06-04 15:24:20', '2025-06-04 15:24:20', NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(9, 36, NULL, NULL, 'Juan David Ortiz Vera', '317 531 0271', 'Cesar', 'Aguachica', '205020', 341000.00, 0.00, 341000.00, 0.00, 'paid', 'Cll 12A #5.33 Barrio santa ana', '317 531 0271', '2025-08-26 01:37:27', '2025-09-07 23:03:21', '2025-09-07 23:03:21', NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(10, 38, 39, '2025-08-29 17:00:44', 'Yusika', '323 132 1231', 'Norte de Santander', 'Ocaña', '23423423', 240000.00, 0.00, 240000.00, 0.00, 'delivered', 'Cll 43 -34 barrio cucho tuerto', '323 132 1231', '2025-08-29 16:57:43', '2025-08-29 18:11:56', '2025-08-29 16:59:28', '2025-08-29 18:09:43', '2025-08-29 18:11:56', '2025-08-29 18:11:56', NULL, 'customer', NULL, 'si llego, muchas gracias'),
(11, 38, NULL, NULL, 'Yusika', '323 132 1231', 'Norte de Santander', 'Pamplona', '233241', 196000.00, 0.00, 196000.00, 0.00, 'paid', 'Cll34 #45-23 Barrio lomer', '323 132 1231', '2025-09-01 16:13:50', '2025-09-07 22:32:41', '2025-09-07 22:32:41', NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(12, 38, 41, '2025-09-08 23:26:29', 'Yusika', '334 453 4534', 'Cundinamarca', 'Sopó', '3r23434', 275000.00, 0.00, 275000.00, 0.00, 'ready', 'q34r4wreq', '334 453 4534', '2025-09-07 23:04:21', '2025-09-08 23:26:29', '2025-09-07 23:04:55', NULL, NULL, NULL, NULL, 'none', NULL, NULL),
(13, 38, 41, '2025-09-07 23:18:32', 'Yusika', '334 453 4534', 'Caquetá', 'Albania', '4etewr', 375000.00, 0.00, 375000.00, 0.00, 'ready', 'w4rtrt', '334 453 4534', '2025-09-07 23:09:12', '2025-09-07 23:18:32', '2025-09-07 23:10:18', NULL, NULL, NULL, NULL, 'none', NULL, NULL);

--
-- Disparadores `orders`
--
DELIMITER $$
CREATE TRIGGER `calculate_commission_after_order_complete` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    -- Usa 'delivered' que sí existe en el enum de status
    IF NEW.status = 'delivered' 
       AND OLD.status != 'delivered' 
       AND NEW.assigned_employee_id IS NOT NULL THEN
        
        INSERT INTO `employee_commissions` 
        (`employee_id`, `order_id`, `commission_percentage`, `commission_amount`, `calculated_at`)
        VALUES 
        (NEW.assigned_employee_id, NEW.id, 5.00, (NEW.total_amount * 0.05), NOW());
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `log_order_status_change` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO `activity_logs` 
        (`user_id`, `action`, `description`, `created_at`)
        VALUES 
        (NEW.assigned_employee_id, 'status_change', 
         CONCAT('Estado cambiado de ', OLD.status, ' a ', NEW.status, ' para orden #', NEW.id), 
         NOW());
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_order_status_dates_fixed` BEFORE UPDATE ON `orders` FOR EACH ROW BEGIN
    -- Actualizar fecha de pago cuando se apruebe
    IF OLD.status != 'paid' AND NEW.status = 'paid' AND NEW.paid_at IS NULL THEN
        SET NEW.paid_at = NOW();
    END IF;
    
    -- Actualizar fecha de envío
    IF OLD.status != 'shipped' AND NEW.status = 'shipped' AND NEW.shipped_at IS NULL THEN
        SET NEW.shipped_at = NOW();
    END IF;
    
    -- Actualizar fecha de entrega
    IF OLD.status != 'delivered' AND NEW.status = 'delivered' AND NEW.delivered_at IS NULL THEN
        SET NEW.delivered_at = NOW();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_performance_metrics` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    IF OLD.status != NEW.status AND NEW.status = 'delivered' AND NEW.assigned_employee_id IS NOT NULL THEN
        INSERT INTO `performance_metrics` 
        (`employee_id`, `metric_date`, `orders_completed`, `total_revenue`, `avg_completion_time`)
        VALUES 
        (NEW.assigned_employee_id, CURDATE(), 1, NEW.total_amount, 
         TIMESTAMPDIFF(HOUR, NEW.created_at, NOW())) -- Usar created_at
        ON DUPLICATE KEY UPDATE
        `orders_completed` = `orders_completed` + 1,
        `total_revenue` = `total_revenue` + NEW.total_amount,
        `avg_completion_time` = (
            (`avg_completion_time` * (`orders_completed` - 1) + TIMESTAMPDIFF(HOUR, NEW.created_at, NOW())) 
            / `orders_completed`
        ),
        `updated_at` = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_attachments`
--

CREATE TABLE `order_attachments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `attachment_type` enum('design','reference','evidence','documentation','other') NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `order_attachments`
--

INSERT INTO `order_attachments` (`id`, `order_id`, `uploaded_by`, `file_name`, `file_path`, `file_size`, `file_type`, `attachment_type`, `description`, `created_at`) VALUES
(1, 7, 1, 'evidence_order_7_0_683f89333e271.jpg', 'public/uploads/evidence/evidence_order_7_0_683f89333e271.jpg', 0, 'image', 'evidence', 'Evidencia de rechazo de pago', '2025-06-03 23:45:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_authorizations`
--

CREATE TABLE `order_authorizations` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `authorized_employee_id` int(11) NOT NULL,
  `authorized_by_admin_id` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_chat`
--

CREATE TABLE `order_chat` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_type` enum('employee','customer','admin') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `order_chat`
--

INSERT INTO `order_chat` (`id`, `order_id`, `sender_id`, `sender_type`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 25, 'employee', 'Hola mano, ya estamos esperando la verificación de pago de un admin para empezar con el proceso de tu pedido', 0, '2025-06-02 15:04:22'),
(2, 2, 27, 'customer', 'A vale amigo espero con ansias', 0, '2025-06-02 15:05:42'),
(3, 3, 24, 'employee', 'holaaa mister Jamboo', 0, '2025-06-02 17:34:25'),
(4, 3, 24, 'employee', 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel.', 0, '2025-06-02 19:12:07'),
(5, 3, 29, 'customer', 'Gracias por el update', 0, '2025-06-02 20:05:36'),
(6, 3, 24, 'employee', 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel.', 0, '2025-06-02 20:10:45'),
(7, 3, 29, 'customer', 'Gracias por el update', 0, '2025-06-02 20:12:18'),
(8, 3, 24, 'employee', '¡Excelente noticia! Tu pedido ha sido completado y está listo para el envío. Te contactaremos pronto con los detalles de entrega.', 0, '2025-06-02 20:13:38'),
(9, 3, 29, 'customer', 'ya me llego mi papa', 0, '2025-06-02 20:22:56'),
(10, 4, 24, 'employee', 'Listo mi Jambo', 0, '2025-06-03 05:28:57'),
(11, 4, 29, 'customer', 'gracias mi papá', 0, '2025-06-03 15:16:14'),
(12, 6, 24, 'employee', 'Te informamos que hemos actualizado el estado de tu pedido. Puedes revisar el progreso en tu panel.', 0, '2025-06-03 16:17:22'),
(13, 6, 27, 'customer', 'Gracias por el update', 0, '2025-06-03 16:17:34'),
(14, 4, 24, 'employee', 'Hola! Para continuar con tu pedido, necesitamos que verifiques el pago. ¿Podrías proporcionarnos el comprobante?', 0, '2025-06-04 15:27:13'),
(15, 10, 39, 'employee', 'Hola yusi buenos dias', 0, '2025-08-29 17:59:14'),
(16, 10, 38, 'customer', '¿Cómo va el progreso de mi pedido?', 0, '2025-08-29 17:59:33'),
(17, 10, 39, 'employee', 'va bien, como puedes ver en la pagina nos encontramos en la fase de diseño de la figura, pronto te estaré enviando actualizaciones', 0, '2025-08-29 18:00:16'),
(18, 10, 39, 'employee', '¡Excelente noticia! Tu pedido ha sido completado y está listo para el envío. Te contactaremos pronto con los detalles de entrega.', 0, '2025-08-29 18:19:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_details`
--

CREATE TABLE `order_details` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT 0.00,
  `custom_specifications` text DEFAULT NULL COMMENT 'Especificaciones personalizadas',
  `notes` text DEFAULT NULL COMMENT 'Notas adicionales del producto',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `order_details`
--

INSERT INTO `order_details` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`, `original_price`, `discount_percentage`, `custom_specifications`, `notes`, `created_at`) VALUES
(1, 2, 33, 'Mika Prism Articulada Premium – Cantante Holográfica', 2, 98000.00, 98000.00, 0.00, NULL, NULL, '2025-06-01 16:57:50'),
(2, 2, 36, 'Volt Vixen Articulada Premium – Heroína Eléctrica', 1, 102000.00, 102000.00, 0.00, NULL, NULL, '2025-06-01 16:57:50'),
(3, 2, 27, 'Luna', 1, 75000.00, 75000.00, 0.00, NULL, NULL, '2025-06-01 16:57:50'),
(4, 3, 41, NULL, 1, 120000.00, NULL, 0.00, NULL, NULL, '2025-06-01 22:21:57'),
(5, 4, 45, 'Tempra Articulada Premium – Dama del Presente', 1, 88500.00, 118000.00, 25.00, NULL, NULL, '2025-06-03 05:20:48'),
(6, 4, 40, 'Lilith — Reina de la Medianoche', 1, 350000.00, 350000.00, 0.00, NULL, NULL, '2025-06-03 05:20:48'),
(7, 5, 27, NULL, 1, 75000.00, NULL, 0.00, NULL, NULL, '2025-06-03 06:10:09'),
(8, 6, 45, NULL, 1, 88500.00, NULL, 0.00, NULL, NULL, '2025-06-03 16:09:26'),
(9, 7, 33, 'Mika Prism Articulada Premium – Cantante Holográfica', 1, 98000.00, 98000.00, 0.00, NULL, NULL, '2025-06-03 23:44:21'),
(10, 7, 46, 'Futura Articulada Premium – Oráculo del Futuro', 1, 124900.00, 124900.00, 0.00, NULL, NULL, '2025-06-03 23:44:21'),
(11, 8, 41, 'Abyss Rex Articulado Premium – Señor de las Profundidades', 1, 120000.00, 120000.00, 0.00, NULL, NULL, '2025-06-04 15:22:20'),
(12, 8, 43, 'Tempest Gigantus Articulado Premium – Titán de las Tormentas', 1, 130000.00, 130000.00, 0.00, NULL, NULL, '2025-06-04 15:22:20'),
(13, 9, 42, 'Pyrodrake Articulado Premium – Dragón Volcánico', 1, 125000.00, 125000.00, 0.00, NULL, NULL, '2025-08-26 01:37:27'),
(14, 9, 33, 'Mika Prism Articulada Premium – Cantante Holográfica', 1, 98000.00, 98000.00, 0.00, NULL, NULL, '2025-08-26 01:37:27'),
(15, 9, 45, 'Tempra Articulada Premium – Dama del Presente', 1, 118000.00, 118000.00, 0.00, NULL, NULL, '2025-08-26 01:37:27'),
(16, 10, 48, NULL, 2, 120000.00, NULL, 0.00, NULL, NULL, '2025-08-29 16:57:43'),
(17, 11, 33, NULL, 2, 98000.00, NULL, 0.00, NULL, NULL, '2025-09-01 16:13:50'),
(18, 12, 30, 'Ignis Articulada Premium – Guardiana del Fuego', 1, 95000.00, 95000.00, 0.00, NULL, NULL, '2025-09-07 23:04:21'),
(19, 12, 32, 'Terran Articulada Premium – Guardiana de la Tierra', 2, 90000.00, 90000.00, 0.00, NULL, NULL, '2025-09-07 23:04:21'),
(20, 13, 42, 'Pyrodrake Articulado Premium – Dragón Volcánico', 1, 125000.00, 125000.00, 0.00, NULL, NULL, '2025-09-07 23:09:12'),
(21, 13, 43, 'Tempest Gigantus Articulado Premium – Titán de las Tormentas', 1, 130000.00, 130000.00, 0.00, NULL, NULL, '2025-09-07 23:09:12'),
(22, 13, 41, 'Abyss Rex Articulado Premium – Señor de las Profundidades', 1, 120000.00, 120000.00, 0.00, NULL, NULL, '2025-09-07 23:09:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_history`
--

CREATE TABLE `order_history` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('admin','employee','customer','system') NOT NULL DEFAULT 'system',
  `status` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial de cambios de estado de órdenes';

--
-- Volcado de datos para la tabla `order_history`
--

INSERT INTO `order_history` (`id`, `order_id`, `user_id`, `user_type`, `status`, `notes`, `created_at`) VALUES
(5, 3, 1, 'admin', 'paid', 'Pago verificado y aprobado por administrador', '2025-06-02 14:47:55'),
(6, 2, 25, 'employee', 'assigned', 'Pedido asignado al empleado', '2025-06-02 14:57:22'),
(7, 3, 1, 'admin', 'ready', 'Empleado asignado por administrador: manolo', '2025-06-02 17:31:28'),
(8, 3, 24, 'employee', 'designing', 'Fase avanzada a: Diseño', '2025-06-02 20:02:11'),
(9, 3, 24, 'employee', 'designing', 'Evidencia subida para fase designing: Ya se completo la fase de Diseño', '2025-06-02 20:05:03'),
(10, 3, 24, 'employee', 'designing', 'Evidencia subida para fase designing: Ya esta preparada para pasar a la siguiente fase', '2025-06-02 20:08:45'),
(11, 3, 24, 'employee', 'manufacturing', 'Fase avanzada a: Producción', '2025-06-02 20:10:32'),
(12, 3, 24, 'employee', 'manufacturing', 'Evidencia subida para fase manufacturing: Ya estamos terminado el proceso de manofactura', '2025-06-02 20:11:57'),
(13, 3, 24, 'employee', 'finished', 'Fase avanzada a: Terminado', '2025-06-02 20:12:27'),
(14, 3, 24, 'employee', 'finished', 'Evidencia subida para fase finished: Ya acá puede observar su figura terminada', '2025-06-02 20:13:06'),
(15, 3, 24, 'employee', 'shipped', 'Fase avanzada a: Enviado', '2025-06-02 20:13:12'),
(16, 3, 29, 'customer', 'delivered', 'Recepción confirmada por cliente: Si ya me llego', '2025-06-02 22:33:10'),
(17, 4, 24, 'employee', 'assigned', 'Pedido asignado al empleado', '2025-06-03 05:21:39'),
(18, 4, 1, 'admin', 'ready', 'Pago verificado y aprobado por administrador', '2025-06-03 05:28:06'),
(19, 5, 1, 'system', 'payment_rejected', 'debido a que imagen que me acabe de enviar no tiene nada que ver, ni hay rastros de consignaciones el pedido fue rechazado', '2025-06-03 06:11:34'),
(20, 5, 24, 'employee', 'assigned', 'Pedido asignado al empleado', '2025-06-03 06:12:23'),
(21, 5, 24, 'employee', 'ready', 'lkdmalkjnsd', '2025-06-03 15:17:54'),
(22, 6, 24, 'employee', 'assigned', 'Pedido asignado al empleado', '2025-06-03 16:11:38'),
(23, 6, 1, 'admin', 'ready', 'Pago verificado y aprobado por administrador', '2025-06-03 16:13:53'),
(24, 6, 24, 'employee', 'designing', 'Fase avanzada a: Diseño', '2025-06-03 16:14:28'),
(25, 6, 24, 'employee', 'designing', 'Evidencia subida para fase designing: ya hicimos el esuqeleto', '2025-06-03 16:14:51'),
(26, 6, 24, 'employee', 'manufacturing', 'Fase avanzada a: Producción', '2025-06-03 16:15:40'),
(27, 6, 24, 'employee', 'manufacturing', 'Evidencia subida para fase manufacturing: ya casi armado', '2025-06-03 16:16:00'),
(28, 6, 24, 'employee', 'finished', 'Fase avanzada a: Terminado', '2025-06-03 16:16:08'),
(29, 6, 24, 'employee', 'finished', 'Evidencia subida para fase finished: ya terminamos todos la fases', '2025-06-03 16:16:37'),
(30, 6, 24, 'employee', 'shipped', 'Fase avanzada a: Enviado', '2025-06-03 16:17:03'),
(31, 6, 27, 'customer', 'delivered', 'Recepción confirmada por cliente: si me llego gracias', '2025-06-03 16:18:58'),
(32, 7, 24, 'employee', 'assigned', 'Pedido asignado al empleado', '2025-06-03 23:44:50'),
(33, 7, 1, 'admin', 'payment_rejected', '???? PAGO RECHAZADO - PEDIDO BLOQUEADO\n\nMotivo: Mi viejo el monto que envio no coincide vea haber que hace\n\n⚠️ Este pedido queda completamente bloqueado hasta que se apruebe un nuevo comprobante de pago válido.', '2025-06-03 23:45:55'),
(34, 8, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-06-04 15:24:20'),
(35, 10, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-08-29 16:59:28'),
(36, 10, 1, 'admin', 'ready', 'Empleado asignado por administrador: Alejo23', '2025-08-29 17:00:44'),
(37, 10, 39, 'employee', 'designing', 'Fase avanzada a: Diseño', '2025-08-29 18:00:44'),
(38, 10, 39, 'employee', 'designing', 'Evidencia subida para fase designing: ya en proceso de diseño', '2025-08-29 18:08:24'),
(39, 10, 39, 'employee', 'manufacturing', 'Fase avanzada a: Producción', '2025-08-29 18:08:30'),
(40, 10, 39, 'employee', 'manufacturing', 'Evidencia subida para fase manufacturing: ya en fase de armado', '2025-08-29 18:08:50'),
(41, 10, 39, 'employee', 'finished', 'Fase avanzada a: Terminado', '2025-08-29 18:08:54'),
(42, 10, 39, 'employee', 'finished', 'Evidencia subida para fase finished: acabados finales', '2025-08-29 18:09:16'),
(43, 10, 39, 'employee', 'shipped', 'Fase avanzada a: Enviado', '2025-08-29 18:09:43'),
(44, 10, 38, 'customer', 'delivered', 'Recepción confirmada por cliente: si llego, muchas gracias', '2025-08-29 18:11:56'),
(45, 11, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-09-07 22:32:41'),
(46, 9, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-09-07 23:03:21'),
(47, 12, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-09-07 23:04:55'),
(48, 13, 1, 'admin', 'paid', '✅ PAGO VERIFICADO - PEDIDO DESBLOQUEADO\n\nEl pago ha sido aprobado por administrador. Todas las funciones del pedido han sido restauradas y puede continuar su proceso normal de producción.', '2025-09-07 23:10:18'),
(49, 13, 1, 'admin', 'ready', 'Empleado asignado por administrador: andrisi', '2025-09-07 23:18:32'),
(50, 12, 1, 'admin', 'ready', 'Empleado asignado por administrador: andrisi', '2025-09-08 23:26:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `customization_details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_phases`
--

CREATE TABLE `order_phases` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `phase` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `image1` varchar(255) DEFAULT NULL,
  `image2` varchar(255) DEFAULT NULL,
  `image3` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_phase_evidence`
--

CREATE TABLE `order_phase_evidence` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `phase` enum('designing','manufacturing','finished','shipped') NOT NULL,
  `evidence_type` enum('image','document','video') NOT NULL DEFAULT 'image',
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `order_phase_evidence`
--

INSERT INTO `order_phase_evidence` (`id`, `order_id`, `phase`, `evidence_type`, `file_path`, `file_name`, `description`, `uploaded_by`, `created_at`) VALUES
(1, 3, 'designing', 'image', 'public/uploads/evidence/evidence_3_designing_683e03ef22d53.jpg', 'IMG_20231214_002921_808.jpg', 'Ya se completo la fase de Diseño', 24, '2025-06-02 20:05:03'),
(2, 3, 'designing', 'image', 'public/uploads/evidence/evidence_3_designing_683e04cd7ae7a.jpg', 'IMG_20231216_010118_538.jpg', 'Ya esta preparada para pasar a la siguiente fase', 24, '2025-06-02 20:08:45'),
(3, 3, 'manufacturing', 'image', 'public/uploads/evidence/evidence_3_manufacturing_683e058d25837.jpg', 'IMG_20240131_232659_549.jpg', 'Ya estamos terminado el proceso de manofactura', 24, '2025-06-02 20:11:57'),
(4, 3, 'finished', 'image', 'public/uploads/evidence/evidence_3_finished_683e05d2521ac.jpg', 'IMG_20240823_172303_628.jpg', 'Ya acá puede observar su figura terminada', 24, '2025-06-02 20:13:06'),
(5, 6, 'designing', 'image', 'public/uploads/evidence/evidence_6_designing_683f1f7b8b30b.jpg', 'IMG_20231104_144656_729.jpg', 'ya hicimos el esuqeleto', 24, '2025-06-03 16:14:51'),
(6, 6, 'manufacturing', 'image', 'public/uploads/evidence/evidence_6_manufacturing_683f1fc06874d.jpg', 'IMG_20231214_002806_446.jpg', 'ya casi armado', 24, '2025-06-03 16:16:00'),
(7, 6, 'finished', 'image', 'public/uploads/evidence/evidence_6_finished_683f1fe53c44e.jpg', 'IMG_20240823_171914_534.jpg', 'ya terminamos todos la fases', 24, '2025-06-03 16:16:37'),
(8, 10, 'designing', 'image', 'public/uploads/evidence/evidence_10_designing_68b1ec98254ad.jpg', 'IMG_20231018_171453_035.jpg', 'ya en proceso de diseño', 39, '2025-08-29 18:08:24'),
(9, 10, 'manufacturing', 'image', 'public/uploads/evidence/evidence_10_manufacturing_68b1ecb21dcfb.jpg', 'IMG_20231106_082633_350.jpg', 'ya en fase de armado', 39, '2025-08-29 18:08:50'),
(10, 10, 'finished', 'image', 'public/uploads/evidence/evidence_10_finished_68b1eccc3984c.jpg', 'IMG_20240823_171845_737.jpg', 'acabados finales', 39, '2025-08-29 18:09:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_process_reports`
--

CREATE TABLE `order_process_reports` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `report_path` varchar(500) NOT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `order_transfer_requests`
--

CREATE TABLE `order_transfer_requests` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `from_employee_id` int(11) NOT NULL,
  `to_employee_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by_admin_id` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `payment_confirmations`
--

CREATE TABLE `payment_confirmations` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('bank_transfer','nequi','daviplata','cash','other') DEFAULT 'bank_transfer' COMMENT 'Método de pago utilizado',
  `payment_reference` varchar(100) DEFAULT NULL COMMENT 'Referencia del pago',
  `payment_amount` decimal(10,2) DEFAULT NULL COMMENT 'Monto del pago',
  `payment_image` varchar(255) NOT NULL COMMENT 'Ruta del comprobante de pago',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','verified','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Comprobantes de pago subidos por clientes';

--
-- Volcado de datos para la tabla `payment_confirmations`
--

INSERT INTO `payment_confirmations` (`id`, `order_id`, `payment_method`, `payment_reference`, `payment_amount`, `payment_image`, `uploaded_at`, `status`, `admin_notes`, `verified_by`, `verified_at`) VALUES
(1, 2, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_2_683c868ec10aa.jpg', '2025-06-01 16:57:50', 'pending', NULL, NULL, NULL),
(2, 3, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_3_683cd28559d02.jpg', '2025-06-01 22:21:57', 'verified', NULL, 1, '2025-06-02 14:47:55'),
(3, 4, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_4_683e86306392c.jpeg', '2025-06-03 05:20:48', 'verified', NULL, 1, '2025-06-03 05:28:06'),
(4, 5, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_5_683e91c150889.jpg', '2025-06-03 06:10:09', 'rejected', 'debido a que imagen que me acabe de enviar no tiene nada que ver, ni hay rastros de consignaciones el pedido fue rechazado', 1, '2025-06-03 06:11:34'),
(5, 6, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_6_683f1e367b234.jpg', '2025-06-03 16:09:26', 'verified', NULL, 1, '2025-06-03 16:13:53'),
(6, 7, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_7_683f88d5c69e1.jpg', '2025-06-03 23:44:21', 'rejected', 'Mi viejo el monto que envio no coincide vea haber que hace', 1, '2025-06-03 23:45:55'),
(7, 8, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_8_684064ac6cad8.jpg', '2025-06-04 15:22:20', 'verified', NULL, 1, '2025-06-04 15:24:20'),
(8, 9, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_9_68ad0fd7152cb.png', '2025-08-26 01:37:27', 'verified', NULL, 1, '2025-09-07 23:03:21'),
(9, 10, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_10_68b1dc073162d.jpg', '2025-08-29 16:57:43', 'verified', NULL, 1, '2025-08-29 16:59:28'),
(10, 11, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_11_68b5c63e5ecf8.jpg', '2025-09-01 16:13:50', 'verified', NULL, 1, '2025-09-07 22:32:40'),
(11, 12, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_12_68be0f750c8ff.jpg', '2025-09-07 23:04:21', 'verified', NULL, 1, '2025-09-07 23:04:55'),
(12, 13, 'bank_transfer', NULL, NULL, 'public/uploads/payment_proofs/payment_13_68be1098c9f85.jpg', '2025-09-07 23:09:12', 'verified', NULL, 1, '2025-09-07 23:10:18');

--
-- Disparadores `payment_confirmations`
--
DELIMITER $$
CREATE TRIGGER `tr_payment_verification_log` AFTER UPDATE ON `payment_confirmations` FOR EACH ROW BEGIN
    IF OLD.status != NEW.status AND NEW.status IN ('verified', 'rejected') THEN
        INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `created_at`)
        VALUES (
            NEW.verified_by,
            CONCAT('Pago ', NEW.status),
            CONCAT('Comprobante de pago para orden #', NEW.order_id, ' ', NEW.status),
            NOW()
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `performance_metrics`
--

CREATE TABLE `performance_metrics` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `metric_date` date NOT NULL,
  `orders_assigned` int(11) DEFAULT 0,
  `orders_completed` int(11) DEFAULT 0,
  `total_revenue` decimal(12,2) DEFAULT 0.00,
  `avg_completion_time` decimal(8,2) DEFAULT NULL,
  `customer_satisfaction` decimal(3,2) DEFAULT NULL,
  `efficiency_score` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `performance_metrics`
--

INSERT INTO `performance_metrics` (`id`, `employee_id`, `metric_date`, `orders_assigned`, `orders_completed`, `total_revenue`, `avg_completion_time`, `customer_satisfaction`, `efficiency_score`, `created_at`, `updated_at`) VALUES
(4, 24, '2025-06-02', 0, 1, 135000.00, 24.00, NULL, NULL, '2025-06-02 22:33:10', '2025-06-02 22:33:10'),
(5, 24, '2025-06-03', 0, 1, 103500.00, 0.00, NULL, NULL, '2025-06-03 16:18:58', '2025-06-03 16:18:58'),
(6, 39, '2025-08-29', 0, 1, 240000.00, 1.00, NULL, NULL, '2025-08-29 18:11:56', '2025-08-29 18:11:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) DEFAULT 5,
  `category_id` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `age_restricted` tinyint(1) DEFAULT 0,
  `featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` enum('stock','custom_order') NOT NULL DEFAULT 'stock' COMMENT 'Tipo de producto: stock disponible o por encargo',
  `drop_id` int(11) DEFAULT NULL COMMENT 'ID del drop al que pertenece (NULL si es independiente)',
  `size` varchar(100) DEFAULT NULL COMMENT 'Tamaño del producto',
  `material` varchar(100) DEFAULT NULL COMMENT 'Material del producto',
  `estimated_delivery_days` int(11) DEFAULT NULL COMMENT 'Días estimados de entrega para productos por encargo',
  `is_independent` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 si es producto independiente, 0 si pertenece a un drop',
  `status` enum('active','inactive','out_of_stock') NOT NULL DEFAULT 'active',
  `meta_title` varchar(255) DEFAULT NULL COMMENT 'Título SEO',
  `meta_description` text DEFAULT NULL COMMENT 'Descripción SEO',
  `weight` decimal(8,2) DEFAULT NULL COMMENT 'Peso del producto en gramos',
  `dimensions` varchar(100) DEFAULT NULL COMMENT 'Dimensiones del producto (LxWxH)',
  `admin_id` int(11) DEFAULT NULL COMMENT 'ID del administrador que creó el producto'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock`, `min_stock`, `category_id`, `image`, `age_restricted`, `featured`, `created_at`, `updated_at`, `type`, `drop_id`, `size`, `material`, `estimated_delivery_days`, `is_independent`, `status`, `meta_title`, `meta_description`, `weight`, `dimensions`, `admin_id`) VALUES
(27, 'Luna', 'La figura Luna Articulada Premium es una pieza artesanal inspirada en la serenidad y el misterio de la noche. Diseñada con detalles cuidados, su piel perlada refleja la luz suavemente, mientras que su cabello blanco plateado está esculpido en mechones dinámicos que evocan los rayos lunares.\r\nLas articulaciones discretas permiten una variedad de poses elegantes, ideales tanto para exposición como para fotografía creativa. Cada figura es pintada a mano, asegurando que cada unidad sea única.\r\nIncluye una tarjeta coleccionable con la historia del personaje y una base translúcida que simula el reflejo de la luna sobre el agua.\r\nPerfecta para coleccionistas de figuras premium, amantes del arte artesanal y fanáticos de los temas celestiales.', 50000.00, 6, 2, 1, NULL, 0, 1, '2025-05-28 23:53:53', '2025-08-29 16:51:33', 'stock', NULL, '15 cm de altura', 'Resina de alta calidad (detalles en PVC)', NULL, 1, 'active', '', '', 70.00, '18 x 12 x 10 cm', 1),
(28, 'Sol Deluxed', 'La figura Sol Articulado Deluxe representa a un personaje luminoso y radiante inspirado en la energía del sol. Con cabello dorado esculpido con detalles ondulados que reflejan luz, ojos ámbar brillantes y una pequeña corona solar como accesorio, esta figura está diseñada para capturar una sensación cálida y poderosa.\r\nCuenta con 18 puntos de articulación que permiten poses dinámicas, desde posturas heroicas hasta gestos suaves de calidez. El set incluye manos intercambiables, una capa translúcida con detalles flameantes y una base con efecto de rayos solares.\r\nEstá hecha de PVC de alta calidad con acabado perlado y toques metálicos en los accesorios, dándole un brillo único. Ideal para coleccionistas que buscan una pieza que combine elegancia, fuerza y movimiento.', 80000.00, 10, 5, 1, NULL, 0, 1, '2025-05-29 00:34:26', '2025-05-30 15:01:39', 'stock', 6, '15 cm altura, 20x15x8 cm', 'PVC perlado con accesorios de resina translúcida', NULL, 0, 'inactive', '', '', 270.00, '18 x 12 x 10 cm', 1),
(29, '3rg3rf3rf3r', 'rq3rgrrq3ereqrereq', 33700.00, 0, 5, 3, NULL, 1, 0, '2025-05-29 03:22:56', '2025-05-31 12:51:26', 'custom_order', NULL, '15 cm altura, 20x15x8 cm', 'Resina de alta calidad (detalles en PVC)', 21, 1, 'inactive', '', '', 339.80, '18 x 12 x 10 cm', 1),
(30, 'Ignis Articulada Premium – Guardiana del Fuego', 'Ignis es la representación del fuego ardiente y el espíritu indomable. Su cabello rojo esculpido parece llamas vivas, con puntas translúcidas que capturan la luz. Viste una armadura ligera con detalles dorados y una capa roja que fluye detrás. Las articulaciones permiten poses dinámicas de ataque y defensa.\r\nIncluye un accesorio de efecto llamas desmontable y una base circular con diseño de brasas.', 95000.00, 9, 5, 1, NULL, 0, 0, '2025-05-30 03:02:40', '2025-09-07 23:04:21', 'stock', 7, '15 cm altura', 'Resina + PVC (detalles de fuego en acrílico translúcido)', NULL, 0, 'active', '', '', 260.00, '18 x 12 x 10 cm', 1),
(31, 'Aeris Articulada Premium – Guardiana del Agua', 'Aeris fluye con la serenidad del océano. Su cabello azul claro y celeste se ondula como olas, y su vestimenta fluida refleja los brillos del agua. Las articulaciones permiten poses elegantes y etéreas. Incluye un accesorio de efecto de burbujas desmontable y una base de acrílico azul translúcido en forma de remolino.', 95000.00, 12, 5, 1, NULL, 1, 0, '2025-05-30 03:17:17', '2025-05-30 03:17:17', 'stock', 7, '15 cm altura', 'Resina + PVC (detalles de agua en acrílico)', NULL, 0, 'active', '', '', 250.00, '18 x 12 x 10 cm', 1),
(32, 'Terran Articulada Premium – Guardiana de la Tierra', 'Terran representa la fortaleza y estabilidad. Su cabello marrón y verde está adornado con pequeñas hojas y cristales, y su armadura rústica parece tallada en piedra. Las articulaciones permiten posturas de combate sólidas y firmes. Incluye un accesorio de efecto roca desmontable y una base con textura de tierra.', 90000.00, 6, 5, 1, NULL, 0, 0, '2025-05-30 12:46:20', '2025-09-07 23:04:21', 'stock', 7, '15 cm altura', 'Resina + PVC (detalles minerales en resina especial)', NULL, 0, 'active', '', '', 270.00, '18 x 12 x 10 cm', 1),
(33, 'Mika Prism Articulada Premium – Cantante Holográfica', 'Mika Prism es la estrella digital del grupo, una idol holográfica con largas coletas flotantes llenas de transparencias y brillos iridiscentes. Sus ojos tienen un acabado perlado que simula brillo en la luz, y su traje está diseñado con paneles reflectantes. Las articulaciones permiten poses de canto y performance, e incluye manos intercambiables (pose de micrófono y pose de estrella), micrófono desmontable y base iluminada con efecto prisma.\r\nPerfecta para fans de idols virtuales, coleccionistas de figuras brillantes y sesiones de fotografía creativa.', 98000.00, 0, 2, 1, NULL, 0, 1, '2025-05-30 13:09:54', '2025-09-01 21:48:38', 'stock', NULL, '15 cm altura', 'Resina translúcida + PVC reflectante', NULL, 0, 'active', '', '', 245.00, '18 x 12 x 10 cm', NULL),
(34, 'Rayu Articulada Premium – Bailarín Reflectante', 'Rayu es el bailarín estrella del escenario. Su traje negro con paneles reflectantes plateados y detalles neón resalta bajo las luces del show. El peinado puntiagudo y la expresión confiada completan su look. Las articulaciones permiten poses de breakdance, saltos y pasos de escenario. Incluye una base con luces LED (pilas incluidas) que se iluminan en azul y morado, además de un micrófono headset desmontable.\r\nPerfecto para coleccionistas de figuras dinámicas, amantes del K-pop y sesiones de fotografía de movimiento.', 98000.00, 8, 1, 1, NULL, 0, 0, '2025-05-30 13:32:08', '2025-05-30 13:32:08', 'stock', NULL, '15 cm de altura', 'PVC + detalles reflectantes en lámina especial', NULL, 0, 'active', '', '', 255.00, '18 x 12 x 10 cm', NULL),
(35, 'Aurora Bloom Articulada Premium – Idol Mágica Floral', 'Aurora Bloom es la idol mágica del grupo, vestida con un vestido de pétalos móviles que parecen abrirse cuando posa. Su cabello largo color rosa coral fluye en mechones articulados, y su cetro de flor sirve como accesorio especial. Incluye una base en forma de flor iluminada, detalles perlados en su ropa, y manos intercambiables para poses de magia y canto.\r\nIdeal para coleccionistas de figuras mágicas, amantes de shows de idols y displays florales.', 98000.00, 7, 5, 1, NULL, 0, 0, '2025-05-30 13:41:28', '2025-05-30 13:41:28', 'stock', NULL, '15 cm altura', 'Resina + PVC flexible en pétalos', NULL, 0, 'active', '', '', 250.00, '18 x 12 x 10 cm', NULL),
(36, 'Volt Vixen Articulada Premium – Heroína Eléctrica', 'Volt Vixen es la encarnación de la velocidad y la energía. Su traje entallado en tonos azul eléctrico y amarillo metálico tiene texturas simulando circuitos activos. Lleva una visera translúcida en tono ámbar que cubre parcialmente su rostro y guantes con detalles luminosos. Las articulaciones permiten poses de carrera, salto y ataque eléctrico. Incluye un efecto desmontable de rayos y una base circular con diseño de relámpagos.\r\nPerfecta para coleccionistas de héroes velocistas, displays dinámicos y sesiones de fotografía urbana.', 102000.00, 9, 3, 3, NULL, 0, 1, '2025-05-30 15:25:56', '2025-06-01 16:57:50', 'stock', 9, '15 cm altura', 'PVC + detalles translúcidos', NULL, 0, 'active', '', '', 260.00, '18 x 12 x 10 cm', 1),
(37, 'Ironette Articulada Premium – Tecnóloga con Armadura Modular', 'Ironette es la heroína de la tecnología y la estrategia. Su armadura modular, en tonos plata y violeta oscuro, tiene partes intercambiables: placas, guanteletes y jetpack. El casco es desmontable, revelando su rostro detallado. Las articulaciones permiten poses de vuelo, combate y defensiva. Incluye piezas de armadura adicional, manos intercambiables y una base hexagonal futurista.\r\nPerfecta para fans de figuras de armaduras, héroes mecánicos y displays tecnológicos.', 110000.00, 7, 5, 3, NULL, 0, 0, '2025-05-30 15:43:54', '2025-05-30 15:43:54', 'stock', 9, '18 cm altura', 'PVC + piezas de ABS reforzado', NULL, 0, 'active', '', '', 280.00, '20 x 15 x 10 cm', 1),
(38, 'Sombra Azul Articulada Premium – Vigilante Nocturno', 'Sombra Azul es el vigilante misterioso que patrulla los techos de la ciudad. Su traje oscuro, en azul marino y negro, tiene detalles textiles como capa de tela real y cinturón utilitario. Viene equipado con un bastón articulado que puede dividirse en dos y manos intercambiables para combate o vigilancia. Las articulaciones permiten poses sigilosas y de ataque rápido. Incluye una base rectangular simulando azotea urbana.\r\nIdeal para coleccionistas de figuras de sigilo, héroes urbanos y dioramas nocturnos.', 105000.00, 4, 5, 3, NULL, 0, 0, '2025-05-30 15:53:48', '2025-05-30 15:53:48', 'stock', 9, '15 cm de altura', 'PVC + textil (capa)', NULL, 0, 'active', '', '', 265.00, '18 x 12 x 10 cm', 1),
(39, 'Selene — Musa Nocturna de 3H', 'Selene es una figura artesanal articulada inspirada en las musas del deseo y la sensualidad. Con acabados detallados a mano, presenta un diseño elegante y provocativo: su silueta estilizada, lencería en encaje miniatura, cabello negro azabache ondulado y ojos esculpidos con expresión seductora. Sus articulaciones tipo BJD permiten colocarla en poses sugerentes y artísticas, ideal para coleccionistas adultos que aprecian el arte sensual.\r\n\r\nMateriales de alta calidad como resina premium y textiles miniaturizados garantizan durabilidad y realismo. Incluye base decorativa tipo diván y certificado de autenticidad de edición limitada.\r\nNota: Producto dirigido exclusivamente a mayores de 18 años.', 320000.00, 20, 5, 1, NULL, 1, 0, '2025-05-31 00:20:01', '2025-06-03 16:02:47', 'stock', NULL, '15 cm de altura; 6 cm de ancho (posada de pie)', 'Resina premium + detalles textiles miniatura', NULL, 1, 'inactive', '', '', 250.00, '20 cm (alto) x 10 cm (ancho) x 10 cm (profundidad)', 1),
(40, 'Lilith — Reina de la Medianoche', 'Lilith es una figura femenina sensual y provocadora, con un diseño inspirado en el arquetipo de la femme fatale. Su cabello rojo fuego contrasta con su lencería negra translúcida y detalles de encaje en miniatura. Las alas oscuras removibles le dan un aire de diablesa elegante. Perfecta para coleccionistas que buscan piezas con un aire gótico y seductor.\r\nIncluye base decorativa, alas desmontables y certificado de edición especial.\r\nNota: Venta exclusiva para adultos.', 350000.00, 6, 3, 4, NULL, 1, 0, '2025-05-31 13:53:05', '2025-06-04 08:12:00', 'stock', NULL, '15 cm de altura; 6 cm de ancho', '15 cm de altura; 6 cm de ancho', NULL, 1, 'inactive', '', '', 270.00, '20 cm (alto) x 11 cm (ancho) x 11 cm (profundidad)', 1),
(41, 'Abyss Rex Articulado Premium – Señor de las Profundidades', 'Abyss Rex es un kaiju marino de proporciones titánicas. Su piel escamada azul oscuro y púas bioluminiscentes resaltan en cualquier display. Tiene mandíbula articulada, cola segmentada flexible y aletas móviles. Incluye efectos desmontables de agua en explosión y una base temática submarina (con ruinas hundidas). Perfecto para poses de ataque, rugido o emboscada marina.\r\nIdeal para fans de kaijus acuáticos, displays marinos y dioramas colosales.', 120000.00, 10, 3, 4, NULL, 0, 0, '2025-05-31 15:17:44', '2025-09-07 23:09:12', 'stock', 10, '20 cm altura, 30 cm largo (con cola extendida)', 'PVC + detalles de resina translúcida', NULL, 0, 'active', '', '', 450.00, '25 x 18 x 15 cm', 1),
(42, 'Pyrodrake Articulado Premium – Dragón Volcánico', 'Pyrodrake es el kaiju ígneo por excelencia: su cuerpo rugoso de lava endurecida, alas membranosas de textura quemada y cuernos incandescentes lo convierten en una bestia impresionante. Las alas son articuladas y desmontables, la mandíbula y garras tienen movimiento, e incluye efectos de fuego transparente para las manos y boca. La base simula un cráter volcánico iluminado (requiere pilas pequeñas).\r\nPerfecto para displays ardientes y coleccionistas de monstruos elementales.', 125000.00, 4, 4, 4, NULL, 0, 0, '2025-05-31 16:05:52', '2025-09-07 23:09:12', 'stock', 10, '22 cm altura, 28 cm envergadura de alas', 'PVC + ABS reforzado en alas', NULL, 0, 'active', '', '', 480.00, '28 x 20 x 15 cm', 1),
(43, 'Tempest Gigantus Articulado Premium – Titán de las Tormentas', 'Tempest Gigantus domina los cielos con su silueta colosal y energía eléctrica. Su piel grisácea con patrones de nubes en espiral, ojos brillantes y garras gigantes lo hacen un espectáculo visual. Tiene alas articuladas tipo tormenta, piezas intercambiables para efectos de rayo y una base temática de ciudad devastada por rayos. Las articulaciones permiten poses de vuelo, golpe y descarga eléctrica.\r\nIdeal para amantes de figuras de impacto, displays atmosféricos y dioramas de destrucción.', 130000.00, 3, 3, 4, NULL, 0, 0, '2025-05-31 16:16:15', '2025-09-07 23:09:12', 'stock', 10, '25 cm altura, 30 cm ancho (con alas extendidas)', 'PVC + detalles translúcidos eléctricos', NULL, 0, 'active', '', '', 500.00, '30 x 22 x 18 cm', 1),
(44, 'Veloria Articulada Premium – Guardiana del Pasado', 'Veloria es una figura articulada que encarna el pasado: su armadura tiene detalles de cobre envejecido, pequeños relojes de arena colgantes y un manto translúcido que simula el paso del tiempo. Sus articulaciones permiten posar sus brazos sosteniendo un gran bastón con reloj de péndulo, mientras su base incluye fragmentos de columnas antiguas y arena cayendo. Los detalles pintados a mano resaltan los tonos dorados y rojizos del pasado.', 114900.00, 8, 4, 4, NULL, 0, 0, '2025-06-02 17:42:43', '2025-06-02 17:42:43', 'stock', 11, '18 cm altura, 12 cm ancho (con base)', 'PVC + detalles translúcidos', NULL, 0, 'active', '', '', 380.00, '22 x 16 x 12 cm', 1),
(45, 'Tempra Articulada Premium – Dama del Presente', 'Tempra representa el momento exacto del ahora: su traje brillante plateado con detalles azules refleja las pulsaciones del tiempo. Viene con accesorios de relojes digitales miniatura, una peana translúcida flotante y piezas intercambiables para mostrar diferentes emociones. Las articulaciones permiten poses dinámicas, como correr, meditar o sostener un reloj digital iluminado. Perfecta para displays modernos con luces LED.', 118000.00, 4, 4, 4, NULL, 0, 0, '2025-06-02 17:44:19', '2025-08-26 01:37:27', 'stock', 11, '19 cm altura, 14 cm ancho (con base flotante)', 'PVC + ABS', NULL, 0, 'active', '', '', 400.00, '24 x 18 x 14 cm', 1),
(46, 'Futura Articulada Premium – Oráculo del Futuro', 'Futura es una visión del tiempo por venir: su figura está recubierta por un traje negro mate con detalles neón que brillan en la oscuridad. Las articulaciones permiten colocarla en poses de predicción, acción o levitación. Incluye accesorios como un orbe de visión futurista, visores intercambiables y una base inspirada en engranajes flotantes y hologramas. Detalles pintados a mano resaltan los brillos ultravioletas en su traje.', 124900.00, 5, 3, 4, NULL, 0, 0, '2025-06-02 17:46:54', '2025-06-03 23:44:21', 'stock', 11, '20 cm altura, 15 cm ancho (con base holográfica)', 'PVC + partes translúcidas UV', NULL, 0, 'active', '', '', 420.00, '26 x 20 x 15 cm', 1),
(47, 'El Heroe de fuego', 'el heroe de fuego', 20000.00, 12, 5, 3, NULL, 1, 0, '2025-06-03 16:02:31', '2025-08-29 16:47:40', 'stock', NULL, '15 cm altura', 'PVC + detalles translúcidos', NULL, 1, 'inactive', '', '', 250.00, '18 x 12 x 10 cm', 1),
(48, 'Marceline', 'Figura detalla de Marceline de Hora de aventura\r\nAñade su bajo hacha como en la serie animada y 2 cambios de rostro', 120000.00, 0, 5, 3, NULL, 0, 1, '2025-08-29 16:47:01', '2025-08-29 16:47:01', 'custom_order', NULL, '20 cm altura (con base holográfica)', 'Filamento PLA', 21, 1, 'active', '', '', 50.00, '22 X 5 x 5 cm', 1),
(49, 'Figura Articulada Premium - Big Boss Naked Snake - Edición Selva', '¡Experimenta la leyenda de la milicia con la Figura Articulada Premium de Big Boss &amp;amp;quot;Naked Snake&amp;amp;quot; de Metal Gear Solid! Esta figura de colección, meticulosamente esculpida en PVC de alta calidad, captura cada detalle icónico del legendario mercenario. Con una altura de 18 cm, ofrece 32 puntos de articulación que permiten una gama completa de poses dinámicas, desde sigilo táctico hasta combate frontal.\r\n\r\nIncluye una impresionante variedad de accesorios intercambiables para recrear tus escenas favoritas:\r\n\r\nArmamento: Rifle de asalto XM16E1 con cargador extraíble, pistola M1911 A1 silenciada, cuchillo de combate.\r\n\r\nEquipo: Binoculares, radio de comunicación, cuerda táctica, granadas de mano.\r\n\r\nManos Intercambiables: Diferentes gestos para sostener armas, abrir la mano, señalar, y una mano específica para el auricular de comunicación.\r\n\r\nCabeza Alterna: Una cabeza con expresión de combate intenso.\r\n\r\nLa figura presenta un acabado de pintura detallado que resalta las texturas del uniforme de combate, el parche en el ojo y la barba distintiva de Big Boss. Perfecta para coleccionistas y fans de la saga Metal Gear, esta edición es una pieza esencial para exhibir y revivir las misiones más icónicas de &amp;amp;quot;Naked Snake&amp;amp;quot;.\r\n\r\nCaracterísticas Especiales:\r\n\r\nDiseño basado fielmente en el personaje de Metal Gear Solid.\r\n\r\nAlto nivel de detalle en esculpido y pintura.\r\n\r\nMúltiples accesorios para personalización y poses.\r\n\r\nIdeal para exhibición en dioramas o vitrinas.', 100000.00, 10, 5, 3, NULL, 0, 1, '2025-09-08 00:28:50', '2025-09-08 01:56:30', 'stock', NULL, '18 cm altura, 10x8x5 cm', 'PVC de alta calidad, ABS', NULL, 1, 'active', '', '', 350.00, '25x20x10 cm', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `alt_text` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `is_primary`, `alt_text`, `sort_order`, `created_at`) VALUES
(23, 27, 'public/uploads/products/product_27_6837a211a522e.png', 1, NULL, 0, '2025-05-28 23:53:53'),
(24, 27, 'public/uploads/products/product_27_6837a211a6805.png', 0, NULL, 1, '2025-05-28 23:53:53'),
(25, 27, 'public/uploads/products/product_27_6837a211a743a.png', 0, NULL, 2, '2025-05-28 23:53:53'),
(26, 28, 'public/uploads/products/product_28_6837ab9248b01.png', 1, NULL, 0, '2025-05-29 00:34:26'),
(27, 29, 'public/uploads/products/product_29_6837d31065857.jpg', 1, NULL, 0, '2025-05-29 03:22:56'),
(28, 28, 'public/uploads/products/product_28_6837dafa7e434.png', 0, NULL, 0, '2025-05-29 03:56:42'),
(29, 28, 'public/uploads/products/product_28_6838bc7ea3db7.png', 0, NULL, 0, '2025-05-29 19:58:54'),
(30, 28, 'public/uploads/products/product_28_6838bc7ea494d.png', 0, NULL, 1, '2025-05-29 19:58:54'),
(31, 30, 'public/uploads/products/product_30_68391fd051b3d.png', 1, NULL, 0, '2025-05-30 03:02:40'),
(32, 30, 'public/uploads/products/product_30_68391fd052e48.png', 0, NULL, 1, '2025-05-30 03:02:40'),
(33, 31, 'public/uploads/products/product_31_6839233d94744.png', 1, NULL, 0, '2025-05-30 03:17:17'),
(34, 31, 'public/uploads/products/product_31_6839233d95892.png', 0, NULL, 1, '2025-05-30 03:17:17'),
(35, 32, 'public/uploads/products/product_32_6839a89c13b03.png', 1, NULL, 0, '2025-05-30 12:46:20'),
(36, 32, 'public/uploads/products/product_32_6839a89c14650.png', 0, NULL, 1, '2025-05-30 12:46:20'),
(37, 33, 'public/uploads/products/product_33_6839ae2283d42.png', 1, NULL, 0, '2025-05-30 13:09:54'),
(38, 33, 'public/uploads/products/product_33_6839ae2284c36.png', 0, NULL, 1, '2025-05-30 13:09:54'),
(39, 34, 'public/uploads/products/product_34_6839b35837185.png', 1, NULL, 0, '2025-05-30 13:32:08'),
(40, 35, 'public/uploads/products/product_35_6839b588762ca.png', 1, NULL, 0, '2025-05-30 13:41:28'),
(41, 35, 'public/uploads/products/product_35_6839b588774e8.png', 0, NULL, 1, '2025-05-30 13:41:28'),
(42, 36, 'public/uploads/products/product_36_6839ce04461ec.png', 1, NULL, 0, '2025-05-30 15:25:56'),
(43, 36, 'public/uploads/products/product_36_6839ce0446ac3.png', 0, NULL, 1, '2025-05-30 15:25:56'),
(44, 36, 'public/uploads/products/product_36_6839ce04472dd.png', 0, NULL, 2, '2025-05-30 15:25:56'),
(45, 37, 'public/uploads/products/product_37_6839d23a05071.png', 1, NULL, 0, '2025-05-30 15:43:54'),
(46, 37, 'public/uploads/products/product_37_6839d23a0596c.png', 0, NULL, 1, '2025-05-30 15:43:54'),
(47, 37, 'public/uploads/products/product_37_6839d23a06039.png', 0, NULL, 2, '2025-05-30 15:43:54'),
(48, 38, 'public/uploads/products/product_38_6839d48c9e469.png', 1, NULL, 0, '2025-05-30 15:53:48'),
(49, 38, 'public/uploads/products/product_38_6839d48c9f075.png', 0, NULL, 1, '2025-05-30 15:53:48'),
(50, 38, 'public/uploads/products/product_38_6839d48c9f92e.png', 0, NULL, 2, '2025-05-30 15:53:48'),
(51, 39, 'public/uploads/products/product_39_683a4b31cb154.png', 1, NULL, 0, '2025-05-31 00:20:01'),
(52, 39, 'public/uploads/products/product_39_683a4b31cc24a.png', 0, NULL, 1, '2025-05-31 00:20:01'),
(53, 40, 'public/uploads/products/product_40_683b09c203601.png', 1, NULL, 0, '2025-05-31 13:53:06'),
(54, 40, 'public/uploads/products/product_40_683b09c2041a9.png', 0, NULL, 1, '2025-05-31 13:53:06'),
(55, 40, 'public/uploads/products/product_40_683b09c2047a9.png', 0, NULL, 2, '2025-05-31 13:53:06'),
(56, 40, 'public/uploads/products/product_40_683b09c204e7e.png', 0, NULL, 3, '2025-05-31 13:53:06'),
(57, 41, 'public/uploads/products/product_41_683b1d98ab2c2.png', 1, NULL, 0, '2025-05-31 15:17:44'),
(58, 41, 'public/uploads/products/product_41_683b1d98abb49.png', 0, NULL, 1, '2025-05-31 15:17:44'),
(59, 41, 'public/uploads/products/product_41_683b1d98ac73f.png', 0, NULL, 2, '2025-05-31 15:17:44'),
(60, 41, 'public/uploads/products/product_41_683b1d98acda7.png', 0, NULL, 3, '2025-05-31 15:17:44'),
(61, 42, 'public/uploads/products/product_42_683b28e0b026e.png', 1, NULL, 0, '2025-05-31 16:05:52'),
(62, 42, 'public/uploads/products/product_42_683b28e0b09ee.png', 0, NULL, 1, '2025-05-31 16:05:52'),
(63, 42, 'public/uploads/products/product_42_683b28e0b0f07.png', 0, NULL, 2, '2025-05-31 16:05:52'),
(64, 42, 'public/uploads/products/product_42_683b28e0b147d.png', 0, NULL, 3, '2025-05-31 16:05:52'),
(65, 43, 'public/uploads/products/product_43_683b2b4f66003.png', 1, NULL, 0, '2025-05-31 16:16:15'),
(66, 43, 'public/uploads/products/product_43_683b2b4f66571.png', 0, NULL, 1, '2025-05-31 16:16:15'),
(67, 43, 'public/uploads/products/product_43_683b2b4f66b48.png', 0, NULL, 2, '2025-05-31 16:16:15'),
(68, 43, 'public/uploads/products/product_43_683b2b4f672c3.png', 0, NULL, 3, '2025-05-31 16:16:15'),
(69, 44, 'public/uploads/products/product_44_683de29357f81.png', 1, NULL, 0, '2025-06-02 17:42:43'),
(70, 44, 'public/uploads/products/product_44_683de29359124.png', 0, NULL, 1, '2025-06-02 17:42:43'),
(71, 44, 'public/uploads/products/product_44_683de293599ba.png', 0, NULL, 2, '2025-06-02 17:42:43'),
(72, 44, 'public/uploads/products/product_44_683de2935a407.png', 0, NULL, 3, '2025-06-02 17:42:43'),
(73, 45, 'public/uploads/products/product_45_683de2f3dad3d.png', 1, NULL, 0, '2025-06-02 17:44:19'),
(74, 45, 'public/uploads/products/product_45_683de2f3dc8da.png', 0, NULL, 1, '2025-06-02 17:44:19'),
(75, 45, 'public/uploads/products/product_45_683de2f3dd3ca.png', 0, NULL, 2, '2025-06-02 17:44:19'),
(76, 45, 'public/uploads/products/product_45_683de2f3ddce0.png', 0, NULL, 3, '2025-06-02 17:44:19'),
(77, 46, 'public/uploads/products/product_46_683de38e6d3ae.png', 1, NULL, 0, '2025-06-02 17:46:54'),
(78, 46, 'public/uploads/products/product_46_683de38e6dc80.png', 0, NULL, 1, '2025-06-02 17:46:54'),
(79, 46, 'public/uploads/products/product_46_683de38e6e9ba.png', 0, NULL, 2, '2025-06-02 17:46:54'),
(80, 46, 'public/uploads/products/product_46_683de38e6f3e5.png', 0, NULL, 3, '2025-06-02 17:46:54'),
(81, 47, 'public/uploads/products/product_47_683f1c97daa86.png', 1, NULL, 0, '2025-06-03 16:02:31'),
(82, 47, 'public/uploads/products/product_47_683f1c97dcfa1.png', 0, NULL, 1, '2025-06-03 16:02:31'),
(83, 47, 'public/uploads/products/product_47_683f1c97df1be.png', 0, NULL, 2, '2025-06-03 16:02:31'),
(84, 48, 'public/uploads/products/product_48_68b1d9854b11e.png', 1, NULL, 0, '2025-08-29 16:47:01'),
(85, 48, 'public/uploads/products/product_48_68b1d9854c243.png', 0, NULL, 1, '2025-08-29 16:47:01'),
(86, 48, 'public/uploads/products/product_48_68b1d9854ccf6.png', 0, NULL, 2, '2025-08-29 16:47:01'),
(87, 48, 'public/uploads/products/product_48_68b1d9854d85e.png', 0, NULL, 3, '2025-08-29 16:47:01'),
(88, 49, 'public/uploads/products/product_49_68be2342a94c4.png', 1, NULL, 0, '2025-09-08 00:28:50'),
(89, 49, 'public/uploads/products/product_49_68be2342aac35.png', 0, NULL, 1, '2025-09-08 00:28:50'),
(90, 49, 'public/uploads/products/product_49_68be2342acc64.png', 0, NULL, 2, '2025-09-08 00:28:50'),
(91, 49, 'public/uploads/products/product_49_68be2342ad814.png', 0, NULL, 3, '2025-09-08 00:28:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_offers`
--

CREATE TABLE `product_offers` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL COMMENT 'ID del producto individual (NULL si es oferta de drop)',
  `drop_id` int(11) DEFAULT NULL COMMENT 'ID del drop (NULL si es oferta de producto individual)',
  `discount_percentage` decimal(5,2) NOT NULL COMMENT 'Porcentaje de descuento',
  `offer_type` enum('single_product','single_drop','multiple_products','multiple_drops','general') DEFAULT 'single_product',
  `original_price` decimal(10,2) NOT NULL COMMENT 'Precio original',
  `discounted_price` decimal(10,2) NOT NULL COMMENT 'Precio con descuento',
  `start_date` datetime NOT NULL COMMENT 'Fecha de inicio de la oferta',
  `end_date` datetime NOT NULL COMMENT 'Fecha de fin de la oferta',
  `title` varchar(255) NOT NULL COMMENT 'Título de la oferta',
  `description` text DEFAULT NULL COMMENT 'Descripción de la oferta',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `admin_id` int(11) NOT NULL COMMENT 'Administrador que creó la oferta',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `product_offers`
--

INSERT INTO `product_offers` (`id`, `product_id`, `drop_id`, `discount_percentage`, `offer_type`, `original_price`, `discounted_price`, `start_date`, `end_date`, `title`, `description`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES
(4, NULL, NULL, 25.00, 'single_drop', 119266.67, 89500.00, '2025-06-02 13:00:00', '2025-06-03 13:00:00', 'Chrono time', 'Descuento por la salida del nuevo drop', 1, 1, '2025-06-02 17:53:32', '2025-06-02 17:53:32'),
(5, NULL, NULL, 25.00, 'single_drop', 125000.00, 93800.00, '2025-06-04 12:00:00', '2025-06-05 12:00:00', 'Monster', 'Por inauguración', 1, 1, '2025-06-04 15:12:07', '2025-06-04 15:12:07'),
(6, NULL, NULL, 25.00, 'single_drop', 125000.00, 93800.00, '2025-06-04 10:14:00', '2025-06-04 11:14:00', 'monster', 'monster', 1, 1, '2025-06-04 15:13:29', '2025-06-04 15:13:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `published_reviews`
--

CREATE TABLE `published_reviews` (
  `id` int(11) NOT NULL,
  `content` text NOT NULL,
  `rating` varchar(10) NOT NULL DEFAULT '⭐⭐⭐⭐⭐',
  `customer_name` varchar(100) NOT NULL,
  `status` enum('published','hidden','featured') NOT NULL DEFAULT 'published',
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `featured_at` timestamp NULL DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `report_configurations`
--

CREATE TABLE `report_configurations` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `report_type` enum('sales','inventory','employees','customers','financial') NOT NULL,
  `parameters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`parameters`)),
  `schedule` varchar(50) DEFAULT NULL COMMENT 'Programación automática (diario, semanal, etc.)',
  `recipients` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`recipients`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `video` varchar(255) DEFAULT NULL,
  `approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `rating`, `comment`, `image`, `video`, `approved`, `created_at`, `updated_at`) VALUES
(1, 29, 41, 4, 'Me encanto la figura tiene muchísimos detalles y una calidad increíble', 'public/uploads/reviews/images/image_683e5f15d5306.png', NULL, 1, '2025-06-03 02:33:57', '2025-06-03 05:09:06'),
(2, 27, 45, 4, 'Una chimba mi papa', 'public/uploads/reviews/images/image_683f21163fb59.jpg', NULL, 1, '2025-06-03 16:21:42', '2025-06-03 16:22:17'),
(3, 38, 48, 5, 'Me pareció genial los acabados y nivel de articulación de la figura, excelente trabajo', 'public/uploads/reviews/images/image_68b1eedcd20cb.png', NULL, 1, '2025-08-29 18:18:04', '2025-08-29 18:19:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `review_actions`
--

CREATE TABLE `review_actions` (
  `id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `action` enum('approve','reject') NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `sale_code` varchar(20) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `system_config`
--

CREATE TABLE `system_config` (
  `id` int(11) NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `system_config`
--

INSERT INTO `system_config` (`id`, `config_key`, `config_value`, `description`, `updated_at`) VALUES
(1, 'employee_commission_rate', '5.0', 'Porcentaje de comisión por defecto para empleados', '2025-05-31 20:37:26'),
(2, 'auto_assign_orders', '0', 'Asignación automática de pedidos (1 = activado, 0 = desactivado)', '2025-05-31 20:37:26'),
(3, 'order_timeout_hours', '48', 'Horas para timeout de pedidos sin asignar', '2025-05-31 20:37:26'),
(4, 'chat_enabled', '1', 'Sistema de chat habilitado (1 = sí, 0 = no)', '2025-05-31 20:37:26'),
(5, 'notification_email', 'admin@handhelhearts.com', 'Email para notificaciones del sistema', '2025-05-31 20:37:26'),
(6, 'max_file_upload_size', '10485760', 'Tamaño máximo de archivo para uploads (en bytes)', '2025-05-31 20:42:48'),
(7, 'allowed_file_types', 'jpg,jpeg,png,pdf,doc,docx', 'Tipos de archivo permitidos para uploads', '2025-05-31 20:42:48'),
(8, 'session_timeout', '28800', 'Tiempo de expiración de sesión (en segundos)', '2025-05-31 20:42:48'),
(9, 'enable_real_time_notifications', '1', 'Habilitar notificaciones en tiempo real', '2025-05-31 20:42:48'),
(10, 'max_chat_message_length', '1000', 'Longitud máxima de mensajes de chat', '2025-05-31 20:42:48'),
(11, 'employee_performance_tracking', '1', 'Habilitar seguimiento de rendimiento de empleados', '2025-05-31 20:42:48'),
(12, 'auto_backup_interval', '24', 'Intervalo de respaldo automático (en horas)', '2025-05-31 20:42:48'),
(13, 'maintenance_mode', '0', 'Modo de mantenimiento (1 = activado, 0 = desactivado)', '2025-05-31 20:42:48'),
(14, 'auto_payment_verification', '0', 'Verificación automática de pagos (1 = activado, 0 = desactivado)', '2025-06-01 17:33:38'),
(15, 'email_notifications_orders', '1', 'Envío de notificaciones por email para órdenes', '2025-06-01 17:33:38'),
(16, 'order_completion_days_alert', '7', 'Días para alerta de pedidos sin completar', '2025-06-01 17:33:38'),
(17, 'payment_verification_days_alert', '3', 'Días para alerta de pagos sin verificar', '2025-06-01 17:33:38'),
(18, 'automatic_status_updates', '0', 'Actualizaciones automáticas de estado de órdenes', '2025-06-01 17:33:38'),
(19, 'pdf_receipt_generation', '1', 'Generación automática de recibos PDF', '2025-06-01 17:33:38'),
(20, 'chat_file_max_size_mb', '5', 'Tamaño máximo de archivos en chat (MB)', '2025-06-01 17:33:38'),
(21, 'order_auto_assignment_algorithm', 'round_robin', 'Algoritmo de asignación automática (round_robin, workload_based)', '2025-06-01 17:33:38'),
(22, 'notification_auto_cleanup', '1', 'Limpieza automática de notificaciones antiguas habilitada', '2025-09-08 20:12:28'),
(23, 'notification_cleanup_days', '30', 'Días para mantener notificaciones leídas antes de eliminarlas', '2025-09-08 20:12:28'),
(24, 'notification_batch_size', '50', 'Número máximo de notificaciones a procesar por lote', '2025-09-08 20:12:28'),
(25, 'notification_email_queue', '1', 'Usar cola para notificaciones por email', '2025-09-08 20:12:28'),
(26, 'notification_retry_attempts', '3', 'Intentos de reenvío para notificaciones fallidas', '2025-09-08 20:12:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `system_messages`
--

CREATE TABLE `system_messages` (
  `id` int(11) NOT NULL,
  `type` enum('stock','order','review','drop','system') NOT NULL,
  `priority` tinyint(4) NOT NULL DEFAULT 3 COMMENT '1=Alta, 2=Media, 3=Baja',
  `message` text NOT NULL,
  `read_status` tinyint(1) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `assigned_to` int(11) DEFAULT NULL COMMENT 'ID del usuario asignado para gestionar el mensaje'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `payment_method` text DEFAULT NULL,
  `bank_details` text DEFAULT NULL,
  `identification` varchar(50) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `password` varchar(255) NOT NULL,
  `birthdate` date NOT NULL,
  `role` enum('admin','employee','client') DEFAULT 'client',
  `department` varchar(50) DEFAULT 'ventas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `email`, `username`, `first_name`, `last_name`, `phone`, `address`, `profile_image`, `last_login`, `photo`, `payment_method`, `bank_details`, `identification`, `age`, `status`, `password`, `birthdate`, `role`, `department`, `created_at`, `updated_at`) VALUES
(1, 'admin@handhelhearts.com', 'admin', 'Juan David', 'Ortiz Vera', '+57 300 123 4567', NULL, NULL, '2025-09-08 19:11:17', 'public/uploads/admin_photos/admin_682f8dcaba412.jpg', 'Transferencia bancaria, Nequi 317530271', 'Nequi - 300 123 4567', '1098765432', 20, 'active', '$2y$10$fBIuVcfS8PssSllmCWVRXu7YSPuf/YkXWIKd6UEHZ0.RYKt3YavsK', '2005-02-27', 'admin', 'ventas', '2025-05-14 15:38:56', '2025-09-08 19:11:17'),
(3, 'vahoko4987@marchub.com', 'perrateo3000', 'Carlos Mario', 'Sánchez Pérez', '+57 310 987 6543', NULL, NULL, NULL, NULL, 'Transferencia bancaria, Daviplata', 'Bancolombia - 310 987 6543', '9876543210', 25, 'inactive', '$2y$10$INoTGa4U6jmO2CZzn7UJKe7YlUZfyenJAGf0dwagUmhwXIJjZOe7O', '2007-08-15', 'client', 'ventas', '2025-05-20 02:03:42', '2025-05-22 19:40:30'),
(9, 'andressilva200510@gmail.com', 'Willy', 'william', 'silva', '+57 314 2121513', NULL, NULL, NULL, 'public/uploads/admin_photos/admin_68400446cbfaa.jpg', 'Nequi\r\nnumero de cuenta: 314 2121513', NULL, '8239082389', 20, 'active', '$2y$10$RLcgzv6seEqOs0n4faKoHO.vEE6YfUiwVWGtH6ajKbdk3NpXhxOLi', '2005-05-11', 'admin', 'ventas', '2025-05-22 14:37:20', '2025-06-04 13:53:00'),
(10, 'ana.gomez@example.com', 'anagomez', 'Ana María', 'Gómez Rodríguez', '+57 315 678 9012', NULL, NULL, NULL, NULL, 'Nequi 3156789012', NULL, '2345678901', 20, 'inactive', '$2y$10$uVZLBEui80DfnqZHuSDvL.mMFHoWGalkWehXm6z3IGyc/GwCKsqcm', '2005-04-10', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-25 22:55:35'),
(11, 'luis.torres@example.com', 'luistorres', 'Luis Carlos', 'Torres Méndez', '+57 318 345 6789', NULL, NULL, NULL, NULL, 'Bancolombia 4567890123', NULL, '3456789012', 19, 'inactive', '$2y$10$OCMYc0nh/3d9bU45kRIQcO5/6Nqr89L7I1mS.Ykxn71qqnGN4U2Em', '2005-07-22', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-25 22:55:31'),
(12, 'carolina.vargas@example.com', 'carovargas', 'Carolina', 'Vargas Sánchez', '+57 319 876 5432', NULL, NULL, NULL, NULL, 'Davivienda 5678901234', NULL, '4567890123', 19, 'inactive', '$2y$10$3tAYsg8BOEB6Wik/e.WEG.hNrRcn9owdRkMVs2rCZuiexLRnWpRnK', '2005-09-05', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-24 15:09:07'),
(13, 'pedro.ramirez@example.com', 'pedroram', 'Pedro Pablo', 'Ramírez López', '+57 320 112 2334', NULL, NULL, NULL, NULL, 'Nequi 3201122334, Bancolombia 6789012345', NULL, '5678901234', 19, 'inactive', '$2y$10$6gwcOx9brnqbMJeZNSuxWe6aYQhXY.ILcS/wPv1w.ZZKLRL3WqA9q', '2005-11-19', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-24 19:26:56'),
(14, 'maria.diaz@example.com', 'mafecastro', 'María Fernanda', 'Díaz Castro', '+57 321 445 5667', NULL, NULL, NULL, NULL, 'Transferencia bancaria BBVA 7890123456', NULL, '6789012345', 20, 'inactive', '$2y$10$GyjxfZawMBCR3F2n5BthAOn1VrSlpIgwiQvph3N7FQu64QdTS6sLC', '2005-03-03', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-24 19:26:56'),
(15, 'carlos.santos@example.com', 'carsantos', 'Carlos Andrés', 'Santos Jiménez', '+57 322 778 8990', NULL, NULL, NULL, NULL, 'Nequi 3227788990', NULL, '7890123456', 19, 'inactive', '$2y$10$GyN0eoaPIIhB.g8Yw1HMt.tOspwat9QR0vYnToV9xTRGQ2tRMzXoi', '2005-06-14', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-24 19:26:56'),
(16, 'laura.rojas@example.com', 'lauracam', 'Laura Camila', 'Rojas Peña', '+57 323 001 1223', NULL, NULL, NULL, NULL, 'Davivienda 9012345678', NULL, '8901234567', 19, 'inactive', '$2y$10$kbfwqG5XI/5CZSlokLgNfeD1/1agnSQtKeJ9n4kOSLvzx1NbDy29C', '2005-12-08', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-25 22:55:39'),
(17, 'sofia.mendoza@example.com', 'sofimendoza', 'Sofía Alejandra', 'Mendoza Ruiz', '+57 324 334 4556', NULL, NULL, NULL, NULL, 'Bancolombia 0123456789', NULL, '9012345678', 20, 'inactive', '$2y$10$dOqxNGHfA5EvYUeBkDGpc.KUSCewuKFubHUkTzfqlhdqhrM.Djkmi', '2005-01-29', 'client', 'ventas', '2025-05-24 14:18:53', '2025-05-25 22:55:43'),
(18, 'jortizv07@gmial.com', 'JuanJo', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$LOWPdHiIssUuZ9HxvFGxZehvowsHsT3gSUd/3y3yLntEFhjKjAHG2', '1972-04-25', 'client', 'ventas', '2025-05-24 14:59:55', '2025-05-24 14:59:55'),
(20, 'juan.vendedor@handhelhearts.com', 'juan_vendedor455', 'Juan Carlos', 'Pérez González', '+57 300 123 4567', NULL, NULL, NULL, NULL, '', NULL, '12345678', 20, 'inactive', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2004-11-30', 'client', 'ventas', '2025-05-24 21:57:46', '2025-05-25 20:50:19'),
(21, 'maria.produccion@handhelhearts.com', 'maria_produccion', 'María Elena', 'García López', '+57 310 987 6543', NULL, NULL, NULL, NULL, NULL, NULL, '87654321', NULL, 'inactive', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0000-00-00', 'client', 'produccion', '2025-05-24 21:57:46', '2025-05-25 20:50:19'),
(22, 'carlos.atencion@handhelhearts.com', 'carlos_atencion', 'Carlos Andrés', 'Martínez Ruiz', '+57 320 456 7890', NULL, NULL, NULL, NULL, NULL, NULL, '11223344', NULL, 'inactive', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0000-00-00', 'client', 'atencion_cliente', '2025-05-24 21:57:46', '2025-05-25 20:50:19'),
(23, 'ana.logistica@handhelhearts.com', 'ana_logistica', 'Ana Sofía', 'Rodríguez Vargas', '+57 315 789 0123', NULL, NULL, NULL, NULL, NULL, NULL, '99887766', NULL, 'inactive', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0000-00-00', 'client', 'logistica', '2025-05-24 21:57:46', '2025-05-30 00:50:54'),
(24, 'manolo0726castro@gmail.com', 'manolo', 'Manuel David', 'Castro Tocora', '3026781363', NULL, NULL, '2025-08-26 21:15:02', 'public/uploads/admin_photos/admin_683f1bb31b69a.png', 'Nequi: 3026781363', NULL, '1193364466', 22, 'inactive', '$2y$10$GFrzmalq7.c415DdSdfnAuabQJdDeOQV031zyMQhlVee8cV9RSFH6', '2003-07-26', 'client', 'ventas', '2025-05-25 01:06:44', '2025-08-29 16:20:30'),
(25, 'AndresSepulveda@gmail.com', 'SepulAndres', 'Andres Camilo', 'Sepulveda Moreno', '+57 320 7070301', NULL, NULL, '2025-06-02 14:57:08', 'public/uploads/admin_photos/admin_6833748612cb8.jpg', '', NULL, '4567390123', 20, 'inactive', '$2y$10$mBJ1KaJzy.XNmZEaax/OqeZ7GFwfn2JSai5kvICyAUI2wwG/LsLHa', '2005-01-11', 'client', 'produccion', '2025-05-25 19:50:30', '2025-09-04 00:29:07'),
(27, 'jitto@gmail.com', 'Jitto', NULL, NULL, NULL, NULL, NULL, '2025-08-26 01:56:45', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$otWNoiCZxnvvgQvmJD53fuMgh45mXNJHquYoioqMzWy40UmMY0AA.', '2010-04-13', 'client', 'ventas', '2025-05-31 00:22:27', '2025-08-26 01:56:45'),
(28, 'empleado@test.com', 'empleado_test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'inactive', '$2y$10$ejemplo_hash_password', '0000-00-00', 'client', 'ventas', '2025-05-31 19:41:41', '2025-06-03 15:44:07'),
(29, 'Jambo@gmail.com', 'Jambo', NULL, NULL, NULL, NULL, NULL, '2025-06-03 15:40:44', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$Y8zQ40axvpGLhFdfvAjc8.XGi.XZCWZdwEs5HgBggr4g/pPQ8Slh.', '2005-06-16', 'client', 'ventas', '2025-06-01 22:17:55', '2025-06-03 15:40:44'),
(30, 'Temperro@gmail.com', 'Carrero', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$t5deFzH.O3KxT3ApHKd3qeCgJj2nl1ZAErK6BstHicUsyQgeMiKRO', '2010-06-12', 'client', 'ventas', '2025-06-03 05:30:34', '2025-06-03 05:30:34'),
(31, 'culicans@gmail.com', 'Carrero2', NULL, NULL, NULL, NULL, NULL, '2025-06-03 06:08:46', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$3WuP927tieXKpjfuCVRDcuuE5LoDKGL0iCjfSu2ykCgrCXRSvl3hq', '2010-09-12', 'client', 'ventas', '2025-06-03 06:08:36', '2025-06-03 06:08:46'),
(32, 'scarlosmario54@gmail.com', 'carlos', NULL, NULL, NULL, NULL, NULL, '2025-06-03 15:43:03', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$dDeQYGlpiGsN2C.z3sIEfOK.bZM4o.xStUOFbkIoVgKanrESLg/dK', '2005-05-26', 'client', 'ventas', '2025-06-03 15:42:31', '2025-06-03 15:43:03'),
(33, 'jmchinchilla@unicesar.edu.co', 'JesusM', 'Jesus Manuel', 'Chinchilla Molina', '+57 3143457326', NULL, NULL, NULL, 'public/uploads/admin_photos/admin_683f19b6c9021.jpg', 'nequi 3143457326', NULL, '1092982323', 19, 'inactive', '$2y$10$iHQCDUUjTaaR5XYgT1gq3OpHLVFwjpkkm/pJTu1dTKuFSV4Ocrmea', '2005-09-23', 'client', 'ventas', '2025-06-03 15:50:14', '2025-06-03 15:58:55'),
(34, 'josejorgesilva@gmail.com', 'Dolimar', 'Jose Jorge', 'Silva Niebles', '+57 3226655564', NULL, NULL, NULL, 'public/uploads/admin_photos/admin_683f1b38560a0.png', 'Nequi 3226655564', NULL, '1065871548', 21, 'inactive', '$2y$10$v4EnqtTJii3JnPzn08ybj.37YJ1Sl0oOmQQDj6oOH17XhGxbiFIlK', '2003-12-28', 'client', 'ventas', '2025-06-03 15:56:40', '2025-09-04 02:44:47'),
(35, 'jajelols@gmail.com', 'Alejo', NULL, NULL, NULL, NULL, NULL, '2025-08-26 01:41:01', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$uSqer61h4f4G.WJQlc882ulm38Rnn7u51DBo3dUtlK0J41iHRMqrS', '2004-02-12', 'client', 'ventas', '2025-06-04 14:02:47', '2025-08-26 01:41:01'),
(36, 'jdortizv@gmail.com', 'JuanO', NULL, NULL, NULL, NULL, NULL, '2025-08-26 01:01:21', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$3tN3n.DlDYFdb7LCb88F2.//TdyadBLp6xTZ/A.iAifHsOE2UXA9y', '2005-02-05', 'client', 'ventas', '2025-08-26 01:00:58', '2025-08-26 01:01:21'),
(37, 'adminr2@handhelhearts.com', 'JDAdmin', NULL, NULL, NULL, NULL, NULL, '2025-08-26 20:35:17', NULL, NULL, NULL, NULL, NULL, 'inactive', '$2y$10$cdx8.M/Cc2tkRK4fRFK3ruM2HFgFvRwoklIryBmkrOZgYY18rZxLi', '2005-02-27', 'client', 'ventas', '2025-08-26 20:33:54', '2025-09-04 02:44:40'),
(38, 'yustarsito@handle.com', 'Yusi', NULL, NULL, NULL, NULL, NULL, '2025-09-08 23:23:07', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$yB4llZVCbZ6rAPCxE0sgj.AuJqN2Qu6IcLPTsRhfRndhJsFEQTxum', '2011-04-28', 'client', 'ventas', '2025-08-29 15:49:00', '2025-09-08 23:23:07'),
(39, 'lezama@gmail.com', 'Alejo23', 'Jose Alejandro', 'Lezama suares', '+57 314 2121513', NULL, NULL, '2025-08-29 18:05:37', NULL, 'acepta efectivo', NULL, '2342302394', 21, 'inactive', '$2y$10$EMrRWmhqgge8WKcNKQRg7OJOWiAJnbMpBQhCKvqskth9nfSzefBD2', '2004-02-21', 'client', 'ventas', '2025-08-29 16:02:14', '2025-09-04 00:29:07'),
(40, 'andresesepulveda@gmail.com', 'Andresss12', 'Andres Camilo', 'Sepulveda Moreno', '+57 320 7070301', NULL, NULL, NULL, NULL, 'Nequi: 123124123123\r\nTambien acepta efectivo', NULL, '8239082389', 20, 'active', '$2y$10$5LrIYR2asdtG/FswT7TsSuKcXSSAqqebDHmeGbwz2ZUYTF3/sDVh.', '2005-01-11', 'admin', 'ventas', '2025-09-04 22:50:26', '2025-09-04 23:20:04'),
(41, 'teyoj16338@futurejs.com', 'andrisi', 'Andres Camilo', 'yoyoy', '+57 320 7888739', NULL, NULL, '2025-09-08 23:22:05', NULL, '3qf4341rgt3rgf5q', NULL, '12345678', 13, 'active', '$2y$10$oOScNI0O9A6Jt16ctE/hbOmOGAwXOPgHcikdj0wvjuVhoEHhcKDUK', '2012-08-16', 'employee', 'logistica', '2025-09-04 23:43:47', '2025-09-08 23:22:05');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_activity_logs`
--

CREATE TABLE `user_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `alias` varchar(100) NOT NULL COMMENT 'Nombre descriptivo de la dirección (Casa, Trabajo, etc.)',
  `department` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `address` text NOT NULL COMMENT 'Dirección completa',
  `is_default` tinyint(1) DEFAULT 0 COMMENT '1 si es la dirección predeterminada',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `user_addresses`
--
DELIMITER $$
CREATE TRIGGER `tr_user_address_created` AFTER INSERT ON `user_addresses` FOR EACH ROW BEGIN
    INSERT INTO user_activity_logs (user_id, action, description, created_at)
    VALUES (NEW.user_id, 'Dirección Creada', CONCAT('Nueva dirección: ', NEW.alias), NOW());
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_user_address_default_check` BEFORE UPDATE ON `user_addresses` FOR EACH ROW BEGIN
    IF NEW.is_default = 1 AND OLD.is_default = 0 THEN
        UPDATE user_addresses 
        SET is_default = 0 
        WHERE user_id = NEW.user_id AND id != NEW.id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_user_address_deleted` AFTER DELETE ON `user_addresses` FOR EACH ROW BEGIN
    INSERT INTO user_activity_logs (user_id, action, description, created_at)
    VALUES (OLD.user_id, 'Dirección Eliminada', CONCAT('Dirección eliminada: ', OLD.alias), NOW());
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `user_address_stats`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `user_address_stats` (
`user_id` int(11)
,`username` varchar(50)
,`first_name` varchar(100)
,`last_name` varchar(100)
,`total_addresses` bigint(21)
,`has_default_address` decimal(25,0)
,`last_address_added` timestamp
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_cart`
--

CREATE TABLE `user_cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `user_cart`
--

INSERT INTO `user_cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(111, 36, 42, 1, '2025-08-26 01:36:06', '2025-08-26 01:36:06'),
(112, 36, 33, 1, '2025-08-26 01:36:06', '2025-08-26 01:36:06'),
(113, 36, 45, 1, '2025-08-26 01:36:06', '2025-08-26 01:36:06'),
(114, 35, 41, 1, '2025-08-26 01:41:01', '2025-08-26 01:41:01'),
(115, 35, 43, 1, '2025-08-26 01:41:01', '2025-08-26 01:41:01'),
(116, 27, 36, 1, '2025-08-26 01:56:45', '2025-08-26 01:56:45'),
(117, 27, 38, 1, '2025-08-26 01:56:45', '2025-08-26 01:56:45'),
(164, 1, 27, 1, '2025-09-08 19:11:17', '2025-09-08 19:11:17'),
(165, 1, 38, 1, '2025-09-08 19:11:17', '2025-09-08 19:11:17'),
(169, 38, 41, 1, '2025-09-08 23:23:07', '2025-09-08 23:23:07'),
(170, 38, 42, 1, '2025-09-08 23:23:07', '2025-09-08 23:23:07'),
(171, 38, 43, 1, '2025-09-08 23:23:07', '2025-09-08 23:23:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_notification_preferences`
--

CREATE TABLE `user_notification_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` varchar(100) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `email_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `push_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `user_notification_preferences`
--

INSERT INTO `user_notification_preferences` (`id`, `user_id`, `notification_type`, `enabled`, `email_enabled`, `push_enabled`, `created_at`, `updated_at`) VALUES
(1, 1, 'low_stock', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(2, 9, 'low_stock', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(3, 40, 'low_stock', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(4, 1, 'payment_review', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(5, 9, 'payment_review', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(6, 40, 'payment_review', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(7, 1, 'review_request', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(8, 9, 'review_request', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(9, 40, 'review_request', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(10, 41, 'order_assigned', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(11, 41, 'new_message', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(12, 41, 'payment_update', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26'),
(13, 41, 'commission_update', 1, 1, 1, '2025-09-08 19:40:26', '2025-09-08 19:40:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `preference_key` varchar(100) NOT NULL,
  `preference_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `view_employee_performance`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `view_employee_performance` (
`employee_id` int(11)
,`employee_name` varchar(50)
,`department` varchar(50)
,`total_orders` bigint(21)
,`completed_orders` bigint(21)
,`active_orders` bigint(21)
,`total_revenue` decimal(32,2)
,`avg_completion_hours` decimal(24,4)
,`total_commissions` decimal(32,2)
,`review_actions` bigint(21)
,`last_login` timestamp
,`employee_since` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `view_employee_stats`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `view_employee_stats` (
`employee_id` int(11)
,`employee_name` varchar(50)
,`total_orders` bigint(21)
,`completed_orders` bigint(21)
,`active_orders` bigint(21)
,`total_revenue` decimal(32,2)
,`total_commissions` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `view_orders_complete`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `view_orders_complete` (
`id` int(11)
,`user_id` int(11)
,`assigned_employee_id` int(11)
,`customer_name` varchar(200)
,`customer_phone` varchar(20)
,`department` varchar(100)
,`municipality` varchar(100)
,`postal_code` varchar(10)
,`total_amount` decimal(10,2)
,`shipping_cost` decimal(10,2)
,`subtotal` decimal(10,2)
,`discount_amount` decimal(10,2)
,`status` enum('pending','assigned','paid','ready','designing','manufacturing','finished','shipped','delivered')
,`shipping_address` text
,`contact_phone` varchar(20)
,`created_at` timestamp
,`updated_at` timestamp
,`customer_email` varchar(255)
,`employee_name` varchar(50)
,`employee_email` varchar(255)
,`total_items` bigint(21)
,`product_names` mediumtext
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `view_order_statistics`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `view_order_statistics` (
`order_date` date
,`total_orders` bigint(21)
,`pending_orders` bigint(21)
,`completed_orders` bigint(21)
,`assigned_orders` bigint(21)
,`total_revenue` decimal(32,2)
,`avg_order_value` decimal(14,6)
,`unique_customers` bigint(21)
,`active_employees` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `view_unread_system_messages`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `view_unread_system_messages` (
`id` int(11)
,`type` enum('stock','order','review','drop','system')
,`priority` tinyint(4)
,`message` text
,`read_status` tinyint(1)
,`user_id` int(11)
,`created_at` timestamp
,`assigned_to` int(11)
,`assigned_to_name` varchar(50)
,`hours_pending` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_employee_performance_enhanced`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_employee_performance_enhanced` (
`employee_id` int(11)
,`username` varchar(50)
,`full_name` varchar(201)
,`department` varchar(50)
,`phone` varchar(20)
,`employee_status` enum('active','inactive')
,`total_orders_assigned` bigint(21)
,`orders_completed` bigint(21)
,`orders_active` bigint(21)
,`orders_pending` bigint(21)
,`total_revenue` decimal(32,2)
,`avg_order_value` decimal(14,6)
,`avg_completion_days` decimal(10,4)
,`first_order_date` timestamp
,`last_order_date` timestamp
,`last_login` timestamp
,`completion_rate_percentage` decimal(26,2)
,`total_commissions` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_notifications_with_user_info`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_notifications_with_user_info` (
`id` int(11)
,`user_id` int(11)
,`title` varchar(255)
,`message` text
,`type` enum('info','success','warning','error','low_stock','payment_review','review_request','order_assigned','new_message','payment_update','deadline_reminder','commission_update','system_alert')
,`priority` enum('low','medium','high','urgent')
,`category` varchar(100)
,`is_read` tinyint(1)
,`action_url` varchar(500)
,`metadata` longtext
,`created_at` timestamp
,`read_at` timestamp
,`username` varchar(50)
,`first_name` varchar(100)
,`last_name` varchar(100)
,`email` varchar(255)
,`role` enum('admin','employee','client')
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_notification_type_statistics`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_notification_type_statistics` (
`type` enum('info','success','warning','error','low_stock','payment_review','review_request','order_assigned','new_message','payment_update','deadline_reminder','commission_update','system_alert')
,`total_count` bigint(21)
,`unread_count` bigint(21)
,`today_count` bigint(21)
,`last_notification` timestamp
,`avg_read_time_minutes` decimal(24,4)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_offers_with_targets`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_offers_with_targets` (
`id` int(11)
,`product_id` int(11)
,`drop_id` int(11)
,`discount_percentage` decimal(5,2)
,`offer_type` enum('single_product','single_drop','multiple_products','multiple_drops','general')
,`original_price` decimal(10,2)
,`discounted_price` decimal(10,2)
,`start_date` datetime
,`end_date` datetime
,`title` varchar(255)
,`description` text
,`is_active` tinyint(1)
,`admin_id` int(11)
,`created_at` timestamp
,`updated_at` timestamp
,`associated_products` mediumtext
,`product_count` bigint(21)
,`associated_drops` mediumtext
,`drop_count` bigint(21)
,`category_ids` longtext
,`include_independent` tinyint(1)
,`include_drops` tinyint(1)
,`calculated_offer_type` varchar(17)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_sales_complete_report`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_sales_complete_report` (
`order_id` int(11)
,`order_number` varchar(5)
,`customer_name` varchar(200)
,`customer_email` varchar(255)
,`customer_phone` varchar(20)
,`total_amount` decimal(10,2)
,`subtotal` decimal(10,2)
,`shipping_cost` decimal(10,2)
,`discount_amount` decimal(10,2)
,`order_status` enum('pending','assigned','paid','ready','designing','manufacturing','finished','shipped','delivered')
,`department` varchar(100)
,`municipality` varchar(100)
,`shipping_address` text
,`order_date` timestamp
,`last_update` timestamp
,`paid_at` timestamp
,`shipped_at` timestamp
,`delivered_at` timestamp
,`employee_username` varchar(50)
,`employee_name` varchar(201)
,`employee_department` varchar(50)
,`payment_status` enum('pending','verified','rejected')
,`payment_method` enum('bank_transfer','nequi','daviplata','cash','other')
,`payment_reference` varchar(100)
,`payment_amount` decimal(10,2)
,`payment_uploaded` timestamp
,`payment_verified` timestamp
,`verified_by_username` varchar(50)
,`verified_by_name` varchar(201)
,`products_summary` mediumtext
,`total_items` bigint(21)
,`days_since_order` int(7)
,`days_to_payment` int(7)
,`days_payment_to_delivery` int(7)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `contact_messages_stats`
--
DROP TABLE IF EXISTS `contact_messages_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `contact_messages_stats`  AS SELECT count(0) AS `total_messages`, count(case when `contact_messages`.`status` = 'pending' then 1 end) AS `pending_messages`, count(case when `contact_messages`.`status` = 'read' then 1 end) AS `read_messages`, count(case when `contact_messages`.`status` = 'replied' then 1 end) AS `replied_messages`, count(case when `contact_messages`.`status` = 'closed' then 1 end) AS `closed_messages`, count(case when `contact_messages`.`created_at` >= current_timestamp() - interval 7 day then 1 end) AS `messages_this_week`, count(case when `contact_messages`.`created_at` >= current_timestamp() - interval 30 day then 1 end) AS `messages_this_month`, avg(case when `contact_messages`.`replied_at` is not null then timestampdiff(HOUR,`contact_messages`.`created_at`,`contact_messages`.`replied_at`) end) AS `avg_response_time_hours` FROM `contact_messages` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `user_address_stats`
--
DROP TABLE IF EXISTS `user_address_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_address_stats`  AS SELECT `u`.`id` AS `user_id`, `u`.`username` AS `username`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, count(`ua`.`id`) AS `total_addresses`, sum(`ua`.`is_default`) AS `has_default_address`, max(`ua`.`created_at`) AS `last_address_added` FROM (`users` `u` left join `user_addresses` `ua` on(`u`.`id` = `ua`.`user_id`)) WHERE `u`.`status` = 'active' GROUP BY `u`.`id`, `u`.`username`, `u`.`first_name`, `u`.`last_name` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `view_employee_performance`
--
DROP TABLE IF EXISTS `view_employee_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_employee_performance`  AS SELECT `u`.`id` AS `employee_id`, `u`.`username` AS `employee_name`, `u`.`department` AS `department`, count(distinct `o`.`id`) AS `total_orders`, count(distinct case when `o`.`status` = 'completed' then `o`.`id` end) AS `completed_orders`, count(distinct case when `o`.`status` in ('assigned','design','creation','finishing','shipping') then `o`.`id` end) AS `active_orders`, coalesce(sum(case when `o`.`status` = 'completed' then `o`.`total_amount` end),0) AS `total_revenue`, coalesce(avg(case when `o`.`status` = 'completed' then timestampdiff(HOUR,`o`.`assigned_at`,`o`.`updated_at`) end),0) AS `avg_completion_hours`, coalesce(sum(`ec`.`commission_amount`),0) AS `total_commissions`, count(distinct `ra`.`id`) AS `review_actions`, `u`.`last_login` AS `last_login`, `u`.`created_at` AS `employee_since` FROM (((`users` `u` left join `orders` `o` on(`u`.`id` = `o`.`assigned_employee_id`)) left join `employee_commissions` `ec` on(`u`.`id` = `ec`.`employee_id` and `ec`.`status` = 'paid')) left join `review_actions` `ra` on(`u`.`id` = `ra`.`employee_id`)) WHERE `u`.`role` = 'employee' AND `u`.`status` = 'active' GROUP BY `u`.`id`, `u`.`username`, `u`.`department`, `u`.`last_login`, `u`.`created_at` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `view_employee_stats`
--
DROP TABLE IF EXISTS `view_employee_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_employee_stats`  AS SELECT `u`.`id` AS `employee_id`, `u`.`username` AS `employee_name`, count(`o`.`id`) AS `total_orders`, count(case when `o`.`status` = 'completed' then 1 end) AS `completed_orders`, count(case when `o`.`status` in ('assigned','design','creation','finishing','shipping') then 1 end) AS `active_orders`, coalesce(sum(case when `o`.`status` = 'completed' then `o`.`total_amount` end),0) AS `total_revenue`, coalesce(sum(`ec`.`commission_amount`),0) AS `total_commissions` FROM ((`users` `u` left join `orders` `o` on(`u`.`id` = `o`.`assigned_employee_id`)) left join `employee_commissions` `ec` on(`u`.`id` = `ec`.`employee_id` and `ec`.`status` = 'paid')) WHERE `u`.`role` = 'employee' GROUP BY `u`.`id` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `view_orders_complete`
--
DROP TABLE IF EXISTS `view_orders_complete`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_orders_complete`  AS SELECT `o`.`id` AS `id`, `o`.`user_id` AS `user_id`, `o`.`assigned_employee_id` AS `assigned_employee_id`, `o`.`customer_name` AS `customer_name`, `o`.`customer_phone` AS `customer_phone`, `o`.`department` AS `department`, `o`.`municipality` AS `municipality`, `o`.`postal_code` AS `postal_code`, `o`.`total_amount` AS `total_amount`, `o`.`shipping_cost` AS `shipping_cost`, `o`.`subtotal` AS `subtotal`, `o`.`discount_amount` AS `discount_amount`, `o`.`status` AS `status`, `o`.`shipping_address` AS `shipping_address`, `o`.`contact_phone` AS `contact_phone`, `o`.`created_at` AS `created_at`, `o`.`updated_at` AS `updated_at`, `u`.`email` AS `customer_email`, `e`.`username` AS `employee_name`, `e`.`email` AS `employee_email`, count(`oi`.`id`) AS `total_items`, group_concat(`p`.`name` separator ', ') AS `product_names` FROM ((((`orders` `o` left join `users` `u` on(`o`.`user_id` = `u`.`id`)) left join `users` `e` on(`o`.`assigned_employee_id` = `e`.`id`)) left join `order_items` `oi` on(`o`.`id` = `oi`.`order_id`)) left join `products` `p` on(`oi`.`product_id` = `p`.`id`)) GROUP BY `o`.`id` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `view_order_statistics`
--
DROP TABLE IF EXISTS `view_order_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_order_statistics`  AS SELECT cast(`o`.`created_at` as date) AS `order_date`, count(0) AS `total_orders`, count(case when `o`.`status` = 'pending' then 1 end) AS `pending_orders`, count(case when `o`.`status` = 'delivered' then 1 end) AS `completed_orders`, count(case when `o`.`assigned_employee_id` is not null then 1 end) AS `assigned_orders`, sum(`o`.`total_amount`) AS `total_revenue`, avg(`o`.`total_amount`) AS `avg_order_value`, count(distinct `o`.`user_id`) AS `unique_customers`, count(distinct `o`.`assigned_employee_id`) AS `active_employees` FROM `orders` AS `o` GROUP BY cast(`o`.`created_at` as date) ORDER BY cast(`o`.`created_at` as date) DESC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `view_unread_system_messages`
--
DROP TABLE IF EXISTS `view_unread_system_messages`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_unread_system_messages`  AS SELECT `sm`.`id` AS `id`, `sm`.`type` AS `type`, `sm`.`priority` AS `priority`, `sm`.`message` AS `message`, `sm`.`read_status` AS `read_status`, `sm`.`user_id` AS `user_id`, `sm`.`created_at` AS `created_at`, `sm`.`assigned_to` AS `assigned_to`, CASE WHEN `sm`.`assigned_to` is not null THEN `u`.`username` ELSE 'No asignado' END AS `assigned_to_name`, timestampdiff(HOUR,`sm`.`created_at`,current_timestamp()) AS `hours_pending` FROM (`system_messages` `sm` left join `users` `u` on(`sm`.`assigned_to` = `u`.`id`)) WHERE `sm`.`read_status` = 0 ORDER BY field(`sm`.`priority`,'urgent','high','medium','low') ASC, `sm`.`created_at` ASC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_employee_performance_enhanced`
--
DROP TABLE IF EXISTS `v_employee_performance_enhanced`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_employee_performance_enhanced`  AS SELECT `e`.`id` AS `employee_id`, `e`.`username` AS `username`, concat(`e`.`first_name`,' ',`e`.`last_name`) AS `full_name`, `e`.`department` AS `department`, `e`.`phone` AS `phone`, `e`.`status` AS `employee_status`, count(`o`.`id`) AS `total_orders_assigned`, count(case when `o`.`status` = 'delivered' then 1 end) AS `orders_completed`, count(case when `o`.`status` in ('paid','designing','manufacturing','finished','shipped') then 1 end) AS `orders_active`, count(case when `o`.`status` = 'pending' then 1 end) AS `orders_pending`, coalesce(sum(case when `o`.`status` = 'delivered' then `o`.`total_amount` end),0) AS `total_revenue`, coalesce(avg(case when `o`.`status` = 'delivered' then `o`.`total_amount` end),0) AS `avg_order_value`, coalesce(avg(case when `o`.`status` = 'delivered' and `o`.`paid_at` is not null and `o`.`delivered_at` is not null then to_days(`o`.`delivered_at`) - to_days(`o`.`paid_at`) end),0) AS `avg_completion_days`, min(`o`.`created_at`) AS `first_order_date`, max(`o`.`created_at`) AS `last_order_date`, `e`.`last_login` AS `last_login`, CASE WHEN count(`o`.`id`) > 0 THEN round(count(case when `o`.`status` = 'delivered' then 1 end) * 100.0 / count(`o`.`id`),2) ELSE 0 END AS `completion_rate_percentage`, coalesce(sum(`ec`.`commission_amount`),0) AS `total_commissions` FROM ((`users` `e` left join `orders` `o` on(`e`.`id` = `o`.`assigned_employee_id`)) left join `employee_commissions` `ec` on(`e`.`id` = `ec`.`employee_id` and `ec`.`status` = 'paid')) WHERE `e`.`role` = 'employee' GROUP BY `e`.`id`, `e`.`username`, `e`.`first_name`, `e`.`last_name`, `e`.`department`, `e`.`phone`, `e`.`status`, `e`.`last_login` ORDER BY coalesce(sum(case when `o`.`status` = 'delivered' then `o`.`total_amount` end),0) DESC, count(case when `o`.`status` = 'delivered' then 1 end) DESC ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_notifications_with_user_info`
--
DROP TABLE IF EXISTS `v_notifications_with_user_info`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_notifications_with_user_info`  AS SELECT `n`.`id` AS `id`, `n`.`user_id` AS `user_id`, `n`.`title` AS `title`, `n`.`message` AS `message`, `n`.`type` AS `type`, `n`.`priority` AS `priority`, `n`.`category` AS `category`, `n`.`is_read` AS `is_read`, `n`.`action_url` AS `action_url`, `n`.`metadata` AS `metadata`, `n`.`created_at` AS `created_at`, `n`.`read_at` AS `read_at`, `u`.`username` AS `username`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`email` AS `email`, `u`.`role` AS `role` FROM (`notifications` `n` join `users` `u` on(`n`.`user_id` = `u`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_notification_type_statistics`
--
DROP TABLE IF EXISTS `v_notification_type_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_notification_type_statistics`  AS SELECT `notifications`.`type` AS `type`, count(0) AS `total_count`, count(case when `notifications`.`is_read` = 0 then 1 end) AS `unread_count`, count(case when cast(`notifications`.`created_at` as date) = curdate() then 1 end) AS `today_count`, max(`notifications`.`created_at`) AS `last_notification`, avg(timestampdiff(MINUTE,`notifications`.`created_at`,coalesce(`notifications`.`read_at`,current_timestamp()))) AS `avg_read_time_minutes` FROM `notifications` GROUP BY `notifications`.`type` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_offers_with_targets`
--
DROP TABLE IF EXISTS `v_offers_with_targets`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_offers_with_targets`  AS SELECT `po`.`id` AS `id`, `po`.`product_id` AS `product_id`, `po`.`drop_id` AS `drop_id`, `po`.`discount_percentage` AS `discount_percentage`, `po`.`offer_type` AS `offer_type`, `po`.`original_price` AS `original_price`, `po`.`discounted_price` AS `discounted_price`, `po`.`start_date` AS `start_date`, `po`.`end_date` AS `end_date`, `po`.`title` AS `title`, `po`.`description` AS `description`, `po`.`is_active` AS `is_active`, `po`.`admin_id` AS `admin_id`, `po`.`created_at` AS `created_at`, `po`.`updated_at` AS `updated_at`, group_concat(distinct concat(`p`.`id`,':',`p`.`name`) order by `p`.`name` ASC separator '|') AS `associated_products`, count(distinct `op`.`product_id`) AS `product_count`, group_concat(distinct concat(`ad`.`id`,':',`ad`.`drop_name`) order by `ad`.`drop_name` ASC separator '|') AS `associated_drops`, count(distinct `od`.`drop_id`) AS `drop_count`, `ogc`.`category_ids` AS `category_ids`, `ogc`.`include_independent` AS `include_independent`, `ogc`.`include_drops` AS `include_drops`, CASE WHEN `ogc`.`offer_id` is not null THEN 'general' WHEN count(distinct `op`.`product_id`) > 1 THEN 'multiple_products' WHEN count(distinct `od`.`drop_id`) > 1 THEN 'multiple_drops' WHEN count(distinct `op`.`product_id`) = 1 THEN 'single_product' WHEN count(distinct `od`.`drop_id`) = 1 THEN 'single_drop' ELSE 'unknown' END AS `calculated_offer_type` FROM (((((`product_offers` `po` left join `offer_products` `op` on(`po`.`id` = `op`.`offer_id`)) left join `products` `p` on(`op`.`product_id` = `p`.`id` and `p`.`status` = 'active')) left join `offer_drops` `od` on(`po`.`id` = `od`.`offer_id`)) left join `admin_drops` `ad` on(`od`.`drop_id` = `ad`.`id` and `ad`.`status` = 'active')) left join `offer_general_config` `ogc` on(`po`.`id` = `ogc`.`offer_id`)) GROUP BY `po`.`id`, `ogc`.`category_ids`, `ogc`.`include_independent`, `ogc`.`include_drops` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_sales_complete_report`
--
DROP TABLE IF EXISTS `v_sales_complete_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_sales_complete_report`  AS SELECT `o`.`id` AS `order_id`, lpad(`o`.`id`,5,'0') AS `order_number`, `o`.`customer_name` AS `customer_name`, `u`.`email` AS `customer_email`, `o`.`customer_phone` AS `customer_phone`, `o`.`total_amount` AS `total_amount`, `o`.`subtotal` AS `subtotal`, `o`.`shipping_cost` AS `shipping_cost`, `o`.`discount_amount` AS `discount_amount`, `o`.`status` AS `order_status`, `o`.`department` AS `department`, `o`.`municipality` AS `municipality`, `o`.`shipping_address` AS `shipping_address`, `o`.`created_at` AS `order_date`, `o`.`updated_at` AS `last_update`, `o`.`paid_at` AS `paid_at`, `o`.`shipped_at` AS `shipped_at`, `o`.`delivered_at` AS `delivered_at`, `e`.`username` AS `employee_username`, concat(`e`.`first_name`,' ',`e`.`last_name`) AS `employee_name`, `e`.`department` AS `employee_department`, `pc`.`status` AS `payment_status`, `pc`.`payment_method` AS `payment_method`, `pc`.`payment_reference` AS `payment_reference`, `pc`.`payment_amount` AS `payment_amount`, `pc`.`uploaded_at` AS `payment_uploaded`, `pc`.`verified_at` AS `payment_verified`, `v`.`username` AS `verified_by_username`, concat(`v`.`first_name`,' ',`v`.`last_name`) AS `verified_by_name`, group_concat(concat(`od`.`product_name`,' (x',`od`.`quantity`,')') separator ', ') AS `products_summary`, count(`od`.`id`) AS `total_items`, to_days(coalesce(`o`.`delivered_at`,current_timestamp())) - to_days(`o`.`created_at`) AS `days_since_order`, CASE WHEN `o`.`paid_at` is not null THEN to_days(`o`.`paid_at`) - to_days(`o`.`created_at`) ELSE NULL END AS `days_to_payment`, CASE WHEN `o`.`delivered_at` is not null THEN to_days(`o`.`delivered_at`) - to_days(`o`.`paid_at`) ELSE NULL END AS `days_payment_to_delivery` FROM (((((`orders` `o` left join `users` `u` on(`o`.`user_id` = `u`.`id`)) left join `users` `e` on(`o`.`assigned_employee_id` = `e`.`id`)) left join `payment_confirmations` `pc` on(`o`.`id` = `pc`.`order_id`)) left join `users` `v` on(`pc`.`verified_by` = `v`.`id`)) left join `order_details` `od` on(`o`.`id` = `od`.`order_id`)) GROUP BY `o`.`id` ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_session` (`session_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_last_activity` (`last_activity`);

--
-- Indices de la tabla `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_logs_search` (`user_id`,`action`,`created_at`);

--
-- Indices de la tabla `admin_drops`
--
ALTER TABLE `admin_drops`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_status_featured` (`status`,`is_featured`),
  ADD KEY `idx_dates` (`start_date`,`end_date`);
ALTER TABLE `admin_drops` ADD FULLTEXT KEY `drop_name` (`drop_name`,`description`);
ALTER TABLE `admin_drops` ADD FULLTEXT KEY `drop_name_2` (`drop_name`);
ALTER TABLE `admin_drops` ADD FULLTEXT KEY `description` (`description`);

--
-- Indices de la tabla `admin_sales_tracking`
--
ALTER TABLE `admin_sales_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indices de la tabla `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_subject` (`subject`),
  ADD KEY `fk_replied_by` (`replied_by`);

--
-- Indices de la tabla `delivery_confirmations`
--
ALTER TABLE `delivery_confirmations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_confirmed_by` (`confirmed_by`),
  ADD KEY `idx_delivery_confirmations_type_date` (`confirmation_type`,`created_at`);

--
-- Indices de la tabla `department_changes`
--
ALTER TABLE `department_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `idx_employee_changes` (`employee_id`),
  ADD KEY `idx_change_date` (`created_at`);

--
-- Indices de la tabla `drops`
--
ALTER TABLE `drops`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `drop_images`
--
ALTER TABLE `drop_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_drop_id` (`drop_id`),
  ADD KEY `idx_is_primary` (`is_primary`),
  ADD KEY `idx_sort_order` (`sort_order`);

--
-- Indices de la tabla `drop_products`
--
ALTER TABLE `drop_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `drop_id` (`drop_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipient` (`recipient_email`),
  ADD KEY `idx_status_date` (`status`,`created_at`),
  ADD KEY `idx_order_emails` (`related_order_id`),
  ADD KEY `fk_email_sent_by` (`sent_by`);

--
-- Indices de la tabla `email_templates`
--
ALTER TABLE `email_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `template_key` (`template_key`),
  ADD KEY `idx_category_active` (`category`,`is_active`);

--
-- Indices de la tabla `employee_commissions`
--
ALTER TABLE `employee_commissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indices de la tabla `employee_ratings`
--
ALTER TABLE `employee_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_rating` (`employee_id`,`customer_id`,`sale_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `sale_id` (`sale_id`);

--
-- Indices de la tabla `employee_sales_tracking`
--
ALTER TABLE `employee_sales_tracking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee` (`employee_id`);

--
-- Indices de la tabla `message_templates`
--
ALTER TABLE `message_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indices de la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_notifications_unread` (`user_id`,`is_read`,`created_at`),
  ADD KEY `idx_user_type_created` (`user_id`,`type`,`created_at`),
  ADD KEY `idx_unread_by_user` (`user_id`,`read_at`,`created_at`),
  ADD KEY `idx_notifications_type` (`type`),
  ADD KEY `idx_notifications_priority` (`priority`),
  ADD KEY `idx_notifications_category` (`category`),
  ADD KEY `idx_notifications_user_read_created` (`user_id`,`is_read`,`created_at`),
  ADD KEY `idx_notifications_user_type_created` (`user_id`,`type`,`created_at`),
  ADD KEY `idx_notifications_unread_by_user` (`user_id`,`is_read`,`created_at`),
  ADD KEY `idx_notifications_simple` (`user_id`,`is_read`,`type`,`created_at`);

--
-- Indices de la tabla `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notification_id` (`notification_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_channel` (`channel`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_user_status_created` (`user_id`,`status`,`created_at`);

--
-- Indices de la tabla `notification_settings`
--
ALTER TABLE `notification_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting_key` (`setting_key`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indices de la tabla `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_template_name` (`name`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indices de la tabla `offer_drops`
--
ALTER TABLE `offer_drops`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_offer_drop` (`offer_id`,`drop_id`),
  ADD KEY `idx_offer_id` (`offer_id`),
  ADD KEY `idx_drop_id` (`drop_id`);

--
-- Indices de la tabla `offer_general_config`
--
ALTER TABLE `offer_general_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_offer_config` (`offer_id`);

--
-- Indices de la tabla `offer_products`
--
ALTER TABLE `offer_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_offer_product` (`offer_id`,`product_id`),
  ADD KEY `idx_offer_id` (`offer_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indices de la tabla `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_orders_completion_time` (`assigned_at`,`updated_at`,`status`),
  ADD KEY `idx_payment_dates` (`paid_at`,`shipped_at`,`delivered_at`),
  ADD KEY `idx_orders_complete_analytics` (`status`,`created_at`,`total_amount`),
  ADD KEY `idx_orders_employee_performance` (`assigned_employee_id`,`status`,`delivered_at`),
  ADD KEY `idx_orders_delivery_status` (`status`,`customer_confirmed_at`,`employee_confirmed_at`),
  ADD KEY `idx_orders_user_id` (`user_id`);

--
-- Indices de la tabla `order_attachments`
--
ALTER TABLE `order_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_uploaded_by` (`uploaded_by`),
  ADD KEY `idx_attachment_type` (`attachment_type`);

--
-- Indices de la tabla `order_authorizations`
--
ALTER TABLE `order_authorizations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_employee_id` (`authorized_employee_id`),
  ADD KEY `idx_admin_id` (`authorized_by_admin_id`);

--
-- Indices de la tabla `order_chat`
--
ALTER TABLE `order_chat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_sender_id` (`sender_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_chat_unread` (`is_read`,`created_at`);

--
-- Indices de la tabla `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `order_history`
--
ALTER TABLE `order_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indices de la tabla `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indices de la tabla `order_phases`
--
ALTER TABLE `order_phases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indices de la tabla `order_phase_evidence`
--
ALTER TABLE `order_phase_evidence`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_phase` (`order_id`,`phase`),
  ADD KEY `idx_uploaded_by` (`uploaded_by`);

--
-- Indices de la tabla `order_process_reports`
--
ALTER TABLE `order_process_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_order_report` (`order_id`),
  ADD KEY `idx_generated_by` (`generated_by`);

--
-- Indices de la tabla `order_transfer_requests`
--
ALTER TABLE `order_transfer_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_from_employee` (`from_employee_id`),
  ADD KEY `idx_to_employee` (`to_employee_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_reviewed_by` (`reviewed_by_admin_id`);

--
-- Indices de la tabla `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `fk_verified_by` (`verified_by`),
  ADD KEY `idx_payment_confirmations_analytics` (`status`,`verified_at`,`uploaded_at`);

--
-- Indices de la tabla `performance_metrics`
--
ALTER TABLE `performance_metrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`metric_date`),
  ADD KEY `idx_metric_date` (`metric_date`),
  ADD KEY `idx_efficiency_score` (`efficiency_score`);

--
-- Indices de la tabla `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_drop_id` (`drop_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_age_restricted` (`age_restricted`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_admin_id` (`admin_id`);
ALTER TABLE `products` ADD FULLTEXT KEY `name` (`name`,`description`);
ALTER TABLE `products` ADD FULLTEXT KEY `name_2` (`name`);
ALTER TABLE `products` ADD FULLTEXT KEY `description` (`description`);

--
-- Indices de la tabla `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_is_primary` (`is_primary`),
  ADD KEY `idx_sort_order` (`sort_order`);

--
-- Indices de la tabla `product_offers`
--
ALTER TABLE `product_offers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_drop_id` (`drop_id`),
  ADD KEY `idx_active_dates` (`is_active`,`start_date`,`end_date`),
  ADD KEY `idx_admin_id` (`admin_id`),
  ADD KEY `idx_offer_status` (`is_active`,`start_date`,`end_date`),
  ADD KEY `idx_offers_admin_type` (`admin_id`,`offer_type`),
  ADD KEY `idx_offers_dates` (`start_date`,`end_date`),
  ADD KEY `idx_offers_active` (`is_active`,`start_date`,`end_date`);

--
-- Indices de la tabla `published_reviews`
--
ALTER TABLE `published_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_published_at` (`published_at`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indices de la tabla `report_configurations`
--
ALTER TABLE `report_configurations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type_active` (`report_type`,`is_active`),
  ADD KEY `fk_report_creator` (`created_by`);

--
-- Indices de la tabla `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `review_actions`
--
ALTER TABLE `review_actions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_message_id` (`message_id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_action` (`action`);

--
-- Indices de la tabla `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_code` (`sale_code`),
  ADD KEY `idx_employee_sales` (`employee_id`),
  ADD KEY `idx_customer_sales` (`customer_id`),
  ADD KEY `idx_sale_date` (`created_at`),
  ADD KEY `idx_sale_status` (`status`);

--
-- Indices de la tabla `system_config`
--
ALTER TABLE `system_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `config_key` (`config_key`),
  ADD KEY `idx_config_key` (`config_key`);

--
-- Indices de la tabla `system_messages`
--
ALTER TABLE `system_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_system_messages_priority` (`priority`,`read_status`,`created_at`),
  ADD KEY `fk_system_messages_assigned_to` (`assigned_to`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_role_status` (`role`,`status`),
  ADD KEY `idx_users_last_login` (`last_login`),
  ADD KEY `idx_users_status` (`status`);

--
-- Indices de la tabla `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_activity_user_id` (`user_id`),
  ADD KEY `idx_user_activity_created_at` (`created_at`);

--
-- Indices de la tabla `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_user_default` (`user_id`,`is_default`);

--
-- Indices de la tabla `user_cart`
--
ALTER TABLE `user_cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indices de la tabla `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_type` (`user_id`,`notification_type`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_type` (`notification_type`);

--
-- Indices de la tabla `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_preference` (`user_id`,`preference_key`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_preference_key` (`preference_key`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `active_sessions`
--
ALTER TABLE `active_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=311;

--
-- AUTO_INCREMENT de la tabla `admin_drops`
--
ALTER TABLE `admin_drops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `admin_sales_tracking`
--
ALTER TABLE `admin_sales_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `delivery_confirmations`
--
ALTER TABLE `delivery_confirmations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `department_changes`
--
ALTER TABLE `department_changes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `drops`
--
ALTER TABLE `drops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `drop_images`
--
ALTER TABLE `drop_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `drop_products`
--
ALTER TABLE `drop_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `email_templates`
--
ALTER TABLE `email_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `employee_commissions`
--
ALTER TABLE `employee_commissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `employee_ratings`
--
ALTER TABLE `employee_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `employee_sales_tracking`
--
ALTER TABLE `employee_sales_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `message_templates`
--
ALTER TABLE `message_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1477;

--
-- AUTO_INCREMENT de la tabla `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1477;

--
-- AUTO_INCREMENT de la tabla `notification_settings`
--
ALTER TABLE `notification_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de la tabla `offer_drops`
--
ALTER TABLE `offer_drops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `offer_general_config`
--
ALTER TABLE `offer_general_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `offer_products`
--
ALTER TABLE `offer_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `order_attachments`
--
ALTER TABLE `order_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `order_authorizations`
--
ALTER TABLE `order_authorizations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `order_chat`
--
ALTER TABLE `order_chat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `order_history`
--
ALTER TABLE `order_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT de la tabla `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `order_phases`
--
ALTER TABLE `order_phases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `order_phase_evidence`
--
ALTER TABLE `order_phase_evidence`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `order_process_reports`
--
ALTER TABLE `order_process_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `order_transfer_requests`
--
ALTER TABLE `order_transfer_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `performance_metrics`
--
ALTER TABLE `performance_metrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT de la tabla `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT de la tabla `product_offers`
--
ALTER TABLE `product_offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `published_reviews`
--
ALTER TABLE `published_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `report_configurations`
--
ALTER TABLE `report_configurations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `review_actions`
--
ALTER TABLE `review_actions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `system_config`
--
ALTER TABLE `system_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `system_messages`
--
ALTER TABLE `system_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT de la tabla `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `user_cart`
--
ALTER TABLE `user_cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

--
-- AUTO_INCREMENT de la tabla `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD CONSTRAINT `active_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `admin_drops`
--
ALTER TABLE `admin_drops`
  ADD CONSTRAINT `admin_drops_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `admin_sales_tracking`
--
ALTER TABLE `admin_sales_tracking`
  ADD CONSTRAINT `admin_sales_tracking_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `fk_contact_messages_replied_by` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `delivery_confirmations`
--
ALTER TABLE `delivery_confirmations`
  ADD CONSTRAINT `fk_delivery_confirmations_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_delivery_confirmations_user` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `department_changes`
--
ALTER TABLE `department_changes`
  ADD CONSTRAINT `department_changes_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `department_changes_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `drop_images`
--
ALTER TABLE `drop_images`
  ADD CONSTRAINT `fk_drop_images_drop` FOREIGN KEY (`drop_id`) REFERENCES `admin_drops` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `drop_products`
--
ALTER TABLE `drop_products`
  ADD CONSTRAINT `drop_products_ibfk_1` FOREIGN KEY (`drop_id`) REFERENCES `drops` (`id`),
  ADD CONSTRAINT `drop_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `email_logs`
--
ALTER TABLE `email_logs`
  ADD CONSTRAINT `fk_email_logs_order` FOREIGN KEY (`related_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_email_logs_user` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `employee_commissions`
--
ALTER TABLE `employee_commissions`
  ADD CONSTRAINT `employee_commissions_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_commissions_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `employee_ratings`
--
ALTER TABLE `employee_ratings`
  ADD CONSTRAINT `employee_ratings_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_ratings_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_ratings_ibfk_3` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `employee_sales_tracking`
--
ALTER TABLE `employee_sales_tracking`
  ADD CONSTRAINT `employee_sales_tracking_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `message_templates`
--
ALTER TABLE `message_templates`
  ADD CONSTRAINT `message_templates_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD CONSTRAINT `fk_notification_logs_notification` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notification_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `offer_drops`
--
ALTER TABLE `offer_drops`
  ADD CONSTRAINT `offer_drops_ibfk_1` FOREIGN KEY (`offer_id`) REFERENCES `product_offers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offer_drops_ibfk_2` FOREIGN KEY (`drop_id`) REFERENCES `admin_drops` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `offer_general_config`
--
ALTER TABLE `offer_general_config`
  ADD CONSTRAINT `offer_general_config_ibfk_1` FOREIGN KEY (`offer_id`) REFERENCES `product_offers` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `offer_products`
--
ALTER TABLE `offer_products`
  ADD CONSTRAINT `offer_products_ibfk_1` FOREIGN KEY (`offer_id`) REFERENCES `product_offers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offer_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `order_attachments`
--
ALTER TABLE `order_attachments`
  ADD CONSTRAINT `order_attachments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_attachments_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_authorizations`
--
ALTER TABLE `order_authorizations`
  ADD CONSTRAINT `order_authorizations_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_authorizations_ibfk_2` FOREIGN KEY (`authorized_employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_authorizations_ibfk_3` FOREIGN KEY (`authorized_by_admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_chat`
--
ALTER TABLE `order_chat`
  ADD CONSTRAINT `order_chat_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_chat_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `order_history`
--
ALTER TABLE `order_history`
  ADD CONSTRAINT `fk_order_history_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `order_phases`
--
ALTER TABLE `order_phases`
  ADD CONSTRAINT `order_phases_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Filtros para la tabla `order_phase_evidence`
--
ALTER TABLE `order_phase_evidence`
  ADD CONSTRAINT `fk_phase_evidence_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_phase_evidence_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_process_reports`
--
ALTER TABLE `order_process_reports`
  ADD CONSTRAINT `fk_report_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_report_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `order_transfer_requests`
--
ALTER TABLE `order_transfer_requests`
  ADD CONSTRAINT `order_transfer_requests_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_transfer_requests_ibfk_2` FOREIGN KEY (`from_employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_transfer_requests_ibfk_3` FOREIGN KEY (`to_employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_transfer_requests_ibfk_4` FOREIGN KEY (`reviewed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  ADD CONSTRAINT `payment_confirmations_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_confirmations_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `performance_metrics`
--
ALTER TABLE `performance_metrics`
  ADD CONSTRAINT `performance_metrics_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_products_drop` FOREIGN KEY (`drop_id`) REFERENCES `admin_drops` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Filtros para la tabla `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `product_offers`
--
ALTER TABLE `product_offers`
  ADD CONSTRAINT `fk_offers_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_offers_drop` FOREIGN KEY (`drop_id`) REFERENCES `admin_drops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_offers_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `published_reviews`
--
ALTER TABLE `published_reviews`
  ADD CONSTRAINT `published_reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `published_reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `report_configurations`
--
ALTER TABLE `report_configurations`
  ADD CONSTRAINT `fk_report_configurations_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `review_actions`
--
ALTER TABLE `review_actions`
  ADD CONSTRAINT `review_actions_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `system_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_actions_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `system_messages`
--
ALTER TABLE `system_messages`
  ADD CONSTRAINT `fk_system_messages_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `system_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  ADD CONSTRAINT `fk_user_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `fk_user_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `user_cart`
--
ALTER TABLE `user_cart`
  ADD CONSTRAINT `user_cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `user_notification_preferences`
--
ALTER TABLE `user_notification_preferences`
  ADD CONSTRAINT `fk_notification_prefs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `fk_user_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

DELIMITER $$
--
-- Eventos
--
CREATE DEFINER=`root`@`localhost` EVENT `cleanup_expired_sessions` ON SCHEDULE EVERY 1 HOUR STARTS '2025-05-31 15:52:28' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    DELETE FROM `active_sessions` 
    WHERE `last_activity` < DATE_SUB(NOW(), INTERVAL 24 HOUR);
END$$

CREATE DEFINER=`root`@`localhost` EVENT `ev_weekly_cleanup` ON SCHEDULE EVERY 1 WEEK STARTS '2025-06-01 12:33:38' ON COMPLETION NOT PRESERVE ENABLE DO CALL sp_CleanOldData()$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
