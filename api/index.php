<?php

require dirname(__DIR__) . '/backend/cargar.php';

$ruta = trim((string) ($_GET['ruta'] ?? ''));
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$entrada = entradaJson();
$publico = $ruta === 'sesion' && $metodo === 'POST' && (($entrada['accion'] ?? '') !== 'salir');

if (!$publico && usuarioActual() === null) {
    $inactiva = !empty($GLOBALS['sesion_inactiva']);
    $respuesta = respuestaError($inactiva ? 'La sesion se cerro por inactividad.' : 'Debes iniciar sesion.', 401);
    $respuesta['cuerpo']['inactiva'] = $inactiva;
    responder($respuesta);
}

if ($ruta === 'sesion' && $metodo === 'POST' && (($entrada['accion'] ?? '') === 'salir')) {
    responder(AutenticacionControlador::salir($entrada));
}

if ($ruta === 'sesion' && $metodo === 'POST') {
    responder(AutenticacionControlador::entrar($entrada));
}

$usuario = usuarioActual();

if ($ruta === 'menu' && $metodo === 'GET') {
    responder(MenuControlador::arbol());
}

if ($ruta === 'panel' && $metodo === 'GET') {
    responder(PanelControlador::resumen());
}

if ($ruta === 'opcion' && $metodo === 'GET') {
    responder(OpcionControlador::mostrar((string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'personas-pdf' && $metodo === 'GET') {
    responder(PersonasControlador::pdf($_GET));
}

if ($ruta === 'personas' && $metodo === 'GET' && (int) ($_GET['id'] ?? 0) > 0) {
    responder(PersonasControlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'personas' && $metodo === 'GET') {
    responder(PersonasControlador::listar($_GET));
}

if ($ruta === 'personas' && $metodo === 'POST' && (int) ($entrada['id'] ?? 0) > 0) {
    responder(PersonasControlador::actualizar((int) $entrada['id'], $entrada, $usuario));
}

if ($ruta === 'personas' && $metodo === 'POST') {
    responder(PersonasControlador::crear($entrada, $usuario));
}

if ($ruta === 'usuarios' && $metodo === 'GET' && array_key_exists('id', $_GET) && $_GET['id'] !== '') {
    responder(UsuariosControlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'usuarios' && $metodo === 'GET') {
    responder(UsuariosControlador::listar($_GET, (int) ($usuario['id'] ?? -1)));
}

if ($ruta === 'usuarios' && $metodo === 'POST' && array_key_exists('id', $entrada) && $entrada['id'] !== '') {
    responder(UsuariosControlador::actualizar((int) $entrada['id'], $entrada, $usuario));
}

if ($ruta === 'usuarios' && $metodo === 'POST') {
    responder(UsuariosControlador::crear($entrada, $usuario));
}

if ($ruta === 'empresas' && $metodo === 'GET' && array_key_exists('id', $_GET) && $_GET['id'] !== '') {
    responder(EmpresasControlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'empresas' && $metodo === 'GET') {
    responder(EmpresasControlador::listar($_GET));
}

if ($ruta === 'empresas' && $metodo === 'POST' && array_key_exists('id', $entrada) && $entrada['id'] !== '') {
    responder(EmpresasControlador::actualizar((int) $entrada['id'], $entrada));
}

if ($ruta === 'empresas' && $metodo === 'POST') {
    responder(EmpresasControlador::crear($entrada));
}

if ($ruta === 'sucursales' && $metodo === 'GET' && array_key_exists('id', $_GET) && $_GET['id'] !== '') {
    responder(SucursalesControlador::obtener((int) ($_GET['empresa'] ?? -1), (int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'sucursales' && $metodo === 'GET') {
    responder(SucursalesControlador::listar($_GET));
}

if ($ruta === 'sucursales' && $metodo === 'POST' && array_key_exists('id', $entrada) && $entrada['id'] !== '') {
    responder(SucursalesControlador::actualizar((int) $entrada['id'], $entrada, $usuario));
}

if ($ruta === 'sucursales' && $metodo === 'POST') {
    responder(SucursalesControlador::crear($entrada, $usuario));
}

if ($ruta === 'nivel1' && $metodo === 'GET' && array_key_exists('id', $_GET) && $_GET['id'] !== '') {
    responder(Nivel1Controlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'nivel1' && $metodo === 'GET') {
    responder(Nivel1Controlador::listar($_GET));
}

if ($ruta === 'nivel1' && $metodo === 'POST' && array_key_exists('id', $entrada) && $entrada['id'] !== '') {
    responder(Nivel1Controlador::actualizar((int) $entrada['id'], $entrada));
}

if ($ruta === 'nivel1' && $metodo === 'POST') {
    responder(Nivel1Controlador::crear($entrada));
}

if ($ruta === 'nivel2' && $metodo === 'GET' && array_key_exists('id', $_GET) && $_GET['id'] !== '') {
    responder(Nivel2Controlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'nivel2' && $metodo === 'GET') {
    responder(Nivel2Controlador::listar($_GET));
}

if ($ruta === 'nivel2' && $metodo === 'POST' && array_key_exists('id', $entrada) && $entrada['id'] !== '') {
    responder(Nivel2Controlador::actualizar((int) $entrada['id'], $entrada));
}

if ($ruta === 'nivel2' && $metodo === 'POST') {
    responder(Nivel2Controlador::crear($entrada));
}

if ($ruta === 'articulos' && $metodo === 'GET' && (int) ($_GET['id'] ?? 0) > 0) {
    responder(ArticulosControlador::obtener((int) $_GET['id'], (string) ($_GET['opcion'] ?? '')));
}

if ($ruta === 'articulos' && $metodo === 'GET') {
    responder(ArticulosControlador::listar($_GET));
}

if ($ruta === 'articulos' && $metodo === 'POST' && (int) ($entrada['id'] ?? 0) > 0) {
    responder(ArticulosControlador::actualizar((int) $entrada['id'], $entrada, $usuario));
}

if ($ruta === 'articulos' && $metodo === 'POST') {
    responder(ArticulosControlador::crear($entrada, $usuario));
}

if ($ruta === 'tipcam' && $metodo === 'GET') {
    responder(TipCamControlador::listar($_GET));
}

responder(respuestaError('Ruta no disponible.', 404));
