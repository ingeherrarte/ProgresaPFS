<?php
require_once __DIR__ . "/../helpers/Auth.php";
require_once __DIR__ . "/../helpers/Tema.php";
require_once __DIR__ . "/../models/PanelAdminModel.php";
require_once __DIR__ . "/../models/EstudiantesPfsModel.php";

class PanelAdminView {

    private const MESES = [1 => 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    private const TIPOS = [
        'depositar' => ['💵 Falta depositar', 'est-mal'],
        'importar' => ['📥 Falta importar', 'est-hoy'],
        'verificar' => ['🔍 Falta verificar', 'est-ver'],
    ];

    private static function q(?float $n): string {
        return $n === null ? '—' : 'Q ' . number_format($n, 2);
    }

    private static function f(?string $fecha): string {
        return $fecha && strpos($fecha, '0000') !== 0 ? date('d/m/Y', strtotime($fecha)) : '—';
    }

    private static function pct(int $parte, int $total): string {
        return $total > 0 ? number_format($parte * 100 / $total, 1) . '%' : '—';
    }

    private static function grupo(?string $curso, $plan, $jornada): string {
        return ($curso ?? 'Sin curso') . ' · ' . EstudiantesPfsModel::nombrePlan($plan) . ' ' . EstudiantesPfsModel::nombreJornada($jornada);
    }

    public static function mostrar(array $d): void {
        $h = fn($s) => htmlspecialchars((string)$s);
        $al = $d['alertas'];
        $qs = fn(array $cambios) => 'panel_admin.php?' . http_build_query(array_merge([
            'alerta' => $d['tipoAlerta'], 'anio' => $d['anioIngresos'],
            'inscritos' => $d['anioInscritos'], 'cohorte' => $d['cohorte'],
        ], $cambios));
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Indicadores y Alertas — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <link rel="stylesheet" href="assets/lib/datatables/dataTables-2.1.8.min.css">
            <style>
                <?php Tema::tokensBase(); ?>
                :root { --mal: #c62828; --ver-bg: #e3f2fd; --ver-texto: #1565c0; --ver-borde: #90caf9; }
                @media (prefers-color-scheme: dark) {
                    :root:not([data-theme="light"]) { --mal: #ff8a80; --ver-bg: #1a2a3d; --ver-texto: #90caf9; --ver-borde: #3d5a80; }
                }
                :root[data-theme="dark"] { --mal: #ff8a80; --ver-bg: #1a2a3d; --ver-texto: #90caf9; --ver-borde: #3d5a80; }
                * { box-sizing: border-box; margin: 0; padding: 0; }
                body { font-family: Arial, sans-serif; background: var(--bg-pagina); padding: 24px 16px; color: var(--texto); }
                .barra { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; max-width: 1300px; margin: 0 auto 16px; }
                .barra .usuario { font-size: 13px; color: var(--texto-muted); }
                .barra a { color: var(--acento); text-decoration: none; font-size: 13px; font-weight: bold; margin-left: 16px; }
                <?php Tema::estiloBoton(); ?>
                h1 { font-size: 22px; margin-bottom: 6px; color: var(--acento); text-align: center; }
                h2 { font-size: 18px; color: var(--acento); margin-bottom: 4px; }
                h3 { font-size: 14px; margin: 16px 0 8px; }
                .sub { text-align: center; font-size: 13px; color: var(--texto-muted); margin-bottom: 16px; }
                .indice { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
                .indice a { padding: 6px 14px; border-radius: 16px; background: var(--bg-tarjeta); color: var(--acento); text-decoration: none; font-size: 13px; font-weight: bold; box-shadow: 0 1px 3px var(--sombra-tarjeta); }
                .card { background: var(--bg-tarjeta); max-width: 1300px; margin: 0 auto 20px; border-radius: 6px; padding: 20px 24px; box-shadow: 0 1px 4px var(--sombra-tarjeta); scroll-margin-top: 12px; }
                .card .desc { font-size: 12px; color: var(--texto-muted); margin-bottom: 14px; line-height: 1.5; }
                .encabezado { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 6px; }
                .encabezado form { display: flex; gap: 8px; align-items: center; font-size: 13px; }
                select { padding: 6px 8px; font-size: 14px; border: 1px solid var(--borde-input); border-radius: 4px; background: var(--bg-tarjeta); color: var(--texto); }
                .tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
                .tile { border-radius: 6px; padding: 12px 14px; border: 1px solid var(--borde-input); text-decoration: none; color: inherit; display: block; }
                a.tile:hover { filter: brightness(0.97); }
                .tile.sel { outline: 3px solid var(--acento); }
                .tile .valor { font-size: 22px; font-weight: bold; font-variant-numeric: tabular-nums; }
                .tile .etq { font-size: 12px; margin-top: 2px; }
                .tile .extra { font-size: 12px; margin-top: 4px; font-weight: bold; }
                .est-ok { background: var(--estado-ok-bg); color: var(--estado-ok-texto); border-color: var(--estado-ok-borde); }
                .est-mal { background: var(--estado-falta-bg); color: var(--estado-falta-texto); border-color: var(--estado-falta-borde); }
                .est-hoy { background: var(--fila-alterna); color: var(--texto); }
                .est-ver { background: var(--ver-bg); color: var(--ver-texto); border-color: var(--ver-borde); }
                .tabla-scroll { overflow: auto; -webkit-overflow-scrolling: touch; }
                .tabla-scroll.alto { max-height: 520px; }
                table { border-collapse: collapse; width: 100%; font-size: 13px; }
                th, td { border: 1px solid var(--tabla-borde); padding: 6px 8px; text-align: left; vertical-align: top; }
                th { background: var(--tabla-header-bg); color: var(--tabla-header-texto); white-space: nowrap; position: sticky; top: 0; z-index: 1; }
                td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
                td.num small { display: block; font-size: 11px; color: var(--texto-muted); }
                td.vacio { color: var(--sin-datos); text-align: center; }
                td.mes-actual, th.mes-actual { box-shadow: inset 0 0 0 2px var(--acento); }
                tr.total td { font-weight: bold; background: var(--fila-alterna); }
                .chip { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: bold; border: 1px solid transparent; white-space: nowrap; }
                .mal { color: var(--mal); font-weight: bold; }
                a.ir { color: var(--acento); font-weight: bold; text-decoration: none; white-space: nowrap; }
                .bancos { display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; margin-bottom: 12px; }
                .sin-datos { color: var(--sin-datos); font-style: italic; padding: 12px 0; }
                details { margin-top: 12px; }
                summary { cursor: pointer; font-weight: bold; color: var(--acento); font-size: 13px; }
                .dos-col { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; }
                .nota { font-size: 12px; color: var(--texto-muted); margin-top: 10px; line-height: 1.5; }
                button.tile { font: inherit; text-align: left; cursor: pointer; width: 100%; }
                .filtros-alertas { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 10px; font-size: 13px; }
                .filtros-alertas label { display: flex; flex-direction: column; gap: 3px; font-weight: bold; font-size: 12px; color: var(--texto-muted); }
                .filtros-alertas input { padding: 6px 8px; font-size: 14px; border: 1px solid var(--borde-input); border-radius: 4px; background: var(--bg-tarjeta); color: var(--texto); min-width: 220px; }
                .filtros-alertas button { padding: 7px 12px; font-size: 13px; border: 1px solid var(--borde-input); border-radius: 4px; background: var(--bg-tarjeta); color: var(--acento); font-weight: bold; cursor: pointer; }
                /* DataTables con los colores del tema (claro/oscuro). */
                div.dt-container { font-size: 13px; color: inherit; }
                div.dt-container .dt-paging .dt-paging-button { color: inherit !important; border-radius: 4px; }
                div.dt-container .dt-paging .dt-paging-button.current,
                div.dt-container .dt-paging .dt-paging-button.current:hover { background: var(--tabla-header-bg) !important; color: var(--tabla-header-texto) !important; border: 1px solid var(--tabla-borde) !important; }
                div.dt-container .dt-paging .dt-paging-button:hover { background: var(--tabla-borde) !important; color: inherit !important; border-color: var(--tabla-borde) !important; }
                div.dt-container .dt-info { color: inherit; }
                table.dataTable { border-collapse: collapse !important; }
                table.dataTable > thead > tr > th, table.dataTable > tbody > tr > td { border: 1px solid var(--tabla-borde); padding: 6px 8px; }
                table.dataTable > tbody > tr { background: transparent; }
                table.dataTable th.dt-type-date, table.dataTable td.dt-type-date { text-align: left; }
                #tablaAlertas td:first-child { white-space: nowrap; }
            </style>
        </head>
        <body>
            <div class="barra">
                <span class="usuario">Usuario: <b><?= $h(Auth::nombreActual()) ?></b></span>
                <span>
                    <a href="inicio.php">Inicio</a>
                    <a href="admin.php">Herramientas</a>
                    <a href="login.php?action=logout">Cerrar sesión</a>
                    <?php Tema::boton(); ?>
                </span>
            </div>
            <h1>Indicadores y Alertas</h1>
            <p class="sub">Alertas de depósitos y conciliación · ingreso por curso · inscritos <?= (int)$d['anioInscritos'] ?> · deserción</p>
            <nav class="indice">
                <a href="#alertas">🚨 Alertas (<?= array_sum($al['conteo']) ?>)</a>
                <a href="#ingresos">💰 Ingreso por curso</a>
                <a href="#inscritos">🧑‍🎓 Inscritos <?= (int)$d['anioInscritos'] ?></a>
                <a href="#desercion">📉 Deserción</a>
            </nav>

            <?php self::seccionAlertas($d, $h, $qs); ?>
            <?php self::seccionIngresos($d, $h, $qs); ?>
            <?php self::seccionInscritos($d, $h, $qs); ?>
            <?php self::seccionDesercion($d, $h, $qs); ?>

            <script src="assets/lib/datatables/jquery-3.7.1.min.js"></script>
            <script src="assets/lib/datatables/dataTables-2.1.8.min.js"></script>
            <?php self::scriptAlertas($d); ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    private static function seccionAlertas(array $d, callable $h, callable $qs): void {
        $al = $d['alertas'];
        $tipo = $d['tipoAlerta'];
        ?>
        <div class="card" id="alertas">
            <h2>🚨 Alertas de depósitos y conciliación</h2>
            <p class="desc">
                <b>Falta depositar</b>: efectivo/cheques de caja sin boleta. ·
                <b>Falta importar</b>: el estado de cuenta del banco todavía no cubre esa fecha. ·
                <b>Falta verificar</b>: el estado de cuenta ya está importado pero la boleta o transferencia no se ha encontrado o verificado.
                Haz clic en un cuadro para filtrar.
            </p>
            <div class="bancos">
                <?php foreach ($al['bancos'] as $b): ?>
                    <span class="chip <?= $b['dias'] === null || $b['dias'] > PanelAdminModel::DIAS_ALERTA_IMPORTACION ? 'est-mal' : 'est-ok' ?>">
                        🏦 <?= $h($b['banco']) ?>: estado de cuenta importado hasta <?= self::f($b['ultima']) ?>
                        <?= $b['dias'] !== null ? '(hace ' . (int)$b['dias'] . ' días)' : '' ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <div class="tiles">
                <div class="tile <?= abs($al['pendiente_depositar']) < 0.005 ? 'est-ok' : 'est-mal' ?>">
                    <div class="valor"><?= self::q($al['pendiente_depositar']) ?></div>
                    <div class="etq">Pendiente de depositar acumulado (desde <?= self::f(DepositosModel::INICIO_CUADRE) ?>)</div>
                </div>
                <?php foreach (self::TIPOS as $clave => [$etq, $clase]): ?>
                    <button type="button" class="tile <?= $al['conteo'][$clave] ? $clase : 'est-ok' ?>" data-tipo="<?= $clave ?>"
                            title="Clic para ver solo este tipo (otro clic quita el filtro)">
                        <div class="valor"><?= (int)$al['conteo'][$clave] ?></div>
                        <div class="etq"><?= $etq ?></div>
                        <?php if ($al['montos'][$clave] > 0): ?><div class="extra"><?= self::q($al['montos'][$clave]) ?></div><?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php if (empty($al['lista'])): ?>
                <p class="sin-datos">✅ No hay alertas.</p>
            <?php else:
                // Meses que tienen alertas (para el filtro "Mes"), del más reciente al más antiguo.
                $meses = [];
                foreach ($al['lista'] as $a) {
                    if ($a['fecha'] !== '' && strpos($a['fecha'], '0000') !== 0) {
                        $meses[substr($a['fecha'], 0, 7)] = true;
                    }
                }
                krsort($meses);
                $anioJulio = (int)date('n') >= 7 ? (int)date('Y') : (int)date('Y') - 1;
                $periodos = [
                    '' => ['Todas las fechas', ''],
                    'julio' => ["Desde julio $anioJulio", "$anioJulio-07-01"],
                    '6m' => ['Últimos 6 meses', date('Y-m-d', strtotime('-6 months'))],
                    '3m' => ['Últimos 3 meses', date('Y-m-d', strtotime('-3 months'))],
                ];
                ?>
                <div class="filtros-alertas">
                    <label>Período
                        <select id="filtroPeriodo">
                            <?php foreach ($periodos as $v => [$etq, $desde]): ?>
                                <option value="<?= $v ?>" data-desde="<?= $desde ?>"><?= $h($etq) ?><?= $desde ? ' (' . self::f($desde) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Mes
                        <select id="filtroMes">
                            <option value="">Todos los meses</option>
                            <?php foreach (array_keys($meses) as $m): ?>
                                <option value="<?= $m ?>"><?= self::MESES[(int)substr($m, 5, 2)] . ' ' . substr($m, 0, 4) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Tipo
                        <select id="filtroTipo" data-inicial="<?= $h($tipo === 'todas' ? '' : $tipo) ?>">
                            <option value="">Todos los tipos</option>
                            <?php foreach (self::TIPOS as $clave => [$etq]): ?>
                                <option value="<?= $clave ?>" data-etq="<?= $h($etq) ?>"><?= $etq ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Mostrar
                        <select id="filtroLargo">
                            <?php foreach ([10, 25, 50, 100, -1] as $n): ?>
                                <option value="<?= $n ?>" <?= $n === 25 ? 'selected' : '' ?>><?= $n === -1 ? 'Todas' : $n ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Buscar
                        <input type="search" id="filtroBuscar" placeholder="Recibo, carné, boleta, banco…">
                    </label>
                    <button type="button" id="limpiarFiltrosAlertas">Limpiar filtros</button>
                </div>
                <table id="tablaAlertas">
                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Alerta</th><th>Detalle</th><th class="num">Monto</th><th></th><th>iso</th><th>tipo</th></tr></thead>
                    <tbody>
                        <?php foreach ($al['lista'] as $a): [$etq, $clase] = self::TIPOS[$a['tipo']]; ?>
                            <tr>
                                <td data-order="<?= $h($a['fecha'] ?: '9999-12-31') ?>"><?= self::f($a['fecha']) ?></td>
                                <td><span class="chip <?= $clase ?>"><?= $etq ?></span></td>
                                <td><?= $h($a['titulo']) ?></td>
                                <td><?= $h($a['detalle']) ?></td>
                                <td class="num" data-order="<?= (float)($a['monto'] ?? 0) ?>"><?= self::q($a['monto']) ?></td>
                                <td><a class="ir" href="<?= $h($a['link']) ?>">Revisar →</a></td>
                                <td><?= $h($a['fecha']) ?></td>
                                <td><?= $a['tipo'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <?php if (!empty($al['rezago'])): $tn = array_sum(array_column($al['rezago'], 'cantidad')); $tm = array_sum(array_column($al['rezago'], 'monto')); ?>
                <details>
                    <summary>📚 Rezago histórico: <?= $tn ?> transferencias sin verificar antes del <?= self::f(PanelAdminModel::INICIO_CONCILIACION) ?> (<?= self::q($tm) ?>)</summary>
                    <p class="nota">La conciliación de transferencias se empezó a usar en octubre de 2026; estas son anteriores y nunca se verificaron. Se resumen por mes para no tapar las alertas actuales.</p>
                    <div class="tabla-scroll" style="margin-top:8px; max-width:520px">
                        <table>
                            <thead><tr><th>Mes</th><th class="num">Transferencias</th><th class="num">Monto</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($al['rezago'] as $r): $ini = $r['mes'] . '-01'; ?>
                                    <tr>
                                        <td><?= self::MESES[(int)substr($r['mes'], 5, 2)] . ' ' . substr($r['mes'], 0, 4) ?></td>
                                        <td class="num"><?= (int)$r['cantidad'] ?></td>
                                        <td class="num"><?= self::q($r['monto']) ?></td>
                                        <td><a class="ir" href="conciliacion.php?desde=<?= $ini ?>&amp;hasta=<?= date('Y-m-t', strtotime($ini)) ?>">Conciliar →</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php endif; ?>
            <p class="nota">
                En <b>Cuadre de Depósitos</b>, <b>✅ Cuadra</b> = lo depositado para ese día es igual a la caja del día.
                <b>↪ Compensado</b> = el faltante de un día se cubrió con un sobrante exactamente igual en los <?= DepositosModel::DIAS_COMPENSACION ?> días siguientes:
                el dinero sí se depositó, pero la boleta quedó con "Correspondiente a" del día del depósito en vez del día del cobro. Por eso no aparece aquí como alerta.
            </p>
        </div>
        <?php
    }

    // Lista de alertas como DataTable: período (desde julio / últimos 6 o 3
    // meses), mes, tipo, búsqueda, orden y paginación. Las columnas 6 (fecha
    // ISO) y 7 (código de tipo) están ocultas y sirven solo para filtrar.
    // Los filtros se guardan en sessionStorage para que, al volver de
    // "Revisar →", la tabla quede igual. ?alerta=X (enlaces viejos) manda.
    private static function scriptAlertas(array $d): void {
        ?>
        <script>
            (function () {
                const el = document.getElementById('tablaAlertas');
                if (!el) return;
                const COL_ISO = 6, COL_TIPO = 7, CLAVE = 'panel_alertas_filtros';
                const selPeriodo = document.getElementById('filtroPeriodo');
                const selMes = document.getElementById('filtroMes');
                const selTipo = document.getElementById('filtroTipo');
                const selLargo = document.getElementById('filtroLargo');
                const inpBuscar = document.getElementById('filtroBuscar');
                const tiles = document.querySelectorAll('#alertas .tile[data-tipo]');

                // Restaura filtros guardados; un ?alerta= en la URL tiene prioridad.
                let guardado = {};
                try { guardado = JSON.parse(sessionStorage.getItem(CLAVE) || '{}'); } catch (e) {}
                const poner = (sel, v) => { sel.value = v || ''; if (sel.selectedIndex < 0) sel.value = ''; };
                poner(selPeriodo, guardado.periodo);
                poner(selMes, guardado.mes);
                poner(selTipo, selTipo.dataset.inicial || guardado.tipo);

                const desdePeriodo = () => selPeriodo.selectedOptions[0]?.dataset.desde || '';

                // Filtro por período / mes (sin tipo): se usa también para los conteos.
                const pasaFecha = (iso) => {
                    const mes = selMes.value, desde = desdePeriodo();
                    if (mes) return iso.startsWith(mes);
                    if (desde && iso) return iso >= desde;   // sin fecha (cuenta nunca importada) = siempre visible
                    return true;
                };
                DataTable.ext.search.push((settings, data) => {
                    if (settings.nTable !== el) return true;
                    if (!pasaFecha(data[COL_ISO])) return false;
                    return !selTipo.value || data[COL_TIPO] === selTipo.value;
                });

                const tabla = new DataTable(el, {
                    order: [[0, 'desc']],
                    pageLength: 25,
                    stateSave: true,
                    stateDuration: -1,
                    autoWidth: false,
                    layout: { topStart: null, topEnd: null, bottomStart: 'info', bottomEnd: 'paging' },
                    columnDefs: [
                        { targets: [COL_ISO, COL_TIPO], visible: false },
                        { targets: [5], orderable: false },
                    ],
                    language: {
                        info: 'Mostrando _START_ a _END_ de _TOTAL_ alertas',
                        infoEmpty: 'Sin alertas que mostrar',
                        infoFiltered: '(filtradas de _MAX_)',
                        zeroRecords: 'Ninguna alerta coincide con los filtros',
                        emptyTable: 'No hay alertas',
                        paginate: { first: '«', previous: '‹', next: '›', last: '»' },
                    },
                });
                selLargo.value = String(tabla.page.len());
                if (selLargo.selectedIndex < 0) selLargo.value = '25';
                inpBuscar.value = tabla.search();

                // Conteo de cada tipo dentro del período/mes elegido, en las opciones del filtro "Tipo".
                const actualizar = () => {
                    const n = {};
                    tabla.rows().data().each((fila) => {
                        if (pasaFecha(fila[COL_ISO])) n[fila[COL_TIPO]] = (n[fila[COL_TIPO]] || 0) + 1;
                    });
                    let total = 0;
                    for (const op of selTipo.options) {
                        if (!op.value) continue;
                        total += n[op.value] || 0;
                        op.textContent = op.dataset.etq + ' (' + (n[op.value] || 0) + ')';
                    }
                    selTipo.options[0].textContent = 'Todos los tipos (' + total + ')';
                    tiles.forEach((t) => t.classList.toggle('sel', t.dataset.tipo === selTipo.value));
                    sessionStorage.setItem(CLAVE, JSON.stringify({ periodo: selPeriodo.value, mes: selMes.value, tipo: selTipo.value }));
                };
                const redibujar = (reiniciarPagina = true) => { actualizar(); tabla.draw(reiniciarPagina !== false); };

                // Período y mes se excluyen: elegir uno limpia el otro.
                selPeriodo.addEventListener('change', () => { if (selPeriodo.value) selMes.value = ''; redibujar(); });
                selMes.addEventListener('change', () => { if (selMes.value) selPeriodo.value = ''; redibujar(); });
                selTipo.addEventListener('change', redibujar);
                tiles.forEach((t) => t.addEventListener('click', () => {
                    selTipo.value = selTipo.value === t.dataset.tipo ? '' : t.dataset.tipo;
                    redibujar();
                }));
                selLargo.addEventListener('change', () => tabla.page.len(parseInt(selLargo.value, 10)).draw());
                inpBuscar.addEventListener('input', () => tabla.search(inpBuscar.value).draw());
                document.getElementById('limpiarFiltrosAlertas').addEventListener('click', () => {
                    selPeriodo.value = ''; selMes.value = ''; selTipo.value = ''; inpBuscar.value = '';
                    tabla.search('');
                    redibujar();
                });
                redibujar(false);   // primera carga: conserva la página guardada
            })();
        </script>
        <?php
    }

    private static function seccionIngresos(array $d, callable $h, callable $qs): void {
        $grupos = $d['ingresos'];
        $anio = $d['anioIngresos'];
        $mesActual = $anio === $d['anioActual'] ? (int)date('n') : 0;
        $totMes = array_fill(1, 12, 0.0);
        $totAdel = array_fill(1, 12, 0.0);
        foreach ($grupos as $g) {
            foreach ($g['meses'] as $m => $v) {
                $totMes[$m] += $v['monto'];
                $totAdel[$m] += $v['adelanto'];
            }
        }
        ?>
        <div class="card" id="ingresos">
            <div class="encabezado">
                <h2>💰 Ingreso mensual por curso</h2>
                <form method="GET" action="panel_admin.php#ingresos">
                    <input type="hidden" name="inscritos" value="<?= (int)$d['anioInscritos'] ?>">
                    <input type="hidden" name="cohorte" value="<?= (int)$d['cohorte'] ?>">
                    <label for="anio">Año</label>
                    <select id="anio" name="anio" onchange="this.form.submit()">
                        <?php for ($a = $d['anioActual']; $a >= $d['anioActual'] - 3; $a--): ?>
                            <option value="<?= $a ?>" <?= $a === $anio ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>
            <p class="desc">
                Solo <b>mensualidades</b>, en el mes en que se <b>cobraron</b> (fecha del recibo, no anulados), por grupo: curso + día + jornada.
                Debajo de cada monto: cuántos estudiantes pagaron. Si incluye mensualidades de enero/febrero del año siguiente cobradas por adelantado, se indica como "adel.".
            </p>
            <?php if (empty($grupos)): ?>
                <p class="sin-datos">No hay mensualidades cobradas en <?= $anio ?>.</p>
            <?php else: ?>
                <div class="tabla-scroll alto">
                    <table>
                        <thead>
                            <tr>
                                <th>Curso · día · jornada</th>
                                <?php foreach (self::MESES as $m => $n): ?>
                                    <th class="num <?= $m === $mesActual ? 'mes-actual' : '' ?>"><?= $n ?></th>
                                <?php endforeach; ?>
                                <th class="num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grupos as $g): ?>
                                <tr>
                                    <td><?= $h(self::grupo($g['curso'], $g['plan'], $g['jornada'])) ?></td>
                                    <?php foreach (self::MESES as $m => $n): $v = $g['meses'][$m] ?? null; ?>
                                        <?php if ($v === null): ?>
                                            <td class="vacio <?= $m === $mesActual ? 'mes-actual' : '' ?>">—</td>
                                        <?php else: ?>
                                            <td class="num <?= $m === $mesActual ? 'mes-actual' : '' ?>">
                                                <?= number_format($v['monto'], 0) ?>
                                                <small><?= $v['pagadores'] ?> est.<?= $v['adelanto'] > 0 ? ' · adel. ' . number_format($v['adelanto'], 0) : '' ?></small>
                                            </td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <td class="num"><b><?= number_format($g['total'], 0) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total">
                                <td>Total del mes</td>
                                <?php foreach (self::MESES as $m => $n): ?>
                                    <td class="num <?= $m === $mesActual ? 'mes-actual' : '' ?>">
                                        <?= $totMes[$m] > 0 ? number_format($totMes[$m], 0) : '—' ?>
                                        <?php if ($totAdel[$m] > 0): ?><small>adel. <?= number_format($totAdel[$m], 0) ?></small><?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="num"><?= number_format(array_sum($totMes), 0) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <p class="nota">Montos en quetzales. Un estudiante se asigna al curso, día y jornada de su ficha actual.</p>
        </div>
        <?php
    }

    private static function seccionInscritos(array $d, callable $h, callable $qs): void {
        $lista = $d['inscritos'];
        $anio = $d['anioInscritos'];
        $nuevos = count(array_filter($lista, fn($f) => $f['nuevo']));
        $retirados = count(array_filter($lista, fn($f) => !empty($f['fecha_retiro'])));
        $porMonto = ['250' => 0, '275' => 0, '300' => 0, 'otro' => 0];
        $porGrupo = [];
        foreach ($lista as $f) {
            $m = (string)(int)round((float)$f['monto']);
            $porMonto[isset($porMonto[$m]) ? $m : 'otro']++;
            $clave = self::grupo($f['curso'], $f['plan'], $f['jornada']);
            $porGrupo[$clave] = ($porGrupo[$clave] ?? 0) + 1;
        }
        arsort($porGrupo);
        $desde = sprintf('%04d-%02d-01', $anio - 1, PanelAdminModel::MES_INICIO_PREINSCRIPCION);
        ?>
        <div class="card" id="inscritos">
            <div class="encabezado">
                <h2>🧑‍🎓 Inscritos para <?= $anio ?></h2>
                <form method="GET" action="panel_admin.php#inscritos">
                    <input type="hidden" name="anio" value="<?= (int)$d['anioIngresos'] ?>">
                    <input type="hidden" name="cohorte" value="<?= (int)$d['cohorte'] ?>">
                    <label for="ins">Año</label>
                    <select id="ins" name="inscritos" onchange="this.form.submit()">
                        <?php for ($a = $d['anioActual'] + 1; $a >= $d['anioActual'] - 2; $a--): ?>
                            <option value="<?= $a ?>" <?= $a === $anio ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>
            <p class="desc">
                Cuenta a cada estudiante que pagó la mensualidad de <b>enero o febrero</b> (o con "<?= $anio ?>" en el detalle del recibo),
                cobrada desde el <?= self::f($desde) ?> hasta febrero de <?= $anio ?>, sin importar el monto.
            </p>
            <div class="tiles">
                <div class="tile est-ok"><div class="valor"><?= count($lista) ?></div><div class="etq">Total inscritos <?= $anio ?></div></div>
                <div class="tile est-hoy"><div class="valor"><?= $nuevos ?></div><div class="etq">Nuevos (carné registrado desde <?= self::f($desde) ?>)</div></div>
                <div class="tile est-hoy"><div class="valor"><?= count($lista) - $nuevos ?></div><div class="etq">Continúan (carné anterior)</div></div>
                <div class="tile <?= $retirados ? 'est-mal' : 'est-hoy' ?>"><div class="valor"><?= $retirados ?></div><div class="etq">Ya registrados como retirados</div></div>
            </div>
            <div class="dos-col">
                <div>
                    <h3>Por monto de la mensualidad</h3>
                    <table>
                        <thead><tr><th>Mensualidad</th><th class="num">Estudiantes</th><th class="num">%</th></tr></thead>
                        <tbody>
                            <?php foreach ($porMonto as $m => $n): ?>
                                <tr><td><?= $m === 'otro' ? 'Otro monto' : 'Q ' . $m ?></td><td class="num"><?= $n ?></td><td class="num"><?= self::pct($n, count($lista)) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h3>Por curso · día · jornada</h3>
                    <table>
                        <thead><tr><th>Grupo</th><th class="num">Estudiantes</th></tr></thead>
                        <tbody>
                            <?php foreach ($porGrupo as $g => $n): ?>
                                <tr><td><?= $h($g) ?></td><td class="num"><?= $n ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (!$porGrupo): ?><tr><td colspan="2" class="vacio">Sin inscritos todavía</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if ($lista): ?>
                <details>
                    <summary>Ver listado (<?= count($lista) ?>)</summary>
                    <div class="tabla-scroll alto" style="margin-top:8px">
                        <table>
                            <thead><tr><th>Carné</th><th>Nombre</th><th>Grupo</th><th>Primer pago</th><th class="num">Mensualidad</th><th>Tipo</th></tr></thead>
                            <tbody>
                                <?php foreach ($lista as $f): ?>
                                    <tr>
                                        <td><a class="ir" href="estudiantespfs.php?action=ficha&amp;carnet=<?= (int)$f['carne'] ?>"><?= $h($f['carne']) ?></a></td>
                                        <td><?= $h(trim(($f['nombre'] ?? '') . ' ' . ($f['apellidos'] ?? ''))) ?><?= !empty($f['fecha_retiro']) ? ' <span class="mal">(retirado)</span>' : '' ?></td>
                                        <td><?= $h(self::grupo($f['curso'], $f['plan'], $f['jornada'])) ?></td>
                                        <td><?= self::f($f['primer_pago']) ?></td>
                                        <td class="num"><?= self::q((float)$f['monto']) ?></td>
                                        <td><?= $f['nuevo'] ? 'Nuevo' : 'Continúa' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function seccionDesercion(array $d, callable $h, callable $qs): void {
        $des = $d['desercion'];
        $c = $d['cohorte'];
        $ins = $des['inscritos'];
        $ret = count($des['retirados']);
        $pos = count($des['posibles']);
        ?>
        <div class="card" id="desercion">
            <div class="encabezado">
                <h2>📉 Deserción — cohorte <?= $c ?></h2>
                <form method="GET" action="panel_admin.php#desercion">
                    <input type="hidden" name="anio" value="<?= (int)$d['anioIngresos'] ?>">
                    <input type="hidden" name="inscritos" value="<?= (int)$d['anioInscritos'] ?>">
                    <label for="coh">Cohorte</label>
                    <select id="coh" name="cohorte" onchange="this.form.submit()">
                        <?php for ($a = $d['anioActual'] + 1; $a >= $d['anioActual'] - 3; $a--): ?>
                            <option value="<?= $a ?>" <?= $a === $c ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>
            <p class="desc">
                Cohorte = año en que el estudiante empezó (año del carné; quien se inscribió desde septiembre y pagó enero/febrero del año siguiente cuenta en la cohorte siguiente).
                <b>Retirado</b> = registrado con el botón "Registrar retiro" de la ficha.
                <b>Posible deserción</b> = no ha pagado mensualidad en <?= PanelAdminModel::MESES_SIN_PAGO ?> meses o más (contando desde su último pago, su inscripción o el 1 de enero de la cohorte, lo que sea más reciente).
                <?php if ($des['evaluado_al'] < date('Y-m-d')): ?>Como la cohorte ya terminó, se evalúa al <?= self::f($des['evaluado_al']) ?> (quien pagó hasta el final no cuenta como deserción).<?php endif; ?>
                Revisa la lista: si alguien ya terminó su curso o se graduó también aparecerá; si en verdad se retiró, regístralo desde su ficha.
            </p>
            <div class="tiles">
                <div class="tile est-hoy"><div class="valor"><?= $ins ?></div><div class="etq">Inscritos en la cohorte</div></div>
                <div class="tile <?= $ret ? 'est-mal' : 'est-ok' ?>"><div class="valor"><?= $ret ?> · <?= self::pct($ret, $ins) ?></div><div class="etq">Retirados (registrados)</div></div>
                <div class="tile <?= $pos ? 'est-mal' : 'est-ok' ?>"><div class="valor"><?= $pos ?> · <?= self::pct($pos, $ins) ?></div><div class="etq">Posible deserción (<?= PanelAdminModel::MESES_SIN_PAGO ?>+ meses sin pagar)</div></div>
                <div class="tile <?= $ret + $pos ? 'est-mal' : 'est-ok' ?>"><div class="valor"><?= $ret + $pos ?> · <?= self::pct($ret + $pos, $ins) ?></div><div class="etq">Deserción total (retirados + posibles)</div></div>
                <div class="tile est-ok"><div class="valor"><?= $des['activos'] ?> · <?= self::pct($des['activos'], $ins) ?></div><div class="etq">Siguen pagando</div></div>
            </div>

            <h3>Posible deserción (<?= $pos ?>)</h3>
            <?php if (!$des['posibles']): ?>
                <p class="sin-datos">Nadie con <?= PanelAdminModel::MESES_SIN_PAGO ?> meses o más sin pagar en esta cohorte.</p>
            <?php else: ?>
                <div class="tabla-scroll alto">
                    <table>
                        <thead><tr><th>Carné</th><th>Nombre</th><th>Grupo</th><th>Teléfono</th><th>Último pago</th><th class="num">Meses</th><th>Detalle del último pago</th></tr></thead>
                        <tbody>
                            <?php foreach ($des['posibles'] as $e): ?>
                                <tr>
                                    <td><a class="ir" href="estudiantespfs.php?action=ficha&amp;carnet=<?= (int)$e['idestudiante'] ?>"><?= (int)$e['idestudiante'] ?></a></td>
                                    <td><?= $h(trim($e['nombre'] . ' ' . $e['apellidos'])) ?></td>
                                    <td><?= $h(self::grupo($e['curso'], $e['plan'], $e['jornada'])) ?></td>
                                    <td><?= $h($e['telefonomovil']) ?></td>
                                    <td><?= $e['ultimo_pago'] ? self::f($e['ultimo_pago']) : '<span class="mal">Nunca pagó</span>' ?></td>
                                    <td class="num"><?= $e['meses_sin_pago'] ?? '—' ?></td>
                                    <td><?= $h($e['ultimo_detalle'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <h3>Retirados registrados (<?= $ret ?>)</h3>
            <?php if (!$des['retirados']): ?>
                <p class="sin-datos">Todavía no hay retiros registrados en esta cohorte. Se registran desde la ficha del estudiante con "Registrar retiro".</p>
            <?php else: ?>
                <div class="tabla-scroll">
                    <table>
                        <thead><tr><th>Carné</th><th>Nombre</th><th>Grupo</th><th>Fecha de retiro</th><th>Motivo</th><th>Registró</th></tr></thead>
                        <tbody>
                            <?php foreach ($des['retirados'] as $e): ?>
                                <tr>
                                    <td><a class="ir" href="estudiantespfs.php?action=ficha&amp;carnet=<?= (int)$e['idestudiante'] ?>"><?= (int)$e['idestudiante'] ?></a></td>
                                    <td><?= $h(trim($e['nombre'] . ' ' . $e['apellidos'])) ?></td>
                                    <td><?= $h(self::grupo($e['curso'], $e['plan'], $e['jornada'])) ?></td>
                                    <td><?= self::f($e['fecha_retiro']) ?></td>
                                    <td><?= $h($e['motivo_retiro']) ?></td>
                                    <td><?= $h($e['retirado_por']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
?>
