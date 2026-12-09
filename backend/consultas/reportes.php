<?php

function opcionDeReporte($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '0801') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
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

function filtrosDeReportes(array $entrada): array
{
    return [
        'idopcion' => recortarTexto($entrada['idopcion'] ?? '', 50),
        'nombre' => recortarTexto($entrada['nombre'] ?? '', 50),
        'descripcion' => recortarTexto($entrada['descripcion'] ?? '', 80),
        'procedimiento' => recortarTexto($entrada['procedimiento'] ?? '', 50),
    ];
}

function listarReportes($conexion, int $pagina, array $filtros, int $porPagina = 40): array
{
    [$where, $parametros] = condicionesDeReportes($filtros);
    $total = contarReportes($conexion, $where, $parametros);

    $sql = 'SELECT LTRIM(RTRIM(m.IDOpcion)) AS IDOpcion, r.iCodRpt,
                   COALESCE(NULLIF(LTRIM(RTRIM(r.vNombre)), \'\'), LTRIM(RTRIM(m.vDescri))) AS vNombre,
                   COALESCE(NULLIF(LTRIM(RTRIM(r.vDescri)), \'\'), LTRIM(RTRIM(m.vDesLar))) AS vDescri,
                   r.vStore'
        . desdeDeReportes() . $where . '
            ORDER BY m.IDOpcion, r.vNombre, r.iCodRpt';
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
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
        'pagina' => 1,
        'paginas' => $total === 0 ? 0 : 1,
        'porPagina' => $total,
        'filtros' => $filtros,
    ];
}

function contarReportes($conexion, string $where, array $parametros): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total' . desdeDeReportes() . $where, $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function desdeDeReportes(): string
{
    return ' FROM RPMnuCat m LEFT JOIN RPReport r ON r.iCodRpt = m.iCodRpt AND m.iCodRpt > 0';
}

function condicionesDeReportes(array $filtros): array
{
    $where = ['LEN(LTRIM(RTRIM(m.IDOpcion))) <> 2'];
    $parametros = [];
    $columnas = [
        'idopcion' => 'LTRIM(RTRIM(m.IDOpcion))',
        'nombre' => 'COALESCE(NULLIF(LTRIM(RTRIM(r.vNombre)), \'\'), LTRIM(RTRIM(m.vDescri)))',
        'descripcion' => 'COALESCE(NULLIF(LTRIM(RTRIM(r.vDescri)), \'\'), LTRIM(RTRIM(m.vDesLar)))',
        'procedimiento' => 'r.vStore',
    ];
    foreach ($columnas as $clave => $columna) {
        if (($filtros[$clave] ?? '') === '') {
            continue;
        }
        $texto = str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $filtros[$clave]);
        $where[] = $columna . ' LIKE ?';
        $parametros[] = ($clave === 'idopcion' ? '' : '%') . $texto . '%';
    }
    if ($where === []) {
        return ['', []];
    }

    return [' WHERE ' . implode(' AND ', $where), $parametros];
}

function parametrosDeReporte($conexion, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $sql = 'SELECT TOP 1 LTRIM(RTRIM(m.IDOpcion)) AS IDOpcion
            FROM RPMnuCat m
            WHERE m.iCodRpt = ? AND LEN(LTRIM(RTRIM(m.IDOpcion))) = 6';
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }
    $reporte = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($reporte === null || $reporte === false) {
        return null;
    }

    $consulta = 'SELECT iCodParam, iCodSP, LTRIM(RTRIM(vNombre)) AS vNombre, LTRIM(RTRIM(vMask)) AS vMask,
                        LTRIM(RTRIM(vTipCtrl)) AS vTipCtrl, LTRIM(RTRIM(vValor)) AS vValor
                 FROM RPParams
                 WHERE iCodRpt = ?
                 ORDER BY tiOrden, iCodParam';
    $resultado = sqlsrv_query($conexion, $consulta, [$id]);
    $parametros = [];
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $parametros[] = presentarParametro($conexion, $fila);
        }
        sqlsrv_free_stmt($resultado);
    }

    return $parametros;
}

function presentarParametro($conexion, array $fila): array
{
    $nombre = trim((string) ($fila['vNombre'] ?? ''));
    $mascara = trim((string) ($fila['vMask'] ?? ''));
    $valor = trim((string) ($fila['vValor'] ?? ''));
    $control = strtoupper(trim((string) ($fila['vTipCtrl'] ?? '')));
    $tipo = 'texto';
    $opciones = [];
    if ($control === 'DTP') {
        $fecha = DateTime::createFromFormat('!d/m/Y', $valor) ?: DateTime::createFromFormat('!Y-m-d', $valor);
        if ($fecha instanceof DateTime) {
            $tipo = 'fecha';
            $valor = $fecha->format('Y-m-d');
        }
    } elseif ($control === 'COMBOBOX') {
        $tipo = 'combo';
        $opciones = opcionesDeCombo($conexion, (int) ($fila['iCodParam'] ?? 0), (int) ($fila['iCodSP'] ?? 0), $valor);
    }
    $etiqueta = $mascara !== '' ? $mascara : $nombre;

    return [
        'nombre' => $nombre,
        'etiqueta' => $etiqueta,
        'tipo' => $tipo,
        'valor' => $valor,
        'opciones' => $opciones,
    ];
}

function opcionesDeCombo($conexion, int $parametro, int $procedimiento, string $valor): array
{
    $opciones = [];
    $nombre = nombreDeProcedimientoCombo($conexion, $procedimiento);
    if ($nombre !== '') {
        $opciones = filasDeCombo($conexion, $nombre, argumentosDeCombo($conexion, $parametro, $procedimiento));
    }

    return asegurarValorDeCombo($opciones, $valor);
}

function nombreDeProcedimientoCombo($conexion, int $procedimiento): string
{
    if ($procedimiento <= 0) {
        return '';
    }
    $resultado = sqlsrv_query($conexion, 'SELECT LTRIM(RTRIM(vNombre)) AS vNombre FROM RPStore WHERE iCodSP = ?', [$procedimiento]);
    if ($resultado === false) {
        return '';
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    $nombre = trim((string) ($fila['vNombre'] ?? ''));
    if (!preg_match('/^sp[A-Za-z0-9_]+$/', $nombre)) {
        return '';
    }
    $existe = sqlsrv_query($conexion, "SELECT 1 AS ok FROM sys.objects WHERE name = ? AND type = 'P'", [$nombre]);
    if ($existe === false) {
        return '';
    }
    $fila = sqlsrv_fetch_array($existe, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($existe);

    return $fila === null || $fila === false ? '' : $nombre;
}

function argumentosDeCombo($conexion, int $parametro, int $procedimiento): array
{
    $argumentos = leerArgumentosDeCombo($conexion, 'SELECT LTRIM(RTRIM(vNombre)) AS vNombre, LTRIM(RTRIM(vValor)) AS vValor
        FROM RPSPParams WHERE iCodParam = ? AND LTRIM(RTRIM(vNombre)) LIKE \'@%\' ORDER BY iCodSPParam', [$parametro]);
    if ($argumentos !== []) {
        return $argumentos;
    }

    return leerArgumentosDeCombo($conexion, 'SELECT LTRIM(RTRIM(vNombre)) AS vNombre, LTRIM(RTRIM(vValor)) AS vValor
        FROM RPStoreValues WHERE iCodSP = ? AND LTRIM(RTRIM(vNombre)) LIKE \'@%\' ORDER BY iOrd', [$procedimiento]);
}

function leerArgumentosDeCombo($conexion, string $sql, array $parametros): array
{
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    $argumentos = [];
    if ($resultado === false) {
        return [];
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $nombre = trim((string) ($fila['vNombre'] ?? ''));
        if ($nombre !== '') {
            $argumentos[$nombre] = trim((string) ($fila['vValor'] ?? ''));
        }
    }
    sqlsrv_free_stmt($resultado);

    return $argumentos;
}

function filasDeCombo($conexion, string $procedimiento, array $argumentos): array
{
    $oficiales = parametrosOficialesDeCombo($conexion, $procedimiento);
    $partes = [];
    $valores = [];
    foreach ($oficiales as $nombre => $tipo) {
        if (!array_key_exists($nombre, $argumentos)) {
            continue;
        }
        $partes[] = $nombre . ' = ?';
        $valores[] = valorDeArgumentoCombo($tipo, $argumentos[$nombre]);
    }
    $sql = 'EXEC ' . $procedimiento . ($partes === [] ? '' : ' ' . implode(', ', $partes));
    $resultado = sqlsrv_query($conexion, $sql, $valores);
    if ($resultado === false) {
        return [];
    }
    $opciones = [];
    $vistos = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $opcion = opcionDeFilaCombo($fila);
        if ($opcion === null || isset($vistos[$opcion['valor']])) {
            continue;
        }
        $vistos[$opcion['valor']] = true;
        $opciones[] = $opcion;
    }
    sqlsrv_free_stmt($resultado);

    return $opciones;
}

function parametrosOficialesDeCombo($conexion, string $procedimiento): array
{
    $resultado = sqlsrv_query($conexion, 'SELECT p.name AS nombre, TYPE_NAME(p.user_type_id) AS tipo
        FROM sys.parameters p
        INNER JOIN sys.objects o ON o.object_id = p.object_id
        WHERE o.name = ? AND o.type = \'P\'
        ORDER BY p.parameter_id', [$procedimiento]);
    $parametros = [];
    if ($resultado === false) {
        return [];
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $nombre = trim((string) ($fila['nombre'] ?? ''));
        if ($nombre !== '') {
            $parametros[$nombre] = strtolower(trim((string) ($fila['tipo'] ?? '')));
        }
    }
    sqlsrv_free_stmt($resultado);

    return $parametros;
}

function valorDeArgumentoCombo(string $tipo, string $valor)
{
    if (in_array($tipo, ['int', 'smallint', 'tinyint', 'bigint', 'bit'], true)) {
        return (int) $valor;
    }

    return $valor;
}

function opcionDeFilaCombo(array $fila): ?array
{
    if ($fila === []) {
        return null;
    }
    $mapa = [];
    foreach ($fila as $clave => $dato) {
        $mapa[strtolower((string) $clave)] = $dato;
    }
    if (array_key_exists('codigo', $mapa)) {
        $valor = $mapa['codigo'];
        $texto = $mapa['descri'] ?? $mapa['vdescri'] ?? $valor;
    } else {
        $datos = array_values($fila);
        $valor = $datos[0];
        $texto = $datos[1] ?? $valor;
    }
    if ($valor instanceof DateTime) {
        $valor = $valor->format('Y-m-d');
    }
    if ($texto instanceof DateTime) {
        $texto = $texto->format('Y-m-d');
    }
    $valor = trim((string) $valor);
    $texto = trim((string) $texto);

    return ['valor' => $valor, 'texto' => $texto !== '' ? $texto : $valor];
}

function asegurarValorDeCombo(array $opciones, string $valor): array
{
    foreach ($opciones as $opcion) {
        if ($opcion['valor'] === $valor) {
            return $opciones;
        }
    }
    if ($valor !== '') {
        array_unshift($opciones, ['valor' => $valor, 'texto' => $valor]);
    }
    if ($opciones === []) {
        $opciones[] = ['valor' => '', 'texto' => ''];
    }

    return $opciones;
}

function ejecutarReporte($conexion, int $id, array $entrada): ?array
{
    $reporte = datosDeReporte($conexion, $id);
    if ($reporte === null) {
        return null;
    }
    $volver = destinoPermitido((string) ($entrada['volver'] ?? ''));
    if ($volver === '') {
        $volver = 'pagina.php?opcion=0801';
    }
    $resultado = [
        'ok' => false,
        'mensaje' => '',
        'nombre' => $reporte['nombre'],
        'procedimiento' => $reporte['procedimiento'],
        'volver' => $volver,
        'id' => $id,
        'parametros' => [],
        'columnas' => [],
        'filas' => [],
        'total' => 0,
        'truncado' => false,
    ];
    if (!preg_match('/^sp[A-Za-z0-9_]+$/', $reporte['procedimiento']) || !procedimientoExiste($conexion, $reporte['procedimiento'])) {
        $resultado['mensaje'] = 'El reporte no tiene un procedimiento ejecutable.';

        return $resultado;
    }

    $oficiales = parametrosDeProcedimiento($conexion, $reporte['procedimiento']);
    $partes = [];
    $valores = [];
    foreach ($oficiales as $parametro) {
        if ($parametro['salida'] || !array_key_exists($parametro['nombre'], $entrada)) {
            continue;
        }
        $texto = $entrada[$parametro['nombre']];
        if (!is_string($texto)) {
            continue;
        }
        $texto = recortarTexto($texto, 200);
        $resultado['parametros'][$parametro['nombre']] = $texto;
        $partes[] = $parametro['nombre'] . ' = ?';
        $valores[] = valorParaProcedimiento($parametro['tipo'], $texto);
    }
    $sql = 'EXEC ' . $reporte['procedimiento'] . ($partes === [] ? '' : ' ' . implode(', ', $partes));
    $consulta = sqlsrv_query($conexion, $sql, $valores);
    if ($consulta === false) {
        $errores = sqlsrv_errors();
        $resultado['mensaje'] = trim((string) ($errores[0]['message'] ?? 'No se pudo ejecutar el reporte.'));

        return $resultado;
    }

    $meta = sqlsrv_field_metadata($consulta);
    while (($meta === false || $meta === null || $meta === []) && sqlsrv_next_result($consulta)) {
        $meta = sqlsrv_field_metadata($consulta);
    }
    $columnas = [];
    foreach ($meta ?: [] as $campo) {
        $columnas[] = (string) ($campo['Name'] ?? '');
    }
    $filas = [];
    $limite = 500;
    while ($fila = sqlsrv_fetch_array($consulta, SQLSRV_FETCH_ASSOC)) {
        if (count($filas) >= $limite) {
            $resultado['truncado'] = true;
            break;
        }
        $plana = [];
        foreach ($columnas as $columna) {
            $plana[] = textoDeCelda($fila[$columna] ?? null);
        }
        $filas[] = $plana;
    }
    sqlsrv_free_stmt($consulta);
    $resultado['ok'] = true;
    $resultado['columnas'] = $columnas;
    $resultado['filas'] = $filas;
    $resultado['total'] = count($filas);
    guardarValoresDeReporte($conexion, $id, $resultado['parametros']);

    return $resultado;
}

function guardarValoresDeReporte($conexion, int $id, array $valores): void
{
    foreach ($valores as $nombre => $valor) {
        if (!is_string($nombre) || !preg_match('/^@[A-Za-z0-9_]+$/', $nombre) || !is_string($valor)) {
            continue;
        }
        $consulta = sqlsrv_query(
            $conexion,
            'UPDATE RPParams SET vValor = ? WHERE iCodRpt = ? AND LTRIM(RTRIM(vNombre)) = ?',
            [recortarTexto($valor, 200), $id, $nombre]
        );
        if ($consulta !== false) {
            sqlsrv_free_stmt($consulta);
        }
    }
}

function datosDeReporte($conexion, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $sql = 'SELECT TOP 1 COALESCE(NULLIF(LTRIM(RTRIM(r.vNombre)), \'\'), LTRIM(RTRIM(m.vDescri))) AS vNombre,
                   LTRIM(RTRIM(r.vStore)) AS vStore
            FROM RPMnuCat m
            LEFT JOIN RPReport r ON r.iCodRpt = m.iCodRpt AND m.iCodRpt > 0
            WHERE m.iCodRpt = ? AND LEN(LTRIM(RTRIM(m.IDOpcion))) = 6';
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
        'nombre' => trim((string) ($fila['vNombre'] ?? '')),
        'procedimiento' => trim((string) ($fila['vStore'] ?? '')),
    ];
}

function procedimientoExiste($conexion, string $procedimiento): bool
{
    $resultado = sqlsrv_query($conexion, "SELECT 1 AS ok FROM sys.objects WHERE name = ? AND type = 'P'", [$procedimiento]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function parametrosDeProcedimiento($conexion, string $procedimiento): array
{
    $resultado = sqlsrv_query($conexion, 'SELECT p.name AS nombre, TYPE_NAME(p.user_type_id) AS tipo, p.is_output AS salida
        FROM sys.parameters p
        INNER JOIN sys.objects o ON o.object_id = p.object_id
        WHERE o.name = ? AND o.type = \'P\'
        ORDER BY p.parameter_id', [$procedimiento]);
    $parametros = [];
    if ($resultado === false) {
        return [];
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $nombre = trim((string) ($fila['nombre'] ?? ''));
        if ($nombre === '' || !preg_match('/^@[A-Za-z0-9_]+$/', $nombre)) {
            continue;
        }
        $parametros[] = [
            'nombre' => $nombre,
            'tipo' => strtolower(trim((string) ($fila['tipo'] ?? ''))),
            'salida' => (bool) $fila['salida'],
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $parametros;
}

function valorParaProcedimiento(string $tipo, string $valor)
{
    if (in_array($tipo, ['int', 'smallint', 'tinyint', 'bigint', 'bit'], true)) {
        return (int) $valor;
    }
    if (in_array($tipo, ['decimal', 'numeric', 'float', 'real', 'money', 'smallmoney'], true)) {
        $normal = str_replace(',', '.', $valor);

        return is_numeric($normal) ? $normal + 0 : $valor;
    }
    if (in_array($tipo, ['date', 'datetime', 'datetime2', 'smalldatetime'], true)) {
        $fecha = DateTime::createFromFormat('!Y-m-d', $valor) ?: DateTime::createFromFormat('!d/m/Y', $valor);
        if ($fecha instanceof DateTime) {
            return $fecha->format('Y-m-d');
        }
    }

    return $valor;
}

function textoDeCelda($valor): string
{
    if ($valor === null) {
        return '';
    }
    if ($valor instanceof DateTime) {
        return $valor->format('H:i:s') === '00:00:00' ? $valor->format('d/m/Y') : $valor->format('d/m/Y H:i');
    }
    if (is_bool($valor)) {
        return $valor ? '1' : '0';
    }

    return trim((string) $valor);
}

function urlListadoReportes(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}
