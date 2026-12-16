<?php

function printColaDir(): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'appdemoweb-cola-print';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear la cola de impresion.');
    }

    return $dir;
}

function printColaToken(): string
{
    $ruta = __DIR__ . '/config/printserver.php';
    if (!is_file($ruta)) {
        return '';
    }
    $cfg = require $ruta;

    return is_array($cfg) ? (string) ($cfg['token'] ?? '') : '';
}

function printColaEncolar(array $payload): string
{
    $texto = (string) ($payload['content'] ?? '');
    if (trim($texto) === '') {
        throw new InvalidArgumentException('La comanda esta vacia.');
    }
    if (strlen($texto) > 20000) {
        throw new InvalidArgumentException('La comanda es demasiado larga.');
    }

    $id = bin2hex(random_bytes(8));
    $trabajo = [
        'id' => $id,
        'payload' => [
            'type' => 'text',
            'content' => $texto,
            'title' => 'Comanda',
            'escpos' => true,
            'cut' => true,
            'printer' => trim((string) ($payload['printer'] ?? '')) ?: 'Microsoft Print to PDF',
        ],
        'creado' => time(),
        'reservado' => 0,
        'intentos' => 0,
    ];
    $ip = trim((string) ($payload['host'] ?? ''));
    if ($ip !== '') {
        $trabajo['payload']['host'] = $ip;
        $trabajo['payload']['port'] = (int) ($payload['port'] ?? 9100) ?: 9100;
    }

    $dir = printColaDir();
    $ruta = $dir . DIRECTORY_SEPARATOR . $id . '.json';
    $escrito = file_put_contents($ruta, json_encode($trabajo, JSON_UNESCAPED_UNICODE), LOCK_EX);
    if ($escrito === false) {
        throw new RuntimeException('No se pudo guardar la comanda.');
    }

    return $id;
}

function printColaTomar(int $max = 5): array
{
    $dir = printColaDir();
    $candado = fopen($dir . DIRECTORY_SEPARATOR . 'lock', 'c');
    if ($candado === false) {
        return [];
    }
    flock($candado, LOCK_EX);
    $tomados = [];
    try {
        $archivos = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        sort($archivos);
        $ahora = time();
        foreach ($archivos as $ruta) {
            if (count($tomados) >= $max) {
                break;
            }
            $trabajo = json_decode((string) file_get_contents($ruta), true);
            if (!is_array($trabajo) || empty($trabajo['id'])) {
                continue;
            }
            if ((int) ($trabajo['intentos'] ?? 0) >= 8) {
                continue;
            }
            if ((int) ($trabajo['reservado'] ?? 0) > $ahora - 20) {
                continue;
            }
            $trabajo['reservado'] = $ahora;
            $trabajo['intentos'] = (int) ($trabajo['intentos'] ?? 0) + 1;
            file_put_contents($ruta, json_encode($trabajo, JSON_UNESCAPED_UNICODE), LOCK_EX);
            $tomados[] = [
                'id' => (string) $trabajo['id'],
                'payload' => $trabajo['payload'],
            ];
        }
    } finally {
        flock($candado, LOCK_UN);
        fclose($candado);
    }

    return $tomados;
}

function printColaConfirmar(array $ids): int
{
    $dir = printColaDir();
    $borrados = 0;
    foreach ($ids as $id) {
        $id = (string) $id;
        if (!preg_match('/^[a-f0-9]{16}$/', $id)) {
            continue;
        }
        $ruta = $dir . DIRECTORY_SEPARATOR . $id . '.json';
        if (is_file($ruta) && unlink($ruta)) {
            $borrados++;
        }
    }

    return $borrados;
}
