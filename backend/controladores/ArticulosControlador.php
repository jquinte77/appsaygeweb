<?php

class ArticulosControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeArticulo($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los articulos.', 404);
            }
            $filtros = filtrosDeArticulos($consulta);
            $sede = sedeActual();
            $listado = listarArticulos($conexion, (int) ($consulta['pagina'] ?? 1), $filtros, (int) ($sede['id'] ?? 0));

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
                'filtros' => $listado['filtros'],
                'catalogo' => catalogoDeArticulos($conexion),
            ]);
        });
    }

    public static function obtener(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            if (opcionDeArticulo($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a los articulos.', 404);
            }
            $sede = sedeActual();
            $articulo = buscarArticulo($conexion, $id, (int) ($sede['id'] ?? 0));
            if ($articulo === null) {
                return respuestaError('No se encontro el articulo.', 404);
            }

            return respuestaOk([
                'id' => $articulo['id'],
                'datos' => $articulo['datos'],
                'catalogo' => catalogoDeArticulos($conexion),
            ]);
        });
    }

    public static function preparar(string $opcionId): array
    {
        return conBase(function ($conexion) use ($opcionId): array {
            if (opcionDeArticulo($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a los articulos.', 404);
            }
            $catalogo = catalogoDeArticulos($conexion);
            $nivel2 = (string) ($catalogo['niveles2'][0]['id'] ?? '');
            $nivel1 = '';
            foreach ($catalogo['niveles1'] as $item) {
                if ($nivel2 === '' || (string) $item['padre'] === $nivel2) {
                    $nivel1 = (string) $item['id'];
                    break;
                }
            }
            $sede = sedeActual();
            $datos = datosDeArticulo([
                'nivel2' => $nivel2,
                'nivel1' => $nivel1,
                'sucursal' => (string) (int) ($sede['id'] ?? 0),
                'activo' => '1',
            ], true);

            return respuestaOk([
                'datos' => $datos,
                'catalogo' => $catalogo,
            ]);
        });
    }

    public static function crear(array $entrada, array $usuario): array
    {
        return self::guardar($entrada, -1, $usuario);
    }

    public static function actualizar(int $id, array $entrada, array $usuario): array
    {
        return self::guardar($entrada, $id, $usuario);
    }

    private static function guardar(array $entrada, int $id, array $usuario): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        $esNuevo = $id < 1;
        $datos = datosDeArticulo($entrada, $esNuevo);
        $sede = sedeActual();
        $datos['sedePrecio'] = (int) ($sede['id'] ?? 0);
        if ($esNuevo) {
            $datos['sucursal'] = (string) $datos['sedePrecio'];
        } else {
            $previo = conBase(function ($conexion) use ($id): array {
                $articulo = buscarArticulo($conexion, $id);

                return $articulo === null
                    ? respuestaError('No se encontro el articulo.', 404)
                    : respuestaOk(['sucursal' => $articulo['datos']['sucursal']]);
            });
            if (!($previo['cuerpo']['ok'] ?? false)) {
                return $previo;
            }
            $datos['sucursal'] = (string) $previo['cuerpo']['sucursal'];
        }
        $errores = validarArticulo($datos);
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $id, $entrada, $esNuevo, $usuario): array {
            if (opcionDeArticulo($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los articulos.', 404);
            }
            $nombre = (string) ($usuario['usuario'] ?? '');
            $guardado = $esNuevo
                ? crearArticulo($conexion, $datos, $nombre)
                : modificarArticulo($conexion, $id, $datos, $nombre);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' el articulo ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['Activo'] === true || $fila['Activo'] === 1 || $fila['Activo'] === '1';

        return [
            'id' => (int) $fila['iCodArt'],
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'unidad' => trim((string) ($fila['unidad'] ?? '')),
            'stock' => textoDeStock($fila['stock'] ?? null),
            'precio' => textoDePrecio($fila['precio'] ?? '0'),
            'activo' => $activo,
        ];
    }
}
