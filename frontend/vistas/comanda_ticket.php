<?php
$mesa = $comanda['mesa'] ?? [];
$numero = (int) ($mesa['numero'] ?? 0);
$lineas = $mesa['lineas'] ?? [];
$cuando = (string) ($comanda['impreso'] ?? '');
$sala = trim((string) ($salaComanda ?? ''));

$notaDeLinea = static function (string $texto): string {
    $texto = trim($texto);
    if ($texto === '' || $texto[0] !== '[') {
        return $texto;
    }
    $lista = json_decode($texto, true);
    if (!is_array($lista)) {
        return $texto;
    }
    $nombres = [];
    foreach ($lista as $item) {
        if (is_array($item)) {
            $nombre = trim((string) ($item['nombre'] ?? $item['codigo'] ?? ''));
        } else {
            $nombre = trim((string) $item);
        }
        if ($nombre !== '') {
            $nombres[] = $nombre;
        }
    }

    return implode(', ', $nombres);
};

$cantidadDeLinea = static function (float $cantidad): string {
    if (abs($cantidad - round($cantidad)) < 0.0001) {
        return (string) (int) round($cantidad);
    }

    return rtrim(rtrim(number_format($cantidad, 3, '.', ''), '0'), '.');
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comanda mesa <?= $numero ?></title>
    <style>
        @page { size: 80mm auto; margin: 3mm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body {
            width: 72mm;
            font-family: "Courier New", Courier, monospace;
            font-size: 12px;
            line-height: 1.25;
        }
        h1 { margin: 0; font-size: 16px; text-align: center; letter-spacing: .08em; }
        .centro { text-align: center; }
        .mesa { margin: 4px 0 0; font-size: 18px; font-weight: 700; text-align: center; }
        .meta { margin: 2px 0 0; text-align: center; font-size: 11px; }
        .raya { border-top: 1px dashed #000; margin: 6px 0; }
        .linea { display: flex; gap: 6px; align-items: flex-start; margin: 0 0 4px; }
        .cant { width: 8mm; font-weight: 700; font-size: 14px; }
        .nombre { flex: 1; font-size: 13px; font-weight: 700; }
        .nota { margin: -2px 0 4px 8mm; font-size: 11px; }
        .vacio { text-align: center; }
    </style>
</head>
<body>
    <h1>COMANDA</h1>
    <p class="mesa">Mesa <?= $numero ?></p>
    <?php if ($sala !== ''): ?>
        <p class="meta"><?= htmlspecialchars($sala, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <p class="meta"><?= htmlspecialchars($cuando, ENT_QUOTES, 'UTF-8') ?></p>
    <div class="raya"></div>
    <?php if ($lineas === []): ?>
        <p class="vacio">Sin platos</p>
    <?php else: ?>
        <?php foreach ($lineas as $linea): ?>
            <?php $nota = $notaDeLinea((string) ($linea['observacion'] ?? '')); ?>
            <div class="linea">
                <div class="cant"><?= htmlspecialchars($cantidadDeLinea((float) ($linea['cantidad'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="nombre"><?= htmlspecialchars((string) ($linea['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <?php if ($nota !== ''): ?>
                <div class="nota"><?= htmlspecialchars($nota, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="raya"></div>
</body>
</html>
