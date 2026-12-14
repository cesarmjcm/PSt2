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

function generarReporteExcelInstitucional(array $columnas, array $filas, $nombreArchivo, $titulo)
{
    if ($columnas === []) {
        throw new RuntimeException('El reporte debe tener al menos una columna.');
    }

    $fechaActual = new DateTimeImmutable('now', new DateTimeZone('America/Caracas'));
    $totalColumnas = count($columnas);
    $ultimaColumna = letraColumnaExcel($totalColumnas);
    $ultimaFila = 9 + max(count($filas), 1) - 1;
    $textos = array();
    $indices = array();
    $referencias = 0;
    $filasXml = '';
    $anchosColumnasPx = array();
    $anchoTotalPx = 0;
    foreach ($columnas as $columna) {
        $ancho = isset($columna['ancho']) ? max(12, min(40, (float) $columna['ancho'] / 5.25)) : 24;
        $anchosColumnasPx[] = $ancho * 7 + 5;
        $anchoTotalPx += $ancho * 7 + 5;
    }
    $altoBannerPx = $anchoTotalPx * 115 / 1524;
    $altoFilaBannerPt = $altoBannerPx * 72 / 96 / 3;
    for ($numeroFila = 1; $numeroFila <= 3; $numeroFila++) {
        $filasXml .= '<row r="' . $numeroFila . '" ht="' . round($altoFilaBannerPt, 2) . '" customHeight="1"/>';
    }
    $filasXml .= '<row r="4" ht="8" customHeight="1"/>';

    $metadatos = array(
        5 => strtoupper($titulo),
        6 => 'Generado el ' . $fechaActual->format('d/m/Y h:i A'),
        7 => 'Total de registros: ' . count($filas),
    );
    foreach ($metadatos as $numeroFila => $texto) {
        $indices[$texto] = count($textos);
        $textos[] = $texto;
        $referencias++;
        $filasXml .= '<row r="' . $numeroFila . '" ht="' . ($numeroFila === 5 ? 24 : 20) . '" customHeight="1"><c r="A' . $numeroFila . '" s="' . ($numeroFila === 5 ? 5 : 6) . '" t="s"><v>' . $indices[$texto] . '</v></c></row>';
    }
    $filasXml .= '<row r="8" ht="28" customHeight="1">';
    foreach ($columnas as $indice => $columna) {
        $texto = (string) $columna['etiqueta'];
        if (!isset($indices[$texto])) {
            $indices[$texto] = count($textos);
            $textos[] = $texto;
        }
        $referencias++;
        $filasXml .= '<c r="' . letraColumnaExcel($indice + 1) . '8" s="1" t="s"><v>' . $indices[$texto] . '</v></c>';
    }
    $filasXml .= '</row>';

    if ($filas === []) {
        $filasXml .= '<row r="9" ht="24" customHeight="1">';
        for ($indice = 1; $indice <= $totalColumnas; $indice++) {
            $filasXml .= '<c r="' . letraColumnaExcel($indice) . '9" s="2"/>';
        }
        $filasXml .= '</row>';
    } else {
        foreach ($filas as $indiceFila => $fila) {
            $numeroFila = $indiceFila + 9;
            $filasXml .= '<row r="' . $numeroFila . '" ht="24" customHeight="1">';
            foreach ($columnas as $indiceColumna => $columna) {
                $texto = valorColumnaExcel($fila, $columna);
                $referencia = letraColumnaExcel($indiceColumna + 1) . $numeroFila;
                if ($texto === '') {
                    $filasXml .= '<c r="' . $referencia . '" s="2"/>';
                    continue;
                }
                $texto = (string) $texto;
                if (!isset($indices[$texto])) {
                    $indices[$texto] = count($textos);
                    $textos[] = $texto;
                }
                $referencias++;
                $filasXml .= '<c r="' . $referencia . '" s="2" t="s"><v>' . $indices[$texto] . '</v></c>';
            }
            $filasXml .= '</row>';
        }
    }

    $cabecera = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $nsPrincipal = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $nsDrawing = 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing';
    $nsA = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    $nsR = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $nsPkgRel = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $imagenes = obtenerImagenesMembreteExcel();
    $posicionColumna = static function ($x) use ($anchosColumnasPx, $totalColumnas) {
        $anchoAcumulado = 0;
        foreach ($anchosColumnasPx as $indice => $anchoColumnaPx) {
            if ($x < $anchoAcumulado + $anchoColumnaPx) {
                return array(
                    'col' => $indice,
                    'off' => (int) round(($x - $anchoAcumulado) * 9525),
                );
            }
            $anchoAcumulado += $anchoColumnaPx;
        }
        return array('col' => $totalColumnas, 'off' => 0);
    };
    $posicionFila = static function ($y) use ($altoBannerPx) {
        $altoFilaPx = $altoBannerPx / 3;
        $fila = (int) floor($y / $altoFilaPx);
        $fila = min(2, max(0, $fila));
        return array(
            'row' => $fila,
            'off' => (int) round(($y - $fila * $altoFilaPx) * 9525),
        );
    };
    if (count($imagenes) > 1) {
        $imagenes[0]['toCol'] = $totalColumnas;
        $imagenes[0]['toColOff'] = 0;

        $culturaDesde = $anchoTotalPx * 3166611 / 6969759;
        $culturaHasta = $culturaDesde + $anchoTotalPx * 865632 / 6969759;
        $posicionCulturaDesde = $posicionColumna($culturaDesde);
        $posicionCulturaHasta = $posicionColumna($culturaHasta);
        $culturaDesdeY = $altoBannerPx * 6095 / 528955;
        $culturaHastaY = $altoBannerPx * (6095 + 281940) / 528955;
        $posicionCulturaDesdeY = $posicionFila($culturaDesdeY);
        $posicionCulturaHastaY = $posicionFila($culturaHastaY);
        $imagenes[1]['fromCol'] = $posicionCulturaDesde['col'];
        $imagenes[1]['fromColOff'] = $posicionCulturaDesde['off'];
        $imagenes[1]['toCol'] = $posicionCulturaHasta['col'];
        $imagenes[1]['toColOff'] = $posicionCulturaHasta['off'];
        $imagenes[1]['fromRow'] = $posicionCulturaDesdeY['row'];
        $imagenes[1]['fromRowOff'] = $posicionCulturaDesdeY['off'];
        $imagenes[1]['toRow'] = $posicionCulturaHastaY['row'];
        $imagenes[1]['toRowOff'] = $posicionCulturaHastaY['off'];
    }
    $tieneDibujo = count($imagenes) > 0;
    $anchos = '';
    foreach ($columnas as $indice => $columna) {
        $ancho = isset($columna['ancho']) ? max(12, min(40, (float) $columna['ancho'] / 5.25)) : 24;
        $numero = $indice + 1;
        $anchos .= '<col min="' . $numero . '" max="' . $numero . '" width="' . round($ancho, 2) . '" customWidth="1"/>';
    }

    $hoja = $cabecera
        . '<worksheet xmlns="' . $nsPrincipal . '" xmlns:r="' . $nsR . '">'
        . '<dimension ref="A1:' . $ultimaColumna . $ultimaFila . '"/>'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="8" topLeftCell="A9" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A9" sqref="A9"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . '<cols>' . $anchos . '</cols>'
        . '<sheetData>' . $filasXml . '</sheetData>'
        . '<autoFilter ref="A8:' . $ultimaColumna . $ultimaFila . '"/>'
        . '<mergeCells count="3"><mergeCell ref="A5:' . $ultimaColumna . '5"/><mergeCell ref="A6:' . $ultimaColumna . '6"/><mergeCell ref="A7:' . $ultimaColumna . '7"/></mergeCells>'
        . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
        . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
        . ($tieneDibujo ? '<drawing r:id="rId1"/>' : '')
        . '</worksheet>';

    $xmlTextos = '';
    foreach ($textos as $texto) {
        $xmlTextos .= '<si><t xml:space="preserve">' . textoXmlExcel($texto) . '</t></si>';
    }
    $compartidos = $cabecera . '<sst xmlns="' . $nsPrincipal . '" count="' . $referencias . '" uniqueCount="' . count($textos) . '">' . $xmlTextos . '</sst>';
    $estilos = $cabecera
        . '<styleSheet xmlns="' . $nsPrincipal . '">'
        . '<fonts count="4"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><sz val="10"/><color rgb="FF62708F"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF25346B"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD8E1F3"/></left><right style="thin"><color rgb="FFD8E1F3"/></right><top style="thin"><color rgb="FFD8E1F3"/></top><bottom style="thin"><color rgb="FFD8E1F3"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="7"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $libro = $cabecera . '<workbook xmlns="' . $nsPrincipal . '" xmlns:r="' . $nsR . '"><bookViews><workbookView/></bookViews><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $relLibro = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '</Relationships>';
    $relRaiz = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    $archivosZip = array(
        '_rels/.rels' => $relRaiz,
        'xl/workbook.xml' => $libro,
        'xl/_rels/workbook.xml.rels' => $relLibro,
        'xl/worksheets/sheet1.xml' => $hoja,
        'xl/styles.xml' => $estilos,
        'xl/sharedStrings.xml' => $compartidos,
    );
    $overridesExtra = '';
    $defaultsExtra = '';

    if ($tieneDibujo) {
        $anchors = '';
        $relDrawing = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '">';
        $relSheet = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
        $extensiones = array();
        foreach ($imagenes as $indice => $imagen) {
            $rid = $indice + 1;
            $relDrawing .= '<Relationship Id="rId' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $imagen['nombre'] . '"/>';
            $anchors .= '<xdr:twoCellAnchor editAs="oneCell"><xdr:from><xdr:col>' . (int) $imagen['fromCol'] . '</xdr:col><xdr:colOff>' . (int) $imagen['fromColOff'] . '</xdr:colOff><xdr:row>' . (int) $imagen['fromRow'] . '</xdr:row><xdr:rowOff>' . (int) $imagen['fromRowOff'] . '</xdr:rowOff></xdr:from>'
                . '<xdr:to><xdr:col>' . (int) $imagen['toCol'] . '</xdr:col><xdr:colOff>' . (int) $imagen['toColOff'] . '</xdr:colOff><xdr:row>' . (int) $imagen['toRow'] . '</xdr:row><xdr:rowOff>' . (int) $imagen['toRowOff'] . '</xdr:rowOff></xdr:to>'
                . '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="' . ($rid + 1) . '" name="Membrete' . $rid . '"/><xdr:cNvPicPr><a:picLocks noChangeAspect="0"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip xmlns:r="' . $nsR . '" r:embed="rId' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:twoCellAnchor>';
            $archivosZip['xl/media/' . $imagen['nombre']] = $imagen['contenido'];
            $extension = strpos($imagen['nombre'], '.png') !== false ? 'png' : 'jpg';
            $tipo = $extension === 'png' ? 'image/png' : 'image/jpeg';
            $extensiones[$extension] = '<Default Extension="' . $extension . '" ContentType="' . $tipo . '"/>';
        }
        $relDrawing .= '</Relationships>';
        $archivosZip['xl/drawings/drawing1.xml'] = $cabecera . '<xdr:wsDr xmlns:xdr="' . $nsDrawing . '" xmlns:a="' . $nsA . '">' . $anchors . '</xdr:wsDr>';
        $archivosZip['xl/drawings/_rels/drawing1.xml.rels'] = $relDrawing;
        $archivosZip['xl/worksheets/_rels/sheet1.xml.rels'] = $relSheet;
        $overridesExtra = '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        $defaultsExtra = implode('', $extensiones);
    }

    $archivosZip['[Content_Types].xml'] = $cabecera
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
        . $defaultsExtra
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . $overridesExtra . '</Types>';

    $contenido = crearZipExcel($archivosZip);
    $nombre = $nombreArchivo . '_' . $fechaActual->format('Ymd_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . strlen($contenido));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    echo $contenido;
}

/*
 * ------------------------------------------------------------------
 *  FORMATO "AGENDA CULTURAL" (planilla oficial Instituto de la Cultura)
 * ------------------------------------------------------------------
 *  Se genera un archivo .xlsx real (Excel 2007 o superior) que replica
 *  la planilla "PLANIFICACION MENSUAL DE ACTIVIDADES CULTURALES":
 *  encabezados institucionales, rango de fechas, titulo y las 33
 *  columnas oficiales (A-AG). El .xlsx se empaqueta con un escritor
 *  ZIP propio, sin requerir librerias externas ni la extension zip.
 *
 *  Para cambiar columnas editar columnasAgendaExcel().
 *    etiqueta : texto del encabezado (fila 7)
 *    ancho    : ancho de la columna (en puntos aproximados)
 *    origen   : de donde sale el dato (ver valorAgendaExcel)
 *    estilo   : 'dato' o 'codigo'
 */
function columnasAgendaExcel()
{
    return array(
        array('etiqueta' => 'N°', 'ancho' => 35, 'origen' => 'numero', 'estilo' => 'dato'),
        array('etiqueta' => 'INSTITUCIÓN O ENTIDAD DE TRABAJO CULTURAL A LA QUE PERTENECE', 'ancho' => 140, 'origen' => 'institucion', 'estilo' => 'dato'),
        array('etiqueta' => 'DÍA DE LA ACTIVIDAD', 'ancho' => 70, 'origen' => 'dia_semana', 'estilo' => 'dato'),
        array('etiqueta' => 'FECHA DE LA ACTIVIDAD FORMATO CONFIGURADO(01/09/2026)', 'ancho' => 90, 'origen' => 'fecha', 'estilo' => 'dato'),
        array('etiqueta' => 'HORA DE LA ACTIVIDAD FORMATO CONFIGURADO (8:00:00 a. m.)', 'ancho' => 90, 'origen' => 'hora', 'estilo' => 'dato'),
        array('etiqueta' => 'DESCRIPCIÓN DE LA ACTIVIDAD DESDE UNA CONNOTACION CULTURAL (BREVE)', 'ancho' => 160, 'origen' => 'descripcion', 'estilo' => 'dato'),
        array('etiqueta' => 'SELECCIONE EN LA LISTA DESPLEGABLE EL TIPO DE EVENTO O ACTIVIDAD PRINCIPAL', 'ancho' => 120, 'origen' => 'tipo_actividad', 'estilo' => 'dato'),
        array('etiqueta' => 'OBJETIVO DE LA ACTIVIDAD', 'ancho' => 120, 'origen' => 'objetivo', 'estilo' => 'dato'),
        array('etiqueta' => 'LA ACTIVIDAD O EVENTO PRINCIPAL TIENE NIVEL DE IMPACTO', 'ancho' => 90, 'origen' => 'nivel_impacto', 'estilo' => 'dato'),
        array('etiqueta' => 'CANTIDAD DE PERSONAS A IMPACTAR', 'ancho' => 70, 'origen' => 'participantes', 'estilo' => 'dato'),
        array('etiqueta' => 'MUNICIPIO', 'ancho' => 90, 'origen' => 'municipio', 'estilo' => 'dato'),
        array('etiqueta' => 'PARROQUIA', 'ancho' => 90, 'origen' => 'parroquia', 'estilo' => 'dato'),
        array('etiqueta' => 'ESPACIO CULTURAL', 'ancho' => 110, 'origen' => 'lugar', 'estilo' => 'dato'),
        array('etiqueta' => 'COMUNA', 'ancho' => 90, 'origen' => 'comuna', 'estilo' => 'dato'),
        array('etiqueta' => 'MENCIONE EXPRESIONES CULTURALES QUE ESTARAN PRESENTES EN LA ACTIVIDAD (CANTO, RITMO, DANZA, ENTRE OTROS; ESPECIFÍQUE)', 'ancho' => 140, 'origen' => 'expresiones_culturales', 'estilo' => 'dato'),
        array('etiqueta' => 'INDIQUE ORGANIZACIÓN POPULAR QUE PARTICIPARA EN LA ACTIVIDAD            (EN CASO DE HABER PARTICIPACIÓN)', 'ancho' => 130, 'origen' => 'organizacion_popular', 'estilo' => 'dato'),
        array('etiqueta' => 'REQUERIMIENTO', 'ancho' => 90, 'origen' => 'requerimiento', 'estilo' => 'dato'),
        array('etiqueta' => 'COORDINACIÓN RESPONSABLE DE LA UNIDAD', 'ancho' => 110, 'origen' => 'coordinacion', 'estilo' => 'dato'),
        array('etiqueta' => 'RESPONSABLE DE LA ACTIVIDAD', 'ancho' => 110, 'origen' => 'responsable', 'estilo' => 'dato'),
        array('etiqueta' => 'NUMERO DE TELÉFONO DEL RESPONSABLE DE LA ACTIVIDAD', 'ancho' => 100, 'origen' => 'telefono', 'estilo' => 'dato'),
        array('etiqueta' => '¿CREE USTED QUE ESTA ACTIVIDAD SERIA DE IMPACTO COMUNICACIONAL? (VISIBLE EN LA AGENDA CULTURAL CON MEDIANA O GRAN AFLUENCIA DE BENEFICIARIOS)', 'ancho' => 150, 'origen' => 'impacto_comunicacional', 'estilo' => 'dato'),
        array('etiqueta' => 'CODIGO LINK', 'ancho' => 90, 'origen' => 'codigo', 'estilo' => 'codigo'),
        array('etiqueta' => 'ESTATUS', 'ancho' => 90, 'origen' => 'estatus', 'estilo' => 'dato'),
        array('etiqueta' => "OBSERVACIONES:\n(SIN NOVEDAD O MOTIVO DE LA SUSPENSION DE LA ACTIVIDAD)\nNOTA: NO SE REPROGRAMAN ACTIVIDADES", 'ancho' => 160, 'origen' => 'observaciones', 'estilo' => 'dato'),
        array('etiqueta' => '¿CERRADA?', 'ancho' => 70, 'origen' => 'cerrada', 'estilo' => 'dato'),
        array('etiqueta' => 'ADULTA MAYOR MUJER', 'ancho' => 60, 'origen' => 'adulta_mayor_mujer', 'estilo' => 'dato'),
        array('etiqueta' => 'ADULTO MAYOR HOMBRE', 'ancho' => 60, 'origen' => 'adulto_mayor_hombre', 'estilo' => 'dato'),
        array('etiqueta' => 'MUJER', 'ancho' => 50, 'origen' => 'mujer', 'estilo' => 'dato'),
        array('etiqueta' => 'HOMBRE', 'ancho' => 50, 'origen' => 'hombre', 'estilo' => 'dato'),
        array('etiqueta' => 'NIÑAS', 'ancho' => 50, 'origen' => 'ninas', 'estilo' => 'dato'),
        array('etiqueta' => 'NIÑOS', 'ancho' => 50, 'origen' => 'ninos', 'estilo' => 'dato'),
        array('etiqueta' => 'ARTISTAS INVOLUCRADOS', 'ancho' => 90, 'origen' => 'artista', 'estilo' => 'dato'),
        array('etiqueta' => 'TOTAL BENEFICIADOS', 'ancho' => 70, 'origen' => 'participantes', 'estilo' => 'dato'),
    );
}

// Opciones de la lista desplegable de la columna ESTATUS.
function opcionesEstatusAgendaExcel()
{
    return array('EJECUTADA', 'SUSPENDIDA', 'NO PLANIFICADA', 'PENDIENTE', 'CONFIRMADA');
}

function valorAgendaExcel(array $fila, $origen, $numeroFila)
{
    switch ($origen) {
        case 'numero':
            return (string) $numeroFila;
        case 'institucion':
            // Preferir biblioteca; si no hay, usar espacio cultural como entidad de trabajo.
            $bib = trim((string) (isset($fila['biblioteca']) ? $fila['biblioteca'] : ''));
            if ($bib !== '') {
                return $bib;
            }
            return trim((string) (isset($fila['espacio_cultural']) ? $fila['espacio_cultural'] : ''));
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
        case 'artista':
        case 'expresiones_culturales':
        case 'organizacion_popular':
        case 'requerimiento':
        case 'impacto_comunicacional':
        case 'observaciones':
        case 'adulta_mayor_mujer':
        case 'adulto_mayor_hombre':
        case 'mujer':
        case 'hombre':
        case 'ninas':
        case 'ninos':
            return valorColumnaExcel($fila, array('clave' => $origen));
        case 'lugar':
            return valorColumnaExcel($fila, array('claves' => array('espacio_cultural', 'biblioteca')));
        case 'coordinacion':
            // Coordinacion de la unidad: biblioteca o espacio.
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
        case 'cerrada':
            if (!isset($fila['cerrada']) || $fila['cerrada'] === '') {
                return '';
            }
            return (int) $fila['cerrada'] === 1 ? 'SI' : 'NO';
        case 'estatus':
            $estado = strtolower(trim((string) (isset($fila['estado']) ? $fila['estado'] : '')));
            if ($estado === 'pendiente') {
                return 'PENDIENTE';
            }
            if ($estado === 'confirmada') {
                return 'CONFIRMADA';
            }
            if ($estado === 'ejecutada') {
                return 'EJECUTADA';
            }
            if ($estado === 'cancelada') {
                return 'SUSPENDIDA';
            }
            return '';
        case 'vacio':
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

/**
 * Calcula el texto "FECHA DEL: 01 AL 30-MM-YYYY" a partir de las filas
 * o, si no hay datos, del mes actual en zona America/Caracas.
 */
function rangoFechasAgendaExcel(array $filas)
{
    $minTs = null;
    $maxTs = null;
    foreach ($filas as $fila) {
        if (empty($fila['fecha'])) {
            continue;
        }
        $ts = strtotime($fila['fecha']);
        if ($ts === false) {
            continue;
        }
        if ($minTs === null || $ts < $minTs) {
            $minTs = $ts;
        }
        if ($maxTs === null || $ts > $maxTs) {
            $maxTs = $ts;
        }
    }
    if ($minTs === null) {
        // Mes actual (America/Caracas)
        $ahora = time();
        $anio = (int) date('Y', $ahora);
        $mes = (int) date('n', $ahora);
        $ultimo = (int) date('t', $ahora);
        return 'FECHA DEL: 01 AL ' . sprintf('%02d-%02d-%04d', $ultimo, $mes, $anio);
    }
    $diaMin = (int) date('j', $minTs);
    $diaMax = (int) date('j', $maxTs);
    $mesMax = (int) date('n', $maxTs);
    $anioMax = (int) date('Y', $maxTs);
    return 'FECHA DEL: ' . sprintf('%02d AL %02d-%02d-%04d', $diaMin, $diaMax, $mesMax, $anioMax);
}

function obtenerImagenesMembreteExcel()
{
    // Carga el membrete oficial desde Asignacion Entregada.docx (src/assets),
    // igual que los reportes PDF. Fallback a assets/ si el .docx no esta.
    $imagenes = array();
    $banner = null;
    $cultura = null;

    $docxCandidatos = array(
        __DIR__ . '/../src/assets/Asignacion Entregada.docx',
        __DIR__ . '/../src/assets/Asignacion entregada.docx',
        __DIR__ . '/../src/assets/asignacion entregada.docx',
    );
    $docxPath = null;
    foreach ($docxCandidatos as $c) {
        if (is_file($c)) {
            $docxPath = $c;
            break;
        }
    }

    if ($docxPath !== null && class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($docxPath) === true) {
            // image1 = banner (logos + linea roja), image2 = logo Instituto de la Cultura
            $b = $zip->getFromName('word/media/image1.png');
            $c = $zip->getFromName('word/media/image2.png');
            if ($b !== false && strlen($b) > 0) {
                $banner = $b;
            }
            if ($c !== false && strlen($c) > 0) {
                $cultura = $c;
            }
            $zip->close();
        }
    }

    // Fallback: PNG/JPG en reportes/assets
    if ($banner === null) {
        foreach (array('membrete_banner.png', 'membrete_gobierno.jpg') as $f) {
            $p = __DIR__ . '/assets/' . $f;
            if (is_file($p)) {
                $datos = @file_get_contents($p);
                if ($datos !== false && strlen($datos) > 0) {
                    $banner = $datos;
                    break;
                }
            }
        }
    }
    if ($cultura === null) {
        foreach (array('membrete_logo_cultura.png', 'membrete_cultura.jpg') as $f) {
            $p = __DIR__ . '/assets/' . $f;
            if (is_file($p)) {
                $datos = @file_get_contents($p);
                if ($datos !== false && strlen($datos) > 0) {
                    $cultura = $datos;
                    break;
                }
            }
        }
    }

    // Banner principal: columnas A-N, filas 1-3 (como planilla de referencia)
    if ($banner !== null) {
        $esPng = (substr($banner, 0, 8) === "\x89PNG\r\n\x1a\n");
        $imagenes[] = array(
            'nombre' => $esPng ? 'image1.png' : 'image1.jpg',
            'contenido' => $banner,
            'contentType' => $esPng ? 'image/png' : 'image/jpeg',
            // Igual que la planilla cesar pasante: ancla sobre el bloque de titulos
            'fromCol' => 0, 'fromRow' => 0, 'fromColOff' => 0, 'fromRowOff' => 0,
            'toCol' => 13, 'toRow' => 3, 'toColOff' => 0, 'toRowOff' => 0,
        );
    }

    // Logo cultura a la derecha del banner (opcional, refuerza el membrete)
    if ($cultura !== null) {
        $esPng = (substr($cultura, 0, 8) === "\x89PNG\r\n\x1a\n");
        $imagenes[] = array(
            'nombre' => $esPng ? 'image2.png' : 'image2.jpg',
            'contenido' => $cultura,
            'contentType' => $esPng ? 'image/png' : 'image/jpeg',
            'fromCol' => 14, 'fromRow' => 0, 'fromColOff' => 0, 'fromRowOff' => 0,
            'toCol' => 20, 'toRow' => 3, 'toColOff' => 0, 'toRowOff' => 0,
        );
    }

    return $imagenes;
}

function generarReporteExcelAgenda(array $filas, $nombreArchivo)
{
    $columnas = columnasAgendaExcel();
    $totalColumnas = count($columnas); // 33 columnas (A-AG)
    $totalFilasDatos = count($filas);
    $ultimaLetra = letraColumnaExcel($totalColumnas);
    $anchosColumnasPx = array();
    $anchoBannerPx = 0;
    foreach ($columnas as $indice => $columna) {
        $anchosColumnasPx[] = $columna['ancho'] / 5.25 * 7 + 5;
        if ($indice < 14) {
            $anchoBannerPx += $columna['ancho'] / 5.25 * 7 + 5;
        }
    }
    $altoBannerPx = $anchoBannerPx * 115 / 1524;
    $altoFilaMembretePt = $altoBannerPx * 72 / 96 / 3;

    // Filas de encabezado institucional: 1-6, encabezados de columnas: 7, datos desde 8
    $filaEncabezadoCol = 7;
    $primeraFilaDatos = 8;
    $ultimaFilaDatos = $primeraFilaDatos + max($totalFilasDatos, 1) - 1;
    if ($totalFilasDatos === 0) {
        $ultimaFilaDatos = $primeraFilaDatos;
    }

    // Textos compartidos (sharedStrings).
    $textos = array();
    $indiceTextos = array();
    $totalReferencias = 0;

    $filasXml = '';

    // Las filas del membrete quedan vacías; las imágenes contienen los textos institucionales.
    for ($r = 1; $r <= 3; $r++) {
        $filasXml .= '<row r="' . $r . '" ht="' . round($altoFilaMembretePt, 2) . '" customHeight="1"/>';
    }

    // Fila 4 vacia (separacion)
    $filasXml .= '<row r="4" ht="8" customHeight="1"/>';

    // Fila 5: rango de fechas
    $rango = rangoFechasAgendaExcel($filas);
    $rango = (string) $rango;
    if (!isset($indiceTextos[$rango])) {
        $indiceTextos[$rango] = count($textos);
        $textos[] = $rango;
    }
    $idxRango = $indiceTextos[$rango];
    $totalReferencias++;
    $filasXml .= '<row r="5" ht="18" customHeight="1">';
    $filasXml .= '<c r="A5" s="5" t="s"><v>' . $idxRango . '</v></c>';
    $filasXml .= '</row>';

    // Fila 6: titulos principales
    $txtPlan = 'PLANIFICACION MENSUAL DE ACTIVIDADES CULTURALES';
    $txtProg = 'PROGRAMACION Y EJECUCION DE ACTIVIDADES';
    if (!isset($indiceTextos[$txtPlan])) {
        $indiceTextos[$txtPlan] = count($textos);
        $textos[] = $txtPlan;
    }
    if (!isset($indiceTextos[$txtProg])) {
        $indiceTextos[$txtProg] = count($textos);
        $textos[] = $txtProg;
    }
    $idxPlan = $indiceTextos[$txtPlan];
    $idxProg = $indiceTextos[$txtProg];
    $totalReferencias += 2;
    $filasXml .= '<row r="6" ht="22" customHeight="1">';
    $filasXml .= '<c r="A6" s="6" t="s"><v>' . $idxPlan . '</v></c>';
    $filasXml .= '<c r="V6" s="6" t="s"><v>' . $idxProg . '</v></c>';
    $filasXml .= '</row>';

    // Fila 7: encabezados de columnas (estilo 1 = azul)
    $filasXml .= '<row r="' . $filaEncabezadoCol . '" ht="90" customHeight="1">';
    foreach ($columnas as $i => $columna) {
        $txt = (string) $columna['etiqueta'];
        if (!isset($indiceTextos[$txt])) {
            $indiceTextos[$txt] = count($textos);
            $textos[] = $txt;
        }
        $idx = $indiceTextos[$txt];
        $totalReferencias++;
        $filasXml .= '<c r="' . letraColumnaExcel($i + 1) . $filaEncabezadoCol . '" s="1" t="s"><v>' . $idx . '</v></c>';
    }
    $filasXml .= '</row>';

    // Filas de datos (estilo 2 o 3)
    $numeroFila = 0;
    foreach ($filas as $fila) {
        $numeroFila++;
        $r = $primeraFilaDatos + $numeroFila - 1;
        $filasXml .= '<row r="' . $r . '" ht="45" customHeight="1">';
        foreach ($columnas as $i => $columna) {
            $estilo = ($columna['estilo'] === 'codigo') ? 3 : 2;
            $ref = letraColumnaExcel($i + 1) . $r;
            $texto = valorAgendaExcel($fila, $columna['origen'], $numeroFila);
            if ($texto === '') {
                $filasXml .= '<c r="' . $ref . '" s="' . $estilo . '"/>';
                continue;
            }
            $texto = (string) $texto;
            if (!isset($indiceTextos[$texto])) {
                $indiceTextos[$texto] = count($textos);
                $textos[] = $texto;
            }
            $idx = $indiceTextos[$texto];
            $totalReferencias++;
            $filasXml .= '<c r="' . $ref . '" s="' . $estilo . '" t="s"><v>' . $idx . '</v></c>';
        }
        $filasXml .= '</row>';
    }

    // Si no hay datos, dejar al menos una fila vacia de datos
    if ($totalFilasDatos === 0) {
        $filasXml .= '<row r="' . $primeraFilaDatos . '" ht="45" customHeight="1">';
        for ($i = 0; $i < $totalColumnas; $i++) {
            $filasXml .= '<c r="' . letraColumnaExcel($i + 1) . $primeraFilaDatos . '" s="2"/>';
        }
        $filasXml .= '</row>';
    }

    // Posicion de la columna ESTATUS (W = 23)
    $columnaEstatus = 0;
    foreach ($columnas as $i => $columna) {
        if ($columna['origen'] === 'estatus') {
            $columnaEstatus = $i + 1;
        }
    }

    $cabecera = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $nsPrincipal = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $nsDrawing = 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing';
    $nsA = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    $nsR = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $nsPkgRel = 'http://schemas.openxmlformats.org/package/2006/relationships';

    // Anchos de columna
    $cols = '';
    foreach ($columnas as $i => $columna) {
        $n = $i + 1;
        $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . round($columna['ancho'] / 5.25, 2) . '" customWidth="1"/>';
    }

    // Celdas combinadas (merge) para el encabezado
    $merges = '<mergeCells count="8">'
        . '<mergeCell ref="A1:N1"/>'
        . '<mergeCell ref="A2:N2"/>'
        . '<mergeCell ref="A3:N3"/>'
        . '<mergeCell ref="A4:N4"/>'
        . '<mergeCell ref="A5:B5"/>'
        . '<mergeCell ref="C5:U5"/>'
        . '<mergeCell ref="A6:U6"/>'
        . '<mergeCell ref="V6:Y6"/>'
        . '</mergeCells>';

    // Imagenes del membrete
    $imagenes = obtenerImagenesMembreteExcel();
    $posicionColumna = static function ($x) use ($anchosColumnasPx, $totalColumnas) {
        $anchoAcumulado = 0;
        foreach ($anchosColumnasPx as $indice => $anchoColumnaPx) {
            if ($x < $anchoAcumulado + $anchoColumnaPx) {
                return array(
                    'col' => $indice,
                    'off' => (int) round(($x - $anchoAcumulado) * 9525),
                );
            }
            $anchoAcumulado += $anchoColumnaPx;
        }
        return array('col' => $totalColumnas, 'off' => 0);
    };
    $posicionFila = static function ($y) use ($altoBannerPx) {
        $altoFilaPx = $altoBannerPx / 3;
        $fila = (int) floor($y / $altoFilaPx);
        $fila = min(2, max(0, $fila));
        return array(
            'row' => $fila,
            'off' => (int) round(($y - $fila * $altoFilaPx) * 9525),
        );
    };
    if (count($imagenes) > 1) {
        $culturaDesde = $anchoBannerPx * 3166611 / 6969759;
        $culturaHasta = $culturaDesde + $anchoBannerPx * 865632 / 6969759;
        $posicionCulturaDesde = $posicionColumna($culturaDesde);
        $posicionCulturaHasta = $posicionColumna($culturaHasta);
        $culturaDesdeY = $altoBannerPx * 6095 / 528955;
        $culturaHastaY = $altoBannerPx * (6095 + 281940) / 528955;
        $posicionCulturaDesdeY = $posicionFila($culturaDesdeY);
        $posicionCulturaHastaY = $posicionFila($culturaHastaY);
        $imagenes[1]['fromCol'] = $posicionCulturaDesde['col'];
        $imagenes[1]['fromColOff'] = $posicionCulturaDesde['off'];
        $imagenes[1]['toCol'] = $posicionCulturaHasta['col'];
        $imagenes[1]['toColOff'] = $posicionCulturaHasta['off'];
        $imagenes[1]['fromRow'] = $posicionCulturaDesdeY['row'];
        $imagenes[1]['fromRowOff'] = $posicionCulturaDesdeY['off'];
        $imagenes[1]['toRow'] = $posicionCulturaHastaY['row'];
        $imagenes[1]['toRowOff'] = $posicionCulturaHastaY['off'];
    }
    $tieneDibujo = count($imagenes) > 0;

    $hoja = $cabecera
        . '<worksheet xmlns="' . $nsPrincipal . '" xmlns:r="' . $nsR . '">'
        . '<dimension ref="A1:' . $ultimaLetra . $ultimaFilaDatos . '"/>'
        . '<sheetViews><sheetView workbookViewId="0" tabSelected="1"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A8" sqref="A8"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . '<cols>' . $cols . '</cols>'
        . '<sheetData>' . $filasXml . '</sheetData>'
        . $merges;

    if ($columnaEstatus > 0 && $totalFilasDatos > 0) {
        $letraEstatus = letraColumnaExcel($columnaEstatus);
        $hoja .= '<dataValidations count="1">'
            . '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" sqref="'
            . $letraEstatus . $primeraFilaDatos . ':' . $letraEstatus . $ultimaFilaDatos . '">'
            . '<formula1>&quot;' . implode(',', opcionesEstatusAgendaExcel()) . '&quot;</formula1>'
            . '</dataValidation></dataValidations>';
    }

    // Orden exigido por el esquema: pageMargins, pageSetup y despues drawing.
    $hoja .= '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
        . '<pageSetup orientation="landscape"/>';

    if ($tieneDibujo) {
        $hoja .= '<drawing r:id="rId1"/>';
    }

    $hoja .= '</worksheet>';

    // Textos compartidos
    $xmlTextos = '';
    foreach ($textos as $texto) {
        $xmlTextos .= '<si><t xml:space="preserve">' . textoXmlExcel($texto) . '</t></si>';
    }
    $compartidos = $cabecera
        . '<sst xmlns="' . $nsPrincipal . '" count="' . $totalReferencias . '" uniqueCount="' . count($textos) . '">'
        . $xmlTextos . '</sst>';

    // Estilos
    $estilos = $cabecera
        . '<styleSheet xmlns="' . $nsPrincipal . '">'
        . '<fonts count="5">'
        . '<font><sz val="10"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="9"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="12"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="12"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F4E79"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border>'
        . '<left style="thin"><color rgb="FF000000"/></left>'
        . '<right style="thin"><color rgb="FF000000"/></right>'
        . '<top style="thin"><color rgb="FF000000"/></top>'
        . '<bottom style="thin"><color rgb="FF000000"/></bottom>'
        . '<diagonal/>'
        . '</border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="7">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/>'
        . '</xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/>'
        . '</xf>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/>'
        . '</xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center"/>'
        . '</xf>'
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
        . '<alignment horizontal="left" vertical="center"/>'
        . '</xf>'
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center"/>'
        . '</xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $libro = $cabecera
        . '<workbook xmlns="' . $nsPrincipal . '" xmlns:r="' . $nsR . '">'
        . '<bookViews><workbookView/></bookViews>'
        . '<sheets><sheet name="Actividades" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $relLibro = $cabecera
        . '<Relationships xmlns="' . $nsPkgRel . '">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '</Relationships>';

    $relRaiz = $cabecera
        . '<Relationships xmlns="' . $nsPkgRel . '">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    // Content types + drawing + media
    $overridesExtra = '';
    $defaultsExtra = '';
    $archivosZip = array(
        '_rels/.rels' => $relRaiz,
        'xl/workbook.xml' => $libro,
        'xl/_rels/workbook.xml.rels' => $relLibro,
        'xl/worksheets/sheet1.xml' => $hoja,
        'xl/styles.xml' => $estilos,
        'xl/sharedStrings.xml' => $compartidos,
    );

    if ($tieneDibujo) {
        // Drawing XML
        $anchors = '';
        $relDrawing = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '">';
        $relSheet = $cabecera . '<Relationships xmlns="' . $nsPkgRel . '">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
            . '</Relationships>';

        $extensionesImagen = array();
        foreach ($imagenes as $i => $img) {
            $rid = $i + 1;
            $relDrawing .= '<Relationship Id="rId' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $img['nombre'] . '"/>';
            $anchors .= '<xdr:twoCellAnchor editAs="oneCell">'
                . '<xdr:from>'
                . '<xdr:col>' . (int) $img['fromCol'] . '</xdr:col>'
                . '<xdr:colOff>' . (int) $img['fromColOff'] . '</xdr:colOff>'
                . '<xdr:row>' . (int) $img['fromRow'] . '</xdr:row>'
                . '<xdr:rowOff>' . (int) $img['fromRowOff'] . '</xdr:rowOff>'
                . '</xdr:from>'
                . '<xdr:to>'
                . '<xdr:col>' . (int) $img['toCol'] . '</xdr:col>'
                . '<xdr:colOff>' . (int) $img['toColOff'] . '</xdr:colOff>'
                . '<xdr:row>' . (int) $img['toRow'] . '</xdr:row>'
                . '<xdr:rowOff>' . (int) $img['toRowOff'] . '</xdr:rowOff>'
                . '</xdr:to>'
                . '<xdr:pic>'
                . '<xdr:nvPicPr>'
                . '<xdr:cNvPr id="' . ($rid + 1) . '" name="Membrete' . $rid . '"/>'
                . '<xdr:cNvPicPr><a:picLocks noChangeAspect="0"/></xdr:cNvPicPr>'
                . '</xdr:nvPicPr>'
                . '<xdr:blipFill>'
                . '<a:blip xmlns:r="' . $nsR . '" r:embed="rId' . $rid . '"/>'
                . '<a:stretch><a:fillRect/></a:stretch>'
                . '</xdr:blipFill>'
                . '<xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                . '</xdr:pic>'
                . '<xdr:clientData/>'
                . '</xdr:twoCellAnchor>';

            $archivosZip['xl/media/' . $img['nombre']] = $img['contenido'];
            // Cada extension solo puede declararse una vez en [Content_Types].xml.
            if (strpos($img['nombre'], '.png') !== false) {
                $extensionesImagen['png'] = '<Default Extension="png" ContentType="image/png"/>';
            } else {
                $extensionesImagen['jpg'] = '<Default Extension="jpg" ContentType="image/jpeg"/>';
            }
        }
        $relDrawing .= '</Relationships>';
        $defaultsExtra .= implode('', $extensionesImagen);

        $drawingXml = $cabecera
            . '<xdr:wsDr xmlns:xdr="' . $nsDrawing . '" xmlns:a="' . $nsA . '">'
            . $anchors
            . '</xdr:wsDr>';

        $archivosZip['xl/drawings/drawing1.xml'] = $drawingXml;
        $archivosZip['xl/drawings/_rels/drawing1.xml.rels'] = $relDrawing;
        $archivosZip['xl/worksheets/_rels/sheet1.xml.rels'] = $relSheet;
        $overridesExtra .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
    }

    $tipos = $cabecera
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . $defaultsExtra
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . $overridesExtra
        . '</Types>';

    $archivosZip['[Content_Types].xml'] = $tipos;

    $zip = crearZipExcel($archivosZip);

    $fechaActual = date('Ymd_His');
    $nombre = $nombreArchivo . '_' . $fechaActual . '.xlsx';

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
            $tipoFiltroEstado = $configuracion['filtrar_estado'] === true ? 'actividad' : $configuracion['filtrar_estado'];
            $filas = filtrarFilasPorEstado($filas, obtenerFiltroEstadoReporte($tipoFiltroEstado));
        }
        if (isset($configuracion['formato']) && $configuracion['formato'] === 'agenda') {
            generarReporteExcelAgenda($filas, $configuracion['nombre']);
        } elseif (isset($configuracion['formato']) && $configuracion['formato'] === 'institucional') {
            $titulo = isset($configuracion['titulo'])
                ? $configuracion['titulo']
                : 'Reporte de ' . str_replace('_', ' ', preg_replace('/^reporte_/', '', $configuracion['nombre']));
            generarReporteExcelInstitucional($configuracion['columnas'], $filas, $configuracion['nombre'], $titulo);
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
