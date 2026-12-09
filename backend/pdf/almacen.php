<?php

function nombreDePdfDeAlmacen(array $documento): string
{
    $nombre = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($documento['titulo'] ?? 'almacen')) ?? '';
    $nombre = trim($nombre, '_');
    if ($nombre === '') {
        $nombre = 'almacen';
    }
    $numero = trim((string) ($documento['serie'] ?? '') . '-' . (int) ($documento['numero'] ?? 0), '-');

    return substr($nombre . ($numero !== '' ? '_' . $numero : ''), 0, 40) . '.pdf';
}

function pdfDeAlmacen(array $documento): string
{
    $ancho = 595.28;
    $alto = 841.89;
    $margen = 28.0;
    $altoFila = 13.0;
    $columnas = [
        ['Codigo', 72, false],
        ['Descripcion', 203, false],
        ['Unidad', 48, false],
        ['Cantidad', 78, true],
        ['Precio', 78, true],
        ['Importe', 88, true],
    ];
    $paginas = [];
    $comandos = '';
    $y = 0.0;
    $numero = 0;
    $lineas = [];
    foreach ($documento['lineas'] ?? [] as $linea) {
        if ((int) ($linea['articulo'] ?? 0) === 0 && trim((string) ($linea['codigo'] ?? '')) === '') {
            continue;
        }
        $cantidad = (float) ($linea['cantidad'] ?? 0);
        $precio = (float) ($linea['precio'] ?? 0);
        $lineas[] = [
            'codigo' => (string) ($linea['codigo'] ?? ''),
            'descripcion' => (string) ($linea['descripcion'] ?? ''),
            'unidad' => (string) ($linea['unidadTexto'] ?? ''),
            'cantidad' => number_format($cantidad, 3, '.', ','),
            'precio' => number_format($precio, 2, '.', ','),
            'importe' => number_format(round($cantidad * $precio, 2), 2, '.', ','),
            'importeNumero' => round($cantidad * $precio, 2),
        ];
    }
    $total = 0.0;
    foreach ($lineas as $linea) {
        $total += $linea['importeNumero'];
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
        $titulo = pdfRecortar((string) ($documento['titulo'] ?? 'Almacen'), 280, 12);
        $comandos .= sprintf(
            "BT /F1 12 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 12,
            pdfEscapar($titulo)
        );
        $identificador = trim((string) ($documento['serie'] ?? '') . '-' . (int) ($documento['numero'] ?? 0), '-');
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
            pdfEscapar('Fecha: ' . (string) ($documento['fecha'] ?? ''))
        );
        $y -= 14;
        $comandos .= sprintf(
            "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 10,
            pdfEscapar('Motivo: ' . pdfRecortar((string) ($documento['motivo'] ?? ''), 500, 9))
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
    if ($y < 48) {
        $cerrar();
        $abrir();
    }
    $textoTotal = 'Total  ' . number_format($total, 2, '.', ',');
    $comandos .= sprintf(
        "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
        $ancho - $margen - (pdfLargo($textoTotal) * 4.5),
        $y - 16,
        pdfEscapar($textoTotal)
    );
    $cerrar();

    return pdfEnsamblar($paginas, $ancho, $alto);
}
