-- sql/gw_captacion.sql
-- Base de datos independiente para la captación por QR de Gaming Week by CCC 2027.
-- IMPORTANTE: Este archivo queda fuera de sql/init.sql para evitar que reinicios de desarrollo
-- afecten a registros reales captados por QR.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `gw_captacion`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gw_captacion`;

-- --------------------------------------------------------
-- Tabla principal de registros captados mediante QR
-- Esquema compatible 1:1 con gw_usuarios.usuarios + trazabilidad de campaña y RGPD
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `registros_qr` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date NOT NULL,
  `nickname` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origen` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acepta_privacidad` tinyint(1) NOT NULL DEFAULT 1,
  `acepta_aviso_lanzamiento` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `migrado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registros_qr_email` (`email`),
  KEY `idx_registros_qr_fecha` (`fecha_registro`),
  KEY `idx_registros_qr_origen` (`origen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Registro de intentos para rate-limiting (registro QR y login del mini-panel)
-- Diseñado para funcionar únicamente con SELECT e INSERT.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `intentos_qr` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_intentos_qr_tipo_ip_fecha` (`tipo`,`ip`,`fecha`),
  KEY `idx_intentos_qr_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

-- ============================================================================
-- RECOMENDACIÓN DE SEGURIDAD (permisos mínimos y aislamiento en producción)
-- ============================================================================
-- 1. Crea un usuario MySQL exclusivo para la captación QR y el mini-panel con
--    permisos únicamente de lectura e inserción sobre gw_captacion:
--
--    CREATE USER IF NOT EXISTS 'gw_qr_user'@'localhost'
--      IDENTIFIED BY 'CAMBIA_ESTA_CLAVE_SEGURA';
--    GRANT SELECT, INSERT ON `gw_captacion`.* TO 'gw_qr_user'@'localhost';
--    FLUSH PRIVILEGES;
--
-- 2. Asegúrate de que el usuario MySQL usado por la app principal en desarrollo
--    (DB_USER en includes/config.local.php) NO tenga permisos sobre `gw_captacion`.
--
-- 3. Programa copias de seguridad periódicas de esta base de datos:
--    mysqldump -u usuario_backup -p --single-transaction gw_captacion > backup_gw_captacion_$(date +%F).sql
