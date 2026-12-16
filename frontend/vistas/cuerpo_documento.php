<?php
$cuerpoEditable = !empty($cuerpoEditable);
$cuerpoLineas = $cuerpoLineas ?? [];
$cuerpoId = (string) ($cuerpoId ?? '');
$cuerpoTotales = $cuerpoTotales ?? [
    'gravado' => '0.00',
    'igv' => '0.00',
    'total' => '0.00',
    'moneda' => '',
    'tipoIgv' => '',
];
$cuerpoTasaIgv = (float) ($cuerpoTasaIgv ?? 18);
if ($cuerpoTasaIgv < 0 || $cuerpoTasaIgv > 99.999) {
    $cuerpoTasaIgv = 18;
}
$columnas = [
    ['titulo' => 'T', 'clase' => 'col-tipo'],
    ['titulo' => 'It', 'clase' => 'col-item'],
    ['titulo' => 'Codigo', 'clase' => ''],
    ['titulo' => 'Descripcion', 'clase' => 'col-desc'],
    ['titulo' => 'Unidad', 'clase' => 'col-junta'],
    ['titulo' => 'Cantidad', 'clase' => 'col-cantidad text-end'],
    ['titulo' => 'Precio', 'clase' => 'col-junta text-end'],
    ['titulo' => 'Importe', 'clase' => 'text-end'],
    ['titulo' => 'G', 'clase' => 'col-tipo', 'ayuda' => 'Gratuito'],
    ['titulo' => 'Referencia', 'clase' => 'col-extra'],
    ['titulo' => 'Observacion', 'clase' => 'col-extra'],
];
?>
<div class="d-flex align-items-center gap-2 mb-2">
                <h4 class="<?= htmlspecialchars($cuerpoTituloClase ?? 'fs-6', ENT_QUOTES, 'UTF-8') ?> mb-0">Detalle</h4>
                <?php if ($cuerpoEditable): ?>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="detalle-agregar" aria-label="Agregar" title="Agregar"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" id="detalle-eliminar" aria-label="Eliminar" title="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button>
                <?php endif; ?>
            </div>
            <div class="cuerpo-marco">
                <p id="cuerpo-vacio" class="text-center text-body-secondary py-3 mb-0"<?= $cuerpoLineas === [] ? '' : ' hidden' ?>>Este documento no tiene detalle.</p>
                <table class="table table-sm lista-compacta mb-0 cuerpo-documento" id="cuerpo-documento" tabindex="0" role="grid" aria-label="Cuerpo del documento. Las flechas mueven el cursor. Enter en Unidad abre las unidades. Enter en Referencia u Observacion abre el texto." data-editable="<?= $cuerpoEditable ? '1' : '0' ?>" data-opcion="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>" data-documento="<?= htmlspecialchars((string) $cuerpoId, ENT_QUOTES, 'UTF-8') ?>" data-csrf="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>" data-tasa="<?= htmlspecialchars(number_format($cuerpoTasaIgv, 3, '.', ''), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <?php foreach ($columnas as $columna): ?>
                                <th<?= $columna['clase'] !== '' ? ' class="' . htmlspecialchars($columna['clase'], ENT_QUOTES, 'UTF-8') . '"' : '' ?><?= isset($columna['ayuda']) ? ' title="' . htmlspecialchars($columna['ayuda'], ENT_QUOTES, 'UTF-8') . '"' : '' ?>><?= htmlspecialchars($columna['titulo'], ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cuerpoLineas as $indice => $linea): ?>
                            <?php
                            $valores = [
                                (string) ($linea['tipo'] ?? ''),
                                (string) ($linea['item'] ?? ''),
                                $linea['codigo'],
                                $linea['descripcion'],
                                $linea['unidad'],
                                number_format((float) $linea['cantidad'], 3, '.', ','),
                                number_format((float) $linea['precio'], 2, '.', ','),
                                number_format((float) $linea['importe'], 2, '.', ','),
                                '',
                                trim(preg_replace('/\s+/u', ' ', (string) ($linea['referencia'] ?? '')) ?? ''),
                                trim(preg_replace('/\s+/u', ' ', (string) ($linea['observacion'] ?? '')) ?? ''),
                            ];
                            ?>
                            <tr data-linea="<?= htmlspecialchars((string) ($linea['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?php
                                $campos = [4 => 'unidad', 5 => 'cantidad', 6 => 'precio', 7 => 'subtotal', 9 => 'referencia', 10 => 'observacion'];
                                $gratis = !empty($linea['gratis']);
                                foreach ($valores as $columna => $valor):
                                    $extra = '';
                                    $contenido = htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
                                    if ($columna === 8) {
                                        $extra = ' data-campo="gratis" data-gratis="' . ($gratis ? '1' : '0') . '"';
                                        $contenido = '<input type="checkbox" tabindex="-1" aria-label="Gratuito"' . ($gratis ? ' checked' : '') . ($cuerpoEditable ? '' : ' disabled') . '>';
                                    } elseif ($columna === 4) {
                                        $extra = ' data-campo="unidad" data-articulo="' . (int) ($linea['articulo'] ?? 0) . '" data-unidad="' . (int) ($linea['unidadId'] ?? 0) . '"';
                                    } elseif ($columna === 9 || $columna === 10) {
                                        $completo = $columna === 9 ? (string) ($linea['referencia'] ?? '') : (string) ($linea['observacion'] ?? '');
                                        $extra = ' data-campo="' . $campos[$columna] . '" data-texto="' . htmlspecialchars($completo, ENT_QUOTES, 'UTF-8') . '"';
                                    } elseif (isset($campos[$columna])) {
                                        $extra = ' data-campo="' . $campos[$columna] . '"';
                                    }
                                ?>
                                    <td class="<?= htmlspecialchars($columnas[$columna]['clase'], ENT_QUOTES, 'UTF-8') ?>" data-fila="<?= (int) $indice ?>" data-col="<?= (int) $columna ?>"<?= $extra ?>><?= $contenido ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div id="cuerpo-aviso" class="text-danger small mt-1" role="status"></div>
            <div class="cuerpo-totales mt-2">
                <div><span>Gravado</span><span id="doc-gravado"><?= htmlspecialchars($cuerpoTotales['gravado'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div><span>IGV</span><span id="doc-igv"><?= htmlspecialchars($cuerpoTotales['igv'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <div><span>Total</span><strong id="doc-total"><?= htmlspecialchars($cuerpoTotales['total'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div><span>Moneda</span><span><?= htmlspecialchars((string) ($cuerpoTotales['moneda'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div><span>Tipo de IGV</span><span><?= htmlspecialchars((string) ($cuerpoTotales['tipoIgv'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></div>
            </div>
        </div>
        <div class="modal fade" id="modal-unidades" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-unidades-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-unidades-titulo">Unidades</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" tabindex="-1" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height: 18rem">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Unidad</th>
                                <th class="text-end">Equivalencia</th>
                                <th class="text-end">Precio</th>
                            </tr>
                        </thead>
                        <tbody id="unidades-cuerpo"></tbody>
                    </table>
                </div>
                <p id="unidades-vacio" class="text-center text-body-secondary py-3 mb-0" hidden>Este articulo no tiene unidades.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" id="unidades-elegir">Elegir</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-texto" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-texto-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-texto-titulo">Texto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" tabindex="-1" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input class="form-control form-control-sm" id="texto-linea" maxlength="120" autocomplete="off">
                <textarea class="form-control form-control-sm" id="texto-varias" rows="6" maxlength="500"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" id="texto-guardar">Guardar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<?php if ($cuerpoEditable): ?>
<div class="modal fade" id="modal-productos" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-productos-titulo">
    <div class="modal-dialog modal-dialog-scrollable modal-productos">
        <div class="modal-content">
            <div class="modal-header py-1">
                <h6 class="modal-title mb-0" id="modal-productos-titulo">Agregar productos</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body py-2">
                <div class="input-group input-group-sm mb-1">
                    <input class="form-control text-uppercase" id="producto-buscar" maxlength="40" placeholder="Codigo o descripcion" autocomplete="off" autocapitalize="characters">
                    <button type="button" class="btn btn-outline-secondary" id="producto-lupa" aria-label="Buscar"><i class="bi bi-search" aria-hidden="true"></i></button>
                </div>
                <div class="table-responsive productos-lista" id="productos-lista" tabindex="0">
                    <table class="table table-sm table-hover lista-compacta mb-0">
                        <thead>
                            <tr>
                                <th style="width: 2rem"></th>
                                <th>Codigo</th>
                                <th>Descripcion</th>
                                <th>Unidad</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Precio</th>
                            </tr>
                        </thead>
                        <tbody id="productos-cuerpo"></tbody>
                    </table>
                </div>
                <p id="productos-vacio" class="text-center text-body-secondary py-3 mb-0" hidden>No hay productos para mostrar.</p>
                <p id="productos-aviso" class="text-danger small mb-0" role="status"></p>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-primary btn-sm" id="productos-agregar">Agregar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<div class="modal fade" id="modal-quitar-linea" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-quitar-linea-titulo">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-2">
                <i class="bi bi-trash text-danger fs-1" aria-hidden="true"></i>
                <h5 class="mt-2 mb-2" id="modal-quitar-linea-titulo">Eliminar</h5>
                <p class="mb-0">¿Desea eliminar esta linea?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="quitar-linea-cancelar" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger btn-sm" id="quitar-linea-aceptar">Eliminar</button>
            </div>
        </div>
    </div>
</div>
<style>
    .cuerpo-marco { max-height: 24rem; overflow: auto; }
    .cuerpo-documento { width: max-content; min-width: 108rem; cursor: cell; outline: none; border-collapse: separate; border-spacing: 0; }
    .cuerpo-documento th,
    .cuerpo-documento td { white-space: nowrap; min-width: 7.5rem; }
    .cuerpo-documento .col-tipo,
    .cuerpo-documento .col-item {
        width: 1%;
        min-width: 0;
        padding-left: 0.15rem;
        padding-right: 0.15rem;
        text-align: center;
    }
    .cuerpo-documento .col-desc { min-width: 36rem; }
    .cuerpo-documento .col-cantidad { min-width: 6rem; }
    .cuerpo-documento .col-junta { min-width: 5.25rem; padding-left: 0.2rem; padding-right: 0.2rem; }
    .cuerpo-documento .col-extra { min-width: 12rem; }
    .cuerpo-documento thead th { position: sticky; top: 0; z-index: 1; background: var(--bs-body-bg); }
    .cuerpo-documento td.cuerpo-cursor {
        outline: 2px solid var(--bs-primary);
        outline-offset: -2px;
        background: color-mix(in srgb, var(--bs-primary) 28%, transparent);
        position: relative;
        z-index: 2;
    }
    .cuerpo-documento td { position: relative; }
    .cuerpo-documento .cuerpo-editor {
        position: absolute;
        left: 0.2rem;
        right: 0.2rem;
        top: 0;
        height: 100%;
        width: auto;
        min-width: 0;
        border: 0;
        margin: 0;
        padding: 0;
        background: transparent;
        color: inherit;
        font: inherit;
        text-align: right;
        outline: none;
    }
    .cuerpo-totales { width: 18rem; margin-left: auto; }
    .cuerpo-totales div { display: flex; justify-content: space-between; gap: 1rem; }
    #modal-unidades tr.activa > td { background: color-mix(in srgb, var(--bs-primary) 16%, transparent); }
    .modal-productos {
        max-width: 72rem;
        width: calc(100% - 1.5rem);
        height: calc(100vh - 1.5rem);
        margin: 0.75rem auto;
    }
    .modal-productos .modal-content { height: 100%; }
    .modal-productos .modal-body {
        display: flex;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }
    .productos-lista { flex: 1 1 auto; max-height: none; min-height: 0; overflow: auto; outline: none; }
    #producto-buscar { text-transform: uppercase; }
    .productos-lista thead th { position: sticky; top: 0; z-index: 1; background: var(--bs-body-bg); }
    #modal-productos tr.activa > td { background: color-mix(in srgb, var(--bs-primary) 16%, transparent); }
</style>
<script>
(function () {
    var tabla = document.getElementById("cuerpo-documento");
    var modalNodo = document.getElementById("modal-unidades");
    var modalTextoNodo = document.getElementById("modal-texto");
    var textoLinea = document.getElementById("texto-linea");
    var textoVarias = document.getElementById("texto-varias");
    var textoGuardar = document.getElementById("texto-guardar");
    var textoTitulo = document.getElementById("modal-texto-titulo");
    var cuerpoUnidades = document.getElementById("unidades-cuerpo");
    var vacioUnidades = document.getElementById("unidades-vacio");
    var elegirUnidad = document.getElementById("unidades-elegir");
    var modalQuitarNodo = document.getElementById("modal-quitar-linea");
    var aviso = document.getElementById("cuerpo-aviso");
    if (!tabla || !modalNodo || !cuerpoUnidades || !modalTextoNodo || !modalQuitarNodo) {
        return;
    }
    var marco = tabla.closest(".cuerpo-marco");
    document.body.appendChild(modalNodo);
    document.body.appendChild(modalTextoNodo);
    document.body.appendChild(modalQuitarNodo);
    var modalProductosNodo = document.getElementById("modal-productos");
    if (modalProductosNodo) {
        document.body.appendChild(modalProductosNodo);
    }
    var modalTexto = null;
    var celdaTexto = null;
    function modalDeTexto() {
        if (!modalTexto && typeof bootstrap !== "undefined") {
            modalTexto = bootstrap.Modal.getOrCreateInstance(modalTextoNodo);
        }
        return modalTexto;
    }
    var modal = null;
    function modalUnidades() {
        if (!modal && typeof bootstrap !== "undefined") {
            modal = bootstrap.Modal.getOrCreateInstance(modalNodo);
        }
        return modal;
    }
    var activa = null;
    var opciones = [];
    var elegida = 0;
    var celdaUnidad = null;
    var modalAbierto = false;

    function marcar(celda) {
        if (activa) {
            activa.classList.remove("cuerpo-cursor");
            activa.removeAttribute("aria-selected");
        }
        activa = celda;
        if (!celda) {
            return;
        }
        celda.classList.add("cuerpo-cursor");
        celda.setAttribute("aria-selected", "true");
        revelar(celda);
    }

    function revelar(celda) {
        if (!marco) {
            return;
        }
        var zona = marco.getBoundingClientRect();
        var caja = celda.getBoundingClientRect();
        if (caja.left < zona.left) {
            marco.scrollLeft -= zona.left - caja.left;
        } else if (caja.right > zona.right) {
            marco.scrollLeft += caja.right - zona.right;
        }
        if (caja.top < zona.top) {
            marco.scrollTop -= zona.top - caja.top;
        } else if (caja.bottom > zona.bottom) {
            marco.scrollTop += caja.bottom - zona.bottom;
        }
    }

    function celdaEn(fila, columna) {
        return tabla.querySelector('tbody td[data-fila="' + fila + '"][data-col="' + columna + '"]');
    }

    function mover(filas, columnas) {
        if (!activa) {
            marcar(tabla.querySelector("tbody td[data-fila]"));
            return;
        }
        var destino = celdaEn(
            parseInt(activa.getAttribute("data-fila"), 10) + filas,
            parseInt(activa.getAttribute("data-col"), 10) + columnas
        );
        if (destino) {
            marcar(destino);
        }
    }

    function cerrarUnidades() {
        modalAbierto = false;
        opciones = [];
        elegida = 0;
        celdaUnidad = null;
        cuerpoUnidades.innerHTML = "";
        if (modal) {
            modal.hide();
        }
    }

    function pintarOpcion() {
        Array.prototype.forEach.call(cuerpoUnidades.querySelectorAll("tr"), function (fila, indice) {
            fila.classList.toggle("activa", indice === elegida);
            if (indice === elegida) {
                fila.scrollIntoView({ block: "nearest" });
            }
        });
    }

    function abrirUnidades(celda) {
        if (celda.getAttribute("data-campo") !== "unidad") {
            return;
        }
        var articulo = celda.getAttribute("data-articulo") || "0";
        if (articulo === "0") {
            aviso.textContent = "Esta linea no tiene un articulo para elegir unidad.";
            return;
        }
        if (!modalUnidades()) {
            aviso.textContent = "No se pudo abrir la lista de unidades.";
            return;
        }
        aviso.textContent = "";
        celdaUnidad = celda;
        var url = "pagina.php?opcion=" + encodeURIComponent(tabla.getAttribute("data-opcion") || "")
            + "&accion=unidades&articulo=" + encodeURIComponent(articulo);
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (celdaUnidad !== celda) {
                    return;
                }
                opciones = datos.unidades || [];
                cuerpoUnidades.innerHTML = "";
                vacioUnidades.hidden = opciones.length > 0;
                elegirUnidad.disabled = opciones.length === 0;
                if (opciones.length === 0) {
                    modalAbierto = true;
                    modalUnidades().show();
                    return;
                }
                var actual = celda.getAttribute("data-unidad") || "";
                elegida = 0;
                opciones.forEach(function (unidad, indice) {
                    var fila = document.createElement("tr");
                    fila.innerHTML = "<td></td><td class=\"text-end\"></td><td class=\"text-end\"></td>";
                    fila.children[0].textContent = unidad.nombre;
                    fila.children[1].textContent = unidad.equivalencia;
                    fila.children[2].textContent = unidad.precio;
                    if (String(unidad.id) === actual) {
                        elegida = indice;
                    }
                    fila.addEventListener("mousedown", function (evento) {
                        evento.preventDefault();
                        elegida = indice;
                        pintarOpcion();
                        aplicarUnidad();
                    });
                    cuerpoUnidades.appendChild(fila);
                });
                pintarOpcion();
                modalAbierto = true;
                modalUnidades().show();
            })
            .catch(function () {
                aviso.textContent = "No se pudieron leer las unidades.";
            });
    }

    function aplicarUnidad() {
        var unidad = opciones[elegida];
        var celda = celdaUnidad;
        if (!unidad || !celda) {
            cerrarUnidades();
            return;
        }
        var cuerpo = new URLSearchParams();
        cuerpo.set("opcion", tabla.getAttribute("data-opcion") || "");
        cuerpo.set("accion", "cambiar-unidad");
        cuerpo.set("csrf", tabla.getAttribute("data-csrf") || "");
        cuerpo.set("id", tabla.getAttribute("data-documento") || "");
        cuerpo.set("linea", (celda.closest("tr") && celda.closest("tr").getAttribute("data-linea")) || "");
        cuerpo.set("unidad", String(unidad.id));
        fetch("pagina.php", {
            method: "POST",
            headers: { Accept: "application/json", "Content-Type": "application/x-www-form-urlencoded" },
            credentials: "same-origin",
            body: cuerpo
        })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (!datos.ok) {
                    aviso.textContent = datos.mensaje || "No se pudo cambiar la unidad.";
                    return;
                }
                celda.textContent = datos.nombre || unidad.nombre;
                celda.setAttribute("data-unidad", String(datos.unidad || unidad.id));
                aviso.textContent = "";
            })
            .catch(function () {
                aviso.textContent = "No se pudo cambiar la unidad.";
            })
            .finally(function () {
                cerrarUnidades();
                tabla.focus();
            });
    }

    tabla.addEventListener("mousedown", function (evento) {
        var celda = evento.target.closest("td[data-fila]");
        if (!celda || !tabla.contains(celda)) {
            return;
        }
        if (celdaUnidad && celda !== celdaUnidad) {
            cerrarUnidades();
        }
        marcar(celda);
        tabla.focus();
    });
    tabla.addEventListener("focus", function () {
        if (!activa) {
            marcar(tabla.querySelector("tbody td[data-fila]"));
        }
    });
    var editor = null;

    function celdaNumero(celda) {
        var campo = celda ? celda.getAttribute("data-campo") : "";
        return campo === "cantidad" || campo === "precio" || campo === "subtotal";
    }

    function empezarEdicion(celda, inicial, seleccionar) {
        if (editor || tabla.getAttribute("data-editable") !== "1" || !celdaNumero(celda)) {
            return;
        }
        var input = document.createElement("input");
        input.type = "text";
        input.className = "cuerpo-editor";
        input.setAttribute("inputmode", "decimal");
        input.dataset.anterior = celda.textContent;
        input.value = inicial;
        celda.textContent = "";
        celda.appendChild(input);
        editor = input;
        input.focus();
        if (seleccionar) {
            input.setSelectionRange(0, input.value.length);
        } else {
            input.setSelectionRange(input.value.length, input.value.length);
        }
        input.addEventListener("keydown", function (evento) {
            evento.stopPropagation();
            if (evento.key === "Enter") {
                evento.preventDefault();
                confirmarEdicion();
            } else if (evento.key === "Escape") {
                evento.preventDefault();
                cancelarEdicion();
            }
        });
        input.addEventListener("input", totalizarDocumento);
        input.addEventListener("blur", confirmarEdicion);
    }

    function cancelarEdicion() {
        if (!editor) {
            return;
        }
        var input = editor;
        var celda = input.parentElement;
        editor = null;
        celda.textContent = input.dataset.anterior || "";
        totalizarDocumento();
        tabla.focus();
    }

    function numeroDeCelda(texto) {
        texto = String(texto || "").replace(/\s+/g, "");
        if (texto === "" || !/^[0-9.,]+$/.test(texto)) {
            return null;
        }
        var coma = texto.lastIndexOf(",");
        var punto = texto.lastIndexOf(".");
        if (coma !== -1 && punto !== -1) {
            texto = coma > punto
                ? texto.replace(/\./g, "").replace(",", ".")
                : texto.replace(/,/g, "");
        } else if (coma !== -1) {
            texto = texto.replace(",", ".");
        }
        var numero = Number(texto);
        if (!isFinite(numero) || numero < 0 || numero > 999999999) {
            return null;
        }
        return numero;
    }

    function ponerNumero(celda, numero, decimales) {
        if (!celda) {
            return;
        }
        celda.textContent = textoNumero(numero, decimales);
        celda.setAttribute("data-numero", String(numero));
    }

    function leerNumero(celda) {
        if (!celda) {
            return null;
        }
        var guardado = celda.getAttribute("data-numero");
        if (guardado !== null && guardado !== "" && isFinite(Number(guardado))) {
            return Number(guardado);
        }
        return numeroDeCelda(celda.textContent || "");
    }

    function redondear(numero, decimales) {
        var factor = Math.pow(10, decimales);
        var ajustado = numero * factor;
        return (ajustado >= 0 ? Math.round(ajustado) : -Math.round(Math.abs(ajustado))) / factor;
    }

    function numeroEscrito(celda) {
        if (editor && editor.parentElement === celda && editor.dataset.listo !== "1") {
            return numeroDeCelda(editor.value);
        }
        return leerNumero(celda);
    }

    function importeDeFila(fila) {
        var gratis = fila.querySelector('[data-campo="gratis"]');
        if (gratis && gratis.getAttribute("data-gratis") === "1") {
            return 0;
        }
        var cantidadCelda = fila.querySelector('[data-campo="cantidad"]');
        var precioCelda = fila.querySelector('[data-campo="precio"]');
        var subtotalCelda = fila.querySelector('[data-campo="subtotal"]');
        var editando = editor && editor.dataset.listo !== "1" ? editor.parentElement : null;
        var campo = editando && editando.closest("tr") === fila ? editando.getAttribute("data-campo") : "";
        if (campo === "cantidad" || campo === "precio") {
            var cantidad = numeroEscrito(cantidadCelda);
            var precio = numeroEscrito(precioCelda);
            if (cantidad === null || precio === null) {
                return 0;
            }
            return redondear(cantidad * precio, 2);
        }
        if (campo === "subtotal") {
            var escrito = numeroEscrito(subtotalCelda);
            return escrito === null ? 0 : redondear(escrito, 2);
        }
        var importe = leerNumero(subtotalCelda);
        return importe === null ? 0 : redondear(importe, 2);
    }

    function totalizarDocumento() {
        var tasa = Number(tabla.getAttribute("data-tasa") || "18");
        if (!isFinite(tasa) || tasa < 0) {
            tasa = 18;
        }
        var factor = tasa > 0 ? tasa / 100 : 0;
        var gravado = 0;
        var igv = 0;
        var total = 0;
        Array.prototype.forEach.call(tabla.querySelectorAll("tbody tr"), function (fila) {
            var importe = importeDeFila(fila);
            if (importe === 0) {
                return;
            }
            var base = factor > 0 ? redondear(importe / (1 + factor), 6) : importe;
            var impuesto = redondear(importe - base, 6);
            gravado = redondear(gravado + base, 3);
            igv = redondear(igv + impuesto, 3);
            total = redondear(total + importe, 3);
        });
        var gravadoNodo = document.getElementById("doc-gravado");
        var igvNodo = document.getElementById("doc-igv");
        var totalNodo = document.getElementById("doc-total");
        if (gravadoNodo) {
            gravadoNodo.textContent = textoNumero(gravado, 2);
        }
        if (igvNodo) {
            igvNodo.textContent = textoNumero(igv, 2);
        }
        if (totalNodo) {
            totalNodo.textContent = textoNumero(total, 2);
        }
    }

    function confirmarEdicion() {
        if (!editor || editor.dataset.listo === "1") {
            return;
        }
        editor.dataset.listo = "1";
        var input = editor;
        var celda = input.parentElement;
        var anterior = input.dataset.anterior || "";
        var valor = input.value;
        var fila = celda.closest("tr");
        editor = null;
        input.remove();
        var numero = numeroDeCelda(valor);
        if (numero === null || !fila) {
            celda.textContent = anterior;
            aviso.textContent = "El valor no es valido.";
            totalizarDocumento();
            tabla.focus();
            return;
        }
        var campo = celda.getAttribute("data-campo");
        var cantidadCelda = fila.querySelector('[data-campo="cantidad"]');
        var precioCelda = fila.querySelector('[data-campo="precio"]');
        var subtotalCelda = fila.querySelector('[data-campo="subtotal"]');
        var cantidad = leerNumero(cantidadCelda);
        var precio = leerNumero(precioCelda);
        if (campo === "cantidad") {
            ponerNumero(cantidadCelda, numero, 3);
            if (precio !== null) {
                ponerNumero(subtotalCelda, Math.round(numero * precio * 100) / 100, 2);
            }
        } else if (campo === "precio") {
            ponerNumero(precioCelda, numero, 2);
            if (cantidad !== null) {
                ponerNumero(subtotalCelda, Math.round(cantidad * numero * 100) / 100, 2);
            }
        } else {
            var importe = Math.round(numero * 100) / 100;
            ponerNumero(subtotalCelda, importe, 2);
            if (cantidad !== null && cantidad > 0) {
                ponerNumero(precioCelda, importe / cantidad, 2);
            }
        }
        aviso.textContent = "";
        totalizarDocumento();
        tabla.focus();
    }

    function abrirTexto(celda) {
        var campo = celda.getAttribute("data-campo");
        if ((campo !== "referencia" && campo !== "observacion") || !textoLinea || !textoVarias || !modalDeTexto()) {
            aviso.textContent = "No se pudo abrir el texto.";
            return;
        }
        celdaTexto = celda;
        var editable = tabla.getAttribute("data-editable") === "1";
        var varias = campo === "observacion";
        textoTitulo.textContent = varias ? "Observacion" : "Referencia";
        textoLinea.hidden = varias;
        textoVarias.hidden = !varias;
        textoLinea.value = varias ? "" : (celda.getAttribute("data-texto") || "");
        textoVarias.value = varias ? (celda.getAttribute("data-texto") || "") : "";
        textoLinea.readOnly = !editable;
        textoVarias.readOnly = !editable;
        textoGuardar.hidden = !editable;
        textoGuardar.disabled = !editable;
        aviso.textContent = "";
        modalAbierto = true;
        modalDeTexto().show();
    }

    function textoVisible(valor) {
        return valor.replace(/\s+/g, " ").trim();
    }

    function guardarTexto() {
        if (!celdaTexto || tabla.getAttribute("data-editable") !== "1") {
            return;
        }
        var campo = celdaTexto.getAttribute("data-campo");
        var valor = campo === "observacion" ? textoVarias.value : textoLinea.value;
        valor = valor.replace(/\r\n/g, "\n").replace(/\r/g, "\n");
        if (campo === "referencia") {
            valor = textoVisible(valor).slice(0, 120);
        } else {
            valor = valor.slice(0, 500);
        }
        celdaTexto.setAttribute("data-texto", valor);
        celdaTexto.textContent = textoVisible(valor);
        aviso.textContent = "";
        if (modalTexto) {
            modalTexto.hide();
        }
    }

    function mostrarVacio() {
        var vacio = document.getElementById("cuerpo-vacio");
        if (vacio) {
            vacio.hidden = tabla.querySelector("tbody tr") !== null;
        }
    }

    function numerarFilas() {
        Array.prototype.forEach.call(tabla.querySelectorAll("tbody tr"), function (fila, indice) {
            Array.prototype.forEach.call(fila.children, function (celda, columna) {
                celda.setAttribute("data-fila", String(indice));
                celda.setAttribute("data-col", String(columna));
                if (columna === 1) {
                    celda.textContent = String(indice + 1);
                }
            });
        });
    }

    function lineaEnBlanco(fila) {
        var celdas = fila.children;
        var columnas = [0, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        for (var indice = 0; indice < columnas.length; indice++) {
            var celda = celdas[columnas[indice]];
            if (!celda) {
                continue;
            }
            var texto = celda.getAttribute("data-texto");
            var valor = texto !== null ? texto : (celda.textContent || "");
            if (valor.replace(/\s+/g, "") !== "") {
                return false;
            }
        }
        return true;
    }

    function crearFila() {
        var cuerpo = tabla.querySelector("tbody");
        var maximo = 0;
        Array.prototype.forEach.call(cuerpo.querySelectorAll("tr"), function (fila) {
            var item = parseInt((fila.children[1] && fila.children[1].textContent) || "0", 10);
            if (item > maximo) {
                maximo = item;
            }
        });
        var fila = document.createElement("tr");
        fila.setAttribute("data-linea", "");
        var clases = ["col-tipo", "col-item", "", "col-desc", "col-junta", "col-cantidad text-end", "col-junta text-end", "text-end", "col-tipo", "col-extra", "col-extra"];
        var indice = cuerpo.querySelectorAll("tr").length;
        clases.forEach(function (clase, columna) {
            var celda = document.createElement("td");
            if (clase !== "") {
                celda.className = clase;
            }
            celda.setAttribute("data-fila", String(indice));
            celda.setAttribute("data-col", String(columna));
            if (columna === 1) {
                celda.textContent = String(maximo + 1);
            } else if (columna === 4) {
                celda.setAttribute("data-campo", "unidad");
                celda.setAttribute("data-articulo", "0");
                celda.setAttribute("data-unidad", "0");
            } else if (columna === 5) {
                celda.setAttribute("data-campo", "cantidad");
            } else if (columna === 6) {
                celda.setAttribute("data-campo", "precio");
            } else if (columna === 7) {
                celda.setAttribute("data-campo", "subtotal");
            } else if (columna === 8) {
                celda.setAttribute("data-campo", "gratis");
                celda.setAttribute("data-gratis", "0");
                var caja = document.createElement("input");
                caja.type = "checkbox";
                caja.tabIndex = -1;
                caja.setAttribute("aria-label", "Gratuito");
                celda.appendChild(caja);
            } else if (columna === 9 || columna === 10) {
                celda.setAttribute("data-campo", columna === 9 ? "referencia" : "observacion");
                celda.setAttribute("data-texto", "");
            }
            fila.appendChild(celda);
        });
        cuerpo.appendChild(fila);
        mostrarVacio();
        return fila;
    }

    function agregarLinea() {
        if (tabla.getAttribute("data-editable") !== "1") {
            return;
        }
        var cuerpo = tabla.querySelector("tbody");
        var blanca = null;
        Array.prototype.forEach.call(cuerpo.querySelectorAll("tr"), function (fila) {
            if (!blanca && lineaEnBlanco(fila)) {
                blanca = fila;
            }
        });
        if (blanca) {
            aviso.textContent = "Ya hay una linea en blanco. Completala antes de agregar otra.";
            marcar(blanca.children[0]);
            tabla.focus();
            return;
        }
        aviso.textContent = "";
        var fila = crearFila();
        numerarFilas();
        marcar(fila.children[0]);
        tabla.focus();
    }

    var modalQuitar = null;
    var quitarConfirmado = false;

    function pedirEliminar() {
        if (tabla.getAttribute("data-editable") !== "1" || !activa) {
            aviso.textContent = "Selecciona una linea para eliminarla.";
            return;
        }
        var fila = activa.closest("tr");
        if (!fila || !tabla.contains(fila)) {
            return;
        }
        if (!modalQuitar && typeof bootstrap !== "undefined") {
            modalQuitar = bootstrap.Modal.getOrCreateInstance(modalQuitarNodo, { focus: false });
        }
        if (!modalQuitar) {
            aviso.textContent = "No se pudo pedir la confirmacion.";
            return;
        }
        aviso.textContent = "";
        quitarConfirmado = false;
        modalAbierto = true;
        modalQuitar.show();
    }

    function eliminarLinea() {
        if (tabla.getAttribute("data-editable") !== "1" || !activa) {
            return;
        }
        var fila = activa.closest("tr");
        if (!fila || !tabla.contains(fila)) {
            return;
        }
        var indice = parseInt(activa.getAttribute("data-fila"), 10);
        var columna = parseInt(activa.getAttribute("data-col"), 10);
        fila.remove();
        numerarFilas();
        mostrarVacio();
        totalizarDocumento();
        marcar(celdaEn(indice, columna) || celdaEn(indice - 1, columna));
    }

    function volverAlCuerpo() {
        if (!activa || !tabla.contains(activa)) {
            marcar(tabla.querySelector("tbody td[data-fila]"));
        }
        function enfocar() {
            tabla.focus({ preventScroll: true });
        }
        enfocar();
        setTimeout(enfocar, 0);
        setTimeout(enfocar, 50);
    }

    function alternarGratis(celda) {
        if (!celda || tabla.getAttribute("data-editable") !== "1") {
            return;
        }
        var caja = celda.querySelector("input[type='checkbox']");
        if (!caja) {
            return;
        }
        caja.checked = !caja.checked;
        celda.setAttribute("data-gratis", caja.checked ? "1" : "0");
        totalizarDocumento();
    }

    tabla.addEventListener("change", function (evento) {
        var caja = evento.target;
        if (!caja || caja.type !== "checkbox" || !tabla.contains(caja)) {
            return;
        }
        var celda = caja.closest("td");
        if (!celda) {
            return;
        }
        if (tabla.getAttribute("data-editable") !== "1") {
            caja.checked = celda.getAttribute("data-gratis") === "1";
            return;
        }
        celda.setAttribute("data-gratis", caja.checked ? "1" : "0");
        totalizarDocumento();
        tabla.focus();
    });

    tabla.addEventListener("keydown", function (evento) {
        if (evento.altKey || evento.ctrlKey || evento.metaKey || editor) {
            return;
        }
        if (modalAbierto) {
            return;
        }
        if (/^[0-9]$/.test(evento.key) || evento.key === "." || evento.key === ",") {
            if (activa && celdaNumero(activa)) {
                evento.preventDefault();
                evento.stopPropagation();
                empezarEdicion(activa, evento.key);
            }
            return;
        }
        if (evento.key === " " || evento.key === "Spacebar") {
            if (activa && activa.getAttribute("data-campo") === "gratis") {
                evento.preventDefault();
                evento.stopPropagation();
                alternarGratis(activa);
            }
            return;
        }
        if (evento.key === "Enter") {
            if (!activa) {
                return;
            }
            var campoActivo = activa.getAttribute("data-campo");
            if (campoActivo === "gratis") {
                evento.preventDefault();
                evento.stopPropagation();
                alternarGratis(activa);
                return;
            }
            if (celdaNumero(activa)) {
                evento.preventDefault();
                evento.stopPropagation();
                empezarEdicion(activa, (activa.textContent || "").trim(), true);
                return;
            }
            if (campoActivo === "unidad") {
                evento.preventDefault();
                evento.stopPropagation();
                abrirUnidades(activa);
            } else if (campoActivo === "referencia" || campoActivo === "observacion") {
                evento.preventDefault();
                evento.stopPropagation();
                abrirTexto(activa);
            }
            return;
        }
        var paso = {
            ArrowUp: [-1, 0],
            ArrowDown: [1, 0],
            ArrowLeft: [0, -1],
            ArrowRight: [0, 1]
        }[evento.key];
        if (!paso) {
            return;
        }
        evento.preventDefault();
        evento.stopPropagation();
        mover(paso[0], paso[1]);
    });
    modalNodo.addEventListener("shown.bs.modal", function () {
        modalNodo.focus();
        pintarOpcion();
    });
    modalNodo.addEventListener("hidden.bs.modal", function () {
        modalAbierto = false;
        tabla.focus();
    });
    modalNodo.addEventListener("keydown", function (evento) {
        if (!modalAbierto || evento.altKey || evento.ctrlKey || evento.metaKey) {
            return;
        }
        if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
            evento.preventDefault();
            evento.stopPropagation();
            if (opciones.length === 0) {
                return;
            }
            elegida = evento.key === "ArrowDown"
                ? Math.min(opciones.length - 1, elegida + 1)
                : Math.max(0, elegida - 1);
            pintarOpcion();
            return;
        }
        if (evento.key === "Enter" && !evento.target.closest(".modal-footer")) {
            evento.preventDefault();
            evento.stopPropagation();
            aplicarUnidad();
        }
    });
    elegirUnidad.addEventListener("click", aplicarUnidad);
    modalTextoNodo.addEventListener("shown.bs.modal", function () {
        var control = textoVarias.hidden ? textoLinea : textoVarias;
        function enfocar() {
            control.focus();
            if (control === textoLinea) {
                control.select();
            }
        }
        enfocar();
        setTimeout(enfocar, 0);
    });
    modalTextoNodo.addEventListener("hidden.bs.modal", function () {
        modalAbierto = false;
        celdaTexto = null;
        tabla.focus();
    });
    modalTextoNodo.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter" || evento.target !== textoLinea || textoLinea.hidden) {
            return;
        }
        evento.preventDefault();
        evento.stopPropagation();
        guardarTexto();
    });
    textoGuardar.addEventListener("click", guardarTexto);
    var botonAgregar = document.getElementById("detalle-agregar");
    var botonEliminar = document.getElementById("detalle-eliminar");
    var catalogo = [];
    var cantidadAlVolver = null;
    var productoActivo = -1;
    var modalProductos = null;
    function cuadroProductos() {
        if (!modalProductos && modalProductosNodo && typeof bootstrap !== "undefined") {
            modalProductos = bootstrap.Modal.getOrCreateInstance(modalProductosNodo);
        }
        return modalProductos;
    }
    function textoNumero(valor, decimales) {
        var numero = Number(valor);
        if (!isFinite(numero)) {
            numero = 0;
        }
        var negativo = numero < 0;
        var partes = Math.abs(numero).toFixed(decimales).split(".");
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return (negativo ? "-" : "") + partes.join(".");
    }
    function escribirProducto(fila, producto) {
        var celdas = fila.children;
        celdas[0].textContent = producto.tipo || "";
        celdas[2].textContent = producto.codigo || "";
        celdas[3].textContent = producto.descripcion || "";
        celdas[4].textContent = producto.unidad || "";
        celdas[4].setAttribute("data-articulo", String(producto.id || 0));
        celdas[4].setAttribute("data-unidad", String(producto.unidadId || 0));
        ponerNumero(celdas[5], 1, 3);
        ponerNumero(celdas[6], Number(producto.precio) || 0, 2);
        ponerNumero(celdas[7], Number(producto.precio) || 0, 2);
    }
    function agregarProductos(lista) {
        var cuerpo = tabla.querySelector("tbody");
        var blanca = null;
        Array.prototype.forEach.call(cuerpo.querySelectorAll("tr"), function (fila) {
            if (!blanca && lineaEnBlanco(fila)) {
                blanca = fila;
            }
        });
        var primera = null;
        lista.forEach(function (producto) {
            var fila = blanca && lineaEnBlanco(blanca) ? blanca : crearFila();
            blanca = null;
            escribirProducto(fila, producto);
            if (!primera) {
                primera = fila;
            }
        });
        numerarFilas();
        mostrarVacio();
        totalizarDocumento();
        aviso.textContent = "";
        var celdaCantidad = primera ? primera.children[5] : null;
        if (celdaCantidad) {
            cantidadAlVolver = celdaCantidad;
            marcar(celdaCantidad);
        }
    }
    function pintarProductos(lista, mensaje) {
        var cuerpo = document.getElementById("productos-cuerpo");
        var vacio = document.getElementById("productos-vacio");
        catalogo = lista;
        if (!cuerpo || !vacio) {
            return;
        }
        cuerpo.innerHTML = "";
        vacio.hidden = lista.length > 0;
        vacio.textContent = mensaje || "No hay productos para mostrar.";
        lista.forEach(function (producto, indice) {
            var fila = document.createElement("tr");
            fila.innerHTML = "<td></td><td></td><td></td><td></td><td class=\"text-end\"></td><td class=\"text-end\"></td>";
            var caja = document.createElement("input");
            caja.type = "checkbox";
            caja.className = "form-check-input";
            caja.setAttribute("aria-label", "Seleccionar");
            fila.children[0].appendChild(caja);
            fila.children[1].textContent = producto.codigo;
            fila.children[2].textContent = producto.descripcion;
            fila.children[3].textContent = producto.unidad;
            fila.children[4].textContent = textoNumero(producto.stock, 3);
            fila.children[5].textContent = textoNumero(producto.precio, 2);
            fila.addEventListener("click", function (evento) {
                productoActivo = indice;
                pintarProductoActivo();
                if (evento.target !== caja) {
                    caja.checked = !caja.checked;
                }
            });
            fila.addEventListener("dblclick", function () {
                caja.checked = true;
                agregarMarcados();
            });
            caja.dataset.indice = String(indice);
            cuerpo.appendChild(fila);
        });
        productoActivo = lista.length > 0 ? 0 : -1;
        pintarProductoActivo();
    }
    function pintarProductoActivo() {
        var cuerpo = document.getElementById("productos-cuerpo");
        if (!cuerpo) {
            return;
        }
        Array.prototype.forEach.call(cuerpo.querySelectorAll("tr"), function (fila, indice) {
            fila.classList.toggle("activa", indice === productoActivo);
            if (indice === productoActivo) {
                fila.scrollIntoView({ block: "nearest" });
            }
        });
    }
    function moverProducto(delta) {
        var cuerpo = document.getElementById("productos-cuerpo");
        var total = cuerpo ? cuerpo.querySelectorAll("tr").length : 0;
        if (total === 0) {
            return;
        }
        if (productoActivo < 0) {
            productoActivo = 0;
        } else {
            productoActivo = Math.max(0, Math.min(total - 1, productoActivo + delta));
        }
        pintarProductoActivo();
    }
    function marcarProductoActivo() {
        var cuerpo = document.getElementById("productos-cuerpo");
        if (!cuerpo || productoActivo < 0) {
            return;
        }
        var fila = cuerpo.querySelectorAll("tr")[productoActivo];
        var caja = fila ? fila.querySelector("input[type=checkbox]") : null;
        if (!caja) {
            return;
        }
        caja.checked = !caja.checked;
        var avisoProductos = document.getElementById("productos-aviso");
        if (avisoProductos) {
            avisoProductos.textContent = "";
        }
    }
    function enfocarGrilla() {
        var lista = document.getElementById("productos-lista");
        if (!lista) {
            return;
        }
        function enfocar() {
            if (!lista.hidden) {
                lista.focus();
            }
        }
        enfocar();
        setTimeout(enfocar, 0);
    }
    function buscarProductos(llevarFoco) {
        var campo = document.getElementById("producto-buscar");
        var avisoProductos = document.getElementById("productos-aviso");
        if (avisoProductos) {
            avisoProductos.textContent = "";
        }
        var url = "pagina.php?opcion=" + encodeURIComponent(tabla.getAttribute("data-opcion") || "")
            + "&accion=buscar-productos&q=" + encodeURIComponent(campo ? campo.value : "");
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (!datos.ok) {
                    pintarProductos([], datos.mensaje || "No se pudo buscar los productos.");
                    return;
                }
                var lista = datos.productos || [];
                pintarProductos(lista, lista.length === 0 ? "No hay productos para mostrar." : "");
                if (llevarFoco && lista.length > 0) {
                    enfocarGrilla();
                }
            })
            .catch(function () {
                pintarProductos([], "No se pudo leer la busqueda de productos.");
            });
    }
    function agregarMarcados() {
        var elegidos = [];
        var cuerpo = document.getElementById("productos-cuerpo");
        if (cuerpo) {
            Array.prototype.forEach.call(cuerpo.querySelectorAll("input[type=checkbox]"), function (caja) {
                if (caja.checked) {
                    var producto = catalogo[parseInt(caja.dataset.indice || "-1", 10)];
                    if (producto) {
                        elegidos.push(producto);
                    }
                }
            });
        }
        if (elegidos.length === 0 && productoActivo >= 0 && catalogo[productoActivo]) {
            elegidos.push(catalogo[productoActivo]);
        }
        var avisoProductos = document.getElementById("productos-aviso");
        if (elegidos.length === 0) {
            if (avisoProductos) {
                avisoProductos.textContent = "Marca al menos un producto.";
            }
            return;
        }
        if (avisoProductos) {
            avisoProductos.textContent = "";
        }
        aviso.textContent = "";
        agregarProductos(elegidos);
        if (modalProductos) {
            modalProductos.hide();
        }
    }
    function abrirProductos() {
        if (tabla.getAttribute("data-editable") !== "1" || !cuadroProductos()) {
            agregarLinea();
            return;
        }
        aviso.textContent = "";
        var campo = document.getElementById("producto-buscar");
        var avisoProductos = document.getElementById("productos-aviso");
        var vacio = document.getElementById("productos-vacio");
        if (campo) {
            campo.value = "";
        }
        if (avisoProductos) {
            avisoProductos.textContent = "";
        }
        pintarProductos([], "");
        if (vacio) {
            vacio.hidden = true;
        }
        modalAbierto = true;
        cuadroProductos().show();
    }
    if (botonAgregar) {
        botonAgregar.addEventListener("click", abrirProductos);
    }
    if (modalProductosNodo) {
        var campoBuscar = document.getElementById("producto-buscar");
        var lupa = document.getElementById("producto-lupa");
        var aceptarProductos = document.getElementById("productos-agregar");
        modalProductosNodo.addEventListener("shown.bs.modal", function () {
            modalAbierto = true;
            if (!campoBuscar) {
                return;
            }
            function enfocar() {
                campoBuscar.focus();
                campoBuscar.select();
            }
            enfocar();
            setTimeout(enfocar, 0);
        });
        modalProductosNodo.addEventListener("hidden.bs.modal", function () {
            modalAbierto = false;
            var celda = cantidadAlVolver && tabla.contains(cantidadAlVolver) ? cantidadAlVolver : null;
            cantidadAlVolver = null;
            if (!celda) {
                tabla.focus();
                return;
            }
            marcar(celda);
            function editar() {
                if (document.querySelector(".modal.show") || editor) {
                    return;
                }
                empezarEdicion(celda, (celda.textContent || "").trim(), true);
            }
            setTimeout(editar, 0);
            setTimeout(editar, 60);
        });
        if (campoBuscar) {
            campoBuscar.addEventListener("input", function () {
                var inicio = campoBuscar.selectionStart;
                var fin = campoBuscar.selectionEnd;
                var mayusculas = campoBuscar.value.toUpperCase();
                if (mayusculas === campoBuscar.value) {
                    return;
                }
                campoBuscar.value = mayusculas;
                if (inicio !== null && fin !== null) {
                    campoBuscar.setSelectionRange(inicio, fin);
                }
            });
            campoBuscar.addEventListener("keydown", function (evento) {
                if (evento.key !== "Enter") {
                    return;
                }
                evento.preventDefault();
                evento.stopPropagation();
                buscarProductos(true);
            });
        }
        modalProductosNodo.addEventListener("keydown", function (evento) {
            var lista = document.getElementById("productos-lista");
            var enBusqueda = evento.target === campoBuscar;
            if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
                evento.preventDefault();
                evento.stopPropagation();
                if (enBusqueda && evento.key === "ArrowUp") {
                    return;
                }
                if (enBusqueda && evento.key === "ArrowDown") {
                    if (productoActivo < 0) {
                        moverProducto(1);
                    } else {
                        pintarProductoActivo();
                    }
                    if (lista) {
                        lista.focus();
                    }
                    return;
                }
                if (evento.key === "ArrowUp" && productoActivo <= 0) {
                    if (campoBuscar) {
                        campoBuscar.focus();
                    }
                    return;
                }
                moverProducto(evento.key === "ArrowDown" ? 1 : -1);
                return;
            }
            if (evento.key === "Enter" && !enBusqueda && !(evento.target && evento.target.tagName === "BUTTON")) {
                evento.preventDefault();
                evento.stopPropagation();
                agregarMarcados();
                return;
            }
            var marcar = evento.key === " " || evento.key === "Spacebar";
            if (!marcar || enBusqueda || (evento.target && evento.target.tagName === "BUTTON")) {
                return;
            }
            evento.preventDefault();
            evento.stopPropagation();
            marcarProductoActivo();
        });
        if (lupa) {
            lupa.addEventListener("click", function () {
                buscarProductos(true);
            });
        }
        if (aceptarProductos) {
            aceptarProductos.addEventListener("click", agregarMarcados);
        }
    }
    if (botonEliminar) {
        botonEliminar.addEventListener("click", pedirEliminar);
    }
    var cancelarQuitar = document.getElementById("quitar-linea-cancelar");
    var aceptarQuitar = document.getElementById("quitar-linea-aceptar");
    if (aceptarQuitar) {
        aceptarQuitar.addEventListener("click", function () {
            quitarConfirmado = true;
            if (modalQuitar) {
                modalQuitar.hide();
            }
        });
    }
    modalQuitarNodo.addEventListener("shown.bs.modal", function () {
        function enfocar() {
            if (cancelarQuitar) {
                cancelarQuitar.focus();
            }
        }
        enfocar();
        setTimeout(enfocar, 0);
    });
    modalQuitarNodo.addEventListener("hidden.bs.modal", function () {
        modalAbierto = false;
        if (quitarConfirmado) {
            quitarConfirmado = false;
            eliminarLinea();
        }
        volverAlCuerpo();
    });
    if (tabla.getAttribute("data-editable") === "1") {
        totalizarDocumento();
    }
    if (tabla.getAttribute("data-editable") === "1" && !tabla.querySelector("tbody tr")) {
        agregarLinea();
    } else {
        marcar(tabla.querySelector("tbody td[data-fila]"));
        tabla.focus({ preventScroll: true });
    }
})();
</script>
