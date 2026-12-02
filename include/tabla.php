<div class="container_padre">
	<div class="tabla__container">
		<h1 class="planificacion__title">Planificación de Actividades Culturales</h1>
		<table class="tabla-planificacion">
			<thead>
				<tr>
					<th colspan="26" class="editar-header">
						<button class="btn-editar-tabla">
							<i class="fas fa-edit"></i> Editar Planificación
						</button>
					</th>
				</tr>
				<tr>
					<th>N°</th>
					<th>Tipo de actividad</th>
					<th>Día de la actividad</th>
					<th>Fecha de la actividad</th>
					<th>Descripción de la actividad</th>
					<th>Objetivo / enfoque</th>
					<th>Nivel de impacto</th>
					<th>Cant. participantes</th>
					<th>Expresiones culturales</th>
					<th>Organización popular</th>
					<th>Requerimientos</th>
					<th>Impacto comunicacional</th>
					<th>Observaciones</th>
					<th>Actividad cerrada</th>
					<th>Mujeres adultas mayores</th>
					<th>Hombres adultos mayores</th>
					<th>Mujeres</th>
					<th>Hombres</th>
					<th>Niñas</th>
					<th>Niños</th>
					<th>Municipio</th>
					<th>Parroquia</th>
					<th>Espacio cultural</th>
					<th>Comuna</th>
					<th>Responsable</th>
					<th>Teléfono responsable</th>
				</tr>
			</thead>
			<tbody>
    <?php
    try {
        require_once __DIR__ . '/../modelos/actividad.php';
        $actividadModel = new Actividad();
        
        
        
        
        
        
        $actividades = $actividadModel->mostrarActividadesCompletas(esAdministrador() ? null : (int) ((guardian_idBibliotecaSesion())));
        $errorMessage = '';
    } catch (Exception $e) {
        $actividades = [];
        $errorMessage = $e->getMessage();
    }

    if (!empty($errorMessage)) {
        echo '<tr><td colspan="26">Aparecerá vacío porque aún no hay base de datos configurada. Detalle: ' . htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') . '</td></tr>';
    } elseif (empty($actividades)) {
        echo '<tr><td colspan="26">No hay actividades registradas.</td></tr>';
    } else {
        $idx = 1;
        foreach ($actividades as $a) {
            $fecha = (isset($a['fecha']) ? $a['fecha'] : (''));
            try {
                $fechaFmt = $fecha ? (new DateTime($fecha))->format('d/m/Y') : '';
            } catch (Exception $ex) {
                $fechaFmt = $fecha;
            }

            echo '<tr>';
            echo '<td>' . $idx++ . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['nombre']) ? $a['nombre'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['dia_semana']) ? $a['dia_semana'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['descripcion']) ? $a['descripcion'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['objetivo']) ? $a['objetivo'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['nivel_impacto']) ? $a['nivel_impacto'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['participantes']) ? $a['participantes'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['expresiones_culturales']) ? $a['expresiones_culturales'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['organizacion_popular']) ? $a['organizacion_popular'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['requerimiento']) ? $a['requerimiento'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['impacto_comunicacional']) ? $a['impacto_comunicacional'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['observaciones']) ? $a['observaciones'] : ('')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . (!empty($a['cerrada']) ? 'Sí' : 'No') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['adulta_mayor_mujer']) ? $a['adulta_mayor_mujer'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['adulto_mayor_hombre']) ? $a['adulto_mayor_hombre'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['mujer']) ? $a['mujer'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['hombre']) ? $a['hombre'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['ninas']) ? $a['ninas'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)((isset($a['ninos']) ? $a['ninos'] : (0))), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['municipio']) ? $a['municipio'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['parroquia']) ? $a['parroquia'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['espacio_cultural']) ? $a['espacio_cultural'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['comuna']) ? $a['comuna'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['responsable']) ? $a['responsable'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((isset($a['telefono_responsable']) ? $a['telefono_responsable'] : ('N/A')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '</tr>';
        }
    }
    ?>
</tbody>
		</table>
	</div>
</div>
