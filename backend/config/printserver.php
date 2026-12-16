<?php

/**
 * Conexion al print server de XAMPP (D:\AppWeb\printserver).
 * El token tiene que ser el mismo que config/config.php de ese proyecto.
 */
return [
    // Misma PC que XAMPP: PHP llama al print server por aqui.
    'url' => 'http://127.0.0.1/printserver/api.php',
    'token' => 'printserver-cambiar-este-token',
    // Sistema abierto desde el VPS: el navegador, en este WiFi, llama al print server.
    // auto = esta PC usa url; una IP publica usa url_red.
    'modo' => 'auto',
    'url_red' => 'http://10.177.247.149/printserver/api.php',
];
