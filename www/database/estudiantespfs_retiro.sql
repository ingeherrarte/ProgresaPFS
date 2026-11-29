-- Registro de retiros de estudiantes (deserción). Hasta ahora el sistema no
-- guardaba retiros: `activo` quedaba en 1 para todos y nadie lo mantenía.
-- Con estas columnas, el botón "Registrar retiro" de la ficha guarda cuándo,
-- por qué y quién lo registró, y el Panel del Administrador cuenta la
-- deserción por cohorte a partir de fecha_retiro.
--
-- Igual que recibospfs_anulacion.sql: hay filas legacy con fechas
-- '0000-00-00' (nacimiento, fechainscripcion); sin este SET SESSION el ALTER
-- puede fallar al reconstruir la tabla si el sql_mode trae NO_ZERO_DATE.
SET SESSION sql_mode = 'ALLOW_INVALID_DATES';

ALTER TABLE estudiantespfs
  ADD COLUMN fecha_retiro DATE NULL DEFAULT NULL,
  ADD COLUMN motivo_retiro VARCHAR(200) NULL DEFAULT NULL,
  ADD COLUMN retirado_por VARCHAR(30) NULL DEFAULT NULL;
