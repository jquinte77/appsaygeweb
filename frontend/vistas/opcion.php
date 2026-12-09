<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <div class="card-body">
            <p class="mb-1">Codigo: <code><?= htmlspecialchars($opcion['id'], ENT_QUOTES, 'UTF-8') ?></code></p>
            <?php if (($opcion['ruta'] ?? '') !== '' && $opcion['ruta'] !== '#'): ?>
                <p class="mb-0">Ruta prevista: <code><?= htmlspecialchars($opcion['ruta'], ENT_QUOTES, 'UTF-8') ?></code></p>
            <?php else: ?>
                <p class="mb-0">Esta opcion todavia no tiene una pantalla web.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
