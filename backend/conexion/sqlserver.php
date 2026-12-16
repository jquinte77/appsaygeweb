<?php

/**
 * Abre una conexion con el controlador sqlsrv que ya trae tu PHP de XAMPP.
 * Devuelve un array con 'ok', 'mensaje' y, si conecta, 'conexion'.
 */
function conectarSqlServer(): array
{
    if (function_exists('soltarSesion')) {
        soltarSesion();
    }

    $config = require __DIR__ . '/../config/database.php';

    if ($config['base'] === '' || $config['usuario'] === '') {
        return [
            'ok' => false,
            'mensaje' => 'Todavia no hay base ni usuario. Edita backend/config/database.php.',
            'conexion' => null,
        ];
    }

    if (!function_exists('sqlsrv_connect')) {
        return [
            'ok' => false,
            'mensaje' => 'Falta la extension sqlsrv de PHP. Reinicia Apache en XAMPP para cargarla.',
            'conexion' => null,
        ];
    }

    $conexion = sqlsrv_connect($config['servidor'], [
        'Database' => $config['base'],
        'UID' => $config['usuario'],
        'PWD' => $config['password'],
        'CharacterSet' => 'UTF-8',
        'TrustServerCertificate' => true,
        'LoginTimeout' => 5,
    ]);

    if ($conexion === false) {
        $errores = sqlsrv_errors();
        $detalle = $errores[0]['message'] ?? 'No se pudo conectar.';

        return [
            'ok' => false,
            'mensaje' => $detalle,
            'conexion' => null,
        ];
    }

    return [
        'ok' => true,
        'mensaje' => 'Conectado a ' . $config['base'] . ' en ' . $config['servidor'] . '.',
        'conexion' => $conexion,
    ];
}
