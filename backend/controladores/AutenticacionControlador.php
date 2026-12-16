<?php

class AutenticacionControlador
{
    public static function entrar(array $entrada): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario caduco. Vuelve a intentarlo.', 419);
        }

        $usuario = trim((string) ($entrada['usuario'] ?? ''));
        $clave = (string) ($entrada['clave'] ?? '');

        return conBase(function ($conexion) use ($usuario, $clave): array {
            $fila = buscarUsuario($conexion, $usuario);
            $activo = $fila !== null && (
                $fila['bActivo'] === true || $fila['bActivo'] === 1 || $fila['bActivo'] === '1'
            );
            if ($activo && (int) $fila['siCodUsu'] === 0 && claveWebVacia($fila)) {
                return entrarRootConCodigo($fila, $clave);
            }
            if (!claveValida($fila, $clave) || $fila === null) {
                return respuestaError('Usuario o contraseña incorrectos.', 401);
            }

            recordarUsuario($fila);
            unset($_SESSION['sede']);

            return respuestaOk(['usuario' => usuarioActual()]);
        });
    }

    public static function sedes(): array
    {
        return conBase(function ($conexion): array {
            return respuestaOk(['sedes' => listarSedesActivas($conexion)]);
        });
    }

    public static function elegirSede(array $entrada): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario caduco. Vuelve a intentarlo.', 419);
        }

        $partes = explode(':', (string) ($entrada['sede'] ?? ''), 2);
        $empresa = (int) ($partes[0] ?? -1);
        $sucursal = (int) ($partes[1] ?? -1);

        return conBase(function ($conexion) use ($empresa, $sucursal): array {
            $sede = buscarSedeActiva($conexion, $empresa, $sucursal);
            if ($sede === null) {
                return respuestaError('Elige una sede activa.', 422);
            }

            recordarSede($sede);

            return respuestaOk(['sede' => sedeActual()]);
        });
    }

    public static function salir(array $entrada): array
    {
        if (tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            $usuario = usuarioActual(false);
            if ($usuario !== null) {
                cerrarOtrasSesiones((int) $usuario['id']);
            }
        }

        cerrarSesion();

        return respuestaOk(['mensaje' => 'Sesion cerrada.']);
    }
}
