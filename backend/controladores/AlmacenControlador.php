<?php

class AlmacenControlador
{
    public static function listar(array $consulta, array $sede): array
    {
        return conBase(function ($conexion) use ($consulta, $sede): array {
            $menu = opcionDeAlmacen($conexion, (string) ($consulta['opcion'] ?? ''));
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $filtros = filtrosDeAlmacen($consulta);
            $listado = listarAlmacen($conexion, (int) ($consulta['pagina'] ?? 1), $filtros, (int) $menu['movimiento'], (int) $sede['id']);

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

    public static function preparar(string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($opcion, $sede): array {
            $menu = opcionDeAlmacen($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $series = seriesDeDocumento($conexion, (int) $sede['id'], (int) $menu['clase'], (int) $menu['tipo']);
            $datos = datosNuevoIngreso();
            if ((int) $menu['movimiento'] < 0) {
                $datos['motivo'] = 'Sal.Alm.';
            }
            foreach ($series as $item) {
                if ($item['defecto']) {
                    $datos['serie'] = $item['serie'];
                    break;
                }
            }
            if ($datos['serie'] === '' && $series !== []) {
                $datos['serie'] = $series[0]['serie'];
            }

            return respuestaOk([
                'datos' => $datos,
                'series' => $series,
                'clase' => (int) $menu['clase'],
                'tipo' => (int) $menu['tipo'],
                'errores' => $series === [] ? ['No hay una serie configurada para este documento.'] : [],
                'tasaIgv' => tasaIgvDeSede($conexion, $sede),
            ]);
        });
    }

    public static function buscarArticulos(array $consulta, array $sede): array
    {
        $respuesta = conBase(function ($conexion) use ($consulta, $sede): array {
            if (opcionDeAlmacen($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }

            return respuestaOk([
                'articulos' => buscarArticulosDeIngreso($conexion, (string) ($consulta['q'] ?? ''), (int) $sede['id']),
            ]);
        });

        return $respuesta['cuerpo']['articulos'] ?? [];
    }

    public static function crear(array $entrada, array $usuario, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }
        $datos = datosDeIngreso($entrada);

        return conBase(function ($conexion) use ($datos, $usuario, $sede, $entrada): array {
            $menu = opcionDeAlmacen($conexion, (string) ($entrada['opcion'] ?? ''));
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $series = seriesDeDocumento($conexion, (int) $sede['id'], (int) $menu['clase'], (int) $menu['tipo']);
            $guardado = crearIngreso($conexion, $datos, $usuario, $sede, $menu);
            if (!($guardado['ok'] ?? false)) {
                return respuestaOk([
                    'ok' => false,
                    'mensaje' => $guardado['errores'][0] ?? ('No se pudo guardar el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.'),
                    'errores' => $guardado['errores'] ?? ['No se pudo guardar el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.'],
                    'datos' => $datos,
                    'series' => $series,
                    'clase' => (int) $menu['clase'],
                    'tipo' => (int) $menu['tipo'],
                ], 422);
            }

            return respuestaOk($guardado);
        });
    }

    public static function obtener(int $id, string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($id, $opcion, $sede): array {
            $menu = opcionDeAlmacen($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $documento = buscarIngreso($conexion, $id, (int) $menu['tipo'], (int) $menu['movimiento'], (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.', 404);
            }
            $series = seriesDeDocumento($conexion, (int) $documento['sucursal'], (int) $menu['clase'], (int) $menu['tipo']);
            $presente = false;
            foreach ($series as $item) {
                if ($item['serie'] === $documento['serie']) {
                    $presente = true;
                    break;
                }
            }
            if (!$presente && $documento['serie'] !== '') {
                array_unshift($series, [
                    'serie' => $documento['serie'],
                    'correlativo' => (int) $documento['numero'],
                    'movimiento' => 0,
                    'defecto' => false,
                ]);
            }

            return respuestaOk([
                'id' => (int) $documento['id'],
                'datos' => [
                    'fecha' => $documento['fecha'],
                    'serie' => $documento['serie'],
                    'numero' => (int) $documento['numero'],
                    'motivo' => $documento['motivo'],
                    'lineas' => $documento['lineas'],
                ],
                'series' => $series,
                'clase' => (int) $menu['clase'],
                'tipo' => (int) $menu['tipo'],
                'sucursalId' => (int) $documento['sucursal'],
                'errores' => [],
            ]);
        });
    }

    public static function imprimir(int $id, string $opcion): array
    {
        return conBase(function ($conexion) use ($id, $opcion): array {
            $menu = opcionDeAlmacen($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $sede = sedeActual();
            $documento = buscarIngreso($conexion, $id, (int) $menu['tipo'], (int) $menu['movimiento'], (int) ($sede['id'] ?? 0));
            if ($documento === null) {
                return respuestaError('No se encontro el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.', 404);
            }
            $empresa = datosDeEmpresaPdf($conexion);
            $documento['titulo'] = (string) $menu['nombre'];
            $documento['razon'] = $empresa['razon'];
            $documento['ruc'] = $empresa['ruc'];
            $documento['sede'] = $empresa['sede'];

            return [
                'tipo' => 'pdf',
                'nombre' => nombreDePdfDeAlmacen($documento),
                'contenido' => pdfDeAlmacen($documento),
            ];
        });
    }

    public static function actualizar(array $entrada, array $usuario, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }
        $datos = datosDeIngreso($entrada);
        $id = (int) ($entrada['id'] ?? 0);

        return conBase(function ($conexion) use ($datos, $usuario, $entrada, $id, $sede): array {
            $menu = opcionDeAlmacen($conexion, (string) ($entrada['opcion'] ?? ''));
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a este documento de almacen.', 404);
            }
            $documento = buscarIngreso($conexion, $id, (int) $menu['tipo'], (int) $menu['movimiento'], (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.', 404);
            }
            $datos['serie'] = $documento['serie'];
            $datos['numero'] = (int) $documento['numero'];
            $series = seriesDeDocumento($conexion, (int) $documento['sucursal'], (int) $menu['clase'], (int) $menu['tipo']);
            $guardado = modificarIngreso($conexion, $id, $datos, $usuario, (int) $documento['sucursal'], (int) $menu['movimiento']);
            if (!($guardado['ok'] ?? false)) {
                return respuestaOk([
                    'ok' => false,
                    'mensaje' => $guardado['errores'][0] ?? ('No se pudo guardar el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.'),
                    'errores' => $guardado['errores'] ?? ['No se pudo guardar el ' . nombreDeAlmacen((int) $menu['movimiento']) . '.'],
                    'datos' => $datos,
                    'series' => $series,
                    'clase' => (int) $menu['clase'],
                    'tipo' => (int) $menu['tipo'],
                    'sucursalId' => (int) $documento['sucursal'],
                ], 422);
            }

            return respuestaOk($guardado);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['Activo'] === true || $fila['Activo'] === 1 || $fila['Activo'] === '1';

        return [
            'id' => (int) $fila['iCodDoc'],
            'numero' => textoDeNumeroAlmacen($fila['siSerie'] ?? 0, $fila['iNumDoc'] ?? 0),
            'fecha' => textoDeFechaListado($fila['sdFecDoc'] ?? ''),
            'sucursal' => trim((string) ($fila['sucursal'] ?? '')),
            'motivo' => trim((string) ($fila['vMotivo'] ?? '')),
            'total' => textoDeTotalAlmacen($fila['nTotal'] ?? null),
            'activo' => $activo,
        ];
    }
}
