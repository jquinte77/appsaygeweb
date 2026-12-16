<?php
$datos = $formularioProforma['datos'];
$errores = $formularioProforma['errores'];
$series = $formularioProforma['series'] ?? [];
$condiciones = $formularioProforma['condiciones'] ?? [];
$operaciones = $formularioProforma['operaciones'] ?? [];
$sucursalSerie = (int) ($formularioProforma['sucursalId'] ?? ($sedeSesion['id'] ?? 0));
$claseSerie = (int) ($formularioProforma['clase'] ?? 0);
$tipoSerie = (int) ($formularioProforma['tipo'] ?? 0);
$esVenta = ($opcion['tipo'] ?? '') === 'ventas';
$regresoDocumento = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=nuevo';
$correlativo = '';
foreach ($series as $item) {
    if ($item['serie'] === ($datos['serie'] ?? '')) {
        $numeroSerie = (int) $item['correlativo'];
        $correlativo = (string) ($esVenta ? $numeroSerie + 1 : $numeroSerie);
        break;
    }
}
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta" data-confirmar-salida="1">
        <div class="card-header">
            <h3 class="card-title titulo-nuevo">Nuevo <?= htmlspecialchars($opcion['nombre'] ?? 'Proforma', ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <?php if ($esVenta): ?>
        <form method="post" action="pagina.php" id="form-venta" data-documento="1">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="grabar">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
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
                            . '&clase=' . $claseSerie
                            . '&tipo=' . $tipoSerie
                            . '&volver=' . rawurlencode($regresoDocumento);
                        ?>
                        <a class="btn btn-sm btn-light" href="<?= htmlspecialchars($configurarSerie, ENT_QUOTES, 'UTF-8') ?>">Configurar serie</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <h4 class="fs-6 mb-2">Cabecera</h4>
            <div class="row g-2 align-items-end">
                <?php if (($opcion['tipo'] ?? '') === 'ventas'): ?>
                    <div class="col-md-auto">
                        <label class="form-label" for="ruc-cliente">RUC</label>
                        <div class="input-group input-group-sm" style="width: 9.5rem">
                            <input class="form-control" id="ruc-cliente" maxlength="11" inputmode="numeric" autocomplete="off" autofocus>
                            <button type="button" class="btn btn-outline-secondary" id="buscar-ruc" title="Consultar RUC" aria-label="Consultar RUC"><i class="bi bi-search" aria-hidden="true"></i></button>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="col-md-auto">
                    <label class="form-label" for="serie">Serie</label>
                    <select class="form-select form-select-sm" id="serie">
                        <?php foreach ($series as $item): ?>
                            <?php $numeroVisible = (int) $item['correlativo'] + ($esVenta ? 1 : 0); ?>
                            <option value="<?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?>" data-correlativo="<?= $numeroVisible ?>" data-movimiento="<?= (int) $item['movimiento'] ?>"<?= $item['serie'] === ($datos['serie'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($item['serie'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-auto">
                    <label class="form-label text-nowrap" for="correlativo">Correlativo</label>
                    <input class="form-control form-control-sm text-end" id="correlativo" style="width: 4.5rem" value="<?= htmlspecialchars($correlativo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="fecha">Fecha</label>
                    <div class="input-group input-group-sm fecha-campo">
                        <input class="form-control" id="fecha" name="fecha" maxlength="10" inputmode="numeric" placeholder="dd/mm/aaaa" autocomplete="off" data-fecha="texto" value="<?= htmlspecialchars((string) ($datos['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="button" class="btn btn-outline-secondary" data-fecha="abrir" aria-label="Abrir calendario de fecha"><i class="bi bi-calendar3"></i></button>
                        <div class="fecha-panel" data-fecha="panel" hidden></div>
                    </div>
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="condicion">Condicion</label>
                    <select class="form-select form-select-sm" id="condicion">
                        <?php foreach ($condiciones as $condicion): ?>
                            <option value="<?= htmlspecialchars($condicion['codigo'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($condicion['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="dias">Dias</label>
                    <input class="form-control form-control-sm text-end" id="dias" name="dias" maxlength="3" inputmode="numeric" autocomplete="off" style="width: 3.25rem">
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="tipo-operacion">Tipo de operacion</label>
                    <select class="form-select form-select-sm" id="tipo-operacion">
                        <?php foreach ($operaciones as $operacion): ?>
                            <option value="<?= htmlspecialchars($operacion['codigo'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($operacion['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php if (($opcion['tipo'] ?? '') === 'ventas'): ?>
                <div class="row g-2 mt-1">
                    <div class="col-md-6">
                        <label class="form-label" for="razon-social">Razon social</label>
                        <input class="form-control form-control-sm" id="razon-social" maxlength="100" readonly>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (($opcion['tipo'] ?? '') === 'ventas'): ?>
                <p id="cliente-aviso" class="text-danger small mt-1 mb-0" role="status"></p>
                <div class="modal fade" id="confirmar-registrar" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="confirmar-registrar-titulo">
                    <div class="modal-dialog modal-dialog-centered modal-sm">
                        <div class="modal-content">
                            <div class="modal-body text-center pt-4 pb-2">
                                <i class="bi bi-person-plus text-primary fs-1" aria-hidden="true"></i>
                                <h5 class="mt-2 mb-2" id="confirmar-registrar-titulo">Registrar cliente</h5>
                                <p class="mb-0">Este RUC no esta registrado. ¿Desea registrarlo?</p>
                            </div>
                            <div class="modal-footer justify-content-center">
                                <button type="button" class="btn btn-primary btn-sm" id="registrar-si">Registrar</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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
            $cuerpoTasaIgv = (float) ($formularioProforma['tasaIgv'] ?? 18);
            require __DIR__ . '/cuerpo_documento.php';
            ?>
        <div class="card-footer d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            <?php if ($esVenta): ?>
                <button type="submit" class="btn btn-primary btn-sm" data-grabar<?= $series === [] ? ' disabled' : '' ?>><i class="bi bi-check-lg"></i> Grabar<kbd>F2</kbd></button>
            <?php endif; ?>
        </div>
        <?php if ($esVenta): ?>
        </form>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    var serie = document.getElementById("serie");
    var correlativo = document.getElementById("correlativo");
    if (!serie || !correlativo) {
        return;
    }
    serie.addEventListener("change", function () {
        var opcion = serie.options[serie.selectedIndex];
        correlativo.value = opcion ? (opcion.getAttribute("data-correlativo") || "") : "";
    });
})();
(function () {
    var ruc = document.getElementById("ruc-cliente");
    var buscar = document.getElementById("buscar-ruc");
    var aviso = document.getElementById("cliente-aviso");
    var razon = document.getElementById("razon-social");
    if (!ruc || !buscar || !aviso || !razon) {
        return;
    }
    var opcion = <?= json_encode($opcionActual, JSON_UNESCAPED_UNICODE) ?>;
    var modalNodo = document.getElementById("confirmar-registrar");
    var registrar = document.getElementById("registrar-si");
    var modal = null;
    var pendiente = null;
    if (modalNodo) {
        document.body.appendChild(modalNodo);
    }
    function abrirFicha() {
        if (!pendiente || !pendiente.ficha) {
            return;
        }
        var numero = ruc.value.replace(/\D/g, "");
        var regreso = "pagina.php?opcion=" + encodeURIComponent(opcion)
            + "&accion=nuevo&ruc=" + encodeURIComponent(numero);
        window.location.href = "pagina.php?opcion=" + encodeURIComponent(pendiente.ficha)
            + "&accion=nuevo&documento=" + encodeURIComponent(numero)
            + "&volver=" + encodeURIComponent(regreso);
    }
    if (registrar) {
        registrar.addEventListener("click", abrirFicha);
    }
    function mostrarCliente(cliente) {
        razon.value = cliente.nombre || "";
    }
    function consultarRuc(alVolver) {
        var numero = ruc.value.replace(/\D/g, "");
        ruc.value = numero;
        aviso.textContent = "";
        razon.value = "";
        if (!/^\d{11}$/.test(numero)) {
            aviso.textContent = "El RUC debe tener 11 digitos.";
            ruc.focus();
            return;
        }
        buscar.disabled = true;
        var url = "pagina.php?opcion=" + encodeURIComponent(opcion)
            + "&accion=consultar-cliente&numero=" + encodeURIComponent(numero);
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (!datos.ok) {
                    aviso.textContent = datos.mensaje || "No se pudo consultar el RUC.";
                    return;
                }
                if (datos.encontrado && datos.cliente) {
                    mostrarCliente(datos.cliente);
                    if (!alVolver) {
                        var serie = document.getElementById("serie");
                        if (serie) {
                            serie.focus();
                        }
                    }
                    return;
                }
                if (alVolver) {
                    aviso.textContent = "Este RUC no esta registrado.";
                    return;
                }
                if (!datos.ficha) {
                    aviso.textContent = "No hay una ficha de clientes en el menu.";
                    return;
                }
                pendiente = datos;
                if (!modal && typeof bootstrap !== "undefined") {
                    modal = bootstrap.Modal.getOrCreateInstance(modalNodo, { focus: false });
                }
                if (!modal) {
                    aviso.textContent = "No se pudo pedir la confirmacion.";
                    return;
                }
                modal.show();
            })
            .catch(function () {
                aviso.textContent = "No se pudo consultar el RUC.";
            })
            .finally(function () {
                buscar.disabled = false;
            });
    }
    buscar.addEventListener("click", function () {
        consultarRuc(false);
    });
    ruc.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter") {
            return;
        }
        evento.preventDefault();
        consultarRuc(false);
    });
    ruc.focus();
    var rucInicial = new URLSearchParams(window.location.search).get("ruc") || "";
    if (/^\d{11}$/.test(rucInicial)) {
        ruc.value = rucInicial;
        consultarRuc(true);
    }
})();
<?php if ($esVenta): ?>
(function () {
    var formulario = document.getElementById("form-venta");
    var boton = formulario ? formulario.querySelector("[data-grabar]") : null;
    if (!formulario || !boton) {
        return;
    }
    var enviando = false;
    function numeroDeCelda(texto) {
        return String(texto || "").replace(/\s+/g, "");
    }
    function lineasDelDocumento() {
        var tabla = document.getElementById("cuerpo-documento");
        var lineas = [];
        if (!tabla) {
            return lineas;
        }
        Array.prototype.forEach.call(tabla.querySelectorAll("tbody tr"), function (fila) {
            var celdas = fila.children;
            var unidad = celdas[4];
            if (!unidad) {
                return;
            }
            var articulo = parseInt(unidad.getAttribute("data-articulo") || "0", 10);
            var cantidad = numeroDeCelda(celdas[5] ? celdas[5].textContent : "");
            var precio = numeroDeCelda(celdas[6] ? celdas[6].textContent : "");
            if (!articulo && (cantidad === "" || cantidad === "0" || cantidad === "0.000")) {
                return;
            }
            var gratis = celdas[8] && celdas[8].getAttribute("data-gratis") === "1";
            lineas.push({
                articulo: articulo,
                unidad: parseInt(unidad.getAttribute("data-unidad") || "0", 10),
                cantidad: cantidad,
                precio: precio,
                gratis: gratis ? 1 : 0,
                referencia: celdas[9] ? (celdas[9].getAttribute("data-texto") || "") : "",
                observacion: celdas[10] ? (celdas[10].getAttribute("data-texto") || "") : ""
            });
        });
        return lineas;
    }
    formulario.addEventListener("submit", function (evento) {
        evento.preventDefault();
        if (enviando || boton.disabled) {
            return;
        }
        var aviso = document.getElementById("cuerpo-aviso");
        var serie = document.getElementById("serie");
        var opcionSerie = serie ? serie.options[serie.selectedIndex] : null;
        var ruc = document.getElementById("ruc-cliente");
        var datos = {
            csrf: (formulario.querySelector("[name='csrf']") || {}).value || "",
            serie: serie ? serie.value : "",
            movimiento: opcionSerie ? parseInt(opcionSerie.getAttribute("data-movimiento") || "0", 10) : 0,
            fecha: (document.getElementById("fecha") || {}).value || "",
            condicion: (document.getElementById("condicion") || {}).value || "",
            dias: (document.getElementById("dias") || {}).value || "0",
            operacion: (document.getElementById("tipo-operacion") || {}).value || "",
            ruc: ruc ? ruc.value : "",
            lineas: lineasDelDocumento()
        };
        if (aviso) {
            aviso.textContent = "";
        }
        enviando = true;
        boton.disabled = true;
        fetch("pagina.php?opcion=" + encodeURIComponent(formulario.opcion.value) + "&accion=grabar", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            credentials: "same-origin",
            body: JSON.stringify(datos)
        })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (resultado) {
                if (!resultado.ok) {
                    if (aviso) {
                        aviso.textContent = resultado.mensaje || "No se pudo grabar el documento.";
                    }
                    boton.disabled = false;
                    enviando = false;
                    return;
                }
                window.location.href = "pagina.php?opcion=" + encodeURIComponent(formulario.opcion.value)
                    + "&accion=ver&id=" + encodeURIComponent(resultado.id || "");
            })
            .catch(function () {
                if (aviso) {
                    aviso.textContent = "No se pudo grabar el documento.";
                }
                boton.disabled = false;
                enviando = false;
            });
    });
})();
<?php endif; ?>
</script>
