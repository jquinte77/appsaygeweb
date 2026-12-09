<?php

/**
 * Consultas de practica. Sirven para ver el servidor y las tablas
 * antes de escribir pantallas que lean datos de Sage.
 */
function versionDelServidor($conexion): string
{
    $resultado = sqlsrv_query($conexion, 'SELECT @@VERSION AS version');
    if ($resultado === false) {
        return 'No se pudo leer la version.';
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila['version'] ?? '';
}

function listarTablas($conexion): array
{
    $sql = 'SELECT TABLE_SCHEMA, TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_TYPE = \'BASE TABLE\'
            ORDER BY TABLE_SCHEMA, TABLE_NAME';

    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return [];
    }

    $tablas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $tablas[] = $fila['TABLE_SCHEMA'] . '.' . $fila['TABLE_NAME'];
    }
    sqlsrv_free_stmt($resultado);

    return $tablas;
}
