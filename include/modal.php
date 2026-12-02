<?php
require_once __DIR__ . '/../modelos/municipio.php';
require_once __DIR__ . '/../modelos/comuna.php';
require_once __DIR__ . '/../modelos/parroquia.php';
require_once __DIR__ . '/../modelos/espacio.php';
require_once __DIR__ . '/../modelos/empleado.php';
require_once __DIR__ . '/../modelos/biblioteca.php';
require_once __DIR__ . '/../modelos/tipo_actividad.php';
require_once __DIR__ . '/../modelos/nv_act.php';
require_once __DIR__ . '/../modelos/artista.php';

$municipioModel = new Municipio();
$comunaModel = new Comuna();
$parroquiaModel = new Parroquia();
$espacioModel = new Espacio();
$empleadoModel = new Empleado();
$bibliotecaModel = new Biblioteca();
$tipoActividadModel = new TipoActividad();
$nivelImpactoModel = new NivelImpacto();
$artistaModel = new Artista();

$municipios = $municipioModel->mostrarMunicipios();
// Comunas con su parroquia y municipio (JOIN comuna -> parroquia -> municipio).
$comunas = $comunaModel->mostrarComunasConUbicacion();
$parroquias = $parroquiaModel->mostrarParroquias();
$parroquiasUnicas = [];
foreach ($parroquias as $parroquia) {
    $nombreParroquia = trim((string)((isset($parroquia['nombre']) ? $parroquia['nombre'] : (''))));
    $idParroquia = (string)((isset($parroquia['id']) ? $parroquia['id'] : ('')));
    $municipioParroquia = (string)((isset($parroquia['id_municipio']) ? $parroquia['id_municipio'] : ('')));
    if ($nombreParroquia !== '') {
        $claveParroquia = $municipioParroquia . '|' . mb_strtolower($nombreParroquia, 'UTF-8');
        $parroquiasUnicas[$claveParroquia] = [
            'id' => $idParroquia,
            'nombre' => $nombreParroquia,
            'id_municipio' => $municipioParroquia,
        ];
    }
}
$parroquias = array_values($parroquiasUnicas);
$espacios = $espacioModel->mostrarEspacios();
$idBibliotecaUsuario = esAdministrador() ? null : (int) ((guardian_idBibliotecaSesion()));
$empleados = $empleadoModel->mostrarEmpleados($idBibliotecaUsuario);
$bibliotecas = $bibliotecaModel->mostrarBibliotecas();
$tiposActividad = $tipoActividadModel->mostrarTipos();
$nivelesImpacto = $nivelImpactoModel->mostrarNiveles();
$artistas = $artistaModel->mostrarArtistas();
?>

<section>

    
    <div id="modalPlanificacion" class="modal" style="display:none;">
        <div class="modal-content-wrapper activity-form-modal">
            <section class="formulario-planificacion">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h2 class="section-title" id="planModalTitulo" style="margin: 0;">Planificación de Actividad</h2>
                    <span class="close-button" style="cursor:pointer; font-size: 1.5rem;">&times;</span>
                </div>
                <div class="container__planificacion">
                    <form id="form-planificacion" action="../controladores/actividad_contr.php?action=crear" method="post" onsubmit="return validacionesformulario(this)" novalidate>
                                <input type="hidden" name="action" id="plan-action" value="crear">
                        <input type="hidden" name="id" id="actividad-id" value="">
                        <input type="hidden" id="plan-dia" name="dia_semana" value="">
                        <input type="hidden" name="return_url" value="<?php echo htmlspecialchars((isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ('main2.php')), ENT_QUOTES, 'UTF-8'); ?>">

                        <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; margin:0 0 16px;">
                            <fieldset class="tipo-formulario-selector" style="border:none; padding:0; margin:0; display:flex; gap:24px; align-items:center; flex-wrap:wrap;">
                                <legend style="font-weight:600; margin-bottom:6px; padding:0; width:100%;">Tipo de planificación</legend>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal;">
                                    <input type="radio" name="tipo_formulario" id="tipo-formulario-simple" value="simple" checked>
                                    Actividad simple
                                </label>
                                <label style="display:flex; align-items:center; gap:6px; font-weight:normal;">
                                    <input type="radio" name="tipo_formulario" id="tipo-formulario-completa" value="completa">
                                    Actividad completa
                                </label>
                            </fieldset>
                            <button type="button" class="btn-secondary" id="btnCargarSolicitud" style="white-space:nowrap;">Cargar solicitud</button>
                        </div>
                        <div id="solicitudesSelector" class="solicitudes-selector" hidden>
                            <label for="solicitudSeleccion">Selecciona una solicitud para cargar</label>
                            <select id="solicitudSeleccion" class="solicitudes-selector__select">
                                <option value="">Seleccione una solicitud...</option>
                            </select>
                        </div>

                        <div id="form-planificacion-aviso" class="form-aviso" style="min-height: 2.75em; margin: 0 0 12px; box-sizing: border-box; visibility: hidden;"></div>

                        <div class="planificacion-grid">
                            <fieldset class="planificacion-group">
                                <fieldset>
                                    <label for="plan-tipo">Nombre de la actividad</label>
                                    <input type="text" id="plan-tipo" maxlength="30" name="nombre" placeholder="Nombre de la actividad">

                                    <label for="plan-descripcion">Descripción de la actividad</label>
                                    <textarea id="plan-descripcion" maxlength="200" name="descripcion" placeholder="Descripción breve"></textarea>

                                    <label for="plan-artista">Artista</label>
                                    <select id="plan-artista" name="id_artista">
                                        <option value="">Seleccione un artista (opcional)</option>
                                        <?php foreach ($artistas as $artista): ?>
                                            <option value="<?= htmlspecialchars((string) $artista['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($artista['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </fieldset>

                                <fieldset>
                                    <label for="plan-fecha">Fecha de la actividad</label>
                                    <input type="date" id="plan-fecha" name="fecha" placeholder="Ej. 20/04/2026">

                                    <label for="plan-hora">Hora de la actividad</label>
                                    <input type="time" id="plan-hora" name="horaActividad" placeholder="Ej. 09:00">

                                    <label for="plan-estado">Estado de la actividad</label>
                                    <select id="plan-estado" name="estado">
                                        <option value="pendiente" selected>Pendiente</option>
                                        <option value="confirmada">Confirmada</option>
                                        <option value="ejecutada">Ejecutada</option>
                                        <option value="cancelada">Cancelada</option>
                                    </select>
                                </fieldset>

                                <fieldset id="campos-completa" class="campos-completa hidden">
                                    <legend>Detalles de actividad completa</legend>

                                    <label for="plan-objetivo">Objetivo / enfoque</label>
                                    <input type="text" id="plan-objetivo" maxlength="50" name="objetivo" placeholder="Objetivo de la actividad">

                                    <label for="plan-participantes">Estimación de participantes</label>
                                    <select id="plan-participantes" name="participantes">
                                        <option value="">Seleccione un rango</option>
                                        <option value="25">2 a 50</option>
                                        <option value="75">50 a 100</option>
                                        <option value="100">100 o más</option>
                                    </select>

                                    <label for="plan-nivel-impacto">Nivel de impacto</label>
                                    <select id="plan-nivel-impacto" name="nivel_impacto">
                                        <option value="">Seleccione un nivel de impacto</option>
                                        <?php foreach ($nivelesImpacto as $nivel): ?>
                                            <option value="<?= htmlspecialchars($nivel['nombre_impacto'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($nivel['nombre_impacto'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </fieldset>

                                <fieldset class="campos-completa hidden">
                                    <legend>Información complementaria</legend>

                                    <label for="plan-expresiones-culturales">Expresiones culturales</label>
                                    <textarea id="plan-expresiones-culturales" name="expresiones_culturales"></textarea>

                                    <label for="plan-organizacion-popular">Organización popular</label>
                                    <input type="text" id="plan-organizacion-popular" name="organizacion_popular" maxlength="100">

                                    <label for="plan-requerimiento">Requerimientos</label>
                                    <textarea id="plan-requerimiento" name="requerimiento"></textarea>

                                    <label for="plan-impacto-comunicacional">Impacto comunicacional</label>
                                    <select id="plan-impacto-comunicacional" name="impacto_comunicacional">
                                        <option value="">Seleccione una opción</option>
                                        <option value="SI">Sí</option>
                                        <option value="NO">No</option>
                                    </select>

                                    <label for="plan-observaciones">Observaciones</label>
                                    <textarea id="plan-observaciones" name="observaciones"></textarea>

                                    <label for="plan-cerrada">Actividad cerrada</label>
                                    <select id="plan-cerrada" name="cerrada">
                                        <option value="0" selected>No</option>
                                        <option value="1">Sí</option>
                                    </select>
                                </fieldset>

                                <fieldset class="campos-completa hidden">
                                    <legend>Participantes por grupo</legend>
                                    <div class="actividad-poblacion-grid">
                                        <div>
                                            <label for="plan-adulta-mayor-mujer">Mujeres adultas mayores</label>
                                            <input type="number" id="plan-adulta-mayor-mujer" name="adulta_mayor_mujer" min="0" value="0">
                                        </div>
                                        <div>
                                            <label for="plan-adulto-mayor-hombre">Hombres adultos mayores</label>
                                            <input type="number" id="plan-adulto-mayor-hombre" name="adulto_mayor_hombre" min="0" value="0">
                                        </div>
                                        <div>
                                            <label for="plan-mujer">Mujeres</label>
                                            <input type="number" id="plan-mujer" name="mujer" min="0" value="0">
                                        </div>
                                        <div>
                                            <label for="plan-hombre">Hombres</label>
                                            <input type="number" id="plan-hombre" name="hombre" min="0" value="0">
                                        </div>
                                        <div>
                                            <label for="plan-ninas">Niñas</label>
                                            <input type="number" id="plan-ninas" name="ninas" min="0" value="0">
                                        </div>
                                        <div>
                                            <label for="plan-ninos">Niños</label>
                                            <input type="number" id="plan-ninos" name="ninos" min="0" value="0">
                                        </div>
                                    </div>
                                </fieldset>
                            </fieldset>

                            <fieldset class="planificacion-group">
                                <fieldset>
                                    <label for="plan-municipio">Municipio</label>
                                    <select name="municipio_id" id="planificacion-municipios">
                                        <option value="">Seleccione un municipio</option>
                                        <?php foreach ($municipios as $m): ?>
                                            <option value="<?= htmlspecialchars($m['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <div id="municipio-hidden" class="hidden">
                                        <fieldset>
                                            <label for="plan-parroquia">Parroquia</label>
                                            <select id="plan-parroquia" name="parroquia" disabled>
                                                <option value="">Seleccione una parroquia</option>
                                                <?php foreach ($parroquias as $parroquia): ?>
                                                    <option value="<?= htmlspecialchars($parroquia['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-id="<?= htmlspecialchars($parroquia['id'], ENT_QUOTES, 'UTF-8') ?>" data-municipio="<?= htmlspecialchars($parroquia['id_municipio'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($parroquia['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </fieldset>

                                        <fieldset>
                                            <label for="plan-comuna">Comuna</label>
                                            <select name="comuna" id="planificacion-comunas" disabled>
                                                <option value="">Seleccione una comuna</option>
                                                <?php foreach ($comunas as $c): ?>
                                                    <option value="<?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-id="<?= htmlspecialchars((string) $c['id'], ENT_QUOTES, 'UTF-8') ?>" data-parroquia="<?= htmlspecialchars($c['id_parroquia'], ENT_QUOTES, 'UTF-8') ?>" data-municipio="<?= htmlspecialchars((string) $c['id_municipio'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </fieldset>

                                    </div>

                                    <fieldset>
                                        <label for="plan-tipo-actividad">Tipo de actividad</label>
                                        <select name="id_tipo_actividad" id="plan-tipo-actividad">
                                            <option value="">Seleccione un tipo de actividad</option>
                                            <?php foreach ($tiposActividad as $t): ?>
                                                <option value="<?= htmlspecialchars($t['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </fieldset>

                                    <fieldset>
                                        <legend>Responsable</legend>
                                        <label for="plan-responsable">Nombre</label>
                                        <select name="id_empleado" id="plan-responsable">
                                            <option value="">Seleccione un responsable</option>
                                            <?php foreach ($empleados as $e): ?>
                                                <?php $nombreCompleto = trim($e['nombre'].' '.$e['apellido']); ?>
                                                <option value="<?= htmlspecialchars($e['id'], ENT_QUOTES, 'UTF-8') ?>" data-telefono="<?= htmlspecialchars((isset($e['telefono']) ? $e['telefono'] : ('')), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="plan-telefono">Teléfono responsable</label>
                                        <input type="tel" id="plan-telefono" maxlength="15" inputmode="tel" placeholder="Teléfono del empleado" readonly>
                                    </fieldset>
                                </fieldset>
                            </fieldset>
                            <fieldset class="planificacion-group planificacion-group--wide">
                                <legend>Ubicación de la actividad</legend>
                                <input type="hidden" name="tipo_ubicacion" id="plan-tipo-ubicacion" value="">
                                <input type="hidden" name="id_biblioteca" id="plan-biblioteca" value="">
                                <input type="hidden" name="id_espacio_cultural" id="plan-espacio" value="">
                                <div class="ubicacion-select-row">
                                    <div>
                                        <label for="plan-ubicacion">Biblioteca o espacio cultural</label>
                                        <select id="plan-ubicacion" required>
                                            <option value="">Seleccione una ubicación</option>
                                            <optgroup label="Bibliotecas">
                                                <?php foreach ($bibliotecas as $b): ?>
                                                    <option value="biblioteca:<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>" data-tipo="biblioteca" data-municipio="<?= htmlspecialchars((string) $b['id_municipio'], ENT_QUOTES, 'UTF-8') ?>" data-parroquia="<?= htmlspecialchars((string) $b['id_parroquia'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($b['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                            <optgroup label="Espacios culturales">
                                                <?php foreach ($espacios as $e): ?>
                                                    <option value="espacio:<?= htmlspecialchars($e['id'], ENT_QUOTES, 'UTF-8') ?>" data-tipo="espacio" data-municipio="<?= htmlspecialchars((string) ((isset($e['id_municipio']) ? $e['id_municipio'] : (''))), ENT_QUOTES, 'UTF-8') ?>" data-parroquia="<?= htmlspecialchars((string) ((isset($e['id_parroquia']) ? $e['id_parroquia'] : (''))), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($e['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        </select>
                                    </div>
                                    <button type="button" class="btn-secondary btn-agregar-ubicacion" data-add-location="plan">
                                        <span aria-hidden="true">+</span> Añadir ubicación
                                    </button>
                                </div>
                            </fieldset>
                        </div>

                        <button type="submit" class="btn-ingresar-planificacion">Ingresar planificación</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</section>
<?php include __DIR__ . '/modal_ubicacion_rapida.php'; ?>

<script>
    (function () {
        const selectResponsable = document.getElementById('plan-responsable');
        const inputTelefono = document.getElementById('plan-telefono');
        if (selectResponsable && inputTelefono) {
            selectResponsable.addEventListener('change', () => {
                inputTelefono.value = (selectResponsable.selectedOptions[0] && selectResponsable.selectedOptions[0].dataset.telefono) || '';
            });
        }

        const selectMunicipio = document.getElementById('planificacion-municipios');
        const selectParroquia = document.getElementById('plan-parroquia');
        const selectComuna = document.getElementById('planificacion-comunas');
        const selectUbicacion = document.getElementById('plan-ubicacion');
        const inputTipoUbicacion = document.getElementById('plan-tipo-ubicacion');
        const inputBiblioteca = document.getElementById('plan-biblioteca');
        const inputEspacio = document.getElementById('plan-espacio');

        if (selectMunicipio && selectParroquia && selectComuna) {
            const opcionesParroquias = Array.from(selectParroquia.options).slice(1);
            const opcionesComunas = Array.from(selectComuna.options).slice(1);
            const opcionesUbicacion = Array.from(selectUbicacion.options).filter(opcion => opcion.dataset.tipo);

            const filtrarUbicaciones = () => {
                const municipioId = selectMunicipio.value;
                const parroquiaId = (selectParroquia.selectedOptions[0] && selectParroquia.selectedOptions[0].dataset.id) || '';
                const ubicacionSeleccionada = selectUbicacion.value;
                const grupos = Array.from(selectUbicacion.querySelectorAll('optgroup'));
                grupos.forEach(grupo => {
                    grupo.replaceChildren();
                    opcionesUbicacion.forEach(opcion => {
                        const coincideMunicipio = municipioId === '' || opcion.dataset.municipio === municipioId;
                        const coincideParroquia = parroquiaId === '' || opcion.dataset.parroquia === parroquiaId;
                        const grupoTipo = grupo.label === 'Bibliotecas' ? 'biblioteca' : 'espacio';
                        if (coincideMunicipio && coincideParroquia && opcion.dataset.tipo === grupoTipo) {
                            grupo.appendChild(opcion.cloneNode(true));
                        }
                    });
                });
                selectUbicacion.value = Array.from(selectUbicacion.options).some(opcion => opcion.value === ubicacionSeleccionada) ? ubicacionSeleccionada : '';
                sincronizarUbicacion();
            };

            const sincronizarUbicacion = () => {
                const seleccion = selectUbicacion.selectedOptions[0];
                const tipo = seleccion ? seleccion.dataset.tipo : '';
                const id = seleccion ? seleccion.value.split(':')[1] : '';
                inputTipoUbicacion.value = tipo;
                inputBiblioteca.value = tipo === 'biblioteca' ? id : '';
                inputEspacio.value = tipo === 'espacio' ? id : '';
            };
            selectUbicacion.addEventListener('change', sincronizarUbicacion);
            window.agregarUbicacionCreada = (ubicacion) => {
                const grupo = Array.from(selectUbicacion.querySelectorAll('optgroup'))
                    .find(item => item.label === (ubicacion.tipo === 'biblioteca' ? 'Bibliotecas' : 'Espacios culturales'));
                if (!grupo) return;
                const opcion = new Option(ubicacion.nombre, ubicacion.tipo + ':' + ubicacion.id);
                opcion.dataset.tipo = ubicacion.tipo;
                opcion.dataset.municipio = String(ubicacion.id_municipio || '');
                opcion.dataset.parroquia = String(ubicacion.id_parroquia || '');
                opcionesUbicacion.push(opcion);
                grupo.appendChild(opcion.cloneNode(true));
                filtrarUbicaciones();
                selectUbicacion.value = opcion.value;
                sincronizarUbicacion();
            };

            const filtrarParroquias = () => {
                const municipioId = selectMunicipio.value;
                selectParroquia.replaceChildren(new Option('Seleccione una parroquia', ''));
                opcionesParroquias.forEach((opcion) => {
                    if (opcion.dataset.municipio === municipioId) {
                        selectParroquia.appendChild(opcion.cloneNode(true));
                    }
                });
                selectParroquia.disabled = municipioId === '';
            };

            const filtrarComunas = () => {
                const parroquiaId = (selectParroquia.selectedOptions[0] && selectParroquia.selectedOptions[0].dataset.id) || '';
                selectComuna.replaceChildren(new Option('Seleccione una comuna', ''));
                opcionesComunas.forEach((opcion) => {
                    if (opcion.dataset.parroquia === parroquiaId) {
                        selectComuna.appendChild(opcion.cloneNode(true));
                    }
                });
                selectComuna.disabled = parroquiaId === '';
            };

            selectMunicipio.addEventListener('change', () => {
                selectParroquia.value = '';
                selectComuna.value = '';
                filtrarParroquias();
                filtrarComunas();
                filtrarUbicaciones();
            });
            selectParroquia.addEventListener('change', () => {
                selectComuna.value = '';
                filtrarComunas();
                filtrarUbicaciones();
            });
            selectComuna.addEventListener('change', filtrarUbicaciones);
            filtrarParroquias();
            filtrarComunas();
            filtrarUbicaciones();
        }
    })();
</script>
