<?php
$datos = $formularioVenta['datos'];
$lineas = $formularioVenta['lineas'] ?? [];
$tituloDocumento = 'Visualizar ' . ($opcion['nombre'] ?? 'documento');
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars($tituloDocumento, ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <div class="card-body">
            <h4 class="fs-6 mb-2">Cabecera</h4>
            <div class="row g-2 mb-3">
                <div class="col-md-auto"><span>Estado: <?= htmlspecialchars($datos['estado'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md-auto"><span>Numero: <?= htmlspecialchars($datos['numero'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md-auto"><span>Fecha: <?= htmlspecialchars($datos['fecha'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md"><span>Cliente: <?= htmlspecialchars($datos['cliente'], ENT_QUOTES, 'UTF-8') ?></span></div>
            </div>
            <?php
$cuerpoEditable = false;
$cuerpoLineas = $lineas;
$cuerpoId = (string) $formularioVenta['id'];
$cuerpoTotales = [
    'gravado' => $datos['gravado'],
    'igv' => $datos['igv'],
    'total' => $datos['total'],
    'moneda' => (string) ($datos['moneda'] ?? ''),
    'tipoIgv' => (string) ($datos['tipoIgv'] ?? ''),
];
require __DIR__ . '/cuerpo_documento.php';
?>
<div class="card-footer d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            <a class="btn btn-outline-secondary btn-sm" data-imprimir href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=imprimir&amp;id=<?= rawurlencode((string) $formularioVenta['id']) ?>"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</a>
        </div>
    </div>
</div>
