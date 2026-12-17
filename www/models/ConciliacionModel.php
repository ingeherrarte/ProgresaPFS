<?php
require_once __DIR__ . "/../config/Conexion.php";
require_once __DIR__ . "/DepositosModel.php";

class ConciliacionModel {

    // Tolerancia de fecha para cruzar un recibo contra el estado de cuenta:
    // una transferencia ACH puede acreditarse 1-2 días DESPUÉS de la fecha
    // de la boleta (fechadep) que digitó el cajero. Sin esta tolerancia,
    // ese desfase deja el recibo en "Falta importar" para siempre aunque
    // la línea correcta ya esté importada, porque las fechas nunca empatan
    // exacto. Es solo para BUSCAR líneas candidatas — nunca se reinterpreta
    // la fecha real de la boleta.
    //
    // Solo hacia adelante a propósito: el banco no puede acreditar ANTES de
    // que la transferencia exista, así que una línea con fecha anterior a
    // fechadep nunca es una candidata real, por más que el monto coincida
    // (sería otra transferencia distinta, una coincidencia de monto). Una
    // ventana simétrica (±N días) ofrecía candidatas imposibles hacia atrás
    // y añadía ambigüedad que no existe de verdad.
    //
    // En días HÁBILES (lunes a viernes), no calendario (2026-12-10): una
    // transferencia del viernes se acredita el lunes o martes, y con 2 días
    // calendario quedaba fuera (#42022 vie 10/07 → banco lun 13/07). No
    // contempla feriados: si uno cae en medio, se vincula a mano.
    private const TOLERANCIA_DIAS_ACH = 2;

    // Fecha desde la que se concilian transferencias (decisión del usuario,
    // 2026-12-10): de junio 2026 en adelante se revisa y cuadra todo; lo
    // anterior NO se va a verificar, así que no aparece en "Recibos
    // pendientes" ni en las alertas del panel aunque siga 'pendiente'.
    public const INICIO_CONCILIACION = '2026-06-01';

    // Máximo de líneas candidatas que se muestran/ofrecen por recibo. Antes
    // esto alimentaba un botón de "Verificar" en bloque sobre un GRUPO de
    // recibos con fecha+monto+cuenta idénticos, eligiendo en silencio cuál
    // línea le tocaba a cuál recibo cuando había más candidatas que
    // recibos (confuso: no quedaba claro cuál correspondía a cuál, y el
    // admin no podía elegir). Ahora cada recibo se revisa y verifica por
    // separado, con su propio selector de línea cuando hay más de una
    // candidata — nunca se asigna en silencio.
    private const MAX_CANDIDATOS_MOSTRADOS = 20;

    // Regla de fechas recibo ↔ depósito: el recibo se emite DESPUÉS de que
    // el estudiante depositó/transfirió, nunca antes. Por eso:
    //   1) fechadep (fecha de la boleta) debe ser <= fecha del recibo
    //      (DATE(horaregistro): es la que no se puede editar y la que
    //      siempre tiene valor; fechadelpago tiene filas legacy en
    //      0000-00-00).
    //   2) la línea del banco solo puede ser posterior al recibo dentro de
    //      la tolerancia ACH (acreditación tardía de una transferencia que
    //      ya existía al emitir el recibo).
    // Antes no se validaba al capturar: el #40802 (recibo del 19/02/2026)
    // quedó con fechadep 06/12/2026 y aparecía en la conciliación de
    // diciembre, ofreciéndole líneas de un depósito de 10 meses después.
    // Un recibo así no recibe candidatas ni se puede vincular hasta que se
    // corrija su fecha de depósito en Editar Recibo.
    public static function fechaDepositoInvalida(?string $fechadep, ?string $fechaRecibo): bool {
        return $fechadep !== null && $fechaRecibo !== null && $fechadep > $fechaRecibo;
    }

    // Fecha más tardía que puede tener la línea del banco de un recibo
    // emitido en $fechaRecibo (Y-m-d).
    // También la usa el panel: si el estado de cuenta de la cuenta ya
    // llega hasta esta fecha, la línea ya debería estar importada.
    public static function fechaMaximaLinea(string $fechaRecibo): string {
        $t = strtotime($fechaRecibo);
        for ($habiles = 0; $habiles < self::TOLERANCIA_DIAS_ACH; ) {
            $t = strtotime('+1 day', $t);
            if ((int)date('N', $t) <= 5) {
                $habiles++;
            }
        }
        return date('Y-m-d', $t);
    }

    // Última fecha importada del estado de cuenta, por cuenta.
    public static function ultimasFechasImportadas(PDO $db): array {
        $ultimas = [];
        foreach ($db->query("SELECT cuenta, MAX(fecha) AS ultima FROM estados_cuenta GROUP BY cuenta") as $r) {
            $ultimas[$r['cuenta']] = $r['ultima'];
        }
        return $ultimas;
    }

    // ¿El estado de cuenta ya cubre toda la ventana en que pudo acreditarse
    // un depósito de $fecha? Sin cuenta conocida se toma la cuenta menos
    // actualizada (podría ser cualquiera). Distingue "Falta importar" (el
    // banco todavía no llega a esa fecha) de "No hay línea en el banco"
    // (ya está importado y no hay crédito libre con ese monto).
    public static function estadoCuentaCubre(array $ultimas, string $fecha, ?string $cuenta): bool {
        $ultima = $cuenta !== null ? ($ultimas[$cuenta] ?? null) : ($ultimas ? min($ultimas) : null);
        return $ultima !== null && $ultima >= self::fechaMaximaLinea($fecha);
    }

    // Recibos pendientes de verificar, UNO POR FILA (no agrupados por
    // fecha+monto). $desde/$hasta acotan el período que se está conciliando
    // (normalmente el que cubre el estado de cuenta subido) — la migración
    // marcó 'pendiente' por default a TODO el histórico, y no tiene sentido
    // revisar años anteriores contra el estado de cuenta actual aquí (para
    // eso está la búsqueda manual, sin límite de fecha).
    public static function pendientesIndividuales(PDO $db, string $desde, string $hasta): array {
        // fechadep <= CURDATE() es un invariante del dato (no al revés de lo
        // que pida $hasta): un depósito no puede tener fecha futura, y hay
        // filas legacy con typos de digitación (años tipo 2052, 2041) que
        // sin este filtro contaminan la lista.
        $stmt = $db->prepare(
            "SELECT numero, carne, fechadep AS fecha, DATE(horaregistro) AS fecha_recibo,
                    deposito AS monto, cuenta_destino, nodeposito
             FROM recibospfs
             WHERE deposito > 0 AND estado_transferencia = 'pendiente' AND anulado = 0
                   AND fechadep >= ? AND fechadep <= ? AND fechadep <= CURDATE()
             ORDER BY fechadep DESC, numero"
        );
        $stmt->execute([max($desde, self::INICIO_CONCILIACION), $hasta]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista las líneas candidatas (id, banco, fecha, referencia) dentro de
    // la tolerancia ACH para UN recibo puntual — el admin elige cuál usar
    // cuando hay más de una (nunca se asigna automáticamente si hay
    // ambigüedad). Sin cuenta_destino conocida (histórico), cualquier
    // cuenta es candidata, y cada fila ya trae su propio banco para que se
    // distinga en el selector.
    private static function listarCandidatos(PDO $db, string $fecha, $monto, ?string $cuenta): array {
        // Solo fecha >= $fecha (nunca antes) hasta +TOLERANCIA_DIAS_ACH hábiles.
        // tipo = 'credito': un recibo nunca se explica con una línea de
        // débito (ver estados_cuenta_tipo_saldo.sql).
        $condiciones = ["conciliado = 0", "tipo = 'credito'", "monto = ?", "fecha BETWEEN ? AND ?"];
        $params = [$monto, $fecha, self::fechaMaximaLinea($fecha)];
        if ($cuenta !== null) {
            $condiciones[] = "cuenta = ?";
            $params[] = $cuenta;
        }
        $params[] = $fecha; // para el ORDER BY DATEDIFF(...) (ya no hace falta ABS: fecha siempre >= $fecha)
        $stmt = $db->prepare(
            "SELECT id, cuenta, fecha, monto, referencia, descripcion FROM estados_cuenta
             WHERE " . implode(' AND ', $condiciones) . "
             ORDER BY DATEDIFF(fecha, ?), id
             LIMIT " . self::MAX_CANDIDATOS_MOSTRADOS
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Combina ambos: cada recibo pendiente trae su propia lista de líneas
    // candidatas, para que la vista arme un selector por recibo en vez de
    // un conteo o un grupo. Es la función que alimenta la pantalla
    // principal de Conciliación.
    public static function pendientesConCandidatos(PDO $db, string $desde, string $hasta): array {
        $pendientes = self::pendientesIndividuales($db, $desde, $hasta);
        $ultimas = self::ultimasFechasImportadas($db);
        foreach ($pendientes as &$r) {
            $r['importado'] = self::estadoCuentaCubre($ultimas, $r['fecha'], $r['cuenta_destino'] ?: null);
            // Fecha de boleta posterior al recibo: es un error de digitación,
            // cualquier línea que "cuadre" por monto sería otra transferencia.
            // No se ofrecen candidatas; la vista pide corregir el recibo.
            $r['fecha_invalida'] = self::fechaDepositoInvalida($r['fecha'], $r['fecha_recibo']);
            $r['candidatos'] = $r['fecha_invalida']
                ? []
                : self::listarCandidatos($db, $r['fecha'], $r['monto'], $r['cuenta_destino']);
        }
        unset($r);

        self::resolverLineasCompartidas($pendientes);

        return $pendientes;
    }

    // Cada recibo busca sus candidatas por su cuenta (monto + banco + fecha),
    // así que una misma línea puede salir para varios recibos a la vez (ej.
    // dos boletas de Q 300 en BANRURAL con 1 día de diferencia y una sola
    // línea libre). Sin esto, ambos recibos se mostraban con "✓" y la misma
    // línea, y verificar el equivocado primero dejaba al correcto sin línea.
    //   - Si la referencia de la línea es la boleta de UN solo recibo, la
    //     línea es de ese recibo: se quita de las candidatas de los demás y
    //     se les anota en 'reservadas' (para explicar por qué ya no sale).
    //   - Si no se puede decidir (ninguno o varios coinciden por boleta), la
    //     línea se deja en todos, marcada con 'compartida_con' (números de
    //     los otros recibos) para que la vista avise y no la dé por segura.
    private static function resolverLineasCompartidas(array &$pendientes): void {
        $porLinea = []; // id de línea => [índice en $pendientes, ...]
        $lineas = [];   // id de línea => fila de la línea
        foreach ($pendientes as $i => $r) {
            $pendientes[$i]['reservadas'] = [];
            foreach ($r['candidatos'] as $c) {
                $porLinea[(int)$c['id']][] = $i;
                $lineas[(int)$c['id']] = $c;
            }
        }

        foreach ($porLinea as $lineaId => $indices) {
            if (count($indices) < 2) {
                continue;
            }
            $ref = self::normalizarReferencia($lineas[$lineaId]['referencia']);
            $duenos = $ref === '' ? [] : array_values(array_filter(
                $indices,
                fn($i) => self::normalizarReferencia($pendientes[$i]['nodeposito']) === $ref
            ));

            if (count($duenos) === 1) {
                $dueno = $duenos[0];
                foreach ($indices as $i) {
                    if ($i === $dueno) {
                        continue;
                    }
                    $pendientes[$i]['candidatos'] = array_values(array_filter(
                        $pendientes[$i]['candidatos'],
                        fn($c) => (int)$c['id'] !== $lineaId
                    ));
                    $pendientes[$i]['reservadas'][] = [
                        'referencia' => $lineas[$lineaId]['referencia'],
                        'recibo'     => (int)$pendientes[$dueno]['numero'],
                    ];
                }
                continue;
            }

            foreach ($indices as $i) {
                $otros = [];
                foreach ($indices as $j) {
                    if ($j !== $i) {
                        $otros[] = (int)$pendientes[$j]['numero'];
                    }
                }
                foreach ($pendientes[$i]['candidatos'] as &$c) {
                    if ((int)$c['id'] === $lineaId) {
                        $c['compartida_con'] = $otros;
                    }
                }
                unset($c);
            }
        }
    }

    // Líneas del estado de cuenta ya importadas dentro del período, con el
    // recibo contra el que quedó marcada cada una. Combina los dos
    // mecanismos de vínculo: el automático (recibo_numero escalar, 1
    // recibo) y el manual (conciliacion_vinculos, 1 o varios recibos — ej.
    // una empresa que paga por 2 estudiantes con la misma transferencia).
    // recibos_vinculados trae "numero:monto" por cada recibo vinculado,
    // cualquiera que sea el mecanismo, para que la vista no tenga que saber
    // cuál de los dos se usó.
    public static function lineasEstadoCuenta(PDO $db, string $desde, string $hasta): array {
        // tipo = 'credito': esta tabla es específicamente para dar
        // seguimiento a depósitos pendientes de explicar contra un recibo —
        // un débito nunca participa de eso (ver "Movimientos del banco" o
        // "Comparativo Mensual" para ver también los débitos).
        //
        // Boleta de depósito (2026-12-15): un crédito cuya referencia es el
        // número de una boleta registrada en Depósitos (efectivo/cheques que
        // llevamos al banco) ya está explicado aunque no tenga recibo — antes
        // salía "Sin marcar" (ej. 37854843, BANTRAB 06/11/2026, Q 575.00).
        // Mismo cruce que Cuadre de Depósitos (DepositosModel::boletasConBanco):
        // referencia = nodeposito y misma cuenta. nodeposito es UNIQUE, así
        // que el JOIN nunca duplica líneas.
        $stmt = $db->prepare(
            "SELECT ec.id, ec.cuenta, ec.fecha, ec.monto, ec.referencia, ec.conciliado,
                    ec.recibo_numero, ec.excluido, ec.motivo_exclusion,
                    r.carne AS carne_automatico,
                    (SELECT GROUP_CONCAT(cv.recibo_numero, ':', cv.monto_asignado SEPARATOR ',')
                       FROM conciliacion_vinculos cv WHERE cv.estado_cuenta_id = ec.id) AS vinculos_manuales,
                    d.nodeposito AS boleta,
                    d.efectivo + d.chpropio + d.chotrobanco AS boleta_monto,
                    d.responsable AS boleta_responsable
             FROM estados_cuenta ec
             LEFT JOIN recibospfs r ON r.numero = ec.recibo_numero
             LEFT JOIN depositos d ON d.nodeposito = ec.referencia AND d.cuenta = ec.cuenta
             WHERE ec.tipo = 'credito' AND ec.fecha >= ? AND ec.fecha <= ?
             ORDER BY ec.cuenta, ec.fecha, ec.id"
        );
        $stmt->execute([$desde, $hasta]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Búsqueda libre de recibos pendientes (para vincular a mano cuando el
    // cruce automático no aplica: un depósito de un período muy anterior,
    // o una transferencia que cubre varios recibos a la vez). A diferencia
    // de pendientesIndividuales(), NO acota por rango de fechas — es justo
    // lo que permite encontrar un recibo "fuera del período" que la lista
    // normal no muestra.
    // Se busca por No. de recibo exacto (2026-12-15, antes por carné
    // parcial): el admin llega aquí con el número de recibo en la mano
    // (desde la pantalla de pendientes o la boleta).
    public static function buscarRecibosPendientes(PDO $db, string $recibo, ?float $monto): array {
        $condiciones = ["deposito > 0", "estado_transferencia = 'pendiente'", "anulado = 0"];
        $params = [];
        if ($recibo !== '') {
            $condiciones[] = "numero = ?";
            $params[] = (int)$recibo;
        }
        if ($monto !== null) {
            $condiciones[] = "deposito = ?";
            $params[] = $monto;
        }
        $stmt = $db->prepare(
            "SELECT numero, carne, fechadep, DATE(horaregistro) AS fecha_recibo,
                    (fechadep > DATE(horaregistro)) AS fecha_invalida,
                    deposito AS monto, cuenta_destino, nodeposito
             FROM recibospfs
             WHERE " . implode(' AND ', $condiciones) . "
             ORDER BY fechadep DESC
             LIMIT 50"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Búsqueda libre de líneas del estado de cuenta con saldo disponible
    // (monto menos lo ya asignado vía vínculo manual) — excluye las que ya
    // tiene recibo_numero fijado por el flujo automático, que ya están
    // completamente explicadas por ese mecanismo. Sin límite de fecha a
    // propósito, por la misma razón que buscarRecibosPendientes().
    public static function buscarLineasDisponibles(PDO $db, ?string $cuenta, ?float $monto): array {
        $condiciones = ["ec.recibo_numero IS NULL", "ec.tipo = 'credito'"];
        $params = [];
        if ($cuenta !== null) {
            $condiciones[] = "ec.cuenta = ?";
            $params[] = $cuenta;
        }
        if ($monto !== null) {
            $condiciones[] = "ec.monto = ?";
            $params[] = $monto;
        }
        $stmt = $db->prepare(
            "SELECT ec.id, ec.cuenta, ec.fecha, ec.monto, ec.referencia,
                    ec.monto - COALESCE(SUM(cv.monto_asignado), 0) AS disponible,
                    GROUP_CONCAT(cv.recibo_numero, ':', cv.monto_asignado SEPARATOR ',') AS vinculos_previos
             FROM estados_cuenta ec
             LEFT JOIN conciliacion_vinculos cv ON cv.estado_cuenta_id = ec.id
             WHERE " . implode(' AND ', $condiciones) . "
             GROUP BY ec.id
             HAVING disponible > 0
             ORDER BY ec.fecha DESC
             LIMIT 50"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Vincula a mano uno o más recibos pendientes con UNA línea del estado
    // de cuenta (el caso de una empresa que paga por varios estudiantes con
    // la misma transferencia, o un depósito de un período muy anterior que
    // el cruce automático no habría encontrado). Todo bajo bloqueo
    // transaccional: se fija la línea primero (FOR UPDATE) para serializar
    // cualquier otro intento de vincular contra la MISMA línea — así nunca
    // se asigna más de lo que la línea realmente tiene disponible, aunque
    // dos administradores intenten vincular al mismo tiempo.
    // Devuelve ['ok' => true, 'asignado' => float] o ['ok' => false, 'error' => string].
    //
    // $ignorarAdvertencias: si el vínculo dispara alguna advertencia (ver
    // advertenciasVinculo()), NO se vincula y se devuelve
    // ['ok' => false, 'advertencias' => [...]] para que el admin confirme
    // explícitamente; solo con true se vincula de todos modos.
    public static function vincularManual(PDO $db, int $estadoCuentaId, array $numerosRecibo, string $usuario, bool $ignorarAdvertencias = false): array {
        $db->beginTransaction();
        try {
            $stmtLinea = $db->prepare("SELECT id, cuenta, fecha, monto, referencia, recibo_numero FROM estados_cuenta WHERE id = ? FOR UPDATE");
            $stmtLinea->execute([$estadoCuentaId]);
            $linea = $stmtLinea->fetch(PDO::FETCH_ASSOC);
            if (!$linea) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'La línea del estado de cuenta ya no existe.'];
            }
            if ($linea['recibo_numero'] !== null) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'Esta línea ya está completamente explicada por el cruce automático.'];
            }

            $stmtAsignado = $db->prepare("SELECT COALESCE(SUM(monto_asignado), 0) FROM conciliacion_vinculos WHERE estado_cuenta_id = ?");
            $stmtAsignado->execute([$estadoCuentaId]);
            $yaAsignado = (float)$stmtAsignado->fetchColumn();

            if (empty($numerosRecibo)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'Selecciona al menos un recibo.'];
            }

            $marcadores = implode(',', array_fill(0, count($numerosRecibo), '?'));
            $stmtRecibos = $db->prepare(
                "SELECT numero, deposito, cuenta_destino, nodeposito, fechadep, DATE(horaregistro) AS fecha_recibo FROM recibospfs
                 WHERE numero IN ($marcadores) AND estado_transferencia = 'pendiente' AND anulado = 0
                 FOR UPDATE"
            );
            $stmtRecibos->execute($numerosRecibo);
            $recibos = $stmtRecibos->fetchAll(PDO::FETCH_ASSOC);

            if (count($recibos) !== count($numerosRecibo)) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'Uno o más recibos ya no están pendientes (puede que alguien más los haya verificado).'];
            }

            // Regla de fechas (ver fechaDepositoInvalida): bloqueo duro, no
            // advertencia — no hay caso legítimo en que la BOLETA sea
            // posterior al recibo (es un error de digitación).
            //
            // La línea del banco posterior a la tolerancia ACH, en cambio,
            // es solo ADVERTENCIA (2026-12-15): hay un caso legítimo, el
            // pago triangulado — el estudiante deposita a un tercero (ej.
            // Grupoexxa) y ese tercero transfiere días después a la cuenta
            // del centro. #42893: boleta sáb 14/11, línea vie 20/11, ref
            // 1452360598 (de Grupoexxa, no del estudiante). Antes quedaba
            // imposible de conciliar. La búsqueda automática sigue estricta.
            $erroresFecha = [];
            $advertenciasFecha = [];
            foreach ($recibos as $r) {
                $num = (int)$r['numero'];
                $fRecibo = date('d/m/Y', strtotime($r['fecha_recibo']));
                if (self::fechaDepositoInvalida($r['fechadep'], $r['fecha_recibo'])) {
                    $erroresFecha[] = "El recibo #$num se emitió el $fRecibo pero su fecha de depósito es "
                        . date('d/m/Y', strtotime($r['fechadep'])) . " (posterior al recibo). "
                        . "Corrige la fecha de depósito en Herramientas → Editar recibo antes de conciliarlo.";
                } elseif ($linea['fecha'] > self::fechaMaximaLinea($r['fecha_recibo'])) {
                    $advertenciasFecha[] = "La línea del banco es del " . date('d/m/Y', strtotime($linea['fecha']))
                        . ", después del plazo normal de acreditación del recibo #$num (emitido el $fRecibo; se esperaba "
                        . "a más tardar el " . date('d/m/Y', strtotime(self::fechaMaximaLinea($r['fecha_recibo']))) . "). "
                        . "Confirma solo si el pago llegó por medio de un tercero (ej. el estudiante depositó a una "
                        . "empresa y esa empresa transfirió después al centro).";
                }
            }
            if (!empty($erroresFecha)) {
                $db->rollBack();
                return ['ok' => false, 'error' => implode(' ', $erroresFecha)];
            }

            if (!$ignorarAdvertencias) {
                $advertencias = array_merge($advertenciasFecha, self::advertenciasVinculo($db, $linea, $recibos));
                if (!empty($advertencias)) {
                    $db->rollBack();
                    return ['ok' => false, 'error' => 'Revisa las advertencias antes de vincular.', 'advertencias' => $advertencias];
                }
            }

            $sumaRecibos = array_sum(array_column($recibos, 'deposito'));
            // Epsilon por redondeo de DOUBLE/DECIMAL, no para permitir
            // sobregirar la línea de verdad.
            if ($yaAsignado + $sumaRecibos > (float)$linea['monto'] + 0.01) {
                $db->rollBack();
                $disponible = (float)$linea['monto'] - $yaAsignado;
                return ['ok' => false, 'error' => "La suma de los recibos seleccionados (Q" . number_format($sumaRecibos, 2) . ") excede el disponible de la línea (Q" . number_format($disponible, 2) . ")."];
            }

            $stmtInsertar = $db->prepare(
                "INSERT INTO conciliacion_vinculos (estado_cuenta_id, recibo_numero, monto_asignado, vinculado_por) VALUES (?, ?, ?, ?)"
            );
            // COALESCE(cuenta_destino, ?): si ya tenía cuenta_destino, se
            // respeta (no debería cambiar); si era NULL (histórico), se
            // rellena con la cuenta real de la línea que se acaba de usar.
            $stmtMarcarRecibo = $db->prepare(
                "UPDATE recibospfs SET estado_transferencia = 'verificado', verificado_por = ?, fecha_verificacion = NOW(), cuenta_destino = COALESCE(cuenta_destino, ?) WHERE numero = ?"
            );

            foreach ($recibos as $r) {
                $stmtInsertar->execute([$estadoCuentaId, $r['numero'], $r['deposito'], $usuario]);
                $stmtMarcarRecibo->execute([$usuario, $linea['cuenta'], $r['numero']]);
            }

            if ($yaAsignado + $sumaRecibos >= (float)$linea['monto'] - 0.01) {
                $db->prepare("UPDATE estados_cuenta SET conciliado = 1 WHERE id = ?")->execute([$estadoCuentaId]);
            }

            $db->commit();
            return ['ok' => true, 'asignado' => $sumaRecibos];
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // Normaliza un número de boleta/referencia para compararlo: los bancos
    // a veces lo exportan con ceros a la izquierda y nodeposito es BIGINT.
    private static function normalizarReferencia($valor): string {
        $v = ltrim(trim((string)$valor), '0');
        return ctype_digit($v) ? $v : '';
    }

    // Señales de que un vínculo probablemente está mal, detectadas a partir
    // de los dos errores reales del 2026-11-10:
    //   1) La cuenta destino del recibo es distinta a la cuenta de la línea
    //      (42787, cuenta BANTRAB, terminó en una línea de BANRURAL).
    //   2) El No. de boleta del recibo coincide EXACTO con la referencia de
    //      OTRA línea del banco (42785 tenía la boleta 776757721 = línea
    //      #285, pero se vinculó a la #284).
    //   3) La referencia de la línea elegida coincide exacto con la boleta
    //      de OTRO recibo (la #285 se le dio al 42786, cuando era del 42785).
    // Solo advierte, no bloquea: puede haber casos legítimos (ej. el cajero
    // digitó mal la cuenta destino). El admin confirma y queda vinculado.
    private static function advertenciasVinculo(PDO $db, array $linea, array $recibos): array {
        $advertencias = [];
        $bancoLinea = DepositosModel::bancoDeCuenta($linea['cuenta']) ?? $linea['cuenta'];
        $refLinea = self::normalizarReferencia($linea['referencia']);
        $numerosSeleccionados = array_map('intval', array_column($recibos, 'numero'));

        $stmtOtraLinea = $db->prepare(
            "SELECT id, cuenta, fecha, monto, referencia FROM estados_cuenta
             WHERE tipo = 'credito' AND id <> ? AND TRIM(LEADING '0' FROM referencia) = ?
             LIMIT 1"
        );

        foreach ($recibos as $r) {
            $num = (int)$r['numero'];
            if (!empty($r['cuenta_destino']) && $r['cuenta_destino'] !== $linea['cuenta']) {
                $bancoRecibo = DepositosModel::bancoDeCuenta($r['cuenta_destino']) ?? $r['cuenta_destino'];
                $advertencias[] = "El recibo #$num indica que se depositó en $bancoRecibo ({$r['cuenta_destino']}), "
                    . "pero la línea elegida es de $bancoLinea ({$linea['cuenta']}).";
            }

            $boleta = self::normalizarReferencia($r['nodeposito'] ?? '');
            if ($boleta !== '' && $boleta !== $refLinea) {
                $stmtOtraLinea->execute([$linea['id'], $boleta]);
                $otra = $stmtOtraLinea->fetch(PDO::FETCH_ASSOC);
                if ($otra) {
                    $bancoOtra = DepositosModel::bancoDeCuenta($otra['cuenta']) ?? $otra['cuenta'];
                    $advertencias[] = "La boleta del recibo #$num (No. {$r['nodeposito']}) coincide exacto con OTRA línea: "
                        . "$bancoOtra del " . date('d/m/Y', strtotime($otra['fecha']))
                        . ", Q " . number_format((float)$otra['monto'], 2) . ", ref {$otra['referencia']} (línea #{$otra['id']}).";
                }
            }
        }

        if ($refLinea !== '') {
            $marcadores = implode(',', array_fill(0, count($numerosSeleccionados), '?'));
            $stmtOtroRecibo = $db->prepare(
                "SELECT numero, carne FROM recibospfs
                 WHERE nodeposito = ? AND anulado = 0 AND numero NOT IN ($marcadores)
                 LIMIT 1"
            );
            $stmtOtroRecibo->execute(array_merge([$refLinea], $numerosSeleccionados));
            $otroRecibo = $stmtOtroRecibo->fetch(PDO::FETCH_ASSOC);
            if ($otroRecibo) {
                $advertencias[] = "La referencia de la línea elegida ({$linea['referencia']}) coincide exacto con la boleta "
                    . "del recibo #{$otroRecibo['numero']} (carné {$otroRecibo['carne']}), no con el recibo que estás vinculando.";
            }
        }

        return $advertencias;
    }

    // Vínculo actual de un recibo con su línea del banco (manual vía
    // conciliacion_vinculos, o automático/histórico vía
    // estados_cuenta.recibo_numero), junto con los datos del recibo y de
    // la línea — para la pantalla de confirmación de Desvincular.
    public static function obtenerVinculoDeRecibo(PDO $db, int $numero): ?array {
        $stmt = $db->prepare(
            "SELECT r.numero, r.carne, r.fechadep, r.deposito, r.nodeposito, r.cuenta_destino,
                    r.estado_transferencia, r.verificado_por, r.fecha_verificacion,
                    ec.id AS linea_id, ec.cuenta AS linea_cuenta, ec.fecha AS linea_fecha,
                    ec.monto AS linea_monto, ec.referencia AS linea_referencia, ec.descripcion AS linea_descripcion,
                    cv.id AS vinculo_id, cv.monto_asignado, cv.vinculado_por, cv.vinculado_en
             FROM recibospfs r
             LEFT JOIN conciliacion_vinculos cv ON cv.recibo_numero = r.numero
             LEFT JOIN estados_cuenta ec ON ec.id = cv.estado_cuenta_id OR (cv.id IS NULL AND ec.recibo_numero = r.numero)
             WHERE r.numero = ?
             LIMIT 1"
        );
        $stmt->execute([$numero]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    // Deshace el vínculo de UN recibo con su línea del banco: el recibo
    // regresa a 'pendiente' y la línea a no conciliada (si era un pago
    // dividido entre varios recibos, los demás vínculos de esa línea se
    // conservan y queda "Parcial"). Queda registro en
    // conciliacion_desvinculos — quién lo había vinculado, quién lo deshizo
    // y por qué. Luego se vuelve a vincular con el flujo normal.
    // Devuelve ['ok' => true, 'linea_id' => int] o ['ok' => false, 'error' => string].
    public static function desvincular(PDO $db, int $numero, string $motivo, string $usuario): array {
        $db->beginTransaction();
        try {
            $stmtVinculo = $db->prepare(
                "SELECT id, estado_cuenta_id, monto_asignado, vinculado_por, vinculado_en
                 FROM conciliacion_vinculos WHERE recibo_numero = ? FOR UPDATE"
            );
            $stmtVinculo->execute([$numero]);
            $vinculo = $stmtVinculo->fetch(PDO::FETCH_ASSOC);

            if ($vinculo) {
                $mecanismo = 'manual';
                $lineaId = (int)$vinculo['estado_cuenta_id'];
                $monto = $vinculo['monto_asignado'];
            } else {
                $stmtAuto = $db->prepare("SELECT id, monto FROM estados_cuenta WHERE recibo_numero = ? FOR UPDATE");
                $stmtAuto->execute([$numero]);
                $auto = $stmtAuto->fetch(PDO::FETCH_ASSOC);
                if (!$auto) {
                    $db->rollBack();
                    return ['ok' => false, 'error' => "El recibo #$numero no está vinculado con ninguna línea del banco."];
                }
                $mecanismo = 'automatico';
                $lineaId = (int)$auto['id'];
                $monto = $auto['monto'];
            }

            $stmtRecibo = $db->prepare("SELECT verificado_por, fecha_verificacion FROM recibospfs WHERE numero = ?");
            $stmtRecibo->execute([$numero]);
            $recibo = $stmtRecibo->fetch(PDO::FETCH_ASSOC);

            $db->prepare(
                "INSERT INTO conciliacion_desvinculos
                    (recibo_numero, estado_cuenta_id, monto_asignado, mecanismo, vinculado_por, vinculado_en, desvinculado_por, motivo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $numero, $lineaId, $monto, $mecanismo,
                $vinculo['vinculado_por'] ?? $recibo['verificado_por'] ?? null,
                $vinculo['vinculado_en'] ?? $recibo['fecha_verificacion'] ?? null,
                $usuario, $motivo,
            ]);

            if ($mecanismo === 'manual') {
                $db->prepare("DELETE FROM conciliacion_vinculos WHERE id = ?")->execute([$vinculo['id']]);
                $db->prepare("UPDATE estados_cuenta SET conciliado = 0 WHERE id = ?")->execute([$lineaId]);
            } else {
                $db->prepare("UPDATE estados_cuenta SET recibo_numero = NULL, conciliado = 0 WHERE id = ?")->execute([$lineaId]);
            }

            // cuenta_destino se conserva: es lo que el cajero digitó en el
            // recibo, no algo que dependa del vínculo.
            $db->prepare(
                "UPDATE recibospfs SET estado_transferencia = 'pendiente', verificado_por = NULL, fecha_verificacion = NULL
                 WHERE numero = ?"
            )->execute([$numero]);

            $db->commit();
            return ['ok' => true, 'linea_id' => $lineaId];
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // INSERT IGNORE + la restricción única (cuenta, fecha, monto, referencia)
    // hacen que re-subir el mismo estado de cuenta sea seguro: una línea ya
    // importada se omite en silencio en vez de duplicarse. Pasó en vivo el
    // 2026-10-20 (el mismo archivo se subió dos veces, duplicando 51 líneas
    // reales sin aviso) — ahora el mismo re-upload simplemente no agrega
    // nada nuevo, y permite "completar" un archivo que la primera vez dejó
    // alguna fila fuera por un error de parseo puntual.
    // Devuelve ['insertadas' => N, 'omitidas' => M] (M = ya existían).
    public static function importarLineas(PDO $db, array $lineas, string $cuenta, string $usuario): array {
        $stmt = $db->prepare(
            "INSERT IGNORE INTO estados_cuenta (cuenta, fecha, monto, tipo, referencia, descripcion, saldo, importado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $insertadas = 0;
        $omitidas = 0;
        foreach ($lineas as $linea) {
            $stmt->execute([
                $cuenta, $linea['fecha'], $linea['monto'], $linea['tipo'] ?? 'credito',
                $linea['referencia'] ?? null, $linea['descripcion'] ?? null, $linea['saldo'] ?? null, $usuario,
            ]);
            if ($stmt->rowCount() > 0) {
                $insertadas++;
            } else {
                $omitidas++;
            }
        }
        return ['insertadas' => $insertadas, 'omitidas' => $omitidas];
    }

    // Navegador libre de TODO lo importado (sin acotarse al período de
    // subida ni a un recibo puntual) — para responder "¿esta transferencia
    // ya está en el sistema?" sin tener que revisar la base de datos a
    // mano. $texto busca en referencia y descripción a la vez.
    // $tipo null = créditos y débitos juntos (consulta general del estado de
    // cuenta completo); 'credito' o 'debito' acota a uno solo.
    public static function buscarMovimientos(PDO $db, ?string $cuenta, string $desde, string $hasta, string $texto, ?string $tipo = null): array {
        $condiciones = ["ec.fecha >= ?", "ec.fecha <= ?"];
        $params = [$desde, $hasta];
        if ($cuenta !== null) {
            $condiciones[] = "ec.cuenta = ?";
            $params[] = $cuenta;
        }
        if ($tipo !== null) {
            $condiciones[] = "ec.tipo = ?";
            $params[] = $tipo;
        }
        if ($texto !== '') {
            $condiciones[] = "(ec.referencia LIKE ? OR ec.descripcion LIKE ?)";
            $params[] = '%' . $texto . '%';
            $params[] = '%' . $texto . '%';
        }
        $stmt = $db->prepare(
            "SELECT ec.id, ec.cuenta, ec.fecha, ec.monto, ec.tipo, ec.saldo, ec.referencia, ec.descripcion, ec.conciliado, ec.recibo_numero,
                    ec.excluido, ec.motivo_exclusion, ec.excluido_por, ec.fecha_exclusion,
                    r.carne AS carne_automatico,
                    (SELECT GROUP_CONCAT(cv.recibo_numero SEPARATOR ', ') FROM conciliacion_vinculos cv WHERE cv.estado_cuenta_id = ec.id) AS recibos_manuales,
                    d.nodeposito AS deposito_propio, d.responsable AS deposito_responsable, d.efectivo AS deposito_efectivo
             FROM estados_cuenta ec
             LEFT JOIN recibospfs r ON r.numero = ec.recibo_numero
             LEFT JOIN depositos d ON d.nodeposito = ec.referencia AND d.cuenta = ec.cuenta
             WHERE " . implode(' AND ', $condiciones) . "
             ORDER BY ec.fecha DESC, ec.id DESC
             LIMIT 300"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reporte de avance: recibos ya verificados, filtrado por CUÁNDO se
    // verificaron (no por la fecha del depósito) — para responder "¿cómo
    // va quedando el trabajo de conciliación de estos días?". manual=1 si
    // se resolvió por vinculación manual (conciliacion_vinculos), 0 si fue
    // por el cruce automático (fecha+monto exactos, ver antes verificarGrupo).
    public static function recibosVerificados(PDO $db, string $desde, string $hasta, ?string $cuenta): array {
        $condiciones = ["r.estado_transferencia = 'verificado'", "r.deposito > 0", "r.anulado = 0",
            "DATE(r.fecha_verificacion) >= ?", "DATE(r.fecha_verificacion) <= ?"];
        $params = [$desde, $hasta];
        if ($cuenta !== null) {
            $condiciones[] = "r.cuenta_destino = ?";
            $params[] = $cuenta;
        }
        $stmt = $db->prepare(
            "SELECT r.numero, r.carne, r.fechadep, r.deposito AS monto, r.cuenta_destino,
                    r.verificado_por, r.fecha_verificacion,
                    (SELECT 1 FROM conciliacion_vinculos cv WHERE cv.recibo_numero = r.numero LIMIT 1) AS es_manual
             FROM recibospfs r
             WHERE " . implode(' AND ', $condiciones) . "
             ORDER BY r.fecha_verificacion DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Clasifica cada línea del banco en el período con EXISTS correlacionados
    // (no JOIN+GROUP BY) a propósito: una línea con varios vínculos
    // manuales (pago dividido) daría una fila por vínculo si se usara JOIN,
    // inflando el SUM(monto) — EXISTS solo pregunta "¿tiene al menos uno?",
    // nunca duplica la fila.
    private const CLASIFICACION_SQL = "
        CASE
            WHEN ec.conciliado = 1 THEN 'marcada'
            WHEN EXISTS(SELECT 1 FROM conciliacion_vinculos cv WHERE cv.estado_cuenta_id = ec.id) THEN 'parcial'
            WHEN EXISTS(SELECT 1 FROM depositos d WHERE d.nodeposito = ec.referencia AND d.cuenta = ec.cuenta) THEN 'deposito_propio'
            ELSE 'sin_marcar'
        END";

    // Totales por estado (cantidad y monto) de las líneas del banco en el
    // período — "sin_marcar" es la métrica clave: probablemente son
    // estudiantes que ya transfirieron pero no han venido a pedir su
    // recibo, o depósitos propios sin boleta ingresada todavía.
    public static function resumenMovimientos(PDO $db, string $desde, string $hasta, ?string $cuenta): array {
        $condiciones = ["ec.tipo = 'credito'", "ec.fecha >= ?", "ec.fecha <= ?"];
        $params = [$desde, $hasta];
        if ($cuenta !== null) {
            $condiciones[] = "ec.cuenta = ?";
            $params[] = $cuenta;
        }
        $stmt = $db->prepare(
            "SELECT " . self::CLASIFICACION_SQL . " AS estado, COUNT(*) AS cantidad, SUM(ec.monto) AS total
             FROM estados_cuenta ec
             WHERE " . implode(' AND ', $condiciones) . "
             GROUP BY estado"
        );
        $stmt->execute($params);
        $porEstado = ['marcada' => ['cantidad' => 0, 'total' => 0.0], 'parcial' => ['cantidad' => 0, 'total' => 0.0],
            'deposito_propio' => ['cantidad' => 0, 'total' => 0.0], 'sin_marcar' => ['cantidad' => 0, 'total' => 0.0]];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $porEstado[$fila['estado']] = ['cantidad' => (int)$fila['cantidad'], 'total' => (float)$fila['total']];
        }
        return $porEstado;
    }

    // Tendencia de "sin marcar" por mes (últimos N meses, independiente del
    // filtro del reporte) — para ver si el rezago crece, se mantiene o baja
    // en el tiempo, no solo un corte puntual.
    public static function tendenciaSinMarcar(PDO $db, ?string $cuenta, int $meses = 6): array {
        $condiciones = ["ec.tipo = 'credito'", self::CLASIFICACION_SQL . " = 'sin_marcar'", "ec.fecha >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)"];
        $params = [$meses];
        if ($cuenta !== null) {
            $condiciones[] = "ec.cuenta = ?";
            $params[] = $cuenta;
        }
        $stmt = $db->prepare(
            "SELECT DATE_FORMAT(ec.fecha, '%Y-%m') AS mes, COUNT(*) AS cantidad, SUM(ec.monto) AS total
             FROM estados_cuenta ec
             WHERE " . implode(' AND ', $condiciones) . "
             GROUP BY mes ORDER BY mes"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Última vez que se importó un estado de cuenta (de una cuenta o de
    // todas) — el "Actualizado: dd/mm/aaaa hh:mm" de la gráfica de
    // Movimientos del banco. null si todavía no hay nada importado.
    public static function ultimaImportacion(PDO $db, ?string $cuenta): ?string {
        $sql = "SELECT MAX(importado_en) FROM estados_cuenta";
        $params = [];
        if ($cuenta !== null) {
            $sql .= " WHERE cuenta = ?";
            $params[] = $cuenta;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $valor = $stmt->fetchColumn();
        return $valor ?: null;
    }

    // Créditos y débitos por mes y por cuenta dentro del rango de fechas de
    // "Movimientos del banco" — base de su gráfica. Devuelve
    // [cuenta => ['Y-m' => ['credito' => x, 'debito' => y]]] con TODOS los
    // meses del rango (0.0 donde no haya líneas) para que la vista no tenga
    // que rellenar huecos. Mismo criterio que los totales de Comparativo:
    // `excluido = 0` (una línea marcada como error del banco no cuenta).
    public static function totalesMensualesPorCuenta(PDO $db, string $desde, string $hasta, ?string $cuenta): array {
        $condiciones = ["fecha BETWEEN ? AND ?", "excluido = 0"];
        $params = [$desde, $hasta];
        if ($cuenta !== null) {
            $condiciones[] = "cuenta = ?";
            $params[] = $cuenta;
        }
        $stmt = $db->prepare(
            "SELECT cuenta, DATE_FORMAT(fecha, '%Y-%m') AS mes, tipo, SUM(monto) AS total
             FROM estados_cuenta
             WHERE " . implode(' AND ', $condiciones) . "
             GROUP BY cuenta, mes, tipo"
        );
        $stmt->execute($params);

        $meses = [];
        $m = new DateTime(substr($desde, 0, 7) . '-01');
        $fin = new DateTime(substr($hasta, 0, 7) . '-01');
        while ($m <= $fin) {
            $meses[$m->format('Y-m')] = ['credito' => 0.0, 'debito' => 0.0];
            $m->modify('+1 month');
        }

        $resultado = [];
        $cuentas = $cuenta !== null ? [$cuenta] : array_map('strval', array_keys(DepositosModel::cuentas()));
        foreach ($cuentas as $c) {
            $resultado[$c] = $meses;
        }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $c = (string)$fila['cuenta'];
            if (!isset($resultado[$c])) {
                $resultado[$c] = $meses;
            }
            if (isset($resultado[$c][$fila['mes']][$fila['tipo']])) {
                $resultado[$c][$fila['mes']][$fila['tipo']] = (float)$fila['total'];
            }
        }
        return $resultado;
    }

    // Totales de créditos y débitos por mes de un año, para UNA cuenta
    // bancaria — base de "Comparativo Mensual" (créditos vs. depósitos del
    // sistema) y de "Gastos" (débitos, sin comparar contra nada). Siempre
    // devuelve los 12 meses, con 0.0 donde no haya líneas importadas
    // todavía, para que la vista no tenga que rellenar huecos.
    // `excluido = 0`: una línea marcada como error del banco (ver excluir())
    // no debe contarse en ningún total — Comparativo, Consolidado y Gastos
    // usan todos este método.
    public static function totalesPorMesYCuenta(PDO $db, string $cuenta, int $anio): array {
        $stmt = $db->prepare(
            "SELECT MONTH(fecha) AS mes, tipo, SUM(monto) AS total
             FROM estados_cuenta
             WHERE cuenta = ? AND YEAR(fecha) = ? AND excluido = 0
             GROUP BY MONTH(fecha), tipo"
        );
        $stmt->execute([$cuenta, $anio]);

        $resultado = [];
        for ($m = 1; $m <= 12; $m++) {
            $resultado[$m] = ['credito' => 0.0, 'debito' => 0.0];
        }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $resultado[(int)$fila['mes']][$fila['tipo']] = (float)$fila['total'];
        }
        return $resultado;
    }

    public static function obtenerLineaPorId(PDO $db, int $id): ?array {
        $stmt = $db->prepare("SELECT * FROM estados_cuenta WHERE id = ?");
        $stmt->execute([$id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    // Marca una línea como excluida de los totales (nunca se borra ni se
    // altera monto/fecha/referencia — eso sigue siendo exactamente lo que
    // dice el banco). Devuelve false si el id no existe o ya estaba
    // excluida.
    public static function excluir(PDO $db, int $id, string $motivo, string $usuario): bool {
        $stmt = $db->prepare(
            "UPDATE estados_cuenta
             SET excluido = 1, motivo_exclusion = ?, excluido_por = ?, fecha_exclusion = NOW()
             WHERE id = ? AND excluido = 0"
        );
        $stmt->execute([$motivo, $usuario, $id]);
        return $stmt->rowCount() > 0;
    }

    // Revierte una exclusión por error. `motivo_exclusion`/`excluido_por`/
    // `fecha_exclusion` NO se borran — quedan como historia de por qué se
    // excluyó originalmente; reactivado_por/fecha_reactivacion registran el
    // segundo evento aparte, sin perder el primero.
    public static function reactivar(PDO $db, int $id, string $usuario): bool {
        $stmt = $db->prepare(
            "UPDATE estados_cuenta
             SET excluido = 0, reactivado_por = ?, fecha_reactivacion = NOW()
             WHERE id = ? AND excluido = 1"
        );
        $stmt->execute([$usuario, $id]);
        return $stmt->rowCount() > 0;
    }

    public static function lineasExcluidasRecientes(PDO $db, int $limite = 50): array {
        $stmt = $db->prepare(
            "SELECT * FROM estados_cuenta WHERE excluido = 1 ORDER BY fecha_exclusion DESC LIMIT ?"
        );
        $stmt->bindValue(1, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
