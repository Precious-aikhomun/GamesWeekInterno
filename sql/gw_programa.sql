-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 01-12-2026 a las 09:43:39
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
-- Base de datos: `gw_programa`
--

CREATE DATABASE IF NOT EXISTS `gw_programa` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gw_programa`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `actividades`
--

CREATE TABLE IF NOT EXISTS `actividades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sala_id` int DEFAULT NULL,
  `codigo_programa` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tematica` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `titulo` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('charla','taller','torneo','actividad_libre') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `aforo_maximo` int UNSIGNED DEFAULT NULL,
  `requiere_inscripcion` tinyint(1) NOT NULL DEFAULT '1',
  `datos_extra` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_actividades_fecha_inicio` (`fecha_inicio`),
  KEY `idx_actividades_tipo_inicio` (`tipo`,`fecha_inicio`),
  KEY `idx_actividades_sala_inicio` (`sala_id`,`fecha_inicio`),
  KEY `idx_actividades_tematica_inicio` (`tematica`,`fecha_inicio`),
  KEY `idx_actividades_tematica` (`tematica`),
  KEY `fk_actividades_sala` (`sala_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `actividades`
--

INSERT INTO `actividades` (`id`, `sala_id`, `codigo_programa`, `tematica`, `titulo`, `descripcion`, `tipo`, `fecha_inicio`, `fecha_fin`, `aforo_maximo`, `requiere_inscripcion`, `datos_extra`) VALUES
(1, 2, 'Ponencia 1', 'Novedades', 'Apertura Game Week 2027: Novedades de la Industria', 'Charla inaugural sobre las tendencias tecnológicas, motores gráficos y salidas profesionales en desarrollo de videojuegos para 2027.', 'charla', '2027-01-18 12:00:00', '2027-01-18 13:30:00', 80, 1, '{\"nivel\": \"Todos los públicos\", \"destacada\": true}'),
(2, 3, 'Taller 1.1', 'Game Design', 'Prototipado rápido de videojuegos en la web', 'Taller práctico paso a paso para construir un prototipo jugable en navegador desde cero con arquitectura limpia.', 'taller', '2027-01-18 14:00:00', '2027-01-18 16:30:00', 24, 1, '{\"material\": \"Equipo disponible en el aula\", \"requisitos\": \"Conocimientos básicos de programación\"}'),
(3, 1, 'Torneo 1', 'eSports', 'Copa Inaugural EA Sports FC 25 (PS5)', 'Torneo oficial 1v1 en eliminación directa sobre PlayStation 5 con fase final en pantalla grande.', 'torneo', '2027-01-18 14:00:00', '2027-01-18 17:00:00', 16, 1, '{\"consola\": \"PS5\", \"por_equipos\": false}'),
(4, 2, 'Ponencia 2', 'Game Design', 'IA y comportamientos emergentes en NPCs', 'Cómo diseñar enemigos y compañeros creíbles combinando máquinas de estados, árboles de comportamiento e IA generativa.', 'charla', '2027-01-19 12:00:00', '2027-01-19 13:30:00', 80, 1, '{\"nivel\": \"Intermedio\"}'),
(5, 1, 'Torneo 2', 'eSports', 'Torneo Oficial Tekken 8 (PS5)', 'Competición 1v1 al mejor de 3 combates en Arena PS5. Requiere edad mínima PEGI 16.', 'torneo', '2027-01-19 14:00:00', '2027-01-19 17:00:00', 16, 1, '{\"consola\": \"PS5\", \"por_equipos\": false}'),
(6, 4, 'Expo Indie', 'Día Indie', 'Showcase Día Indie: Prueba proyectos de estudios y alumnos', 'Espacio abierto durante toda la jornada para probar demos jugables de desarrolladores independientes y proyectos DAW/3D de CCC.', 'actividad_libre', '2027-01-20 12:00:00', '2027-01-20 17:00:00', NULL, 0, '{\"acceso\": \"Libre durante todo el horario\"}'),
(7, 2, 'Ponencia 3', 'Día Indie', 'De proyecto de clase a Steam: guía indie realista', 'Experiencias reales de alcance, presupuesto, playtesting y lanzamiento de un primer juego independiente.', 'charla', '2027-01-20 13:00:00', '2027-01-20 14:30:00', 80, 1, '{\"destacada\": true}'),
(8, 1, 'Torneo 3', 'eSports', 'Grand Prix Mario Kart 8 Deluxe', 'Carreras eliminatorias a 150cc abiertas a todos los asistentes en modo local.', 'torneo', '2027-01-20 15:00:00', '2027-01-20 17:00:00', 16, 1, '{\"por_equipos\": false}'),
(9, 3, 'Taller 2.1', 'Audio & Arte', 'Diseño sonoro adaptativo para videojuegos', 'Creación de paisajes sonoros dinámicos que reaccionan a la acción del jugador en tiempo real.', 'taller', '2027-01-21 12:00:00', '2027-01-21 14:00:00', 20, 1, '{\"requisitos\": \"Ninguno\"}'),
(10, 3, 'Torneo 4', 'eSports', 'Reto Valorant 5v5 por Equipos', 'Partidas rápidas por equipos en PC. Indica el nombre de tu equipo al inscribirte (PEGI 16).', 'torneo', '2027-01-21 14:00:00', '2027-01-21 17:00:00', 20, 1, '{\"por_equipos\": true}'),
(11, 4, 'Cosplay', 'Cosplay', 'Exhibición, Concurso y Photocall Cosplay', 'Pasarela libre y sesión de fotos temática en el Hall Central con jurado invitado.', 'actividad_libre', '2027-01-22 12:00:00', '2027-01-22 15:00:00', NULL, 0, '{\"acceso\": \"Libre\", \"premio_mejor_caracterizacion\": true}'),
(12, 2, 'Clausura', 'Novedades', 'Novedades VR/Next-Gen y Entrega de Premios', 'Repaso a las tecnologías inmersivas emergentes y ceremonia oficial de entrega de trofeos de la Game Week 2027.', 'charla', '2027-01-22 15:30:00', '2027-01-22 17:00:00', 80, 1, '{\"destacada\": true}');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `actividad_ponentes`
--

CREATE TABLE IF NOT EXISTS `actividad_ponentes` (
  `actividad_id` int NOT NULL,
  `ponente_id` int NOT NULL,
  `rol` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ponente',
  PRIMARY KEY (`actividad_id`,`ponente_id`),
  KEY `fk_act_pon_ponente` (`ponente_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `actividad_ponentes`
--

INSERT INTO `actividad_ponentes` (`actividad_id`, `ponente_id`, `rol`) VALUES
(1, 1, 'Ponente'),
(1, 3, 'Moderador'),
(2, 2, 'Ponente'),
(4, 1, 'Ponente'),
(4, 2, 'Invitado'),
(7, 3, 'Ponente'),
(9, 4, 'Ponente'),
(12, 1, 'Moderador'),
(12, 4, 'Ponente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ponentes`
--

CREATE TABLE IF NOT EXISTS `ponentes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titular` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `empresa_o_rol` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `biografia` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `web_personal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `redes_sociales` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ponentes`
--

INSERT INTO `ponentes` (`id`, `nombre`, `apellidos`, `titular`, `empresa_o_rol`, `biografia`, `foto_url`, `web_personal`, `redes_sociales`) VALUES
(1, 'Laura', 'Heras', 'Diseño de mundos y narrativa interactiva', 'Lead Game Designer · Estudio Ibérico', 'Más de 10 años diseñando sistemas de juego y narrativa para títulos AA e indie publicados en PC y consola.', 'assets/img/ponentes/laura-heras-bn.webp', NULL, '{\"twitter\": \"https://x.com\", \"linkedin\": \"https://linkedin.com\"}'),
(2, 'Laura', 'Piñera', 'Arquitectura web y multijugador en tiempo real', 'Senior Gameplay Programmer · PixelForge', 'Especializado en motores open-source, WebGL y servidores autoritativos para juegos competitivos.', 'assets/img/ponentes/laura-pinera-bn.webp', NULL, '{\"github\": \"https://github.com\", \"linkedin\": \"https://linkedin.com\"}'),
(3, 'Nikki', 'Finnemann', 'Publicación indie y marketing comunitario', 'Productora Indie · Colectivo Madrid Dev', 'Mentora de equipos independientes en programas de incubación y lanzamiento en Steam y consolas.', 'assets/img/ponentes/nikki-finnemann-estudio-bn.webp', NULL, '{\"twitch\": \"https://twitch.tv\", \"twitter\": \"https://x.com\"}'),
(4, 'Raquel', 'Jaro', 'Audio espacial y diseño sonoro adaptativo', 'Audio Director · WaveCraft Studio', 'Compositor y diseñador de audio interactivo con FMOD y Wwise para experiencias inmersivas y VR.', 'assets/img/ponentes/raquel-jaro-bn.webp', NULL, '{\"linkedin\": \"https://linkedin.com\"}');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `salas`
--

CREATE TABLE IF NOT EXISTS `salas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ubicacion` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` tinyint UNSIGNED NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `salas`
--

INSERT INTO `salas` (`id`, `nombre`, `ubicacion`, `orden`) VALUES
(1, 'Arena PS5', 'CCC Madrid · Planta 5 (Zona Gaming)', 1),
(2, 'Auditorio Tech', 'CCC Madrid · Planta 5 (Salón Principal)', 2),
(3, 'Aula Dev Lab', 'CCC Madrid · Planta 5 (Aulas Tech)', 3),
(4, 'Zona Indie & Cosplay', 'CCC Madrid · Planta 5 (Hall Central)', 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `videojuegos`
--

CREATE TABLE IF NOT EXISTS `videojuegos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `genero` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plataforma` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pegi` tinyint UNSIGNED NOT NULL DEFAULT '3',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `videojuegos`
--

INSERT INTO `videojuegos` (`id`, `nombre`, `genero`, `plataforma`, `pegi`) VALUES
(1, 'EA Sports FC 25', 'Deportes', 'PlayStation 5', 3),
(2, 'Tekken 8', 'Lucha', 'PlayStation 5', 16),
(3, 'Mario Kart 8 Deluxe', 'Conducción', 'Nintendo Switch', 3),
(4, 'Valorant', 'Shooter Táctico', 'PC', 16);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `actividades`
--
ALTER TABLE `actividades`
  ADD CONSTRAINT `fk_actividades_sala` FOREIGN KEY (`sala_id`) REFERENCES `salas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `actividad_ponentes`
--
ALTER TABLE `actividad_ponentes`
  ADD CONSTRAINT `fk_act_pon_actividad` FOREIGN KEY (`actividad_id`) REFERENCES `actividades` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_pon_ponente` FOREIGN KEY (`ponente_id`) REFERENCES `ponentes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
