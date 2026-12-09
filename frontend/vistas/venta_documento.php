<?php
$datos = $formularioVenta['datos'];
$lineas = $formularioVenta['lineas'] ?? [];
$esEdicion = ($formularioVenta['modo'] ?? '') === 'editar';
$tituloDocumento = ($esEdicion ? 'Modificar ' : 'Visualizar ') . ($opcion['nombre'] ?? 'documento');
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars($tituloDocumento, ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <div class="card-body">
            <h4 class="fs-6 mb-2">Cabecera</h4>
            <div class="row g-2 mb-3">
                <div class="col-md-auto">
                    <label class="form-label" for="numero">Numero</label>
                    <input class="form-control form-control-sm" id="numero" value="<?= htmlspecialchars($datos['numero'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="fecha">Fecha</label>
                    <input class="form-control form-control-sm" id="fecha" value="<?= htmlspecialchars($datos['fecha'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="estado">Estado</label>
                    <input class="form-control form-control-sm" id="estado" value="<?= htmlspecialchars($datos['estado'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <div class="col-md">
                    <label class="form-label" for="cliente">Cliente</label>
                    <input class="form-control form-control-sm" id="cliente" value="<?= htmlspecialchars($datos['cliente'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
            </div>
            <?php
$cuerpoEditable = $esEdicion;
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
