<?php

class Nivel1Controlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeNivel1($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 1.', 404);
            }
            $listado = listarNivel1($conexion, (int) ($consulta['pagina'] ?? 1));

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
            if (opcionDeNivel1($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 1.', 404);
            }
            $nivel = buscarNivel1($conexion, $id);
            if ($nivel === null) {
                return respuestaError('No se encontro el nivel 1.', 404);
            }

            return respuestaOk([
                'id' => $nivel['id'],
                'datos' => $nivel['datos'],
                'catalogo' => catalogoDeNivel1($conexion),
            ]);
        });
    }

    public static function preparar(string $opcionId): array
    {
        return conBase(function ($conexion) use ($opcionId): array {
            if (opcionDeNivel1($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 1.', 404);
            }
            $catalogo = catalogoDeNivel1($conexion);
            $datos = datosDeNivel1([
                'nivel' => (string) ($catalogo['niveles'][0]['id'] ?? ''),
                'sucursal' => (string) ($catalogo['sucursales'][0]['id'] ?? ''),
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
        $datos = datosDeNivel1($entrada, $esNuevo);
        $errores = validarNivel1($datos);
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $id, $entrada, $esNuevo): array {
            if (opcionDeNivel1($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde al nivel 1.', 404);
            }
            $guardado = $esNuevo
                ? crearNivel1($conexion, $datos)
                : modificarNivel1($conexion, $id, $datos);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' el nivel 1 ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['Activo'] === true || $fila['Activo'] === 1 || $fila['Activo'] === '1';

        return [
            'id' => (int) $fila['iCodMa4'],
            'nivel' => trim((string) ($fila['nivel'] ?? '')),
            'sucursal' => trim((string) ($fila['sucursal'] ?? '')),
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'valor' => number_format((float) ($fila['nValor1'] ?? 0), 5, '.', ''),
            'activo' => $activo,
        ];
    }
}
