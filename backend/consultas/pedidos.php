<?php

function listarSalasDePedidos($conexion): array
{
    $sql = "SELECT vParent, vCodAlt, vDescri, vAbrevi
            FROM TUTipos
            WHERE vParent LIKE 'Sala%'
               OR vParent LIKE 'Salon%'
               OR vParent LIKE 'Salón%'
               OR vParent LIKE 'Ambiente%'
            ORDER BY vParent, vCodAlt";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudieron leer las salas.')),
            'salas' => [],
        ];
    }
    $salas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) ($fila['vCodAlt'] ?? ''));
        $nombre = trim((string) ($fila['vDescri'] ?? ''));
        $mesas = (int) trim((string) ($fila['vAbrevi'] ?? ''));
        if ($mesas < 0) {
            $mesas = 0;
        }
        if ($nombre === '') {
            $nombre = $codigo;
        }
        $salas[] = [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'mesas' => $mesas,
            'grupo' => trim((string) ($fila['vParent'] ?? '')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'salas' => $salas];
}

function listarFichasDePedidos($conexion): array
{
    $sql = "SELECT vCodigo, vDescri
            FROM TUTipos
            WHERE vCodigo LIKE 'toprest%'
              AND vCodigo NOT LIKE 'toprest%[_]%'
            ORDER BY vCodigo";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudieron leer las fichas.')),
            'fichas' => [],
        ];
    }
    $fichas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $codigo = trim((string) ($fila['vCodigo'] ?? ''));
        $nombre = trim((string) ($fila['vDescri'] ?? ''));
        if ($nombre === '') {
            $nombre = $codigo;
        }
        if ($codigo === '' && $nombre === '') {
            continue;
        }
        $fichas[] = [
            'codigo' => $codigo,
            'nombre' => $nombre,
        ];
    }
    sqlsrv_free_stmt($resultado);
    foreach ($fichas as $indice => $ficha) {
        $opciones = listarOpcionesDeFicha($conexion, $ficha['codigo']);
        if (!($opciones['ok'] ?? false)) {
            return $opciones;
        }
        $fichas[$indice]['opciones'] = $opciones['opciones'];
    }

    return ['ok' => true, 'fichas' => $fichas];
}

function listarOpcionesDeFicha($conexion, string $codigo): array
{
    $codigo = str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], trim($codigo));
    $resultado = sqlsrv_query(
        $conexion,
        "SELECT vCodigo, vDescri
         FROM TUTipos
         WHERE vCodigo LIKE ?
         ORDER BY vCodigo",
        [$codigo . '[_]%' ]
    );
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudieron leer las opciones de la ficha.')),
            'opciones' => [],
        ];
    }
    $opciones = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $clave = trim((string) ($fila['vCodigo'] ?? ''));
        $nombre = trim((string) ($fila['vDescri'] ?? ''));
        if ($nombre === '') {
            $nombre = $clave;
        }
        if ($clave === '') {
            continue;
        }
        $opciones[] = [
            'codigo' => $clave,
            'nombre' => $nombre,
        ];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'opciones' => $opciones];
}

function estadosDeMesasDePedidos($conexion): array
{
    $sql = "SELECT g.vClient, g.iCodDom,
                   MAX(CAST(g.bPrint AS int)) AS impreso,
                   COUNT(i.iCodItem) AS items,
                   MAX(g.nTotal) AS total,
                   MAX(g.sdFecAct) AS hora
            FROM TempGeneral g
            LEFT JOIN TempItem i ON i.iCodDoc = g.iCodDoc
            WHERE g.vClient LIKE 'MESA[0-9]%' AND g.iCodDom > 0 AND CAST(g.bActivo AS int) = 1
            GROUP BY g.vClient, g.iCodDom";
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo leer el estado de las mesas.')),
            'estados' => [],
        ];
    }
    $estados = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $numero = (int) preg_replace('/\D/', '', (string) ($fila['vClient'] ?? ''));
        $sala = (int) ($fila['iCodDom'] ?? 0);
        if ($numero < 1 || $sala < 1) {
            continue;
        }
        $items = (int) ($fila['items'] ?? 0);
        $impreso = (int) ($fila['impreso'] ?? 0) === 1;
        if ($items > 0 && $impreso) {
            $estado = 'cuenta';
        } elseif ($items > 0) {
            $estado = 'ocupado';
        } else {
            $estado = 'libre';
        }
        $hora = $fila['hora'] ?? null;
        $estados[$sala . '-' . $numero] = [
            'estado' => $estado,
            'total' => round((float) ($fila['total'] ?? 0), 2),
            'hora' => ($items > 0 && $hora instanceof DateTimeInterface) ? $hora->format('H:i') : '',
        ];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'estados' => $estados];
}

function detalleDeMesaDePedidos($conexion, int $numero, int $sala): array
{
    if ($numero < 1 || $sala < 1) {
        return ['ok' => false, 'mensaje' => $sala < 1 ? 'La sala no es valida.' : 'La mesa no es valida.'];
    }
    $sql = "SELECT TOP 1 g.iCodDoc, g.nTotal, CAST(g.bPrint AS int) AS impreso, g.sdFecAct,
                   (SELECT COUNT(*) FROM TempItem x WHERE x.iCodDoc = g.iCodDoc) AS items
            FROM TempGeneral g
            WHERE g.vClient = ? AND g.iCodDom = ? AND CAST(g.bActivo AS int) = 1";
    $resultado = sqlsrv_query($conexion, $sql, ['MESA' . $numero, $sala]);
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo leer la mesa.')),
        ];
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    if ($fila === null || $fila === false) {
        return [
            'ok' => true,
            'mesa' => [
                'numero' => $numero,
                'estado' => 'libre',
                'total' => 0,
                'hora' => '',
                'lineas' => [],
            ],
        ];
    }

    $items = (int) ($fila['items'] ?? 0);
    $impreso = (int) ($fila['impreso'] ?? 0) === 1;
    if ($items > 0 && $impreso) {
        $estado = 'cuenta';
    } elseif ($items > 0) {
        $estado = 'ocupado';
    } else {
        $estado = 'libre';
    }
    $momento = $fila['sdFecAct'] ?? null;
    $lineas = [];
    if ($items > 0) {
        $lineasSql = "SELECT i.iCodItem, i.iItems, i.nCantid, i.nPrecio, i.nSubTot, i.nValIGV, i.vObserv, i.vDocAnt, a.vDescri
                      FROM TempItem i
                      LEFT JOIN ARDetArt a ON a.iCodArt = i.iCodArt
                      WHERE i.iCodDoc = ?
                      ORDER BY i.iItems, i.iCodItem";
        $lineasResultado = sqlsrv_query($conexion, $lineasSql, [(int) $fila['iCodDoc']]);
        if ($lineasResultado === false) {
            $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

            return [
                'ok' => false,
                'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudieron leer los pedidos de la mesa.')),
            ];
        }
        while ($linea = sqlsrv_fetch_array($lineasResultado, SQLSRV_FETCH_ASSOC)) {
            $nombre = trim((string) ($linea['vDescri'] ?? ''));
            $lineas[] = [
                'id' => (int) ($linea['iCodItem'] ?? 0),
                'item' => (int) ($linea['iItems'] ?? 0),
                'cantidad' => (float) ($linea['nCantid'] ?? 0),
                'precio' => round((float) ($linea['nPrecio'] ?? 0), 2),
                'descripcion' => $nombre !== '' ? $nombre : 'Producto',
                'observacion' => trim((string) ($linea['vObserv'] ?? '')),
                'importe' => round((float) ($linea['nSubTot'] ?? 0) + (float) ($linea['nValIGV'] ?? 0), 2),
                'enviado' => strcasecmp(trim((string) ($linea['vDocAnt'] ?? '')), 'PRINT') === 0,
            ];
        }
        sqlsrv_free_stmt($lineasResultado);
    }

    return [
        'ok' => true,
        'mesa' => [
            'numero' => $numero,
            'estado' => $estado,
            'total' => round((float) ($fila['nTotal'] ?? 0), 2),
            'hora' => ($items > 0 && $momento instanceof DateTimeInterface) ? $momento->format('H:i') : '',
            'lineas' => $lineas,
        ],
    ];
}

function ventanaDePedido(string $ventana): string
{
    $ventana = substr(preg_replace('/[^A-Za-z0-9]/', '', $ventana), 0, 12);

    return is_string($ventana) ? $ventana : '';
}

function pulsoVigenteDeMesa(array $fila): bool
{
    $marca = trim((string) ($fila['vNomTer'] ?? ''));
    if ($marca === '' || !ctype_digit($marca)) {
        return false;
    }

    return time() - (int) $marca < 45;
}

function columnasCabeceraMesa(): string
{
    return 'iCortvo, iCodExt, iCodPer, iCodDom, siCodSuc, siCodUsu, siTipEst, vTipDoc, siTipCon, siCredit, vClient, vDirecc, sdFecDoc, sdFecReg, sdFecVen, sdFecCan, vDocIDE, nDscTot, nExoner, nFleDDoc, nFleFDoc, nGasDDoc, nGasFDoc, nValIGV, nPorIGV, nInafec, siTipIGV, siTipMon, vPoDsc, nSaldos, nTotal, nTipCam, nValPerc, nPorPerc, nSubPerc, iCodVen, bActivo, bEnUso, bPrint, vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP';
}

function leerMesaGeneral($conexion, string $cliente, int $sala)
{
    $buscar = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 iCodDoc, CAST(bEnUso AS int) AS uso, vPoDsc, vNomTer,
                (SELECT COUNT(*) FROM TempItem x WHERE x.iCodDoc = TempGeneral.iCodDoc) AS items
         FROM TempGeneral WITH (UPDLOCK, HOLDLOCK)
         WHERE vClient = ? AND iCodDom = ? AND CAST(bActivo AS int) = 1",
        [$cliente, $sala]
    );
    if ($buscar === false) {
        return false;
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);

    return ($fila === null || $fila === false) ? null : $fila;
}

function asegurarMesaDePedido($conexion, int $numero, string $ventana, int $sala): array
{
    $ventana = ventanaDePedido($ventana);
    $cliente = 'MESA' . $numero;
    if ($sala < 1) {
        return ['ok' => false, 'mensaje' => 'La sala no es valida.'];
    }
    $aviso = 'La mesa esta siendo atendida.';
    $plano = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodDoc FROM TempPlano WITH (UPDLOCK, HOLDLOCK) WHERE vClient = ?',
        [$cliente]
    );
    if ($plano === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer la mesa.'];
    }
    $plantilla = sqlsrv_fetch_array($plano, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($plano);
    if ($plantilla === null || $plantilla === false) {
        return ['ok' => false, 'mensaje' => 'Esta mesa no esta registrada.'];
    }
    $fila = leerMesaGeneral($conexion, $cliente, $sala);
    if ($fila === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer la mesa.'];
    }
    if ($fila === null) {
        $resto = 'iCortvo, iCodExt, iCodPer, siCodSuc, siCodUsu, siTipEst, vTipDoc, siTipCon, siCredit, vClient, vDirecc, sdFecDoc, sdFecReg, sdFecVen, sdFecCan, vDocIDE, nDscTot, nExoner, nFleDDoc, nFleFDoc, nGasDDoc, nGasFDoc, nValIGV, nPorIGV, nInafec, siTipIGV, siTipMon, vPoDsc, nSaldos, nTotal, nTipCam, nValPerc, nPorPerc, nSubPerc, iCodVen, bEnUso, bPrint, vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP';
        $copia = sqlsrv_query(
            $conexion,
            "INSERT INTO TempGeneral (iCodDom, bActivo, $resto) SELECT ?, 1, $resto FROM TempPlano WHERE vClient = ?",
            [$sala, $cliente]
        );
        if ($copia === false) {
            $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

            return [
                'ok' => false,
                'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo registrar la mesa.')),
            ];
        }
        sqlsrv_free_stmt($copia);
        $fila = leerMesaGeneral($conexion, $cliente, $sala);
        if ($fila === null || $fila === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo registrar la mesa.'];
        }
    }
    $marca = trim((string) ($fila['vPoDsc'] ?? ''));
    if ($marca !== '' && $marca !== $ventana && pulsoVigenteDeMesa($fila)) {
        return ['ok' => true, 'editable' => false, 'mensaje' => $aviso, 'mesa' => $fila];
    }
    $actualizado = sqlsrv_query(
        $conexion,
        'UPDATE TempGeneral SET bEnUso = 1, vPoDsc = ?, vNomTer = ? WHERE iCodDoc = ?',
        [$ventana, (string) time(), (int) $fila['iCodDoc']]
    );
    if ($actualizado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo reservar la mesa.')),
        ];
    }
    sqlsrv_free_stmt($actualizado);
    $fila['uso'] = 1;
    $fila['vPoDsc'] = $ventana;

    return ['ok' => true, 'editable' => true, 'mensaje' => '', 'mesa' => $fila];
}

function ocuparMesaDePedido($conexion, int $numero, string $ventana, int $sala): array
{
    $ventana = ventanaDePedido($ventana);
    $aviso = 'La mesa esta siendo atendida.';
    if ($numero < 1 || $ventana === '') {
        return ['ok' => true, 'editable' => false, 'mensaje' => $aviso];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo reservar la mesa.'];
    }
    $mesa = asegurarMesaDePedido($conexion, $numero, $ventana, $sala);
    if (!($mesa['ok'] ?? false)) {
        sqlsrv_rollback($conexion);

        return $mesa;
    }
    sqlsrv_commit($conexion);

    return [
        'ok' => true,
        'editable' => (bool) ($mesa['editable'] ?? false),
        'mensaje' => (string) ($mesa['mensaje'] ?? ''),
    ];
}

function soltarMesaDePedido($conexion, int $numero, string $ventana, int $sala): array
{
    $ventana = ventanaDePedido($ventana);
    if ($numero < 1 || $sala < 1 || $ventana === '') {
        return ['ok' => true];
    }
    $resultado = sqlsrv_query(
        $conexion,
        "UPDATE TempGeneral SET bEnUso = 0, vPoDsc = '', vNomTer = '' WHERE vClient = ? AND iCodDom = ? AND CAST(bActivo AS int) = 1 AND vPoDsc = ?",
        ['MESA' . $numero, $sala, $ventana]
    );
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo soltar la mesa.')),
        ];
    }
    sqlsrv_free_stmt($resultado);

    return ['ok' => true];
}

function pulsarMesaDePedido($conexion, int $numero, string $ventana, int $sala): array
{
    $ventana = ventanaDePedido($ventana);
    if ($numero < 1 || $sala < 1 || $ventana === '') {
        return ['ok' => true, 'editable' => false];
    }
    $resultado = sqlsrv_query(
        $conexion,
        'UPDATE TempGeneral SET vNomTer = ? WHERE vClient = ? AND iCodDom = ? AND CAST(bActivo AS int) = 1 AND vPoDsc = ?',
        [(string) time(), 'MESA' . $numero, $sala, $ventana]
    );
    if ($resultado === false) {
        $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);

        return [
            'ok' => false,
            'mensaje' => trim((string) ($errores[0]['message'] ?? 'No se pudo confirmar la mesa.')),
        ];
    }
    $filas = sqlsrv_rows_affected($resultado);
    sqlsrv_free_stmt($resultado);

    return ['ok' => true, 'editable' => $filas !== false && $filas > 0];
}

function mesaPermiteCambios(array $fila, string $ventana): bool
{
    return (int) ($fila['uso'] ?? 0) === 1 && trim((string) ($fila['vPoDsc'] ?? '')) === ventanaDePedido($ventana);
}

function lineaDePedidoEnviada(array $fila): bool
{
    return strcasecmp(trim((string) ($fila['vDocAnt'] ?? '')), 'PRINT') === 0;
}

function marcarComandaDePedido($conexion, int $numero, string $ventana, array $items, int $sala): array
{
    if ($numero < 1 || $sala < 1) {
        return ['ok' => false, 'mensaje' => $sala < 1 ? 'La sala no es valida.' : 'La mesa no es valida.'];
    }
    $ids = [];
    foreach ($items as $item) {
        $id = (int) $item;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    if ($ids === [] || count($ids) > 40) {
        return ['ok' => false, 'mensaje' => 'No hay platos nuevos para imprimir.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo marcar la comanda.'];
    }
    $buscar = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodDoc, CAST(bEnUso AS int) AS uso, vPoDsc
         FROM TempGeneral WITH (UPDLOCK, HOLDLOCK)
         WHERE vClient = ? AND iCodDom = ? AND CAST(bActivo AS int) = 1',
        ['MESA' . $numero, $sala]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer la mesa.');
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($fila === null || $fila === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Esta mesa no esta registrada.'];
    }
    if (!mesaPermiteCambios($fila, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $marcado = sqlsrv_query(
        $conexion,
        "UPDATE TempItem SET vDocAnt = 'PRINT'
         WHERE iCodDoc = ? AND iCodItem IN ($marcadores) AND ISNULL(vDocAnt, '') <> 'PRINT'",
        array_merge([(int) $fila['iCodDoc']], array_values($ids))
    );
    if ($marcado === false) {
        return falloDeMesa($conexion, 'No se pudo marcar la comanda.');
    }
    sqlsrv_free_stmt($marcado);

    return cerrarCambioDeMesa($conexion, $numero, $sala, (int) $fila['iCodDoc']);
}

function marcarCuentaDePedido($conexion, int $numero, string $ventana, int $sala): array
{
    if ($numero < 1 || $sala < 1) {
        return ['ok' => false, 'mensaje' => $sala < 1 ? 'La sala no es valida.' : 'La mesa no es valida.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo marcar la cuenta.'];
    }
    $buscar = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodDoc, CAST(bEnUso AS int) AS uso, vPoDsc
         FROM TempGeneral WITH (UPDLOCK, HOLDLOCK)
         WHERE vClient = ? AND iCodDom = ? AND CAST(bActivo AS int) = 1',
        ['MESA' . $numero, $sala]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer la mesa.');
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($fila === null || $fila === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Esta mesa no esta registrada.'];
    }
    if (!mesaPermiteCambios($fila, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    $marcado = sqlsrv_query(
        $conexion,
        'UPDATE TempGeneral SET bPrint = 1 WHERE iCodDoc = ?',
        [(int) $fila['iCodDoc']]
    );
    if ($marcado === false) {
        return falloDeMesa($conexion, 'No se pudo marcar la cuenta.');
    }
    sqlsrv_free_stmt($marcado);
    $platos = sqlsrv_query(
        $conexion,
        "UPDATE TempItem SET vDocAnt = 'PRINT' WHERE iCodDoc = ? AND ISNULL(vDocAnt, '') <> 'PRINT'",
        [(int) $fila['iCodDoc']]
    );
    if ($platos === false) {
        return falloDeMesa($conexion, 'No se pudo marcar la cuenta.');
    }
    sqlsrv_free_stmt($platos);

    return cerrarCambioDeMesa($conexion, $numero, $sala, (int) $fila['iCodDoc']);
}

function guardarObservacionDePedido($conexion, int $numero, int $item, array $codigos, string $ventana, int $sala): array
{
    if ($sala < 1) {
        return ['ok' => false, 'mensaje' => 'La sala no es valida.'];
    }
    if ($numero < 1 || $item < 1) {
        return ['ok' => false, 'mensaje' => 'El plato no es valido.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudieron guardar las opciones.'];
    }
    $buscar = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 i.iCodDoc, i.vDocAnt, CAST(g.bEnUso AS int) AS uso, CAST(g.bPrint AS int) AS impreso, g.vPoDsc
         FROM TempItem i
         INNER JOIN TempGeneral g WITH (UPDLOCK, HOLDLOCK) ON g.iCodDoc = i.iCodDoc
         WHERE g.vClient = ? AND g.iCodDom = ? AND CAST(g.bActivo AS int) = 1 AND i.iCodItem = ?",
        ['MESA' . $numero, $sala, $item]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer el plato.');
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($fila === null || $fila === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Ese plato ya no esta en la mesa.'];
    }
    if (!mesaPermiteCambios($fila, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    if ((int) ($fila['impreso'] ?? 0) === 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa ya pidio la cuenta. No se puede modificar.'];
    }
    if (lineaDePedidoEnviada($fila)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Este plato ya fue enviado. Solo se puede eliminar.'];
    }
    $marcados = [];
    foreach ($codigos as $codigo) {
        $codigo = trim((string) $codigo);
        if ($codigo === '' || !preg_match('/^TopRest\d+_.+/i', $codigo)) {
            continue;
        }
        $opcion = sqlsrv_query(
            $conexion,
            'SELECT TOP 1 vCodigo, vDescri FROM TUTipos WHERE vCodigo = ?',
            [$codigo]
        );
        if ($opcion === false) {
            return falloDeMesa($conexion, 'No se pudo leer la opcion.');
        }
        $dato = sqlsrv_fetch_array($opcion, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($opcion);
        if ($dato === null || $dato === false) {
            sqlsrv_rollback($conexion);

            return ['ok' => false, 'mensaje' => 'Una opcion marcada ya no existe.'];
        }
        $marcados[] = [
            'codigo' => trim((string) $dato['vCodigo']),
            'nombre' => trim((string) ($dato['vDescri'] ?? '')) !== ''
                ? trim((string) $dato['vDescri'])
                : trim((string) $dato['vCodigo']),
        ];
    }
    $json = json_encode($marcados, JSON_UNESCAPED_UNICODE);
    if ($json === false || strlen($json) > 250) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Las opciones marcadas no caben en observaciones.'];
    }
    $guardado = sqlsrv_query(
        $conexion,
        'UPDATE TempItem SET vObserv = ? WHERE iCodDoc = ? AND iCodItem = ?',
        [$json, (int) $fila['iCodDoc'], $item]
    );
    if ($guardado === false) {
        return falloDeMesa($conexion, 'No se pudieron guardar las opciones.');
    }
    sqlsrv_free_stmt($guardado);

    return cerrarCambioDeMesa($conexion, $numero, $sala, (int) $fila['iCodDoc']);
}

function extraerPlatosEnMesa($conexion, int $numero, int $sala, array $platos, int $sucursal, string $ventana = '', int $usuario = -1): array
{
    if ($numero < 1 || $sala < 1) {
        return ['ok' => false, 'mensaje' => $sala < 1 ? 'La sala no es valida.' : 'La mesa no es valida.'];
    }
    if ($platos === [] || count($platos) > 40) {
        return ['ok' => false, 'mensaje' => 'Marca al menos un plato.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudieron extraer los platos.'];
    }

    $asegurada = asegurarMesaDePedido($conexion, $numero, $ventana, $sala);
    if (!($asegurada['ok'] ?? false)) {
        sqlsrv_rollback($conexion);

        return $asegurada;
    }
    $mesa = $asegurada['mesa'];
    if (!mesaPermiteCambios($mesa, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    $documento = (int) $mesa['iCodDoc'];
    $primera = (int) ($mesa['items'] ?? 0) === 0;
    $vendedor = 0;
    if ($usuario < 0) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No hay usuario para asignar el vendedor.'];
    }
    $codigo = sqlsrv_query(
        $conexion,
        'SELECT TOP 1 iCodPer FROM SGUsuario WHERE siCodUsu = ?',
        [$usuario]
    );
    if ($codigo === false) {
        return falloDeMesa($conexion, 'No se pudo leer el vendedor.');
    }
    $filaCodigo = sqlsrv_fetch_array($codigo, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($codigo);
    if ($filaCodigo === null || $filaCodigo === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'El usuario no tiene codigo de vendedor.'];
    }
    $vendedor = (int) ($filaCodigo['iCodPer'] ?? 0);
    $correlativo = sqlsrv_query(
        $conexion,
        'SELECT ISNULL(MAX(iItems), 0) AS orden FROM TempItem WITH (UPDLOCK, HOLDLOCK) WHERE iCodDoc = ?',
        [$documento]
    );
    if ($correlativo === false) {
        return falloDeMesa($conexion, 'No se pudo preparar el pedido.');
    }
    $numeros = sqlsrv_fetch_array($correlativo, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($correlativo);
    $orden = (int) ($numeros['orden'] ?? 0);

    $precioSql = "SELECT TOP 1 ISNULL(p.nPrec01, 0) AS precio
                  FROM SGUnidad u
                  INNER JOIN ARDetArt a ON a.iCodArt = u.iCodArt AND CAST(a.bActivo AS int) = 1
                  LEFT JOIN SGPrecio p ON p.iCodUnd = u.iCodUnd AND p.siCodSuc = ?
                  WHERE u.iCodArt = ? AND u.iCodUnd = ?";
    $insertarSql = "INSERT INTO TempItem (
                        iCodDoc, cCuenta, iCodPack, iCodArt, bPack, bEdit, bGratis,
                        iCodUnd, siGroup, cGroup, iItems, nCtoRpS, nCtoRpD, nCantid, nPrecList,
                        nPrecio, vDscto, nStock, nSubTot, nValIGV, bKardex, vDocAnt, vDocPos, iCodVen
                    ) VALUES (
                        ?, '', 0, ?, 0, 1, 0,
                        ?, 0, '', ?, 0, 0, 1, ?,
                        ?, '', 0, ?, 0, 1, '', '', ?
                    )";
    foreach ($platos as $plato) {
        if (!is_array($plato)) {
            sqlsrv_rollback($conexion);

            return ['ok' => false, 'mensaje' => 'Uno de los platos no es valido.'];
        }
        $articulo = (int) ($plato['articulo'] ?? 0);
        $unidad = (int) ($plato['unidad'] ?? 0);
        $precioResultado = sqlsrv_query($conexion, $precioSql, [$sucursal, $articulo, $unidad]);
        if ($precioResultado === false) {
            return falloDeMesa($conexion, 'No se pudo leer el precio del plato.');
        }
        $precioFila = sqlsrv_fetch_array($precioResultado, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($precioResultado);
        if ($precioFila === null || $precioFila === false) {
            sqlsrv_rollback($conexion);

            return ['ok' => false, 'mensaje' => 'Uno de los platos ya no esta disponible.'];
        }
        $precio = round((float) ($precioFila['precio'] ?? 0), 2);
        $orden++;
        $insertado = sqlsrv_query($conexion, $insertarSql, [$documento, $articulo, $unidad, $orden, $precio, $precio, $precio, $vendedor]);
        if ($insertado === false) {
            return falloDeMesa($conexion, 'No se pudo agregar el plato.');
        }
        sqlsrv_free_stmt($insertado);
    }

    $actualizarSql = 'UPDATE g
                      SET nTotal = ISNULL((SELECT SUM(i.nSubTot + i.nValIGV) FROM TempItem i WHERE i.iCodDoc = g.iCodDoc), 0),
                          sdFecAct = CASE WHEN ? = 1 THEN GETDATE() ELSE g.sdFecAct END,
                          iCodVen = CASE WHEN ? = 1 THEN ? ELSE g.iCodVen END,
                          bPrint = 0
                      FROM TempGeneral g
                      WHERE g.iCodDoc = ?';
    $actualizado = sqlsrv_query($conexion, $actualizarSql, [$primera ? 1 : 0, $primera ? 1 : 0, $vendedor, $documento]);
    if ($actualizado === false) {
        return falloDeMesa($conexion, 'No se pudo actualizar el total de la mesa.');
    }
    sqlsrv_free_stmt($actualizado);

    $detalle = detalleDeMesaDePedidos($conexion, $numero, $sala);
    if (!($detalle['ok'] ?? false)) {
        sqlsrv_rollback($conexion);

        return $detalle;
    }
    sqlsrv_commit($conexion);

    return $detalle;
}

function cambiarCantidadDePedido($conexion, int $numero, int $item, float $cantidad, string $ventana, int $sala): array
{
    if ($sala < 1) {
        return ['ok' => false, 'mensaje' => 'La sala no es valida.'];
    }
    if ($numero < 1 || $item < 1 || $cantidad < 1 || $cantidad > 999) {
        return ['ok' => false, 'mensaje' => 'La cantidad no es valida.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo cambiar la cantidad.'];
    }
    $buscar = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 i.iCodDoc, i.nCantid, i.nPrecio, i.nValIGV, i.vDocAnt, CAST(g.bEnUso AS int) AS uso, CAST(g.bPrint AS int) AS impreso, g.vPoDsc
         FROM TempItem i
         INNER JOIN TempGeneral g WITH (UPDLOCK, HOLDLOCK) ON g.iCodDoc = i.iCodDoc
         WHERE g.vClient = ? AND g.iCodDom = ? AND CAST(g.bActivo AS int) = 1 AND i.iCodItem = ?",
        ['MESA' . $numero, $sala, $item]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer el plato.');
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($fila === null || $fila === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Ese plato ya no esta en la mesa.'];
    }
    if (!mesaPermiteCambios($fila, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    if ((int) ($fila['impreso'] ?? 0) === 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa ya pidio la cuenta. No se puede modificar.'];
    }
    if (lineaDePedidoEnviada($fila)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Este plato ya fue enviado. Solo se puede eliminar.'];
    }
    $anterior = (float) ($fila['nCantid'] ?? 0);
    $igv = $anterior > 0 ? round((float) ($fila['nValIGV'] ?? 0) * $cantidad / $anterior, 2) : 0.0;
    $subtotal = round((float) ($fila['nPrecio'] ?? 0) * $cantidad, 2);
    $actualizado = sqlsrv_query(
        $conexion,
        'UPDATE TempItem SET nCantid = ?, nSubTot = ?, nValIGV = ? WHERE iCodDoc = ? AND iCodItem = ?',
        [$cantidad, $subtotal, $igv, (int) $fila['iCodDoc'], $item]
    );
    if ($actualizado === false) {
        return falloDeMesa($conexion, 'No se pudo cambiar la cantidad.');
    }
    sqlsrv_free_stmt($actualizado);

    return cerrarCambioDeMesa($conexion, $numero, $sala, (int) $fila['iCodDoc']);
}

function eliminarPlatoDePedido($conexion, int $numero, int $item, string $ventana, int $sala): array
{
    if ($sala < 1) {
        return ['ok' => false, 'mensaje' => 'La sala no es valida.'];
    }
    if ($numero < 1 || $item < 1) {
        return ['ok' => false, 'mensaje' => 'El plato no es valido.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo eliminar el plato.'];
    }
    $buscar = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 i.iCodDoc, CAST(g.bEnUso AS int) AS uso, CAST(g.bPrint AS int) AS impreso, g.vPoDsc
         FROM TempItem i
         INNER JOIN TempGeneral g WITH (UPDLOCK, HOLDLOCK) ON g.iCodDoc = i.iCodDoc
         WHERE g.vClient = ? AND g.iCodDom = ? AND CAST(g.bActivo AS int) = 1 AND i.iCodItem = ?",
        ['MESA' . $numero, $sala, $item]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer el plato.');
    }
    $fila = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($fila === null || $fila === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Ese plato ya no esta en la mesa.'];
    }
    if (!mesaPermiteCambios($fila, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    if ((int) ($fila['impreso'] ?? 0) === 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa ya pidio la cuenta. No se puede eliminar.'];
    }
    $borrado = sqlsrv_query(
        $conexion,
        'DELETE FROM TempItem WHERE iCodDoc = ? AND iCodItem = ?',
        [(int) $fila['iCodDoc'], $item]
    );
    if ($borrado === false) {
        return falloDeMesa($conexion, 'No se pudo eliminar el plato.');
    }
    sqlsrv_free_stmt($borrado);

    return cerrarCambioDeMesa($conexion, $numero, $sala, (int) $fila['iCodDoc']);
}

function cerrarCambioDeMesa($conexion, int $numero, int $sala, int $documento): array
{
    $total = sqlsrv_query(
        $conexion,
        'UPDATE TempGeneral
         SET nTotal = ISNULL((SELECT SUM(i.nSubTot + i.nValIGV) FROM TempItem i WHERE i.iCodDoc = TempGeneral.iCodDoc), 0)
         WHERE iCodDoc = ?',
        [$documento]
    );
    if ($total === false) {
        return falloDeMesa($conexion, 'No se pudo actualizar el total de la mesa.');
    }
    sqlsrv_free_stmt($total);
    $detalle = detalleDeMesaDePedidos($conexion, $numero, $sala);
    if (!($detalle['ok'] ?? false)) {
        sqlsrv_rollback($conexion);

        return $detalle;
    }
    sqlsrv_commit($conexion);

    return $detalle;
}

function falloDeMesa($conexion, string $mensaje): array
{
    $errores = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    sqlsrv_rollback($conexion);
    $detalle = trim((string) ($errores[0]['message'] ?? ''));

    return ['ok' => false, 'mensaje' => $detalle !== '' ? $detalle : $mensaje];
}

function numeroDeNotaDeVenta(int $numero): string
{
    $texto = (string) max(0, $numero);
    if (strlen($texto) >= 11) {
        return $texto;
    }

    return str_pad($texto, 11, '0', STR_PAD_LEFT);
}

function textoDeObservacionPedido(string $valor): string
{
    $valor = trim($valor);
    if ($valor === '' || $valor[0] !== '[') {
        return $valor;
    }
    $lista = json_decode($valor, true);
    if (!is_array($lista)) {
        return $valor;
    }
    $nombres = [];
    foreach ($lista as $item) {
        if (is_string($item) && trim($item) !== '') {
            $nombres[] = trim($item);
            continue;
        }
        if (!is_array($item)) {
            continue;
        }
        $nombre = trim((string) ($item['nombre'] ?? $item['codigo'] ?? ''));
        if ($nombre !== '') {
            $nombres[] = $nombre;
        }
    }
    $texto = implode(', ', $nombres);

    return $texto !== '' ? $texto : $valor;
}

function emitirNotaDeVentaDeMesa($conexion, int $numero, string $ventana, int $sucursal, int $empresa, int $usuario, string $nombreUsuario, int $sala): array
{
    if ($numero < 1 || $sala < 1) {
        return ['ok' => false, 'mensaje' => $sala < 1 ? 'La sala no es valida.' : 'La mesa no es valida.'];
    }
    if ($sucursal < 1) {
        return ['ok' => false, 'mensaje' => 'No hay sede para la nota de venta.'];
    }
    if (!sqlsrv_begin_transaction($conexion)) {
        return ['ok' => false, 'mensaje' => 'No se pudo generar la nota de venta.'];
    }

    $menu = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 CAST(ClaseDoc AS int) AS clase, CAST(TipoDoc AS int) AS tipo
         FROM OpcionesMenu
         WHERE Usuario = 'ROOT' AND CAST(bActivo AS int) = 1
           AND CAST(ClaseDoc AS int) = 1 AND CAST(TipoDoc AS int) = 913"
    );
    if ($menu === false) {
        return falloDeMesa($conexion, 'No se pudo leer la nota de venta.');
    }
    $opcion = sqlsrv_fetch_array($menu, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($menu);
    if ($opcion === null || $opcion === false || (int) $opcion['clase'] !== 1 || (int) $opcion['tipo'] !== 913) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No esta configurada la nota de venta en OpcionesMenu.'];
    }

    $buscar = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 g.iCodDoc, CAST(g.bEnUso AS int) AS uso, CAST(g.bPrint AS int) AS impreso, g.vPoDsc,
                g.iCodExt, g.iCodPer, g.iCodDom, CAST(g.siTipCon AS int) AS siTipCon, CAST(g.siCredit AS int) AS siCredit,
                g.vClient, g.vDirecc, g.vDocIDE, g.nDscTot, g.nExoner, g.nValIGV, g.nPorIGV, g.nInafec,
                CAST(g.siTipIGV AS int) AS siTipIGV, CAST(g.siTipMon AS int) AS siTipMon,
                g.nSaldos, g.nTotal, g.nTipCam, g.nValPerc, g.nPorPerc, g.nSubPerc, g.iCodVen,
                (SELECT COUNT(*) FROM TempItem x WHERE x.iCodDoc = g.iCodDoc) AS items
         FROM TempGeneral g WITH (UPDLOCK, HOLDLOCK)
         WHERE g.vClient = ? AND g.iCodDom = ? AND CAST(g.bActivo AS int) = 1",
        ['MESA' . $numero, $sala]
    );
    if ($buscar === false) {
        return falloDeMesa($conexion, 'No se pudo leer la mesa.');
    }
    $mesa = sqlsrv_fetch_array($buscar, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($buscar);
    if ($mesa === null || $mesa === false) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Esta mesa no esta registrada.'];
    }
    if (!mesaPermiteCambios($mesa, $ventana)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'La mesa esta siendo atendida.'];
    }
    if ((int) ($mesa['impreso'] ?? 0) !== 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'Primero hay que pedir la cuenta.'];
    }
    if ((int) ($mesa['items'] ?? 0) < 1) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No hay platos para la nota de venta.'];
    }

    $serieBuscada = sqlsrv_query(
        $conexion,
        "SELECT TOP 1 iSerie, iNumDoc
         FROM SGSeries WITH (UPDLOCK, HOLDLOCK)
         WHERE siCodSuc = ? AND siClsDoc = 1 AND siTipDoc = 913 AND CAST(bVisible AS int) = 1
         ORDER BY CAST(bDefault AS int) DESC, iSerie",
        [$sucursal]
    );
    if ($serieBuscada === false) {
        return falloDeMesa($conexion, 'No se pudo leer la serie de la nota de venta.');
    }
    $serieFila = sqlsrv_fetch_array($serieBuscada, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($serieBuscada);
    $serie = trim((string) ($serieFila['iSerie'] ?? ''));
    if ($serieFila === null || $serieFila === false || $serie === '') {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No hay serie configurada para la nota de venta.'];
    }

    $ultimo = sqlsrv_query(
        $conexion,
        "SELECT ISNULL(MAX(CASE WHEN vNumDoc NOT LIKE '%[^0-9]%' AND LTRIM(RTRIM(vNumDoc)) <> '' THEN CAST(vNumDoc AS int) ELSE 0 END), 0) AS numero
         FROM DVGeneral WITH (UPDLOCK, HOLDLOCK)
         WHERE siCodSuc = ? AND vTipDoc = '913' AND vSerie = ?",
        [$sucursal, $serie]
    );
    if ($ultimo === false) {
        return falloDeMesa($conexion, 'No se pudo leer el correlativo.');
    }
    $ultimoFila = sqlsrv_fetch_array($ultimo, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($ultimo);
    $correlativo = max((int) ($serieFila['iNumDoc'] ?? 0), (int) ($ultimoFila['numero'] ?? 0)) + 1;
    if ($correlativo > 99999999999) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'El correlativo de la nota de venta ya no tiene espacio.'];
    }
    $numeroDoc = numeroDeNotaDeVenta($correlativo);
    $codigo = 'DV' . $sucursal . '913' . $serie . $numeroDoc;
    if (strlen($codigo) > 50) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No se pudo armar el codigo de la nota de venta.'];
    }

    if ($empresa < 1) {
        $empresaBuscada = sqlsrv_query(
            $conexion,
            'SELECT TOP 1 iCodEmp FROM SGSucsal WHERE siCodSuc = ? ORDER BY iCodEmp',
            [$sucursal]
        );
        if ($empresaBuscada === false) {
            return falloDeMesa($conexion, 'No se pudo leer la empresa.');
        }
        $empresaFila = sqlsrv_fetch_array($empresaBuscada, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($empresaBuscada);
        $empresa = (int) ($empresaFila['iCodEmp'] ?? 0);
    }

    $cliente = substr(trim((string) ($mesa['vClient'] ?? '')), 0, 100);
    $direccion = substr(trim((string) ($mesa['vDirecc'] ?? '')), 0, 200);
    $documentoIde = substr(trim((string) ($mesa['vDocIDE'] ?? '')), 0, 50);
    $nombreUsuario = substr(trim($nombreUsuario), 0, 30);
    $cabecera = sqlsrv_query(
        $conexion,
        "INSERT INTO DVGeneral (
            vCodDV, iCodEmp, iCodExt, iCodPer, iCodDom, siCodSuc, siCodUsu, siTipEst, siTipStk, bActivo, vTipOpe, vTipDoc,
            siTipDes, siTipCon, siCredit, vSerie, vNumDoc, vClient, vDirecc, sdFecDoc, sdFecReg, sdFecVen, sdFecCan, vDocIDE,
            nDscTot, nCargo, nExoner, nValIGV, nPorIGV, nInafec, siTipIGV, siTipMon, siTipCar, vPoDsc, nSaldos, nTotal,
            nTipCam, nValPerc, nPorPerc, nSubPerc, iCodVen, bPrint, vNomUsu, sdFecAct, vNomTer, vNumSer, vNumIP, F1
         ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, 1, 0, 1, '', '913',
            0, ?, ?, ?, ?, ?, ?, CAST(GETDATE() AS smalldatetime), GETDATE(), CAST(GETDATE() AS smalldatetime), CAST(GETDATE() AS smalldatetime), ?,
            ?, 0, ?, ?, ?, ?, ?, ?, 0, '', ?, ?,
            ?, ?, ?, ?, ?, 0, ?, GETDATE(), '', '', '', 1
         )",
        [
            $codigo,
            $empresa,
            (int) ($mesa['iCodExt'] ?? 0),
            (int) ($mesa['iCodPer'] ?? 0),
            0,
            $sucursal,
            $usuario,
            (int) ($mesa['siTipCon'] ?? 0),
            (int) ($mesa['siCredit'] ?? 0),
            $serie,
            $numeroDoc,
            $cliente,
            $direccion,
            $documentoIde,
            round((float) ($mesa['nDscTot'] ?? 0), 2),
            round((float) ($mesa['nExoner'] ?? 0), 2),
            round((float) ($mesa['nValIGV'] ?? 0), 2),
            round((float) ($mesa['nPorIGV'] ?? 0), 2),
            round((float) ($mesa['nInafec'] ?? 0), 2),
            (int) ($mesa['siTipIGV'] ?? 0),
            (int) ($mesa['siTipMon'] ?? 0),
            round((float) ($mesa['nSaldos'] ?? 0), 2),
            round((float) ($mesa['nTotal'] ?? 0), 2),
            round((float) ($mesa['nTipCam'] ?? 0), 3),
            round((float) ($mesa['nValPerc'] ?? 0), 2),
            round((float) ($mesa['nPorPerc'] ?? 0), 2),
            round((float) ($mesa['nSubPerc'] ?? 0), 2),
            (int) ($mesa['iCodVen'] ?? 0),
            $nombreUsuario,
        ]
    );
    if ($cabecera === false) {
        return falloDeMesa($conexion, 'No se pudo guardar la nota de venta.');
    }
    sqlsrv_free_stmt($cabecera);

    $items = sqlsrv_query(
        $conexion,
        "SELECT iCodArt, iCodUnd, iCodPack, CAST(bPack AS int) AS bPack, CAST(bEdit AS int) AS bEdit, CAST(bGratis AS int) AS bGratis,
                CAST(siGroup AS int) AS siGroup, cGroup, CAST(iItems AS int) AS iItems, nCtoRpS, nCtoRpD, nCantid, nPrecio, vDscto, nStock,
                nSubTot, nValIGV, CAST(bKardex AS int) AS bKardex, iCodVen, vObserv
         FROM TempItem WITH (UPDLOCK, HOLDLOCK)
         WHERE iCodDoc = ?
         ORDER BY iItems, iCodItem",
        [(int) $mesa['iCodDoc']]
    );
    if ($items === false) {
        return falloDeMesa($conexion, 'No se pudieron leer los platos.');
    }
    $lineas = [];
    while ($linea = sqlsrv_fetch_array($items, SQLSRV_FETCH_ASSOC)) {
        $lineas[] = $linea;
    }
    sqlsrv_free_stmt($items);
    if ($lineas === []) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No hay platos para la nota de venta.'];
    }
    $usados = [];
    $renumerar = false;
    foreach ($lineas as $linea) {
        $orden = (int) ($linea['iItems'] ?? 0);
        if ($orden < 1 || $orden > 255 || isset($usados[$orden])) {
            $renumerar = true;
            break;
        }
        $usados[$orden] = true;
    }
    if ($renumerar) {
        $orden = 1;
        foreach ($lineas as $indice => $linea) {
            $lineas[$indice]['iItems'] = $orden;
            $orden++;
        }
    }

    foreach ($lineas as $linea) {
        $orden = (int) $linea['iItems'];
        $codigoItem = $codigo . $orden;
        $guardado = sqlsrv_query(
            $conexion,
            "INSERT INTO DVItem (
                vCodItV, vCodDV, cCuenta, iCodPack, iCodArt, iCodUnd, bPack, bEdit, bGratis, siGroup, cGroup, iItems,
                nCtoRpS, nCtoRpD, nCtoPrS, nCtoPrD, nCantid, nKardex, tiPrecio, nPrecio, vDscto, nStock, nSubTot, nValIGV,
                bKardex, vDocAnt, vDocPos, iCodVen, F1
             ) VALUES (
                ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, 0, 0, ?, 0, 0, ?, ?, ?, ?, ?,
                ?, '', '', ?, 1
             )",
            [
                $codigoItem,
                $codigo,
                (int) ($linea['iCodPack'] ?? 0),
                (int) ($linea['iCodArt'] ?? 0),
                (int) ($linea['iCodUnd'] ?? 0),
                (int) ($linea['bPack'] ?? 0),
                (int) ($linea['bEdit'] ?? 0),
                (int) ($linea['bGratis'] ?? 0),
                (int) ($linea['siGroup'] ?? 0),
                substr(trim((string) ($linea['cGroup'] ?? '')), 0, 50),
                $orden,
                round((float) ($linea['nCtoRpS'] ?? 0), 6),
                round((float) ($linea['nCtoRpD'] ?? 0), 6),
                round((float) ($linea['nCantid'] ?? 0), 3),
                round((float) ($linea['nPrecio'] ?? 0), 6),
                substr(trim((string) ($linea['vDscto'] ?? '')), 0, 30),
                round((float) ($linea['nStock'] ?? 0), 3),
                round((float) ($linea['nSubTot'] ?? 0), 2),
                round((float) ($linea['nValIGV'] ?? 0), 2),
                (int) ($linea['bKardex'] ?? 0),
                (int) ($linea['iCodVen'] ?? 0),
            ]
        );
        if ($guardado === false) {
            return falloDeMesa($conexion, 'No se pudo guardar un plato de la nota de venta.');
        }
        sqlsrv_free_stmt($guardado);

        $observacion = substr(textoDeObservacionPedido((string) ($linea['vObserv'] ?? '')), 0, 1000);
        if ($observacion === '') {
            continue;
        }
        $extra = sqlsrv_query(
            $conexion,
            "INSERT INTO ExtraItem (
                iCodDoc, vCodItem, tiClsDoc, vDLItem, iCodLote, siItem, vRefere, vObserv,
                Kilometraje, CostoTn, PesoReal, PesoPactado, Ruta1, Ruta2, F1
             ) VALUES (?, ?, 1, '', 0, ?, '', ?, 0, 0, 0, 0, 0, 0, 1)",
            [$codigo, $codigoItem, $orden, $observacion]
        );
        if ($extra === false) {
            return falloDeMesa($conexion, 'No se pudo guardar la observacion del plato.');
        }
        sqlsrv_free_stmt($extra);
    }

    $serieActualizada = sqlsrv_query(
        $conexion,
        'UPDATE SGSeries SET iNumDoc = ? WHERE siCodSuc = ? AND siClsDoc = 1 AND siTipDoc = 913 AND iSerie = ?',
        [$correlativo, $sucursal, $serie]
    );
    if ($serieActualizada === false) {
        return falloDeMesa($conexion, 'No se pudo actualizar la serie.');
    }
    sqlsrv_free_stmt($serieActualizada);

    $cerrada = sqlsrv_query(
        $conexion,
        "UPDATE TempGeneral
         SET bActivo = 0, bEnUso = 0, vPoDsc = '', vNomTer = ''
         WHERE iCodDoc = ?",
        [(int) $mesa['iCodDoc']]
    );
    if ($cerrada === false) {
        return falloDeMesa($conexion, 'No se pudo cerrar la mesa.');
    }
    sqlsrv_free_stmt($cerrada);

    $detalle = detalleDeMesaDePedidos($conexion, $numero, $sala);
    if (!($detalle['ok'] ?? false)) {
        sqlsrv_rollback($conexion);

        return $detalle;
    }
    if (!sqlsrv_commit($conexion)) {
        sqlsrv_rollback($conexion);

        return ['ok' => false, 'mensaje' => 'No se pudo generar la nota de venta.'];
    }

    $detalle['mensaje'] = 'Nota de venta ' . $serie . '-' . $correlativo . '. La mesa quedo libre.';
    $detalle['documento'] = [
        'id' => $codigo,
        'serie' => $serie,
        'numero' => $correlativo,
    ];

    return $detalle;
}
