<?php
$inicio = $listadoTipCam['total'] === 0 ? 0 : (($listadoTipCam['pagina'] - 1) * $listadoTipCam['porPagina']) + 1;
$fin = min($listadoTipCam['total'], $listadoTipCam['pagina'] * $listadoTipCam['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoTipCam['pagina'] - $ventana);
$hastaPagina = min($listadoTipCam['paginas'], $listadoTipCam['pagina'] + $ventana);
?>
<div class="container-fluid">
    <?php if ($avisoTipCam !== ''): ?>
        <div class="alert alert-danger py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoTipCam, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoTipCam['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <form method="get" action="pagina.php" class="d-flex align-items-center gap-2 mb-0">
                    <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                    <label class="mb-0 small" for="anio">Año</label>
                    <select id="anio" name="anio" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <?php foreach (aniosDeTipCam() as $anio): ?>
                            <option value="<?= $anio ?>"<?= $anio === (int) $listadoTipCam['anio'] ? ' selected' : '' ?>><?= $anio ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="mb-0 small" for="mes">Mes</label>
                    <select id="mes" name="mes" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <?php foreach (mesesDeTipCam() as $numero => $nombre): ?>
                            <option value="<?= $numero ?>"<?= $numero === (int) $listadoTipCam['mes'] ? ' selected' : '' ?>><?= $nombre ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th><th class="text-end">Compra</th><th class="text-end">Venta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoTipCam['filas'] === []): ?>
                        <tr><td colspan="3" class="text-center text-body-secondary py-4">No hay tipos de cambio para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoTipCam['filas'] as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['compra'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['venta'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoTipCam['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoTipCam['total']}" ?></span>
            <?php if ($listadoTipCam['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoTipCam['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoTipCam['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoTipCam($opcionActual, $listadoTipCam['pagina'] - 1, (int) $listadoTipCam['anio'], (int) $listadoTipCam['mes']), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoTipCam['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoTipCam($opcionActual, $numero, (int) $listadoTipCam['anio'], (int) $listadoTipCam['mes']), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoTipCam['pagina'] >= $listadoTipCam['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoTipCam['pagina'] >= $listadoTipCam['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoTipCam($opcionActual, $listadoTipCam['pagina'] + 1, (int) $listadoTipCam['anio'], (int) $listadoTipCam['mes']), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
