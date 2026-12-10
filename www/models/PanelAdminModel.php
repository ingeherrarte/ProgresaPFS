<?php
require_once __DIR__ . "/../config/Conexion.php";
require_once __DIR__ . "/DepositosModel.php";
require_once __DIR__ . "/ConciliacionModel.php";

// Panel del Administrador: alertas de depósitos/conciliación, ingreso
// mensual por curso, inscritos del año siguiente y deserción por cohorte.
// Solo lectura: nada de aquí modifica datos (el retiro de estudiantes vive
// en EstudiantesPfsModel).
class PanelAdminModel {

    // Meses sin pagar mensualidad a partir de los cuales un estudiante se
    // muestra como "posible deserción" (decisión del usuario, 2026-11-28).
    public const MESES_SIN_PAGO = 3;

    // Desde qué mes del año anterior un pago de enero/febrero cuenta como
    // inscripción del año siguiente (p. ej. desde 2026-09-01 para 2027).
    public const MES_INICIO_PREINSCRIPCION = 9;

    // Días sin importar estado de cuenta de un banco antes de alertar.
    public const DIAS_ALERTA_IMPORTACION = 7;

    // Las transferencias pendientes anteriores al inicio de la conciliación
    // (junio 2026, ver ConciliacionModel) no se van a verificar: son rezago
    // histórico y se resumen por mes en vez de listarse como alerta.
    public const INICIO_CONCILIACION = ConciliacionModel::INICIO_CONCILIACION;

    // ── Regla "inscrito del año A" ─────────────────────────────────────
    // No hay campo de año en el estudiante ni en el recibo. Se considera
    // inscrito del año A a quien tiene un recibo (no anulado) de
    // mensualidad cobrado entre el 1-sep del año anterior y el último día de
    // febrero de A, que sea de enero o febrero. El "mes que paga" a veces
    // quedó mal digitado (9 o 10 cuando el detalle dice "ENERO 2027"), por
    // eso también vale si el detalle menciona el año A.
    private static function condicionAnio(int $anio, string $alias = 'r'): string {
        $anio = (int)$anio;
        return "({$alias}.mesquepaga IN (1, 2) OR {$alias}.detalle LIKE '%{$anio}%')";
    }

    private static function ventanaPreinscripcion(int $anio): array {
        $desde = sprintf('%04d-%02d-01', $anio - 1, self::MES_INICIO_PREINSCRIPCION);
        $hasta = sprintf('%04d-03-01', $anio); // exclusivo
        return [$desde, $hasta];
    }

    // Un registro por estudiante inscrito para $anio, con el monto de su
    // primera mensualidad de enero/febrero (250, 275, 300...).
    public static function inscritosAnio(PDO $db, int $anio): array {
        [$desde, $hasta] = self::ventanaPreinscripcion($anio);
        $stmt = $db->prepare(
            "SELECT r.carne, MIN(r.horaregistro) AS primer_pago,
                    CAST(SUBSTRING_INDEX(GROUP_CONCAT(r.mensualidad ORDER BY r.horaregistro), ',', 1) AS DECIMAL(10,2)) AS monto,
                    SUM(r.mensualidad) AS total_pagado,
                    e.nombre, e.apellidos, e.codcurso, e.plan, e.jornada, e.horaregistro AS registro, e.fecha_retiro,
                    d.nombre AS curso
               FROM recibospfs r
               LEFT JOIN estudiantespfs e ON e.idestudiante = CAST(r.carne AS UNSIGNED)
               LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
              WHERE r.anulado = 0 AND r.mensualidad > 0
                AND r.horaregistro >= ? AND r.horaregistro < ?
                AND " . self::condicionAnio($anio) . "
              GROUP BY r.carne, e.nombre, e.apellidos, e.codcurso, e.plan, e.jornada, e.horaregistro, e.fecha_retiro, d.nombre
              ORDER BY primer_pago DESC"
        );
        $stmt->execute([$desde, $hasta]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($filas as &$f) {
            // Nuevo = su carné se registró desde el inicio de la
            // preinscripción; si no, es un estudiante que continúa.
            $f['nuevo'] = !empty($f['registro']) && strpos($f['registro'], '0000') !== 0 && $f['registro'] >= $desde;
        }
        unset($f);
        return $filas;
    }

    // ── Ingreso mensual por curso ──────────────────────────────────────
    // Solo mensualidades, por el mes en que se cobró (horaregistro), por
    // grupo = curso + día + jornada. "adelanto" = la parte que es
    // mensualidad de enero/febrero del año siguiente cobrada por
    // adelantado (sep-dic), para que no se confunda con lo del grupo actual.
    public static function ingresosPorCurso(PDO $db, int $anio): array {
        $siguiente = $anio + 1;
        $mesPre = self::MES_INICIO_PREINSCRIPCION;
        $stmt = $db->prepare(
            "SELECT e.codcurso, e.plan, e.jornada, d.nombre AS curso, MONTH(r.horaregistro) AS mes,
                    SUM(r.mensualidad) AS monto, COUNT(DISTINCT r.carne) AS pagadores,
                    SUM(CASE WHEN MONTH(r.horaregistro) >= {$mesPre} AND " . self::condicionAnio($siguiente) . "
                             THEN r.mensualidad ELSE 0 END) AS adelanto
               FROM recibospfs r
               LEFT JOIN estudiantespfs e ON e.idestudiante = CAST(r.carne AS UNSIGNED)
               LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
              WHERE r.anulado = 0 AND r.mensualidad > 0
                AND r.horaregistro >= ? AND r.horaregistro < ?
              GROUP BY e.codcurso, e.plan, e.jornada, d.nombre, mes"
        );
        $stmt->execute(["$anio-01-01", ($anio + 1) . "-01-01"]);

        $grupos = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $clave = ($r['codcurso'] ?? 0) . '-' . ($r['plan'] ?? 0) . '-' . ($r['jornada'] ?? 0);
            $grupos[$clave] ??= [
                'curso' => $r['curso'] ?? 'Sin curso (carné no encontrado)',
                'plan' => (int)$r['plan'], 'jornada' => (int)$r['jornada'],
                'meses' => [], 'total' => 0.0,
            ];
            $grupos[$clave]['meses'][(int)$r['mes']] = [
                'monto' => (float)$r['monto'],
                'pagadores' => (int)$r['pagadores'],
                'adelanto' => (float)$r['adelanto'],
            ];
            $grupos[$clave]['total'] += (float)$r['monto'];
        }
        uasort($grupos, fn($a, $b) => [$a['curso'], $a['plan'], $a['jornada']] <=> [$b['curso'], $b['plan'], $b['jornada']]);
        return $grupos;
    }

    // ── Deserción por cohorte ──────────────────────────────────────────
    // Cohorte = año en que el estudiante empezó a estudiar. Normalmente es
    // el año del carné (2026xxx → 2026), salvo quien se inscribió desde
    // septiembre y pagó enero/febrero del año siguiente: ese pertenece a la
    // cohorte siguiente (carné 2026, empieza en 2027).
    public static function desercion(PDO $db, int $cohorte): array {
        $pre = [];
        foreach ([$cohorte, $cohorte + 1] as $a) {
            foreach (self::inscritosAnio($db, $a) as $f) {
                if ($f['nuevo']) {
                    $pre[$a][(string)$f['carne']] = true;
                }
            }
        }

        // Último pago de mensualidad de cada carné (de los dos años de carné
        // que pueden caer en esta cohorte). Se arma en PHP en vez de una
        // subconsulta por estudiante: recibospfs.carne no tiene índice.
        $stmt = $db->prepare(
            "SELECT carne, horaregistro, detalle FROM recibospfs
              WHERE anulado = 0 AND mensualidad > 0 AND (carne LIKE ? OR carne LIKE ?)
              ORDER BY horaregistro"
        );
        $stmt->execute([($cohorte - 1) . '%', $cohorte . '%']);
        $ultimos = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ultimos[(string)(int)$r['carne']] = $r; // queda el más reciente
        }

        $stmt = $db->prepare(
            "SELECT e.idestudiante, e.nombre, e.apellidos, e.telefonomovil, e.codcurso, e.plan, e.jornada,
                    e.horaregistro AS registro, e.fecha_retiro, e.motivo_retiro, e.retirado_por,
                    d.nombre AS curso
               FROM estudiantespfs e
               LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
              WHERE e.idestudiante BETWEEN ? AND ?"
        );
        $stmt->execute([($cohorte - 1) * 1000, $cohorte * 1000 + 999]);

        $hoy = date('Y-m-d');
        $finCohorte = "$cohorte-12-31";
        $inicioCohorte = "$cohorte-01-01";
        $res = ['inscritos' => 0, 'retirados' => [], 'posibles' => [], 'activos' => 0, 'evaluado_al' => min($hoy, $finCohorte)];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $e) {
            $carne = (string)$e['idestudiante'];
            $prefijo = (int)substr($carne, 0, 4);
            $suCohorte = isset($pre[$prefijo + 1][$carne]) ? $prefijo + 1 : $prefijo;
            if ($suCohorte !== $cohorte) {
                continue;
            }
            $res['inscritos']++;

            if (!empty($e['fecha_retiro'])) {
                $res['retirados'][] = $e;
                continue;
            }

            $u = $ultimos[$carne] ?? null;
            $e['ultimo_pago'] = $u['horaregistro'] ?? null;
            $e['ultimo_detalle'] = $u['detalle'] ?? null;
            $ultimo = $e['ultimo_pago'] ? substr($e['ultimo_pago'], 0, 10) : '1900-01-01';

            // Fecha de corte: para una cohorte ya terminada se evalúa al 31
            // de diciembre de ese año (quien pagó hasta noviembre terminó, no
            // desertó). Si siguió pagando en un año posterior (diplomado de
            // más de un año), se evalúa a hoy.
            $corte = $ultimo > $finCohorte ? $hoy : min($hoy, $finCohorte);
            $limite = date('Y-m-d', strtotime($corte . ' -' . self::MESES_SIN_PAGO . ' months'));

            // Referencia: lo más reciente entre el último pago, la
            // inscripción y el inicio de clases de la cohorte (quien pagó
            // enero por adelantado no "deja de pagar" antes de empezar).
            $registro = (!empty($e['registro']) && strpos($e['registro'], '0000') !== 0) ? substr($e['registro'], 0, 10) : '1900-01-01';
            $referencia = max($ultimo, $registro, $inicioCohorte);
            if ($referencia < $limite) {
                $e['meses_sin_pago'] = $e['ultimo_pago'] ? self::mesesEntre($ultimo, $corte) : null;
                $res['posibles'][] = $e;
            } else {
                $res['activos']++;
            }
        }

        usort($res['posibles'], fn($a, $b) => strcmp((string)$a['ultimo_pago'], (string)$b['ultimo_pago']));
        usort($res['retirados'], fn($a, $b) => strcmp((string)$b['fecha_retiro'], (string)$a['fecha_retiro']));
        return $res;
    }

    private static function mesesEntre(string $desde, string $hasta): int {
        $a = new DateTime($desde);
        $b = new DateTime($hasta);
        $d = $a->diff($b);
        return $d->y * 12 + $d->m;
    }

    // ── Alertas: depósitos y conciliación ──────────────────────────────
    // tipo de cada alerta:
    //   depositar = efectivo/cheques de caja que no tienen boleta
    //   importar  = falta subir el estado de cuenta que cubre esa fecha
    //   verificar = el estado de cuenta ya está importado pero la boleta o
    //               transferencia no se ha encontrado/verificado
    public static function alertas(PDO $db): array {
        $hoy = date('Y-m-d');
        $alertas = [];

        // 1) Importación de estados de cuenta por banco.
        $ultimas = [];
        $primera = null;
        foreach ($db->query("SELECT cuenta, MIN(fecha) AS primera, MAX(fecha) AS ultima FROM estados_cuenta GROUP BY cuenta") as $r) {
            $ultimas[$r['cuenta']] = $r['ultima'];
            $primera = $primera === null ? $r['primera'] : min($primera, $r['primera']);
        }
        $bancos = [];
        foreach (DepositosModel::cuentas() as $cuenta => $banco) {
            $ultima = $ultimas[$cuenta] ?? null;
            $dias = $ultima ? (int)((strtotime($hoy) - strtotime($ultima)) / 86400) : null;
            $bancos[] = ['cuenta' => $cuenta, 'banco' => $banco, 'ultima' => $ultima, 'dias' => $dias];
            if ($dias === null || $dias > self::DIAS_ALERTA_IMPORTACION) {
                $alertas[] = [
                    'tipo' => 'importar', 'fecha' => $ultima ?? '',
                    'titulo' => "Estado de cuenta $banco sin importar",
                    'detalle' => $ultima
                        ? "Última línea importada: " . date('d/m/Y', strtotime($ultima)) . " (hace $dias días)."
                        : "Nunca se ha importado esta cuenta.",
                    'monto' => null, 'link' => 'conciliacion.php',
                ];
            }
        }

        // 2) Efectivo sin depositar (Cuadre de Depósitos).
        $cuadre = DepositosModel::cuadrePorDias($db, $hoy);
        $pendiente = empty($cuadre) ? 0.0 : end($cuadre)['acumulado'];
        foreach ($cuadre as $f) {
            if ($f['estado'] === 'falta') {
                $alertas[] = [
                    'tipo' => 'depositar', 'fecha' => $f['dia'],
                    'titulo' => 'Caja sin depositar completa',
                    'detalle' => 'Caja Q' . number_format($f['caja'], 2) . ', boletas Q' . number_format($f['depositado'], 2) . '.',
                    'monto' => $f['diferencia'],
                    'link' => 'cuadre_depositos.php?desde=' . $f['dia'] . '&hasta=' . $f['dia'],
                ];
            } elseif ($f['estado'] === 'sobra') {
                $alertas[] = [
                    'tipo' => 'verificar', 'fecha' => $f['dia'],
                    'titulo' => 'Boletas de más para ese día (revisar "Correspondiente a")',
                    'detalle' => 'Caja Q' . number_format($f['caja'], 2) . ', boletas Q' . number_format($f['depositado'], 2) . '.',
                    'monto' => -$f['diferencia'],
                    'link' => 'cuadre_depositos.php?desde=' . $f['dia'] . '&hasta=' . $f['dia'],
                ];
            }
            // 3) Cada boleta contra el banco.
            foreach ($f['boletas'] as $b) {
                $estado = $b['banco_estado'];
                if ($estado === 'ok') {
                    continue;
                }
                $titulos = [
                    'sin_importar' => ['importar', 'Boleta sin estado de cuenta importado'],
                    'no_aparece' => ['verificar', 'Boleta que no aparece en el banco'],
                    'monto_distinto' => ['verificar', 'Boleta con monto distinto al del banco'],
                ];
                [$tipo, $titulo] = $titulos[$estado];
                $alertas[] = [
                    'tipo' => $tipo, 'fecha' => $b['fechadep'],
                    'titulo' => $titulo,
                    'detalle' => "Boleta {$b['nodeposito']} ({$b['banco']})" .
                        ($estado === 'monto_distinto' ? ', banco registra Q' . number_format((float)$b['banco_monto'], 2) : '') . '.',
                    'monto' => $b['monto'],
                    'link' => 'cuadre_depositos.php?desde=' . $b['correspondiente'] . '&hasta=' . $b['correspondiente'],
                ];
            }
        }

        // 4) Transferencias/depósitos de recibos pendientes de verificar.
        // Solo desde la primera línea importada: lo anterior nunca tuvo
        // estado de cuenta y no se puede conciliar desde aquí.
        $rezago = [];
        if ($primera !== null) {
            $minUltima = $ultimas ? min($ultimas) : null;
            $stmt = $db->prepare(
                "SELECT numero, carne, fechadep, deposito, cuenta_destino, nodeposito
                   FROM recibospfs
                  WHERE deposito > 0 AND estado_transferencia = 'pendiente' AND anulado = 0
                    AND fechadep >= ? AND fechadep <= CURDATE()
                  ORDER BY fechadep DESC, numero"
            );
            $stmt->execute([$primera]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ($r['fechadep'] < self::INICIO_CONCILIACION) {
                    $mes = substr($r['fechadep'], 0, 7);
                    $rezago[$mes] ??= ['mes' => $mes, 'cantidad' => 0, 'monto' => 0.0];
                    $rezago[$mes]['cantidad']++;
                    $rezago[$mes]['monto'] += (float)$r['deposito'];
                    continue;
                }
                $cuenta = $r['cuenta_destino'] ?: null;
                $ultima = $cuenta !== null ? ($ultimas[$cuenta] ?? null) : $minUltima;
                $importado = $ultima !== null && $r['fechadep'] <= $ultima;
                $banco = $cuenta !== null ? (DepositosModel::bancoDeCuenta($cuenta) ?? $cuenta) : 'banco no indicado';
                $alertas[] = [
                    'tipo' => $importado ? 'verificar' : 'importar',
                    'fecha' => $r['fechadep'],
                    'titulo' => $importado ? 'Transferencia sin verificar' : 'Transferencia esperando estado de cuenta',
                    'detalle' => "Recibo #{$r['numero']}, carné {$r['carne']}, $banco" . ($r['nodeposito'] ? ", ref. {$r['nodeposito']}" : '') . '.',
                    'monto' => (float)$r['deposito'],
                    'link' => 'conciliacion.php?desde=' . $r['fechadep'] . '&hasta=' . $r['fechadep'],
                ];
            }
        }
        ksort($rezago);

        usort($alertas, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));

        $conteo = ['depositar' => 0, 'importar' => 0, 'verificar' => 0];
        $montos = ['depositar' => 0.0, 'importar' => 0.0, 'verificar' => 0.0];
        foreach ($alertas as $a) {
            $conteo[$a['tipo']]++;
            $montos[$a['tipo']] += (float)($a['monto'] ?? 0);
        }

        return [
            'lista' => $alertas, 'conteo' => $conteo, 'montos' => $montos,
            'pendiente_depositar' => $pendiente, 'bancos' => $bancos,
            'rezago' => array_values($rezago),
        ];
    }
}
?>
