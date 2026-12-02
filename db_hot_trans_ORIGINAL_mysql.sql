-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-06-2026 a las 03:46:38
-- Versión del servidor: 10.4.27-MariaDB
-- Versión de PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `db_hot_trans`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ciudad`
--

CREATE TABLE `ciudad` (
  `id_ciudad` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `estado` varchar(100) DEFAULT NULL,
  `pais` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ciudad`
--

INSERT INTO `ciudad` (`id_ciudad`, `nombre`, `estado`, `pais`) VALUES
(1, 'Cancún', 'Quintana Roo', 'México'),
(2, 'Guadalajara', 'Jalisco', 'México');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `contraseña_hash` varchar(255) NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado_cuenta` enum('activo','suspendido') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nombre`, `apellidos`, `email`, `telefono`, `contraseña_hash`, `fecha_registro`, `estado_cuenta`) VALUES
(1, 'Isaac', 'VS', 'iskprofile10@gmail.com', '7531625173', '$2y$10$qpefdIC/S0aZvzUtDW7Kn.6eezZntBwxgHCtW0lYNG.fotlCboNaW', '2026-03-01 03:14:05', 'activo'),
(2, 'betokez', 'ortiz', 'owouwu7w7@gmail.com', '7531224567', '$2y$10$0jCde//26EXb1wawpgc9quKBYU4ry7SgTTLoNL8vzXYCyzIsSAiwK', '2026-03-01 04:05:31', 'activo'),
(3, 'isak', 'viey', 'iskpro1@gmail.com', '7531129876', '$2y$10$Waoh4mLQaXhJgghQEHaj.ONjCbheZ0QAedMIbrLUuLL5vQaPzfty2', '2026-03-01 04:11:48', 'activo'),
(4, 'pepe', 'zapata', 'pepezapata@gmail.com', '7531114455', '$2y$10$sQo6y6U0wY1XT7N1h1K1DO1QEU.tI5dP7sBQxrA5akX3DADdCNsDO', '2026-03-01 04:26:51', 'activo'),
(5, 'jorge', 'lopez', 'jolo3333@gmail.com', '7531886474', '$2y$10$RP5/XSzwZfoOkHAkrPqR3.SozawL886Fv4/Oy7ONg4du2tBp0xrRS', '2026-03-11 01:58:45', 'activo'),
(8, 'Isaac', 'VS', 'iskisk2@gmail.com', '7531625173', '$2y$10$69qC4eTQpLiWZge877Umde5HQlTzyfh6HwXm.1H6ii2EcXCeb13SS', '2026-03-11 02:03:54', 'activo'),
(9, 'isok', 'ds', 'isokkk@gmail.com', '7531625176', '$2y$10$GnJU4EVr3n5ZHdaR716GPu5iQP3tpYf1PiWv1XEokBZunwInFri8K', '2026-03-23 00:14:30', 'activo'),
(10, 'pluh', 'VS', 'pluh10@gmail.com', '7531625172', '$2y$10$EsUuE1FHcwlPTaCK0/w.HeJCaDVA1nxgfjo.vHUySgOe78Kp19Qv6', '2026-03-23 00:19:46', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `favorito`
--

CREATE TABLE `favorito` (
  `id_favorito` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_hotel` int(11) NOT NULL,
  `fecha_agregado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `habitacion`
--

CREATE TABLE `habitacion` (
  `id_habitacion` int(11) NOT NULL,
  `id_hotel` int(11) DEFAULT NULL,
  `numero_habitacion` varchar(10) NOT NULL,
  `tipo` enum('individual','doble','suite') NOT NULL,
  `precio_por_noche` decimal(10,2) NOT NULL,
  `capacidad` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('disponible','mantenimiento','ocupada') DEFAULT 'disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `habitacion`
--

INSERT INTO `habitacion` (`id_habitacion`, `id_hotel`, `numero_habitacion`, `tipo`, `precio_por_noche`, `capacidad`, `descripcion`, `estado`) VALUES
(1, 1, '101', 'suite', '2500.00', 4, 'Suite con vista al mar y jacuzzi.', 'disponible'),
(2, 1, '102', 'doble', '1500.00', 2, 'Habitación cómoda con dos camas.', 'disponible'),
(3, 2, '201', 'individual', '850.00', 1, 'Cama king size y escritorio de trabajo.', 'disponible');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hotel`
--

CREATE TABLE `hotel` (
  `id_hotel` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `id_ciudad` int(11) DEFAULT NULL,
  `categoria` int(11) DEFAULT NULL CHECK (`categoria` between 1 and 5),
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `hotel`
--

INSERT INTO `hotel` (`id_hotel`, `nombre`, `descripcion`, `direccion`, `id_ciudad`, `categoria`, `telefono`, `email`) VALUES
(1, 'Hotel Paraíso', 'Un oasis frente al mar caribe.', 'Blvd. Kukulcan Km 12', 1, 5, '9981234567', 'ventas@paraiso.com'),
(2, 'Hotel Ejecutivo', 'Ideal para viajes de negocios.', 'Av. Chapultepec 450', 2, 4, '3339876543', 'reservas@ejecutivo.mx'),
(53, 'Hotel Vista Del Mar', 'Disfruta de la mejor vista al océano y albercas infinitas.', 'Av. Costera Miguel Alemán 450', 1, 5, '7441234567', 'reservas@vistadelmar.com'),
(54, 'Posada del Sol', 'Un lugar cálido y económico cerca del centro histórico.', 'Calle Juárez #102', 2, 3, '4439876543', 'contacto@posadadelsol.mx'),
(55, 'EcoLodge Cabañas Spa', 'Conéctate con la naturaleza en nuestras cabañas premium.', 'Km 5 Carretera a la Sierra', 1, 4, '7531122334', 'info@ecolodge.com'),
(56, 'Grand Plaza Luxury', 'Hotel boutique de gran lujo con restaurante de 5 tenedores.', 'Paseo de la Reforma 210', 2, 5, '5556543210', 'frontdesk@grandplaza.com'),
(57, 'Hostal Mochileros', 'El mejor ambiente juvenil con habitaciones compartidas y bar.', 'Callejón del Beso #8', 2, 2, '4737321122', 'hostal@mochileros.com'),
(58, 'Hotel Business Express', 'Conectividad de alta velocidad y salas de juntas para ejecutivos.', 'Av. Lázaro Cárdenas 1500', 2, 4, '3334455667', 'ventas@businessexpress.mx'),
(59, 'Resort Arena Blanca', 'Todo incluido frente a las playas más tranquilas del caribe.', 'Zona Hotelera Km 4.5', 1, 5, '9987654321', 'arenablanca@resort.com'),
(60, 'Hotel Colonial Plaza', 'Hospédate en una joya arquitectónica del siglo XVII.', 'Portal Hidalgo #5', 2, 4, '2223344556', 'informes@colonialplaza.com'),
(61, 'Cabañas del Lago', 'Despierta con la neblina y una hermosa vista directa al lago.', 'Camino Real a San Miguel s/n', 1, 3, '4341122334', 'lago@cabanas.com'),
(62, 'Hotel Real Ejecutivo', 'Comodidad, elegancia y excelente ubicación cerca del aeropuerto.', 'Blvd. Aeropuerto 890', 2, 4, '8182838485', 'recepcion@realejecutivo.com');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservacion`
--

CREATE TABLE `reservacion` (
  `id_reservacion` int(11) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_habitacion` int(11) DEFAULT NULL,
  `fecha_check_in` date NOT NULL,
  `fecha_check_out` date NOT NULL,
  `fecha_reservacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','confirmada','cancelada','finalizada') DEFAULT 'pendiente',
  `total_pagado` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reservacion`
--

INSERT INTO `reservacion` (`id_reservacion`, `id_cliente`, `id_habitacion`, `fecha_check_in`, `fecha_check_out`, `fecha_reservacion`, `estado`, `total_pagado`) VALUES
(6, 3, 1, '2026-02-28', '2026-03-03', '2026-03-01 04:25:28', 'confirmada', '7500.00'),
(7, 4, 1, '2026-03-01', '2026-03-07', '2026-03-01 04:27:13', 'confirmada', '15000.00'),
(8, 5, 1, '2026-03-10', '2026-03-17', '2026-03-11 01:59:14', 'confirmada', '17500.00'),
(9, 9, 1, '2026-03-22', '2026-03-24', '2026-03-23 00:15:17', 'confirmada', '5000.00'),
(10, 9, 1, '2026-05-03', '2026-05-05', '2026-03-23 00:45:33', 'confirmada', '5000.00'),
(11, 10, 1, '2025-01-05', '2025-01-07', '2026-03-23 03:48:29', 'confirmada', '5000.00'),
(12, 10, 1, '2026-03-30', '2026-03-31', '2026-03-25 01:24:23', 'confirmada', '2500.00'),
(13, 10, 1, '2026-04-16', '2026-04-18', '2026-03-25 01:56:57', 'confirmada', '5000.00'),
(14, 10, 1, '2026-09-09', '2026-09-16', '2026-06-01 01:40:20', 'confirmada', '17500.00');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ciudad`
--
ALTER TABLE `ciudad`
  ADD PRIMARY KEY (`id_ciudad`);

--
-- Indices de la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `favorito`
--
ALTER TABLE `favorito`
  ADD PRIMARY KEY (`id_favorito`),
  ADD UNIQUE KEY `unica_relacion` (`id_cliente`,`id_hotel`),
  ADD KEY `id_hotel` (`id_hotel`);

--
-- Indices de la tabla `habitacion`
--
ALTER TABLE `habitacion`
  ADD PRIMARY KEY (`id_habitacion`),
  ADD KEY `id_hotel` (`id_hotel`);

--
-- Indices de la tabla `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`id_hotel`),
  ADD KEY `id_ciudad` (`id_ciudad`);

--
-- Indices de la tabla `reservacion`
--
ALTER TABLE `reservacion`
  ADD PRIMARY KEY (`id_reservacion`),
  ADD UNIQUE KEY `uc_reserva_unica` (`id_habitacion`,`fecha_check_in`,`fecha_check_out`),
  ADD KEY `id_cliente` (`id_cliente`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ciudad`
--
ALTER TABLE `ciudad`
  MODIFY `id_ciudad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `favorito`
--
ALTER TABLE `favorito`
  MODIFY `id_favorito` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `habitacion`
--
ALTER TABLE `habitacion`
  MODIFY `id_habitacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `hotel`
--
ALTER TABLE `hotel`
  MODIFY `id_hotel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT de la tabla `reservacion`
--
ALTER TABLE `reservacion`
  MODIFY `id_reservacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `favorito`
--
ALTER TABLE `favorito`
  ADD CONSTRAINT `favorito_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorito_ibfk_2` FOREIGN KEY (`id_hotel`) REFERENCES `hotel` (`id_hotel`) ON DELETE CASCADE;

--
-- Filtros para la tabla `habitacion`
--
ALTER TABLE `habitacion`
  ADD CONSTRAINT `habitacion_ibfk_1` FOREIGN KEY (`id_hotel`) REFERENCES `hotel` (`id_hotel`);

--
-- Filtros para la tabla `hotel`
--
ALTER TABLE `hotel`
  ADD CONSTRAINT `hotel_ibfk_1` FOREIGN KEY (`id_ciudad`) REFERENCES `ciudad` (`id_ciudad`);

--
-- Filtros para la tabla `reservacion`
--
ALTER TABLE `reservacion`
  ADD CONSTRAINT `reservacion_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `reservacion_ibfk_2` FOREIGN KEY (`id_habitacion`) REFERENCES `habitacion` (`id_habitacion`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
