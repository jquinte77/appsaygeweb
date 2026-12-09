<?php

class TipCamControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            $opcion = opcionDeTipCam($conexion, (string) ($consulta['opcion'] ?? ''));
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde al tipo de cambio.', 404);
            }
            $listado = listarTipCam(
                $conexion,
                $opcion['tipo'],
                (int) ($consulta['pagina'] ?? 1),
                anioDeTipCam($consulta['anio'] ?? 0),
                mesDeTipCam($consulta['mes'] ?? 0)
            );

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
                'anio' => $listado['anio'],
                'mes' => $listado['mes'],
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        return [
            'fecha' => fechaDeTipCam($fila['sdFecha'] ?? ''),
            'compra' => montoDeTipCam($fila['nCompra'] ?? 0),
            'venta' => montoDeTipCam($fila['nVenta'] ?? 0),
        ];
    }
}
