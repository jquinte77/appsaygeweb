<?php

require __DIR__ . '/backend/sesion.php';
require __DIR__ . '/backend/http/respuesta.php';
require __DIR__ . '/backend/controladores/apoyo.php';
require __DIR__ . '/backend/controladores/AutenticacionControlador.php';

iniciarSesion();
AutenticacionControlador::salir(['csrf' => $_POST['csrf'] ?? null]);

header('Location: ' . rutaPublica('login.php'));
exit;
