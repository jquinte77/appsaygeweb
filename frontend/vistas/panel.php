<style>
    .panel-accesos {
        display: grid;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    @media (min-width: 768px) {
        .panel-accesos {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }
    }
    @media (min-width: 1200px) {
        .panel-accesos {
            grid-template-columns: repeat(10, minmax(0, 1fr));
        }
    }
    .panel-accesos .small-box {
        margin-bottom: 0;
        min-height: 4.75rem;
        overflow: hidden;
    }
    .panel-accesos .small-box > .inner {
        padding: 0.5rem 1.7rem 0.5rem 0.5rem;
    }
    .panel-accesos .small-box h3 {
        font-size: 0.8rem;
        margin-bottom: 0.15rem;
        white-space: normal;
        overflow-wrap: break-word;
    }
    .panel-accesos .small-box p {
        margin-bottom: 0;
        font-size: 0.7rem;
        overflow-wrap: break-word;
    }
    .panel-accesos .small-box .small-box-icon {
        top: 0.4rem;
        right: 0.35rem;
        height: auto;
        font-size: 1.25rem;
    }
    @media (max-width: 767.98px) {
        .panel-accesos .small-box {
            min-height: 5.25rem;
        }
        .panel-accesos .small-box > .inner {
            padding: 0.75rem 2.4rem 0.75rem 0.75rem;
        }
        .panel-accesos .small-box h3 {
            font-size: 1rem;
        }
        .panel-accesos .small-box p {
            font-size: 0.85rem;
        }
        .panel-accesos .small-box .small-box-icon {
            font-size: 1.6rem;
        }
    }
</style>
<div class="container-fluid">
    <?php
    $fondosAcceso = ['text-bg-secondary', 'text-bg-primary', 'text-bg-info', 'text-bg-success', 'text-bg-warning', 'text-bg-danger', 'text-bg-dark', 'text-bg-light'];
    $accesosPanel = $panel['accesos'] ?? [];
    ?>
    <?php if ($accesosPanel !== []): ?>
    <div class="panel-accesos">
        <?php foreach ($accesosPanel as $indice => $acceso): ?>
            <?php
            $idAcceso = (string) $acceso['id'];
            $iconoAcceso = 'bi-grid';
            if (str_starts_with($idAcceso, '02')) {
                $iconoAcceso = 'bi-people';
            } elseif (str_starts_with($idAcceso, '030301') || str_starts_with($idAcceso, '030302')) {
                $iconoAcceso = 'bi-arrow-left-right';
            } elseif (str_starts_with($idAcceso, '03')) {
                $iconoAcceso = 'bi-box-seam';
            } elseif (str_starts_with($idAcceso, '05')) {
                $iconoAcceso = 'bi-receipt';
            } elseif (str_starts_with($idAcceso, '06')) {
                $iconoAcceso = 'bi-cash-coin';
            } elseif (str_starts_with($idAcceso, '08')) {
                $iconoAcceso = 'bi-file-earmark-bar-graph';
            }
            ?>
            <a class="small-box <?= $fondosAcceso[$indice % count($fondosAcceso)] ?> text-decoration-none" href="pagina.php?opcion=<?= rawurlencode($idAcceso) ?>">
                <div class="inner">
                    <h3><?= htmlspecialchars((string) $acceso['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (($acceso['grupo'] ?? '') !== ''): ?>
                        <p><?= htmlspecialchars((string) $acceso['grupo'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <i class="small-box-icon <?= $iconoAcceso ?>"></i>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-12">
            <div class="card card-outline <?= $panel['conectada'] ? 'card-success' : 'card-warning' ?>">
                <div class="card-header">
                    <h3 class="card-title"><?= $panel['conectada'] ? 'Conexion lista' : 'Sin conexion todavia' ?></h3>
                </div>
                <div class="card-body">
                    <p class="mb-0"><?= htmlspecialchars((string) $panel['mensaje'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if ($panel['version'] !== ''): ?>
                        <pre class="mb-0 mt-3"><?= htmlspecialchars((string) $panel['version'], ENT_QUOTES, 'UTF-8') ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
