<?php

function filtrosDeArticulos(array $entrada): array
{
    return [
        'nivel2' => codigoFiltroArticulo($entrada['nivel2'] ?? ''),
        'nivel1' => codigoFiltroArticulo($entrada['nivel1'] ?? ''),
        'buscar' => recortarFiltro($entrada['buscar'] ?? ''),
    ];
}

function codigoFiltroArticulo(mixed $valor): string
{
    $valor = trim((string) $valor);
    if ($valor === '' || !preg_match('/^\d+$/', $valor) || (int) $valor > 2147483647) {
        return '';
    }

    return (string) (int) $valor;
}

function listarArticulos($conexion, int $pagina, array $filtros, int $sucursal, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    [$where, $parametros] = condicionesDeArticulos($filtros);
    $total = contarArticulos($conexion, $where, $parametros);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;
    $consulta = array_merge([$sucursal, $sucursal], $parametros, [$desde, $porPagina]);

    $sql = 'SELECT a.iCodArt, a.vCodAlt, a.vDescri, CAST(a.bActivo AS int) AS Activo, u.vDescri AS unidad,
                   s.nStkAct AS stock, pr.precio
            FROM ARDetArt a
            LEFT JOIN SGStkArt s ON s.iCodArt = a.iCodArt AND s.siCodSuc = ?
            LEFT JOIN ARMstra4 n4 ON n4.iCodMa4 = a.iCodMa4
            OUTER APPLY (
                SELECT TOP 1 p.nPrec01 AS precio
                FROM SGUnidad pu
                LEFT JOIN SGPrecio p ON p.iCodUnd = pu.iCodUnd AND p.siCodSuc = ?
                WHERE pu.iCodArt = a.iCodArt
                ORDER BY CASE WHEN pu.bDefect = 1 THEN 0 ELSE 1 END, pu.nEquiva, pu.iCodUnd
            ) pr
            OUTER APPLY (
                SELECT STUFF((
                    SELECT \', \' + vDescri
                    FROM SGUnidad
                    WHERE iCodArt = a.iCodArt
                    ORDER BY CASE WHEN bDefect = 1 THEN 0 ELSE 1 END, nEquiva, iCodUnd
                    FOR XML PATH(\'\'), TYPE
                ).value(\'.\', \'varchar(300)\'), 1, 2, \'\') AS vDescri
            ) u' . $where . '
            ORDER BY a.vDescri, a.iCodArt
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, $consulta);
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

function contarArticulos($conexion, string $where, array $parametros): int
{
    $sql = 'SELECT COUNT(*) AS total
            FROM ARDetArt a
            LEFT JOIN ARMstra4 n4 ON n4.iCodMa4 = a.iCodMa4' . $where;
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function condicionesDeArticulos(array $filtros): array
{
    $where = [];
    $parametros = [];
    if ($filtros['nivel2'] !== '') {
        $where[] = 'n4.iCodMa3 = ?';
        $parametros[] = (int) $filtros['nivel2'];
    }
    if ($filtros['nivel1'] !== '') {
        $where[] = 'a.iCodMa4 = ?';
        $parametros[] = (int) $filtros['nivel1'];
    }
    if ($filtros['buscar'] !== '') {
        $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $filtros['buscar']) . '%';
        $where[] = '(a.vDescri LIKE ? OR a.vCodAlt LIKE ? OR a.vDesCor LIKE ?)';
        $parametros[] = $like;
        $parametros[] = $like;
        $parametros[] = $like;
    }

    return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $parametros];
}

function catalogoDeArticulos($conexion): array
{
    $niveles2 = [];
    $resultado = sqlsrv_query($conexion, 'SELECT iCodMa3, vDescri FROM ARMstra3 ORDER BY vDescri, iCodMa3');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $niveles2[] = [
                'id' => (int) $fila['iCodMa3'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    $niveles1 = [];
    $resultado = sqlsrv_query($conexion, 'SELECT iCodMa4, iCodMa3, vDescri FROM ARMstra4 ORDER BY vDescri, iCodMa4');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $niveles1[] = [
                'id' => (int) $fila['iCodMa4'],
                'padre' => (int) $fila['iCodMa3'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    $sucursales = [['id' => 0, 'nombre' => 'Sin sucursal']];
    $resultado = sqlsrv_query($conexion, 'SELECT siCodSuc, vDescri FROM SGSucsal ORDER BY iCodEmp, siCodSuc');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $sucursales[] = [
                'id' => (int) $fila['siCodSuc'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    return ['niveles2' => $niveles2, 'niveles1' => $niveles1, 'sucursales' => $sucursales];
}

function datosDeArticulo(array $entrada, bool $esNuevo = false): array
{
    return [
        'nivel2' => codigoFiltroArticulo($entrada['nivel2'] ?? ''),
        'nivel1' => codigoFiltroArticulo($entrada['nivel1'] ?? ''),
        'sucursal' => codigoFiltroArticulo($entrada['sucursal'] ?? ''),
        'alterno' => textoMayusculas($entrada['alterno'] ?? '', 30),
        'descripcion' => textoMayusculas($entrada['descripcion'] ?? '', 200),
        'corta' => textoMayusculas($entrada['corta'] ?? '', 50),
        'observacion' => textoMayusculas($entrada['observacion'] ?? '', 1000),
        'unidades' => unidadesDeEntrada($entrada),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarArticulo(array $datos): array
{
    $errores = [];
    if ($datos['nivel1'] === '') {
        $errores[] = 'Elige el nivel 1.';
    }
    if ($datos['sucursal'] === '' || (int) $datos['sucursal'] > 255) {
        $errores[] = 'La sede seleccionada no esta disponible.';
    }
    if ($datos['descripcion'] === '') {
        $errores[] = 'Indica la descripcion.';
    }
    if (count($datos['unidades']) > 20) {
        $errores[] = 'Puedes registrar hasta 20 unidades.';
    }
    $vistas = [];
    $defecto = 0;
    $faltaDescripcion = false;
    $equivalenciaInvalida = false;
    $precioInvalido = false;
    foreach ($datos['unidades'] as $unidad) {
        if ($unidad['descripcion'] === '') {
            $faltaDescripcion = true;
        } elseif (isset($vistas[$unidad['descripcion']])) {
            $errores[] = 'La unidad ' . $unidad['descripcion'] . ' esta repetida.';
        } else {
            $vistas[$unidad['descripcion']] = true;
        }
        if (equivalenciaDeUnidad($unidad['equivalencia']) === null) {
            $equivalenciaInvalida = true;
        }
        if (precioDeUnidad($unidad['precio'] ?? '') === null) {
            $precioInvalido = true;
        }
        if ($unidad['defecto']) {
            $defecto++;
        }
    }
    if ($datos['unidades'] === [] || $faltaDescripcion) {
        $errores[] = 'Indica la descripcion de cada unidad.';
    }
    if ($equivalenciaInvalida) {
        $errores[] = 'La equivalencia debe ser mayor que cero.';
    }
    if ($precioInvalido) {
        $errores[] = 'El precio debe estar entre 0 y 999999999.999999.';
    }
    if ($defecto !== 1) {
        $errores[] = 'Elige una unidad por defecto.';
    }

    return $errores;
}

function buscarArticulo($conexion, int $id, int $sede = 0): ?array
{
    if ($id < 1) {
        return null;
    }
    $sql = 'SELECT a.iCodArt, a.iCodMa4, n4.iCodMa3, a.siCodSuc, a.vCodAlt, a.vDescri, a.vDesCor, a.vObserv,
                   CAST(a.bActivo AS int) AS Activo
            FROM ARDetArt a
            LEFT JOIN ARMstra4 n4 ON n4.iCodMa4 = a.iCodMa4
            WHERE a.iCodArt = ?';
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return [
        'id' => (int) $fila['iCodArt'],
        'datos' => [
            'nivel2' => $fila['iCodMa3'] === null ? '' : (string) (int) $fila['iCodMa3'],
            'nivel1' => (string) (int) $fila['iCodMa4'],
            'sucursal' => (string) (int) $fila['siCodSuc'],
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) $fila['vDescri']),
            'corta' => trim((string) ($fila['vDesCor'] ?? '')),
            'observacion' => trim((string) ($fila['vObserv'] ?? '')),
            'unidades' => listarUnidadesDeArticulo($conexion, $id, $sede),
            'activo' => (int) $fila['Activo'] === 1,
        ],
    ];
}

function crearArticulo($conexion, array $datos, string $usuario): array
{
    if (!existeNivelArticulo($conexion, (int) $datos['nivel1']) || !existeSucursalArticulo($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 1 o la sucursal no estan disponibles.'];
    }

    if (!sqlsrv_begin_transaction($conexion)) {
        return falloDeArticulo($conexion, 'No se pudo registrar el articulo.', 'articulos.crear', $usuario, false);
    }

    $sql = 'INSERT INTO ARDetArt
                (iCodMa4, siCodSuc, vCodAlt, vDescri, vDesCor, bActivo, vObserv, vNomUsu, sdFecAct, vNomTer)
            OUTPUT INSERTED.iCodArt
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), ?)';
    $resultado = sqlsrv_query($conexion, $sql, parametrosDeArticulo($datos, $usuario));
    $fila = $resultado ? sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC) : false;
    if ($resultado) {
        sqlsrv_free_stmt($resultado);
    }
    $id = (int) ($fila['iCodArt'] ?? 0);
    if ($id < 1 || !guardarUnidadesArticulo($conexion, $id, $datos['unidades'])) {
        return falloDeArticulo($conexion, 'No se pudo registrar el articulo.', 'articulos.crear', $usuario, true);
    }
    if (!guardarStockPorSede($conexion, $id)) {
        return falloDeArticulo($conexion, 'No se pudo guardar el stock del articulo.', 'articulos.stock', $usuario, true);
    }
    if (!guardarPreciosPorSede($conexion, $id, (int) ($datos['sedePrecio'] ?? 0), $datos['unidades'])) {
        return falloDeArticulo($conexion, 'No se pudo guardar el precio del articulo.', 'articulos.precio', $usuario, true);
    }
    sqlsrv_commit($conexion);

    return ['ok' => true, 'id' => $id];
}

function unidadDeArticulo(mixed $valor): string
{
    $texto = textoMayusculas($valor, 50);

    return $texto === '' ? 'UND' : $texto;
}

function equivalenciaDeUnidad(mixed $valor): ?string
{
    $texto = trim(str_replace(',', '.', (string) $valor));
    if ($texto === '') {
        $texto = '1';
    }
    if (!preg_match('/^\d{1,6}(\.\d{1,4})?$/', $texto)) {
        return null;
    }
    $numero = (float) $texto;
    if ($numero <= 0 || $numero > 999999.9999) {
        return null;
    }

    return number_format($numero, 4, '.', '');
}

function precioDeUnidad(mixed $valor): ?string
{
    $texto = trim(str_replace(',', '.', (string) $valor));
    if ($texto === '') {
        $texto = '0';
    }
    if (str_starts_with($texto, '.')) {
        $texto = '0' . $texto;
    }
    if (!preg_match('/^\d{1,9}(\.\d{1,6})?$/', $texto)) {
        return null;
    }
    $numero = (float) $texto;
    if ($numero < 0 || $numero > 999999999.999999) {
        return null;
    }

    return number_format($numero, 6, '.', '');
}

function textoDePrecio(mixed $valor): string
{
    $precio = precioDeUnidad($valor);
    if ($precio === null) {
        return '0.00';
    }
    $texto = rtrim(rtrim($precio, '0'), '.');
    if (!str_contains($texto, '.')) {
        return $texto . '.00';
    }
    $decimales = strlen(substr($texto, strpos($texto, '.') + 1));
    if ($decimales < 2) {
        return $texto . str_repeat('0', 2 - $decimales);
    }

    return $texto;
}

function unidadesDeEntrada(array $entrada): array
{
    $filas = $entrada['unidades'] ?? null;
    if (!is_array($filas)) {
        return [unidadEnBlanco(unidadDeArticulo($entrada['unidad'] ?? 'UND'))];
    }

    $unidades = [];
    foreach ($filas as $fila) {
        if (!is_array($fila)) {
            continue;
        }
        $cruda = trim(str_replace(',', '.', (string) ($fila['equivalencia'] ?? '')));
        $equivalencia = equivalenciaDeUnidad($cruda === '' ? '1' : $cruda);
        $unidades[] = [
            'id' => max(0, (int) ($fila['id'] ?? 0)),
            'descripcion' => textoMayusculas($fila['descripcion'] ?? '', 50),
            'equivalencia' => $equivalencia ?? $cruda,
            'precio' => ($precio = precioDeUnidad($fila['precio'] ?? '')) === null
                ? trim(str_replace(',', '.', (string) ($fila['precio'] ?? '')))
                : textoDePrecio($precio),
            'defecto' => false,
        ];
    }
    if ($unidades === []) {
        $unidades[] = unidadEnBlanco('UND');
    }
    $indice = (int) ($entrada['unidad_defecto'] ?? 0);
    if (!isset($unidades[$indice])) {
        $indice = 0;
    }
    $unidades[$indice]['defecto'] = true;

    return $unidades;
}

function unidadEnBlanco(string $descripcion): array
{
    return [
        'id' => 0,
        'descripcion' => unidadDeArticulo($descripcion),
        'equivalencia' => '1.0000',
        'precio' => '0.00',
        'defecto' => true,
    ];
}

function listarUnidadesDeArticulo($conexion, int $articulo, int $sede = 0): array
{
    $sql = 'SELECT u.iCodUnd, u.vDescri, u.nEquiva, CAST(u.bDefect AS int) AS defecto, p.nPrec01
            FROM SGUnidad u
            LEFT JOIN SGPrecio p ON p.iCodUnd = u.iCodUnd AND p.siCodSuc = ?
            WHERE u.iCodArt = ?
            ORDER BY CASE WHEN u.bDefect = 1 THEN 0 ELSE 1 END, u.nEquiva, u.iCodUnd';
    $resultado = sqlsrv_query($conexion, $sql, [$sede, $articulo]);
    $unidades = [];
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $unidades[] = [
                'id' => (int) $fila['iCodUnd'],
                'descripcion' => trim((string) $fila['vDescri']),
                'equivalencia' => equivalenciaDeUnidad($fila['nEquiva']) ?? '1.0000',
                'precio' => textoDePrecio($fila['nPrec01'] ?? '0'),
                'defecto' => (int) $fila['defecto'] === 1,
            ];
        }
        sqlsrv_free_stmt($resultado);
    }
    if ($unidades === []) {
        return [unidadEnBlanco('UND')];
    }
    $hayDefecto = false;
    foreach ($unidades as $unidad) {
        if ($unidad['defecto']) {
            $hayDefecto = true;
            break;
        }
    }
    if (!$hayDefecto) {
        $unidades[0]['defecto'] = true;
    }

    return $unidades;
}

function guardarUnidadesArticulo($conexion, int $articulo, array $unidades): bool
{
    $resultado = sqlsrv_query($conexion, 'SELECT iCodUnd FROM SGUnidad WHERE iCodArt = ?', [$articulo]);
    if ($resultado === false) {
        return false;
    }
    $existentes = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $existentes[(int) $fila['iCodUnd']] = true;
    }
    sqlsrv_free_stmt($resultado);

    $conservar = [];
    $nuevas = [];
    foreach ($unidades as $unidad) {
        $id = (int) $unidad['id'];
        if ($id > 0 && isset($existentes[$id])) {
            $conservar[$id] = $unidad;
        } else {
            $nuevas[] = $unidad;
        }
    }

    $quitar = $conservar === [] ? array_keys($existentes) : array_values(array_diff(array_keys($existentes), array_keys($conservar)));
    if ($quitar !== []) {
        $marcas = implode(', ', array_fill(0, count($quitar), '?'));
        $precios = sqlsrv_query($conexion, 'DELETE FROM SGPrecio WHERE iCodUnd IN (' . $marcas . ')', $quitar);
        if ($precios === false) {
            return false;
        }
        sqlsrv_free_stmt($precios);
    }

    if ($conservar === []) {
        $borrado = sqlsrv_query($conexion, 'DELETE FROM SGUnidad WHERE iCodArt = ?', [$articulo]);
    } else {
        $marcas = implode(', ', array_fill(0, count($conservar), '?'));
        $parametros = array_merge([$articulo], array_keys($conservar));
        $borrado = sqlsrv_query(
            $conexion,
            'DELETE FROM SGUnidad WHERE iCodArt = ? AND iCodUnd NOT IN (' . $marcas . ')',
            $parametros
        );
    }
    if ($borrado === false) {
        return false;
    }
    sqlsrv_free_stmt($borrado);

    foreach ($conservar as $id => $unidad) {
        $actualizado = sqlsrv_query(
            $conexion,
            'UPDATE SGUnidad SET vDescri = ?, nEquiva = ?, bDefect = ? WHERE iCodUnd = ? AND iCodArt = ?',
            [
                unidadDeArticulo($unidad['descripcion']),
                equivalenciaDeUnidad($unidad['equivalencia']),
                $unidad['defecto'] ? 1 : 0,
                $id,
                $articulo,
            ]
        );
        if ($actualizado === false) {
            return false;
        }
        sqlsrv_free_stmt($actualizado);
    }

    foreach ($nuevas as $unidad) {
        $insertado = sqlsrv_query(
            $conexion,
            'INSERT INTO SGUnidad (iCodArt, vDescri, nEquiva, bDefect) VALUES (?, ?, ?, ?)',
            [
                $articulo,
                unidadDeArticulo($unidad['descripcion']),
                equivalenciaDeUnidad($unidad['equivalencia']),
                $unidad['defecto'] ? 1 : 0,
            ]
        );
        if ($insertado === false) {
            return false;
        }
        sqlsrv_free_stmt($insertado);
    }

    return true;
}

function guardarStockPorSede($conexion, int $articulo): bool
{
    $sedes = sqlsrv_query(
        $conexion,
        'SELECT siCodSuc FROM SGSucsal WHERE CAST(Activo AS int) = 1 ORDER BY siCodSuc'
    );
    if ($sedes === false) {
        return false;
    }
    $codigos = [];
    while ($fila = sqlsrv_fetch_array($sedes, SQLSRV_FETCH_ASSOC)) {
        $codigos[] = (int) $fila['siCodSuc'];
    }
    sqlsrv_free_stmt($sedes);
    if ($codigos === []) {
        return false;
    }

    $maximo = sqlsrv_query($conexion, 'SELECT ISNULL(MAX(iCodStk), 0) AS maximo FROM SGStkArt WITH (UPDLOCK, HOLDLOCK)');
    if ($maximo === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($maximo);
    $siguiente = (int) ($fila['maximo'] ?? 0) + 1;

    foreach ($codigos as $sucursal) {
        if ($siguiente < 1 || $siguiente > 2147483647) {
            return false;
        }
        $insertado = sqlsrv_query(
            $conexion,
            'INSERT INTO SGStkArt (iCodStk, iCodArt, siCodSuc) VALUES (?, ?, ?)',
            [$siguiente, $articulo, $sucursal]
        );
        if ($insertado === false) {
            return false;
        }
        sqlsrv_free_stmt($insertado);
        $siguiente++;
    }

    return true;
}

function guardarPreciosPorSede($conexion, int $articulo, int $sede, array $unidades): bool
{
    $sedes = sqlsrv_query(
        $conexion,
        'SELECT siCodSuc FROM SGSucsal WHERE CAST(Activo AS int) = 1 ORDER BY siCodSuc'
    );
    if ($sedes === false) {
        return false;
    }
    $codigos = [];
    while ($fila = sqlsrv_fetch_array($sedes, SQLSRV_FETCH_ASSOC)) {
        $codigos[] = (int) $fila['siCodSuc'];
    }
    sqlsrv_free_stmt($sedes);
    if ($codigos === []) {
        return false;
    }

    $consulta = sqlsrv_query($conexion, 'SELECT iCodUnd FROM SGUnidad WHERE iCodArt = ? ORDER BY iCodUnd', [$articulo]);
    if ($consulta === false) {
        return false;
    }
    $codigosUnidad = [];
    while ($fila = sqlsrv_fetch_array($consulta, SQLSRV_FETCH_ASSOC)) {
        $codigosUnidad[] = (int) $fila['iCodUnd'];
    }
    sqlsrv_free_stmt($consulta);
    if ($codigosUnidad === []) {
        return false;
    }

    $maximo = sqlsrv_query($conexion, 'SELECT ISNULL(MAX(iCodPrc), 0) AS maximo FROM SGPrecio WITH (UPDLOCK, HOLDLOCK)');
    if ($maximo === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($maximo);
    $siguiente = (int) ($fila['maximo'] ?? 0) + 1;

    foreach ($codigosUnidad as $unidad) {
        foreach ($codigos as $sucursal) {
            $existe = sqlsrv_query(
                $conexion,
                'SELECT TOP 1 iCodPrc FROM SGPrecio WHERE iCodUnd = ? AND siCodSuc = ?',
                [$unidad, $sucursal]
            );
            if ($existe === false) {
                return false;
            }
            $ya = sqlsrv_fetch_array($existe, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($existe);
            if ($ya !== null && $ya !== false) {
                continue;
            }
            if ($siguiente < 1 || $siguiente > 2147483647) {
                return false;
            }
            $insertado = sqlsrv_query(
                $conexion,
                'INSERT INTO SGPrecio (iCodPrc, iCodUnd, siCodSuc) VALUES (?, ?, ?)',
                [$siguiente, $unidad, $sucursal]
            );
            if ($insertado === false) {
                return false;
            }
            sqlsrv_free_stmt($insertado);
            $siguiente++;
        }
    }

    foreach ($unidades as $unidad) {
        $precio = precioDeUnidad($unidad['precio'] ?? '');
        if ($precio === null) {
            return false;
        }
        $codigo = codigoDeUnidadGuardada($conexion, $articulo, $unidad);
        if ($codigo === null) {
            return false;
        }
        $actualizado = sqlsrv_query(
            $conexion,
            'UPDATE SGPrecio SET nPrec01 = ? WHERE iCodUnd = ? AND siCodSuc = ?',
            [$precio, $codigo, $sede]
        );
        if ($actualizado === false) {
            return false;
        }
        $cambiadas = sqlsrv_rows_affected($actualizado);
        sqlsrv_free_stmt($actualizado);
        if ($cambiadas === false || $cambiadas < 1) {
            return false;
        }
    }

    return true;
}

function codigoDeUnidadGuardada($conexion, int $articulo, array $unidad): ?int
{
    $codigo = (int) ($unidad['id'] ?? 0);
    if ($codigo > 0) {
        $resultado = sqlsrv_query(
            $conexion,
            'SELECT TOP 1 iCodUnd FROM SGUnidad WHERE iCodUnd = ? AND iCodArt = ?',
            [$codigo, $articulo]
        );
    } else {
        $resultado = sqlsrv_query(
            $conexion,
            'SELECT TOP 1 iCodUnd FROM SGUnidad WHERE iCodArt = ? AND vDescri = ? ORDER BY iCodUnd DESC',
            [$articulo, unidadDeArticulo($unidad['descripcion'] ?? '')]
        );
    }
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return (int) $fila['iCodUnd'];
}

function textoDeStock(mixed $valor): string
{
    if ($valor === null || $valor === '') {
        return '0.000';
    }

    return number_format((float) $valor, 3, '.', '');
}

function modificarArticulo($conexion, int $id, array $datos, string $usuario): array
{
    if (buscarArticulo($conexion, $id) === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro el articulo.'];
    }
    if (!existeNivelArticulo($conexion, (int) $datos['nivel1']) || !existeSucursalArticulo($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 1 o la sucursal no estan disponibles.'];
    }

    if (!sqlsrv_begin_transaction($conexion)) {
        return falloDeArticulo($conexion, 'No se pudo modificar el articulo.', 'articulos.modificar', $usuario, false);
    }

    $sql = 'UPDATE ARDetArt
            SET iCodMa4 = ?, siCodSuc = ?, vCodAlt = ?, vDescri = ?, vDesCor = ?, bActivo = ?, vObserv = ?,
                vNomUsu = ?, sdFecAct = GETDATE()
            WHERE iCodArt = ?';
    $parametros = array_slice(parametrosDeArticulo($datos, $usuario), 0, 8);
    $parametros[] = $id;
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return falloDeArticulo($conexion, 'No se pudo modificar el articulo.', 'articulos.modificar', $usuario, true);
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No se encontro el articulo.'];
    }
    if (!guardarUnidadesArticulo($conexion, $id, $datos['unidades'])) {
        return falloDeArticulo($conexion, 'No se pudo guardar la unidad.', 'articulos.unidad', $usuario, true);
    }
    if (!guardarPreciosPorSede($conexion, $id, (int) ($datos['sedePrecio'] ?? 0), $datos['unidades'])) {
        return falloDeArticulo($conexion, 'No se pudo guardar el precio del articulo.', 'articulos.precio', $usuario, true);
    }
    sqlsrv_commit($conexion);

    return ['ok' => true, 'id' => $id];
}

function parametrosDeArticulo(array $datos, string $usuario): array
{
    $nombre = recortarTexto($usuario, 30);

    return [
        (int) $datos['nivel1'],
        (int) $datos['sucursal'],
        $datos['alterno'],
        $datos['descripcion'],
        $datos['corta'],
        $datos['activo'] ? 1 : 0,
        $datos['observacion'],
        $nombre,
        recortarTexto($usuario, 50),
    ];
}

function existeNivelArticulo($conexion, int $id): bool
{
    $resultado = sqlsrv_query($conexion, 'SELECT TOP 1 iCodMa4 FROM ARMstra4 WHERE iCodMa4 = ?', [$id]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function existeSucursalArticulo($conexion, int $id): bool
{
    if ($id === 0) {
        return true;
    }
    $resultado = sqlsrv_query($conexion, 'SELECT TOP 1 siCodSuc FROM SGSucsal WHERE siCodSuc = ?', [$id]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function falloDeArticulo($conexion, string $mensaje, string $origen, string $usuario, bool $revertir): array
{
    $nativos = erroresNativosSql();
    if ($revertir) {
        sqlsrv_rollback($conexion);
    }
    guardarErroresNativos($conexion, $origen, $usuario, $nativos);
    $detalle = textoDeErroresNativos($nativos);
    if ($detalle !== '') {
        $mensaje .= ' ' . $detalle;
    }

    return ['ok' => false, 'mensaje' => $mensaje];
}

function erroresNativosSql(): array
{
    $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    if (!is_array($errores)) {
        return [];
    }

    $nativos = [];
    foreach ($errores as $error) {
        $fila = [
            'sqlstate' => recortarTexto($error['SQLSTATE'] ?? '', 5),
            'codigo' => (int) ($error['code'] ?? 0),
            'mensaje' => recortarTexto($error['message'] ?? '', 2000),
        ];
        if ($fila['mensaje'] === '') {
            continue;
        }
        $clave = $fila['sqlstate'] . '|' . $fila['codigo'] . '|' . $fila['mensaje'];
        $nativos[$clave] = $fila;
    }

    return array_values($nativos);
}

function textoDeErroresNativos(array $nativos): string
{
    $textos = [];
    foreach ($nativos as $error) {
        $texto = preg_replace('/^\[[^\]]+\](?:\[[^\]]+\])*/', '', $error['mensaje']) ?? $error['mensaje'];
        $texto = trim($texto);
        if ($texto !== '' && !in_array($texto, $textos, true)) {
            $textos[] = $texto;
        }
    }

    return implode(' ', $textos);
}

function guardarErroresNativos($conexion, string $origen, string $usuario, array $nativos): void
{
    if ($nativos === [] || !asegurarTablaErrorSql($conexion)) {
        return;
    }

    $sql = 'INSERT INTO WebSqlError (vOrigen, vUsuario, vSqlState, iCodigo, vMensaje) VALUES (?, ?, ?, ?, ?)';
    foreach ($nativos as $error) {
        $resultado = sqlsrv_query($conexion, $sql, [
            recortarTexto($origen, 40),
            recortarTexto($usuario, 30),
            $error['sqlstate'],
            $error['codigo'],
            $error['mensaje'],
        ]);
        if ($resultado !== false) {
            sqlsrv_free_stmt($resultado);
        }
    }
}

function asegurarTablaErrorSql($conexion): bool
{
    $sql = "IF OBJECT_ID('dbo.WebSqlError', 'U') IS NULL
            CREATE TABLE dbo.WebSqlError (
                iCodErr int IDENTITY(1,1) NOT NULL CONSTRAINT PK_WebSqlError PRIMARY KEY,
                sdFecha datetime NOT NULL CONSTRAINT DF_WebSqlError_sdFecha DEFAULT (GETDATE()),
                vOrigen varchar(40) NOT NULL,
                vUsuario varchar(30) NOT NULL,
                vSqlState char(5) NOT NULL,
                iCodigo int NOT NULL,
                vMensaje nvarchar(2000) NOT NULL
            )";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return false;
    }
    sqlsrv_free_stmt($resultado);

    return true;
}

function urlListadoArticulos(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}
