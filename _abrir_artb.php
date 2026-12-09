<?php
require_once __DIR__ . '/backend/sesion.php';
iniciarSesion();
$_SESSION['usuario'] = ['id' => 0, 'usuario' => 'ROOT', 'nombre' => 'Root'];
header('Location: pagina.php?opcion=030103');
