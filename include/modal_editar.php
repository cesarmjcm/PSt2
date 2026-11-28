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

    <div id="modalEditarActividad" class="modal" style="display:none;">
        <div class="modal-content-wrapper activity-form-modal">
            <section class="formulario-planificacion">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h2 class="section-title" style="margin: 0;">Editar Actividad</h2>
                    <span class="close-button-editar" style="cursor:pointer; font-size: 1.5rem;">&times;</span>
                </div>
                <div class="container__planificacion">
                    <form id="form-editar-actividad" action="../controladores/actividad_contr.php" method="post" onsubmit="return validacionesformulario(this)" novalidate>
                        <input type="hidden" name="action" value="actualizar">
                        <input type="hidden" name="id" id="editar-id" value="">
                        <input type="hidden" id="editar-dia" name="dia_semana" value="">
                        <input type="hidden" name="return_url" value="<?php echo htmlspecialchars((isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ('../src/index.php')), ENT_QUOTES, 'UTF-8'); ?>">

                        <input type="hidden" name="tipo_formulario" value="completa">

                        <div id="form-editar-aviso" class="form-aviso" style="min-height: 2.75em; margin: 0 0 12px; box-sizing: border-box; visibility: hidden;"></div>

                        <div class="planificacion-grid">
                            <fieldset class="planificacion-group">
                                <fieldset>
                                    <label for="editar-nombre">Nombre de la actividad</label>
                                    <input type="text" id="editar-nombre" maxlength="30" name="nombre" placeholder="Nombre de la actividad">

                                    <div id="editar-fields-hidden">
                                        <label for="editar-descripcion">Descripción de la actividad</label>
                                        <textarea id="editar-descripcion" maxlength="200" name="descripcion" placeholder="Descripción breve"></textarea>
                                    </div>
                                </fieldset>

                                <fieldset>
                                    <label for="editar-fecha">Fecha de la actividad</label>
                                    <input type="date" id="editar-fecha" name="fecha">

                                    <label for="editar-hora">Hora de la actividad</label>
                                    <input type="time" id="editar-hora" name="horaActividad">

                                    <label for="editar-estado">Estado de la actividad</label>
                                    <select id="editar-estado" name="estado">
                                        <option value="pendiente">Pendiente</option>
                                        <option value="confirmada">Confirmada</option>
                                        <option value="ejecutada">Ejecutada</option>
                                        <option value="cancelada">Cancelada</option>
                                    </select>
                                </fieldset>

                                <fieldset id="editar-campos-completa">
                                    <legend>Detalles de actividad completa</legend>

                                    <label for="editar-objetivo">Objetivo / enfoque</label>
                                    <input type="text" id="editar-objetivo" maxlength="50" name="objetivo" placeholder="Objetivo de la actividad">

                                    <label for="editar-artista">Artista</label>
                                    <select id="editar-artista" name="id_artista">
                                        <option value="">Seleccione un artista (opcional)</option>
                                        <?php foreach ($artistas as $artista): ?>
                                            <option value="<?= htmlspecialchars((string) $artista['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($artista['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <label for="editar-participantes">Estimación de participantes</label>
                                    <select id="editar-participantes" name="participantes">
                                        <option value="">Seleccione un rango</option>
                                        <option value="25">2 a 50</option>
                                        <option value="75">50 a 100</option>
                                        <option value="100">100 o más</option>
                                    </select>

                                    <label for="editar-nivel-impacto">Nivel de impacto</label>
                                    <select id="editar-nivel-impacto" name="nivel_impacto">
                                        <option value="">Seleccione un nivel de impacto</option>
                                        <?php foreach ($nivelesImpacto as $nivel): ?>
                                            <option value="<?= htmlspecialchars($nivel['nombre_impacto'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nivel['nombre_impacto'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </fieldset>
                            </fieldset>

                            <fieldset class="planificacion-group">
                                <fieldset>
                                    <label for="editar-municipio">Municipio</label>
                                    <select name="municipio_id" id="editar-municipio">
                                        <option value="">Seleccione un municipio</option>
                                        <?php foreach ($municipios as $m): ?>
                                            <option value="<?= htmlspecialchars($m['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <div id="editar-municipio-hidden">
                                        <fieldset>
                                            <label for="editar-parroquia">Parroquia</label>
                                            <select id="editar-parroquia" name="parroquia" disabled>
                                                <option value="">Seleccione una parroquia</option>
                                                <?php foreach ($parroquias as $p): ?>
                                                    <option value="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-id="<?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8') ?>" data-municipio="<?= htmlspecialchars($p['id_municipio'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </fieldset>

                                        <fieldset>
                                            <label for="editar-comuna">Comuna</label>
                                            <select name="comuna" id="editar-comuna" disabled>
                                                <option value="">Seleccione una comuna</option>
                                                <?php foreach ($comunas as $c): ?>
                                                    <option value="<?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-id="<?= htmlspecialchars((string) $c['id'], ENT_QUOTES, 'UTF-8') ?>" data-parroquia="<?= htmlspecialchars($c['id_parroquia'], ENT_QUOTES, 'UTF-8') ?>" data-municipio="<?= htmlspecialchars((string) $c['id_municipio'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </fieldset>

                                    </div>

                                    <fieldset>
                                        <label for="editar-tipo-actividad">Tipo de actividad</label>
                                        <select name="id_tipo_actividad" id="editar-tipo-actividad">
                                            <option value="">Seleccione un tipo de actividad</option>
                                            <?php foreach ($tiposActividad as $t): ?>
                                                <option value="<?= htmlspecialchars($t['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </fieldset>

                                    <fieldset>
                                        <legend>Responsable</legend>
                                        <label for="editar-responsable">Nombre</label>
                                        <select name="id_empleado" id="editar-responsable">
                                            <option value="">Seleccione un responsable</option>
                                            <?php foreach ($empleados as $e): ?>
                                                <?php $nombreCompleto = trim($e['nombre'].' '.$e['apellido']); ?>
                                                <option value="<?= htmlspecialchars($e['id'], ENT_QUOTES, 'UTF-8') ?>" data-telefono="<?= htmlspecialchars((isset($e['telefono']) ? $e['telefono'] : ('')), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="editar-telefono">Teléfono responsable</label>
                                        <input type="tel" id="editar-telefono" maxlength="15" inputmode="tel" placeholder="Teléfono del empleado" readonly>
                                    </fieldset>
                                </fieldset>
                            </fieldset>
                            <fieldset class="planificacion-group planificacion-group--wide">
                                <legend>Ubicación de la actividad</legend>
                                <input type="hidden" name="tipo_ubicacion" id="editar-tipo-ubicacion" value="">
                                <input type="hidden" name="id_biblioteca" id="editar-biblioteca" value="">
                                <input type="hidden" name="id_espacio_cultural" id="editar-espacio" value="">
                                <div class="ubicacion-select-row">
                                    <div>
                                        <label for="editar-ubicacion">Biblioteca o espacio cultural</label>
                                        <select id="editar-ubicacion" required>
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
                                    <button type="button" class="btn-secondary btn-agregar-ubicacion" data-add-location="editar">
                                        <span aria-hidden="true">+</span> Añadir ubicación
                                    </button>
                                </div>
                            </fieldset>
                        </div>

                        <button type="submit" class="btn-ingresar-planificacion">Guardar cambios</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</section>
<?php include __DIR__ . '/modal_ubicacion_rapida.php'; ?>

<script>
    (function () {
        const selectMunicipio = document.getElementById('editar-municipio');
        const selectParroquia = document.getElementById('editar-parroquia');
        const selectComuna = document.getElementById('editar-comuna');
        const selectUbicacion = document.getElementById('editar-ubicacion');
        const inputTipoUbicacion = document.getElementById('editar-tipo-ubicacion');
        const inputBiblioteca = document.getElementById('editar-biblioteca');
        const inputEspacio = document.getElementById('editar-espacio');

        if (selectMunicipio && selectParroquia && selectComuna) {
            const opcionesParroquias = Array.from(selectParroquia.options).slice(1);
            const opcionesComunas = Array.from(selectComuna.options).slice(1);
            const opcionesUbicacion = Array.from(selectUbicacion.options).filter(opcion => opcion.dataset.tipo);

            const sincronizarUbicacion = () => {
                const seleccion = selectUbicacion.selectedOptions[0];
                const tipo = seleccion ? seleccion.dataset.tipo : '';
                const id = seleccion ? seleccion.value.split(':')[1] : '';
                inputTipoUbicacion.value = tipo;
                inputBiblioteca.value = tipo === 'biblioteca' ? id : '';
                inputEspacio.value = tipo === 'espacio' ? id : '';
            };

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

        const selectResponsable = document.getElementById('editar-responsable');
        const inputTelefono = document.getElementById('editar-telefono');
        selectResponsable.addEventListener('change', () => {
            inputTelefono.value = (selectResponsable.selectedOptions[0] && selectResponsable.selectedOptions[0].dataset.telefono) || '';
        });

        window.seleccionarResponsableActividad = function (nombre, telefono) {
            (function () { var o = selectResponsable.querySelector('option[value="__actual__"]'); if (o) o.remove(); })();
            const nombreBuscado = String(nombre || '').trim().toLocaleLowerCase();
            const opcion = Array.from(selectResponsable.options).find(item =>
                item.textContent.trim().toLocaleLowerCase() === nombreBuscado
            );
            if (opcion && nombreBuscado) {
                selectResponsable.value = opcion.value;
                selectResponsable.dispatchEvent(new Event('change'));
                return;
            }

            if (nombreBuscado) {
                const opcionActual = new Option(`${nombre} (actual)`, '__actual__');
                opcionActual.dataset.telefono = telefono || '';
                selectResponsable.add(opcionActual);
                selectResponsable.value = '__actual__';
            } else {
                selectResponsable.value = '';
            }
            inputTelefono.value = telefono || '';
        };

        window.restringirEstadoActividad = function (estadoActual) {
            const transiciones = {
                pendiente: ['pendiente', 'confirmada', 'cancelada'],
                confirmada: ['confirmada', 'ejecutada', 'cancelada'],
                ejecutada: ['ejecutada'],
                cancelada: ['cancelada'],
            };
            const selectEstado = document.getElementById('editar-estado');
            const estado = String(estadoActual || 'pendiente').toLowerCase();
            const permitidos = transiciones[estado] || [estado];
            Array.from(selectEstado.options).forEach(opcion => {
                opcion.disabled = !permitidos.includes(opcion.value);
            });
        };

        
        
        
        
        
        
        
        
        window.precargarFormularioEditar = function (actividad) {
            document.getElementById('editar-id').value = (actividad.id != null ? actividad.id : '');
            document.getElementById('editar-dia').value = (actividad.dia_semana != null ? actividad.dia_semana : '');
            document.getElementById('editar-nombre').value = (actividad.nombre != null ? actividad.nombre : '');
            document.getElementById('editar-descripcion').value = (actividad.descripcion != null ? actividad.descripcion : '');
            document.getElementById('editar-fecha').value = (actividad.fecha != null ? actividad.fecha : '');
            document.getElementById('editar-hora').value = (actividad.horaActividad != null ? actividad.horaActividad : '');
            document.getElementById('editar-estado').value = (actividad.estado != null ? actividad.estado : 'pendiente');
            window.restringirEstadoActividad(actividad.estado != null ? actividad.estado : 'pendiente');
            document.getElementById('editar-objetivo').value = (actividad.objetivo != null ? actividad.objetivo : '');
            document.getElementById('editar-artista').value = (actividad.id_artista != null ? actividad.id_artista : '');
            window.seleccionarRangoParticipantes(document.getElementById('editar-participantes'), actividad.participantes);
            document.getElementById('editar-nivel-impacto').value = (actividad.nivel_impacto != null ? actividad.nivel_impacto : '');
            document.getElementById('editar-municipio').value = (actividad.municipio_id != null ? actividad.municipio_id : '');
            document.getElementById('editar-municipio').dispatchEvent(new Event('change'));
            document.getElementById('editar-parroquia').value = (actividad.parroquia != null ? actividad.parroquia : '');
            document.getElementById('editar-parroquia').dispatchEvent(new Event('change'));
            document.getElementById('editar-comuna').value = (actividad.comuna != null ? actividad.comuna : '');
            document.getElementById('editar-comuna').dispatchEvent(new Event('change'));
            document.getElementById('editar-tipo-actividad').value = (actividad.id_tipo_actividad != null ? actividad.id_tipo_actividad : '');
            window.seleccionarResponsableActividad(actividad.responsable, actividad.telefono_responsable);

            const esEspacio = !!actividad.id_espacio_cultural;
            const ubicacion = esEspacio ? 'espacio:' + actividad.id_espacio_cultural : 'biblioteca:' + (actividad.id_biblioteca || '');
            document.getElementById('editar-ubicacion').value = ubicacion;
            document.getElementById('editar-ubicacion').dispatchEvent(new Event('change'));
        };
    })();
</script>
