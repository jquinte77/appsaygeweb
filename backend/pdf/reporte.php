<?php

function nombreDePdfDeReporte(string $nombre): string
{
    $limpio = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nombre) ?? '';
    $limpio = trim($limpio, '_');
    if ($limpio === '') {
        $limpio = 'reporte';
    }

    return substr($limpio, 0, 40) . '.pdf';
}

function pdfDeReporte(array $reporte): string
{
    $ancho = 841.89;
    $alto = 595.28;
    $margen = 24.0;
    $util = $ancho - ($margen * 2);
    $altoFila = 12.0;
    $columnas = $reporte['columnas'] ?? [];
    $filas = $reporte['filas'] ?? [];
    $bandas = bandasDeReporte($columnas, $filas, $util);
    $paginas = [];
    $comandos = '';
    $y = 0.0;
    $numero = 0;

    $cerrar = static function () use (&$paginas, &$comandos, &$numero, $ancho, $margen): void {
        if ($comandos === '') {
            return;
        }
        $comandos .= sprintf(
            "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
            $ancho - $margen - 70,
            14,
            pdfEscapar('Pagina ' . $numero)
        );
        $paginas[] = $comandos;
        $comandos = '';
    };

    $abrir = static function (array $grupo, int $banda) use (&$comandos, &$y, &$numero, $ancho, $alto, $margen, $reporte, $bandas): void {
        $numero++;
        pdfPintarEmpresa(
            $comandos,
            $y,
            $ancho,
            $alto,
            $margen,
            (string) ($reporte['razon'] ?? ''),
            (string) ($reporte['ruc'] ?? ''),
            (string) ($reporte['sede'] ?? '')
        );
        $comandos .= sprintf(
            "BT /F1 12 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen,
            $y - 10,
            pdfEscapar(pdfRecortar((string) ($reporte['nombre'] ?? 'Reporte'), 360, 12))
        );
        $detalle = (int) ($reporte['total'] ?? count($reporte['filas'] ?? [])) . ' registros';
        if (count($bandas) > 1) {
            $detalle .= '  |  columnas ' . ($banda + 1) . ' de ' . count($bandas);
        }
        if (!empty($reporte['truncado'])) {
            $detalle .= '  |  primeros ' . (int) $reporte['total'];
        }
        $comandos .= sprintf(
            "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n",
            $margen + 280,
            $y - 8,
            pdfEscapar($detalle)
        );
        $y -= 24;
        if ($grupo === []) {
            return;
        }
        $comandos .= "0 0 0 RG\n0 0 0 rg\n";
        $x = $margen;
        foreach ($grupo as [, $titulo, $columna]) {
            $comandos .= sprintf(
                "BT /F1 7 Tf %.2F %.2F Td (%s) Tj ET\n",
                $x + 2,
                $y - 9,
                pdfEscapar(pdfRecortar($titulo, $columna - 6, 7))
            );
            $x += $columna;
        }
        $comandos .= sprintf(
            "%.2F %.2F m %.2F %.2F l S\n",
            $margen,
            $y - 12,
            $ancho - $margen,
            $y - 12
        );
        $y -= 16;
    };

    foreach ($bandas as $indice => $grupo) {
        $abrir($grupo, $indice);
        if ($filas === []) {
            $comandos .= sprintf(
                "BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n",
                $margen,
                $y - 12,
                pdfEscapar($columnas === [] ? 'El procedimiento no devolvio columnas.' : 'El procedimiento no devolvio registros.')
            );
            $cerrar();
            continue;
        }
        foreach ($filas as $fila) {
            if ($y - $altoFila < $margen + 16) {
                $cerrar();
                $abrir($grupo, $indice);
            }
            $x = $margen;
            foreach ($grupo as [$posicion, , $columna]) {
                $comandos .= sprintf(
                    "BT /F1 7 Tf %.2F %.2F Td (%s) Tj ET\n",
                    $x + 2,
                    $y - 9,
                    pdfEscapar(pdfRecortar((string) ($fila[$posicion] ?? ''), $columna - 6, 7))
                );
                $x += $columna;
            }
            $y -= $altoFila;
        }
        $cerrar();
    }

    return pdfEnsamblar($paginas, $ancho, $alto);
}

function bandasDeReporte(array $columnas, array $filas, float $util): array
{
    if ($columnas === []) {
        return [[]];
    }
    $bandas = [];
    $banda = [];
    $usado = 0.0;
    foreach ($columnas as $indice => $titulo) {
        $caracteres = pdfLargo((string) $titulo);
        foreach ($filas as $fila) {
            $caracteres = max($caracteres, pdfLargo((string) ($fila[$indice] ?? '')));
        }
        $columna = min($util, max(42.0, ($caracteres * 3.5) + 8));
        if ($banda !== [] && $usado + $columna > $util) {
            $bandas[] = $banda;
            $banda = [];
            $usado = 0.0;
        }
        $banda[] = [$indice, (string) $titulo, $columna];
        $usado += $columna;
    }
    if ($banda !== []) {
        $bandas[] = $banda;
    }

    return $bandas === [] ? [[]] : $bandas;
}

function pdfLargo(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto) : strlen($texto);
}
