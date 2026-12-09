<?php

class SucursalesControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            $empresa = self::empresa($conexion, $consulta);
            if ($empresa === null) {
                return respuestaError('No se encontro la empresa.', 404);
            }
            $listado = listarSucursales($conexion, $empresa['id'], (int) ($consulta['pagina'] ?? 1));

            return respuestaOk([
                'empresa' => $empresa,
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
            ]);
        });
    }

    public static function obtener(int $empresaId, int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($empresaId, $id, $opcionId): array {
            if (opcionDeEmpresa($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $empresa = buscarEmpresa($conexion, $empresaId);
            if ($empresa === null) {
                return respuestaError('No se encontro la empresa.', 404);
            }
            $sucursal = buscarSucursal($conexion, $empresaId, $id);
            if ($sucursal === null) {
                return respuestaError('No se encontro la sucursal.', 404);
            }

            return respuestaOk([
                'id' => $sucursal['id'],
                'empresa' => self::resumenEmpresa($empresa),
                'datos' => $sucursal['datos'],
            ]);
        });
    }

    public static function preparar(int $empresaId, string $opcionId): array
    {
        return conBase(function ($conexion) use ($empresaId, $opcionId): array {
            if (opcionDeEmpresa($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $empresa = buscarEmpresa($conexion, $empresaId);
            if ($empresa === null) {
                return respuestaError('No se encontro la empresa.', 404);
            }
            $datos = datosDeSucursal([
                'persona' => (string) personaInicialDeSucursal($conexion, $empresaId),
                'igv_incluido' => '1',
            ], true);

            return respuestaOk([
                'empresa' => self::resumenEmpresa($empresa),
                'datos' => $datos,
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

        $esNuevo = $id < 0;
        $datos = datosDeSucursal($entrada, $esNuevo);
        $errores = validarSucursal($datos);
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $id, $entrada, $esNuevo, $usuario): array {
            if (opcionDeEmpresa($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $empresaId = (int) ($entrada['empresa'] ?? -1);
            if (buscarEmpresa($conexion, $empresaId) === null) {
                return respuestaError('No se encontro la empresa.', 404);
            }
            $nombre = recortarTexto($usuario['usuario'] ?? '', 50);
            $guardado = $esNuevo
                ? crearSucursal($conexion, $empresaId, $datos, $nombre)
                : modificarSucursal($conexion, $empresaId, $id, $datos, $nombre);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'empresa' => $empresaId,
                'mensaje' => 'Se ' . $verbo . ' la sucursal ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function empresa($conexion, array $consulta): ?array
    {
        if (opcionDeEmpresa($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
            return null;
        }
        if (!isset($consulta['empresa']) || $consulta['empresa'] === '') {
            return null;
        }
        $empresa = buscarEmpresa($conexion, (int) $consulta['empresa']);

        return $empresa === null ? null : self::resumenEmpresa($empresa);
    }

    private static function resumenEmpresa(array $empresa): array
    {
        return [
            'id' => $empresa['id'],
            'razon' => $empresa['datos']['razon'],
        ];
    }

    private static function filaDeListado(array $fila): array
    {
        return [
            'id' => (int) $fila['siCodSuc'],
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'direccion' => trim((string) ($fila['vDirecc'] ?? '')),
            'distrito' => trim((string) ($fila['vDistrito'] ?? '')),
            'igv' => number_format((float) ($fila['nIGV'] ?? 0), 3, '.', ''),
            'activo' => (int) ($fila['Activo'] ?? 0) === 1,
        ];
    }
}
