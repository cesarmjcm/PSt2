<?php
require_once __DIR__ . '/../helpers/busqueda.php';

function responderReportePdf(array $respuesta, $estado = 200)
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($estado);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

function procesarReportePdf($archivoModelo, $clase, $metodo, $titulo, array $columnas, $nombreArchivo, $orientacion = 'landscape', $filtrarBiblioteca = false, $filtrarEstado = false)
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        responderReportePdf([
            'success' => false,
            'message' => 'Método no permitido.',
        ], 405);
    }

    if (isset($_GET['q']) && !is_string($_GET['q'])) {
        responderReportePdf([
            'success' => false,
            'message' => 'El término de búsqueda no es válido.',
        ], 400);
    }
    $busqueda = trim((string) ((isset($_GET['q']) ? $_GET['q'] : (''))));

    $idBiblioteca = null;
    if ($filtrarBiblioteca && !esAdministrador()) {
        $idBiblioteca = (int) guardian_idBibliotecaSesion();
        if ($idBiblioteca <= 0) {
            responderReportePdf([
                'success' => false,
                'message' => 'El usuario no tiene una biblioteca asociada.',
            ], 403);
        }
    }

    try {
        require_once __DIR__ . '/../modelos/' . $archivoModelo;
        $modelo = new $clase();
        $filas = $filtrarBiblioteca
            ? $modelo->{$metodo}($idBiblioteca)
            : $modelo->{$metodo}();
        $filas = filtrarFilasReportePdf($filas, $busqueda);
        if ($filtrarEstado) {
            $tipoFiltroEstado = $filtrarEstado === true ? 'actividad' : $filtrarEstado;
            $filas = filtrarFilasPorEstado($filas, obtenerFiltroEstadoReporte($tipoFiltroEstado));
        }

        generarReportePdf(
            $titulo,
            $columnas,
            $filas,
            $nombreArchivo,
            $orientacion
        );
    } catch (Exception $error) {
        error_log('Error al generar el reporte PDF ' . $nombreArchivo . ': ' . $error->getMessage());
        responderReportePdf([
            'success' => false,
            'message' => 'Ocurrió un error al generar el reporte PDF.',
        ], 500);
    }
}

function filtrarFilasReportePdf(array $filas, $busqueda)
{
    return filtrarFilasPorBusqueda($filas, $busqueda);
}

function cargarDompdfReporte()
{
    $archivosAutoload = [
        __DIR__ . '/../librerias/dompdf/vendor/autoload.php',
        __DIR__ . '/../librerias/dompdf/autoload.inc.php',
    ];

    foreach ($archivosAutoload as $archivoAutoload) {
        if (!is_file($archivoAutoload) || filesize($archivoAutoload) === 0) {
            continue;
        }

        require_once $archivoAutoload;
        if (class_exists('\Dompdf\Dompdf')) {
            return;
        }
    }

    throw new RuntimeException('No se pudo cargar Dompdf.');
}

function escaparReportePdf($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rutaMembreteDocx()
{
    // Archivo Word que contiene el membrete oficial (encabezado con logos y línea roja).
    return __DIR__ . '/../src/assets/Asignacion Entregada.docx';
}

function imagenesMembreteDocx()
{
    static $imagenes = null;
    if ($imagenes !== null) {
        return $imagenes;
    }

    $ruta = rutaMembreteDocx();
    if (!is_file($ruta) || !class_exists('ZipArchive')) {
        throw new RuntimeException('No se pudo acceder al archivo del membrete.');
    }

    $zip = new ZipArchive();
    if ($zip->open($ruta) !== true) {
        throw new RuntimeException('No se pudo abrir el archivo del membrete.');
    }

    // En el encabezado del .docx: image1 = banner (logos + línea roja), image2 = logo "Instituto de la Cultura".
    $banner = $zip->getFromName('word/media/image1.png');
    $cultura = $zip->getFromName('word/media/image2.png');
    $zip->close();

    if ($banner === false || $cultura === false) {
        throw new RuntimeException('El archivo del membrete no contiene las imágenes esperadas.');
    }

    $imagenes = array(
        'banner' => 'data:image/png;base64,' . base64_encode($banner),
        'cultura' => 'data:image/png;base64,' . base64_encode($cultura),
    );

    return $imagenes;
}

function membreteLegadoReportePdf()
{
    // Membrete anterior (JPG); solo se usa si no se puede leer el .docx.
    $logoGobierno = file_get_contents(__DIR__ . '/assets/membrete_gobierno.jpg');
    $logoCultura = file_get_contents(__DIR__ . '/assets/membrete_cultura.jpg');

    if ($logoGobierno === false || $logoCultura === false) {
        throw new RuntimeException('No se pudieron cargar los logos del membrete.');
    }

    return '<table style="border-collapse: collapse; margin: 0 auto 5px; width: 100%;"><tr>'
        . '<td style="border: 0; padding: 0; text-align: center; width: 50%;"><img style="height: 48px;" src="data:image/jpeg;base64,' . base64_encode($logoGobierno) . '" alt="Gobierno Bolivariano de Yaracuy"></td>'
        . '<td style="border: 0; padding: 0; text-align: center; width: 50%;"><img style="height: 48px;" src="data:image/jpeg;base64,' . base64_encode($logoCultura) . '" alt="Instituto de Cultura del Estado Yaracuy"></td>'
        . '</tr></table>';
}

function membreteReportePdf($orientacion = 'portrait')
{
    try {
        $imagenes = imagenesMembreteDocx();
    } catch (Exception $error) {
        error_log('Membrete PDF: ' . $error->getMessage() . ' Se usa el membrete anterior.');
        return membreteLegadoReportePdf();
    }

    // Ancho útil de la página A4 (pt) con los márgenes de @page. El membrete del .docx mide 548.8 pt
    // de ancho, así que todo se escala con la misma proporción.
    $ancho = $orientacion === 'landscape' ? 796.0 : 550.0;
    $escala = $ancho / 548.8;

    $alto = $ancho * 115 / 1524;                  // banner: 1524 x 115 px
    $culturaIzq = $ancho * 3166611 / 6969759;     // deja el logo a la derecha del separador vertical
    $culturaTop = $ancho * 6095 / 6969759;
    $culturaAncho = $ancho * 865632 / 6969759;
    $culturaAlto = $ancho * 281940 / 6969759;
    $textoIzq = $ancho * 4187190 / 6969759;       // sangría del texto "RED DE BIBLIOTECAS PÚBLICAS"
    $textoTop = 5.05 * $escala;
    $textoTam = 12 * $escala;

    return '<div style="position: relative; width: ' . round($ancho, 2) . 'pt; height: ' . round($alto, 2) . 'pt; margin: 0 auto 8px;">'
        . '<img src="' . $imagenes['banner'] . '" alt="Membrete" style="display: block; width: ' . round($ancho, 2) . 'pt; height: ' . round($alto, 2) . 'pt;">'
        . '<img src="' . $imagenes['cultura'] . '" alt="Instituto de la Cultura" style="position: absolute; left: ' . round($culturaIzq, 2) . 'pt; top: ' . round($culturaTop, 2) . 'pt; width: ' . round($culturaAncho, 2) . 'pt; height: ' . round($culturaAlto, 2) . 'pt;">'
        . '<div style="position: absolute; left: ' . round($textoIzq, 2) . 'pt; top: ' . round($textoTop, 2) . 'pt; font-family: Helvetica, Arial, sans-serif; font-size: ' . round($textoTam, 2) . 'pt; font-weight: bold; color: #000; text-align: left; white-space: nowrap;">RED DE BIBLIOTECAS PÚBLICAS</div>'
        . '</div>';
}

function enviarReportePdf($dompdf, $nombreArchivo)
{
    $contenido = $dompdf->output();
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $nombreArchivo . '"');
    echo $contenido;
    exit;
}

function valorReportePdf(array $fila, array $columna)
{
    $valores = [];
    $claves = isset($columna['claves']) ? $columna['claves'] : [$columna['clave']];
    foreach ($claves as $clave) {
        $valor = trim((string) (isset($fila[$clave]) ? $fila[$clave] : ''));
        if ($valor !== '') {
            $valores[] = $valor;
        }
    }

    $valor = implode(isset($columna['separador']) ? $columna['separador'] : ' / ', $valores);
    if ($valor === '') {
        return '—';
    }

    if (isset($columna['tipo']) && $columna['tipo'] === 'fecha') {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($fecha !== false) {
            return $fecha->format('d/m/Y');
        }
    }

    if (isset($columna['tipo']) && $columna['tipo'] === 'hora') {
        foreach (['!H:i:s', '!H:i'] as $formato) {
            $hora = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($hora !== false) {
                return $hora->format('h:i A');
            }
        }
    }

    return $valor;
}

function celdaReportePdf(array $fila, array $columna)
{
    if (!isset($columna['partes'])) {
        return escaparReportePdf(valorReportePdf($fila, $columna));
    }

    $lineas = [];
    foreach ($columna['partes'] as $parte) {
        $valor = valorReportePdf($fila, $parte);
        if ($valor === '—') {
            continue;
        }
        $lineas[] = '<span class="etiqueta-ubicacion">' . escaparReportePdf($parte['etiqueta']) . ':</span> '
            . escaparReportePdf($valor);
    }

    if ($lineas === []) {
        return '—';
    }

    return implode('<br>', $lineas);
}

function generarReportePdf($titulo, array $columnas, array $filas, $nombreArchivo, $orientacion = 'landscape')
{
    cargarDompdfReporte();

    $fechaActual = new DateTimeImmutable('now', new DateTimeZone('America/Caracas'));
    $fechaGeneracion = $fechaActual->format('d/m/Y h:i A');
    $orientacion = $orientacion === 'portrait' ? 'portrait' : 'landscape';

    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title><?php echo escaparReportePdf($titulo); ?></title>
        <style>
            @page { margin: 28px 30px; }
            body { color: #25346b; font-family: "DejaVu Sans", sans-serif; font-size: 9px; }
            header { border-bottom: 2px solid #25346b; margin-bottom: 14px; padding-bottom: 9px; text-align: center; }
            header p { color: #62708f; font-size: 8px; margin: 3px 0; }
            h1 { color: #25346b; font-size: 17px; margin: 8px 0 4px; }
            .resumen { background: #f0f3fa; border-left: 4px solid #156939; margin-bottom: 12px; padding: 7px 10px; }
            table { border-collapse: collapse; table-layout: fixed; width: 100%; }
            th { background: #25346b; color: #fff; font-weight: bold; text-align: left; }
            th, td { border: 1px solid #d8e1f3; font-size: 8px; padding: 5px; word-wrap: break-word; }
            tr:nth-child(even) td { background: #f7f8fc; }
            .etiqueta-ubicacion { color: #62708f; }
            .sin-registros { color: #62708f; padding: 16px; text-align: center; }
            footer { border-top: 1px solid #d8e1f3; color: #62708f; font-size: 7px; margin-top: 18px; padding-top: 6px; text-align: center; }
        </style>
    </head>
    <body>
        <header>
            <?php echo membreteReportePdf($orientacion); ?>
            <h1><?php echo escaparReportePdf($titulo); ?></h1>
            <p>Generado el <?php echo escaparReportePdf($fechaGeneracion); ?></p>
        </header>

        <section class="resumen">
            <strong>Total de registros:</strong> <?php echo count($filas); ?>
        </section>

        <table>
            <thead>
                <tr>
                    <?php foreach ($columnas as $columna): ?>
                        <th><?php echo escaparReportePdf($columna['etiqueta']); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($filas === []): ?>
                    <tr>
                        <td colspan="<?php echo count($columnas); ?>" class="sin-registros">No hay registros disponibles.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filas as $fila): ?>
                        <tr>
                            <?php foreach ($columnas as $columna): ?>
                                <td><?php echo celdaReportePdf($fila, $columna); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <footer>Reporte generado por el Sistema de Planificación de la Red de Bibliotecas de Yaracuy.</footer>
    </body>
    </html>
    <?php
    $html = ob_get_clean();

    $opciones = new \Dompdf\Options();
    $opciones->set('isRemoteEnabled', false);
    $opciones->set('defaultFont', 'DejaVu Sans');

    $dompdf = new \Dompdf\Dompdf($opciones);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', $orientacion);
    $dompdf->render();

    enviarReportePdf($dompdf, $nombreArchivo . '_' . $fechaActual->format('Ymd_His') . '.pdf');
}
