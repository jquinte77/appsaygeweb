<?php

function xmlDeBajaSunat(array $emisor, array $documento, int $orden, string $motivo, string $fechaBaja): array
{
    $ruc = preg_replace('/\D/', '', (string) ($emisor['ruc'] ?? '')) ?? '';
    $razon = trim((string) ($emisor['razon'] ?? ''));
    $tipo = (string) ($documento['tipo'] ?? '');
    $serie = strtoupper(trim((string) ($documento['serie'] ?? '')));
    $numero = ltrim(preg_replace('/\D/', '', (string) ($documento['numero'] ?? '')) ?? '', '0');
    $emision = trim((string) ($documento['fecha'] ?? ''));
    if (!preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc) || $razon === '') {
        return ['ok' => false, 'mensaje' => 'El emisor no esta completo para la comunicacion de baja.'];
    }
    if ($tipo !== '01' && $tipo !== '03') {
        return ['ok' => false, 'mensaje' => 'Solo se puede dar de baja una factura o una boleta.'];
    }
    if (!preg_match('/^[A-Z0-9]{4}$/', $serie) || $numero === '' || strlen($numero) > 8) {
        return ['ok' => false, 'mensaje' => 'La serie o el numero del comprobante no sirven para la baja.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $emision) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaBaja)) {
        return ['ok' => false, 'mensaje' => 'La fecha de la comunicacion de baja no es valida.'];
    }
    if ($orden < 1 || $orden > 999) {
        return ['ok' => false, 'mensaje' => 'El correlativo de la comunicacion de baja no es valido.'];
    }
    $motivo = motivoDeBaja($motivo);
    if ($motivo === '') {
        return ['ok' => false, 'mensaje' => 'Indica el motivo de la baja.'];
    }

    $identificador = 'RA-' . str_replace('-', '', $fechaBaja) . '-' . $orden;
    $nombre = $ruc . '-' . $identificador . '.xml';
    $xml = new XMLWriter();
    $xml->openMemory();
    $xml->startDocument('1.0', 'UTF-8');
    $xml->setIndent(true);
    $xml->setIndentString('  ');
    $xml->startElement('VoidedDocuments');
    $xml->writeAttribute('xmlns', 'urn:sunat:names:specification:ubl:peru:schema:xsd:VoidedDocuments-1');
    $xml->writeAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
    $xml->writeAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
    $xml->writeAttribute('xmlns:ds', 'http://www.w3.org/2000/09/xmldsig#');
    $xml->writeAttribute('xmlns:ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
    $xml->writeAttribute('xmlns:sac', 'urn:sunat:names:specification:ubl:peru:schema:xsd:SunatAggregateComponents-1');
    $xml->startElement('ext:UBLExtensions');
    $xml->startElement('ext:UBLExtension');
    $xml->startElement('ext:ExtensionContent');
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
    textoXmlSunat($xml, 'cbc:UBLVersionID', '2.0');
    textoXmlSunat($xml, 'cbc:CustomizationID', '1.0');
    textoXmlSunat($xml, 'cbc:ID', $identificador);
    textoXmlSunat($xml, 'cbc:ReferenceDate', $emision);
    textoXmlSunat($xml, 'cbc:IssueDate', $fechaBaja);
    firmaXmlSunat($xml, ['ruc' => $ruc, 'razon' => $razon]);
    $xml->startElement('cac:AccountingSupplierParty');
    textoXmlSunat($xml, 'cbc:CustomerAssignedAccountID', $ruc);
    textoXmlSunat($xml, 'cbc:AdditionalAccountID', '6');
    $xml->startElement('cac:Party');
    $xml->startElement('cac:PartyLegalEntity');
    textoXmlSunat($xml, 'cbc:RegistrationName', $razon);
    $xml->endElement();
    $xml->endElement();
    $xml->endElement();
    $xml->startElement('sac:VoidedDocumentsLine');
    textoXmlSunat($xml, 'cbc:LineID', '1');
    textoXmlSunat($xml, 'cbc:DocumentTypeCode', $tipo);
    textoXmlSunat($xml, 'sac:DocumentSerialID', $serie);
    textoXmlSunat($xml, 'sac:DocumentNumberID', $numero);
    textoXmlSunat($xml, 'sac:VoidReasonDescription', $motivo);
    $xml->endElement();
    $xml->endElement();
    $xml->endDocument();

    return [
        'ok' => true,
        'nombre' => $nombre,
        'identificador' => $identificador,
        'motivo' => $motivo,
        'xml' => $xml->outputMemory(),
    ];
}

function motivoDeBaja(string $motivo): string
{
    $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? '');
    $motivo = preg_replace('/[^\p{L}\p{N} .,:-]+/u', '', $motivo) ?? '';
    if (function_exists('mb_substr')) {
        $motivo = mb_substr($motivo, 0, 50);
    } else {
        $motivo = substr($motivo, 0, 50);
    }

    return trim($motivo);
}
