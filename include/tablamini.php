<?php
require_once __DIR__ . '/../helpers/busqueda.php';

$actividades = [];
$errorMessage = '';
$totalActividades = 0;
$totalParticipantes = 0;
$municipiosActivos = [];
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$filtroEstado = obtenerFiltroEstadoActividad();
$estadosFiltro = estadosActividadFiltro();

try {
    require_once __DIR__ . '/../modelos/actividad.php';
    $actividadModel = new Actividad();
    
    
    $actividades = $actividadModel->mostrarActividadesCompletas(esAdministrador() ? null : (int) ((guardian_idBibliotecaSesion())));
    if ($busqueda !== '') {
        $actividades = filtrarFilasPorBusqueda($actividades, $busqueda);
    }
    $actividades = filtrarFilasPorEstado($actividades, $filtroEstado);
    usort($actividades, function (array $a, array $b) {
        return (int) $b['id'] - (int) $a['id'];
    });
    $totalActividades = count($actividades);
    $actividadesPorPagina = 10;
    $paginaActual = max(1, intval((isset($_GET['page']) ? $_GET['page'] : (1))));
    $totalPaginas = max(1, (int)ceil($totalActividades / $actividadesPorPagina));
    $paginaActual = min($paginaActual, $totalPaginas);
    $actividades = array_slice($actividades, ($paginaActual - 1) * $actividadesPorPagina, $actividadesPorPagina);

    foreach ($actividades as $actividad) {
        $totalParticipantes += intval((isset($actividad['participantes']) ? $actividad['participantes'] : (0)));
        if (!empty($actividad['municipio'])) {
            $municipiosActivos[$actividad['municipio']] = true;
        }
    }
} catch (Exception $e) {
    $errorMessage = $e->getMessage();
}
?>

<style>
    .badge-estado {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .badge-estado--pendiente {
        background: #fde68a;
        color: #78350f;
    }
    .badge-estado--confirmada {
        background: #bfdbfe;
        color: #1e40af;
    }
    .badge-estado--ejecutada {
        background: #bbf7d0;
        color: #166534;
    }
    .badge-estado--cancelada {
        background: #fecaca;
        color: #991b1b;
    }
</style>
<div class="tabla__container">
                <div class="tabla__header">
                    <h2 class="section-title">Cronograma Semanal de Actividades</h2>
                    <form class="tabla-filtros" method="get" role="search">
                        <label class="sr-only" for="filtroEstadoActividad">Filtrar por estado</label>
                        <select id="filtroEstadoActividad" name="estado" class="tabla-filtro-estado" onchange="this.form.submit()">
                            <option value=""><?php echo $filtroEstado === '' ? 'Filtrar por estado' : 'Todos los estados'; ?></option>
                            <?php foreach ($estadosFiltro as $valorEstado => $etiquetaEstado): ?>
                                <option value="<?php echo htmlspecialchars($valorEstado, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $filtroEstado === $valorEstado ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars($etiquetaEstado, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="tabla-buscador">
                            <label class="sr-only" for="buscarActividad">Buscar actividad</label>
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input  type="search"
                                   id="buscarActividad"
                                   name="q"
                                   value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Buscar actividad..."
                                   autocomplete="off">
                            <?php if ($busqueda !== ''): ?>
                                <a href="index.php<?php echo $filtroEstado !== '' ? '?estado=' . urlencode($filtroEstado) : ''; ?>" class="tabla-buscador__limpiar" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <button type="button" class="btn-primary btn-exportar" id="btnExportarActividades">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </button>
                    <button type="button" class="btn-primary btn-exportar" id="btnExportarExcelActividades">
                        <i class="fas fa-file-excel"></i> Exportar Excel
                    </button>
                </div>
                <table class="tabla-planificacion">
                    <thead>
                        <tr>
                            <th class="col-index">N°</th>
                            <th class="col-actividad">Actividad</th>
                            <th class="col-estado">Estado</th>
                            <th class="col-fecha">Fecha</th>
                            <th class="col-dia">Día Semana</th>
                            <th class="col-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($errorMessage)): ?>
                            <tr>
                                <td colspan="6">Error: <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php elseif (empty($actividades)): ?>
                            <tr>
                                <td colspan="6"><?php echo $busqueda !== '' ? 'No se encontraron actividades para esa búsqueda.' : ($filtroEstado !== '' ? 'No hay actividades con ese estado.' : 'No hay actividades registradas.'); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($actividades as $index => $actividad): ?>
                                <?php
                                    $idBibliotecaSesion = (int) ((guardian_idBibliotecaSesion()));
                                    $puedeEditarActividad = esAdministrador()
                                        || (esCoordinador() && (
                                            (int) ((isset($actividad['id_biblioteca']) ? $actividad['id_biblioteca'] : (0))) === $idBibliotecaSesion
                                            || (
                                                empty($actividad['id_biblioteca'])
                                                && (int) ((isset($actividad['id_biblioteca_responsable']) ? $actividad['id_biblioteca_responsable'] : (0))) === $idBibliotecaSesion
                                            )
                                        ));
                                ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>

                                    <td><strong><?php echo htmlspecialchars((isset($actividad['nombre']) ? $actividad['nombre'] : ('')), ENT_QUOTES, 'UTF-8'); ?></strong></td>

                                    <td>
                                        <?php
                                            $estadoActividad = strtolower(trim((string)((isset($actividad['estado']) ? $actividad['estado'] : ('confirmada')))));
                                            $estadoLabels = [
                                                'pendiente'  => 'Pendiente',
                                                'confirmada' => 'Confirmada',
                                                'ejecutada'  => 'Ejecutada',
                                                'cancelada'  => 'Cancelada',
                                            ];
                                            $estadoLabel = (isset($estadoLabels[$estadoActividad]) ? $estadoLabels[$estadoActividad] : (ucfirst($estadoActividad)));
                                        ?>
                                        <span class="badge-estado badge-estado--<?php echo htmlspecialchars($estadoActividad, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($estadoLabel, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                            $fecha = (isset($actividad['fecha']) ? $actividad['fecha'] : (''));
                                            $fechaFmt = '';
                                            try {
                                                $fechaFmt = $fecha ? (new DateTime($fecha))->format('d/m/Y') : '';
                                            } catch (Exception $ex) {
                                                $fechaFmt = $fecha;
                                            }
                                            echo htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8');
                                        ?>
                                    </td>

                                    <td><?php echo htmlspecialchars((isset($actividad['dia_semana']) ? $actividad['dia_semana'] : ('')), ENT_QUOTES, 'UTF-8'); ?></td>

                                    <td class="col-acciones">
                                        
                                        <div class="acciones-grupo">
                                            <button type="button"
                                                    class="btn-icon btn-ver-mas"
                                                    title="Ver más"
                                                    aria-expanded="false"
                                                    data-target="detalle-actividad-<?php echo htmlspecialchars($actividad['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                            <?php if ($puedeEditarActividad): ?>
                                        <button type="button"
                                                class="btn-icon btn-edit-actividad"
                                                title="Editar"
                                                data-id="<?php echo htmlspecialchars($actividad['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-nombre="<?php echo htmlspecialchars((isset($actividad['nombre']) ? $actividad['nombre'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-descripcion="<?php echo htmlspecialchars((isset($actividad['descripcion']) ? $actividad['descripcion'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-objetivo="<?php echo htmlspecialchars((isset($actividad['objetivo']) ? $actividad['objetivo'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-participantes="<?php echo htmlspecialchars((isset($actividad['participantes']) ? $actividad['participantes'] : ('0')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-fecha="<?php echo htmlspecialchars((isset($actividad['fecha']) ? $actividad['fecha'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-hora="<?php echo htmlspecialchars(substr((string)((isset($actividad['hora']) ? $actividad['hora'] : (''))), 0, 5), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-dia="<?php echo htmlspecialchars((isset($actividad['dia_semana']) ? $actividad['dia_semana'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-estado="<?php echo htmlspecialchars((isset($actividad['estado']) ? $actividad['estado'] : ('confirmada')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-nivel-impacto="<?php echo htmlspecialchars((isset($actividad['nivel_impacto']) ? $actividad['nivel_impacto'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-id-artista="<?php echo htmlspecialchars((isset($actividad['id_artista']) ? $actividad['id_artista'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-expresiones-culturales="<?php echo htmlspecialchars((isset($actividad['expresiones_culturales']) ? $actividad['expresiones_culturales'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-organizacion-popular="<?php echo htmlspecialchars((isset($actividad['organizacion_popular']) ? $actividad['organizacion_popular'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-requerimiento="<?php echo htmlspecialchars((isset($actividad['requerimiento']) ? $actividad['requerimiento'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-impacto-comunicacional="<?php echo htmlspecialchars((isset($actividad['impacto_comunicacional']) ? $actividad['impacto_comunicacional'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-observaciones="<?php echo htmlspecialchars((isset($actividad['observaciones']) ? $actividad['observaciones'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-cerrada="<?php echo htmlspecialchars((string)((isset($actividad['cerrada']) ? $actividad['cerrada'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-adulta-mayor-mujer="<?php echo htmlspecialchars((string)((isset($actividad['adulta_mayor_mujer']) ? $actividad['adulta_mayor_mujer'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-adulto-mayor-hombre="<?php echo htmlspecialchars((string)((isset($actividad['adulto_mayor_hombre']) ? $actividad['adulto_mayor_hombre'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-mujer="<?php echo htmlspecialchars((string)((isset($actividad['mujer']) ? $actividad['mujer'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-hombre="<?php echo htmlspecialchars((string)((isset($actividad['hombre']) ? $actividad['hombre'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-ninas="<?php echo htmlspecialchars((string)((isset($actividad['ninas']) ? $actividad['ninas'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-ninos="<?php echo htmlspecialchars((string)((isset($actividad['ninos']) ? $actividad['ninos'] : (0))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-municipio-id="<?php echo htmlspecialchars((isset($actividad['municipio_id']) ? $actividad['municipio_id'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-parroquia="<?php echo htmlspecialchars((isset($actividad['parroquia']) ? $actividad['parroquia'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-comuna="<?php echo htmlspecialchars((isset($actividad['comuna']) ? $actividad['comuna'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-espacio="<?php echo htmlspecialchars((string)((isset($actividad['id_espacio_cultural']) ? $actividad['id_espacio_cultural'] : (''))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-id-biblioteca="<?php echo htmlspecialchars((isset($actividad['id_biblioteca']) ? $actividad['id_biblioteca'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-id-tipo-actividad="<?php echo htmlspecialchars((string)((isset($actividad['id_tipo_actividad']) ? $actividad['id_tipo_actividad'] : (''))), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-responsable="<?php echo htmlspecialchars((isset($actividad['responsable']) ? $actividad['responsable'] : ('')), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-telefono="<?php echo htmlspecialchars((isset($actividad['telefono_responsable']) ? $actividad['telefono_responsable'] : ('')), ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <?php endif; ?>
                                                <?php if (((isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : (''))) === 'administrador'): ?>
                                        <form action="../controladores/actividad_contr.php" method="POST" class="form-eliminar-actividad" style="display:inline;">
                                            <input type="hidden" name="action" value="eliminar">
                                           
                                            
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($actividad['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" class="btn-icon btn-delete" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                    
                                        </form>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>

                                
                                <tr class="fila-detalle"
                                    id="detalle-actividad-<?php echo htmlspecialchars($actividad['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                    style="display:none;">
                                    <td colspan="6">
                                        <div class="detalle-actividad">
                                            <p><strong>Descripción:</strong> <?php echo htmlspecialchars((isset($actividad['descripcion']) ? $actividad['descripcion'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Estado:</strong> <?php echo htmlspecialchars($estadoLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Fecha:</strong> <?php echo htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Hora:</strong> <?php echo htmlspecialchars(substr((string)((isset($actividad['hora']) ? $actividad['hora'] : (''))), 0, 5), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Objetivo:</strong> <?php echo htmlspecialchars((isset($actividad['objetivo']) ? $actividad['objetivo'] : ('No definido')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Tipo de actividad:</strong> <?php echo htmlspecialchars((isset($actividad['tipo_actividad']) ? $actividad['tipo_actividad'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Participantes:</strong> <?php echo htmlspecialchars((isset($actividad['participantes']) ? $actividad['participantes'] : ('0')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Nivel de impacto:</strong> <?php echo htmlspecialchars((isset($actividad['nivel_impacto']) ? $actividad['nivel_impacto'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Artista:</strong> <?php echo htmlspecialchars((isset($actividad['artista']) ? $actividad['artista'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Expresiones culturales:</strong> <?php echo htmlspecialchars((isset($actividad['expresiones_culturales']) ? $actividad['expresiones_culturales'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Organización popular:</strong> <?php echo htmlspecialchars((isset($actividad['organizacion_popular']) ? $actividad['organizacion_popular'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Requerimientos:</strong> <?php echo htmlspecialchars((isset($actividad['requerimiento']) ? $actividad['requerimiento'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Impacto comunicacional:</strong> <?php echo htmlspecialchars((isset($actividad['impacto_comunicacional']) ? $actividad['impacto_comunicacional'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Observaciones:</strong> <?php echo htmlspecialchars((isset($actividad['observaciones']) ? $actividad['observaciones'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Actividad cerrada:</strong> <?php echo !empty($actividad['cerrada']) ? 'Sí' : 'No'; ?></p>
                                            <p><strong>Mujeres adultas mayores:</strong> <?php echo htmlspecialchars((string)((isset($actividad['adulta_mayor_mujer']) ? $actividad['adulta_mayor_mujer'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Hombres adultos mayores:</strong> <?php echo htmlspecialchars((string)((isset($actividad['adulto_mayor_hombre']) ? $actividad['adulto_mayor_hombre'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Mujeres:</strong> <?php echo htmlspecialchars((string)((isset($actividad['mujer']) ? $actividad['mujer'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Hombres:</strong> <?php echo htmlspecialchars((string)((isset($actividad['hombre']) ? $actividad['hombre'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Niñas:</strong> <?php echo htmlspecialchars((string)((isset($actividad['ninas']) ? $actividad['ninas'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Niños:</strong> <?php echo htmlspecialchars((string)((isset($actividad['ninos']) ? $actividad['ninos'] : (0))), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Municipio:</strong> <?php echo htmlspecialchars((isset($actividad['municipio']) ? $actividad['municipio'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Parroquia:</strong> <?php echo htmlspecialchars((isset($actividad['parroquia']) ? $actividad['parroquia'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Comuna:</strong> <?php echo htmlspecialchars((isset($actividad['comuna']) ? $actividad['comuna'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php if (trim((string)((isset($actividad['espacio_cultural']) ? $actividad['espacio_cultural'] : ('')))) !== ''): ?>
                                            <p><strong>Espacio cultural:</strong> <?php echo htmlspecialchars($actividad['espacio_cultural'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php endif; ?>
                                            <?php if (trim((string)((isset($actividad['biblioteca']) ? $actividad['biblioteca'] : ('')))) !== ''): ?>
                                            <p><strong>Biblioteca:</strong> <?php echo htmlspecialchars($actividad['biblioteca'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php endif; ?>
                                            <p><strong>Responsable:</strong> <?php echo htmlspecialchars((isset($actividad['responsable']) ? $actividad['responsable'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <p><strong>Teléfono responsable:</strong> <?php echo htmlspecialchars((isset($actividad['telefono_responsable']) ? $actividad['telefono_responsable'] : ('')), ENT_QUOTES, 'UTF-8'); ?></p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php if ($totalPaginas > 1): ?>
                    <nav class="paginacion" aria-label="Páginas de actividades">
                        <?php for ($pagina = 1; $pagina <= $totalPaginas; $pagina++): ?>
                            <a href="?page=<?php echo $pagina; ?>&amp;q=<?php echo urlencode($busqueda); ?>&amp;estado=<?php echo urlencode($filtroEstado); ?>"
                               class="paginacion__pagina<?php echo $pagina === $paginaActual ? ' activa' : ''; ?>"
                               <?php echo $pagina === $paginaActual ? 'aria-current="page"' : ''; ?>>
                                <?php echo $pagina; ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
                
            </div>