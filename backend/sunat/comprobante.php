<?php

/**
 * XML UBL 2.1 de factura (01) y boleta (03).
 * Arma el comprobante. La firma se agrega despues, con el certificado de la empresa.
 */

function esComprobanteElectronicoSunat(int $tipo): bool
{
    $codigo = codigoDeTipoVenta($tipo);

    return $codigo === '01' || $codigo === '03';
}

function xmlDeComprobanteSunat(array $datos): array
{
    $preparado = prepararComprobanteSunat($datos);
    if (!$preparado['ok']) {
        return $preparado;
    }

    return [
        'ok' => true,
        'nombre' => nombreDeXmlSunat($preparado['datos']),
        'xml' => escribirXmlSunat($preparado['datos']),
    ];
}

function nombreDeXmlSunat(array $datos): string
{
    return $datos['emisor']['ruc'] . '-' . $datos['tipo'] . '-' . $datos['serie'] . '-' . $datos['numero'] . '.xml';
}

function prepararComprobanteSunat(array $datos): array
{
    $tipo = (string) ($datos['tipo'] ?? '');
    if ($tipo !== '01' && $tipo !== '03') {
        return ['ok' => false, 'mensaje' => 'Este documento no es factura ni boleta electronica.'];
    }
    if ((float) ($datos['percepcion'] ?? 0) > 0.009) {
        return ['ok' => false, 'mensaje' => 'Este comprobante tiene percepcion. El XML de SUNAT aun no la incluye.'];
    }

    $emisor = normalizarEmisorSunat($datos['emisor'] ?? []);
    if (!$emisor['ok']) {
        return $emisor;
    }

    $serie = strtoupper(trim((string) ($datos['serie'] ?? '')));
    $numero = ltrim(preg_replace('/\D/', '', (string) ($datos['numero'] ?? '')) ?? '', '0');
    $patron = $tipo === '01' ? '/^F[A-Z0-9]{3}$/' : '/^B[A-Z0-9]{3}$/';
    $textoSerie = $tipo === '01' ? 'La serie de la factura debe tener 4 caracteres y empezar con F.' : 'La serie de la boleta debe tener 4 caracteres y empezar con B.';
    if (!preg_match($patron, $serie)) {
        return ['ok' => false, 'mensaje' => $textoSerie];
    }
    if ($numero === '' || $numero === '0' || strlen($numero) > 8) {
        return ['ok' => false, 'mensaje' => 'El numero del comprobante no es un correlativo valido.'];
    }

    $fecha = trim((string) ($datos['fecha'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return ['ok' => false, 'mensaje' => 'El comprobante no tiene fecha valida.'];
    }
    $hora = trim((string) ($datos['hora'] ?? ''));
    if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $hora)) {
        $hora = '00:00:00';
    }

    $moneda = monedaSunat((string) ($datos['moneda'] ?? ''), (string) ($datos['monedaAbrev'] ?? ''));
    $total = round((float) ($datos['total'] ?? 0), 2);
    $cliente = normalizarClienteSunat($datos['cliente'] ?? [], $tipo, $total, $moneda);
    if (!$cliente['ok']) {
        return $cliente;
    }

    $lineas = prepararLineasSunat($datos['lineas'] ?? [], $datos);
    if (!$lineas['ok']) {
        return $lineas;
    }

    $tasa = (float) ($datos['tasaIgv'] ?? 0);
    if ($tasa > 0 && $tasa <= 1) {
        $tasa *= 100;
    }
    if ($tasa <= 0 && (float) ($datos['gravado'] ?? 0) > 0 && (float) ($datos['igv'] ?? 0) > 0) {
        $tasa = round(((float) $datos['igv'] / (float) $datos['gravado']) * 100, 2);
    }

    $operacion = trim((string) ($datos['operacion'] ?? ''));
    if (!preg_match('/^\d{4}$/', $operacion)) {
        $operacion = '0101';
    }

    $credito = !empty($datos['credito']);
    $cuota = round((float) ($datos['cuota'] ?? 0), 2);
    if ($credito && $cuota <= 0) {
        $cuota = $total;
    }
    $vencimiento = trim((string) ($datos['vencimiento'] ?? ''));
    if ($credito && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencimiento)) {
        $vencimiento = $fecha;
    }

    return [
        'ok' => true,
        'datos' => [
            'tipo' => $tipo,
            'serie' => $serie,
            'numero' => $numero,
            'fecha' => $fecha,
            'hora' => $hora,
            'moneda' => $moneda,
            'operacion' => $operacion,
            'tasaIgv' => round($tasa, 2),
            'gravado' => $lineas['gravado'],
            'inafecto' => $lineas['inafecto'],
            'exonerado' => $lineas['exonerado'],
            'igv' => $lineas['igv'],
            'descuento' => $lineas['descuento'],
            'total' => $lineas['total'],
            'credito' => $credito,
            'cuota' => $cuota,
            'vencimiento' => $vencimiento,
            'emisor' => $emisor['emisor'],
            'cliente' => $cliente['cliente'],
            'lineas' => $lineas['lineas'],
            'letras' => montoEnLetrasSunat($lineas['total'], $moneda),
        ],
    ];
}

function normalizarEmisorSunat(array $emisor): array
{
    $ruc = preg_replace('/\D/', '', (string) ($emisor['ruc'] ?? '')) ?? '';
    $razon = trim((string) ($emisor['razon'] ?? ''));
    $direccion = trim((string) ($emisor['direccion'] ?? ''));
    $ubigeo = preg_replace('/\D/', '', (string) ($emisor['ubigeo'] ?? '')) ?? '';
    if (!preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc)) {
        return ['ok' => false, 'mensaje' => 'El RUC del emisor no es valido. Revisa la empresa de la sede.'];
    }
    if ($razon === '') {
        return ['ok' => false, 'mensaje' => 'Falta la razon social del emisor.'];
    }
    if ($direccion === '') {
        return ['ok' => false, 'mensaje' => 'Falta la direccion fiscal del emisor.'];
    }

    return [
        'ok' => true,
        'emisor' => [
            'ruc' => $ruc,
            'razon' => $razon,
            'comercial' => trim((string) ($emisor['comercial'] ?? '')),
            'direccion' => $direccion,
            'departamento' => trim((string) ($emisor['departamento'] ?? '')),
            'provincia' => trim((string) ($emisor['provincia'] ?? '')),
            'distrito' => trim((string) ($emisor['distrito'] ?? '')),
            'ubigeo' => strlen($ubigeo) === 6 ? $ubigeo : '',
        ],
    ];
}

function normalizarClienteSunat(array $cliente, string $tipoComprobante, float $total, string $moneda): array
{
    $numero = preg_replace('/\s+/', '', (string) ($cliente['numero'] ?? '')) ?? '';
    $nombre = trim((string) ($cliente['nombre'] ?? ''));
    $direccion = trim((string) ($cliente['direccion'] ?? ''));
    $tipoInterno = (int) ($cliente['tipo'] ?? 0);
    if (preg_match('/^\d{11}$/', $numero)) {
        $scheme = '6';
    } elseif (preg_match('/^\d{8}$/', $numero)) {
        $scheme = '1';
    } elseif (in_array($tipoInterno, [0, 1, 4, 6, 7], true) && $numero !== '') {
        $scheme = (string) $tipoInterno;
    } else {
        $scheme = '-';
        $numero = '-';
    }
    if ($tipoComprobante === '01' && $scheme !== '6') {
        return ['ok' => false, 'mensaje' => 'La factura necesita un cliente con RUC de 11 digitos.'];
    }
    if ($tipoComprobante === '03' && $scheme === '-' && $moneda === 'PEN' && $total >= 700) {
        return ['ok' => false, 'mensaje' => 'La boleta de 700 soles o mas necesita DNI o RUC del cliente.'];
    }
    if ($nombre === '') {
        if ($tipoComprobante === '03' && $scheme === '-') {
            $nombre = 'CLIENTES VARIOS';
        } else {
            return ['ok' => false, 'mensaje' => 'El comprobante no tiene nombre de cliente.'];
        }
    }
    if ($direccion === '') {
        $direccion = '-';
    }

    return [
        'ok' => true,
        'cliente' => [
            'tipo' => $scheme,
            'numero' => $numero,
            'nombre' => $nombre,
            'direccion' => $direccion,
        ],
    ];
}

function prepararLineasSunat(array $filas, array $datos): array
{
    if ($filas === []) {
        return ['ok' => false, 'mensaje' => 'El comprobante no tiene lineas.'];
    }

    $tasa = (float) ($datos['tasaIgv'] ?? 0);
    if ($tasa > 0 && $tasa <= 1) {
        $tasa /= 100;
    } elseif ($tasa > 1) {
        $tasa /= 100;
    } else {
        $tasa = 0.0;
    }

    $lineas = [];
    foreach ($filas as $fila) {
        $cantidad = (float) ($fila['cantidad'] ?? 0);
        if ($cantidad <= 0) {
            return ['ok' => false, 'mensaje' => 'Hay una linea con cantidad cero.'];
        }
        $valor = round((float) ($fila['valor'] ?? 0), 2);
        $igv = round((float) ($fila['igv'] ?? 0), 2);
        $gratis = !empty($fila['gratis']) && abs($valor) < 0.005 && abs($igv) < 0.005;
        if ($gratis) {
            $bruto = round((float) ($fila['precio'] ?? 0) * $cantidad, 2);
            if ($bruto <= 0) {
                return ['ok' => false, 'mensaje' => 'Una linea gratuita no tiene precio de referencia.'];
            }
            $referencia = $tasa > 0 ? round($bruto / (1 + $tasa), 2) : $bruto;
            $lineas[] = lineaSunat($fila, $cantidad, 0.0, 0.0, 'gratis', $referencia, round($bruto - $referencia, 2));
            continue;
        }
        if ($igv > 0.004) {
            $clase = 'gravado';
        } elseif ((float) ($datos['exonerado'] ?? 0) > 0.004 && (float) ($datos['inafecto'] ?? 0) <= 0.004) {
            $clase = 'exonerado';
        } else {
            $clase = 'inafecto';
        }
        $lineas[] = lineaSunat($fila, $cantidad, $valor, $igv, $clase, 0.0, 0.0);
    }

    $error = cuadrarGrupoSunat($lineas, 'gravado', round((float) ($datos['gravado'] ?? 0), 2), round((float) ($datos['igv'] ?? 0), 2));
    if ($error !== null) {
        return ['ok' => false, 'mensaje' => $error];
    }
    $error = cuadrarGrupoSunat($lineas, 'inafecto', round((float) ($datos['inafecto'] ?? 0), 2), 0.0);
    if ($error !== null) {
        return ['ok' => false, 'mensaje' => $error];
    }
    $error = cuadrarGrupoSunat($lineas, 'exonerado', round((float) ($datos['exonerado'] ?? 0), 2), 0.0);
    if ($error !== null) {
        return ['ok' => false, 'mensaje' => $error];
    }

    $gravado = 0.0;
    $inafecto = 0.0;
    $exonerado = 0.0;
    $igv = 0.0;
    foreach ($lineas as $linea) {
        if ($linea['clase'] === 'gravado') {
            $gravado = round($gravado + $linea['valor'], 2);
            $igv = round($igv + $linea['igv'], 2);
        } elseif ($linea['clase'] === 'exonerado') {
            $exonerado = round($exonerado + $linea['valor'], 2);
        } elseif ($linea['clase'] === 'inafecto') {
            $inafecto = round($inafecto + $linea['valor'], 2);
        }
    }

    $base = round($gravado + $inafecto + $exonerado, 2);
    $total = round((float) ($datos['total'] ?? 0), 2);
    $cierre = round($base + $igv - $total, 2);
    if (abs($cierre) > 0.05) {
        return ['ok' => false, 'mensaje' => 'Los totales del comprobante no cierran con el gravado, el IGV y el total.'];
    }
    if (abs($cierre) >= 0.01) {
        $igv = round($igv - $cierre, 2);
        $total = round($base + $igv, 2);
        foreach ($lineas as $indice => $linea) {
            if ($linea['clase'] === 'gravado') {
                $lineas[$indice]['igv'] = round($linea['igv'] - $cierre, 2);
                break;
            }
        }
    }

    return [
        'ok' => true,
        'lineas' => $lineas,
        'gravado' => $gravado,
        'inafecto' => $inafecto,
        'exonerado' => $exonerado,
        'igv' => $igv,
        'descuento' => 0.0,
        'total' => $total,
    ];
}

function lineaSunat(array $fila, float $cantidad, float $valor, float $igv, string $clase, float $referencia, float $igvReferencia): array
{
    $descripcion = trim((string) ($fila['descripcion'] ?? ''));

    return [
        'codigo' => trim((string) ($fila['codigo'] ?? '')),
        'descripcion' => $descripcion !== '' ? $descripcion : 'SIN DESCRIPCION',
        'unidad' => unidadSunat((string) ($fila['unidad'] ?? ''), (string) ($fila['tipo'] ?? '')),
        'cantidad' => $cantidad,
        'valor' => $valor,
        'igv' => $igv,
        'clase' => $clase,
        'referencia' => $referencia,
        'igvReferencia' => $igvReferencia,
    ];
}

function cuadrarGrupoSunat(array &$lineas, string $clase, float $valorObjetivo, float $igvObjetivo): ?string
{
    $indices = [];
    $sumaValor = 0.0;
    $sumaIgv = 0.0;
    foreach ($lineas as $indice => $linea) {
        if ($linea['clase'] !== $clase) {
            continue;
        }
        $indices[] = $indice;
        $sumaValor = round($sumaValor + $linea['valor'], 2);
        $sumaIgv = round($sumaIgv + $linea['igv'], 2);
    }
    $difValor = round($valorObjetivo - $sumaValor, 2);
    $difIgv = round($igvObjetivo - $sumaIgv, 2);
    if ($indices === []) {
        if (abs($valorObjetivo) >= 0.01 || abs($igvObjetivo) >= 0.01) {
            return 'El total de la cabecera no coincide con las lineas.';
        }

        return null;
    }
    $tolerancia = min(2.0, 0.05 * count($indices));
    if (abs($difValor) > $tolerancia || abs($difIgv) > $tolerancia) {
        return 'El gravado o el IGV de las lineas no coincide con la cabecera.';
    }
    $ultimo = $indices[count($indices) - 1];
    $lineas[$ultimo]['valor'] = round($lineas[$ultimo]['valor'] + $difValor, 2);
    $lineas[$ultimo]['igv'] = round($lineas[$ultimo]['igv'] + $difIgv, 2);
    if ($lineas[$ultimo]['valor'] < -0.001 || $lineas[$ultimo]['igv'] < -0.001) {
        return 'No se pudo cuadrar una linea del comprobante.';
    }

    return null;
}

function monedaSunat(string $nombre, string $abrev): string
{
    $texto = strtoupper($nombre . ' ' . $abrev);
    if (preg_match('/DOL|USD|US\$/', $texto)) {
        return 'USD';
    }

    return 'PEN';
}

function unidadSunat(string $unidad, string $tipoArticulo): string
{
    $texto = strtoupper(trim($unidad));
    $mapa = [
        'UND' => 'NIU', 'UNI' => 'NIU', 'UNIDAD' => 'NIU', 'UNIDADES' => 'NIU', 'NIU' => 'NIU', 'U' => 'NIU',
        'KG' => 'KGM', 'KGM' => 'KGM', 'KILO' => 'KGM', 'KILOS' => 'KGM',
        'LT' => 'LTR', 'LTR' => 'LTR', 'LITRO' => 'LTR', 'LITROS' => 'LTR',
        'M' => 'MTR', 'MT' => 'MTR', 'METRO' => 'MTR', 'M2' => 'MTK', 'M3' => 'MTQ',
        'CJ' => 'BX', 'CAJA' => 'BX', 'BX' => 'BX', 'ZZ' => 'ZZ', 'SERVICIO' => 'ZZ', 'SERV' => 'ZZ',
    ];
    if (isset($mapa[$texto])) {
        return $mapa[$texto];
    }
    if (strtoupper(trim($tipoArticulo)) === 'S') {
        return 'ZZ';
    }

    return 'NIU';
}

function montoEnLetrasSunat(float $monto, string $moneda): string
{
    $monto = round($monto, 2);
    $entero = (int) floor($monto + 0.00001);
    $centavos = (int) round(($monto - $entero) * 100);
    if ($centavos === 100) {
        $entero++;
        $centavos = 0;
    }
    $texto = strtoupper(enteroEnLetrasSunat($entero));
    $cent = str_pad((string) $centavos, 2, '0', STR_PAD_LEFT);
    $nombre = $moneda === 'USD' ? 'DOLARES AMERICANOS' : 'SOLES';

    return 'SON ' . $texto . ' CON ' . $cent . '/100 ' . $nombre;
}

function enteroEnLetrasSunat(int $numero): string
{
    if ($numero === 0) {
        return 'cero';
    }
    if ($numero < 0) {
        return 'menos ' . enteroEnLetrasSunat(abs($numero));
    }
    $partes = [];
    if ($numero >= 1000000) {
        $millones = intdiv($numero, 1000000);
        $partes[] = ($millones === 1 ? 'un millon' : enteroEnLetrasSunat($millones) . ' millones');
        $numero %= 1000000;
    }
    if ($numero >= 1000) {
        $miles = intdiv($numero, 1000);
        $partes[] = ($miles === 1 ? 'mil' : grupoEnLetrasSunat($miles) . ' mil');
        $numero %= 1000;
    }
    if ($numero > 0) {
        $partes[] = grupoEnLetrasSunat($numero);
    }

    return implode(' ', $partes);
}

function grupoEnLetrasSunat(int $numero): string
{
    $unidades = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
    $especiales = ['diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciseis', 'diecisiete', 'dieciocho', 'diecinueve'];
    $decenas = ['', '', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    $centenas = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];
    $veinti = ['veintiuno', 'veintidos', 'veintitres', 'veinticuatro', 'veinticinco', 'veintiseis', 'veintisiete', 'veintiocho', 'veintinueve'];
    if ($numero === 100) {
        return 'cien';
    }
    $texto = $centenas[intdiv($numero, 100)];
    $resto = $numero % 100;
    if ($resto >= 10 && $resto <= 19) {
        return trim($texto . ' ' . $especiales[$resto - 10]);
    }
    if ($resto >= 21 && $resto <= 29) {
        return trim($texto . ' ' . $veinti[$resto - 21]);
    }
    $decena = $decenas[intdiv($resto, 10)];
    $unidad = $unidades[$resto % 10];
    if ($decena !== '' && $unidad !== '') {
        return trim($texto . ' ' . $decena . ' y ' . $unidad);
    }

    return trim($texto . ' ' . $decena . ' ' . $unidad);
}

function escribirXmlSunat(array $datos): string
{
    $moneda = $datos['moneda'];
    $xml = new XMLWriter();
    $xml->openMemory();
    $xml->startDocument('1.0', 'UTF-8');
    $xml->setIndent(true);
    $xml->setIndentString('  ');
    $xml->startElement('Invoice');
    $xml->writeAttribute('xmlns', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
    $xml->writeAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
    $xml->writeAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
    $xml->writeAttribute('xmlns:ds', 'http://www.w3.org/2000/09/xmldsig#');
    $xml->writeAttribute('xmlns:ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');

    $xml->startElement('ext:UBLExtensions');
    $xml->startElement('ext:UBLExtension');
    $xml->startElement('ext:ExtensionContent');
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();

    textoXmlSunat($xml, 'cbc:UBLVersionID', '2.1');
    textoXmlSunat($xml, 'cbc:CustomizationID', '2.0');
    textoXmlSunat($xml, 'cbc:ID', $datos['serie'] . '-' . $datos['numero']);
    textoXmlSunat($xml, 'cbc:IssueDate', $datos['fecha']);
    textoXmlSunat($xml, 'cbc:IssueTime', $datos['hora']);
    textoXmlSunat($xml, 'cbc:InvoiceTypeCode', $datos['tipo'], [
        'listID' => $datos['operacion'],
        'listAgencyName' => 'PE:SUNAT',
        'listName' => 'Tipo de Documento',
        'listURI' => 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo01',
    ]);
    textoXmlSunat($xml, 'cbc:Note', $datos['letras'], ['languageLocaleID' => '1000']);
    textoXmlSunat($xml, 'cbc:DocumentCurrencyCode', $moneda, [
        'listID' => 'ISO 4217 Alpha',
        'listName' => 'Currency',
        'listAgencyName' => 'United Nations Economic Commission for Europe',
    ]);

    firmaXmlSunat($xml, $datos['emisor']);
    parteXmlSunat($xml, 'cac:AccountingSupplierParty', $datos['emisor'], true);
    parteXmlSunat($xml, 'cac:AccountingCustomerParty', $datos['cliente'], false);
    pagoXmlSunat($xml, $datos, $moneda);
    impuestosXmlSunat($xml, $datos, $moneda);
    totalesXmlSunat($xml, $datos, $moneda);

    $item = 1;
    foreach ($datos['lineas'] as $linea) {
        lineaXmlSunat($xml, $linea, $item, $datos['tasaIgv'], $moneda);
        $item++;
    }

    $xml->endElement();
    $xml->endDocument();

    return $xml->outputMemory();
}

function textoXmlSunat(XMLWriter $xml, string $nombre, string $valor, array $atributos = []): void
{
    $xml->startElement($nombre);
    foreach ($atributos as $clave => $atributo) {
        $xml->writeAttribute($clave, $atributo);
    }
    $xml->text($valor);
    $xml->endElement();
}

function montoXmlSunat(XMLWriter $xml, string $nombre, float $valor, string $moneda): void
{
    textoXmlSunat($xml, $nombre, number_format($valor, 2, '.', ''), ['currencyID' => $moneda]);
}

function firmaXmlSunat(XMLWriter $xml, array $emisor): void
{
    $xml->startElement('cac:Signature');
    textoXmlSunat($xml, 'cbc:ID', 'SIGN-' . $emisor['ruc']);
    $xml->startElement('cac:SignatoryParty');
    $xml->startElement('cac:PartyIdentification');
    textoXmlSunat($xml, 'cbc:ID', $emisor['ruc']);
    $xml->endElement();
    $xml->startElement('cac:PartyName');
    textoXmlSunat($xml, 'cbc:Name', $emisor['razon']);
    $xml->endElement();
    $xml->endElement();
    $xml->startElement('cac:DigitalSignatureAttachment');
    $xml->startElement('cac:ExternalReference');
    textoXmlSunat($xml, 'cbc:URI', '#SIGN-' . $emisor['ruc']);
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
}

function parteXmlSunat(XMLWriter $xml, string $raiz, array $parte, bool $emisor): void
{
    $xml->startElement($raiz);
    $xml->startElement('cac:Party');
    $xml->startElement('cac:PartyIdentification');
    textoXmlSunat($xml, 'cbc:ID', $parte[$emisor ? 'ruc' : 'numero'], [
        'schemeID' => $emisor ? '6' : $parte['tipo'],
        'schemeName' => 'Documento de Identidad',
        'schemeAgencyName' => 'PE:SUNAT',
        'schemeURI' => 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06',
    ]);
    $xml->endElement();
    if ($emisor && $parte['comercial'] !== '') {
        $xml->startElement('cac:PartyName');
        textoXmlSunat($xml, 'cbc:Name', $parte['comercial']);
        $xml->endElement();
    }
    $xml->startElement('cac:PartyLegalEntity');
    textoXmlSunat($xml, 'cbc:RegistrationName', $emisor ? $parte['razon'] : $parte['nombre']);
    $xml->startElement('cac:RegistrationAddress');
    if ($emisor && $parte['ubigeo'] !== '') {
        textoXmlSunat($xml, 'cbc:ID', $parte['ubigeo'], [
            'schemeName' => 'Ubigeos',
            'schemeAgencyName' => 'PE:INEI',
        ]);
    }
    if ($emisor) {
        textoXmlSunat($xml, 'cbc:AddressTypeCode', '0000', [
            'listAgencyName' => 'PE:SUNAT',
            'listName' => 'Establecimientos anexos',
        ]);
        if ($parte['provincia'] !== '') {
            textoXmlSunat($xml, 'cbc:CityName', $parte['provincia']);
        }
        if ($parte['departamento'] !== '') {
            textoXmlSunat($xml, 'cbc:CountrySubentity', $parte['departamento']);
        }
        if ($parte['distrito'] !== '') {
            textoXmlSunat($xml, 'cbc:District', $parte['distrito']);
        }
    }
    $xml->startElement('cac:AddressLine');
    textoXmlSunat($xml, 'cbc:Line', $parte['direccion']);
    $xml->endElement();
    $xml->startElement('cac:Country');
    textoXmlSunat($xml, 'cbc:IdentificationCode', 'PE', [
        'listID' => 'ISO 3166-1',
        'listAgencyName' => 'United Nations Economic Commission for Europe',
        'listName' => 'Country',
    ]);
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
}

function pagoXmlSunat(XMLWriter $xml, array $datos, string $moneda): void
{
    $xml->startElement('cac:PaymentTerms');
    textoXmlSunat($xml, 'cbc:ID', 'FormaPago');
    textoXmlSunat($xml, 'cbc:PaymentMeansID', $datos['credito'] ? 'Credito' : 'Contado');
    if ($datos['credito']) {
        montoXmlSunat($xml, 'cbc:Amount', $datos['cuota'], $moneda);
    }
    $xml->endElement();
    if (!$datos['credito']) {
        return;
    }
    $xml->startElement('cac:PaymentTerms');
    textoXmlSunat($xml, 'cbc:ID', 'FormaPago');
    textoXmlSunat($xml, 'cbc:PaymentMeansID', 'Cuota001');
    montoXmlSunat($xml, 'cbc:Amount', $datos['cuota'], $moneda);
    textoXmlSunat($xml, 'cbc:PaymentDueDate', $datos['vencimiento']);
    $xml->endElement();
}

function impuestosXmlSunat(XMLWriter $xml, array $datos, string $moneda): void
{
    $referencia = 0.0;
    foreach ($datos['lineas'] as $linea) {
        if ($linea['clase'] === 'gratis') {
            $referencia = round($referencia + $linea['referencia'], 2);
        }
    }
    $xml->startElement('cac:TaxTotal');
    montoXmlSunat($xml, 'cbc:TaxAmount', $datos['igv'], $moneda);
    if ($datos['gravado'] > 0 || $datos['igv'] > 0) {
        subtotalImpuestoXmlSunat($xml, $datos['gravado'], $datos['igv'], $datos['tasaIgv'], 'S', '10', '1000', 'IGV', 'VAT', $moneda, false);
    }
    if ($datos['exonerado'] > 0) {
        subtotalImpuestoXmlSunat($xml, $datos['exonerado'], 0, 0, 'E', '20', '9997', 'EXO', 'VAT', $moneda, false);
    }
    if ($datos['inafecto'] > 0) {
        subtotalImpuestoXmlSunat($xml, $datos['inafecto'], 0, 0, 'O', '30', '9998', 'INA', 'FRE', $moneda, false);
    }
    if ($referencia > 0) {
        subtotalImpuestoXmlSunat($xml, $referencia, 0, 0, 'Z', '', '9996', 'GRA', 'FRE', $moneda, false);
    }
    $xml->endElement();
}

function subtotalImpuestoXmlSunat(
    XMLWriter $xml,
    float $base,
    float $impuesto,
    float $tasa,
    string $categoria,
    string $afectacion,
    string $codigo,
    string $nombre,
    string $tipo,
    string $moneda,
    bool $enLinea
): void {
    $xml->startElement('cac:TaxSubtotal');
    montoXmlSunat($xml, 'cbc:TaxableAmount', $base, $moneda);
    montoXmlSunat($xml, 'cbc:TaxAmount', $impuesto, $moneda);
    $xml->startElement('cac:TaxCategory');
    if ($categoria !== '' && !$enLinea) {
        textoXmlSunat($xml, 'cbc:ID', $categoria, [
            'schemeID' => 'UN/ECE 5305',
            'schemeName' => 'Tax Category Identifier',
            'schemeAgencyName' => 'United Nations Economic Commission for Europe',
        ]);
    }
    if ($enLinea) {
        textoXmlSunat($xml, 'cbc:Percent', number_format($tasa, 2, '.', ''));
        if ($afectacion !== '') {
            textoXmlSunat($xml, 'cbc:TaxExemptionReasonCode', $afectacion, [
                'listAgencyName' => 'PE:SUNAT',
                'listName' => 'Afectacion del IGV',
                'listURI' => 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo07',
            ]);
        }
    }
    $xml->startElement('cac:TaxScheme');
    textoXmlSunat($xml, 'cbc:ID', $codigo, [
        'schemeID' => 'UN/ECE 5153',
        'schemeName' => 'Codigo de tributos',
        'schemeAgencyName' => 'PE:SUNAT',
    ]);
    textoXmlSunat($xml, 'cbc:Name', $nombre);
    textoXmlSunat($xml, 'cbc:TaxTypeCode', $tipo);
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
}

function totalesXmlSunat(XMLWriter $xml, array $datos, string $moneda): void
{
    $base = round($datos['gravado'] + $datos['inafecto'] + $datos['exonerado'] + $datos['descuento'], 2);
    $xml->startElement('cac:LegalMonetaryTotal');
    montoXmlSunat($xml, 'cbc:LineExtensionAmount', $base, $moneda);
    if ($datos['descuento'] > 0) {
        montoXmlSunat($xml, 'cbc:AllowanceTotalAmount', $datos['descuento'], $moneda);
    }
    montoXmlSunat($xml, 'cbc:TaxInclusiveAmount', $datos['total'], $moneda);
    montoXmlSunat($xml, 'cbc:PayableAmount', $datos['total'], $moneda);
    $xml->endElement();
}

function lineaXmlSunat(XMLWriter $xml, array $linea, int $item, float $tasa, string $moneda): void
{
    $gratis = $linea['clase'] === 'gratis';
    $base = $gratis ? $linea['referencia'] : $linea['valor'];
    $igv = $gratis ? $linea['igvReferencia'] : $linea['igv'];
    $valorUnitario = $linea['cantidad'] > 0 ? $base / $linea['cantidad'] : 0.0;
    $precioUnitario = $linea['cantidad'] > 0 ? ($base + $igv) / $linea['cantidad'] : 0.0;
    $afectacion = '10';
    $codigo = '1000';
    $nombre = 'IGV';
    $tipo = 'VAT';
    $tasaLinea = $tasa;
    if ($linea['clase'] === 'exonerado') {
        $afectacion = '20';
        $codigo = '9997';
        $nombre = 'EXO';
        $tasaLinea = 0;
    } elseif ($linea['clase'] === 'inafecto') {
        $afectacion = '30';
        $codigo = '9998';
        $nombre = 'INA';
        $tipo = 'FRE';
        $tasaLinea = 0;
    } elseif ($gratis) {
        $afectacion = $tasa > 0 ? '15' : '31';
        if ($tasa <= 0) {
            $codigo = '9998';
            $nombre = 'INA';
            $tipo = 'FRE';
        }
    }

    $xml->startElement('cac:InvoiceLine');
    textoXmlSunat($xml, 'cbc:ID', (string) $item);
    $xml->startElement('cbc:InvoicedQuantity');
    $xml->writeAttribute('unitCode', $linea['unidad']);
    $xml->writeAttribute('unitCodeListID', 'UN/ECE rec 20');
    $xml->writeAttribute('unitCodeListAgencyName', 'United Nations Economic Commission for Europe');
    $xml->text(cantidadXmlSunat($linea['cantidad']));
    $xml->endElement();
    montoXmlSunat($xml, 'cbc:LineExtensionAmount', $gratis ? 0 : $linea['valor'], $moneda);
    $xml->startElement('cac:PricingReference');
    $xml->startElement('cac:AlternativeConditionPrice');
    precioXmlSunat($xml, 'cbc:PriceAmount', $gratis ? $precioUnitario : ($linea['cantidad'] > 0 ? ($linea['valor'] + $linea['igv']) / $linea['cantidad'] : 0), $moneda);
    textoXmlSunat($xml, 'cbc:PriceTypeCode', $gratis ? '02' : '01', [
        'listName' => 'Tipo de Precio',
        'listAgencyName' => 'PE:SUNAT',
        'listURI' => 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo16',
    ]);
    $xml->endElement();
    $xml->endElement();
    $xml->startElement('cac:TaxTotal');
    montoXmlSunat($xml, 'cbc:TaxAmount', $igv, $moneda);
    subtotalImpuestoXmlSunat($xml, $base, $igv, $tasaLinea, '', $afectacion, $codigo, $nombre, $tipo, $moneda, true);
    $xml->endElement();
    $xml->startElement('cac:Item');
    textoXmlSunat($xml, 'cbc:Description', $linea['descripcion']);
    if ($linea['codigo'] !== '') {
        $xml->startElement('cac:SellersItemIdentification');
        textoXmlSunat($xml, 'cbc:ID', $linea['codigo']);
        $xml->endElement();
    }
    $xml->endElement();
    $xml->startElement('cac:Price');
    precioXmlSunat($xml, 'cbc:PriceAmount', $gratis ? 0 : $valorUnitario, $moneda);
    $xml->endElement();
    $xml->endElement();
}

function precioXmlSunat(XMLWriter $xml, string $nombre, float $valor, string $moneda): void
{
    $texto = number_format($valor, 10, '.', '');
    $texto = rtrim(rtrim($texto, '0'), '.');
    if ($texto === '' || $texto === '-0') {
        $texto = '0.00';
    } elseif (!str_contains($texto, '.')) {
        $texto .= '.00';
    } elseif (strlen(explode('.', $texto)[1]) < 2) {
        $texto = number_format((float) $texto, 2, '.', '');
    }
    textoXmlSunat($xml, $nombre, $texto, ['currencyID' => $moneda]);
}

function cantidadXmlSunat(float $valor): string
{
    $texto = number_format($valor, 10, '.', '');
    $texto = rtrim(rtrim($texto, '0'), '.');

    return $texto === '' || $texto === '-0' ? '0' : $texto;
}
