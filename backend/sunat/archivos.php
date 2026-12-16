<?php

function carpetaComprobantesSunat(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'comprobantes';
}

function asegurarCarpetasComprobantes(): ?string
{
    $raiz = carpetaComprobantesSunat();
    $carpetas = [$raiz];
    foreach (['xml', 'zip', 'firmado', 'cdr', 'pdf'] as $tipo) {
        $carpetas[] = $raiz . DIRECTORY_SEPARATOR . $tipo;
    }
    foreach ($carpetas as $carpeta) {
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
            return 'No se pudo crear la carpeta de comprobantes en el servidor.';
        }
    }

    $acceso = $raiz . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($acceso)) {
        file_put_contents($acceso, "Require all denied\n");
    }

    return null;
}

function nombreArchivoSunat(string $ruc, string $tipo, string $serie, string $numero, string $extension): string
{
    $correlativo = ltrim(preg_replace('/\D/', '', $numero) ?? '', '0');
    if ($correlativo === '') {
        $correlativo = '0';
    }

    return $ruc . '-' . $tipo . '-' . trim($serie) . '-' . $correlativo . '.' . $extension;
}

function etiquetasArchivoComprobante(): array
{
    return [
        'pdf' => 'PDF',
        'xml' => 'XML',
        'firmado' => 'XML firmado',
        'zip' => 'ZIP',
        'cdr' => 'CDR',
    ];
}

function archivosDeComprobante(string $ruc, string $tipo, string $serie, string $numero): array
{
    $disponibles = [];
    foreach (etiquetasArchivoComprobante() as $carpeta => $etiqueta) {
        $nombre = nombreGuardadoComprobante($carpeta, $ruc, $tipo, $serie, $numero);
        if ($nombre === null || rutaArchivoComprobante($carpeta, $nombre) === null) {
            continue;
        }
        $disponibles[] = [
            'tipo' => $carpeta,
            'nombre' => $nombre,
            'etiqueta' => $etiqueta,
        ];
    }

    return $disponibles;
}

function nombreGuardadoComprobante(string $carpeta, string $ruc, string $tipo, string $serie, string $numero): ?string
{
    if ($carpeta === 'cdr') {
        foreach (['zip', 'xml'] as $extension) {
            $candidatos = [
                'R' . nombreArchivoSunat($ruc, $tipo, $serie, $numero, $extension),
                nombreArchivoSunat($ruc, $tipo, $serie, $numero, $extension),
            ];
            foreach ($candidatos as $candidato) {
                if (rutaArchivoComprobante('cdr', $candidato) !== null) {
                    return $candidato;
                }
            }
        }

        return null;
    }

    $extension = $carpeta === 'zip' ? 'zip' : ($carpeta === 'pdf' ? 'pdf' : 'xml');

    return nombreArchivoSunat($ruc, $tipo, $serie, $numero, $extension);
}

function rutaArchivoComprobante(string $tipo, string $nombre): ?string
{
    if (!isset(etiquetasArchivoComprobante()[$tipo])) {
        return null;
    }
    $archivo = basename(str_replace('\\', '/', $nombre));
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $archivo)) {
        return null;
    }
    $carpeta = realpath(carpetaComprobantesSunat() . DIRECTORY_SEPARATOR . $tipo);
    if ($carpeta === false) {
        return null;
    }
    $ruta = $carpeta . DIRECTORY_SEPARATOR . $archivo;
    if (!is_file($ruta)) {
        return null;
    }
    $real = realpath($ruta);
    $prefijo = $carpeta . DIRECTORY_SEPARATOR;
    if ($real === false || strncasecmp($real, $prefijo, strlen($prefijo)) !== 0) {
        return null;
    }

    return $real;
}

function guardarArchivoComprobante(string $tipo, string $nombre, string $contenido): array
{
    $permitidos = ['xml', 'zip', 'firmado', 'cdr', 'pdf'];
    if (!in_array($tipo, $permitidos, true)) {
        return ['ok' => false, 'mensaje' => 'No se reconoce la carpeta del comprobante.'];
    }
    $archivo = basename(str_replace('\\', '/', $nombre));
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $archivo)) {
        return ['ok' => false, 'mensaje' => 'El nombre del comprobante no es valido para guardarlo.'];
    }

    $error = asegurarCarpetasComprobantes();
    if ($error !== null) {
        return ['ok' => false, 'mensaje' => $error];
    }

    $ruta = carpetaComprobantesSunat() . DIRECTORY_SEPARATOR . $tipo . DIRECTORY_SEPARATOR . $archivo;
    if (file_put_contents($ruta, $contenido, LOCK_EX) === false) {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el archivo en comprobantes/' . $tipo . '.'];
    }

    return ['ok' => true, 'ruta' => $ruta, 'nombre' => $archivo];
}
