<?php
require_once "models/PanelAdminModel.php";
require_once "models/EstudiantesPfsModel.php";
require_once "views/PanelAdminView.php";
require_once __DIR__ . "/../helpers/Auth.php";
require_once __DIR__ . "/../config/Conexion.php";

// Panel del Administrador: alertas de depósitos/conciliación, ingreso
// mensual por curso, inscritos del año siguiente y deserción. Solo
// administrador (muestra montos de todos los cursos).
class PanelAdminController {

    private const TIPOS_ALERTA = ['todas', 'depositar', 'importar', 'verificar'];

    public function handle() {
        Auth::requerirRol([Auth::ROL_ADMINISTRADOR]);
        $db = Conexion::conectar();

        $anioActual = (int)date('Y');
        $anio = fn($clave, $def) => (isset($_GET[$clave]) && ctype_digit((string)$_GET[$clave])
            && (int)$_GET[$clave] >= 2020 && (int)$_GET[$clave] <= $anioActual + 1) ? (int)$_GET[$clave] : $def;

        $tipoAlerta = in_array($_GET['alerta'] ?? '', self::TIPOS_ALERTA, true) ? $_GET['alerta'] : 'todas';
        $anioIngresos = $anio('anio', $anioActual);
        $anioInscritos = $anio('inscritos', $anioActual + 1);
        $cohorte = $anio('cohorte', $anioActual);

        $alertas = PanelAdminModel::alertas($db);
        if ($tipoAlerta !== 'todas') {
            $alertas['lista'] = array_values(array_filter($alertas['lista'], fn($a) => $a['tipo'] === $tipoAlerta));
        }

        PanelAdminView::mostrar([
            'alertas' => $alertas,
            'tipoAlerta' => $tipoAlerta,
            'anioIngresos' => $anioIngresos,
            'ingresos' => PanelAdminModel::ingresosPorCurso($db, $anioIngresos),
            'anioInscritos' => $anioInscritos,
            'inscritos' => PanelAdminModel::inscritosAnio($db, $anioInscritos),
            'cohorte' => $cohorte,
            'desercion' => PanelAdminModel::desercion($db, $cohorte),
            'anioActual' => $anioActual,
        ]);
    }
}
?>
