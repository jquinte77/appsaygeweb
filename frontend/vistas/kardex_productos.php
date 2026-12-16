<?php
$filtros = $listadoProductosKardex['filtros'];
$hayFiltros = $filtros['buscar'] !== '' || $filtros['tipo'] !== '0' || $filtros['estado'] !== '1';
$tipos = [
    '0' => 'Codigo y descripcion',
    '1' => 'Descripcion',
    '2' => 'Codigo',
    '3' => 'Codigo de barras',
];
?>
<div class="container-fluid">
    <?php if ($avisoKardex !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoKardex, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label" for="buscar">Buscar</label>
                        <input class="form-control form-control-sm" type="search" id="buscar" name="buscar" maxlength="80" data-foco value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Codigo o descripcion">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="tipo">Buscar por</label>
                        <select class="form-select form-select-sm" id="tipo" name="tipo">
                            <?php foreach ($tipos as $valor => $texto): ?>
                                <option value="<?= $valor ?>"<?= $filtros['tipo'] === (string) $valor ? ' selected' : '' ?>><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="estado">Estado</label>
                        <select class="form-select form-select-sm" id="estado" name="estado">
                            <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activos</option>
                            <option value="%"<?= $filtros['estado'] === '%' ? ' selected' : '' ?>>Todos</option>
                        </select>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Buscar</button>
                        <?php if ($hayFiltros): ?>
                            <a class="btn btn-outline-secondary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoProductosKardex['total'] ?> registros</span>
            </h3>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th>
                        <th>Descripcion</th>
                        <th>Unidad</th>
                        <th class="text-end">Stock</th>
                        <th class="text-end">Precio</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoProductosKardex['filas'] === []): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ningun producto coincide con la busqueda.' : 'No hay productos para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoProductosKardex['filas'] as $fila): ?>
                        <?php
                        $destino = [
                            'id' => (int) $fila['id'],
                            'codigo' => $fila['codigo'],
                        ];
                        $abrir = urlProductosKardex($opcionActual, $destino + ['accion' => 'ver'], $filtros);
                        $kardex = urlProductosKardex($opcionActual, $destino + ['accion' => 'kardex', 'origen' => 'lista'], $filtros);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['unidad'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['stock'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['precio'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-primary btn-sm py-0 px-2" title="Abrir" aria-label="Abrir" href="<?= htmlspecialchars($abrir, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-folder2-open" aria-hidden="true"></i></a>
                                <a class="btn btn-outline-secondary btn-sm py-0 px-2" title="Kardex" aria-label="Kardex" href="<?= htmlspecialchars($kardex, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-journal-text" aria-hidden="true"></i></a>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Stock por sede" aria-label="Stock por sede" data-stock-sede data-id="<?= (int) $fila['id'] ?>" data-nombre="<?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-shop" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/parciales/kardex_stock_modal.php'; ?>
