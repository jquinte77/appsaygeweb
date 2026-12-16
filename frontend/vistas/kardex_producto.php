<?php
$producto = $productoKardex['producto'];
$filtros = $productoKardex['filtros'];
$volver = urlProductosKardex($opcionActual, [], $filtros);
$kardex = urlProductosKardex($opcionActual, [
    'accion' => 'kardex',
    'id' => (int) $producto['id'],
    'codigo' => $producto['codigo'],
], $filtros);
?>
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><?= htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8') ?></h3>
            <div class="card-tools d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver</a>
                <a class="btn btn-primary btn-sm" title="Kardex" aria-label="Kardex" href="<?= htmlspecialchars($kardex, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-journal-text" aria-hidden="true"></i></a>
                <button type="button" class="btn btn-outline-primary btn-sm" title="Stock por sede" aria-label="Stock por sede" data-stock-sede data-id="<?= (int) $producto['id'] ?>" data-nombre="<?= htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-shop" aria-hidden="true"></i></button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-body-secondary">Codigo</div>
                    <div><?= htmlspecialchars($producto['codigo'] !== '' ? $producto['codigo'] : '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Unidad</div>
                    <div><?= htmlspecialchars($producto['unidad'] !== '' ? $producto['unidad'] : '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Stock en esta sede</div>
                    <div><?= htmlspecialchars($producto['stock'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Stock separado</div>
                    <div><?= htmlspecialchars($producto['separado'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Precio</div>
                    <div><?= htmlspecialchars($producto['precio'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Precio docena</div>
                    <div><?= htmlspecialchars($producto['docena'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Precio mayor</div>
                    <div><?= htmlspecialchars($producto['mayor'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-body-secondary">Estado</div>
                    <div><span class="badge <?= $producto['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $producto['activo'] ? 'Activo' : 'Inactivo' ?></span></div>
                </div>
                <?php if ($producto['descuento'] !== ''): ?>
                    <div class="col-md-3">
                        <div class="text-body-secondary">Descuento</div>
                        <div><?= htmlspecialchars($producto['descuento'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <div class="text-body-secondary">IGV</div>
                    <div><?= $producto['igv'] ? 'Afecto' : ($producto['exonerado'] ? 'Exonerado' : 'Sin IGV') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/parciales/kardex_stock_modal.php'; ?>
