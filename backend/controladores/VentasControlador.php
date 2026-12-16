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
                'tasaIgv' => tasaIgvDeSede($conexion, $sede),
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
                'tasaIgv' => tasaIgvDeSede($conexion, $sede),
            ]);
        });
    }

    public static function grabar(array $entrada, string $opcion, array $sede, array $usuario): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede, $usuario): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $grabado = grabarDocumentoDeVenta($conexion, $entrada, $menu, $sede, $usuario);
            if (!$grabado['ok']) {
                return respuestaError((string) $grabado['mensaje'], 422);
            }

            return respuestaOk([
                'id' => $grabado['id'],
                'numero' => $grabado['numero'],
                'mensaje' => 'Se grabo el documento ' . $grabado['numero'] . '.',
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

    public static function xml(string $id, string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($id, $opcion, $sede): array {
            $paquete = self::paqueteSunat($conexion, $id, $opcion, $sede);
            if (!($paquete['ok'] ?? false)) {
                return $paquete['respuesta'];
            }

            return [
                'tipo' => 'zip',
                'nombre' => $paquete['nombre'],
                'contenido' => $paquete['contenido'],
            ];
        });
    }

    public static function anular(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $resultado = anularDocumentoDeVenta(
                $conexion,
                (string) ($entrada['id'] ?? ''),
                codigoDeTipoVenta((int) $menu['tipo']),
                (int) $sede['id'],
                (int) ($sede['empresa'] ?? 0),
                (string) ($entrada['motivo'] ?? '')
            );
            if (!$resultado['ok']) {
                return respuestaError((string) $resultado['mensaje'], 422);
            }

            return respuestaOk(['mensaje' => (string) $resultado['mensaje']]);
        });
    }

    public static function estado(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $tipo = codigoDeTipoVenta((int) $menu['tipo']);
            $id = trim((string) ($entrada['id'] ?? ''));
            if ($tipo !== '01' && $tipo !== '03') {
                return respuestaError('Este documento no se consulta en SUNAT.', 422);
            }
            $documento = buscarVenta($conexion, $id, $tipo, (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el documento.', 404);
            }
            if (!cpeEnviadoSunat($conexion, $id, $tipo)) {
                return respuestaError('Este comprobante todavia no se envia a SUNAT.', 422);
            }
            $acceso = accesoFacturacionSunat($conexion, (int) ($sede['empresa'] ?? 0));
            if (!$acceso['ok']) {
                return respuestaError((string) $acceso['mensaje'], 422);
            }
            $consulta = consultarCdrSunat(
                urlBetaFacturaSunat(),
                (string) $acceso['usuario'],
                (string) $acceso['clave'],
                (string) $acceso['ruc'],
                $tipo,
                (string) ($documento['vSerie'] ?? ''),
                (string) ($documento['vNumDoc'] ?? '')
            );
            if (!$consulta['ok']) {
                return respuestaError((string) $consulta['mensaje'], 422);
            }
            if (($consulta['cdr'] ?? '') !== '') {
                $nombre = nombreArchivoSunat((string) $acceso['ruc'], $tipo, (string) $documento['vSerie'], (string) $documento['vNumDoc'], 'zip');
                $guardado = guardarArchivoComprobante('cdr', 'R-' . $nombre, (string) $consulta['cdr']);
                if (!$guardado['ok']) {
                    return respuestaError((string) $guardado['mensaje'], 422);
                }
            }
            $deBaja = trim((string) ($documento['sunatCodigo'] ?? '')) === 'BAJA';
            if (!empty($consulta['baja'])) {
                $marcado = marcarCpeDadoDeBaja($conexion, $id, $tipo, (string) $consulta['mensaje']);
                if (!$marcado['ok']) {
                    return respuestaError((string) $marcado['mensaje'], 422);
                }
                if ((int) ($documento['siTipEst'] ?? 0) === 1) {
                    $anulado = marcarVentaAnulada($conexion, $id, $tipo, (int) $sede['id']);
                    if (!$anulado['ok']) {
                        return respuestaError((string) $anulado['mensaje'], 422);
                    }
                }

                return respuestaOk(['mensaje' => 'SUNAT informa la baja. ' . (string) $consulta['mensaje']]);
            }
            if ($deBaja || ($consulta['cdr'] ?? '') === '') {
                return respuestaOk(['mensaje' => 'SUNAT respondio: ' . (string) $consulta['mensaje'] . ' El estado guardado se mantiene.']);
            }
            [$fecha, $hora] = fechaHoraSunat($documento['sdFecDoc'] ?? '');
            $estado = guardarEstadoCpeSunat(
                $conexion,
                $id,
                $tipo,
                $fecha,
                $hora,
                (string) ($documento['sunatHash'] ?? ''),
                $consulta,
                false
            );
            if (!$estado['ok']) {
                return respuestaError((string) $estado['mensaje'], 422);
            }

            return respuestaOk(['mensaje' => 'Estado actualizado. ' . (string) $consulta['mensaje']]);
        });
    }

    public static function enviar(array $entrada, string $opcion, array $sede): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario vencio. Vuelve a intentarlo.', 403);
        }

        return conBase(function ($conexion) use ($entrada, $opcion, $sede): array {
            $paquete = self::paqueteSunat($conexion, (string) ($entrada['id'] ?? ''), $opcion, $sede);
            if (!($paquete['ok'] ?? false)) {
                return $paquete['respuesta'];
            }
            if (cpeEnviadoSunat($conexion, (string) $paquete['id'], (string) $paquete['tipo'])) {
                return respuestaError('Este comprobante ya fue enviado a SUNAT. Use Estado para consultar la respuesta.', 422);
            }
            $acceso = accesoFacturacionSunat($conexion, (int) ($sede['empresa'] ?? 0));
            if (!$acceso['ok']) {
                return respuestaError((string) $acceso['mensaje'], 422);
            }
            $destino = urlEnvioFacturaSunat($acceso);
            if (!$destino['ok']) {
                return respuestaError((string) $destino['mensaje'], 422);
            }
            $acceso['url'] = (string) $destino['url'];
            $acceso['ambiente'] = (string) $destino['ambiente'];
            $envio = enviarBillSunat(
                (string) $acceso['url'],
                (string) $acceso['usuario'],
                (string) $acceso['clave'],
                (string) $paquete['nombre'],
                (string) $paquete['contenido']
            );
            if (($envio['cdr'] ?? '') !== '') {
                $guardado = guardarArchivoComprobante('cdr', (string) $envio['nombreCdr'], (string) $envio['cdr']);
                if (!$guardado['ok']) {
                    return respuestaError((string) $guardado['mensaje'], 422);
                }
            }
            $estado = guardarEstadoCpeSunat(
                $conexion,
                (string) $paquete['id'],
                (string) $paquete['tipo'],
                (string) $paquete['fecha'],
                (string) $paquete['hora'],
                (string) $paquete['hash'],
                $envio
            );
            if (!$estado['ok']) {
                return respuestaError((string) $estado['mensaje'], 422);
            }
            if (!$envio['ok']) {
                return respuestaError((string) $envio['mensaje'], 422);
            }

            $ambiente = (string) $acceso['ambiente'];
            $donde = $ambiente === 'beta' ? 'SUNAT beta' : ($ambiente === 'ose' ? 'la OSE' : 'SUNAT');

            return respuestaOk([
                'mensaje' => $donde . ' recibio el comprobante. ' . (string) $envio['mensaje'],
                'codigo' => (string) ($envio['codigo'] ?? ''),
            ]);
        });
    }

    private static function paqueteSunat($conexion, string $id, string $opcion, array $sede): array
    {
        $menu = opcionDeVenta($conexion, $opcion);
        if ($menu === null) {
            return ['ok' => false, 'respuesta' => respuestaError('Esta opcion no corresponde a un documento de venta.', 404)];
        }
        $tipo = codigoDeTipoVenta((int) $menu['tipo']);
        if ($tipo !== '01' && $tipo !== '03') {
            return ['ok' => false, 'respuesta' => respuestaError('Este documento no es factura ni boleta electronica.', 422)];
        }
        $datos = datosDeVentaParaSunat($conexion, $id, $tipo, (int) $sede['id'], (int) ($sede['empresa'] ?? 0));
        if ($datos === null) {
            return ['ok' => false, 'respuesta' => respuestaError('No se encontro el documento.', 404)];
        }
        $xml = xmlDeComprobanteSunat($datos);
        if (!$xml['ok']) {
            return ['ok' => false, 'respuesta' => respuestaError((string) $xml['mensaje'], 422)];
        }
        $certificado = certificadoDeEmpresa($conexion, (int) ($sede['empresa'] ?? 0));
        if (!$certificado['ok']) {
            return ['ok' => false, 'respuesta' => respuestaError((string) $certificado['mensaje'], 422)];
        }
        $firmado = firmarXmlConCertificado(
            (string) $xml['xml'],
            (string) $certificado['base64'],
            (string) $certificado['clave'],
            'SIGN-' . (string) $datos['emisor']['ruc']
        );
        if (!$firmado['ok']) {
            return ['ok' => false, 'respuesta' => respuestaError((string) $firmado['mensaje'], 422)];
        }
        $zip = empaquetarXmlFirmado((string) $xml['nombre'], (string) $firmado['xml']);
        if (!$zip['ok']) {
            return ['ok' => false, 'respuesta' => respuestaError((string) $zip['mensaje'], 422)];
        }
        $documento = buscarVenta($conexion, $id, $tipo, (int) $sede['id']);
        if ($documento === null) {
            return ['ok' => false, 'respuesta' => respuestaError('No se encontro el documento para guardar su PDF.', 404)];
        }
        $pdf = self::pdfPreparado($conexion, $documento, $menu);
        $nombrePdf = preg_replace('/\.xml$/i', '.pdf', (string) $xml['nombre']) ?? '';
        foreach ([
            ['xml', (string) $xml['nombre'], (string) $xml['xml']],
            ['firmado', (string) $xml['nombre'], (string) $firmado['xml']],
            ['zip', (string) $zip['nombre'], (string) $zip['contenido']],
            ['pdf', $nombrePdf, $pdf],
        ] as [$carpeta, $nombre, $contenido]) {
            $guardado = guardarArchivoComprobante($carpeta, $nombre, $contenido);
            if (!$guardado['ok']) {
                return ['ok' => false, 'respuesta' => respuestaError((string) $guardado['mensaje'], 422)];
            }
        }

        return [
            'ok' => true,
            'nombre' => (string) $zip['nombre'],
            'contenido' => (string) $zip['contenido'],
            'id' => $id,
            'tipo' => $tipo,
            'fecha' => (string) $datos['fecha'],
            'hora' => (string) $datos['hora'],
            'hash' => substr(textoXmlLocal((string) $firmado['xml'], 'DigestValue'), 0, 50),
        ];
    }

    public static function imprimir(string $id, string $opcion, array $sede): array
    {
        return conBase(function ($conexion) use ($id, $opcion, $sede): array {
            $menu = opcionDeVenta($conexion, $opcion);
            if ($menu === null) {
                return respuestaError('Esta opcion no corresponde a un documento de venta.', 404);
            }
            $tipo = codigoDeTipoVenta((int) $menu['tipo']);
            $documento = buscarVenta($conexion, $id, $tipo, (int) $sede['id']);
            if ($documento === null) {
                return respuestaError('No se encontro el documento.', 404);
            }
            $contenido = self::pdfPreparado($conexion, $documento, $menu);
            if ($tipo === '01' || $tipo === '03') {
                $guardado = guardarArchivoComprobante(
                    'pdf',
                    nombreArchivoSunat((string) $documento['ruc'], $tipo, (string) $documento['vSerie'], (string) $documento['vNumDoc'], 'pdf'),
                    $contenido
                );
                if (!$guardado['ok']) {
                    return respuestaError((string) $guardado['mensaje'], 422);
                }
            }

            return [
                'tipo' => 'pdf',
                'nombre' => nombreDePdfDeVenta($documento),
                'contenido' => $contenido,
            ];
        });
    }

    private static function pdfPreparado($conexion, array &$documento, array $menu): string
    {
        $empresa = datosDeEmpresaPdf($conexion);
        $documento['titulo'] = (string) $menu['nombre'];
        $documento['numeroTexto'] = textoDeNumeroVenta($documento['vSerie'] ?? '', $documento['vNumDoc'] ?? '');
        $documento['fechaTexto'] = textoDeFechaAlmacen($documento['sdFecDoc'] ?? '');
        $documento['razon'] = $empresa['razon'];
        $documento['comercial'] = $empresa['comercial'];
        $documento['ruc'] = $empresa['ruc'];
        $documento['direccion'] = $empresa['direccion'];
        $documento['departamento'] = $empresa['departamento'];
        $documento['provincia'] = $empresa['provincia'];
        $documento['distrito'] = $empresa['distrito'];
        $documento['sede'] = $empresa['sede'];
        $documento['tipoSunat'] = codigoDeTipoVenta((int) $menu['tipo']);
        $documento['hash'] = trim((string) ($documento['sunatHash'] ?? ''));
        $numeroCliente = trim((string) ($documento['vDocIDE'] ?? ''));
        if ($numeroCliente === '') {
            $numeroCliente = trim((string) ($documento['docPersona'] ?? ''));
        }
        $documento['docCliente'] = $numeroCliente;
        $documento['credito'] = (int) ($documento['siCredit'] ?? 0) === 1;
        $logo = jpegDeLogoEmpresa((int) $empresa['id']);
        $documento['logo'] = (string) ($logo['datos'] ?? '');
        $documento['logoAncho'] = (int) ($logo['ancho'] ?? 0);
        $documento['logoAlto'] = (int) ($logo['alto'] ?? 0);

        return pdfDeVenta($documento);
    }

    private static function filaDeListado(array $fila): array
    {
        return [
            'id' => trim((string) ($fila['vCodDV'] ?? '')),
            'estado' => trim((string) ($fila['estado'] ?? '')),
            'editable' => ventaEditable((int) ($fila['siTipEst'] ?? 0)),
            'numero' => textoDeNumeroVenta($fila['vSerie'] ?? '', $fila['vNumDoc'] ?? ''),
            'fecha' => textoDeFechaListado($fila['sdFecDoc'] ?? ''),
            'cliente' => trim((string) ($fila['vClient'] ?? '')),
            'saldo' => textoDeTotalAlmacen($fila['nSaldos'] ?? null),
            'total' => textoDeTotalAlmacen($fila['nTotal'] ?? null),
            'sunat' => resumenEstadoSunat($fila),
            'envio' => self::envioDeFila($fila),
        ];
    }

    private static function envioDeFila(array $fila): ?array
    {
        $documento = trim((string) ($fila['vDocIDE'] ?? ''));
        if ($documento === '') {
            $documento = trim((string) ($fila['docPersona'] ?? ''));
        }

        return envioDeComprobante(
            trim((string) ($fila['vTipDoc'] ?? '')),
            trim((string) ($fila['vSerie'] ?? '')),
            trim((string) ($fila['vNumDoc'] ?? '')),
            $documento,
            trim((string) ($fila['telefono'] ?? ''))
        );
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
            'sunat' => resumenEstadoSunat($documento),
            'anulable' => (int) ($documento['siTipEst'] ?? 0) === 1,
            'bajaMotivo' => trim((string) ($documento['bajaMotivo'] ?? '')),
            'bajaEstado' => trim((string) ($documento['bajaEstado'] ?? '')),
            'envio' => self::envioDeFila($documento),
        ];
    }
}
