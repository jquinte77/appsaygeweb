<?php

class Nivel2Controlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeNivel2($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 2.', 404);
            }
            $listado = listarNivel2($conexion, (int) ($consulta['pagina'] ?? 1));

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
            ]);
        });
    }

    public static function obtener(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            if (opcionDeNivel2($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 2.', 404);
            }
            $nivel = buscarNivel2($conexion, $id);
            if ($nivel === null) {
                return respuestaError('No se encontro el nivel 2.', 404);
            }

            return respuestaOk([
                'id' => $nivel['id'],
                'datos' => $nivel['datos'],
                'catalogo' => catalogoDeNivel2($conexion),
            ]);
        });
    }

    public static function preparar(string $opcionId): array
    {
        return conBase(function ($conexion) use ($opcionId): array {
            if (opcionDeNivel2($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 2.', 404);
            }
            $catalogo = catalogoDeNivel2($conexion);
            $datos = datosDeNivel2([
                'nivel1' => (string) ($catalogo['nivel1'][0]['id'] ?? ''),
                'sucursal' => (string) ($catalogo['sucursales'][0]['id'] ?? ''),
                'reporte' => '1',
            ], true);

            return respuestaOk([
                'datos' => $datos,
                'catalogo' => $catalogo,
            ]);
        });
    }

    public static function crear(array $entrada): array
    {
        return self::guardar($entrada, -1);
    }

    public static function actualizar(int $id, array $entrada): array
    {
        return self::guardar($entrada, $id);
    }

    private static function guardar(array $entrada, int $id): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        $esNuevo = $id < 0;
        $datos = datosDeNivel2($entrada, $esNuevo);
        $errores = validarNivel2($datos);
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $id, $entrada, $esNuevo): array {
            if (opcionDeNivel2($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 2.', 404);
            }
            $guardado = $esNuevo
                ? crearNivel2($conexion, $datos)
                : modificarNivel2($conexion, $id, $datos);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' el nivel 2 ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['Activo'] === true || $fila['Activo'] === 1 || $fila['Activo'] === '1';

        return [
            'id' => (int) $fila['iCodMa3'],
            'reporte' => (int) ($fila['Reporte'] ?? 0) === 1,
            'nivel1' => trim((string) ($fila['nivel1'] ?? '')),
            'sucursal' => trim((string) ($fila['sucursal'] ?? '')),
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'valor' => number_format((float) ($fila['nValor1'] ?? 0), 5, '.', ''),
            'activo' => $activo,
        ];
    }
}
