<?php
$datos = $formularioProforma['datos'];
$errores = $formularioProforma['errores'];
$series = $formularioProforma['series'] ?? [];
$sucursalSerie = (int) ($formularioProforma['sucursalId'] ?? ($sedeSesion['id'] ?? 0));
$claseSerie = (int) ($formularioProforma['clase'] ?? 0);
$tipoSerie = (int) ($formularioProforma['tipo'] ?? 0);
$regresoDocumento = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=nuevo';
$correlativo = '';
foreach ($series as $item) {
    if ($item['serie'] === ($datos['serie'] ?? '')) {
        $correlativo = number_format((int) $item['correlativo'], 0, '.', ',');
        break;
    }
}
$serieActual = null;
foreach ($series as $item) {
    if ($item['serie'] === ($datos['serie'] ?? '')) {
        $serieActual = $item;
        break;
    }
}
if ($serieActual === null && $series !== []) {
    $serieActual = $series[0];
}
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title">Nuevo <?= htmlspecialchars($opcion['nombre'] ?? 'Proforma', ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <div class="card-body">
            <?php if ($errores !== []): ?>
                <div class="alert alert-danger py-2 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                    <div>
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($series === []): ?>
                        <?php
                        $configurarSerie = 'pagina.php?opcion=0901&accion=nuevo'
                            . '&sucursal=' . $sucursalSerie
                            . '&clase=' . $claseSerie
                            . '&tipo=' . $tipoSerie
                            . '&volver=' . rawurlencode($regresoDocumento);
                        ?>
                        <a class="btn btn-sm btn-light" href="<?= htmlspecialchars($configurarSerie, ENT_QUOTES, 'UTF-8') ?>">Configurar serie</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <h4 class="fs-6 mb-2">Cabecera</h4>
            <div class="row g-2">
                <div class="col-md-auto">
                    <label class="form-label" for="serie">Serie</label>
                    <select class="form-select form-select-sm" id="serie">
                        <?php foreach ($series as $item): ?>
                            <option value="<?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?>" data-correlativo="<?= htmlspecialchars(number_format((int) $item['correlativo'], 0, '.', ','), ENT_QUOTES, 'UTF-8') ?>" data-movimiento="<?= (int) $item['movimiento'] ?>"<?= $item['serie'] === ($datos['serie'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-auto">
                    <label class="form-label text-nowrap" for="correlativo">Correlativo</label>
                    <input class="form-control form-control-sm text-end" id="correlativo" style="width: 4.5rem" value="<?= htmlspecialchars($correlativo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <?php if ($serieActual !== null): ?>
                    <?php
                    $modificarSerie = 'pagina.php?opcion=0901&accion=editar'
                        . '&sucursal=' . $sucursalSerie
                        . '&clase=' . $claseSerie
                        . '&tipo=' . $tipoSerie
                        . '&serie=' . rawurlencode($serieActual['serie'])
                        . '&movimiento=' . (int) $serieActual['movimiento']
                        . '&volver=' . rawurlencode($regresoDocumento);
                    ?>
                    <div class="col-md-auto d-flex align-items-end">
                        <a class="btn btn-outline-primary btn-sm" id="modificar-serie" data-base="<?= htmlspecialchars('pagina.php?opcion=0901&accion=editar&sucursal=' . $sucursalSerie . '&clase=' . $claseSerie . '&tipo=' . $tipoSerie . '&volver=' . rawurlencode($regresoDocumento), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($modificarSerie, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Modificar</a>
                    </div>
                <?php endif; ?>
                <div class="col-md-auto">
                    <label class="form-label" for="fecha">Fecha</label>
                    <div class="input-group input-group-sm fecha-campo">
                        <input class="form-control" id="fecha" name="fecha" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars((string) ($datos['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de fecha"><i class="bi bi-calendar3"></i></button>
                        <div class="fecha-panel" data-fecha="panel" hidden></div>
                    </div>
                </div>
            </div>
            <?php
            $cuerpoEditable = true;
            $cuerpoLineas = [];
            $cuerpoId = '';
            $cuerpoTotales = [
                'gravado' => '0.00',
                'igv' => '0.00',
                'total' => '0.00',
                'moneda' => '',
                'tipoIgv' => '',
            ];
            require __DIR__ . '/cuerpo_documento.php';
            ?>
        </div>
        <div class="card-footer">
            <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
        </div>
    </div>
</div>
<script>
(function () {
    var serie = document.getElementById("serie");
    var correlativo = document.getElementById("correlativo");
    var modificarSerie = document.getElementById("modificar-serie");
    if (!serie || !correlativo) {
        return;
    }
    serie.addEventListener("change", function () {
        var opcion = serie.options[serie.selectedIndex];
        correlativo.value = opcion ? (opcion.getAttribute("data-correlativo") || "") : "";
        if (modificarSerie && opcion) {
            modificarSerie.href = modificarSerie.getAttribute("data-base")
                + "&serie=" + encodeURIComponent(opcion.value)
                + "&movimiento=" + encodeURIComponent(opcion.getAttribute("data-movimiento") || "0");
        }
    });
})();
</script>
