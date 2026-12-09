<?php

function datosDeEmpresa(array $entrada, bool $esNuevo = false): array
{
    return [
        'ruc' => textoMayusculas($entrada['ruc'] ?? '', 50),
        'razon' => textoMayusculas($entrada['razon'] ?? '', 100),
        'comercial' => textoMayusculas($entrada['comercial'] ?? '', 100),
        'direccion' => textoMayusculas($entrada['direccion'] ?? '', 200),
        'departamento' => textoMayusculas($entrada['departamento'] ?? '', 50),
        'provincia' => textoMayusculas($entrada['provincia'] ?? '', 50),
        'distrito' => textoMayusculas($entrada['distrito'] ?? '', 50),
        'ubigeo' => textoMayusculas($entrada['ubigeo'] ?? '', 50),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarEmpresa(array $datos): array
{
    $errores = [];
    if ($datos['ruc'] === '') {
        $errores[] = 'Indica el RUC.';
    }
    if ($datos['razon'] === '') {
        $errores[] = 'Indica la razon social.';
    }

    return $errores;
}

function rucOcupado($conexion, string $ruc, int $excepto): bool
{
    $sql = 'SELECT TOP 1 iCodEmp FROM Empresas WHERE vRuc = ? AND iCodEmp <> ?';
    $resultado = sqlsrv_query($conexion, $sql, [$ruc, $excepto]);
    if ($resultado === false) {
        return true;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function listarEmpresas($conexion, int $pagina, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    $total = contarEmpresas($conexion);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;

    $sql = 'SELECT iCodEmp, vRuc, vRazonSocial, vNombreComercial, vDireccion,
                   vDpto, vProv, vDist, vUbigeo, CAST(Activo AS int) AS Activo
            FROM Empresas
            ORDER BY vRazonSocial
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

function datosDeEmpresaPdf($conexion): array
{
    $sede = sedeActual();
    $empresa = $sede === null ? null : buscarEmpresa($conexion, (int) $sede['empresa']);

    return [
        'razon' => (string) ($empresa['datos']['razon'] ?? ''),
        'ruc' => (string) ($empresa['datos']['ruc'] ?? ''),
        'sede' => (string) ($sede['nombre'] ?? ''),
    ];
}

function nombreDeEmpresaVisible($conexion): string
{
    $sql = "SELECT TOP 1 COALESCE(NULLIF(LTRIM(RTRIM(vNombreComercial)), ''), LTRIM(RTRIM(vRazonSocial))) AS nombre
            FROM Empresas
            ORDER BY CASE WHEN CAST(Activo AS int) = 1 THEN 0 ELSE 1 END, iCodEmp";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return '';
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return trim((string) ($fila['nombre'] ?? ''));
}

function contarEmpresas($conexion): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM Empresas');
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function buscarEmpresa($conexion, int $id): ?array
{
    if ($id < 0) {
        return null;
    }

    $sql = 'SELECT iCodEmp, vRuc, vRazonSocial, vNombreComercial, vDireccion,
                   vDpto, vProv, vDist, vUbigeo, CAST(Activo AS int) AS Activo
            FROM Empresas
            WHERE iCodEmp = ?';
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
        'id' => (int) $fila['iCodEmp'],
        'datos' => datosDesdeFilaEmpresa($fila),
    ];
}

function datosDesdeFilaEmpresa(array $fila): array
{
    return [
        'ruc' => trim((string) $fila['vRuc']),
        'razon' => trim((string) $fila['vRazonSocial']),
        'comercial' => trim((string) $fila['vNombreComercial']),
        'direccion' => trim((string) $fila['vDireccion']),
        'departamento' => trim((string) $fila['vDpto']),
        'provincia' => trim((string) $fila['vProv']),
        'distrito' => trim((string) $fila['vDist']),
        'ubigeo' => trim((string) $fila['vUbigeo']),
        'activo' => (int) $fila['Activo'] === 1,
    ];
}

function crearEmpresa($conexion, array $datos): array
{
    if (rucOcupado($conexion, $datos['ruc'], -1)) {
        return ['ok' => false, 'mensaje' => 'Ese RUC ya esta registrado.'];
    }

    $maximo = sqlsrv_query($conexion, 'SELECT ISNULL(MAX(iCodEmp), 0) AS maximo FROM Empresas');
    $tope = $maximo ? sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC) : null;
    if ($maximo) {
        sqlsrv_free_stmt($maximo);
    }
    if ((int) ($tope['maximo'] ?? 0) >= 255) {
        return ['ok' => false, 'mensaje' => 'No hay codigo disponible para otra empresa.'];
    }

    $sql = 'INSERT INTO Empresas
                (iCodEmp, vRuc, vRazonSocial, vNombreComercial, vDireccion, vDpto, vProv, vDist, vUbigeo, sdFecIni, Activo)
            OUTPUT INSERTED.iCodEmp
            SELECT ISNULL(MAX(iCodEmp), 0) + 1, ?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), ?
            FROM Empresas';
    $resultado = sqlsrv_query($conexion, $sql, [
        $datos['ruc'],
        $datos['razon'],
        $datos['comercial'],
        $datos['direccion'],
        $datos['departamento'],
        $datos['provincia'],
        $datos['distrito'],
        $datos['ubigeo'],
        $datos['activo'] ? 1 : 0,
    ]);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar la empresa.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => (int) $fila['iCodEmp']];
}

function modificarEmpresa($conexion, int $id, array $datos): array
{
    if ($id < 0 || buscarEmpresa($conexion, $id) === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro la empresa.'];
    }
    if (rucOcupado($conexion, $datos['ruc'], $id)) {
        return ['ok' => false, 'mensaje' => 'Ese RUC ya esta registrado.'];
    }

    $sql = 'UPDATE Empresas
            SET vRuc = ?, vRazonSocial = ?, vNombreComercial = ?, vDireccion = ?,
                vDpto = ?, vProv = ?, vDist = ?, vUbigeo = ?, Activo = ?
            WHERE iCodEmp = ?';
    $resultado = sqlsrv_query($conexion, $sql, [
        $datos['ruc'],
        $datos['razon'],
        $datos['comercial'],
        $datos['direccion'],
        $datos['departamento'],
        $datos['provincia'],
        $datos['distrito'],
        $datos['ubigeo'],
        $datos['activo'] ? 1 : 0,
        $id,
    ]);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar la empresa.'];
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro la empresa.'];
    }

    return ['ok' => true, 'id' => $id];
}

function urlListadoEmpresas(string $opcion, int $pagina): string
{
    return 'pagina.php?' . http_build_query(['opcion' => $opcion, 'pagina' => $pagina]);
}
