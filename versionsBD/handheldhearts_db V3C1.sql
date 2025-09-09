-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 08-09-2025 a las 22:54:03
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
(309, 41, 'status_change', 'Estado cambiado de paid a ready para orden #13', NULL, '2025-09-07 23:18:32');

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
(12, 38, NULL, NULL, 'Yusika', '334 453 4534', 'Cundinamarca', 'Sopó', '3r23434', 275000.00, 0.00, 275000.00, 0.00, 'paid', 'q34r4wreq', '334 453 4534', '2025-09-07 23:04:21', '2025-09-07 23:04:55', '2025-09-07 23:04:55', NULL, NULL, NULL, NULL, 'none', NULL, NULL),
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
(49, 13, 1, 'admin', 'ready', 'Empleado asignado por administrador: andrisi', '2025-09-07 23:18:32');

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
(38, 'yustarsito@handle.com', 'Yusi', NULL, NULL, NULL, NULL, NULL, '2025-09-08 20:47:03', NULL, NULL, NULL, NULL, NULL, 'active', '$2y$10$yB4llZVCbZ6rAPCxE0sgj.AuJqN2Qu6IcLPTsRhfRndhJsFEQTxum', '2011-04-28', 'client', 'ventas', '2025-08-29 15:49:00', '2025-09-08 20:47:03'),
(39, 'lezama@gmail.com', 'Alejo23', 'Jose Alejandro', 'Lezama suares', '+57 314 2121513', NULL, NULL, '2025-08-29 18:05:37', NULL, 'acepta efectivo', NULL, '2342302394', 21, 'inactive', '$2y$10$EMrRWmhqgge8WKcNKQRg7OJOWiAJnbMpBQhCKvqskth9nfSzefBD2', '2004-02-21', 'client', 'ventas', '2025-08-29 16:02:14', '2025-09-04 00:29:07'),
(40, 'andresesepulveda@gmail.com', 'Andresss12', 'Andres Camilo', 'Sepulveda Moreno', '+57 320 7070301', NULL, NULL, NULL, NULL, 'Nequi: 123124123123\r\nTambien acepta efectivo', NULL, '8239082389', 20, 'active', '$2y$10$5LrIYR2asdtG/FswT7TsSuKcXSSAqqebDHmeGbwz2ZUYTF3/sDVh.', '2005-01-11', 'admin', 'ventas', '2025-09-04 22:50:26', '2025-09-04 23:20:04'),
(41, 'teyoj16338@futurejs.com', 'andrisi', 'Andres Camilo', 'yoyoy', '+57 320 7888739', NULL, NULL, '2025-09-04 23:51:22', NULL, '3qf4341rgt3rgf5q', NULL, '12345678', 13, 'active', '$2y$10$oOScNI0O9A6Jt16ctE/hbOmOGAwXOPgHcikdj0wvjuVhoEHhcKDUK', '2012-08-16', 'employee', 'logistica', '2025-09-04 23:43:47', '2025-09-04 23:51:22');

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
(166, 38, 41, 1, '2025-09-08 20:47:03', '2025-09-08 20:47:03'),
(167, 38, 42, 1, '2025-09-08 20:47:03', '2025-09-08 20:47:03'),
(168, 38, 43, 1, '2025-09-08 20:47:03', '2025-09-08 20:47:03');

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
  ADD KEY `idx_notifications_unread_by_user` (`user_id`,`is_read`,`created_at`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=310;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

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
