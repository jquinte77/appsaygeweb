<?php
$datos = $formularioSerie['datos'];
$errores = $formularioSerie['errores'];
$catalogo = $formularioSerie['catalogo'];
$esNuevo = !empty($formularioSerie['nuevo']);
$clases = clasesDeSerie();
$bloqueo = (string) $datos['bloqueo'];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bloqueo)) {
    $bloqueo = fechaTextoAlmacen($bloqueo);
}
$volver = destinoPermitido((string) ($formularioSerie['volver'] ?? ''));
$serieFija = $volver !== '';
if ($volver === '') {
    $volver = urlListadoSeries($opcionActual, 1, [
        'sucursal' => (string) $datos['sucursal'],
        'clase' => (string) $datos['clase'],
        'tipo' => (string) $datos['tipo'],
    ]);
}
$marcas = [
    'visible' => 'Visible',
    'defecto' => 'Defecto',
    'editar' => 'Editar',
    'cobrar' => 'Cobrar',
    'stock' => 'Stock',
    'cerrar' => 'Cerrar',
    'imprimir' => 'Imprimir',
    'prestk' => 'Precio stock',
];
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars(($esNuevo ? 'Nuevo ' : 'Modificar ') . ($opcion['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="<?= $esNuevo ? 'guardar' : 'actualizar' ?>">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="volver" value="<?= htmlspecialchars($serieFija ? $volver : '', ENT_QUOTES, 'UTF-8') ?>">
            <?php if (!$esNuevo || $serieFija): ?>
                <input type="hidden" name="sucursal" value="<?= (int) $datos['sucursal'] ?>">
                <input type="hidden" name="clase" value="<?= (int) $datos['clase'] ?>">
                <input type="hidden" name="tipo" value="<?= (int) $datos['tipo'] ?>">
                <input type="hidden" name="serie" value="<?= htmlspecialchars($datos['serie'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="movimiento" value="<?= (int) $datos['movimiento'] ?>">
            <?php endif; ?>
            <div class="card-body">
                <?php if ($errores !== []): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label" for="sucursal">Sucursal</label>
                        <select class="form-select form-select-sm" id="sucursal" name="sucursal"<?= $esNuevo && !$serieFija ? '' : ' disabled' ?>>
                            <?php foreach ($catalogo['sucursales'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === (string) $datos['sucursal'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'] !== '' ? $item['nombre'] : (string) $item['id'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="clase">Clase</label>
                        <select class="form-select form-select-sm" id="clase" name="clase"<?= $esNuevo && !$serieFija ? '' : ' disabled' ?>>
                            <?php foreach ($clases as $id => $clase): ?>
                                <option value="<?= (int) $id ?>"<?= (string) $id === (string) $datos['clase'] ? ' selected' : '' ?>><?= htmlspecialchars($clase['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="tipo">Tipo</label>
                        <select class="form-select form-select-sm" id="tipo" name="tipo"<?= $esNuevo && !$serieFija ? '' : ' disabled' ?>>
                            <?php foreach ($catalogo['tipos'] as $item): ?>
                                <?php $visible = (string) $item['clase'] === (string) $datos['clase']; ?>
                                <option value="<?= (int) $item['id'] ?>" data-clase="<?= (int) $item['clase'] ?>"<?= $visible ? '' : ' hidden disabled' ?><?= $visible && (string) $item['id'] === (string) $datos['tipo'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'] !== '' ? $item['nombre'] : (string) $item['id'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="serie">Serie</label>
                        <input class="form-control form-control-sm" id="serie" name="serie" maxlength="5" value="<?= htmlspecialchars($datos['serie'], ENT_QUOTES, 'UTF-8') ?>"<?= $esNuevo ? ' autofocus' : ' readonly' ?>>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="movimiento">Movimiento</label>
                        <input class="form-control form-control-sm" id="movimiento" name="movimiento" inputmode="numeric" maxlength="3" value="<?= htmlspecialchars($datos['movimiento'], ENT_QUOTES, 'UTF-8') ?>"<?= $esNuevo ? '' : ' readonly' ?>>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="correlativo">Correlativo</label>
                        <input class="form-control form-control-sm" id="correlativo" name="correlativo" inputmode="numeric" value="<?= htmlspecialchars($datos['correlativo'], ENT_QUOTES, 'UTF-8') ?>"<?= $esNuevo ? '' : ' autofocus' ?>>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="persona">Persona</label>
                        <input class="form-control form-control-sm" id="persona" name="persona" maxlength="50" value="<?= htmlspecialchars($datos['persona'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="items">Items</label>
                        <input class="form-control form-control-sm" id="items" name="items" inputmode="numeric" maxlength="3" value="<?= htmlspecialchars($datos['items'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="moneda">Moneda</label>
                        <input class="form-control form-control-sm" id="moneda" name="moneda" inputmode="numeric" maxlength="3" value="<?= htmlspecialchars($datos['moneda'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="igv">IGV</label>
                        <input class="form-control form-control-sm" id="igv" name="igv" inputmode="numeric" maxlength="3" value="<?= htmlspecialchars($datos['igv'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="tipo_interno">Tipo interno</label>
                        <input class="form-control form-control-sm" id="tipo_interno" name="tipo_interno" inputmode="numeric" maxlength="3" value="<?= htmlspecialchars($datos['tipoInterno'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="modelo">Modelo</label>
                        <input class="form-control form-control-sm" id="modelo" name="modelo" maxlength="10" value="<?= htmlspecialchars($datos['modelo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="local">Local</label>
                        <input class="form-control form-control-sm" id="local" name="local" maxlength="4" value="<?= htmlspecialchars($datos['local'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-auto">
                        <label class="form-label" for="bloqueo">Bloqueo</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="bloqueo" name="bloqueo" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars($bloqueo, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de bloqueo"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <?php foreach ($marcas as $campo => $etiqueta): ?>
                        <div class="col-md-auto d-flex align-items-end">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="<?= $campo ?>" name="<?= $campo ?>" value="1"<?= !empty($datos[$campo]) ? ' checked' : '' ?>>
                                <label class="form-check-label" for="<?= $campo ?>"><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
<?php if ($esNuevo && !$serieFija): ?>
<script>
document.getElementById("clase").addEventListener("change", function () {
    var tipo = document.getElementById("tipo");
    var elegido = "";
    Array.prototype.forEach.call(tipo.options, function (opcion) {
        var visible = opcion.getAttribute("data-clase") === this.value;
        opcion.hidden = !visible;
        opcion.disabled = !visible;
        if (visible && elegido === "") {
            elegido = opcion.value;
        }
    }, this);
    if (tipo.selectedOptions.length === 0 || tipo.selectedOptions[0].disabled) {
        tipo.value = elegido;
    }
});
</script>
<?php endif; ?>
