<?php

function datosDeNivel1(array $entrada, bool $esNuevo = false): array
{
    return [
        'nivel' => trim((string) ($entrada['nivel'] ?? '')),
        'sucursal' => trim((string) ($entrada['sucursal'] ?? '')),
        'alterno' => textoMayusculas($entrada['alterno'] ?? '', 10),
        'descripcion' => textoMayusculas($entrada['descripcion'] ?? '', 100),
        'valor' => trim(str_replace(',', '.', (string) ($entrada['valor'] ?? ($esNuevo ? '0' : '')))),
        'observacion' => textoMayusculas($entrada['observacion'] ?? '', 1000),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarNivel1(array $datos): array
{
    $errores = [];
    if (codigoDeNivel1($datos['nivel']) === null) {
        $errores[] = 'Elige el nivel 2.';
    }
    if (codigoDeNivel1($datos['sucursal']) === null || (int) $datos['sucursal'] > 255) {
        $errores[] = 'Elige la sucursal.';
    }
    if ($datos['descripcion'] === '') {
        $errores[] = 'Indica la descripcion.';
    }
    if (valorDeNivel1($datos['valor']) === null) {
        $errores[] = 'Indica un valor entre 0 y 99999.99999.';
    }

    return $errores;
}

function codigoDeNivel1(string $valor): ?int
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

function valorDeNivel1(string $valor): ?string
{
    if ($valor === '') {
        return '0.00000';
    }
    if (!is_numeric($valor)) {
        return null;
    }
    $numero = round((float) $valor, 5);
    if ($numero < 0 || $numero > 99999.99999) {
        return null;
    }

    return number_format($numero, 5, '.', '');
}

function listarNivel1($conexion, int $pagina, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    $total = contarNivel1($conexion);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;
    $sql = 'SELECT n.iCodMa4, n.vCodAlt, n.vDescri, n.nValor1, CAST(n.bActivo AS int) AS Activo,
                   p.vDescri AS nivel,
                   CASE WHEN n.siCodSuc = 0 THEN \'Sin sucursal\' ELSE s.vDescri END AS sucursal
            FROM ARMstra4 n
            LEFT JOIN ARMstra3 p ON p.iCodMa3 = n.iCodMa3
            OUTER APPLY (
                SELECT TOP 1 vDescri FROM SGSucsal WHERE siCodSuc = n.siCodSuc ORDER BY iCodEmp
            ) s
            ORDER BY n.vDescri, n.iCodMa4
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

function contarNivel1($conexion): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM ARMstra4');
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function buscarNivel1($conexion, int $id): ?array
{
    if ($id < 0) {
        return null;
    }
    $sql = 'SELECT iCodMa4, iCodMa3, siCodSuc, vCodAlt, vDescri, nValor1, vObserv,
                   CAST(bActivo AS int) AS Activo
            FROM ARMstra4
            WHERE iCodMa4 = ?';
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
        'id' => (int) $fila['iCodMa4'],
        'datos' => [
            'nivel' => (string) (int) $fila['iCodMa3'],
            'sucursal' => (string) (int) $fila['siCodSuc'],
            'alterno' => trim((string) ($fila['vCodAlt'] ?? '')),
            'descripcion' => trim((string) $fila['vDescri']),
            'valor' => number_format((float) ($fila['nValor1'] ?? 0), 5, '.', ''),
            'observacion' => trim((string) ($fila['vObserv'] ?? '')),
            'activo' => (int) $fila['Activo'] === 1,
        ],
    ];
}

function catalogoDeNivel1($conexion): array
{
    $niveles = [];
    $resultado = sqlsrv_query($conexion, 'SELECT iCodMa3, vDescri FROM ARMstra3 ORDER BY vDescri, iCodMa3');
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $niveles[] = [
                'id' => (int) $fila['iCodMa3'],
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

    return ['niveles' => $niveles, 'sucursales' => $sucursales];
}

function crearNivel1($conexion, array $datos): array
{
    if (!existeNivelSuperior($conexion, (int) $datos['nivel']) || !existeSucursalNivel1($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 2 o la sucursal no estan disponibles.'];
    }
    $maximo = sqlsrv_query($conexion, 'SELECT ISNULL(MAX(iCodMa4), -1) AS maximo FROM ARMstra4');
    $tope = $maximo ? sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC) : null;
    if ($maximo) {
        sqlsrv_free_stmt($maximo);
    }
    if ((int) ($tope['maximo'] ?? -1) >= 2147483647) {
        return ['ok' => false, 'mensaje' => 'No hay codigo disponible para otro nivel 1.'];
    }

    $sql = 'INSERT INTO ARMstra4
                (iCodMa4, iCodMa3, siCodSuc, vCodAlt, vDescri, nValor1, bActivo, vObserv)
            OUTPUT INSERTED.iCodMa4
            SELECT ISNULL(MAX(iCodMa4), -1) + 1, ?, ?, ?, ?, ?, ?, ?
            FROM ARMstra4';
    $resultado = sqlsrv_query($conexion, $sql, parametrosDeNivel1($datos));
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar el nivel 1.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => (int) $fila['iCodMa4']];
}

function modificarNivel1($conexion, int $id, array $datos): array
{
    if (buscarNivel1($conexion, $id) === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro el nivel 1.'];
    }
    if (!existeNivelSuperior($conexion, (int) $datos['nivel']) || !existeSucursalNivel1($conexion, (int) $datos['sucursal'])) {
        return ['ok' => false, 'mensaje' => 'El nivel 2 o la sucursal no estan disponibles.'];
    }

    $sql = 'UPDATE ARMstra4
            SET iCodMa3 = ?, siCodSuc = ?, vCodAlt = ?, vDescri = ?, nValor1 = ?, bActivo = ?, vObserv = ?
            WHERE iCodMa4 = ?';
    $parametros = parametrosDeNivel1($datos);
    $parametros[] = $id;
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar el nivel 1.'];
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro el nivel 1.'];
    }

    return ['ok' => true, 'id' => $id];
}

function parametrosDeNivel1(array $datos): array
{
    return [
        codigoDeNivel1($datos['nivel']),
        codigoDeNivel1($datos['sucursal']),
        $datos['alterno'],
        $datos['descripcion'],
        valorDeNivel1($datos['valor']),
        $datos['activo'] ? 1 : 0,
        $datos['observacion'],
    ];
}

function existeNivelSuperior($conexion, int $id): bool
{
    $resultado = sqlsrv_query($conexion, 'SELECT TOP 1 iCodMa3 FROM ARMstra3 WHERE iCodMa3 = ?', [$id]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function existeSucursalNivel1($conexion, int $id): bool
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

function urlListadoNivel1(string $opcion, int $pagina): string
{
    return 'pagina.php?' . http_build_query(['opcion' => $opcion, 'pagina' => $pagina]);
}
