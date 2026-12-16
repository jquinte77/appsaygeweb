<?php

$titulo = $empresa !== '' ? $empresa : 'Comprobantes';
$tiposDocumento = ['01' => 'Factura', '03' => 'Boleta'];
$consultaUrl = static function (array $extra) use ($valores): string {
    return 'consulta.php?' . http_build_query(array_merge([
        'tipo' => $valores['tipo'],
        'serie' => $valores['serie'],
        'numero' => $valores['numero'],
        'documento' => $valores['documento'],
    ], $extra));
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta de comprobantes</title>
    <link rel="stylesheet" href="frontend/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="frontend/vendor/adminlte/css/adminlte.min.css">
    <style>
        .consulta-box { width: min(460px, calc(100% - 1.5rem)); }
    </style>
</head>
<body class="bg-body-secondary">
    <div class="d-flex justify-content-center py-5">
        <div class="consulta-box">
            <div class="card card-outline card-primary">
                <div class="card-header text-center">
                    <h1 class="mb-0 fs-4"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="mb-0 text-body-secondary">Consulta tu comprobante</p>
                </div>
                <div class="card-body">
                    <?php if ($aviso !== ''): ?>
                        <div class="alert alert-warning" role="alert"><?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>

                    <?php if ($comprobante !== null && $archivos !== []): ?>
                        <p class="mb-1"><strong><?= htmlspecialchars(textoDeNumeroVenta($comprobante['serie'], $comprobante['numero']), ENT_QUOTES, 'UTF-8') ?></strong></p>
                        <p class="mb-1"><?= htmlspecialchars($comprobante['cliente'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mb-3 text-body-secondary"><?= htmlspecialchars(textoDeFechaAlmacen($comprobante['fecha']), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(textoDeTotalAlmacen($comprobante['total']), ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="d-grid gap-2 mb-3">
                            <?php foreach ($archivos as $archivo): ?>
                                <a class="btn btn-primary" href="<?= htmlspecialchars($consultaUrl(['descargar' => $archivo['tipo']]), ENT_QUOTES, 'UTF-8') ?>">
                                    Descargar <?= htmlspecialchars($archivo['etiqueta'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="get" action="consulta.php">
                        <label class="form-label" for="tipo">Tipo</label>
                        <select class="form-select mb-3" id="tipo" name="tipo">
                            <?php foreach ($tiposDocumento as $codigo => $nombre): ?>
                                <option value="<?= $codigo ?>"<?= $valores['tipo'] === $codigo ? ' selected' : '' ?>><?= $nombre ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label" for="serie">Serie</label>
                        <input class="form-control mb-3" id="serie" name="serie" value="<?= htmlspecialchars($valores['serie'], ENT_QUOTES, 'UTF-8') ?>" maxlength="5" required autocomplete="off">
                        <label class="form-label" for="numero">Numero</label>
                        <input class="form-control mb-3" id="numero" name="numero" value="<?= htmlspecialchars($valores['numero'], ENT_QUOTES, 'UTF-8') ?>" maxlength="8" inputmode="numeric" required autocomplete="off">
                        <label class="form-label" for="documento">RUC o DNI del cliente</label>
                        <input class="form-control mb-3" id="documento" name="documento" value="<?= htmlspecialchars($valores['documento'], ENT_QUOTES, 'UTF-8') ?>" maxlength="15" required autocomplete="off">
                        <button type="submit" class="btn <?= $comprobante !== null && $archivos !== [] ? 'btn-outline-primary' : 'btn-primary' ?> w-100"><?= $comprobante !== null && $archivos !== [] ? 'Buscar otro' : 'Buscar' ?></button>
                    </form>
                </div>
                <div class="card-footer text-center">
                    <a href="login.php">Entrar al sistema</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
