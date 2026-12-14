<?php
require_once __DIR__ . '/../include/guardian.php';
require_once __DIR__ . '/../helpers/busqueda.php';
require_once __DIR__ . '/../modelos/artista.php';
require_once __DIR__ . '/../modelos/biblioteca.php';
require_once __DIR__ . '/../modelos/parroquia.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$esAdmin = (((isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : (''))) === 'administrador');
$puedeEditarSolicitudes = $esAdmin || esCoordinador();
$idBibliotecaSesion = $esAdmin ? 0 : (int) ((guardian_idBibliotecaSesion()));
$idMunicipioBibliotecaSesion = '';
if ($idBibliotecaSesion > 0) {
    $bibliotecasSesion = (new Biblioteca())->mostrarBibliotecas($idBibliotecaSesion);
    if ($bibliotecasSesion) {
        $idMunicipioBibliotecaSesion = isset($bibliotecasSesion[0]['id_municipio'])
            ? (string) $bibliotecasSesion[0]['id_municipio']
            : '';
    }
}
$artistas = (new Artista())->mostrarArtistas();
$parroquias = (new Parroquia())->mostrarParroquias();
$filtroEstadoSolicitud = obtenerFiltroEstadoSolicitud();
$estadosFiltroSolicitud = estadosSolicitudFiltro();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes de Escuelas</title>
    <link rel="stylesheet" href="./css/main.css?v=3">
    <link rel="stylesheet" href="./css/maestro.css">
    <link rel="stylesheet" href="./css/fontawesome-all.min.css">
    <link rel="icon" type="image/png" href="./assets/icon__icey.png">
</head>
<body>
    <?php include '../include/header.php'; ?>

    <div class="page-layout">
        <main class="page-content">
            <div class="tabla__container tabla__container--solicitudes">
                <div class="maestro__header">
                    <h1 class="planificacion__title">Solicitudes de Escuelas</h1>
                    <div class="maestro__acciones">
                        <button type="button" class="btn-primary btn-exportar" id="btnExportarSolicitudes">
                            <i class="fas fa-file-pdf"></i> Exportar PDF
                        </button>
                        <button type="button" class="btn-primary btn-exportar" id="btnExportarExcelSolicitudes">
                            <i class="fas fa-file-excel"></i> Exportar Excel
                        </button>
                        <button type="button" class="btn-primary" id="btnNuevaSolicitud">
                            <i class="fas fa-plus"></i> Nueva Solicitud
                        </button>
                    </div>
                </div>

                <div id="alertBox" class="maestro__alert maestro__alert--oculto" style="min-height: 2.75em; margin: 0 0 12px; box-sizing: border-box; visibility: hidden;"></div>

                <form class="tabla-filtros tabla-filtros--solicitudes" id="buscarSolicitudesForm" role="search">
                    <label class="sr-only" for="filtroEstadoSolicitud">Filtrar por estado</label>
                    <select id="filtroEstadoSolicitud" class="tabla-filtro-estado">
                        <option value="">Todos los estados</option>
                        <?php foreach ($estadosFiltroSolicitud as $valorEstado => $etiquetaEstado): ?>
                            <option value="<?= htmlspecialchars($valorEstado, ENT_QUOTES, 'UTF-8') ?>"<?= $filtroEstadoSolicitud === $valorEstado ? ' selected' : '' ?>>
                                <?= htmlspecialchars($etiquetaEstado, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="tabla-buscador tabla-buscador--solicitudes">
                        <label class="sr-only" for="buscarSolicitudes">Buscar solicitud</label>
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input type="search"
                               id="buscarSolicitudes"
                               placeholder="Buscar solicitud..."
                               autocomplete="off">
                        <button type="button" class="tabla-buscador__limpiar" id="limpiarBusquedaSolicitud" title="Limpiar búsqueda" aria-label="Limpiar búsqueda" hidden>
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </form>

                <table class="tabla-planificacion solicitudes-tabla<?= $puedeEditarSolicitudes ? ' solicitudes-tabla--admin' : '' ?>" id="tablaSolicitudes">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Institución</th>
                            <th>Nombre de la actividad</th>
                            <th>Artista</th>
                            <th>Fecha de la actividad</th>
                            <th>Fecha de registro</th>
                            <th>Hora</th>
                            <th>Lugar</th>
                            <th>Responsable</th>
                            <th>Participantes</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <?php if ($puedeEditarSolicitudes): ?><th class="col-acciones">Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="tablaBody">
                        <tr><td>Cargando...</td></tr>
                    </tbody>
                </table>
                <nav class="paginacion" id="solicitudPagination" aria-label="Páginas de solicitudes"></nav>
            </div>
        </main>
    </div>

    <div class="maestro-modal" id="solicitudModal" hidden>
        <div class="maestro-modal__backdrop" id="modalBackdrop"></div>
        <div class="maestro-modal__dialog solicitud-modal__dialog">
            <div class="maestro-modal__header">
                <h2 id="modalTitulo">Nueva solicitud</h2>
                <button type="button" class="maestro-modal__close" id="modalClose" aria-label="Cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="solicitudForm" class="solicitud-form" novalidate>
                <input type="hidden" id="formId" value="">
                <div id="modalError" class="maestro__alert maestro__alert--error" hidden></div>
                <div class="config-field">
                    <label for="campo_id_institucion">Institución</label>
                    <select id="campo_id_institucion" name="id_institucion" required>
                        <option value="">-- Seleccione --</option>
                    </select>
                </div>
                <div class="config-field">
                    <label for="campo_fecha_solicitud">Fecha de la actividad</label>
                    <input type="date" id="campo_fecha_solicitud" name="fecha_solicitud" required>
                </div>
                <div class="config-field">
                    <label for="campo_hora_solicitud">Hora de solicitud</label>
                    <input type="time" id="campo_hora_solicitud" name="hora_solicitud" required>
                </div>
                <div class="config-field config-field--ubicacion">
                    <label for="campo_ubicacion">Lugar (biblioteca o espacio cultural)</label>
                    <div class="ubicacion-select-row">
                        <div>
                            <select id="campo_ubicacion" name="ubicacion" required>
                                <option value="">-- Seleccione una ubicación --</option>
                                <optgroup label="Bibliotecas"></optgroup>
                                <optgroup label="Espacios culturales"></optgroup>
                            </select>
                        </div>
                        <button type="button"
                                class="btn-primary btn-agregar-ubicacion"
                                data-add-location="solicitud"
                                data-municipio="<?= htmlspecialchars($idMunicipioBibliotecaSesion, ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Añadir biblioteca o espacio cultural"
                                title="Añadir ubicación">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <small>Si el lugar es un espacio cultural, el responsable debe pertenecer a una biblioteca del mismo municipio.</small>
                </div>
                <div class="config-field">
                    <label for="campo_empleado">Responsable (empleado)</label>
                    <select id="campo_empleado" name="empleado" required>
                        <option value="">-- Seleccione --</option>
                    </select>
                </div>
                <div class="config-field">
                    <label for="campo_participantes">Estimación de participantes</label>
                    <select id="campo_participantes" name="participantes" required>
                        <option value="">Seleccione un rango</option>
                        <option value="25">2 a 50</option>
                        <option value="75">50 a 100</option>
                        <option value="100">100 o más</option>
                    </select>
                </div>
                <div class="config-field">
                    <label for="campo_artista">Artista</label>
                    <select id="campo_artista" name="id_artista">
                        <option value="">Seleccione un artista (opcional)</option>
                        <?php foreach ($artistas as $artista): ?>
                            <option value="<?= htmlspecialchars((string) $artista['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($artista['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="config-field config-field--descripcion">
                    <label for="campo_nombre_actividad">Nombre de la actividad</label>
                    <input type="text" id="campo_nombre_actividad" name="nombre_actividad" maxlength="100" required>
                </div>
                <div class="config-field config-field--descripcion">
                    <label for="campo_descripcion">Descripción</label>
                    <textarea id="campo_descripcion" name="descripcion" maxlength="250" rows="3"></textarea>
                    <span class="solicitud-form__nota">Importante: La descripción aparece al cargar una solicitud.</span>
                </div>
                <div class="config-field">
                    <label for="campo_estado">Estado</label>
                    <select id="campo_estado" name="estado" required>
                        <option value="pendiente" selected>Pendiente</option>
                        <option value="aprobada">Aprobada</option>
                        <option value="rechazada">Rechazada</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
                <div class="maestro-modal__actions">
                    <button type="button" class="btn-secondary" id="btnCancelar">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/../include/modal_ubicacion_rapida.php'; ?>
     <script src="./js/header.js?v=<?= filemtime(__DIR__ . '/js/header.js') ?>"></script>
    <script src="./js/reportes.js"></script>
    <script>
    (function () {
        const endpoint = '../controladores/solicitud_contr.php';
        const esAdmin = <?= json_encode($esAdmin) ?>;
        const puedeEditarSolicitudes = <?= json_encode($puedeEditarSolicitudes) ?>;
        // Debe coincidir con TRANSICIONES_ESTADO de solicitud_contr.php (el servidor es quien manda).
        const TRANSICIONES_ESTADO = {
            pendiente: ['pendiente', 'aprobada', 'rechazada', 'cancelada'],
            aprobada:  ['aprobada', 'cancelada'],
            rechazada: ['rechazada', 'cancelada'],
            cancelada: ['cancelada'],
        };
        const columnasTabla = puedeEditarSolicitudes ? 13 : 12;
        const tablaBody = document.getElementById('tablaBody');
        const paginacion = document.getElementById('solicitudPagination');
        const alertBox = document.getElementById('alertBox');
        const modal = document.getElementById('solicitudModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalTitulo = document.getElementById('modalTitulo');
        const modalClose = document.getElementById('modalClose');
        const btnCancelar = document.getElementById('btnCancelar');
        const solicitudForm = document.getElementById('solicitudForm');
        const formId = document.getElementById('formId');
        const modalErrorBox = document.getElementById('modalError');
        const btnNuevaSolicitud = document.getElementById('btnNuevaSolicitud');
        const btnExportarSolicitudes = document.getElementById('btnExportarSolicitudes');
        const btnExportarExcelSolicitudes = document.getElementById('btnExportarExcelSolicitudes');
        const buscarSolicitudesForm = document.getElementById('buscarSolicitudesForm');
        const buscarSolicitudes = document.getElementById('buscarSolicitudes');
        const filtroEstadoSolicitud = document.getElementById('filtroEstadoSolicitud');
        const limpiarBusquedaSolicitud = document.getElementById('limpiarBusquedaSolicitud');
        const campoUbicacion = document.getElementById('campo_ubicacion');
        const campoEmpleado = document.getElementById('campo_empleado');
        let instituciones = [];
        let bibliotecas = [];
        let espacios = [];
        let empleados = [];
        const idBibliotecaSesion = <?= json_encode($idBibliotecaSesion) ?>;
        const idMunicipioBibliotecaSesion = <?= json_encode($idMunicipioBibliotecaSesion) ?>;
        const filasPorPagina = 10;
        let paginaActual = 1;
        let solicitudesCargadas = [];
        let datosFormularioCargados = Promise.resolve();

        function normalizarTexto(valor) {
            return String(valor != null ? valor : '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase();
        }

        function formatearEstado(estado) {
            const texto = String(estado || 'pendiente');
            return texto.charAt(0).toUpperCase() + texto.slice(1);
        }

        function solicitudesFiltradas() {
            const termino = normalizarTexto(buscarSolicitudes.value.trim());
            const estado = filtroEstadoSolicitud.value;
            return solicitudesCargadas.filter(solicitud =>
                (!estado || String(solicitud.estado || '').toLowerCase() === estado) &&
                (!termino || normalizarTexto(Object.values(solicitud).join(' ')).includes(termino))
            );
        }

        function mostrarAlerta(mensaje, tipo) {
            alertBox.textContent = mensaje;
            alertBox.className = 'maestro__alert maestro__alert--' + tipo;
            alertBox.style.visibility = 'visible';
            setTimeout(() => { alertBox.style.visibility = 'hidden'; }, 4000);
        }

        function mostrarErrorModal(mensaje) {
            modalErrorBox.textContent = mensaje;
            modalErrorBox.hidden = false;
        }

        function ocultarErrorModal() {
            modalErrorBox.textContent = '';
            modalErrorBox.hidden = true;
        }

        async function abrirModalNuevo() {
            await datosFormularioCargados;
            formId.value = '';
            modalTitulo.textContent = 'Nueva solicitud';
            solicitudForm.reset();
            document.getElementById('campo_estado').value = 'pendiente';
            establecerFechaMinimaSolicitud();
            ocultarErrorModal();
            llenarInstituciones();
            llenarUbicaciones();
            llenarEmpleados();
            restringirEstados('');
            modal.hidden = false;
        }

        function establecerFechaMinimaSolicitud() {
            const ahora = new Date();
            ahora.setDate(ahora.getDate() + 3);
            const fechaMinima = [
                ahora.getFullYear(),
                String(ahora.getMonth() + 1).padStart(2, '0'),
                String(ahora.getDate()).padStart(2, '0'),
            ].join('-');
            document.getElementById('campo_fecha_solicitud').min = fechaMinima;
        }

        function validarAnticipacionFechaActividad() {
            const campoFecha = document.getElementById('campo_fecha_solicitud');
            establecerFechaMinimaSolicitud();
            if (campoFecha.value && campoFecha.value < campoFecha.min) {
                mostrarErrorModal('La fecha de la actividad debe tener al menos 3 días de anticipación.');
                return false;
            }
            return true;
        }

        async function abrirModalEditar(solicitud) {
            await datosFormularioCargados;
            formId.value = solicitud.id;
            modalTitulo.textContent = 'Editar solicitud';
            solicitudForm.reset();
            establecerFechaMinimaSolicitud();
            ocultarErrorModal();
            const estadoActual = String(solicitud.estado || 'pendiente').toLowerCase();
            llenarInstituciones(solicitud.id_institucion);
            const tipoUbicacion = solicitud.id_espacio_cultural ? 'espacio' : 'biblioteca';
            const idUbicacion = solicitud.id_espacio_cultural || solicitud.id_biblioteca;
            llenarUbicaciones(tipoUbicacion, idUbicacion);
            llenarEmpleados(solicitud.id_empleado, solicitud.responsable);
            document.getElementById('campo_fecha_solicitud').value = solicitud.fecha_solicitud;
            document.getElementById('campo_hora_solicitud').value = String(solicitud.hora_solicitud || '').slice(0, 5);
            seleccionarRangoParticipantes(document.getElementById('campo_participantes'), solicitud.participantes);
            document.getElementById('campo_nombre_actividad').value = solicitud.nombre_actividad || '';
            document.getElementById('campo_descripcion').value = solicitud.descripcion;
            document.getElementById('campo_artista').value = solicitud.id_artista || '';
            document.getElementById('campo_estado').value = estadoActual;
            restringirEstados(estadoActual);
            modal.hidden = false;
            validarAnticipacionFechaActividad();
        }

        function cerrarModal() {
            modal.hidden = true;
        }

        function llenarInstituciones(seleccionado = '') {
            const select = document.getElementById('campo_id_institucion');
            select.innerHTML = '<option value="">-- Seleccione --</option>';
            instituciones.forEach(inst => {
                const option = document.createElement('option');
                option.value = inst.id;
                option.textContent = inst.nombre;
                if (String(inst.id) === String(seleccionado)) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }

        function seleccionarRangoParticipantes(select, participantes) {
            const cantidad = Number(participantes);
            if (!Number.isFinite(cantidad) || cantidad < 2) {
                select.value = '';
                return;
            }
            select.value = cantidad <= 50 ? '25' : (cantidad < 100 ? '75' : '100');
        }

        function llenarUbicaciones(tipoActual = '', idActual = '') {
            if (!tipoActual && !idActual && campoUbicacion.value) {
                const seleccionActual = campoUbicacion.value.split(':');
                tipoActual = seleccionActual[0];
                idActual = seleccionActual[1] || '';
            }
            const grupos = Array.from(campoUbicacion.querySelectorAll('optgroup'));
            grupos.forEach(grupo => { grupo.replaceChildren(); });
            const tipos = [
                { tipo: 'biblioteca', registros: bibliotecas, etiqueta: 'Bibliotecas' },
                { tipo: 'espacio', registros: espacios, etiqueta: 'Espacios culturales' },
            ];
            tipos.forEach(grupoDatos => {
                const grupo = grupos.find(item => item.label === grupoDatos.etiqueta);
                if (!grupo) return;
                grupoDatos.registros.forEach(registro => {
                    if (!esAdmin && grupoDatos.tipo === 'biblioteca' && String(registro.id) !== String(idBibliotecaSesion)) return;
                    if (grupoDatos.tipo === 'espacio' && !registro.id_municipio) return;
                    if (!esAdmin && grupoDatos.tipo === 'espacio' &&
                        (!idMunicipioBibliotecaSesion || String(registro.id_municipio) !== String(idMunicipioBibliotecaSesion))) return;
                    const option = document.createElement('option');
                    option.value = grupoDatos.tipo + ':' + registro.id;
                    option.textContent = registro.nombre;
                    option.dataset.tipo = grupoDatos.tipo;
                    option.dataset.municipio = String(registro.id_municipio || '');
                    option.dataset.parroquia = String(registro.id_parroquia || '');
                    grupo.appendChild(option);
                });
            });
            campoUbicacion.value = tipoActual && idActual ? tipoActual + ':' + idActual : '';
        }

        function llenarEmpleados(idActual = '', nombreActual = '') {
            const selectedLocation = campoUbicacion.selectedOptions[0];
            const tipoUbicacion = selectedLocation ? selectedLocation.dataset.tipo : '';
            const idUbicacion = campoUbicacion.value.split(':')[1] || '';
            const municipioUbicacion = selectedLocation ? selectedLocation.dataset.municipio : '';
            campoEmpleado.innerHTML = '<option value="">' +
                (tipoUbicacion ? '-- Seleccione --' : '-- Seleccione primero la ubicación --') + '</option>';
            let empleadoSeleccionado = false;
            empleados.forEach(emp => {
                const bibliotecaEmpleado = bibliotecas.find(bib => String(bib.id) === String(emp.id_biblioteca));
                if (!bibliotecaEmpleado) return;
                if (tipoUbicacion === 'biblioteca' && String(emp.id_biblioteca) !== String(idUbicacion)) return;
                if (tipoUbicacion === 'espacio' &&
                    (!municipioUbicacion || String(bibliotecaEmpleado.id_municipio) !== String(municipioUbicacion))) return;
                if (!tipoUbicacion) return;
                const nombreCompleto = `${emp.nombre} ${emp.apellido}`.trim();
                const option = document.createElement('option');
                option.value = emp.id;
                option.textContent = tipoUbicacion === 'espacio'
                    ? `${nombreCompleto} — ${bibliotecaEmpleado.nombre}`
                    : nombreCompleto;
                if (idActual && String(emp.id) === String(idActual)) {
                    option.selected = true;
                    empleadoSeleccionado = true;
                } else if (!idActual && nombreActual && normalizarTexto(nombreCompleto) === normalizarTexto(nombreActual)) {
                    option.selected = true;
                    empleadoSeleccionado = true;
                }
                campoEmpleado.appendChild(option);
            });
            if (!empleadoSeleccionado) campoEmpleado.value = '';
        }

        function ubicacionCreada(ubicacion) {
            const registro = {
                id: ubicacion.id,
                nombre: ubicacion.nombre,
                id_parroquia: ubicacion.id_parroquia,
                id_municipio: ubicacion.id_municipio,
            };
            const registros = ubicacion.tipo === 'biblioteca' ? bibliotecas : espacios;
            registros.push(registro);
            llenarUbicaciones(ubicacion.tipo, ubicacion.id);
            campoUbicacion.dispatchEvent(new Event('change'));
        }
        window.agregarUbicacionCreada = ubicacionCreada;

        function textoSeleccionado(select) {
            const option = select.selectedOptions[0];
            return select.value && option ? option.textContent.trim() : '';
        }

        // Deshabilita los estados a los que no se puede pasar desde el estado actual.
        function restringirEstados(estadoActual) {
            const select = document.getElementById('campo_estado');
            const permitidos = estadoActual ? (TRANSICIONES_ESTADO[estadoActual] || [estadoActual]) : null;
            Array.from(select.options).forEach(opt => {
                opt.disabled = permitidos ? !permitidos.includes(opt.value) : false;
            });
        }

        async function cargarInstituciones() {
            try {
                const resp = await fetch('../controladores/institucion_contr.php?action=listar');
                const json = await resp.json();
                if (json.success) {
                    instituciones = json.data;
                    llenarInstituciones();
                }
            } catch (e) {
                console.error('No se pudieron cargar las instituciones', e);
            }
        }

        async function cargarBibliotecas() {
            try {
                const resp = await fetch('../controladores/biblioteca_contr.php?action=listar');
                const json = await resp.json();
                if (json.success) {
                    const seleccionActual = campoUbicacion.value.split(':');
                    const empleadoActual = campoEmpleado.value;
                    bibliotecas = json.data;
                    llenarUbicaciones(seleccionActual[0], seleccionActual[1]);
                    llenarEmpleados(empleadoActual);
                }
            } catch (e) {
                console.error('No se pudieron cargar las bibliotecas', e);
            }
        }

        async function cargarEspacios() {
            try {
                const resp = await fetch('../controladores/espacio_contr.php?action=listar');
                const json = await resp.json();
                if (json.success) {
                    const seleccionActual = campoUbicacion.value.split(':');
                    const empleadoActual = campoEmpleado.value;
                    espacios = json.data;
                    llenarUbicaciones(seleccionActual[0], seleccionActual[1]);
                    llenarEmpleados(empleadoActual);
                }
            } catch (e) {
                console.error('No se pudieron cargar los espacios culturales', e);
            }
        }

        async function cargarEmpleados() {
            try {
                const resp = await fetch('../controladores/empleado_contr.php?action=listar');
                const json = await resp.json();
                if (json.success) {
                    empleados = json.data;
                    llenarEmpleados(campoEmpleado.value);
                }
            } catch (e) {
                console.error('No se pudieron cargar los empleados', e);
            }
        }

        async function cargarSolicitudes() {
            tablaBody.innerHTML = '<tr><td colspan="' + columnasTabla + '">Cargando...</td></tr>';
            try {
                const resp = await fetch(endpoint + '?action=listar');
                const json = await resp.json();
                if (!json.success) {
                    tablaBody.innerHTML = '<tr><td colspan="' + columnasTabla + '">No se pudieron cargar las solicitudes.</td></tr>';
                    return;
                }
                solicitudesCargadas = json.data || [];
                const totalPaginas = Math.max(1, Math.ceil(solicitudesCargadas.length / filasPorPagina));
                paginaActual = Math.min(paginaActual, totalPaginas);
                renderTabla();
            } catch (e) {
                tablaBody.innerHTML = '<tr><td colspan="' + columnasTabla + '">Error al conectar con el servidor.</td></tr>';
            }
        }

        function renderTabla() {
            const solicitudes = solicitudesFiltradas();
            const totalPaginas = Math.max(1, Math.ceil(solicitudes.length / filasPorPagina));
            const inicio = (paginaActual - 1) * filasPorPagina;
            const rows = solicitudes.slice(inicio, inicio + filasPorPagina);
            if (!rows.length) {
                tablaBody.innerHTML = '<tr><td colspan="' + columnasTabla + '">' + (buscarSolicitudes.value.trim() ? 'No se encontraron solicitudes para esa búsqueda.' : 'No hay solicitudes registradas.') + '</td></tr>';
                renderPaginacion(totalPaginas);
                return;
            }
            const html = rows.map(row => `
                <tr>
                    <td>${row.id}</td>
                    <td>${escapeHtml(row.institucion)}</td>
                    <td>${escapeHtml(row.nombre_actividad)}</td>
                    <td>${escapeHtml(row.artista)}</td>
                    <td>${escapeHtml(row.fecha_solicitud)}</td>
                    <td>${escapeHtml(String(row.fecha_registro || '').replace('T', ' ').slice(0, 16))}</td>
                    <td>${escapeHtml(row.hora_solicitud)}</td>
                    <td>${escapeHtml(row.lugar)}</td>
                    <td>${escapeHtml(row.responsable)}</td>
                    <td>${escapeHtml(formatearEstimacionParticipantes(row.participantes))}</td>
                    <td>${escapeHtml(row.descripcion)}</td>
                    <td>${escapeHtml(formatearEstado(row.estado))}</td>
                    ${puedeEditarSolicitudes ? `<td class="col-acciones">
                        <button type="button" class="btn-icon btn-edit" data-id="${row.id}"><i class="fas fa-pen"></i></button>
                        ${esAdmin ? `<button type="button" class="btn-icon btn-delete" data-id="${row.id}"><i class="fas fa-trash"></i></button>` : ''}
                    </td>` : ''}
                </tr>
            `).join('');
            tablaBody.innerHTML = html;
            tablaBody.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const solicitud = rows.find(r => String(r.id) === String(id));
                    if (solicitud) abrirModalEditar(solicitud);
                });
            });
            tablaBody.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', () => abrirConfirmarEliminar(btn.dataset.id));
            });
            renderPaginacion(totalPaginas);
        }

        buscarSolicitudesForm.addEventListener('submit', (event) => event.preventDefault());
        buscarSolicitudes.addEventListener('input', () => {
            paginaActual = 1;
            limpiarBusquedaSolicitud.hidden = !buscarSolicitudes.value.trim();
            renderTabla();
        });
        filtroEstadoSolicitud.addEventListener('change', () => {
            paginaActual = 1;
            renderTabla();
        });
        limpiarBusquedaSolicitud.addEventListener('click', () => {
            buscarSolicitudes.value = '';
            limpiarBusquedaSolicitud.hidden = true;
            paginaActual = 1;
            buscarSolicitudes.focus();
            renderTabla();
        });

        function renderPaginacion(totalPaginas) {
            if (!paginacion || totalPaginas <= 1) {
                if (paginacion) paginacion.innerHTML = '';
                return;
            }
            let html = '';
            for (let pagina = 1; pagina <= totalPaginas; pagina++) {
                html += '<button type="button" class="paginacion__pagina' + (pagina === paginaActual ? ' activa' : '') + '"' +
                    (pagina === paginaActual ? ' aria-current="page"' : '') + ' data-page="' + pagina + '">' + pagina + '</button>';
            }
            paginacion.innerHTML = html;
            paginacion.querySelectorAll('[data-page]').forEach((boton) => {
                boton.addEventListener('click', () => {
                    paginaActual = Number(boton.dataset.page);
                    renderTabla();
                });
            });
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatearEstimacionParticipantes(participantes) {
            const cantidad = Number(participantes);
            if (!Number.isFinite(cantidad) || cantidad < 2) return '';
            return cantidad <= 50 ? '2 a 50' : (cantidad < 100 ? '50 a 100' : '100 o más');
        }

        function abrirConfirmarEliminar(id) {
            if (!confirm('¿Eliminar esta solicitud? Esta acción no se puede deshacer.')) {
                return;
            }
            eliminarSolicitud(id);
        }

        async function eliminarSolicitud(id) {
            try {
                const body = new URLSearchParams();
                body.append('action', 'eliminar');
                body.append('id', id);
                const resp = await fetch(endpoint, { method: 'POST', body });
                const json = await resp.json();
                mostrarAlerta(json.message, json.success ? 'success' : 'error');
                if (json.success) cargarSolicitudes();
            } catch (e) {
                mostrarAlerta('Error de conexión con el servidor.', 'error');
            }
        }

        solicitudForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            ocultarErrorModal();

            const data = {
                id_institucion: document.getElementById('campo_id_institucion').value,
                ubicacion: campoUbicacion.value,
                id_empleado: campoEmpleado.value,
                fecha_solicitud: document.getElementById('campo_fecha_solicitud').value,
                hora_solicitud: document.getElementById('campo_hora_solicitud').value,
                lugar: textoSeleccionado(campoUbicacion),
                responsable: textoSeleccionado(campoEmpleado),
                participantes: document.getElementById('campo_participantes').value,
                id_artista: document.getElementById('campo_artista').value,
                nombre_actividad: document.getElementById('campo_nombre_actividad').value.trim(),
                descripcion: document.getElementById('campo_descripcion').value.trim(),
                estado: document.getElementById('campo_estado').value,
            };

            if (!data.id_institucion) { mostrarErrorModal('Seleccione una institución.'); return; }
            if (!data.ubicacion) { mostrarErrorModal('Seleccione la biblioteca o el espacio cultural de la solicitud.'); return; }
            if (!data.id_empleado) { mostrarErrorModal('Seleccione el empleado responsable.'); return; }
            if (!data.fecha_solicitud) { mostrarErrorModal('Seleccione la fecha de la actividad.'); return; }
            if (!validarAnticipacionFechaActividad()) return;
            if (!data.hora_solicitud) { mostrarErrorModal('Indique la hora de la solicitud.'); return; }
            if (!data.lugar) { mostrarErrorModal('Seleccione la ubicación de la solicitud.'); return; }
            if (!data.responsable) { mostrarErrorModal('Seleccione el empleado responsable de la solicitud.'); return; }
            if (!data.nombre_actividad) { mostrarErrorModal('Indique el nombre de la actividad.'); return; }
            if (data.participantes === '') { mostrarErrorModal('Seleccione una estimación de participantes.'); return; }

            const body = new URLSearchParams();
            const esEdicion = formId.value !== '';
            body.append('action', esEdicion ? 'actualizar' : 'crear');
            if (esEdicion) body.append('id', formId.value);
            Object.entries(data).forEach(([key, value]) => body.append(key, value));

            try {
                const resp = await fetch(endpoint, { method: 'POST', body });
                const json = await resp.json();
                if (!json.success) {
                    mostrarErrorModal(json.message);
                    return;
                }
                cerrarModal();
                cargarSolicitudes();
                mostrarAlerta(json.message, 'success');
            } catch (e) {
                mostrarErrorModal('Error de conexión con el servidor.');
            }
        });

        document.getElementById('campo_fecha_solicitud').addEventListener('input', validarAnticipacionFechaActividad);
        document.getElementById('campo_fecha_solicitud').addEventListener('change', validarAnticipacionFechaActividad);
        btnNuevaSolicitud.addEventListener('click', abrirModalNuevo);
        btnExportarSolicitudes.addEventListener('click', () => {
            const termino = buscarSolicitudes.value.trim();
            const parametros = new URLSearchParams();
            if (termino) parametros.set('q', termino);
            if (filtroEstadoSolicitud.value) parametros.set('estado', filtroEstadoSolicitud.value);
            const query = parametros.toString();
            const urlReporte = '../reportes/exportar_solicitudes.php' + (query ? '?' + query : '');
            abrirReportePdf(
                urlReporte,
                'Reporte de solicitudes',
                btnExportarSolicitudes,
                mostrarAlerta
            );
        });
        btnExportarExcelSolicitudes.addEventListener('click', () => {
            const termino = buscarSolicitudes.value.trim();
            const parametros = new URLSearchParams();
            if (termino) parametros.set('q', termino);
            if (filtroEstadoSolicitud.value) parametros.set('estado', filtroEstadoSolicitud.value);
            const urlReporte = '../reportes/exportar_excel.php?reporte=solicitud' +
                (parametros.toString() ? '&' + parametros.toString() : '');
            abrirReporteExcel(urlReporte, 'Reporte de solicitudes', btnExportarExcelSolicitudes, mostrarAlerta);
        });
        modalClose.addEventListener('click', cerrarModal);
        btnCancelar.addEventListener('click', cerrarModal);
        modalBackdrop.addEventListener('click', cerrarModal);

        window.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                cerrarModal();
            }
        });

        campoUbicacion.addEventListener('change', () => llenarEmpleados());

        datosFormularioCargados = Promise.all([
            cargarInstituciones(),
            cargarBibliotecas(),
            cargarEspacios(),
            cargarEmpleados(),
        ]);
        cargarSolicitudes();
    })();
    </script>
    <script src="./js/ubicacion_rapida.js?v=<?= filemtime(__DIR__ . '/js/ubicacion_rapida.js') ?>"></script>
</body>
</html>
