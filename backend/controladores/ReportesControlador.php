<?php

class ReportesControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeReporte($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los reportes.', 404);
            }
            $filtros = filtrosDeReportes($consulta);
            $listado = listarReportes($conexion, (int) ($consulta['pagina'] ?? 1), $filtros);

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

    public static function ejecutar(array $entrada): array
    {
        return conBase(function ($conexion) use ($entrada): array {
            if (opcionDeReporte($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los reportes.', 404);
            }
            if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
                return respuestaError('La sesion del formulario vencio. Vuelve a abrir el reporte.', 403);
            }
            $resultado = ejecutarReporte($conexion, (int) ($entrada['id'] ?? 0), $entrada);
            if ($resultado === null) {
                return respuestaError('No se encontro el reporte.', 404);
            }

            return respuestaOk($resultado);
        });
    }

    public static function pdf(array $entrada): array
    {
        return conBase(function ($conexion) use ($entrada): array {
            if (opcionDeReporte($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los reportes.', 404);
            }
            if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
                return respuestaError('La sesion del formulario vencio. Vuelve a abrir el reporte.', 403);
            }
            $resultado = ejecutarReporte($conexion, (int) ($entrada['id'] ?? 0), $entrada);
            if ($resultado === null) {
                return respuestaError('No se encontro el reporte.', 404);
            }
            if (!($resultado['ok'] ?? false)) {
                return respuestaError($resultado['mensaje'] !== '' ? $resultado['mensaje'] : 'No se pudo ejecutar el reporte.', 422);
            }
            $empresa = datosDeEmpresaPdf($conexion);
            $resultado['razon'] = $empresa['razon'];
            $resultado['ruc'] = $empresa['ruc'];
            $resultado['sede'] = $empresa['sede'];

            return [
                'tipo' => 'pdf',
                'nombre' => nombreDePdfDeReporte($resultado['nombre']),
                'contenido' => pdfDeReporte($resultado),
            ];
        });
    }

    public static function parametros(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeReporte($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a los reportes.', 404);
            }
            $parametros = parametrosDeReporte($conexion, (int) ($consulta['id'] ?? 0));
            if ($parametros === null) {
                return respuestaError('No se encontro el reporte.', 404);
            }

            return respuestaOk(['parametros' => $parametros]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        return [
            'id' => (int) $fila['iCodRpt'],
            'idopcion' => trim((string) ($fila['IDOpcion'] ?? '')),
            'nombre' => trim((string) ($fila['vNombre'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'procedimiento' => trim((string) ($fila['vStore'] ?? '')),
        ];
    }
}
