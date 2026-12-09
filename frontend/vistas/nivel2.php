<?php
$inicio = $listadoNivel2['total'] === 0 ? 0 : (($listadoNivel2['pagina'] - 1) * $listadoNivel2['porPagina']) + 1;
$fin = min($listadoNivel2['total'], $listadoNivel2['pagina'] * $listadoNivel2['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoNivel2['pagina'] - $ventana);
$hastaPagina = min($listadoNivel2['paginas'], $listadoNivel2['pagina'] + $ventana);
?>
<div class="container-fluid">
    <?php if ($avisoNivel2 !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoNivel2, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoNivel2['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Codigo</th><th>Nivel 1</th><th>Sucursal</th><th>Alterno</th><th>Descripcion</th><th class="text-end">Valor</th><th>Reporte</th><th>Estado</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoNivel2['filas'] === []): ?>
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">No hay niveles para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoNivel2['filas'] as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars($fila['nivel1'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['sucursal'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['alterno'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['valor'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $fila['reporte'] ? 'Si' : 'No' ?></td>
                            <td><span class="badge <?= $fila['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=editar&id=<?= (int) $fila['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoNivel2['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoNivel2['total']}" ?></span>
            <?php if ($listadoNivel2['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoNivel2['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoNivel2['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoNivel2($opcionActual, $listadoNivel2['pagina'] - 1), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoNivel2['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoNivel2($opcionActual, $numero), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoNivel2['pagina'] >= $listadoNivel2['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoNivel2['pagina'] >= $listadoNivel2['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoNivel2($opcionActual, $listadoNivel2['pagina'] + 1), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
