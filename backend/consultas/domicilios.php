<?php

function listarDomicilios($conexion, int $persona): array
{
    if ($persona < 1) {
        return [];
    }

    $sql = 'SELECT iCodDom, vDescri, vNro, vInt, vRefere, CAST(bActivo AS int) AS bActivo
            FROM PEDomPer
            WHERE iCodPer = ?
            ORDER BY tiOrden, iCodDom';
    $resultado = sqlsrv_query($conexion, $sql, [$persona]);
    if ($resultado === false) {
        return [];
    }

    $filas = [];
    while ($fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC)) {
        $filas[] = [
            'id' => (int) $fila['iCodDom'],
            'descripcion' => trim((string) ($fila['vDescri'] ?? '')),
            'numero' => trim((string) ($fila['vNro'] ?? '')),
            'interior' => trim((string) ($fila['vInt'] ?? '')),
            'referencia' => trim((string) ($fila['vRefere'] ?? '')),
            'activo' => $fila['bActivo'] === null || (int) $fila['bActivo'] === 1,
        ];
    }
    sqlsrv_free_stmt($resultado);

    return $filas;
}

function direccionesDeEntrada(array $entrada): array
{
    $filas = $entrada['direcciones'] ?? [];
    if (!is_array($filas)) {
        return [];
    }

    $salida = [];
    foreach ($filas as $fila) {
        if (!is_array($fila)) {
            continue;
        }
        $id = (int) ($fila['id'] ?? 0);
        $direccion = [
            'id' => $id > 0 ? $id : 0,
            'descripcion' => textoMayusculas($fila['descripcion'] ?? '', 150),
            'numero' => textoMayusculas($fila['numero'] ?? '', 10),
            'interior' => textoMayusculas($fila['interior'] ?? '', 10),
            'referencia' => textoMayusculas($fila['referencia'] ?? '', 100),
            'activo' => isset($fila['activo']) && (string) $fila['activo'] === '1',
        ];
        $vacia = $direccion['id'] === 0
            && $direccion['descripcion'] === ''
            && $direccion['numero'] === ''
            && $direccion['interior'] === ''
            && $direccion['referencia'] === '';
        if ($vacia) {
            continue;
        }
        $salida[] = $direccion;
    }

    return $salida;
}

function validarDirecciones(array $direcciones): array
{
    if ($direcciones === []) {
        return ['Agrega al menos una direccion.'];
    }
    if (count($direcciones) > 30) {
        return ['Puedes guardar hasta 30 direcciones por registro.'];
    }

    $errores = [];
    $ids = [];
    foreach ($direcciones as $indice => $direccion) {
        $numero = $indice + 1;
        if ($direccion['descripcion'] === '') {
            $errores[] = 'Indica la direccion de la fila ' . $numero . '.';
        }
        if ($direccion['id'] > 0) {
            if (isset($ids[$direccion['id']])) {
                $errores[] = 'Hay una direccion repetida en el formulario.';
            }
            $ids[$direccion['id']] = true;
        }
    }

    return $errores;
}

function guardarDomicilios($conexion, int $persona, array $direcciones, string $usuario): array
{
    if (!sqlsrv_begin_transaction($conexion)) {
        return falloDeArticulo($conexion, 'No se pudieron guardar las direcciones.', 'domicilios.guardar', $usuario, false);
    }

    $orden = 1;
    foreach ($direcciones as $direccion) {
        $parametros = [
            $orden,
            $direccion['descripcion'],
            $direccion['numero'],
            $direccion['interior'],
            $direccion['referencia'],
            $direccion['activo'] ? 1 : 0,
        ];
        if ($direccion['id'] > 0) {
            $sql = 'UPDATE PEDomPer
                    SET tiOrden = ?, vDescri = ?, vNro = ?, vInt = ?, vRefere = ?, bActivo = ?
                    WHERE iCodDom = ? AND iCodPer = ?';
            $resultado = sqlsrv_query($conexion, $sql, array_merge($parametros, [$direccion['id'], $persona]));
            if ($resultado === false) {
                return falloDeArticulo($conexion, 'No se pudieron guardar las direcciones.', 'domicilios.guardar', $usuario, true);
            }
            $cambiadas = sqlsrv_rows_affected($resultado);
            sqlsrv_free_stmt($resultado);
            if ($cambiadas === false || $cambiadas < 1) {
                sqlsrv_rollback($conexion);

                return ['ok' => false, 'mensaje' => 'Una direccion no pertenece a este registro.'];
            }
        } else {
            $codigo = siguienteDomicilio($conexion);
            if ($codigo === null) {
                sqlsrv_rollback($conexion);

                return ['ok' => false, 'mensaje' => 'No se pudo asignar el codigo de la direccion.'];
            }
            $sql = 'INSERT INTO PEDomPer (iCodDom, iCodPer, tiOrden, siTipDom, vDescri, vNro, vInt, vRefere, bActivo)
                    VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?)';
            $resultado = sqlsrv_query($conexion, $sql, array_merge([$codigo, $persona], $parametros));
            if ($resultado === false) {
                return falloDeArticulo($conexion, 'No se pudieron guardar las direcciones.', 'domicilios.guardar', $usuario, true);
            }
            sqlsrv_free_stmt($resultado);
        }
        $orden++;
    }

    if (!sqlsrv_commit($conexion)) {
        return falloDeArticulo($conexion, 'No se pudieron guardar las direcciones.', 'domicilios.guardar', $usuario, true);
    }

    return ['ok' => true];
}

function siguienteDomicilio($conexion): ?int
{
    $sql = 'SELECT ISNULL(MAX(iCodDom), 0) + 1 AS siguiente FROM PEDomPer WITH (UPDLOCK, HOLDLOCK)';
    $resultado = sqlsrv_query($conexion, $sql);
    if ($resultado === false) {
        return null;
    }
    $fila = sqlsrv_fetch_array($resultado, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($resultado);
    $codigo = (int) ($fila['siguiente'] ?? 0);
    if ($codigo < 1 || $codigo > 2147483647) {
        return null;
    }

    return $codigo;
}
