<?php

class SeriesControlador
{
    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeSerie($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a las series.', 404);
            }
            $sede = sedeActual();
            $filtros = filtrosDeSeries($consulta);
            $listado = listarSeries($conexion, (int) ($sede['empresa'] ?? 0), (int) ($sede['id'] ?? 0), (int) ($consulta['pagina'] ?? 1), $filtros);
            if ($listado === null) {
                return respuestaError('No se pudo cargar las series.', 500);
            }

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
                'filtros' => $listado['filtros'],
                'catalogo' => $listado['catalogo'],
            ]);
        });
    }

    private static function filaDeListado(array $fila): array
    {
        $clases = clasesDeSerie();
        $clase = (int) $fila['siClsDoc'];
        $tipo = trim((string) ($fila['tipoNombre'] ?? ''));
        $abrev = trim((string) ($fila['tipoAbrev'] ?? ''));

        return [
            'sucursal' => trim((string) ($fila['sucursal'] ?? '')),
            'clase' => $clases[$clase]['nombre'] ?? (string) $clase,
            'claseId' => $clase,
            'tipo' => $tipo !== '' ? $tipo : (string) (int) $fila['siTipDoc'],
            'abrev' => $abrev,
            'tipoId' => (int) $fila['siTipDoc'],
            'serie' => trim((string) $fila['iSerie']),
            'correlativo' => number_format((int) $fila['iNumDoc'], 0, '.', ','),
            'movimiento' => (int) $fila['siTipMov'],
            'persona' => trim((string) $fila['cPerson']),
            'items' => $fila['siItems'] === null ? '' : (string) (int) $fila['siItems'],
            'visible' => (int) $fila['visible'] === 1,
            'defecto' => (int) $fila['defecto'] === 1,
            'sucursalId' => (int) $fila['siCodSuc'],
        ];
    }

    public static function preparar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeSerie($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a las series.', 404);
            }
            $sede = sedeActual();
            $catalogo = catalogoFormularioSerie($conexion, (int) ($sede['empresa'] ?? 0));
            $datos = ajustarSerieNueva(serieNueva($consulta), $catalogo, (int) ($sede['id'] ?? 0));

            return respuestaOk([
                'datos' => $datos,
                'catalogo' => $catalogo,
            ]);
        });
    }

    public static function obtener(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            if (opcionDeSerie($conexion, (string) ($consulta['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a las series.', 404);
            }
            $datos = self::clave($consulta);
            $serie = buscarSerie($conexion, (int) $datos['sucursal'], (int) $datos['clase'], (int) $datos['tipo'], $datos['serie'], (int) $datos['movimiento']);
            if ($serie === null) {
                return respuestaError('No se encontro la serie.', 404);
            }

            return respuestaOk([
                'datos' => $serie,
                'catalogo' => catalogoFormularioSerie($conexion, (int) (sedeActual()['empresa'] ?? 0)),
            ]);
        });
    }

    public static function crear(array $entrada): array
    {
        return self::guardar($entrada, true);
    }

    public static function actualizar(array $entrada): array
    {
        return self::guardar($entrada, false);
    }

    private static function guardar(array $entrada, bool $esNuevo): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        return conBase(function ($conexion) use ($entrada, $esNuevo): array {
            if (opcionDeSerie($conexion, (string) ($entrada['opcion'] ?? '')) === null) {
                return respuestaError('Esta opcion no corresponde a las series.', 404);
            }
            $catalogo = catalogoFormularioSerie($conexion, (int) (sedeActual()['empresa'] ?? 0));
            $datos = datosDeSerie($entrada, false);
            if (!$esNuevo) {
                $clave = self::clave($entrada);
                $datos['sucursal'] = $clave['sucursal'];
                $datos['clase'] = $clave['clase'];
                $datos['tipo'] = $clave['tipo'];
                $datos['serie'] = $clave['serie'];
                $datos['movimiento'] = $clave['movimiento'];
            }
            $nombres = nombresDeTipoSerie($conexion);
            $errores = validarSerie($datos, $nombres, $catalogo['sucursales']);
            if ($errores !== []) {
                return [
                    'codigo' => 422,
                    'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos, 'catalogo' => $catalogo],
                ];
            }
            $guardado = $esNuevo ? crearSerie($conexion, $datos) : modificarSerie($conexion, $datos);
            if (!$guardado['ok']) {
                return [
                    'codigo' => 400,
                    'cuerpo' => ['ok' => false, 'errores' => [$guardado['mensaje']], 'datos' => $datos, 'catalogo' => $catalogo],
                ];
            }

            return respuestaOk([
                'mensaje' => 'Se ' . ($esNuevo ? 'registro' : 'actualizo') . ' la serie ' . $guardado['serie'] . '.',
                'regreso' => urlListadoSeries((string) $entrada['opcion'], 1, [
                    'sucursal' => $datos['sucursal'],
                    'clase' => $datos['clase'],
                    'tipo' => $datos['tipo'],
                ]),
            ]);
        });
    }

    private static function clave(array $entrada): array
    {
        return [
            'sucursal' => trim((string) ($entrada['sucursal'] ?? '')),
            'clase' => trim((string) ($entrada['clase'] ?? '')),
            'tipo' => trim((string) ($entrada['tipo'] ?? '')),
            'serie' => textoMayusculas($entrada['serie'] ?? '', 5),
            'movimiento' => trim((string) ($entrada['movimiento'] ?? '')),
        ];
    }
}
