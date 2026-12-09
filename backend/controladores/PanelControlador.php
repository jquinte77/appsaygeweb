<?php

class PanelControlador
{
    public static function resumen(): array
    {
        $conexion = conectarSqlServer();
        if (!$conexion['ok']) {
            return respuestaOk([
                'conectada' => false,
                'mensaje' => $conexion['mensaje'],
                'version' => '',
                'opciones' => 0,
                'accesos' => [],
            ]);
        }

        try {
            $menu = menuWeb($conexion['conexion']);

            return respuestaOk([
                'conectada' => true,
                'mensaje' => $conexion['mensaje'],
                'version' => versionDelServidor($conexion['conexion']),
                'opciones' => contarOpciones($menu),
                'accesos' => listarAccesosPanel($conexion['conexion']),
            ]);
        } finally {
            sqlsrv_close($conexion['conexion']);
        }
    }
}
