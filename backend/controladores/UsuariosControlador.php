<?php

class UsuariosControlador
{
    public static function listar(array $consulta, int $usuarioId): array
    {
        $esRoot = $usuarioId === 0;

        return conBase(function ($conexion) use ($consulta, $esRoot): array {
            if (opcionDeUsuario($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a usuarios.', 404);
            }
            $listado = listarUsuarios(
                $conexion,
                (int) ($consulta['pagina'] ?? 1),
                filtrosDeUsuarios($consulta),
                40,
                $esRoot
            );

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

    public static function obtener(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            if (opcionDeUsuario($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a usuarios.', 404);
            }
            $usuario = buscarUsuarioPorId($conexion, $id);
            if ($usuario === null) {
                return respuestaError('No se encontro el usuario.', 404);
            }

            return respuestaOk($usuario);
        });
    }

    public static function crear(array $entrada, array $usuario): array
    {
        return self::guardar($entrada, $usuario, -1);
    }

    public static function actualizar(int $id, array $entrada, array $usuario): array
    {
        return self::guardar($entrada, $usuario, $id);
    }

    private static function guardar(array $entrada, array $usuario, int $id): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        $esNuevo = $id < 0;
        $datos = datosDeUsuario($entrada, $esNuevo);
        $errores = validarUsuario($datos, $esNuevo);
        if ($errores !== []) {
            $datos['clave'] = '';

            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $usuario, $id, $entrada, $esNuevo): array {
            if (opcionDeUsuario($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a usuarios.', 404);
            }
            $guardado = $esNuevo
                ? crearUsuario($conexion, $datos, $usuario)
                : modificarUsuario($conexion, $id, $datos, $usuario);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' el usuario ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['bActivo'] === true || $fila['bActivo'] === 1 || $fila['bActivo'] === '1';

        return [
            'id' => (int) $fila['siCodUsu'],
            'usuario' => trim((string) ($fila['vUsuario'] ?? '')),
            'nombre' => trim((string) ($fila['vNombre'] ?? '')),
            'cargo' => trim((string) ($fila['vCargo'] ?? '')),
            'activo' => $activo,
        ];
    }
}
