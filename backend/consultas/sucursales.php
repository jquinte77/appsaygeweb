<?php

function datosDeSucursal(array $entrada, bool $esNuevo = false): array
{
    return [
        'descripcion' => textoMayusculas($entrada['descripcion'] ?? '', 50),
        'direccion' => textoMayusculas($entrada['direccion'] ?? '', 100),
        'urbanizacion' => textoMayusculas($entrada['urbanizacion'] ?? '', 50),
        'distrito' => textoMayusculas($entrada['distrito'] ?? '', 50),
        'provincia' => textoMayusculas($entrada['provincia'] ?? '', 50),
        'departamento' => textoMayusculas($entrada['departamento'] ?? '', 50),
        'ubigeo' => textoMayusculas($entrada['ubigeo'] ?? '', 50),
        'igv' => trim(str_replace(',', '.', (string) ($entrada['igv'] ?? ($esNuevo ? '18.000' : '')))),
        'igvIncluido' => isset($entrada['igv_incluido']) && (
            $entrada['igv_incluido'] === true || $entrada['igv_incluido'] === 1 || (string) $entrada['igv_incluido'] === '1'
        ),
        'persona' => trim((string) ($entrada['persona'] ?? '0')),
        'observacion' => textoMayusculas($entrada['observacion'] ?? '', 250),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarSucursal(array $datos): array
{
    $errores = [];
    if ($datos['descripcion'] === '') {
        $errores[] = 'Indica la descripcion.';
    }
    if ($datos['direccion'] === '') {
        $errores[] = 'Indica la direccion.';
    }
    if (igvDeSucursal($datos['igv']) === null) {
        $errores[] = 'Indica un IGV entre 0 y 99.999.';
    }
    if (personaDeSucursal($datos['persona']) === null) {
        $errores[] = 'Indica el codigo de persona.';
    }

    return $errores;
}

function igvDeSucursal(string $valor): ?string
{
    if ($valor === '' || !is_numeric($valor)) {
        return null;
    }
    $numero = round((float) $valor, 3);
    if ($numero < 0 || $numero > 99.999) {
        return null;
    }

    return number_format($numero, 3, '.', '');
}

function personaDeSucursal(string $valor): ?int
{
    if ($valor === '' || !preg_match('/^\d+$/', $valor)) {
        return null;
    }
    $persona = (int) $valor;
    if ($persona > 2147483647) {
        return null;
    }

    return $persona;
}

function listarSedesActivas($conexion): array
{
    $sql = 'SELECT iCodEmp, siCodSuc, vDescri
            FROM SGSucsal
            WHERE CAST(Activo AS int) = 1
            ORDER BY siCodSuc, iCodEmp';
    $resultado = sqlsrv_query($conexion, $sql);
    $sedes = [];
    if ($resultado === false) {
        return $sedes;
    }
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $sedes[] = [
            'empresa' => (int) $fila['iCodEmp'],
            'id' => (int) $fila['siCodSuc'],
            'nombre' => trim((string) $fila['vDescri']),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $sedes;
}

function buscarSedeActiva($conexion, int $empresa, int $sucursal): ?array
{
    foreach (listarSedesActivas($conexion) as $sede) {
        if ($sede['empresa'] === $empresa && $sede['id'] === $sucursal) {
            return $sede;
        }
    }

    return null;
}

function listarSucursales($conexion, int $empresa, int $pagina, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    $total = contarSucursales($conexion, $empresa);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;
    $sql = 'SELECT siCodSuc, vDescri, vDirecc, vDistrito, nIGV, CAST(Activo AS int) AS Activo
            FROM SGSucsal
            WHERE iCodEmp = ?
            ORDER BY siCodSuc
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, [$empresa, $desde, $porPagina]);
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

function contarSucursales($conexion, int $empresa): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM SGSucsal WHERE iCodEmp = ?', [$empresa]);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function buscarSucursal($conexion, int $empresa, int $id): ?array
{
    if ($empresa < 0 || $id < 0) {
        return null;
    }
    $sql = 'SELECT siCodSuc, iCodPer, vDescri, vDirecc, vUbigeo, vUrbanizacion, vDistrito,
                   vProvincia, vDepartamento, nIGV, CAST(bIGV AS int) AS bIGV, vObserv,
                   CAST(Activo AS int) AS Activo
            FROM SGSucsal
            WHERE iCodEmp = ? AND siCodSuc = ?';
    $resultado = sqlsrv_query($conexion, $sql, [$empresa, $id]);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return [
        'id' => (int) $fila['siCodSuc'],
        'datos' => datosDesdeFilaSucursal($fila),
    ];
}

function datosDesdeFilaSucursal(array $fila): array
{
    return [
        'descripcion' => trim((string) $fila['vDescri']),
        'direccion' => trim((string) $fila['vDirecc']),
        'urbanizacion' => trim((string) ($fila['vUrbanizacion'] ?? '')),
        'distrito' => trim((string) ($fila['vDistrito'] ?? '')),
        'provincia' => trim((string) ($fila['vProvincia'] ?? '')),
        'departamento' => trim((string) ($fila['vDepartamento'] ?? '')),
        'ubigeo' => trim((string) ($fila['vUbigeo'] ?? '')),
        'igv' => number_format((float) $fila['nIGV'], 3, '.', ''),
        'igvIncluido' => (int) $fila['bIGV'] === 1,
        'persona' => (string) (int) $fila['iCodPer'],
        'observacion' => trim((string) ($fila['vObserv'] ?? '')),
        'activo' => (int) $fila['Activo'] === 1,
    ];
}

function personaInicialDeSucursal($conexion, int $empresa): int
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodPer FROM SGSucsal WHERE iCodEmp = ? ORDER BY siCodSuc',
        [$empresa]
    );
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['iCodPer'] ?? 0);
}

function crearSucursal($conexion, int $empresa, array $datos, string $usuario): array
{
    $maximo = sqlsrv_query(
        $conexion,
        'SELECT ISNULL(MAX(siCodSuc), 0) AS maximo FROM SGSucsal WHERE iCodEmp = ?',
        [$empresa]
    );
    $tope = $maximo ? sqlsrv_fetch_array($maximo, SQLSRV_FETCH_ASSOC) : null;
    if ($maximo) {
        sqlsrv_free_stmt($maximo);
    }
    if ((int) ($tope['maximo'] ?? 0) >= 255) {
        return ['ok' => false, 'mensaje' => 'No hay codigo disponible para otra sucursal.'];
    }

    $sql = 'INSERT INTO SGSucsal
                (iCodEmp, siCodSuc, iCodPer, vDescri, nIGV, bIGV, vDirecc, vUbigeo, vUrbanizacion,
                 vDistrito, vProvincia, vDepartamento, bActivo, sdFecReg, vObserv, Activo, vNomUsu, sdFecAct)
            OUTPUT INSERTED.siCodSuc
            SELECT ?, ISNULL(MAX(siCodSuc), 0) + 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), ?, ?, ?, GETDATE()
            FROM SGSucsal
            WHERE iCodEmp = ?';
    $resultado = sqlsrv_query($conexion, $sql, parametrosDeSucursal($empresa, $datos, $usuario, true));
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => mensajeConDetalleSql('No se pudo registrar la sucursal.')];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => (int) $fila['siCodSuc']];
}

function modificarSucursal($conexion, int $empresa, int $id, array $datos, string $usuario): array
{
    if (buscarSucursal($conexion, $empresa, $id) === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro la sucursal.'];
    }

    $sql = 'UPDATE SGSucsal
            SET iCodPer = ?, vDescri = ?, nIGV = ?, bIGV = ?, vDirecc = ?, vUbigeo = ?,
                vUrbanizacion = ?, vDistrito = ?, vProvincia = ?, vDepartamento = ?,
                bActivo = ?, vObserv = ?, Activo = ?, vNomUsu = ?, sdFecAct = GETDATE()
            WHERE iCodEmp = ? AND siCodSuc = ?';
    $parametros = parametrosDeSucursal($empresa, $datos, $usuario, false);
    $parametros[] = $id;
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => mensajeConDetalleSql('No se pudo modificar la sucursal.')];
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro la sucursal.'];
    }

    return ['ok' => true, 'id' => $id];
}

function parametrosDeSucursal(int $empresa, array $datos, string $usuario, bool $esNuevo): array
{
    $comunes = [
        personaDeSucursal($datos['persona']),
        $datos['descripcion'],
        igvDeSucursal($datos['igv']),
        $datos['igvIncluido'] ? 1 : 0,
        $datos['direccion'],
        $datos['ubigeo'],
        $datos['urbanizacion'],
        $datos['distrito'],
        $datos['provincia'],
        $datos['departamento'],
        $datos['activo'] ? 1 : 0,
        $datos['observacion'],
        $datos['activo'] ? 1 : 0,
        recortarTexto($usuario, 50),
    ];
    if ($esNuevo) {
        return array_merge([$empresa], $comunes, [$empresa]);
    }

    return array_merge($comunes, [$empresa]);
}

function mensajeConDetalleSql(string $mensaje): string
{
    $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    if (!is_array($errores)) {
        return $mensaje;
    }
    $textos = [];
    foreach ($errores as $error) {
        $texto = trim((string) ($error['message'] ?? ''));
        if ($texto !== '' && !in_array($texto, $textos, true)) {
            $textos[] = $texto;
        }
    }
    if ($textos === []) {
        return $mensaje;
    }

    $completo = $mensaje . ' ' . implode(' ', $textos);
    guardarErrorTecnico($completo);

    return $completo;
}

function archivoDeErroresTecnicos(): string
{
    return dirname(__DIR__) . '/registros/errores.log';
}

function guardarErrorTecnico(string $mensaje): void
{
    $mensaje = trim(preg_replace('/\s+/u', ' ', $mensaje) ?? '');
    if ($mensaje === '') {
        return;
    }
    $directorio = dirname(archivoDeErroresTecnicos());
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        return;
    }
    $linea = date('Y-m-d H:i:s') . ' | ' . $mensaje . PHP_EOL;
    file_put_contents(archivoDeErroresTecnicos(), $linea, FILE_APPEND | LOCK_EX);
}

function leerErroresTecnicos(int $limite = 20): array
{
    $archivo = archivoDeErroresTecnicos();
    if (!is_file($archivo)) {
        return [];
    }
    $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lineas)) {
        return [];
    }

    return array_reverse(array_slice($lineas, -max(1, $limite)));
}

function urlListadoSucursales(string $opcion, int $empresa, int $pagina): string
{
    return 'pagina.php?' . http_build_query([
        'opcion' => $opcion,
        'accion' => 'sucursales',
        'empresa' => $empresa,
        'pagina' => $pagina,
    ]);
}
