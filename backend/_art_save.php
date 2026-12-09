<?php
require_once __DIR__ . '/cargar.php';
$base = conectarSqlServer();
$c = $base['conexion'];
sqlsrv_begin_transaction($c);
$antes = contarArticulos($c, '', []);
$datos = datosDeArticulo([
    'nivel1' => '0',
    'sucursal' => '1',
    'alterno' => 'ZZ',
    'descripcion' => 'PRUEBA ARTICULO',
    'corta' => 'PRUEBA',
    'activo' => '1',
], true);
$nuevo = crearArticulo($c, $datos, 'ROOT');
$leido = $nuevo['ok'] ? buscarArticulo($c, $nuevo['id']) : null;
$datos['descripcion'] = 'PRUEBA ARTICULO B';
$cambio = $nuevo['ok'] ? modificarArticulo($c, $nuevo['id'], $datos, 'ROOT') : ['ok' => false];
$durante = contarArticulos($c, '', []);
sqlsrv_rollback($c);
$final = contarArticulos($c, '', []);
echo 'antes=', $antes,
    ' nuevo=', (int) ($nuevo['ok'] ?? 0), ' id=', $nuevo['id'] ?? '',
    ' nivel=', $leido['datos']['nivel1'] ?? '',
    ' cambio=', (int) ($cambio['ok'] ?? 0),
    ' durante=', $durante,
    ' final=', $final,
    ' msg=', $nuevo['mensaje'] ?? '', PHP_EOL;
sqlsrv_close($c);
