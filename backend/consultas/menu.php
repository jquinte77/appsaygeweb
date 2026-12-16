<?php

/**
 * Las pantallas son las de ROOT con bWeb y bActivo.
 * Los grupos (01, 03, 0301...) se incluyen para colgar cada opcion
 * dentro de su padre, aunque el grupo no este marcado como web.
 */
function listarOpcionesMenu($conexion): array
{
    static $filas = null;
    if ($filas !== null) {
        return $filas;
    }

    $sql = "SELECT IDOpcionMenu, NombreOpcionMenu, FrmShowWebMVC,
                   CAST(TipoDoc AS int) AS TipoDoc,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo,
                   CAST(tsbMenuOrd AS int) AS tsbMenuOrd
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT'
            ORDER BY IDOpcionMenu";

    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return [];
    }

    $filas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $filas[] = $fila;
    }
    sqlsrv_free_stmt($resultado);

    return $filas;
}

function menuWeb($conexion): array
{
    return armarArbolMenu(listarOpcionesMenu($conexion));
}

function armarArbolMenu(array $filas): array
{
    $todas = [];
    foreach ($filas as $fila) {
        $id = trim((string) $fila['IDOpcionMenu']);
        if ($id === '') {
            continue;
        }
        $todas[$id] = [
            'id' => $id,
            'nombre' => trim((string) $fila['NombreOpcionMenu']),
            'ruta' => trim((string) ($fila['FrmShowWebMVC'] ?? '')),
            'tipoDoc' => (int) ($fila['TipoDoc'] ?? 0),
            'navegable' => (int) $fila['bWeb'] === 1 && (int) $fila['bActivo'] === 1,
            'hijos' => [],
        ];
    }

    $incluir = [];
    foreach ($todas as $id => $nodo) {
        if (!$nodo['navegable']) {
            continue;
        }
        $incluir[$id] = true;
        $largo = strlen($id);
        while ($largo > 2) {
            $largo -= 2;
            $prefijo = substr($id, 0, $largo);
            if (!isset($todas[$prefijo])) {
                break;
            }
            $incluir[$prefijo] = true;
        }
    }

    $nodos = [];
    foreach (array_keys($incluir) as $id) {
        $nodos[$id] = $todas[$id];
    }

    $hijosDe = [];
    $raices = [];
    foreach (array_keys($nodos) as $id) {
        $padre = padreDeOpcion($id, $nodos);
        if ($padre === null) {
            $raices[] = $id;
        } else {
            $hijosDe[$padre][] = $id;
        }
    }
    $porCodigo = static function (string $a, string $b): int {
        return strcmp($a, $b);
    };
    usort($raices, $porCodigo);
    foreach ($hijosDe as &$lista) {
        usort($lista, $porCodigo);
    }
    unset($lista);

    $armar = function (string $id) use (&$armar, $nodos, $hijosDe): array {
        $nodo = $nodos[$id];
        foreach ($hijosDe[$id] ?? [] as $hijo) {
            $nodo['hijos'][] = $armar($hijo);
        }
        return $nodo;
    };

    $arbol = [];
    foreach ($raices as $id) {
        $arbol[] = $armar($id);
    }

    return $arbol;
}

function padreDeOpcion(string $id, array $nodos): ?string
{
    $largo = strlen($id);
    while ($largo > 2) {
        $largo -= 2;
        $prefijo = substr($id, 0, $largo);
        if (isset($nodos[$prefijo])) {
            return $prefijo;
        }
    }

    return null;
}

function opcionDePersona($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, FrmShowWebMVC,
                   CAST(TipoDoc AS int) AS TipoDoc,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $ruta = trim((string) ($fila['FrmShowWebMVC'] ?? ''));
    $tipoDoc = (int) ($fila['TipoDoc'] ?? 0);
    $navegable = (int) $fila['bWeb'] === 1 && (int) $fila['bActivo'] === 1;
    if (!$navegable || strcasecmp($ruta, 'Registro/Persona') !== 0 || $tipoDoc < 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'ruta' => $ruta,
        'tipoDoc' => $tipoDoc,
    ];
}

function opcionDeUsuario($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, FrmShowWebMVC,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $ruta = trim((string) ($fila['FrmShowWebMVC'] ?? ''));
    $navegable = (int) $fila['bWeb'] === 1 && (int) $fila['bActivo'] === 1;
    $esPantalla = $id === '0207' || strcasecmp($ruta, 'Registro/SGUsuario') === 0;
    if (!$navegable || !$esPantalla) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'ruta' => $ruta,
    ];
}

function opcionDeTipCam($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '0209' && $id !== '0210') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, Params,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $tipo = trim((string) ($fila['Params'] ?? ''));
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || strlen($tipo) !== 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'tipo' => $tipo,
    ];
}

function opcionDeArticulo($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '030103') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
    ];
}

function opcionDeNivel1($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '030102') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, FrmShowWebMVC,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $ruta = trim((string) ($fila['FrmShowWebMVC'] ?? ''));
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || strcasecmp($ruta, 'Almacen/Nivel1') !== 0) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'ruta' => $ruta,
    ];
}

function opcionDeNivel2($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '030101') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, FrmShowWebMVC,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $ruta = trim((string) ($fila['FrmShowWebMVC'] ?? ''));
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || strcasecmp($ruta, 'Almacen/Nivel2') !== 0) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
        'ruta' => $ruta,
    ];
}

function opcionDeEmpresa($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '0208') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
    ];
}

function listarAccesosPanel($conexion): array
{
    $filas = listarOpcionesMenu($conexion);
    $porId = [];
    foreach ($filas as $fila) {
        $porId[trim((string) $fila['IDOpcionMenu'])] = $fila;
    }

    $accesos = [];
    foreach ($filas as $fila) {
        if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || (int) $fila['tsbMenuOrd'] <= 0) {
            continue;
        }
        $id = trim((string) $fila['IDOpcionMenu']);
        $padre = strlen($id) > 2 ? substr($id, 0, -2) : '';
        $grupo = '';
        if ($padre !== '' && isset($porId[$padre])) {
            $grupo = nombreVisibleDeMenu((string) $porId[$padre]['NombreOpcionMenu']);
        }
        $accesos[] = [
            'id' => $id,
            'nombre' => nombreVisibleDeMenu((string) $fila['NombreOpcionMenu']),
            'grupo' => $grupo,
            'orden' => (int) $fila['tsbMenuOrd'],
        ];
    }
    usort($accesos, static function (array $a, array $b): int {
        return $a['orden'] <=> $b['orden'] ?: strcmp($a['id'], $b['id']);
    });

    return $accesos;
}

function opcionDeKardex($conexion, string $id): ?array
{
    $id = trim($id);
    if ($id !== '0306') {
        return null;
    }

    $sql = "SELECT TOP 1 NombreOpcionMenu, FrmShowWebMVC,
                   CAST(bWeb AS int) AS bWeb, CAST(bActivo AS int) AS bActivo
            FROM OpcionesMenu
            WHERE Usuario = 'ROOT' AND IDOpcionMenu = ?";
    $resultado = sqlsrv_query($conexion, $sql, [$id]);
    if ($resultado === false) {
        return null;
    }

    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return null;
    }

    $ruta = trim((string) ($fila['FrmShowWebMVC'] ?? ''));
    if ((int) $fila['bWeb'] !== 1 || (int) $fila['bActivo'] !== 1 || strcasecmp($ruta, 'Almacen/Kardex') !== 0) {
        return null;
    }

    return [
        'id' => $id,
        'nombre' => trim((string) $fila['NombreOpcionMenu']),
    ];
}

function nombreVisibleDeMenu(string $nombre): string
{
    $nombre = trim($nombre);
    $limpio = preg_replace('/^(?:\d+|[A-Z])\.\s*/', '', $nombre);

    return $limpio !== '' ? $limpio : $nombre;
}

function contarOpciones(array $arbol): int
{
    $total = 0;
    foreach ($arbol as $nodo) {
        $total += ($nodo['navegable'] ? 1 : 0) + contarOpciones($nodo['hijos']);
    }

    return $total;
}

function buscarOpcionMenu(array $arbol, string $id): ?array
{
    foreach ($arbol as $nodo) {
        if ($nodo['id'] === $id && $nodo['navegable']) {
            return $nodo;
        }
        $hijo = buscarOpcionMenu($nodo['hijos'], $id);
        if ($hijo !== null) {
            return $hijo;
        }
    }

    return null;
}
