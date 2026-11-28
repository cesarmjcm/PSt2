<?php
require_once __DIR__ . '/../helpers/busqueda.php';

function responderReporteExcel(array $respuesta, $estado = 200)
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($estado);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

function valorColumnaExcel(array $fila, array $columna)
{
    if (isset($columna['partes'])) {
        $valores = [];
        foreach ($columna['partes'] as $parte) {
            $valor = valorColumnaExcel($fila, $parte);
            if ($valor !== '') {
                $valores[] = $parte['etiqueta'] . ': ' . $valor;
            }
        }
        return implode(' | ', $valores);
    }

    $claves = isset($columna['claves']) ? $columna['claves'] : [$columna['clave']];
    $valores = [];
    foreach ($claves as $clave) {
        $valor = trim((string) (isset($fila[$clave]) ? $fila[$clave] : ''));
        if ($valor !== '') {
            $valores[] = $valor;
        }
    }
    $valor = implode(isset($columna['separador']) ? $columna['separador'] : ' / ', $valores);

    if ($valor !== '' && isset($columna['tipo'])) {
        if ($columna['tipo'] === 'fecha') {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
            if ($fecha !== false) {
                $valor = $fecha->format('d/m/Y');
            }
        } elseif ($columna['tipo'] === 'hora') {
            foreach (['!H:i:s', '!H:i'] as $formato) {
                $hora = DateTimeImmutable::createFromFormat($formato, $valor);
                if ($hora !== false) {
                    $valor = $hora->format('H:i');
                    break;
                }
            }
        } elseif ($columna['tipo'] === 'genero') {
            $valor = $valor === 'M' ? 'Masculino' : ($valor === 'F' ? 'Femenino' : $valor);
        }
    }

    return $valor;
}

function protegerValorCsvExcel($valor)
{
    $valor = (string) $valor;
    if (preg_match('/^[\t\r\n ]*[=+\-@]/', $valor)) {
        return "'" . $valor;
    }
    return $valor;
}

function generarReporteExcelCsv(array $columnas, array $filas, $nombreArchivo)
{
    $fechaActual = new DateTimeImmutable('now', new DateTimeZone('America/Caracas'));
    $nombre = $nombreArchivo . '_' . $fechaActual->format('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $salida = fopen('php://output', 'w');
    if ($salida === false) {
        throw new RuntimeException('No se pudo crear el archivo CSV.');
    }

    fwrite($salida, "\xEF\xBB\xBF");
    $encabezados = [];
    foreach ($columnas as $columna) {
        $encabezados[] = protegerValorCsvExcel($columna['etiqueta']);
    }
    fputcsv($salida, $encabezados, ';', '"', '\\');

    foreach ($filas as $fila) {
        $valores = [];
        foreach ($columnas as $columna) {
            $valores[] = protegerValorCsvExcel(valorColumnaExcel($fila, $columna));
        }
        fputcsv($salida, $valores, ';', '"', '\\');
    }

    fclose($salida);
}

/*
 * ------------------------------------------------------------------
 *  FORMATO "AGENDA CULTURAL" (planilla de actividades con CODIGO LINK)
 * ------------------------------------------------------------------
 *  Se genera un archivo .xlsx real (Excel 2007 o superior, FreeOffice
 *  PlanMaker, LibreOffice) con colores, anchos de columna, bordes y la
 *  lista desplegable de ESTATUS. El .xlsx se empaqueta con un escritor
 *  ZIP propio, asi que no requiere librerias ni la extension zip de PHP.
 *
 *  Para cambiar, quitar o agregar columnas editar columnasAgendaExcel():
 *    etiqueta : texto del encabezado
 *    ancho    : ancho de la columna (en puntos)
 *    origen   : de donde sale el dato (ver valorAgendaExcel)
 *    estilo   : 'dato' (normal) o 'codigo' (letra mas grande)
 */
function columnasAgendaExcel()
{
    return array(
        array('etiqueta' => 'N°',                          'ancho' => 30,  'origen' => 'numero',        'estilo' => 'dato'),
        array('etiqueta' => 'MUNICIPIO',                   'ancho' => 90,  'origen' => 'municipio',     'estilo' => 'dato'),
        array('etiqueta' => 'PARROQUIA',                   'ancho' => 90,  'origen' => 'parroquia',     'estilo' => 'dato'),
        array('etiqueta' => 'COMUNA',                      'ancho' => 90,  'origen' => 'comuna',        'estilo' => 'dato'),
        array('etiqueta' => 'LUGAR DE LA ACTIVIDAD',       'ancho' => 110, 'origen' => 'lugar',         'estilo' => 'dato'),
        array('etiqueta' => 'NOMBRE DE LA ACTIVIDAD',      'ancho' => 120, 'origen' => 'nombre',        'estilo' => 'dato'),
        array('etiqueta' => 'TIPO DE ACTIVIDAD',           'ancho' => 90,  'origen' => 'tipo_actividad', 'estilo' => 'dato'),
        array('etiqueta' => 'FECHA',                       'ancho' => 70,  'origen' => 'fecha',         'estilo' => 'dato'),
        array('etiqueta' => 'DIA',                         'ancho' => 70,  'origen' => 'dia_semana',    'estilo' => 'dato'),
        array('etiqueta' => 'HORA',                        'ancho' => 50,  'origen' => 'hora',          'estilo' => 'dato'),
        array('etiqueta' => 'DESCRIPCION',                 'ancho' => 160, 'origen' => 'descripcion',   'estilo' => 'dato'),
        array('etiqueta' => 'OBJETIVO',                    'ancho' => 110, 'origen' => 'objetivo',      'estilo' => 'dato'),
        array('etiqueta' => 'PARTICIPANTES',               'ancho' => 80,  'origen' => 'participantes', 'estilo' => 'dato'),
        array('etiqueta' => 'NIVEL DE IMPACTO',            'ancho' => 80,  'origen' => 'nivel_impacto', 'estilo' => 'dato'),
        // --- Columnas vistas en la planilla (R a Y) ---
        array('etiqueta' => 'COORDINACIÓN RESPONSABLE DE LA UNIDAD', 'ancho' => 100, 'origen' => 'coordinacion', 'estilo' => 'dato'),
        array('etiqueta' => 'RESPONSABLE DE LA ACTIVIDAD', 'ancho' => 100, 'origen' => 'responsable', 'estilo' => 'dato'),
        array('etiqueta' => 'NUMERO DE TELÉFONO DEL RESPONSABLE DE LA ACTIVIDAD', 'ancho' => 110, 'origen' => 'telefono', 'estilo' => 'dato'),
        array('etiqueta' => "¿CREE USTED QUE ESTA ACTIVIDAD SERIA DE IMPACTO COMUNICACIONAL? (VISIBLE EN LA AGENDA CULTURAL CON MEDIANA O GRAN AFLUENCIA DE BENEFICIARIOS)", 'ancho' => 150, 'origen' => 'impacto_comunicacional', 'estilo' => 'dato'),
        array('etiqueta' => 'CODIGO LINK',                'ancho' => 130, 'origen' => 'codigo',        'estilo' => 'codigo'),
        array('etiqueta' => 'ESTATUS',                     'ancho' => 150, 'origen' => 'estatus',       'estilo' => 'dato'),
        array('etiqueta' => "OBSERVACIONES:\n(SIN NOVEDAD O MOTIVO DE LA SUSPENSION DE LA ACTIVIDAD)\nNOTA: NO SE REPROGRAMAN ACTIVIDADES", 'ancho' => 180, 'origen' => 'vacio', 'estilo' => 'dato'),
        array('etiqueta' => '¿CERRADA?',                   'ancho' => 180, 'origen' => 'vacio',         'estilo' => 'dato'),
    );
}

// Opciones de la lista desplegable de la columna ESTATUS.
function opcionesEstatusAgendaExcel()
{
    return array('EJECUTADA', 'SUSPENDIDA', 'NO PLANIFICADA');
}

function valorAgendaExcel(array $fila, $origen, $numeroFila)
{
    switch ($origen) {
        case 'numero':
            return (string) $numeroFila;
        case 'municipio':
        case 'parroquia':
        case 'comuna':
        case 'nombre':
        case 'tipo_actividad':
        case 'dia_semana':
        case 'descripcion':
        case 'objetivo':
        case 'participantes':
        case 'nivel_impacto':
        case 'responsable':
            return valorColumnaExcel($fila, array('clave' => $origen));
        case 'lugar':
        case 'coordinacion':
            return valorColumnaExcel($fila, array('claves' => array('biblioteca', 'espacio_cultural')));
        case 'fecha':
            return valorColumnaExcel($fila, array('clave' => 'fecha', 'tipo' => 'fecha'));
        case 'hora':
            return valorColumnaExcel($fila, array('clave' => 'hora', 'tipo' => 'hora'));
        case 'telefono':
            return valorColumnaExcel($fila, array('clave' => 'telefono_responsable'));
        case 'codigo':
            $id = (int) (isset($fila['id']) ? $fila['id'] : 0);
            return 'MPPC-YAR-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        case 'impacto_comunicacional':
            // Mediana o gran afluencia: niveles municipal, estadal y nacional.
            $nivel = strtolower(trim((string) (isset($fila['nivel_impacto']) ? $fila['nivel_impacto'] : '')));
            return in_array($nivel, array('municipal', 'estadal', 'nacional'), true) ? 'SI' : 'NO';
        case 'estatus':
            $estado = strtolower(trim((string) (isset($fila['estado']) ? $fila['estado'] : '')));
            if ($estado === 'ejecutada') {
                return 'EJECUTADA';
            }
            if ($estado === 'cancelada') {
                return 'SUSPENDIDA';
            }
            return '';
    }
    return '';
}

// Escapa un texto para colocarlo dentro del XML de la hoja.
function textoXmlExcel($valor)
{
    $valor = (string) $valor;
    $limpio = @preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $valor);
    if ($limpio !== null) {
        $valor = $limpio;
    }
    $valor = htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    $valor = str_replace("\r", '', $valor);
    return str_replace("\n", '&#10;', $valor);
}

// Letra de columna de Excel (1 = A, 27 = AA).
function letraColumnaExcel($numero)
{
    $letras = '';
    while ($numero > 0) {
        $resto = ($numero - 1) % 26;
        $letras = chr(65 + $resto) . $letras;
        $numero = (int) (($numero - 1) / 26);
    }
    return $letras;
}

// Empaqueta archivos en un ZIP sin compresion (suficiente para un .xlsx).
function crearZipExcel(array $archivos)
{
    $ahora = getdate();
    $hora = ($ahora['hours'] << 11) | ($ahora['minutes'] << 5) | (int) ($ahora['seconds'] / 2);
    $fecha = (($ahora['year'] - 1980) << 9) | ($ahora['mon'] << 5) | $ahora['mday'];

    $datos = '';
    $central = '';
    $total = 0;
    foreach ($archivos as $nombre => $contenido) {
        $crc = crc32($contenido);
        $tamano = strlen($contenido);
        $desplazamiento = strlen($datos);

        $datos .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $hora, $fecha, $crc, $tamano, $tamano, strlen($nombre), 0)
            . $nombre . $contenido;
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $hora, $fecha, $crc, $tamano, $tamano, strlen($nombre), 0, 0, 0, 0, 0, $desplazamiento)
            . $nombre;
        $total++;
    }

    return $datos . $central
        . pack('VvvvvVVv', 0x06054b50, 0, 0, $total, $total, strlen($central), strlen($datos), 0);
}

function generarReporteExcelAgenda(array $filas, $nombreArchivo)
{
    $columnas = columnasAgendaExcel();
    $totalColumnas = count($columnas);
    $totalFilas = count($filas);
    $ultimaLetra = letraColumnaExcel($totalColumnas);

    // Textos compartidos (sharedStrings).
    $textos = array();
    $indiceTextos = array();
    $totalReferencias = 0;

    $filasXml = '';

    // Fila de encabezados (estilo 1).
    $filasXml .= '<row r="1" ht="135" customHeight="1">';
    foreach ($columnas as $i => $columna) {
        $texto = (string) $columna['etiqueta'];
        if (!isset($indiceTextos[$texto])) {
            $indiceTextos[$texto] = count($textos);
            $textos[] = $texto;
        }
        $totalReferencias++;
        $filasXml .= '<c r="' . letraColumnaExcel($i + 1) . '1" s="1" t="s"><v>' . $indiceTextos[$texto] . '</v></c>';
    }
    $filasXml .= '</row>';

    // Filas de datos (estilo 2, o 3 para el codigo).
    $numeroFila = 0;
    foreach ($filas as $fila) {
        $numeroFila++;
        $r = $numeroFila + 1;
        $filasXml .= '<row r="' . $r . '" ht="50" customHeight="1">';
        foreach ($columnas as $i => $columna) {
            $estilo = $columna['estilo'] === 'codigo' ? 3 : 2;
            $ref = letraColumnaExcel($i + 1) . $r;
            $texto = valorAgendaExcel($fila, $columna['origen'], $numeroFila);
            if ($texto === '') {
                $filasXml .= '<c r="' . $ref . '" s="' . $estilo . '"/>';
                continue;
            }
            if (!isset($indiceTextos[$texto])) {
                $indiceTextos[$texto] = count($textos);
                $textos[] = $texto;
            }
            $totalReferencias++;
            $filasXml .= '<c r="' . $ref . '" s="' . $estilo . '" t="s"><v>' . $indiceTextos[$texto] . '</v></c>';
        }
        $filasXml .= '</row>';
    }

    // Posicion de la columna ESTATUS (para la lista desplegable).
    $columnaEstatus = 0;
    foreach ($columnas as $i => $columna) {
        if ($columna['origen'] === 'estatus') {
            $columnaEstatus = $i + 1;
        }
    }

    $cabecera = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $nsPrincipal = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    // Hoja de calculo.
    $cols = '';
    foreach ($columnas as $i => $columna) {
        $n = $i + 1;
        $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . round($columna['ancho'] / 5.25, 2) . '" customWidth="1"/>';
    }
    $hoja = $cabecera
        . '<worksheet xmlns="' . $nsPrincipal . '">'
        . '<dimension ref="A1:' . $ultimaLetra . ($totalFilas + 1) . '"/>'
        . '<sheetViews><sheetView workbookViewId="0" tabSelected="1"/></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . '<cols>' . $cols . '</cols>'
        . '<sheetData>' . $filasXml . '</sheetData>';
    if ($columnaEstatus > 0 && $totalFilas > 0) {
        $letraEstatus = letraColumnaExcel($columnaEstatus);
        $hoja .= '<dataValidations count="1">'
            . '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" sqref="'
            . $letraEstatus . '2:' . $letraEstatus . ($totalFilas + 1) . '">'
            . '<formula1>&quot;' . implode(',', opcionesEstatusAgendaExcel()) . '&quot;</formula1>'
            . '</dataValidation></dataValidations>';
    }
    $hoja .= '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
        . '<pageSetup orientation="landscape"/>'
        . '</worksheet>';

    // Textos compartidos.
    $xmlTextos = '';
    foreach ($textos as $texto) {
        $xmlTextos .= '<si><t xml:space="preserve">' . textoXmlExcel($texto) . '</t></si>';
    }
    $compartidos = $cabecera
        . '<sst xmlns="' . $nsPrincipal . '" count="' . $totalReferencias . '" uniqueCount="' . count($textos) . '">'
        . $xmlTextos . '</sst>';

    // Estilos: encabezado azul con letra blanca, datos centrados con borde.
    $estilos = $cabecera
        . '<styleSheet xmlns="' . $nsPrincipal . '">'
        . '<fonts count="3">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="14"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF2B3FBF"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right>'
        . '<top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="4">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $libro = $cabecera
        . '<workbook xmlns="' . $nsPrincipal . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<bookViews><workbookView/></bookViews>'
        . '<sheets><sheet name="Actividades" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $relLibro = $cabecera
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '</Relationships>';

    $relRaiz = $cabecera
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $tipos = $cabecera
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . '</Types>';

    $zip = crearZipExcel(array(
        '[Content_Types].xml' => $tipos,
        '_rels/.rels' => $relRaiz,
        'xl/workbook.xml' => $libro,
        'xl/_rels/workbook.xml.rels' => $relLibro,
        'xl/styles.xml' => $estilos,
        'xl/sharedStrings.xml' => $compartidos,
        'xl/worksheets/sheet1.xml' => $hoja,
    ));

    $fechaActual = new DateTime('now', new DateTimeZone('America/Caracas'));
    $nombre = $nombreArchivo . '_' . $fechaActual->format('Ymd_His') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . strlen($zip));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    echo $zip;
}

function procesarReporteExcel(array $configuracion)
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (((isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : (''))) !== 'GET') {
        header('Allow: GET');
        responderReporteExcel(['success' => false, 'message' => 'Método no permitido.'], 405);
    }
    if (isset($_GET['q']) && !is_string($_GET['q'])) {
        responderReporteExcel(['success' => false, 'message' => 'El término de búsqueda no es válido.'], 400);
    }

    try {
        $modeloArchivo = __DIR__ . '/../modelos/' . $configuracion['modelo'];
        if (!is_file($modeloArchivo)) {
            throw new RuntimeException('No se encontró el modelo del reporte.');
        }
        require_once $modeloArchivo;
        $clase = $configuracion['clase'];
        $modelo = new $clase();

        $filtrarBiblioteca = !empty($configuracion['filtrar_biblioteca']) && !esAdministrador();
        $idBiblioteca = null;
        if ($filtrarBiblioteca) {
            $idBiblioteca = (int) guardian_idBibliotecaSesion();
            if ($idBiblioteca <= 0) {
                responderReporteExcel([
                    'success' => false,
                    'message' => 'El usuario no tiene una biblioteca asociada.',
                ], 403);
            }
        }

        $filas = $filtrarBiblioteca
            ? $modelo->{$configuracion['metodo']}($idBiblioteca)
            : $modelo->{$configuracion['metodo']}();
        $filas = filtrarFilasPorBusqueda($filas, trim((string) ((isset($_GET['q']) ? $_GET['q'] : ('')))));
        if (!empty($configuracion['filtrar_estado'])) {
            $filas = filtrarFilasPorEstado($filas, obtenerFiltroEstadoActividad());
        }
        if (isset($configuracion['formato']) && $configuracion['formato'] === 'agenda') {
            generarReporteExcelAgenda($filas, $configuracion['nombre']);
        } else {
            generarReporteExcelCsv($configuracion['columnas'], $filas, $configuracion['nombre']);
        }
    } catch (Exception $error) {
        error_log('Error al generar el reporte Excel ' . $configuracion['nombre'] . ': ' . $error->getMessage());
        responderReporteExcel([
            'success' => false,
            'message' => 'Ocurrió un error al generar el archivo Excel.',
        ], 500);
    }
}
