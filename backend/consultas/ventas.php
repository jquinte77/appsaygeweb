<?php

function opcionDeCompra($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, CAST(ClaseDoc AS int) AS ClaseDoc, CAST(TipoDoc AS int) AS TipoDoc,
                   CAST(bWeb AS int) AS bWeb
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['ClaseDoc'] !== 2 || (int) $fila['TipoDoc'] < 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'clase' => (int) $fila['ClaseDoc'],
        'tipo' => (int) $fila['TipoDoc'],
    ];
}

function opcionDeVenta($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, CAST(ClaseDoc AS int) AS ClaseDoc, CAST(TipoDoc AS int) AS TipoDoc,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['ClaseDoc'] !== 1 || (int) $fila['TipoDoc'] < 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'clase' => (int) $fila['ClaseDoc'],
        'tipo' => (int) $fila['TipoDoc'],
    ];
}

function filtrosDeVenta(array $entrada): array
{
    [$mesDesde, $mesHasta] = fechasDelMesVigente();

    return [
        'desde' => fechaDeFiltroAlmacen($entrada['desde'] ?? '') ?: $mesDesde,
        'hasta' => fechaDeFiltroAlmacen($entrada['hasta'] ?? '') ?: $mesHasta,
        'buscar' => recortarFiltro($entrada['buscar'] ?? ''),
    ];
}

function estadosDeDocumento($conexion): array
{
    static $mapa = null;
    if ($mapa !== null) {
        return $mapa;
    }

    $mapa = [];
    $resultado = sqlsrv_query($conexion, "SELECT vCodAlt, vDescri FROM SGTipVar WHERE vParent = 'TipEstDoc'");
    if ($resultado === false) {
        return $mapa;
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $mapa[trim((string) $fila['vCodAlt'])] = trim((string) $fila['vDescri']);
    }
    sqlsrv_free_stmt($resultado);

    return $mapa;
}

function codigoDeTipoVenta(int $tipo): string
{
    $texto = (string) $tipo;

    return $tipo < 100 ? str_pad($texto, 2, '0', STR_PAD_LEFT) : $texto;
}

function listarVentas($conexion, int $pagina, array $filtros, int $tipo, int $sucursal, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    [$where, $parametros] = condicionesDeVenta($filtros, $tipo, $sucursal);
    $total = contarVentas($conexion, $where, $parametros);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;

    $sql = 'SELECT d.vCodDV, d.vSerie, d.vNumDoc, d.sdFecDoc, d.vClient, d.nSaldos, d.nTotal,
                   CAST(d.siTipEst AS int) AS siTipEst
            FROM DVGeneral d' . $where . '
            ORDER BY d.sdFecDoc DESC, d.vNumDoc DESC, d.vCodDV DESC
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, array_merge($parametros, [parametroEntero($desde), parametroEntero($porPagina)]));
    $filas = [];
    if ($resultado !== false) {
        $estados = estadosDeDocumento($conexion);
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $fila['estado'] = $estados[(string) (int) $fila['siTipEst']] ?? '';
            $filas[] = $fila;
        }
        sqlsrv_free_stmt($resultado);
    }

    return [
        'filas' => $filas,
        'total' => $total,
        'pagina' => $pagina,
        'paginas' => $paginas,
        'porPagina' => $porPagina,
        'filtros' => $filtros,
    ];
}

function contarVentas($conexion, string $where, array $parametros): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM DVGeneral d' . $where, $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function parametroVarchar(string $valor, int $largo): array
{
    return [$valor, SQLSRV_PARAM_IN, SQLSRV_PHPTYPE_STRING(SQLSRV_ENC_CHAR), SQLSRV_SQLTYPE_VARCHAR($largo)];
}

function parametroTinyint(int $valor): array
{
    return [$valor, SQLSRV_PARAM_IN, SQLSRV_PHPTYPE_INT, SQLSRV_SQLTYPE_TINYINT];
}

function parametroEntero(int $valor): array
{
    return [$valor, SQLSRV_PARAM_IN, SQLSRV_PHPTYPE_INT, SQLSRV_SQLTYPE_INT];
}

function parametroFecha(string $dia): array
{
    return [$dia . ' 00:00:00', SQLSRV_PARAM_IN, SQLSRV_PHPTYPE_STRING(SQLSRV_ENC_CHAR), SQLSRV_SQLTYPE_DATETIME];
}

function condicionesDeVenta(array $filtros, int $tipo, int $sucursal): array
{
    if (($filtros['desde'] ?? '') === '' || ($filtros['hasta'] ?? '') === '') {
        [$mesDesde, $mesHasta] = fechasDelMesVigente();
        $filtros['desde'] = ($filtros['desde'] ?? '') !== '' ? $filtros['desde'] : $mesDesde;
        $filtros['hasta'] = ($filtros['hasta'] ?? '') !== '' ? $filtros['hasta'] : $mesHasta;
    }
    $fin = DateTime::createFromFormat('!Y-m-d', (string) $filtros['hasta']);
    if ($fin === false) {
        $fin = new DateTime('today');
    }
    $fin->modify('+1 day');

    $where = ['d.vTipDoc = ?', 'd.siCodSuc = ?', 'd.bActivo = 1', 'd.sdFecDoc >= ?', 'd.sdFecDoc < ?'];
    $parametros = [
        parametroVarchar(codigoDeTipoVenta($tipo), 3),
        parametroTinyint($sucursal),
        parametroFecha((string) $filtros['desde']),
        parametroFecha($fin->format('Y-m-d')),
    ];
    if (($filtros['buscar'] ?? '') !== '') {
        $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $filtros['buscar']) . '%';
        $where[] = '(d.vClient LIKE ? OR d.vSerie LIKE ? OR d.vNumDoc LIKE ? OR (LTRIM(RTRIM(d.vSerie)) + \'-\' + LTRIM(RTRIM(d.vNumDoc))) LIKE ?)';
        $texto = parametroVarchar($like, 120);
        $parametros[] = $texto;
        $parametros[] = $texto;
        $parametros[] = $texto;
        $parametros[] = $texto;
    }

    return [' WHERE ' . implode(' AND ', $where), $parametros];
}

function textoDeNumeroVenta(mixed $serie, mixed $numero): string
{
    $serie = trim((string) $serie);
    $numero = trim((string) $numero);
    if ($numero !== '' && ctype_digit($numero)) {
        $numero = ltrim($numero, '0');
        if ($numero === '') {
            $numero = '0';
        }
    }

    return $serie === '' ? $numero : $serie . '-' . $numero;
}

function ventaEditable(int $estado): bool
{
    return $estado === 1;
}

function buscarVenta($conexion, string $id, string $tipo, int $sucursal): ?array
{
    $id = trim($id);
    if ($id === '' || strlen($id) > 50) {
        return null;
    }

    $sql = "SELECT TOP 1 d.vCodDV, d.vSerie, d.vNumDoc, d.sdFecDoc, d.vClient, d.vDirecc,
                   d.nGravado, d.nInafec, d.nValIGV, d.nPorIGV, d.nTotal, CAST(d.siTipEst AS int) AS siTipEst, e.vDescri AS estado,
                   mon.vDescri AS moneda, ig.vDescri AS tipoIgv
            FROM DVGeneral d
            LEFT JOIN SGTipVar e ON e.vParent = 'TipEstDoc' AND e.vCodAlt = CAST(d.siTipEst AS varchar(10))
            LEFT JOIN SGTipVar mon ON mon.vParent = 'TipMon' AND mon.vCodAlt = CAST(d.siTipMon AS varchar(10))
            LEFT JOIN SGTipVar ig ON ig.vParent = 'TipIgv' AND ig.vCodAlt = CAST(d.siTipIGV AS varchar(10))
            WHERE d.vCodDV = ? AND d.siCodSuc = ? AND d.vTipDoc = ? AND d.bActivo = 1";
    $resultado = sqlsrv_query($conexion, $sql, [$id, $sucursal, $tipo]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $fila['lineas'] = lineasDeVenta($conexion, $id);

    return $fila;
}

function lineasDeVenta($conexion, string $id): array
{
    $sql = 'SELECT i.vCodItV, i.iItems, i.iCodArt, i.iCodUnd, i.nCantid, i.nPrecio, i.nSubTot, i.nValIGV,
                   i.bGratis, ex.vRefere, ex.vObserv, a.vCodAlt, a.vDescri, a.cTipArt, u.vDescri AS unidad
            FROM DVItem i
            LEFT JOIN ARDetArt a ON a.iCodArt = i.iCodArt
            LEFT JOIN SGUnidad u ON u.iCodUnd = i.iCodUnd AND u.iCodArt = i.iCodArt
            LEFT JOIN ExtraItem ex ON ex.iCodDoc = i.vCodDV AND ex.siItem = i.iItems
            WHERE i.vCodItV >= ? AND i.vCodItV < ? AND i.vCodDV = ?
            ORDER BY i.iItems, i.vCodItV';
    $resultado = sqlsrv_query($conexion, $sql, [$id, $id . 'Z', $id]);
    if ($resultado === false) {
        return [];
    }
    $lineas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $importe = (float) ($fila['nSubTot'] ?? 0) + (float) ($fila['nValIGV'] ?? 0);
        $lineas[] = [
            'id' => trim((string) ($fila['vCodItV'] ?? '')),
            'item' => (int) ($fila['iItems'] ?? 0),
            'articulo' => (int) ($fila['iCodArt'] ?? 0),
            'unidadId' => (int) ($fila['iCodUnd'] ?? 0),
            'tipo' => trim((string) ($fila['cTipArt'] ?? '')),
            'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'unidad' => trim((string) ($fila['unidad'] ?? '')),
            'cantidad' => (float) ($fila['nCantid'] ?? 0),
            'precio' => (float) ($fila['nPrecio'] ?? 0),
            'importe' => $importe,
            'gratis' => (int) ($fila['bGratis'] ?? 0) === 1,
            'referencia' => trim((string) ($fila['vRefere'] ?? '')),
            'observacion' => str_replace("\r\n", "\n", (string) ($fila['vObserv'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $lineas;
}

function unidadesDeArticulo($conexion, int $articulo, int $sucursal): array
{
    if ($articulo < 1) {
        return [];
    }

    $sql = 'SELECT u.iCodUnd, u.vDescri, u.nEquiva, p.nPrec01
            FROM SGUnidad u
            LEFT JOIN SGPrecio p ON p.iCodUnd = u.iCodUnd AND p.siCodSuc = ?
            WHERE u.iCodArt = ? AND u.bActivo = 1
            ORDER BY CASE WHEN u.bDefect = 1 THEN 0 ELSE 1 END, u.nEquiva, u.iCodUnd';
    $resultado = sqlsrv_query($conexion, $sql, [parametroTinyint($sucursal), parametroEntero($articulo)]);
    if ($resultado === false) {
        return [];
    }
    $unidades = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $unidades[] = [
            'id' => (int) $fila['iCodUnd'],
            'nombre' => trim((string) $fila['vDescri']),
            'equivalencia' => number_format((float) ($fila['nEquiva'] ?? 0), 4, '.', ','),
            'precio' => textoDeTotalAlmacen($fila['nPrec01'] ?? null),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $unidades;
}

function cambiarUnidadDeVenta($conexion, string $documento, string $linea, int $unidad, string $tipo, int $sucursal): ?array
{
    $documento = trim($documento);
    $linea = trim($linea);
    if ($documento === '' || strlen($documento) > 50 || $linea === '' || strlen($linea) > 50 || $unidad < 1) {
        return null;
    }

    $sql = "SELECT TOP 1 i.iCodArt
            FROM DVItem i
            INNER JOIN DVGeneral d ON d.vCodDV = i.vCodDV
            WHERE i.vCodItV = ? AND i.vCodDV = ? AND d.siCodSuc = ? AND d.vTipDoc = ? AND d.bActivo = 1 AND d.siTipEst = 1";
    $resultado = sqlsrv_query($conexion, $sql, [
        parametroVarchar($linea, 50),
        parametroVarchar($documento, 50),
        parametroTinyint($sucursal),
        parametroVarchar($tipo, 3),
    ]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $articulo = (int) $fila['iCodArt'];
    $unidadSql = 'SELECT TOP 1 vDescri FROM SGUnidad WHERE iCodUnd = ? AND iCodArt = ? AND bActivo = 1';
    $unidadResultado = sqlsrv_query($conexion, $unidadSql, [parametroEntero($unidad), parametroEntero($articulo)]);
    if ($unidadResultado === false) {
        return null;
    }
    $unidadFila = sqlsrv_fetch_array($unidadResultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($unidadResultado);
    if ($unidadFila === null || $unidadFila === false) {
        return null;
    }

    $actualizado = sqlsrv_query(
        $conexion,
        'UPDATE DVItem SET iCodUnd = ? WHERE vCodItV = ? AND vCodDV = ? AND iCodArt = ?',
        [parametroEntero($unidad), parametroVarchar($linea, 50), parametroVarchar($documento, 50), parametroEntero($articulo)]
    );
    if ($actualizado === false) {
        return null;
    }

    return [
        'unidad' => $unidad,
        'nombre' => trim((string) $unidadFila['vDescri']),
    ];
}

function numeroDeCelda(string $texto): ?float
{
    $texto = trim(str_replace(' ', '', $texto));
    if ($texto === '' || !preg_match('/^[0-9.,]+$/', $texto)) {
        return null;
    }
    $coma = strrpos($texto, ',');
    $punto = strrpos($texto, '.');
    if ($coma !== false && $punto !== false) {
        if ($coma > $punto) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        } else {
            $texto = str_replace(',', '', $texto);
        }
    } elseif ($coma !== false) {
        $texto = str_replace(',', '.', $texto);
    }
    if (!is_numeric($texto)) {
        return null;
    }
    $numero = (float) $texto;
    if ($numero < 0 || $numero > 999999999) {
        return null;
    }

    return $numero;
}

function parametroDecimal(string $valor): array
{
    return [$valor, SQLSRV_PARAM_IN, SQLSRV_PHPTYPE_STRING(SQLSRV_ENC_CHAR), SQLSRV_SQLTYPE_DECIMAL(18, 6)];
}

function cambiarImporteDeVenta($conexion, string $documento, string $linea, string $campo, string $valor, string $tipo, int $sucursal): ?array
{
    $documento = trim($documento);
    $linea = trim($linea);
    if ($documento === '' || strlen($documento) > 50 || $linea === '' || strlen($linea) > 50) {
        return null;
    }
    if (!in_array($campo, ['cantidad', 'precio', 'subtotal'], true)) {
        return null;
    }
    $numero = numeroDeCelda($valor);
    if ($numero === null) {
        return null;
    }

    $sql = "SELECT TOP 1 i.nCantid, i.nPrecio, i.nSubTot, i.nValIGV, d.nPorIGV, d.nGravado, d.nValIGV AS igvDoc, d.nTotal
            FROM DVItem i
            INNER JOIN DVGeneral d ON d.vCodDV = i.vCodDV
            WHERE i.vCodItV = ? AND i.vCodDV = ? AND d.siCodSuc = ? AND d.vTipDoc = ? AND d.bActivo = 1 AND d.siTipEst = 1";
    $resultado = sqlsrv_query($conexion, $sql, [
        parametroVarchar($linea, 50),
        parametroVarchar($documento, 50),
        parametroTinyint($sucursal),
        parametroVarchar($tipo, 3),
    ]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $cantidad = (float) $fila['nCantid'];
    $precio = (float) $fila['nPrecio'];
    $importe = round($cantidad * $precio, 2);
    if ($campo === 'cantidad') {
        $cantidad = $numero;
        $importe = round($cantidad * $precio, 2);
    } elseif ($campo === 'precio') {
        $precio = $numero;
        $importe = round($cantidad * $precio, 2);
    } else {
        $importe = round($numero, 2);
        $precio = $cantidad > 0 ? $importe / $cantidad : $precio;
    }
    $tasa = (float) $fila['nPorIGV'];
    if ($tasa > 1) {
        $tasa /= 100;
    }
    if ($tasa < 0) {
        $tasa = 0;
    }
    $subtotal = $tasa > 0 ? round($importe / (1 + $tasa), 6) : $importe;
    $igv = round($importe - $subtotal, 6);
    $anterior = (float) $fila['nSubTot'] + (float) $fila['nValIGV'];
    $gravado = (float) $fila['nGravado'] - (float) $fila['nSubTot'] + $subtotal;
    $igvDoc = (float) $fila['igvDoc'] - (float) $fila['nValIGV'] + $igv;
    $total = (float) $fila['nTotal'] - $anterior + $importe;

    $actualizado = sqlsrv_query(
        $conexion,
        'UPDATE DVItem SET nCantid = ?, nPrecio = ?, nSubTot = ?, nValIGV = ? WHERE vCodItV = ? AND vCodDV = ?',
        [
            parametroDecimal(number_format($cantidad, 6, '.', '')),
            parametroDecimal(number_format($precio, 6, '.', '')),
            parametroDecimal(number_format($subtotal, 6, '.', '')),
            parametroDecimal(number_format($igv, 6, '.', '')),
            parametroVarchar($linea, 50),
            parametroVarchar($documento, 50),
        ]
    );
    if ($actualizado === false) {
        return null;
    }
    $cabecera = sqlsrv_query(
        $conexion,
        'UPDATE DVGeneral SET nGravado = ?, nValIGV = ?, nTotal = ? WHERE vCodDV = ? AND siCodSuc = ? AND vTipDoc = ? AND bActivo = 1 AND siTipEst = 1',
        [
            parametroDecimal(number_format($gravado, 6, '.', '')),
            parametroDecimal(number_format($igvDoc, 6, '.', '')),
            parametroDecimal(number_format($total, 6, '.', '')),
            parametroVarchar($documento, 50),
            parametroTinyint($sucursal),
            parametroVarchar($tipo, 3),
        ]
    );
    if ($cabecera === false) {
        return null;
    }

    return [
        'cantidad' => number_format($cantidad, 3, '.', ','),
        'precio' => number_format($precio, 2, '.', ','),
        'subtotal' => number_format($importe, 2, '.', ','),
        'gravado' => textoDeTotalAlmacen($gravado),
        'igv' => textoDeTotalAlmacen($igvDoc),
        'total' => textoDeTotalAlmacen($total),
    ];
}

function cambiarTextoDeVenta($conexion, string $documento, string $linea, string $campo, string $valor, string $tipo, int $sucursal): ?string
{
    $documento = trim($documento);
    $linea = trim($linea);
    if ($documento === '' || strlen($documento) > 50 || $linea === '' || strlen($linea) > 50) {
        return null;
    }
    if ($campo === 'referencia') {
        $valor = trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
        if (strlen($valor) > 120) {
            $valor = substr($valor, 0, 120);
        }
        $columna = 'vReferencia';
    } elseif ($campo === 'observacion') {
        $valor = str_replace("\r\n", "\n", $valor);
        $valor = str_replace("\r", "\n", $valor);
        if (strlen($valor) > 500) {
            $valor = substr($valor, 0, 500);
        }
        $columna = 'vObservacion';
    } else {
        return null;
    }

    $sql = "UPDATE i SET {$columna} = ?
            FROM DVItem i
            INNER JOIN DVGeneral d ON d.vCodDV = i.vCodDV
            WHERE i.vCodItV = ? AND i.vCodDV = ? AND d.siCodSuc = ? AND d.vTipDoc = ? AND d.bActivo = 1 AND d.siTipEst = 1";
    $actualizado = sqlsrv_query($conexion, $sql, [
        parametroVarchar($valor, $campo === 'referencia' ? 120 : 500),
        parametroVarchar($linea, 50),
        parametroVarchar($documento, 50),
        parametroTinyint($sucursal),
        parametroVarchar($tipo, 3),
    ]);
    if ($actualizado === false || sqlsrv_rows_affected($actualizado) < 1) {
        return null;
    }

    return $valor;
}

function buscarClientePorDocumento($conexion, string $documento): ?array
{
    $sql = 'SELECT TOP 1 iCodPer, vDocIDE, vRznScl, vApePat, vApeMat, vNombre, vTelfns, vEmail
            FROM PEMaePer
            WHERE vDocIDE = ? AND CAST(bActivo AS int) = 1
            ORDER BY iCodPer';
    $resultado = sqlsrv_query($conexion, $sql, [parametroVarchar($documento, 15)]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['encontrado' => false, 'cliente' => null];
    }

    $razon = trim((string) ($fila['vRznScl'] ?? ''));
    $persona = trim(implode(' ', array_filter([
        trim((string) ($fila['vApePat'] ?? '')),
        trim((string) ($fila['vApeMat'] ?? '')),
        trim((string) ($fila['vNombre'] ?? '')),
    ], static fn (string $parte): bool => $parte !== '')));
    $direccion = '';
    $domicilios = listarDomicilios($conexion, (int) $fila['iCodPer']);
    foreach ($domicilios as $domicilio) {
        if (!$domicilio['activo']) {
            continue;
        }
        $direccion = trim(implode(' ', array_filter([
            $domicilio['descripcion'],
            $domicilio['numero'],
            $domicilio['interior'],
        ], static fn (string $parte): bool => $parte !== '')));
        break;
    }

    return [
        'encontrado' => true,
        'cliente' => [
            'documento' => trim((string) ($fila['vDocIDE'] ?? '')),
            'nombre' => $razon !== '' ? $razon : $persona,
            'telefono' => trim((string) ($fila['vTelfns'] ?? '')),
            'correo' => trim((string) ($fila['vEmail'] ?? '')),
            'direccion' => $direccion,
        ],
    ];
}

function opcionDeFichaCliente($conexion): string
{
    $sql = "SELECT TOP 1 IDOpcionMenu
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT'
              AND FrmShowWebMVC = 'Registro/Persona'
              AND CAST(bWeb AS int) = 1
              AND CAST(bActivo AS int) = 1
            ORDER BY CASE WHEN NombreOpcionMenu LIKE '%Cliente%' THEN 0 ELSE 1 END, IDOpcionMenu";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return '';
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return '';
    }

    return trim((string) ($fila['IDOpcionMenu'] ?? ''));
}

function tiposDeOperacion($conexion): array
{
    $sql = "SELECT Codigo, Descripcion
            FROM CatalogoSunat
            WHERE Catalogo = '51' AND bActivo = 1 AND Codigo <> ''
            ORDER BY Codigo";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return [];
    }
    $tipos = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) ($fila['Codigo'] ?? ''));
        if ($codigo === '') {
            continue;
        }
        $tipos[] = [
            'codigo' => $codigo,
            'nombre' => trim((string) ($fila['Descripcion'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $tipos;
}

function buscarProductosDeDocumento($conexion, string $texto, int $sucursal): array
{
    $texto = trim($texto);
    if (strlen($texto) > 40) {
        $texto = substr($texto, 0, 40);
    }
    $where = 'WHERE CAST(a.bActivo AS int) = 1 AND u.iCodUnd IS NOT NULL';
    $parametros = [$sucursal, $sucursal];
    if ($texto !== '') {
        $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto) . '%';
        $where .= ' AND (a.vCodAlt LIKE ? OR a.vDescri LIKE ?)';
        $parametros[] = $like;
        $parametros[] = $like;
    }
    $sql = 'SELECT TOP 40 a.iCodArt, a.vCodAlt, a.vDescri, a.cTipArt, u.iCodUnd, u.vDescri AS unidad,
                   ISNULL(s.nStkAct, 0) AS stock, ISNULL(p.nPrec01, 0) AS precio
            FROM ARDetArt a
            OUTER APPLY (
                SELECT TOP 1 pu.iCodUnd, pu.vDescri
                FROM SGUnidad pu
                WHERE pu.iCodArt = a.iCodArt
                ORDER BY CASE WHEN pu.bDefect = 1 THEN 0 ELSE 1 END, pu.nEquiva, pu.iCodUnd
            ) u
            LEFT JOIN SGStkArt s ON s.iCodArt = a.iCodArt AND s.siCodSuc = ?
            LEFT JOIN SGPrecio p ON p.iCodUnd = u.iCodUnd AND p.siCodSuc = ?
            ' . $where . '
            ORDER BY a.vDescri, a.iCodArt';
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);
        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo buscar los productos.')),
        ];
    }
    $filas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $filas[] = [
            'id' => (int) $fila['iCodArt'],
            'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'tipo' => trim((string) ($fila['cTipArt'] ?? '')),
            'unidadId' => (int) ($fila['iCodUnd'] ?? 0),
            'unidad' => trim((string) ($fila['unidad'] ?? '')),
            'stock' => (float) ($fila['stock'] ?? 0),
            'precio' => (float) ($fila['precio'] ?? 0),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'productos' => $filas];
}

function condicionesDeDocumento($conexion): array
{
    $sql = "SELECT vCodAlt, vDescri
            FROM SGTipVar
            WHERE vParent = 'ConDoc' AND vModifi = 1 AND vValido = 'General'
            ORDER BY vCodAlt";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return [];
    }
    $condiciones = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) ($fila['vCodAlt'] ?? ''));
        if ($codigo === '') {
            continue;
        }
        $condiciones[] = [
            'codigo' => $codigo,
            'nombre' => trim((string) ($fila['vDescri'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $condiciones;
}

function urlListadoVenta(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}
