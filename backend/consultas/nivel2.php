<?php

function datosDeNivel2(array $entrada, bool $esNuevo = false): array
{
    return [
        'nivel1' => trim((string) ($entrada['nivel1'] ?? '')),
        'sucursal' => trim((string) ($entrada['sucursal'] ?? '')),
        'alterno' => textoMayusculas($entrada['alterno'] ?? '', 10),
        'descripcion' => textoMayusculas($entrada['descripcion'] ?? '', 100),
        'reporte' => isset($entrada['reporte']) && (
            $entrada['reporte'] === true || $entrada['reporte'] === 1 || (string) $entrada['reporte'] === '1'
        ),
        'valor' => trim(str_replace(',', '.', (string) ($entrada['valor'] ?? ($esNuevo ? '0' : '')))),
        'observacion' => textoMayusculas($entrada['observacion'] ?? '', 1000),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarNivel2(array $datos): array
{
    $errores = [];
    if (codigoDeNivel2($datos['nivel1']) === null) {
        $errores[] = 'Elige el nivel 1.';
    }
    if (codigoDeNivel2($datos['sucursal']) === null || (int) $datos['sucursal'] > 255) {
        $errores[] = 'Elige la sucursal.';
    }
    if ($datos['descripcion'] === '') {
        $errores[] = 'Indica la descripcion.';
    }
    if (valorDeNivel2($datos['valor']) === null) {
        $errores[] = 'Indica un valor entre 0 y 99.99999.';
    }

    return $errores;
}

function codigoDeNivel2(string $valor): ?int
{
    if ($valor === '' || !preg_match('/^\d+$/', $valor)) {
        return null;
    }
    $codigo = (int) $valor;
    if ($codigo > 2147483647) {
        return null;
    }

    return $codigo;
}

function valorDeNivel2(string $valor): ?string
{
    if ($valor === '') {
        return '0.00000';
    }
    if (!is_numeric($valor)) {
        return null;
    }
    $numero = round((float) $valor, 5);
    if ($numero < 0 || $numero > 99.99999) {
        return null;
    }

    return number_format($numero, 5, '.', '');
}

function listarNivel2($conexion, int $pagina, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    $total = contarNivel2($conexion);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;
    $sql = 'SELECT n.iCodMa3, n.vCodAlt, n.vDescri, n.nValor1, CAST(n.bActivo AS int) AS Activo,
                   CAST(n.bRpt AS int) AS Reporte, p.vDescri AS nivel1, s.vDescri AS sucursal
            FROM ARMstra3 n
            LEFT JOIN ARMstra2 p ON p.iCodMa2 = n.iCodMa2
            OUTER APPLY (
                SELECT TOP 1 vDescri FROM SGSucsal WHERE siCodSuc = n.siCodSuc ORDER BY iCodEmp
            ) s
            ORDER BY n.vDescri, n.iCodMa3
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, [$desde, $porPagina]);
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
    ];
}

function contarNivel2($conexion): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM ARMstra3');
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function buscarNivel2($conexion, int $id): ?array
{
    if ($id < 0) {
        return null;
    }
    $sql = 'SELECT iCodMa3, iCodMa2, siCodSuc, vCodAlt, vDescri, nValor1, vObserv,
                   CAST(bActivo AS int) AS Activo, CAST(bRpt AS int) AS Reporte
            FROM ARMstra3
            WHERE iCodMa3 = ?';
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
        'id' => (int) $fila['iCodMa3'],
        'datos' => [
            'nivel1' => (string) (int) $fila['iCodMa2'],
            'sucursal' => (string) (int) $fila['siCodSuc'],
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) $fila['vDescri']),
            'valor' => number_format((float) ($fila['nValor1'] ?? 0), 5, '.', ''),
            'observacion' => trim((string) ($fila['vObserv'] ?? '')),
            'activo' => (int) $fila['Activo'] === 1,
            'reporte' => (int) $fila['Reporte'] === 1,
        ],
    ];
}

function catalogoDeNivel2($conexion): array
{
    $nivel1 = [];
    $resultado = sqlsrv_query($conexion, 'SELECT iCodMa2, vDescri FROM ARMstra2 ORDER BY vDescri, iCodMa2');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $nivel1[] = [
                'id' => (int) $fila['iCodMa2'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    $sucursales = [];
    $resultado = sqlsrv_query($conexion, 'SELECT iCodEmp, siCodSuc, vDescri FROM SGSucsal ORDER BY iCodEmp, siCodSuc');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $sucursales[] = [
                'id' => (int) $fila['siCodSuc'],
                'nombre' => trim((string) $fila['vDescri']),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }

    return ['nivel1' => $nivel1, 'sucursales' => $sucursales];
}

function crearNivel2($conexion, array $datos): array
{
    if (!existeNivel1($conexion, (int) $datos['nivel1']) || !existeSucursalNivel2($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 1 o la sucursal no estan disponibles.'];
    }
    $maximo = sqlsrv_query($conexion, 'SELECT ISNULL(MAX(iCodMa3), -1) AS maximo FROM ARMstra3');
    $tope = $maximo ? sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC) : null;
    if ($maximo) {
        sqlsrv_free_stmt($maximo);
    }
    if ((int) ($tope['maximo'] ?? -1) >= 2147483647) {
        return ['ok' => false, 'mensaje' => 'No hay codigo disponible para otro nivel 2.'];
    }

    $sql = 'INSERT INTO ARMstra3
                (iCodMa3, iCodMa2, siCodSuc, vCodAlt, vDescri, nValor1, bActivo, vObserv, bRpt)
            OUTPUT INSERTED.iCodMa3
            SELECT ISNULL(MAX(iCodMa3), -1) + 1, ?, ?, ?, ?, ?, ?, ?, ?
            FROM ARMstra3';
    $resultado = sqlsrv_query($conexion, $sql, parametrosDeNivel2($datos));
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar el nivel 2.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => (int) $fila['iCodMa3']];
}

function modificarNivel2($conexion, int $id, array $datos): array
{
    if (buscarNivel2($conexion, $id) === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro el nivel 2.'];
    }
    if (!existeNivel1($conexion, (int) $datos['nivel1']) || !existeSucursalNivel2($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 1 o la sucursal no estan disponibles.'];
    }

    $sql = 'UPDATE ARMstra3
            SET iCodMa2 = ?, siCodSuc = ?, vCodAlt = ?, vDescri = ?, nValor1 = ?, bActivo = ?, vObserv = ?, bRpt = ?
            WHERE iCodMa3 = ?';
    $parametros = parametrosDeNivel2($datos);
    $parametros[] = $id;
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar el nivel 2.'];
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro el nivel 2.'];
    }

    return ['ok' => true, 'id' => $id];
}

function parametrosDeNivel2(array $datos): array
{
    return [
        codigoDeNivel2($datos['nivel1']),
        codigoDeNivel2($datos['sucursal']),
        $datos['alterno'],
        $datos['descripcion'],
        valorDeNivel2($datos['valor']),
        $datos['activo'] ? 1 : 0,
        $datos['observacion'],
        $datos['reporte'] ? 1 : 0,
    ];
}

function existeNivel1($conexion, int $id): bool
{
    $resultado = sqlsrv_query($conexion, 'SELECT TOP 1 iCodMa2 FROM ARMstra2 WHERE iCodMa2 = ?', [$id]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function existeSucursalNivel2($conexion, int $id): bool
{
    $resultado = sqlsrv_query($conexion, 'SELECT TOP 1 siCodSuc FROM SGSucsal WHERE siCodSuc = ?', [$id]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function urlListadoNivel2(string $opcion, int $pagina): string
{
    return 'pagina.php?' . http_build_query(['opcion' => $opcion, 'pagina' => $pagina]);
}
