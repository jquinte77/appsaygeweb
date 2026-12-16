<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Usa POST.']);
    exit;
}

$datos = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($datos)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'El pedido no llego.']);
    exit;
}

$texto = (string) ($datos['texto'] ?? '');
$ip = trim((string) ($datos['ip'] ?? ''));
$puerto = (int) ($datos['puerto'] ?? 9100);
$nombre = trim((string) ($datos['nombre'] ?? ''));
if ($puerto < 1 || $puerto > 65535) {
    $puerto = 9100;
}

if (trim($texto) === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'La comanda esta vacia.']);
    exit;
}

if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    $binario = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texto);
    if ($binario === false) {
        $binario = $texto;
    }
    $socket = @fsockopen($ip, $puerto, $errno, $error, 4);
    if (!$socket) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'No se pudo abrir la impresora ' . $ip . '.']);
        exit;
    }
    stream_set_timeout($socket, 4);
    fwrite($socket, "\x1B\x40" . $binario . "\n\n\n");
    fclose($socket);
    echo json_encode(['ok' => true]);
    exit;
}

if ($nombre !== '') {
    $archivo = tempnam(sys_get_temp_dir(), 'comanda');
    if ($archivo === false) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'No se pudo preparar la comanda.']);
        exit;
    }
    file_put_contents($archivo, $texto);
    $comando = 'powershell -NoProfile -Command ' . escapeshellarg(
        "Get-Content -LiteralPath '" . str_replace("'", "''", $archivo) . "' -Raw | Out-Printer -Name '" . str_replace("'", "''", $nombre) . "'"
    );
    exec($comando, $salida, $codigo);
    @unlink($archivo);
    if ($codigo !== 0) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'No se pudo imprimir en ' . $nombre . '.']);
        exit;
    }
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'mensaje' => 'Falta la IP de la impresora o el nombre en la PC.']);
