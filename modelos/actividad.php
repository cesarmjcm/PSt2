<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../helpers/validador.php';

class Actividad {

    // Reprogramación: no hay columna para guardarla. Cuando al editar una actividad cambia su fecha,
    // el controlador deja en la bitácora (acción "Editar") un detalle con este formato:
    //   "Actividad #12 actualizada: Nombre | reprogramada: 2026-11-10 -> 2026-11-20"
    // Este método lee esos registros y devuelve [id_actividad => fecha que tenía la primera vez que se reprogramó].
    private function fechasOriginalesDesdeBitacora()
    {
        $mapa = [];
        try {
            $stmt = Conexion::conectar()->query(
                "SELECT detalle FROM bitacora WHERE accion = 'Editar' AND detalle LIKE '%| reprogramada: %' ORDER BY id ASC"
            );
            while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (preg_match('/^Actividad #(\d+) actualizada:.*\| reprogramada: (\d{4}-\d{2}-\d{2}) -> (\d{4}-\d{2}-\d{2})$/s', $fila['detalle'], $m)) {
                    $idAct = (int) $m[1];
                    if (!isset($mapa[$idAct])) {
                        $mapa[$idAct] = $m[2];
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[Actividad::fechasOriginalesDesdeBitacora] ' . $e->getMessage());
        }
        return $mapa;
    }

    // Convierte los nombres de parroquia y comuna que llegan del formulario en ids.
    // Solo se guarda actividad.id_comuna: la parroquia y el municipio se obtienen
    // con JOINs (actividad -> comuna -> parroquia -> municipio), la comuna hace de "puente".
    private function resolverUbicacion(PDO $pdo, array $d)
    {
        $idMunicipio = !empty($d['municipio_id']) ? (int) $d['municipio_id'] : 0;
        $nombreParroquia = trim((string) ((isset($d['parroquia']) ? $d['parroquia'] : (''))));
        $nombreComuna = trim((string) ((isset($d['comuna']) ? $d['comuna'] : (''))));
        $idParroquia = null;
        $idComuna = null;

        if ($nombreComuna !== '') {
            $sql = "SELECT c.id, c.id_parroquia
                    FROM comuna c
                    JOIN parroquia p ON p.id = c.id_parroquia
                    WHERE c.nombre = ?";
            $params = [$nombreComuna];
            if ($nombreParroquia !== '') {
                $sql .= " AND p.nombre = ?";
                $params[] = $nombreParroquia;
            }
            if ($idMunicipio > 0) {
                $sql .= " AND p.id_municipio = ?";
                $params[] = $idMunicipio;
            }
            $stmt = $pdo->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($fila) {
                $idComuna = (int) $fila['id'];
                $idParroquia = (int) $fila['id_parroquia'];
            }
        } elseif ($nombreParroquia !== '') {
            $sql = "SELECT id FROM parroquia WHERE nombre = ?";
            $params = [$nombreParroquia];
            if ($idMunicipio > 0) {
                $sql .= " AND id_municipio = ?";
                $params[] = $idMunicipio;
            }
            $stmt = $pdo->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($fila) {
                $idParroquia = (int) $fila['id'];
            }
        }

        return [$idParroquia, $idComuna];
    }

    /**
     * Valida con JOINs que la jerarquía municipio -> parroquia -> comuna elegida sea coherente.
     * Si el espacio cultural es el lugar, exige que su parroquia coincida con la actividad.
     */
    public function validarUbicacionJerarquica(array $d)
    {
        $errors = [];
        $idMunicipio = !empty($d['municipio_id']) ? (int) $d['municipio_id'] : 0;
        $nombreParroquia = trim((string) ((isset($d['parroquia']) ? $d['parroquia'] : (''))));
        $nombreComuna = trim((string) ((isset($d['comuna']) ? $d['comuna'] : (''))));
        $esEspacio = trim((string) ((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : ('')))) === 'espacio';

        if ($esEspacio && $nombreComuna === '') {
            $errors[] = 'Seleccione la comuna para asociar el espacio cultural a una parroquia.';
            return $errors;
        }

        $pdo = Conexion::conectar();
        $idParroquia = null;
        if ($nombreParroquia !== '') {
            $sql = "SELECT p.id FROM parroquia p
                    JOIN municipio m ON m.id = p.id_municipio
                    WHERE p.nombre = ?";
            $params = [$nombreParroquia];
            if ($idMunicipio > 0) {
                $sql .= " AND m.id = ?";
                $params[] = $idMunicipio;
            }
            $stmt = $pdo->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            $parroquia = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$parroquia) {
                $errors[] = 'La parroquia seleccionada no pertenece al municipio indicado.';
                return $errors;
            }
            $idParroquia = (int) $parroquia['id'];
        }

        $idParroquiaComuna = null;
        if ($nombreComuna !== '') {
            $sql = "SELECT c.id, c.id_parroquia FROM comuna c
                    JOIN parroquia p ON p.id = c.id_parroquia
                    JOIN municipio m ON m.id = p.id_municipio
                    WHERE c.nombre = ?";
            $params = [$nombreComuna];
            if ($nombreParroquia !== '') {
                $sql .= " AND p.nombre = ?";
                $params[] = $nombreParroquia;
            }
            if ($idMunicipio > 0) {
                $sql .= " AND m.id = ?";
                $params[] = $idMunicipio;
            }
            $stmt = $pdo->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            $comuna = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$comuna) {
                $errors[] = 'La comuna seleccionada no pertenece a la parroquia indicada.';
                return $errors;
            }
            $idParroquiaComuna = (int) $comuna['id_parroquia'];
            if ($idParroquia !== null && $idParroquia !== $idParroquiaComuna) {
                $errors[] = 'La comuna seleccionada no pertenece a la parroquia indicada.';
                return $errors;
            }
        }

        if ($esEspacio) {
            $idEspacio = (int) ((isset($d['id_espacio_cultural']) ? $d['id_espacio_cultural'] : (0)));
            $stmt = $pdo->prepare("SELECT id_parroquia FROM espacio_cultural WHERE id = ?");
            $stmt->execute([$idEspacio]);
            $espacio = $stmt->fetch(PDO::FETCH_ASSOC);
            $idParroquiaEsperada = $idParroquiaComuna !== null ? $idParroquiaComuna : $idParroquia;
            if (!$espacio || $idParroquiaEsperada === null || (int) $espacio['id_parroquia'] !== $idParroquiaEsperada) {
                $errors[] = 'El espacio cultural debe pertenecer a la parroquia seleccionada.';
            }
        }

        return $errors;
    }

    private function condicionBiblioteca($idBiblioteca, $alias = 'a')
    {
        if ($idBiblioteca === null) {
            return '';
        }

        return "({$alias}.id_biblioteca = ? OR ({$alias}.id_biblioteca IS NULL AND EXISTS (
            SELECT 1 FROM empleado e
            WHERE e.id = {$alias}.responsable AND e.id_biblioteca = ?
        )))";
    }

    private function condicionVisibilidad($idBiblioteca, $alias = 'a', $municipioAlias = 'p')
    {
        return "({$municipioAlias}.id_municipio = (
            SELECT p_usuario.id_municipio
            FROM biblioteca b_usuario
            JOIN parroquia p_usuario ON p_usuario.id = b_usuario.id_parroquia
            WHERE b_usuario.id = ?
        ) OR " . $this->condicionBiblioteca($idBiblioteca, $alias) . ")";
    }

    public function mostrarActividades($idBiblioteca = null) {
        $sql = "SELECT a.* FROM actividad a
            LEFT JOIN comuna c ON c.id = a.id_comuna
            LEFT JOIN biblioteca b ON b.id = COALESCE(
                a.id_biblioteca,
                (SELECT e.id_biblioteca FROM empleado e WHERE e.id = a.responsable)
            )
            LEFT JOIN parroquia p ON p.id = COALESCE(c.id_parroquia, b.id_parroquia)" .
            ($idBiblioteca !== null ? " WHERE " . $this->condicionVisibilidad($idBiblioteca) : "") .
            " ORDER BY a.fecha DESC";
        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($idBiblioteca !== null ? [$idBiblioteca, $idBiblioteca, $idBiblioteca] : []);
        $actividades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'normalizarDiaSemana'], $actividades);
    }

    private function normalizarDiaSemana(array $actividad) {
        if (!empty($actividad['fecha'])) {
            try {
                $fecha = new DateTime($actividad['fecha']);
                $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                $actividad['dia_semana'] = $dias[(int)$fecha->format('w')];
            } catch (Exception $e) {
                
            }
        }
        return $actividad;
    }

    public function mostrarActividadesCompletas($idBiblioteca = null) {
        
        
        
        
        
        
        $sql = "
            SELECT
                a.id,
                a.nombre,
                a.descripcion,
                a.objetivo,
                a.participantes,
                a.fecha,
                a.hora,
                a.dia_semana,
                a.estado,
                a.id_biblioteca,
                a.id_espacio_cultural,
                a.id_tipo_actividad,
                a.id_artista,
                a.expresiones_culturales,
                a.organizacion_popular,
                a.requerimiento,
                a.impacto_comunicacional,
                a.observaciones,
                a.cerrada,
                a.adulta_mayor_mujer,
                a.adulto_mayor_hombre,
                a.mujer,
                a.hombre,
                a.ninas,
                a.ninos,
                CONCAT(er.nombre, ' ', er.apellido) AS responsable,
                a.responsable AS id_empleado,
                er.telefono AS telefono_responsable,
                er.id_biblioteca AS id_biblioteca_responsable,
                ta.nombre AS tipo_actividad,
                CASE WHEN a.id_espacio_cultural IS NULL THEN b.nombre ELSE NULL END AS biblioteca,
                ec.nombre AS espacio_cultural,
                m.id AS municipio_id,
                m.nombre AS municipio,
                p.id AS parroquia_id,
                p.nombre AS parroquia,
                ni.nombre_impacto AS nivel_impacto,
                ar.nombre AS artista,
                c.nombre AS comuna
            FROM actividad a
            LEFT JOIN tipo_actividad ta ON ta.id = a.id_tipo_actividad
            LEFT JOIN biblioteca b ON b.id = COALESCE(
                a.id_biblioteca,
                (SELECT e.id_biblioteca FROM empleado e WHERE e.id = a.responsable)
            )
            LEFT JOIN espacio_cultural ec ON ec.id = a.id_espacio_cultural
            LEFT JOIN comuna c ON c.id = a.id_comuna
            -- La parroquia sale de la comuna de la actividad (comuna -> parroquia); si no tiene comuna, de la biblioteca.
            LEFT JOIN parroquia p ON p.id = COALESCE(c.id_parroquia, b.id_parroquia)
            LEFT JOIN municipio m ON m.id = p.id_municipio
            LEFT JOIN nivel_impacto ni ON ni.id = a.id_nivel_impacto
            LEFT JOIN artista ar ON ar.id = a.id_artista
            LEFT JOIN empleado er ON er.id = a.responsable
            " . ($idBiblioteca !== null ? "WHERE " . $this->condicionVisibilidad($idBiblioteca) : "") . "
            GROUP BY a.id
            ORDER BY a.fecha DESC
        ";
        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($idBiblioteca !== null ? [$idBiblioteca, $idBiblioteca, $idBiblioteca] : []);
        $actividades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fecha original de las actividades reprogramadas (null si nunca se les cambió la fecha).
        $fechasOriginales = $this->fechasOriginalesDesdeBitacora();
        foreach ($actividades as &$filaActividad) {
            $idAct = (int) $filaActividad['id'];
            $filaActividad['fecha_original'] = (isset($fechasOriginales[$idAct]) ? $fechasOriginales[$idAct] : null);
        }
        unset($filaActividad);

        return array_map([$this, 'normalizarDiaSemana'], $actividades);
    }

    public function validarActividad(array $d)
    {
        $errors = [];

        if (!Validador::esTextoValido(trim((isset($d['nombre']) ? $d['nombre'] : (''))), 2, 30)) {
            $errors[] = 'Nombre de la actividad inválido.';
        }

        if (!Validador::esDescripcionValida(trim((isset($d['descripcion']) ? $d['descripcion'] : (''))), 0, 200)) {
            $errors[] = 'Descripción inválida.';
        }

        
        
        
        
        $objetivo = trim((isset($d['objetivo']) ? $d['objetivo'] : ('')));
        if ($objetivo !== '' && $objetivo !== 'No definido' && !Validador::esTextoValido($objetivo, 2, 50)) {
            $errors[] = 'Objetivo inválido.';
        }

        if (!Validador::esEnteroNoNegativo((isset($d['participantes']) ? $d['participantes'] : (0)), 99999)) {
            $errors[] = 'Cantidad de participantes inválida.';
        }

        $nivelImpacto = trim((isset($d['nivel_impacto']) ? $d['nivel_impacto'] : ('')));
        if ($nivelImpacto !== '' && !Validador::esTextoValido($nivelImpacto, 2, 20)) {
            $errors[] = 'Nivel de impacto inválido.';
        }

        $impactoComunicacional = trim((string) ((isset($d['impacto_comunicacional']) ? $d['impacto_comunicacional'] : '')));
        if (!in_array($impactoComunicacional, ['', 'SI', 'NO'], true)) {
            $errors[] = 'Impacto comunicacional inválido.';
        }

        $cerrada = (string) ((isset($d['cerrada']) ? $d['cerrada'] : '0'));
        if (!in_array($cerrada, ['0', '1'], true)) {
            $errors[] = 'El estado de cierre de la actividad es inválido.';
        }

        $organizacionPopular = (string) ((isset($d['organizacion_popular']) ? $d['organizacion_popular'] : ''));
        $longitudOrganizacion = function_exists('mb_strlen')
            ? mb_strlen($organizacionPopular, 'UTF-8')
            : strlen($organizacionPopular);
        if ($longitudOrganizacion > 100) {
            $errors[] = 'La organización popular no puede superar 100 caracteres.';
        }

        foreach (['adulta_mayor_mujer', 'adulto_mayor_hombre', 'mujer', 'hombre', 'ninas', 'ninos'] as $campoPoblacion) {
            $cantidad = (string) ((isset($d[$campoPoblacion]) ? $d[$campoPoblacion] : '0'));
            if (!preg_match('/^\d+$/D', $cantidad) || !Validador::esEnteroNoNegativo($cantidad, 2147483647)) {
                $errors[] = 'Las cantidades de participantes por grupo deben ser enteros no negativos.';
                break;
            }
        }

        if (!Validador::esFechaValida(trim((isset($d['fecha']) ? $d['fecha'] : (''))))) {
            $errors[] = 'Fecha inválida.';
        }

        $diaSemana = trim((isset($d['dia_semana']) ? $d['dia_semana'] : ('')));
        if ($diaSemana === '') {
            $diaSemana = $this->calcularDiaSemanaDesdeFecha(trim((isset($d['fecha']) ? $d['fecha'] : (''))));
        }
        if ($diaSemana === '' || !Validador::esDiaSemanaValido($diaSemana)) {
            $errors[] = 'Día de la semana inválido.';
        }

        $estadosValidos = ['pendiente', 'confirmada', 'ejecutada', 'cancelada'];
        $estado = trim((isset($d['estado']) ? $d['estado'] : ('')));
        if (!in_array($estado, $estadosValidos, true)) {
            $errors[] = 'Estado de la actividad inválido.';
        }

        
        
        
        
        
        
        
        $tipoUbicacion = trim((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : ('')));
        $esBiblioteca = $tipoUbicacion === 'biblioteca';
        $esEspacio = $tipoUbicacion === 'espacio';

        if (!$esBiblioteca && !$esEspacio) {
            $errors[] = 'Debe indicar si la actividad se realiza en una biblioteca o en un espacio cultural.';
        } elseif ($esBiblioteca) {
            if (!Validador::esEnteroPositivo((isset($d['id_biblioteca']) ? $d['id_biblioteca'] : (0)))) {
                $errors[] = 'Biblioteca inválida.';
            }
        } elseif ($esEspacio) {
            if (!Validador::esEnteroPositivo((isset($d['id_espacio_cultural']) ? $d['id_espacio_cultural'] : (0)))) {
                $errors[] = 'Espacio cultural inválido.';
            }
        }

        if (!empty($d['municipio_id']) && !Validador::esEnteroPositivo($d['municipio_id'])) {
            $errors[] = 'Municipio inválido.';
        }

        if (!empty(trim((isset($d['parroquia']) ? $d['parroquia'] : ('')))) && !Validador::esTextoValido(trim($d['parroquia']), 2, 100)) {
            $errors[] = 'Parroquia inválida.';
        }

        if (!empty(trim((isset($d['comuna']) ? $d['comuna'] : ('')))) && !Validador::esTextoValido(trim($d['comuna']), 2, 100)) {
            $errors[] = 'Comuna inválida.';
        }

        $errors = array_merge($errors, $this->validarUbicacionJerarquica($d));

        if (!Validador::esEnteroPositivo((isset($d['id_tipo_actividad']) ? $d['id_tipo_actividad'] : (0)))) {
            $errors[] = 'Tipo de actividad inválido.';
        }

        $idArtista = (int) (isset($d['id_artista']) ? $d['id_artista'] : 0);
        if ($idArtista < 0) {
            $errors[] = 'Artista inválido.';
        } elseif ($idArtista > 0) {
            $stmtArtista = Conexion::conectar()->prepare('SELECT id FROM artista WHERE id = ? LIMIT 1');
            $stmtArtista->execute([$idArtista]);
            if (!$stmtArtista->fetch(PDO::FETCH_ASSOC)) {
                $errors[] = 'El artista seleccionado no existe.';
            }
        }

        $responsable = trim((isset($d['responsable']) ? $d['responsable'] : ('')));
        if ($responsable !== '' && !ctype_digit($responsable)) {
            $errors[] = 'El responsable seleccionado no es válido.';
        }

        $telefonoResponsable = trim((isset($d['telefono_responsable']) ? $d['telefono_responsable'] : ('')));
        if ($telefonoResponsable !== '' && !preg_match('/^[0-9\-\+ ]{7,15}$/', $telefonoResponsable)) {
            $errors[] = 'El teléfono del responsable debe tener entre 7 y 15 caracteres y solo puede contener números, espacios, guiones o el signo +.';
        }

        return $errors;
    }

    private function calcularDiaSemanaDesdeFecha($fecha)
    {
        if (!Validador::esFechaValida($fecha)) {
            return '';
        }

        try {
            $fechaObj = new DateTime($fecha);
            $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            return $dias[(int)$fechaObj->format('w')];
        } catch (Exception $e) {
            return '';
        }
    }

    public function obtenerActividadPorId($id, $idBiblioteca = null) {
        $sql = "SELECT a.* FROM actividad a WHERE a.id = ?" .
            ($idBiblioteca !== null ? " AND " . $this->condicionBiblioteca($idBiblioteca) : "");
        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($idBiblioteca !== null ? [$id, $idBiblioteca, $idBiblioteca] : [$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si ya existe otra actividad registrada el mismo día, a la
     * misma hora, en la misma biblioteca o en el mismo espacio cultural
     * (según cuál de los dos tenga la actividad que se está validando).
     * Las actividades canceladas no cuentan como choque, ya que ese cupo
     * quedó liberado.
     *
     * @param array    $d         Datos de la actividad (fecha, hora, id_biblioteca, id_espacio_cultural).
     * @param int|null $idExcluir ID de la actividad actual, para no compararla consigo misma al editar.
     * @return bool True si hay conflicto de horario/lugar.
     */
    public function existeConflictoHorario(array $d, $idExcluir = null)
    {
        $fecha = trim((isset($d['fecha']) ? $d['fecha'] : ('')));
        $hora = trim((isset($d['hora']) ? $d['hora'] : ('')));
        if ($fecha === '' || $hora === '') {
            // Sin hora no hay forma de comparar un choque de horario.
            return false;
        }

        $idBiblioteca = !empty($d['id_biblioteca']) ? (int)$d['id_biblioteca'] : 0;
        $idEspacio = !empty($d['id_espacio_cultural']) ? (int)$d['id_espacio_cultural'] : 0;
        if ($idBiblioteca === 0 && $idEspacio === 0) {
            return false;
        }

        $sql = "SELECT id FROM actividad
                WHERE fecha = ? AND hora = ? AND estado != 'cancelada'";
        $params = [$fecha, $hora];

        if ($idBiblioteca > 0) {
            $sql .= " AND id_biblioteca = ?";
            $params[] = $idBiblioteca;
        } else {
            $sql .= " AND id_espacio_cultural = ?";
            $params[] = $idEspacio;
        }

        if ($idExcluir !== null) {
            $sql .= " AND id != ?";
            $params[] = $idExcluir;
        }
        $sql .= " LIMIT 1";

        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function existeConflictoResponsableHorario(array $d, $idExcluir = null)
    {
        $fecha = trim((isset($d['fecha']) ? $d['fecha'] : ('')));
        $hora = trim((isset($d['hora']) ? $d['hora'] : ('')));
        $responsable = trim((isset($d['responsable']) ? $d['responsable'] : ('')));
        $estado = trim((isset($d['estado']) ? $d['estado'] : ('')));
        if ($fecha === '' || $hora === '' || $responsable === '' || $estado === 'cancelada') {
            return false;
        }

        $sql = "SELECT id FROM actividad
                WHERE fecha = ? AND hora = ? AND responsable = ? AND estado != 'cancelada'";
        $params = [$fecha, $hora, (int) $responsable];
        if ($idExcluir !== null) {
            $sql .= " AND id != ?";
            $params[] = $idExcluir;
        }
        $sql .= " LIMIT 1";

        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    
    
    
    
    public function crearActividad($nombre, $descripcion, $objetivo, $participantes, $fecha, $dia_semana, $id_biblioteca, $estado = 'pendiente') {
        $sql = "INSERT INTO actividad (nombre, descripcion, objetivo, participantes, fecha, dia_semana, id_biblioteca, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = Conexion::conectar()->prepare($sql);
        return $stmt->execute([$nombre, $descripcion, $objetivo, $participantes, $fecha, $dia_semana, $id_biblioteca ?: null, $estado]);
    }

    
    public function actualizarActividad($id, $nombre, $descripcion, $objetivo, $participantes, $fecha, $dia_semana, $id_biblioteca, $estado = 'confirmada') {
        $sql = "UPDATE actividad SET nombre = ?, descripcion = ?, objetivo = ?, participantes = ?, fecha = ?, dia_semana = ?, id_biblioteca = ?, estado = ? WHERE id = ?";
        $stmt = Conexion::conectar()->prepare($sql);
        return $stmt->execute([$nombre, $descripcion, $objetivo, $participantes, $fecha, $dia_semana, $id_biblioteca ?: null, $estado, $id]);
    }

    public function eliminarActividad($id) {
        $sql = "DELETE FROM actividad WHERE id = ?";
        $stmt = Conexion::conectar()->prepare($sql);
        return $stmt->execute([$id]);
    }

    
    public function crearActividadCompleta(array $d) {
        $pdo = Conexion::conectar();
        $pdo->beginTransaction();
        try {
            
            
            
            $idBiblioteca = ((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : (''))) === 'biblioteca' && !empty($d['id_biblioteca'])
                ? (int)$d['id_biblioteca']
                : null;
            $idEspacioCultural = ((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : (''))) === 'espacio' && !empty($d['id_espacio_cultural'])
                ? (int)$d['id_espacio_cultural']
                : null;
            $idNivel = !empty($d['nivel_impacto']) ? $this->buscarOCrearId($pdo, 'nivel_impacto', 'nombre_impacto', $d['nivel_impacto']) : null;
            $idArtista = !empty($d['id_artista']) ? (int) $d['id_artista'] : null;
            list(, $idComuna) = $this->resolverUbicacion($pdo, $d);
            $sql = "INSERT INTO actividad (nombre, descripcion, objetivo, participantes, fecha, hora, dia_semana, id_biblioteca, id_espacio_cultural, id_tipo_actividad, estado, responsable, id_nivel_impacto, id_artista, id_comuna, expresiones_culturales, organizacion_popular, requerimiento, impacto_comunicacional, observaciones, cerrada, adulta_mayor_mujer, adulto_mayor_hombre, mujer, hombre, ninas, ninos)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $d['nombre'], $d['descripcion'], $d['objetivo'],
                $d['participantes'], $d['fecha'], $d['hora'] ?: null, $d['dia_semana'], $idBiblioteca,
                $idEspacioCultural, $d['id_tipo_actividad'], (isset($d['estado']) ? $d['estado'] : ('pendiente')),
                $d['responsable'] ?: null, $idNivel, $idArtista, $idComuna,
                $d['expresiones_culturales'] !== '' ? $d['expresiones_culturales'] : null,
                $d['organizacion_popular'] !== '' ? $d['organizacion_popular'] : null,
                $d['requerimiento'] !== '' ? $d['requerimiento'] : null,
                $d['impacto_comunicacional'] !== '' ? $d['impacto_comunicacional'] : null,
                $d['observaciones'] !== '' ? $d['observaciones'] : null,
                (int) $d['cerrada'],
                (int) $d['adulta_mayor_mujer'], (int) $d['adulto_mayor_hombre'],
                (int) $d['mujer'], (int) $d['hombre'], (int) $d['ninas'], (int) $d['ninos']
            ]);
            $idActividad = (int)$pdo->lastInsertId();

            $pdo->commit();
            return $idActividad;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    
    public function actualizarActividadCompleta($id, array $d) {
        $pdo = Conexion::conectar();
        $pdo->beginTransaction();
        try {
            
            
            $idBiblioteca = ((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : (''))) === 'biblioteca' && !empty($d['id_biblioteca'])
                ? (int)$d['id_biblioteca']
                : null;
            $idEspacioCultural = ((isset($d['tipo_ubicacion']) ? $d['tipo_ubicacion'] : (''))) === 'espacio' && !empty($d['id_espacio_cultural'])
                ? (int)$d['id_espacio_cultural']
                : null;
            $idNivel = !empty($d['nivel_impacto']) ? $this->buscarOCrearId($pdo, 'nivel_impacto', 'nombre_impacto', $d['nivel_impacto']) : null;
            $idArtista = !empty($d['id_artista']) ? (int) $d['id_artista'] : null;
            list(, $idComuna) = $this->resolverUbicacion($pdo, $d);
            $sql = "UPDATE actividad SET nombre=?, descripcion=?, objetivo=?, participantes=?, fecha=?, hora=?, dia_semana=?, id_biblioteca=?, id_espacio_cultural=?, id_tipo_actividad=?, estado=?, responsable=?, id_nivel_impacto=?, id_artista=?, id_comuna=?, expresiones_culturales=?, organizacion_popular=?, requerimiento=?, impacto_comunicacional=?, observaciones=?, cerrada=?, adulta_mayor_mujer=?, adulto_mayor_hombre=?, mujer=?, hombre=?, ninas=?, ninos=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $d['nombre'], $d['descripcion'], $d['objetivo'],
                $d['participantes'], $d['fecha'], $d['hora'] ?: null, $d['dia_semana'], $idBiblioteca,
                $idEspacioCultural, $d['id_tipo_actividad'], (isset($d['estado']) ? $d['estado'] : ('pendiente')),
                $d['responsable'] ?: null, $idNivel, $idArtista, $idComuna,
                $d['expresiones_culturales'] !== '' ? $d['expresiones_culturales'] : null,
                $d['organizacion_popular'] !== '' ? $d['organizacion_popular'] : null,
                $d['requerimiento'] !== '' ? $d['requerimiento'] : null,
                $d['impacto_comunicacional'] !== '' ? $d['impacto_comunicacional'] : null,
                $d['observaciones'] !== '' ? $d['observaciones'] : null,
                (int) $d['cerrada'],
                (int) $d['adulta_mayor_mujer'], (int) $d['adulto_mayor_hombre'],
                (int) $d['mujer'], (int) $d['hombre'], (int) $d['ninas'], (int) $d['ninos'],
                $id
            ]);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    
    private function buscarOCrearId(PDO $pdo, $tabla, $columnaNombre, $valor) {
        $valor = Validador::normalizarTexto($valor);
        if ($valor === '') return null;

        $stmt = $pdo->prepare("SELECT id FROM {$tabla} WHERE {$columnaNombre} = ? LIMIT 1");
        $stmt->execute([$valor]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return (int)$row['id'];

        $stmt = $pdo->prepare("INSERT INTO {$tabla} ({$columnaNombre}) VALUES (?)");
        $stmt->execute([$valor]);
        return (int)$pdo->lastInsertId();
    }

}
?>
