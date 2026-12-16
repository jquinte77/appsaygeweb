<?php

function configuracionCorreo(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $config = require __DIR__ . '/config/correo.php';
    $local = __DIR__ . '/config/correo.local.php';
    if (is_file($local)) {
        $extra = require $local;
        if (is_array($extra)) {
            $config = array_replace_recursive($config, $extra);
        }
    }

    return $config;
}

function entrarRootConCodigo(array $fila, string $clave): array
{
    $config = configuracionCorreo();
    $minutos = max(1, (int) ($config['minutos'] ?? 10));
    $espera = max(15, (int) ($config['espera_segundos'] ?? 60));
    $maximo = max(1, (int) ($config['intentos'] ?? 5));
    $destino = trim((string) ($config['destino'] ?? ''));
    $pendiente = $_SESSION['codigo_root'] ?? null;
    $pendiente = is_array($pendiente) ? $pendiente : null;
    $ahora = time();
    $vigente = $pendiente !== null
        && (int) ($pendiente['vence'] ?? 0) >= $ahora
        && (int) ($pendiente['intentos'] ?? 0) < $maximo
        && (string) ($pendiente['hash'] ?? '') !== '';

    if ($vigente && $clave !== '' && password_verify($clave, (string) $pendiente['hash'])) {
        recordarUsuario($fila);
        unset($_SESSION['codigo_root'], $_SESSION['sede']);

        return respuestaOk(['usuario' => usuarioActual()]);
    }

    if ($vigente) {
        $intentos = (int) $pendiente['intentos'] + 1;
        $pendiente['intentos'] = $intentos;
        guardarEnSesion('codigo_root', $pendiente);
        if ($intentos >= $maximo) {
            return respuestaError('El código temporal ya no sirve. Espere un momento y vuelva a entrar.', 401);
        }

        return [
            'codigo' => 401,
            'cuerpo' => [
                'ok' => false,
                'espera_codigo' => true,
                'mensaje' => 'El código temporal no coincide.',
            ],
        ];
    }

    $ultimo = (int) ($pendiente['enviado'] ?? 0);
    if ($ultimo > 0 && $ahora - $ultimo < $espera) {
        return [
            'codigo' => 401,
            'cuerpo' => [
                'ok' => false,
                'aviso' => true,
                'espera_codigo' => true,
                'mensaje' => 'Espere un momento para solicitar otro código temporal.',
            ],
        ];
    }

    $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $envio = enviarCodigoRoot($destino, $codigo, $minutos);
    if (!$envio['ok']) {
        if (($envio['motivo'] ?? '') === 'sin_salida') {
            return respuestaError('No se pudo enviar el código. Este servidor no tiene correo de salida. El destino no necesita clave.', 503);
        }

        return respuestaError('No se pudo enviar el código temporal. Comuníquese con su proveedor de sistema.', 503);
    }

    $hash = password_hash($codigo, PASSWORD_BCRYPT);
    if ($hash === false) {
        return respuestaError('No se pudo enviar el código temporal. Comuníquese con su proveedor de sistema.', 503);
    }

    guardarEnSesion('codigo_root', [
        'hash' => $hash,
        'vence' => $ahora + ($minutos * 60),
        'intentos' => 0,
        'enviado' => $ahora,
    ]);

    return [
        'codigo' => 401,
        'cuerpo' => [
            'ok' => false,
            'aviso' => true,
            'espera_codigo' => true,
            'mensaje' => 'Enviamos un código temporal. Escríbalo en la contraseña para entrar. Vence en ' . $minutos . ' minutos.',
        ],
    ];
}

function enviarCodigoRoot(string $destino, string $codigo, int $minutos): array
{
    if (filter_var($destino, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false];
    }

    $texto = "Se solicito entrar como ROOT y esa cuenta no tiene clave web.\r\n\r\n"
        . 'Codigo temporal: ' . $codigo . "\r\n\r\n"
        . 'Vence en ' . $minutos . " minutos y solo sirve una vez.\r\n"
        . "Si usted no lo solicito, ignore este mensaje.\r\n";

    return enviarCorreoTexto($destino, 'Codigo temporal de ingreso', $texto);
}

function enviarCorreoTexto(string $destino, string $asunto, string $texto): array
{
    $config = configuracionCorreo();
    $smtp = $config['smtp'] ?? [];
    $clave = str_replace(' ', '', (string) ($smtp['clave'] ?? ''));
    $usuario = trim((string) ($smtp['usuario'] ?? ''));
    $servidor = trim((string) ($smtp['servidor'] ?? ''));
    $puerto = (int) ($smtp['puerto'] ?? 25);
    $desde = trim((string) ($config['desde'] ?? ''));
    $nombre = trim((string) ($config['nombre'] ?? 'Sayge'));
    $autenticar = $usuario !== '' && $clave !== '';

    if ($servidor === '' || $desde === '' || filter_var($destino, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'motivo' => 'config'];
    }

    $errno = 0;
    $error = '';
    $socket = @stream_socket_client(
        'tcp://' . $servidor . ':' . $puerto,
        $errno,
        $error,
        4,
        STREAM_CLIENT_CONNECT
    );
    if ($socket === false) {
        return ['ok' => false, 'motivo' => 'sin_salida'];
    }

    stream_set_timeout($socket, 8);
    $ok = false;
    try {
        if (smtpCodigo(smtpLeer($socket)) !== 220) {
            return ['ok' => false, 'motivo' => 'sin_salida'];
        }
        if (!smtpEsperar($socket, 'EHLO sayge', 250) && !smtpEsperar($socket, 'HELO sayge', 250)) {
            return ['ok' => false, 'motivo' => 'sin_salida'];
        }
        if ($autenticar) {
            if (!smtpEsperar($socket, 'STARTTLS', 220)) {
                return ['ok' => false];
            }
            $cifrado = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($cifrado !== true) {
                return ['ok' => false];
            }
            if (!smtpEsperar($socket, 'EHLO sayge', 250)) {
                return ['ok' => false];
            }
            if (!smtpEsperar($socket, 'AUTH LOGIN', 334)) {
                return ['ok' => false];
            }
            if (!smtpEsperar($socket, base64_encode($usuario), 334)) {
                return ['ok' => false];
            }
            if (!smtpEsperar($socket, base64_encode($clave), 235)) {
                return ['ok' => false];
            }
        }
        if (!smtpEsperar($socket, 'MAIL FROM:<' . $desde . '>', 250)) {
            return ['ok' => false];
        }
        if (!smtpEsperar($socket, 'RCPT TO:<' . $destino . '>', 250)) {
            return ['ok' => false];
        }
        if (!smtpEsperar($socket, 'DATA', 354)) {
            return ['ok' => false];
        }

        $mensaje = 'From: ' . smtpNombre($nombre, $desde) . "\r\n"
            . 'To: <' . $destino . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($asunto) . "?=\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n"
            . "\r\n"
            . $texto
            . "\r\n.\r\n";
        fwrite($socket, $mensaje);
        if (smtpCodigo(smtpLeer($socket)) !== 250) {
            return ['ok' => false];
        }
        smtpEsperar($socket, 'QUIT', 221);
        $ok = true;
    } finally {
        fclose($socket);
    }

    return ['ok' => $ok];
}

function smtpNombre(string $nombre, string $desde): string
{
    $limpio = trim(str_replace(['"', "\r", "\n"], '', $nombre));
    if ($limpio === '') {
        return '<' . $desde . '>';
    }

    return '"' . $limpio . '" <' . $desde . '>';
}

function smtpEsperar($socket, string $comando, int $esperado): bool
{
    fwrite($socket, $comando . "\r\n");

    return smtpCodigo(smtpLeer($socket)) === $esperado;
}

function smtpLeer($socket): string
{
    $texto = '';
    while (($linea = fgets($socket, 515)) !== false) {
        $texto .= $linea;
        if (isset($linea[3]) && $linea[3] === ' ') {
            break;
        }
    }

    return $texto;
}

function smtpCodigo(string $respuesta): int
{
    return (int) substr($respuesta, 0, 3);
}
