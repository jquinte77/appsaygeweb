<?php

require __DIR__ . '/backend/cargar.php';

$usuarioSesion = exigirLogin();
$variasSedes = variasSedes();
$sedeSesion = exigirSede();
cerrarDocumentoAbierto();
cerrarSedeBloqueada();
$documentoAbierto = false;
$opcionActual = '';
$pantalla = 'panel';
$tituloPagina = '';
$miga = 'Panel';

$panelRespuesta = PanelControlador::resumen();
$panel = $panelRespuesta['cuerpo'];
$panel += [
    'conectada' => false,
    'mensaje' => 'No se pudo cargar el panel.',
    'version' => '',
    'opciones' => 0,
    'accesos' => [],
];

$menuRespuesta = MenuControlador::arbol();
$menu = $menuRespuesta['cuerpo']['menu'] ?? [];
$vistaContenido = __DIR__ . '/frontend/vistas/panel.php';

require __DIR__ . '/frontend/vistas/inicio.php';
