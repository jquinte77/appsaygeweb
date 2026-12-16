<?php
$empresaId = (int) $listadoSucursales['empresa']['id'];
$inicio = $listadoSucursales['total'] === 0 ? 0 : (($listadoSucursales['pagina'] - 1) * $listadoSucursales['porPagina']) + 1;
$fin = min($listadoSucursales['total'], $listadoSucursales['pagina'] * $listadoSucursales['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoSucursales['pagina'] - $ventana);
$hastaPagina = min($listadoSucursales['paginas'], $listadoSucursales['pagina'] + $ventana);
?>
<div class="container-fluid">
    <?php if ($avisoSucursal !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoSucursal, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?php require __DIR__ . '/parciales/errores_tecnicos.php'; ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                Sucursales de <?= htmlspecialchars($listadoSucursales['empresa']['razon'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoSucursales['total'] ?> registros</span>
            </h3>
            <div class="card-tools d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Empresas</a>
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=sucursal-nueva&empresa=<?= $empresaId ?>"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>Descripcion</th><th>Direccion</th><th>Distrito</th><th class="text-end">IGV</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoSucursales['filas'] === []): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-4">No hay sucursales para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoSucursales['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['direccion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['distrito'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['igv'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=sucursal-editar&empresa=<?= $empresaId ?>&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoSucursales['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoSucursales['total']}" ?></span>
            <?php if ($listadoSucursales['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoSucursales['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoSucursales['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoSucursales($opcionActual, $empresaId, $listadoSucursales['pagina'] - 1), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoSucursales['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoSucursales($opcionActual, $empresaId, $numero), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoSucursales['pagina'] >= $listadoSucursales['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoSucursales['pagina'] >= $listadoSucursales['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoSucursales($opcionActual, $empresaId, $listadoSucursales['pagina'] + 1), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
