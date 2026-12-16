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

function pdfTexto(string &$comandos, string $fuente, float $tamano, float $x, float $y, string $texto): void
{
    if ($texto === '') {
        return;
    }
    $comandos .= sprintf(
        "BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
        $fuente,
        $tamano,
        $x,
        $y,
        pdfEscapar($texto)
    );
}

function pdfAnchoTexto(string $texto, float $tamano): float
{
    return pdfLargo($texto) * $tamano * 0.5;
}

function pdfPartirTexto(string $texto, float $ancho, float $tamano, int $maximo = 3): array
{
    $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    if ($texto === '') {
        return [];
    }
    $limite = max(1, (int) floor($ancho / ($tamano * 0.5)));
    $palabras = explode(' ', $texto);
    $lineas = [];
    $actual = '';
    foreach ($palabras as $palabra) {
        while (pdfLargo($palabra) > $limite) {
            if ($actual !== '') {
                $lineas[] = $actual;
                $actual = '';
            }
            $lineas[] = function_exists('mb_substr') ? mb_substr($palabra, 0, $limite) : substr($palabra, 0, $limite);
            $palabra = function_exists('mb_substr') ? mb_substr($palabra, $limite) : substr($palabra, $limite);
        }
        $propuesta = $actual === '' ? $palabra : $actual . ' ' . $palabra;
        if (pdfLargo($propuesta) <= $limite) {
            $actual = $propuesta;
            continue;
        }
        if ($actual !== '') {
            $lineas[] = $actual;
        }
        $actual = $palabra;
    }
    if ($actual !== '') {
        $lineas[] = $actual;
    }
    if (count($lineas) <= $maximo) {
        return $lineas;
    }
    $recortadas = array_slice($lineas, 0, $maximo);
    $ultima = $recortadas[$maximo - 1];
    $recorte = max(1, $limite - 3);
    $recortadas[$maximo - 1] = (function_exists('mb_substr') ? mb_substr($ultima, 0, $recorte) : substr($ultima, 0, $recorte)) . '...';

    return $recortadas;
}

function pdfImagen(string &$comandos, string $nombre, float $x, float $y, float $ancho, float $alto): void
{
    $comandos .= sprintf("q\n%.2F 0 0 %.2F %.2F %.2F cm\n/%s Do\nQ\n", $ancho, $alto, $x, $y, $nombre);
}

function tituloImpresoDeVenta(string $tipo, string $menu): string
{
    if ($tipo === '01') {
        return 'FACTURA ELECTRONICA';
    }
    if ($tipo === '03') {
        return 'BOLETA DE VENTA ELECTRONICA';
    }
    $menu = preg_replace('/^\d+\.\s*/', '', $menu) ?? $menu;

    return strtoupper(trim($menu)) !== '' ? strtoupper(trim($menu)) : 'DOCUMENTO';
}

function textoQrDeVenta(array $documento): string
{
    $tipo = (string) ($documento['tipoSunat'] ?? '');
    if ($tipo !== '01' && $tipo !== '03') {
        return '';
    }
    $ruc = preg_replace('/\D/', '', (string) ($documento['ruc'] ?? '')) ?? '';
    $serie = strtoupper(trim((string) ($documento['vSerie'] ?? '')));
    $numero = ltrim(preg_replace('/\D/', '', (string) ($documento['vNumDoc'] ?? '')) ?? '', '0');
    $documentoCliente = preg_replace('/\s+/', '', (string) ($documento['docCliente'] ?? '')) ?? '';
    if (preg_match('/^\d{11}$/', $documentoCliente)) {
        $tipoCliente = '6';
    } elseif (preg_match('/^\d{8}$/', $documentoCliente)) {
        $tipoCliente = '1';
    } elseif ($documentoCliente !== '') {
        $interno = (int) ($documento['tipoDocCliente'] ?? 0);
        $tipoCliente = (string) ($interno > 0 ? $interno : 0);
    } else {
        $tipoCliente = '0';
        $documentoCliente = '0';
    }
    if ($numero === '') {
        $numero = '0';
    }

    return $ruc . '|' . $tipo . '|' . $serie . '|' . $numero . '|'
        . number_format((float) ($documento['nValIGV'] ?? 0), 2, '.', '') . '|'
        . number_format((float) ($documento['nTotal'] ?? 0), 2, '.', '') . '|'
        . (string) ($documento['fechaTexto'] ?? '') . '|'
        . $tipoCliente . '|' . $documentoCliente . '|'
        . trim((string) ($documento['hash'] ?? ''));
}

function monedaImpresa(string $abreviatura, string $nombre): string
{
    $abreviatura = strtoupper($abreviatura);
    $nombre = strtoupper($nombre);
    if (str_contains($abreviatura, 'US') || str_contains($nombre, 'DOLAR')) {
        return 'DOLARES';
    }
    if (str_contains($abreviatura, 'EUR') || str_contains($nombre, 'EURO')) {
        return 'EUROS';
    }

    return $nombre !== '' ? $nombre : 'SOLES';
}

function textoDeMontoEnLetras(float $monto, string $moneda): string
{
    $monto = round(max(0, $monto), 2);
    $entero = (int) floor($monto + 0.00001);
    $centavos = (int) round(($monto - $entero) * 100);
    if ($centavos === 100) {
        $entero++;
        $centavos = 0;
    }
    $letras = $entero === 0 ? 'CERO' : enteroEnLetras($entero);

    return 'SON: ' . $letras . ' Y ' . sprintf('%02d', $centavos) . '/100 ' . $moneda;
}

function enteroEnLetras(int $numero): string
{
    if ($numero >= 1000000) {
        $millones = intdiv($numero, 1000000);
        $resto = $numero % 1000000;
        $texto = $millones === 1 ? 'UN MILLON' : enteroEnLetras($millones) . ' MILLONES';

        return $resto === 0 ? $texto : $texto . ' ' . enteroEnLetras($resto);
    }
    if ($numero >= 1000) {
        $miles = intdiv($numero, 1000);
        $resto = $numero % 1000;
        $texto = $miles === 1 ? 'MIL' : grupoEnLetras($miles, true) . ' MIL';

        return $resto === 0 ? $texto : $texto . ' ' . grupoEnLetras($resto, false);
    }

    return grupoEnLetras($numero, false);
}

function grupoEnLetras(int $numero, bool $miles): string
{
    if ($numero === 0) {
        return '';
    }
    if ($numero === 100) {
        return 'CIEN';
    }
    $centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
    $especiales = [
        1 => 'UNO', 2 => 'DOS', 3 => 'TRES', 4 => 'CUATRO', 5 => 'CINCO', 6 => 'SEIS', 7 => 'SIETE', 8 => 'OCHO', 9 => 'NUEVE',
        10 => 'DIEZ', 11 => 'ONCE', 12 => 'DOCE', 13 => 'TRECE', 14 => 'CATORCE', 15 => 'QUINCE', 16 => 'DIECISEIS',
        17 => 'DIECISIETE', 18 => 'DIECIOCHO', 19 => 'DIECINUEVE', 20 => 'VEINTE', 21 => 'VEINTIUNO', 22 => 'VEINTIDOS',
        23 => 'VEINTITRES', 24 => 'VEINTICUATRO', 25 => 'VEINTICINCO', 26 => 'VEINTISEIS', 27 => 'VEINTISIETE',
        28 => 'VEINTIOCHO', 29 => 'VEINTINUEVE',
    ];
    $decenas = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $texto = $centenas[intdiv($numero, 100)];
    $resto = $numero % 100;
    if ($resto > 0) {
        if (isset($especiales[$resto])) {
            $unidades = $especiales[$resto];
        } else {
            $unidades = $decenas[intdiv($resto, 10)];
            if ($resto % 10 > 0) {
                $unidades .= ' Y ' . $especiales[$resto % 10];
            }
        }
        $texto = trim($texto . ' ' . $unidades);
    }
    if ($miles && str_ends_with($texto, 'UNO')) {
        $texto = substr($texto, 0, -1);
    }

    return $texto;
}

function pdfDeVenta(array $documento): string
{
    $ancho = 595.28;
    $alto = 841.89;
    $margen = 32.0;
    $util = $ancho - ($margen * 2);
    $columnas = [
        ['Item', 26.0, false],
        ['Codigo', 62.0, false],
        ['Descripcion', 0.0, false],
        ['Und.', 38.0, false],
        ['Cantidad', 56.0, true],
        ['P. unitario', 66.0, true],
        ['Importe', 68.0, true],
    ];
    $columnas[2][1] = $util - 26 - 62 - 38 - 56 - 66 - 68;
    $tipo = (string) ($documento['tipoSunat'] ?? '');
    $electronico = $tipo === '01' || $tipo === '03';
    $titulo = tituloImpresoDeVenta($tipo, (string) ($documento['titulo'] ?? ''));
    $numero = (string) ($documento['numeroTexto'] ?? '');
    $imagenes = [];
    $tieneLogo = (string) ($documento['logo'] ?? '') !== '' && (int) ($documento['logoAncho'] ?? 0) > 0 && (int) ($documento['logoAlto'] ?? 0) > 0;
    if ($tieneLogo) {
        $imagenes[] = [
            'nombre' => 'ImLogo',
            'ancho' => (int) $documento['logoAncho'],
            'alto' => (int) $documento['logoAlto'],
            'espacio' => 'DeviceRGB',
            'bits' => 8,
            'filtro' => 'DCTDecode',
            'datos' => (string) $documento['logo'],
        ];
    }
    $qrTexto = textoQrDeVenta($documento);
    $tieneQr = false;
    if ($qrTexto !== '') {
        $qr = imagenDeQr($qrTexto);
        if ($qr['datos'] !== '') {
            $tieneQr = true;
            $imagenes[] = [
                'nombre' => 'ImQr',
                'ancho' => $qr['ancho'],
                'alto' => $qr['alto'],
                'espacio' => 'DeviceGray',
                'bits' => 1,
                'filtro' => '',
                'datos' => $qr['datos'],
            ];
        }
    }

    $paginas = [];
    $comandos = '';
    $y = 0.0;
    $numeroPagina = 0;

    $cerrar = static function () use (&$paginas, &$comandos, &$numeroPagina, $ancho, $margen): void {
        if ($comandos === '') {
            return;
        }
        pdfTexto($comandos, 'F1', 8, $ancho - $margen - 70, 18, 'Pagina ' . $numeroPagina);
        $paginas[] = $comandos;
        $comandos = '';
    };

    $encabezadoTabla = static function () use (&$comandos, &$y, $margen, $util, $columnas): void {
        $comandos .= "0.93 0.94 0.96 rg\n";
        $comandos .= sprintf("%.2F %.2F %.2F %.2F re f\n", $margen, $y - 16, $util, 16);
        $comandos .= "0.10 0.27 0.48 RG\n0.8 w\n";
        $comandos .= sprintf("%.2F %.2F %.2F %.2F re S\n", $margen, $y - 16, $util, 16);
        $comandos .= "0 0 0 RG\n0 0 0 rg\n0.6 w\n";
        $x = $margen;
        foreach ($columnas as [$tituloColumna, $columna, $derecha]) {
            $texto = pdfRecortar($tituloColumna, $columna - 6, 8);
            $desplazamiento = $derecha ? $columna - 4 - pdfAnchoTexto($texto, 8) : 3;
            pdfTexto($comandos, 'F2', 8, $x + $desplazamiento, $y - 11, $texto);
            $x += $columna;
        }
        $y -= 16;
    };

    $abrir = static function (bool $completo) use (
        &$comandos,
        &$y,
        &$numeroPagina,
        $ancho,
        $alto,
        $margen,
        $util,
        $documento,
        $titulo,
        $numero,
        $tieneLogo,
        $encabezadoTabla
    ): void {
        $numeroPagina++;
        $y = $alto - $margen;
        if (!$completo) {
            pdfTexto($comandos, 'F2', 9, $margen, $y - 10, pdfRecortar((string) ($documento['razon'] ?? ''), 320, 9));
            pdfTexto($comandos, 'F2', 9, $ancho - $margen - pdfAnchoTexto($numero, 9), $y - 10, $numero);
            $y -= 22;
            $encabezadoTabla();
            return;
        }

        $cajaAncho = 188.0;
        $cajaAlto = 78.0;
        $cajaX = $ancho - $margen - $cajaAncho;
        $cajaY = $y - $cajaAlto;
        $comandos .= "0.10 0.27 0.48 RG\n1.3 w\n";
        $comandos .= sprintf("%.2F %.2F %.2F %.2F re S\n", $cajaX, $cajaY, $cajaAncho, $cajaAlto);
        $comandos .= "0 0 0 RG\n0.6 w\n";
        $ruc = trim((string) ($documento['ruc'] ?? ''));
        $lineaRuc = $ruc === '' ? 'RUC' : 'RUC ' . $ruc;
        pdfTexto($comandos, 'F2', 11, $cajaX + (($cajaAncho - pdfAnchoTexto($lineaRuc, 11)) / 2), $cajaY + 56, $lineaRuc);
        foreach (pdfPartirTexto($titulo, $cajaAncho - 12, 9, 2) as $indice => $linea) {
            pdfTexto($comandos, 'F2', 9, $cajaX + (($cajaAncho - pdfAnchoTexto($linea, 9)) / 2), $cajaY + 40 - ($indice * 12), $linea);
        }
        pdfTexto($comandos, 'F2', 12, $cajaX + (($cajaAncho - pdfAnchoTexto($numero, 12)) / 2), $cajaY + 12, $numero);

        $textoX = $margen;
        if ($tieneLogo) {
            $cajaLogoAncho = 92.0;
            $cajaLogoAlto = 70.0;
            $escala = min($cajaLogoAncho / (int) $documento['logoAncho'], $cajaLogoAlto / (int) $documento['logoAlto']);
            $logoAncho = (int) $documento['logoAncho'] * $escala;
            $logoAlto = (int) $documento['logoAlto'] * $escala;
            pdfImagen($comandos, 'ImLogo', $margen, $cajaY + (($cajaAlto - $logoAlto) / 2), $logoAncho, $logoAlto);
            $textoX = $margen + $cajaLogoAncho + 8;
        }
        $textoAncho = $cajaX - $textoX - 10;
        $cursor = $y - 12;
        $razon = trim((string) ($documento['razon'] ?? ''));
        foreach (pdfPartirTexto($razon, $textoAncho, 11, 2) as $linea) {
            pdfTexto($comandos, 'F2', 11, $textoX, $cursor, $linea);
            $cursor -= 13;
        }
        $comercial = trim((string) ($documento['comercial'] ?? ''));
        if ($comercial !== '' && strcasecmp($comercial, $razon) !== 0) {
            pdfTexto($comandos, 'F1', 9, $textoX, $cursor, pdfRecortar($comercial, $textoAncho, 9));
            $cursor -= 12;
        }
        $direccion = trim((string) ($documento['direccion'] ?? ''));
        foreach (pdfPartirTexto($direccion, $textoAncho, 8, 2) as $linea) {
            pdfTexto($comandos, 'F1', 8, $textoX, $cursor, $linea);
            $cursor -= 10;
        }
        $lugar = array_filter([
            trim((string) ($documento['distrito'] ?? '')),
            trim((string) ($documento['provincia'] ?? '')),
            trim((string) ($documento['departamento'] ?? '')),
        ], static fn (string $parte): bool => $parte !== '');
        if ($lugar !== []) {
            pdfTexto($comandos, 'F1', 8, $textoX, $cursor, pdfRecortar(implode(' - ', $lugar), $textoAncho, 8));
        }

        $y = $cajaY - 10;
        $fichaAlto = 62.0;
        $comandos .= "0.75 0.78 0.82 RG\n0.8 w\n";
        $comandos .= sprintf("%.2F %.2F %.2F %.2F re S\n", $margen, $y - $fichaAlto, $util, $fichaAlto);
        $comandos .= "0 0 0 RG\n";
        $documentoCliente = trim((string) ($documento['docCliente'] ?? ''));
        $etiquetaDocumento = 'Documento';
        $limpio = preg_replace('/\s+/', '', $documentoCliente) ?? '';
        if (preg_match('/^\d{11}$/', $limpio)) {
            $etiquetaDocumento = 'RUC';
        } elseif (preg_match('/^\d{8}$/', $limpio)) {
            $etiquetaDocumento = 'DNI';
        }
        $direccionCliente = trim((string) ($documento['vDirecc'] ?? ''));
        $izquierda = [
            ['Cliente: ' . (string) ($documento['vClient'] ?? ''), 1],
            [$etiquetaDocumento . ': ' . ($documentoCliente !== '' ? $documentoCliente : '-'), 1],
            ['Direccion: ' . ($direccionCliente !== '' ? $direccionCliente : '-'), 2],
        ];
        $base = $y - 14;
        foreach ($izquierda as [$linea, $maximoLineas]) {
            foreach (pdfPartirTexto($linea, ($util / 2) + 20, 8, $maximoLineas) as $parte) {
                pdfTexto($comandos, 'F1', 8, $margen + 8, $base, $parte);
                $base -= 11;
            }
        }
        $derechaX = $margen + ($util / 2) + 16;
        $moneda = monedaImpresa((string) ($documento['monedaAbrev'] ?? ''), (string) ($documento['moneda'] ?? ''));
        $forma = !empty($documento['credito']) ? 'Credito' : 'Contado';
        $derecha = [
            'Fecha de emision: ' . (string) ($documento['fechaTexto'] ?? ''),
            'Moneda: ' . $moneda,
            'Forma de pago: ' . $forma,
            'Estado: ' . (string) ($documento['estado'] ?? ''),
        ];
        $base = $y - 14;
        foreach ($derecha as $linea) {
            pdfTexto($comandos, 'F1', 8, $derechaX, $base, pdfRecortar($linea, ($util / 2) - 28, 8));
            $base -= 12;
        }
        $y -= $fichaAlto + 12;
        $encabezadoTabla();
    };

    $abrir(true);
    $valores = ['item', 'codigo', 'descripcion', 'unidad', 'cantidad', 'precio', 'importe'];
    $filas = [];
    $indice = 0;
    foreach ($documento['lineas'] ?? [] as $linea) {
        $indice++;
        $descripcion = trim((string) ($linea['descripcion'] ?? ''));
        if (!empty($linea['gratis'])) {
            $descripcion = trim($descripcion . ' GRATIS');
        }
        $filas[] = [
            'item' => (string) $indice,
            'codigo' => (string) ($linea['codigo'] ?? ''),
            'descripcion' => $descripcion,
            'unidad' => (string) ($linea['unidad'] ?? ''),
            'cantidad' => number_format((float) ($linea['cantidad'] ?? 0), 2, '.', ','),
            'precio' => number_format((float) ($linea['precio'] ?? 0), 2, '.', ','),
            'importe' => number_format(!empty($linea['gratis']) ? 0 : (float) ($linea['importe'] ?? 0), 2, '.', ','),
        ];
    }
    foreach ($filas as $fila) {
        $descripcion = pdfPartirTexto((string) $fila['descripcion'], $columnas[2][1] - 6, 8, 2);
        if ($descripcion === []) {
            $descripcion = [''];
        }
        $altoFila = max(16.0, (count($descripcion) * 10) + 6);
        if ($y - $altoFila < 48) {
            $cerrar();
            $abrir(false);
        }
        $x = $margen;
        foreach ($valores as $posicion => $campo) {
            if ($campo === 'descripcion') {
                $cursor = $y - 11;
                foreach ($descripcion as $parte) {
                    pdfTexto($comandos, 'F1', 8, $x + 3, $cursor, $parte);
                    $cursor -= 10;
                }
            } else {
                $texto = pdfRecortar((string) $fila[$campo], $columnas[$posicion][1] - 6, 8);
                $desplazamiento = $columnas[$posicion][2]
                    ? $columnas[$posicion][1] - 4 - pdfAnchoTexto($texto, 8)
                    : 3;
                pdfTexto($comandos, 'F1', 8, $x + $desplazamiento, $y - 11, $texto);
            }
            $x += $columnas[$posicion][1];
        }
        $y -= $altoFila;
        $comandos .= "0.82 0.84 0.86 RG\n";
        $comandos .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $margen, $y, $margen + $util, $y);
        $comandos .= "0 0 0 RG\n";
    }

    $totales = [];
    if ((float) ($documento['nGravado'] ?? 0) > 0.004 || ((float) ($documento['nExoner'] ?? 0) <= 0.004 && (float) ($documento['nInafec'] ?? 0) <= 0.004)) {
        $totales[] = ['Op. gravada', number_format((float) ($documento['nGravado'] ?? 0), 2, '.', ',')];
    }
    if ((float) ($documento['nExoner'] ?? 0) > 0.004) {
        $totales[] = ['Op. exonerada', number_format((float) $documento['nExoner'], 2, '.', ',')];
    }
    if ((float) ($documento['nInafec'] ?? 0) > 0.004) {
        $totales[] = ['Op. inafecta', number_format((float) $documento['nInafec'], 2, '.', ',')];
    }
    if ((float) ($documento['nDscTot'] ?? 0) > 0.004) {
        $totales[] = ['Descuento', number_format((float) $documento['nDscTot'], 2, '.', ',')];
    }
    $totales[] = ['IGV ' . textoDePorcentajeIgv($documento['nPorIGV'] ?? 0), number_format((float) ($documento['nValIGV'] ?? 0), 2, '.', ',')];
    $totales[] = ['Importe total', number_format((float) ($documento['nTotal'] ?? 0), 2, '.', ',')];
    $monedaNombre = monedaImpresa((string) ($documento['monedaAbrev'] ?? ''), (string) ($documento['moneda'] ?? ''));
    $letras = pdfPartirTexto(textoDeMontoEnLetras((float) ($documento['nTotal'] ?? 0), $monedaNombre), $util - 150, 8, 2);
    $altoPie = 16 + (count($letras) * 11) + (count($totales) * 14) + ($tieneQr ? 92 : 28);
    if ($y - $altoPie < 36) {
        $cerrar();
        $abrir(false);
    }
    $y -= 8;
    $comandos .= "0.94 0.95 0.96 rg\n";
    $comandos .= sprintf("%.2F %.2F %.2F %.2F re f\n", $margen, $y - 8 - (count($letras) * 11), $util - 168, 10 + (count($letras) * 11));
    $comandos .= "0 0 0 rg\n";
    $cursor = $y - 12;
    foreach ($letras as $linea) {
        pdfTexto($comandos, 'F1', 8, $margen + 6, $cursor, $linea);
        $cursor -= 11;
    }
    $derecha = $ancho - $margen;
    $etiquetaX = $derecha - 156;
    foreach ($totales as $indiceTotal => [$etiqueta, $valor]) {
        $fuente = $indiceTotal === count($totales) - 1 ? 'F2' : 'F1';
        pdfTexto($comandos, $fuente, 9, $etiquetaX, $y - 14, $etiqueta);
        pdfTexto($comandos, $fuente, 9, $derecha - pdfAnchoTexto($valor, 9), $y - 14, $valor);
        $y -= 14;
    }
    $y = min($y, $cursor) - 16;
    if ($tieneQr) {
        pdfImagen($comandos, 'ImQr', $margen, $y - 78, 78, 78);
        $notaX = $margen + 88;
        $nota = [
            'Representacion impresa de la ' . $titulo,
            'Hash: ' . (trim((string) ($documento['hash'] ?? '')) !== '' ? trim((string) $documento['hash']) : 'pendiente de envio a SUNAT'),
            'Consulte el comprobante en www.sunat.gob.pe',
        ];
        $cursor = $y - 18;
        foreach ($nota as $linea) {
            foreach (pdfPartirTexto($linea, $util - 96, 8, 2) as $parte) {
                pdfTexto($comandos, 'F1', 8, $notaX, $cursor, $parte);
                $cursor -= 11;
            }
        }
        $y -= 86;
    }
    pdfTexto($comandos, 'F1', 7, $margen, max(28, $y), 'Precios incluyen IGV.');
    $cerrar();

    return pdfEnsamblar($paginas, $ancho, $alto, $imagenes);
}
