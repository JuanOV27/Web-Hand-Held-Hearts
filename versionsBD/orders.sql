-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 09-09-2025 a las 01:34:57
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

--
-- Índices para tablas volcadas
--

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
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
