<?php
$datos = $formularioAlmacen['datos'];
$errores = $formularioAlmacen['errores'];
$series = $formularioAlmacen['series'] ?? [];
$esEdicion = (int) ($formularioAlmacen['id'] ?? 0) > 0;
$sucursalSerie = (int) ($formularioAlmacen['sucursalId'] ?? ($sedeSesion['id'] ?? 0));
$regresoDocumento = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=' . ($esEdicion ? 'editar&id=' . (int) $formularioAlmacen['id'] : 'nuevo');
$correlativo = '';
if ($esEdicion) {
    $correlativo = number_format((int) ($datos['numero'] ?? 0), 0, '.', ',');
} else {
    foreach ($series as $item) {
        if ($item['serie'] === ($datos['serie'] ?? '')) {
            $correlativo = number_format((int) $item['correlativo'], 0, '.', ',');
            break;
        }
    }
}
$lineas = $datos['lineas'] ?? [lineaEnBlancoIngreso()];
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars(($esEdicion ? 'Modificar ' : 'Nuevo ') . ($opcion['nombre'] ?? 'ingreso'), ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off" id="ingreso" data-documento="1" data-confirmar-salida="1" data-opcion="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) ($formularioAlmacen['id'] ?? 0) ?>">
            <div class="card-body">
                <?php if ($errores !== []): ?>
                    <div class="alert alert-danger py-2 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                        <div>
                            <?php foreach ($errores as $error): ?>
                                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($series === []): ?>
                            <?php
                            $configurarSerie = 'pagina.php?opcion=0901&accion=nuevo'
                                . '&sucursal=' . $sucursalSerie
                                . '&clase=' . (int) ($formularioAlmacen['clase'] ?? 0)
                                . '&tipo=' . (int) ($formularioAlmacen['tipo'] ?? 0)
                                . '&volver=' . rawurlencode($regresoDocumento);
                            ?>
                            <a class="btn btn-sm btn-light" href="<?= htmlspecialchars($configurarSerie, ENT_QUOTES, 'UTF-8') ?>">Configurar serie</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <h4 class="fs-6 mb-2">Cabecera</h4>
                <div class="row g-2 mb-3">
                    <div class="col-md-auto">
                        <label class="form-label" for="serie">Serie</label>
                        <?php if ($esEdicion): ?>
                            <input type="hidden" name="serie" value="<?= htmlspecialchars((string) ($datos['serie'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                        <select class="form-select form-select-sm" id="serie"<?= $esEdicion ? '' : ' name="serie"' ?><?= $esEdicion ? ' disabled' : '' ?>>
                            <?php foreach ($series as $item): ?>
                                <option value="<?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?>" data-correlativo="<?= htmlspecialchars(number_format((int) $item['correlativo'], 0, '.', ','), ENT_QUOTES, 'UTF-8') ?>" data-movimiento="<?= (int) $item['movimiento'] ?>"<?= $item['serie'] === ($datos['serie'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <label class="form-label text-nowrap" for="correlativo">Correlativo</label>
                        <input class="form-control form-control-sm text-end" id="correlativo" style="width: 4.5rem" value="<?= htmlspecialchars($correlativo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <?php if ($series !== []): ?>
                        <?php
                        $serieActual = null;
                        foreach ($series as $item) {
                            if ($item['serie'] === ($datos['serie'] ?? '')) {
                                $serieActual = $item;
                                break;
                            }
                        }
                        if ($serieActual === null) {
                            $serieActual = $series[0];
                        }
                        $modificarSerie = 'pagina.php?opcion=0901&accion=editar'
                            . '&sucursal=' . $sucursalSerie
                            . '&clase=' . (int) ($formularioAlmacen['clase'] ?? 0)
                            . '&tipo=' . (int) ($formularioAlmacen['tipo'] ?? 0)
                            . '&serie=' . rawurlencode($serieActual['serie'])
                            . '&movimiento=' . (int) $serieActual['movimiento']
                            . '&volver=' . rawurlencode($regresoDocumento);
                        ?>
                        <div class="col-md-auto d-flex align-items-end">
                            <a class="btn btn-outline-primary btn-sm" id="modificar-serie" data-base="<?= htmlspecialchars('pagina.php?opcion=0901&accion=editar&sucursal=' . $sucursalSerie . '&clase=' . (int) ($formularioAlmacen['clase'] ?? 0) . '&tipo=' . (int) ($formularioAlmacen['tipo'] ?? 0) . '&volver=' . rawurlencode($regresoDocumento), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($modificarSerie, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Modificar</a>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-auto">
                        <label class="form-label" for="fecha">Fecha</label>
                        <div class="input-group input-group-sm fecha-campo">
                            <input class="form-control" id="fecha" name="fecha" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars((string) $datos['fecha'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de fecha"><i class="bi bi-calendar3"></i></button>
                            <div class="fecha-panel" data-fecha="panel" hidden></div>
                        </div>
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="motivo">Motivo</label>
                        <input class="form-control form-control-sm" id="motivo" name="motivo" maxlength="200" value="<?= htmlspecialchars((string) $datos['motivo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <?php if (!$esEdicion): ?>
                    <?php
                    $cuerpoEditable = true;
                    $cuerpoLineas = [];
                    $cuerpoId = '';
                    $cuerpoTotales = [
                        'gravado' => '0.00',
                        'igv' => '0.00',
                        'total' => '0.00',
                        'moneda' => '',
                        'tipoIgv' => '',
                    ];
                    $cuerpoTasaIgv = (float) ($formularioAlmacen['tasaIgv'] ?? 18);
                    require __DIR__ . '/cuerpo_documento.php';
                    ?>
                <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h4 class="fs-6 mb-0">Detalle</h4>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="agregar-linea"><i class="bi bi-plus-lg"></i> Agregar</button>
                </div>
                <div class="detalle-ingreso">
                    <table class="table table-sm lista-compacta mb-0">
                        <colgroup>
                            <col class="col-codigo">
                            <col class="col-descripcion">
                            <col class="col-unidad">
                            <col class="col-cantidad">
                            <col class="col-precio">
                            <col class="col-importe">
                            <col class="col-accion">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Codigo</th>
                                <th>Descripcion</th>
                                <th>Unidad</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Importe</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="detalle">
                            <?php foreach ($lineas as $indice => $linea): ?>
                                <tr>
                                    <td class="articulo-busca">
                                        <input type="hidden" data-campo="articulo" name="lineas[<?= (int) $indice ?>][articulo]" value="<?= (int) $linea['articulo'] ?>">
                                        <input type="hidden" data-campo="unidad" name="lineas[<?= (int) $indice ?>][unidad]" value="<?= (int) $linea['unidad'] ?>">
                                        <input class="form-control form-control-sm" data-campo="codigo" name="lineas[<?= (int) $indice ?>][codigo]" maxlength="30" value="<?= htmlspecialchars((string) $linea['codigo'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                                        <div class="articulo-lista" data-campo="lista" hidden></div>
                                    </td>
                                    <td><input class="form-control form-control-sm" data-campo="descripcion" name="lineas[<?= (int) $indice ?>][descripcion]" maxlength="200" value="<?= htmlspecialchars((string) $linea['descripcion'], ENT_QUOTES, 'UTF-8') ?>" readonly></td>
                                    <td><input class="form-control form-control-sm" data-campo="unidadTexto" name="lineas[<?= (int) $indice ?>][unidadTexto]" maxlength="50" value="<?= htmlspecialchars((string) $linea['unidadTexto'], ENT_QUOTES, 'UTF-8') ?>" readonly></td>
                                    <td><input class="form-control form-control-sm text-end" data-campo="cantidad" name="lineas[<?= (int) $indice ?>][cantidad]" inputmode="decimal" maxlength="12" value="<?= htmlspecialchars((string) $linea['cantidad'], ENT_QUOTES, 'UTF-8') ?>"></td>
                                    <td><input class="form-control form-control-sm text-end" data-campo="precio" name="lineas[<?= (int) $indice ?>][precio]" inputmode="decimal" maxlength="16" value="<?= htmlspecialchars((string) $linea['precio'], ENT_QUOTES, 'UTF-8') ?>"></td>
                                    <td class="text-end align-middle" data-campo="importe">0.00</td>
                                    <td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-end">Total</th>
                                <th class="text-end" id="total-ingreso">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <?php if ($esEdicion): ?>
                    <a class="btn btn-outline-secondary btn-sm" target="_blank" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&amp;accion=imprimir&amp;id=<?= (int) $formularioAlmacen['id'] ?>"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</a>
                <?php endif; ?>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var cuerpo = document.getElementById('detalle');
    var agregar = document.getElementById('agregar-linea');
    var formulario = document.getElementById('ingreso');
    var total = document.getElementById('total-ingreso');
    if (!cuerpo || !agregar || !formulario || !total) {
        return;
    }
    var espera = null;

    function limpiarNumero(valor) {
        var limpio = String(valor).replace(/[^\d.]/g, '');
        var punto = limpio.indexOf('.');
        if (punto !== -1) {
            limpio = limpio.slice(0, punto + 1) + limpio.slice(punto + 1).replace(/\./g, '');
        }
        return limpio;
    }

    function numeroPlano(valor) {
        return limpiarNumero(String(valor).replace(/,/g, ''));
    }

    function conMiles(valor) {
        var limpio = numeroPlano(valor);
        if (limpio === '' || limpio === '.') {
            return '';
        }
        var partes = limpio.split('.');
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return partes.join('.');
    }

    function leerNumero(valor) {
        var limpio = numeroPlano(valor);
        if (limpio === '' || limpio === '.') {
            return 0;
        }
        var numero = parseFloat(limpio);
        return isFinite(numero) ? numero : 0;
    }

    function dinero(valor) {
        var numero = Number(valor);
        if (!isFinite(numero)) {
            numero = 0;
        }
        return numero.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcular() {
        var suma = 0;
        Array.prototype.forEach.call(cuerpo.querySelectorAll('tr'), function (fila) {
            var cantidad = leerNumero(fila.querySelector('[data-campo="cantidad"]').value);
            var precio = leerNumero(fila.querySelector('[data-campo="precio"]').value);
            var importe = cantidad * precio;
            fila.querySelector('[data-campo="importe"]').textContent = dinero(importe);
            suma += importe;
        });
        total.textContent = dinero(suma);
    }

    function renumerar() {
        var filas = cuerpo.querySelectorAll('tr');
        Array.prototype.forEach.call(filas, function (fila, indice) {
            Array.prototype.forEach.call(fila.querySelectorAll('[name]'), function (campo) {
                var nombre = campo.getAttribute('data-campo');
                if (nombre) {
                    campo.name = 'lineas[' + indice + '][' + nombre + ']';
                }
            });
        });
        Array.prototype.forEach.call(cuerpo.querySelectorAll('[data-accion="quitar"]'), function (boton) {
            boton.disabled = filas.length < 2;
        });
    }

    function lineaLlena(fila) {
        var articulo = parseInt(fila.querySelector('[data-campo="articulo"]').value, 10) || 0;
        var cantidad = numeroPlano(fila.querySelector('[data-campo="cantidad"]').value);
        var precio = numeroPlano(fila.querySelector('[data-campo="precio"]').value);
        return articulo > 0 && cantidad !== '' && parseFloat(cantidad) > 0 && precio !== '' && !isNaN(parseFloat(precio));
    }

    function actualizarAgregar() {
        var filas = cuerpo.querySelectorAll('tr');
        var ultima = filas[filas.length - 1];
        agregar.disabled = !ultima || !lineaLlena(ultima);
    }

    function filaNueva() {
        var fila = document.createElement('tr');
        fila.innerHTML = '<td class="articulo-busca">'
            + '<input type="hidden" data-campo="articulo" value="0">'
            + '<input type="hidden" data-campo="unidad" value="0">'
            + '<input class="form-control form-control-sm" data-campo="codigo" maxlength="30" autocomplete="off">'
            + '<div class="articulo-lista" data-campo="lista" hidden></div></td>'
            + '<td><input class="form-control form-control-sm" data-campo="descripcion" maxlength="200" readonly></td>'
            + '<td><input class="form-control form-control-sm" data-campo="unidadTexto" maxlength="50" readonly></td>'
            + '<td><input class="form-control form-control-sm text-end" data-campo="cantidad" inputmode="decimal" maxlength="12"></td>'
            + '<td><input class="form-control form-control-sm text-end" data-campo="precio" inputmode="decimal" maxlength="16"></td>'
            + '<td class="text-end align-middle" data-campo="importe">0.00</td>'
            + '<td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-accion="quitar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button></td>';
        return fila;
    }

    function cerrarListas(excepto) {
        Array.prototype.forEach.call(cuerpo.querySelectorAll('[data-campo="lista"]'), function (lista) {
            if (lista !== excepto) {
                lista.hidden = true;
            }
        });
    }

    function buscar(fila) {
        var codigo = fila.querySelector('[data-campo="codigo"]');
        var lista = fila.querySelector('[data-campo="lista"]');
        var texto = codigo.value.trim();
        if (texto.length < 1) {
            lista.hidden = true;
            return;
        }
        var url = 'pagina.php?opcion=' + encodeURIComponent(formulario.getAttribute('data-opcion')) + '&accion=articulos&q=' + encodeURIComponent(texto);
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (articulos) {
                if (!Array.isArray(articulos) || articulos.length === 0) {
                    lista.hidden = true;
                    lista.innerHTML = '';
                    return;
                }
                lista.innerHTML = '';
                articulos.forEach(function (articulo) {
                    var boton = document.createElement('button');
                    boton.type = 'button';
                    boton.setAttribute('data-id', String(articulo.id));
                    boton.setAttribute('data-unidad', String(articulo.unidad));
                    boton.setAttribute('data-codigo', articulo.codigo);
                    boton.setAttribute('data-descripcion', articulo.descripcion);
                    boton.setAttribute('data-unidad-texto', articulo.unidadTexto);
                    boton.setAttribute('data-precio', articulo.precio);
                    boton.textContent = articulo.codigo + ' ' + articulo.descripcion;
                    lista.appendChild(boton);
                });
                lista.hidden = false;
            })
            .catch(function () {
                lista.hidden = true;
            });
    }

    agregar.addEventListener('click', function () {
        var filas = cuerpo.querySelectorAll('tr');
        var ultima = filas[filas.length - 1];
        if (!ultima || !lineaLlena(ultima)) {
            actualizarAgregar();
            return;
        }
        var fila = filaNueva();
        cuerpo.appendChild(fila);
        renumerar();
        actualizarAgregar();
        fila.querySelector('[data-campo="codigo"]').focus();
    });
    cuerpo.addEventListener('beforeinput', function (evento) {
        var campo = evento.target.getAttribute('data-campo');
        if ((campo !== 'cantidad' && campo !== 'precio') || evento.inputType !== 'insertText' || !evento.data) {
            return;
        }
        if (/[^\d.]/.test(evento.data) || (evento.data === '.' && evento.target.value.indexOf('.') !== -1)) {
            evento.preventDefault();
        }
    });
    cuerpo.addEventListener('input', function (evento) {
        var campo = evento.target.getAttribute('data-campo');
        var fila = evento.target.closest('tr');
        if (campo === 'cantidad' || campo === 'precio') {
            var inicio = evento.target.selectionStart;
            var antes = evento.target.value;
            var formateado = conMiles(antes);
            if (antes !== formateado) {
                var meta = numeroPlano(antes.slice(0, inicio == null ? antes.length : inicio));
                evento.target.value = formateado;
                var pos = 0;
                while (pos < formateado.length && numeroPlano(formateado.slice(0, pos)).length < meta.length) {
                    pos++;
                }
                if (evento.target.setSelectionRange) {
                    evento.target.setSelectionRange(pos, pos);
                }
            }
            recalcular();
            actualizarAgregar();
        }
        if (campo === 'codigo') {
            fila.querySelector('[data-campo="articulo"]').value = '0';
            fila.querySelector('[data-campo="unidad"]').value = '0';
            actualizarAgregar();
            clearTimeout(espera);
            espera = setTimeout(function () { buscar(fila); }, 250);
        }
    });
    cuerpo.addEventListener('click', function (evento) {
        var quitar = evento.target.closest('[data-accion="quitar"]');
        if (quitar && cuerpo.querySelectorAll('tr').length > 1) {
            quitar.closest('tr').remove();
            renumerar();
            recalcular();
            actualizarAgregar();
            return;
        }
        var opcion = evento.target.closest('[data-campo="lista"] button');
        if (!opcion) {
            return;
        }
        var fila = opcion.closest('tr');
        fila.querySelector('[data-campo="articulo"]').value = opcion.getAttribute('data-id');
        fila.querySelector('[data-campo="unidad"]').value = opcion.getAttribute('data-unidad');
        fila.querySelector('[data-campo="codigo"]').value = opcion.getAttribute('data-codigo');
        fila.querySelector('[data-campo="descripcion"]').value = opcion.getAttribute('data-descripcion');
        fila.querySelector('[data-campo="unidadTexto"]').value = opcion.getAttribute('data-unidad-texto');
        fila.querySelector('[data-campo="precio"]').value = conMiles(opcion.getAttribute('data-precio'));
        opcion.parentNode.hidden = true;
        recalcular();
        actualizarAgregar();
        fila.querySelector('[data-campo="cantidad"]').focus();
    });
    document.addEventListener('click', function (evento) {
        if (!evento.target.closest('.articulo-busca')) {
            cerrarListas(null);
        }
    });
    formulario.addEventListener('submit', function () {
        Array.prototype.forEach.call(cuerpo.querySelectorAll('[data-campo="cantidad"], [data-campo="precio"]'), function (campo) {
            campo.value = numeroPlano(campo.value);
        });
    });
    Array.prototype.forEach.call(cuerpo.querySelectorAll('[data-campo="cantidad"], [data-campo="precio"]'), function (campo) {
        if (campo.value.trim() !== '') {
            campo.value = conMiles(campo.value);
        }
    });
    renumerar();
    recalcular();
    actualizarAgregar();
    var serie = document.getElementById('serie');
    var correlativo = document.getElementById('correlativo');
    var modificarSerie = document.getElementById('modificar-serie');
    if (serie && correlativo) {
        serie.addEventListener('change', function () {
            var opcion = serie.options[serie.selectedIndex];
            correlativo.value = opcion ? (opcion.getAttribute('data-correlativo') || '') : '';
            if (modificarSerie && opcion) {
                modificarSerie.href = modificarSerie.getAttribute('data-base')
                    + '&serie=' + encodeURIComponent(opcion.value)
                    + '&movimiento=' + encodeURIComponent(opcion.getAttribute('data-movimiento') || '0');
            }
        });
    }
})();
</script>
