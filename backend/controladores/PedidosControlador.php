<?php

class PedidosControlador
{
    public static function salas(): array
    {
        return conBase(function ($conexion): array {
            $salas = listarSalasDePedidos($conexion);
            if (!($salas['ok'] ?? false)) {
                return respuestaError($salas['mensaje'] ?? 'No se pudieron leer las salas.', 500);
            }
            $estados = estadosDeMesasDePedidos($conexion);
            if (!($estados['ok'] ?? false)) {
                return respuestaError($estados['mensaje'] ?? 'No se pudo leer el estado de las mesas.', 500);
            }

            $fichas = listarFichasDePedidos($conexion);
            if (!($fichas['ok'] ?? false)) {
                return respuestaError($fichas['mensaje'] ?? 'No se pudieron leer las fichas.', 500);
            }

            return respuestaOk([
                'salas' => $salas['salas'],
                'estados' => $estados['estados'],
                'fichas' => $fichas['fichas'],
            ]);
        });
    }

    public static function mesa(int $numero, string $ventana, int $sala): array
    {
        return conBase(function ($conexion) use ($numero, $ventana, $sala): array {
            $ocupacion = ocuparMesaDePedido($conexion, $numero, $ventana, $sala);
            if (!($ocupacion['ok'] ?? false)) {
                return respuestaError($ocupacion['mensaje'] ?? 'No se pudo abrir la mesa.', 500);
            }
            $mesa = detalleDeMesaDePedidos($conexion, $numero, $sala);
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo abrir la mesa.', 500);
            }
            $mesa['mesa']['editable'] = (bool) ($ocupacion['editable'] ?? false);
            $mesa['mesa']['aviso'] = (string) ($ocupacion['mensaje'] ?? '');

            return respuestaOk(['mesa' => $mesa['mesa']]);
        });
    }

    public static function soltar(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $suelta = soltarMesaDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($suelta['ok'] ?? false)) {
                return respuestaError($suelta['mensaje'] ?? 'No se pudo soltar la mesa.', 500);
            }

            return respuestaOk([]);
        });
    }

    public static function pulso(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $pulso = pulsarMesaDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($pulso['ok'] ?? false)) {
                return respuestaError($pulso['mensaje'] ?? 'No se pudo confirmar la mesa.', 500);
            }

            return respuestaOk([
                'editable' => (bool) ($pulso['editable'] ?? false),
                'aviso' => ($pulso['editable'] ?? false) ? '' : 'La mesa esta siendo atendida.',
            ]);
        });
    }

    public static function comanda(int $numero, int $sala): array
    {
        return conBase(function ($conexion) use ($numero, $sala): array {
            $mesa = detalleDeMesaDePedidos($conexion, $numero, $sala);
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo imprimir la comanda.', 500);
            }

            return respuestaOk([
                'mesa' => $mesa['mesa'],
                'impreso' => date('d/m/Y H:i'),
            ]);
        });
    }

    public static function buscarPlatos(string $texto, array $sede): array
    {
        return conBase(function ($conexion) use ($texto, $sede): array {
            $busqueda = buscarProductosDeDocumento($conexion, $texto, (int) ($sede['id'] ?? 0));
            if (!($busqueda['ok'] ?? false)) {
                return respuestaError($busqueda['mensaje'] ?? 'No se pudo buscar los platos.', 500);
            }

            return respuestaOk(['platos' => $busqueda['productos']]);
        });
    }

    public static function extraer(array $datos, array $sede, array $usuario): array
    {
        return conBase(function ($conexion) use ($datos, $sede, $usuario): array {
            $mesa = extraerPlatosEnMesa(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (int) ($datos['sala'] ?? 0),
                is_array($datos['platos'] ?? null) ? $datos['platos'] : [],
                (int) ($sede['id'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($usuario['id'] ?? -1)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudieron extraer los platos.', 500);
            }

            return respuestaOk(['mesa' => $mesa['mesa']]);
        });
    }

    public static function cantidad(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $mesa = cambiarCantidadDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (int) ($datos['item'] ?? 0),
                (float) ($datos['cantidad'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo cambiar la cantidad.', 500);
            }

            return respuestaOk(['mesa' => $mesa['mesa']]);
        });
    }

    public static function eliminar(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $mesa = eliminarPlatoDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (int) ($datos['item'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo eliminar el plato.', 500);
            }

            return respuestaOk(['mesa' => $mesa['mesa']]);
        });
    }

    public static function observacion(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $mesa = guardarObservacionDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (int) ($datos['item'] ?? 0),
                is_array($datos['opciones'] ?? null) ? $datos['opciones'] : [],
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudieron guardar las opciones.', 500);
            }

            return respuestaOk(['mesa' => $mesa['mesa']]);
        });
    }

    public static function impresora(): array
    {
        return respuestaOk(['impresora' => self::impresoraParaCliente()]);
    }

    public static function guardarImpresora(array $datos): array
    {
        $ip = trim((string) ($datos['ip'] ?? ''));
        $equipo = trim((string) ($datos['equipo'] ?? ''));
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $puerto = (int) ($datos['puerto'] ?? 9100);
        $modo = trim((string) ($datos['modo'] ?? 'auto'));
        $printUrl = strtolower(trim((string) ($datos['print_url'] ?? '')));
        $printToken = trim((string) ($datos['print_token'] ?? ''));
        if ($puerto < 1 || $puerto > 65535) {
            $puerto = 9100;
        }
        if (!in_array($modo, ['auto', 'local', 'red'], true)) {
            $modo = 'auto';
        }
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return respuestaError('La IP de la impresora no es valida.', 400);
        }
        if ($equipo !== '' && filter_var($equipo, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return respuestaError('La IP de la PC no es valida.', 400);
        }
        if (strlen($nombre) > 80) {
            return respuestaError('El nombre de la impresora es demasiado largo.', 400);
        }
        if ($printUrl !== '' && preg_match('#^https?://\S+$#i', $printUrl) !== 1) {
            return respuestaError('La direccion del print server tiene que empezar por http:// o https://.', 400);
        }
        if (strlen($printUrl) > 200) {
            return respuestaError('La direccion del print server es demasiado larga.', 400);
        }
        if (strlen($printToken) > 120) {
            return respuestaError('El token del print server es demasiado largo.', 400);
        }
        $cfg = self::configPrint();
        if ($modo === 'red' && $printUrl === '' && $cfg['url_red'] === '') {
            return respuestaError('Falta la direccion del print server en el WiFi.', 400);
        }

        $guardar = [
            'ip' => $ip,
            'puerto' => $puerto,
            'equipo' => $equipo,
            'nombre' => $nombre,
            'modo' => $modo,
            'print_url' => $printUrl,
            'print_token' => $printToken,
        ];
        $ruta = dirname(__DIR__) . '/config/impresora.json';
        if (file_put_contents($ruta, json_encode($guardar, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false) {
            return respuestaError('No se pudo guardar la impresora.', 500);
        }

        return respuestaOk(['impresora' => self::impresoraParaCliente()]);
    }

    public static function enviarComanda(array $datos): array
    {
        $texto = trim((string) ($datos['texto'] ?? ''));
        if ($texto === '') {
            return respuestaError('La comanda esta vacia.', 400);
        }

        return self::imprimirTexto($datos, 'Comanda') ?? self::comandaMarcada($datos);
    }

    public static function notaVenta(array $datos, array $sede, array $usuario): array
    {
        return conBase(function ($conexion) use ($datos, $sede, $usuario): array {
            $mesa = emitirNotaDeVentaDeMesa(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($sede['id'] ?? 0),
                (int) ($sede['empresa'] ?? 0),
                (int) ($usuario['id'] ?? 0),
                (string) ($usuario['usuario'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo generar la nota de venta.', 500);
            }

            return respuestaOk([
                'mensaje' => (string) ($mesa['mensaje'] ?? 'Nota de venta generada.'),
                'mesa' => $mesa['mesa'],
                'documento' => $mesa['documento'] ?? null,
            ]);
        });
    }

    public static function enviarPrecuenta(array $datos): array
    {
        $texto = trim((string) ($datos['texto'] ?? ''));
        if ($texto === '') {
            return respuestaError('No hay platos para la precuenta.', 400);
        }

        return self::imprimirTexto($datos, 'Precuenta') ?? self::cuentaMarcada($datos);
    }

    private static function cuentaMarcada(array $datos): array
    {
        return conBase(function ($conexion) use ($datos): array {
            $mesa = marcarCuentaDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo marcar la cuenta.', 500);
            }

            return respuestaOk([
                'mensaje' => 'Precuenta enviada.',
                'mesa' => $mesa['mesa'],
            ]);
        });
    }

    private static function imprimirTexto(array $datos, string $titulo): ?array
    {
        $texto = trim((string) ($datos['texto'] ?? ''));
        if ($texto === '') {
            return respuestaError('La comanda esta vacia.', 400);
        }

        $cfgRuta = dirname(__DIR__) . '/config/printserver.php';
        if (!is_file($cfgRuta)) {
            return respuestaError('Falta la configuracion del print server.', 500);
        }
        $cfg = require $cfgRuta;
        $url = rtrim((string) ($cfg['url'] ?? ''), '/');
        $token = (string) ($cfg['token'] ?? '');
        if ($url === '' || $token === '') {
            return respuestaError('El print server no tiene URL o token.', 500);
        }

        $impresora = self::leerImpresora();
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = $impresora['nombre'];
        }
        if ($nombre === '') {
            $nombre = 'Microsoft Print to PDF';
        }
        $ip = trim((string) ($datos['ip'] ?? ''));
        if ($ip === '') {
            $ip = $impresora['ip'];
        }
        $puerto = (int) ($datos['puerto'] ?? 0);
        if ($puerto < 1) {
            $puerto = (int) $impresora['puerto'] ?: 9100;
        }
        $payload = [
            'type' => 'text',
            'content' => $texto,
            'title' => $titulo,
            'escpos' => true,
            'cut' => true,
            'printer' => $nombre,
        ];
        if ($ip !== '') {
            $payload['host'] = $ip;
            $payload['port'] = $puerto;
        }

        if (!self::peticionEsLocal()) {
            try {
                printColaEncolar($payload);
            } catch (Throwable $error) {
                return respuestaError($error->getMessage(), 500);
            }

            return null;
        }

        $destino = $url . (str_contains($url, '?') ? '&' : '?') . 'action=print';
        $cuerpo = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $raw = false;
        $http = 0;
        if (function_exists('curl_init')) {
            $canal = curl_init($destino);
            curl_setopt_array($canal, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $cuerpo,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'X-Print-Token: ' . $token,
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 20,
            ]);
            $raw = curl_exec($canal);
            $http = (int) curl_getinfo($canal, CURLINFO_HTTP_CODE);
            $fallo = curl_errno($canal) !== 0;
            curl_close($canal);
            if ($raw === false || $fallo) {
                return respuestaError('No se llego al print server. Inicia Apache en XAMPP.', 502);
            }
        } else {
            $contexto = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nX-Print-Token: {$token}\r\n",
                    'content' => $cuerpo,
                    'timeout' => 20,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = @file_get_contents($destino, false, $contexto);
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $coincidencia)) {
                $http = (int) $coincidencia[1];
            }
            if ($raw === false) {
                return respuestaError('No se llego al print server. Inicia Apache en XAMPP.', 502);
            }
        }

        $respuesta = json_decode((string) $raw, true);
        if (!is_array($respuesta) || empty($respuesta['ok'])) {
            $mensaje = '';
            if (is_array($respuesta)) {
                $mensaje = (string) ($respuesta['error'] ?? '');
                if ($mensaje === '' && isset($respuesta['job']['error'])) {
                    $mensaje = (string) $respuesta['job']['error'];
                }
            }
            if ($mensaje === '') {
                $mensaje = 'El print server no imprimio.';
            }

            return respuestaError($mensaje, $http >= 400 ? $http : 502);
        }

        return null;
    }

    private static function comandaMarcada(array $datos): array
    {
        $marcada = conBase(function ($conexion) use ($datos): array {
            $mesa = marcarComandaDePedido(
                $conexion,
                (int) ($datos['numero'] ?? 0),
                (string) ($datos['ventana'] ?? ''),
                is_array($datos['items'] ?? null) ? $datos['items'] : [],
                (int) ($datos['sala'] ?? 0)
            );
            if (!($mesa['ok'] ?? false)) {
                return respuestaError($mesa['mensaje'] ?? 'No se pudo marcar la comanda.', 500);
            }

            return respuestaOk([
                'mensaje' => 'Comanda enviada.',
                'mesa' => $mesa['mesa'],
            ]);
        });

        return $marcada;
    }

    private static function configPrint(): array
    {
        $base = [
            'url' => 'http://127.0.0.1/printserver/api.php',
            'token' => '',
            'url_red' => '',
            'modo' => 'auto',
        ];
        $ruta = dirname(__DIR__) . '/config/printserver.php';
        if (!is_file($ruta)) {
            return $base;
        }
        $cfg = require $ruta;
        if (!is_array($cfg)) {
            return $base;
        }
        $modo = (string) ($cfg['modo'] ?? 'auto');
        if (!in_array($modo, ['auto', 'local', 'red'], true)) {
            $modo = 'auto';
        }

        return [
            'url' => rtrim((string) ($cfg['url'] ?? $base['url']), '/'),
            'token' => (string) ($cfg['token'] ?? ''),
            'url_red' => rtrim((string) ($cfg['url_red'] ?? ''), '/'),
            'modo' => $modo,
        ];
    }

    private static function peticionEsLocal(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = (string) preg_replace('/:\d+$/', '', $host);
        if ($host === 'localhost' || $host === '::1') {
            return true;
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        return filter_var(
            $host,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }

    private static function leerImpresora(): array
    {
        $ruta = dirname(__DIR__) . '/config/impresora.json';
        $vacio = [
            'ip' => '',
            'puerto' => 9100,
            'equipo' => '',
            'nombre' => '',
            'modo' => '',
            'print_url' => '',
            'print_token' => '',
        ];
        if (!is_file($ruta)) {
            return $vacio;
        }
        $datos = json_decode((string) file_get_contents($ruta), true);
        if (!is_array($datos)) {
            return $vacio;
        }
        $modo = trim((string) ($datos['modo'] ?? ''));
        if (!in_array($modo, ['auto', 'local', 'red'], true)) {
            $modo = '';
        }

        return [
            'ip' => trim((string) ($datos['ip'] ?? '')),
            'puerto' => (int) ($datos['puerto'] ?? 9100) ?: 9100,
            'equipo' => trim((string) ($datos['equipo'] ?? '')),
            'nombre' => trim((string) ($datos['nombre'] ?? '')),
            'modo' => $modo,
            'print_url' => trim((string) ($datos['print_url'] ?? '')),
            'print_token' => trim((string) ($datos['print_token'] ?? '')),
        ];
    }

    private static function impresoraParaCliente(): array
    {
        $guardada = self::leerImpresora();
        $cfg = self::configPrint();
        $modoGuardado = $guardada['modo'] !== '' ? $guardada['modo'] : $cfg['modo'];
        if ($modoGuardado === 'local' || $modoGuardado === 'red') {
            $modo = $modoGuardado;
        } else {
            $modoGuardado = 'auto';
            $modo = self::peticionEsLocal() ? 'local' : 'red';
        }
        $url = strtolower($guardada['print_url'] !== '' ? $guardada['print_url'] : $cfg['url_red']);
        $token = $cfg['token'];

        return [
            'ip' => $guardada['ip'],
            'puerto' => $guardada['puerto'],
            'equipo' => $guardada['equipo'],
            'nombre' => $guardada['nombre'],
            'modo' => $modo,
            'modo_guardado' => $modoGuardado,
            'print_url' => $url,
            'print_token' => $token,
        ];
    }
}
