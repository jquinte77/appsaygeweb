<?php
$filtros = $listadoReportes['filtros'];
$hayFiltros = implode('', $filtros) !== '';
$titulos = [
    'idopcion' => 'Opcion',
    'nombre' => 'Nombre',
    'descripcion' => 'Descripcion',
    'procedimiento' => 'Procedimiento',
];
?>
<style>
    .lista-reportes tbody tr.reporte-subtitulo > td {
        background-color: #d6e6f5;
        box-shadow: inset 0 0 0 9999px #d6e6f5;
        font-weight: 600;
    }
    .lista-reportes.table-hover tbody tr.reporte-subtitulo:hover > td {
        background-color: #c5daf0;
        box-shadow: inset 0 0 0 9999px #c5daf0;
    }
    [data-bs-theme="dark"] .lista-reportes tbody tr.reporte-subtitulo > td {
        background-color: #1e3a5f;
        box-shadow: inset 0 0 0 9999px #1e3a5f;
        color: #dbeafe;
    }
    .lista-reportes tbody tr.reporte-activo > td {
        background-color: #fff3cd;
        box-shadow: inset 0 0 0 9999px #fff3cd;
    }
    .lista-reportes tbody tr { cursor: pointer; }
    @media (max-width: 991.98px) {
        .lista-reportes th:nth-child(n + 3),
        .lista-reportes td:nth-child(n + 3) { display: none; }
        .lista-reportes tbody td { padding-top: 0.7rem; padding-bottom: 0.7rem; }
    }
    [data-bs-theme="dark"] .lista-reportes tbody tr.reporte-activo > td,
    [data-bs-theme="dark"] .lista-reportes tbody tr.reporte-subtitulo.reporte-activo > td {
        background-color: #5c4a1f;
        box-shadow: inset 0 0 0 9999px #5c4a1f;
        color: #fff8e1;
    }
</style>
<div class="container-fluid">
    <?php if ($avisoReporte !== ''): ?>
        <div class="alert alert-danger py-2 mb-2" role="status">
            <?= htmlspecialchars($avisoReporte, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form id="filtros-reportes" method="get" action="pagina.php">
        <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
    </form>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                <?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                <span class="badge text-bg-secondary"><?= (int) $listadoReportes['total'] ?> registros</span>
            </h3>
            <?php if ($hayFiltros): ?>
                <div class="card-tools">
                    <a class="btn btn-outline-secondary btn-sm" href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Limpiar</a>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-hover lista-compacta lista-reportes mb-0">
                <thead>
                    <tr>
                        <?php foreach ($titulos as $clave => $titulo): ?>
                            <th>
                                <label class="form-label mb-1" for="filtro-<?= $clave ?>"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></label>
                                <input class="form-control form-control-sm" id="filtro-<?= $clave ?>" name="<?= $clave ?>" form="filtros-reportes" maxlength="80" value="<?= htmlspecialchars($filtros[$clave], ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.requestSubmit()">
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($listadoReportes['filas'] === []): ?>
                        <tr><td colspan="4" class="text-center text-body-secondary py-4"><?= $hayFiltros ? 'Ningun reporte coincide con la busqueda.' : 'No hay reportes para mostrar.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($listadoReportes['filas'] as $fila): ?>
                        <tr class="<?= strlen($fila['idopcion']) === 4 ? 'reporte-subtitulo' : '' ?>" data-id="<?= (int) $fila['id'] ?>" data-largo="<?= strlen($fila['idopcion']) ?>" data-opcion="<?= htmlspecialchars($fila['idopcion'], ENT_QUOTES, 'UTF-8') ?>" data-nombre="<?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?>" data-descripcion="<?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?>" data-procedimiento="<?= htmlspecialchars($fila['procedimiento'], ENT_QUOTES, 'UTF-8') ?>">
                            <td><?= htmlspecialchars($fila['idopcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['descripcion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($fila['procedimiento'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="reporte-modal" tabindex="-1" aria-labelledby="reporte-modal-titulo" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reporte-modal-titulo"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" tabindex="-1"></button>
            </div>
            <div class="modal-body" id="reporte-modal-cuerpo"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm d-none d-sm-inline-block" id="reporte-ejecutar" hidden>Ejecutar<kbd>F2</kbd></button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var cuerpo = document.querySelector(".lista-reportes tbody");
    if (!cuerpo) {
        return;
    }
    function filas() {
        return Array.prototype.filter.call(cuerpo.querySelectorAll("tr"), function (fila) {
            return fila.cells.length > 1;
        });
    }
    function marcar(indice, bloque) {
        var lista = filas();
        if (lista.length === 0) {
            return;
        }
        if (indice < 0) {
            indice = 0;
        }
        if (indice >= lista.length) {
            indice = lista.length - 1;
        }
        lista.forEach(function (fila) {
            fila.classList.remove("reporte-activo");
        });
        lista[indice].classList.add("reporte-activo");
        mostrarFila(lista[indice], bloque || "nearest");
    }
    function mostrarFila(fila, bloque) {
        var caja = document.querySelector(".app-main");
        if (!caja) {
            fila.scrollIntoView({ block: bloque });
            return;
        }
        var filaRect = fila.getBoundingClientRect();
        var cajaRect = caja.getBoundingClientRect();
        if (bloque === "center") {
            caja.scrollTop += filaRect.top - cajaRect.top - ((caja.clientHeight - filaRect.height) / 2);
            return;
        }
        if (filaRect.top < cajaRect.top) {
            caja.scrollTop += filaRect.top - cajaRect.top;
        } else if (filaRect.bottom > cajaRect.bottom) {
            caja.scrollTop += filaRect.bottom - cajaRect.bottom;
        }
    }
    function ubicarActivo() {
        var params = new URLSearchParams(window.location.search);
        var codigo = params.get("activo");
        if (!codigo) {
            return;
        }
        var lista = filas();
        for (var indice = 0; indice < lista.length; indice++) {
            if (lista[indice].getAttribute("data-opcion") === codigo) {
                marcar(indice, "center");
                return;
            }
        }
    }
    function texto(valor) {
        return valor && valor.trim() !== "" ? valor : "—";
    }
    function abrir(fila) {
        var cuadro = document.getElementById("reporte-modal");
        var titulo = document.getElementById("reporte-modal-titulo");
        var cuerpoModal = document.getElementById("reporte-modal-cuerpo");
        if (!cuadro || !titulo || !cuerpoModal || !window.bootstrap) {
            return;
        }
        cuerpoModal.replaceChildren();
        var ejecutar = document.getElementById("reporte-ejecutar");
        if (ejecutar) {
            ejecutar.hidden = true;
        }
        if (fila.getAttribute("data-largo") === "4") {
            titulo.textContent = "Subtitulo";
            var aviso = document.createElement("p");
            aviso.className = "mb-0";
            aviso.textContent = "«" + texto(fila.getAttribute("data-nombre")) + "» es un subtitulo. Entra en un reporte para abrirlo.";
            cuerpoModal.appendChild(aviso);
        } else if (fila.getAttribute("data-largo") === "6") {
            titulo.textContent = texto(fila.getAttribute("data-nombre"));
            var espera = document.createElement("p");
            espera.className = "mb-0";
            espera.textContent = "Cargando parametros...";
            cuerpoModal.appendChild(espera);
            bootstrap.Modal.getOrCreateInstance(cuadro).show();
            cargarParametros(fila, cuerpoModal);
            return;
        } else {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(cuadro).show();
    }
    var solicitud = 0;
    function cargarParametros(fila, cuerpoModal) {
        var ticket = ++solicitud;
        var opcion = document.querySelector("#filtros-reportes input[name='opcion']");
        var consulta = "pagina.php?opcion=" + encodeURIComponent(opcion ? opcion.value : "0801")
            + "&accion=parametros&id=" + encodeURIComponent(fila.getAttribute("data-id") || "0");
        fetch(consulta, { headers: { "Accept": "application/json" } })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (ticket !== solicitud) {
                    return;
                }
                pintarParametros(fila, cuerpoModal, datos && datos.cuerpo ? datos.cuerpo : { ok: false, mensaje: "No se pudieron cargar los parametros." });
            })
            .catch(function () {
                if (ticket !== solicitud) {
                    return;
                }
                pintarParametros(fila, cuerpoModal, { ok: false, mensaje: "No se pudieron cargar los parametros." });
            });
    }
    function campoOculto(formulario, nombre, valor) {
        var campo = document.createElement("input");
        campo.type = "hidden";
        campo.name = nombre;
        campo.value = valor;
        formulario.appendChild(campo);
    }
    function pintarParametros(fila, cuerpoModal, datos) {
        cuerpoModal.replaceChildren();
        var ejecutar = document.getElementById("reporte-ejecutar");
        if (!datos.ok) {
            if (ejecutar) {
                ejecutar.hidden = true;
            }
            var fallo = document.createElement("p");
            fallo.className = "mb-0";
            fallo.textContent = datos.mensaje || "No se pudieron cargar los parametros.";
            cuerpoModal.appendChild(fallo);
            return;
        }
        var parametros = datos.parametros || [];
        var formulario = document.createElement("form");
        formulario.id = "reporte-parametros";
        formulario.method = "post";
        formulario.action = "pagina.php";
        formulario.autocomplete = "off";
        var csrf = document.querySelector("meta[name='csrf']");
        var opcion = document.querySelector("#filtros-reportes input[name='opcion']");
        campoOculto(formulario, "csrf", csrf ? csrf.content : "");
        campoOculto(formulario, "opcion", opcion ? opcion.value : "0801");
        campoOculto(formulario, "accion", "ejecutar");
        campoOculto(formulario, "id", fila.getAttribute("data-id") || "0");
        var vuelta = new URLSearchParams(window.location.search);
        vuelta.set("opcion", opcion ? opcion.value : "0801");
        vuelta.set("activo", fila.getAttribute("data-opcion") || "");
        campoOculto(formulario, "volver", "pagina.php?" + vuelta.toString());
        if (parametros.length === 0) {
            var vacio = document.createElement("p");
            vacio.className = "mb-0";
            vacio.textContent = "Este reporte no tiene parametros.";
            formulario.appendChild(vacio);
        }
        parametros.forEach(function (parametro, indice) {
            var grupo = document.createElement("div");
            grupo.className = "row g-2 align-items-center" + (indice === parametros.length - 1 ? " mb-0" : " mb-2");
            var etiqueta = document.createElement("label");
            etiqueta.className = "col-12 col-sm-5 col-form-label col-form-label-sm text-sm-end mb-0";
            etiqueta.htmlFor = "parametro-" + indice;
            etiqueta.textContent = parametro.etiqueta || parametro.nombre;
            var columna = document.createElement("div");
            columna.className = "col-12 col-sm-7";
            var campo;
            if (parametro.tipo === "combo") {
                campo = document.createElement("select");
                campo.className = "form-select form-select-sm";
                (parametro.opciones || []).forEach(function (opcion) {
                    var item = document.createElement("option");
                    item.value = opcion.valor == null ? "" : String(opcion.valor);
                    item.textContent = opcion.texto == null || opcion.texto === "" ? item.value : String(opcion.texto);
                    if (item.value === String(parametro.valor || "")) {
                        item.selected = true;
                    }
                    campo.appendChild(item);
                });
            } else {
                campo = document.createElement("input");
                campo.className = "form-control form-control-sm";
                campo.maxLength = 200;
                campo.value = parametro.valor || "";
                campo.type = parametro.tipo === "fecha" ? "date" : "text";
            }
            campo.id = "parametro-" + indice;
            campo.name = parametro.nombre || "";
            columna.appendChild(campo);
            grupo.appendChild(etiqueta);
            grupo.appendChild(columna);
            formulario.appendChild(grupo);
        });
        var lanzar = document.createElement("div");
        lanzar.className = "d-grid d-sm-none mt-3";
        var boton = document.createElement("button");
        boton.type = "submit";
        boton.className = "btn btn-primary";
        boton.textContent = "Ejecutar";
        lanzar.appendChild(boton);
        formulario.appendChild(lanzar);
        cuerpoModal.appendChild(formulario);
        if (ejecutar) {
            ejecutar.hidden = false;
        }
        if (!window.matchMedia("(pointer: coarse)").matches) {
            enfocarPrimero();
        }
    }
    function enfocarPrimero() {
        var cuadro = document.getElementById("reporte-modal");
        if (!cuadro || !cuadro.classList.contains("show")) {
            return false;
        }
        var campo = cuadro.querySelector("#reporte-parametros select, #reporte-parametros input:not([type='hidden'])");
        if (!campo) {
            return false;
        }
        campo.focus();
        return document.activeElement === campo;
    }
    var cuadroModal = document.getElementById("reporte-modal");
    if (cuadroModal) {
        cuadroModal.addEventListener("shown.bs.modal", function () {
            if (window.matchMedia("(pointer: coarse)").matches) {
                return;
            }
            enfocarPrimero();
            setTimeout(enfocarPrimero, 0);
        });
    }
    var tocada = null;
    cuerpo.addEventListener("click", function (evento) {
        var fila = evento.target.closest("tr");
        if (!fila || fila.cells.length < 2) {
            return;
        }
        if (tocada === fila) {
            abrir(fila);
            return;
        }
        tocada = fila;
        marcar(filas().indexOf(fila));
    });
    document.addEventListener("keydown", function (evento) {
        if (evento.key !== "ArrowDown" && evento.key !== "ArrowUp") {
            return;
        }
        if (evento.altKey || evento.ctrlKey || evento.metaKey || document.querySelector(".modal.show")) {
            return;
        }
        var destino = evento.target;
        if (destino && (destino.closest("input, textarea, select, button") || destino.isContentEditable)) {
            return;
        }
        var lista = filas();
        if (lista.length === 0) {
            return;
        }
        evento.preventDefault();
        tocada = null;
        var actual = cuerpo.querySelector("tr.reporte-activo");
        var indice = actual ? lista.indexOf(actual) : -1;
        if (evento.key === "ArrowDown") {
            marcar(indice + 1);
        } else {
            marcar(indice < 0 ? lista.length - 1 : indice - 1);
        }
    });
    document.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter" || evento.repeat || evento.altKey || evento.ctrlKey || evento.metaKey) {
            return;
        }
        if (document.querySelector(".modal.show")) {
            return;
        }
        var destino = evento.target;
        if (destino && (destino.closest("input, textarea, select, button, a") || destino.isContentEditable)) {
            return;
        }
        var fila = cuerpo.querySelector("tr.reporte-activo");
        if (!fila) {
            return;
        }
        evento.preventDefault();
        abrir(fila);
    });
    document.addEventListener("keydown", function (evento) {
        if (evento.key !== "F2" || evento.repeat || evento.altKey || evento.ctrlKey || evento.metaKey || evento.shiftKey) {
            return;
        }
        var cuadro = document.getElementById("reporte-modal");
        if (!cuadro || !cuadro.classList.contains("show")) {
            return;
        }
        evento.preventDefault();
        lanzarReporte();
    });
    var botonEjecutar = document.getElementById("reporte-ejecutar");
    if (botonEjecutar) {
        botonEjecutar.addEventListener("click", lanzarReporte);
    }
    function lanzarReporte() {
        var ejecutar = document.getElementById("reporte-ejecutar");
        var formulario = document.getElementById("reporte-parametros");
        if (!ejecutar || ejecutar.hidden || !formulario) {
            return;
        }
        if (formulario.requestSubmit) {
            formulario.requestSubmit();
        } else {
            formulario.submit();
        }
    }
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", ubicarActivo);
    } else {
        ubicarActivo();
    }
})();
</script>
