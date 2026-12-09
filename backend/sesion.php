<?php

const MINUTOS_INACTIVIDAD = 10;
const SEGUNDOS_ESPERA_SESION = 5;

function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $limite = (int) ini_get('max_execution_time');
    if ($limite === 0 || $limite > SEGUNDOS_ESPERA_SESION) {
        set_time_limit(SEGUNDOS_ESPERA_SESION);
    }
    session_start();
    set_time_limit($limite > 0 ? $limite : 30);
}

function soltarSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $GLOBALS['sesion_foto'] = $_SESSION;
    session_write_close();
}

register_shutdown_function(static function (): void {
    if (!isset($GLOBALS['sesion_foto']) || !is_array($GLOBALS['sesion_foto'])) {
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE || $GLOBALS['sesion_foto'] == ($_SESSION ?? [])) {
        return;
    }

    $memoria = $_SESSION;
    session_start();
    $_SESSION = $memoria;
});

function tokenFormulario(): string
{
    iniciarSesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function tokenValido(?string $token): bool
{
    iniciarSesion();

    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function usuarioActual(): ?array
{
    iniciarSesion();
    $usuario = $_SESSION['usuario'] ?? null;
    if (!is_array($usuario)) {
        return null;
    }
    $ultima = (int) ($_SESSION['actividad'] ?? 0);
    if ($ultima === 0) {
        $_SESSION['actividad'] = time();

        return $usuario;
    }
    if (time() - $ultima >= MINUTOS_INACTIVIDAD * 60) {
        $GLOBALS['sesion_inactiva'] = true;
        cerrarSesion();

        return null;
    }
    $_SESSION['actividad'] = time();

    return $usuario;
}

function recordarUsuario(array $fila): void
{
    iniciarSesion();
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $fila['siCodUsu'],
        'usuario' => (string) $fila['vUsuario'],
        'nombre' => trim((string) ($fila['vNombre'] ?? '')) !== ''
            ? (string) $fila['vNombre']
            : (string) $fila['vUsuario'],
    ];
    $_SESSION['actividad'] = time();
}

function exigirLogin(): array
{
    $usuario = usuarioActual();
    if ($usuario !== null) {
        return $usuario;
    }
    $inactiva = !empty($GLOBALS['sesion_inactiva']);
    $acepta = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    if (str_contains($acepta, 'application/json')) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'inactiva' => $inactiva,
            'mensaje' => $inactiva ? 'La sesion se cerro por inactividad.' : 'Debes iniciar sesion.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header('Location: login.php' . ($inactiva ? '?inactivo=1' : ''));
    exit;
}

function sedeActual(): ?array
{
    iniciarSesion();
    $sede = $_SESSION['sede'] ?? null;
    if (!is_array($sede) || !isset($sede['id'], $sede['empresa'], $sede['nombre'])) {
        return null;
    }

    return $sede;
}

function recordarSede(array $sede): void
{
    iniciarSesion();
    $_SESSION['sede'] = [
        'empresa' => (int) $sede['empresa'],
        'id' => (int) $sede['id'],
        'nombre' => (string) $sede['nombre'],
    ];
}

function resolverSedeUnica(array $sedes): ?array
{
    iniciarSesion();
    $_SESSION['sedes_varias'] = count($sedes) > 1;
    if (count($sedes) !== 1) {
        unset($_SESSION['sede_unica']);

        return null;
    }

    $_SESSION['sede_unica'] = [
        'empresa' => (int) $sedes[0]['empresa'],
        'id' => (int) $sedes[0]['id'],
        'nombre' => (string) $sedes[0]['nombre'],
    ];
    recordarSede($_SESSION['sede_unica']);

    return sedeActual();
}

function variasSedes(): bool
{
    iniciarSesion();
    if (!empty($_SESSION['sedes_varias'])) {
        return true;
    }
    if (isset($_SESSION['sede_unica']) && is_array($_SESSION['sede_unica'])) {
        $actual = sedeActual();
        $unica = $_SESSION['sede_unica'];
        if ($actual === null || (int) $actual['id'] !== (int) $unica['id'] || (int) $actual['empresa'] !== (int) $unica['empresa']) {
            recordarSede($unica);
        }

        return false;
    }

    $lista = AutenticacionControlador::sedes();
    if (!($lista['cuerpo']['ok'] ?? false)) {
        return true;
    }

    resolverSedeUnica($lista['cuerpo']['sedes'] ?? []);

    return !empty($_SESSION['sedes_varias']);
}

function marcarDocumentoAbierto(string $regreso): void
{
    iniciarSesion();
    $_SESSION['documento_abierto'] = $regreso;
}

function cerrarDocumentoAbierto(): void
{
    iniciarSesion();
    unset($_SESSION['documento_abierto']);
}

function marcarSedeBloqueada(string $regreso): void
{
    iniciarSesion();
    $_SESSION['sede_bloqueada'] = $regreso;
}

function cerrarSedeBloqueada(): void
{
    iniciarSesion();
    unset($_SESSION['sede_bloqueada']);
}

function sedeBloqueada(): string
{
    iniciarSesion();
    $url = $_SESSION['sede_bloqueada'] ?? '';
    if (!is_string($url) || !preg_match('/^pagina\.php\?opcion=0801$/', $url)) {
        return '';
    }

    return $url;
}

function destinoPermitido(string $url): string
{
    $url = trim($url);
    if ($url === '' || strpbrk($url, "\r\n\\") !== false) {
        return '';
    }
    $partes = parse_url($url);
    if (!is_array($partes) || isset($partes['scheme']) || isset($partes['host'])) {
        return '';
    }
    $ruta = $partes['path'] ?? '';
    if ($ruta !== 'index.php' && $ruta !== 'pagina.php') {
        return '';
    }

    return $url;
}

function documentoAbierto(): string
{
    iniciarSesion();
    $url = $_SESSION['documento_abierto'] ?? '';
    if (!is_string($url) || !preg_match('/^pagina\.php\?opcion=[0-9A-Za-z]+&accion=(nuevo|editar)(&id=\d+)?$/', $url)) {
        return '';
    }

    return $url;
}

function exigirSede(): array
{
    $sede = sedeActual();
    if ($sede !== null) {
        return $sede;
    }

    $lista = AutenticacionControlador::sedes();
    if ($lista['cuerpo']['ok'] ?? false) {
        $unica = resolverSedeUnica($lista['cuerpo']['sedes'] ?? []);
        if ($unica !== null) {
            return $unica;
        }
    }

    header('Location: sede.php');
    exit;
}

function cerrarSesion(): void
{
    iniciarSesion();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'] ?? '',
            $parametros['secure'],
            $parametros['httponly']
        );
    }

    session_destroy();
    unset($GLOBALS['sesion_foto']);
}
