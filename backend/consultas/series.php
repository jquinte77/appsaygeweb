<?php

function clasesDeSerie(): array
{
    return [
        1 => ['nombre' => 'Venta', 'padre' => 'Doc_Venta'],
        3 => ['nombre' => 'Almacen', 'padre' => 'Doc_Almacen'],
        5 => ['nombre' => 'Banco', 'padre' => 'Doc_Banco'],
    ];
}

function opcionDeSerie($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '0901') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu,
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
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
    ];
}

function filtrosDeSeries(array $entrada): array
{
    $sucursal = trim((string) ($entrada['sucursal'] ?? ''));
    $clase = trim((string) ($entrada['clase'] ?? ''));
    $tipo = trim((string) ($entrada['tipo'] ?? ''));

    return [
        'sucursal' => preg_match('/^\d+$/', $sucursal) ? $sucursal : '',
        'clase' => preg_match('/^\d+$/', $clase) ? $clase : '',
        'tipo' => preg_match('/^\d+$/', $tipo) ? $tipo : '',
    ];
}

function nombresDeTipoSerie($conexion): array
{
    $padres = [];
    foreach (clasesDeSerie() as $clase => $datos) {
        $padres[$datos['padre']] = $clase;
    }
    $lista = "'" . implode("','", array_keys($padres)) . "'";
    $resultado = sqlsrv_query(
        $conexion,
        "SELECT vParent, vCodAlt, vDescri, vAbrevi FROM SGTipVar WHERE vParent IN ($lista)"
    );
    $nombres = [];
    if ($resultado === false) {
        return $nombres;
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) $fila['vCodAlt']);
        $clase = $padres[trim((string) $fila['vParent'])] ?? 0;
        if ($clase === 0 || !preg_match('/^\d+$/', $codigo)) {
            continue;
        }
        $nombres[$clase][(int) $codigo] = [
            'nombre' => trim((string) $fila['vDescri']),
            'abrev' => trim((string) $fila['vAbrevi']),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $nombres;
}

function completarFiltrosDeSerie(array $filtros, array $catalogo, int $sede): array
{
    $sucursales = [];
    foreach ($catalogo['sucursales'] as $item) {
        $sucursales[] = (string) $item['id'];
    }
    if (!in_array($filtros['sucursal'], $sucursales, true)) {
        $filtros['sucursal'] = in_array((string) $sede, $sucursales, true) ? (string) $sede : ($sucursales[0] ?? '');
    }

    $clases = [];
    foreach ($catalogo['tipos'] as $item) {
        $clases[(string) $item['clase']] = true;
    }
    if (!isset($clases[$filtros['clase']])) {
        $filtros['clase'] = (string) (array_key_first($clases) ?? '');
    }

    $tipos = [];
    foreach ($catalogo['tipos'] as $item) {
        if ((string) $item['clase'] === $filtros['clase']) {
            $tipos[] = (string) $item['id'];
        }
    }
    if (!in_array($filtros['tipo'], $tipos, true)) {
        $filtros['tipo'] = $tipos[0] ?? '';
    }

    return $filtros;
}

function listarSeries($conexion, int $empresa, int $sede, int $pagina, array $filtros, int $porPagina = 40): ?array
{
    $porPagina = max(1, $porPagina);
    $nombres = nombresDeTipoSerie($conexion);
    $catalogo = catalogoDeSeries($conexion, $empresa, $nombres);
    $filtros = completarFiltrosDeSerie($filtros, $catalogo, $sede);
    $where = [];
    $parametros = [];
    if ($filtros['sucursal'] !== '') {
        $where[] = 's.siCodSuc = ?';
        $parametros[] = (int) $filtros['sucursal'];
    }
    if ($filtros['clase'] !== '') {
        $where[] = 's.siClsDoc = ?';
        $parametros[] = (int) $filtros['clase'];
    }
    if ($filtros['tipo'] !== '') {
        $where[] = 's.siTipDoc = ?';
        $parametros[] = (int) $filtros['tipo'];
    }
    $filtroSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    $conteo = sqlsrv_query(
        $conexion,
        'SELECT COUNT(*) AS total FROM SGSeries s' . $filtroSql,
        $parametros
    );
    if ($conteo === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($conteo, SQLSRV_FETCH_ASSOC);
    $total = (int) ($fila['total'] ?? 0);
    sqlsrv_free_stmt($conteo);

    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;

    $sql = 'SELECT s.siCodSuc, su.vDescri AS sucursal, s.siClsDoc, s.siTipDoc, s.iSerie, s.iNumDoc,
                   s.siTipMov, s.cPerson, s.siItems, CAST(s.bVisible AS int) AS visible,
                   CAST(s.bDefault AS int) AS defecto
            FROM SGSeries s
            LEFT JOIN SGSucsal su ON su.iCodEmp = ? AND su.siCodSuc = s.siCodSuc
            ' . $filtroSql . '
            ORDER BY s.siClsDoc, s.siTipDoc, s.siCodSuc, s.iSerie, s.siTipMov
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, array_merge([$empresa], $parametros, [$desde, $porPagina]));
    if ($resultado === false) {
        return null;
    }
    $filas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $info = $nombres[(int) $fila['siClsDoc']][(int) $fila['siTipDoc']] ?? ['nombre' => '', 'abrev' => ''];
        $fila['tipoNombre'] = $info['nombre'];
        $fila['tipoAbrev'] = $info['abrev'];
        $filas[] = $fila;
    }
    sqlsrv_free_stmt($resultado);

    return [
        'filas' => $filas,
        'total' => $total,
        'pagina' => $pagina,
        'paginas' => $paginas,
        'porPagina' => $porPagina,
        'filtros' => $filtros,
        'catalogo' => $catalogo,
    ];
}

function catalogoDeSeries($conexion, int $empresa, array $nombres): array
{
    $sucursales = [];
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT DISTINCT s.siCodSuc, su.vDescri
         FROM SGSeries s
         LEFT JOIN SGSucsal su ON su.iCodEmp = ? AND su.siCodSuc = s.siCodSuc
         ORDER BY s.siCodSuc',
        [$empresa]
    );
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $sucursales[] = [
                'id' => (int) $fila['siCodSuc'],
                'nombre' => trim((string) ($fila['vDescri'] ?? '')),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    $tipos = [];
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT DISTINCT siClsDoc, siTipDoc FROM SGSeries ORDER BY siClsDoc, siTipDoc'
    );
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $clase = (int) $fila['siClsDoc'];
            $tipo = (int) $fila['siTipDoc'];
            $tipos[] = [
                'clase' => $clase,
                'id' => $tipo,
                'nombre' => $nombres[$clase][$tipo]['nombre'] ?? '',
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    return [
        'sucursales' => $sucursales,
        'tipos' => $tipos,
    ];
}

function urlListadoSeries(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}

function datosDeSerie(array $entrada, bool $esNuevo = false): array
{
    $items = trim((string) ($entrada['items'] ?? ''));
    $moneda = trim((string) ($entrada['moneda'] ?? ''));
    $igv = trim((string) ($entrada['igv'] ?? ''));
    $tipoInterno = trim((string) ($entrada['tipo_interno'] ?? ''));

    return [
        'sucursal' => trim((string) ($entrada['sucursal'] ?? '')),
        'clase' => trim((string) ($entrada['clase'] ?? '')),
        'tipo' => trim((string) ($entrada['tipo'] ?? '')),
        'serie' => textoMayusculas($entrada['serie'] ?? '', 5),
        'movimiento' => trim((string) ($entrada['movimiento'] ?? '0')),
        'correlativo' => trim(str_replace(',', '', (string) ($entrada['correlativo'] ?? '0'))),
        'persona' => textoMayusculas($entrada['persona'] ?? ($esNuevo ? 'VARIOS' : ''), 50),
        'items' => $items,
        'moneda' => $moneda,
        'igv' => $igv,
        'modelo' => textoMayusculas($entrada['modelo'] ?? '', 10),
        'tipoInterno' => $tipoInterno,
        'local' => textoMayusculas($entrada['local'] ?? '', 4),
        'bloqueo' => trim((string) ($entrada['bloqueo'] ?? '')),
        'prestk' => marcaDeSerie($entrada, 'prestk'),
        'imprimir' => marcaDeSerie($entrada, 'imprimir'),
        'editar' => marcaDeSerie($entrada, 'editar'),
        'cobrar' => marcaDeSerie($entrada, 'cobrar'),
        'stock' => marcaDeSerie($entrada, 'stock'),
        'cerrar' => marcaDeSerie($entrada, 'cerrar'),
        'defecto' => marcaDeSerie($entrada, 'defecto'),
        'visible' => marcaDeSerie($entrada, 'visible'),
    ];
}

function marcaDeSerie(array $entrada, string $campo, bool $defecto = false): bool
{
    if (!array_key_exists($campo, $entrada)) {
        return $defecto;
    }

    return $entrada[$campo] === true || $entrada[$campo] === 1 || (string) $entrada[$campo] === '1';
}

function serieNueva(array $entrada): array
{
    $datos = datosDeSerie([
        'sucursal' => $entrada['sucursal'] ?? '',
        'clase' => $entrada['clase'] ?? '',
        'tipo' => $entrada['tipo'] ?? '',
        'movimiento' => '0',
        'correlativo' => '0',
        'persona' => 'VARIOS',
        'moneda' => '1',
        'igv' => '0',
        'tipo_interno' => '0',
        'editar' => '1',
        'cobrar' => '1',
        'stock' => '1',
        'cerrar' => '1',
        'visible' => '1',
    ], true);

    return $datos;
}

function validarSerie(array $datos, array $nombres, array $sucursales): array
{
    $errores = [];
    $ids = [];
    foreach ($sucursales as $item) {
        $ids[] = (string) $item['id'];
    }
    if (!in_array($datos['sucursal'], $ids, true)) {
        $errores[] = 'Elige una sucursal.';
    }
    $clase = (int) $datos['clase'];
    if (!isset(clasesDeSerie()[$clase])) {
        $errores[] = 'Elige la clase de documento.';
    }
    $tipo = (int) $datos['tipo'];
    if (!isset($nombres[$clase][$tipo])) {
        $errores[] = 'Elige el tipo de documento.';
    }
    if ($datos['serie'] === '' || !preg_match('/^[A-Z0-9]{1,5}$/', $datos['serie'])) {
        $errores[] = 'Indica una serie de hasta 5 letras o numeros.';
    }
    if (!preg_match('/^\d+$/', $datos['movimiento']) || (int) $datos['movimiento'] > 255) {
        $errores[] = 'Indica un movimiento entre 0 y 255.';
    }
    if (!preg_match('/^\d+$/', $datos['correlativo']) || (int) $datos['correlativo'] > 2147483647) {
        $errores[] = 'Indica un correlativo valido.';
    }
    if ($datos['persona'] === '') {
        $errores[] = 'Indica la persona.';
    }
    foreach (['items' => 'los items', 'moneda' => 'la moneda', 'igv' => 'el IGV', 'tipoInterno' => 'el tipo interno'] as $campo => $nombre) {
        if ($datos[$campo] !== '' && (!preg_match('/^\d+$/', $datos[$campo]) || (int) $datos[$campo] > 255)) {
            $errores[] = 'Indica ' . $nombre . ' entre 0 y 255.';
        }
    }
    if ($datos['bloqueo'] !== '' && fechaDeFiltroAlmacen($datos['bloqueo']) === '') {
        $errores[] = 'Indica la fecha de bloqueo como dd/mm/aaaa.';
    }

    return $errores;
}

function catalogoFormularioSerie($conexion, int $empresa): array
{
    $sucursales = [];
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT siCodSuc, vDescri FROM SGSucsal WHERE iCodEmp = ? AND CAST(Activo AS int) = 1 ORDER BY siCodSuc',
        [$empresa]
    );
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $sucursales[] = [
                'id' => (int) $fila['siCodSuc'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    $tipos = [];
    foreach (nombresDeTipoSerie($conexion) as $clase => $grupo) {
        foreach ($grupo as $id => $info) {
            $tipos[] = [
                'clase' => (int) $clase,
                'id' => (int) $id,
                'nombre' => $info['nombre'],
                'abrev' => $info['abrev'],
            ];
        }
    }

    return [
        'sucursales' => $sucursales,
        'tipos' => $tipos,
    ];
}

function ajustarSerieNueva(array $datos, array $catalogo, int $sede): array
{
    $sucursales = [];
    foreach ($catalogo['sucursales'] as $item) {
        $sucursales[] = (string) $item['id'];
    }
    if (!in_array($datos['sucursal'], $sucursales, true)) {
        $datos['sucursal'] = in_array((string) $sede, $sucursales, true) ? (string) $sede : ($sucursales[0] ?? '');
    }
    $clases = [];
    foreach ($catalogo['tipos'] as $item) {
        $clases[(string) $item['clase']] = true;
    }
    if (!isset($clases[$datos['clase']])) {
        $datos['clase'] = (string) (array_key_first($clases) ?? '');
    }
    $tipos = [];
    foreach ($catalogo['tipos'] as $item) {
        if ((string) $item['clase'] === $datos['clase']) {
            $tipos[] = (string) $item['id'];
        }
    }
    if (!in_array($datos['tipo'], $tipos, true)) {
        $datos['tipo'] = $tipos[0] ?? '';
    }

    return $datos;
}

function buscarSerie($conexion, int $sucursal, int $clase, int $tipo, string $serie, int $movimiento): ?array
{
    $sql = 'SELECT siCodSuc, siClsDoc, siTipDoc, iSerie, iNumDoc, cPerson, siItems, siTipMov,
                   siTipMon, siTipIGV, siModelo, tiTipo, vCodLocal, sdFecBlq,
                   CAST(bPreStk AS int) AS prestk, CAST(bPrint AS int) AS imprimir,
                   CAST(bEditar AS int) AS editar, CAST(bCobrar AS int) AS cobrar,
                   CAST(bStock AS int) AS stock, CAST(bClose AS int) AS cerrar,
                   CAST(bDefault AS int) AS defecto, CAST(bVisible AS int) AS visible
            FROM SGSeries
            WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ? AND siTipMov = ?';
    $resultado = sqlsrv_query($conexion, $sql, [$sucursal, $clase, $tipo, $serie, $movimiento]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $bloqueo = $fila['sdFecBlq'] ?? null;
    if ($bloqueo instanceof DateTimeInterface) {
        $bloqueo = $bloqueo->format('Y-m-d');
    }

    return [
        'sucursal' => (string) (int) $fila['siCodSuc'],
        'clase' => (string) (int) $fila['siClsDoc'],
        'tipo' => (string) (int) $fila['siTipDoc'],
        'serie' => trim((string) $fila['iSerie']),
        'movimiento' => (string) (int) $fila['siTipMov'],
        'correlativo' => (string) (int) $fila['iNumDoc'],
        'persona' => trim((string) $fila['cPerson']),
        'items' => $fila['siItems'] === null ? '' : (string) (int) $fila['siItems'],
        'moneda' => $fila['siTipMon'] === null ? '' : (string) (int) $fila['siTipMon'],
        'igv' => $fila['siTipIGV'] === null ? '' : (string) (int) $fila['siTipIGV'],
        'modelo' => trim((string) ($fila['siModelo'] ?? '')),
        'tipoInterno' => $fila['tiTipo'] === null ? '' : (string) (int) $fila['tiTipo'],
        'local' => trim((string) $fila['vCodLocal']),
        'bloqueo' => is_string($bloqueo) ? substr($bloqueo, 0, 10) : '',
        'prestk' => (int) $fila['prestk'] === 1,
        'imprimir' => (int) $fila['imprimir'] === 1,
        'editar' => (int) $fila['editar'] === 1,
        'cobrar' => (int) $fila['cobrar'] === 1,
        'stock' => (int) $fila['stock'] === 1,
        'cerrar' => (int) $fila['cerrar'] === 1,
        'defecto' => (int) $fila['defecto'] === 1,
        'visible' => (int) $fila['visible'] === 1,
    ];
}

function parametrosDeSerie(array $datos): array
{
    return [
        (int) $datos['correlativo'],
        $datos['persona'],
        $datos['items'] === '' ? null : (int) $datos['items'],
        $datos['moneda'] === '' ? null : (int) $datos['moneda'],
        $datos['igv'] === '' ? null : (int) $datos['igv'],
        $datos['modelo'] === '' ? null : $datos['modelo'],
        $datos['tipoInterno'] === '' ? null : (int) $datos['tipoInterno'],
        $datos['local'],
        ($fecha = fechaDeFiltroAlmacen($datos['bloqueo'])) === '' ? null : $fecha,
        $datos['prestk'] ? 1 : 0,
        $datos['imprimir'] ? 1 : 0,
        $datos['editar'] ? 1 : 0,
        $datos['cobrar'] ? 1 : 0,
        $datos['stock'] ? 1 : 0,
        $datos['cerrar'] ? 1 : 0,
        $datos['defecto'] ? 1 : 0,
        $datos['visible'] ? 1 : 0,
    ];
}

function crearSerie($conexion, array $datos): array
{
    $existe = buscarSerie($conexion, (int) $datos['sucursal'], (int) $datos['clase'], (int) $datos['tipo'], $datos['serie'], (int) $datos['movimiento']);
    if ($existe !== null) {
        return ['ok' => false, 'mensaje' => 'Esa serie ya existe para la sucursal, la clase, el tipo y el movimiento.'];
    }

    $identidad = sqlsrv_query($conexion, "SELECT COLUMNPROPERTY(OBJECT_ID('SGSeries'), 'iCodCfg', 'IsIdentity') AS es");
    $marca = $identidad ? sqlsrv_fetch_array($identidad, SQLSRV_FETCH_ASSOC) : null;
    if ($identidad) {
        sqlsrv_free_stmt($identidad);
    }
    $esIdentidad = (int) ($marca['es'] ?? 0) === 1;
    $columnas = 'siCodSuc, siClsDoc, siTipDoc, iSerie, siTipMov, iNumDoc, cPerson, siItems, siTipMon, siTipIGV, siModelo, tiTipo, vCodLocal, sdFecBlq, bPreStk, bPrint, bEditar, bCobrar, bStock, bClose, bDefault, bVisible';
    $valores = array_merge([
        (int) $datos['sucursal'],
        (int) $datos['clase'],
        (int) $datos['tipo'],
        $datos['serie'],
        (int) $datos['movimiento'],
    ], parametrosDeSerie($datos));
    if ($esIdentidad) {
        $sql = 'INSERT INTO SGSeries (' . $columnas . ') VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    } else {
        $sql = 'INSERT INTO SGSeries (iCodCfg, ' . $columnas . ')
                SELECT ISNULL(MAX(iCodCfg), 0) + 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                FROM SGSeries';
    }
    $resultado = sqlsrv_query($conexion, $sql, $valores);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar la serie.'];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'serie' => $datos['serie']];
}

function modificarSerie($conexion, array $datos): array
{
    $actual = buscarSerie($conexion, (int) $datos['sucursal'], (int) $datos['clase'], (int) $datos['tipo'], $datos['serie'], (int) $datos['movimiento']);
    if ($actual === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro la serie.'];
    }

    $sql = 'UPDATE SGSeries
            SET iNumDoc = ?, cPerson = ?, siItems = ?, siTipMon = ?, siTipIGV = ?, siModelo = ?, tiTipo = ?,
                vCodLocal = ?, sdFecBlq = ?, bPreStk = ?, bPrint = ?, bEditar = ?, bCobrar = ?, bStock = ?,
                bClose = ?, bDefault = ?, bVisible = ?
            WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ? AND siTipMov = ?';
    $resultado = sqlsrv_query($conexion, $sql, array_merge(parametrosDeSerie($datos), [
        (int) $datos['sucursal'],
        (int) $datos['clase'],
        (int) $datos['tipo'],
        $datos['serie'],
        (int) $datos['movimiento'],
    ]));
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar la serie.'];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'serie' => $datos['serie']];
}
