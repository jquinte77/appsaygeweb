<?php

function imagenDeQr(string $texto): array
{
    $matriz = matrizQr($texto);
    if ($matriz === []) {
        return ['ancho' => 0, 'alto' => 0, 'datos' => ''];
    }

    $margen = 4;
    $modulos = count($matriz);
    $lado = $modulos + ($margen * 2);
    $bytes = '';
    for ($fila = 0; $fila < $lado; $fila++) {
        $byte = 0;
        $usados = 0;
        for ($columna = 0; $columna < $lado; $columna++) {
            $dentro = $fila >= $margen && $columna >= $margen
                && $fila < $margen + $modulos && $columna < $margen + $modulos;
            $negro = $dentro && $matriz[$fila - $margen][$columna - $margen] === 1;
            $byte = (($byte << 1) | ($negro ? 0 : 1)) & 0xFF;
            $usados++;
            if ($usados === 8) {
                $bytes .= chr($byte);
                $byte = 0;
                $usados = 0;
            }
        }
        if ($usados > 0) {
            $byte = ($byte << (8 - $usados)) | ((1 << (8 - $usados)) - 1);
            $bytes .= chr($byte & 0xFF);
        }
    }

    return ['ancho' => $lado, 'alto' => $lado, 'datos' => $bytes];
}

function matrizQr(string $texto): array
{
    $texto = substr($texto, 0, 400);
    $version = 0;
    $datos = [];
    for ($candidata = 1; $candidata <= 15; $candidata++) {
        $capacidad = capacidadDeDatosQr($candidata);
        $datos = datosDeQr($texto, $candidata, $capacidad);
        if ($datos !== []) {
            $version = $candidata;
            break;
        }
    }
    if ($version === 0) {
        return [];
    }

    $lado = 17 + (4 * $version);
    $modulos = array_fill(0, $lado, array_fill(0, $lado, 0));
    $reservado = array_fill(0, $lado, array_fill(0, $lado, false));
    patronesDeQr($modulos, $reservado, $version);
    colocarDatosQr($modulos, $reservado, codigoDeQr($datos, $version), restosDeQr($version));

    $mejor = null;
    $mejorPena = PHP_INT_MAX;
    $mejorMascara = 0;
    for ($mascara = 0; $mascara < 8; $mascara++) {
        $copia = $modulos;
        aplicarMascaraQr($copia, $reservado, $mascara);
        formatoDeQr($copia, $version, $mascara);
        $pena = penalizacionDeQr($copia);
        if ($pena < $mejorPena) {
            $mejorPena = $pena;
            $mejor = $copia;
            $mejorMascara = $mascara;
        }
    }
    formatoDeQr($mejor, $version, $mejorMascara);

    return $mejor;
}

function capacidadDeDatosQr(int $version): int
{
    [$ec, $bloques1, $datos1, $bloques2, $datos2] = tablaDeCorreccionQr($version);

    return ($bloques1 * $datos1) + ($bloques2 * $datos2);
}

function datosDeQr(string $texto, int $version, int $capacidad): array
{
    $bitsCuenta = $version <= 9 ? 8 : 16;
    $largo = strlen($texto);
    $bits = 4 + $bitsCuenta + (8 * $largo);
    $necesarios = (int) ceil(($bits + 4) / 8);
    if ($necesarios > $capacidad) {
        return [];
    }

    $cadena = '0100' . sprintf('%0' . $bitsCuenta . 'b', $largo);
    for ($i = 0; $i < $largo; $i++) {
        $cadena .= sprintf('%08b', ord($texto[$i]));
    }
    $libres = ($capacidad * 8) - strlen($cadena);
    $cadena .= str_repeat('0', min(4, max(0, $libres)));
    if (strlen($cadena) % 8 !== 0) {
        $cadena .= str_repeat('0', 8 - (strlen($cadena) % 8));
    }
    $relleno = ['11101100', '00010001'];
    $turno = 0;
    while (strlen($cadena) < $capacidad * 8) {
        $cadena .= $relleno[$turno];
        $turno = 1 - $turno;
    }
    $cadena = substr($cadena, 0, $capacidad * 8);

    $codigo = [];
    for ($i = 0; $i < $capacidad; $i++) {
        $codigo[] = bindec(substr($cadena, $i * 8, 8));
    }

    return $codigo;
}

function codigoDeQr(array $datos, int $version): array
{
    [$ec, $bloques1, $datos1, $bloques2, $datos2] = tablaDeCorreccionQr($version);
    $bloques = [];
    $cursor = 0;
    foreach ([[$bloques1, $datos1], [$bloques2, $datos2]] as [$cantidad, $largo]) {
        for ($i = 0; $i < $cantidad; $i++) {
            $parte = array_slice($datos, $cursor, $largo);
            $cursor += $largo;
            $bloques[] = [
                'datos' => $parte,
                'ec' => reedSolomonQr($parte, $ec),
            ];
        }
    }

    $codigo = [];
    $maximo = max($datos1, $datos2);
    for ($i = 0; $i < $maximo; $i++) {
        foreach ($bloques as $bloque) {
            if ($i < count($bloque['datos'])) {
                $codigo[] = $bloque['datos'][$i];
            }
        }
    }
    for ($i = 0; $i < $ec; $i++) {
        foreach ($bloques as $bloque) {
            $codigo[] = $bloque['ec'][$i];
        }
    }

    return $codigo;
}

function reedSolomonQr(array $datos, int $ec): array
{
    $generador = [1];
    for ($i = 0; $i < $ec; $i++) {
        $generador = multiplicarPolinomioQr($generador, [1, potenciaGaloisQr(2, $i)]);
    }
    $mensaje = array_merge($datos, array_fill(0, $ec, 0));
    $total = count($datos);
    $grado = count($generador);
    for ($i = 0; $i < $total; $i++) {
        $coeficiente = $mensaje[$i];
        if ($coeficiente === 0) {
            continue;
        }
        for ($j = 0; $j < $grado; $j++) {
            $mensaje[$i + $j] ^= multiplicarGaloisQr($generador[$j], $coeficiente);
        }
    }

    return array_slice($mensaje, $total);
}

function multiplicarPolinomioQr(array $izquierda, array $derecha): array
{
    $resultado = array_fill(0, count($izquierda) + count($derecha) - 1, 0);
    foreach ($izquierda as $i => $a) {
        foreach ($derecha as $j => $b) {
            $resultado[$i + $j] ^= multiplicarGaloisQr($a, $b);
        }
    }

    return $resultado;
}

function potenciaGaloisQr(int $base, int $exponente): int
{
    $valor = 1;
    for ($i = 0; $i < $exponente; $i++) {
        $valor = multiplicarGaloisQr($valor, $base);
    }

    return $valor;
}

function multiplicarGaloisQr(int $a, int $b): int
{
    if ($a === 0 || $b === 0) {
        return 0;
    }
    $tabla = tablaGaloisQr();

    return $tabla['exp'][$tabla['log'][$a] + $tabla['log'][$b]];
}

function tablaGaloisQr(): array
{
    static $tabla = null;
    if ($tabla !== null) {
        return $tabla;
    }
    $exp = [];
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11D;
        }
    }
    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }
    $tabla = ['exp' => $exp, 'log' => $log];

    return $tabla;
}

function tablaDeCorreccionQr(int $version): array
{
    $tabla = [
        1 => [10, 1, 16, 0, 0],
        2 => [16, 1, 28, 0, 0],
        3 => [26, 1, 44, 0, 0],
        4 => [18, 2, 32, 0, 0],
        5 => [24, 2, 43, 0, 0],
        6 => [16, 4, 27, 0, 0],
        7 => [18, 4, 31, 0, 0],
        8 => [22, 2, 38, 2, 39],
        9 => [22, 3, 36, 2, 37],
        10 => [26, 4, 43, 1, 44],
        11 => [30, 1, 50, 4, 51],
        12 => [22, 6, 36, 2, 37],
        13 => [22, 8, 37, 1, 38],
        14 => [24, 4, 40, 5, 41],
        15 => [24, 5, 41, 5, 42],
    ];

    return $tabla[$version];
}

function restosDeQr(int $version): int
{
    $restos = [1 => 0, 2 => 7, 3 => 7, 4 => 7, 5 => 7, 6 => 7, 7 => 0, 8 => 0, 9 => 0, 10 => 0, 11 => 0, 12 => 0, 13 => 0, 14 => 3, 15 => 3];

    return $restos[$version];
}

function patronesDeQr(array &$modulos, array &$reservado, int $version): void
{
    $lado = count($modulos);
    foreach ([[0, 0], [0, $lado - 7], [$lado - 7, 0]] as [$fila, $columna]) {
        finderDeQr($modulos, $reservado, $fila, $columna);
    }
    for ($i = 0; $i < $lado; $i++) {
        if (!$reservado[6][$i]) {
            $modulos[6][$i] = $i % 2 === 0 ? 1 : 0;
            $reservado[6][$i] = true;
        }
        if (!$reservado[$i][6]) {
            $modulos[$i][6] = $i % 2 === 0 ? 1 : 0;
            $reservado[$i][6] = true;
        }
    }
    $centros = centrosDeAlineacionQr($version);
    $ultimo = $centros === [] ? -1 : $centros[count($centros) - 1];
    foreach ($centros as $fila) {
        foreach ($centros as $columna) {
            if (($fila === 6 && $columna === 6) || ($fila === 6 && $columna === $ultimo) || ($columna === 6 && $fila === $ultimo)) {
                continue;
            }
            alineacionDeQr($modulos, $reservado, $fila, $columna);
        }
    }
    $modulos[$lado - 8][8] = 1;
    $reservado[$lado - 8][8] = true;
    reservarFormatoQr($reservado);
    if ($version >= 7) {
        reservarVersionQr($reservado);
    }
}

function finderDeQr(array &$modulos, array &$reservado, int $fila, int $columna): void
{
    $lado = count($modulos);
    for ($y = -1; $y <= 7; $y++) {
        for ($x = -1; $x <= 7; $x++) {
            $yy = $fila + $y;
            $xx = $columna + $x;
            if ($yy < 0 || $xx < 0 || $yy >= $lado || $xx >= $lado) {
                continue;
            }
            $borde = $y === 0 || $y === 6 || $x === 0 || $x === 6;
            $centro = $y >= 2 && $y <= 4 && $x >= 2 && $x <= 4;
            $modulos[$yy][$xx] = ($y >= 0 && $y <= 6 && $x >= 0 && $x <= 6 && ($borde || $centro)) ? 1 : 0;
            $reservado[$yy][$xx] = true;
        }
    }
}

function alineacionDeQr(array &$modulos, array &$reservado, int $fila, int $columna): void
{
    for ($y = -2; $y <= 2; $y++) {
        for ($x = -2; $x <= 2; $x++) {
            $borde = abs($y) === 2 || abs($x) === 2;
            $modulos[$fila + $y][$columna + $x] = ($borde || ($y === 0 && $x === 0)) ? 1 : 0;
            $reservado[$fila + $y][$columna + $x] = true;
        }
    }
}

function reservarFormatoQr(array &$reservado): void
{
    $lado = count($reservado);
    for ($i = 0; $i < 9; $i++) {
        $reservado[8][$i] = true;
        $reservado[$i][8] = true;
    }
    for ($i = 0; $i < 8; $i++) {
        $reservado[8][$lado - 1 - $i] = true;
        $reservado[$lado - 1 - $i][8] = true;
    }
}

function reservarVersionQr(array &$reservado): void
{
    $lado = count($reservado);
    for ($i = 0; $i < 18; $i++) {
        $reservado[$i % 3 + $lado - 11][intdiv($i, 3)] = true;
        $reservado[intdiv($i, 3)][$i % 3 + $lado - 11] = true;
    }
}

function centrosDeAlineacionQr(int $version): array
{
    $tabla = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
        11 => [6, 30, 54],
        12 => [6, 32, 58],
        13 => [6, 34, 62],
        14 => [6, 26, 46, 66],
        15 => [6, 26, 48, 70],
    ];

    return $tabla[$version];
}

function colocarDatosQr(array &$modulos, array $reservado, array $codigo, int $restos): void
{
    $bits = '';
    foreach ($codigo as $palabra) {
        $bits .= sprintf('%08b', $palabra);
    }
    $bits .= str_repeat('0', $restos);
    $lado = count($modulos);
    $cursor = 0;
    $total = strlen($bits);
    $derecha = $lado - 1;
    $sube = true;
    while ($derecha > 0) {
        if ($derecha === 6) {
            $derecha--;
        }
        for ($paso = 0; $paso < $lado; $paso++) {
            $fila = $sube ? $lado - 1 - $paso : $paso;
            for ($desplazamiento = 0; $desplazamiento < 2; $desplazamiento++) {
                $columna = $derecha - $desplazamiento;
                if ($reservado[$fila][$columna]) {
                    continue;
                }
                $modulos[$fila][$columna] = ($cursor < $total && $bits[$cursor] === '1') ? 1 : 0;
                $cursor++;
            }
        }
        $sube = !$sube;
        $derecha -= 2;
    }
}

function aplicarMascaraQr(array &$modulos, array $reservado, int $mascara): void
{
    $lado = count($modulos);
    for ($fila = 0; $fila < $lado; $fila++) {
        for ($columna = 0; $columna < $lado; $columna++) {
            if ($reservado[$fila][$columna] || !mascaraQr($mascara, $fila, $columna)) {
                continue;
            }
            $modulos[$fila][$columna] = $modulos[$fila][$columna] === 1 ? 0 : 1;
        }
    }
}

function mascaraQr(int $mascara, int $fila, int $columna): bool
{
    return match ($mascara) {
        0 => ($fila + $columna) % 2 === 0,
        1 => $fila % 2 === 0,
        2 => $columna % 3 === 0,
        3 => ($fila + $columna) % 3 === 0,
        4 => (intdiv($fila, 2) + intdiv($columna, 3)) % 2 === 0,
        5 => (($fila * $columna) % 2) + (($fila * $columna) % 3) === 0,
        6 => ((($fila * $columna) % 2) + (($fila * $columna) % 3)) % 2 === 0,
        default => ((($fila + $columna) % 2) + (($fila * $columna) % 3)) % 2 === 0,
    };
}

function formatoDeQr(array &$modulos, int $version, int $mascara): void
{
    $dato = $mascara;
    $resto = $dato << 10;
    for ($i = 14; $i >= 10; $i--) {
        if ((($resto >> $i) & 1) === 1) {
            $resto ^= 0x537 << ($i - 10);
        }
    }
    $formato = (($dato << 10) | ($resto & 0x3FF)) ^ 0x5412;
    $lado = count($modulos);
    $bits = [];
    for ($i = 0; $i < 15; $i++) {
        $bits[] = ($formato >> $i) & 1;
    }
    for ($i = 0; $i <= 5; $i++) {
        $modulos[$i][8] = $bits[$i];
    }
    $modulos[7][8] = $bits[6];
    $modulos[8][8] = $bits[7];
    $modulos[8][7] = $bits[8];
    for ($i = 9; $i < 15; $i++) {
        $modulos[8][14 - $i] = $bits[$i];
    }
    for ($i = 0; $i < 8; $i++) {
        $modulos[8][$lado - 1 - $i] = $bits[$i];
    }
    for ($i = 8; $i < 15; $i++) {
        $modulos[$lado - 15 + $i][8] = $bits[$i];
    }

    if ($version < 7) {
        return;
    }
    $restoVersion = $version << 12;
    for ($i = 17; $i >= 12; $i--) {
        if ((($restoVersion >> $i) & 1) === 1) {
            $restoVersion ^= 0x1F25 << ($i - 12);
        }
    }
    $versionBits = ($version << 12) | ($restoVersion & 0xFFF);
    for ($i = 0; $i < 18; $i++) {
        $bit = ($versionBits >> $i) & 1;
        $modulos[$i % 3 + $lado - 11][intdiv($i, 3)] = $bit;
        $modulos[intdiv($i, 3)][$i % 3 + $lado - 11] = $bit;
    }
}

function penalizacionDeQr(array $modulos): int
{
    $lado = count($modulos);
    $pena = 0;
    $oscuros = 0;
    for ($fila = 0; $fila < $lado; $fila++) {
        $pena += rachaDeQr($modulos[$fila]);
        $columna = [];
        for ($y = 0; $y < $lado; $y++) {
            $columna[] = $modulos[$y][$fila];
            $oscuros += $modulos[$fila][$y];
        }
        $pena += rachaDeQr($columna);
    }
    for ($fila = 0; $fila < $lado - 1; $fila++) {
        for ($columna = 0; $columna < $lado - 1; $columna++) {
            $valor = $modulos[$fila][$columna];
            if ($valor === $modulos[$fila][$columna + 1]
                && $valor === $modulos[$fila + 1][$columna]
                && $valor === $modulos[$fila + 1][$columna + 1]) {
                $pena += 3;
            }
        }
    }
    $patron = '10111010000';
    $inverso = '00001011101';
    for ($fila = 0; $fila < $lado; $fila++) {
        $linea = implode('', $modulos[$fila]);
        $pena += (substr_count($linea, $patron) + substr_count($linea, $inverso)) * 40;
        $vertical = '';
        for ($y = 0; $y < $lado; $y++) {
            $vertical .= (string) $modulos[$y][$fila];
        }
        $pena += (substr_count($vertical, $patron) + substr_count($vertical, $inverso)) * 40;
    }
    $porcentaje = (int) floor(abs(($oscuros * 100 / ($lado * $lado)) - 50) / 5);
    $pena += $porcentaje * 10;

    return $pena;
}

function rachaDeQr(array $linea): int
{
    $pena = 0;
    $racha = 1;
    $total = count($linea);
    for ($i = 1; $i < $total; $i++) {
        if ($linea[$i] === $linea[$i - 1]) {
            $racha++;
            if ($racha === 5) {
                $pena += 3;
            } elseif ($racha > 5) {
                $pena++;
            }
            continue;
        }
        $racha = 1;
    }

    return $pena;
}
