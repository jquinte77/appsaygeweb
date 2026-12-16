<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($empresa !== '' ? $empresa : 'Elegir sede', ENT_QUOTES, 'UTF-8') ?></title>
    <script>
      (() => {
        const root = document.documentElement;
        let guardado = null;
        try {
          guardado = localStorage.getItem("lte-theme");
        } catch {
          guardado = null;
        }
        let tema = "light";
        if (guardado === "dark" || guardado === "light") {
          tema = guardado;
        } else if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
          tema = "dark";
        }
        root.setAttribute("data-bs-theme", tema);
        root.style.colorScheme = tema;
      })();
    </script>
    <link rel="stylesheet" href="frontend/css/espera.css?v=2">
    <link rel="stylesheet" href="frontend/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="frontend/vendor/adminlte/css/adminlte.min.css">
</head>
<body class="login-page bg-body-secondary">
    <?php require __DIR__ . '/parciales/espera.php'; ?>
    <div class="login-box" style="width: min(420px, 94vw);">
        <div class="card card-outline card-primary">
            <div class="card-header text-center">
                <h1 class="mb-0 fs-3"><b><?= htmlspecialchars($empresa !== '' ? $empresa : 'Practica', ENT_QUOTES, 'UTF-8') ?></b></h1>
            </div>
            <div class="card-body login-card-body">
                <?php $modoSunat = etiquetaModoSunat(); ?>
                <p class="text-center mb-2">
                    <span class="badge text-bg-<?= htmlspecialchars($modoSunat['clase'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($modoSunat['detalle'], ENT_QUOTES, 'UTF-8') ?>">SUNAT <?= htmlspecialchars($modoSunat['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                </p>
                <p class="login-box-msg">
                    <?= htmlspecialchars($usuarioSesion['nombre'], ENT_QUOTES, 'UTF-8') ?>, elige la sede
                </p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($sedes === []): ?>
                    <p class="text-body-secondary mb-3">No hay sedes activas.</p>
                <?php else: ?>
                    <form method="post" action="sede.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="sede" data-sede-valor value="">
                        <div class="d-grid gap-2" data-lista-sedes data-autofocus tabindex="0" role="listbox" aria-label="Sedes">
                            <?php foreach ($sedes as $sede): ?>
                                <?php
                                $valor = $sede['empresa'] . ':' . $sede['id'];
                                $actual = $sedeElegida !== null
                                    && (int) $sedeElegida['empresa'] === $sede['empresa']
                                    && (int) $sedeElegida['id'] === $sede['id'];
                                ?>
                                <button type="button" data-sede="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $actual ? 'btn-primary' : 'btn-outline-primary' ?> text-start" role="option" aria-selected="<?= $actual ? 'true' : 'false' ?>">
                                    <?= htmlspecialchars($sede['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <p class="text-body-secondary small mt-2 mb-0">Flechas para mover y Enter para entrar.</p>
                    </form>
                <?php endif; ?>

                <form method="post" action="logout.php" class="mt-3">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-link w-100">Salir</button>
                </form>
            </div>
        </div>
    </div>
    <script src="frontend/vendor/adminlte/js/adminlte.min.js"></script>
    <script src="frontend/js/sedes.js"></script>
    <script src="frontend/js/app.js?v=19"></script>
    <script src="frontend/js/espera.js?v=2"></script>
</body>
</html>
