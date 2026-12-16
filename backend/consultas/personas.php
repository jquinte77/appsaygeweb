<?php

function filtrosDePersonas(array $entrada): array
{
    if (!array_key_exists('estado', $entrada)) {
        $estado = '1';
    } else {
        $estado = (string) $entrada['estado'];
        if ($estado !== '1' && $estado !== '0') {
            $estado = '';
        }
    }

    return [
        'buscar' => recortarFiltro($entrada['buscar'] ?? ''),
        'documento' => recortarFiltro($entrada['documento'] ?? ''),
        'correo' => recortarFiltro($entrada['correo'] ?? ''),
        'telefono' => recortarFiltro($entrada['telefono'] ?? ''),
        'estado' => $estado,
    ];
}

function recortarFiltro(mixed $valor): string
{
    return textoMayusculas($valor, 80);
}

function recortarTexto(mixed $valor, int $maximo): string
{
    $texto = trim((string) $valor);

    return function_exists('mb_substr') ? mb_substr($texto, 0, $maximo) : substr($texto, 0, $maximo);
}

function textoMayusculas(mixed $valor, int $maximo): string
{
    $texto = recortarTexto($valor, $maximo);

    return function_exists('mb_strtoupper') ? mb_strtoupper($texto, 'UTF-8') : strtoupper($texto);
}

function datosDePersona(array $entrada, bool $esNuevo = false): array
{
    return [
        'tipoDocumento' => recortarTexto($entrada['tipo_documento'] ?? '', 10),
        'documento' => textoMayusculas($entrada['documento'] ?? '', 15),
        'razon' => textoMayusculas($entrada['razon'] ?? '', 100),
        'apellidoPaterno' => textoMayusculas($entrada['apellido_paterno'] ?? '', 50),
        'apellidoMaterno' => textoMayusculas($entrada['apellido_materno'] ?? '', 50),
        'nombre' => textoMayusculas($entrada['nombre'] ?? '', 50),
        'telefono' => textoMayusculas($entrada['telefono'] ?? '', 100),
        'correo' => textoMayusculas($entrada['correo'] ?? '', 50),
        'activo' => $esNuevo || (isset($entrada['activo']) && (
            $entrada['activo'] === true || $entrada['activo'] === 1 || (string) $entrada['activo'] === '1'
        )),
    ];
}

function validarPersona(array $datos): array
{
    $errores = [];
    $tieneNombre = $datos['razon'] !== ''
        || $datos['apellidoPaterno'] !== ''
        || $datos['apellidoMaterno'] !== ''
        || $datos['nombre'] !== '';
    if ($datos['tipoDocumento'] === '') {
        $errores[] = 'Elige el tipo de documento de identidad.';
    }
    if (!$tieneNombre) {
        $errores[] = 'Indica la razon social o, al menos, un apellido o el nombre.';
    }
    if ($datos['correo'] !== '' && filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) === false) {
        $errores[] = 'El correo no tiene un formato valido.';
    }

    return $errores;
}

function tiposDocumentoIdentidad($conexion, string $actual = ''): array
{
    $actual = trim($actual);
    $sql = "SELECT vCodAlt, vDescri
            FROM SGTipVar
            WHERE vParent = 'TipDocIDE' AND (vModifi = 1 OR (? <> '' AND vCodAlt = ?))
            ORDER BY vCodAlt";
    $resultado = sqlsrv_query($conexion, $sql, [$actual, $actual]);
    if ($resultado === false) {
        return [];
    }
    $tipos = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) ($fila['vCodAlt'] ?? ''));
        if ($codigo === '') {
            continue;
        }
        $tipos[] = [
            'codigo' => $codigo,
            'nombre' => trim((string) ($fila['vDescri'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $tipos;
}

function numeroDeTipoDocumento(string $codigo): ?int
{
    if (!preg_match('/^\d{1,3}$/', $codigo)) {
        return null;
    }
    $numero = (int) $codigo;
    if ($numero > 255) {
        return null;
    }

    return $numero;
}

function codigoVisibleDeTipoDocumento(mixed $valor): string
{
    $numero = (int) $valor;
    if ($numero < 0 || $numero > 255) {
        return '';
    }

    return str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
}

function consultarDniPublico(string $numero): array
{
    if (!preg_match('/^\d{8}$/', $numero)) {
        return ['ok' => false, 'mensaje' => 'El DNI debe tener 8 digitos.'];
    }

    $datos = pedirDocumentoPublico('https://api.apis.net.pe/v1/dni?numero=' . $numero, 'https://apis.net.pe/api-dni');
    if (!($datos['ok'] ?? false)) {
        return $datos;
    }
    $fila = $datos['datos'];
    $paterno = trim((string) ($fila['apellidoPaterno'] ?? ''));
    $materno = trim((string) ($fila['apellidoMaterno'] ?? ''));
    $nombres = trim((string) ($fila['nombres'] ?? ''));
    if ($paterno === '' && $materno === '' && $nombres === '') {
        return ['ok' => false, 'mensaje' => 'La consulta no devolvio los nombres.'];
    }

    return [
        'ok' => true,
        'clase' => 'dni',
        'apellidoPaterno' => $paterno,
        'apellidoMaterno' => $materno,
        'nombres' => $nombres,
        'nombre' => trim((string) ($fila['nombre'] ?? '')),
        'contenido' => $fila,
    ];
}

function consultarRucPublico(string $numero): array
{
    if (!preg_match('/^\d{11}$/', $numero)) {
        return ['ok' => false, 'mensaje' => 'El RUC debe tener 11 digitos.'];
    }

    $datos = pedirDocumentoPublico('https://api.apis.net.pe/v1/ruc?numero=' . $numero, 'https://apis.net.pe/api-ruc');
    if (!($datos['ok'] ?? false)) {
        return $datos;
    }
    $fila = $datos['datos'];
    $razon = trim((string) ($fila['nombre'] ?? $fila['razonSocial'] ?? ''));
    if ($razon === '') {
        return ['ok' => false, 'mensaje' => 'La consulta no devolvio la razon social.'];
    }

    $natural = preg_match('/^(10|15)/', $numero) === 1;
    $persona = $natural ? partirNombreNatural($razon) : ['apellidoPaterno' => '', 'apellidoMaterno' => '', 'nombres' => ''];

    return [
        'ok' => true,
        'clase' => 'ruc',
        'natural' => $natural,
        'razon' => $razon,
        'comercial' => trim((string) ($fila['nombreComercial'] ?? $razon)),
        'apellidoPaterno' => $persona['apellidoPaterno'],
        'apellidoMaterno' => $persona['apellidoMaterno'],
        'nombres' => $persona['nombres'],
        'direccion' => trim((string) ($fila['direccion'] ?? '')),
        'departamento' => trim((string) ($fila['departamento'] ?? '')),
        'provincia' => trim((string) ($fila['provincia'] ?? '')),
        'distrito' => trim((string) ($fila['distrito'] ?? '')),
        'ubigeo' => trim((string) ($fila['ubigeo'] ?? '')),
        'estado' => trim((string) ($fila['estado'] ?? '')),
        'condicion' => trim((string) ($fila['condicion'] ?? '')),
        'contenido' => $fila,
    ];
}

function partirNombreNatural(string $nombre): array
{
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $partes = array_values(array_filter($partes, static fn (string $parte): bool => $parte !== ''));

    return [
        'apellidoPaterno' => $partes[0] ?? '',
        'apellidoMaterno' => $partes[1] ?? '',
        'nombres' => implode(' ', array_slice($partes, 2)),
    ];
}

function pedirDocumentoPublico(string $url, string $referer): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'mensaje' => 'No se pudo consultar el documento.'];
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Referer: ' . $referer],
    ]);
    $cuerpo = curl_exec($curl);
    $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $datos = json_decode((string) $cuerpo, true);
    if (!is_array($datos)) {
        return ['ok' => false, 'mensaje' => 'No se pudo consultar el documento.'];
    }
    if ($codigo === 404) {
        return ['ok' => false, 'mensaje' => 'No se encontro ese documento.'];
    }
    if ($codigo !== 200) {
        $error = trim((string) ($datos['error'] ?? ''));

        return ['ok' => false, 'mensaje' => $error !== '' ? $error : 'No se pudo consultar el documento.'];
    }

    return ['ok' => true, 'datos' => $datos];
}

function crearPersona($conexion, array $datos, array $usuario, int $tipoDoc): array
{
    $codigoUsuario = (int) ($usuario['id'] ?? 0);
    $nombreUsuario = recortarTexto($usuario['usuario'] ?? '', 30);

    $sql = 'INSERT INTO PEMaePer
                (siTipPer, siTipDoc, vDocIDE, vRznScl, vApePat, vApeMat, vNombre, vTelfns, vEmail, bActivo, vNomUsu, siCodUsu)
            OUTPUT INSERTED.iCodPer
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $parametros = [
        $tipoDoc,
        numeroDeTipoDocumento($datos['tipoDocumento']),
        $datos['documento'],
        $datos['razon'],
        $datos['apellidoPaterno'],
        $datos['apellidoMaterno'],
        $datos['nombre'],
        $datos['telefono'],
        $datos['correo'],
        $datos['activo'] ? 1 : 0,
        $nombreUsuario,
        $codigoUsuario >= 1 && $codigoUsuario <= 255 ? $codigoUsuario : null,
    ];

    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo registrar.'];
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    $id = (int) ($fila['iCodPer'] ?? 0);
    if ($id < 1) {
        return ['ok' => false, 'mensaje' => 'Se guardo, pero no se pudo leer su codigo.'];
    }

    return ['ok' => true, 'id' => $id];
}

function buscarPersona($conexion, int $id, int $tipoDoc): ?array
{
    if ($id < 1 || $tipoDoc < 1) {
        return null;
    }

    $sql = 'SELECT iCodPer, CAST(siTipDoc AS int) AS siTipDoc, vDocIDE, vRznScl, vApePat, vApeMat, vNombre, vTelfns, vEmail,
                   CAST(bActivo AS int) AS bActivo
            FROM PEMaePer
            WHERE iCodPer = ? AND siTipPer = ?';
    $resultado = sqlsrv_query($conexion, $sql, [$id, $tipoDoc]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    return [
        'id' => (int) $fila['iCodPer'],
        'datos' => [
            'tipoDocumento' => codigoVisibleDeTipoDocumento($fila['siTipDoc'] ?? 0),
            'documento' => trim((string) ($fila['vDocIDE'] ?? '')),
            'razon' => trim((string) ($fila['vRznScl'] ?? '')),
            'apellidoPaterno' => trim((string) ($fila['vApePat'] ?? '')),
            'apellidoMaterno' => trim((string) ($fila['vApeMat'] ?? '')),
            'nombre' => trim((string) ($fila['vNombre'] ?? '')),
            'telefono' => trim((string) ($fila['vTelfns'] ?? '')),
            'correo' => trim((string) ($fila['vEmail'] ?? '')),
            'activo' => (int) $fila['bActivo'] === 1,
        ],
    ];
}

function modificarPersona($conexion, int $id, array $datos, array $usuario, int $tipoDoc): array
{
    if ($id < 1 || $tipoDoc < 1) {
        return ['ok' => false, 'mensaje' => 'No se encontro el registro.'];
    }

    $sql = 'UPDATE PEMaePer
            SET siTipDoc = ?, vDocIDE = ?, vRznScl = ?, vApePat = ?, vApeMat = ?, vNombre = ?,
                vTelfns = ?, vEmail = ?, bActivo = ?, vNomUsu = ?, sdFecAct = GETDATE()
            WHERE iCodPer = ? AND siTipPer = ?';
    $parametros = [
        numeroDeTipoDocumento($datos['tipoDocumento']),
        $datos['documento'],
        $datos['razon'],
        $datos['apellidoPaterno'],
        $datos['apellidoMaterno'],
        $datos['nombre'],
        $datos['telefono'],
        $datos['correo'],
        $datos['activo'] ? 1 : 0,
        recortarTexto($usuario['usuario'] ?? '', 30),
        $id,
        $tipoDoc,
    ];
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo modificar el registro.'];
    }

    $cambiadas = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);
    if ($cambiadas === false || $cambiadas < 1) {
        return ['ok' => false, 'mensaje' => 'No se encontro el registro.'];
    }

    return ['ok' => true, 'id' => $id];
}

function listarPersonasCompletas($conexion, array $filtros, int $tipoDoc): array
{
    [$where, $parametros] = condicionesDePersonas($filtros, $tipoDoc);
    $sql = 'SELECT iCodPer, vDocIDE, vRznScl, vApePat, vApeMat, vNombre, vTelfns, vEmail, bActivo
            FROM PEMaePer' . $where . '
            ORDER BY vRznScl, vApePat, vNombre, iCodPer';
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    $filas = [];
    if ($resultado === false) {
        return $filas;
    }

    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $filas[] = $fila;
    }
    sqlsrv_free_stmt($resultado);

    return $filas;
}

function listarPersonas($conexion, int $pagina, array $filtros, int $tipoDoc, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    [$where, $parametros] = condicionesDePersonas($filtros, $tipoDoc);
    $total = contarPersonas($conexion, $where, $parametros);
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(max(1, $pagina), $paginas);
    $desde = ($pagina - 1) * $porPagina;

    $sql = 'SELECT iCodPer, vDocIDE, vRznScl, vApePat, vApeMat, vNombre, vTelfns, vEmail, bActivo
            FROM PEMaePer' . $where . '
            ORDER BY vRznScl, vApePat, vNombre, iCodPer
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
        'paginas' => $total === 0 ? 0 : $paginas,
        'porPagina' => $porPagina,
        'filtros' => $filtros,
    ];
}

function contarPersonas($conexion, string $where = '', array $parametros = []): int
{
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM PEMaePer' . $where, $parametros);
    if ($resultado === false) {
        return 0;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function condicionesDePersonas(array $filtros, int $tipoDoc): array
{
    $partes = ['siTipPer = ?'];
    $parametros = [$tipoDoc];

    if ($filtros['buscar'] !== '') {
        $como = comodin($filtros['buscar']);
        $partes[] = '(vRznScl LIKE ? OR vApePat LIKE ? OR vApeMat LIKE ? OR vNombre LIKE ?
            OR vDocIDE LIKE ? OR vEmail LIKE ? OR vTelfns LIKE ?)';
        array_push($parametros, $como, $como, $como, $como, $como, $como, $como);
    }
    if ($filtros['documento'] !== '') {
        $partes[] = 'vDocIDE LIKE ?';
        $parametros[] = comodin($filtros['documento']);
    }
    if ($filtros['correo'] !== '') {
        $partes[] = 'vEmail LIKE ?';
        $parametros[] = comodin($filtros['correo']);
    }
    if ($filtros['telefono'] !== '') {
        $partes[] = 'vTelfns LIKE ?';
        $parametros[] = comodin($filtros['telefono']);
    }
    if ($filtros['estado'] === '1' || $filtros['estado'] === '0') {
        $partes[] = 'bActivo = ?';
        $parametros[] = (int) $filtros['estado'];
    }

    $where = $partes === [] ? '' : ' WHERE ' . implode(' AND ', $partes);

    return [$where, $parametros];
}

function comodin(string $texto): string
{
    $texto = str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto);

    return '%' . $texto . '%';
}

function urlListadoPersonas(string $opcion, int $pagina, array $filtros): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    return 'pagina.php?' . http_build_query($consulta);
}

function urlImpresionPersonas(string $opcion, array $filtros): string
{
    $consulta = ['opcion' => $opcion];
    foreach ($filtros as $clave => $valor) {
        if ($valor !== '') {
            $consulta[$clave] = $valor;
        }
    }

    $parametros = http_build_query($consulta);

    return 'clientes_pdf.php' . ($parametros === '' ? '' : '?' . $parametros);
}

function nombreDePersona(array $fila): string
{
    $razon = trim((string) ($fila['vRznScl'] ?? ''));
    if ($razon !== '') {
        return $razon;
    }

    $partes = array_filter([
        trim((string) ($fila['vApePat'] ?? '')),
        trim((string) ($fila['vApeMat'] ?? '')),
        trim((string) ($fila['vNombre'] ?? '')),
    ], static fn (string $parte): bool => $parte !== '');

    return implode(' ', $partes);
}
