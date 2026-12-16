<?php
$filtros = $listado['filtros'];
$inicio = $listado['total'] === 0 ? 0 : (($listado['pagina'] - 1) * $listado['porPagina']) + 1;
$fin = min($listado['total'], $listado['pagina'] * $listado['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listado['pagina'] - $ventana);
$hastaPagina = min($listado['paginas'], $listado['pagina'] + $ventana);
$hayFiltros = $filtros['buscar'] !== ''
    || $filtros['documento'] !== ''
    || $filtros['correo'] !== ''
    || $filtros['telefono'] !== ''
    || $filtros['estado'] !== '1';
?>
<div class="container-fluid">
    <?php if ($avisoPersona !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoPersona, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end flex-md-nowrap">
                    <div class="col-md">
                        <label for="buscar" class="form-label">Buscar</label>
                        <input class="form-control form-control-sm" type="search" id="buscar" name="buscar" maxlength="80" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Nombre, documento, correo o telefono">
                    </div>
                    <div class="col-md">
                        <label for="documento" class="form-label">Documento</label>
                        <input class="form-control form-control-sm" id="documento" name="documento" maxlength="80" value="<?= htmlspecialchars($filtros['documento'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md">
                        <label for="telefono" class="form-label">Telefono</label>
                        <input class="form-control form-control-sm" id="telefono" name="telefono" maxlength="80" value="<?= htmlspecialchars($filtros['telefono'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md">
                        <label for="correo" class="form-label">Correo</label>
                        <input class="form-control form-control-sm" id="correo" name="correo" maxlength="80" value="<?= htmlspecialchars($filtros['correo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select form-select-sm" id="estado" name="estado">
                            <option value=""<?= $filtros['estado'] === '' ? ' selected' : '' ?>>Todos</option>
                            <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
                            <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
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
                <span class="badge text-bg-secondary"><?= (int) $listado['total'] ?> registros</span>
            </h3>
            <div class="card-tools d-flex align-items-center gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars(urlImpresionPersonas($opcionActual, $filtros), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                    <i class="bi bi-printer"></i> Imprimir
                </a>
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>Documento</th><th>Nombre</th><th>Telefono</th><th>Correo</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listado['filas'] === []): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ninguna persona coincide con los filtros.' : 'No hay personas para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listado['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['documento'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['telefono'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['correo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-secondary btn-sm py-0" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=direcciones&id=<?= (int) $fila['id'] ?>&pagina=<?= (int) $listado['pagina'] ?>">Direcciones</a>
                                <a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=editar&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listado['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listado['total']}" ?></span>
            <?php if ($listado['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listado['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listado['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoPersonas($opcionActual, $listado['pagina'] - 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listado['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoPersonas($opcionActual, $numero, $filtros), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listado['pagina'] >= $listado['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listado['pagina'] >= $listado['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoPersonas($opcionActual, $listado['pagina'] + 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
