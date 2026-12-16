<?php
$filtros = $listadoVentas['filtros'];
$inicio = $listadoVentas['total'] === 0 ? 0 : (($listadoVentas['pagina'] - 1) * $listadoVentas['porPagina']) + 1;
$fin = min($listadoVentas['total'], $listadoVentas['pagina'] * $listadoVentas['porPagina']);
$ventana = 2;
$desdePagina = max(1, $listadoVentas['pagina'] - $ventana);
$hastaPagina = min($listadoVentas['paginas'], $listadoVentas['pagina'] + $ventana);
$hayFiltros = implode('', $filtros) !== '';
$xmlSunat = esComprobanteElectronicoSunat((int) ($opcion['tipoDoc'] ?? 0));
?>
<div class="container-fluid">
    <?php if ($avisoAlmacen !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoAlmacen, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary filtros-compactos mb-2">
        <div class="card-header"><h3 class="card-title">Filtros</h3></div>
        <div class="card-body">
            <form method="get" action="pagina.php">
                <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-2 align-items-end flex-md-nowrap">
                    <div class="col-6 col-md-auto filtro-fecha">
                        <label class="form-label" for="desde">Desde</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="desde" name="desde" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars(fechaTextoAlmacen($filtros['desde']), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de desde"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-auto filtro-fecha">
                        <label class="form-label" for="hasta">Hasta</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="hasta" name="hasta" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars(fechaTextoAlmacen($filtros['hasta']), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de hasta"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="buscar">Buscar</label>
                        <input class="form-control form-control-sm" type="search" id="buscar" name="buscar" maxlength="80" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Numero o cliente">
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
                <span class="badge text-bg-secondary"><?= (int) $listadoVentas['total'] ?> registros</span>
            </h3>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                <thead>
                    <tr>
                        <th>Estado</th><th>Numero</th><th>Fecha</th><th>Cliente</th><th class="text-end">Saldo</th><th class="text-end">Total</th><?php if ($xmlSunat): ?><th>SUNAT</th><?php endif; ?><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoVentas['filas'] === []): ?>
                        <tr><td colspan="<?= $xmlSunat ? 8 : 7 ?>" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ningun documento coincide con la busqueda.' : 'No hay documentos para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoVentas['filas'] as $fila): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['estado'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['numero'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['saldo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= htmlspecialchars($fila['total'], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php if ($xmlSunat): ?>
                                <?php $sunat = $fila['sunat'] ?? ['etiqueta' => 'Sin enviar', 'detalle' => '', 'clase' => 'secondary']; ?>
                                <td><span class="text-<?= htmlspecialchars($sunat['clase'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($sunat['detalle'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($sunat['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <?php endif; ?>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-secondary btn-sm py-0 px-2" aria-label="Visualizar" title="Visualizar" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=ver&amp;id=<?= rawurlencode((string) $fila['id']) ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                <a class="btn btn-outline-secondary btn-sm py-0 px-2" data-imprimir aria-label="Imprimir" title="Imprimir" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=imprimir&amp;id=<?= rawurlencode((string) $fila['id']) ?>"><i class="bi bi-printer" aria-hidden="true"></i></a>
                                <?php if ($xmlSunat): ?>
                                    <a class="btn btn-outline-primary btn-sm py-0 px-2" title="ZIP firmado para SUNAT" target="_blank" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=xml-sunat&amp;id=<?= rawurlencode((string) $fila['id']) ?>">ZIP</a>
                                    <?php if (is_array($fila['envio'] ?? null)): ?>
                                        <?php
                                        $envioComprobante = $fila['envio'];
                                        $pdfInterno = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=imprimir&id=' . rawurlencode((string) $fila['id']);
                                        $envioCompacto = true;
                                        require __DIR__ . '/parciales/whatsapp_comprobante.php';
                                        ?>
                                    <?php endif; ?>
                                    <?php if ($sunat['etiqueta'] === 'Sin enviar'): ?>
                                        <form method="post" action="pagina.php" class="d-inline">
                                            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="accion" value="enviar-sunat">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $fila['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-primary btn-sm py-0 px-2" title="Enviar a SUNAT" onclick="return confirm(<?= htmlspecialchars(json_encode(etiquetaModoSunat()['confirmacion'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">Enviar</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="pagina.php" class="d-inline">
                                            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="accion" value="estado-sunat">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $fila['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2" title="Consultar estado en SUNAT">Estado</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary"><?= $listadoVentas['total'] === 0 ? 'Sin registros' : "Mostrando {$inicio}–{$fin} de {$listadoVentas['total']}" ?></span>
            <?php if ($listadoVentas['paginas'] > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $listadoVentas['pagina'] <= 1 ? ' disabled' : '' ?>">
                        <?php if ($listadoVentas['pagina'] <= 1): ?><span class="page-link">Anterior</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoVenta($opcionActual, $listadoVentas['pagina'] - 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Anterior</a><?php endif; ?>
                    </li>
                    <?php for ($numero = $desdePagina; $numero <= $hastaPagina; $numero++): ?>
                        <li class="page-item<?= $numero === $listadoVentas['pagina'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(urlListadoVenta($opcionActual, $numero, $filtros), ENT_QUOTES, 'UTF-8') ?>"><?= $numero ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $listadoVentas['pagina'] >= $listadoVentas['paginas'] ? ' disabled' : '' ?>">
                        <?php if ($listadoVentas['pagina'] >= $listadoVentas['paginas']): ?><span class="page-link">Siguiente</span>
                        <?php else: ?><a class="page-link" href="<?= htmlspecialchars(urlListadoVenta($opcionActual, $listadoVentas['pagina'] + 1, $filtros), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a><?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
