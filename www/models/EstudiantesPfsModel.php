<?php
require_once __DIR__ . "/../config/Conexion.php";

class EstudiantesPfsModel {

    // El buscador legacy usaba 3 = 'Miércoles', pero el alta de estudiantes
    // (ingresoestudiantepfs.php) define 3 = 'Diario'; se usa la semántica
    // del formulario de alta, que es la fuente real de los datos.
    private static array $planes = [1 => 'Sábado', 2 => 'Domingo', 3 => 'Diario'];
    private static array $jornadas = [1 => 'Matutina', 2 => 'Vespertina'];

    public static function nombrePlan($plan): string {
        return self::$planes[$plan] ?? 'No definido';
    }

    public static function nombreJornada($jornada): string {
        return self::$jornadas[$jornada] ?? 'No definida';
    }

    public static function planes(): array {
        return self::$planes;
    }

    public static function jornadas(): array {
        return self::$jornadas;
    }

    // Los cursos se leen de la tabla real en vez de repetir un arreglo fijo:
    // el buscador legacy tenía un curso con la Ñ mal codificada en un
    // switch/case hardcodeado que nunca hacía match contra el valor real
    // enviado por el <select>, dejando el estudiante sin curso asignado.
    public static function obtenerCursos(PDO $db): array {
        $stmt = $db->query("SELECT id, nombre FROM `diplomado-curso` ORDER BY nombre");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function obtenerPorId(PDO $db, int $id): ?array {
        $stmt = $db->prepare("SELECT * FROM estudiantespfs WHERE idestudiante = ?");
        $stmt->execute([$id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    // ── Retiro (deserción) y reingreso ─────────────────────────────────
    // Marca al estudiante como retirado (activo = 0) con fecha, motivo y
    // quién lo registró, lo saca de los grupos donde estaba activo para que
    // deje de aparecer en Asistencia/Notas/Reportes, y deja una fila en
    // estudiantes_retiros (historial que sobrevive a un reingreso).
    // Requiere database/estudiantespfs_retiro.sql.
    //
    // No abre transacción propia: retirarVarios() envuelve varios retiros en
    // una sola. Usar registrarRetiro() para uno solo.
    private static function aplicarRetiro(PDO $db, int $id, string $fecha, string $motivo, string $usuario, string $origen, ?int $mesesDebe): bool {
        $stmt = $db->prepare(
            "UPDATE estudiantespfs SET activo = '0', fecha_retiro = ?, motivo_retiro = ?, retirado_por = ?
              WHERE idestudiante = ? AND fecha_retiro IS NULL"
        );
        $stmt->execute([$fecha, $motivo, $usuario, $id]);
        if ($stmt->rowCount() === 0) {
            return false;
        }
        $db->prepare(
            "UPDATE grupos_estudiantes SET activo = 0, quitado_por = ?, quitado_en = NOW()
              WHERE idestudiante = ? AND activo = 1"
        )->execute([$usuario, $id]);
        $db->prepare(
            "INSERT INTO estudiantes_retiros (idestudiante, fecha_retiro, motivo, origen, meses_debe, retirado_por)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([$id, $fecha, $motivo, $origen, $mesesDebe, $usuario]);
        return true;
    }

    public static function registrarRetiro(PDO $db, int $id, string $fecha, string $motivo, string $usuario, ?int $mesesDebe = null): bool {
        $db->beginTransaction();
        try {
            if (!self::aplicarRetiro($db, $id, $fecha, $motivo, $usuario, 'ficha', $mesesDebe)) {
                $db->rollBack();
                return false;
            }
            $db->commit();
            return true;
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error al registrar retiro: " . $e->getMessage());
            return false;
        }
    }

    // Retiro en bloque desde Administración → Retirar por mora.
    // $estudiantes = [idestudiante => meses_debe|null]. Todo o nada: si
    // falla la base a medio camino no quedan retiros a medias. Los que ya
    // estaban retirados se cuentan aparte (no es error).
    public static function retirarVarios(PDO $db, array $estudiantes, string $fecha, string $motivo, string $usuario): array {
        $res = ['retirados' => 0, 'omitidos' => 0, 'error' => false];
        $db->beginTransaction();
        try {
            foreach ($estudiantes as $id => $mesesDebe) {
                if (self::aplicarRetiro($db, (int)$id, $fecha, $motivo, $usuario, 'lista', $mesesDebe)) {
                    $res['retirados']++;
                } else {
                    $res['omitidos']++;
                }
            }
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error en retiro en bloque: " . $e->getMessage());
            return ['retirados' => 0, 'omitidos' => 0, 'error' => true];
        }
        return $res;
    }

    // Reingreso: el estudiante regresó (normalmente tras ponerse al día).
    // Vuelve a activo, se limpia el retiro vigente (ya no cuenta como
    // deserción en el Panel) pero el retiro queda en el historial con la
    // fecha de reingreso. Si se indica grupo, se le agrega de nuevo (si ya
    // tenía fila en ese grupo se reactiva, conservando asistencia/notas).
    public static function reactivar(PDO $db, int $id, string $fechaReingreso, string $nota, string $usuario, ?int $grupoId): bool {
        require_once __DIR__ . "/GruposModel.php";
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "UPDATE estudiantespfs SET activo = '1', fecha_retiro = NULL, motivo_retiro = NULL, retirado_por = NULL
                  WHERE idestudiante = ? AND fecha_retiro IS NOT NULL"
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return false;
            }
            $db->prepare(
                "UPDATE estudiantes_retiros
                    SET tipo_cierre = 'reingreso', fecha_reingreso = ?, nota_reingreso = ?, reactivado_por = ?, reactivado_en = NOW()
                  WHERE idestudiante = ? AND tipo_cierre IS NULL"
            )->execute([$fechaReingreso, $nota !== '' ? $nota : null, $usuario, $id]);
            if ($grupoId !== null) {
                GruposModel::agregarMiembro($db, $grupoId, $id, $usuario);
            }
            $db->commit();
            return true;
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error al reactivar estudiante: " . $e->getMessage());
            return false;
        }
    }

    // Retiro registrado por error: se deshace sin dejar rastro en el
    // historial (no fue un retiro real). No lo vuelve a agregar a su grupo:
    // eso se hace desde Grupos o con "Reactivar" si regresó de verdad.
    public static function anularRetiro(PDO $db, int $id): bool {
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "UPDATE estudiantespfs SET activo = '1', fecha_retiro = NULL, motivo_retiro = NULL, retirado_por = NULL
                  WHERE idestudiante = ? AND fecha_retiro IS NOT NULL"
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return false;
            }
            $db->prepare("DELETE FROM estudiantes_retiros WHERE idestudiante = ? AND tipo_cierre IS NULL")->execute([$id]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error al anular retiro: " . $e->getMessage());
            return false;
        }
    }

    public static function historialRetiros(PDO $db, int $id): array {
        $stmt = $db->prepare("SELECT * FROM estudiantes_retiros WHERE idestudiante = ? ORDER BY fecha_retiro DESC, id DESC");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Últimos retiros registrados (vigentes o ya reingresados), para la
    // lista de Administración → Retirar por mora.
    public static function retirosRecientes(PDO $db, int $limite = 30): array {
        $stmt = $db->prepare(
            "SELECT r.*, e.nombre, e.apellidos
               FROM estudiantes_retiros r
               JOIN estudiantespfs e ON e.idestudiante = r.idestudiante
              ORDER BY r.registrado_en DESC, r.id DESC
              LIMIT " . max(1, $limite)
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function buscarPorCarnet(PDO $db, string $carnet): ?array {
        $sql = "SELECT e.idestudiante, e.nombre, e.apellidos, e.codcurso, e.activo,
                       d.nombre AS nombrecurso
                FROM estudiantespfs e
                LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
                WHERE e.idestudiante = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$carnet]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    // Búsqueda server-side por nombre/apellidos o carné (idestudiante),
    // paginada. Devuelve ['total' => N, 'filas' => [...]] para que el
    // controlador arme la paginación sin tener que traer todo el resultado
    // a memoria.
    public static function buscarPorNombre(PDO $db, string $termino, int $pagina, int $porPagina): array {
        $comodin = '%' . $termino . '%';

        $stmtTotal = $db->prepare(
            "SELECT COUNT(*) FROM estudiantespfs
             WHERE CONCAT(nombre, ' ', apellidos) LIKE ? OR idestudiante LIKE ?"
        );
        $stmtTotal->execute([$comodin, $comodin]);
        $total = (int)$stmtTotal->fetchColumn();

        $offset = max(0, ($pagina - 1) * $porPagina);
        $sql = "SELECT e.idestudiante, e.nombre, e.apellidos, e.plan, e.jornada,
                       e.telefonomovil, e.activo, d.nombre AS nombrecurso
                FROM estudiantespfs e
                LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
                WHERE CONCAT(e.nombre, ' ', e.apellidos) LIKE ? OR e.idestudiante LIKE ?
                ORDER BY e.idestudiante DESC
                LIMIT ? OFFSET ?";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(1, $comodin, PDO::PARAM_STR);
        $stmt->bindValue(2, $comodin, PDO::PARAM_STR);
        $stmt->bindValue(3, $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['total' => $total, 'filas' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    // El carné siempre ha sido AÑO + secuencial de 3 dígitos (ej. 2026364 =
    // estudiante #364 inscrito en 2026) — el año es cuándo se INSCRIBIÓ, no
    // el ciclo que va a estudiar (un estudiante que se inscribe en
    // diciembre 2026 para el ciclo de enero 2027 conserva el prefijo 2026,
    // igual que siempre). Antes esto se mantenía a mano cada enero; ahora
    // se detecta solo: si todavía no hay ningún carné con el prefijo del
    // año actual, arranca en año*1000+1 en vez de seguir incrementando el
    // correlativo del año anterior.
    private static function siguienteId(PDO $db): int {
        $anio = (int)date('Y');
        $stmt = $db->prepare("SELECT MAX(idestudiante) FROM estudiantespfs WHERE idestudiante BETWEEN ? AND ?");
        $stmt->execute([$anio * 1000, $anio * 1000 + 999]);
        $max = (int)$stmt->fetchColumn();
        return $max > 0 ? $max + 1 : $anio * 1000 + 1;
    }

    // El correlativo se calcula con MAX(idestudiante)+1, igual que en
    // recibos; ante una colisión de PK se reintenta con un nuevo
    // correlativo en vez de fallar (o, peor, insertar silenciosamente
    // nada como hacía ingresopfs2.php, que nunca revisaba el resultado).
    public static function crear(PDO $db, array $datos): int {
        $sql = "INSERT INTO estudiantespfs (
            idestudiante, nombre, apellidos, nacimiento, codcurso, plan, jornada,
            dpi, cedula, direccion, email, telefonomovil, telefonocasa, telefonotrabajo,
            ultimoanio, establecimiento,
            pnombre, papellidos, pcedula, ptelefono, ptrabajo, ptelefonotrabajo, pdirecciont,
            mnombre, mapellidos, mcedula, mtelefono, mtrabajo, mtelefonotrabajo, mdirecciont,
            activo, fechainscripcion, horaregistro, usuario, enteradopor, observacion
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            1, CURDATE(), NOW(), ?, ?, ?
        )";

        $intentos = 0;
        do {
            $intentos++;
            $id = self::siguienteId($db);
            $stmt = $db->prepare($sql);
            try {
                $stmt->execute([
                    $id, $datos['nombre'], $datos['apellidos'], $datos['nacimiento'], $datos['codcurso'], $datos['plan'], $datos['jornada'],
                    $datos['dpi'], $datos['cedula'], $datos['direccion'], $datos['email'], $datos['telefonomovil'], $datos['telefonocasa'], $datos['telefonotrabajo'],
                    $datos['ultimoanio'], $datos['establecimiento'],
                    $datos['pnombre'], $datos['papellidos'], $datos['pcedula'], $datos['ptelefono'], $datos['ptrabajo'], $datos['ptelefonotrabajo'], $datos['pdirecciont'],
                    $datos['mnombre'], $datos['mapellidos'], $datos['mcedula'], $datos['mtelefono'], $datos['mtrabajo'], $datos['mtelefonotrabajo'], $datos['mdirecciont'],
                    $datos['usuario'], $datos['enteradopor'], $datos['observacion'],
                ]);
                return $id;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && $intentos < 5) {
                    continue;
                }
                throw $e;
            }
        } while ($intentos < 5);

        throw new RuntimeException("No se pudo generar un carné único.");
    }

    // Actualiza los mismos campos editables del alta (todo menos carné,
    // activo, fecha de inscripción y el usuario que registró originalmente).
    // Se deja constancia de quién editó y cuándo, igual que en la anulación
    // de recibos.
    public static function actualizar(PDO $db, int $id, array $datos, string $usuario): void {
        $sql = "UPDATE estudiantespfs SET
            nombre = ?, apellidos = ?, nacimiento = ?, codcurso = ?, plan = ?, jornada = ?,
            dpi = ?, cedula = ?, direccion = ?, email = ?, telefonomovil = ?, telefonocasa = ?, telefonotrabajo = ?,
            ultimoanio = ?, establecimiento = ?,
            pnombre = ?, papellidos = ?, pcedula = ?, ptelefono = ?, ptrabajo = ?, ptelefonotrabajo = ?, pdirecciont = ?,
            mnombre = ?, mapellidos = ?, mcedula = ?, mtelefono = ?, mtrabajo = ?, mtelefonotrabajo = ?, mdirecciont = ?,
            enteradopor = ?, observacion = ?,
            editado_por = ?, fecha_edicion = NOW()
            WHERE idestudiante = ?";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $datos['nombre'], $datos['apellidos'], $datos['nacimiento'], $datos['codcurso'], $datos['plan'], $datos['jornada'],
            $datos['dpi'], $datos['cedula'], $datos['direccion'], $datos['email'], $datos['telefonomovil'], $datos['telefonocasa'], $datos['telefonotrabajo'],
            $datos['ultimoanio'], $datos['establecimiento'],
            $datos['pnombre'], $datos['papellidos'], $datos['pcedula'], $datos['ptelefono'], $datos['ptrabajo'], $datos['ptelefonotrabajo'], $datos['pdirecciont'],
            $datos['mnombre'], $datos['mapellidos'], $datos['mcedula'], $datos['mtelefono'], $datos['mtrabajo'], $datos['mtelefonotrabajo'], $datos['mdirecciont'],
            $datos['enteradopor'], $datos['observacion'],
            $usuario, $id,
        ]);
    }

    // Sin bitácora por campo (a diferencia de recibos/depósitos): aquí solo
    // se sobrescribe editado_por/fecha_edicion en cada edición, así que
    // esto lista QUIÉN editó a QUIÉN y CUÁNDO, no el detalle de qué cambió.
    // Se muestra en "Editar Estudiante" cuando todavía no se ha buscado
    // ningún carné.
    public static function editadosRecientemente(PDO $db, int $limite = 50): array {
        $stmt = $db->prepare(
            "SELECT idestudiante, nombre, apellidos, editado_por, fecha_edicion
             FROM estudiantespfs WHERE fecha_edicion IS NOT NULL
             ORDER BY fecha_edicion DESC LIMIT ?"
        );
        $stmt->bindValue(1, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Toda la validación vive aquí (y no en el controlador) para que la
    // compartan el alta y la edición de estudiantes. El <select> de curso
    // viene de la tabla real (ver obtenerCursos), así que el valor recibido
    // solo puede ser un id que ya existe en esa lista.
    public static function validar(array $post, array $cursos): array {
        $errores = [];

        if (trim($post['nombre'] ?? '') === '') {
            $errores[] = "El nombre es obligatorio.";
        }
        if (trim($post['apellidos'] ?? '') === '') {
            $errores[] = "Los apellidos son obligatorios.";
        }

        $nacimiento = trim($post['nacimiento'] ?? '');
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nacimiento, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            $errores[] = "La fecha de nacimiento no es válida.";
        }

        $codcurso = (int)($post['codcurso'] ?? 0);
        if (!array_key_exists($codcurso, $cursos)) {
            $errores[] = "Seleccione un curso válido.";
        }

        $plan = (int)($post['plan'] ?? 0);
        if (!array_key_exists($plan, self::planes())) {
            $errores[] = "Seleccione un plan/día válido.";
        }

        $jornada = (int)($post['jornada'] ?? 0);
        if (!array_key_exists($jornada, self::jornadas())) {
            $errores[] = "Seleccione una jornada válida.";
        }

        $dpi = trim($post['dpi'] ?? '');
        if ($dpi !== '' && !preg_match('/^\d{13}$/', $dpi)) {
            $errores[] = "El DPI debe tener 13 dígitos.";
        }

        $email = trim($post['email'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = "El email no es válido.";
        }

        foreach (['telefonomovil', 'telefonocasa', 'telefonotrabajo', 'ptelefono', 'ptelefonotrabajo', 'mtelefono', 'mtelefonotrabajo'] as $campoTel) {
            $valor = trim($post[$campoTel] ?? '');
            if ($valor !== '' && !preg_match('/^\d{8}$/', $valor)) {
                $errores[] = "El campo teléfono ($campoTel) debe tener 8 dígitos.";
            }
        }

        $ultimoanio = trim($post['ultimoanio'] ?? '');
        if ($ultimoanio !== '' && (!preg_match('/^\d{4}$/', $ultimoanio) || (int)$ultimoanio < 1980 || (int)$ultimoanio > (int)date('Y') + 1)) {
            $errores[] = "El último año cursado no es válido.";
        }

        if (trim($post['enteradopor'] ?? '') === '') {
            $errores[] = "Seleccione cómo se enteró del centro.";
        }

        return $errores;
    }

    // Arma el arreglo de columnas editables a partir de $_POST, compartido
    // entre el alta (que añade 'usuario' aparte) y la edición.
    public static function datosDesdePost(array $post): array {
        $ultimoanio = trim($post['ultimoanio'] ?? '');

        return [
            'nombre' => trim($post['nombre']),
            'apellidos' => trim($post['apellidos']),
            'nacimiento' => $post['nacimiento'],
            'codcurso' => (int)$post['codcurso'],
            'plan' => (int)$post['plan'],
            'jornada' => (int)$post['jornada'],
            'dpi' => trim($post['dpi'] ?? ''),
            'cedula' => trim($post['cedula'] ?? ''),
            'direccion' => trim($post['direccion'] ?? ''),
            'email' => trim($post['email'] ?? ''),
            'telefonomovil' => trim($post['telefonomovil'] ?? ''),
            'telefonocasa' => trim($post['telefonocasa'] ?? ''),
            'telefonotrabajo' => trim($post['telefonotrabajo'] ?? ''),
            'ultimoanio' => $ultimoanio !== '' ? $ultimoanio : '0000',
            'establecimiento' => trim($post['establecimiento'] ?? ''),
            'pnombre' => trim($post['pnombre'] ?? ''),
            'papellidos' => trim($post['papellidos'] ?? ''),
            'pcedula' => trim($post['pcedula'] ?? ''),
            'ptelefono' => trim($post['ptelefono'] ?? ''),
            'ptrabajo' => trim($post['ptrabajo'] ?? ''),
            'ptelefonotrabajo' => trim($post['ptelefonotrabajo'] ?? ''),
            'pdirecciont' => trim($post['pdirecciont'] ?? ''),
            'mnombre' => trim($post['mnombre'] ?? ''),
            'mapellidos' => trim($post['mapellidos'] ?? ''),
            'mcedula' => trim($post['mcedula'] ?? ''),
            'mtelefono' => trim($post['mtelefono'] ?? ''),
            'mtrabajo' => trim($post['mtrabajo'] ?? ''),
            'mtelefonotrabajo' => trim($post['mtelefonotrabajo'] ?? ''),
            'mdirecciont' => trim($post['mdirecciont'] ?? ''),
            'enteradopor' => trim($post['enteradopor']),
            'observacion' => trim($post['observacion'] ?? ''),
        ];
    }

    public static function totalActivos(PDO $db): int {
        return (int)$db->query("SELECT COUNT(*) FROM estudiantespfs WHERE activo = 1")->fetchColumn();
    }

    public static function nuevosEsteMes(PDO $db): int {
        return (int)$db->query(
            "SELECT COUNT(*) FROM estudiantespfs
             WHERE YEAR(horaregistro) = YEAR(CURDATE()) AND MONTH(horaregistro) = MONTH(CURDATE())"
        )->fetchColumn();
    }
}
?>
