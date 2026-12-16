<?php
$datos = $formularioVenta['datos'];
$lineas = $formularioVenta['lineas'] ?? [];
$tituloDocumento = 'Visualizar ' . ($opcion['nombre'] ?? 'documento');
$xmlSunat = esComprobanteElectronicoSunat((int) ($opcion['tipoDoc'] ?? 0));
?>
<div class="container-fluid">
    <?php if (($avisoAlmacen ?? '') !== ''): ?>
        <div class="alert alert-<?= ($avisoTipo ?? '') === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoAlmacen, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header d-flex align-items-center flex-wrap gap-3">
            <h3 class="card-title titulo-seccion mb-0"><?= htmlspecialchars($tituloDocumento, ENT_QUOTES, 'UTF-8') ?></h3>
            <?php if ($xmlSunat): ?>
                <?php $sunat = $datos['sunat'] ?? ['etiqueta' => 'Sin enviar', 'detalle' => '', 'clase' => 'secondary']; ?>
                <span class="text-<?= htmlspecialchars($sunat['clase'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($sunat['detalle'], ENT_QUOTES, 'UTF-8') ?>">SUNAT: <?= htmlspecialchars($sunat['etiqueta'], ENT_QUOTES, 'UTF-8') ?><?= $sunat['detalle'] !== '' && $sunat['detalle'] !== $sunat['etiqueta'] ? '. ' . htmlspecialchars($sunat['detalle'], ENT_QUOTES, 'UTF-8') : '' ?></span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <h4 class="titulo-seccion mb-2">Cabecera</h4>
            <div class="row g-2 mb-3">
                <div class="col-md-auto"><span>Estado: <?= htmlspecialchars($datos['estado'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md-auto"><span>Numero: <?= htmlspecialchars($datos['numero'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md-auto"><span>Fecha: <?= htmlspecialchars($datos['fecha'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="col-md"><span>Cliente: <?= htmlspecialchars($datos['cliente'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php if (($datos['bajaMotivo'] ?? '') !== '' || ($datos['bajaEstado'] ?? '') !== ''): ?>
                    <div class="col-12"><span>Baja: <?= htmlspecialchars((string) ($datos['bajaEstado'] !== '' ? $datos['bajaEstado'] : $datos['bajaMotivo']), ENT_QUOTES, 'UTF-8') ?><?= $datos['bajaMotivo'] !== '' ? '. Motivo: ' . htmlspecialchars((string) $datos['bajaMotivo'], ENT_QUOTES, 'UTF-8') : '' ?></span></div>
                <?php endif; ?>
            </div>
            <?php
$cuerpoEditable = false;
$cuerpoTituloClase = 'titulo-seccion';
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
<div class="card-footer d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            <a class="btn btn-outline-secondary btn-sm" data-imprimir href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=imprimir&amp;id=<?= rawurlencode((string) $formularioVenta['id']) ?>"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</a>
            <?php if ($xmlSunat && is_array($datos['envio'] ?? null)): ?>
                <?php
                $envioComprobante = $datos['envio'];
                $pdfInterno = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=imprimir&id=' . rawurlencode((string) $formularioVenta['id']);
                $envioCompacto = false;
                require __DIR__ . '/parciales/whatsapp_comprobante.php';
                ?>
            <?php elseif ($xmlSunat): ?>
                <span class="text-body-secondary small align-self-center">Falta el RUC o DNI del cliente para enviar el comprobante.</span>
            <?php endif; ?>
            <?php if ($xmlSunat): ?>
                <a class="btn btn-outline-primary btn-sm" target="_blank" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=xml-sunat&amp;id=<?= rawurlencode((string) $formularioVenta['id']) ?>">ZIP SUNAT</a>
                <?php if (($datos['sunat']['etiqueta'] ?? 'Sin enviar') === 'Sin enviar' && !empty($datos['anulable'])): ?>
                    <form method="post" action="pagina.php" class="d-inline">
                        <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion" value="enviar-sunat">
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string) $formularioVenta['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm(<?= htmlspecialchars(json_encode(etiquetaModoSunat()['confirmacion'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">Enviar a SUNAT</button>
                    </form>
                <?php elseif (($datos['sunat']['etiqueta'] ?? 'Sin enviar') !== 'Sin enviar'): ?>
                    <form method="post" action="pagina.php" class="d-inline">
                        <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion" value="estado-sunat">
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string) $formularioVenta['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Estado</button>
                    </form>
                <?php endif; ?>
                <?php if (!empty($datos['anulable']) && ($datos['sunat']['etiqueta'] ?? 'Sin enviar') === 'Sin enviar'): ?>
                    <span class="text-danger small align-self-center">No se puede anular este documento. Primero hay que enviarlo a SUNAT. Luego se podra dar de baja.</span>
                <?php elseif (!empty($datos['anulable'])): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modal-anular">Anular</button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($xmlSunat && !empty($datos['anulable']) && ($datos['sunat']['etiqueta'] ?? 'Sin enviar') !== 'Sin enviar'): ?>
    <?php
    $etiquetaSunat = $datos['sunat']['etiqueta'] ?? 'Sin enviar';
    $bajaSunat = $etiquetaSunat === 'Aceptado';
    ?>
    <div class="modal fade" id="modal-anular" tabindex="-1" aria-hidden="true" aria-labelledby="modal-anular-titulo">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="pagina.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-anular-titulo">Anular documento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="accion" value="anular-sunat">
                    <input type="hidden" name="id" value="<?= htmlspecialchars((string) $formularioVenta['id'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($bajaSunat): ?>
                        <p class="mb-2">SUNAT ya acepto este comprobante. La baja pide un motivo y genera la comunicacion. <?= htmlspecialchars(etiquetaModoSunat()['detalle'], ENT_QUOTES, 'UTF-8') ?></p>
                        <label class="form-label" for="motivo-baja">Motivo</label>
                        <input class="form-control form-control-sm" id="motivo-baja" name="motivo" maxlength="50" required autocomplete="off">
                    <?php else: ?>
                        <p class="mb-0">Este comprobante no esta aceptado por SUNAT. Se anulara solo en el sistema.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm"<?= $bajaSunat ? ' onclick="return confirm(' . htmlspecialchars(json_encode(etiquetaModoSunat()['confirmacion'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ')"' : '' ?>>Anular</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
