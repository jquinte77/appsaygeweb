<?php

class OpcionControlador
{
    public static function mostrar(string $id): array
    {
        $id = trim($id);
        if ($id === '') {
            return respuestaOk([
                'tipo' => 'vacia',
                'nombre' => 'Opcion no disponible',
                'ruta' => '',
            ]);
        }

        return conBase(function ($conexion) use ($id): array {
            $opcion = buscarOpcionMenu(menuWeb($conexion), $id);
            if ($opcion === null) {
                $venta = opcionDeVenta($conexion, $id);
                if ($venta !== null) {
                    return respuestaOk([
                        'tipo' => 'ventas',
                        'id' => $venta['id'],
                        'nombre' => $venta['nombre'],
                        'ruta' => '',
                        'tipoDoc' => $venta['tipo'],
                    ]);
                }

                return respuestaOk([
                    'tipo' => 'vacia',
                    'nombre' => 'Opcion no disponible',
                    'ruta' => '',
                ]);
            }

            $tipoDoc = (int) ($opcion['tipoDoc'] ?? 0);
            $esPersona = strcasecmp($opcion['ruta'], 'Registro/Persona') === 0 && $tipoDoc > 0;
            $esUsuario = $opcion['id'] === '0207' || strcasecmp($opcion['ruta'], 'Registro/SGUsuario') === 0;
            $tipo = 'opcion';
            if ($esPersona) {
                $tipo = 'personas';
            } elseif ($esUsuario) {
                $tipo = 'usuarios';
            } elseif ($opcion['id'] === '0208') {
                $tipo = 'empresas';
            } elseif ($opcion['id'] === '0209' || $opcion['id'] === '0210') {
                $tipo = 'tipcam';
            } elseif ($opcion['id'] === '030101') {
                $tipo = 'nivel2';
            } elseif ($opcion['id'] === '030102') {
                $tipo = 'nivel1';
            } elseif ($opcion['id'] === '030103') {
                $tipo = 'articulos';
            } elseif ($opcion['id'] === '030301' || $opcion['id'] === '030302') {
                $tipo = 'almacen';
            } elseif ($opcion['id'] === '0306' || strcasecmp($opcion['ruta'], 'Almacen/Kardex') === 0) {
                $tipo = 'kardex';
            } elseif ($opcion['id'] === '0901') {
                $tipo = 'series';
            } elseif ($opcion['id'] === '0801') {
                $tipo = 'reportes';
            } elseif (strcasecmp($opcion['ruta'], 'Restaurante/TomaPedidos') === 0) {
                $tipo = 'pedidos';
            } elseif (opcionDeVenta($conexion, $opcion['id']) !== null) {
                $tipo = 'ventas';
            } elseif (opcionDeCompra($conexion, $opcion['id']) !== null) {
                $tipo = 'compras';
            }

            return respuestaOk([
                'tipo' => $tipo,
                'id' => $opcion['id'],
                'nombre' => $opcion['nombre'],
                'ruta' => $opcion['ruta'],
                'tipoDoc' => $tipoDoc,
            ]);
        });
    }
}
