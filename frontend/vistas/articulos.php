<?php
$filtros = $listadoArticulos['filtros'];
$catalogo = $listadoArticulos['catalogo'];
$inicio = $listadoArticulos['total'] === 0 ? 0 : (($listadoArticulos['pagina'] - 1) * $listadoArticulos['porPagina']) + 1;
$fin = min($listadoArticulos['total'], $listadoArticulos['pagina'] * $listadoArticulos['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoArticulos['pagina'] - $ventana);
$hastaPagina = min($listadoArticulos['paginas'], $listadoArticulos['pagina'] + $ventana);
$hayFiltros = implode('', $filtros) !== '';
?>
<div class="container-fluid">
    <?php if ($avisoArticulo !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoArticulo, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end flex-md-nowrap">
                    <div class="col-md">
                        <label class="form-label" for="nivel2">Nivel 2</label>
                        <select class="form-select form-select-sm" id="nivel2" name="nivel2">
                            <option value="">Todos</option>
                            <?php foreach ($catalogo['niveles2'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === $filtros['nivel2'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="nivel1">Nivel 1</label>
                        <select class="form-select form-select-sm" id="nivel1" name="nivel1">
                            <option value="">Todos</option>
                            <?php foreach ($catalogo['niveles1'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>" data-padre="<?= (int) $item['padre'] ?>"<?= (string) $item['id'] === $filtros['nivel1'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="buscar">Buscar</label>
                        <input class="form-control form-control-sm" type="search" id="buscar" name="buscar" maxlength="80" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Descripcion o codigo">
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
                <span class="badge text-bg-secondary"><?= (int) $listadoArticulos['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>Alterno</th><th>Descripcion</th><th>Unidad</th><th class="text-end">Precio</th><th class="text-end">Stock actual</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoArticulos['filas'] === []): ?>
                        <tr><td colspan="8" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ningun articulo coincide con los filtros.' : 'No hay articulos para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoArticulos['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['alterno'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['unidad'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['precio'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['stock'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=editar&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoArticulos['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoArticulos['total']}" ?></span>
            <?php if ($listadoArticulos['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoArticulos['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoArticulos['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoArticulos($opcionActual, $listadoArticulos['pagina'] - 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoArticulos['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoArticulos($opcionActual, $numero, $filtros), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoArticulos['pagina'] >= $listadoArticulos['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoArticulos['pagina'] >= $listadoArticulos['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoArticulos($opcionActual, $listadoArticulos['pagina'] + 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
(function () {
    var nivel2 = document.getElementById('nivel2');
    var nivel1 = document.getElementById('nivel1');
    if (!nivel2 || !nivel1) {
        return;
    }
    function aplicar() {
        var padre = nivel2.value;
        Array.prototype.forEach.call(nivel1.options, function (opcion) {
            var visible = opcion.value === '' || padre === '' || opcion.getAttribute('data-padre') === padre;
            opcion.hidden = !visible;
            opcion.disabled = !visible;
        });
        if (nivel1.selectedOptions.length && nivel1.selectedOptions[0].disabled) {
            nivel1.value = '';
        }
    }
    nivel2.addEventListener('change', aplicar);
    aplicar();
})();
</script>
