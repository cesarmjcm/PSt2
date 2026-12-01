<?php
require_once __DIR__ . '/../include/guardian.php';
require_once __DIR__ . '/funciones_pdf.php';

guardian_requerirAdmin('json');

procesarReportePdf(
    'cargo.php',
    'Cargo',
    'mostrarCargos',
    'Reporte de cargos',
    [
        ['etiqueta' => 'ID', 'clave' => 'id'],
        ['etiqueta' => 'Nombre del cargo', 'clave' => 'nombre'],
        ['etiqueta' => 'Descripción', 'clave' => 'descripcion'],
    ],
    'reporte_cargos',
    'portrait'
);
