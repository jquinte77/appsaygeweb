<?php
$direcciones = $formularioDirecciones['direcciones'];
$errores = $formularioDirecciones['errores'];
$personaDireccion = $formularioDirecciones['persona'];
$idPersona = (int) $formularioDirecciones['id'];
$paginaLista = max(1, (int) ($formularioDirecciones['pagina'] ?? 1));
if ($direcciones === []) {
    $direcciones = [[
        'id' => 0,
        'descripcion' => '',
        'numero' => '',
        'interior' => '',
        'referencia' => '',
        'activo' => true,
    ]];
}
$volver = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&pagina=' . $paginaLista;
?>
<div class="container-fluid">
    <?php if ($avisoPersona !== ''): ?>
        <div class="alert alert-<?= $avisoTipo === 'danger' ? 'danger' : 'success' ?> py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoPersona, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title">
                Direcciones de <?= htmlspecialchars($personaDireccion['nombre'] !== '' ? $personaDireccion['nombre'] : ('registro ' . $idPersona), ENT_QUOTES, 'UTF-8') ?>
            </h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="guardar-direcciones">
            <input type="hidden" name="id" value="<?= $idPersona ?>">
            <input type="hidden" name="pagina" value="<?= $paginaLista ?>">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="card-body">
                <?php if ($errores !== []): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="mb-2 text-body-secondary">
                    Documento <?= htmlspecialchars($personaDireccion['documento'], ENT_QUOTES, 'UTF-8') ?>.
                    Cada fila se guarda en el domicilio de este registro.
                </p>
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="agregar-direccion"><i class="bi bi-plus-lg"></i> Agregar direccion</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Direccion</th>
                                <th style="width: 7rem;">Numero</th>
                                <th style="width: 7rem;">Interior</th>
                                <th>Referencia</th>
                                <th style="width: 5rem;">Activo</th>
                                <th style="width: 5rem;"></th>
                            </tr>
                        </thead>
                        <tbody id="direcciones">
                            <?php foreach ($direcciones as $indice => $direccion): ?>
                                <?php $esNueva = (int) $direccion['id'] < 1; ?>
                                <tr>
                                    <td>
                                        <input type="hidden" data-campo="id" name="direcciones[<?= (int) $indice ?>][id]" value="<?= (int) $direccion['id'] ?>">
                                        <input class="form-control form-control-sm" data-campo="descripcion" name="direcciones[<?= (int) $indice ?>][descripcion]" maxlength="150" value="<?= htmlspecialchars((string) $direccion['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <input class="form-control form-control-sm" data-campo="numero" name="direcciones[<?= (int) $indice ?>][numero]" maxlength="10" value="<?= htmlspecialchars((string) $direccion['numero'], ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <input class="form-control form-control-sm" data-campo="interior" name="direcciones[<?= (int) $indice ?>][interior]" maxlength="10" value="<?= htmlspecialchars((string) $direccion['interior'], ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <input class="form-control form-control-sm" data-campo="referencia" name="direcciones[<?= (int) $indice ?>][referencia]" maxlength="100" value="<?= htmlspecialchars((string) $direccion['referencia'], ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td class="text-center">
                                        <input class="form-check-input" type="checkbox" data-campo="activo" name="direcciones[<?= (int) $indice ?>][activo]" value="1"<?= !empty($direccion['activo']) ? ' checked' : '' ?>>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($esNueva): ?>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var cuerpo = document.getElementById('direcciones');
    var agregar = document.getElementById('agregar-direccion');
    if (!cuerpo || !agregar) {
        return;
    }
    var campos = ['id', 'descripcion', 'numero', 'interior', 'referencia', 'activo'];
    function renumerar() {
        Array.prototype.forEach.call(cuerpo.querySelectorAll('tr'), function (fila, indice) {
            campos.forEach(function (campo) {
                var control = fila.querySelector('[data-campo="' + campo + '"]');
                if (control) {
                    control.name = 'direcciones[' + indice + '][' + campo + ']';
                }
            });
        });
    }
    function agregarFila() {
        var fila = document.createElement('tr');
        fila.innerHTML = '<td><input type="hidden" data-campo="id" value="0">'
            + '<input class="form-control form-control-sm" data-campo="descripcion" maxlength="150"></td>'
            + '<td><input class="form-control form-control-sm" data-campo="numero" maxlength="10"></td>'
            + '<td><input class="form-control form-control-sm" data-campo="interior" maxlength="10"></td>'
            + '<td><input class="form-control form-control-sm" data-campo="referencia" maxlength="100"></td>'
            + '<td class="text-center"><input class="form-check-input" type="checkbox" data-campo="activo" value="1" checked></td>'
            + '<td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button></td>';
        cuerpo.appendChild(fila);
        renumerar();
        fila.querySelector('[data-campo="descripcion"]').focus();
    }
    agregar.addEventListener('click', agregarFila);
    cuerpo.addEventListener('click', function (evento) {
        var boton = evento.target.closest('[data-accion="quitar"]');
        if (!boton) {
            return;
        }
        boton.closest('tr').remove();
        renumerar();
    });
    renumerar();
})();
</script>
