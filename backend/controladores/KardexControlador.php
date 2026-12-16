<?php

class KardexControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeKardex($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al kardex.', 404);
            }
            $sede = sedeActual();
            $filtros = filtrosDeProductosKardex($consulta);
            $listado = listarProductosKardex($conexion, $filtros, (int) ($sede['id'] ?? 0));
            if (!$listado['ok']) {
                return respuestaError($listado['mensaje'], 500);
            }

            return respuestaOk([
                'filas' => $listado['filas'],
                'total' => count($listado['filas']),
                'filtros' => $filtros,
            ]);
        });
    }

    public static function ver(int $id, string $codigo, array $consulta): array
    {
        return conBase(function ($conexion) use ($id, $codigo, $consulta): array {
            if (opcionDeKardex($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al kardex.', 404);
            }
            $sede = sedeActual();
            $filtros = filtrosDeProductosKardex($consulta);
            $producto = buscarProductoKardex($conexion, $id, $codigo, (int) ($sede['id'] ?? 0), $filtros);
            if (!$producto['ok']) {
                return respuestaError($producto['mensaje'], 404);
            }

            return respuestaOk([
                'producto' => $producto['producto'],
                'filtros' => $filtros,
            ]);
        });
    }

    public static function kardex(int $id, string $codigo, array $consulta): array
    {
        return conBase(function ($conexion) use ($id, $codigo, $consulta): array {
            if (opcionDeKardex($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al kardex.', 404);
            }
            $sede = sedeActual();
            $sucursal = (int) ($sede['id'] ?? 0);
            $filtros = filtrosDeProductosKardex($consulta);
            $producto = buscarProductoKardex($conexion, $id, $codigo, $sucursal, $filtros);
            if (!$producto['ok']) {
                return respuestaError($producto['mensaje'], 404);
            }
            $movimientos = movimientosKardex($conexion, $id, $sucursal, $filtros);
            if (!$movimientos['ok']) {
                return respuestaError($movimientos['mensaje'], 500);
            }

            return respuestaOk([
                'producto' => $producto['producto'],
                'filas' => $movimientos['filas'],
                'total' => count($movimientos['filas']),
                'filtros' => $filtros,
            ]);
        });
    }

    public static function stockSedes(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            if (opcionDeKardex($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde al kardex.', 404);
            }
            if ($id < 0) {
                return respuestaError('No se encontro el producto.', 404);
            }
            $sede = sedeActual();
            $stock = stockOtrasSedes($conexion, $id, (int) ($sede['id'] ?? 0));
            if (!$stock['ok']) {
                return respuestaError($stock['mensaje'], 500);
            }

            return respuestaOk([
                'filas' => $stock['filas'],
                'total' => count($stock['filas']),
            ]);
        });
    }

    public static function stock(int $id, string $codigo, array $consulta): array
    {
        return conBase(function ($conexion) use ($id, $codigo, $consulta): array {
            if (opcionDeKardex($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al kardex.', 404);
            }
            $sede = sedeActual();
            $sucursal = (int) ($sede['id'] ?? 0);
            $filtros = filtrosDeProductosKardex($consulta);
            $producto = buscarProductoKardex($conexion, $id, $codigo, $sucursal, $filtros);
            if (!$producto['ok']) {
                return respuestaError($producto['mensaje'], 404);
            }
            $stock = stockOtrasSedes($conexion, $id, $sucursal);
            if (!$stock['ok']) {
                return respuestaError($stock['mensaje'], 500);
            }

            return respuestaOk([
                'producto' => $producto['producto'],
                'filas' => $stock['filas'],
                'total' => count($stock['filas']),
                'filtros' => $filtros,
            ]);
        });
    }
}
