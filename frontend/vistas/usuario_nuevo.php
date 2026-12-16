<?php
$datos = $formularioUsuario['datos'];
$errores = $formularioUsuario['errores'];
$vendedores = $formularioUsuario['vendedores'] ?? [];
$vendedorActual = (int) ($datos['vendedor'] ?? 0);
$idUsuario = (int) ($formularioUsuario['id'] ?? -1);
$esEdicion = $idUsuario >= 0;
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
                <input type="hidden" name="id" value="<?= $idUsuario ?>">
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
                    <div class="col-md-4">
                        <label for="usuario" class="form-label">Usuario</label>
                        <input class="form-control form-control-sm" id="usuario" name="usuario" maxlength="20" value="<?= htmlspecialchars($datos['usuario'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="off" autofocus>
                    </div>
                    <div class="col-md-5">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input class="form-control form-control-sm" id="nombre" name="nombre" maxlength="50" value="<?= htmlspecialchars($datos['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="cargo" class="form-label">Cargo</label>
                        <input class="form-control form-control-sm" id="cargo" name="cargo" maxlength="20" value="<?= htmlspecialchars($datos['cargo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-5">
                        <label for="vendedor" class="form-label">Vendedor</label>
                        <select class="form-select form-select-sm" id="vendedor" name="vendedor">
                            <option value="0"<?= $vendedorActual === 0 ? ' selected' : '' ?>>Sin vendedor</option>
                            <?php foreach ($vendedores as $vendedor): ?>
                                <?php $codigoVendedor = (int) $vendedor['id']; ?>
                                <option value="<?= $codigoVendedor ?>"<?= $vendedorActual === $codigoVendedor ? ' selected' : '' ?>><?= htmlspecialchars($codigoVendedor . ' - ' . $vendedor['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="clave" class="form-label">Clave</label>
                        <input class="form-control form-control-sm clave-oculta" id="clave" name="clave" type="text" maxlength="72" data-minusculas autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="<?= $esEdicion ? 'En blanco conserva la clave' : '' ?>">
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
