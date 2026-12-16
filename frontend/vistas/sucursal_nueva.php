<?php
$datos = $formularioSucursal['datos'];
$errores = $formularioSucursal['errores'];
$empresaId = (int) ($formularioSucursal['empresa']['id'] ?? 0);
$idSucursal = (int) ($formularioSucursal['id'] ?? -1);
$esEdicion = $idSucursal >= 0;
$volver = 'pagina.php?opcion=' . rawurlencode($opcionActual) . '&accion=sucursales&empresa=' . $empresaId;
?>
<div class="container-fluid">
    <?php require __DIR__ . '/parciales/errores_tecnicos.php'; ?>
    <div class="card card-outline card-primary ficha-compacta">
        <div class="card-header">
            <h3 class="card-title"><?= htmlspecialchars(($esEdicion ? 'Modificar sucursal' : 'Nueva sucursal') . ' de ' . ($formularioSucursal['empresa']['razon'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="post" action="pagina.php" autocomplete="off">
            <input type="hidden" name="opcion" value="<?= htmlspecialchars($opcionActual, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar-sucursal' : 'guardar-sucursal' ?>">
            <input type="hidden" name="empresa" value="<?= $empresaId ?>">
            <?php if ($esEdicion): ?>
                <input type="hidden" name="id" value="<?= $idSucursal ?>">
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
                            <input class="form-control form-control-sm" id="codigo" value="<?= $idSucursal ?>" readonly>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-5">
                        <label class="form-label" for="descripcion">Descripcion</label>
                        <input class="form-control form-control-sm" id="descripcion" name="descripcion" maxlength="50" value="<?= htmlspecialchars($datos['descripcion'], ENT_QUOTES, 'UTF-8') ?>" autofocus>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="persona">Persona</label>
                        <input class="form-control form-control-sm" id="persona" name="persona" inputmode="numeric" value="<?= htmlspecialchars($datos['persona'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="igv">IGV</label>
                        <input class="form-control form-control-sm" id="igv" name="igv" inputmode="decimal" value="<?= htmlspecialchars($datos['igv'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="direccion">Direccion</label>
                        <input class="form-control form-control-sm" id="direccion" name="direccion" maxlength="100" value="<?= htmlspecialchars($datos['direccion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="urbanizacion">Urbanizacion</label>
                        <input class="form-control form-control-sm" id="urbanizacion" name="urbanizacion" maxlength="50" value="<?= htmlspecialchars($datos['urbanizacion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="departamento">Departamento</label>
                        <input class="form-control form-control-sm" id="departamento" name="departamento" maxlength="50" value="<?= htmlspecialchars($datos['departamento'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="provincia">Provincia</label>
                        <input class="form-control form-control-sm" id="provincia" name="provincia" maxlength="50" value="<?= htmlspecialchars($datos['provincia'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="distrito">Distrito</label>
                        <input class="form-control form-control-sm" id="distrito" name="distrito" maxlength="50" value="<?= htmlspecialchars($datos['distrito'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="ubigeo">Ubigeo</label>
                        <input class="form-control form-control-sm" id="ubigeo" name="ubigeo" maxlength="50" value="<?= htmlspecialchars($datos['ubigeo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label" for="observacion">Observacion</label>
                        <input class="form-control form-control-sm" id="observacion" name="observacion" maxlength="250" value="<?= htmlspecialchars($datos['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-3">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="igv_incluido" name="igv_incluido" value="1"<?= $datos['igvIncluido'] ? ' checked' : '' ?>>
                            <label class="form-check-label" for="igv_incluido">IGV incluido</label>
                        </div>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"<?= $datos['activo'] ? ' checked' : '' ?>>
                            <label class="form-check-label" for="activo">Activo</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" data-grabar><i class="bi bi-check-lg"></i> Guardar<kbd>F2</kbd></button>
                <a class="btn btn-outline-secondary btn-sm" data-volver href="<?= htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
