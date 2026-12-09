<?php

require __DIR__ . '/backend/cargar.php';

iniciarSesion();

$porInactividad = ($_GET['inactivo'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST';
if ($porInactividad && (usuarioActual() !== null || !empty($GLOBALS['sesion_inactiva']))) {
    cerrarSesion();
}

if (!$porInactividad && usuarioActual() !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . rutaPublica(sedeActual() === null ? 'sede.php' : 'index.php'));
    exit;
}

$error = '';
$usuario = '';
$empresa = '';
$conexion = conectarSqlServer();
if ($conexion['ok']) {
    $empresa = nombreDeEmpresaVisible($conexion['conexion']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $resultado = AutenticacionControlador::entrar($_POST);
    if ($resultado['cuerpo']['ok'] ?? false) {
        header('Location: ' . rutaPublica('sede.php'));
        exit;
    }
    $error = $resultado['cuerpo']['mensaje'] ?? 'No se pudo entrar.';
}

if ($error === '' && ($porInactividad || !empty($GLOBALS['sesion_inactiva']))) {
    $error = 'La sesion se cerro por inactividad.';
}

require __DIR__ . '/frontend/vistas/login.php';
