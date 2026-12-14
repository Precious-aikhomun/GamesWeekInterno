-- sql/migracion_qr_a_usuarios.sql
-- Script de migración para ejecutar el día del lanzamiento oficial.
-- Copia las cuentas captadas en `gw_captacion.registros_qr` hacia `gw_usuarios.usuarios`.
--
-- REQUISITOS PREVIOS:
-- 1. Hacer copia de seguridad de `gw_captacion` y `gw_usuarios` antes de ejecutar.
-- 2. Ejecutar con un usuario MySQL que tenga permisos sobre ambos esquemas
--    (el usuario limitado de la página QR no tiene acceso a `gw_usuarios`).

START TRANSACTION;

INSERT IGNORE INTO `gw_usuarios`.`usuarios` (
  `nombre`,
  `apellidos`,
  `email`,
  `password_hash`,
  `telefono`,
  `fecha_nacimiento`,
  `nickname`,
  `fecha_registro`
)
SELECT
  r.`nombre`,
  r.`apellidos`,
  r.`email`,
  r.`password_hash`,
  r.`telefono`,
  r.`fecha_nacimiento`,
  r.`nickname`,
  r.`fecha_registro`
FROM `gw_captacion`.`registros_qr` AS r
WHERE r.`migrado_en` IS NULL;

-- Marca como migrados los registros que ya existen en `gw_usuarios.usuarios`
UPDATE `gw_captacion`.`registros_qr` AS r
INNER JOIN `gw_usuarios`.`usuarios` AS u ON u.`email` = r.`email`
SET r.`migrado_en` = NOW()
WHERE r.`migrado_en` IS NULL;

COMMIT;

-- Consultas de verificación post-migración
SELECT COUNT(*) AS total_captados_qr FROM `gw_captacion`.`registros_qr`;
SELECT COUNT(*) AS total_marcados_migrados FROM `gw_captacion`.`registros_qr` WHERE `migrado_en` IS NOT NULL;
SELECT COUNT(*) AS total_en_gw_usuarios FROM `gw_usuarios`.`usuarios`;
