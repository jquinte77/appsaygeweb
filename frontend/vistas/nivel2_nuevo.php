<?php
$datos = $formularioNivel2['datos'];
$errores = $formularioNivel2['errores'];
$catalogo = $formularioNivel2['catalogo'];
$idNivel = (int) ($formularioNivel2['id'] ?? -1);
$esEdicion = $idNivel >= 0;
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
                <input type="hidden" name="id" value="<?= $idNivel ?>">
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
                            <input class="form-control form-control-sm" id="codigo" value="<?= $idNivel ?>" readonly>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-4">
                        <label class="form-label" for="descripcion">Descripcion</label>
                        <input class="form-control form-control-sm" id="descripcion" name="descripcion" maxlength="100" value="<?= htmlspecialchars($datos['descripcion'], ENT_QUOTES, 'UTF-8') ?>" autofocus>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="nivel1">Nivel 1</label>
                        <select class="form-select form-select-sm" id="nivel1" name="nivel1">
                            <option value="">Elegir</option>
                            <?php foreach ($catalogo['nivel1'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === (string) $datos['nivel1'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="sucursal">Sucursal</label>
                        <select class="form-select form-select-sm" id="sucursal" name="sucursal">
                            <option value="">Elegir</option>
                            <?php foreach ($catalogo['sucursales'] as $item): ?>
                                <option value="<?= (int) $item['id'] ?>"<?= (string) $item['id'] === (string) $datos['sucursal'] ? ' selected' : '' ?>><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="alterno">Codigo alterno</label>
                        <input class="form-control form-control-sm" id="alterno" name="alterno" maxlength="10" value="<?= htmlspecialchars($datos['alterno'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="valor">Valor</label>
                        <input class="form-control form-control-sm" id="valor" name="valor" inputmode="decimal" value="<?= htmlspecialchars($datos['valor'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="observacion">Observacion</label>
                        <input class="form-control form-control-sm" id="observacion" name="observacion" maxlength="1000" value="<?= htmlspecialchars($datos['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-3">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="reporte" name="reporte" value="1"<?= !empty($datos['reporte']) ? ' checked' : '' ?>>
                            <label class="form-check-label" for="reporte">Reporte</label>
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
                <a class="btn btn-outline-secondary btn-sm" data-volver href="pagina.php?opcion=<?= rawurlencode($opcionActual) ?>">Volver<kbd>Esc</kbd></a>
            </div>
        </form>
    </div>
</div>
