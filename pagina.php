<?php

require __DIR__ . '/backend/cargar.php';

$usuarioSesion = exigirLogin();
$variasSedes = variasSedes();
$sedeSesion = exigirSede();
$pantalla = 'pagina';
$opcionActual = trim((string) ($_POST['opcion'] ?? $_GET['opcion'] ?? ''));
$accion = trim((string) ($_POST['accion'] ?? $_GET['accion'] ?? ''));
$avisoPersona = '';
$avisoUsuario = '';
$avisoEmpresa = '';
$avisoSucursal = '';
$avisoTipCam = '';
$avisoNivel2 = '';
$avisoNivel1 = '';
$avisoArticulo = '';
$avisoKardex = '';
$avisoAlmacen = '';
$avisoSerie = '';
$avisoReporte = '';
$avisoTipo = 'success';
$formularioPersona = null;
$formularioDirecciones = null;
$formularioUsuario = null;
$formularioEmpresa = null;
$formularioSucursal = null;
$formularioNivel2 = null;
$formularioNivel1 = null;
$listado = null;
$listadoUsuarios = null;
$listadoEmpresas = null;
$listadoSucursales = null;
$listadoTipCam = null;
$listadoNivel2 = null;
$listadoNivel1 = null;
$listadoArticulos = null;
$listadoAlmacen = null;
$listadoVentas = null;
$listadoSeries = null;
$listadoReportes = null;
$resultadoReporte = null;
$formularioSerie = null;
$formularioAlmacen = null;
$formularioProforma = null;
$formularioVenta = null;
$formularioArticulo = null;
$listadoProductosKardex = null;
$productoKardex = null;
$movimientosKardex = null;
$stockKardex = null;

$opcionRespuesta = OpcionControlador::mostrar($opcionActual);
$opcion = $opcionRespuesta['cuerpo'];
if (($opcion['tipo'] ?? '') === '') {
    $opcion = ['tipo' => 'vacia', 'nombre' => 'Opcion no disponible', 'ruta' => ''];
}

if ($opcion['tipo'] === 'pedidos' && $accion === 'mesa') {
    responder(PedidosControlador::mesa((int) ($_GET['numero'] ?? 0), (string) ($_GET['ventana'] ?? ''), (int) ($_GET['sala'] ?? 0)));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'soltar-mesa') {
    responder(PedidosControlador::soltar(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'pulso-mesa') {
    responder(PedidosControlador::pulso(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $accion === 'impresora') {
    responder(PedidosControlador::impresora());
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar-impresora') {
    responder(PedidosControlador::guardarImpresora(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'enviar-comanda') {
    responder(PedidosControlador::enviarComanda(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'enviar-precuenta') {
    responder(PedidosControlador::enviarPrecuenta(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'nota-venta') {
    responder(PedidosControlador::notaVenta(entradaJson(), $sedeSesion, $usuarioSesion));
} elseif ($opcion['tipo'] === 'pedidos' && $accion === 'comanda') {
    $ticket = PedidosControlador::comanda((int) ($_GET['numero'] ?? 0), (int) ($_GET['sala'] ?? 0));
    if (!($ticket['cuerpo']['ok'] ?? false)) {
        http_response_code((int) ($ticket['codigo'] ?? 500));
        header('Content-Type: text/plain; charset=utf-8');
        echo (string) ($ticket['cuerpo']['mensaje'] ?? 'No se pudo imprimir la comanda.');
        exit;
    }
    $comanda = $ticket['cuerpo'];
    $salaComanda = trim((string) ($_GET['sala'] ?? ''));
    require __DIR__ . '/frontend/vistas/comanda_ticket.php';
    exit;
} elseif ($opcion['tipo'] === 'pedidos' && $accion === 'buscar-platos') {
    responder(PedidosControlador::buscarPlatos((string) ($_GET['q'] ?? ''), $sedeSesion));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'extraer-platos') {
    responder(PedidosControlador::extraer(entradaJson(), $sedeSesion, $usuarioSesion));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cantidad') {
    responder(PedidosControlador::cantidad(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar-plato') {
    responder(PedidosControlador::eliminar(entradaJson()));
} elseif ($opcion['tipo'] === 'pedidos' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar-observacion') {
    responder(PedidosControlador::observacion(entradaJson()));
} elseif ($opcion['tipo'] === 'personas' && $accion === 'consultar-documento') {
    responder(PersonasControlador::consultarDocumento((string) ($_GET['numero'] ?? '')));
} elseif ($opcion['tipo'] === 'personas' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? 0);
    $guardado = $accion === 'actualizar'
        ? PersonasControlador::actualizar($id, $_POST, $usuarioSesion)
        : PersonasControlador::crear($_POST, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_persona'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        $volver = destinoPermitido((string) ($_POST['volver'] ?? ''));
        header('Location: ' . ($volver !== '' ? $volver : 'pagina.php?opcion=' . rawurlencode($opcionActual)));
        exit;
    }
    $formularioPersona = [
        'id' => $accion === 'actualizar' ? $id : 0,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDePersona($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
        'tipos' => $guardado['cuerpo']['tipos'] ?? [],
        'volver' => destinoPermitido((string) ($_POST['volver'] ?? '')),
    ];
} elseif ($opcion['tipo'] === 'personas' && $accion === 'nuevo') {
    $documentoInicial = preg_replace('/\D/', '', (string) ($_GET['documento'] ?? ''));
    $formularioPersona = [
        'id' => 0,
        'datos' => datosDePersona(['documento' => $documentoInicial], true),
        'errores' => [],
        'tipos' => [],
        'volver' => destinoPermitido((string) ($_GET['volver'] ?? '')),
    ];
} elseif ($opcion['tipo'] === 'personas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar-direcciones') {
    $id = (int) ($_POST['id'] ?? 0);
    $guardado = PersonasControlador::guardarDirecciones($id, $_POST, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_persona'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        $paginaLista = max(1, (int) ($_POST['pagina'] ?? 1));
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=direcciones&id=' . $id . '&pagina=' . $paginaLista);
        exit;
    }
    if (($guardado['codigo'] ?? 0) === 422) {
        $formularioDirecciones = [
            'id' => (int) ($guardado['cuerpo']['id'] ?? $id),
            'persona' => $guardado['cuerpo']['persona'] ?? ['documento' => '', 'nombre' => ''],
            'direcciones' => $guardado['cuerpo']['direcciones'] ?? [],
            'errores' => $guardado['cuerpo']['errores'] ?? ['No se pudieron guardar las direcciones.'],
            'pagina' => max(1, (int) ($_POST['pagina'] ?? 1)),
        ];
    } else {
        $avisoPersona = $guardado['cuerpo']['mensaje'] ?? 'No se pudieron guardar las direcciones.';
        $avisoTipo = 'danger';
        $listado = PersonasControlador::listar($_GET)['cuerpo'];
    }
} elseif ($opcion['tipo'] === 'personas' && $accion === 'direcciones') {
    $direcciones = PersonasControlador::direcciones((int) ($_GET['id'] ?? 0), $opcionActual);
    if (!($direcciones['cuerpo']['ok'] ?? false)) {
        $avisoPersona = $direcciones['cuerpo']['mensaje'] ?? 'No se encontro el registro.';
        $avisoTipo = 'danger';
        $listado = PersonasControlador::listar($_GET)['cuerpo'];
    } else {
        iniciarSesion();
        $avisoPersona = (string) ($_SESSION['aviso_persona'] ?? '');
        $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
        unset($_SESSION['aviso_persona'], $_SESSION['aviso_tipo']);
        $formularioDirecciones = [
            'id' => $direcciones['cuerpo']['id'],
            'persona' => $direcciones['cuerpo']['persona'],
            'direcciones' => $direcciones['cuerpo']['direcciones'],
            'errores' => [],
            'pagina' => max(1, (int) ($_GET['pagina'] ?? 1)),
        ];
    }
} elseif ($opcion['tipo'] === 'personas' && $accion === 'editar') {
    $persona = PersonasControlador::obtener((int) ($_GET['id'] ?? 0), $opcionActual);
    if (!($persona['cuerpo']['ok'] ?? false)) {
        $avisoPersona = $persona['cuerpo']['mensaje'] ?? 'No se encontro el registro.';
        $avisoTipo = 'danger';
        $listado = PersonasControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioPersona = [
            'id' => $persona['cuerpo']['id'],
            'datos' => $persona['cuerpo']['datos'],
            'errores' => [],
            'tipos' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'personas') {
    $listado = PersonasControlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoPersona = (string) ($_SESSION['aviso_persona'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_persona'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'usuarios' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? -1);
    $guardado = $accion === 'actualizar'
        ? UsuariosControlador::actualizar($id, $_POST, $usuarioSesion)
        : UsuariosControlador::crear($_POST, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_usuario'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
        exit;
    }
    $formularioUsuario = [
        'id' => $accion === 'actualizar' ? $id : -1,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeUsuario($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
    ];
} elseif ($opcion['tipo'] === 'usuarios' && $accion === 'nuevo') {
    $formularioUsuario = ['id' => -1, 'datos' => datosDeUsuario([], true), 'errores' => []];
} elseif ($opcion['tipo'] === 'usuarios' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $usuario = UsuariosControlador::obtener((int) $_GET['id'], $opcionActual);
    if (!($usuario['cuerpo']['ok'] ?? false)) {
        $avisoUsuario = $usuario['cuerpo']['mensaje'] ?? 'No se encontro el usuario.';
        $avisoTipo = 'danger';
        $listadoUsuarios = UsuariosControlador::listar($_GET, (int) ($usuarioSesion['id'] ?? -1))['cuerpo'];
    } else {
        $formularioUsuario = [
            'id' => $usuario['cuerpo']['id'],
            'datos' => $usuario['cuerpo']['datos'],
            'errores' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'usuarios') {
    $listadoUsuarios = UsuariosControlador::listar($_GET, (int) ($usuarioSesion['id'] ?? -1))['cuerpo'];
    iniciarSesion();
    $avisoUsuario = (string) ($_SESSION['aviso_usuario'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_usuario'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'consultar-ruc') {
    responder(EmpresasControlador::consultarRuc((string) ($_GET['numero'] ?? '')));
} elseif ($opcion['tipo'] === 'empresas' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar-sucursal' || $accion === 'actualizar-sucursal')) {
    $empresaId = (int) ($_POST['empresa'] ?? -1);
    $id = (int) ($_POST['id'] ?? -1);
    $guardado = $accion === 'actualizar-sucursal'
        ? SucursalesControlador::actualizar($id, $_POST, $usuarioSesion)
        : SucursalesControlador::crear($_POST, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_sucursal'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=sucursales&empresa=' . $empresaId);
        exit;
    }
    $preparado = SucursalesControlador::preparar($empresaId, $opcionActual);
    $formularioSucursal = [
        'id' => $accion === 'actualizar-sucursal' ? $id : -1,
        'empresa' => $preparado['cuerpo']['empresa'] ?? ['id' => $empresaId, 'razon' => ''],
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeSucursal($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
    ];
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'sucursal-nueva') {
    $preparado = SucursalesControlador::preparar((int) ($_GET['empresa'] ?? -1), $opcionActual);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoEmpresa = $preparado['cuerpo']['mensaje'] ?? 'No se encontro la empresa.';
        $avisoTipo = 'danger';
        $listadoEmpresas = EmpresasControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioSucursal = [
            'id' => -1,
            'empresa' => $preparado['cuerpo']['empresa'],
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'sucursal-editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $sucursal = SucursalesControlador::obtener((int) ($_GET['empresa'] ?? -1), (int) $_GET['id'], $opcionActual);
    if (!($sucursal['cuerpo']['ok'] ?? false)) {
        $avisoSucursal = $sucursal['cuerpo']['mensaje'] ?? 'No se encontro la sucursal.';
        $avisoTipo = 'danger';
        $listadoSucursales = SucursalesControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioSucursal = [
            'id' => $sucursal['cuerpo']['id'],
            'empresa' => $sucursal['cuerpo']['empresa'],
            'datos' => $sucursal['cuerpo']['datos'],
            'errores' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'sucursales') {
    $listadoSucursales = SucursalesControlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoSucursal = (string) ($_SESSION['aviso_sucursal'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_sucursal'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'empresas' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? -1);
    $guardado = $accion === 'actualizar'
        ? EmpresasControlador::actualizar($id, $_POST)
        : EmpresasControlador::crear($_POST);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_empresa'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
        exit;
    }
    $formularioEmpresa = [
        'id' => $accion === 'actualizar' ? $id : -1,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeEmpresa($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
    ];
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'nuevo') {
    $formularioEmpresa = ['id' => -1, 'datos' => datosDeEmpresa([], true), 'errores' => []];
} elseif ($opcion['tipo'] === 'empresas' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $empresa = EmpresasControlador::obtener((int) $_GET['id'], $opcionActual);
    if (!($empresa['cuerpo']['ok'] ?? false)) {
        $avisoEmpresa = $empresa['cuerpo']['mensaje'] ?? 'No se encontro la empresa.';
        $avisoTipo = 'danger';
        $listadoEmpresas = EmpresasControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioEmpresa = [
            'id' => $empresa['cuerpo']['id'],
            'datos' => $empresa['cuerpo']['datos'],
            'errores' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'empresas') {
    $listadoEmpresas = EmpresasControlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoEmpresa = (string) ($_SESSION['aviso_empresa'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_empresa'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'nivel1' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? -1);
    $guardado = $accion === 'actualizar'
        ? Nivel1Controlador::actualizar($id, $_POST)
        : Nivel1Controlador::crear($_POST);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_nivel1'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
        exit;
    }
    $preparado = Nivel1Controlador::preparar($opcionActual);
    $formularioNivel1 = [
        'id' => $accion === 'actualizar' ? $id : -1,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeNivel1($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
        'catalogo' => $preparado['cuerpo']['catalogo'] ?? ['niveles' => [], 'sucursales' => []],
    ];
} elseif ($opcion['tipo'] === 'nivel1' && $accion === 'nuevo') {
    $preparado = Nivel1Controlador::preparar($opcionActual);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoNivel1 = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoNivel1 = Nivel1Controlador::listar($_GET)['cuerpo'];
    } else {
        $formularioNivel1 = [
            'id' => -1,
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $preparado['cuerpo']['catalogo'],
        ];
    }
} elseif ($opcion['tipo'] === 'nivel1' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $nivel = Nivel1Controlador::obtener((int) $_GET['id'], $opcionActual);
    if (!($nivel['cuerpo']['ok'] ?? false)) {
        $avisoNivel1 = $nivel['cuerpo']['mensaje'] ?? 'No se encontro el nivel 1.';
        $avisoTipo = 'danger';
        $listadoNivel1 = Nivel1Controlador::listar($_GET)['cuerpo'];
    } else {
        $formularioNivel1 = [
            'id' => $nivel['cuerpo']['id'],
            'datos' => $nivel['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $nivel['cuerpo']['catalogo'],
        ];
    }
} elseif ($opcion['tipo'] === 'nivel1') {
    $listadoNivel1 = Nivel1Controlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoNivel1 = (string) ($_SESSION['aviso_nivel1'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_nivel1'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'nivel2' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? -1);
    $guardado = $accion === 'actualizar'
        ? Nivel2Controlador::actualizar($id, $_POST)
        : Nivel2Controlador::crear($_POST);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_nivel2'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
        exit;
    }
    $preparado = Nivel2Controlador::preparar($opcionActual);
    $formularioNivel2 = [
        'id' => $accion === 'actualizar' ? $id : -1,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeNivel2($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
        'catalogo' => $preparado['cuerpo']['catalogo'] ?? ['nivel1' => [], 'sucursales' => []],
    ];
} elseif ($opcion['tipo'] === 'nivel2' && $accion === 'nuevo') {
    $preparado = Nivel2Controlador::preparar($opcionActual);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoNivel2 = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoNivel2 = Nivel2Controlador::listar($_GET)['cuerpo'];
    } else {
        $formularioNivel2 = [
            'id' => -1,
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $preparado['cuerpo']['catalogo'],
        ];
    }
} elseif ($opcion['tipo'] === 'nivel2' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $nivel = Nivel2Controlador::obtener((int) $_GET['id'], $opcionActual);
    if (!($nivel['cuerpo']['ok'] ?? false)) {
        $avisoNivel2 = $nivel['cuerpo']['mensaje'] ?? 'No se encontro el nivel 2.';
        $avisoTipo = 'danger';
        $listadoNivel2 = Nivel2Controlador::listar($_GET)['cuerpo'];
    } else {
        $formularioNivel2 = [
            'id' => $nivel['cuerpo']['id'],
            'datos' => $nivel['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $nivel['cuerpo']['catalogo'],
        ];
    }
} elseif ($opcion['tipo'] === 'nivel2') {
    $listadoNivel2 = Nivel2Controlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoNivel2 = (string) ($_SESSION['aviso_nivel2'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_nivel2'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'articulos' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $id = (int) ($_POST['id'] ?? 0);
    $guardado = $accion === 'actualizar'
        ? ArticulosControlador::actualizar($id, $_POST, $usuarioSesion)
        : ArticulosControlador::crear($_POST, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_articulo'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
        exit;
    }
    $preparado = ArticulosControlador::preparar($opcionActual);
    $formularioArticulo = [
        'id' => $accion === 'actualizar' ? $id : 0,
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeArticulo($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
        'catalogo' => $preparado['cuerpo']['catalogo'] ?? ['niveles2' => [], 'niveles1' => [], 'sucursales' => []],
    ];
} elseif ($opcion['tipo'] === 'articulos' && $accion === 'nuevo') {
    $preparado = ArticulosControlador::preparar($opcionActual);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoArticulo = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoArticulos = ArticulosControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioArticulo = [
            'id' => 0,
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $preparado['cuerpo']['catalogo'],
        ];
    }
} elseif ($opcion['tipo'] === 'articulos' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $articulo = ArticulosControlador::obtener((int) $_GET['id'], $opcionActual);
    if (!($articulo['cuerpo']['ok'] ?? false)) {
        $avisoArticulo = $articulo['cuerpo']['mensaje'] ?? 'No se encontro el articulo.';
        $avisoTipo = 'danger';
        $listadoArticulos = ArticulosControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioArticulo = [
            'id' => $articulo['cuerpo']['id'],
            'datos' => $articulo['cuerpo']['datos'],
            'catalogo' => $articulo['cuerpo']['catalogo'],
            'errores' => [],
        ];
    }
} elseif ($opcion['tipo'] === 'articulos') {
    $listadoArticulos = ArticulosControlador::listar($_GET)['cuerpo'];
    iniciarSesion();
    $avisoArticulo = (string) ($_SESSION['aviso_articulo'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_articulo'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'kardex' && $accion === 'ver') {
    $producto = KardexControlador::ver((int) ($_GET['id'] ?? 0), (string) ($_GET['codigo'] ?? ''), $_GET);
    if ($producto['cuerpo']['ok'] ?? false) {
        $productoKardex = $producto['cuerpo'];
    } else {
        $avisoKardex = $producto['cuerpo']['mensaje'] ?? 'No se encontro el producto.';
        $avisoTipo = 'danger';
        $listadoProductosKardex = KardexControlador::listar($_GET)['cuerpo'];
    }
} elseif ($opcion['tipo'] === 'kardex' && $accion === 'kardex') {
    $movimientos = KardexControlador::kardex((int) ($_GET['id'] ?? 0), (string) ($_GET['codigo'] ?? ''), $_GET);
    if ($movimientos['cuerpo']['ok'] ?? false) {
        $movimientosKardex = $movimientos['cuerpo'];
    } else {
        $avisoKardex = $movimientos['cuerpo']['mensaje'] ?? 'No se pudo leer el kardex.';
        $avisoTipo = 'danger';
        $producto = KardexControlador::ver((int) ($_GET['id'] ?? 0), (string) ($_GET['codigo'] ?? ''), $_GET);
        if ($producto['cuerpo']['ok'] ?? false) {
            $movimientosKardex = [
                'producto' => $producto['cuerpo']['producto'],
                'filas' => [],
                'total' => 0,
                'filtros' => $producto['cuerpo']['filtros'],
            ];
        } else {
            $listadoProductosKardex = KardexControlador::listar($_GET)['cuerpo'];
        }
    }
} elseif ($opcion['tipo'] === 'kardex' && $accion === 'stock-sede') {
    responder(KardexControlador::stockSedes((int) ($_GET['id'] ?? 0), $opcionActual));
} elseif ($opcion['tipo'] === 'kardex' && $accion === 'stock') {
    $stock = KardexControlador::stock((int) ($_GET['id'] ?? 0), (string) ($_GET['codigo'] ?? ''), $_GET);
    if ($stock['cuerpo']['ok'] ?? false) {
        $stockKardex = $stock['cuerpo'];
    } else {
        $avisoKardex = $stock['cuerpo']['mensaje'] ?? 'No se pudo leer el stock.';
        $avisoTipo = 'danger';
        $producto = KardexControlador::ver((int) ($_GET['id'] ?? 0), (string) ($_GET['codigo'] ?? ''), $_GET);
        if ($producto['cuerpo']['ok'] ?? false) {
            $productoKardex = $producto['cuerpo'];
        } else {
            $listadoProductosKardex = KardexControlador::listar($_GET)['cuerpo'];
        }
    }
} elseif ($opcion['tipo'] === 'kardex') {
    $listadoProductosKardex = KardexControlador::listar($_GET)['cuerpo'];
} elseif ($opcion['tipo'] === 'almacen' && $accion === 'articulos') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(AlmacenControlador::buscarArticulos($_GET, $sedeSesion), JSON_UNESCAPED_UNICODE);
    exit;
} elseif ($opcion['tipo'] === 'almacen' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar') {
    $guardado = (int) ($_POST['id'] ?? 0) > 0
        ? AlmacenControlador::actualizar($_POST, $usuarioSesion, $sedeSesion)
        : AlmacenControlador::crear($_POST, $usuarioSesion, $sedeSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_almacen'] = $guardado['cuerpo']['mensaje'];
        $_SESSION['aviso_tipo'] = 'success';
        $fechaGuardada = (string) ($guardado['cuerpo']['fecha'] ?? '');
        $destino = destinoPermitido((string) ($_POST['destino'] ?? ''));
        if ($destino === '') {
            $destino = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&desde=' . rawurlencode($fechaGuardada) . '&hasta=' . rawurlencode($fechaGuardada);
        }
        header('Location: ' . $destino);
        exit;
    }
    $formularioAlmacen = [
        'id' => (int) ($_POST['id'] ?? 0),
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeIngreso($_POST),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? ('No se pudo guardar el ' . ($opcionActual === '030302' ? 'egreso' : 'ingreso') . '.')],
        'series' => $guardado['cuerpo']['series'] ?? [],
        'clase' => (int) ($guardado['cuerpo']['clase'] ?? 0),
        'tipo' => (int) ($guardado['cuerpo']['tipo'] ?? 0),
        'sucursalId' => (int) ($guardado['cuerpo']['sucursalId'] ?? ($sedeSesion['id'] ?? 0)),
        'sucursal' => $sedeSesion['nombre'],
    ];
} elseif ($opcion['tipo'] === 'almacen' && $accion === 'imprimir' && isset($_GET['id']) && $_GET['id'] !== '') {
    $pdf = AlmacenControlador::imprimir((int) $_GET['id'], $opcionActual);
    if (($pdf['tipo'] ?? '') === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $pdf['nombre'] . '"');
        header('Content-Length: ' . strlen((string) $pdf['contenido']));
        echo $pdf['contenido'];
        exit;
    }
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($pdf['cuerpo']['mensaje'] ?? 'No se pudo imprimir el documento.');
    $_SESSION['aviso_tipo'] = 'danger';
    header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
    exit;
} elseif ($opcion['tipo'] === 'almacen' && $accion === 'editar' && isset($_GET['id']) && $_GET['id'] !== '') {
    $preparado = AlmacenControlador::obtener((int) $_GET['id'], $opcionActual, $sedeSesion);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoAlmacen = $preparado['cuerpo']['mensaje'] ?? ('No se encontro el ' . ($opcionActual === '030302' ? 'egreso' : 'ingreso') . '.');
        $avisoTipo = 'danger';
        $listadoAlmacen = AlmacenControlador::listar($_GET, $sedeSesion)['cuerpo'];
    } else {
        $formularioAlmacen = [
            'id' => (int) ($preparado['cuerpo']['id'] ?? 0),
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => $preparado['cuerpo']['errores'] ?? [],
            'series' => $preparado['cuerpo']['series'] ?? [],
            'clase' => (int) ($preparado['cuerpo']['clase'] ?? 0),
            'tipo' => (int) ($preparado['cuerpo']['tipo'] ?? 0),
            'sucursalId' => (int) ($preparado['cuerpo']['sucursalId'] ?? 0),
            'sucursal' => $sedeSesion['nombre'],
        ];
    }
} elseif ($opcion['tipo'] === 'almacen' && $accion === 'nuevo') {
    $preparado = AlmacenControlador::preparar($opcionActual, $sedeSesion);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoAlmacen = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoAlmacen = AlmacenControlador::listar($_GET, $sedeSesion)['cuerpo'];
    } else {
        $formularioAlmacen = [
            'id' => 0,
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => $preparado['cuerpo']['errores'] ?? [],
            'series' => $preparado['cuerpo']['series'] ?? [],
            'clase' => (int) ($preparado['cuerpo']['clase'] ?? 0),
            'tipo' => (int) ($preparado['cuerpo']['tipo'] ?? 0),
            'sucursal' => $sedeSesion['nombre'],
            'tasaIgv' => (float) ($preparado['cuerpo']['tasaIgv'] ?? 18),
        ];
    }
} elseif ($opcion['tipo'] === 'almacen') {
    $listadoAlmacen = AlmacenControlador::listar($_GET, $sedeSesion)['cuerpo'];
} elseif (($opcion['tipo'] === 'ventas' || $opcion['tipo'] === 'compras') && $accion === 'buscar-productos') {
    responder(VentasControlador::buscarProductos((string) ($_GET['q'] ?? ''), $sedeSesion));
} elseif ($opcion['tipo'] === 'ventas' && $accion === 'unidades') {
    responder(VentasControlador::unidades((int) ($_GET['articulo'] ?? 0), $sedeSesion));
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar-texto') {
    responder(VentasControlador::cambiarTexto($_POST, $opcionActual, $sedeSesion));
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar-importe') {
    responder(VentasControlador::cambiarImporte($_POST, $opcionActual, $sedeSesion));
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar-unidad') {
    responder(VentasControlador::cambiarUnidad($_POST, $opcionActual, $sedeSesion));
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'anular-sunat') {
    $anulacion = VentasControlador::anular($_POST, $opcionActual, $sedeSesion);
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($anulacion['cuerpo']['mensaje'] ?? 'No se pudo anular el documento.');
    $_SESSION['aviso_tipo'] = ($anulacion['cuerpo']['ok'] ?? false) ? 'success' : 'danger';
    $regreso = 'pagina.php?opcion=' . rawurlencode($opcionActual);
    $idAnulacion = trim((string) ($_POST['id'] ?? ''));
    if ($idAnulacion !== '') {
        $regreso .= '&accion=ver&id=' . rawurlencode($idAnulacion);
    }
    header('Location: ' . $regreso);
    exit;
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'estado-sunat') {
    $estadoSunat = VentasControlador::estado($_POST, $opcionActual, $sedeSesion);
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($estadoSunat['cuerpo']['mensaje'] ?? 'No se pudo consultar el estado en SUNAT.');
    $_SESSION['aviso_tipo'] = ($estadoSunat['cuerpo']['ok'] ?? false) ? 'success' : 'danger';
    $regreso = 'pagina.php?opcion=' . rawurlencode($opcionActual);
    $idEstado = trim((string) ($_POST['id'] ?? ''));
    if ($idEstado !== '') {
        $regreso .= '&accion=ver&id=' . rawurlencode($idEstado);
    }
    header('Location: ' . $regreso);
    exit;
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'enviar-sunat') {
    $envio = VentasControlador::enviar($_POST, $opcionActual, $sedeSesion);
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($envio['cuerpo']['mensaje'] ?? 'No se pudo enviar el comprobante a SUNAT.');
    $_SESSION['aviso_tipo'] = ($envio['cuerpo']['ok'] ?? false) ? 'success' : 'danger';
    $regreso = 'pagina.php?opcion=' . rawurlencode($opcionActual);
    $idEnvio = trim((string) ($_POST['id'] ?? ''));
    if ($idEnvio !== '') {
        $regreso .= '&accion=ver&id=' . rawurlencode($idEnvio);
    }
    header('Location: ' . $regreso);
    exit;
} elseif ($opcion['tipo'] === 'ventas' && $accion === 'xml-sunat' && isset($_GET['id']) && $_GET['id'] !== '') {
    $xml = VentasControlador::xml((string) $_GET['id'], $opcionActual, $sedeSesion);
    if (($xml['tipo'] ?? '') === 'zip') {
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $xml['nombre'] . '"');
        header('Content-Length: ' . strlen((string) $xml['contenido']));
        echo $xml['contenido'];
        exit;
    }
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($xml['cuerpo']['mensaje'] ?? 'No se pudo crear el XML de SUNAT.');
    $_SESSION['aviso_tipo'] = 'danger';
    header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
    exit;
} elseif ($opcion['tipo'] === 'ventas' && $accion === 'imprimir' && isset($_GET['id']) && $_GET['id'] !== '') {
    $pdf = VentasControlador::imprimir((string) $_GET['id'], $opcionActual, $sedeSesion);
    if (($pdf['tipo'] ?? '') === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $pdf['nombre'] . '"');
        header('Content-Length: ' . strlen((string) $pdf['contenido']));
        echo $pdf['contenido'];
        exit;
    }
    iniciarSesion();
    $_SESSION['aviso_almacen'] = (string) ($pdf['cuerpo']['mensaje'] ?? 'No se pudo crear el PDF.');
    $_SESSION['aviso_tipo'] = 'danger';
    header('Location: pagina.php?opcion=' . rawurlencode($opcionActual));
    exit;
} elseif ($opcion['tipo'] === 'ventas' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'grabar') {
    $guardado = VentasControlador::grabar(entradaJson(), $opcionActual, $sedeSesion, $usuarioSesion);
    if ($guardado['cuerpo']['ok'] ?? false) {
        iniciarSesion();
        $_SESSION['aviso_almacen'] = (string) ($guardado['cuerpo']['mensaje'] ?? 'Se grabo el documento.');
        $_SESSION['aviso_tipo'] = 'success';
    }
    responder($guardado);
} elseif ($opcion['tipo'] === 'ventas' && $accion === 'consultar-cliente') {
    responder(VentasControlador::consultarCliente((string) ($_GET['numero'] ?? '')));
} elseif ($opcion['tipo'] === 'ventas' && ($accion === 'editar' || $accion === 'ver') && isset($_GET['id']) && $_GET['id'] !== '') {
    $preparado = VentasControlador::obtener((string) $_GET['id'], $opcionActual, $sedeSesion, true);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoAlmacen = $preparado['cuerpo']['mensaje'] ?? 'No se encontro el documento.';
        $avisoTipo = 'danger';
        $listadoVentas = VentasControlador::listar($_GET, $sedeSesion)['cuerpo'];
    } else {
        iniciarSesion();
        $avisoAlmacen = (string) ($_SESSION['aviso_almacen'] ?? '');
        $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
        unset($_SESSION['aviso_almacen'], $_SESSION['aviso_tipo']);
        $formularioVenta = [
            'id' => (string) ($preparado['cuerpo']['id'] ?? ''),
            'modo' => (string) ($preparado['cuerpo']['modo'] ?? 'ver'),
            'editable' => (bool) ($preparado['cuerpo']['editable'] ?? false),
            'datos' => $preparado['cuerpo']['datos'],
            'lineas' => $preparado['cuerpo']['lineas'] ?? [],
        ];
    }
} elseif ($opcion['tipo'] === 'ventas' && $accion === 'nuevo') {
    $preparado = VentasControlador::prepararNuevo($opcionActual, $sedeSesion);
    if (!($preparado['cuerpo']['ok'] ?? false) && !isset($preparado['cuerpo']['series'])) {
        $avisoAlmacen = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoVentas = VentasControlador::listar($_GET, $sedeSesion)['cuerpo'];
    } else {
        $formularioProforma = [
            'datos' => $preparado['cuerpo']['datos'] ?? ['serie' => '', 'fecha' => ''],
            'errores' => $preparado['cuerpo']['errores'] ?? [$preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.'],
            'series' => $preparado['cuerpo']['series'] ?? [],
            'condiciones' => $preparado['cuerpo']['condiciones'] ?? [],
            'operaciones' => $preparado['cuerpo']['operaciones'] ?? [],
            'clase' => (int) ($preparado['cuerpo']['clase'] ?? 0),
            'tipo' => (int) ($preparado['cuerpo']['tipo'] ?? 0),
            'sucursalId' => (int) ($preparado['cuerpo']['sucursalId'] ?? 0),
            'tasaIgv' => (float) ($preparado['cuerpo']['tasaIgv'] ?? 18),
        ];
    }
} elseif ($opcion['tipo'] === 'compras') {
    $preparado = VentasControlador::prepararNuevoCompra($opcionActual, $sedeSesion);
    $formularioProforma = [
        'datos' => $preparado['cuerpo']['datos'] ?? ['serie' => '', 'fecha' => ''],
        'errores' => $preparado['cuerpo']['errores'] ?? [$preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.'],
        'series' => $preparado['cuerpo']['series'] ?? [],
        'condiciones' => $preparado['cuerpo']['condiciones'] ?? [],
        'operaciones' => $preparado['cuerpo']['operaciones'] ?? [],
        'clase' => (int) ($preparado['cuerpo']['clase'] ?? 0),
        'tipo' => (int) ($preparado['cuerpo']['tipo'] ?? 0),
        'sucursalId' => (int) ($preparado['cuerpo']['sucursalId'] ?? ($sedeSesion['id'] ?? 0)),
        'tasaIgv' => (float) ($preparado['cuerpo']['tasaIgv'] ?? 18),
    ];
} elseif ($opcion['tipo'] === 'ventas') {
    $listadoVentas = VentasControlador::listar($_GET, $sedeSesion)['cuerpo'];
    iniciarSesion();
    $avisoAlmacen = (string) ($_SESSION['aviso_almacen'] ?? '');
    $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    unset($_SESSION['aviso_almacen'], $_SESSION['aviso_tipo']);
} elseif ($opcion['tipo'] === 'reportes' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'pdf') {
    $pdf = ReportesControlador::pdf($_POST);
    if (($pdf['tipo'] ?? '') === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $pdf['nombre'] . '"');
        header('Content-Length: ' . strlen((string) $pdf['contenido']));
        echo $pdf['contenido'];
        exit;
    }
    $resultadoReporte = [
        'ok' => false,
        'mensaje' => $pdf['cuerpo']['mensaje'] ?? 'No se pudo crear el PDF.',
        'nombre' => 'Reporte',
        'procedimiento' => '',
        'volver' => destinoPermitido((string) ($_POST['volver'] ?? '')) ?: 'pagina.php?opcion=0801',
        'id' => (int) ($_POST['id'] ?? 0),
        'parametros' => [],
        'columnas' => [],
        'filas' => [],
        'total' => 0,
        'truncado' => false,
    ];
} elseif ($opcion['tipo'] === 'reportes' && $_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'ejecutar') {
    $ejecutado = ReportesControlador::ejecutar($_POST);
    $resultadoReporte = $ejecutado['cuerpo'];
    if (!isset($resultadoReporte['filas'])) {
        $volver = destinoPermitido((string) ($_POST['volver'] ?? ''));
        $resultadoReporte = [
            'ok' => false,
            'mensaje' => $resultadoReporte['mensaje'] ?? 'No se pudo ejecutar el reporte.',
            'nombre' => 'Reporte',
            'procedimiento' => '',
            'volver' => $volver !== '' ? $volver : 'pagina.php?opcion=0801',
            'columnas' => [],
            'filas' => [],
            'total' => 0,
            'truncado' => false,
        ];
    }
} elseif ($opcion['tipo'] === 'reportes' && $accion === 'parametros') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(ReportesControlador::parametros($_GET), JSON_UNESCAPED_UNICODE);
    exit;
} elseif ($opcion['tipo'] === 'reportes') {
    $listadoReportes = ReportesControlador::listar($_GET)['cuerpo'];
} elseif ($opcion['tipo'] === 'tipcam') {
    $listadoTipCam = TipCamControlador::listar($_GET)['cuerpo'];
} elseif ($opcion['tipo'] === 'series' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'guardar' || $accion === 'actualizar')) {
    $guardado = $accion === 'actualizar'
        ? SeriesControlador::actualizar($_POST)
        : SeriesControlador::crear($_POST);
    if ($guardado['cuerpo']['ok'] ?? false) {
        $volver = destinoPermitido((string) ($_POST['volver'] ?? ''));
        if ($volver === '') {
            iniciarSesion();
            $_SESSION['aviso_serie'] = $guardado['cuerpo']['mensaje'];
            $_SESSION['aviso_tipo'] = 'success';
            $volver = $guardado['cuerpo']['regreso'];
        }
        header('Location: ' . $volver);
        exit;
    }
    $formularioSerie = [
        'nuevo' => $accion !== 'actualizar',
        'datos' => $guardado['cuerpo']['datos'] ?? datosDeSerie($_POST, $accion !== 'actualizar'),
        'errores' => $guardado['cuerpo']['errores'] ?? [$guardado['cuerpo']['mensaje'] ?? 'No se pudo guardar.'],
        'catalogo' => $guardado['cuerpo']['catalogo'] ?? ['sucursales' => [], 'tipos' => []],
        'volver' => destinoPermitido((string) ($_POST['volver'] ?? '')),
    ];
} elseif ($opcion['tipo'] === 'series' && $accion === 'nuevo') {
    $preparado = SeriesControlador::preparar($_GET);
    if (!($preparado['cuerpo']['ok'] ?? false)) {
        $avisoSerie = $preparado['cuerpo']['mensaje'] ?? 'No se pudo abrir el formulario.';
        $avisoTipo = 'danger';
        $listadoSeries = SeriesControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioSerie = [
            'nuevo' => true,
            'datos' => $preparado['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $preparado['cuerpo']['catalogo'],
            'volver' => destinoPermitido((string) ($_GET['volver'] ?? '')),
        ];
    }
} elseif ($opcion['tipo'] === 'series' && $accion === 'editar') {
    $serie = SeriesControlador::obtener($_GET);
    if (!($serie['cuerpo']['ok'] ?? false)) {
        $avisoSerie = $serie['cuerpo']['mensaje'] ?? 'No se encontro la serie.';
        $avisoTipo = 'danger';
        $listadoSeries = SeriesControlador::listar($_GET)['cuerpo'];
    } else {
        $formularioSerie = [
            'nuevo' => false,
            'datos' => $serie['cuerpo']['datos'],
            'errores' => [],
            'catalogo' => $serie['cuerpo']['catalogo'],
            'volver' => destinoPermitido((string) ($_GET['volver'] ?? '')),
        ];
    }
} elseif ($opcion['tipo'] === 'series') {
    $listadoSeries = SeriesControlador::listar($_GET)['cuerpo'];
    if (isset($listadoSeries['filtros'])) {
        $pedido = filtrosDeSeries($_GET);
        $aplicado = $listadoSeries['filtros'];
        $distinto = $pedido['sucursal'] !== (string) $aplicado['sucursal']
            || $pedido['clase'] !== (string) $aplicado['clase']
            || $pedido['tipo'] !== (string) $aplicado['tipo'];
        if ($distinto) {
            header('Location: ' . urlListadoSeries($opcionActual, (int) ($listadoSeries['pagina'] ?? 1), $aplicado));
            exit;
        }
    }
    iniciarSesion();
    if ($avisoSerie === '') {
        $avisoSerie = (string) ($_SESSION['aviso_serie'] ?? '');
        $avisoTipo = (string) ($_SESSION['aviso_tipo'] ?? 'success');
    }
    unset($_SESSION['aviso_serie'], $_SESSION['aviso_tipo']);
}

if ($listado !== null && !isset($listado['filas'])) {
    $avisoPersona = $listado['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listado = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDePersonas($_GET),
    ];
}

if ($listadoAlmacen !== null && !isset($listadoAlmacen['filas'])) {
    $avisoAlmacen = $listadoAlmacen['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoAlmacen = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDeAlmacen($_GET),
    ];
}

if ($listadoProductosKardex !== null && !isset($listadoProductosKardex['filas'])) {
    $avisoKardex = $listadoProductosKardex['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoProductosKardex = [
        'filas' => [],
        'total' => 0,
        'filtros' => filtrosDeProductosKardex($_GET),
    ];
}

if ($listadoArticulos !== null && !isset($listadoArticulos['filas'])) {
    $avisoArticulo = $listadoArticulos['mensaje'] ?? 'No se pudo cargar el listado.';
    $listadoArticulos = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDeArticulos($_GET),
        'catalogo' => ['niveles2' => [], 'niveles1' => [], 'sucursales' => []],
    ];
}

if ($listadoSeries !== null && !isset($listadoSeries['filas'])) {
    $avisoSerie = $listadoSeries['mensaje'] ?? 'No se pudo cargar el listado.';
    $listadoSeries = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDeSeries($_GET),
        'catalogo' => ['sucursales' => [], 'tipos' => []],
    ];
}

if ($listadoReportes !== null && !isset($listadoReportes['filas'])) {
    $avisoReporte = $listadoReportes['mensaje'] ?? 'No se pudo cargar el listado.';
    $listadoReportes = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDeReportes($_GET),
    ];
}

if ($listadoTipCam !== null && !isset($listadoTipCam['filas'])) {
    $avisoTipCam = $listadoTipCam['mensaje'] ?? 'No se pudo cargar el listado.';
    $listadoTipCam = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'anio' => 0,
        'mes' => 0,
    ];
}

if ($listadoSucursales !== null && !isset($listadoSucursales['filas'])) {
    $avisoEmpresa = $listadoSucursales['mensaje'] ?? 'No se pudo cargar las sucursales.';
    $avisoTipo = 'danger';
    $listadoSucursales = null;
    if ($listadoEmpresas === null) {
        $listadoEmpresas = EmpresasControlador::listar($_GET)['cuerpo'];
    }
}

if ($listadoEmpresas !== null && !isset($listadoEmpresas['filas'])) {
    $avisoEmpresa = $listadoEmpresas['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoEmpresas = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
    ];
}

if ($listadoNivel1 !== null && !isset($listadoNivel1['filas'])) {
    $avisoNivel1 = $listadoNivel1['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoNivel1 = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
    ];
}

if ($listadoNivel2 !== null && !isset($listadoNivel2['filas'])) {
    $avisoNivel2 = $listadoNivel2['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoNivel2 = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
    ];
}

if ($formularioUsuario !== null) {
    $catalogoVendedores = conBase(function ($conexion) use ($formularioUsuario): array {
        return respuestaOk([
            'vendedores' => listarVendedores($conexion, (int) ($formularioUsuario['datos']['vendedor'] ?? 0)),
        ]);
    });
    $formularioUsuario['vendedores'] = $catalogoVendedores['cuerpo']['vendedores'] ?? [];
}

if ($listadoUsuarios !== null && !isset($listadoUsuarios['filas'])) {
    $avisoUsuario = $listadoUsuarios['mensaje'] ?? 'No se pudo cargar el listado.';
    $avisoTipo = 'danger';
    $listadoUsuarios = [
        'filas' => [],
        'total' => 0,
        'pagina' => 1,
        'paginas' => 0,
        'porPagina' => 40,
        'filtros' => filtrosDeUsuarios($_GET),
    ];
}

$menu = MenuControlador::arbol()['cuerpo']['menu'] ?? [];

if ($formularioDirecciones !== null) {
    $tituloPagina = 'Direcciones';
    $miga = $opcion['nombre'] ?? 'Registros';
    $vistaContenido = __DIR__ . '/frontend/vistas/persona_direcciones.php';
} elseif ($formularioPersona !== null) {
    $tituloPagina = ($formularioPersona['id'] > 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Registros';
    $vistaContenido = __DIR__ . '/frontend/vistas/persona_nueva.php';
} elseif ($formularioUsuario !== null) {
    $tituloPagina = ($formularioUsuario['id'] >= 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Usuarios';
    $vistaContenido = __DIR__ . '/frontend/vistas/usuario_nuevo.php';
} elseif ($formularioSucursal !== null) {
    $tituloPagina = ($formularioSucursal['id'] >= 0 ? 'Modificar' : 'Nueva') . ' sucursal';
    $miga = 'Sucursales';
    $vistaContenido = __DIR__ . '/frontend/vistas/sucursal_nueva.php';
} elseif ($formularioEmpresa !== null) {
    $tituloPagina = ($formularioEmpresa['id'] >= 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Empresas';
    $vistaContenido = __DIR__ . '/frontend/vistas/empresa_nueva.php';
} elseif ($formularioNivel1 !== null) {
    $tituloPagina = ($formularioNivel1['id'] >= 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Nivel 1';
    $vistaContenido = __DIR__ . '/frontend/vistas/nivel1_nuevo.php';
} elseif ($listadoNivel1 !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/nivel1.php';
} elseif ($formularioNivel2 !== null) {
    $tituloPagina = ($formularioNivel2['id'] >= 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Nivel 2';
    $vistaContenido = __DIR__ . '/frontend/vistas/nivel2_nuevo.php';
} elseif ($listadoNivel2 !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/nivel2.php';
} elseif ($formularioArticulo !== null) {
    $tituloPagina = ($formularioArticulo['id'] > 0 ? 'Modificar' : 'Nuevo') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Articulos';
    $vistaContenido = __DIR__ . '/frontend/vistas/articulo_nuevo.php';
} elseif ($formularioAlmacen !== null) {
    $tituloPagina = ((int) ($formularioAlmacen['id'] ?? 0) > 0 ? 'Modificar ' : 'Nuevo ') . ($opcion['nombre'] ?? 'ingreso');
    $miga = $opcion['nombre'] ?? 'Ingreso';
    $vistaContenido = __DIR__ . '/frontend/vistas/almacen_nuevo.php';
} elseif ($listadoAlmacen !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/almacen.php';
} elseif ($formularioVenta !== null) {
    $tituloPagina = 'Visualizar ' . ($opcion['nombre'] ?? 'documento');
    $miga = $opcion['nombre'] ?? 'Ventas';
    $vistaContenido = __DIR__ . '/frontend/vistas/venta_documento.php';
} elseif ($formularioProforma !== null) {
    $tituloPagina = 'Nuevo ' . ($opcion['nombre'] ?? 'documento');
    $miga = $opcion['nombre'] ?? 'Ventas';
    $vistaContenido = __DIR__ . '/frontend/vistas/proforma_nueva.php';
} elseif ($listadoVentas !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/ventas.php';
} elseif ($movimientosKardex !== null) {
    $tituloPagina = 'Kardex ' . ($movimientosKardex['producto']['descripcion'] ?? '');
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/kardex_movimientos.php';
} elseif ($stockKardex !== null) {
    $tituloPagina = 'Stock ' . ($stockKardex['producto']['descripcion'] ?? '');
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/kardex_stock.php';
} elseif ($productoKardex !== null) {
    $tituloPagina = $productoKardex['producto']['descripcion'] ?? $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/kardex_producto.php';
} elseif ($listadoProductosKardex !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/kardex_productos.php';
} elseif ($listadoArticulos !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/articulos.php';
} elseif ($formularioSerie !== null) {
    $tituloPagina = ($formularioSerie['nuevo'] ? 'Nuevo' : 'Modificar') . ' ' . ($opcion['nombre'] ?? '');
    $miga = $opcion['nombre'] ?? 'Documentos';
    $vistaContenido = __DIR__ . '/frontend/vistas/serie_nueva.php';
} elseif ($listadoSeries !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/series.php';
} elseif ($resultadoReporte !== null) {
    $tituloPagina = $resultadoReporte['nombre'] !== '' ? $resultadoReporte['nombre'] : 'Reporte';
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/reporte_resultado.php';
} elseif ($listadoReportes !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/reportes.php';
} elseif ($listadoTipCam !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/tipcam.php';
} elseif ($listadoSucursales !== null) {
    $tituloPagina = 'Sucursales';
    $miga = 'Sucursales';
    $vistaContenido = __DIR__ . '/frontend/vistas/sucursales.php';
} elseif ($listadoEmpresas !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/empresas.php';
} elseif ($listadoUsuarios !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/usuarios.php';
} elseif ($listado !== null) {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/personas.php';
} elseif (($opcion['tipo'] ?? '') === 'pedidos') {
    $salasRestaurante = PedidosControlador::salas();
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/toma_pedidos.php';
} elseif (($opcion['tipo'] ?? '') === 'opcion') {
    $tituloPagina = $opcion['nombre'];
    $miga = $opcion['nombre'];
    $vistaContenido = __DIR__ . '/frontend/vistas/opcion.php';
} else {
    $tituloPagina = 'Opcion no disponible';
    $miga = 'Menu';
    $vistaContenido = __DIR__ . '/frontend/vistas/opcion_vacia.php';
}

$documentoAbierto = false;
if ($formularioAlmacen !== null) {
    $documentoAbierto = true;
    $idDocumento = (int) ($formularioAlmacen['id'] ?? 0);
    $regreso = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=' . ($idDocumento > 0 ? 'editar&id=' . $idDocumento : 'nuevo');
    marcarDocumentoAbierto($regreso);
    iniciarSesion();
    $avisoSede = (string) ($_SESSION['aviso_sede'] ?? '');
    unset($_SESSION['aviso_sede']);
    if ($avisoSede !== '') {
        $formularioAlmacen['errores'][] = $avisoSede;
    }
    cerrarSedeBloqueada();
} elseif ($listadoReportes !== null || $resultadoReporte !== null) {
    cerrarDocumentoAbierto();
    marcarSedeBloqueada('pagina.php?opcion=0801');
    iniciarSesion();
    $avisoSede = (string) ($_SESSION['aviso_sede'] ?? '');
    unset($_SESSION['aviso_sede']);
    if ($avisoSede !== '' && $avisoReporte === '') {
        $avisoReporte = $avisoSede;
    }
} elseif ($accion !== 'articulos') {
    cerrarDocumentoAbierto();
    cerrarSedeBloqueada();
}

if ($formularioPersona !== null && ($formularioPersona['tipos'] ?? []) === []) {
    $tiposDocumento = PersonasControlador::tipos((string) ($formularioPersona['datos']['tipoDocumento'] ?? ''));
    $formularioPersona['tipos'] = $tiposDocumento['cuerpo']['tipos'] ?? [];
    $documentoInicial = (string) ($formularioPersona['datos']['documento'] ?? '');
    if (preg_match('/^\d{11}$/', $documentoInicial) && ($formularioPersona['datos']['tipoDocumento'] ?? '') === '') {
        foreach ($formularioPersona['tipos'] as $tipoDocumento) {
            if (preg_match('/ruc/i', (string) ($tipoDocumento['nombre'] ?? '')) === 1) {
                $formularioPersona['datos']['tipoDocumento'] = (string) $tipoDocumento['codigo'];
                break;
            }
        }
    }
}

require __DIR__ . '/frontend/vistas/inicio.php';
