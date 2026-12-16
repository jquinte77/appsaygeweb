<?php

function firmarXmlConCertificado(string $xml, string $certificadoBase64, string $clave, string $identificador): array
{
    $material = materialDelCertificado($certificadoBase64, $clave);
    if (!$material['ok']) {
        return $material;
    }

    $documento = new DOMDocument();
    $documento->preserveWhiteSpace = true;
    $documento->formatOutput = false;
    if ($documento->loadXML($xml) === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar el XML para firmarlo.'];
    }

    $xpath = new DOMXPath($documento);
    $xpath->registerNamespace('ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
    $contenidos = $xpath->query('//ext:ExtensionContent');
    $contenido = $contenidos !== false ? $contenidos->item(0) : null;
    if (!$contenido instanceof DOMElement) {
        return ['ok' => false, 'mensaje' => 'El XML no tiene el espacio para la firma.'];
    }

    $ns = 'http://www.w3.org/2000/09/xmldsig#';
    $firma = $documento->createElementNS($ns, 'ds:Signature');
    $firma->setAttribute('Id', $identificador);
    $info = $documento->createElementNS($ns, 'ds:SignedInfo');
    $firma->appendChild($info);
    nodoFirma($documento, $info, 'ds:CanonicalizationMethod', [
        'Algorithm' => 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315',
    ]);
    nodoFirma($documento, $info, 'ds:SignatureMethod', [
        'Algorithm' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
    ]);
    $referencia = $documento->createElementNS($ns, 'ds:Reference');
    $referencia->setAttribute('URI', '');
    $info->appendChild($referencia);
    $transformaciones = $documento->createElementNS($ns, 'ds:Transforms');
    $referencia->appendChild($transformaciones);
    nodoFirma($documento, $transformaciones, 'ds:Transform', [
        'Algorithm' => 'http://www.w3.org/2000/09/xmldsig#enveloped-signature',
    ]);
    nodoFirma($documento, $referencia, 'ds:DigestMethod', [
        'Algorithm' => 'http://www.w3.org/2001/04/xmlenc#sha256',
    ]);
    $resumen = $documento->createElementNS($ns, 'ds:DigestValue');
    $referencia->appendChild($resumen);
    $contenido->appendChild($firma);

    $contenido->removeChild($firma);
    $canonDocumento = $documento->C14N(false, false);
    $contenido->appendChild($firma);
    if (!is_string($canonDocumento) || $canonDocumento === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo calcular la huella del XML.'];
    }
    $resumen->appendChild($documento->createTextNode(base64_encode(hash('sha256', $canonDocumento, true))));

    $canonInfo = $info->C14N(false, false);
    $binaria = '';
    $firmado = is_string($canonInfo) && openssl_sign($canonInfo, $binaria, $material['clave'], OPENSSL_ALGO_SHA256);
    if (!$firmado) {
        return ['ok' => false, 'mensaje' => 'No se pudo firmar el XML con el certificado de la empresa.'];
    }
    $valor = $documento->createElementNS($ns, 'ds:SignatureValue');
    $valor->appendChild($documento->createTextNode(base64_encode($binaria)));
    $firma->appendChild($valor);

    $llave = $documento->createElementNS($ns, 'ds:KeyInfo');
    $datos = $documento->createElementNS($ns, 'ds:X509Data');
    $certificado = $documento->createElementNS($ns, 'ds:X509Certificate');
    $certificado->appendChild($documento->createTextNode($material['certificado']));
    $datos->appendChild($certificado);
    $llave->appendChild($datos);
    $firma->appendChild($llave);

    $salida = $documento->saveXML();
    if (!is_string($salida) || $salida === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el XML firmado.'];
    }

    return ['ok' => true, 'xml' => $salida];
}

function nodoFirma(DOMDocument $documento, DOMElement $padre, string $nombre, array $atributos): void
{
    $nodo = $documento->createElementNS('http://www.w3.org/2000/09/xmldsig#', $nombre);
    foreach ($atributos as $clave => $valor) {
        $nodo->setAttribute($clave, $valor);
    }
    $padre->appendChild($nodo);
}

function materialDelCertificado(string $base64, string $clave): array
{
    $binario = base64_decode($base64, true);
    if ($binario === false || $binario === '') {
        return ['ok' => false, 'mensaje' => 'El certificado de la empresa no tiene un formato valido.'];
    }

    $directorio = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'sayge-firma-' . bin2hex(random_bytes(8));
    if (!mkdir($directorio) && !is_dir($directorio)) {
        return ['ok' => false, 'mensaje' => 'No se pudo abrir el certificado de la empresa.'];
    }
    $pfx = $directorio . DIRECTORY_SEPARATOR . 'certificado.pfx';
    $pem = $directorio . DIRECTORY_SEPARATOR . 'certificado.pem';
    $pass = $directorio . DIRECTORY_SEPARATOR . 'clave.txt';
    file_put_contents($pfx, $binario);
    file_put_contents($pass, $clave);

    $openssl = opensslParaFirma();
    $modulos = modulosOpenssl();
    $comando = escapeshellarg($openssl)
        . ' pkcs12 -legacy -provider-path ' . escapeshellarg($modulos)
        . ' -provider default -provider legacy'
        . ' -in ' . escapeshellarg($pfx)
        . ' -out ' . escapeshellarg($pem)
        . ' -nodes -passin file:' . escapeshellarg($pass);
    $salida = [];
    $codigo = 1;
    $modulosAnteriores = getenv('OPENSSL_MODULES');
    $confAnterior = getenv('OPENSSL_CONF');
    putenv('OPENSSL_MODULES=' . $modulos);
    $conf = configuracionOpenssl();
    if ($conf === '') {
        putenv('OPENSSL_CONF');
    } else {
        putenv('OPENSSL_CONF=' . $conf);
    }
    exec($comando . ' 2>&1', $salida, $codigo);
    restaurarVariableEntorno('OPENSSL_MODULES', $modulosAnteriores);
    restaurarVariableEntorno('OPENSSL_CONF', $confAnterior);

    $texto = is_file($pem) ? (string) file_get_contents($pem) : '';
    foreach ([$pfx, $pem, $pass] as $archivo) {
        if (is_file($archivo)) {
            unlink($archivo);
        }
    }
    rmdir($directorio);
    if ($codigo !== 0 || $texto === '') {
        return ['ok' => false, 'mensaje' => motivoAperturaCertificado($codigo, $salida, $modulos)];
    }

    if (!preg_match('/-----BEGIN CERTIFICATE-----(.*?)-----END CERTIFICATE-----/s', $texto, $certificado)) {
        return ['ok' => false, 'mensaje' => 'El certificado de la empresa no incluye el certificado publico.'];
    }
    $publico = preg_replace('/\s+/', '', $certificado[1]) ?? '';
    $llave = openssl_pkey_get_private($texto);
    if ($publico === '' || $llave === false) {
        return ['ok' => false, 'mensaje' => 'El certificado de la empresa no incluye la llave privada.'];
    }

    return ['ok' => true, 'certificado' => $publico, 'clave' => $llave];
}

function opensslParaFirma(): string
{
    $candidatos = [
        'C:\\xampp\\apache\\bin\\openssl.exe',
        'C:\\xampp\\php\\extras\\openssl\\openssl.exe',
    ];
    foreach ($candidatos as $ruta) {
        if (is_file($ruta)) {
            return $ruta;
        }
    }

    return 'openssl';
}

function modulosOpenssl(): string
{
    $candidatos = [
        'C:\\xampp\\php\\extras\\ssl',
        dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl',
    ];
    foreach ($candidatos as $ruta) {
        if (is_file($ruta . DIRECTORY_SEPARATOR . 'legacy.dll')) {
            return $ruta;
        }
    }

    return $candidatos[0];
}

function configuracionOpenssl(): string
{
    $actual = getenv('OPENSSL_CONF');
    if (is_string($actual) && $actual !== '' && is_file($actual)) {
        return $actual;
    }
    $propia = 'C:\\xampp\\php\\extras\\ssl\\openssl.cnf';
    if (is_file($propia)) {
        return $propia;
    }

    return '';
}

function restaurarVariableEntorno(string $nombre, string|false $anterior): void
{
    if ($anterior === false || $anterior === '') {
        putenv($nombre);
        return;
    }
    putenv($nombre . '=' . $anterior);
}

function motivoAperturaCertificado(int $codigo, array $salida, string $modulos): string
{
    $texto = implode("\n", $salida);
    $detalle = detalleOpenssl($salida);
    if (stripos($texto, 'unable to load provider legacy') !== false || stripos($texto, 'legacy.dll') !== false) {
        return 'El certificado es un PFX antiguo y OpenSSL no cargó el proveedor legacy. '
            . 'Apache ejecuta PHP como httpd.exe, así que no usa la carpeta de PHP. '
            . 'Hace falta legacy.dll en ' . $modulos . '. Detalle: ' . $detalle;
    }
    if (stripos($texto, 'invalid password') !== false || stripos($texto, 'Mac verify error') !== false) {
        return 'La clave guardada en Empresas.ClaveCert no abre el certificado CertBase64. Detalle: ' . $detalle;
    }
    if (stripos($texto, 'unsupported') !== false) {
        return 'OpenSSL 3 rechazó el cifrado antiguo del certificado (RC2). '
            . 'Hay que abrirlo con el proveedor legacy de ' . $modulos . '. Detalle: ' . $detalle;
    }
    if ($detalle === '') {
        return 'No se pudo abrir el certificado de la empresa. OpenSSL terminó con código ' . $codigo . ' y no dejó mensaje.';
    }

    return 'No se pudo abrir el certificado de la empresa. Detalle de OpenSSL: ' . $detalle;
}

function detalleOpenssl(array $salida): string
{
    $lineas = [];
    foreach ($salida as $linea) {
        $linea = trim((string) $linea);
        if ($linea === '') {
            continue;
        }
        $lineas[] = $linea;
        if (count($lineas) >= 4) {
            break;
        }
    }

    return implode(' | ', $lineas);
}

function empaquetarXmlFirmado(string $nombreXml, string $xml): array
{
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'mensaje' => 'PHP no tiene la extensión zip para empaquetar el comprobante firmado.'];
    }

    $temporal = tempnam(sys_get_temp_dir(), 'sayge-zip-');
    if ($temporal === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo crear el archivo ZIP del comprobante.'];
    }
    $zip = new ZipArchive();
    $abierto = $zip->open($temporal, ZipArchive::OVERWRITE);
    if ($abierto !== true) {
        unlink($temporal);
        return ['ok' => false, 'mensaje' => 'No se pudo crear el archivo ZIP del comprobante.'];
    }
    $zip->addFromString($nombreXml, $xml);
    $zip->close();
    $contenido = file_get_contents($temporal);
    unlink($temporal);
    if (!is_string($contenido) || $contenido === '') {
        return ['ok' => false, 'mensaje' => 'El ZIP del comprobante quedó vacío.'];
    }

    $nombreZip = preg_replace('/\.xml$/i', '.zip', $nombreXml) ?? $nombreXml . '.zip';

    return ['ok' => true, 'nombre' => $nombreZip, 'contenido' => $contenido];
}
