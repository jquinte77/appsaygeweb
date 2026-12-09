<?php
$volver = $resultadoReporte['volver'] !== '' ? $resultadoReporte['volver'] : 'pagina.php?opcion=0801';
?>
<style>
    body:has(.reporte-resultado) .app-main {
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    body:has(.reporte-resultado) .app-content {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }
    .reporte-resultado-pagina {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
    }
    .reporte-resultado {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        max-width: 100%;
        min-height: 0;
        overflow: hidden;
    }
    .reporte-resultado > .card-header,
    .reporte-resultado > .card-footer {
        flex: 0 0 auto;
    }
    .reporte-resultado > .card-header {
        padding: 0.15rem 0.75rem;
    }
    .reporte-resultado > .card-header .card-title {
        font-size: 1rem;
        line-height: 1.15;
    }
    .reporte-resultado > .card-footer {
        padding: 0.1rem 0.75rem;
        font-size: 0.8rem;
        line-height: 1.1;
    }
    body:has(.reporte-resultado) .app-content {
        padding-bottom: 0;
    }
    body:has(.reporte-resultado) .app-footer {
        padding: 0.1rem 0.75rem;
        font-size: 0.8rem;
        line-height: 1.1;
    }
    .reporte-resultado-tabla {
        flex: 1 1 auto;
        width: 100%;
        min-height: 0;
        overflow: auto;
        -webkit-overflow-scrolling: touch;
        touch-action: pan-x pan-y;
    }
    @supports (height: 100dvh) {
        body:has(.reporte-resultado).layout-fixed,
        body:has(.reporte-resultado).layout-fixed .app-wrapper {
            height: 100dvh;
            max-height: 100dvh;
        }
    }
    .reporte-resultado-tabla table {
        width: max-content;
        min-width: 100%;
        margin-bottom: 0;
    }
    .reporte-resultado-tabla th,
    .reporte-resultado-tabla td {
        white-space: nowrap;
    }
    .reporte-resultado-tabla thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: var(--bs-body-bg);
    }
</style>
<div class="container-fluid reporte-resultado-pagina">
    <?php if (!$resultadoReporte['ok'] && $resultadoReporte['mensaje'] !== ''): ?>
        <div class="alert alert-danger py-2 mb-2" role="alert">
            <?= htmlspecialchars($resultadoReporte['mensaje'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card reporte-resultado">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($resultadoReporte['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $resultadoReporte['total'] ?> registros</span>
            </h3>
            <div class="card-tools d-flex gap-2">
                <?php if (!empty($resultadoReporte['ok'])): ?>
                    <form method="post" action="pagina.php" target="_blank">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion" value="pdf">
                        <input type="hidden" name="id" value="<?= (int) ($resultadoReporte['id'] ?? 0) ?>">
                        <input type="hidden" name="volver" value="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ($resultadoReporte['parametros'] ?? [] as $nombre => $valor): ?>
                            <input type="hidden" name="<?= htmlspecialchars((string) $nombre, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm">PDF</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </div>
        <div class="card-body p-0 reporte-resultado-tabla">
            <?php if ($resultadoReporte['ok'] && $resultadoReporte['columnas'] === []): ?>
                <p class="text-center text-body-secondary py-4 mb-0">El procedimiento no devolvio columnas.</p>
            <?php elseif ($resultadoReporte['ok']): ?>
                <table class="table table-sm table-striped table-hover lista-compacta mb-0">
                    <thead>
                        <tr>
                            <?php foreach ($resultadoReporte['columnas'] as $columna): ?>
                                <th><?= htmlspecialchars($columna, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultadoReporte['filas'] === []): ?>
                            <tr><td colspan="<?= count($resultadoReporte['columnas']) ?>" class="text-center text-body-secondary py-4">El procedimiento no devolvio registros.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($resultadoReporte['filas'] as $fila): ?>
                            <tr>
                                <?php foreach ($fila as $celda): ?>
                                    <td><?= htmlspecialchars($celda, ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php if (!empty($resultadoReporte['truncado'])): ?>
            <div class="card-footer text-body-secondary">Se muestran los primeros <?= (int) $resultadoReporte['total'] ?> registros.</div>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    var caja = document.querySelector(".reporte-resultado-tabla");
    if (!caja) {
        return;
    }
    var paso = 48;
    var pasoAncho = 80;
    document.addEventListener("keydown", function (evento) {
        if (evento.altKey || evento.ctrlKey || evento.metaKey || evento.shiftKey) {
            return;
        }
        var destino = evento.target;
        if (destino && (destino.closest("input, textarea, select") || destino.isContentEditable)) {
            return;
        }
        if (evento.key === "ArrowDown") {
            caja.scrollTop += paso;
        } else if (evento.key === "ArrowUp") {
            caja.scrollTop -= paso;
        } else if (evento.key === "ArrowRight") {
            caja.scrollLeft += pasoAncho;
        } else if (evento.key === "ArrowLeft") {
            caja.scrollLeft -= pasoAncho;
        } else if (evento.key === "PageDown") {
            caja.scrollTop += Math.max(paso, caja.clientHeight - paso);
        } else if (evento.key === "PageUp") {
            caja.scrollTop -= Math.max(paso, caja.clientHeight - paso);
        } else {
            return;
        }
        evento.preventDefault();
    });
})();
</script>
