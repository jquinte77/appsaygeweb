<?php

require __DIR__ . '/backend/cargar.php';

$usuarioSesion = exigirLogin();
$documento = documentoAbierto();
if ($documento !== '') {
    $_SESSION['aviso_sede'] = 'No se puede cambiar de sede mientras el documento esta abierto.';
    header('Location: ' . $documento);
    exit;
}
$catalogo = sedeBloqueada();
if ($catalogo !== '') {
    $_SESSION['aviso_sede'] = 'No se puede cambiar de sede en el catalogo de reportes.';
    header('Location: ' . $catalogo);
    exit;
}

if (sedeActual() !== null && $_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['cambiar'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$empresa = '';
$conexion = conectarSqlServer();
if ($conexion['ok']) {
    $empresa = nombreDeEmpresaVisible($conexion['conexion']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = AutenticacionControlador::elegirSede($_POST);
    if ($resultado['cuerpo']['ok'] ?? false) {
        header('Location: index.php');
        exit;
    }
    $error = $resultado['cuerpo']['mensaje'] ?? 'No se pudo elegir la sede.';
}

$lista = AutenticacionControlador::sedes();
$sedes = $lista['cuerpo']['sedes'] ?? [];
if ($lista['cuerpo']['ok'] ?? false) {
    if (resolverSedeUnica($sedes) !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php');
        exit;
    }
} elseif ($error === '') {
    $error = $lista['cuerpo']['mensaje'] ?? 'No se pudieron cargar las sedes.';
}
$sedeElegida = sedeActual();

require __DIR__ . '/frontend/vistas/sede.php';
