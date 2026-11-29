<?php
require_once __DIR__ . "/../helpers/Auth.php";
require_once __DIR__ . "/../views/EstudiantesPfsView.php";
require_once __DIR__ . "/../views/RecibosPfsView.php";
require_once __DIR__ . "/../models/RecibosPfsModel.php";
require_once __DIR__ . "/../helpers/Tema.php";

class AdminView {

    private static function estilos(): void {
        ?>
        <style>
            <?php Tema::tokensBase(); ?>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: Arial, sans-serif; background: var(--bg-pagina); padding: 24px; color: var(--texto); }
            .barra {
                display: flex; justify-content: space-between; align-items: center;
                max-width: 700px; margin: 0 auto 16px;
            }
            .barra .usuario { font-size: 13px; color: var(--texto-muted); }
            .barra a { color: var(--acento); text-decoration: none; font-size: 13px; font-weight: bold; margin-left: 16px; }
            <?php Tema::estiloBoton(); ?>
            h1 { font-size: 22px; margin-bottom: 20px; color: var(--acento); text-align: center; }
            .card {
                background: var(--bg-tarjeta); max-width: 700px; margin: 0 auto 24px;
                border-radius: 6px; padding: 24px 28px; box-shadow: 0 1px 4px var(--sombra-tarjeta);
            }
            .accesos {
                display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 16px;
            }
            .acceso {
                background: var(--fila-alterna); border-radius: 8px; padding: 24px 16px; text-align: center;
                text-decoration: none; transition: transform .15s;
            }
            .acceso:hover { transform: translateY(-2px); }
            .acceso .icono { font-size: 28px; margin-bottom: 8px; }
            .acceso .titulo { font-size: 14px; font-weight: bold; color: var(--acento); }
            fieldset { border: 1px solid var(--borde-input); border-radius: 6px; padding: 14px 18px; margin-bottom: 18px; }
            legend { font-size: 13px; font-weight: bold; color: var(--acento); padding: 0 6px; }
            .fila { display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 12px; }
            .campo { flex: 1; min-width: 160px; }
            label { display: block; font-size: 12px; font-weight: bold; color: var(--texto); margin-bottom: 4px; }
            input, select {
                width: 100%; padding: 8px 10px; font-size: 14px;
                border: 1px solid var(--borde-input); border-radius: 4px;
                background: var(--bg-tarjeta); color: var(--texto);
            }
            input:focus, select:focus { outline: none; border-color: var(--acento); }
            button {
                padding: 10px 20px; font-size: 14px; font-weight: bold;
                background: var(--acento); color: #fff; border: none; border-radius: 4px; cursor: pointer;
            }
            button.peligro { background: #b71c1c; width: 100%; padding: 12px; font-size: 15px; }
            button.peligro:hover { background: #8e1515; }
            .errores {
                background: #ffebee; border: 1px solid #e57373; color: #b71c1c;
                padding: 10px 14px; border-radius: 4px; margin-bottom: 18px; font-size: 13px;
            }
            .errores ul { margin: 6px 0 0 18px; }
            .exito {
                background: #e8f5e9; border: 1px solid #81c784; color: #2e7d32;
                padding: 10px 14px; border-radius: 4px; margin-bottom: 18px; font-size: 13px;
            }
            .resumen-recibo {
                background: var(--fila-alterna); border-radius: 6px; padding: 14px 18px; margin-bottom: 18px; font-size: 13px;
            }
            .resumen-recibo div { margin-bottom: 4px; }
            .totales {
                display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px;
                background: var(--fila-alterna); border-radius: 6px; padding: 12px 18px; margin-bottom: 18px; font-size: 14px;
            }
            .totales span.no-coincide { color: #b71c1c; font-weight: bold; }
            .totales span.coincide { color: #2e7d32; font-weight: bold; }
            table { border-collapse: collapse; width: 100%; font-size: 12px; }
            th, td { border: 1px solid var(--tabla-borde); padding: 6px 8px; text-align: left; }
            th { background: var(--tabla-header-bg); color: var(--tabla-header-texto); white-space: nowrap; }
            td { color: var(--texto); }
            tbody tr:nth-child(even) { background: var(--fila-alterna); }
            .tabla-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .sin-datos { color: var(--texto-muted); font-style: italic; padding: 8px 0; }
            .valor-anterior { color: #b71c1c; }
            .valor-nuevo { color: #2e7d32; font-weight: bold; }
            .aviso-fecha {
                background: #fff8e1; border: 1px solid #ffca28; color: #8d6e00;
                padding: 4px 8px; border-radius: 4px; margin-bottom: 4px; font-size: 11px;
            }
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

    public static function mostrarMenu(): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Administración — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Administración</h1>

            <div class="card">
                <div class="accesos">
                    <?php if (Auth::puedeAnularRecibos()): ?>
                        <a class="acceso" href="admin.php?action=anular">
                            <div class="icono">🚫</div>
                            <div class="titulo">Anular Recibo</div>
                        </a>
                    <?php endif; ?>
                    <?php if (Auth::puedeEditarEstudiantes()): ?>
                        <a class="acceso" href="admin.php?action=editar_estudiante">
                            <div class="icono">✏️</div>
                            <div class="titulo">Editar Estudiante</div>
                        </a>
                        <a class="acceso" href="admin.php?action=retiros">
                            <div class="icono">🚪</div>
                            <div class="titulo">Retirar por mora</div>
                        </a>
                    <?php endif; ?>
                    <a class="acceso" href="usuarios.php?action=password">
                        <div class="icono">🔑</div>
                        <div class="titulo">Cambiar Contraseña</div>
                    </a>
                    <a class="acceso" href="admin.php?action=backup">
                        <div class="icono">💾</div>
                        <div class="titulo">Respaldo de Base de Datos</div>
                    </a>
                    <a class="acceso" href="dashboard.php">
                        <div class="icono">📊</div>
                        <div class="titulo">Dashboard de Ingresos</div>
                    </a>
                    <?php if (Auth::esAdministrador()): ?>
                        <a class="acceso" href="panel_admin.php">
                            <div class="icono">🧭</div>
                            <div class="titulo">Panel del Administrador</div>
                        </a>
                        <a class="acceso" href="admin.php?action=editar_recibo">
                            <div class="icono">🧾</div>
                            <div class="titulo">Editar Recibo</div>
                        </a>
                        <a class="acceso" href="admin.php?action=editar_deposito">
                            <div class="icono">🏦</div>
                            <div class="titulo">Editar Depósito</div>
                        </a>
                        <a class="acceso" href="usuarios.php">
                            <div class="icono">👥</div>
                            <div class="titulo">Gestionar Usuarios</div>
                        </a>
                        <a class="acceso" href="accesos.php">
                            <div class="icono">🕓</div>
                            <div class="titulo">Registro de Accesos</div>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Administración → Retirar por mora: estudiantes activos en Grupos que
    // deben N meses o más, con casillas para retirarlos en bloque.
    public static function mostrarRetirosMora(int $minMeses, array $opciones, array $filas, array $recientes, array $errores, ?string $mensaje): void {
        $mesesNombre = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $hasta = fn($f) => $f ? $mesesNombre[(int)substr($f, 5, 2)] . ' ' . substr($f, 0, 4) : '—';
        $fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Retirar por mora — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
            <style>
                .barra, .card { max-width: 1100px; }
                .filtros { display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 14px; }
                .filtros .campo { flex: 0 1 220px; min-width: 160px; }
                .resumen { font-size: 13px; color: var(--texto-muted); margin-bottom: 10px; }
                td.num, th.num { text-align: right; }
                td.chk, th.chk { text-align: center; width: 34px; }
                td.chk input, th.chk input { width: auto; }
                .debe { color: #b71c1c; font-weight: bold; }
                .sin-pagos { color: #8d6e00; font-weight: bold; }
                .acciones-retiro { margin-top: 16px; }
                a.link { color: var(--acento); }
                tr.oculta { display: none; }
            </style>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>🚪 Retirar por mora</h1>

            <div class="card">
                <?php if ($mensaje): ?><div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
                <?php if ($errores): ?>
                    <div class="errores">No se guardó:<ul><?php foreach ($errores as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>

                <form method="GET" class="filtros">
                    <input type="hidden" name="action" value="retiros">
                    <div class="campo">
                        <label for="meses">Deben al menos</label>
                        <select id="meses" name="meses" onchange="this.form.submit()">
                            <?php foreach ($opciones as $op): ?>
                                <option value="<?= $op ?>" <?= $op === $minMeses ? 'selected' : '' ?>><?= $op ?> meses</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="filtro">Buscar (nombre, carné o curso)</label>
                        <input type="search" id="filtro" placeholder="Filtrar la lista...">
                    </div>
                </form>

                <div class="resumen">
                    Estudiantes activos en Grupos que deben <b><?= $minMeses ?> meses o más</b> o que no tienen ningún pago: <b><?= count($filas) ?></b>.
                    Mismo cálculo que Reportes (según el mes que pagan, no la fecha del recibo). Al retirarlos quedan inactivos, salen de su grupo y cuentan en la deserción del Panel.
                    Si uno regresa y se pone al día, se reactiva desde su ficha.
                </div>

                <?php if (!$filas): ?>
                    <div class="sin-datos">No hay estudiantes con <?= $minMeses ?> meses o más de atraso.</div>
                <?php else: ?>
                <form method="POST" action="admin.php?action=retiros_guardar" id="form-retiros">
                    <input type="hidden" name="meses" value="<?= $minMeses ?>">
                    <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th class="chk"><input type="checkbox" id="todos" title="Marcar todos los visibles"></th>
                                <th>Carné</th><th>Estudiante</th><th>Curso</th><th>Plan / jornada</th><th>Teléfono</th>
                                <th>Último pago</th><th>Pagado hasta</th><th class="num">Debe</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($filas as $f):
                            $nombre = trim($f['nombre'] . ' ' . $f['apellidos']);
                            $buscar = mb_strtolower($f['idestudiante'] . ' ' . $nombre . ' ' . ($f['nombrecurso'] ?? ''));
                        ?>
                            <tr data-buscar="<?= htmlspecialchars($buscar) ?>">
                                <td class="chk"><input type="checkbox" name="carnets[]" value="<?= (int)$f['idestudiante'] ?>" class="marca"></td>
                                <td><a class="link" href="estudiantespfs.php?action=ficha&carnet=<?= (int)$f['idestudiante'] ?>" target="_blank"><?= (int)$f['idestudiante'] ?></a></td>
                                <td><?= htmlspecialchars($nombre) ?></td>
                                <td><?= htmlspecialchars($f['nombrecurso'] ?? '—') ?></td>
                                <td><?= htmlspecialchars(EstudiantesPfsModel::nombrePlan($f['plan']) . ' / ' . EstudiantesPfsModel::nombreJornada($f['jornada'])) ?></td>
                                <td><?= htmlspecialchars((string)($f['telefonomovil'] ?? '')) ?></td>
                                <td><?= $fecha($f['ultimo_pago']) ?></td>
                                <td><?= htmlspecialchars($hasta($f['mes_pagado_hasta'])) ?></td>
                                <td class="num"><?= $f['meses_debe'] === null ? '<span class="sin-pagos">Sin pagos</span>' : '<span class="debe">' . (int)$f['meses_debe'] . ' meses</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <fieldset class="acciones-retiro">
                        <legend>Retirar a los marcados (<span id="cuenta">0</span>)</legend>
                        <div class="fila">
                            <div class="campo">
                                <label for="fecha_retiro">Fecha de retiro</label>
                                <input type="date" id="fecha_retiro" name="fecha_retiro" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="campo" style="flex: 2;">
                                <label for="motivo_retiro">Motivo</label>
                                <input type="text" id="motivo_retiro" name="motivo_retiro" minlength="3" maxlength="200" value="Mora: <?= $minMeses ?> meses o más sin pagar" required>
                            </div>
                        </div>
                        <button type="submit" class="peligro">Retirar a los estudiantes marcados</button>
                    </fieldset>
                </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 style="font-size: 15px; color: var(--acento); margin-bottom: 10px;">Retiros recientes</h2>
                <?php if (!$recientes): ?>
                    <div class="sin-datos">Todavía no hay retiros registrados.</div>
                <?php else: ?>
                    <div class="tabla-scroll">
                    <table>
                        <thead><tr><th>Carné</th><th>Estudiante</th><th>Retiro</th><th>Motivo</th><th>Registró</th><th>Estado</th></tr></thead>
                        <tbody>
                        <?php foreach ($recientes as $r): ?>
                            <tr>
                                <td><a class="link" href="estudiantespfs.php?action=ficha&carnet=<?= (int)$r['idestudiante'] ?>"><?= (int)$r['idestudiante'] ?></a></td>
                                <td><?= htmlspecialchars(trim($r['nombre'] . ' ' . $r['apellidos'])) ?></td>
                                <td><?= $fecha($r['fecha_retiro']) ?><?= $r['origen'] === 'lista' ? ' <small>(por mora)</small>' : '' ?></td>
                                <td><?= htmlspecialchars($r['motivo']) ?></td>
                                <td><?= htmlspecialchars($r['retirado_por']) ?></td>
                                <td><?= $r['fecha_reingreso'] ? 'Reingresó el ' . $fecha($r['fecha_reingreso']) : '<a class="link" href="estudiantespfs.php?action=ficha&carnet=' . (int)$r['idestudiante'] . '">Retirado · reactivar desde la ficha</a>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>

            <script>
                (function () {
                    const filtro = document.getElementById('filtro');
                    const todos = document.getElementById('todos');
                    const cuenta = document.getElementById('cuenta');
                    const form = document.getElementById('form-retiros');
                    if (!form) return;
                    const filas = Array.from(form.querySelectorAll('tbody tr'));
                    const contar = () => { cuenta.textContent = form.querySelectorAll('.marca:checked').length; };
                    filtro.addEventListener('input', () => {
                        const t = filtro.value.trim().toLowerCase();
                        filas.forEach(tr => tr.classList.toggle('oculta', t !== '' && !tr.dataset.buscar.includes(t)));
                    });
                    todos.addEventListener('change', () => {
                        filas.forEach(tr => { if (!tr.classList.contains('oculta')) tr.querySelector('.marca').checked = todos.checked; });
                        contar();
                    });
                    form.addEventListener('change', e => { if (e.target.classList.contains('marca')) contar(); });
                    form.addEventListener('submit', e => {
                        const n = form.querySelectorAll('.marca:checked').length;
                        if (n === 0) { e.preventDefault(); alert('Marca al menos un estudiante.'); return; }
                        if (!confirm('¿Retirar a ' + n + ' estudiante(s)? Quedan inactivos y salen de su grupo.')) e.preventDefault();
                    });
                })();
            </script>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarAnular(string $numeroBuscado, ?array $recibo, array $errores, array $anuladosRecientes = []): void {
        $puedeAnular = $recibo && !$recibo['anulado'];
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Anular Recibo — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Anular Recibo</h1>

            <div class="card">
                <?php if (!empty($errores)): ?>
                    <div class="errores">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="GET" action="admin.php">
                    <input type="hidden" name="action" value="anular">
                    <div class="fila">
                        <div class="campo">
                            <label for="numero">Número de recibo</label>
                            <input type="text" id="numero" name="numero" inputmode="numeric" value="<?= htmlspecialchars($numeroBuscado) ?>" autofocus>
                        </div>
                        <div>
                            <button type="submit">Buscar</button>
                        </div>
                    </div>
                </form>

                <?php if ($puedeAnular): ?>
                    <?php $total = $recibo['mensualidad'] + $recibo['inscripcion'] + $recibo['otro']; ?>
                    <div class="resumen-recibo">
                        <div><b>Recibo No.</b> <?= $recibo['numero'] ?>-<?= $recibo['aleatorio'] ?></div>
                        <div><b>Carné:</b> <?= htmlspecialchars($recibo['carne']) ?></div>
                        <div><b>Detalle:</b> <?= htmlspecialchars($recibo['detalle']) ?></div>
                        <div><b>Total:</b> Q <?= number_format($total, 2) ?></div>
                        <div><b>Fecha registro:</b> <?= date('d/m/Y H:i', strtotime($recibo['horaregistro'])) ?></div>
                        <div><b>Registrado por:</b> <?= htmlspecialchars($recibo['usuario']) ?></div>
                    </div>

                    <form method="POST" action="admin.php?action=anular_confirmar">
                        <input type="hidden" name="numero" value="<?= $recibo['numero'] ?>">
                        <fieldset>
                            <legend>Confirmar anulación</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="motivo">Motivo de la anulación</label>
                                    <input type="text" id="motivo" name="motivo" maxlength="200" required>
                                </div>
                            </div>
                        </fieldset>
                        <button type="submit" class="peligro">Anular este recibo</button>
                    </form>
                <?php endif; ?>

                <?php if (!$recibo && !empty($anuladosRecientes)): ?>
                    <fieldset style="margin-top:24px">
                        <legend>Últimos recibos anulados</legend>
                        <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Recibo</th>
                                    <th>Carné</th>
                                    <th>Total</th>
                                    <th>Anulado por</th>
                                    <th>Fecha</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($anuladosRecientes as $a): ?>
                                    <tr>
                                        <td><a href="recibospfs.php?action=ver&amp;numero=<?= (int)$a['numero'] ?>" target="_blank" rel="noopener">#<?= (int)$a['numero'] ?></a></td>
                                        <td><?= htmlspecialchars($a['carne']) ?></td>
                                        <td>Q <?= number_format((float)$a['total'], 2) ?></td>
                                        <td><?= htmlspecialchars($a['anulado_por']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($a['fecha_anulacion'])) ?></td>
                                        <td><?= htmlspecialchars($a['motivo_anulacion']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </fieldset>
                <?php elseif (!$recibo): ?>
                    <p class="sin-datos">Todavía no se ha anulado ningún recibo.</p>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarEditarEstudiante(string $carnetBuscado, ?array $estudiante, array $cursos, array $errores, ?string $mensaje = null, array $editadosRecientemente = []): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Editar Estudiante — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Editar Estudiante</h1>

            <div class="card">
                <?php if ($mensaje): ?>
                    <div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <div class="errores">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="GET" action="admin.php">
                    <input type="hidden" name="action" value="editar_estudiante">
                    <div class="fila">
                        <div class="campo">
                            <label for="carnet">Carné del estudiante</label>
                            <input type="text" id="carnet" name="carnet" inputmode="numeric" value="<?= htmlspecialchars($carnetBuscado) ?>" autofocus>
                        </div>
                        <div>
                            <button type="submit">Buscar</button>
                        </div>
                    </div>
                </form>

                <?php if ($estudiante): ?>
                    <form method="POST" action="admin.php?action=editar_estudiante_guardar">
                        <input type="hidden" name="carnet" value="<?= (int)$estudiante['idestudiante'] ?>">
                        <?php EstudiantesPfsView::camposFormulario($estudiante, $cursos); ?>
                        <fieldset>
                            <legend>Confirmar cambios</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>
                        <button type="submit">Guardar cambios</button>
                    </form>
                <?php endif; ?>

                <?php if (!$estudiante && !empty($editadosRecientemente)): ?>
                    <fieldset style="margin-top:24px">
                        <legend>Últimos estudiantes editados</legend>
                        <p style="font-size:11px;color:var(--texto-muted);margin:0 0 10px;">
                            No hay bitácora de campo por campo para estudiantes (solo queda quién y cuándo) — para ver qué cambió, compara con lo que recuerdes o con el histórico de recibos del carné.
                        </p>
                        <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Carné</th>
                                    <th>Nombre</th>
                                    <th>Editado por</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($editadosRecientemente as $e): ?>
                                    <tr>
                                        <td><a href="admin.php?action=editar_estudiante&amp;carnet=<?= (int)$e['idestudiante'] ?>"><?= (int)$e['idestudiante'] ?></a></td>
                                        <td><?= htmlspecialchars($e['nombre'] . ' ' . $e['apellidos']) ?></td>
                                        <td><?= htmlspecialchars($e['editado_por']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($e['fecha_edicion'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </fieldset>
                <?php elseif (!$estudiante): ?>
                    <p class="sin-datos">Todavía no se ha editado ningún estudiante.</p>
                <?php endif; ?>
            </div>
            <?php EstudiantesPfsView::scriptToggleMenor(); ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarEditarRecibo(string $numeroBuscado, ?array $recibo, array $historial, array $errores, ?string $mensaje = null): void {
        $editable = $recibo && !$recibo['anulado'];
        $meses = RecibosPfsView::meses();

        // Las filas legacy traen fechas '0000-00-00' y numeros de
        // deposito/cheque en 0; ambos se muestran vacios para que el campo no
        // arranque con un valor invalido que el administrador tenga que borrar.
        $texto = fn($valor) => htmlspecialchars((string)($valor ?? ''));
        $fecha = fn($valor) => ($valor && $valor !== '0000-00-00') ? htmlspecialchars((string)$valor) : '';
        $opcional = fn($valor) => ((int)$valor !== 0) ? htmlspecialchars((string)$valor) : '';
        // Casi todo el histórico (recibos anteriores a ~2020) nunca tuvo esta
        // fecha registrada: no es que se haya perdido, nunca existió. El
        // campo sigue siendo obligatorio para guardar (ver validarEdicion),
        // pero sin este aviso el campo vacío se ve igual que un bug del
        // formulario en vez de un hueco del dato original.
        $fechaInvalida = fn($valor) => !$valor || $valor === '0000-00-00';

        // Mismos selects de Día/Mes del pago que "Nuevo Recibo" (más un Año
        // explícito: a diferencia de un recibo nuevo, uno editado puede ser
        // de cualquier año anterior, no siempre el actual). Si viene de un
        // reintento con errores, $recibo ya trae 'diapago'/'mespago'/
        // 'anio_pago' del $_POST (ver AdminController::editarReciboGuardar)
        // y se usan tal cual, para no perder lo que el usuario tecleó.
        if (isset($recibo['diapago'])) {
            $diapago = (int)$recibo['diapago'];
            $mespago = $recibo['mespago'] ?? '';
            $anioPago = $recibo['anio_pago'] ?? '';
        } elseif ($recibo && !$fechaInvalida($recibo['fechadelpago'])) {
            [$anioPago, $mesNum, $diapago] = array_map('intval', explode('-', $recibo['fechadelpago']));
            $mespago = $meses[$mesNum - 1];
        } else {
            $diapago = 0;
            $mespago = '';
            $anioPago = '';
        }
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Editar Recibo — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Editar Recibo</h1>

            <div class="card">
                <?php if ($mensaje): ?>
                    <div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <div class="errores">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="GET" action="admin.php">
                    <input type="hidden" name="action" value="editar_recibo">
                    <div class="fila">
                        <div class="campo">
                            <label for="numero">Número de recibo</label>
                            <input type="text" id="numero" name="numero" inputmode="numeric" value="<?= htmlspecialchars($numeroBuscado) ?>" autofocus>
                        </div>
                        <div>
                            <button type="submit">Buscar</button>
                        </div>
                    </div>
                </form>

                <?php if ($recibo): ?>
                    <div class="resumen-recibo">
                        <div><b>Recibo No.</b> <?= (int)$recibo['numero'] ?>-<?= (int)$recibo['aleatorio'] ?></div>
                        <div><b>Registrado por:</b> <?= $texto($recibo['usuario']) ?></div>
                        <div><b>Hora de registro:</b> <?= $recibo['horaregistro'] ? date('d/m/Y H:i', strtotime($recibo['horaregistro'])) : 'sin registro' ?></div>
                        <div style="color:#777">Estos datos identifican al recibo impreso y no son editables.</div>
                    </div>
                <?php endif; ?>

                <?php if ($editable): ?>
                    <form method="POST" action="admin.php?action=editar_recibo_guardar" enctype="multipart/form-data">
                        <input type="hidden" name="numero" value="<?= (int)$recibo['numero'] ?>">

                        <fieldset>
                            <legend>Estudiante</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="carne">Carné</label>
                                    <input type="text" id="carne" name="carne" inputmode="numeric" maxlength="8" value="<?= $texto($recibo['carne']) ?>" required>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Periodo de pago</legend>
                            <?php if ($fechaInvalida($recibo['fechadelpago'])): ?>
                                <div class="aviso-fecha">⚠️ Este recibo no tiene fecha de pago registrada en el original. Indique día, mes y año correctos para poder guardar.</div>
                            <?php endif; ?>
                            <div class="fila">
                                <div class="campo">
                                    <label for="diapago">Día del pago</label>
                                    <select id="diapago" name="diapago" required>
                                        <option value="">--</option>
                                        <?php for ($d = 1; $d <= 31; $d++): ?>
                                            <option value="<?= $d ?>" <?= ($d === $diapago) ? 'selected' : '' ?>><?= $d ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="mespago">Mes del pago</label>
                                    <select id="mespago" name="mespago" required>
                                        <option value="">--</option>
                                        <?php foreach ($meses as $m): ?>
                                            <option value="<?= $m ?>" <?= ($m === $mespago) ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="anio_pago">Año del pago</label>
                                    <input type="number" id="anio_pago" name="anio_pago" min="2000" max="2999" value="<?= htmlspecialchars((string)$anioPago) ?>" required>
                                </div>
                                <div class="campo">
                                    <label for="mesquepaga">Mes que paga</label>
                                    <select id="mesquepaga" name="mesquepaga" required>
                                        <option value="">--</option>
                                        <?php foreach ($meses as $i => $m): ?>
                                            <option value="<?= $i + 1 ?>" <?= ((int)$recibo['mesquepaga'] === $i + 1) ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Cargos</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="mensualidad">Mensualidad</label>
                                    <input type="number" id="mensualidad" name="mensualidad" step="0.01" min="0" value="<?= $texto($recibo['mensualidad']) ?>" class="monto-cargo">
                                </div>
                                <div class="campo">
                                    <label for="inscripcion">Inscripción</label>
                                    <input type="number" id="inscripcion" name="inscripcion" step="0.01" min="0" value="<?= $texto($recibo['inscripcion']) ?>" class="monto-cargo">
                                </div>
                                <div class="campo">
                                    <label for="otro">Otro</label>
                                    <input type="number" id="otro" name="otro" step="0.01" min="0" value="<?= $texto($recibo['otro']) ?>" class="monto-cargo">
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="detalle">Detalle</label>
                                    <input type="text" id="detalle" name="detalle" maxlength="90" value="<?= $texto($recibo['detalle']) ?>" required>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Forma de pago</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="efectivo">Efectivo</label>
                                    <input type="number" id="efectivo" name="efectivo" step="0.01" min="0" value="<?= $texto($recibo['efectivo']) ?>" class="monto-pagado">
                                </div>
                                <div class="campo">
                                    <label for="deposito">Depósito</label>
                                    <input type="number" id="deposito" name="deposito" step="0.01" min="0" value="<?= $texto($recibo['deposito']) ?>" class="monto-pagado">
                                </div>
                                <div class="campo">
                                    <label for="cheque">Cheque</label>
                                    <input type="number" id="cheque" name="cheque" step="0.01" min="0" value="<?= $texto($recibo['cheque']) ?>" class="monto-pagado">
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="nodeposito">No. de depósito</label>
                                    <input type="text" id="nodeposito" name="nodeposito" inputmode="numeric" maxlength="12" value="<?= $opcional($recibo['nodeposito']) ?>">
                                </div>
                                <div class="campo">
                                    <label for="fechadep">Fecha de depósito</label>
                                    <?php if ($fechaInvalida($recibo['fechadep'])): ?>
                                        <div class="aviso-fecha">⚠️ No hay fecha registrada en el recibo original<?= (float)$recibo['deposito'] > 0 ? '. Indique la fecha correcta para poder guardar' : '' ?>.</div>
                                    <?php endif; ?>
                                    <input type="date" id="fechadep" name="fechadep" value="<?= $fecha($recibo['fechadep']) ?>">
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="nocheque">No. de cheque</label>
                                    <input type="text" id="nocheque" name="nocheque" inputmode="numeric" maxlength="12" value="<?= $opcional($recibo['nocheque']) ?>">
                                </div>
                                <div class="campo">
                                    <label for="banco">Banco de origen</label>
                                    <select id="banco" name="banco">
                                        <option value="">-- Seleccione el banco --</option>
                                        <?php foreach (RecibosPfsView::bancos() as $b): ?>
                                            <option value="<?= htmlspecialchars($b) ?>" <?= ($b === ($recibo['banco'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="cuenta_destino">Cuenta que recibió la transferencia</label>
                                    <select id="cuenta_destino" name="cuenta_destino">
                                        <option value="">-- Seleccione la cuenta --</option>
                                        <?php foreach (DepositosModel::cuentas() as $numero => $bancoCuenta): ?>
                                            <option value="<?= htmlspecialchars($numero) ?>" <?= ((string)$numero === ($recibo['cuenta_destino'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($bancoCuenta) ?> — <?= htmlspecialchars($numero) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="foto_deposito">Foto del depósito/transferencia (opcional, máx. 2 MB)</label>
                                    <?php if (!empty($recibo['foto_deposito'])): ?>
                                        <div style="font-size:12px; margin-bottom:6px;">
                                            <a href="uploads/recibos/<?= urlencode($recibo['foto_deposito']) ?>" target="_blank" rel="noopener">Ver comprobante actual</a>
                                            — si no seleccionas un archivo nuevo, se conserva este.
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" id="foto_deposito" name="foto_deposito" accept="image/jpeg,image/png,image/webp">
                                </div>
                            </div>
                        </fieldset>

                        <div class="totales">
                            <span>Total a cobrar: Q <span id="totalCargos">0.00</span></span>
                            <span>Total pagado: <span id="totalPagado" class="coincide">Q 0.00</span></span>
                        </div>

                        <fieldset>
                            <legend>Confirmar cambios</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="motivo">Motivo de la edición</label>
                                    <input type="text" id="motivo" name="motivo" maxlength="200" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>

                        <button type="submit">Guardar cambios</button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($historial)): ?>
                    <fieldset style="margin-top:24px">
                        <legend><?= $recibo ? 'Ediciones anteriores' : 'Bitácora — últimas ediciones de recibos' ?></legend>
                        <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <?php if (!$recibo): ?><th>Recibo</th><?php endif; ?>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Campo</th>
                                    <th>Antes</th>
                                    <th>Después</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial as $h): ?>
                                    <tr>
                                        <?php if (!$recibo): ?>
                                            <td><a href="admin.php?action=editar_recibo&amp;numero=<?= (int)$h['numero'] ?>">#<?= (int)$h['numero'] ?></a></td>
                                        <?php endif; ?>
                                        <td><?= date('d/m/Y H:i', strtotime($h['fecha'])) ?></td>
                                        <td><?= htmlspecialchars($h['usuario']) ?></td>
                                        <td><?= htmlspecialchars(RecibosPfsModel::etiquetaCampo($h['campo'])) ?></td>
                                        <td class="valor-anterior"><?= htmlspecialchars($h['valor_anterior']) ?></td>
                                        <td class="valor-nuevo"><?= htmlspecialchars($h['valor_nuevo']) ?></td>
                                        <td><?= htmlspecialchars($h['motivo']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </fieldset>
                <?php elseif (!$recibo): ?>
                    <p class="sin-datos">Todavía no se ha editado ningún recibo.</p>
                <?php endif; ?>
            </div>

            <?php if ($editable): ?>
                <script>
                    // Mismo control que el formulario de creación: los cargos y
                    // las formas de pago deben cuadrar antes de guardar.
                    function recalcularTotales() {
                        const suma = sel => Array.from(document.querySelectorAll(sel))
                            .reduce((t, el) => t + (parseFloat(el.value) || 0), 0);

                        const totalCargos = suma('.monto-cargo');
                        const totalPagado = suma('.monto-pagado');

                        document.getElementById('totalCargos').textContent = totalCargos.toFixed(2);
                        const spanPagado = document.getElementById('totalPagado');
                        spanPagado.textContent = 'Q ' + totalPagado.toFixed(2);
                        spanPagado.className = Math.abs(totalCargos - totalPagado) < 0.01 ? 'coincide' : 'no-coincide';
                    }

                    document.querySelectorAll('.monto-cargo, .monto-pagado')
                        .forEach(el => el.addEventListener('input', recalcularTotales));
                    recalcularTotales();
                </script>
            <?php endif; ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    // Mismo patrón que mostrarEditarRecibo(): búsqueda primero, formulario
    // de edición solo si se encontró, motivo + contraseña obligatorios, e
    // historial de cambios debajo. nodeposito nunca se edita aquí (ver
    // DepositosModel::$camposEditables) — es la llave con la que se busca.
    public static function mostrarEditarDeposito(string $nodepositoBuscado, ?array $deposito, array $historial, array $errores, ?string $mensaje = null): void {
        $texto = fn($campo, $default = '') => htmlspecialchars((string)($deposito[$campo] ?? $default));
        $cuentaSel = $deposito['cuenta'] ?? '';
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Editar Depósito — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Editar Depósito</h1>

            <div class="card">
                <?php if ($mensaje): ?>
                    <div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <div class="errores">
                        ⚠️ <ul>
                            <?php foreach ($errores as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="GET" action="admin.php">
                    <input type="hidden" name="action" value="editar_deposito">
                    <div class="fila">
                        <div class="campo">
                            <label for="nodeposito">No. de depósito</label>
                            <input type="text" id="nodeposito" name="nodeposito" inputmode="numeric" value="<?= htmlspecialchars($nodepositoBuscado) ?>" autofocus>
                        </div>
                        <div>
                            <button type="submit">Buscar</button>
                        </div>
                    </div>
                </form>

                <?php if ($deposito): ?>
                    <div class="resumen-recibo">
                        <div><b>Depósito No.</b> <?= htmlspecialchars($deposito['nodeposito']) ?></div>
                        <div><b>Registrado por:</b> <?= $texto('usuario') ?></div>
                        <div><b>Hora de registro:</b> <?= $deposito['horaregistro'] ? date('d/m/Y H:i', strtotime($deposito['horaregistro'])) : 'sin registro' ?></div>
                        <div style="color:#777">El número de depósito no se puede editar aquí (es la llave con la que se busca). Si se digitó mal, bórralo y vuelve a capturarlo.</div>
                    </div>

                    <form method="POST" action="admin.php?action=editar_deposito_guardar" enctype="multipart/form-data">
                        <input type="hidden" name="nodeposito" value="<?= htmlspecialchars($deposito['nodeposito']) ?>">

                        <fieldset>
                            <legend>Datos del depósito</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="fechadep">Fecha de depósito</label>
                                    <input type="date" id="fechadep" name="fechadep" value="<?= $texto('fechadep') ?>" required>
                                </div>
                                <div class="campo">
                                    <label for="cuenta">Cuenta</label>
                                    <select id="cuenta" name="cuenta" required>
                                        <option value="">-- Seleccione --</option>
                                        <?php foreach (DepositosModel::cuentas() as $numero => $banco): ?>
                                            <option value="<?= htmlspecialchars($numero) ?>" <?= $numero === $cuentaSel ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($numero) ?> — <?= htmlspecialchars($banco) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="correspondiente">Correspondiente a</label>
                                    <input type="date" id="correspondiente" name="correspondiente" value="<?= $texto('correspondiente') ?>" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="efectivo">Efectivo</label>
                                    <input type="number" id="efectivo" name="efectivo" step="0.01" min="0" value="<?= $texto('efectivo', '0.00') ?>">
                                </div>
                                <div class="campo">
                                    <label for="chpropio">Cheque propio banco</label>
                                    <input type="number" id="chpropio" name="chpropio" step="0.01" min="0" value="<?= $texto('chpropio', '0.00') ?>">
                                </div>
                                <div class="campo">
                                    <label for="chotrobanco">Cheque otros bancos</label>
                                    <input type="number" id="chotrobanco" name="chotrobanco" step="0.01" min="0" value="<?= $texto('chotrobanco', '0.00') ?>">
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="responsable">Responsable</label>
                                    <input type="text" id="responsable" name="responsable" maxlength="30" value="<?= $texto('responsable') ?>" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="foto_boleta">Foto de la boleta</label>
                                    <?php if (!empty($deposito['foto_boleta'])): ?>
                                        <div style="margin-bottom:6px;">
                                            <a href="uploads/depositos/<?= urlencode($deposito['foto_boleta']) ?>" target="_blank" rel="noopener">Ver foto actual</a>
                                        </div>
                                    <?php else: ?>
                                        <div style="margin-bottom:6px;color:var(--texto-muted);">Este depósito no tiene foto.</div>
                                    <?php endif; ?>
                                    <input type="file" id="foto_boleta" name="foto_boleta" accept="image/jpeg,image/png,image/webp">
                                    <div style="font-size:11px;color:var(--texto-muted);margin-top:4px;">
                                        Solo si la foto subida originalmente no era la correcta — deja este campo vacío para conservar la que ya tiene.
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Confirmar cambios</legend>
                            <div class="fila">
                                <div class="campo">
                                    <label for="motivo">Motivo de la edición</label>
                                    <input type="text" id="motivo" name="motivo" maxlength="200" required>
                                </div>
                            </div>
                            <div class="fila">
                                <div class="campo">
                                    <label for="password_actual">Tu contraseña</label>
                                    <input type="password" id="password_actual" name="password_actual" required>
                                </div>
                            </div>
                        </fieldset>

                        <button type="submit">Guardar cambios</button>
                    </form>
                    <script>
                    // "Correspondiente a" no puede ser posterior a la fecha de depósito
                    // (el servidor también lo valida).
                    (function () {
                        const dep = document.getElementById('fechadep');
                        const cor = document.getElementById('correspondiente');
                        if (!dep || !cor) return;
                        function revisar() {
                            cor.max = dep.value || '';
                            cor.setCustomValidity(dep.value && cor.value && cor.value > dep.value
                                ? '"Correspondiente a" no puede ser posterior a la fecha de depósito.' : '');
                        }
                        dep.addEventListener('change', revisar);
                        cor.addEventListener('change', revisar);
                        cor.addEventListener('input', revisar);
                        revisar();
                    })();
                    </script>

                <?php endif; ?>

                <?php if (!empty($historial)): ?>
                    <fieldset style="margin-top:24px">
                        <legend><?= $deposito ? 'Ediciones anteriores' : 'Bitácora — últimas ediciones de depósitos' ?></legend>
                        <div class="tabla-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <?php if (!$deposito): ?><th>No. Depósito</th><?php endif; ?>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Campo</th>
                                    <th>Antes</th>
                                    <th>Después</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial as $h): ?>
                                    <tr>
                                        <?php if (!$deposito): ?>
                                            <td><a href="admin.php?action=editar_deposito&amp;nodeposito=<?= urlencode($h['nodeposito']) ?>"><?= htmlspecialchars($h['nodeposito']) ?></a></td>
                                        <?php endif; ?>
                                        <td><?= date('d/m/Y H:i', strtotime($h['fecha'])) ?></td>
                                        <td><?= htmlspecialchars($h['usuario']) ?></td>
                                        <td><?= htmlspecialchars(DepositosModel::etiquetaCampo($h['campo'])) ?></td>
                                        <td class="valor-anterior"><?= htmlspecialchars($h['valor_anterior']) ?></td>
                                        <td class="valor-nuevo"><?= htmlspecialchars($h['valor_nuevo']) ?></td>
                                        <td><?= htmlspecialchars($h['motivo']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </fieldset>
                <?php elseif (!$deposito): ?>
                    <p class="sin-datos">Todavía no se ha editado ningún depósito.</p>
                <?php endif; ?>
            </div>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }

    public static function mostrarBackup(?string $error = null, ?string $mensaje = null, array $historial = []): void {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Respaldo de Base de Datos — CETECPRO</title>
            <?php Tema::scriptInicial(); ?>
            <?php self::estilos(); ?>
            <style>
                .ok { color: #2e7d32; }
                .fallo { color: #b71c1c; }
            </style>
        </head>
        <body>
            <?php self::barra(); ?>
            <h1>Respaldo de Base de Datos</h1>

            <div class="card">
                <?php if ($mensaje): ?>
                    <div class="exito">✅ <?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="errores">⚠️ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <p style="font-size:13px; color:#555; margin-bottom:18px;">
                    Genera una copia completa de la base de datos en este momento y la sube
                    a la nube, sin descargar ningún archivo en este equipo.
                </p>

                <form method="POST" action="admin.php?action=backup_generar">
                    <button type="submit">Generar backup</button>
                </form>
            </div>

            <?php if (!empty($historial)): ?>
                <div class="card">
                    <fieldset>
                        <legend>Historial de respaldos</legend>
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Origen</th>
                                    <th>Usuario</th>
                                    <th>💾 Disco</th>
                                    <th>☁️ Nube</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial as $h): ?>
                                    <tr title="<?= htmlspecialchars($h['detalle_error'] ?? '') ?>">
                                        <td><?= date('d/m/Y H:i', strtotime($h['fecha'])) ?></td>
                                        <td><?= $h['origen'] === 'automatico' ? '⏰ Automático' : '🖱️ Manual' ?></td>
                                        <td><?= htmlspecialchars($h['usuario'] ?? 'Sistema') ?></td>
                                        <td class="<?= $h['disco_local'] ? 'ok' : 'fallo' ?>"><?= $h['disco_local'] ? '✅' : '❌' ?></td>
                                        <td class="<?= $h['nube'] ? 'ok' : 'fallo' ?>"><?= $h['nube'] ? '✅' : '❌' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </fieldset>
                </div>
            <?php endif; ?>
            <?php Tema::script(); ?>
        </body>
        </html>
        <?php
    }
}
?>
