<?php

require __DIR__ . '/backend/printcola.php';

header('Content-Type: application/json; charset=utf-8');

$tokenEsperado = printColaToken();
$token = (string) ($_SERVER['HTTP_X_PRINT_TOKEN'] ?? '');
if ($tokenEsperado === '' || !hash_equals($tokenEsperado, $token)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'No autorizado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$accion = trim((string) ($_GET['accion'] ?? ''));
$cuerpo = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($cuerpo)) {
    $cuerpo = [];
}

try {
    if ($accion === 'tomar') {
        echo json_encode(['ok' => true, 'trabajos' => printColaTomar(5)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($accion === 'confirmar') {
        $ids = $cuerpo['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [];
        }
        echo json_encode(['ok' => true, 'borrados' => printColaConfirmar($ids)], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(404);
echo json_encode(['ok' => false, 'mensaje' => 'Accion no disponible.'], JSON_UNESCAPED_UNICODE);
