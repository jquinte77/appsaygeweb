<?php
$erroresTecnicos = leerErroresTecnicos();
if ($erroresTecnicos === []) {
    return;
}
?>
<div class="card mb-2">
    <div class="card-header">
        <h3 class="card-title mb-0">Errores tecnicos guardados</h3>
    </div>
    <div class="card-body p-2">
        <ul class="list-unstyled mb-0 small">
            <?php foreach ($erroresTecnicos as $linea): ?>
                <li class="mb-1"><?= htmlspecialchars($linea, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
