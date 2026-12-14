-- Script maestro de inicialización reproducible para Gaming Week by CCC 2027
-- Crea la estructura limpia (esquemas, tablas, índices y claves foráneas sin datos ficticios).
-- Ejecutar desde la carpeta sql/:
--   Bash/CMD:   mysql -u root -p < init.sql
--   PowerShell: Get-Content init.sql | mysql -u root -p
-- Opcional (solo desarrollo/demo): ejecutar después seed_demo.sql para cargar datos de prueba.

SOURCE gw_usuarios.sql;
SOURCE gw_programa.sql;
SOURCE gw_operaciones.sql;

-- Claves foráneas inter-esquema (InnoDB en la misma instancia MySQL)
USE `gw_operaciones`;

ALTER TABLE `inscripciones`
  ADD CONSTRAINT `fk_inscripciones_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `gw_usuarios`.`usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripciones_actividad`
    FOREIGN KEY (`actividad_id`) REFERENCES `gw_programa`.`actividades` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `asistencias`
  ADD CONSTRAINT `fk_asistencias_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `gw_usuarios`.`usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asistencias_actividad`
    FOREIGN KEY (`actividad_id`) REFERENCES `gw_programa`.`actividades` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `torneos_detalle`
  ADD CONSTRAINT `fk_torneos_actividad`
    FOREIGN KEY (`actividad_id`) REFERENCES `gw_programa`.`actividades` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_torneos_videojuego`
    FOREIGN KEY (`videojuego_id`) REFERENCES `gw_programa`.`videojuegos` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE;
