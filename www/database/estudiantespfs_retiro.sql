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

-- Historial de retiros y reingresos. Las columnas de arriba guardan solo el
-- retiro VIGENTE (lo que usa la ficha y la deserción del Panel); esta tabla
-- guarda cada retiro aunque después el estudiante regrese, para no perder
-- el rastro de "se retiró en marzo por mora y regresó en junio al ponerse
-- al día".
--   origen      = 'ficha' (botón en la ficha) o 'lista' (Administración →
--                 Retirar por mora, retiro en bloque)
--   meses_debe  = meses pendientes al momento del retiro (NULL = sin pagos)
--   tipo_cierre = 'reingreso' (regresó, queda en el historial) o NULL
--                 mientras sigue retirado. Un retiro registrado por error se
--                 BORRA de esta tabla en vez de cerrarse.
CREATE TABLE IF NOT EXISTS estudiantes_retiros (
  id INT NOT NULL AUTO_INCREMENT,
  idestudiante INT NOT NULL,
  fecha_retiro DATE NOT NULL,
  motivo VARCHAR(200) NOT NULL,
  origen ENUM('ficha','lista') NOT NULL DEFAULT 'ficha',
  meses_debe INT NULL,
  retirado_por VARCHAR(30) NOT NULL,
  registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo_cierre ENUM('reingreso') NULL,
  fecha_reingreso DATE NULL,
  nota_reingreso VARCHAR(200) NULL,
  reactivado_por VARCHAR(30) NULL,
  reactivado_en DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_estudiante (idestudiante),
  KEY idx_fecha_retiro (fecha_retiro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
