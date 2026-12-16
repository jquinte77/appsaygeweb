<?php
$datos = $formularioEmpresa['datos'];
$errores = $formularioEmpresa['errores'];
$idEmpresa = (int) ($formularioEmpresa['id'] ?? -1);
$esEdicion = $idEmpresa >= 0;
?>
<div class="container-fluid">
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars(($esEdicion ? 'Modificar ' : 'Nuevo ') . ($opcion['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off" enctype="multipart/form-data">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar' : 'guardar' ?>">
            <?php if ($esEdicion): ?>
                <input type="hidden" name="id" value="<?= $idEmpresa ?>">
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
                    <div class="col-auto">
                        <label for="ruc" class="form-label">RUC</label>
                        <div class="input-group input-group-sm" style="width: 12rem;">
                            <input class="form-control" id="ruc" name="ruc" maxlength="11" inputmode="numeric" value="<?= htmlspecialchars($datos['ruc'], ENT_QUOTES, 'UTF-8') ?>" autofocus>
                            <button type="button" class="btn btn-outline-secondary" id="extraer-ruc" title="Extraer datos del RUC" aria-label="Extraer datos del RUC"><i class="bi bi-search" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label for="razon" class="form-label">Razon social</label>
                        <input class="form-control form-control-sm" id="razon" name="razon" maxlength="100" value="<?= htmlspecialchars($datos['razon'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="comercial" class="form-label">Nombre comercial</label>
                        <input class="form-control form-control-sm" id="comercial" name="comercial" maxlength="100" value="<?= htmlspecialchars($datos['comercial'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-12">
                        <label for="direccion" class="form-label">Direccion</label>
                        <input class="form-control form-control-sm" id="direccion" name="direccion" maxlength="200" value="<?= htmlspecialchars($datos['direccion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="departamento" class="form-label">Departamento</label>
                        <input class="form-control form-control-sm" id="departamento" name="departamento" maxlength="50" value="<?= htmlspecialchars($datos['departamento'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="provincia" class="form-label">Provincia</label>
                        <input class="form-control form-control-sm" id="provincia" name="provincia" maxlength="50" value="<?= htmlspecialchars($datos['provincia'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="distrito" class="form-label">Distrito</label>
                        <input class="form-control form-control-sm" id="distrito" name="distrito" maxlength="50" value="<?= htmlspecialchars($datos['distrito'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="ubigeo" class="form-label">Ubigeo</label>
                        <input class="form-control form-control-sm" id="ubigeo" name="ubigeo" maxlength="50" value="<?= htmlspecialchars($datos['ubigeo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"<?= $datos['activo'] ? ' checked' : '' ?>>
                            <label class="form-check-label" for="activo">Activo</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="logo" class="form-label">Logo</label>
                        <input class="form-control form-control-sm" type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text">JPG o PNG. Se imprime en el comprobante. El formato es el mismo para todas las empresas.</div>
                        <?php $logoEmpresa = $esEdicion ? jpegDeLogoEmpresa($idEmpresa) : null; ?>
                        <?php if ($logoEmpresa !== null): ?>
                            <div class="d-flex align-items-center gap-3 mt-2">
                                <img src="data:image/jpeg;base64,<?= base64_encode($logoEmpresa['datos']) ?>" alt="Logo de la empresa" style="max-height: 64px; max-width: 160px;">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="quitar-logo" name="quitar_logo" value="1">
                                    <label class="form-check-label" for="quitar-logo">Quitar logo</label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <p id="consulta-aviso" class="text-body-secondary small mt-2 mb-0" role="status"></p>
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
    var ruc = document.getElementById("ruc");
    var extraer = document.getElementById("extraer-ruc");
    var aviso = document.getElementById("consulta-aviso");
    var opcion = document.querySelector("input[name='opcion']");
    if (!ruc || !extraer || !aviso) {
        return;
    }

    function poner(id, valor) {
        var campo = document.getElementById(id);
        if (!campo || valor === "") {
            return;
        }
        campo.value = valor;
    }

    function consultarRuc() {
        var numero = ruc.value.replace(/\s+/g, "");
        ruc.value = numero;
        if (!/^\d{11}$/.test(numero)) {
            aviso.textContent = "El RUC tiene 11 digitos.";
            ruc.focus();
            return;
        }
        extraer.disabled = true;
        aviso.textContent = "Consultando RUC...";
        var url = "pagina.php?opcion=" + encodeURIComponent(opcion ? opcion.value : "")
            + "&accion=consultar-ruc&numero=" + encodeURIComponent(numero);
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                if (!datos.ok) {
                    aviso.textContent = datos.mensaje || "No se pudo consultar el RUC.";
                    return;
                }
                poner("razon", datos.razon || (datos.contenido && datos.contenido.nombre) || "");
                poner("comercial", datos.comercial || datos.razon || (datos.contenido && datos.contenido.nombre) || "");
                poner("direccion", datos.direccion || "");
                poner("departamento", datos.departamento || "");
                poner("provincia", datos.provincia || "");
                poner("distrito", datos.distrito || "");
                poner("ubigeo", datos.ubigeo || "");
                var detalle = [datos.estado, datos.condicion].filter(Boolean).join(" · ");
                aviso.textContent = detalle !== "" ? detalle : "Datos del RUC cargados.";
                var razon = document.getElementById("razon");
                if (razon) {
                    razon.focus();
                }
            })
            .catch(function () {
                aviso.textContent = "No se pudo consultar el RUC.";
            })
            .finally(function () {
                extraer.disabled = false;
            });
    }

    extraer.addEventListener("click", consultarRuc);
    ruc.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter") {
            return;
        }
        evento.preventDefault();
        consultarRuc();
    });
})();
</script>
