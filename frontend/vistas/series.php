<?php
$filtros = $listadoSeries['filtros'];
$catalogo = $listadoSeries['catalogo'];
$inicio = $listadoSeries['total'] === 0 ? 0 : (($listadoSeries['pagina'] - 1) * $listadoSeries['porPagina']) + 1;
$fin = min($listadoSeries['total'], $listadoSeries['pagina'] * $listadoSeries['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoSeries['pagina'] - $ventana);
$hastaPagina = min($listadoSeries['paginas'], $listadoSeries['pagina'] + $ventana);
$clases = clasesDeSerie();
$clasesVisibles = [];
foreach ($clases as $id => $clase) {
    foreach ($catalogo['tipos'] as $item) {
        if ((int) $item['clase'] === (int) $id) {
            $clasesVisibles[$id] = $clase;
            break;
        }
    }
}
?>
<div class="container-fluid">
    <?php if ($avisoSerie !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoSerie, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end flex-md-nowrap">
                    <div class="col-md-auto">
                        <label class="form-label" for="sucursal">Sucursal</label>
                        <select class="form-select form-select-sm" id="sucursal" name="sucursal" onchange="this.form.requestSubmit()">
                            <?php foreach ($catalogo['sucursales'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === $filtros['sucursal'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'] !== '' ? $item['nombre'] : (string) $item['id'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <label class="form-label" for="clase">Clase</label>
                        <select class="form-select form-select-sm" id="clase" name="clase" onchange="this.form.requestSubmit()">
                            <?php foreach ($clasesVisibles as $id => $clase): ?>
                                <option value="<?= (int) $id ?>"<?= (string) $id === $filtros['clase'] ? ' selected' : '' ?>><?= htmlspecialchars($clase['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <label class="form-label" for="tipo">Tipo</label>
                        <select class="form-select form-select-sm" id="tipo" name="tipo" onchange="this.form.requestSubmit()">
                            <?php foreach ($catalogo['tipos'] as $item): ?>
                                <?php if ((string) $item['clase'] !== $filtros['clase']) { continue; } ?>
                                <?php $etiqueta = $item['nombre'] !== '' ? $item['nombre'] : (string) $item['id']; ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === $filtros['tipo'] ? ' selected' : '' ?>><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoSeries['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=nuevo&amp;sucursal=<?= rawurlencode($filtros['sucursal']) ?>&amp;clase=<?= rawurlencode($filtros['clase']) ?>&amp;tipo=<?= rawurlencode($filtros['tipo']) ?>"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Serie</th>
                        <th class="text-end">Correlativo</th>
                        <th class="text-end">Mov.</th>
                        <th class="text-end">Items</th>
                        <th>Persona</th>
                        <th>Visible</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoSeries['filas'] === []): ?>
                        <tr><td colspan="7" class="text-center text-body-secondary py-4">No hay series para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoSeries['filas'] as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['serie'], ENT_QUOTES, 'UTF-8') ?><?= $fila['defecto'] ? ' <span class="badge text-bg-primary">Defecto</span>' : '' ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['correlativo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= (int) $fila['movimiento'] ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['items'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['persona'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $fila['visible'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $fila['visible'] ? 'Si' : 'No' ?></span></td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm py-0 px-2" aria-label="Modificar" title="Modificar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=editar&amp;sucursal=<?= (int) $fila['sucursalId'] ?>&amp;clase=<?= (int) $fila['claseId'] ?>&amp;tipo=<?= (int) $fila['tipoId'] ?>&amp;serie=<?= rawurlencode($fila['serie']) ?>&amp;movimiento=<?= (int) $fila['movimiento'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoSeries['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoSeries['total']}" ?></span>
            <?php if ($listadoSeries['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoSeries['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoSeries['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoSeries($opcionActual, $listadoSeries['pagina'] - 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoSeries['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoSeries($opcionActual, $numero, $filtros), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoSeries['pagina'] >= $listadoSeries['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoSeries['pagina'] >= $listadoSeries['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoSeries($opcionActual, $listadoSeries['pagina'] + 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
