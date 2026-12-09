<?php

class PersonasControlador
{
    public static function consultarDocumento(string $numero): array
    {
        $numero = preg_replace('/\s+/', '', $numero) ?? '';
        if (preg_match('/^\d{8}$/', $numero)) {
            $consulta = consultarDniPublico($numero);
        } elseif (preg_match('/^\d{11}$/', $numero)) {
            $consulta = consultarRucPublico($numero);
        } else {
            return respuestaError('El documento debe tener 8 digitos para DNI o 11 para RUC.', 422);
        }
        if (!($consulta['ok'] ?? false)) {
            return respuestaError((string) ($consulta['mensaje'] ?? 'No se pudo consultar el documento.'), 422);
        }

        unset($consulta['ok']);

        return respuestaOk($consulta);
    }

    public static function tipos(string $actual = ''): array
    {
        return conBase(function ($conexion) use ($actual): array {
            return respuestaOk(['tipos' => tiposDocumentoIdentidad($conexion, $actual)]);
        });
    }

    public static function listar(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            $opcion = opcionDePersona($conexion, (string) ($consulta['opcion'] ?? ''));
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $listado = listarPersonas($conexion, (int) ($consulta['pagina'] ?? 1), filtrosDePersonas($consulta), $opcion['tipoDoc']);

            return respuestaOk([
                'filas' => array_map([self::class, 'filaDeListado'], $listado['filas']),
                'total' => $listado['total'],
                'pagina' => $listado['pagina'],
                'paginas' => $listado['paginas'],
                'porPagina' => $listado['porPagina'],
                'filtros' => $listado['filtros'],
            ]);
        });
    }

    public static function obtener(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            $opcion = opcionDePersona($conexion, $opcionId);
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $persona = buscarPersona($conexion, $id, $opcion['tipoDoc']);
            if ($persona === null) {
                return respuestaError('No se encontro el registro.', 404);
            }

            return respuestaOk(['id' => $persona['id'], 'datos' => $persona['datos']]);
        });
    }

    public static function crear(array $entrada, array $usuario): array
    {
        return self::guardar($entrada, $usuario, 0);
    }

    public static function actualizar(int $id, array $entrada, array $usuario): array
    {
        return self::guardar($entrada, $usuario, $id);
    }

    public static function direcciones(int $id, string $opcionId): array
    {
        return conBase(function ($conexion) use ($id, $opcionId): array {
            $opcion = opcionDePersona($conexion, $opcionId);
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $persona = buscarPersona($conexion, $id, $opcion['tipoDoc']);
            if ($persona === null) {
                return respuestaError('No se encontro el registro.', 404);
            }

            return respuestaOk([
                'id' => $persona['id'],
                'persona' => self::resumenPersona($persona['datos']),
                'direcciones' => listarDomicilios($conexion, $persona['id']),
            ]);
        });
    }

    public static function guardarDirecciones(int $id, array $entrada, array $usuario): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        $direcciones = direccionesDeEntrada($entrada);
        $errores = validarDirecciones($direcciones);
        if ($errores !== []) {
            return conBase(function ($conexion) use ($id, $entrada, $direcciones, $errores): array {
                return self::respuestaDireccionesInvalidas($conexion, $id, $entrada, $direcciones, $errores);
            });
        }

        return conBase(function ($conexion) use ($id, $entrada, $direcciones, $usuario): array {
            $opcion = opcionDePersona($conexion, (string) ($entrada['opcion'] ?? ''));
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $persona = buscarPersona($conexion, $id, $opcion['tipoDoc']);
            if ($persona === null) {
                return respuestaError('No se encontro el registro.', 404);
            }
            $guardado = guardarDomicilios($conexion, $persona['id'], $direcciones, recortarTexto($usuario['usuario'] ?? '', 30));
            if (!$guardado['ok']) {
                return [
                    'codigo' => 422,
                    'cuerpo' => [
                        'ok' => false,
                        'errores' => [$guardado['mensaje']],
                        'direcciones' => $direcciones,
                        'persona' => self::resumenPersona($persona['datos']),
                        'id' => $persona['id'],
                    ],
                ];
            }

            return respuestaOk([
                'id' => $persona['id'],
                'mensaje' => 'Se guardaron las direcciones del registro ' . $persona['id'] . '.',
            ]);
        });
    }

    public static function pdf(array $consulta): array
    {
        return conBase(function ($conexion) use ($consulta): array {
            $opcion = opcionDePersona($conexion, (string) ($consulta['opcion'] ?? ''));
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $filas = listarPersonasCompletas($conexion, filtrosDePersonas($consulta), $opcion['tipoDoc']);

            return [
                'tipo' => 'pdf',
                'contenido' => pdfDeClientes($filas, $opcion['nombre'], datosDeEmpresaPdf($conexion)),
            ];
        });
    }

    private static function guardar(array $entrada, array $usuario, int $id): array
    {
        if (!tokenValido(isset($entrada['csrf']) ? (string) $entrada['csrf'] : null)) {
            return respuestaError('La sesion del formulario expiro. Vuelve a intentar.', 419);
        }

        $datos = datosDePersona($entrada);
        $errores = validarPersona($datos);
        if ($errores !== []) {
            return [
                'codigo' => 422,
                'cuerpo' => ['ok' => false, 'errores' => $errores, 'datos' => $datos],
            ];
        }

        return conBase(function ($conexion) use ($datos, $usuario, $id, $entrada): array {
            $opcion = opcionDePersona($conexion, (string) ($entrada['opcion'] ?? ''));
            if ($opcion === null) {
                return respuestaError('Esta opcion no corresponde a personas.', 404);
            }
            $actual = $id > 0 ? buscarPersona($conexion, $id, $opcion['tipoDoc']) : null;
            $tipos = tiposDocumentoIdentidad($conexion, (string) ($actual['datos']['tipoDocumento'] ?? ''));
            $permitido = false;
            foreach ($tipos as $tipo) {
                if ($tipo['codigo'] === $datos['tipoDocumento']) {
                    $permitido = true;
                    break;
                }
            }
            if (!$permitido || numeroDeTipoDocumento($datos['tipoDocumento']) === null) {
                return [
                    'codigo' => 422,
                    'cuerpo' => [
                        'ok' => false,
                        'errores' => ['Elige el tipo de documento de identidad.'],
                        'datos' => $datos,
                        'tipos' => $tipos,
                    ],
                ];
            }
            $guardado = $id > 0
                ? modificarPersona($conexion, $id, $datos, $usuario, $opcion['tipoDoc'])
                : crearPersona($conexion, $datos, $usuario, $opcion['tipoDoc']);
            if (!$guardado['ok']) {
                return respuestaError($guardado['mensaje'], 400);
            }

            $verbo = $id > 0 ? 'actualizo' : 'registro';

            return respuestaOk([
                'id' => $guardado['id'],
                'mensaje' => 'Se ' . $verbo . ' el registro ' . $guardado['id'] . '.',
            ]);
        });
    }

    private static function respuestaDireccionesInvalidas($conexion, int $id, array $entrada, array $direcciones, array $errores): array
    {
        $opcion = opcionDePersona($conexion, (string) ($entrada['opcion'] ?? ''));
        $persona = $opcion === null ? null : buscarPersona($conexion, $id, $opcion['tipoDoc']);
        if ($opcion === null) {
            return respuestaError('Esta opcion no corresponde a personas.', 404);
        }
        if ($persona === null) {
            return respuestaError('No se encontro el registro.', 404);
        }

        return [
            'codigo' => 422,
            'cuerpo' => [
                'ok' => false,
                'errores' => $errores,
                'direcciones' => $direcciones,
                'persona' => self::resumenPersona($persona['datos']),
                'id' => $persona['id'],
            ],
        ];
    }

    private static function resumenPersona(array $datos): array
    {
        $nombre = $datos['razon'];
        if ($nombre === '') {
            $nombre = trim($datos['apellidoPaterno'] . ' ' . $datos['apellidoMaterno'] . ' ' . $datos['nombre']);
        }

        return [
            'documento' => $datos['documento'],
            'nombre' => $nombre,
        ];
    }

    private static function filaDeListado(array $fila): array
    {
        $activo = $fila['bActivo'] === true || $fila['bActivo'] === 1 || $fila['bActivo'] === '1';

        return [
            'id' => (int) $fila['iCodPer'],
            'documento' => trim((string) ($fila['vDocIDE'] ?? '')),
            'nombre' => nombreDePersona($fila),
            'telefono' => trim((string) ($fila['vTelfns'] ?? '')),
            'correo' => trim((string) ($fila['vEmail'] ?? '')),
            'activo' => $activo,
        ];
    }
}
