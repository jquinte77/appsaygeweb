<?php
$filtros = $listadoUsuarios['filtros'];
$inicio = $listadoUsuarios['total'] === 0 ? 0 : (($listadoUsuarios['pagina'] - 1) * $listadoUsuarios['porPagina']) + 1;
$fin = min($listadoUsuarios['total'], $listadoUsuarios['pagina'] * $listadoUsuarios['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoUsuarios['pagina'] - $ventana);
$hastaPagina = min($listadoUsuarios['paginas'], $listadoUsuarios['pagina'] + $ventana);
$hayFiltros = implode('', $filtros) !== '';
?>
<div class="container-fluid">
    <?php if ($avisoUsuario !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoUsuario, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label for="buscar" class="form-label">Buscar</label>
                        <input class="form-control form-control-sm" type="search" id="buscar" name="buscar" maxlength="80" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Usuario, nombre o cargo">
                    </div>
                    <div class="col-md-3">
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
                <span class="badge text-bg-secondary"><?= (int) $listadoUsuarios['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>Usuario</th><th>Nombre</th><th>Cargo</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoUsuarios['filas'] === []): ?>
                        <tr><td colspan="6" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ningun usuario coincide con los filtros.' : 'No hay usuarios para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoUsuarios['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['cargo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=editar&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoUsuarios['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoUsuarios['total']}" ?></span>
            <?php if ($listadoUsuarios['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoUsuarios['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoUsuarios['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoUsuarios($opcionActual, $listadoUsuarios['pagina'] - 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoUsuarios['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoUsuarios($opcionActual, $numero, $filtros), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoUsuarios['pagina'] >= $listadoUsuarios['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoUsuarios['pagina'] >= $listadoUsuarios['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoUsuarios($opcionActual, $listadoUsuarios['pagina'] + 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
