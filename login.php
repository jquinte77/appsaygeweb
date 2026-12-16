<?php

require __DIR__ . '/backend/cargar.php';

iniciarSesion();

if (($_GET['inactivo'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    cerrarSesion();
    iniciarSesion();
    $_SESSION['aviso_login'] = 'La sesion se cerro por inactividad.';
    header('Location: ' . rutaPublica('login.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && usuarioActual() !== null) {
    header('Location: ' . rutaPublica(sedeActual() === null ? 'sede.php' : 'index.php'));
    exit;
}

$error = '';
$aviso = false;
$esperaCodigo = false;
$usuario = '';
$empresa = '';
$conexion = conectarSqlServer();
if ($conexion['ok']) {
    $empresa = nombreDeEmpresaVisible($conexion['conexion']);
} elseif (!function_exists('sqlsrv_connect')) {
    $error = (string) $conexion['mensaje'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $resultado = AutenticacionControlador::entrar($_POST);
    if ($resultado['cuerpo']['ok'] ?? false) {
        header('Location: ' . rutaPublica('sede.php'));
        exit;
    }
    $error = $resultado['cuerpo']['mensaje'] ?? 'No se pudo entrar.';
    $aviso = !empty($resultado['cuerpo']['aviso']);
    $esperaCodigo = !empty($resultado['cuerpo']['espera_codigo']);
}

if ($error === '' && !empty($_SESSION['aviso_login'])) {
    $error = (string) $_SESSION['aviso_login'];
    unset($_SESSION['aviso_login']);
}

require __DIR__ . '/frontend/vistas/login.php';
