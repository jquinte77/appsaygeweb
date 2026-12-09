<?php
$inicio = $listadoEmpresas['total'] === 0 ? 0 : (($listadoEmpresas['pagina'] - 1) * $listadoEmpresas['porPagina']) + 1;
$fin = min($listadoEmpresas['total'], $listadoEmpresas['pagina'] * $listadoEmpresas['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoEmpresas['pagina'] - $ventana);
$hastaPagina = min($listadoEmpresas['paginas'], $listadoEmpresas['pagina'] + $ventana);
?>
<div class="container-fluid">
    <?php if ($avisoEmpresa !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoEmpresa, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoEmpresas['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>RUC</th><th>Razon social</th><th>Nombre comercial</th><th>Direccion</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoEmpresas['filas'] === []): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-4">No hay empresas para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoEmpresas['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['ruc'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['razon'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['comercial'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['direccion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-secondary btn-sm py-0" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=sucursales&empresa=<?= (int) $fila['id'] ?>">Sucursales</a>
                                <a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=editar&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoEmpresas['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoEmpresas['total']}" ?></span>
            <?php if ($listadoEmpresas['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoEmpresas['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoEmpresas['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoEmpresas($opcionActual, $listadoEmpresas['pagina'] - 1), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoEmpresas['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoEmpresas($opcionActual, $numero), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoEmpresas['pagina'] >= $listadoEmpresas['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoEmpresas['pagina'] >= $listadoEmpresas['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoEmpresas($opcionActual, $listadoEmpresas['pagina'] + 1), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
