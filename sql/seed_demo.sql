-- Script de datos de demostración/desarrollo para Gaming Week by CCC 2027
-- Contiene todos los registros ficticios (usuarios, programa, ponentes, torneos e inscripciones).
-- SOLO para desarrollo/demo: NO ejecutar en entornos de producción.
--
-- Requisito previo: haber inicializado la estructura con init.sql.
-- Ejecutar desde la carpeta sql/:
--   Bash/CMD:   mysql -u root -p < seed_demo.sql
--   PowerShell: Get-Content seed_demo.sql | mysql -u root -p
--
-- Cuentas de prueba incluidas (contraseña común: Demo2027!):
--   - admin@gamingweek.es
--   - laura.gomez@alumno.es
--   - david.ruiz@alumno.es

SET NAMES utf8mb4;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

START TRANSACTION;

-- =========================================================================
-- 1. gw_usuarios
-- =========================================================================
USE `gw_usuarios`;

INSERT INTO `usuarios` (`id`, `nombre`, `apellidos`, `email`, `password_hash`, `telefono`, `fecha_nacimiento`, `nickname`, `fecha_registro`) VALUES
(1, 'Admin', 'CCC Madrid', 'admin@gamingweek.es', '$2y$10$1jJSkzM0Y6wAewIj/EnJZOVtRsBR3V6BzxVSu/wZzm5LA46x8wOI.', '600111222', '1995-03-15', 'AdminGW', '2026-11-27 13:29:01'),
(2, 'Laura', 'Gómez Martín', 'laura.gomez@alumno.es', '$2y$10$1jJSkzM0Y6wAewIj/EnJZOVtRsBR3V6BzxVSu/wZzm5LA46x8wOI.', '600333444', '2004-07-22', 'LauGamer', '2026-11-27 13:29:01'),
(3, 'David', 'Ruiz Sánchez', 'david.ruiz@alumno.es', '$2y$10$1jJSkzM0Y6wAewIj/EnJZOVtRsBR3V6BzxVSu/wZzm5LA46x8wOI.', NULL, '2009-11-10', 'DaviPro', '2026-11-27 13:29:01');

-- =========================================================================
-- 2. gw_programa
-- =========================================================================
USE `gw_programa`;

INSERT INTO `salas` (`id`, `nombre`, `ubicacion`, `orden`) VALUES
(1, 'Arena PS5', 'CCC Madrid · Planta 5 (Zona Gaming)', 1),
(2, 'Auditorio Tech', 'CCC Madrid · Planta 5 (Salón Principal)', 2),
(3, 'Aula Dev Lab', 'CCC Madrid · Planta 5 (Aulas Tech)', 3),
(4, 'Zona Indie & Cosplay', 'CCC Madrid · Planta 5 (Hall Central)', 4);

INSERT INTO `videojuegos` (`id`, `nombre`, `genero`, `plataforma`, `pegi`) VALUES
(1, 'EA Sports FC 25', 'Deportes', 'PlayStation 5', 3),
(2, 'Tekken 8', 'Lucha', 'PlayStation 5', 16),
(3, 'Mario Kart 8 Deluxe', 'Conducción', 'Nintendo Switch', 3),
(4, 'Valorant', 'Shooter Táctico', 'PC', 16);

INSERT INTO `ponentes` (`id`, `nombre`, `apellidos`, `titular`, `empresa_o_rol`, `biografia`, `foto_url`, `web_personal`, `redes_sociales`) VALUES
(1, 'Laura', 'Heras', 'Diseño de mundos y narrativa interactiva', 'Lead Game Designer · Estudio Ibérico', 'Más de 10 años diseñando sistemas de juego y narrativa para títulos AA e indie publicados en PC y consola.', 'assets/img/ponentes/laura-heras-bn.webp', NULL, '{"twitter": "https://x.com", "linkedin": "https://linkedin.com"}'),
(2, 'Laura', 'Piñera', 'Arquitectura web y multijugador en tiempo real', 'Senior Gameplay Programmer · PixelForge', 'Especializado en motores open-source, WebGL y servidores autoritativos para juegos competitivos.', 'assets/img/ponentes/laura-pinera-bn.webp', NULL, '{"github": "https://github.com", "linkedin": "https://linkedin.com"}'),
(3, 'Nikki', 'Finnemann', 'Publicación indie y marketing comunitario', 'Productora Indie · Colectivo Madrid Dev', 'Mentora de equipos independientes en programas de incubación y lanzamiento en Steam y consolas.', 'assets/img/ponentes/nikki-finnemann-estudio-bn.webp', NULL, '{"twitch": "https://twitch.tv", "twitter": "https://x.com"}'),
(4, 'Raquel', 'Jaro', 'Audio espacial y diseño sonoro adaptativo', 'Audio Director · WaveCraft Studio', 'Compositor y diseñador de audio interactivo con FMOD y Wwise para experiencias inmersivas y VR.', 'assets/img/ponentes/raquel-jaro-bn.webp', NULL, '{"linkedin": "https://linkedin.com"}');

INSERT INTO `actividades` (`id`, `sala_id`, `codigo_programa`, `tematica`, `titulo`, `descripcion`, `tipo`, `fecha_inicio`, `fecha_fin`, `aforo_maximo`, `requiere_inscripcion`, `datos_extra`) VALUES
(1, 2, 'Ponencia 1', 'Novedades', 'Apertura Gaming Week by CCC 2027: Novedades de la Industria', 'Charla inaugural sobre las tendencias tecnológicas, motores gráficos y salidas profesionales en desarrollo de videojuegos para 2027.', 'charla', '2027-01-18 12:00:00', '2027-01-18 13:30:00', 80, 1, '{"nivel": "Todos los públicos", "destacada": true}'),
(2, 3, 'Taller 1.1', 'Game Design', 'Prototipado rápido de videojuegos en la web', 'Taller práctico paso a paso para construir un prototipo jugable en navegador desde cero con arquitectura limpia.', 'taller', '2027-01-18 14:00:00', '2027-01-18 16:30:00', 24, 1, '{"material": "Equipo disponible en el aula", "requisitos": "Conocimientos básicos de programación"}'),
(3, 1, 'Torneo 1', 'eSports', 'Copa Inaugural EA Sports FC 25 (PS5)', 'Torneo oficial 1v1 en eliminación directa sobre PlayStation 5 con fase final en pantalla grande.', 'torneo', '2027-01-18 14:00:00', '2027-01-18 17:00:00', 16, 1, '{"consola": "PS5", "por_equipos": false}'),
(4, 2, 'Ponencia 2', 'Game Design', 'IA y comportamientos emergentes en NPCs', 'Cómo diseñar enemigos y compañeros creíbles combinando máquinas de estados, árboles de comportamiento e IA generativa.', 'charla', '2027-01-19 12:00:00', '2027-01-19 13:30:00', 80, 1, '{"nivel": "Intermedio"}'),
(5, 1, 'Torneo 2', 'eSports', 'Torneo Oficial Tekken 8 (PS5)', 'Competición 1v1 al mejor de 3 combates en Arena PS5. Requiere edad mínima PEGI 16.', 'torneo', '2027-01-19 14:00:00', '2027-01-19 17:00:00', 16, 1, '{"consola": "PS5", "por_equipos": false}'),
(6, 4, 'Expo Indie', 'Día Indie', 'Showcase Día Indie: Prueba proyectos de estudios y alumnos', 'Espacio abierto durante toda la jornada para probar demos jugables de desarrolladores independientes y proyectos DAW/3D de CCC.', 'actividad_libre', '2027-01-20 12:00:00', '2027-01-20 17:00:00', NULL, 0, '{"acceso": "Libre durante todo el horario"}'),
(7, 2, 'Ponencia 3', 'Día Indie', 'De proyecto de clase a Steam: guía indie realista', 'Experiencias reales de alcance, presupuesto, playtesting y lanzamiento de un primer juego independiente.', 'charla', '2027-01-20 13:00:00', '2027-01-20 14:30:00', 80, 1, '{"destacada": true}'),
(8, 1, 'Torneo 3', 'eSports', 'Grand Prix Mario Kart 8 Deluxe', 'Carreras eliminatorias a 150cc abiertas a todos los asistentes en modo local.', 'torneo', '2027-01-20 15:00:00', '2027-01-20 17:00:00', 16, 1, '{"por_equipos": false}'),
(9, 3, 'Taller 2.1', 'Audio & Arte', 'Diseño sonoro adaptativo para videojuegos', 'Creación de paisajes sonoros dinámicos que reaccionan a la acción del jugador en tiempo real.', 'taller', '2027-01-21 12:00:00', '2027-01-21 14:00:00', 20, 1, '{"requisitos": "Ninguno"}'),
(10, 3, 'Torneo 4', 'eSports', 'Reto Valorant 5v5 por Equipos', 'Partidas rápidas por equipos en PC. Indica el nombre de tu equipo al inscribirte (PEGI 16).', 'torneo', '2027-01-21 14:00:00', '2027-01-21 17:00:00', 20, 1, '{"por_equipos": true}'),
(11, 4, 'Cosplay', 'Cosplay', 'Exhibición, Concurso y Photocall Cosplay', 'Pasarela libre y sesión de fotos temática en el Hall Central con jurado invitado.', 'actividad_libre', '2027-01-22 12:00:00', '2027-01-22 15:00:00', NULL, 0, '{"acceso": "Libre", "premio_mejor_caracterizacion": true}'),
(12, 2, 'Clausura', 'Novedades', 'Novedades VR/Next-Gen y Entrega de Premios', 'Repaso a las tecnologías inmersivas emergentes y ceremonia oficial de entrega de trofeos de la Gaming Week by CCC 2027.', 'charla', '2027-01-22 15:30:00', '2027-01-22 17:00:00', 80, 1, '{"destacada": true}');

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

-- =========================================================================
-- 3. gw_operaciones
-- =========================================================================
USE `gw_operaciones`;

INSERT INTO `torneos_detalle` (`actividad_id`, `videojuego_id`, `formato`, `premios`, `reglas`) VALUES
(3, 1, '1v1 Eliminación directa', 'Trofeo Gaming Week by CCC 2027 + Periférico gaming para el 1.º y 2.º puesto', 'Partidos de 5 minutos por parte. Controles estándar, equipos de club oficiales, empate resuelto en prórroga y penaltis.'),
(5, 2, '1v1 Al mejor de 3 (BO3)', 'Trofeo Gaming Week by CCC 2027 + Tarjeta regalo PlayStation Store', 'Combates estándar a 3 rondas de 60 segundos. Prohibido pausar durante la ronda. Final al mejor de 5.'),
(8, 3, 'Grupos de 4 jugadores (150cc)', 'Trofeo Gaming Week by CCC 2027 + Merchandising oficial', 'Copa de 4 carreras por ronda, objetos normales y sin ayuda de volante inteligente.'),
(10, 4, '5v5 Eliminación directa', 'Trofeo al equipo campeón + Packs gaming para el quinteto ganador', 'Formato Swiftplay hasta semifinales; gran final a 13 rondas en mapa elegido por veto.');

INSERT INTO `inscripciones` (`id`, `usuario_id`, `actividad_id`, `nombre_equipo`, `fecha_inscripcion`, `estado`, `codigo_acceso`) VALUES
(1, 2, 1, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-LAU1'),
(2, 2, 3, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-LAU3'),
(3, 3, 3, NULL, '2026-11-27 13:29:01', 'confirmada', 'GW27-DAV3'),
(4, 2, 2, NULL, '2026-11-30 12:31:59', 'cancelada', 'GW-02-9E058B');

INSERT INTO `torneo_partidas` (`id`, `actividad_id`, `ronda`, `numero_partida`, `inscripcion_1_id`, `inscripcion_2_id`, `puntos_1`, `puntos_2`, `ganador_inscripcion_id`, `estado_partida`) VALUES
(1, 3, 'Semifinal', 1, 2, 3, 0, 0, NULL, 'pendiente'),
(2, 3, 'Semifinal', 2, NULL, NULL, 0, 0, NULL, 'pendiente'),
(3, 3, 'Final', 1, NULL, NULL, 0, 0, NULL, 'pendiente'),
(4, 5, 'Semifinal', 1, NULL, NULL, 0, 0, NULL, 'pendiente'),
(5, 5, 'Semifinal', 2, NULL, NULL, 0, 0, NULL, 'pendiente'),
(6, 5, 'Final', 1, NULL, NULL, 0, 0, NULL, 'pendiente');

COMMIT;
