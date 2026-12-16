<?php

function urlBetaFacturaSunat(): string
{
    return 'https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService';
}

function modoFacturacionSunat(): string
{
    return 'beta';
}

function etiquetaModoSunat(): array
{
    if (modoFacturacionSunat() === 'produccion') {
        return [
            'texto' => 'PRODUCCION',
            'clase' => 'danger',
            'detalle' => 'Los envios van al enlace real de SUNAT configurado en la empresa.',
            'confirmacion' => 'Modo PRODUCCION. Este comprobante se enviara al enlace real de SUNAT.',
        ];
    }

    return [
        'texto' => 'BETA',
        'clase' => 'warning',
        'detalle' => 'Los envios van a SUNAT beta. El enlace de produccion de la empresa no se usa.',
        'confirmacion' => 'Modo BETA. Este comprobante se enviara a SUNAT beta. El enlace de produccion no se usa.',
    ];
}

function urlEnvioFacturaSunat(array $acceso): array
{
    if (modoFacturacionSunat() !== 'produccion') {
        return ['ok' => true, 'url' => urlBetaFacturaSunat(), 'ambiente' => 'beta'];
    }
    $destino = destinoFacturaSunat((string) ($acceso['url'] ?? ''));
    if (!$destino['ok']) {
        return $destino;
    }
    if ($destino['ambiente'] === 'beta') {
        return ['ok' => false, 'mensaje' => 'El sistema esta en PRODUCCION, pero la empresa tiene el enlace de SUNAT beta.'];
    }

    return $destino;
}

function frenoEnvioSunat(string $url): array
{
    $destino = destinoFacturaSunat($url);
    if (!$destino['ok']) {
        return $destino;
    }
    if (modoFacturacionSunat() !== 'produccion' && $destino['ambiente'] !== 'beta') {
        return ['ok' => false, 'mensaje' => 'Envio detenido. El sistema esta en modo BETA y no usa el enlace de produccion.'];
    }
    if (modoFacturacionSunat() === 'produccion' && $destino['ambiente'] === 'beta') {
        return ['ok' => false, 'mensaje' => 'Envio detenido. El sistema esta en modo PRODUCCION y no usa el enlace beta.'];
    }

    return ['ok' => true, 'ambiente' => $destino['ambiente']];
}

function accesoFacturacionSunat($conexion, int $empresaId): array
{
    if ($empresaId < 0) {
        return ['ok' => false, 'mensaje' => 'No se encontro la empresa para el envio a SUNAT.'];
    }

    $resultado = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 vRuc, UserSol, PassSol, wsFactura FROM Empresas WHERE iCodEmp = ?',
        [$empresaId]
    );
    if ($resultado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el acceso de SUNAT de la empresa.'];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return ['ok' => false, 'mensaje' => 'No se encontro la empresa para el envio a SUNAT.'];
    }

    $ruc = preg_replace('/\D/', '', (string) ($fila['vRuc'] ?? '')) ?? '';
    $usuario = trim((string) ($fila['UserSol'] ?? ''));
    $clave = (string) ($fila['PassSol'] ?? '');
    $url = trim((string) ($fila['wsFactura'] ?? ''));
    if (!preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc)) {
        return ['ok' => false, 'mensaje' => 'El RUC del emisor no es valido para SUNAT.'];
    }
    if ($usuario === '' || $clave === '') {
        return ['ok' => false, 'mensaje' => 'La empresa no tiene usuario SOL o clave SOL.'];
    }
    if (!str_starts_with($usuario, $ruc)) {
        $usuario = $ruc . $usuario;
    }
    $destino = destinoFacturaSunat($url);
    if (!$destino['ok']) {
        return $destino;
    }

    return [
        'ok' => true,
        'url' => $destino['url'],
        'ambiente' => $destino['ambiente'],
        'usuario' => $usuario,
        'clave' => $clave,
        'ruc' => $ruc,
    ];
}

function destinoFacturaSunat(string $url): array
{
    $partes = parse_url($url);
    $host = strtolower((string) ($partes['host'] ?? ''));
    $ruta = (string) ($partes['path'] ?? '');
    $permitidos = [
        'e-beta.sunat.gob.pe' => 'beta',
        'e-factura.sunat.gob.pe' => 'sunat',
        'ose.nubefact.com' => 'ose',
    ];
    if (($partes['scheme'] ?? '') !== 'https' || !isset($permitidos[$host]) || !str_contains($ruta, 'billService')) {
        return ['ok' => false, 'mensaje' => 'La URL de facturacion de la empresa no es beta, SUNAT ni una OSE conocida.'];
    }

    return ['ok' => true, 'url' => $url, 'ambiente' => $permitidos[$host]];
}

function postSoapSunat(string $url, string $accion, string $sobre): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'mensaje' => 'PHP no tiene cURL para enviar el comprobante a SUNAT.'];
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $sobre,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/xml; charset=utf-8',
            'SOAPAction: "urn:' . $accion . '"',
        ],
    ]);
    $respuesta = curl_exec($curl);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($respuesta) || $respuesta === '') {
        return ['ok' => false, 'mensaje' => $error !== '' ? 'SUNAT no respondio: ' . $error : 'SUNAT no respondio el envio.'];
    }
    $falla = textoXmlLocal($respuesta, 'faultstring');
    if ($falla !== '') {
        $codigo = textoXmlLocal($respuesta, 'faultcode');
        $texto = trim($falla);
        if ($codigo !== '') {
            $texto = trim($codigo) . ': ' . $texto;
        }

        return ['ok' => false, 'mensaje' => 'SUNAT rechazo el comprobante. ' . $texto, 'xml' => $respuesta];
    }

    return ['ok' => true, 'xml' => $respuesta];
}

function sobreSoapSunat(string $usuario, string $clave, string $cuerpo): string
{
    return '<?xml version="1.0" encoding="UTF-8"?>'
        . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe" xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd">'
        . '<soapenv:Header><wsse:Security><wsse:UsernameToken>'
        . '<wsse:Username>' . htmlspecialchars($usuario, ENT_XML1) . '</wsse:Username>'
        . '<wsse:Password>' . htmlspecialchars($clave, ENT_XML1) . '</wsse:Password>'
        . '</wsse:UsernameToken></wsse:Security></soapenv:Header>'
        . '<soapenv:Body>' . $cuerpo . '</soapenv:Body></soapenv:Envelope>';
}

function enviarBillSunat(string $url, string $usuario, string $clave, string $nombreZip, string $zip): array
{
    $freno = frenoEnvioSunat($url);
    if (!$freno['ok']) {
        return $freno;
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'mensaje' => 'PHP no tiene cURL para enviar el comprobante a SUNAT.'];
    }

    $sobre = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe" xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd">'
        . '<soapenv:Header><wsse:Security><wsse:UsernameToken>'
        . '<wsse:Username>' . htmlspecialchars($usuario, ENT_XML1) . '</wsse:Username>'
        . '<wsse:Password>' . htmlspecialchars($clave, ENT_XML1) . '</wsse:Password>'
        . '</wsse:UsernameToken></wsse:Security></soapenv:Header>'
        . '<soapenv:Body><ser:sendBill>'
        . '<fileName>' . htmlspecialchars($nombreZip, ENT_XML1) . '</fileName>'
        . '<contentFile>' . base64_encode($zip) . '</contentFile>'
        . '</ser:sendBill></soapenv:Body></soapenv:Envelope>';

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $sobre,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/xml; charset=utf-8',
            'SOAPAction: "urn:sendBill"',
        ],
    ]);
    $respuesta = curl_exec($curl);
    $error = curl_error($curl);
    $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if (!is_string($respuesta) || $respuesta === '') {
        return ['ok' => false, 'mensaje' => $error !== '' ? 'SUNAT no respondio: ' . $error : 'SUNAT no respondio el envio.'];
    }

    $falla = textoXmlLocal($respuesta, 'faultstring');
    if ($falla !== '') {
        $codigo = textoXmlLocal($respuesta, 'faultcode');
        $texto = trim($falla);
        if ($codigo !== '') {
            $texto = trim($codigo) . ': ' . $texto;
        }

        return ['ok' => false, 'mensaje' => 'SUNAT rechazo el comprobante. ' . $texto];
    }

    $cdr = textoXmlLocal($respuesta, 'applicationResponse');
    if ($cdr === '') {
        return ['ok' => false, 'mensaje' => 'SUNAT respondio sin constancia (HTTP ' . $http . ').'];
    }
    $binario = base64_decode($cdr, true);
    if (!is_string($binario) || $binario === '') {
        return ['ok' => false, 'mensaje' => 'La constancia de SUNAT no se pudo leer.'];
    }

    $leido = leerCdrSunat($binario);
    $nombreCdr = 'R-' . $nombreZip;

    return [
        'ok' => $leido['aceptado'],
        'mensaje' => $leido['mensaje'],
        'codigo' => $leido['codigo'],
        'cdr' => $binario,
        'nombreCdr' => $nombreCdr,
    ];
}

function consultarCdrSunat(string $urlFactura, string $usuario, string $clave, string $ruc, string $tipo, string $serie, string $numero): array
{
    $numero = ltrim(preg_replace('/\D/', '', $numero) ?? '', '0');
    $serie = strtoupper(trim($serie));
    if ($numero === '' || $serie === '' || ($tipo !== '01' && $tipo !== '03')) {
        return ['ok' => false, 'mensaje' => 'No se puede consultar un comprobante sin serie o numero.'];
    }

    $campos = '<rucComprobante>' . htmlspecialchars($ruc, ENT_XML1) . '</rucComprobante>'
        . '<tipoComprobante>' . htmlspecialchars($tipo, ENT_XML1) . '</tipoComprobante>'
        . '<serieComprobante>' . htmlspecialchars($serie, ENT_XML1) . '</serieComprobante>'
        . '<numeroComprobante>' . htmlspecialchars($numero, ENT_XML1) . '</numeroComprobante>';
    $intentos = [
        [$urlFactura, 'getStatusAR', 'getStatusAR'],
        ['https://e-factura.sunat.gob.pe/ol-it-wsconscpegem/billConsultService', 'getStatusCdr', 'getStatusCdr'],
    ];
    $respuesta = ['ok' => false, 'mensaje' => 'SUNAT no entrego el estado del comprobante.', 'xml' => ''];
    foreach ($intentos as [$url, $accion, $raiz]) {
        $intento = postSoapSunat($url, $accion, sobreSoapSunat($usuario, $clave, '<ser:' . $raiz . '>' . $campos . '</ser:' . $raiz . '>'));
        $respuesta = $intento;
        if ($intento['ok']) {
            break;
        }
    }
    if (!$respuesta['ok']) {
        $mensaje = (string) ($respuesta['mensaje'] ?? '');
        if (stripos($mensaje, 'Internal Error') !== false) {
            $respuesta['mensaje'] = 'SUNAT no entrego el estado de este comprobante. El estado guardado se mantiene.';
        }

        return $respuesta;
    }

    $xml = (string) $respuesta['xml'];
    $codigoConsulta = textoXmlLocal($xml, 'statusCode');
    $mensajeConsulta = textoXmlLocal($xml, 'statusMessage');
    $contenido = textoXmlLocal($xml, 'content');
    $binario = $contenido !== '' ? base64_decode($contenido, true) : false;
    if ($codigoConsulta === '0002') {
        $texto = $mensajeConsulta !== '' ? $mensajeConsulta : 'SUNAT informa que el comprobante fue dado de baja.';

        return ['ok' => true, 'baja' => true, 'codigo' => '0002', 'mensaje' => $texto, 'cdr' => is_string($binario) ? $binario : ''];
    }
    if (is_string($binario) && $binario !== '') {
        $leido = leerCdrSunat($binario);
        $texto = (string) $leido['mensaje'];
        if ($mensajeConsulta !== '' && stripos($texto, $mensajeConsulta) === false) {
            $texto .= ' ' . $mensajeConsulta;
        }

        return [
            'ok' => true,
            'baja' => false,
            'codigo' => (string) $leido['codigo'],
            'mensaje' => trim($texto),
            'cdr' => $binario,
            'aceptado' => !empty($leido['aceptado']),
        ];
    }
    if ($codigoConsulta === '' && $mensajeConsulta === '') {
        return ['ok' => false, 'mensaje' => 'SUNAT respondio la consulta sin estado ni constancia.'];
    }

    $texto = $mensajeConsulta !== '' ? $mensajeConsulta : 'SUNAT respondio la consulta.';
    if ($codigoConsulta !== '') {
        $texto = 'Codigo ' . $codigoConsulta . '. ' . $texto;
    }

    return [
        'ok' => true,
        'baja' => false,
        'codigo' => $codigoConsulta,
        'mensaje' => $texto,
        'cdr' => '',
        'aceptado' => false,
    ];
}

function enviarResumenSunat(string $url, string $usuario, string $clave, string $nombreZip, string $zip): array
{
    $freno = frenoEnvioSunat($url);
    if (!$freno['ok']) {
        return $freno;
    }
    $cuerpo = '<ser:sendSummary>'
        . '<fileName>' . htmlspecialchars($nombreZip, ENT_XML1) . '</fileName>'
        . '<contentFile>' . base64_encode($zip) . '</contentFile>'
        . '</ser:sendSummary>';
    $envio = postSoapSunat($url, 'sendSummary', sobreSoapSunat($usuario, $clave, $cuerpo));
    if (!$envio['ok']) {
        return $envio;
    }
    $ticket = textoXmlLocal((string) $envio['xml'], 'ticket');
    if ($ticket === '') {
        return ['ok' => false, 'mensaje' => 'SUNAT no entrego el ticket de la comunicacion de baja.'];
    }

    $consulta = ['ok' => false, 'mensaje' => 'SUNAT todavia esta procesando la comunicacion de baja.', 'codigo' => '98', 'ticket' => $ticket];
    for ($intento = 0; $intento < 6; $intento++) {
        if ($intento > 0) {
            sleep(2);
        }
        $estado = postSoapSunat(
            $url,
            'getStatus',
            sobreSoapSunat($usuario, $clave, '<ser:getStatus><ticket>' . htmlspecialchars($ticket, ENT_XML1) . '</ticket></ser:getStatus>')
        );
        if (!$estado['ok']) {
            return $estado + ['ticket' => $ticket];
        }
        $codigo = textoXmlLocal((string) $estado['xml'], 'statusCode');
        $contenido = textoXmlLocal((string) $estado['xml'], 'content');
        if ($codigo === '98' || $codigo === '') {
            continue;
        }
        $binario = $contenido !== '' ? base64_decode($contenido, true) : false;
        if (!is_string($binario) || $binario === '') {
            return [
                'ok' => false,
                'mensaje' => 'SUNAT proceso la baja sin devolver la constancia. Codigo ' . $codigo . '.',
                'codigo' => $codigo,
                'ticket' => $ticket,
            ];
        }
        $leido = leerCdrSunat($binario);

        return [
            'ok' => $leido['aceptado'],
            'mensaje' => $leido['mensaje'],
            'codigo' => $leido['codigo'] !== '' ? $leido['codigo'] : $codigo,
            'cdr' => $binario,
            'nombreCdr' => 'R-' . $nombreZip,
            'ticket' => $ticket,
        ];
    }

    return $consulta;
}

function leerCdrSunat(string $zip): array
{
    if (!class_exists('ZipArchive')) {
        return ['aceptado' => false, 'codigo' => '', 'mensaje' => 'SUNAT devolvio la constancia, pero PHP no puede abrir el ZIP.'];
    }
    $temporal = tempnam(sys_get_temp_dir(), 'sayge-cdr-');
    if ($temporal === false || file_put_contents($temporal, $zip) === false) {
        return ['aceptado' => false, 'codigo' => '', 'mensaje' => 'No se pudo leer la constancia de SUNAT.'];
    }
    $archivo = new ZipArchive();
    $abierto = $archivo->open($temporal);
    if ($abierto !== true) {
        unlink($temporal);

        return ['aceptado' => false, 'codigo' => '', 'mensaje' => 'La constancia de SUNAT no es un ZIP valido.'];
    }
    $xml = '';
    for ($indice = 0; $indice < $archivo->numFiles; $indice++) {
        $nombre = (string) $archivo->getNameIndex($indice);
        if (str_ends_with(strtolower($nombre), '.xml')) {
            $xml = (string) $archivo->getFromIndex($indice);
            break;
        }
    }
    $archivo->close();
    unlink($temporal);
    if ($xml === '') {
        return ['aceptado' => false, 'codigo' => '', 'mensaje' => 'La constancia de SUNAT no trae el XML de respuesta.'];
    }

    $codigo = textoXmlLocal($xml, 'ResponseCode');
    $detalle = textoXmlLocal($xml, 'Description');
    $aceptado = $codigo === '0';
    $texto = $detalle !== '' ? $detalle : 'SUNAT respondio sin descripcion.';
    if ($codigo !== '') {
        $texto = 'Codigo ' . $codigo . '. ' . $texto;
    }

    return [
        'aceptado' => $aceptado,
        'codigo' => $codigo,
        'mensaje' => $aceptado ? 'SUNAT acepto el comprobante. ' . $texto : 'SUNAT rechazo el comprobante. ' . $texto,
    ];
}

function guardarEstadoCpeSunat($conexion, string $id, string $tipo, string $fecha, string $hora, string $hash, array $envio, bool $respetarAceptado = true): array
{
    $id = substr(trim($id), 0, 50);
    $tipo = substr(trim($tipo), 0, 50);
    if ($id === '' || ($tipo !== '01' && $tipo !== '03')) {
        return ['ok' => false, 'mensaje' => 'No se pudo identificar el comprobante para guardar su estado.'];
    }

    $codigo = substr(trim((string) ($envio['codigo'] ?? '')), 0, 50);
    $aceptado = $codigo === '0';
    if ($respetarAceptado && !$aceptado && cpeAceptadoSunat($conexion, $id, $tipo)) {
        return ['ok' => true];
    }

    $estado = substr(trim((string) ($envio['mensaje'] ?? '')), 0, 500);
    $fechaTexto = '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)) {
        $fechaTexto = $partes[3] . '/' . $partes[2] . '/' . $partes[1];
    }
    $constancia = ($envio['cdr'] ?? '') !== '' ? 'OK' : '';
    $valores = [
        substr(trim($hash), 0, 50),
        'OK',
        'OK',
        $constancia,
        'OK',
        'OK',
        '',
        $estado,
        $codigo,
        0,
        '',
        substr($fechaTexto, 0, 50),
        substr($hora, 0, 50),
        $id,
        $tipo,
    ];
    $existe = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodDoc, vStatusCDR FROM DVCPE WHERE iCodDoc = ? AND TipDoc = ?',
        [$id, $tipo]
    );
    $fila = $existe ? sqlsrv_fetch_array($existe, SQLSRV_FETCH_ASSOC) : false;
    if ($existe) {
        sqlsrv_free_stmt($existe);
    }
    if ($existe === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el estado del comprobante.'];
    }
    if ($fila && trim((string) ($fila['vStatusCDR'] ?? '')) === 'BAJA') {
        return ['ok' => true];
    }

    if ($fila) {
        $sql = 'UPDATE DVCPE
                SET vHash = ?, vTXT = ?, vXML = ?, vCDR = ?, vPDF = ?, vEnv = ?, vFTP = ?,
                    vStatus = ?, vStatusCDR = ?, bCsv = ?, iCodId = ?, vIssueDate = ?, vIssueTime = ?
                WHERE iCodDoc = ? AND TipDoc = ?';
    } else {
        $sql = 'INSERT INTO DVCPE (
                    vHash, vTXT, vXML, vCDR, vPDF, vEnv, vFTP, vStatus, vStatusCDR, bCsv, iCodId, vIssueDate, vIssueTime, iCodDoc, TipDoc
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    }
    $guardado = sqlsrv_query($conexion, $sql, $valores);
    if ($guardado === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el estado SUNAT del comprobante.'];
    }
    sqlsrv_free_stmt($guardado);

    return ['ok' => true];
}

function cpeAceptadoSunat($conexion, string $id, string $tipo): bool
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 vStatusCDR, vStatus FROM DVCPE WHERE iCodDoc = ? AND TipDoc = ?',
        [$id, $tipo]
    );
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if (!$fila) {
        return false;
    }

    return trim((string) ($fila['vStatusCDR'] ?? '')) === '0';
}

function cpeEnviadoSunat($conexion, string $id, string $tipo): bool
{
    $resultado = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 vStatusCDR, vStatus, vEnv FROM DVCPE WHERE iCodDoc = ? AND TipDoc = ?',
        [$id, $tipo]
    );
    if ($resultado === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if (!$fila) {
        return false;
    }

    return trim((string) ($fila['vStatus'] ?? '')) !== ''
        || trim((string) ($fila['vStatusCDR'] ?? '')) !== ''
        || trim((string) ($fila['vEnv'] ?? '')) !== '';
}

function resumenEstadoSunat(array $fila): array
{
    $estado = trim((string) ($fila['sunatEstado'] ?? ''));
    $codigo = trim((string) ($fila['sunatCodigo'] ?? ''));
    if ($codigo === 'BAJA' || stripos($estado, 'Dado de baja') === 0) {
        return ['etiqueta' => 'De baja', 'detalle' => $estado, 'clase' => 'danger'];
    }
    if (stripos($estado, 'no existe') !== false) {
        return ['etiqueta' => 'No existe', 'detalle' => $estado, 'clase' => 'warning'];
    }
    if ($estado === '' && $codigo === '') {
        return ['etiqueta' => 'Sin enviar', 'detalle' => 'Este comprobante todavia no se envia a SUNAT.', 'clase' => 'secondary'];
    }
    if ($codigo === '0' || (stripos($estado, 'acept') !== false && stripos($estado, 'rechaz') === false)) {
        return ['etiqueta' => 'Aceptado', 'detalle' => $estado, 'clase' => 'success'];
    }
    if ($codigo !== '' || stripos($estado, 'rechaz') !== false) {
        return ['etiqueta' => 'Rechazado', 'detalle' => $estado, 'clase' => 'danger'];
    }

    return ['etiqueta' => 'Enviado', 'detalle' => $estado, 'clase' => 'warning'];
}

function textoXmlLocal(string $xml, string $etiqueta): string
{
    if (trim($xml) === '') {
        return '';
    }
    $documento = new DOMDocument();
    if (@$documento->loadXML($xml) !== true) {
        return '';
    }
    $nodos = $documento->getElementsByTagNameNS('*', $etiqueta);
    if ($nodos->length === 0) {
        $nodos = $documento->getElementsByTagName($etiqueta);
    }
    if ($nodos->length === 0) {
        return '';
    }

    return trim($nodos->item(0)->textContent ?? '');
}
