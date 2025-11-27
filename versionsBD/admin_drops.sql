-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 13-10-2025 a las 06:11:41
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
(6, 1, 'Cuerpos Celestes', 'ZGM-12', 0, 'inactive', '2025-05-28 03:01:09', '2025-10-13 04:09:54', 1, 'Estrelas fugases', 'public/uploads/drops/drops_68367c755ce7a.png', '2025-05-28', '2025-05-31', 0, NULL, NULL),
(7, 1, 'Guardianes Elementales', 'TAR-40', 0, 'inactive', '2025-05-30 02:47:21', '2025-10-13 04:09:59', 1, 'Un set de tres figuras articuladas premium que representan fuerzas naturales: fuego, agua y tierra. Cada figura está diseñada artesanalmente, pintada a mano y viene con accesorios únicos y base temática.', 'public/uploads/drops/drops_68391c393d055.png', '2025-05-30', NULL, 0, NULL, NULL),
(9, 1, 'Neo-Heroes', 'PFO-24', 0, 'inactive', '2025-05-30 15:08:18', '2025-10-13 04:10:04', 3, 'Un set premium de figuras articuladas inspirado en superhéroes de cómics occidentales, con acabados detallados, accesorios urbanos/futuristas y poses dinámicas listas para combate o patrullaje. Cada figura incluye detalles únicos y bases temáticas.', 'public/uploads/drops/drops_6839c9e20f12b.png', '2025-05-30', NULL, 0, NULL, NULL),
(10, 1, 'Titan Beasts (Kaiju Collection)', 'UHJ-56', 0, 'inactive', '2025-05-31 14:05:13', '2025-10-13 04:10:09', 4, 'Una colección premium de figuras articuladas inspirada en los míticos kaijus: bestias colosales, antiguas, destructoras o protectoras, llenas de detalles texturizados, partes móviles y accesorios épicos. Cada figura viene con base especial que simula entornos devastados, piezas intercambiables y detalles pintados a mano.', 'public/uploads/drops/drops_683b0c997615c.png', '2025-05-31', NULL, 0, NULL, NULL),
(11, 1, 'Chrono Spirits', 'BFX-42', 0, 'inactive', '2025-06-02 17:40:53', '2025-10-13 04:10:14', 4, 'Una colección única de figuras articuladas inspiradas en entidades que representan aspectos del tiempo: pasado, presente y futuro. Las figuras tienen detalles translúcidos, accesorios intercambiables y bases con relojes, engranajes o fracturas temporales. Perfectas para displays con luces y efectos especiales.', 'public/uploads/drops/drops_683de2255278a.png', '2025-06-02', NULL, 0, NULL, NULL),
(12, 49, 'Sombras del Cazador', 'DXV-65', 0, 'active', '2025-10-13 03:50:03', '2025-10-13 03:50:03', 1, '“Sombras del Cazador” es una colección inspirada en un universo oscuro y sobrenatural donde los límites entre humanos y demonios se desdibujan. Cada figura representa a un cazador marcado por su pasado, portador de reliquias malditas y poderes obtenidos a un alto costo.\r\nEsta colección combina estética gótica, detalles artesanales y articulaciones expresivas que reflejan la lucha interna entre la luz y la oscuridad.\r\nUna oda a la fuerza interior, la redención y el arte de enfrentar los propios demonios.', 'public/uploads/drops/drops_68ec76eb234e4.png', '2025-10-13', NULL, 0, NULL, NULL);

--
-- Índices para tablas volcadas
--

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
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_drops`
--
ALTER TABLE `admin_drops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `admin_drops`
--
ALTER TABLE `admin_drops`
  ADD CONSTRAINT `admin_drops_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
