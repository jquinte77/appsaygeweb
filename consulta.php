<?php

require __DIR__ . '/backend/cargar.php';

$empresa = '';
$aviso = '';
$comprobante = null;
$archivos = [];
$valores = [
    'tipo' => '01',
    'serie' => '',
    'numero' => '',
    'documento' => '',
];

$conexion = conectarSqlServer();
if (!$conexion['ok']) {
    $aviso = (string) $conexion['mensaje'];
} else {
    $empresa = nombreDeEmpresaVisible($conexion['conexion']);
    $valores['tipo'] = trim((string) ($_GET['tipo'] ?? '01'));
    $valores['serie'] = strtoupper(trim((string) ($_GET['serie'] ?? '')));
    $valores['numero'] = trim((string) ($_GET['numero'] ?? ''));
    $valores['documento'] = trim((string) ($_GET['documento'] ?? ''));
    $consulta = $valores['serie'] !== '' || $valores['numero'] !== '' || $valores['documento'] !== '' || isset($_GET['descargar']);
    if ($consulta) {
        $comprobante = buscarComprobantePublico(
            $conexion['conexion'],
            $valores['tipo'],
            $valores['serie'],
            $valores['numero'],
            $valores['documento']
        );
        if ($comprobante === null) {
            if (isset($_GET['descargar'])) {
                http_response_code(404);
                header('Content-Type: text/plain; charset=UTF-8');
                echo 'No se encontro un comprobante con esos datos.';
                exit;
            }
            $aviso = 'No se encontro un comprobante con esos datos.';
        } else {
            $descarga = trim((string) ($_GET['descargar'] ?? ''));
            if ($descarga !== '') {
                $nombre = nombreGuardadoComprobante(
                    $descarga,
                    $comprobante['ruc'],
                    $comprobante['tipo'],
                    $comprobante['serie'],
                    $comprobante['numero']
                );
                $ruta = $nombre === null ? null : rutaArchivoComprobante($descarga, $nombre);
                if ($ruta === null) {
                    http_response_code(404);
                    header('Content-Type: text/plain; charset=UTF-8');
                    echo 'Ese archivo todavia no esta disponible.';
                    exit;
                }
                $tipos = [
                    'pdf' => 'application/pdf',
                    'xml' => 'application/xml',
                    'firmado' => 'application/xml',
                    'zip' => 'application/zip',
                    'cdr' => str_ends_with(strtolower($nombre), '.pdf') ? 'application/pdf' : (str_ends_with(strtolower($nombre), '.xml') ? 'application/xml' : 'application/zip'),
                ];
                header('Content-Type: ' . ($tipos[$descarga] ?? 'application/octet-stream'));
                header('Content-Disposition: attachment; filename="' . $nombre . '"');
                header('Content-Length: ' . (string) filesize($ruta));
                header('X-Content-Type-Options: nosniff');
                readfile($ruta);
                exit;
            }
            $archivos = archivosDeComprobante(
                $comprobante['ruc'],
                $comprobante['tipo'],
                $comprobante['serie'],
                $comprobante['numero']
            );
            if ($archivos === []) {
                $aviso = 'El comprobante existe, pero todavia no tiene archivos para descargar.';
            }
        }
    }
}

require __DIR__ . '/frontend/vistas/consulta.php';
