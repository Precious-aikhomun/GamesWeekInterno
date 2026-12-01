-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 30-11-2026 a las 12:55:32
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
DROP DATABASE IF EXISTS `gw_operaciones`;
CREATE DATABASE IF NOT EXISTS `gw_operaciones` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `gw_operaciones`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `actividad_id` int DEFAULT NULL,
  `inscripcion_id` int DEFAULT NULL,
  `hora_entrada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_asistencia` enum('con_inscripcion','acceso_libre') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripciones`
--

CREATE TABLE `inscripciones` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `actividad_id` int NOT NULL,
  `nombre_equipo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_inscripcion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('confirmada','lista_espera','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmada',
  `codigo_acceso` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE `torneos_detalle` (
  `actividad_id` int NOT NULL,
  `videojuego_id` int NOT NULL,
  `formato` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `premios` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reglas` text COLLATE utf8mb4_unicode_ci NOT NULL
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

CREATE TABLE `torneo_partidas` (
  `id` int NOT NULL,
  `actividad_id` int NOT NULL,
  `ronda` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_partida` tinyint UNSIGNED NOT NULL,
  `inscripcion_1_id` int DEFAULT NULL,
  `inscripcion_2_id` int DEFAULT NULL,
  `puntos_1` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `puntos_2` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `ganador_inscripcion_id` int DEFAULT NULL,
  `estado_partida` enum('pendiente','en_juego','finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_asistencias_usuario` (`usuario_id`),
  ADD KEY `idx_asistencias_insc_hora` (`inscripcion_id`,`hora_entrada`);

--
-- Indices de la tabla `inscripciones`
--
ALTER TABLE `inscripciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_acceso` (`codigo_acceso`),
  ADD UNIQUE KEY `uk_usuario_actividad` (`usuario_id`,`actividad_id`),
  ADD KEY `idx_inscripciones_act_estado_fecha` (`actividad_id`,`estado`,`fecha_inscripcion`);

--
-- Indices de la tabla `torneos_detalle`
--
ALTER TABLE `torneos_detalle`
  ADD PRIMARY KEY (`actividad_id`),
  ADD KEY `idx_torneos_videojuego` (`videojuego_id`);

--
-- Indices de la tabla `torneo_partidas`
--
ALTER TABLE `torneo_partidas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_partidas_act_ronda` (`actividad_id`,`ronda`,`numero_partida`),
  ADD KEY `fk_partidas_insc_1` (`inscripcion_1_id`),
  ADD KEY `fk_partidas_insc_2` (`inscripcion_2_id`),
  ADD KEY `fk_partidas_ganador` (`ganador_inscripcion_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inscripciones`
--
ALTER TABLE `inscripciones`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `torneo_partidas`
--
ALTER TABLE `torneo_partidas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
--
-- Base de datos: `gw_programa`
--
DROP DATABASE IF EXISTS `gw_programa`;
CREATE DATABASE IF NOT EXISTS `gw_programa` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `gw_programa`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `actividades`
--

CREATE TABLE `actividades` (
  `id` int NOT NULL,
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
  `datos_extra` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE `actividad_ponentes` (
  `actividad_id` int NOT NULL,
  `ponente_id` int NOT NULL,
  `rol` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Ponente'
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

CREATE TABLE `ponentes` (
  `id` int NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titular` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `empresa_o_rol` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `biografia` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `web_personal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `redes_sociales` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ponentes`
--

INSERT INTO `ponentes` (`id`, `nombre`, `apellidos`, `titular`, `empresa_o_rol`, `biografia`, `foto_url`, `web_personal`, `redes_sociales`) VALUES
(1, 'Lucía', 'Fernández Vega', 'Diseño de mundos y narrativa interactiva', 'Lead Game Designer · Estudio Ibérico', 'Más de 10 años diseñando sistemas de juego y narrativa para títulos AA e indie publicados en PC y consola.', NULL, NULL, '{\"twitter\": \"https://x.com\", \"linkedin\": \"https://linkedin.com\"}'),
(2, 'Marcos', 'Serrano Gil', 'Arquitectura web y multijugador en tiempo real', 'Senior Gameplay Programmer · PixelForge', 'Especializado en motores open-source, WebGL y servidores autoritativos para juegos competitivos.', NULL, NULL, '{\"github\": \"https://github.com\", \"linkedin\": \"https://linkedin.com\"}'),
(3, 'Elena', 'Navarro Ruiz', 'Publicación indie y marketing comunitario', 'Productora Indie · Colectivo Madrid Dev', 'Mentora de equipos independientes en programas de incubación y lanzamiento en Steam y consolas.', NULL, NULL, '{\"twitch\": \"https://twitch.tv\", \"twitter\": \"https://x.com\"}'),
(4, 'Carlos', 'Méndez Torres', 'Audio espacial y diseño sonoro adaptativo', 'Audio Director · WaveCraft Studio', 'Compositor y diseñador de audio interactivo con FMOD y Wwise para experiencias inmersivas y VR.', NULL, NULL, '{\"linkedin\": \"https://linkedin.com\"}');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `salas`
--

CREATE TABLE `salas` (
  `id` int NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ubicacion` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` tinyint UNSIGNED NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE `videojuegos` (
  `id` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `genero` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plataforma` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pegi` tinyint UNSIGNED NOT NULL DEFAULT '3'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `videojuegos`
--

INSERT INTO `videojuegos` (`id`, `nombre`, `genero`, `plataforma`, `pegi`) VALUES
(1, 'EA Sports FC 25', 'Deportes', 'PlayStation 5', 3),
(2, 'Tekken 8', 'Lucha', 'PlayStation 5', 16),
(3, 'Mario Kart 8 Deluxe', 'Conducción', 'Nintendo Switch', 3),
(4, 'Valorant', 'Shooter Táctico', 'PC', 16);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `actividades`
--
ALTER TABLE `actividades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_actividades_fecha_inicio` (`fecha_inicio`),
  ADD KEY `idx_actividades_tipo_inicio` (`tipo`,`fecha_inicio`),
  ADD KEY `idx_actividades_tematica` (`tematica`),
  ADD KEY `fk_actividades_sala` (`sala_id`);

--
-- Indices de la tabla `actividad_ponentes`
--
ALTER TABLE `actividad_ponentes`
  ADD PRIMARY KEY (`actividad_id`,`ponente_id`),
  ADD KEY `fk_act_pon_ponente` (`ponente_id`);

--
-- Indices de la tabla `ponentes`
--
ALTER TABLE `ponentes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `salas`
--
ALTER TABLE `salas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `videojuegos`
--
ALTER TABLE `videojuegos`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `actividades`
--
ALTER TABLE `actividades`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `ponentes`
--
ALTER TABLE `ponentes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `salas`
--
ALTER TABLE `salas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `videojuegos`
--
ALTER TABLE `videojuegos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
--
-- Base de datos: `gw_usuarios`
--
DROP DATABASE IF EXISTS `gw_usuarios`;
CREATE DATABASE IF NOT EXISTS `gw_usuarios` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `gw_usuarios`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date NOT NULL,
  `nickname` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellidos`, `email`, `password_hash`, `telefono`, `fecha_nacimiento`, `nickname`, `fecha_registro`) VALUES
(1, 'Admin', 'CCC Madrid', 'admin@gameweek.es', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '600111222', '1995-03-15', 'AdminGW', '2026-11-27 13:29:01'),
(2, 'Laura', 'Gómez Martín', 'laura.gomez@alumno.es', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '600333444', '2004-07-22', 'LauGamer', '2026-11-27 13:29:01'),
(3, 'David', 'Ruiz Sánchez', 'david.ruiz@alumno.es', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2009-11-10', 'DaviPro', '2026-11-27 13:29:01');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
