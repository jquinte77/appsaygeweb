<?php

function opcionDeAlmacen($conexion, string $id): ?array
{
    $id = trim($id);
    $movimientoEsperado = $id === '030302' ? -1 : ($id === '030301' ? 1 : null);
    if ($movimientoEsperado === null) {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, CAST(ClaseDoc AS int) AS ClaseDoc, CAST(TipoDoc AS int) AS TipoDoc,
                   CAST(TipoMov AS int) AS TipoMov, CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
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
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || (int) $fila['TipoDoc'] !== 908 || (int) $fila['TipoMov'] !== $movimientoEsperado) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'clase' => (int) $fila['ClaseDoc'],
        'tipo' => (int) $fila['TipoDoc'],
        'movimiento' => (int) $fila['TipoMov'],
    ];
}

function nombreDeAlmacen(int $movimiento): string
{
    return $movimiento < 0 ? 'egreso' : 'ingreso';
}

function seriesDeDocumento($conexion, int $sucursal, int $clase, int $tipo): array
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT iSerie, iNumDoc, siTipMov, CAST(bDefault AS int) AS defecto
         FROM SGSeries
         WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND CAST(bVisible AS int) = 1
         ORDER BY bDefault DESC, iSerie',
        [$sucursal, $clase, $tipo]
    );
    if ($resultado === false) {
        return [];
    }
    $series = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $serie = trim((string) $fila['iSerie']);
        if ($serie === '') {
            continue;
        }
        $series[] = [
            'serie' => $serie,
            'correlativo' => (int) $fila['iNumDoc'],
            'movimiento' => (int) $fila['siTipMov'],
            'defecto' => (int) $fila['defecto'] === 1,
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $series;
}

function numeroDeSerieDocumento(string $serie): ?int
{
    if (!preg_match('/^\d{1,5}$/', $serie)) {
        return null;
    }
    $numero = (int) $serie;
    if ($numero < 1 || $numero > 32767) {
        return null;
    }

    return $numero;
}

function filtrosDeAlmacen(array $entrada): array
{
    [$mesDesde, $mesHasta] = fechasDelMesVigente();

    return [
        'desde' => fechaDeFiltroAlmacen($entrada['desde'] ?? '') ?: $mesDesde,
        'hasta' => fechaDeFiltroAlmacen($entrada['hasta'] ?? '') ?: $mesHasta,
        'buscar' => recortarFiltro($entrada['buscar'] ?? ''),
    ];
}

function fechasDelMesVigente(): array
{
    $hoy = new DateTime('today');

    return [$hoy->format('Y-m-01'), $hoy->format('Y-m-t')];
}

function fechaDeFiltroAlmacen(mixed $valor): string
{
    $texto = trim((string) $valor);
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $texto, $partes)) {
        $fecha = DateTime::createFromFormat('!Y-n-j', $partes[3] . '-' . $partes[2] . '-' . $partes[1]);
        if ($fecha !== false && $fecha->format('Y-n-j') === $partes[3] . '-' . (int) $partes[2] . '-' . (int) $partes[1]) {
            return $fecha->format('Y-m-d');
        }

        return '';
    }
    $fecha = DateTime::createFromFormat('!Y-m-d', $texto);
    if ($fecha === false || $fecha->format('Y-m-d') !== $texto) {
        return '';
    }

    return $texto;
}

function fechaTextoAlmacen(string $iso): string
{
    $fecha = DateTime::createFromFormat('!Y-m-d', $iso);

    return $fecha === false ? '' : $fecha->format('d/m/Y');
}

function listarAlmacen($conexion, int $pagina, array $filtros, int $movimiento, int $sucursal, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    [$where, $parametros] = condicionesDeAlmacen($filtros, $movimiento, $sucursal);
    $total = contarAlmacen($conexion, $where, $parametros);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;

    $sql = 'SELECT d.iCodDoc, d.siSerie, d.iNumDoc, d.sdFecDoc, d.vMotivo, d.nTotal,
                   CAST(d.bActivo AS int) AS Activo, s.vDescri AS sucursal
            FROM DAGeneral d
            LEFT JOIN SGSucsal s ON s.siCodSuc = d.siCodSuc' . $where . '
            ORDER BY d.sdFecDoc DESC, d.iNumDoc DESC, d.iCodDoc DESC
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, array_merge($parametros, [$desde, $porPagina]));
    $filas = [];
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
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

function contarAlmacen($conexion, string $where, array $parametros): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM DAGeneral d' . $where, $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function condicionesDeAlmacen(array $filtros, int $movimiento, int $sucursal): array
{
    $where = ['d.siTipDoc = 908', 'd.siTipMov = ?', 'd.siCodSuc = ?', 'CAST(d.bActivo AS int) = 1'];
    $parametros = [$movimiento, $sucursal];
    if (($filtros['desde'] ?? '') !== '') {
        $where[] = 'd.sdFecDoc >= ?';
        $parametros[] = $filtros['desde'];
    }
    if (($filtros['hasta'] ?? '') !== '') {
        $where[] = 'd.sdFecDoc < DATEADD(day, 1, CAST(? AS datetime))';
        $parametros[] = $filtros['hasta'];
    }
    if ($filtros['buscar'] !== '') {
        $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $filtros['buscar']) . '%';
        $where[] = '(d.vMotivo LIKE ? OR CAST(d.iNumDoc AS varchar(20)) LIKE ? OR (CAST(d.siSerie AS varchar(10)) + \'-\' + CAST(d.iNumDoc AS varchar(20))) LIKE ?)';
        $parametros[] = $like;
        $parametros[] = $like;
        $parametros[] = $like;
    }

    return [' WHERE ' . implode(' AND ', $where), $parametros];
}

function textoDeFechaAlmacen(mixed $valor): string
{
    return textoDeFecha($valor, 'd/m/Y');
}

function textoDeFechaListado(mixed $valor): string
{
    return textoDeFecha($valor, 'd/m/y');
}

function textoDeFecha(mixed $valor, string $formato): string
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format($formato);
    }
    $texto = trim((string) $valor);
    if ($texto === '') {
        return '';
    }
    $fecha = date_create($texto);

    return $fecha === false ? $texto : $fecha->format($formato);
}

function textoDeNumeroAlmacen(mixed $serie, mixed $numero): string
{
    return (int) $serie . '-' . (int) $numero;
}

function textoDeTotalAlmacen(mixed $valor): string
{
    if ($valor === null || $valor === '') {
        return '0.00';
    }

    return number_format((float) $valor, 2, '.', ',');
}

function urlListadoAlmacen(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}

function lineaEnBlancoIngreso(): array
{
    return [
        'articulo' => 0,
        'unidad' => 0,
        'codigo' => '',
        'descripcion' => '',
        'unidadTexto' => '',
        'cantidad' => '',
        'precio' => '',
    ];
}

function datosDeIngreso(array $entrada): array
{
    $lineas = [];
    $filas = $entrada['lineas'] ?? [];
    if (is_array($filas)) {
        foreach ($filas as $fila) {
            if (!is_array($fila)) {
                continue;
            }
            $lineas[] = [
                'articulo' => (int) ($fila['articulo'] ?? 0),
                'unidad' => (int) ($fila['unidad'] ?? 0),
                'codigo' => recortarTexto($fila['codigo'] ?? '', 30),
                'descripcion' => recortarTexto($fila['descripcion'] ?? '', 200),
                'unidadTexto' => recortarTexto($fila['unidadTexto'] ?? '', 50),
                'cantidad' => recortarTexto($fila['cantidad'] ?? '', 16),
                'precio' => recortarTexto($fila['precio'] ?? '', 16),
            ];
        }
    }
    if ($lineas === []) {
        $lineas[] = lineaEnBlancoIngreso();
    }

    $fecha = fechaDeFiltroAlmacen($entrada['fecha'] ?? '');

    return [
        'fecha' => $fecha === '' ? recortarTexto($entrada['fecha'] ?? '', 10) : fechaTextoAlmacen($fecha),
        'serie' => textoMayusculas($entrada['serie'] ?? '', 5),
        'motivo' => recortarTexto($entrada['motivo'] ?? '', 200),
        'lineas' => $lineas,
    ];
}

function datosNuevoIngreso(): array
{
    return [
        'fecha' => (new DateTime('today'))->format('d/m/Y'),
        'serie' => '',
        'motivo' => 'Ingr.Alm.',
        'lineas' => [lineaEnBlancoIngreso()],
    ];
}

function lineaVaciaIngreso(array $linea): bool
{
    return (int) $linea['articulo'] === 0
        && trim((string) $linea['codigo']) === ''
        && trim((string) $linea['cantidad']) === ''
        && trim((string) $linea['precio']) === '';
}

function numeroDeIngreso(string $texto, int $enteros, int $decimales): ?string
{
    $texto = trim($texto);
    if (!preg_match('/^\d+(\.\d+)?$/', $texto)) {
        return null;
    }
    [$entero, $decimal] = array_pad(explode('.', $texto, 2), 2, '');
    if (strlen($entero) > $enteros || strlen($decimal) > $decimales) {
        return null;
    }

    return $texto;
}

function textoDePrecioIngreso(mixed $valor): string
{
    $numero = number_format((float) $valor, 6, '.', '');
    $numero = rtrim(rtrim($numero, '0'), '.');
    if (strpos($numero, '.') === false) {
        return $numero . '.00';
    }
    $decimal = substr($numero, strpos($numero, '.') + 1);
    if (strlen($decimal) < 2) {
        return number_format((float) $numero, 2, '.', '');
    }

    return $numero;
}

function buscarArticulosDeIngreso($conexion, string $texto, int $sede): array
{
    $texto = recortarTexto($texto, 40);
    if ($texto === '') {
        return [];
    }
    $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto) . '%';
    $sql = 'SELECT TOP 12 a.iCodArt, a.vCodAlt, a.vDescri, u.iCodUnd, u.vDescri AS unidad, ISNULL(p.nPrec01, 0) AS precio
            FROM ARDetArt a
            OUTER APPLY (
                SELECT TOP 1 pu.iCodUnd, pu.vDescri
                FROM SGUnidad pu
                WHERE pu.iCodArt = a.iCodArt
                ORDER BY CASE WHEN pu.bDefect = 1 THEN 0 ELSE 1 END, pu.nEquiva, pu.iCodUnd
            ) u
            LEFT JOIN SGPrecio p ON p.iCodUnd = u.iCodUnd AND p.siCodSuc = ?
            WHERE CAST(a.bActivo AS int) = 1
              AND u.iCodUnd IS NOT NULL
              AND (a.vCodAlt LIKE ? OR a.vDescri LIKE ?)
            ORDER BY CASE WHEN a.vCodAlt = ? THEN 0 ELSE 1 END, a.vDescri, a.iCodArt';
    $resultado = sqlsrv_query($conexion, $sql, [$sede, $like, $like, $texto]);
    if ($resultado === false) {
        return [];
    }
    $filas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $filas[] = [
            'id' => (int) $fila['iCodArt'],
            'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'unidad' => (int) $fila['iCodUnd'],
            'unidadTexto' => trim((string) ($fila['unidad'] ?? '')),
            'precio' => textoDePrecioIngreso($fila['precio']),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $filas;
}

function articuloDeIngreso($conexion, int $articulo, int $unidad, string $codigo, int $sede): ?array
{
    $sql = 'SELECT TOP 1 a.iCodArt, a.vCodAlt, a.vDescri, u.iCodUnd, u.vDescri AS unidad, ISNULL(s.nStkAct, 0) AS stock
            FROM ARDetArt a
            OUTER APPLY (
                SELECT TOP 1 pu.iCodUnd, pu.vDescri
                FROM SGUnidad pu
                WHERE pu.iCodArt = a.iCodArt AND (? = 0 OR pu.iCodUnd = ?)
                ORDER BY CASE WHEN ? > 0 AND pu.iCodUnd = ? THEN 0 WHEN pu.bDefect = 1 THEN 1 ELSE 2 END, pu.nEquiva, pu.iCodUnd
            ) u
            LEFT JOIN SGStkArt s ON s.iCodArt = a.iCodArt AND s.siCodSuc = ?
            WHERE CAST(a.bActivo AS int) = 1
              AND u.iCodUnd IS NOT NULL
              AND ((? > 0 AND a.iCodArt = ?) OR (? = 0 AND a.vCodAlt = ?))';
    $resultado = sqlsrv_query($conexion, $sql, [
        $unidad, $unidad, $unidad, $unidad, $sede, $articulo, $articulo, $articulo, $codigo,
    ]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return [
        'articulo' => (int) $fila['iCodArt'],
        'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
        'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
        'unidad' => (int) $fila['iCodUnd'],
        'unidadTexto' => trim((string) ($fila['unidad'] ?? '')),
        'stock' => number_format((float) $fila['stock'], 3, '.', ''),
    ];
}

function validarIngreso($conexion, array $datos, int $sede): array
{
    $errores = [];
    $fecha = fechaDeFiltroAlmacen($datos['fecha']);
    if ($fecha === '') {
        $errores[] = 'La fecha no es valida.';
    }
    if (trim($datos['motivo']) === '') {
        $errores[] = 'Escribe el motivo.';
    }

    $lineas = [];
    $alguna = false;
    foreach ($datos['lineas'] as $linea) {
        if (lineaVaciaIngreso($linea)) {
            continue;
        }
        $alguna = true;
        $cantidad = numeroDeIngreso((string) $linea['cantidad'], 7, 3);
        $precio = numeroDeIngreso((string) $linea['precio'], 9, 6);
        $referencia = trim((string) $linea['codigo']) !== '' ? trim((string) $linea['codigo']) : 'de la linea';
        if ($cantidad === null || (float) $cantidad <= 0) {
            $errores[] = 'La cantidad de ' . $referencia . ' debe ser mayor que 0.';
            continue;
        }
        if ($precio === null) {
            $errores[] = 'El precio de ' . $referencia . ' debe ser un numero entre 0 y 999999999.999999.';
            continue;
        }
        $articulo = articuloDeIngreso($conexion, (int) $linea['articulo'], (int) $linea['unidad'], trim((string) $linea['codigo']), $sede);
        if ($articulo === null) {
            $errores[] = 'Elige un articulo valido' . (trim((string) $linea['codigo']) !== '' ? ' para ' . trim((string) $linea['codigo']) : '') . '.';
            continue;
        }
        $importe = round((float) $cantidad * (float) $precio, 3);
        if ($importe > 999999999999.999) {
            $errores[] = 'El importe de ' . $articulo['codigo'] . ' es demasiado grande.';
            continue;
        }
        $lineas[] = [
            'articulo' => $articulo['articulo'],
            'unidad' => $articulo['unidad'],
            'cantidad' => number_format((float) $cantidad, 3, '.', ''),
            'precio' => number_format((float) $precio, 6, '.', ''),
            'importe' => number_format($importe, 3, '.', ''),
            'stock' => $articulo['stock'],
        ];
    }
    if (!$alguna) {
        $errores[] = 'Agrega al menos un articulo.';
    }

    return ['errores' => $errores, 'fecha' => $fecha, 'lineas' => $lineas];
}

function buscarIngreso($conexion, int $id, int $tipo, int $movimiento, int $sucursal): ?array
{
    if ($id < 1) {
        return null;
    }
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT iCodDoc, siCodSuc, siSerie, iNumDoc, sdFecDoc, vMotivo
         FROM DAGeneral
         WHERE iCodDoc = ? AND siTipDoc = ? AND siTipMov = ? AND siCodSuc = ? AND CAST(bActivo AS int) = 1',
        [$id, $tipo, $movimiento, $sucursal]
    );
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }
    $sucursal = (int) $fila['siCodSuc'];
    $serie = codigoDeSerieDocumento($conexion, $sucursal, 3, $tipo, (int) $fila['siSerie']);
    $lineas = lineasDeIngreso($conexion, $id);
    if ($lineas === []) {
        $lineas[] = lineaEnBlancoIngreso();
    }

    return [
        'id' => (int) $fila['iCodDoc'],
        'sucursal' => $sucursal,
        'serie' => $serie,
        'numero' => (int) $fila['iNumDoc'],
        'fecha' => textoDeFechaAlmacen($fila['sdFecDoc'] ?? ''),
        'motivo' => trim((string) ($fila['vMotivo'] ?? '')),
        'lineas' => $lineas,
    ];
}

function codigoDeSerieDocumento($conexion, int $sucursal, int $clase, int $tipo, int $numero): string
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT iSerie FROM SGSeries WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ?',
        [$sucursal, $clase, $tipo]
    );
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $serie = trim((string) $fila['iSerie']);
            if (numeroDeSerieDocumento($serie) === $numero) {
                sqlsrv_free_stmt($resultado);

                return $serie;
            }
        }
        sqlsrv_free_stmt($resultado);
    }

    return str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
}

function lineasDeIngreso($conexion, int $id): array
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT i.iCodArt, i.iCodUnd, i.nCantid, i.nPrecio, a.vCodAlt, a.vDescri, u.vDescri AS unidad
         FROM DAItem i
         LEFT JOIN ARDetArt a ON a.iCodArt = i.iCodArt
         LEFT JOIN SGUnidad u ON u.iCodUnd = i.iCodUnd
         WHERE i.iCodDoc = ? AND CAST(i.bActivo AS int) = 1
         ORDER BY i.iCodItem',
        [$id]
    );
    if ($resultado === false) {
        return [];
    }
    $lineas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $lineas[] = [
            'articulo' => (int) $fila['iCodArt'],
            'unidad' => (int) $fila['iCodUnd'],
            'codigo' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'unidadTexto' => trim((string) ($fila['unidad'] ?? '')),
            'cantidad' => number_format((float) $fila['nCantid'], 3, '.', ''),
            'precio' => textoDePrecioIngreso($fila['nPrecio']),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $lineas;
}

function modificarIngreso($conexion, int $id, array $datos, array $usuario, int $sucursal, int $movimiento): array
{
    $nombre = nombreDeAlmacen($movimiento);
    $revision = validarIngreso($conexion, $datos, $sucursal);
    if ($revision['errores'] !== []) {
        return ['ok' => false, 'errores' => $revision['errores'], 'datos' => $datos];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    $total = 0.0;
    foreach ($revision['lineas'] as $linea) {
        $total += (float) $linea['importe'];
    }
    $total = number_format(round($total, 3), 3, '.', '');
    if ((float) $total > 999999999999.999) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    $ok = sqlsrv_query(
        $conexion,
        'UPDATE DAGeneral
         SET sdFecDoc = ?, sdFecRec = ?, vMotivo = ?, nTotal = ?, vNomUsu = ?, sdFecAct = GETDATE()
         WHERE iCodDoc = ? AND siTipDoc = 908 AND siTipMov = ? AND siCodSuc = ? AND CAST(bActivo AS int) = 1',
        [$revision['fecha'], $revision['fecha'], $datos['motivo'], $total, recortarTexto($usuario['usuario'] ?? '', 50), $id, $movimiento, $sucursal]
    );
    if ($ok === false || sqlsrv_rows_affected($ok) !== 1) {
        if ($ok !== false) {
            sqlsrv_free_stmt($ok);
        }
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }
    sqlsrv_free_stmt($ok);

    $borrado = sqlsrv_query($conexion, 'DELETE FROM DAItem WHERE iCodDoc = ?', [$id]);
    if ($borrado === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el detalle del {$nombre}."], 'datos' => $datos];
    }
    sqlsrv_free_stmt($borrado);

    $item = 1;
    foreach ($revision['lineas'] as $linea) {
        $detalle = sqlsrv_query(
            $conexion,
            'INSERT INTO DAItem (
                iCodDoc, cCuenta, iCodPack, iCodArt, iCodUnd, bPack, bEdit, bGratis, siGroup, cGroup, iItems,
                nCantid, nPrecio, vDscto, nStock, nSubTot, nValIGV, bKardex, bActivo, F1
            ) VALUES (?, \'\', 0, ?, ?, 0, 0, 0, 0, \'\', ?, ?, ?, \'0\', ?, ?, 0, 1, 1, 1)',
            [$id, $linea['articulo'], $linea['unidad'], $item, $linea['cantidad'], $linea['precio'], $linea['stock'], $linea['importe']]
        );
        if ($detalle === false) {
            sqlsrv_rollback($conexion);

            return ['ok' => false, 'errores' => ["No se pudo guardar el detalle del {$nombre}."], 'datos' => $datos];
        }
        sqlsrv_free_stmt($detalle);
        $item++;
    }

    if (!sqlsrv_commit($conexion)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    return [
        'ok' => true,
        'mensaje' => 'Se actualizo el ' . $nombre . ' ' . $datos['serie'] . '-' . (int) ($datos['numero'] ?? 0) . '.',
        'fecha' => fechaTextoAlmacen($revision['fecha']),
        'id' => $id,
    ];
}

function crearIngreso($conexion, array $datos, array $usuario, array $sede, array $opcion): array
{
    $nombre = nombreDeAlmacen((int) $opcion['movimiento']);
    $movimiento = (int) $opcion['movimiento'];
    $revision = validarIngreso($conexion, $datos, (int) $sede['id']);
    $serie = serieElegidaDeDocumento($conexion, (string) ($datos['serie'] ?? ''), (int) $sede['id'], (int) $opcion['clase'], (int) $opcion['tipo']);
    if ($serie === null) {
        $revision['errores'][] = 'Elige una serie configurada para este documento.';
    }
    if ($revision['errores'] !== []) {
        return ['ok' => false, 'errores' => $revision['errores'], 'datos' => $datos];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    $correlativo = correlativoDeSerie($conexion, (int) $sede['id'], (int) $opcion['clase'], (int) $opcion['tipo'], $serie['serie']);
    $ultimo = siguienteNumero($conexion, 'SELECT ISNULL(MAX(iNumDoc), 0) AS numero FROM DAGeneral WITH (UPDLOCK, HOLDLOCK) WHERE siTipDoc = ' . (int) $opcion['tipo'] . ' AND siTipMov = ' . $movimiento . ' AND siSerie = ' . (int) $serie['numero'] . ' AND siCodSuc = ' . (int) $sede['id']);
    $numero = $correlativo === null || $ultimo === null ? null : max($correlativo, $ultimo) + 1;
    $tipcam = tipoCambioDeIngreso($conexion, (int) $opcion['movimiento']);
    $total = 0.0;
    foreach ($revision['lineas'] as $linea) {
        $total += (float) $linea['importe'];
    }
    $total = number_format(round($total, 3), 3, '.', '');
    if ($numero === null || (float) $total > 999999999999.999) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    $sql = 'INSERT INTO DAGeneral (
                siCodSuc, iCodExt, siCodSucDes, siCodSucOri, iCodPerRes, iCodPerDes, iCodPerOri, siCodUsu,
                siTipMov, siTipDoc, siTipTra, siTipEst, siTipCon, siTipMon, siTipIGV, iCortvo, sdFecReg, sdFecDoc, sdFecRec,
                vMotivo, cPedido, siSerie, iNumDoc, nTipCam, nPorIGV, nValIGV, nTotal, nSaldo, bEditar, bActivo, bCheck,
                vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP, F1
            ) OUTPUT INSERTED.iCodDoc
            VALUES (
                ?, 0, 0, ?, 0, 0, 0, ?,
                ?, ?, 0, 0, 1, 1, 0, 0, GETDATE(), ?, ?,
                ?, \'-\', ?, ?, ?, 18, 0, ?, 0, 1, 1, 0,
                ?, GETDATE(), \'\', \'\', \'\', 1
            )';
    $ok = sqlsrv_query($conexion, $sql, [
        (int) $sede['id'],
        (int) $sede['id'],
        (int) $usuario['id'],
        $movimiento,
        (int) $opcion['tipo'],
        $revision['fecha'],
        $revision['fecha'],
        $datos['motivo'],
        $serie['numero'],
        $numero,
        $tipcam,
        $total,
        recortarTexto($usuario['usuario'] ?? '', 50),
    ]);
    $fila = $ok ? sqlsrv_fetch_array($ok, SQLSRV_FETCH_ASSOC) : false;
    if ($ok) {
        sqlsrv_free_stmt($ok);
    }
    $id = (int) ($fila['iCodDoc'] ?? 0);
    if ($id < 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    $item = 1;
    foreach ($revision['lineas'] as $linea) {
        $detalle = sqlsrv_query(
            $conexion,
            'INSERT INTO DAItem (
                iCodDoc, cCuenta, iCodPack, iCodArt, iCodUnd, bPack, bEdit, bGratis, siGroup, cGroup, iItems,
                nCantid, nPrecio, vDscto, nStock, nSubTot, nValIGV, bKardex, bActivo, F1
            ) VALUES (?, \'\', 0, ?, ?, 0, 0, 0, 0, \'\', ?, ?, ?, \'0\', ?, ?, 0, 1, 1, 1)',
            [$id, $linea['articulo'], $linea['unidad'], $item, $linea['cantidad'], $linea['precio'], $linea['stock'], $linea['importe']]
        );
        if ($detalle === false) {
            sqlsrv_rollback($conexion);

            return ['ok' => false, 'errores' => ["No se pudo guardar el detalle del {$nombre}."], 'datos' => $datos];
        }
        sqlsrv_free_stmt($detalle);
        $item++;
    }

    $actualizada = sqlsrv_query(
        $conexion,
        'UPDATE SGSeries SET iNumDoc = ? WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ?',
        [$numero, (int) $sede['id'], (int) $opcion['clase'], (int) $opcion['tipo'], $serie['serie']]
    );
    if ($actualizada === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }
    sqlsrv_free_stmt($actualizada);

    if (!sqlsrv_commit($conexion)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'errores' => ["No se pudo guardar el {$nombre}."], 'datos' => $datos];
    }

    return [
        'ok' => true,
        'mensaje' => 'Se guardo el ' . $nombre . ' ' . $serie['serie'] . '-' . $numero . '.',
        'fecha' => fechaTextoAlmacen($revision['fecha']),
        'id' => $id,
    ];
}

function serieElegidaDeDocumento($conexion, string $serie, int $sucursal, int $clase, int $tipo): ?array
{
    $serie = textoMayusculas($serie, 5);
    $numero = numeroDeSerieDocumento($serie);
    if ($numero === null) {
        return null;
    }
    foreach (seriesDeDocumento($conexion, $sucursal, $clase, $tipo) as $item) {
        if ($item['serie'] === $serie) {
            return ['serie' => $serie, 'numero' => $numero];
        }
    }

    return null;
}

function correlativoDeSerie($conexion, int $sucursal, int $clase, int $tipo, string $serie): ?int
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT iNumDoc FROM SGSeries WITH (UPDLOCK, HOLDLOCK) WHERE siCodSuc = ? AND siClsDoc = ? AND siTipDoc = ? AND iSerie = ?',
        [$sucursal, $clase, $tipo, $serie]
    );
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return (int) $fila['iNumDoc'];
}

function siguienteNumero($conexion, string $sql): ?int
{
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return (int) $fila['numero'];
}

function tipoCambioDeIngreso($conexion, int $movimiento): string
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 nTipCam FROM DAGeneral WHERE siTipDoc = 908 AND siTipMov = ? AND CAST(bActivo AS int) = 1 ORDER BY iCodDoc DESC',
        [$movimiento]
    );
    if ($resultado === false) {
        return '1.000';
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    $valor = (float) ($fila['nTipCam'] ?? 0);
    if ($valor <= 0 || $valor > 9.999) {
        return '1.000';
    }

    return number_format($valor, 3, '.', '');
}
