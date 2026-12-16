<?php

function filtrosDeProductosKardex(array $entrada): array
{
    $tipo = (string) ($entrada['tipo'] ?? '0');
    if (!in_array($tipo, ['0', '1', '2', '3'], true)) {
        $tipo = '0';
    }
    $estado = (string) ($entrada['estado'] ?? '1');
    if ($estado !== '1' && $estado !== '%') {
        $estado = '1';
    }
    $buscar = trim((string) ($entrada['buscar'] ?? ''));
    if (strlen($buscar) > 80) {
        $buscar = substr($buscar, 0, 80);
    }
    [$mesDesde, $mesHasta] = fechasDelMesVigente();

    return [
        'buscar' => $buscar,
        'tipo' => $tipo,
        'estado' => $estado,
        'desde' => fechaDeFiltroAlmacen($entrada['desde'] ?? '') ?: $mesDesde,
        'hasta' => fechaDeFiltroAlmacen($entrada['hasta'] ?? '') ?: $mesHasta,
        'origen' => (string) ($entrada['origen'] ?? '') === 'lista' ? 'lista' : '',
    ];
}

function urlProductosKardex(string $opcion, array $extra, array $filtros): string
{
    $parametros = array_merge(['opcion' => $opcion], $extra);
    $origen = array_key_exists('origen', $extra)
        ? (string) $extra['origen']
        : (string) ($filtros['origen'] ?? '');
    unset($parametros['origen']);
    if ($origen === 'lista') {
        $parametros['origen'] = 'lista';
    }
    if ($filtros['buscar'] !== '') {
        $parametros['buscar'] = $filtros['buscar'];
    }
    if ($filtros['tipo'] !== '0') {
        $parametros['tipo'] = $filtros['tipo'];
    }
    if ($filtros['estado'] !== '1') {
        $parametros['estado'] = $filtros['estado'];
    }
    if (isset($extra['accion']) && $extra['accion'] === 'kardex') {
        $parametros['desde'] = $filtros['desde'];
        $parametros['hasta'] = $filtros['hasta'];
    }

    return 'pagina.php?' . http_build_query($parametros);
}

function volverProductosKardex(string $opcion, array $producto, array $filtros): string
{
    if (($filtros['origen'] ?? '') === 'lista') {
        return urlProductosKardex($opcion, ['origen' => ''], $filtros);
    }

    return urlProductosKardex($opcion, [
        'accion' => 'ver',
        'id' => (int) ($producto['id'] ?? 0),
        'codigo' => (string) ($producto['codigo'] ?? ''),
        'origen' => '',
    ], $filtros);
}

function listarProductosKardex($conexion, array $filtros, int $sucursal): array
{
    $tipo = (int) $filtros['tipo'];
    $resultado = ejecutarBusquedaProductos(
        $conexion,
        patronDeBusquedaProducto($filtros['buscar'], $tipo, false),
        $sucursal,
        $tipo,
        $filtros['estado']
    );
    if (!$resultado['ok']) {
        return $resultado;
    }

    return [
        'ok' => true,
        'filas' => array_slice($resultado['filas'], 0, 100),
        'filtros' => $filtros,
        'mensaje' => '',
    ];
}

function buscarProductoKardex($conexion, int $id, string $codigo, int $sucursal, array $filtros): array
{
    if ($id < 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro el producto.', 'producto' => null];
    }

    $intentos = [];
    $codigo = trim($codigo);
    if ($codigo !== '') {
        $intentos[] = [$codigo, 2, '%'];
    }
    if ($filtros['buscar'] !== '') {
        $tipo = (int) $filtros['tipo'];
        $intentos[] = [patronDeBusquedaProducto($filtros['buscar'], $tipo, false), $tipo, $filtros['estado']];
    }
    $intentos[] = ['%%%', 0, '%'];

    foreach ($intentos as [$patron, $tipo, $activo]) {
        $resultado = ejecutarBusquedaProductos($conexion, $patron, $sucursal, $tipo, $activo);
        if (!$resultado['ok']) {
            return ['ok' => false, 'mensaje' => $resultado['mensaje'], 'producto' => null];
        }
        foreach ($resultado['filas'] as $fila) {
            if ((int) $fila['id'] === $id) {
                return ['ok' => true, 'mensaje' => '', 'producto' => $fila, 'filtros' => $filtros];
            }
        }
    }

    return ['ok' => false, 'mensaje' => 'No se encontro el producto.', 'producto' => null];
}

function movimientosKardex($conexion, int $id, int $sucursal, array $filtros): array
{
    sqlsrv_query($conexion, 'SET DATEFORMAT dmy');
    $sql = 'EXEC spSG_Kardex_Articulo ?, ?, ?, ?, ?, ?';
    $consulta = sqlsrv_query($conexion, $sql, [
        [(int) $id, null, null, SQLSRV_SQLTYPE_INT],
        [0, null, null, SQLSRV_SQLTYPE_INT],
        [(int) $sucursal, null, null, SQLSRV_SQLTYPE_SMALLINT],
        [fechaParaSql($filtros['desde']), null, null, SQLSRV_SQLTYPE_SMALLDATETIME],
        [fechaParaSql($filtros['hasta']), null, null, SQLSRV_SQLTYPE_SMALLDATETIME],
        [1, null, null, SQLSRV_SQLTYPE_INT],
    ]);
    if ($consulta === false) {
        return ['ok' => false, 'mensaje' => mensajeDeSql('No se pudo leer el kardex.'), 'filas' => []];
    }

    $filas = [];
    while ($fila = sqlsrv_fetch_array($consulta, SQLSRV_FETCH_ASSOC)) {
        $movimiento = filaDeMovimientoKardex($fila);
        if ($movimiento !== null) {
            $filas[] = $movimiento;
        }
    }
    sqlsrv_free_stmt($consulta);

    return ['ok' => true, 'mensaje' => '', 'filas' => $filas];
}

function stockOtrasSedes($conexion, int $id, int $sucursal): array
{
    $consulta = sqlsrv_query($conexion, 'EXEC spSG_Articulos_StockXSucursal ?', [$id]);
    if ($consulta === false) {
        return ['ok' => false, 'mensaje' => mensajeDeSql('No se pudo leer el stock.'), 'filas' => []];
    }

    $filas = [];
    while ($fila = sqlsrv_fetch_array($consulta, SQLSRV_FETCH_ASSOC)) {
        $codigo = (int) ($fila['siCodSuc'] ?? 0);
        $filas[] = [
            'sucursal' => $codigo,
            'actual' => $codigo === $sucursal,
            'nombre' => trim((string) ($fila['vDescri'] ?? '')),
            'stock' => textoDeStock($fila['nStkAct'] ?? null),
            'separado' => textoDeStock($fila['nStkSep'] ?? null),
            'transito' => textoDeStock($fila['nStkTrans'] ?? null),
            'costo' => textoDePrecio($fila['nCtoRP'] ?? null),
            'unidad' => trim((string) ($fila['UM'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($consulta);

    return ['ok' => true, 'mensaje' => '', 'filas' => $filas];
}

function ejecutarBusquedaProductos($conexion, string $patron, int $sucursal, int $tipo, string $activo): array
{
    $sql = 'EXEC spSG_Articulos_Buscar ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?';
    $consulta = sqlsrv_query($conexion, $sql, [
        $patron,
        $sucursal,
        0,
        '%',
        $activo,
        $tipo,
        1,
        1,
        1,
        '%',
        0,
        0,
        0,
        0,
        0,
    ]);
    if ($consulta === false) {
        return ['ok' => false, 'mensaje' => mensajeDeSql('No se pudo buscar los productos.'), 'filas' => []];
    }

    $filas = [];
    $vistos = [];
    while ($fila = sqlsrv_fetch_array($consulta, SQLSRV_FETCH_ASSOC)) {
        $producto = filaDeProductoKardex($fila);
        $clave = $producto['id'] . '|' . $producto['unidad'];
        if (isset($vistos[$clave])) {
            continue;
        }
        $vistos[$clave] = true;
        $filas[] = $producto;
    }
    sqlsrv_free_stmt($consulta);

    return ['ok' => true, 'mensaje' => '', 'filas' => $filas];
}

function patronDeBusquedaProducto(string $buscar, int $tipo, bool $exacto): string
{
    $buscar = trim($buscar);
    if ($buscar === '') {
        return '%%%';
    }
    if ($exacto || $tipo === 3) {
        return $buscar;
    }

    return '%' . $buscar . '%';
}

function filaDeProductoKardex(array $fila): array
{
    return [
        'id' => (int) ($fila['iCodArt'] ?? 0),
        'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
        'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
        'unidad' => trim((string) ($fila['Unidad'] ?? '')),
        'equivalencia' => textoDeStock($fila['nEquiva'] ?? null),
        'stock' => textoDeStock($fila['nStkAct'] ?? null),
        'separado' => textoDeStock($fila['nStkSep'] ?? null),
        'precio' => textoDePrecio($fila['nPrecio'] ?? null),
        'costo' => textoDePrecio($fila['nCosto'] ?? null),
        'docena' => textoDePrecio($fila['Docena'] ?? null),
        'mayor' => textoDePrecio($fila['Mayor'] ?? null),
        'descuento' => trim((string) ($fila['vDscto'] ?? '')),
        'igv' => bitDeProducto($fila['bIGV'] ?? null),
        'exonerado' => bitDeProducto($fila['bExon'] ?? null),
        'oferta' => bitDeProducto($fila['bOferta'] ?? null),
        'activo' => bitDeProducto($fila['bActivo'] ?? null),
    ];
}

function filaDeMovimientoKardex(array $fila): ?array
{
    $fecha = $fila['sdFecDoc'] ?? null;
    if ($fecha instanceof DateTime) {
        $fecha = $fecha->format('d/m/Y');
    } else {
        $fecha = trim((string) $fecha);
    }
    $documento = trim((string) ($fila['Documento'] ?? ''));
    if ($fecha === '' && $documento === '') {
        return null;
    }
    $entrada = $fila['Entrada'] ?? null;
    $salida = $fila['Salida'] ?? null;
    $stock = $fila['Stock'] ?? null;

    return [
        'fecha' => $fecha,
        'persona' => trim((string) ($fila['vPersona'] ?? '')),
        'documento' => $documento,
        'estado' => trim((string) ($fila['Estado'] ?? '')),
        'unidad' => trim((string) ($fila['vDesUni'] ?? '')),
        'cantidad' => textoDeStock($fila['nCantid'] ?? null),
        'entrada' => textoDeStock($entrada),
        'salida' => textoDeStock($salida),
        'stock' => textoDeStock($stock),
    ];
}

function fechaParaSql(string $iso): DateTime
{
    $fecha = DateTime::createFromFormat('!Y-m-d', $iso);

    return $fecha instanceof DateTime ? $fecha : new DateTime('today');
}

function bitDeProducto(mixed $valor): bool
{
    return $valor === true || $valor === 1 || $valor === '1';
}

function mensajeDeSql(string $respaldo): string
{
    $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    $mensaje = trim((string) ($errores[0]['message'] ?? ''));

    return $mensaje !== '' ? $mensaje : $respaldo;
}
