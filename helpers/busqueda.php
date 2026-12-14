<?php

function normalizarTextoBusqueda($valor)
{
    $texto = trim((string) $valor);
    if (class_exists('\Normalizer')) {
        $normalizado = \Normalizer::normalize($texto, \Normalizer::FORM_D);
        if ($normalizado !== false) {
            $sinDiacriticos = preg_replace('/\p{Mn}+/u', '', $normalizado);
            if ($sinDiacriticos !== null) {
                $texto = $sinDiacriticos;
            }
        }
    } elseif (function_exists('iconv')) {
        $transliterado = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($transliterado !== false) {
            $texto = $transliterado;
        }
    }

    return function_exists('mb_strtolower')
        ? mb_strtolower($texto, 'UTF-8')
        : strtolower($texto);
}

function coincideTextoBusqueda(array $valores, $busqueda)
{
    $termino = normalizarTextoBusqueda($busqueda);
    if ($termino === '') {
        return true;
    }

    return strpos(normalizarTextoBusqueda(implode(' ', array_map('strval', $valores))), $termino) !== false;
}

function filtrarFilasPorBusqueda(array $filas, $busqueda)
{
    if (trim($busqueda) === '') {
        return $filas;
    }

    return array_values(array_filter($filas, static function (array $fila) use ($busqueda) {
        return coincideTextoBusqueda(array_values($fila), $busqueda);
    }));
}

// Estados que puede tener una actividad (enum de actividad.estado) y su etiqueta.
function estadosActividadFiltro()
{
    return array(
        'pendiente'  => 'Pendiente',
        'confirmada' => 'Confirmada',
        'ejecutada'  => 'Ejecutada',
        'cancelada'  => 'Cancelada',
    );
}

// Lee ?estado= de la URL; devuelve '' si no viene o no es un estado valido.
function obtenerFiltroEstadoActividad()
{
    $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? strtolower(trim($_GET['estado'])) : '';
    $validos = estadosActividadFiltro();
    return isset($validos[$estado]) ? $estado : '';
}

function estadosSolicitudFiltro()
{
    return array(
        'pendiente' => 'Pendiente',
        'aprobada' => 'Aprobada',
        'rechazada' => 'Rechazada',
        'cancelada' => 'Cancelada',
    );
}

function obtenerFiltroEstadoSolicitud()
{
    $estado = isset($_GET['estado']) && is_string($_GET['estado']) ? strtolower(trim($_GET['estado'])) : '';
    $validos = estadosSolicitudFiltro();
    return isset($validos[$estado]) ? $estado : '';
}

function obtenerFiltroEstadoReporte($tipo)
{
    return $tipo === 'solicitud'
        ? obtenerFiltroEstadoSolicitud()
        : obtenerFiltroEstadoActividad();
}

// Deja solo las filas cuyo campo "estado" coincide con el estado indicado.
function filtrarFilasPorEstado(array $filas, $estado)
{
    if ($estado === '') {
        return $filas;
    }

    $resultado = array();
    foreach ($filas as $fila) {
        $valor = strtolower(trim((string) (isset($fila['estado']) ? $fila['estado'] : '')));
        if ($valor === $estado) {
            $resultado[] = $fila;
        }
    }
    return $resultado;
}
