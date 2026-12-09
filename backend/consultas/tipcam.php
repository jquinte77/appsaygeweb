<?php

function listarTipCam($conexion, string $tipo, int $pagina, int $anio = 0, int $mes = 0, int $porPagina = 40): array
{
    $porPagina = max(1, $porPagina);
    $anio = anioDeTipCam($anio);
    $mes = mesDeTipCam($mes);
    $total = contarTipCam($conexion, $tipo, $anio, $mes);
    $paginas = $total === 0 ? 0 : (int) ceil($total / $porPagina);
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($paginas > 0 && $pagina > $paginas) {
        $pagina = $paginas;
    }
    $desde = ($pagina - 1) * $porPagina;
    [$filtro, $parametros] = filtroDeTipCam($anio, $mes);
    array_unshift($parametros, $tipo);
    $parametros[] = $desde;
    $parametros[] = $porPagina;

    $sql = 'SELECT sdFecha, nCompra, nVenta
            FROM SGTipCam
            WHERE cTipCam = ?' . $filtro . '
            ORDER BY sdFecha DESC
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';
    $resultado = sqlsrv_query($conexion, $sql, $parametros);
    $filas = [];
    if ($resultado !== false) {
        while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
            $filas[] = $fila;
        }
        sqlsrv_free_stmt($resultado);
    }

    return [
        'filas' => $filas,
        'total' => $total,
        'pagina' => $pagina,
        'paginas' => $paginas,
        'porPagina' => $porPagina,
        'anio' => $anio,
        'mes' => $mes,
    ];
}

function aniosDeTipCam(): array
{
    $actual = (int) date('Y');

    return range($actual, $actual - 9);
}

function anioDeTipCam(mixed $valor): int
{
    $anio = (int) $valor;

    return in_array($anio, aniosDeTipCam(), true) ? $anio : 0;
}

function mesesDeTipCam(): array
{
    return [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];
}

function mesDeTipCam(mixed $valor): int
{
    $mes = (int) $valor;

    return array_key_exists($mes, mesesDeTipCam()) ? $mes : 0;
}

function filtroDeTipCam(int $anio, int $mes): array
{
    $sql = '';
    $parametros = [];
    if ($anio > 0) {
        $sql .= ' AND YEAR(sdFecha) = ?';
        $parametros[] = $anio;
    }
    if ($mes > 0) {
        $sql .= ' AND MONTH(sdFecha) = ?';
        $parametros[] = $mes;
    }

    return [$sql, $parametros];
}

function contarTipCam($conexion, string $tipo, int $anio = 0, int $mes = 0): int
{
    $anio = anioDeTipCam($anio);
    $mes = mesDeTipCam($mes);
    [$filtro, $parametros] = filtroDeTipCam($anio, $mes);
    array_unshift($parametros, $tipo);
    $resultado = sqlsrv_query($conexion, 'SELECT COUNT(*) AS total FROM SGTipCam WHERE cTipCam = ?' . $filtro, $parametros);
    if ($resultado === false) {
        return 0;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);

    return (int) ($fila['total'] ?? 0);
}

function fechaDeTipCam(mixed $valor): string
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('d/m/Y');
    }

    return trim((string) $valor);
}

function montoDeTipCam(mixed $valor): string
{
    return number_format((float) $valor, 3, '.', '');
}

function urlListadoTipCam(string $opcion, int $pagina, int $anio = 0, int $mes = 0): string
{
    $consulta = ['opcion' => $opcion, 'pagina' => $pagina];
    $anio = anioDeTipCam($anio);
    $mes = mesDeTipCam($mes);
    if ($anio > 0) {
        $consulta['anio'] = $anio;
    }
    if ($mes > 0) {
        $consulta['mes'] = $mes;
    }

    return 'pagina.php?' . http_build_query($consulta);
}
