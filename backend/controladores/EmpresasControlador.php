<?php

class EmpresasControlador
{
    public static function consultarRuc(string $numero): array
    {
        $numero = preg_replace('/\s+/', '', $numero) ?? '';
        $consulta = consultarRucPublico($numero);
        if (!($consulta['ok'] ?? false)) {
            return respuestaError((string) ($consulta['mensaje'] ?? 'No se pudo consultar el RUC.'), 422);
        }

        unset($consulta['ok']);

        return respuestaOk($consulta);
    }

    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeEmpresa($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $listado = listarEmpresas($conexion, (int) ($consulta['pagina'] ?? 1));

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
            if (opcionDeEmpresa($conexion, $opcionId) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $empresa = buscarEmpresa($conexion, $id);
            if ($empresa === null) {
                return respuestaError('No se encontro la empresa.', 404);
            }

            return respuestaOk($empresa);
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
        $datos = datosDeEmpresa($entrada, $esNuevo);
        $errores = validarEmpresa($datos);
        $logo = logoDesdeArchivo(
            isset($_FILES['logo']) && is_array($_FILES['logo']) ? $_FILES['logo'] : null,
            isset($entrada['quitar_logo'])
        );
        if (!$logo['ok']) {
            $errores[] = (string) $logo['mensaje'];
        }
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $id, $entrada, $esNuevo, $logo): array {
            if (opcionDeEmpresa($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a empresas.', 404);
            }
            $guardado = $esNuevo
                ? crearEmpresa($conexion, $datos)
                : modificarEmpresa($conexion, $id, $datos);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }
            if ($logo['accion'] === 'guardar') {
                guardarLogoEmpresa((int) $guardado['id'], (string) $logo['jpeg']);
            } elseif ($logo['accion'] === 'quitar') {
                quitarLogoEmpresa((int) $guardado['id']);
            }

            $verbo = $esNuevo ? 'registro' : 'actualizo';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' la empresa ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['Activo'] === true || $fila['Activo'] === 1 || $fila['Activo'] === '1';

        return [
            'id' => (int) $fila['iCodEmp'],
            'ruc' => trim((string) ($fila['vRuc'] ?? '')),
            'razon' => trim((string) ($fila['vRazonSocial'] ?? '')),
            'comercial' => trim((string) ($fila['vNombreComercial'] ?? '')),
            'direccion' => trim((string) ($fila['vDireccion'] ?? '')),
            'activo' => $activo,
        ];
    }
}
