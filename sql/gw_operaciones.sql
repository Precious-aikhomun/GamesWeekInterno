-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 01-12-2026 a las 09:42:59
-- Versión del servidor: 8.0.46-0ubuntu0.22.04.5
-- Versión de PHP: 8.1.2-1ubuntu2.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `gw_operaciones`
--

CREATE DATABASE IF NOT EXISTS `gw_operaciones` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gw_operaciones`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE IF NOT EXISTS `asistencias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `actividad_id` int DEFAULT NULL,
  `inscripcion_id` int DEFAULT NULL,
  `hora_entrada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_asistencia` enum('con_inscripcion','acceso_libre') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_asistencias_usuario` (`usuario_id`),
  KEY `idx_asistencias_insc_hora` (`inscripcion_id`,`hora_entrada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripciones`
--

CREATE TABLE IF NOT EXISTS `inscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `actividad_id` int NOT NULL,
  `nombre_equipo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_inscripcion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('confirmada','lista_espera','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmada',
  `codigo_acceso` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_acceso` (`codigo_acceso`),
  UNIQUE KEY `uk_usuario_actividad` (`usuario_id`,`actividad_id`),
  KEY `idx_inscripciones_usuario_estado` (`usuario_id`,`estado`),
  KEY `idx_inscripciones_act_estado_fecha` (`actividad_id`,`estado`,`fecha_inscripcion`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inscripciones`
--

INSERT INTO `inscripciones` (`id`, `usuario_id`, `actividad_id`, `nombre_equipo`, `fecha_inscripcion`, `estado`, `codigo_acceso`) VALUES
(1, 2, 1, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-LAU1'),
(2, 2, 3, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-LAU3'),
(3, 3, 3, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-DAV3'),
(4, 2, 2, NULL, '2026-11-30 12:31:59', 'cancelada', 'GW-02-9E058B');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `torneos_detalle`
--

CREATE TABLE IF NOT EXISTS `torneos_detalle` (
  `actividad_id` int NOT NULL,
  `videojuego_id` int NOT NULL,
  `formato` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `premios` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reglas` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`actividad_id`),
  KEY `idx_torneos_videojuego` (`videojuego_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `torneos_detalle`
--

INSERT INTO `torneos_detalle` (`actividad_id`, `videojuego_id`, `formato`, `premios`, `reglas`) VALUES
(3, 1, '1v1 Eliminación directa', 'Trofeo Game Week 2027 + Periférico gaming para el 1.º y 2.º puesto', 'Partidos de 5 minutos por parte. Controles estándar, equipos de club oficiales, empate resuelto en prórroga y penaltis.'),
(5, 2, '1v1 Al mejor de 3 (BO3)', 'Trofeo Game Week 2027 + Tarjeta regalo PlayStation Store', 'Combates estándar a 3 rondas de 60 segundos. Prohibido pausar durante la ronda. Final al mejor de 5.'),
(8, 3, 'Grupos de 4 jugadores (150cc)', 'Trofeo Game Week 2027 + Merchandising oficial', 'Copa de 4 carreras por ronda, objetos normales y sin ayuda de volante inteligente.'),
(10, 4, '5v5 Eliminación directa', 'Trofeo al equipo campeón + Packs gaming para el quinteto ganador', 'Formato Swiftplay hasta semifinales; gran final a 13 rondas en mapa elegido por veto.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `torneo_partidas`
--

CREATE TABLE IF NOT EXISTS `torneo_partidas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `actividad_id` int NOT NULL,
  `ronda` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_partida` tinyint UNSIGNED NOT NULL,
  `inscripcion_1_id` int DEFAULT NULL,
  `inscripcion_2_id` int DEFAULT NULL,
  `puntos_1` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `puntos_2` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `ganador_inscripcion_id` int DEFAULT NULL,
  `estado_partida` enum('pendiente','en_juego','finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`id`),
  KEY `idx_partidas_act_ronda` (`actividad_id`,`ronda`,`numero_partida`),
  KEY `fk_partidas_insc_1` (`inscripcion_1_id`),
  KEY `fk_partidas_insc_2` (`inscripcion_2_id`),
  KEY `fk_partidas_ganador` (`ganador_inscripcion_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `torneo_partidas`
--

INSERT INTO `torneo_partidas` (`id`, `actividad_id`, `ronda`, `numero_partida`, `inscripcion_1_id`, `inscripcion_2_id`, `puntos_1`, `puntos_2`, `ganador_inscripcion_id`, `estado_partida`) VALUES
(1, 3, 'Semifinal', 1, 2, 3, 0, 0, NULL, 'pendiente'),
(2, 3, 'Semifinal', 2, NULL, NULL, 0, 0, NULL, 'pendiente'),
(3, 3, 'Final', 1, NULL, NULL, 0, 0, NULL, 'pendiente'),
(4, 5, 'Semifinal', 1, NULL, NULL, 0, 0, NULL, 'pendiente'),
(5, 5, 'Semifinal', 2, NULL, NULL, 0, 0, NULL, 'pendiente'),
(6, 5, 'Final', 1, NULL, NULL, 0, 0, NULL, 'pendiente');

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `fk_asistencias_inscripcion` FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripciones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `torneo_partidas`
--
ALTER TABLE `torneo_partidas`
  ADD CONSTRAINT `fk_partidas_ganador` FOREIGN KEY (`ganador_inscripcion_id`) REFERENCES `inscripciones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_partidas_insc_1` FOREIGN KEY (`inscripcion_1_id`) REFERENCES `inscripciones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_partidas_insc_2` FOREIGN KEY (`inscripcion_2_id`) REFERENCES `inscripciones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_partidas_torneo` FOREIGN KEY (`actividad_id`) REFERENCES `torneos_detalle` (`actividad_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
