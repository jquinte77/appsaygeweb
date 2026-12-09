<?php

function nombreDePdfDeVenta(array $documento): string
{
    $nombre = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($documento['titulo'] ?? 'venta')) ?? '';
    $nombre = trim($nombre, '_');
    if ($nombre === '') {
        $nombre = 'venta';
    }
    $numero = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($documento['numeroTexto'] ?? '')) ?? '';
    $numero = trim($numero, '_');

    return substr($nombre . ($numero !== '' ? '_' . $numero : ''), 0, 40) . '.pdf';
}

function textoDePorcentajeIgv(mixed $valor): string
{
    $numero = (float) $valor;
    if ($numero > 0 && $numero <= 1) {
        $numero *= 100;
    }
    $texto = number_format($numero, 2, '.', '');
    $texto = rtrim(rtrim($texto, '0'), '.');

    return ($texto === '' ? '0' : $texto) . '%';
}

function pdfDeVenta(array $documento): string
{
    $ancho = 595.28;
    $alto = 841.89;
    $margen = 28.0;
    $altoFila = 13.0;
    $columnas = [
        ['Codigo', 72, false],
        ['Descripcion', 203, false],
        ['Unidad', 42, false],
        ['Cantidad', 60, true],
        ['Precio', 70, true],
        ['Importe', 72, true],
    ];
    $paginas = [];
    $comandos = '';
    $y = 0.0;
    $numero = 0;
    $lineas = [];
    foreach ($documento['lineas'] ?? [] as $linea) {
        $lineas[] = [
            'codigo' => (string) ($linea['codigo'] ?? ''),
            'descripcion' => (string) ($linea['descripcion'] ?? ''),
            'unidad' => (string) ($linea['unidad'] ?? ''),
            'cantidad' => number_format((float) ($linea['cantidad'] ?? 0), 3, '.', ','),
            'precio' => number_format((float) ($linea['precio'] ?? 0), 2, '.', ','),
            'importe' => number_format((float) ($linea['importe'] ?? 0), 2, '.', ','),
        ];
    }

    $cerrar = static function () use (&$paginas, &$comandos, &$numero, $ancho, $margen): void {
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

    $abrir = static function () use (&$comandos, &$y, &$numero, $ancho, $alto, $margen, $columnas, $documento): void {
        $numero++;
        pdfPintarEmpresa(
            $comandos,
            $y,
            $ancho,
            $alto,
            $margen,
            (string) ($documento['razon'] ?? ''),
            (string) ($documento['ruc'] ?? ''),
            (string) ($documento['sede'] ?? '')
        );
        $titulo = pdfRecortar((string) ($documento['titulo'] ?? 'Venta'), 280, 12);
        $comandos .= sprintf(
            "BT /F1 12 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 12,
            pdfEscapar($titulo)
        );
        $identificador = (string) ($documento['numeroTexto'] ?? '');
        $comandos .= sprintf(
            "BT /F1 12 Tf %.2F %.2F Td (%s) Tj ET\n",
            $ancho - $margen - (pdfLargo($identificador) * 6),
            $y - 12,
            pdfEscapar($identificador)
        );
        $y -= 20;
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 10,
            pdfEscapar('Fecha: ' . (string) ($documento['fechaTexto'] ?? ''))
        );
        $y -= 14;
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 10,
            pdfEscapar('Cliente: ' . pdfRecortar((string) ($documento['vClient'] ?? ''), 500, 9))
        );
        $y -= 22;
        $comandos .= "0 0 0 RG\n0 0 0 rg\n";
        $x = $margen;
        foreach ($columnas as [$tituloColumna, $columna, $derecha]) {
            $texto = pdfRecortar($tituloColumna, $columna - 6, 8);
            $desplazamiento = $derecha ? $columna - 4 - (pdfLargo($texto) * 4) : 2;
            $comandos .= sprintf(
                "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
                $x + $desplazamiento,
                $y - 10,
                pdfEscapar($texto)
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
    $valores = ['codigo', 'descripcion', 'unidad', 'cantidad', 'precio', 'importe'];
    foreach ($lineas as $linea) {
        if ($y < 48) {
            $cerrar();
            $abrir();
        }
        $x = $margen;
        foreach ($valores as $indice => $campo) {
            $texto = pdfRecortar((string) $linea[$campo], $columnas[$indice][1] - 6, 8);
            $desplazamiento = $columnas[$indice][2] ? $columnas[$indice][1] - 4 - (pdfLargo($texto) * 4) : 2;
            $comandos .= sprintf(
                "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
                $x + $desplazamiento,
                $y - 10,
                pdfEscapar($texto)
            );
            $x += $columnas[$indice][1];
        }
        $y -= $altoFila;
    }
    $totales = [
        ['Gravado', number_format((float) ($documento['nGravado'] ?? 0), 2, '.', ',')],
        ['No gravado', number_format((float) ($documento['nInafec'] ?? 0), 2, '.', ',')],
        ['IGV ' . textoDePorcentajeIgv($documento['nPorIGV'] ?? 0), number_format((float) ($documento['nValIGV'] ?? 0), 2, '.', ',')],
        ['Total', number_format((float) ($documento['nTotal'] ?? 0), 2, '.', ',')],
    ];
    if ($y < 36 + (count($totales) * 14)) {
        $cerrar();
        $abrir();
    }
    $comandos .= sprintf(
        "%.2F %.2F m %.2F %.2F l S\n",
        $margen,
        $y + 2,
        $ancho - $margen,
        $y + 2
    );
    $y -= 6;
    $derecha = $ancho - $margen;
    $izquierda = $derecha - 132;
    foreach ($totales as [$etiqueta, $valor]) {
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $izquierda,
            $y - 14,
            pdfEscapar($etiqueta)
        );
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $derecha - (pdfLargo($valor) * 4.5),
            $y - 14,
            pdfEscapar($valor)
        );
        $y -= 14;
    }
    $cerrar();

    return pdfEnsamblar($paginas, $ancho, $alto);
}
