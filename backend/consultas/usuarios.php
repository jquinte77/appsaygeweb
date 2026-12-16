<?php

/**
 * vPass1 en SGUsuario ya esta cifrada con bcrypt ($2a$, 60 caracteres).
 * password_verify comprueba esa huella. MD5 y SHA-256 no sirven aqui.
 */
function buscarUsuario($conexion, string $usuario): ?array
{
    $sql = 'SELECT siCodUsu, vUsuario, vNombre, vPass, vPass1, bActivo, iCodPer
            FROM SGUsuario
            WHERE UPPER(RTRIM(vUsuario)) = UPPER(RTRIM(?))';

    $resultado = sqlsrv_query($conexion, $sql, [$usuario]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila ?: null;
}

function claveValida(?array $fila, string $clave): bool
{
    $hashFalso = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    if ($fila === null || $clave === '') {
        password_verify($clave === '' ? 'x' : $clave, $hashFalso);
        return false;
    }

    $activo = $fila['bActivo'] === true || $fila['bActivo'] === 1 || $fila['bActivo'] === '1';
    if (!$activo) {
        password_verify($clave, $hashFalso);
        return false;
    }

    foreach (['vPass1', 'vPass'] as $campo) {
        $hash = huellaBcrypt((string) ($fila[$campo] ?? ''));
        if ($hash !== null) {
            return password_verify($clave, $hash);
        }
    }

    $guardada = rtrim((string) ($fila['vPass'] ?? ''));
    if ($guardada !== '' && hash_equals($guardada, $clave)) {
        return true;
    }

    password_verify($clave, $hashFalso);
    return false;
}

function huellaBcrypt(string $hash): ?string
{
    $hash = trim($hash);
    if (!preg_match('/^\$2[aby]\$/', $hash)) {
        return null;
    }

    return '$2y$' . substr($hash, 4);
}

function claveWebVacia(array $fila): bool
{
    return trim((string) ($fila['vPass1'] ?? '')) === '';
}

function hashDeClave(string $clave): ?string
{
    $hash = password_hash($clave, PASSWORD_BCRYPT);

    return $hash === false ? null : $hash;
}

function filtrosDeUsuarios(array $entrada): array
{
    $estado = (string) ($entrada['estado'] ?? '');
    if ($estado !== '1' && $estado !== '0') {
        $estado = '';
    }

    return [
        'buscar' => recortarFiltro($entrada['buscar'] ?? ''),
        'estado' => $estado,
    ];
}

function datosDeUsuario(array $entrada, bool $esNuevo = false): array
{
    return [
        'usuario' => textoMayusculas($entrada['usuario'] ?? '', 20),
        'nombre' => textoMayusculas($entrada['nombre'] ?? '', 50),
        'cargo' => textoMayusculas($entrada['cargo'] ?? '', 20),
        'clave' => recortarTexto($entrada['clave'] ?? '', 72),
        'vendedor' => max(0, (int) ($entrada['vendedor'] ?? 0)),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarUsuario(array $datos, bool $esNuevo): array
{
    $errores = [];
    if ($datos['usuario'] === '') {
        $errores[] = 'Indica el usuario.';
    }
    if ($datos['nombre'] === '') {
        $errores[] = 'Indica el nombre.';
    }
    if ($esNuevo && $datos['clave'] === '') {
        $errores[] = 'Indica una clave.';
    } elseif ($datos['clave'] !== '' && strlen($datos['clave']) < 4) {
        $errores[] = 'La clave debe tener al menos 4 caracteres.';
    }

    return $errores;
}

function usuarioOcupado($conexion, string $usuario, int $excepto): bool
{
    $sql = 'SELECT TOP 1 siCodUsu FROM SGUsuario WHERE vUsuario = ? AND siCodUsu <> ?';
    $resultado = sqlsrv_query($conexion, $sql, [$usuario, $excepto]);
    if ($resultado === false) {
        return true;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function condicionesDeUsuarios(array $filtros, bool $incluyeRoot = false): array
{
    $partes = [];
    $parametros = [];
    if (!$incluyeRoot) {
        $partes[] = 'siCodUsu > 0';
    }
    if ($filtros['buscar'] !== '') {
        $comodin = comodin($filtros['buscar']);
        $partes[] = '(vUsuario LIKE ? OR vNombre LIKE ? OR vCargo LIKE ?)';
        array_push($parametros, $comodin, $comodin, $comodin);
    }
    if ($filtros['estado'] === '1' || $filtros['estado'] === '0') {
        $partes[] = 'bActivo = ?';
        $parametros[] = (int) $filtros['estado'];
    }

    $where = $partes === [] ? '' : 'WHERE ' . implode(' AND ', $partes);

    return [$where, $parametros];
}

function listarUsuarios($conexion, int $pagina, array $filtros, int $porPagina = 40, bool $incluyeRoot = false): array
{
    $porPagina = max(1, $porPagina);
    [$where, $parametros] = condicionesDeUsuarios($filtros, $incluyeRoot);
    $total = contarUsuarios($conexion, $where, $parametros);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;

    $sql = "SELECT siCodUsu, vUsuario, vNombre, vCargo, CAST(bActivo AS int) AS bActivo
            FROM SGUsuario
            {$where}
            ORDER BY vUsuario
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY";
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

function contarUsuarios($conexion, string $where, array $parametros): int
{
    $resultado = sqlsrv_query($conexion, "SELECT COUNT(*) AS total FROM SGUsuario {$where}", $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function buscarUsuarioPorId($conexion, int $id): ?array
{
    if ($id < 0) {
        return null;
    }

    $sql = 'SELECT siCodUsu, vUsuario, vNombre, vCargo, iCodPer, CAST(bActivo AS int) AS bActivo
            FROM SGUsuario
            WHERE siCodUsu = ?';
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
        'id' => (int) $fila['siCodUsu'],
        'datos' => [
            'usuario' => trim((string) $fila['vUsuario']),
            'nombre' => trim((string) $fila['vNombre']),
            'cargo' => trim((string) $fila['vCargo']),
            'clave' => '',
            'vendedor' => (int) ($fila['iCodPer'] ?? 0),
            'activo' => (int) $fila['bActivo'] === 1,
        ],
    ];
}

function listarVendedores($conexion, int $actual = 0): array
{
    $sql = 'SELECT iCodPer, vRznScl, vApePat, vApeMat, vNombre
            FROM PEMaePer
            WHERE CAST(siTipPer AS int) = 3 AND CAST(bActivo AS int) = 1
            ORDER BY iCodPer';
    $resultado = sqlsrv_query($conexion, $sql);
    $vendedores = [];
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $id = (int) ($fila['iCodPer'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $vendedores[$id] = [
                'id' => $id,
                'nombre' => nombreDeVendedor($fila),
            ];
        }
        sqlsrv_free_stmt($resultado);
    }
    if ($actual > 0 && !isset($vendedores[$actual])) {
        $guardado = sqlsrv_query(
            $conexion,
            'SELECT iCodPer, vRznScl, vApePat, vApeMat, vNombre
             FROM PEMaePer
             WHERE iCodPer = ? AND CAST(siTipPer AS int) = 3',
            [$actual]
        );
        if ($guardado !== false) {
            $fila = sqlsrv_fetch_array($guardado, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($guardado);
            if ($fila !== null && $fila !== false) {
                $vendedores[$actual] = [
                    'id' => $actual,
                    'nombre' => nombreDeVendedor($fila),
                ];
            }
        }
    }

    return array_values($vendedores);
}

function nombreDeVendedor(array $fila): string
{
    $nombre = nombreDePersona($fila);

    return $nombre !== '' ? $nombre : (string) (int) ($fila['iCodPer'] ?? 0);
}

function vendedorAsignable($conexion, int $codigo, int $actual = 0): bool
{
    if ($codigo === 0) {
        return true;
    }
    if ($codigo < 0) {
        return false;
    }
    if ($codigo === $actual) {
        $sql = 'SELECT TOP 1 iCodPer FROM PEMaePer WHERE iCodPer = ? AND CAST(siTipPer AS int) = 3';
    } else {
        $sql = 'SELECT TOP 1 iCodPer FROM PEMaePer
                WHERE iCodPer = ? AND CAST(siTipPer AS int) = 3 AND CAST(bActivo AS int) = 1';
    }
    $resultado = sqlsrv_query($conexion, $sql, [$codigo]);
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return $fila !== null && $fila !== false;
}

function crearUsuario($conexion, array $datos, array $usuario): array
{
    if (!vendedorAsignable($conexion, (int) $datos['vendedor'])) {
        return ['ok' => false, 'mensaje' => 'Elige un vendedor de la lista.'];
    }
    if (usuarioOcupado($conexion, $datos['usuario'], -1)) {
        return ['ok' => false, 'mensaje' => 'Ese usuario ya existe.'];
    }

    $hash = hashDeClave($datos['clave']);
    if ($hash === null) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar la clave.'];
    }

    $sql = "INSERT INTO SGUsuario
                (siCodUsu, vUsuario, vNombre, vCargo, vPass, vPass1, iCodPer, vAccess, bActivo, vObserv, vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP)
            OUTPUT INSERTED.siCodUsu
            SELECT ISNULL(MAX(siCodUsu), -1) + 1, ?, ?, ?, '', ?, ?, '', ?, '', ?, GETDATE(), '', '', ''
            FROM SGUsuario";
    $parametros = [
        $datos['usuario'],
        $datos['nombre'],
        $datos['cargo'],
        $hash,
        (int) $datos['vendedor'],
        $datos['activo'] ? 1 : 0,
        recortarTexto($usuario['usuario'] ?? '', 50),
    ];
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar el usuario.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    $id = (int) ($fila['siCodUsu'] ?? 0);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => $id];
}

function modificarUsuario($conexion, int $id, array $datos, array $usuario): array
{
    $actual = buscarUsuarioPorId($conexion, $id);
    if ($id < 0 || $actual === null) {
        return ['ok' => false, 'mensaje' => 'No se encontro el usuario.'];
    }
    if (!vendedorAsignable($conexion, (int) $datos['vendedor'], (int) ($actual['datos']['vendedor'] ?? 0))) {
        return ['ok' => false, 'mensaje' => 'Elige un vendedor de la lista.'];
    }
    if (usuarioOcupado($conexion, $datos['usuario'], $id)) {
        return ['ok' => false, 'mensaje' => 'Ese usuario ya existe.'];
    }

    $campos = 'vUsuario = ?, vNombre = ?, vCargo = ?, iCodPer = ?, bActivo = ?, vNomUsu = ?, sdFecAct = GETDATE()';
    $parametros = [
        $datos['usuario'],
        $datos['nombre'],
        $datos['cargo'],
        (int) $datos['vendedor'],
        $datos['activo'] ? 1 : 0,
        recortarTexto($usuario['usuario'] ?? '', 50),
    ];
    if ($datos['clave'] !== '') {
        $hash = hashDeClave($datos['clave']);
        if ($hash === null) {
            return ['ok' => false, 'mensaje' => 'No se pudo preparar la clave.'];
        }
        $campos .= ', vPass1 = ?';
        $parametros[] = $hash;
    }
    $parametros[] = $id;

    $resultado = sqlsrv_query($conexion, "UPDATE SGUsuario SET {$campos} WHERE siCodUsu = ?", $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar el usuario.'];
    }
    $cambiados = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiados === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro el usuario.'];
    }

    return ['ok' => true, 'id' => $id];
}

function urlListadoUsuarios(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach (['buscar', 'estado'] as $clave) {
        if (($filtros[$clave] ?? '') !== '') {
            $consulta[$clave] = $filtros[$clave];
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}
