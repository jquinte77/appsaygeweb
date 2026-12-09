<?php

require __DIR__ . '/backend/cargar.php';

$usuario = usuarioActual(($_GET['vigilar'] ?? '') !== '1');
header('Content-Type: application/json; charset=utf-8');
if ($usuario === null) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'inactiva' => !empty($GLOBALS['sesion_inactiva']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
