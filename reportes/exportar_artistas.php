<?php
require_once __DIR__ . '/../include/guardian.php';
require_once __DIR__ . '/funciones_pdf.php';

procesarReportePdf(
    'artista.php',
    'Artista',
    'mostrarArtistas',
    'Reporte de artistas',
    [
        ['etiqueta' => 'ID', 'clave' => 'id'],
        ['etiqueta' => 'Artista', 'clave' => 'nombre'],
    ],
    'reporte_artistas'
);
