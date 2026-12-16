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

    $sql = 'SELECT d.vCodDV, d.vSerie, d.vNumDoc, LTRIM(RTRIM(d.vTipDoc)) AS vTipDoc, d.vDocIDE, d.sdFecDoc,
                   d.vClient, d.nSaldos, d.nTotal, CAST(d.siTipEst AS int) AS siTipEst,
                   cpe.vStatus AS sunatEstado, cpe.vStatusCDR AS sunatCodigo,
                   per.vDocIDE AS docPersona, per.vTelfns AS telefono
            FROM DVGeneral d
            LEFT JOIN DVCPE cpe ON cpe.iCodDoc = d.vCodDV AND cpe.TipDoc = LTRIM(RTRIM(d.vTipDoc))
            LEFT JOIN PEMaePer per ON per.iCodPer = d.iCodPer' . $where . '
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

function buscarComprobantePublico($conexion, string $tipo, string $serie, string $numero, string $documento): ?array
{
    if ($tipo !== '01' && $tipo !== '03') {
        return null;
    }
    $serie = strtoupper(trim($serie));
    $numero = ltrim(preg_replace('/\D/', '', $numero) ?? '', '0');
    $documento = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $documento) ?? '');
    if (!preg_match('/^[A-Z0-9]{1,5}$/', $serie) || $numero === '' || strlen($numero) > 8 || strlen($documento) < 8 || strlen($documento) > 15) {
        return null;
    }

    $sql = "SELECT TOP 1 LTRIM(RTRIM(d.vSerie)) AS serie, LTRIM(RTRIM(d.vNumDoc)) AS numero,
                   LTRIM(RTRIM(d.vTipDoc)) AS tipo, LTRIM(RTRIM(d.vClient)) AS cliente, d.sdFecDoc AS fecha, d.nTotal AS total,
                   LTRIM(RTRIM(emp.vRuc)) AS ruc, LTRIM(RTRIM(emp.vRazonSocial)) AS razon
            FROM DVGeneral d
            INNER JOIN SGSucsal s ON s.siCodSuc = d.siCodSuc
            INNER JOIN Empresas emp ON emp.iCodEmp = s.iCodEmp
            LEFT JOIN PEMaePer per ON per.iCodPer = d.iCodPer
            WHERE d.bActivo = 1 AND d.vTipDoc = ? AND LTRIM(RTRIM(d.vSerie)) = ?
              AND (LTRIM(RTRIM(d.vNumDoc)) = ? OR LTRIM(RTRIM(d.vNumDoc)) = ?)
              AND (
                    UPPER(REPLACE(REPLACE(REPLACE(LTRIM(RTRIM(d.vDocIDE)), '-', ''), ' ', ''), '.', '')) = ?
                    OR UPPER(REPLACE(REPLACE(REPLACE(LTRIM(RTRIM(per.vDocIDE)), '-', ''), ' ', ''), '.', '')) = ?
                  )";
    $resultado = sqlsrv_query($conexion, $sql, [$tipo, $serie, $numero, str_pad($numero, 11, '0', STR_PAD_LEFT), $documento, $documento]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return [
        'tipo' => trim((string) ($fila['tipo'] ?? '')),
        'serie' => trim((string) ($fila['serie'] ?? '')),
        'numero' => ltrim(trim((string) ($fila['numero'] ?? '')), '0') ?: '0',
        'cliente' => trim((string) ($fila['cliente'] ?? '')),
        'fecha' => $fila['fecha'] ?? '',
        'total' => $fila['total'] ?? 0,
        'ruc' => trim((string) ($fila['ruc'] ?? '')),
        'razon' => trim((string) ($fila['razon'] ?? '')),
        'documento' => $documento,
    ];
}

function enlaceConsultaComprobante(string $tipo, string $serie, string $numero, string $documento): ?string
{
    $tipo = trim($tipo);
    $serie = strtoupper(trim($serie));
    $numero = ltrim(preg_replace('/\D/', '', $numero) ?? '', '0');
    $documento = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $documento) ?? '');
    if (($tipo !== '01' && $tipo !== '03') || !preg_match('/^[A-Z0-9]{1,5}$/', $serie) || $numero === '' || strlen($numero) > 8 || strlen($documento) < 8 || strlen($documento) > 15) {
        return null;
    }
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return null;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    $ruta = 'consulta.php?' . http_build_query([
        'tipo' => $tipo,
        'serie' => $serie,
        'numero' => $numero,
        'documento' => $documento,
    ]);

    return ($https ? 'https' : 'http') . '://' . $host . '/' . ltrim(rutaPublica($ruta), '/');
}

function telefonoWhatsapp(string $telefono): string
{
    $digitos = preg_replace('/\D/', '', $telefono) ?? '';
    if (str_starts_with($digitos, '51') && strlen($digitos) === 11 && $digitos[2] === '9') {
        return $digitos;
    }
    if (strlen($digitos) === 9 && str_starts_with($digitos, '9')) {
        return '51' . $digitos;
    }

    return '';
}

function envioDeComprobante(string $tipo, string $serie, string $numero, string $documento, string $telefono = ''): ?array
{
    $consulta = enlaceConsultaComprobante($tipo, $serie, $numero, $documento);
    if ($consulta === null) {
        return null;
    }
    $visible = textoDeNumeroVenta($serie, $numero);
    $pdf = $consulta . '&descargar=pdf';
    $destino = telefonoWhatsapp($telefono);
    $base = $destino === '' ? 'https://wa.me/?text=' : 'https://wa.me/' . $destino . '?text=';

    return [
        'consulta' => $consulta,
        'pdf' => $pdf,
        'nombrePdf' => $visible . '.pdf',
        'whatsappConsulta' => $base . rawurlencode('Comprobante ' . $visible . '. Consulte y descargue sus archivos: ' . $consulta),
        'whatsappPdf' => $base . rawurlencode('Comprobante ' . $visible . '. Descargue el PDF: ' . $pdf),
        'textoPdf' => 'Comprobante ' . $visible . '. Descargue el PDF: ' . $pdf,
    ];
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

function datosDeVentaParaSunat($conexion, string $id, string $tipo, int $sucursal, int $empresaId): ?array
{
    $id = trim($id);
    if ($id === '' || strlen($id) > 50 || ($tipo !== '01' && $tipo !== '03')) {
        return null;
    }

    $sql = "SELECT TOP 1 d.vSerie, d.vNumDoc, d.sdFecDoc, d.sdFecVen, d.vClient, d.vDirecc, d.vDocIDE, d.vTipOpe,
                   d.nGravado, d.nInafec, d.nExoner, d.nValIGV, d.nPorIGV, d.nDscTot, d.nTotal, d.nSaldos, d.nValPerc,
                   CAST(d.siCredit AS int) AS siCredit,
                   mon.vDescri AS moneda, mon.vAbrevi AS monedaAbrev,
                   CAST(per.siTipDoc AS int) AS tipoDocCliente, per.vDocIDE AS docPersona
            FROM DVGeneral d
            LEFT JOIN SGTipVar mon ON mon.vParent = 'TipMon' AND mon.vCodAlt = CAST(d.siTipMon AS varchar(10))
            LEFT JOIN PEMaePer per ON per.iCodPer = d.iCodPer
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

    $empresa = buscarEmpresa($conexion, $empresaId);
    $emisor = $empresa['datos'] ?? [];
    [$fecha, $hora] = fechaHoraSunat($fila['sdFecDoc'] ?? '');
    [$vencimiento] = fechaHoraSunat($fila['sdFecVen'] ?? '');
    $documento = trim((string) ($fila['vDocIDE'] ?? ''));
    if ($documento === '') {
        $documento = trim((string) ($fila['docPersona'] ?? ''));
    }
    $lineas = [];
    foreach (lineasDeVenta($conexion, $id) as $linea) {
        $lineas[] = [
            'codigo' => $linea['codigo'],
            'descripcion' => $linea['descripcion'],
            'unidad' => $linea['unidad'],
            'tipo' => $linea['tipo'],
            'cantidad' => $linea['cantidad'],
            'precio' => $linea['precio'],
            'valor' => $linea['subtotal'],
            'igv' => $linea['igv'],
            'gratis' => $linea['gratis'],
        ];
    }

    return [
        'tipo' => $tipo,
        'serie' => trim((string) ($fila['vSerie'] ?? '')),
        'numero' => trim((string) ($fila['vNumDoc'] ?? '')),
        'fecha' => $fecha,
        'hora' => $hora,
        'moneda' => trim((string) ($fila['moneda'] ?? '')),
        'monedaAbrev' => trim((string) ($fila['monedaAbrev'] ?? '')),
        'operacion' => trim((string) ($fila['vTipOpe'] ?? '')),
        'tasaIgv' => (float) ($fila['nPorIGV'] ?? 0),
        'gravado' => (float) ($fila['nGravado'] ?? 0),
        'inafecto' => (float) ($fila['nInafec'] ?? 0),
        'exonerado' => (float) ($fila['nExoner'] ?? 0),
        'igv' => (float) ($fila['nValIGV'] ?? 0),
        'descuento' => (float) ($fila['nDscTot'] ?? 0),
        'total' => (float) ($fila['nTotal'] ?? 0),
        'percepcion' => (float) ($fila['nValPerc'] ?? 0),
        'credito' => (int) ($fila['siCredit'] ?? 0) === 1,
        'cuota' => (float) ($fila['nSaldos'] ?? 0),
        'vencimiento' => $vencimiento,
        'emisor' => [
            'ruc' => (string) ($emisor['ruc'] ?? ''),
            'razon' => (string) ($emisor['razon'] ?? ''),
            'comercial' => (string) ($emisor['comercial'] ?? ''),
            'direccion' => (string) ($emisor['direccion'] ?? ''),
            'departamento' => (string) ($emisor['departamento'] ?? ''),
            'provincia' => (string) ($emisor['provincia'] ?? ''),
            'distrito' => (string) ($emisor['distrito'] ?? ''),
            'ubigeo' => (string) ($emisor['ubigeo'] ?? ''),
        ],
        'cliente' => [
            'tipo' => (int) ($fila['tipoDocCliente'] ?? 0),
            'numero' => $documento,
            'nombre' => trim((string) ($fila['vClient'] ?? '')),
            'direccion' => trim((string) ($fila['vDirecc'] ?? '')),
        ],
        'lineas' => $lineas,
    ];
}

function fechaHoraSunat(mixed $valor): array
{
    if ($valor instanceof DateTimeInterface) {
        return [$valor->format('Y-m-d'), $valor->format('H:i:s')];
    }
    $fecha = date_create(trim((string) $valor));
    if ($fecha === false) {
        return ['', '00:00:00'];
    }

    return [$fecha->format('Y-m-d'), $fecha->format('H:i:s')];
}

function buscarVenta($conexion, string $id, string $tipo, int $sucursal): ?array
{
    $id = trim($id);
    if ($id === '' || strlen($id) > 50) {
        return null;
    }

    $sql = "SELECT TOP 1 d.vCodDV, d.vSerie, d.vNumDoc, LTRIM(RTRIM(d.vTipDoc)) AS vTipDoc, d.sdFecDoc, d.vClient, d.vDirecc, d.vDocIDE,
                   d.nGravado, d.nInafec, d.nExoner, d.nDscTot, d.nValIGV, d.nPorIGV, d.nTotal,
                   CAST(d.siTipEst AS int) AS siTipEst, CAST(d.siCredit AS int) AS siCredit, e.vDescri AS estado,
                   mon.vDescri AS moneda, mon.vAbrevi AS monedaAbrev, ig.vDescri AS tipoIgv,
                   cpe.vStatus AS sunatEstado, cpe.vStatusCDR AS sunatCodigo, cpe.vHash AS sunatHash,
                   CAST(per.siTipDoc AS int) AS tipoDocCliente, per.vDocIDE AS docPersona, per.vTelfns AS telefono,
                   baja.vMotivo AS bajaMotivo, baja.vStatus AS bajaEstado, baja.vStatusCDR AS bajaCodigo
            FROM DVGeneral d
            LEFT JOIN SGTipVar e ON e.vParent = 'TipEstDoc' AND e.vCodAlt = CAST(d.siTipEst AS varchar(10))
            LEFT JOIN SGTipVar mon ON mon.vParent = 'TipMon' AND mon.vCodAlt = CAST(d.siTipMon AS varchar(10))
            LEFT JOIN SGTipVar ig ON ig.vParent = 'TipIgv' AND ig.vCodAlt = CAST(d.siTipIGV AS varchar(10))
            LEFT JOIN PEMaePer per ON per.iCodPer = d.iCodPer
            LEFT JOIN DVCPE cpe ON cpe.iCodDoc = d.vCodDV AND cpe.TipDoc = LTRIM(RTRIM(d.vTipDoc))
            OUTER APPLY (
                SELECT TOP 1 vMotivo, vStatus, vStatusCDR
                FROM DVCpeCba
                WHERE iCodDoc = d.vCodDV AND TipDoc = LTRIM(RTRIM(d.vTipDoc))
                ORDER BY siOrden DESC
            ) baja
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
            'subtotal' => (float) ($fila['nSubTot'] ?? 0),
            'igv' => (float) ($fila['nValIGV'] ?? 0),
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
    $domicilioId = 0;
    $domicilios = listarDomicilios($conexion, (int) $fila['iCodPer']);
    foreach ($domicilios as $domicilio) {
        if (!$domicilio['activo']) {
            continue;
        }
        $domicilioId = (int) $domicilio['id'];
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
            'id' => (int) $fila['iCodPer'],
            'domicilio' => $domicilioId,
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

function grabarDocumentoDeVenta($conexion, array $entrada, array $menu, array $sede, array $usuario): array
{
    $tipo = codigoDeTipoVenta((int) $menu['tipo']);
    $sucursal = (int) ($sede['id'] ?? 0);
    $empresa = (int) ($sede['empresa'] ?? 0);
    $serieTexto = strtoupper(trim((string) ($entrada['serie'] ?? '')));
    $movimiento = (int) ($entrada['movimiento'] ?? 0);
    $fecha = fechaDeFiltroAlmacen($entrada['fecha'] ?? '');
    $ruc = preg_replace('/\D/', '', (string) ($entrada['ruc'] ?? '')) ?? '';
    $dias = (int) ($entrada['dias'] ?? 0);
    $condicion = (int) ($entrada['condicion'] ?? 0);
    $operacion = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($entrada['operacion'] ?? '')) ?? '', 0, 4));
    if ($fecha === '') {
        return ['ok' => false, 'mensaje' => 'Indica la fecha del documento.'];
    }
    if ($dias < 0 || $dias > 999) {
        return ['ok' => false, 'mensaje' => 'Los dias de la condicion no son validos.'];
    }
    if ($condicion < 0 || $condicion > 255) {
        return ['ok' => false, 'mensaje' => 'Elige la condicion.'];
    }
    if (!preg_match('/^\d{11}$/', $ruc)) {
        return ['ok' => false, 'mensaje' => 'Indica el RUC del cliente.'];
    }

    $cliente = buscarClientePorDocumento($conexion, $ruc);
    if ($cliente === null) {
        return ['ok' => false, 'mensaje' => 'No se pudo consultar el cliente.'];
    }
    if (!$cliente['encontrado'] || (int) ($cliente['cliente']['id'] ?? 0) < 1) {
        return ['ok' => false, 'mensaje' => 'El cliente no esta registrado.'];
    }

    $preparadas = prepararLineasParaGrabar($entrada['lineas'] ?? []);
    if (!$preparadas['ok']) {
        return $preparadas;
    }

    $elegida = null;
    foreach (seriesDeDocumento($conexion, $sucursal, (int) $menu['clase'], (int) $menu['tipo']) as $item) {
        if ($item['serie'] === $serieTexto && ($movimiento === 0 || (int) $item['movimiento'] === $movimiento)) {
            $elegida = $item;
            break;
        }
    }
    if ($elegida === null) {
        return ['ok' => false, 'mensaje' => 'Elige una serie configurada para este documento.'];
    }

    $tasa = tasaIgvDeSede($conexion, $sede);
    $importes = importesDeVenta($preparadas['lineas'], $tasa);
    if ($importes['total'] > 999999999.999) {
        return ['ok' => false, 'mensaje' => 'El total del documento es demasiado grande.'];
    }

    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo grabar el documento.'];
    }

    $serieFila = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iNumDoc, CAST(siTipIGV AS int) AS siTipIGV, CAST(siTipMon AS int) AS siTipMon
         FROM SGSeries WITH (UPDLOCK, HOLDLOCK)
         WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ? AND siTipMov = ?',
        [$sucursal, (int) $menu['clase'], (int) $menu['tipo'], $elegida['serie'], (int) $elegida['movimiento']]
    );
    $serieDatos = $serieFila ? sqlsrv_fetch_array($serieFila, SQLSRV_FETCH_ASSOC) : false;
    if ($serieFila) {
        sqlsrv_free_stmt($serieFila);
    }
    if ($serieDatos === false || $serieDatos === null) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo leer la serie.');
    }

    $ultimo = sqlsrv_query(
        $conexion,
        "SELECT ISNULL(MAX(CASE WHEN vNumDoc NOT LIKE '%[^0-9]%' AND LTRIM(RTRIM(vNumDoc)) <> '' THEN CAST(vNumDoc AS bigint) ELSE 0 END), 0) AS numero
         FROM DVGeneral WITH (UPDLOCK, HOLDLOCK)
         WHERE siCodSuc = ? AND vTipDoc = ? AND vSerie = ?",
        [$sucursal, $tipo, $elegida['serie']]
    );
    $ultimoFila = $ultimo ? sqlsrv_fetch_array($ultimo, SQLSRV_FETCH_ASSOC) : false;
    if ($ultimo) {
        sqlsrv_free_stmt($ultimo);
    }
    if ($ultimoFila === false || $ultimoFila === null) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo leer el correlativo.');
    }
    $numero = max((int) $serieDatos['iNumDoc'], (int) $ultimoFila['numero']) + 1;
    if ($numero < 1 || $numero > 99999999999) {
        return fallarGrabadoDeVenta($conexion, 'El correlativo de la serie ya no tiene espacio.');
    }
    $numeroDoc = str_pad((string) $numero, 11, '0', STR_PAD_LEFT);
    $codigo = 'DV' . $sucursal . $tipo . $elegida['serie'] . $numeroDoc;
    if (strlen($codigo) > 50 || strlen($codigo) + 3 > 35) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo armar el codigo del documento.');
    }

    $vencimiento = new DateTime($fecha);
    $cancelacion = clone $vencimiento;
    if ($dias > 0) {
        $vencimiento->modify('+' . $dias . ' days');
    }
    $credito = $dias > 0 ? 1 : 0;
    $persona = $cliente['cliente'];
    $usuarioId = (int) ($usuario['id'] ?? 0);
    if ($usuarioId < 0 || $usuarioId > 255) {
        return fallarGrabadoDeVenta($conexion, 'El usuario no puede grabar documentos.');
    }

    $cabecera = sqlsrv_query(
        $conexion,
        "INSERT INTO DVGeneral (
            vCodDV, iCodEmp, iCodExt, iCodPer, iCodDom, siCodSuc, siCodUsu, siTipEst, siTipStk, bActivo, vTipOpe, vTipDoc,
            siTipDes, siTipCon, siCredit, vSerie, vNumDoc, vClient, vDirecc, sdFecDoc, sdFecReg, sdFecVen, sdFecCan, vDocIDE,
            nDscTot, nCargo, nGravado, nExoner, nValIGV, nPorIGV, nInafec, siTipIGV, siTipMon, siTipCar, vPoDsc, nSaldos, nTotal,
            nTipCam, nValPerc, nPorPerc, nSubPerc, iCodVen, bPrint, vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP, F1
         ) VALUES (
            ?, ?, 0, ?, ?, ?, ?, 1, 0, 1, ?, ?,
            0, ?, ?, ?, ?, ?, ?, ?, GETDATE(), ?, ?, ?,
            0, 0, ?, 0, ?, ?, 0, ?, ?, 0, '', ?, ?,
            0, 0, 0, 0, ?, 0, ?, GETDATE(), '', '', '', 1
         )",
        [
            $codigo,
            $empresa,
            (int) $persona['id'],
            (int) $persona['domicilio'],
            $sucursal,
            $usuarioId,
            $operacion,
            $tipo,
            $condicion,
            $credito,
            $elegida['serie'],
            $numeroDoc,
            substr((string) $persona['nombre'], 0, 100),
            substr((string) $persona['direccion'], 0, 150),
            $fecha . ' 00:00:00',
            $vencimiento->format('Y-m-d') . ' 00:00:00',
            $cancelacion->format('Y-m-d') . ' 00:00:00',
            substr($ruc, 0, 11),
            $importes['gravado'],
            $importes['igv'],
            $tasa,
            (int) $serieDatos['siTipIGV'],
            (int) $serieDatos['siTipMon'],
            $credito === 1 ? $importes['total'] : 0,
            $importes['total'],
            (int) ($usuario['vendedor'] ?? 0),
            substr(trim((string) ($usuario['usuario'] ?? '')), 0, 30),
        ]
    );
    if ($cabecera === false) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo grabar el documento.');
    }
    sqlsrv_free_stmt($cabecera);

    $orden = 1;
    foreach ($importes['lineas'] as $linea) {
        $unidadOk = sqlsrv_query(
            $conexion,
            'SELECT TOP 1 iCodUnd FROM SGUnidad WHERE iCodUnd = ? AND iCodArt = ? AND CAST(bActivo AS int) = 1',
            [$linea['unidad'], $linea['articulo']]
        );
        $unidadFila = $unidadOk ? sqlsrv_fetch_array($unidadOk, SQLSRV_FETCH_ASSOC) : false;
        if ($unidadOk) {
            sqlsrv_free_stmt($unidadOk);
        }
        if ($unidadFila === false || $unidadFila === null) {
            return fallarGrabadoDeVenta($conexion, 'Hay una linea cuyo producto o unidad ya no esta activo.');
        }
        $codigoItem = $codigo . $orden;
        $guardado = sqlsrv_query(
            $conexion,
            "INSERT INTO DVItem (
                vCodItV, vCodDV, cCuenta, iCodPack, iCodArt, iCodUnd, bPack, bEdit, bGratis, siGroup, cGroup, iItems,
                nCtoRpS, nCtoRpD, nCtoPrS, nCtoPrD, nCantid, nKardex, tiPrecio, nPrecio, vDscto, nStock, nSubTot, nValIGV,
                bKardex, vDocAnt, vDocPos, iCodVen, F1
             ) VALUES (
                ?, ?, '', 0, ?, ?, 0, 0, ?, 0, '', ?,
                0, 0, 0, 0, ?, 0, 0, ?, '', 0, ?, ?,
                0, '', '', ?, 1
             )",
            [
                $codigoItem,
                $codigo,
                $linea['articulo'],
                $linea['unidad'],
                $linea['gratis'] ? 1 : 0,
                $orden,
                $linea['cantidad'],
                $linea['precio'],
                $linea['subtotal'],
                $linea['igv'],
                (int) ($usuario['vendedor'] ?? 0),
            ]
        );
        if ($guardado === false) {
            return fallarGrabadoDeVenta($conexion, 'No se pudo grabar una linea del documento.');
        }
        sqlsrv_free_stmt($guardado);

        if ($linea['referencia'] !== '' || $linea['observacion'] !== '') {
            $extra = sqlsrv_query(
                $conexion,
                "INSERT INTO ExtraItem (
                    iCodDoc, vCodItem, tiClsDoc, vDLItem, iCodLote, siItem, vRefere, vObserv,
                    Kilometraje, CostoTn, PesoReal, PesoPactado, Ruta1, Ruta2, F1
                 ) VALUES (?, ?, 1, '', 0, ?, ?, ?, 0, 0, 0, 0, 0, 0, 1)",
                [$codigo, $codigoItem, $orden, $linea['referencia'], $linea['observacion']]
            );
            if ($extra === false) {
                return fallarGrabadoDeVenta($conexion, 'No se pudo grabar el texto de una linea.');
            }
            sqlsrv_free_stmt($extra);
        }
        $orden++;
    }

    $serieActualizada = sqlsrv_query(
        $conexion,
        'UPDATE SGSeries SET iNumDoc = ? WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ? AND siTipMov = ?',
        [$numero, $sucursal, (int) $menu['clase'], (int) $menu['tipo'], $elegida['serie'], (int) $elegida['movimiento']]
    );
    if ($serieActualizada === false) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo actualizar la serie.');
    }
    sqlsrv_free_stmt($serieActualizada);
    sqlsrv_commit($conexion);

    return [
        'ok' => true,
        'id' => $codigo,
        'numero' => $elegida['serie'] . '-' . $numero,
    ];
}

function prepararLineasParaGrabar(mixed $filas): array
{
    if (!is_array($filas) || $filas === []) {
        return ['ok' => false, 'mensaje' => 'El documento no tiene detalle.'];
    }
    $lineas = [];
    foreach ($filas as $fila) {
        if (!is_array($fila)) {
            continue;
        }
        $articulo = (int) ($fila['articulo'] ?? 0);
        $unidad = (int) ($fila['unidad'] ?? 0);
        $cantidad = numeroDeCelda((string) ($fila['cantidad'] ?? ''));
        $precio = numeroDeCelda((string) ($fila['precio'] ?? ''));
        if ($articulo < 1 && ($cantidad === null || $cantidad == 0.0) && ($precio === null || $precio == 0.0)) {
            continue;
        }
        if ($articulo < 1 || $unidad < 1) {
            return ['ok' => false, 'mensaje' => 'Hay una linea sin producto o sin unidad.'];
        }
        if ($cantidad === null || $cantidad <= 0) {
            return ['ok' => false, 'mensaje' => 'Hay una linea con cantidad cero.'];
        }
        if ($precio === null || $precio < 0) {
            return ['ok' => false, 'mensaje' => 'Hay una linea con precio invalido.'];
        }
        $lineas[] = [
            'articulo' => $articulo,
            'unidad' => $unidad,
            'cantidad' => round($cantidad, 6),
            'precio' => round($precio, 6),
            'gratis' => (int) ($fila['gratis'] ?? 0) === 1 || ($fila['gratis'] ?? false) === true,
            'referencia' => substr(trim((string) ($fila['referencia'] ?? '')), 0, 100),
            'observacion' => substr(trim((string) ($fila['observacion'] ?? '')), 0, 1000),
        ];
        if (count($lineas) > 200) {
            return ['ok' => false, 'mensaje' => 'El documento tiene demasiadas lineas.'];
        }
    }
    if ($lineas === []) {
        return ['ok' => false, 'mensaje' => 'El documento no tiene detalle.'];
    }

    return ['ok' => true, 'lineas' => $lineas];
}

function tasaIgvDeSede($conexion, array $sede): float
{
    $sucursal = buscarSucursal($conexion, (int) ($sede['empresa'] ?? 0), (int) ($sede['id'] ?? 0));
    $tasa = is_array($sucursal) ? (float) ($sucursal['datos']['igv'] ?? 18) : 18.0;
    if ($tasa < 0 || $tasa > 99.999) {
        return 18.0;
    }

    return $tasa;
}

function importesDeVenta(array $lineas, float $tasa): array
{
    $factor = $tasa > 0 ? $tasa / 100 : 0.0;
    $gravado = 0.0;
    $igv = 0.0;
    $total = 0.0;
    foreach ($lineas as $indice => $linea) {
        $importe = round($linea['cantidad'] * $linea['precio'], 2);
        if ($linea['gratis']) {
            $lineas[$indice]['subtotal'] = 0.0;
            $lineas[$indice]['igv'] = 0.0;
            continue;
        }
        $subtotal = $factor > 0 ? round($importe / (1 + $factor), 6) : $importe;
        $impuesto = round($importe - $subtotal, 6);
        $lineas[$indice]['subtotal'] = $subtotal;
        $lineas[$indice]['igv'] = $impuesto;
        $gravado = round($gravado + $subtotal, 3);
        $igv = round($igv + $impuesto, 3);
        $total = round($total + $importe, 3);
    }

    return [
        'lineas' => $lineas,
        'gravado' => $gravado,
        'igv' => $igv,
        'total' => $total,
    ];
}

function fallarGrabadoDeVenta($conexion, string $mensaje): array
{
    sqlsrv_rollback($conexion);

    return ['ok' => false, 'mensaje' => $mensaje];
}

function anularDocumentoDeVenta($conexion, string $id, string $tipo, int $sucursal, int $empresaId, string $motivo): array
{
    if ($tipo !== '01' && $tipo !== '03') {
        return ['ok' => false, 'mensaje' => 'Este documento no se anula con comunicacion de baja.'];
    }
    $documento = buscarVenta($conexion, $id, $tipo, $sucursal);
    if ($documento === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro el documento.'];
    }
    if ((int) $documento['siTipEst'] !== 1) {
        return ['ok' => false, 'mensaje' => 'Solo se puede anular un documento en estado normal.'];
    }
    if (!cpeAceptadoSunat($conexion, $id, $tipo)) {
        if (!cpeEnviadoSunat($conexion, $id, $tipo)) {
            return ['ok' => false, 'mensaje' => 'No se puede anular este documento. Primero hay que enviarlo a SUNAT. Luego se podra dar de baja.'];
        }
        $marcado = marcarVentaAnulada($conexion, $id, $tipo, $sucursal);
        if (!$marcado['ok']) {
            return $marcado;
        }

        return ['ok' => true, 'mensaje' => 'Se anulo el documento. SUNAT no lo habia aceptado, por eso no se genero la comunicacion de baja.'];
    }

    $motivo = motivoDeBaja($motivo);
    if ($motivo === '') {
        return ['ok' => false, 'mensaje' => 'Indica el motivo de la baja.'];
    }
    $empresa = buscarEmpresa($conexion, $empresaId);
    $emisor = is_array($empresa) ? ($empresa['datos'] ?? []) : [];
    [$emision] = fechaHoraSunat($documento['sdFecDoc'] ?? '');
    $fechaBaja = (new DateTime('today'))->format('Y-m-d');
    $orden = siguienteOrdenDeBaja($conexion, $fechaBaja);
    if ($orden === null) {
        return ['ok' => false, 'mensaje' => 'No se pudo numerar la comunicacion de baja.'];
    }
    $xml = xmlDeBajaSunat($emisor, [
        'tipo' => $tipo,
        'serie' => (string) ($documento['vSerie'] ?? ''),
        'numero' => (string) ($documento['vNumDoc'] ?? ''),
        'fecha' => $emision,
    ], $orden, $motivo, $fechaBaja);
    if (!$xml['ok']) {
        return $xml;
    }
    $certificado = certificadoDeEmpresa($conexion, $empresaId);
    if (!$certificado['ok']) {
        return $certificado;
    }
    $firmado = firmarXmlConCertificado((string) $xml['xml'], (string) $certificado['base64'], (string) $certificado['clave'], 'SIGN-' . (string) ($emisor['ruc'] ?? ''));
    if (!$firmado['ok']) {
        return $firmado;
    }
    $zip = empaquetarXmlFirmado((string) $xml['nombre'], (string) $firmado['xml']);
    if (!$zip['ok']) {
        return $zip;
    }
    foreach ([
        ['xml', (string) $xml['nombre'], (string) $xml['xml']],
        ['firmado', (string) $xml['nombre'], (string) $firmado['xml']],
        ['zip', (string) $zip['nombre'], (string) $zip['contenido']],
    ] as [$carpeta, $nombre, $contenido]) {
        $guardado = guardarArchivoComprobante($carpeta, $nombre, $contenido);
        if (!$guardado['ok']) {
            return $guardado;
        }
    }
    $acceso = accesoFacturacionSunat($conexion, $empresaId);
    if (!$acceso['ok']) {
        return $acceso;
    }
    $destino = urlEnvioFacturaSunat($acceso);
    if (!$destino['ok']) {
        return $destino;
    }
    $envio = enviarResumenSunat((string) $destino['url'], (string) $acceso['usuario'], (string) $acceso['clave'], (string) $zip['nombre'], (string) $zip['contenido']);
    if (($envio['cdr'] ?? '') !== '') {
        $cdr = guardarArchivoComprobante('cdr', (string) $envio['nombreCdr'], (string) $envio['cdr']);
        if (!$cdr['ok']) {
            return $cdr;
        }
    }
    $registro = guardarComunicacionDeBaja(
        $conexion,
        $id,
        $tipo,
        $sucursal,
        $orden,
        (string) $xml['motivo'],
        substr(textoXmlLocal((string) $firmado['xml'], 'DigestValue'), 0, 50),
        (string) ($envio['ticket'] ?? ''),
        $envio
    );
    if (!$registro['ok']) {
        return $registro;
    }
    if (!$envio['ok']) {
        return ['ok' => false, 'mensaje' => (string) ($envio['mensaje'] ?? 'SUNAT no acepto la comunicacion de baja.')];
    }

    return ['ok' => true, 'mensaje' => 'Se anulo el documento. ' . (string) $envio['mensaje']];
}

function siguienteOrdenDeBaja($conexion, string $fecha): ?int
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT ISNULL(MAX(siOrden), 0) AS maximo FROM DVCpeCba WHERE sdFecCba >= ? AND sdFecCba < DATEADD(day, 1, ?)',
        [$fecha . ' 00:00:00', $fecha . ' 00:00:00']
    );
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    $orden = (int) ($fila['maximo'] ?? 0) + 1;

    return $orden > 999 ? null : $orden;
}

function marcarVentaAnulada($conexion, string $id, string $tipo, int $sucursal): array
{
    $resultado = sqlsrv_query(
        $conexion,
        'UPDATE DVGeneral SET siTipEst = 5, sdFecCan = GETDATE() WHERE vCodDV = ? AND siCodSuc = ? AND vTipDoc = ? AND bActivo = 1 AND siTipEst = 1',
        [$id, $sucursal, $tipo]
    );
    if ($resultado === false || sqlsrv_rows_affected($resultado) !== 1) {
        if ($resultado) {
            sqlsrv_free_stmt($resultado);
        }

        return ['ok' => false, 'mensaje' => 'No se pudo anular el documento.'];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true];
}

function guardarComunicacionDeBaja($conexion, string $id, string $tipo, int $sucursal, int $orden, string $motivo, string $hash, string $ticket, array $envio): array
{
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar la comunicacion de baja.'];
    }
    $aceptada = !empty($envio['ok']) && (string) ($envio['codigo'] ?? '') === '0';
    $constancia = ($envio['cdr'] ?? '') !== '' ? 'OK' : '';
    $insertado = sqlsrv_query(
        $conexion,
        'INSERT INTO DVCpeCba (
            iCodDoc, TipDoc, sdFecCba, siOrden, vHash, vTXT, vXML, vCDR, vPDF, vEnv, vFTP, vStatus, vStatusCDR, bCsv, vMotivo, iCodId
         ) VALUES (?, ?, GETDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)',
        [
            $id,
            $tipo,
            $orden,
            substr($hash, 0, 50),
            'OK',
            'OK',
            $constancia,
            '',
            $constancia === 'OK' || $aceptada ? 'OK' : '',
            '',
            substr(trim((string) ($envio['mensaje'] ?? '')), 0, 500),
            substr(trim((string) ($envio['codigo'] ?? '')), 0, 50),
            substr($motivo, 0, 50),
            substr($ticket, 0, 50),
        ]
    );
    if ($insertado === false) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo guardar la comunicacion de baja.');
    }
    sqlsrv_free_stmt($insertado);
    if ($aceptada) {
        $marcado = marcarVentaAnulada($conexion, $id, $tipo, $sucursal);
        if (!$marcado['ok']) {
            return fallarGrabadoDeVenta($conexion, (string) $marcado['mensaje']);
        }
        $estado = marcarCpeDadoDeBaja($conexion, $id, $tipo, (string) ($envio['mensaje'] ?? ''));
        if (!$estado['ok']) {
            return fallarGrabadoDeVenta($conexion, (string) $estado['mensaje']);
        }
    }
    if (!sqlsrv_commit($conexion)) {
        return fallarGrabadoDeVenta($conexion, 'No se pudo confirmar la comunicacion de baja.');
    }

    return ['ok' => true];
}

function marcarCpeDadoDeBaja($conexion, string $id, string $tipo, string $mensaje): array
{
    $texto = trim($mensaje);
    if (stripos($texto, 'Dado de baja') !== 0) {
        $texto = trim('Dado de baja. ' . $texto);
    }
    $texto = substr($texto, 0, 500);
    $resultado = sqlsrv_query(
        $conexion,
        "UPDATE DVCPE SET vStatus = ?, vStatusCDR = 'BAJA' WHERE iCodDoc = ? AND TipDoc = ?",
        [$texto, $id, $tipo]
    );
    if ($resultado === false || sqlsrv_rows_affected($resultado) < 1) {
        if ($resultado) {
            sqlsrv_free_stmt($resultado);
        }

        return ['ok' => false, 'mensaje' => 'No se pudo actualizar el estado SUNAT del comprobante dado de baja.'];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true];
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
