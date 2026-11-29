<?php
require_once __DIR__ . "/../config/Conexion.php";

class ConsultaPagosModel {

    private static array $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public static function nombreMes($mes): string {
        return self::$meses[(int)$mes] ?? 'No definido';
    }

    // Subconsulta de último pago por carné (una fila por carné).
    // ultimo_pago (horaregistro) es CUÁNDO vino a pagar — se
    // muestra tal cual, pero NO sirve para decidir si está al
    // día: un estudiante puede venir hoy a abonar un mes
    // atrasado (ver mesquepaga) y eso no lo pone al día.
    // mes_pagado_hasta usa mesquepaga en vez de la fecha de
    // registro para saber hasta qué mes tiene pagado de
    // verdad. mesquepaga no trae año (1-12 solamente), así
    // que se infiere comparando contra el mes de
    // horaregistro: si mesquepaga <= mes en que se registró,
    // es un pago del mismo año (normal o atrasado); si es
    // mayor, es un prepago para el año siguiente (ej. pagar
    // en octubre el mes de enero del año que viene).
    //
    // Compartida por reporteUnificado() y estadoPagoEstudiante() para que la
    // ficha, Inicio, Reportes y Retirar por mora calculen igual los meses.
    private static function sqlUltimoPago(string $filtro = ''): string {
        return "SELECT (carne + 0) AS carne,
                       MAX(horaregistro) AS ultimo_pago,
                       MAX(
                           CASE
                               WHEN mesquepaga BETWEEN 1 AND 12 AND mesquepaga <= MONTH(horaregistro)
                                   THEN STR_TO_DATE(CONCAT(YEAR(horaregistro), '-', mesquepaga, '-01'), '%Y-%m-%d')
                               WHEN mesquepaga BETWEEN 1 AND 12
                                   THEN STR_TO_DATE(CONCAT(YEAR(horaregistro) + 1, '-', mesquepaga, '-01'), '%Y-%m-%d')
                           END
                       ) AS mes_pagado_hasta
                FROM recibospfs
                WHERE anulado = 0 AND (efectivo + deposito + cheque) > 0 {$filtro}
                GROUP BY (carne + 0)";
    }

    // Mismo criterio que la columna Estado de pago de Reportes:
    // meses_desde_pago <= 1 = al día; 2 = debe 1 mes; etc. Por eso los
    // meses que debe son meses_desde_pago - 1 (nunca negativo).
    public static function clasificarEstado(?string $ultimoPago, $mesesDesdePago): string {
        if ($ultimoPago === null) {
            return 'sin_pagos';
        }
        $meses = (int)$mesesDesdePago;
        return $meses <= 1 ? 'al_dia' : ($meses === 2 ? 'debe_1_mes' : ($meses <= 4 ? 'debe_2_3_meses' : 'mora_mayor'));
    }

    public static function mesesDebe(?string $ultimoPago, $mesesDesdePago): ?int {
        return $ultimoPago === null ? null : max(0, (int)$mesesDesdePago - 1);
    }

    // Estado de pago de un solo estudiante (ficha: decidir si se puede
    // reactivar a alguien que regresó). No depende de que esté en Grupos.
    public static function estadoPagoEstudiante(PDO $db, int $idestudiante): array {
        $stmt = $db->prepare(
            "SELECT up.ultimo_pago, up.mes_pagado_hasta,
                    TIMESTAMPDIFF(MONTH, COALESCE(up.mes_pagado_hasta, up.ultimo_pago), CURDATE()) AS meses_desde_pago
               FROM (" . self::sqlUltimoPago('AND (carne + 0) = ?') . ") up"
        );
        $stmt->execute([$idestudiante]);
        $f = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['ultimo_pago' => null, 'mes_pagado_hasta' => null, 'meses_desde_pago' => null];
        $f['estado_pago'] = self::clasificarEstado($f['ultimo_pago'], $f['meses_desde_pago']);
        $f['meses_debe'] = self::mesesDebe($f['ultimo_pago'], $f['meses_desde_pago']);
        return $f;
    }

    // Reporte unificado: una fila por estudiante con estado de pagos +
    // Graduación + Libro juntos, para filtrar todo en el cliente (sin
    // recargar) en vez de tener que elegir un diplomado primero.
    //
    // El universo es "miembros activos de algún grupo" (ver
    // GruposModel) — ya no un filtro de pago reciente (ver historial del
    // commit anterior: eso era temporal, solo mientras Grupos no
    // existía para la mayoría de estudiantes). Un estudiante que todavía
    // no está en ningún grupo simplemente no aparece aquí — agrégalo
    // primero en Grupos.
    //
    // Graduación/Libro son aproximados por palabra clave sobre
    // recibospfs.detalle (no existe campo estructurado) — el monto es la
    // suma de `otro` de los recibos que coinciden, puede incluir más de
    // lo que es solo ese concepto si el recibo mezcla varias cosas en la
    // misma línea ("MES DE DICIEMBRE Y ACTO DE GRADUACION"). Por eso se
    // trae también el texto del detalle, para que quien lo revisa juzgue
    // abono vs. pago completo en vez de que el sistema invente un umbral.
    //
    // (carne + 0) en vez de carne a secas: algunos recibos tienen el
    // carné con espacios/tabs pegados (error de digitación); agrupar por
    // el mismo valor numérico que usa la comparación implícita del JOIN
    // (idestudiante es INT) colapsa esas variantes en vez de duplicar al
    // estudiante.
    public static function reporteUnificado(PDO $db, string $patronGraduacion, string $patronLibro): array {
        $sql = "SELECT e.idestudiante, e.nombre, e.apellidos, e.plan, e.jornada, e.codcurso,
                       d.nombre AS nombrecurso,
                       up.ultimo_pago, up.mes_pagado_hasta, e.telefonomovil,
                       TIMESTAMPDIFF(MONTH, COALESCE(up.mes_pagado_hasta, up.ultimo_pago), CURDATE()) AS meses_desde_pago,
                       g.monto_graduacion, g.detalle_graduacion,
                       l.monto_libro, l.detalle_libro
                FROM grupos_estudiantes ge
                JOIN estudiantespfs e ON e.idestudiante = ge.idestudiante
                LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
                LEFT JOIN (" . self::sqlUltimoPago() . "
                ) up ON up.carne = e.idestudiante
                LEFT JOIN (
                    SELECT (carne + 0) AS carne, SUM(otro) AS monto_graduacion,
                           GROUP_CONCAT(DISTINCT detalle SEPARATOR ' | ') AS detalle_graduacion
                    FROM recibospfs WHERE anulado = 0 AND detalle LIKE ? GROUP BY (carne + 0)
                ) g ON g.carne = e.idestudiante
                LEFT JOIN (
                    SELECT (carne + 0) AS carne, SUM(otro) AS monto_libro,
                           GROUP_CONCAT(DISTINCT detalle SEPARATOR ' | ') AS detalle_libro
                    FROM recibospfs WHERE anulado = 0 AND detalle LIKE ? GROUP BY (carne + 0)
                ) l ON l.carne = e.idestudiante
                WHERE ge.activo = 1
                ORDER BY d.nombre, e.plan, e.jornada, e.nombre, e.apellidos";
        $stmt = $db->prepare($sql);
        $stmt->execute(['%' . $patronGraduacion . '%', '%' . $patronLibro . '%']);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filas as &$f) {
            $f['estado_pago'] = self::clasificarEstado($f['ultimo_pago'], $f['meses_desde_pago']);
            $f['meses_debe'] = self::mesesDebe($f['ultimo_pago'], $f['meses_desde_pago']);
        }
        unset($f);
        return $filas;
    }

    // Estudiantes con al menos un recibo NO anulado, con el total pagado
    // agregado. Los recibos anulados nunca cuentan aquí ni en el total
    // (a diferencia del reporte legacy, que sumaba todo sin filtrar).
    public static function buscar(PDO $db, string $termino, int $pagina, int $porPagina): array {
        $comodin = '%' . $termino . '%';
        $condicion = "CONCAT(e.nombre, ' ', e.apellidos) LIKE ? OR CAST(e.idestudiante AS CHAR) LIKE ?";

        $stmtTotal = $db->prepare(
            "SELECT COUNT(*) FROM (
                SELECT e.idestudiante
                FROM estudiantespfs e
                INNER JOIN recibospfs r ON r.carne = e.idestudiante AND r.anulado = 0
                WHERE $condicion
                GROUP BY e.idestudiante
            ) t"
        );
        $stmtTotal->execute([$comodin, $comodin]);
        $total = (int)$stmtTotal->fetchColumn();

        $offset = max(0, ($pagina - 1) * $porPagina);
        $sql = "SELECT e.idestudiante, e.nombre, e.apellidos, e.telefonomovil, e.activo,
                       d.nombre AS nombrecurso, e.plan, e.jornada,
                       COUNT(r.numero) AS total_recibos,
                       SUM(r.efectivo + r.deposito + r.cheque) AS total_pagado
                FROM estudiantespfs e
                INNER JOIN recibospfs r ON r.carne = e.idestudiante AND r.anulado = 0
                LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
                WHERE $condicion
                GROUP BY e.idestudiante, e.nombre, e.apellidos, e.telefonomovil, e.activo, d.nombre, e.plan, e.jornada
                ORDER BY e.apellidos ASC, e.nombre ASC
                LIMIT ? OFFSET ?";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(1, $comodin, PDO::PARAM_STR);
        $stmt->bindValue(2, $comodin, PDO::PARAM_STR);
        $stmt->bindValue(3, $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['total' => $total, 'filas' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public static function estudiante(PDO $db, string $carnet): ?array {
        $sql = "SELECT e.idestudiante, e.nombre, e.apellidos, e.telefonomovil, e.email, e.activo,
                       d.nombre AS nombrecurso, e.plan, e.jornada
                FROM estudiantespfs e
                LEFT JOIN `diplomado-curso` d ON d.id = e.codcurso
                WHERE e.idestudiante = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$carnet]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Trae TODOS los recibos, incluidos los anulados (se muestran marcados
    // en la vista para que quede trazabilidad), pero el llamador debe
    // excluir los anulados al sumar totales.
    public static function historialPagos(PDO $db, string $carnet): array {
        $sql = "SELECT numero, fechadelpago, horaregistro, efectivo, deposito, cheque,
                       nodeposito, fechadep, banco, mesquepaga, detalle, anulado, motivo_anulacion,
                       foto_deposito
                FROM recibospfs
                WHERE carne = ?
                ORDER BY horaregistro DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$carnet]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
