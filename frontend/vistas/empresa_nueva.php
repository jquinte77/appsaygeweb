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
        <form method="post" action="pagina.php" autocomplete="off">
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
                    <div class="col-md-3">
                        <label for="ruc" class="form-label">RUC</label>
                        <input class="form-control form-control-sm" id="ruc" name="ruc" maxlength="50" value="<?= htmlspecialchars($datos['ruc'], ENT_QUOTES, 'UTF-8') ?>" autofocus>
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
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
