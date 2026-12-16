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
        'id' => (int) ($empresa['id'] ?? 0),
        'razon' => (string) ($empresa['datos']['razon'] ?? ''),
        'comercial' => (string) ($empresa['datos']['comercial'] ?? ''),
        'ruc' => (string) ($empresa['datos']['ruc'] ?? ''),
        'direccion' => (string) ($empresa['datos']['direccion'] ?? ''),
        'departamento' => (string) ($empresa['datos']['departamento'] ?? ''),
        'provincia' => (string) ($empresa['datos']['provincia'] ?? ''),
        'distrito' => (string) ($empresa['datos']['distrito'] ?? ''),
        'sede' => (string) ($sede['nombre'] ?? ''),
    ];
}

function carpetaDeLogos(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logos';
}

function archivoLogoEmpresa(int $id): string
{
    return carpetaDeLogos() . DIRECTORY_SEPARATOR . $id . '.jpg';
}

function logoDesdeArchivo(?array $archivo, bool $quitar): array
{
    if ($archivo === null || (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'accion' => $quitar ? 'quitar' : 'nada'];
    }
    if ((int) $archivo['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el logo.'];
    }
    if ((int) ($archivo['size'] ?? 0) > 1500000) {
        return ['ok' => false, 'mensaje' => 'El logo debe pesar menos de 1.5 MB.'];
    }
    $temporal = (string) ($archivo['tmp_name'] ?? '');
    if ($temporal === '' || !is_uploaded_file($temporal)) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el logo.'];
    }
    $jpeg = jpegDesdeImagen($temporal);
    if ($jpeg === null) {
        return ['ok' => false, 'mensaje' => 'El logo debe ser una imagen JPG, PNG, GIF o WEBP.'];
    }

    return ['ok' => true, 'accion' => 'guardar', 'jpeg' => $jpeg];
}

function jpegDesdeImagen(string $archivo): ?string
{
    $info = @getimagesize($archivo);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        return null;
    }
    $origen = @imagecreatefromstring((string) file_get_contents($archivo));
    if ($origen === false) {
        return null;
    }
    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $maximo = 640;
    $destino = $origen;
    if ($ancho > $maximo || $alto > $maximo) {
        $escala = min($maximo / $ancho, $maximo / $alto);
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));
        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $blanco = imagecolorallocate($destino, 255, 255, 255);
        imagefilledrectangle($destino, 0, 0, $nuevoAncho, $nuevoAlto, $blanco);
        imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
        imagedestroy($origen);
    }
    ob_start();
    $ok = imagejpeg($destino, null, 85);
    $jpeg = ob_get_clean();
    imagedestroy($destino);
    if ($ok !== true || !is_string($jpeg) || $jpeg === '') {
        return null;
    }

    return $jpeg;
}

function guardarLogoEmpresa(int $id, string $jpeg): bool
{
    if ($id < 0 || $jpeg === '') {
        return false;
    }
    $carpeta = carpetaDeLogos();
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        return false;
    }

    return file_put_contents(archivoLogoEmpresa($id), $jpeg) !== false;
}

function quitarLogoEmpresa(int $id): void
{
    $archivo = archivoLogoEmpresa($id);
    if ($id >= 0 && is_file($archivo)) {
        unlink($archivo);
    }
}

function jpegDeLogoEmpresa(int $id): ?array
{
    $archivo = archivoLogoEmpresa($id);
    if ($id < 0 || !is_file($archivo)) {
        return null;
    }
    $datos = file_get_contents($archivo);
    if (!is_string($datos) || $datos === '') {
        return null;
    }
    $medidas = medidasDeJpeg($datos);
    if ($medidas === null) {
        return null;
    }

    return ['datos' => $datos, 'ancho' => $medidas[0], 'alto' => $medidas[1]];
}

function medidasDeJpeg(string $datos): ?array
{
    if (strlen($datos) < 4 || substr($datos, 0, 2) !== "\xFF\xD8") {
        return null;
    }
    $cursor = 2;
    $total = strlen($datos);
    while ($cursor + 8 < $total) {
        if ($datos[$cursor] !== "\xFF") {
            return null;
        }
        $marca = ord($datos[$cursor + 1]);
        if ($marca === 0xD8 || $marca === 0x01 || ($marca >= 0xD0 && $marca <= 0xD9)) {
            $cursor += 2;
            continue;
        }
        $largo = (ord($datos[$cursor + 2]) << 8) + ord($datos[$cursor + 3]);
        if ($largo < 2 || $cursor + 2 + $largo > $total) {
            return null;
        }
        if ($marca >= 0xC0 && $marca <= 0xC3) {
            $alto = (ord($datos[$cursor + 5]) << 8) + ord($datos[$cursor + 6]);
            $ancho = (ord($datos[$cursor + 7]) << 8) + ord($datos[$cursor + 8]);
            if ($ancho < 1 || $alto < 1) {
                return null;
            }

            return [$ancho, $alto];
        }
        $cursor += 2 + $largo;
    }

    return null;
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

function certificadoDeEmpresa($conexion, int $id): array
{
    if ($id < 0) {
        return ['ok' => false, 'mensaje' => 'La empresa no tiene certificado.'];
    }

    $resultado = sqlsrv_query(
        $conexion,
        'SELECT CertBase64, ClaveCert FROM Empresas WHERE iCodEmp = ?',
        [$id]
    );
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el certificado de la empresa.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'No se encontro la empresa.'];
    }

    $base64 = preg_replace('/\s+/', '', trim((string) ($fila['CertBase64'] ?? ''))) ?? '';
    $clave = (string) ($fila['ClaveCert'] ?? '');
    if ($base64 === '') {
        return ['ok' => false, 'mensaje' => 'La empresa no tiene certificado.'];
    }
    if ($clave === '') {
        return ['ok' => false, 'mensaje' => 'La empresa no tiene la clave del certificado.'];
    }

    return ['ok' => true, 'base64' => $base64, 'clave' => $clave];
}

function urlListadoEmpresas(string $opcion, int $pagina): string
{
    return 'pagina.php?' . http_build_query(['opcion' => $opcion, 'pagina' => $pagina]);
}
