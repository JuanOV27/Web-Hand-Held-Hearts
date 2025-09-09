-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 09-09-2025 a las 01:35:23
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

--
-- Índices para tablas volcadas
--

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
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
