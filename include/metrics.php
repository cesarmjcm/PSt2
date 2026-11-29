<?php
$actividades = [];
$errorMessage = '';
$totalActividades = 0;
$totalParticipantes = 0;
$municipiosActivos = [];
// Lista liviana de actividades que se le entrega al JavaScript para calcular el resumen del mes.
$actividadesJs = [];

$actividadesMesActual = 0;
$actividadesMesAnterior = 0;
$mesActual = (int) date('n');
$anioActual = (int) date('Y');
$mesAnteriorNum = $mesActual === 1 ? 12 : $mesActual - 1;
$anioMesAnterior = $mesActual === 1 ? $anioActual - 1 : $anioActual;

$metaParticipantes = 2000;
try {
    require_once __DIR__ . '/../modelos/actividad.php';
    $actividadModel = new Actividad();
   
    $actividades = $actividadModel->mostrarActividadesCompletas(esAdministrador() ? null : (int) ((guardian_idBibliotecaSesion())));
    $totalActividades = count($actividades);

    foreach ($actividades as $actividad) {
        $actividadesJs[] = [
            'id'             => (isset($actividad['id']) ? (int) $actividad['id'] : 0),
            'fecha'          => (isset($actividad['fecha']) ? substr((string) $actividad['fecha'], 0, 10) : ''),
            'fecha_original' => (!empty($actividad['fecha_original']) ? substr((string) $actividad['fecha_original'], 0, 10) : ''),
            'estado'         => (isset($actividad['estado']) ? strtolower(trim((string) $actividad['estado'])) : 'pendiente')
        ];
        $totalParticipantes += intval((isset($actividad['participantes']) ? $actividad['participantes'] : (0)));
        if (!empty($actividad['municipio'])) {
            $municipiosActivos[$actividad['municipio']] = true;
        }
        if (!empty($actividad['fecha'])) {
            $timestamp = strtotime($actividad['fecha']);
            $mesActividad = (int) date('n', $timestamp);
            $anioActividad = (int) date('Y', $timestamp);
    
            if ($mesActividad === $mesActual && $anioActividad === $anioActual) {
                $actividadesMesActual++;
            } elseif ($mesActividad === $mesAnteriorNum && $anioActividad === $anioMesAnterior) {
                $actividadesMesAnterior++;
            }
        }
    }
    }
 catch (Exception $e) {
    $errorMessage = $e->getMessage();
}
if($actividadesMesAnterior > 0){
    $porcentajeactividades = (($actividadesMesActual - $actividadesMesAnterior) / $actividadesMesAnterior) * 100;
}
else{
    $porcentajeactividades = $actividadesMesActual > 0 ? 100 : 0;
}
$signoActividades = $porcentajeactividades >= 0 ? '+' : '';


$porcentajeParticipantes = $metaParticipantes > 0
    ? ($totalParticipantes / $metaParticipantes) * 100
    : 0;

$actividadesJson = json_encode($actividadesJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($actividadesJson === false) {
    $actividadesJson = '[]';
}
 ?>

<main class="dashboard-container">
        <h1 class="dashboard__title">Panel de Control: Red de Bibliotecas</h1>


        <section class="metrics-grid">
            <div class="metric-card">
                <div class="metric-info">
                    <h3>Total Actividades</h3>
                    <p class="metric-value"><?php echo $totalActividades > 0 ? $totalActividades : '-'; ?></p>
                    <span class="metric-delta"><?php echo $signoActividades . number_format($porcentajeactividades, 2) . '%'; ?> mas que el mes anterior</span>
                </div>
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="metric-card">
                <div class="metric-info">
                    <h3>Participantes</h3>
                    <p class="metric-value"><?php echo $totalParticipantes > 0 ? $totalParticipantes : '-'; ?></p>
                    <span class="metric-delta">Meta: <?php echo number_format($metaParticipantes, 0, ',', '.'); ?> (<?php echo number_format($porcentajeParticipantes, 1); ?>%)</span>
                </div>
                <i class="fas fa-users"></i>
            </div>
            <div class="metric-card">
                <div class="metric-info">
                    <h3>Municipios Activos</h3>
                    <p class="metric-value"><?php echo count($municipiosActivos) > 0 ? count($municipiosActivos) : '-'; ?></p>
                    <span class="metric-delta">Cobertura Total</span>
                </div>
                <i class="fas fa-map-marker-alt"></i>
            </div>
        </section>

        <!-- Resumen de estados del mes actual. Los números y la barra los calcula el JavaScript de más abajo. -->
        <h2 class="dashboard__subtitle">Actividades de <span id="estadoMesNombre"></span></h2>
        <section class="estado-mes" id="estadoMes">
            <div class="estado-mes__header">
                <div class="estado-mes__total">
                    <span class="estado-mes__total-num" id="estadoMesTotal">0</span>
                    <span class="estado-mes__total-text">actividades este mes</span>
                </div>
                <span class="estado-mes__resumen" id="estadoMesResumen"></span>
            </div>

            <div class="estado-mes__bar" id="estadoMesBar" role="img" aria-label="Distribución de las actividades del mes por estado">
                <div class="estado-mes__seg estado-mes__seg--ejecutada" data-estado="ejecutada"></div>
                <div class="estado-mes__seg estado-mes__seg--cancelada" data-estado="cancelada"></div>
                <div class="estado-mes__seg estado-mes__seg--reprogramada" data-estado="reprogramada"></div>
                <div class="estado-mes__seg estado-mes__seg--pendiente" data-estado="pendiente"></div>
                <div class="estado-mes__seg estado-mes__seg--confirmada" data-estado="confirmada"></div>
                <div class="estado-mes__vacio" id="estadoMesVacio" hidden>Sin actividades este mes</div>
            </div>

            <ul class="estado-mes__leyenda">
                <li><span class="estado-mes__punto estado-mes__punto--ejecutada"></span>Ejecutadas <strong id="estadoMesEjecutada">0</strong></li>
                <li><span class="estado-mes__punto estado-mes__punto--cancelada"></span>Canceladas <strong id="estadoMesCancelada">0</strong></li>
                <li><span class="estado-mes__punto estado-mes__punto--reprogramada"></span>Reprogramadas <strong id="estadoMesReprogramada">0</strong></li>
                <li><span class="estado-mes__punto estado-mes__punto--pendiente"></span>Pendientes <strong id="estadoMesPendiente">0</strong></li>
                <li><span class="estado-mes__punto estado-mes__punto--confirmada"></span>Confirmado para ejecutar <strong id="estadoMesConfirmada">0</strong></li>
            </ul>
        </section>

        <div class="content-wrapper">
            <div class="actions-bar">
                <button type="button" class="btn-primary" id="btnNuevaActividad"><i class="fas fa-plus"></i> Nueva Actividad</button>
                <div class="search-box">

            </div>

            
        </div>
    </main>

<script>
// Resumen de estados del mes: el JavaScript recibe todas las actividades y las clasifica.
(function () {
    var actividades = <?php echo $actividadesJson; ?>;
    var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    var ESTADOS = ['ejecutada', 'cancelada', 'reprogramada', 'pendiente', 'confirmada'];
    var ETIQUETAS = {
        ejecutada: 'Ejecutadas',
        cancelada: 'Canceladas',
        reprogramada: 'Reprogramadas',
        pendiente: 'Pendientes',
        confirmada: 'Confirmado para ejecutar'
    };

    // Devuelve en cuál de los 5 grupos cuenta una actividad (cada actividad cuenta en uno solo):
    //  - ejecutada / cancelada: su estado manda, aunque la fecha se haya cambiado antes.
    //  - reprogramada: la fecha actual es distinta a la fecha original guardada y aún no se ejecuta ni se cancela.
    //  - confirmada / pendiente: el estado que tenga guardado.
    function clasificar(act) {
        var estado = String(act.estado || 'pendiente').toLowerCase();
        if (estado === 'ejecutada' || estado === 'cancelada') {
            return estado;
        }
        if (act.fecha_original && act.fecha_original !== act.fecha) {
            return 'reprogramada';
        }
        return estado === 'confirmada' ? 'confirmada' : 'pendiente';
    }

    // Cuenta las actividades cuya fecha cae en el mes y año indicados (mes: 1 a 12).
    function resumirMes(lista, anio, mes) {
        var r = { total: 0, ejecutada: 0, cancelada: 0, reprogramada: 0, pendiente: 0, confirmada: 0 };
        lista.forEach(function (act) {
            if (!act.fecha || act.fecha.length < 7) { return; }
            var anioAct = parseInt(act.fecha.substr(0, 4), 10);
            var mesAct = parseInt(act.fecha.substr(5, 2), 10);
            if (anioAct !== anio || mesAct !== mes) { return; }
            r.total++;
            r[clasificar(act)]++;
        });
        return r;
    }

    function pintarResumen(r, anio, mes) {
        var el = function (id) { return document.getElementById(id); };
        if (!el('estadoMes')) { return; }

        el('estadoMesNombre').textContent = MESES[mes - 1] + ' ' + anio;
        el('estadoMesTotal').textContent = r.total;
        el('estadoMesResumen').textContent = r.ejecutada + ' de ' + r.total + ' ejecutadas';
        el('estadoMesVacio').hidden = r.total > 0;

        ESTADOS.forEach(function (estado) {
            el('estadoMes' + estado.charAt(0).toUpperCase() + estado.slice(1)).textContent = r[estado];
            var seg = document.querySelector('#estadoMesBar [data-estado="' + estado + '"]');
            var cantidad = r[estado];
            seg.style.flexGrow = cantidad;
            seg.style.display = cantidad > 0 ? '' : 'none';
            seg.title = ETIQUETAS[estado] + ': ' + cantidad;
            // Solo el tramo "confirmado para ejecutar" lleva texto dentro de la barra.
            if (estado === 'confirmada') {
                seg.textContent = cantidad > 0 ? cantidad + ' confirmado para ejecutar' : '';
            }
        });
    }

    var hoy = new Date();
    var anioActual = hoy.getFullYear();
    var mesActual = hoy.getMonth() + 1;
    pintarResumen(resumirMes(actividades, anioActual, mesActual), anioActual, mesActual);
})();

(function () {
    document.querySelectorAll('.form-eliminar-actividad').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (!confirm('¿Estás seguro de que deseas eliminar esta actividad? Esta acción no se puede deshacer.')) {
                e.preventDefault();
            }
        });
    });
})();
</script>
