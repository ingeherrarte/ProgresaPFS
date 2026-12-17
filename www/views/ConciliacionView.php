<?php
require_once __DIR__ . "/../helpers/Auth.php";
require_once __DIR__ . "/../models/DepositosModel.php";
require_once __DIR__ . "/../helpers/Tema.php";

class ConciliacionView {

    private static function estilos(): void {
        ?>
        <style>
            <?php Tema::tokensBase(); ?>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: Arial, sans-serif; background: var(--bg-pagina); padding: 24px; color: var(--texto); }
            .barra {
                display: flex; justify-content: space-between; align-items: center;
                max-width: 1100px; margin: 0 auto 16px;
            }
            .barra .usuario { font-size: 13px; color: var(--texto-muted); }
            .barra a { color: var(--acento); text-decoration: none; font-size: 13px; font-weight: bold; margin-left: 16px; }
            <?php Tema::estiloBoton(); ?>
            h1 { font-size: 22px; margin-bottom: 20px; color: var(--acento); text-align: center; }
            h2 { font-size: 15px; color: var(--acento); margin: 0 0 12px; }
            .card {
                background: var(--bg-tarjeta); max-width: 1100px; margin: 0 auto 24px;
                border-radius: 6px; padding: 24px 28px; box-shadow: 0 1px 4px var(--sombra-tarjeta);
            }
            label { display: block; font-size: 13px; font-weight: bold; color: var(--texto); margin-bottom: 5px; }
            input, select {
                width: 100%; padding: 10px; font-size: 14px;
                border: 1px solid var(--borde-input); border-radius: 4px; margin-bottom: 14px;
                background: var(--bg-tarjeta); color: var(--texto);
            }
            input:focus, select:focus { outline: none; border-color: var(--acento); }
            .fila { display: flex; gap: 14px; flex-wrap: wrap; }
            .campo { flex: 1; min-width: 180px; }
            button {
                padding: 11px 18px; font-size: 14px; font-weight: bold;
                background: var(--acento); color: #fff; border: none; border-radius: 4px; cursor: pointer;
            }
            button:hover { background: #283593; }
            button.chico { padding: 6px 12px; font-size: 12.5px; }
            button.peligro { background: #b71c1c; }
            button.peligro:hover { background: #8e1515; }
            tr.fila-excluida td { background: var(--fila-falta-bg); text-decoration: line-through; opacity: .7; }
            .resumen-recibo { background: var(--fila-alterna); border-radius: 6px; padding: 14px 18px; margin-bottom: 18px; font-size: 13px; }
            .resumen-recibo div { margin-bottom: 4px; }
            .errores {
                background: #ffebee; border: 1px solid #e57373; color: #b71c1c;
                padding: 10px 14px; border-radius: 4px; margin-bottom: 18px; font-size: 13px;
            }
            .exito {
                background: #e8f5e9; border: 1px solid #81c784; color: #2e7d32;
                padding: 10px 14px; border-radius: 4px; margin-bottom: 18px; font-size: 13px;
            }
            .aviso-pendiente {
                background: #fff8e1; border: 1px solid #ffca28; color: #8d6e00;
                padding: 14px 20px; font-size: 13.5px;
            }
            .aviso-pendiente a { color: var(--acento); font-weight: bold; text-decoration: none; }
            .tabla-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            table { border-collapse: collapse; width: 100%; font-size: 13px; }
            th, td { border: 1px solid var(--tabla-borde); padding: 8px 10px; text-align: left; }
            th { background: var(--tabla-header-bg); color: var(--tabla-header-texto); white-space: nowrap; }
            td { color: var(--texto); }
            td.num { text-align: right; font-family: 'Courier New', monospace; }
            .sin-datos { color: var(--sin-datos); font-style: italic; padding: 12px 0; }
            .pill {
                display: inline-block; padding: 3px 10px; border-radius: 999px;
                font-size: 11.5px; font-weight: bold;
            }
            .pill.ok { background: var(--estado-ok-bg); color: var(--estado-ok-texto); }
            .pill.falta { background: var(--estado-falta-bg); color: var(--estado-falta-texto); }
            .pill.propio { background: var(--estado-propio-bg); color: var(--estado-propio-texto); }
            .viz-tooltip {
                position: fixed; display: none; pointer-events: none; z-index: 50;
                background: #0b0b0b; color: #fff; font-size: 12px; line-height: 1.5;
                padding: 8px 10px; border-radius: 5px; max-width: 240px;
                box-shadow: 0 2px 10px rgba(0,0,0,.25);
            }
            .tabla-toggle {
                font-size: 12.5px; color: var(--acento); font-weight: bold; cursor: pointer;
                background: none; border: none; padding: 0; margin-top: 10px; text-decoration: underline;
            }
            table.datos { border-collapse: collapse; width: 100%; font-size: 12.5px; }
            table.datos th, table.datos td { border: 1px solid var(--tabla-borde); padding: 6px 9px; text-align: left; }
            table.datos th { background: var(--tabla-header-bg); color: var(--tabla-header-texto); }
            table.datos td.num { text-align: right; font-variant-numeric: tabular-nums; }
            tr.fila-ok td { background: var(--fila-ok-bg); }
            tr.fila-falta td { background: var(--fila-falta-bg); }
            tr.fila-propio td { background: var(--fila-propio-bg); }
            .numeros { font-size: 11.5px; color: var(--sin-datos); margin-top: 2px; }
            .progreso-archivos { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
            .chip-archivo {
                padding: 6px 14px; border-radius: 6px; font-size: 13px; font-weight: bold;
                border: 1px solid var(--borde-input); color: var(--texto-muted);
            }
            .chip-archivo.hecho { background: var(--estado-ok-bg); color: var(--estado-ok-texto); border-color: var(--estado-ok-borde); }
            .chip-archivo.actual { background: var(--acento); color: #fff; border-color: var(--acento); }
            .tabs-bar { display: flex; gap: 6px; border-bottom: 2px solid var(--tabla-borde); margin-bottom: 14px; }
            .tab-btn {
                background: none; border: none; padding: 9px 16px; font-size: 13px; font-weight: bold;
                color: var(--texto-muted); cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px;
            }
            .tab-btn.activo { color: var(--acento); border-bottom-color: var(--acento); }
            .accesos-conciliacion {
                display: flex; gap: 12px; flex-wrap: wrap; max-width: 1100px; margin: 0 auto 18px;
            }
            .acceso-mini {
                background: var(--fila-alterna); border-radius: 8px; padding: 12px 18px; text-align: center;
                text-decoration: none; transition: transform .15s; min-width: 140px;
            }
            .acceso-mini:hover { transform: translateY(-2px); }
            .acceso-mini .icono { font-size: 20px; margin-bottom: 4px; }
            .acceso-mini .titulo { font-size: 12.5px; font-weight: bold; color: var(--acento); }
            /* Gráficas de Movimientos del banco, con los colores de marca
               de cada banco — BANTRAB: cian, amarillo, fucsia/magenta, gris;
               BANRURAL: verde, naranja. Todos los pares pasan
               validate_palette.js (CVD, visión normal y banda de claridad) en
               claro y en oscuro.
               - Pestaña de un banco (tonos vivos de marca): BANTRAB créditos
                 cian / débitos fucsia-magenta; BANRURAL créditos verde /
                 débitos naranja.
               - "Todos": los mismos colores — gráfica de créditos BANTRAB
                 cian vs. BANRURAL verde; de débitos BANTRAB fucsia vs.
                 BANRURAL naranja (ambos pares también pasan).
               - --viz-credito/--viz-debito (azul/rojo): solo para una cuenta
                 que no sea BANTRAB ni BANRURAL. */
            :root {
                --viz-credito: #257de0; --viz-debito: #ec4647;
                --viz-bantrab-credito: #00a0e3; --viz-bantrab-debito: #e6007e;
                --viz-banrural-credito: #008a3e; --viz-banrural-debito: #f7941d;
            }
            @media (prefers-color-scheme: dark) {
                :root:not([data-theme="light"]) {
                    --viz-credito: #338ced; --viz-debito: #eb6263;
                    --viz-bantrab-credito: #00a0e3; --viz-bantrab-debito: #e6007e;
                    --viz-banrural-credito: #007a36; --viz-banrural-debito: #e4801c;
                }
            }
            :root[data-theme="dark"] {
                --viz-credito: #338ced; --viz-debito: #eb6263;
                --viz-bantrab-credito: #00a0e3; --viz-bantrab-debito: #e6007e;
                --viz-banrural-credito: #007a36; --viz-banrural-debito: #e4801c;
            }
            .viz-tooltip { white-space: pre-line; max-width: 280px; }
            :root { --viz-neto-pos: #2e7d32; --viz-neto-neg: #c62828; }
            @media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) { --viz-neto-pos: #81c995; --viz-neto-neg: #f28b82; } }
            :root[data-theme="dark"] { --viz-neto-pos: #81c995; --viz-neto-neg: #f28b82; }
            .viz-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: 10px 0 14px; }
            .viz-kpi { background: var(--fila-alterna); border-radius: 8px; padding: 12px 16px; }
            .viz-kpi .etq { font-size: 12px; color: var(--texto-muted); margin-bottom: 4px; }
            .viz-kpi .val { font-size: 20px; font-weight: 600; color: var(--texto); font-variant-numeric: tabular-nums; }
            /* Menos de 768px: la gráfica conserva su ancho y se desplaza
               horizontalmente en vez de encogerse hasta no leerse. */
            .viz-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            @media (max-width: 767px) { .viz-scroll svg { min-width: 680px; } }
            .viz-acciones { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; }
            .viz-leyenda { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--texto-muted); margin: 4px 0 6px; }
            .viz-leyenda .muestra { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 5px; vertical-align: -1px; }
        </style>
        <?php
    }

    // Convierte índice 0-based a letra tipo hoja de cálculo (0->A, 25->Z, 26->AA...).
    private static function columnaLetra(int $indice): string {
        $letra = '';
        $n = $indice + 1;
        while ($n > 0) {
            $resto = ($n - 1) % 26;
            $letra = chr(65 + $resto) . $letra;
            $n = intdiv($n - 1, 26);
        }
        return $letra;
    }

    // Filtro "Línea del banco a usar" de Recibos pendientes. Un recibo puede
    // tener dos códigos (ej. 'una coincide'): por eso el filtro busca por
    // palabra y no por valor exacto.
    private const ESTADOS_LINEA = [
        'una' => '✓ Una línea — lista para verificar',
        'varias' => '⚠ Varias candidatas — elegir una',
        'compartida' => '⚠ Línea compartida con otro recibo',
        'coincide' => '✔ Coincide con la boleta',
        'sin_linea' => '✗ No hay línea en el banco con ese monto',
        'falta_importar' => '✗ Falta importar',
        'fecha_invalida' => '✗ Fecha de depósito posterior al recibo',
    ];

    // Estado de cada crédito en "Líneas del estado de cuenta":
    // código => [texto, clase de la pill, ¿explicada?]. "deposito" (2026-12-15)
    // es un depósito de efectivo/cheques registrado en Depósitos: su
    // referencia es el No. de boleta (ver lineasEstadoCuenta en el modelo).
    private const ESTADOS_LINEA_BANCO = [
        'marcada' => ['✓ Marcada (recibo)', 'ok', true],
        'deposito' => ['✓ Depósito (boleta)', 'ok', true],
        'deposito_distinto' => ['⚠ Boleta con monto distinto', 'falta', false],
        'parcial' => ['⟳ Parcial', 'falta', false],
        'sin_marcar' => ['✗ Sin marcar', 'falta', false],
        'excluida' => ['⊘ Excluida', 'propio', true],
    ];

    private static function estadoLineaBanco(array $l): string {
        if ((int)$l['conciliado'] === 1) {
            return 'marcada';
        }
        if (!empty($l['vinculos_manuales'])) {
            return 'parcial';
        }
        if ((int)($l['excluido'] ?? 0) === 1) {
            return 'excluida';
        }
        if ($l['boleta'] !== null) {
            return abs((float)$l['boleta_monto'] - (float)$l['monto']) < 0.005 ? 'deposito' : 'deposito_distinto';
        }
        return 'sin_marcar';
    }

    private static function estadoLinea(array $r): string {
        if (!empty($r['fecha_invalida'])) {
            return 'fecha_invalida';
        }
        $candidatos = $r['candidatos'];
        if (empty($candidatos)) {
            return !empty($r['importado']) ? 'sin_linea' : 'falta_importar';
        }
        $compartida = !empty(array_filter($candidatos, fn($c) => !empty($c['compartida_con'])));
        $codigos = [count($candidatos) === 1 && !$compartida ? 'una' : 'varias'];
        if ($compartida) {
            $codigos[] = 'compartida';
        }
        $boleta = ltrim((string)$r['nodeposito'], '0');
        foreach ($candidatos as $c) {
            if ($boleta !== '' && ltrim((string)$c['referencia'], '0') === $boleta) {
                $codigos[] = 'coincide';
                break;
            }
        }
        return implode(' ', $codigos);
    }

    // Ajustes de DataTables a los colores del tema (claro/oscuro): la hoja
    // de la librería trae los suyos y en modo oscuro no se leen.
    private static function estilosDataTables(): void {
        ?>
        <style>
            div.dt-container { font-size: 13px; color: inherit; }
            #lugarMostrarPendientes select, #lugarBuscarPendientes input { width: 100%; box-sizing: border-box; }
            div.dt-container .dt-search input,
            div.dt-container .dt-length select { background: var(--input-bg, transparent); color: inherit; border: 1px solid var(--tabla-borde); border-radius: 4px; padding: 4px 6px; width: auto; margin: 0 4px; }
            div.dt-container .dt-paging .dt-paging-button { color: inherit !important; border-radius: 4px; }
            div.dt-container .dt-paging .dt-paging-button.current,
            div.dt-container .dt-paging .dt-paging-button.current:hover { background: var(--tabla-header-bg) !important; color: var(--tabla-header-texto) !important; border: 1px solid var(--tabla-borde) !important; }
            div.dt-container .dt-paging .dt-paging-button:hover { background: var(--tabla-borde) !important; color: inherit !important; border-color: var(--tabla-borde) !important; }
            div.dt-container .dt-info, div.dt-container .dt-length, div.dt-container .dt-search { color: inherit; }
            table.dataTable { border-collapse: collapse !important; }
            table.dataTable > thead > tr > th, table.dataTable > tbody > tr > td { border: 1px solid var(--tabla-borde); padding: 8px 10px; }
            table.dataTable > tbody > tr { background: transparent; }
            table.dataTable > tbody > tr.fila-ok > td { background: var(--fila-ok-bg); }
            table.dataTable > tbody > tr.fila-falta > td { background: var(--fila-falta-bg); }
            table.dataTable td.num, table.dataTable th.dt-type-numeric, table.dataTable td.dt-type-numeric { text-align: right; }
            table.dataTable th.dt-type-date, table.dataTable td.dt-type-date { text-align: left; }
            .filtros-pendientes select { min-width: 180px; }
            #tablaPendientes td.num, #tablaPendientes td:nth-child(2), #tablaPendientes td:nth-child(3) { white-space: nowrap; }
        </style>
        <?php
    }

    private static function barra(): void {
        ?>
        <div class="barra">
            <span class="usuario">Usuario: <b><?= htmlspecialchars(Auth::nombreActual()) ?></b></span>
            <span>
                <a href="inicio.php">Inicio</a>
                <a href="login.php?action=logout">Cerrar sesión</a>
                <?php Tema::boton(); ?>
            </span>
        </div>
        <?php
    }

    public static function mostrarPrincipal(array $pendientes, array $lineas, ?string $mensaje, ?string $error, string $desde, string $hasta, string $desdeSubida, string $hastaSubida, ?array $pendienteMapeo = null, ?string $desdeLineas = null, ?string $hastaLineas = null): void {
        $esAdmin = Auth::esAdministrador();
        $desdeLineas ??= $desdeSubida;
        $hastaLineas ??= $hastaSubida;
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Conciliación de Transferencias — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
            <link rel="stylesheet" href="assets/lib/datatables/dataTables-2.1.8.min.css">
            <?php self::estilosDataTables(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Conciliación de Transferencias</h1>

            <?php if ($pendienteMapeo): ?>
                <div class="card aviso-pendiente">
                    📄 Tienes un archivo de <b><?= htmlspecialchars($pendienteMapeo['banco']) ?></b> a medio mapear
                    (<?= $pendienteMapeo['numero'] ?> de <?= $pendienteMapeo['total'] ?>) — puedes seguir revisando y continuar cuando quieras.
                    <a href="conciliacion.php?action=mapeo" style="margin-left:8px;">Continuar mapeo →</a>
                </div>
            <?php endif; ?>

            <div class="card">
                <?php if ($mensaje): ?><div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="errores">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

                <h2>Subir estados de cuenta (BANRURAL y/o BANTRAB)</h2>
                <form method="POST" action="conciliacion.php?action=subir" enctype="multipart/form-data">
                    <div class="fila">
                        <div class="campo">
                            <label for="archivo">Primer archivo (requerido): CSV, Excel .xlsx, o .xls exportado como tabla HTML (máx. 3 MB)</label>
                            <input type="file" id="archivo" name="archivo"
                                   accept=".csv,text/csv,.xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                   required>
                        </div>
                        <div class="campo" style="max-width:200px;">
                            <label for="cuenta1">¿De qué banco es?</label>
                            <select id="cuenta1" name="cuenta1" required>
                                <?php foreach (DepositosModel::cuentas() as $numeroCuenta => $banco): ?>
                                    <option value="<?= htmlspecialchars($numeroCuenta) ?>" <?= $banco === 'BANRURAL' ? 'selected' : '' ?>><?= htmlspecialchars($banco) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="archivo2">Segundo archivo (opcional): el otro banco — se asume automáticamente, no hace falta indicarlo</label>
                            <input type="file" id="archivo2" name="archivo2"
                                   accept=".csv,text/csv,.xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo" style="max-width:220px;">
                            <label for="desde_subir">Período de los estados de cuenta: desde</label>
                            <input type="date" id="desde_subir" name="desde" value="<?= htmlspecialchars($desdeSubida) ?>">
                        </div>
                        <div class="campo" style="max-width:220px;">
                            <label for="hasta_subir">hasta</label>
                            <input type="date" id="hasta_subir" name="hasta" value="<?= htmlspecialchars($hastaSubida) ?>">
                        </div>
                    </div>
                    <button type="submit">Subir y mapear columnas →</button>
                </form>
                <p style="font-size:12px;color:var(--sin-datos);margin-top:10px;">
                    El sistema detecta el formato real de cada archivo (no la extensión) — funciona con CSV, .xlsx real, y con los ".xls" que en realidad son una tabla HTML (común en exports de banca en línea). Solo el .xls binario real de Excel 97-2003 no se puede leer directo.
                    Las columnas de cada banco ya están precargadas (siempre son las mismas) — la pantalla de mapeo las muestra para que las verifiques, no para elegirlas desde cero.
                </p>
            </div>

            <div class="accesos-conciliacion">
                <a class="acceso-mini" href="conciliacion.php?action=buscarManual">
                    <div class="icono">🔗</div>
                    <div class="titulo">Vincular manualmente</div>
                </a>
                <a class="acceso-mini" href="conciliacion.php?action=movimientos">
                    <div class="icono">🏦</div>
                    <div class="titulo">Movimientos del banco</div>
                </a>
                <a class="acceso-mini" href="conciliacion.php?action=comparativo">
                    <div class="icono">⚖️</div>
                    <div class="titulo">Comparativo Mensual</div>
                </a>
                <a class="acceso-mini" href="conciliacion.php?action=gastos">
                    <div class="icono">💸</div>
                    <div class="titulo">Gastos</div>
                </a>
                <a class="acceso-mini" href="conciliacion.php?action=boletasRepetidas">
                    <div class="icono">🔁</div>
                    <div class="titulo">Boletas repetidas</div>
                </a>
                <a class="acceso-mini" href="cuadre_depositos.php">
                    <div class="icono">🧮</div>
                    <div class="titulo">Cuadre de Depósitos</div>
                </a>
                <?php if ($esAdmin): ?>
                    <a class="acceso-mini" href="conciliacion.php?action=reporte">
                        <div class="icono">📈</div>
                        <div class="titulo">Reporte de verificados</div>
                    </a>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Recibos pendientes de verificar</h2>
                <p style="font-size:12px;color:var(--sin-datos);margin:-4px 0 12px;">
                    "Vincular manualmente" (arriba) es para cuando el cruce automático no aplica: una transferencia de un período muy anterior, un depósito que cubre varios recibos a la vez (ej. una empresa paga por 2 estudiantes con la misma transferencia), o un pago que llegó por medio de un tercero días después (ej. el estudiante depositó a Grupoexxa y Grupoexxa transfirió al centro).
                </p>
                <form method="GET" action="conciliacion.php" style="margin-bottom:16px;">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo" style="max-width:200px;">
                            <label for="desde">Revisar desde</label>
                            <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde) ?>" min="<?= ConciliacionModel::INICIO_CONCILIACION ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:200px;">
                            <label for="hasta">hasta</label>
                            <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <?php // Conserva el rango de "Líneas del estado de cuenta". ?>
                            <?php if (isset($_GET['ldesde'])): ?><input type="hidden" name="ldesde" value="<?= htmlspecialchars($desdeLineas) ?>"><?php endif; ?>
                            <?php if (isset($_GET['lhasta'])): ?><input type="hidden" name="lhasta" value="<?= htmlspecialchars($hastaLineas) ?>"><?php endif; ?>
                            <button type="submit">Filtrar</button>
                        </div>
                        <?php // Aquí se mueve el selector "Mostrar N recibos" de la DataTable (ver script). ?>
                        <div class="campo" id="lugarMostrarPendientes" style="max-width:140px;" hidden>
                            <label for="mostrarPendientes">Mostrar recibos</label>
                        </div>
                    </div>
                </form>
                <?php if (empty($pendientes)): ?>
                    <p class="sin-datos">No hay recibos pagados por depósito/transferencia pendientes de verificar.</p>
                <?php else: ?>
                    <?php
                    // Conteos para los filtros (sobre todo el período, no solo la página visible).
                    $conteoCuenta = [];
                    $conteoLinea = [];
                    foreach ($pendientes as &$p) {
                        $p['filtro_cuenta'] = $p['cuenta_destino'] ? (DepositosModel::bancoDeCuenta($p['cuenta_destino']) ?? $p['cuenta_destino']) : 'sin_dato';
                        $p['filtro_linea'] = self::estadoLinea($p);
                        $conteoCuenta[$p['filtro_cuenta']] = ($conteoCuenta[$p['filtro_cuenta']] ?? 0) + 1;
                        foreach (explode(' ', $p['filtro_linea']) as $codigo) {
                            $conteoLinea[$codigo] = ($conteoLinea[$codigo] ?? 0) + 1;
                        }
                    }
                    unset($p);
                    ?>
                    <div class="fila filtros-pendientes" style="align-items:flex-end;margin-bottom:8px;">
                        <div class="campo" style="max-width:220px;">
                            <label for="filtroCuenta">Cuenta destino</label>
                            <select id="filtroCuenta" style="margin-bottom:0;">
                                <option value="">Todas (<?= count($pendientes) ?>)</option>
                                <?php foreach (DepositosModel::cuentas() as $banco): ?>
                                    <option value="<?= htmlspecialchars($banco) ?>"><?= htmlspecialchars($banco) ?> (<?= $conteoCuenta[$banco] ?? 0 ?>)</option>
                                <?php endforeach; ?>
                                <option value="sin_dato">(sin dato) (<?= $conteoCuenta['sin_dato'] ?? 0 ?>)</option>
                            </select>
                        </div>
                        <div class="campo" style="max-width:320px;">
                            <label for="filtroLinea">Línea del banco a usar</label>
                            <select id="filtroLinea" style="margin-bottom:0;">
                                <option value="">Todas (<?= count($pendientes) ?>)</option>
                                <?php foreach (self::ESTADOS_LINEA as $codigo => $texto): ?>
                                    <option value="<?= $codigo ?>"><?= $texto ?> (<?= $conteoLinea[$codigo] ?? 0 ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php // Aquí se mueve el cuadro "Buscar" de la DataTable (ver script). ?>
                        <div class="campo" id="lugarBuscarPendientes" style="max-width:260px;" hidden>
                            <label for="buscarPendientes">Buscar</label>
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="button" class="chico" id="limpiarFiltrosPendientes">Limpiar filtros</button>
                        </div>
                    </div>
                    <div class="tabla-scroll">
                    <table id="tablaPendientes" class="display">
                        <thead>
                            <tr>
                                <th>Recibo</th>
                                <th>Fecha recibo</th>
                                <th>Fecha depósito</th>
                                <th>Monto</th>
                                <th>Cuenta destino</th>
                                <th>Línea del banco a usar</th>
                                <th>Acción</th>
                                <th>filtro_cuenta</th>
                                <th>filtro_linea</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendientes as $r): ?>
                                <?php $candidatos = $r['candidatos']; ?>
                                <?php $fechaInvalida = !empty($r['fecha_invalida']); ?>
                                <tr class="<?= !empty($candidatos) ? 'fila-ok' : 'fila-falta' ?>">
                                    <td data-order="<?= (int)$r['numero'] ?>">
                                        <a href="recibospfs.php?action=ver&amp;numero=<?= (int)$r['numero'] ?>" target="_blank" rel="noopener" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$r['numero'] ?></a>
                                        <div class="numeros">carné <?= htmlspecialchars($r['carne']) ?></div>
                                    </td>
                                    <td data-order="<?= htmlspecialchars($r['fecha_recibo']) ?>"><?= date('d/m/Y', strtotime($r['fecha_recibo'])) ?></td>
                                    <td data-order="<?= htmlspecialchars($r['fecha']) ?>"<?= $fechaInvalida ? ' style="color:#c0392b;font-weight:bold;"' : '' ?>><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                                    <td class="num" data-order="<?= (float)$r['monto'] ?>">Q <?= number_format($r['monto'], 2) ?></td>
                                    <td>
                                        <?php if ($r['cuenta_destino']): ?>
                                            <?= htmlspecialchars(DepositosModel::bancoDeCuenta($r['cuenta_destino']) ?? $r['cuenta_destino']) ?>
                                        <?php else: ?>
                                            <span style="color:var(--sin-datos);">(sin dato)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($fechaInvalida): ?>
                                            <span class="pill falta" title="Un recibo no puede pagarse con un depósito posterior a su emisión">✗ Fecha de depósito posterior al recibo</span>
                                            <div class="numeros">Corrige la fecha de depósito del recibo para poder conciliarlo.</div>
                                        <?php elseif (empty($candidatos)): ?>
                                            <?php if (!empty($r['reservadas'])): ?>
                                                <span class="pill falta" title="La única línea del banco con este monto tiene como referencia la boleta de otro recibo pendiente, así que se le dejó a ese recibo. Revisa en la imagen la cuenta destino y el No. de boleta de este recibo (ej. se marcó BANRURAL y era BANTRAB) y corrígelo; si es otra transferencia, búscala con la vinculación manual.">✗ La línea con ese monto es de otro recibo</span>
                                                <?php foreach ($r['reservadas'] as $res): ?>
                                                    <div class="numeros">ref <?= htmlspecialchars((string)$res['referencia']) ?> coincide con la boleta del recibo #<?= (int)$res['recibo'] ?> — boleta de este recibo: <?= htmlspecialchars((string)$r['nodeposito']) ?>. Revisa en la imagen si la cuenta destino es correcta.</div>
                                                <?php endforeach; ?>
                                            <?php elseif (!empty($r['importado'])): ?>
                                                <span class="pill falta" title="El estado de cuenta ya cubre esta fecha, pero no hay un crédito libre con este monto: puede ser una transferencia que cubre varios recibos, un monto o banco mal digitado, o una línea ya usada por otro recibo. Búscalo con la vinculación manual.">✗ No hay línea en el banco con ese monto</span>
                                            <?php else: ?>
                                                <span class="pill falta" title="El estado de cuenta del banco todavía no llega a esta fecha">✗ Falta importar</span>
                                            <?php endif; ?>
                                        <?php elseif (count($candidatos) === 1): ?>
                                            <?php $c = $candidatos[0]; ?>
                                            <?php if (!empty($c['compartida_con'])): ?>
                                                <span class="pill falta" title="Esta misma línea también es la candidata de otro recibo pendiente y ninguno (o más de uno) tiene su referencia como No. de boleta. Solo puede pagar uno: revisa las imágenes antes de verificar.">⚠ también es candidata del recibo <?= implode(', ', array_map(fn($n) => '#' . $n, $c['compartida_con'])) ?></span>
                                            <?php else: ?>
                                                <span class="pill ok">✓</span>
                                            <?php endif; ?>
                                            <?php if (ltrim((string)$c['referencia'], '0') !== '' && ltrim((string)$c['referencia'], '0') === ltrim((string)$r['nodeposito'], '0')): ?>
                                                <span class="pill ok" title="La referencia del banco es igual al No. de boleta del recibo">✔ coincide con boleta</span>
                                            <?php endif; ?>
                                            <b><?= htmlspecialchars(DepositosModel::bancoDeCuenta($c['cuenta']) ?? $c['cuenta']) ?></b>
                                            · <?= date('d/m/Y', strtotime($c['fecha'])) ?>
                                            <?php if ($c['referencia']): ?>· ref <?= htmlspecialchars($c['referencia']) ?><?php endif; ?>
                                            <?php if ($c['descripcion']): ?>· <?= htmlspecialchars($c['descripcion']) ?><?php endif; ?>
                                            · Q <?= number_format((float)$c['monto'], 2) ?>
                                        <?php else: ?>
                                            <?php
                                            // Si alguna candidata tiene como referencia exacta el No. de
                                            // boleta del recibo, es casi seguro la correcta: se marca y se
                                            // preselecciona (el admin igual puede cambiarla).
                                            $boleta = ltrim((string)$r['nodeposito'], '0');
                                            $idCoincide = null;
                                            foreach ($candidatos as $c) {
                                                if ($boleta !== '' && ltrim((string)$c['referencia'], '0') === $boleta) { $idCoincide = (int)$c['id']; break; }
                                            }
                                            ?>
                                            <span class="pill falta">⚠ <?= count($candidatos) ?> candidatas — elige una</span>
                                            <?php if ($idCoincide): ?><span class="pill ok">✔ una coincide con la boleta</span><?php endif; ?>
                                            <div class="numeros">boleta del recibo: <?= htmlspecialchars((string)$r['nodeposito']) ?></div>
                                            <select name="estado_cuenta_id" form="form_verificar_<?= (int)$r['numero'] ?>" style="margin:4px 0 0;" required>
                                                <option value="" <?= $idCoincide ? '' : 'selected' ?> disabled>-- Elige la línea --</option>
                                                <?php foreach ($candidatos as $c): ?>
                                                    <option value="<?= (int)$c['id'] ?>" <?= $idCoincide === (int)$c['id'] ? 'selected' : '' ?>>
                                                        <?= $idCoincide === (int)$c['id'] ? '✔ COINCIDE CON BOLETA ·' : '' ?>
                                                        <?= htmlspecialchars(DepositosModel::bancoDeCuenta($c['cuenta']) ?? $c['cuenta']) ?>
                                                        · <?= date('d/m/Y', strtotime($c['fecha'])) ?>
                                                        <?= $c['referencia'] ? '· ref ' . htmlspecialchars($c['referencia']) : '' ?>
                                                        <?= $c['descripcion'] ? '· ' . htmlspecialchars($c['descripcion']) : '' ?>
                                                        · Q <?= number_format((float)$c['monto'], 2) ?>
                                                        <?= !empty($c['compartida_con']) ? '· ⚠ también candidata de ' . implode(', ', array_map(fn($n) => '#' . $n, $c['compartida_con'])) : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($candidatos) && $esAdmin): ?>
                                            <?php
                                            $banco = DepositosModel::bancoDeCuenta($candidatos[0]['cuenta']) ?? $candidatos[0]['cuenta'];
                                            $mensajeConfirm = count($candidatos) === 1
                                                ? "¿Confirmas que el recibo #{$r['numero']} (Q " . number_format($r['monto'], 2) . ") corresponde a la línea de $banco del "
                                                    . date('d/m/Y', strtotime($candidatos[0]['fecha'])) . "?"
                                                : "¿Confirmas vincular el recibo #{$r['numero']} (Q " . number_format($r['monto'], 2) . ") con la línea seleccionada en el menú?";
                                            $onsubmit = 'return confirmarVerificar(' . json_encode($mensajeConfirm, JSON_UNESCAPED_UNICODE) . ');';
                                            ?>
                                            <form id="form_verificar_<?= (int)$r['numero'] ?>" method="POST" action="conciliacion.php?action=verificar" onsubmit="<?= htmlspecialchars($onsubmit) ?>">
                                                <input type="hidden" name="numero_recibo" value="<?= (int)$r['numero'] ?>">
                                                <?php if (count($candidatos) === 1): ?>
                                                    <input type="hidden" name="estado_cuenta_id" value="<?= (int)$candidatos[0]['id'] ?>">
                                                <?php endif; ?>
                                                <input type="hidden" name="desde" value="<?= htmlspecialchars($desde) ?>">
                                                <input type="hidden" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
                                                <button type="submit" class="chico">Verificar</button>
                                            </form>
                                        <?php elseif (!empty($candidatos)): ?>
                                            <span class="pill falta">Requiere admin</span>
                                        <?php elseif (($fechaInvalida || !empty($r['reservadas'])) && $esAdmin): ?>
                                            <a href="admin.php?action=editar_recibo&amp;numero=<?= (int)$r['numero'] ?>" target="_blank" rel="noopener" style="color:var(--acento);font-weight:bold;">Corregir recibo</a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['filtro_cuenta']) ?></td>
                                    <td><?= htmlspecialchars($r['filtro_linea']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card" id="lineas">
                <h2>
                    Líneas del estado de cuenta (<?= count($lineas) ?>)
                    <span class="numeros" style="display:inline;">— <?= date('d/m/Y', strtotime($desdeLineas)) ?> al <?= date('d/m/Y', strtotime($hastaLineas)) ?></span>
                </h2>
                <form method="GET" action="conciliacion.php#lineas" style="margin-bottom:12px;">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo" style="max-width:200px;">
                            <label for="ldesde">Fecha desde</label>
                            <input type="date" id="ldesde" name="ldesde" value="<?= htmlspecialchars($desdeLineas) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:200px;">
                            <label for="lhasta">hasta</label>
                            <input type="date" id="lhasta" name="lhasta" value="<?= htmlspecialchars($hastaLineas) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <?php // Conserva el rango de "Recibos pendientes". ?>
                            <?php if (isset($_GET['desde'])): ?><input type="hidden" name="desde" value="<?= htmlspecialchars($desde) ?>"><?php endif; ?>
                            <?php if (isset($_GET['hasta'])): ?><input type="hidden" name="hasta" value="<?= htmlspecialchars($hasta) ?>"><?php endif; ?>
                            <button type="submit">Filtrar</button>
                        </div>
                        <?php // Aquí se mueve el selector "Mostrar N líneas" de la DataTable (ver script). ?>
                        <div class="campo" id="lugarMostrarLineas" style="max-width:140px;" hidden>
                            <label for="mostrarLineas">Mostrar líneas</label>
                        </div>
                    </div>
                </form>
                <?php if (empty($lineas)): ?>
                    <p class="sin-datos">No hay líneas importadas en este período. Sube el estado de cuenta de cada banco arriba (BANRURAL y BANTRAB se mapean por separado, pero puedes subir los dos juntos).</p>
                <?php else: ?>
                    <?php
                    $conteoBanco = [];
                    $conteoEstado = [];
                    $montoEstado = [];
                    foreach ($lineas as &$l) {
                        $l['filtro_banco'] = DepositosModel::bancoDeCuenta($l['cuenta']) ?? $l['cuenta'];
                        $l['filtro_estado'] = self::estadoLineaBanco($l);
                        $conteoBanco[$l['filtro_banco']] = ($conteoBanco[$l['filtro_banco']] ?? 0) + 1;
                        $conteoEstado[$l['filtro_estado']] = ($conteoEstado[$l['filtro_estado']] ?? 0) + 1;
                        $montoEstado[$l['filtro_estado']] = ($montoEstado[$l['filtro_estado']] ?? 0) + (float)$l['monto'];
                    }
                    unset($l);
                    $bancos = array_values(DepositosModel::cuentas());
                    foreach (array_keys($conteoBanco) as $b) {
                        if (!in_array($b, $bancos, true)) $bancos[] = $b;
                    }
                    ?>
                    <p style="font-size:12.5px;color:var(--texto-muted);margin-bottom:12px;">
                        <?php foreach (self::ESTADOS_LINEA_BANCO as $codigo => [$texto]): ?>
                            <?php if (!empty($conteoEstado[$codigo])): ?>
                                <?= $texto ?>: <b><?= $conteoEstado[$codigo] ?></b> (Q <?= number_format($montoEstado[$codigo], 2) ?>) ·
                            <?php endif; ?>
                        <?php endforeach; ?>
                        total de créditos: Q <?= number_format(array_sum($montoEstado), 2) ?>
                    </p>
                    <div class="fila" style="align-items:flex-end;margin-bottom:8px;">
                        <div class="campo" style="max-width:180px;">
                            <label for="filtroBancoLinea">Banco</label>
                            <select id="filtroBancoLinea" style="margin-bottom:0;">
                                <option value="">Todos (<?= count($lineas) ?>)</option>
                                <?php foreach ($bancos as $b): ?>
                                    <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?> (<?= $conteoBanco[$b] ?? 0 ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo" style="max-width:240px;">
                            <label for="filtroEstadoLinea">Estado</label>
                            <select id="filtroEstadoLinea" style="margin-bottom:0;">
                                <option value="">Todos (<?= count($lineas) ?>)</option>
                                <?php foreach (self::ESTADOS_LINEA_BANCO as $codigo => [$texto]): ?>
                                    <option value="<?= $codigo ?>"><?= $texto ?> (<?= $conteoEstado[$codigo] ?? 0 ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo" style="max-width:130px;">
                            <label for="filtroMontoLinea">Monto</label>
                            <input type="text" id="filtroMontoLinea" inputmode="decimal" placeholder="575.00" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:170px;">
                            <label for="filtroRefLinea">Referencia</label>
                            <input type="text" id="filtroRefLinea" placeholder="No. de boleta/ref." style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:170px;">
                            <label for="filtroReciboLinea">Recibo / boleta</label>
                            <input type="text" id="filtroReciboLinea" placeholder="No. recibo, carné…" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="button" class="chico" id="limpiarFiltrosLineas">Limpiar filtros</button>
                        </div>
                    </div>
                    <div class="tabla-scroll">
                    <table id="tablaLineas" class="display">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Banco</th>
                                <th>Monto</th>
                                <th>Referencia del banco</th>
                                <th>Recibo / boleta</th>
                                <th>Estado</th>
                                <th>filtro_banco</th>
                                <th>filtro_estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lineas as $l): ?>
                                <?php $estado = $l['filtro_estado']; [$textoEstado, $clasePill, $ok] = self::ESTADOS_LINEA_BANCO[$estado]; ?>
                                <tr class="<?= $ok ? 'fila-ok' : 'fila-falta' ?>">
                                    <td data-order="<?= htmlspecialchars($l['fecha']) ?>"><?= date('d/m/Y', strtotime($l['fecha'])) ?></td>
                                    <td><?= htmlspecialchars($l['filtro_banco']) ?></td>
                                    <td class="num" data-order="<?= (float)$l['monto'] ?>" data-search="<?= number_format((float)$l['monto'], 2, '.', '') ?>">Q <?= number_format((float)$l['monto'], 2) ?></td>
                                    <td><?= $l['referencia'] !== null && $l['referencia'] !== '' ? htmlspecialchars($l['referencia']) : '<span style="color:var(--sin-datos);">—</span>' ?></td>
                                    <td>
                                        <?php if ($l['recibo_numero']): ?>
                                            <a href="recibospfs.php?action=ver&amp;numero=<?= (int)$l['recibo_numero'] ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$l['recibo_numero'] ?></a>
                                            <?php if ($esAdmin): ?><?= self::enlaceDesvincular((int)$l['recibo_numero']) ?><?php endif; ?>
                                            <?php if ($l['carne_automatico']): ?>
                                                <div class="numeros">carné <?= htmlspecialchars($l['carne_automatico']) ?></div>
                                            <?php endif; ?>
                                        <?php elseif ($l['vinculos_manuales']): ?>
                                            <?php foreach (explode(',', $l['vinculos_manuales']) as $par): [$numRecibo, $montoAsignado] = explode(':', $par); ?>
                                                <div>
                                                    <a href="recibospfs.php?action=ver&amp;numero=<?= (int)$numRecibo ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$numRecibo ?></a>
                                                    <span class="numeros">Q <?= number_format((float)$montoAsignado, 2) ?> (manual)</span>
                                                    <?php if ($esAdmin): ?><?= self::enlaceDesvincular((int)$numRecibo) ?><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php elseif ($l['boleta'] !== null): ?>
                                            <?php if ($esAdmin): ?>
                                                <a href="admin.php?action=editar_deposito&amp;nodeposito=<?= urlencode($l['boleta']) ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">Boleta <?= htmlspecialchars($l['boleta']) ?></a>
                                            <?php else: ?>
                                                <b>Boleta <?= htmlspecialchars($l['boleta']) ?></b>
                                            <?php endif; ?>
                                            <div class="numeros">
                                                Depósito Q <?= number_format((float)$l['boleta_monto'], 2) ?>
                                                <?php if ($l['boleta_responsable']): ?> · <?= htmlspecialchars($l['boleta_responsable']) ?><?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:var(--sin-datos);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="pill <?= $clasePill ?>"<?= $estado === 'excluida' && $l['motivo_exclusion'] ? ' title="' . htmlspecialchars($l['motivo_exclusion']) . '"' : '' ?>><?= $textoEstado ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($l['filtro_banco']) ?></td>
                                    <td><?= $estado ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
            <script>
                // El recibo que se acaba de verificar sale de "Pendientes" (ya
                // no existe esa fila al recargar), así que no hay un ancla a
                // la que volver — se guarda la posición del scroll ANTES de
                // enviar el formulario y se restaura al cargar la página de
                // vuelta, para no tener que bajar de nuevo a seguir verificando.
                function confirmarVerificar(mensaje) {
                    if (!confirm(mensaje)) return false;
                    sessionStorage.setItem('conciliacion_scroll', window.scrollY);
                    return true;
                }
            </script>
            <script src="assets/lib/datatables/jquery-3.7.1.min.js"></script>
            <script src="assets/lib/datatables/dataTables-2.1.8.min.js"></script>
            <script>
                // "Recibos pendientes de verificar" como DataTable: búsqueda,
                // orden, paginación y filtros por Cuenta destino y Línea del
                // banco. Las columnas 7 y 8 están ocultas: guardan el código
                // de cada filtro (el texto visible es largo y variable).
                // stateSave en sessionStorage: después de "Verificar" la página
                // se recarga y vuelve a la misma página/filtros/orden.
                (function () {
                    const el = document.getElementById('tablaPendientes');
                    if (!el) return;
                    const COL_CUENTA = 7, COL_LINEA = 8;
                    const escapar = (v) => v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    const tabla = new DataTable(el, {
                        order: [[2, 'desc'], [0, 'asc']],
                        pageLength: 25,
                        lengthMenu: [10, 25, 50, 100, { label: 'Todos', value: -1 }],
                        stateSave: true,
                        stateDuration: -1,
                        autoWidth: false,
                        columnDefs: [
                            { targets: [COL_CUENTA, COL_LINEA], visible: false },
                            { targets: [5, 6], orderable: false },
                        ],
                        language: {
                            search: 'Buscar:',
                            lengthMenu: 'Mostrar _MENU_ recibos',
                            info: 'Mostrando _START_ a _END_ de _TOTAL_ recibos',
                            infoEmpty: 'Sin recibos que mostrar',
                            infoFiltered: '(filtrados de _MAX_)',
                            zeroRecords: 'Ningún recibo coincide con los filtros',
                            emptyTable: 'No hay recibos pendientes',
                            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
                        },
                    });
                    // "Mostrar N recibos" a la par de "Revisar desde/hasta": se
                    // mueve SOLO el <select> de DataTables (conserva su evento)
                    // bajo una etiqueta igual a la de las fechas, y se oculta el
                    // resto del control original ("Mostrar ... recibos"). Sin
                    // name para que no viaje en el GET del filtro de fechas.
                    const lugarMostrar = document.getElementById('lugarMostrarPendientes');
                    const mostrar = el.closest('.dt-container')?.querySelector('.dt-length');
                    const selMostrar = mostrar?.querySelector('select');
                    if (lugarMostrar && selMostrar) {
                        selMostrar.removeAttribute('name');
                        selMostrar.id = 'mostrarPendientes';
                        selMostrar.style.marginBottom = '0';
                        lugarMostrar.appendChild(selMostrar);
                        lugarMostrar.hidden = false;
                        mostrar.style.display = 'none';
                    }
                    // "Buscar" en el mismo renglón que los filtros Cuenta destino
                    // y Línea del banco: igual que arriba, se mueve SOLO el
                    // <input> de DataTables (conserva su evento) y se oculta el
                    // control original.
                    const lugarBuscar = document.getElementById('lugarBuscarPendientes');
                    const buscar = el.closest('.dt-container')?.querySelector('.dt-search');
                    const inpBuscar = buscar?.querySelector('input');
                    if (lugarBuscar && inpBuscar) {
                        inpBuscar.id = 'buscarPendientes';
                        inpBuscar.placeholder = 'Recibo, carné, referencia…';
                        inpBuscar.style.marginBottom = '0';
                        lugarBuscar.appendChild(inpBuscar);
                        lugarBuscar.hidden = false;
                        buscar.style.display = 'none';
                    }
                    const selCuenta = document.getElementById('filtroCuenta');
                    const selLinea = document.getElementById('filtroLinea');
                    // Valor guardado de cada filtro (stateSave) → regex '^X$' o '\bX\b'.
                    const desdeRegex = (v) => v.replace(/^\^|\$$|\\b/g, '').replace(/\\(.)/g, '$1');
                    selCuenta.value = desdeRegex(tabla.column(COL_CUENTA).search() || '');
                    selLinea.value = desdeRegex(tabla.column(COL_LINEA).search() || '');
                    if (selCuenta.selectedIndex < 0) selCuenta.value = '';
                    if (selLinea.selectedIndex < 0) selLinea.value = '';
                    selCuenta.addEventListener('change', () => {
                        const v = selCuenta.value;
                        tabla.column(COL_CUENTA).search(v ? '^' + escapar(v) + '$' : '', { regex: true, smart: false }).draw();
                    });
                    selLinea.addEventListener('change', () => {
                        const v = selLinea.value;
                        tabla.column(COL_LINEA).search(v ? '\\b' + escapar(v) + '\\b' : '', { regex: true, smart: false }).draw();
                    });
                    document.getElementById('limpiarFiltrosPendientes').addEventListener('click', () => {
                        selCuenta.value = '';
                        selLinea.value = '';
                        tabla.search('').columns().search('').draw();
                    });
                })();
                // "Líneas del estado de cuenta" como DataTable (2026-12-15):
                // orden, paginación y filtros por banco, estado, monto,
                // referencia y recibo/boleta. Columnas 6 y 7 ocultas: código
                // de los filtros Banco y Estado.
                (function () {
                    const el = document.getElementById('tablaLineas');
                    if (!el) return;
                    const COL_MONTO = 2, COL_REF = 3, COL_RECIBO = 4, COL_BANCO = 6, COL_ESTADO = 7;
                    const escapar = (v) => v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    const tabla = new DataTable(el, {
                        order: [[0, 'desc'], [1, 'asc']],
                        pageLength: 25,
                        lengthMenu: [10, 25, 50, 100, { label: 'Todas', value: -1 }],
                        stateSave: true,
                        stateDuration: -1,
                        autoWidth: false,
                        layout: { topEnd: null },
                        columnDefs: [
                            { targets: [COL_BANCO, COL_ESTADO], visible: false },
                        ],
                        language: {
                            lengthMenu: 'Mostrar _MENU_ líneas',
                            info: 'Mostrando _START_ a _END_ de _TOTAL_ líneas',
                            infoEmpty: 'Sin líneas que mostrar',
                            infoFiltered: '(filtradas de _MAX_)',
                            zeroRecords: 'Ninguna línea coincide con los filtros',
                            emptyTable: 'No hay líneas en este período',
                            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
                        },
                    });
                    // "Mostrar N líneas" a la par de las fechas (igual que en Pendientes).
                    const lugarMostrar = document.getElementById('lugarMostrarLineas');
                    const mostrar = el.closest('.dt-container')?.querySelector('.dt-length');
                    const selMostrar = mostrar?.querySelector('select');
                    if (lugarMostrar && selMostrar) {
                        selMostrar.removeAttribute('name');
                        selMostrar.id = 'mostrarLineas';
                        selMostrar.style.marginBottom = '0';
                        lugarMostrar.appendChild(selMostrar);
                        lugarMostrar.hidden = false;
                        mostrar.style.display = 'none';
                    }
                    const selBanco = document.getElementById('filtroBancoLinea');
                    const selEstado = document.getElementById('filtroEstadoLinea');
                    const inpMonto = document.getElementById('filtroMontoLinea');
                    const inpRef = document.getElementById('filtroRefLinea');
                    const inpRecibo = document.getElementById('filtroReciboLinea');
                    const exacto = (v) => v ? '^' + escapar(v) + '$' : '';
                    // "575", "Q 575", "1,150.5" → "575.00" / "1150.50" (data-search de la celda).
                    const montoNormal = (v) => {
                        const n = parseFloat(v.replace(/[Qq,\s]/g, ''));
                        return isNaN(n) ? '' : n.toFixed(2);
                    };
                    const aplicar = () => {
                        tabla.column(COL_BANCO).search(exacto(selBanco.value), { regex: true, smart: false });
                        tabla.column(COL_ESTADO).search(exacto(selEstado.value), { regex: true, smart: false });
                        tabla.column(COL_MONTO).search(exacto(montoNormal(inpMonto.value)), { regex: true, smart: false });
                        tabla.column(COL_REF).search(inpRef.value.trim(), { smart: false });
                        tabla.column(COL_RECIBO).search(inpRecibo.value.trim().replace(/^#/, ''), { smart: false });
                        tabla.draw();
                    };
                    // Restaura los filtros guardados por stateSave.
                    const sinRegex = (v) => v.replace(/^\^|\$$/g, '').replace(/\\(.)/g, '$1');
                    selBanco.value = sinRegex(tabla.column(COL_BANCO).search() || '');
                    selEstado.value = sinRegex(tabla.column(COL_ESTADO).search() || '');
                    inpMonto.value = sinRegex(tabla.column(COL_MONTO).search() || '');
                    inpRef.value = tabla.column(COL_REF).search() || '';
                    inpRecibo.value = tabla.column(COL_RECIBO).search() || '';
                    if (selBanco.selectedIndex < 0) selBanco.value = '';
                    if (selEstado.selectedIndex < 0) selEstado.value = '';
                    [selBanco, selEstado].forEach(c => c.addEventListener('change', aplicar));
                    [inpMonto, inpRef, inpRecibo].forEach(c => c.addEventListener('input', aplicar));
                    document.getElementById('limpiarFiltrosLineas').addEventListener('click', () => {
                        [selBanco, selEstado, inpMonto, inpRef, inpRecibo].forEach(c => { c.value = ''; });
                        tabla.search('').columns().search('').draw();
                    });
                })();
                (function restaurarScroll() {
                    const y = sessionStorage.getItem('conciliacion_scroll');
                    if (y !== null) {
                        window.scrollTo(0, parseInt(y, 10));
                        sessionStorage.removeItem('conciliacion_scroll');
                    }
                })();
            </script>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // "Columna H" a secas no dice nada sin volver a mirar la vista previa —
    // si la fila justo antes de donde empiezan los datos trae el
    // encabezado real del banco, se usa como nombre (ej. "Columna H —
    // DÉBITOS"). Es solo una sugerencia inicial (basada en la fila de
    // inicio sugerida por el preset o 1 por defecto): si el usuario cambia
    // "¿en qué fila empiezan los datos?" a mano, estas etiquetas no se
    // recalculan solas.
    private static function etiquetaColumna(int $c, array $encabezados): string {
        $letra = self::columnaLetra($c);
        $nombre = trim($encabezados[$c] ?? '');
        return $nombre !== '' ? "Columna $letra — " . mb_strtoupper(mb_substr($nombre, 0, 30)) : "Columna $letra";
    }

    public static function mostrarMapeo(array $filas, string $desde, string $hasta, int $numero, int $total, string $nombreBanco, ?array $preset): void {
        // El número de columnas se toma del MÁXIMO entre todas las filas, no
        // solo de la primera: varias filas de membrete/título al inicio del
        // archivo (común en BANRURAL) traen menos celdas que las filas de
        // datos reales, y contar solo la fila 0 dejaba columnas reales (ej.
        // la H de créditos) fuera del selector — parecía que el <select> no
        // dejaba elegir nada distinto de A porque esa opción no existía.
        $totalColumnas = !empty($filas) ? max(array_map('count', $filas)) : 0;
        $totalFilas = count($filas);

        $filaInicioSugerida = $preset['filaInicio'] ?? 1;
        $indiceEncabezado = $filaInicioSugerida - 2; // 0-based, la fila justo antes de los datos
        $encabezados = ($indiceEncabezado >= 0 && isset($filas[$indiceEncabezado])) ? $filas[$indiceEncabezado] : [];
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Mapear columnas — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Mapear columnas del estado de cuenta</h1>

            <?php if ($total > 1): ?>
                <div class="progreso-archivos">
                    <?php for ($i = 1; $i <= $total; $i++): ?>
                        <span class="chip-archivo <?= $i < $numero ? 'hecho' : ($i === $numero ? 'actual' : '') ?>">
                            <?= $i < $numero ? '✓' : $i ?> Archivo <?= $i ?>
                        </span>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>Vista previa (<?= $totalFilas ?> fila(s) leídas, primeras 10)</h2>
                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Fila #</th>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <th><?= self::columnaLetra($c) ?></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($filas, 0, 10) as $i => $fila): ?>
                                <tr>
                                    <td><b><?= $i + 1 ?></b></td>
                                    <?php foreach ($fila as $celda): ?>
                                        <td><?= htmlspecialchars($celda) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="font-size:12px;color:var(--sin-datos);margin-top:10px;">
                    Verifica contra esta vista previa que las columnas precargadas abajo siguen siendo correctas — sobre todo si el banco cambió su formato de export.
                </p>
            </div>

            <div class="card">
                <h2>
                    Columnas de este archivo
                    <span class="pill ok" style="margin-left:8px;"><?= htmlspecialchars($nombreBanco) ?></span>
                </h2>
                <?php if ($preset === null): ?>
                    <p class="sin-datos">Este banco no tiene un formato conocido — indica manualmente cada columna.</p>
                <?php endif; ?>
                <form method="POST" action="conciliacion.php?action=confirmarImport">
                    <input type="hidden" name="desde" value="<?= htmlspecialchars($desde) ?>">
                    <input type="hidden" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
                    <div class="fila">
                        <div class="campo">
                            <label for="fila_inicio_datos">¿En qué número de fila empiezan los datos?</label>
                            <input type="number" id="fila_inicio_datos" name="fila_inicio_datos" min="1" max="<?= $totalFilas ?>" value="<?= $preset['filaInicio'] ?? 1 ?>" required>
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="col_fecha">Columna de fecha</label>
                            <select id="col_fecha" name="col_fecha" required>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colFecha'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="col_referencia">Columna de referencia / No. Documento (opcional)</label>
                            <select id="col_referencia" name="col_referencia">
                                <option value="">-- Ninguna --</option>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colReferencia'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="col_descripcion">Columna de descripción del banco (opcional)</label>
                            <select id="col_descripcion" name="col_descripcion">
                                <option value="">-- Ninguna --</option>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colDescripcion'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="col_debito">Columna de DÉBITOS (dinero que salió)</label>
                            <select id="col_debito" name="col_debito">
                                <option value="">-- Ninguna --</option>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colDebito'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="col_credito">Columna de CRÉDITOS (dinero que entró)</label>
                            <select id="col_credito" name="col_credito">
                                <option value="">-- Ninguna --</option>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colCredito'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="col_saldo">Columna de saldo (opcional)</label>
                            <select id="col_saldo" name="col_saldo">
                                <option value="">-- Ninguna --</option>
                                <?php for ($c = 0; $c < $totalColumnas; $c++): ?>
                                    <option value="<?= $c ?>" <?= ($preset['colSaldo'] ?? null) === $c ? 'selected' : '' ?>><?= htmlspecialchars(self::etiquetaColumna($c, $encabezados)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="fila">
                        <div class="campo">
                            <label for="formato_fecha">Formato de fecha en el archivo</label>
                            <select id="formato_fecha" name="formato_fecha">
                                <option value="dmy" <?= ($preset['formatoFecha'] ?? 'dmy') === 'dmy' ? 'selected' : '' ?>>DD/MM/AAAA</option>
                                <option value="mdy" <?= ($preset['formatoFecha'] ?? '') === 'mdy' ? 'selected' : '' ?>>MM/DD/AAAA</option>
                                <option value="iso" <?= ($preset['formatoFecha'] ?? '') === 'iso' ? 'selected' : '' ?>>AAAA-MM-DD</option>
                                <option value="excel_serial" <?= ($preset['formatoFecha'] ?? '') === 'excel_serial' ? 'selected' : '' ?>>Número de Excel (ej. 45540, no fecha de texto)</option>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="formato_monto">Formato de número en el archivo</label>
                            <select id="formato_monto" name="formato_monto">
                                <option value="punto_decimal" <?= ($preset['formatoMonto'] ?? 'punto_decimal') === 'punto_decimal' ? 'selected' : '' ?>>1,234.56 (punto decimal)</option>
                                <option value="coma_decimal" <?= ($preset['formatoMonto'] ?? '') === 'coma_decimal' ? 'selected' : '' ?>>1.234,56 (coma decimal)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit">Confirmar e importar</button>
                    &nbsp;
                    <a href="conciliacion.php?desde=<?= urlencode($desde) ?>&amp;hasta=<?= urlencode($hasta) ?>" style="font-size:13px;color:var(--acento);font-weight:bold;">⬅ Volver</a>
                    &nbsp;
                    <a href="conciliacion.php?action=cancelarMapeo&amp;desde=<?= urlencode($desde) ?>&amp;hasta=<?= urlencode($hasta) ?>" style="font-size:13px;color:var(--sin-datos);">Cancelar esta importación</a>
                </form>
                <p style="font-size:12px;color:var(--sin-datos);margin-top:10px;">
                    "⬅ Volver" no pierde este archivo — puedes ir a revisar "Movimientos del banco" o "Recibos pendientes" y retomar el mapeo desde la pantalla principal.
                </p>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Pantalla de vinculación manual: busca recibos pendientes y líneas
    // disponibles por separado (sin límite de fecha, a propósito — es lo
    // que permite encontrar un depósito de un período muy anterior), y
    // los vincula en un solo POST. Admite varios recibos por línea (ej.
    // una empresa que paga por 2 estudiantes con la misma transferencia).
    public static function mostrarBusquedaManual(array $recibos, array $lineas, string $recibo, string $montoRecibo, string $cuentaLinea, string $montoLinea, ?string $mensaje, ?string $error): void {
        $esAdmin = Auth::esAdministrador();
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Vincular manualmente — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Vincular recibo(s) con una línea del banco</h1>

            <div class="card">
                <?php if ($mensaje): ?><div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="errores">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
                <p style="font-size:13px;color:var(--texto-muted);">
                    Para casos que el cruce automático no resuelve: una transferencia de un período muy anterior al que se está conciliando, o un depósito que cubre <b>varios</b> recibos a la vez (ej. una empresa transfiere Q650 para pagar 2 recibos de Q325 cada uno). Busca por separado el/los recibo(s) y la línea del banco, márcalos, y vincula — sin límite de fecha.
                </p>
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
            </div>

            <div class="card">
                <h2>1. Buscar recibo(s) pendiente(s)</h2>
                <form method="GET" action="conciliacion.php">
                    <input type="hidden" name="action" value="buscarManual">
                    <input type="hidden" name="cuenta_linea" value="<?= htmlspecialchars($cuentaLinea) ?>">
                    <input type="hidden" name="monto_linea" value="<?= htmlspecialchars($montoLinea) ?>">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo">
                            <label for="recibo">No. de recibo</label>
                            <input type="number" min="1" step="1" id="recibo" name="recibo" value="<?= htmlspecialchars($recibo) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo">
                            <label for="monto_recibo">Monto exacto del recibo</label>
                            <input type="number" step="0.01" id="monto_recibo" name="monto_recibo" value="<?= htmlspecialchars($montoRecibo) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="submit">Buscar recibos</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>2. Buscar línea del banco con saldo disponible</h2>
                <form method="GET" action="conciliacion.php">
                    <input type="hidden" name="action" value="buscarManual">
                    <input type="hidden" name="recibo" value="<?= htmlspecialchars($recibo) ?>">
                    <input type="hidden" name="monto_recibo" value="<?= htmlspecialchars($montoRecibo) ?>">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo">
                            <label for="cuenta_linea">Banco</label>
                            <select id="cuenta_linea" name="cuenta_linea" style="margin-bottom:0;">
                                <option value="">-- Cualquiera --</option>
                                <?php foreach (DepositosModel::cuentas() as $numeroCuenta => $banco): ?>
                                    <option value="<?= htmlspecialchars($numeroCuenta) ?>" <?= $cuentaLinea === (string)$numeroCuenta ? 'selected' : '' ?>><?= htmlspecialchars($banco) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="monto_linea">Monto exacto de la línea</label>
                            <input type="number" step="0.01" id="monto_linea" name="monto_linea" value="<?= htmlspecialchars($montoLinea) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="submit">Buscar líneas</button>
                        </div>
                    </div>
                </form>
            </div>

            <?php if (!empty($recibos) || !empty($lineas)): ?>
            <div class="card">
                <h2>3. Marcar y vincular</h2>
                <?php if (!$esAdmin): ?>
                    <p class="sin-datos">Solo un administrador puede confirmar vínculos manuales — puedes buscar, pero el botón de vincular no aparecerá.</p>
                <?php endif; ?>
                <form method="POST" action="conciliacion.php?action=vincularManual">
                    <input type="hidden" name="recibo" value="<?= htmlspecialchars($recibo) ?>">
                    <input type="hidden" name="monto_recibo" value="<?= htmlspecialchars($montoRecibo) ?>">
                    <input type="hidden" name="cuenta_linea" value="<?= htmlspecialchars($cuentaLinea) ?>">
                    <input type="hidden" name="monto_linea" value="<?= htmlspecialchars($montoLinea) ?>">

                    <h3 style="font-size:13px;color:var(--texto);margin-bottom:8px;">Recibos pendientes encontrados (<?= count($recibos) ?>) — marca uno o varios</h3>
                    <?php if (empty($recibos)): ?>
                        <p class="sin-datos">Busca por carné o monto arriba.</p>
                    <?php else: ?>
                        <div class="tabla-scroll">
                        <table>
                            <thead><tr><th></th><th>Recibo</th><th>Carné</th><th>Fecha recibo</th><th>Fecha depósito</th><th>Monto</th><th>Cuenta destino</th><th>No. boleta</th></tr></thead>
                            <tbody>
                                <?php foreach ($recibos as $r): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($r['fecha_invalida'])): ?>
                                                <input type="checkbox" disabled title="Fecha de depósito posterior al recibo: corrígela en Editar recibo">
                                            <?php else: ?>
                                                <input type="checkbox" name="recibos[]" value="<?= (int)$r['numero'] ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td>#<?= (int)$r['numero'] ?></td>
                                        <td><?= htmlspecialchars($r['carne']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($r['fecha_recibo'])) ?></td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($r['fechadep'])) ?>
                                            <?php if (!empty($r['fecha_invalida'])): ?>
                                                <div><span class="pill falta">✗ posterior al recibo</span></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="num">Q <?= number_format((float)$r['monto'], 2) ?></td>
                                        <td><?= $r['cuenta_destino'] ? htmlspecialchars(DepositosModel::bancoDeCuenta($r['cuenta_destino']) ?? $r['cuenta_destino']) : '<span style="color:var(--sin-datos);">(sin dato)</span>' ?></td>
                                        <td><?= htmlspecialchars((string)$r['nodeposito']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>

                    <h3 style="font-size:13px;color:var(--texto);margin:18px 0 8px;">Líneas del banco con saldo disponible (<?= count($lineas) ?>) — marca exactamente una</h3>
                    <?php if (empty($lineas)): ?>
                        <p class="sin-datos">Busca por banco o monto arriba.</p>
                    <?php else: ?>
                        <div class="tabla-scroll">
                        <table>
                            <thead><tr><th></th><th>Banco</th><th>Fecha</th><th>Monto línea</th><th>Disponible</th><th>Referencia</th></tr></thead>
                            <tbody>
                                <?php foreach ($lineas as $l): ?>
                                    <tr>
                                        <td><input type="radio" name="estado_cuenta_id" value="<?= (int)$l['id'] ?>"></td>
                                        <td><?= htmlspecialchars(DepositosModel::bancoDeCuenta($l['cuenta']) ?? $l['cuenta']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($l['fecha'])) ?></td>
                                        <td class="num">Q <?= number_format((float)$l['monto'], 2) ?></td>
                                        <td class="num">Q <?= number_format((float)$l['disponible'], 2) ?></td>
                                        <td><?= $l['referencia'] ? htmlspecialchars($l['referencia']) : '<span style="color:var(--sin-datos);">—</span>' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($esAdmin && !empty($recibos) && !empty($lineas)): ?>
                        <button type="submit" style="margin-top:16px;" onclick="return confirm('¿Confirmas vincular los recibos marcados con la línea marcada? Esto los marca como verificados.');">Vincular marcados</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Navegador libre de todo lo importado: responde "¿esta transferencia
    // ya está en el sistema?" sin depender de preguntarle a alguien que
    // revise la base de datos a mano.
    public static function mostrarMovimientos(array $movimientos, string $desde, string $hasta, ?string $cuenta, string $texto, ?string $tipo = null, string $msg = '', array $totalesMensuales = [], ?string $actualizado = null): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Movimientos del banco — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Movimientos del banco</h1>

            <?php if ($msg === 'excluida'): ?>
                <div class="card" style="padding:14px 20px;"><div class="exito" style="margin:0;">✓ Línea excluida — ya no cuenta en Comparativo/Consolidado/Gastos.</div></div>
            <?php elseif ($msg === 'reactivada'): ?>
                <div class="card" style="padding:14px 20px;"><div class="exito" style="margin:0;">✓ Línea reactivada — vuelve a contar en los totales.</div></div>
            <?php endif; ?>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
                <form method="GET" action="conciliacion.php" style="margin-top:14px;">
                    <input type="hidden" name="action" value="movimientos">
                    <input type="hidden" name="cuenta" value="<?= htmlspecialchars($cuenta ?? '') ?>">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo" style="max-width:180px;">
                            <label for="desde">Desde</label>
                            <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:180px;">
                            <label for="hasta">Hasta</label>
                            <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo">
                            <label for="texto">Buscar en referencia/descripción</label>
                            <input type="text" id="texto" name="texto" value="<?= htmlspecialchars($texto) ?>" style="margin-bottom:0;" placeholder="ej. 1831133185 o ACH">
                        </div>
                        <div class="campo" style="max-width:160px;">
                            <label for="tipo">Tipo</label>
                            <select id="tipo" name="tipo" style="margin-bottom:0;">
                                <option value="">-- Todos --</option>
                                <option value="credito" <?= $tipo === 'credito' ? 'selected' : '' ?>>Solo créditos</option>
                                <option value="debito" <?= $tipo === 'debito' ? 'selected' : '' ?>>Solo débitos</option>
                            </select>
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="submit">Buscar</button>
                        </div>
                    </div>
                </form>
            </div>

            <?php
                // Pestañas por banco en vez de un <select> — cada una es un
                // link que recarga con "cuenta" fija y conserva el resto de
                // filtros (fecha/texto/tipo), no JS del lado del cliente,
                // porque esto es una lista paginada (LIMIT 300 en el
                // modelo), no datos ya cargados los dos bancos a la vez.
                $paramsBase = ['action' => 'movimientos', 'desde' => $desde, 'hasta' => $hasta];
                if ($texto !== '') { $paramsBase['texto'] = $texto; }
                if ($tipo !== null) { $paramsBase['tipo'] = $tipo; }
                // (string) en la clave: DepositosModel::cuentas() tiene
                // claves que PHP convierte solas a int (son numéricas, ej.
                // '2870011720'), y $_GET['cuenta'] siempre llega como
                // string — sin el cast, "activo" nunca coincidía.
                $pestanasBanco = [['cuenta' => '', 'etiqueta' => 'Todos']];
                foreach (DepositosModel::cuentas() as $numeroCuenta => $banco) {
                    $pestanasBanco[] = ['cuenta' => (string)$numeroCuenta, 'etiqueta' => $banco];
                }
            ?>
            <div class="tabs-bar">
                <?php foreach ($pestanasBanco as $p): ?>
                    <a href="conciliacion.php?<?= htmlspecialchars(http_build_query(array_merge($paramsBase, ['cuenta' => $p['cuenta']]))) ?>"
                       class="tab-btn <?= ($cuenta ?? '') === $p['cuenta'] ? 'activo' : '' ?>"
                       style="text-decoration:none;display:inline-block;">
                        <?= htmlspecialchars($p['etiqueta']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($totalesMensuales)): ?>
            <?php
                // Meses del rango (todas las cuentas traen los mismos).
                $mesesGrafica = array_keys(reset($totalesMensuales));
                // Color fijo por banco y tipo (no por orden), el mismo en la
                // pestaña del banco y en "Todos".
                $coloresTipo = [
                    'BANTRAB' => ['credito' => 'var(--viz-bantrab-credito)', 'debito' => 'var(--viz-bantrab-debito)'],
                    'BANRURAL' => ['credito' => 'var(--viz-banrural-credito)', 'debito' => 'var(--viz-banrural-debito)'],
                ];
                // Fecha de corte: el mes que la contiene se marca como parcial
                // ("al dd/mm") si el corte no es su último día.
                $corte = min($hasta, date('Y-m-d'));
                $anios = array_unique(array_map(fn($m) => substr($m, 0, 4), $mesesGrafica));
                $textoAnios = count($anios) === 1 ? reset($anios) : reset($anios) . '–' . end($anios);
                $graficas = [];
                if ($cuenta === null) {
                    // "Todos": UNA gráfica de columnas apiladas — por mes una
                    // columna de créditos y otra de débitos, BANRURAL abajo y
                    // BANTRAB encima, siempre en ese orden.
                    $cuentasOrden = array_map('strval', array_keys($totalesMensuales));
                    usort($cuentasOrden, fn($a, $b) =>
                        (DepositosModel::bancoDeCuenta($a) === 'BANRURAL' ? 0 : 1) <=> (DepositosModel::bancoDeCuenta($b) === 'BANRURAL' ? 0 : 1));
                    $bancosTodos = [];
                    foreach ($cuentasOrden as $numCuenta) {
                        $banco = DepositosModel::bancoDeCuenta($numCuenta) ?? $numCuenta;
                        $bancosTodos[] = [
                            'banco' => $banco,
                            'cuenta' => $numCuenta,
                            'colores' => $coloresTipo[$banco] ?? ['credito' => 'var(--viz-credito)', 'debito' => 'var(--viz-debito)'],
                            'porMes' => $totalesMensuales[$numCuenta],
                        ];
                    }
                    $totalCreditos = 0.0; $totalDebitos = 0.0;
                    foreach ($bancosTodos as $b) {
                        $totalCreditos += array_sum(array_column($b['porMes'], 'credito'));
                        $totalDebitos += array_sum(array_column($b['porMes'], 'debito'));
                    }
                } else {
                    // Pestaña de un banco: créditos vs. débitos de esa cuenta.
                    foreach ($totalesMensuales as $numCuenta => $porMes) {
                        $banco = DepositosModel::bancoDeCuenta((string)$numCuenta) ?? (string)$numCuenta;
                        $graficas[] = ['titulo' => $banco . ' · cuenta ' . $numCuenta, 'series' => [
                            ['nombre' => 'Créditos', 'color' => $coloresTipo[$banco]['credito'] ?? 'var(--viz-credito)', 'valores' => array_map(fn($t) => (float)$t['credito'], $porMes)],
                            ['nombre' => 'Débitos', 'color' => $coloresTipo[$banco]['debito'] ?? 'var(--viz-debito)', 'valores' => array_map(fn($t) => (float)$t['debito'], $porMes)],
                        ]];
                    }
                }
            ?>
            <div class="card">
                <?php if ($cuenta === null): ?>
                    <h2>Créditos vs. débitos por mes · <?= htmlspecialchars($textoAnios) ?></h2>
                    <p style="font-size:12px;color:var(--texto-muted);margin-top:-6px;margin-bottom:6px;">
                        Cuentas: <?= htmlspecialchars(implode(' · ', array_map(fn($b) => $b['banco'] . ' ' . $b['cuenta'], $bancosTodos))) ?>
                        · Quetzales (Q)
                        · Actualizado: <?= $actualizado ? date('d/m/Y H:i', strtotime($actualizado)) : 'sin importaciones' ?>
                    </p>
                    <p style="font-size:12px;color:var(--sin-datos);margin:0 0 4px;">
                        Del <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?>. Usa solo el rango de fechas
                        (no la búsqueda de texto ni el tipo) y no cuenta las líneas excluidas. Clic en una barra: ver esos movimientos.
                    </p>
                    <?php $netoTotal = $totalCreditos - $totalDebitos; ?>
                    <div class="viz-kpis">
                        <div class="viz-kpi"><div class="etq">Total créditos</div><div class="val"><?= self::q($totalCreditos) ?></div></div>
                        <div class="viz-kpi"><div class="etq">Total débitos</div><div class="val"><?= self::q($totalDebitos) ?></div></div>
                        <div class="viz-kpi"><div class="etq">Neto del período (Cr − Db)</div>
                            <div class="val" style="color:<?= $netoTotal >= 0 ? 'var(--viz-neto-pos)' : 'var(--viz-neto-neg)' ?>;"><?= self::qConSigno($netoTotal) ?></div></div>
                    </div>
                    <div class="viz-leyenda" style="flex-direction:column;gap:4px;">
                        <?php foreach ($bancosTodos as $b): ?>
                            <span><b style="color:var(--texto);display:inline-block;min-width:78px;"><?= htmlspecialchars($b['banco']) ?>:</b>
                                <span class="muestra" style="background:<?= $b['colores']['credito'] ?>;"></span>Créditos
                                <span class="muestra" style="background:<?= $b['colores']['debito'] ?>;margin-left:12px;"></span>Débitos</span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($totalCreditos == 0 && $totalDebitos == 0): ?>
                        <p class="sin-datos">Sin movimientos importados en este rango.</p>
                    <?php else: ?>
                        <div class="viz-scroll"><?= self::graficaColumnasApiladas($mesesGrafica, $bancosTodos, $corte, count($anios) === 1) ?></div>
                        <div class="viz-acciones">
                            <button type="button" class="tabla-toggle" onclick="document.getElementById('tablaMensualTodos').hidden = !document.getElementById('tablaMensualTodos').hidden">Ver tabla de datos</button>
                            <button type="button" class="tabla-toggle" onclick="exportarTablaCSV('tablaMensualTodos', 'creditos-debitos-<?= htmlspecialchars($textoAnios) ?>.csv')">Exportar CSV</button>
                        </div>
                        <div class="tabla-scroll">
                        <table class="datos" id="tablaMensualTodos" hidden style="margin-top:10px;">
                            <thead><tr><th>Mes</th>
                                <?php foreach ($bancosTodos as $b): ?><th>Créditos <?= htmlspecialchars($b['banco']) ?></th><?php endforeach; ?>
                                <th>Total créditos</th>
                                <?php foreach ($bancosTodos as $b): ?><th>Débitos <?= htmlspecialchars($b['banco']) ?></th><?php endforeach; ?>
                                <th>Total débitos</th><th>Neto</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($mesesGrafica as $mes): ?>
                                    <?php $cr = 0.0; $db_ = 0.0; foreach ($bancosTodos as $b) { $cr += $b['porMes'][$mes]['credito']; $db_ += $b['porMes'][$mes]['debito']; } ?>
                                    <tr>
                                        <td><?= htmlspecialchars(self::mesCorto($mes)) ?><?= self::esMesParcial($mes, $corte) ? ' (al ' . date('d/m', strtotime($corte)) . ')' : '' ?></td>
                                        <?php foreach ($bancosTodos as $b): ?><td class="num"><?= self::q($b['porMes'][$mes]['credito']) ?></td><?php endforeach; ?>
                                        <td class="num"><b><?= self::q($cr) ?></b></td>
                                        <?php foreach ($bancosTodos as $b): ?><td class="num"><?= self::q($b['porMes'][$mes]['debito']) ?></td><?php endforeach; ?>
                                        <td class="num"><b><?= self::q($db_) ?></b></td>
                                        <td class="num" style="color:<?= $cr - $db_ >= 0 ? 'var(--viz-neto-pos)' : 'var(--viz-neto-neg)' ?>;"><?= self::qConSigno($cr - $db_) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <h2>Créditos y débitos por mes</h2>
                    <p style="font-size:12px;color:var(--sin-datos);margin-top:-6px;margin-bottom:10px;">
                        Del <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?>.
                        Usa solo el rango de fechas (no la búsqueda de texto ni el tipo) y no cuenta las líneas excluidas.
                        <?php if ($actualizado): ?>Actualizado: <?= date('d/m/Y H:i', strtotime($actualizado)) ?>.<?php endif; ?>
                    </p>
                <?php endif; ?>
                <?php foreach ($graficas as $gi => $g): ?>
                    <?php $idTabla = 'tablaMensual' . $gi; $hayDatos = false; ?>
                    <h3 style="font-size:14px;margin:18px 0 4px;"><?= htmlspecialchars($g['titulo']) ?></h3>
                    <div class="viz-leyenda">
                        <?php foreach ($g['series'] as $serie): ?>
                            <?php $tot = array_sum($serie['valores']); $hayDatos = $hayDatos || $tot > 0; ?>
                            <span><span class="muestra" style="background:<?= $serie['color'] ?>;"></span><?= htmlspecialchars($serie['nombre']) ?>: <b style="color:var(--texto);">Q <?= number_format($tot, 2) ?></b></span>
                        <?php endforeach; ?>
                        <?php if (count($g['series']) === 2): ?>
                            <span>Neto: <b style="color:var(--texto);">Q <?= number_format(array_sum($g['series'][0]['valores']) - array_sum($g['series'][1]['valores']), 2) ?></b></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!$hayDatos): ?>
                        <p class="sin-datos">Sin movimientos importados en este rango.</p>
                    <?php else: ?>
                        <div class="viz-scroll"><?= self::graficaBarrasAgrupadas($mesesGrafica, $g['series'], $g['titulo']) ?></div>
                        <button type="button" class="tabla-toggle" onclick="document.getElementById('<?= $idTabla ?>').hidden = !document.getElementById('<?= $idTabla ?>').hidden">Ver tabla de datos</button>
                        <table class="datos" id="<?= $idTabla ?>" hidden style="margin-top:10px;">
                            <thead><tr><th>Mes</th>
                                <?php foreach ($g['series'] as $serie): ?><th><?= htmlspecialchars($serie['nombre']) ?></th><?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($mesesGrafica as $mes): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(self::mesCorto($mes)) ?></td>
                                        <?php foreach ($g['series'] as $serie): ?>
                                            <td class="num">Q <?= number_format($serie['valores'][$mes] ?? 0, 2) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h2>Resultados (<?= count($movimientos) ?><?= count($movimientos) === 300 ? '+, mostrando los primeros 300' : '' ?>)</h2>
                <p style="font-size:12px;color:var(--sin-datos);margin-top:-6px;margin-bottom:14px;">
                    Consulta general del estado de cuenta importado — créditos y débitos juntos. "Estado" solo aplica a
                    créditos (si ya se explicó contra un recibo); un débito es un gasto, no algo por conciliar.
                </p>
                <?php if (empty($movimientos)): ?>
                    <p class="sin-datos">No hay movimientos con esos filtros. Si buscas una referencia específica y no aparece, esa línea aún no se ha importado al sistema.</p>
                <?php else: ?>
                    <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Banco</th>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Monto</th>
                                <th>Saldo</th>
                                <th>Referencia</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Recibo(s)</th>
                                <?php if (Auth::esAdministrador()): ?><th>Acciones</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientos as $m): ?>
                                <?php $esDebito = $m['tipo'] === 'debito'; ?>
                                <?php $excluida = (int)($m['excluido'] ?? 0) === 1; ?>
                                <?php $explicadaComoDeposito = !$esDebito && !$m['recibo_numero'] && !$m['recibos_manuales'] && $m['deposito_propio']; ?>
                                <tr class="<?= $excluida ? 'fila-excluida' : ($esDebito ? '' : ($explicadaComoDeposito ? 'fila-propio' : ((int)$m['conciliado'] === 1 ? 'fila-ok' : ((int)$m['recibo_numero'] || $m['recibos_manuales'] ? 'fila-falta' : '')))) ?>">
                                    <td><?= htmlspecialchars(DepositosModel::bancoDeCuenta($m['cuenta']) ?? $m['cuenta']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($m['fecha'])) ?></td>
                                    <td><?= $esDebito ? '🔴 Débito' : '🟢 Crédito' ?></td>
                                    <td class="num">Q <?= number_format((float)$m['monto'], 2) ?></td>
                                    <td class="num"><?= $m['saldo'] !== null ? 'Q ' . number_format((float)$m['saldo'], 2) : '<span style="color:var(--sin-datos);">—</span>' ?></td>
                                    <td><?= $m['referencia'] ? htmlspecialchars($m['referencia']) : '<span style="color:var(--sin-datos);">—</span>' ?></td>
                                    <td><?= $m['descripcion'] ? htmlspecialchars($m['descripcion']) : '<span style="color:var(--sin-datos);">—</span>' ?></td>
                                    <td>
                                        <?php if ($excluida): ?>
                                            <span class="pill falta">🚫 Excluida</span>
                                            <div class="numeros">
                                                <?= htmlspecialchars($m['motivo_exclusion']) ?><br>
                                                <?= htmlspecialchars($m['excluido_por']) ?>, <?= date('d/m/Y', strtotime($m['fecha_exclusion'])) ?>
                                            </div>
                                        <?php elseif ($esDebito): ?>
                                            <span style="color:var(--sin-datos);">— gasto —</span>
                                        <?php elseif ((int)$m['conciliado'] === 1): ?>
                                            <span class="pill ok">✓ Marcada</span>
                                        <?php elseif ($m['recibos_manuales']): ?>
                                            <span class="pill falta">⟳ Parcial</span>
                                        <?php elseif ($explicadaComoDeposito): ?>
                                            <span class="pill propio">🏢 Depósito propio</span>
                                        <?php else: ?>
                                            <span class="pill falta">✗ Sin marcar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($m['recibo_numero']): ?>
                                            <a href="recibospfs.php?action=ver&amp;numero=<?= (int)$m['recibo_numero'] ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$m['recibo_numero'] ?></a>
                                            <?php if (Auth::esAdministrador()): ?><?= self::enlaceDesvincular((int)$m['recibo_numero']) ?><?php endif; ?>
                                            <?php if ($m['carne_automatico']): ?><div class="numeros">carné <?= htmlspecialchars($m['carne_automatico']) ?></div><?php endif; ?>
                                        <?php elseif ($m['recibos_manuales']): ?>
                                            <?php foreach (explode(', ', $m['recibos_manuales']) as $numRecibo): ?>
                                                <div>
                                                    <a href="recibospfs.php?action=ver&amp;numero=<?= (int)$numRecibo ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$numRecibo ?></a>
                                                    <?php if (Auth::esAdministrador()): ?><?= self::enlaceDesvincular((int)$numRecibo) ?><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php elseif ($explicadaComoDeposito): ?>
                                            <div class="numeros">
                                                boleta #<?= htmlspecialchars($m['deposito_propio']) ?><br>
                                                responsable: <?= htmlspecialchars($m['deposito_responsable']) ?><br>
                                                <?php if (abs((float)$m['deposito_efectivo'] - (float)$m['monto']) > 0.01): ?>
                                                    <span style="color:var(--estado-falta-texto);">⚠ boleta Q<?= number_format((float)$m['deposito_efectivo'], 2) ?>, banco Q<?= number_format((float)$m['monto'], 2) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:var(--sin-datos);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (Auth::esAdministrador()): ?>
                                        <td>
                                            <?php if ($excluida): ?>
                                                <a href="conciliacion.php?action=reactivarLinea&amp;id=<?= (int)$m['id'] ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;font-size:12px;">Reactivar</a>
                                            <?php else: ?>
                                                <a href="conciliacion.php?action=excluirLinea&amp;id=<?= (int)$m['id'] ?>" style="color:var(--estado-falta-texto);font-weight:bold;text-decoration:none;font-size:12px;">Excluir</a>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="viz-tooltip" id="vizTooltip"></div>
            <script>
                (function () {
                    const tooltip = document.getElementById('vizTooltip');
                    function mostrar(ev, texto) {
                        tooltip.textContent = texto;
                        tooltip.style.display = 'block';
                        const x = ev.clientX ?? ev.target.getBoundingClientRect().right;
                        const y = ev.clientY ?? ev.target.getBoundingClientRect().top;
                        tooltip.style.left = Math.min(x + 14, window.innerWidth - 250) + 'px';
                        tooltip.style.top = Math.max(y - 10, 10) + 'px';
                    }
                    function ocultar() { tooltip.style.display = 'none'; }
                    // "Exportar CSV": baja la tabla de datos de la gráfica tal
                    // como se ve (separador coma, comillas dobles, BOM para
                    // que Excel respete las tildes).
                    window.exportarTablaCSV = function (idTabla, nombre) {
                        const filas = [...document.getElementById(idTabla).rows].map(tr =>
                            [...tr.cells].map(td => '"' + td.textContent.trim().replace(/"/g, '""') + '"').join(','));
                        const blob = new Blob(['\ufeff' + filas.join('\r\n')], { type: 'text/csv;charset=utf-8' });
                        const a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = nombre;
                        a.click();
                        URL.revokeObjectURL(a.href);
                    };
                    document.querySelectorAll('.viz-mark').forEach(el => {
                        const texto = el.getAttribute('data-tooltip');
                        el.addEventListener('pointermove', ev => mostrar(ev, texto));
                        el.addEventListener('pointerleave', ocultar);
                        el.addEventListener('focus', ev => mostrar(ev, texto));
                        el.addEventListener('blur', ocultar);
                    });
                })();
            </script>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // "2026-11" -> "Nov 2026" (en español, sin depender del locale de PHP).
    private static function mesCorto(string $mes): string {
        [$anio, $m] = explode('-', $mes);
        return substr(self::$meses[(int)$m], 0, 3) . ' ' . $anio;
    }

    // "Q 1,234.56" — formato de montos de la gráfica y su tabla.
    private static function q(float $v): string {
        return 'Q ' . number_format($v, 2);
    }

    // "+Q 1,234.56" / "−Q 1,234.56" (signo menos tipográfico).
    private static function qConSigno(float $v): string {
        return ($v < 0 ? '−' : '+') . 'Q ' . number_format(abs($v), 2);
    }

    // Monto corto para ejes y etiquetas: Q50K, Q2.5K, Q1.2M.
    private static function qCorto(float $v, bool $conSigno = false): string {
        $signo = $conSigno ? ($v < 0 ? '−' : '+') : ($v < 0 ? '−' : '');
        $a = abs($v);
        if ($a >= 1000000) { $t = rtrim(rtrim(number_format($a / 1000000, 1), '0'), '.') . 'M'; }
        elseif ($a >= 1000) { $t = rtrim(rtrim(number_format($a / 1000, 1), '0'), '.') . 'K'; }
        else { $t = number_format($a, 0); }
        return $signo . 'Q' . $t;
    }

    // Escala "redonda" del eje Y: marcas en múltiplos de 1, 2, 2.5 o 5 ×
    // 10ⁿ (0, Q50K, Q100K, Q150K…) en vez de dividir dato_mayor × 1.15
    // en tres (que daba Q55.4K, Q110.8K…). Devuelve [máximo del eje, marcas].
    private static function escalaRedonda(float $maxDato, int $marcasObjetivo = 4): array {
        if ($maxDato <= 0) {
            return [100.0, [0.0, 25.0, 50.0, 75.0, 100.0]];
        }
        $crudo = $maxDato / $marcasObjetivo;
        $magnitud = 10 ** floor(log10($crudo));
        $paso = 10 * $magnitud;
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $magnitud >= $crudo) { $paso = $m * $magnitud; break; }
        }
        $tope = ceil($maxDato / $paso) * $paso;
        $marcas = [];
        for ($v = 0.0; $v <= $tope + $paso / 1000; $v += $paso) { $marcas[] = $v; }
        return [$tope, $marcas];
    }

    // ¿Es el mes de la fecha de corte y el corte no es su último día?
    private static function esMesParcial(string $mes, string $corte): bool {
        return substr($corte, 0, 7) === $mes && $corte < date('Y-m-t', strtotime($mes . '-01'));
    }

    // Columnas apiladas por mes ("Todos" en Movimientos del banco): en cada
    // mes una columna de créditos y otra de débitos; dentro de cada una un
    // segmento por banco en el orden recibido (BANRURAL abajo, BANTRAB
    // encima), con 1px del color del fondo entre segmentos. Debajo de cada
    // mes el neto (Cr − Db) en verde "+" o rojo "−". El mes de la fecha de
    // corte, si está incompleto, va con menos opacidad y "al dd/mm".
    // Tooltip por columna (solo créditos o solo débitos): total y cada
    // banco con monto y %. Cada segmento es un enlace a esos movimientos.
    // $bancos: [['banco', 'cuenta', 'colores' => ['credito','debito'], 'porMes' => ['Y-m' => ['credito','debito']]]]
    private static function graficaColumnasApiladas(array $meses, array $bancos, string $corte, bool $unSoloAnio): string {
        $ancho = 760; $alto = 270;
        $margenIzq = 64; $margenDer = 16; $margenArriba = 22; $margenAbajo = 50;
        $anchoPlot = $ancho - $margenIzq - $margenDer;
        $altoPlot = $alto - $margenArriba - $margenAbajo;
        $n = count($meses);
        if ($n === 0 || empty($bancos)) {
            return '';
        }
        $tipos = ['credito' => 'créditos', 'debito' => 'débitos'];

        $totales = [];
        $maxDato = 0.0;
        foreach ($meses as $mes) {
            foreach ($tipos as $t => $_) {
                $totales[$mes][$t] = array_sum(array_map(fn($b) => (float)$b['porMes'][$mes][$t], $bancos));
                $maxDato = max($maxDato, $totales[$mes][$t]);
            }
        }
        [$tope, $marcas] = self::escalaRedonda($maxDato);

        $anchoBanda = $anchoPlot / $n;
        $separacion = 2; // entre la columna de créditos y la de débitos
        $divisor = 1;    // entre segmentos de una misma columna
        $anchoCol = min(30, ($anchoBanda * 0.7 - $separacion) / 2);
        $anchoGrupo = $anchoCol * 2 + $separacion;
        $pasoEtiqueta = max(1, (int)ceil($n / 12));
        $base = $margenArriba + $altoPlot;

        $svg = '<svg viewBox="0 0 ' . $ancho . ' ' . $alto . '" role="img" aria-label="Créditos y débitos por mes, por banco" style="width:100%;height:auto;font-family:inherit;">';
        $svg .= '<rect x="0" y="0" width="' . $ancho . '" height="' . $alto . '" fill="var(--bg-tarjeta)"/>';

        foreach ($marcas as $v) {
            $y = $base - ($v / $tope) * $altoPlot;
            $svg .= '<line x1="' . $margenIzq . '" y1="' . round($y, 1) . '" x2="' . ($ancho - $margenDer) . '" y2="' . round($y, 1) . '" stroke="var(--tabla-borde)" stroke-width="1"/>';
            $svg .= '<text x="' . ($margenIzq - 8) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="12" fill="var(--texto-muted)">' . self::qCorto($v) . '</text>';
        }

        foreach ($meses as $idx => $mes) {
            $xCentro = $margenIzq + $anchoBanda * $idx + $anchoBanda / 2;
            $nombreMes = self::$meses[(int)substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4);
            $parcial = self::esMesParcial($mes, $corte);
            $cr = $totales[$mes]['credito'];
            $dbt = $totales[$mes]['debito'];
            $neto = $cr - $dbt;
            $primerDia = $mes . '-01';
            $ultimoDia = min(date('Y-m-t', strtotime($primerDia)), $corte);

            // Tooltip por COLUMNA: la de créditos solo muestra créditos y la
            // de débitos solo débitos (mezclar ambos confundía). El neto ya
            // se ve debajo de cada mes.
            $tips = [];
            foreach ($tipos as $t => $etq) {
                $tip = $nombreMes . ($parcial ? ' (al ' . date('d/m', strtotime($corte)) . ')' : '')
                    . "\n" . ucfirst($etq) . ': ' . self::q($totales[$mes][$t]);
                foreach ($bancos as $b) {
                    $v = (float)$b['porMes'][$mes][$t];
                    $pct = $totales[$mes][$t] > 0 ? round($v / $totales[$mes][$t] * 100) : 0;
                    $tip .= "\n   " . $b['banco'] . ': ' . self::q($v) . ' (' . $pct . '%)';
                }
                $tips[$t] = $tip;
            }

            $svg .= '<g' . ($parcial ? ' opacity="0.5"' : '') . '>';
            $ci = 0;
            $yTopMes = $base;
            foreach ($tipos as $t => $etq) {
                $x = $xCentro - $anchoGrupo / 2 + $ci * ($anchoCol + $separacion);
                $ci++;
                $conValor = array_values(array_filter($bancos, fn($b) => (float)$b['porMes'][$mes][$t] > 0));
                $yActual = $base;
                foreach ($conValor as $si => $b) {
                    $v = (float)$b['porMes'][$mes][$t];
                    $altoSeg = ($v / $tope) * $altoPlot;
                    $yTop = $yActual - $altoSeg;
                    $altoDibujo = $si === 0 ? $altoSeg : max(1, $altoSeg - $divisor);
                    $esUltimo = $si === count($conValor) - 1;
                    $r = $esUltimo ? min(4, $anchoCol / 2, $altoDibujo) : 0;
                    $x0 = round($x, 1); $x1 = round($x + $anchoCol, 1);
                    $y0 = round($yTop, 1); $y1 = round($yTop + $altoDibujo, 1);
                    $d = $r > 0
                        ? "M$x0 $y1 V" . round($y0 + $r, 1) . " Q$x0 $y0 " . round($x0 + $r, 1) . " $y0 H" . round($x1 - $r, 1) . " Q$x1 $y0 $x1 " . round($y0 + $r, 1) . " V$y1 Z"
                        : "M$x0 $y1 V$y0 H$x1 V$y1 Z";
                    $url = 'conciliacion.php?' . http_build_query(['action' => 'movimientos', 'cuenta' => $b['cuenta'], 'tipo' => $t, 'desde' => $primerDia, 'hasta' => $ultimoDia]);
                    $aria = self::$meses[(int)substr($mes, 5, 2)] . ', ' . $etq . ' ' . $b['banco'] . ' ' . self::q($v);
                    $svg .= '<a href="' . htmlspecialchars($url) . '" aria-label="' . htmlspecialchars($aria) . '">'
                        . '<path d="' . $d . '" fill="' . $b['colores'][$t] . '" class="viz-mark" style="cursor:pointer;" data-tooltip="' . htmlspecialchars($tips[$t]) . '"/></a>';
                    $yActual = $yTop;
                }
                $yTopMes = min($yTopMes, $yActual);
            }
            $svg .= '</g>';

            if ($parcial) {
                $svg .= '<text x="' . round($xCentro, 1) . '" y="' . round($yTopMes - 6, 1) . '" text-anchor="middle" font-size="11" fill="var(--texto-muted)">al ' . date('d/m', strtotime($corte)) . '</text>';
            }
            if ($idx % $pasoEtiqueta === 0) {
                $etiquetaMes = $unSoloAnio ? substr(self::$meses[(int)substr($mes, 5, 2)], 0, 3) : self::mesCorto($mes);
                $svg .= '<text x="' . round($xCentro, 1) . '" y="' . ($base + 17) . '" text-anchor="middle" font-size="12" fill="var(--texto-muted)">' . htmlspecialchars($etiquetaMes) . '</text>';
                if ($cr > 0 || $dbt > 0) {
                    $svg .= '<text x="' . round($xCentro, 1) . '" y="' . ($base + 34) . '" text-anchor="middle" font-size="11" font-weight="bold" fill="' . ($neto >= 0 ? 'var(--viz-neto-pos)' : 'var(--viz-neto-neg)') . '">' . self::qCorto($neto, true) . '</text>';
                }
            }
        }

        $svg .= '</svg>';
        return $svg;
    }

    // Barras agrupadas por mes (Movimientos del banco): una barra por
    // serie en cada mes — créditos/débitos de un banco, o un banco contra
    // otro en "Todos". Mismo patrón de marca que graficaTendenciaSinMarcar:
    // SVG del lado del servidor, colores del tema, tooltip por barra, 2px
    // de separación entre barras del mismo mes.
    // $series: [['nombre' => ..., 'color' => 'var(--...)', 'valores' => ['Y-m' => float]]]
    private static function graficaBarrasAgrupadas(array $meses, array $series, string $titulo): string {
        $ancho = 760; $alto = 220;
        $margenIzq = 58; $margenDer = 16; $margenArriba = 16; $margenAbajo = 30;
        $anchoPlot = $ancho - $margenIzq - $margenDer;
        $altoPlot = $alto - $margenArriba - $margenAbajo;

        $n = count($meses);
        $k = count($series);
        if ($n === 0 || $k === 0) {
            return '';
        }
        $maxDato = 0.0;
        foreach ($series as $serie) {
            $maxDato = max($maxDato, ...array_values($serie['valores']));
        }
        [$max, $marcas] = self::escalaRedonda($maxDato);

        $anchoBanda = $anchoPlot / $n;
        $separacion = 2;
        $anchoBarra = min(28, ($anchoBanda * 0.7 - $separacion * ($k - 1)) / $k);
        $anchoGrupo = $anchoBarra * $k + $separacion * ($k - 1);
        // Con muchos meses las etiquetas se enciman: se muestra 1 de cada N.
        $pasoEtiqueta = max(1, (int)ceil($n / 12));
        // Un solo año en el rango: el mes basta ("Ene"); si no, "Ene 2026".
        $unSoloAnio = count(array_unique(array_map(fn($m) => substr($m, 0, 4), $meses))) === 1;

        $svg = '<svg viewBox="0 0 ' . $ancho . ' ' . $alto . '" role="img" aria-label="' . htmlspecialchars($titulo) . '" style="width:100%;height:auto;font-family:inherit;">';
        $svg .= '<rect x="0" y="0" width="' . $ancho . '" height="' . $alto . '" fill="var(--bg-tarjeta)"/>';

        foreach ($marcas as $valor) {
            $y = $margenArriba + $altoPlot - ($valor / $max) * $altoPlot;
            $svg .= '<line x1="' . $margenIzq . '" y1="' . round($y, 1) . '" x2="' . ($ancho - $margenDer) . '" y2="' . round($y, 1) . '" stroke="var(--tabla-borde)" stroke-width="1"/>';
            $svg .= '<text x="' . ($margenIzq - 8) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="12" fill="var(--texto-muted)">' . self::qCorto($valor) . '</text>';
        }

        foreach ($meses as $idx => $mes) {
            $xCentro = $margenIzq + $anchoBanda * $idx + $anchoBanda / 2;
            $mesTexto = self::mesCorto($mes);
            $mesEje = $unSoloAnio ? substr(self::$meses[(int)substr($mes, 5, 2)], 0, 3) : $mesTexto;
            foreach ($series as $si => $serie) {
                $valor = (float)($serie['valores'][$mes] ?? 0);
                if ($valor <= 0) {
                    continue;
                }
                $x = $xCentro - $anchoGrupo / 2 + $si * ($anchoBarra + $separacion);
                $altoBarra = ($valor / $max) * $altoPlot;
                $y = $margenArriba + $altoPlot - $altoBarra;
                $r = min(4, $anchoBarra / 2);
                $rx = $altoBarra >= $r * 2 ? round($r, 1) : 0;
                $tip = $mesTexto . ' · ' . $serie['nombre'] . ': Q' . number_format($valor, 2);
                $svg .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($anchoBarra, 1) . '" height="' . round(max(1, $altoBarra), 1) . '" rx="' . $rx . '" fill="' . $serie['color'] . '" class="viz-mark" tabindex="0" data-tooltip="' . htmlspecialchars($tip) . '"><title>' . htmlspecialchars($tip) . '</title></rect>';
            }
            if ($idx % $pasoEtiqueta === 0) {
                $svg .= '<text x="' . round($xCentro, 1) . '" y="' . ($alto - 10) . '" text-anchor="middle" font-size="12" fill="var(--texto-muted)">' . htmlspecialchars($mesEje) . '</text>';
            }
        }

        $svg .= '</svg>';
        return $svg;
    }

    private static function enlaceDesvincular(int $numero): string {
        return ' <a href="conciliacion.php?action=desvincular&amp;recibo=' . $numero . '"'
            . ' style="color:var(--estado-falta-texto);font-size:11.5px;font-weight:bold;text-decoration:none;"'
            . ' title="Deshacer este vínculo para volver a vincular el recibo con la línea correcta">Desvincular</a>';
    }

    // Confirmación de Desvincular: muestra el recibo y la línea a la que
    // está unido, pide motivo y contraseña (igual que Excluir línea).
    public static function mostrarDesvincular(?array $v, array $errores): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Desvincular recibo — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Desvincular recibo de la línea del banco</h1>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>

                <?php if (!empty($errores)): ?>
                    <div class="errores" style="margin-top:14px;">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($v): ?>
                    <p style="font-size:13px;color:var(--texto-muted,var(--sin-datos));margin:14px 0;">
                        El recibo regresa a <b>pendiente</b> y la línea del banco a <b>sin marcar</b>. Después te llevará
                        directo a la vinculación manual para unirlo con la línea correcta. Queda registro de quién lo
                        desvinculó, cuándo y por qué.
                    </p>
                    <div class="fila">
                        <div class="campo resumen-recibo">
                            <div><b>Recibo:</b> #<?= (int)$v['numero'] ?> · carné <?= htmlspecialchars($v['carne']) ?></div>
                            <div><b>Fecha depósito:</b> <?= date('d/m/Y', strtotime($v['fechadep'])) ?></div>
                            <div><b>Monto:</b> Q <?= number_format((float)$v['deposito'], 2) ?></div>
                            <div><b>No. boleta:</b> <?= htmlspecialchars((string)$v['nodeposito']) ?></div>
                            <div><b>Cuenta destino:</b> <?= $v['cuenta_destino'] ? htmlspecialchars(DepositosModel::bancoDeCuenta($v['cuenta_destino']) ?? $v['cuenta_destino']) : '(sin dato)' ?></div>
                        </div>
                        <div class="campo resumen-recibo">
                            <div><b>Línea del banco:</b> #<?= (int)$v['linea_id'] ?></div>
                            <div><b>Banco:</b> <?= htmlspecialchars(DepositosModel::bancoDeCuenta($v['linea_cuenta']) ?? $v['linea_cuenta']) ?></div>
                            <div><b>Fecha:</b> <?= date('d/m/Y', strtotime($v['linea_fecha'])) ?></div>
                            <div><b>Monto:</b> Q <?= number_format((float)$v['linea_monto'], 2) ?></div>
                            <div><b>Referencia:</b> <?= htmlspecialchars($v['linea_referencia'] ?? '—') ?></div>
                            <div><b>Vinculado por:</b> <?= htmlspecialchars($v['vinculado_por'] ?? $v['verificado_por'] ?? '—') ?>
                                <?php $cuando = $v['vinculado_en'] ?? $v['fecha_verificacion']; ?>
                                <?= $cuando ? ', ' . date('d/m/Y H:i', strtotime($cuando)) : '' ?></div>
                        </div>
                    </div>

                    <form method="POST" action="conciliacion.php?action=desvincularConfirmar">
                        <input type="hidden" name="numero" value="<?= (int)$v['numero'] ?>">
                        <fieldset>
                            <legend>Confirmar desvinculación</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="motivo">Motivo</label>
                                    <input type="text" id="motivo" name="motivo" maxlength="200" placeholder="ej. vinculado a la línea equivocada; la correcta es Bantrab 01/11 ref 76633241" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>
                        <button type="submit" class="peligro">Desvincular</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Se muestra cuando un vínculo dispara advertencias (cuenta distinta,
    // boleta que coincide con otra línea, etc.). Reenvía exactamente los
    // mismos campos con ignorar_advertencias=1 si el admin confirma.
    public static function mostrarConfirmarAdvertencias(array $advertencias, string $action, array $campos, string $volverUrl): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Revisar vínculo — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Revisa antes de vincular</h1>

            <div class="card">
                <div class="errores">
                    ⚠️ Este vínculo probablemente está equivocado:
                    <ul>
                        <?php foreach ($advertencias as $a): ?>
                            <li><?= htmlspecialchars($a) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p style="font-size:13px;margin:14px 0;">Todavía <b>no se vinculó nada</b>. Regresa y elige otra línea, o confirma si estás seguro de que es correcto.</p>
                <div class="fila" style="align-items:center;">
                    <a href="<?= htmlspecialchars($volverUrl) ?>" style="font-size:14px;color:var(--acento);font-weight:bold;">← Regresar y elegir otra línea</a>
                    <form method="POST" action="conciliacion.php?action=<?= htmlspecialchars($action) ?>" style="margin-left:auto;">
                        <?php foreach ($campos as $nombre => $valor): ?>
                            <?php if (is_array($valor)): ?>
                                <?php foreach ($valor as $item): ?>
                                    <input type="hidden" name="<?= htmlspecialchars($nombre) ?>[]" value="<?= htmlspecialchars((string)$item) ?>">
                                <?php endforeach; ?>
                            <?php else: ?>
                                <input type="hidden" name="<?= htmlspecialchars($nombre) ?>" value="<?= htmlspecialchars((string)$valor) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <input type="hidden" name="ignorar_advertencias" value="1">
                        <button type="submit" class="peligro">Vincular de todos modos</button>
                    </form>
                </div>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarExcluirLinea(?array $linea, array $errores): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Excluir línea — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Excluir línea del estado de cuenta</h1>

            <div class="card">
                <a href="conciliacion.php?action=movimientos" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Movimientos</a>

                <?php if (!empty($errores)): ?>
                    <div class="errores" style="margin-top:14px;">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($linea): ?>
                    <p style="font-size:13px;color:var(--texto-muted,var(--sin-datos));margin:14px 0;">
                        Esto marca la línea como un error del banco — ya no contará en Comparativo, Consolidado ni
                        Gastos, pero el monto/fecha/referencia originales quedan intactos y la línea sigue visible
                        (tachada) en Movimientos, con el motivo a la vista.
                    </p>
                    <div class="resumen-recibo" style="margin:14px 0;">
                        <div><b>Banco:</b> <?= htmlspecialchars(DepositosModel::bancoDeCuenta($linea['cuenta']) ?? $linea['cuenta']) ?></div>
                        <div><b>Fecha:</b> <?= date('d/m/Y', strtotime($linea['fecha'])) ?></div>
                        <div><b>Tipo:</b> <?= $linea['tipo'] === 'debito' ? 'Débito' : 'Crédito' ?></div>
                        <div><b>Monto:</b> Q <?= number_format((float)$linea['monto'], 2) ?></div>
                        <div><b>Referencia:</b> <?= htmlspecialchars($linea['referencia'] ?? '—') ?></div>
                        <div><b>Descripción:</b> <?= htmlspecialchars($linea['descripcion'] ?? '—') ?></div>
                    </div>

                    <form method="POST" action="conciliacion.php?action=excluirConfirmar">
                        <input type="hidden" name="id" value="<?= (int)$linea['id'] ?>">
                        <fieldset>
                            <legend>Confirmar exclusión</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="motivo">Motivo de la exclusión</label>
                                    <input type="text" id="motivo" name="motivo" maxlength="200" placeholder="ej. crédito aplicado por error, retirado por el banco el ..." required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>
                        <button type="submit" class="peligro">Excluir esta línea</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarReactivarLinea(?array $linea, array $errores): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Reactivar línea — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Reactivar línea del estado de cuenta</h1>

            <div class="card">
                <a href="conciliacion.php?action=movimientos" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Movimientos</a>

                <?php if (!empty($errores)): ?>
                    <div class="errores" style="margin-top:14px;">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($linea): ?>
                    <p style="font-size:13px;color:var(--texto-muted,var(--sin-datos));margin:14px 0;">
                        Esto deshace la exclusión — la línea vuelve a contar en Comparativo, Consolidado y Gastos.
                        El motivo original de la exclusión queda registrado, junto con quién y cuándo la reactivó.
                    </p>
                    <div class="resumen-recibo" style="margin:14px 0;">
                        <div><b>Banco:</b> <?= htmlspecialchars(DepositosModel::bancoDeCuenta($linea['cuenta']) ?? $linea['cuenta']) ?></div>
                        <div><b>Fecha:</b> <?= date('d/m/Y', strtotime($linea['fecha'])) ?></div>
                        <div><b>Monto:</b> Q <?= number_format((float)$linea['monto'], 2) ?></div>
                        <div><b>Excluida por:</b> <?= htmlspecialchars($linea['excluido_por']) ?>, <?= date('d/m/Y H:i', strtotime($linea['fecha_exclusion'])) ?></div>
                        <div><b>Motivo:</b> <?= htmlspecialchars($linea['motivo_exclusion']) ?></div>
                    </div>

                    <form method="POST" action="conciliacion.php?action=reactivarConfirmar">
                        <input type="hidden" name="id" value="<?= (int)$linea['id'] ?>">
                        <fieldset>
                            <legend>Confirmar reactivación</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>
                        <button type="submit">Reactivar esta línea</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Reporte de avance: qué se ha verificado y cuándo, con totales por
    // banco y un desglose automático/manual — responde "¿cómo va quedando
    // el trabajo de conciliación?" sin tener que contar a mano.
    // Gráfica de barras verticales: monto "sin marcar" por mes, últimos N
    // meses — para ver si el rezago de posibles pagos sin reportar crece,
    // se mantiene o baja en el tiempo, no solo un corte puntual del filtro
    // del reporte. Mismo patrón de marca (barras redondeadas, hover con
    // tooltip, color ámbar = mismo que la pill "Sin marcar") que el resto
    // del proyecto (ver Dashboard).
    private static function graficaTendenciaSinMarcar(array $tendencia): string {
        $ancho = 760; $alto = 220;
        $margenIzq = 58; $margenDer = 16; $margenArriba = 16; $margenAbajo = 30;
        $anchoPlot = $ancho - $margenIzq - $margenDer;
        $altoPlot = $alto - $margenArriba - $margenAbajo;

        if (empty($tendencia)) {
            return '';
        }

        $max = max(array_column($tendencia, 'total'));
        $max = $max > 0 ? $max * 1.15 : 100; // 15% de aire arriba de la barra más alta

        $n = count($tendencia);
        $anchoBanda = $anchoPlot / $n;
        $anchoBarra = min(40, $anchoBanda * 0.5);

        $svg = '<svg viewBox="0 0 ' . $ancho . ' ' . $alto . '" role="img" aria-label="Monto sin marcar por mes" style="width:100%;height:auto;font-family:inherit;">';
        $svg .= '<rect x="0" y="0" width="' . $ancho . '" height="' . $alto . '" fill="var(--bg-tarjeta)"/>';

        for ($i = 0; $i <= 3; $i++) {
            $y = $margenArriba + $altoPlot - ($altoPlot * $i / 3);
            $valor = $max * $i / 3;
            $svg .= '<line x1="' . $margenIzq . '" y1="' . round($y, 1) . '" x2="' . ($ancho - $margenDer) . '" y2="' . round($y, 1) . '" stroke="var(--tabla-borde)" stroke-width="1"/>';
            $etiqueta = $valor >= 1000 ? 'Q' . number_format($valor / 1000, 1) . 'K' : 'Q' . number_format($valor, 0);
            $svg .= '<text x="' . ($margenIzq - 8) . '" y="' . round($y + 3, 1) . '" text-anchor="end" font-size="10.5" fill="var(--sin-datos)">' . $etiqueta . '</text>';
        }

        foreach ($tendencia as $idx => $fila) {
            $xCentro = $margenIzq + $anchoBanda * $idx + $anchoBanda / 2;
            $xBarra = $xCentro - $anchoBarra / 2;
            $valor = (float)$fila['total'];
            $altoBarra = $max > 0 ? ($valor / $max) * $altoPlot : 0;
            $y = $margenArriba + $altoPlot - $altoBarra;
            $r = min(4, $anchoBarra / 2, $altoBarra / 2);

            $mesTexto = date('M Y', strtotime($fila['mes'] . '-01'));
            $titulo = ucfirst($mesTexto) . ': Q' . number_format($valor, 2) . ' (' . (int)$fila['cantidad'] . ' línea(s))';

            // rx redondea las 4 esquinas (no solo las de arriba) — aceptable
            // aquí porque las barras son cortas y angostas; se evita si la
            // barra es más baja que 2×radio, para no deformarla.
            $rx = $altoBarra >= $r * 2 ? round($r, 1) : 0;
            $svg .= '<rect x="' . round($xBarra, 1) . '" y="' . round($y, 1) . '" width="' . round($anchoBarra, 1) . '" height="' . round(max(1, $altoBarra), 1) . '" rx="' . $rx . '" fill="var(--estado-falta-texto)" class="viz-mark" tabindex="0" data-tooltip="' . htmlspecialchars($titulo) . '"><title>' . htmlspecialchars($titulo) . '</title></rect>';

            $svg .= '<text x="' . round($xCentro, 1) . '" y="' . ($alto - 10) . '" text-anchor="middle" font-size="10.5" fill="var(--sin-datos)">' . htmlspecialchars(ucfirst($mesTexto)) . '</text>';
        }

        $svg .= '</svg>';
        return $svg;
    }

    public static function mostrarReporte(array $verificados, string $desde, string $hasta, ?string $cuenta, array $resumenMovimientos, array $tendenciaSinMarcar): void {
        $totalMonto = array_sum(array_column($verificados, 'monto'));
        $porBanco = [];
        foreach ($verificados as $v) {
            $b = $v['cuenta_destino'] ?? '(sin dato)';
            $porBanco[$b] = ($porBanco[$b] ?? 0) + (float)$v['monto'];
        }
        $manuales = count(array_filter($verificados, fn($v) => !empty($v['es_manual'])));
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Reporte de verificados — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Reporte de recibos verificados</h1>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
                <form method="GET" action="conciliacion.php" style="margin-top:14px;">
                    <input type="hidden" name="action" value="reporte">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo" style="max-width:180px;">
                            <label for="cuenta">Banco</label>
                            <select id="cuenta" name="cuenta" style="margin-bottom:0;">
                                <option value="">-- Cualquiera --</option>
                                <?php foreach (DepositosModel::cuentas() as $numeroCuenta => $banco): ?>
                                    <option value="<?= htmlspecialchars($numeroCuenta) ?>" <?= $cuenta === $numeroCuenta ? 'selected' : '' ?>><?= htmlspecialchars($banco) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo" style="max-width:180px;">
                            <label for="desde">Verificado desde</label>
                            <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:180px;">
                            <label for="hasta">hasta</label>
                            <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="submit">Filtrar</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="kpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;">
                    <div class="kpi" style="background:var(--bg-pagina);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--texto-muted);margin-bottom:6px;">Recibos verificados</div>
                        <div style="font-size:24px;font-weight:600;color:var(--acento);"><?= count($verificados) ?></div>
                    </div>
                    <div class="kpi" style="background:var(--bg-pagina);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--texto-muted);margin-bottom:6px;">Monto total</div>
                        <div style="font-size:24px;font-weight:600;color:var(--acento);">Q <?= number_format($totalMonto, 2) ?></div>
                    </div>
                    <div class="kpi" style="background:var(--bg-pagina);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--texto-muted);margin-bottom:6px;">Vinculados manualmente</div>
                        <div style="font-size:24px;font-weight:600;color:var(--acento);"><?= $manuales ?></div>
                    </div>
                    <?php foreach ($porBanco as $b => $monto): ?>
                        <div class="kpi" style="background:var(--bg-pagina);border-radius:8px;padding:16px 18px;">
                            <div style="font-size:12px;font-weight:bold;color:var(--texto-muted);margin-bottom:6px;"><?= htmlspecialchars(DepositosModel::bancoDeCuenta($b) ?? $b) ?></div>
                            <div style="font-size:24px;font-weight:600;color:var(--acento);">Q <?= number_format($monto, 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h2>Estado de las líneas del banco (mismo período del filtro)</h2>
                <p style="font-size:12px;color:var(--sin-datos);margin:-4px 0 14px;">
                    "Sin marcar" son probablemente estudiantes que ya transfirieron pero aún no han venido a pedir su recibo, o depósitos propios cuya boleta todavía no se ha ingresado.
                </p>
                <div class="kpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;">
                    <div class="kpi" style="background:var(--estado-ok-bg);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--estado-ok-texto);margin-bottom:6px;">✓ Marcadas</div>
                        <div style="font-size:24px;font-weight:600;color:var(--estado-ok-texto);"><?= $resumenMovimientos['marcada']['cantidad'] ?></div>
                        <div style="font-size:12px;color:var(--estado-ok-texto);">Q <?= number_format($resumenMovimientos['marcada']['total'], 2) ?></div>
                    </div>
                    <div class="kpi" style="background:var(--estado-propio-bg);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--estado-propio-texto);margin-bottom:6px;">🏢 Depósito propio</div>
                        <div style="font-size:24px;font-weight:600;color:var(--estado-propio-texto);"><?= $resumenMovimientos['deposito_propio']['cantidad'] ?></div>
                        <div style="font-size:12px;color:var(--estado-propio-texto);">Q <?= number_format($resumenMovimientos['deposito_propio']['total'], 2) ?></div>
                    </div>
                    <div class="kpi" style="background:var(--estado-falta-bg);border-radius:8px;padding:16px 18px;">
                        <div style="font-size:12px;font-weight:bold;color:var(--estado-falta-texto);margin-bottom:6px;">⟳ Parcial</div>
                        <div style="font-size:24px;font-weight:600;color:var(--estado-falta-texto);"><?= $resumenMovimientos['parcial']['cantidad'] ?></div>
                        <div style="font-size:12px;color:var(--estado-falta-texto);">Q <?= number_format($resumenMovimientos['parcial']['total'], 2) ?></div>
                    </div>
                    <div class="kpi" style="background:var(--estado-falta-bg);border-radius:8px;padding:16px 18px;border:2px solid var(--estado-falta-borde);">
                        <div style="font-size:12px;font-weight:bold;color:var(--estado-falta-texto);margin-bottom:6px;">✗ Sin marcar</div>
                        <div style="font-size:24px;font-weight:600;color:var(--estado-falta-texto);"><?= $resumenMovimientos['sin_marcar']['cantidad'] ?></div>
                        <div style="font-size:12px;color:var(--estado-falta-texto);">Q <?= number_format($resumenMovimientos['sin_marcar']['total'], 2) ?></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>Tendencia de líneas sin marcar (últimos 6 meses)</h2>
                <?php if (empty($tendenciaSinMarcar)): ?>
                    <p class="sin-datos">No hay líneas sin marcar en los últimos 6 meses.</p>
                <?php else: ?>
                    <?= self::graficaTendenciaSinMarcar($tendenciaSinMarcar) ?>
                    <button type="button" class="tabla-toggle" onclick="document.getElementById('tablaTendencia').hidden = !document.getElementById('tablaTendencia').hidden">Ver tabla de datos</button>
                    <table class="datos" id="tablaTendencia" hidden style="margin-top:10px;">
                        <thead><tr><th>Mes</th><th>Líneas sin marcar</th><th>Monto</th></tr></thead>
                        <tbody>
                            <?php foreach ($tendenciaSinMarcar as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars(ucfirst(date('M Y', strtotime($t['mes'] . '-01')))) ?></td>
                                    <td class="num"><?= (int)$t['cantidad'] ?></td>
                                    <td class="num">Q <?= number_format((float)$t['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Detalle</h2>
                <?php if (empty($verificados)): ?>
                    <p class="sin-datos">No hay recibos verificados en este período.</p>
                <?php else: ?>
                    <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Recibo</th>
                                <th>Carné</th>
                                <th>Fecha depósito</th>
                                <th>Monto</th>
                                <th>Banco</th>
                                <th>Verificado por</th>
                                <th>Fecha de verificación</th>
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($verificados as $v): ?>
                                <tr>
                                    <td><a href="recibospfs.php?action=ver&amp;numero=<?= (int)$v['numero'] ?>" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$v['numero'] ?></a></td>
                                    <td><?= htmlspecialchars($v['carne']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($v['fechadep'])) ?></td>
                                    <td class="num">Q <?= number_format((float)$v['monto'], 2) ?></td>
                                    <td><?= $v['cuenta_destino'] ? htmlspecialchars(DepositosModel::bancoDeCuenta($v['cuenta_destino']) ?? $v['cuenta_destino']) : '<span style="color:var(--sin-datos);">(sin dato)</span>' ?></td>
                                    <td><?= htmlspecialchars($v['verificado_por'] ?? '') ?></td>
                                    <td><?= $v['fecha_verificacion'] ? date('d/m/Y H:i', strtotime($v['fecha_verificacion'])) : '—' ?></td>
                                    <td>
                                        <?php if (!empty($v['es_manual'])): ?>
                                            <span class="pill falta">Manual</span>
                                        <?php else: ?>
                                            <span class="pill ok">Automático</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="viz-tooltip" id="vizTooltip"></div>
            <script>
                const tooltip = document.getElementById('vizTooltip');
                function mostrarTooltip(ev, texto) {
                    tooltip.textContent = texto;
                    tooltip.style.display = 'block';
                    const x = ev.clientX ?? ev.target.getBoundingClientRect().right;
                    const y = ev.clientY ?? ev.target.getBoundingClientRect().top;
                    tooltip.style.left = Math.min(x + 14, window.innerWidth - 250) + 'px';
                    tooltip.style.top = Math.max(y - 10, 10) + 'px';
                }
                function ocultarTooltip() { tooltip.style.display = 'none'; }
                document.querySelectorAll('.viz-mark').forEach(el => {
                    const texto = el.getAttribute('data-tooltip');
                    el.addEventListener('pointermove', ev => mostrarTooltip(ev, texto));
                    el.addEventListener('pointerleave', ocultarTooltip);
                    el.addEventListener('focus', ev => mostrarTooltip(ev, texto));
                    el.addEventListener('blur', ocultarTooltip);
                });
            </script>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    private static array $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private static function selectorAnio(string $action, int $anio): void {
        ?>
        <form method="GET" action="conciliacion.php" style="margin-bottom:16px;">
            <input type="hidden" name="action" value="<?= htmlspecialchars($action) ?>">
            <div class="fila" style="align-items:flex-end;">
                <div class="campo" style="max-width:140px;">
                    <label for="anio">Año</label>
                    <select id="anio" name="anio" onchange="this.form.submit()" style="margin-bottom:0;">
                        <?php for ($a = (int)date('Y'); $a >= 2020; $a--): ?>
                            <option value="<?= $a ?>" <?= $a === $anio ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </form>
        <?php
    }

    // $porBanco: [cuenta => ['banco'=>string, 'sistema'=>[mes=>total], 'estadoCuenta'=>[mes=>['credito'=>x,'debito'=>y]]]]
    // (ver ConciliacionController::comparativo).
    public static function mostrarComparativo(int $anio, array $cierreAnio, array $creditoBanrural, array $creditoBantrab): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Comparativo Mensual — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Comparativo Mensual</h1>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
                <p style="font-size:12.5px;color:var(--texto-muted,var(--sin-datos));margin:12px 0 0;">
                    Todo lo que entra por recibo (efectivo o transferencia) termina en el banco — la transferencia
                    directa, y el efectivo cuando se hace la boleta de depósito — así que a fin de año el total de
                    recibos y el total acreditado por los bancos deberían cuadrar.
                </p>
                <?php self::selectorAnio('comparativo', $anio); ?>
            </div>

            <?php
                // Mismas columnas que "Cierre de Año — Resumen Mensual"
                // (Efectivo/Depósitos/Cheques/Total, ver CierresView) para
                // el lado de recibos, más Créditos BANRURAL/BANTRAB y su
                // sumatoria para el lado del banco — así se compara
                // columna por columna en vez de un solo número agregado.
                $totalEfectivo = 0.0; $totalDeposito = 0.0; $totalCheque = 0.0; $totalRecibos = 0.0;
                $totalBanrural = 0.0; $totalBantrab = 0.0;
                foreach ($cierreAnio as $fila) {
                    $totalEfectivo += (float)$fila['efectivo'];
                    $totalDeposito += (float)$fila['deposito'];
                    $totalCheque += (float)$fila['cheque'];
                }
                $totalRecibos = $totalEfectivo + $totalDeposito + $totalCheque;
                $totalBanrural = array_sum($creditoBanrural);
                $totalBantrab = array_sum($creditoBantrab);
                $totalBancos = $totalBanrural + $totalBantrab;
            ?>
            <div class="card">
                <h2>Consolidado BANTRAB + BANRURAL — <?= $anio ?></h2>
                <p style="font-size:12.5px;color:var(--texto-muted,var(--sin-datos));margin:0 0 12px;">
                    Mismas columnas que Cierre de Año (Efectivo/Depósitos/Cheques/Total de recibos) contra los
                    créditos reales de cada banco. A fin de año "Total" (recibos) y "Total bancos" deberían cuadrar
                    — una diferencia grande sostenida probablemente significa efectivo/cheques cobrados que nunca
                    se llevaron al banco, o meses sin estado de cuenta importado todavía.
                </p>
                <div class="tabla-scroll">
                <table>
                    <thead>
                        <tr>
                            <th rowspan="2">Mes</th>
                            <th colspan="4">Recibos</th>
                            <th colspan="3">Estados de cuenta</th>
                        </tr>
                        <tr>
                            <th>Efectivo</th><th>Depósitos</th><th>Cheques</th><th>Total</th>
                            <th>Créditos BANRURAL</th><th>Créditos BANTRAB</th><th>Total bancos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <?php
                                $fila = $cierreAnio[$m];
                                $totalMes = (float)$fila['efectivo'] + (float)$fila['deposito'] + (float)$fila['cheque'];
                                $totalBancosMes = (float)$creditoBanrural[$m] + (float)$creditoBantrab[$m];
                            ?>
                            <tr>
                                <td><?= self::$meses[$m] ?></td>
                                <td class="num">Q <?= number_format($fila['efectivo'], 2) ?></td>
                                <td class="num">Q <?= number_format($fila['deposito'], 2) ?></td>
                                <td class="num">Q <?= number_format($fila['cheque'], 2) ?></td>
                                <td class="num">Q <?= number_format($totalMes, 2) ?></td>
                                <td class="num">Q <?= number_format($creditoBanrural[$m], 2) ?></td>
                                <td class="num">Q <?= number_format($creditoBantrab[$m], 2) ?></td>
                                <td class="num">Q <?= number_format($totalBancosMes, 2) ?></td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:bold;">
                            <td>Total <?= $anio ?></td>
                            <td class="num">Q <?= number_format($totalEfectivo, 2) ?></td>
                            <td class="num">Q <?= number_format($totalDeposito, 2) ?></td>
                            <td class="num">Q <?= number_format($totalCheque, 2) ?></td>
                            <td class="num">Q <?= number_format($totalRecibos, 2) ?></td>
                            <td class="num">Q <?= number_format($totalBanrural, 2) ?></td>
                            <td class="num">Q <?= number_format($totalBantrab, 2) ?></td>
                            <td class="num">Q <?= number_format($totalBancos, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
                </div>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // $porBanco: [cuenta => ['banco'=>string, 'totales'=>[mes=>['credito'=>x,'debito'=>y]]]] (ver
    // ConciliacionController::gastos). Solo informativo — no hay nada en el sistema contra qué comparar un gasto.
    // Grupos de recibos activos con el mismo No. de boleta (mismo banco
    // destino o sin dato). "Sospechosa" = los recibos se registraron en
    // días distintos: casi siempre es la misma constancia presentada otra
    // vez. Las del mismo día suelen ser pagos divididos (hermanos, empresa).
    public static function mostrarBoletasRepetidas(array $grupos, string $desde, string $hasta, bool $soloSospechosas, int $totalSospechosas): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Boletas repetidas — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Boletas repetidas</h1>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
                <p style="font-size:12.5px;color:var(--sin-datos);margin:12px 0 0;">
                    Recibos activos que usan el mismo No. de boleta en el mismo banco destino.
                    <span class="pill falta">Sospechosa</span> = los recibos se registraron en <b>días distintos</b>
                    (probablemente la misma constancia presentada otra vez).
                    <span class="pill propio">Mismo día</span> = normalmente un pago dividido (hermanos, empresa que paga a varios).
                </p>
                <form method="GET" action="conciliacion.php" style="margin-top:14px;">
                    <input type="hidden" name="action" value="boletasRepetidas">
                    <div class="fila" style="align-items:flex-end;">
                        <div class="campo" style="max-width:180px;">
                            <label for="desde">Registrado desde</label>
                            <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:180px;">
                            <label for="hasta">hasta</label>
                            <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta) ?>" style="margin-bottom:0;">
                        </div>
                        <div class="campo" style="max-width:200px;">
                            <label for="solo">Mostrar</label>
                            <select id="solo" name="solo" style="margin-bottom:0;">
                                <option value="">Todas</option>
                                <option value="sospechosas" <?= $soloSospechosas ? 'selected' : '' ?>>Solo sospechosas</option>
                            </select>
                        </div>
                        <div class="campo" style="flex:0 0 auto;">
                            <button type="submit">Filtrar</button>
                        </div>
                    </div>
                </form>
                <p style="margin:14px 0 0;font-size:14px;">
                    <b><?= $totalSospechosas ?></b> sospechosa<?= $totalSospechosas === 1 ? '' : 's' ?> en el período
                    <?php if (!$soloSospechosas): ?> · <b><?= count($grupos) ?></b> boletas repetidas en total<?php endif; ?>
                </p>
            </div>

            <div class="card">
                <?php if (empty($grupos)): ?>
                    <p class="sin-datos">No hay boletas repetidas en este período.</p>
                <?php else: ?>
                    <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Boleta</th><th>Recibo</th><th>Carné</th><th>Mes que paga</th><th>Monto</th>
                                <th>Banco destino</th><th>Registrado</th><th>Cajero</th><th>Foto</th><th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grupos as $g): ?>
                                <?php $filas = count($g['recibos']); ?>
                                <?php foreach ($g['recibos'] as $i => $r): ?>
                                    <tr class="<?= $g['sospechoso'] ? 'fila-falta' : 'fila-propio' ?>">
                                        <?php if ($i === 0): ?>
                                            <td rowspan="<?= $filas ?>" style="vertical-align:top;">
                                                <b><?= htmlspecialchars($g['nodeposito']) ?></b><br>
                                                <?php if ($g['sospechoso']): ?>
                                                    <span class="pill falta">Sospechosa</span>
                                                <?php else: ?>
                                                    <span class="pill propio">Mismo día</span>
                                                <?php endif; ?>
                                                <div class="numeros" style="margin-top:6px;">Suma recibos: Q <?= number_format($g['total'], 2) ?></div>
                                                <?php if ($g['linea']): ?>
                                                    <div class="numeros">
                                                        Banco: Q <?= number_format((float)$g['linea']['monto'], 2) ?>
                                                        (<?= htmlspecialchars(DepositosModel::bancoDeCuenta($g['linea']['cuenta']) ?? $g['linea']['cuenta']) ?>
                                                        <?= date('d/m/Y', strtotime($g['linea']['fecha'])) ?>)
                                                    </div>
                                                    <?php if ($g['excede_linea']): ?>
                                                        <span class="pill falta" title="Los recibos suman más que lo que entró al banco con esa referencia">⚠ Recibos &gt; banco</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="numeros">Sin línea del banco con esa referencia</div>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td><a href="recibospfs.php?action=ver&amp;numero=<?= (int)$r['numero'] ?>" target="_blank" rel="noopener" style="color:var(--acento);font-weight:bold;text-decoration:none;">#<?= (int)$r['numero'] ?></a></td>
                                        <td>
                                            <?= htmlspecialchars($r['carne']) ?>
                                            <?php if ((int)$r['carne_inexistente']): ?>
                                                <br><span class="pill falta" title="Ningún estudiante tiene este carné: el recibo no aparece en el historial de nadie">Carné no existe</span>
                                            <?php else: ?>
                                                <div class="numeros"><?= htmlspecialchars($r['estudiante']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars(self::$meses[(int)$r['mesquepaga']] ?? (string)$r['mesquepaga']) ?></td>
                                        <td class="num">Q <?= number_format((float)$r['deposito'], 2) ?></td>
                                        <td><?= $r['cuenta_destino'] ? htmlspecialchars(DepositosModel::bancoDeCuenta($r['cuenta_destino']) ?? $r['cuenta_destino']) : '<span style="color:var(--sin-datos);">(sin dato)</span>' ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($r['horaregistro'])) ?></td>
                                        <td><?= htmlspecialchars($r['usuario']) ?></td>
                                        <td><?= $r['foto_deposito'] ? '✅' : '<span style="color:var(--estado-falta-texto);font-weight:bold;">No</span>' ?></td>
                                        <td><?= htmlspecialchars($r['estado_transferencia'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarGastos(array $porBanco, int $anio): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Gastos — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Gastos</h1>

            <div class="card">
                <a href="conciliacion.php" style="font-size:13px;color:var(--acento);font-weight:bold;">← Volver a Conciliación</a>
                <p style="font-size:12.5px;color:var(--texto-muted,var(--sin-datos));margin:12px 0 0;">
                    Débitos (dinero que salió) del estado de cuenta ya importado — solo informativo, el sistema no lleva
                    registro de egresos aparte del banco. Para ver el detalle línea por línea de un mes, usa
                    "Movimientos del banco" filtrando por tipo "Solo débitos".
                </p>
                <?php self::selectorAnio('gastos', $anio); ?>
            </div>

            <?php foreach ($porBanco as $cuenta => $datos): ?>
                <?php $totalAnual = 0.0; foreach ($datos['totales'] as $m) { $totalAnual += $m['debito']; } ?>
                <div class="card">
                    <h2><?= htmlspecialchars($datos['banco']) ?> <span style="font-size:12px;color:var(--sin-datos);font-weight:normal;">(cuenta <?= htmlspecialchars($cuenta) ?>)</span></h2>
                    <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr><th>Mes</th><th>Débitos (gasto)</th></tr>
                        </thead>
                        <tbody>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <tr>
                                    <td><?= self::$meses[$m] ?></td>
                                    <td class="num">Q <?= number_format((float)$datos['totales'][$m]['debito'], 2) ?></td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:bold;">
                                <td>Total <?= $anio ?></td>
                                <td class="num">Q <?= number_format($totalAnual, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                    <p style="margin-top:10px;">
                        <a href="conciliacion.php?action=movimientos&amp;cuenta=<?= urlencode($cuenta) ?>&amp;tipo=debito&amp;desde=<?= $anio ?>-01-01&amp;hasta=<?= $anio ?>-12-31" style="font-size:13px;color:var(--acento);font-weight:bold;">Ver detalle de débitos de <?= htmlspecialchars($datos['banco']) ?> →</a>
                    </p>
                </div>
            <?php endforeach; ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }
}
?>
