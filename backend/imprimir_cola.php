<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/printcola.php';

$vps = 'http://151.245.32.190/appdemoweb/cola_print.php';
$local = 'http://127.0.0.1/printserver/api.php?action=print';
$token = printColaToken();
if ($token === '') {
    fwrite(STDERR, "Falta el token del print server.\n");
    exit(1);
}

while (true) {
    $lista = printColaPedir($vps . '?accion=tomar', $token, null);
    $trabajos = is_array($lista['trabajos'] ?? null) ? $lista['trabajos'] : [];
    $hechos = [];
    foreach ($trabajos as $trabajo) {
        if (!is_array($trabajo) || empty($trabajo['id']) || !is_array($trabajo['payload'] ?? null)) {
            continue;
        }
        $impreso = printColaPedir($local, $token, $trabajo['payload']);
        if (!empty($impreso['ok'])) {
            $hechos[] = (string) $trabajo['id'];
        }
    }
    if ($hechos !== []) {
        printColaPedir($vps . '?accion=confirmar', $token, ['ids' => $hechos]);
    }
    sleep(2);
}

function printColaPedir(string $url, string $token, ?array $cuerpo): array
{
    $opciones = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nX-Print-Token: {$token}\r\n",
            'timeout' => 15,
            'ignore_errors' => true,
        ],
    ];
    if ($cuerpo !== null) {
        $opciones['http']['content'] = json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
    }
    $raw = @file_get_contents($url, false, stream_context_create($opciones));
    $datos = json_decode((string) $raw, true);

    return is_array($datos) ? $datos : [];
}
