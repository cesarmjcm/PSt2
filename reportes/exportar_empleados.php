<?php
require_once __DIR__ . '/../include/guardian.php';
require_once __DIR__ . '/funciones_pdf.php';

procesarReportePdf(
    'empleado.php',
    'Empleado',
    'mostrarEmpleados',
    'Reporte de empleados',
    [
        ['etiqueta' => 'Cédula', 'clave' => 'cedula'],
        ['etiqueta' => 'Nombre y apellido', 'claves' => ['nombre', 'apellido'], 'separador' => ' '],
        ['etiqueta' => 'Teléfono', 'clave' => 'telefono'],
        ['etiqueta' => 'Género', 'clave' => 'genero'],
        ['etiqueta' => 'Edad', 'clave' => 'edad'],
        ['etiqueta' => 'Cargo', 'clave' => 'id_cargo_nombre'],
        ['etiqueta' => 'Biblioteca', 'clave' => 'id_biblioteca_nombre'],
        ['etiqueta' => 'Inicio cargo', 'clave' => 'fecha_inicio_cargo', 'tipo' => 'fecha'],
        ['etiqueta' => 'Fin cargo', 'clave' => 'fecha_fin_cargo', 'tipo' => 'fecha'],
    ],
    'reporte_empleados',
    'landscape',
    true
);
