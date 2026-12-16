<?php
$producto = $stockKardex['producto'];
$filtros = $stockKardex['filtros'];
$volver = volverProductosKardex($opcionActual, $producto, $filtros);
?>
<div class="container-fluid">
    <?php if ($avisoKardex !== ''): ?>
        <div class="alert alert-danger py-2 mb-2" role="alert">
            <?= htmlspecialchars($avisoKardex, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                Stock otras sedes
                <span class="badge text-bg-secondary"><?= htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Sede</th>
                        <th>Unidad</th>
                        <th class="text-end">Stock</th>
                        <th class="text-end">Separado</th>
                        <th class="text-end">Transito</th>
                        <th class="text-end">Costo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($stockKardex['filas'] === []): ?>
                        <tr><td colspan="6" class="text-center text-body-secondary py-4">No hay stock en otras sedes.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($stockKardex['filas'] as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?><?php if (!empty($fila['actual'])): ?> <span class="badge text-bg-primary">Esta sede</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($fila['unidad'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['stock'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['separado'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['transito'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['costo'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
