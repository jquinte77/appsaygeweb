<?php

class VentasControlador
{
    public static function listar(array $consulta, array $sede): array
    {
        return conBase(function ($conexion) use ($consulta, $sede): array {
            $menu = opcionDeVenta($conexion, (string) ($consulta['opcion'] ?? ''));
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $filtros = filtrosDeVenta($consulta);
            $listado = listarVentas($conexion, (int) ($consulta['pagina'] ?? 1), $filtros, (int) $menu['tipo'], (int) $sede['id']);

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
                'filtros' => $listado['filtros'],
            ]);
        });
    }

    public static function prepararNuevoCompra(string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($opcion, $sede): array {
            $menu = opcionDeCompra($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de compra.', 404);
            }

            $series = seriesDeDocumento($conexion, (int) $sede['id'], (int) $menu['clase'], (int) $menu['tipo']);
            $errores = $series === [] ? ['No hay una serie configurada para este documento.'] : [];

            return respuestaOk([
                'datos' => [
                    'serie' => $series[0]['serie'] ?? '',
                    'fecha' => (new DateTime('today'))->format('d/m/Y'),
                ],
                'errores' => $errores,
                'series' => $series,
                'condiciones' => condicionesDeDocumento($conexion),
                'operaciones' => tiposDeOperacion($conexion),
                'clase' => (int) $menu['clase'],
                'tipo' => (int) $menu['tipo'],
                'sucursalId' => (int) $sede['id'],
            ]);
        });
    }

    public static function prepararNuevo(string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }

            $series = seriesDeDocumento($conexion, (int) $sede['id'], (int) $menu['clase'], (int) $menu['tipo']);
            $errores = $series === [] ? ['No hay una serie configurada para este documento.'] : [];

            return respuestaOk([
                'datos' => [
                    'serie' => $series[0]['serie'] ?? '',
                    'fecha' => (new DateTime('today'))->format('d/m/Y'),
                ],
                'errores' => $errores,
                'series' => $series,
                'condiciones' => condicionesDeDocumento($conexion),
                'operaciones' => tiposDeOperacion($conexion),
                'clase' => (int) $menu['clase'],
                'tipo' => (int) $menu['tipo'],
                'sucursalId' => (int) $sede['id'],
            ]);
        });
    }

    public static function consultarCliente(string $numero): array
    {
        $numero = preg_replace('/\D/', '', $numero) ?? '';
        if (!preg_match('/^\d{11}$/', $numero)) {
            return respuestaError('El RUC debe tener 11 digitos.', 422);
        }

        return conBase(function ($conexion) use ($numero): array {
            $cliente = buscarClientePorDocumento($conexion, $numero);
            if ($cliente === null) {
                return respuestaError('No se pudo consultar el cliente.', 503);
            }
            $opcionCliente = opcionDeFichaCliente($conexion);

            return respuestaOk([
                'encontrado' => $cliente['encontrado'],
                'cliente' => $cliente['cliente'],
                'ficha' => $opcionCliente,
            ]);
        });
    }

    public static function obtener(string $id, string $opcion, array $sede, bool $soloVer): array
    {
        return conBase(function ($conexion) use ($id, $opcion, $sede, $soloVer): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $documento = buscarVenta($conexion, $id, codigoDeTipoVenta((int) $menu['tipo']), (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el documento.', 404);
            }
            $editable = ventaEditable((int) $documento['siTipEst']);

            return respuestaOk([
                'id' => trim((string) $documento['vCodDV']),
                'modo' => !$soloVer && $editable ? 'editar' : 'ver',
                'editable' => $editable,
                'datos' => self::cabeceraDeDocumento($documento),
                'lineas' => $documento['lineas'],
            ]);
        });
    }

    public static function buscarProductos(string $texto, array $sede): array
    {
        return conBase(function ($conexion) use ($texto, $sede): array {
            $busqueda = buscarProductosDeDocumento($conexion, $texto, (int) ($sede['id'] ?? 0));
            if (!($busqueda['ok'] ?? false)) {
                return respuestaError($busqueda['mensaje'] ?? 'No se pudo buscar los productos.', 500);
            }

            return respuestaOk(['productos' => $busqueda['productos']]);
        });
    }

    public static function unidades(int $articulo, array $sede): array
    {
        return conBase(function ($conexion) use ($articulo, $sede): array {
            return respuestaOk(['unidades' => unidadesDeArticulo($conexion, $articulo, (int) $sede['id'])]);
        });
    }

    public static function cambiarUnidad(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $cambiada = cambiarUnidadDeVenta(
                $conexion,
                (string) ($entrada['id'] ?? ''),
                (string) ($entrada['linea'] ?? ''),
                (int) ($entrada['unidad'] ?? 0),
                codigoDeTipoVenta((int) $menu['tipo']),
                (int) $sede['id']
            );
            if ($cambiada === null) {
                return respuestaError('No se pudo cambiar la unidad de esta linea.', 422);
            }

            return respuestaOk($cambiada);
        });
    }

    public static function cambiarImporte(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $cambiado = cambiarImporteDeVenta(
                $conexion,
                (string) ($entrada['id'] ?? ''),
                (string) ($entrada['linea'] ?? ''),
                (string) ($entrada['campo'] ?? ''),
                (string) ($entrada['valor'] ?? ''),
                codigoDeTipoVenta((int) $menu['tipo']),
                (int) $sede['id']
            );
            if ($cambiado === null) {
                return respuestaError('No se pudo cambiar el valor de esta linea.', 422);
            }

            return respuestaOk($cambiado);
        });
    }

    public static function cambiarTexto(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $texto = cambiarTextoDeVenta(
                $conexion,
                (string) ($entrada['id'] ?? ''),
                (string) ($entrada['linea'] ?? ''),
                (string) ($entrada['campo'] ?? ''),
                (string) ($entrada['valor'] ?? ''),
                codigoDeTipoVenta((int) $menu['tipo']),
                (int) $sede['id']
            );
            if ($texto === null) {
                return respuestaError('No se pudo guardar el texto de esta linea.', 422);
            }

            return respuestaOk([
                'texto' => $texto,
                'visible' => trim(preg_replace('/\s+/u', ' ', $texto) ?? ''),
            ]);
        });
    }

    public static function imprimir(string $id, string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($id, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $documento = buscarVenta($conexion, $id, codigoDeTipoVenta((int) $menu['tipo']), (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el documento.', 404);
            }
            $empresa = datosDeEmpresaPdf($conexion);
            $documento['titulo'] = (string) $menu['nombre'];
            $documento['numeroTexto'] = textoDeNumeroVenta($documento['vSerie'] ?? '', $documento['vNumDoc'] ?? '');
            $documento['fechaTexto'] = textoDeFechaAlmacen($documento['sdFecDoc'] ?? '');
            $documento['razon'] = $empresa['razon'];
            $documento['ruc'] = $empresa['ruc'];
            $documento['sede'] = $empresa['sede'];

            return [
                'tipo' => 'pdf',
                'nombre' => nombreDePdfDeVenta($documento),
                'contenido' => pdfDeVenta($documento),
            ];
        });
    }

    private static function filaDeListado(array $fila): array
    {
        return [
            'id' => trim((string) ($fila['vCodDV'] ?? '')),
            'estado' => trim((string) ($fila['estado'] ?? '')),
            'editable' => ventaEditable((int) ($fila['siTipEst'] ?? 0)),
            'numero' => textoDeNumeroVenta($fila['vSerie'] ?? '', $fila['vNumDoc'] ?? ''),
            'fecha' => textoDeFechaAlmacen($fila['sdFecDoc'] ?? ''),
            'cliente' => trim((string) ($fila['vClient'] ?? '')),
            'saldo' => textoDeTotalAlmacen($fila['nSaldos'] ?? null),
            'total' => textoDeTotalAlmacen($fila['nTotal'] ?? null),
        ];
    }

    private static function cabeceraDeDocumento(array $documento): array
    {
        return [
            'numero' => textoDeNumeroVenta($documento['vSerie'] ?? '', $documento['vNumDoc'] ?? ''),
            'fecha' => textoDeFechaAlmacen($documento['sdFecDoc'] ?? ''),
            'cliente' => trim((string) ($documento['vClient'] ?? '')),
            'direccion' => trim((string) ($documento['vDirecc'] ?? '')),
            'estado' => trim((string) ($documento['estado'] ?? '')),
            'gravado' => textoDeTotalAlmacen($documento['nGravado'] ?? null),
            'igv' => textoDeTotalAlmacen($documento['nValIGV'] ?? null),
            'total' => textoDeTotalAlmacen($documento['nTotal'] ?? null),
            'moneda' => trim((string) ($documento['moneda'] ?? '')),
            'tipoIgv' => trim((string) ($documento['tipoIgv'] ?? '')),
        ];
    }
}
