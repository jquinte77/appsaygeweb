<?php
if (!is_array($envioComprobante ?? null) || ($pdfInterno ?? '') === '') {
    return;
}
$compacto = !empty($envioCompacto);
$clase = $compacto ? 'btn btn-success btn-sm py-0 px-2' : 'btn btn-success btn-sm';
$clasePdf = $compacto ? 'btn btn-outline-success btn-sm py-0 px-2' : 'btn btn-outline-success btn-sm';
?>
<button type="button" class="<?= $clase ?>" title="Enviar por WhatsApp el enlace para consultar y descargar" data-whatsapp-enlace data-pdf="<?= htmlspecialchars((string) $pdfInterno, ENT_QUOTES, 'UTF-8') ?>" data-destino="<?= htmlspecialchars((string) $envioComprobante['whatsappConsulta'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-whatsapp" aria-hidden="true"></i><?= $compacto ? '' : ' Enlace' ?></button>
<button type="button" class="<?= $clasePdf ?>" title="Enviar el PDF por WhatsApp" data-whatsapp-pdf data-pdf="<?= htmlspecialchars((string) $pdfInterno, ENT_QUOTES, 'UTF-8') ?>" data-respaldo="<?= htmlspecialchars((string) $envioComprobante['whatsappPdf'], ENT_QUOTES, 'UTF-8') ?>" data-nombre="<?= htmlspecialchars((string) $envioComprobante['nombrePdf'], ENT_QUOTES, 'UTF-8') ?>" data-texto="<?= htmlspecialchars((string) $envioComprobante['textoPdf'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><?= $compacto ? '' : ' PDF' ?></button>
