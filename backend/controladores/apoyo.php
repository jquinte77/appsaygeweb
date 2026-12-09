<?php

function conBase(callable $accion): array
{
    $conexion = conectarSqlServer();
    if (!$conexion['ok']) {
        return [
            'codigo' => 503,
            'cuerpo' => ['ok' => false, 'mensaje' => 'No se pudo conectar con la base de datos.'],
        ];
    }

    try {
        return $accion($conexion['conexion']);
    } finally {
        sqlsrv_close($conexion['conexion']);
    }
}

function respuestaOk(array $cuerpo, int $codigo = 200): array
{
    $cuerpo['ok'] = $cuerpo['ok'] ?? true;

    return ['codigo' => $codigo, 'cuerpo' => $cuerpo];
}

function respuestaError(string $mensaje, int $codigo): array
{
    return ['codigo' => $codigo, 'cuerpo' => ['ok' => false, 'mensaje' => $mensaje]];
}
