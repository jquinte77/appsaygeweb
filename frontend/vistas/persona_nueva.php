<?php
$datos = $formularioPersona['datos'];
$errores = $formularioPersona['errores'];
$idPersona = (int) ($formularioPersona['id'] ?? 0);
$esEdicion = $idPersona > 0;
$volverPersona = destinoPermitido((string) ($formularioPersona['volver'] ?? ''));
if ($volverPersona === '') {
    $volverPersona = 'pagina.php?opcion=' . rawurlencode($opcionActual);
}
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
                <input type="hidden" name="id" value="<?= $idPersona ?>">
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
            <?php if (($formularioPersona['volver'] ?? '') !== ''): ?>
                <input type="hidden" name="volver" value="<?= htmlspecialchars($volverPersona, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <div class="card-body">
                <?php if ($errores !== []): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="tipo_documento" class="form-label">Tipo de documento</label>
                        <select class="form-select form-select-sm" id="tipo_documento" name="tipo_documento" autofocus>
                            <option value="">Elegir</option>
                            <?php foreach ($formularioPersona['tipos'] ?? [] as $tipo): ?>
                                <option value="<?= htmlspecialchars($tipo['codigo'], ENT_QUOTES, 'UTF-8') ?>"<?= ($datos['tipoDocumento'] ?? '') === $tipo['codigo'] ? ' selected' : '' ?>><?= htmlspecialchars($tipo['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="documento" class="form-label">Documento</label>
                        <div class="input-group input-group-sm">
                            <input class="form-control" id="documento" name="documento" maxlength="15" value="<?= htmlspecialchars($datos['documento'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-outline-secondary" id="extraer-documento" title="Extraer datos del DNI o RUC" aria-label="Extraer datos del DNI o RUC"><i class="bi bi-search" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label for="razon" class="form-label">Razon social</label>
                        <input class="form-control form-control-sm" id="razon" name="razon" maxlength="100" value="<?= htmlspecialchars($datos['razon'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="apellido_paterno" class="form-label">Apellido paterno</label>
                        <input class="form-control form-control-sm" id="apellido_paterno" name="apellido_paterno" maxlength="50" value="<?= htmlspecialchars($datos['apellidoPaterno'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="apellido_materno" class="form-label">Apellido materno</label>
                        <input class="form-control form-control-sm" id="apellido_materno" name="apellido_materno" maxlength="50" value="<?= htmlspecialchars($datos['apellidoMaterno'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input class="form-control form-control-sm" id="nombre" name="nombre" maxlength="50" value="<?= htmlspecialchars($datos['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="telefono" class="form-label">Telefono</label>
                        <input class="form-control form-control-sm" id="telefono" name="telefono" maxlength="100" value="<?= htmlspecialchars($datos['telefono'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-5">
                        <label for="correo" class="form-label">Correo</label>
                        <input class="form-control form-control-sm" id="correo" name="correo" type="email" maxlength="50" value="<?= htmlspecialchars($datos['correo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"<?= $datos['activo'] ? ' checked' : '' ?>>
                            <label class="form-check-label" for="activo">Activo</label>
                        </div>
                    </div>
                </div>
                <pre id="consulta-aviso" class="text-body-secondary small mt-2 mb-0 border-0 bg-transparent p-0" role="status" style="white-space:pre-wrap;"></pre>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" id="volver-documento" data-volver href="<?= htmlspecialchars($volverPersona, ENT_QUOTES, 'UTF-8') ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var tipo = document.getElementById("tipo_documento");
    var documento = document.getElementById("documento");
    if (!tipo || !documento) {
        return;
    }
    function pasarAlDocumento() {
        documento.focus();
        documento.select();
    }
    tipo.addEventListener("change", pasarAlDocumento);
    tipo.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter") {
            return;
        }
        evento.preventDefault();
        pasarAlDocumento();
    });

    var extraer = document.getElementById("extraer-documento");
    var razon = document.getElementById("razon");
    var paterno = document.getElementById("apellido_paterno");
    var materno = document.getElementById("apellido_materno");
    var nombres = document.getElementById("nombre");
    var aviso = document.getElementById("consulta-aviso");
    var opcion = document.querySelector("input[name='opcion']");
    if (!extraer || !razon || !aviso) {
        return;
    }
    function elegirTipo(codigo) {
        if (tipo && tipo.querySelector("option[value='" + codigo + "']")) {
            tipo.value = codigo;
        }
    }
    function consultarDocumento() {
        var numero = documento.value.replace(/\s+/g, "");
        if (!/^\d{8}$/.test(numero) && !/^\d{11}$/.test(numero)) {
            aviso.textContent = "El DNI tiene 8 digitos y el RUC tiene 11.";
            return;
        }
        extraer.disabled = true;
        aviso.textContent = numero.length === 8 ? "Consultando DNI..." : "Consultando RUC...";
        var url = "pagina.php?opcion=" + encodeURIComponent(opcion ? opcion.value : "")
            + "&accion=consultar-documento&numero=" + encodeURIComponent(numero);
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (!datos.ok) {
                    aviso.textContent = datos.mensaje || "No se pudo consultar el documento.";
                    return;
                }
                if (datos.clase === "dni") {
                    razon.value = "";
                    if (paterno) {
                        paterno.value = datos.apellidoPaterno || "";
                    }
                    if (materno) {
                        materno.value = datos.apellidoMaterno || "";
                    }
                    if (nombres) {
                        nombres.value = datos.nombres || "";
                    }
                    elegirTipo("01");
                    if (paterno) {
                        paterno.focus();
                    }
                } else {
                    elegirTipo("06");
                    if (datos.natural) {
                        razon.value = "";
                        if (paterno) {
                            paterno.value = datos.apellidoPaterno || "";
                        }
                        if (materno) {
                            materno.value = datos.apellidoMaterno || "";
                        }
                        if (nombres) {
                            nombres.value = datos.nombres || "";
                        }
                        if (paterno) {
                            paterno.focus();
                        }
                    } else {
                        razon.value = datos.razon || "";
                        if (paterno) {
                            paterno.value = "";
                        }
                        if (materno) {
                            materno.value = "";
                        }
                        if (nombres) {
                            nombres.value = "";
                        }
                        razon.focus();
                    }
                }
                aviso.textContent = datos.contenido ? JSON.stringify(datos.contenido, null, 2) : "";
            })
            .catch(function () {
                aviso.textContent = "No se pudo consultar el documento.";
            })
            .finally(function () {
                extraer.disabled = false;
            });
    }
    extraer.addEventListener("click", consultarDocumento);
    documento.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter") {
            return;
        }
        evento.preventDefault();
        consultarDocumento();
    });
})();
</script>
