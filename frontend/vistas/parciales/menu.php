<?php

function opcionEstaAbierta(array $nodo, string $actual): bool
{
    if ($actual !== '' && $nodo['id'] === $actual) {
        return true;
    }

    foreach ($nodo['hijos'] as $hijo) {
        if ($hijo['id'] === $actual || opcionEstaAbierta($hijo, $actual)) {
            return true;
        }
    }

    return false;
}

function iconoMenu(array $nodo, int $nivel, bool $tieneHijos): string
{
    if ($nivel === 0) {
        return match (substr($nodo['id'], 0, 2)) {
            '01' => 'bi-folder2-open',
            '02' => 'bi-person-vcard',
            '03' => 'bi-box-seam',
            '04' => 'bi-cart3',
            '05' => 'bi-receipt',
            '06' => 'bi-cash-stack',
            '07' => 'bi-bank',
            '08' => 'bi-bar-chart-line',
            '09' => 'bi-gear',
            '10' => 'bi-tools',
            '11' => 'bi-cup-hot',
            default => 'bi-grid',
        };
    }

    return $tieneHijos ? 'bi-folder2' : 'bi-dot';
}

function pintarMenu(array $nodos, string $actual, int $nivel = 0, bool $bloquearSede = false, bool $ocultarCambioSede = false, string $avisoSede = ''): void
{
    foreach ($nodos as $nodo) {
        if ($ocultarCambioSede && $nodo['id'] === '0103') {
            continue;
        }
        $abierta = opcionEstaAbierta($nodo, $actual);
        $tieneHijos = $nodo['hijos'] !== [];
        $sedeBloqueada = $bloquearSede && $nodo['id'] === '0103';
        $clase = 'nav-link' . ($abierta && !$tieneHijos ? ' active' : '') . ($sedeBloqueada ? ' disabled' : '');
        $nombre = htmlspecialchars($nodo['nombre'], ENT_QUOTES, 'UTF-8');
        $icono = iconoMenu($nodo, $nivel, $tieneHijos);
        ?>
        <li class="nav-item<?= $abierta && $tieneHijos ? ' menu-open' : '' ?>">
            <?php if ($tieneHijos): ?>
                <a href="#" class="<?= $clase ?>" title="<?= $nombre ?>">
                    <i class="nav-icon bi <?= $icono ?>"></i>
                    <p>
                        <?= $nombre ?>
                        <i class="nav-arrow bi bi-chevron-right"></i>
                    </p>
                </a>
                <ul class="nav nav-treeview">
                    <?php pintarMenu($nodo['hijos'], $actual, $nivel + 1, $bloquearSede, $ocultarCambioSede, $avisoSede); ?>
                </ul>
            <?php else: ?>
                <?php if ($sedeBloqueada): ?>
                    <a href="#" class="<?= $clase ?>" title="<?= htmlspecialchars($avisoSede !== '' ? $avisoSede : 'La sede no se puede cambiar mientras el documento esta abierto', ENT_QUOTES, 'UTF-8') ?>" aria-disabled="true">
                        <i class="nav-icon bi <?= $icono ?>"></i>
                        <p><?= $nombre ?></p>
                    </a>
                <?php else: ?>
                    <a href="pagina.php?opcion=<?= rawurlencode($nodo['id']) ?>" class="<?= $clase ?>" title="<?= $nombre ?>">
                        <i class="nav-icon bi <?= $icono ?>"></i>
                        <p><?= $nombre ?></p>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </li>
        <?php
    }
}
