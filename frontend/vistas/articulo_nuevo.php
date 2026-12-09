<?php
$datos = $formularioArticulo['datos'];
$errores = $formularioArticulo['errores'];
$catalogo = $formularioArticulo['catalogo'];
$idArticulo = (int) ($formularioArticulo['id'] ?? -1);
$esEdicion = $idArticulo > 0;
$unidades = $datos['unidades'] ?? [[
    'id' => 0,
    'descripcion' => 'UND',
    'equivalencia' => '1.0000',
    'defecto' => true,
]];
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars(($esEdicion ? 'Modificar ' : 'Nuevo ') . ($opcion['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar' : 'guardar' ?>">
            <?php if ($esEdicion): ?>
                <input type="hidden" name="id" value="<?= $idArticulo ?>">
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="card-body">
                <?php if ($errores !== []): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="row g-2">
                    <?php if ($esEdicion): ?>
                        <div class="col-md-2">
                            <label class="form-label" for="codigo">Codigo</label>
                            <input class="form-control form-control-sm" id="codigo" value="<?= $idArticulo ?>" readonly>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="descripcion">Descripcion</label>
                        <input class="form-control form-control-sm" id="descripcion" name="descripcion" maxlength="200" value="<?= htmlspecialchars($datos['descripcion'], ENT_QUOTES, 'UTF-8') ?>" autofocus>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="corta">Descripcion corta</label>
                        <input class="form-control form-control-sm" id="corta" name="corta" maxlength="50" value="<?= htmlspecialchars($datos['corta'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="nivel2">Nivel 2</label>
                        <select class="form-select form-select-sm" id="nivel2" name="nivel2">
                            <option value="">Elegir</option>
                            <?php foreach ($catalogo['niveles2'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === (string) $datos['nivel2'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="nivel1">Nivel 1</label>
                        <select class="form-select form-select-sm" id="nivel1" name="nivel1">
                            <option value="">Elegir</option>
                            <?php foreach ($catalogo['niveles1'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>" data-padre="<?= (int) $item['padre'] ?>"<?= (string) $item['id'] === (string) $datos['nivel1'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="alterno">Codigo alterno</label>
                        <input class="form-control form-control-sm" id="alterno" name="alterno" maxlength="30" value="<?= htmlspecialchars($datos['alterno'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="observacion">Observacion</label>
                        <input class="form-control form-control-sm" id="observacion" name="observacion" maxlength="1000" value="<?= htmlspecialchars($datos['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"<?= $datos['activo'] ? ' checked' : '' ?>>
                            <label class="form-check-label" for="activo">Activo</label>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h4 class="h6 mb-0">Unidades</h4>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="agregar-unidad"><i class="bi bi-plus-lg"></i> Agregar unidad</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm lista-compacta mb-0">
                            <thead>
                                <tr>
                                    <th>Descripcion</th>
                                    <th style="width: 8rem;">Equivalencia</th>
                                    <th style="width: 8rem;">Precio</th>
                                    <th style="width: 6rem;">Defecto</th>
                                    <th style="width: 5rem;"></th>
                                </tr>
                            </thead>
                            <tbody id="unidades">
                                <?php foreach ($unidades as $indice => $unidad): ?>
                                    <tr>
                                        <td>
                                            <input type="hidden" data-campo="id" name="unidades[<?= (int) $indice ?>][id]" value="<?= (int) $unidad['id'] ?>">
                                            <input class="form-control form-control-sm" data-campo="descripcion" name="unidades[<?= (int) $indice ?>][descripcion]" maxlength="50" value="<?= htmlspecialchars((string) $unidad['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
                                        </td>
                                        <td>
                                            <input class="form-control form-control-sm" data-campo="equivalencia" name="unidades[<?= (int) $indice ?>][equivalencia]" inputmode="decimal" maxlength="11" value="<?= htmlspecialchars((string) $unidad['equivalencia'], ENT_QUOTES, 'UTF-8') ?>">
                                        </td>
                                        <td>
                                            <input class="form-control form-control-sm" data-campo="precio" name="unidades[<?= (int) $indice ?>][precio]" inputmode="decimal" maxlength="16" value="<?= htmlspecialchars((string) ($unidad['precio'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?>">
                                        </td>
                                        <td class="text-center">
                                            <input class="form-check-input" type="radio" data-campo="defecto" name="unidad_defecto" value="<?= (int) $indice ?>"<?= !empty($unidad['defecto']) ? ' checked' : '' ?>>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var nivel2 = document.getElementById('nivel2');
    var nivel1 = document.getElementById('nivel1');
    if (!nivel2 || !nivel1) {
        return;
    }
    function aplicar() {
        var padre = nivel2.value;
        Array.prototype.forEach.call(nivel1.options, function (opcion) {
            var visible = opcion.value === '' || padre === '' || opcion.getAttribute('data-padre') === padre;
            opcion.hidden = !visible;
            opcion.disabled = !visible;
        });
        if (nivel1.selectedOptions.length && nivel1.selectedOptions[0].disabled) {
            nivel1.value = '';
        }
    }
    nivel2.addEventListener('change', aplicar);
    aplicar();
})();
(function () {
    var cuerpo = document.getElementById('unidades');
    var agregar = document.getElementById('agregar-unidad');
    if (!cuerpo || !agregar) {
        return;
    }
    function esNumero(campo) {
        return campo === 'equivalencia' || campo === 'precio';
    }
    function limpiarNumero(valor) {
        var limpio = String(valor).replace(/[^\d.]/g, '');
        var punto = limpio.indexOf('.');
        if (punto !== -1) {
            limpio = limpio.slice(0, punto + 1) + limpio.slice(punto + 1).replace(/\./g, '');
        }
        return limpio;
    }
    function renumerar() {
        var filas = cuerpo.querySelectorAll('tr');
        Array.prototype.forEach.call(filas, function (fila, indice) {
            fila.querySelector('[data-campo="id"]').name = 'unidades[' + indice + '][id]';
            fila.querySelector('[data-campo="descripcion"]').name = 'unidades[' + indice + '][descripcion]';
            fila.querySelector('[data-campo="equivalencia"]').name = 'unidades[' + indice + '][equivalencia]';
            fila.querySelector('[data-campo="precio"]').name = 'unidades[' + indice + '][precio]';
            fila.querySelector('[data-campo="defecto"]').value = String(indice);
        });
        Array.prototype.forEach.call(cuerpo.querySelectorAll('[data-accion="quitar"]'), function (boton) {
            boton.disabled = filas.length < 2;
        });
    }
    function agregarFila() {
        var fila = document.createElement('tr');
        fila.innerHTML = '<td><input type="hidden" data-campo="id" value="0"><input class="form-control form-control-sm" data-campo="descripcion" maxlength="50"></td>'
            + '<td><input class="form-control form-control-sm" data-campo="equivalencia" inputmode="decimal" maxlength="11" value="1"></td>'
            + '<td><input class="form-control form-control-sm" data-campo="precio" inputmode="decimal" maxlength="16" value="0"></td>'
            + '<td class="text-center"><input class="form-check-input" type="radio" data-campo="defecto" name="unidad_defecto"></td>'
            + '<td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button></td>';
        cuerpo.appendChild(fila);
        renumerar();
        fila.querySelector('[data-campo="descripcion"]').focus();
    }
    agregar.addEventListener('click', agregarFila);
    cuerpo.addEventListener('beforeinput', function (evento) {
        var campo = evento.target.getAttribute('data-campo');
        if (!esNumero(campo) || evento.inputType !== 'insertText' || !evento.data) {
            return;
        }
        if (/[^\d.]/.test(evento.data) || (evento.data === '.' && evento.target.value.indexOf('.') !== -1)) {
            evento.preventDefault();
        }
    });
    cuerpo.addEventListener('input', function (evento) {
        var campo = evento.target.getAttribute('data-campo');
        if (!esNumero(campo)) {
            return;
        }
        var limpio = limpiarNumero(evento.target.value);
        if (evento.target.value !== limpio) {
            evento.target.value = limpio;
        }
    });
    cuerpo.addEventListener('click', function (evento) {
        var boton = evento.target.closest('[data-accion="quitar"]');
        if (!boton || cuerpo.querySelectorAll('tr').length < 2) {
            return;
        }
        var fila = boton.closest('tr');
        var eraDefecto = fila.querySelector('[data-campo="defecto"]').checked;
        fila.remove();
        renumerar();
        if (eraDefecto) {
            cuerpo.querySelector('[data-campo="defecto"]').checked = true;
        }
    });
    renumerar();
})();
</script>
