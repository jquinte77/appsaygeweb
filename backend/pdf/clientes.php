<?php

function pdfPintarEmpresa(string &$comandos, float &$y, float $ancho, float $alto, float $margen, string $razon, string $ruc, string $sede): void
{
    $y = $alto - $margen;
    $razon = pdfRecortar($razon, 360, 10);
    $sede = pdfRecortar($sede, 280, 10);
    $ruc = trim($ruc);
    $comandos .= sprintf(
        "BT /F1 10 Tf %.2F %.2F Td (%s) Tj ET\n",
        $margen,
        $y - 10,
        pdfEscapar($razon)
    );
    if ($sede !== '') {
        $comandos .= sprintf(
            "BT /F1 10 Tf %.2F %.2F Td (%s) Tj ET\n",
            $ancho - $margen - (pdfLargo($sede) * 5),
            $y - 10,
            pdfEscapar($sede)
        );
    }
    $comandos .= sprintf(
        "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
        $margen,
        $y - 22,
        pdfEscapar($ruc === '' ? '' : 'RUC ' . $ruc)
    );
    $y -= 34;
}

function pdfDeClientes(array $filas, string $encabezado = 'Personas', array $empresa = []): string
{
    $ancho = 841.89;
    $alto = 595.28;
    $margen = 28.0;
    $altoFila = 13.0;
    $columnas = [
        ['Codigo', 48],
        ['Documento', 78],
        ['Nombre', 250],
        ['Telefono', 110],
        ['Correo', 230],
        ['Estado', 50],
    ];
    $paginas = [];
    $comandos = '';
    $y = 0.0;
    $numero = 0;

    $cerrar = static function () use (&$paginas, &$comandos, &$numero, $ancho, $alto, $margen): void {
        if ($comandos === '') {
            return;
        }
        $comandos .= sprintf(
            "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
            $ancho - $margen - 70,
            16,
            pdfEscapar('Pagina ' . $numero)
        );
        $paginas[] = $comandos;
        $comandos = '';
    };

    $abrir = static function () use (&$comandos, &$y, &$numero, $ancho, $alto, $margen, $columnas, $filas, $encabezado, $empresa): void {
        $numero++;
        pdfPintarEmpresa(
            $comandos,
            $y,
            $ancho,
            $alto,
            $margen,
            (string) ($empresa['razon'] ?? ''),
            (string) ($empresa['ruc'] ?? ''),
            (string) ($empresa['sede'] ?? '')
        );
        $comandos .= sprintf(
            "BT /F1 12 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 10,
            pdfEscapar($encabezado)
        );
        $comandos .= sprintf(
            "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen + 280,
            $y - 8,
            pdfEscapar(count($filas) . ' registros')
        );
        $y -= 24;
        $comandos .= "0 0 0 RG\n0 0 0 rg\n";
        $x = $margen;
        foreach ($columnas as [$titulo, $columna]) {
            $comandos .= sprintf(
                "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
                $x + 2,
                $y - 10,
                pdfEscapar($titulo)
            );
            $x += $columna;
        }
        $comandos .= sprintf(
            "%.2F %.2F m %.2F %.2F l S\n",
            $margen,
            $y - 13,
            $ancho - $margen,
            $y - 13
        );
        $y -= 18;
    };

    $abrir();
    if ($filas === []) {
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 12,
            pdfEscapar('Ninguna persona coincide con los filtros.')
        );
    }

    foreach ($filas as $fila) {
        if ($y - $altoFila < $margen + 18) {
            $cerrar();
            $abrir();
        }
        $activo = $fila['bActivo'] === true || $fila['bActivo'] === 1 || $fila['bActivo'] === '1';
        $valores = [
            (string) (int) $fila['iCodPer'],
            trim((string) ($fila['vDocIDE'] ?? '')),
            nombreDePersona($fila),
            trim((string) ($fila['vTelfns'] ?? '')),
            trim((string) ($fila['vEmail'] ?? '')),
            $activo ? 'Activo' : 'Inactivo',
        ];
        $x = $margen;
        foreach ($valores as $indice => $valor) {
            $comandos .= sprintf(
                "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
                $x + 2,
                $y - 10,
                pdfEscapar(pdfRecortar($valor, $columnas[$indice][1] - 6, 8))
            );
            $x += $columnas[$indice][1];
        }
        $y -= $altoFila;
    }
    $cerrar();

    return pdfEnsamblar($paginas, $ancho, $alto);
}

function pdfRecortar(string $texto, float $ancho, float $tamano): string
{
    $maximo = max(1, (int) floor($ancho / ($tamano * 0.5)));

    return function_exists('mb_substr') ? mb_substr($texto, 0, $maximo) : substr($texto, 0, $maximo);
}

function pdfEscapar(string $texto): string
{
    $texto = str_replace(["\r", "\n", "\t"], ' ', $texto);
    if (function_exists('mb_convert_encoding')) {
        $convertido = mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
        if (is_string($convertido)) {
            $texto = $convertido;
        }
    }
    $texto = preg_replace('/[^\x09\x0A\x0D\x20-\xFF]/', '?', $texto) ?? $texto;

    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
}

function pdfEnsamblar(array $paginas, float $ancho, float $alto, array $imagenes = []): string
{
    $objetos = [];
    $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

    $xobjetos = '';
    $numero = 5;
    foreach ($imagenes as $imagen) {
        $nombre = preg_replace('/[^A-Za-z0-9]/', '', (string) ($imagen['nombre'] ?? '')) ?? '';
        $datos = (string) ($imagen['datos'] ?? '');
        if ($nombre === '' || $datos === '') {
            continue;
        }
        $filtro = preg_replace('/[^A-Za-z0-9]/', '', (string) ($imagen['filtro'] ?? '')) ?? '';
        $espacio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($imagen['espacio'] ?? 'DeviceRGB')) ?? 'DeviceRGB';
        $xobjetos .= '/' . $nombre . ' ' . $numero . ' 0 R ';
        $objetos[$numero] = '<< /Type /XObject /Subtype /Image /Width ' . (int) $imagen['ancho']
            . ' /Height ' . (int) $imagen['alto']
            . ' /ColorSpace /' . $espacio
            . ' /BitsPerComponent ' . (int) ($imagen['bits'] ?? 8)
            . ($filtro !== '' ? ' /Filter /' . $filtro : '')
            . ' /Length ' . strlen($datos) . " >>\nstream\n" . $datos . "\nendstream";
        $numero++;
    }
    $recursos = '/Resources << /Font << /F1 3 0 R /F2 4 0 R >>'
        . ($xobjetos !== '' ? ' /XObject << ' . $xobjetos . '>>' : '')
        . ' >>';

    $kids = [];
    foreach ($paginas as $contenido) {
        $pagina = $numero;
        $flujo = $numero + 1;
        $kids[] = $pagina . ' 0 R';
        $objetos[$pagina] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
            . sprintf('%.2F %.2F', $ancho, $alto)
            . "] /Contents {$flujo} 0 R {$recursos} >>";
        $objetos[$flujo] = '<< /Length ' . strlen($contenido) . " >>\nstream\n" . $contenido . "endstream";
        $numero += 2;
    }
    $objetos[2] = '<< /Type /Pages /Count ' . count($paginas) . ' /Kids [' . implode(' ', $kids) . '] >>';

    $pdf = "%PDF-1.4\n";
    $posiciones = [];
    $maximo = max(array_keys($objetos));
    for ($indice = 1; $indice <= $maximo; $indice++) {
        $posiciones[$indice] = strlen($pdf);
        $pdf .= $indice . " 0 obj\n" . $objetos[$indice] . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . ($maximo + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($indice = 1; $indice <= $maximo; $indice++) {
        $pdf .= sprintf("%010d 00000 n \n", $posiciones[$indice]);
    }
    $pdf .= "trailer\n<< /Size " . ($maximo + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

    return $pdf;
}
