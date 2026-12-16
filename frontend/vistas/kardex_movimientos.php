<?php
$producto = $movimientosKardex['producto'];
$filtros = $movimientosKardex['filtros'];
$volver = volverProductosKardex($opcionActual, $producto, $filtros);
?>
<div class="container-fluid">
    <?php if ($avisoKardex !== ''): ?>
        <div class="alert alert-danger py-2 mb-2" role="alert">
            <?= htmlspecialchars($avisoKardex, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Kardex</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion" value="kardex">
                <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                <input type="hidden" name="codigo" value="<?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($filtros['buscar'] !== ''): ?>
                    <input type="hidden" name="buscar" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php if ($filtros['tipo'] !== '0'): ?>
                    <input type="hidden" name="tipo" value="<?= htmlspecialchars($filtros['tipo'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php if ($filtros['estado'] !== '1'): ?>
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($filtros['estado'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <?php if (($filtros['origen'] ?? '') === 'lista'): ?>
                    <input type="hidden" name="origen" value="lista">
                <?php endif; ?>
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-auto filtro-fecha">
                        <label class="form-label" for="desde">Desde</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="desde" name="desde" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" data-foco value="<?= htmlspecialchars(fechaTextoAlmacen($filtros['desde']), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de desde"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-auto filtro-fecha">
                        <label class="form-label" for="hasta">Hasta</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="hasta" name="hasta" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars(fechaTextoAlmacen($filtros['hasta']), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de hasta"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Ver</button>
                        <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($producto['codigo'] !== '' ? $producto['codigo'] . ' — ' . $producto['descripcion'] : $producto['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $movimientosKardex['total'] ?> movimientos</span>
            </h3>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Documento</th>
                        <th>Persona</th>
                        <th>Estado</th>
                        <th>Unidad</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Entrada</th>
                        <th class="text-end">Salida</th>
                        <th class="text-end">Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($movimientosKardex['filas'] === []): ?>
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">No hay movimientos en ese rango.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($movimientosKardex['filas'] as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['documento'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['persona'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['estado'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['unidad'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['cantidad'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['entrada'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['salida'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['stock'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/parciales/kardex_stock_modal.php'; ?>
