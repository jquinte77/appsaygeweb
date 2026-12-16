<?php
$salas = $salasRestaurante['cuerpo']['salas'] ?? [];
$fichasPlato = $salasRestaurante['cuerpo']['fichas'] ?? [];
$avisoSalas = ($salasRestaurante['cuerpo']['ok'] ?? false) ? '' : (string) ($salasRestaurante['cuerpo']['mensaje'] ?? '');
$salaInicial = trim((string) ($_GET['sala'] ?? ''));
$indiceInicial = 0;
foreach ($salas as $indice => $sala) {
    if ($sala['codigo'] === $salaInicial) {
        $indiceInicial = $indice;
        break;
    }
}
?>
<div class="container-fluid toma-pedidos">
    <div class="card card-outline card-primary">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <?php if ($salas !== [] && $avisoSalas === ''): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="cerrar-mesa" aria-label="Volver" title="Volver"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="abrir-sala" data-bs-toggle="modal" data-bs-target="#modal-salas" title="Cambiar sala">
                    <span id="sala-actual"></span>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="abrir-impresora" data-bs-toggle="modal" data-bs-target="#modal-impresora" aria-label="Impresora" title="Impresora"><i class="bi bi-printer" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-outline-primary btn-sm d-none" id="comanda" aria-label="Comanda" title="Comanda"><i class="bi bi-receipt" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-outline-primary btn-sm d-none" id="precuenta" aria-label="Precuenta" title="Precuenta"><i class="bi bi-calculator" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-primary btn-sm d-none" id="nota-venta">Nota de Venta</button>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($avisoSalas !== ''): ?>
                <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($avisoSalas, ENT_QUOTES, 'UTF-8') ?></div>
            <?php elseif ($salas === []): ?>
                <p class="text-body-secondary mb-0">No hay salas en TUTipos con grupo Sala.</p>
            <?php else: ?>
                <p id="aviso-sala" class="small mb-2" role="status"></p>
                <div id="mesas-pedido" aria-live="polite"></div>
                <section id="mesa-abierta" class="d-none" aria-live="polite">
                    <div class="mesa-abierta-barra">
                        <div class="mesa-abierta-titulo">
                            <div class="fw-bold" id="mesa-titulo"></div>
                            <div class="small" id="mesa-hora"></div>
                        </div>
                        <div class="mesa-abierta-total" id="mesa-total"></div>
                        <button type="button" class="btn btn-primary btn-sm" id="extraer-platos" aria-label="Extraer platos" title="Extraer platos"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    </div>
                    <p id="mesa-aviso" class="text-danger small mb-2" role="status"></p>
                    <div id="mesa-lineas"></div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($salas !== [] && $avisoSalas === ''): ?>
<div class="modal fade" id="modal-salas" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-salas-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="modal-salas-titulo">Sala</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-grid gap-2" id="lista-salas" tabindex="0" role="listbox" aria-label="Salas">
                    <?php foreach ($salas as $indice => $sala): ?>
                        <button type="button" class="btn btn-outline-primary text-start" data-sala="<?= (int) $indice ?>" role="option" aria-selected="false">
                            <?= htmlspecialchars($sala['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <p class="text-body-secondary small mt-2 mb-0">Flechas para mover y Enter para elegir.</p>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-platos" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-platos-titulo">
    <div class="modal-dialog modal-dialog-scrollable modal-platos">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modal-platos-titulo">Extraer platos</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body py-2">
                <div class="input-group mb-1">
                    <input class="form-control text-uppercase" id="plato-buscar" maxlength="40" inputmode="search" enterkeyhint="search" placeholder="Buscar plato" autocomplete="off" autocapitalize="characters">
                    <button type="button" class="btn btn-outline-secondary" id="plato-lupa" aria-label="Buscar"><i class="bi bi-search" aria-hidden="true"></i></button>
                </div>
                <div class="table-responsive platos-lista" id="platos-lista" tabindex="0">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 2rem"></th>
                                <th>Descripcion</th>
                                <th class="text-end plato-precio">Precio</th>
                            </tr>
                        </thead>
                        <tbody id="platos-cuerpo"></tbody>
                    </table>
                </div>
                <p id="platos-aviso" class="text-danger small mb-0" role="status"></p>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-primary" id="platos-extraer">Extraer</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-nota-venta" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-nota-venta-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-2">
                <h5 class="mt-2 mb-2" id="modal-nota-venta-titulo">Nota de Venta</h5>
                <p class="mb-0" id="texto-nota-venta">Se genera la nota de venta y la mesa queda libre.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="aceptar-nota-venta">Generar</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-eliminar-plato" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="modal-eliminar-plato-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-2">
                <h5 class="mt-2 mb-2" id="modal-eliminar-plato-titulo">Eliminar</h5>
                <p class="mb-0" id="texto-eliminar-plato">¿Desea eliminar este plato?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="aceptar-eliminar-plato">Eliminar</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-ficha-plato" tabindex="-1" data-bs-focus="false" aria-hidden="true" aria-labelledby="ficha-plato-titulo">
    <div class="modal-dialog modal-dialog-scrollable modal-ficha-plato">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title mb-0" id="ficha-plato-titulo">Plato</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="fichas-plato" role="tablist">
                    <?php foreach ($fichasPlato as $indice => $ficha): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link<?= $indice === 0 ? ' active' : '' ?>" id="ficha-tab-<?= (int) $indice ?>" data-bs-toggle="tab" data-bs-target="#ficha-panel-<?= (int) $indice ?>" type="button" role="tab" aria-controls="ficha-panel-<?= (int) $indice ?>" aria-selected="<?= $indice === 0 ? 'true' : 'false' ?>">
                                <?= htmlspecialchars($ficha['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="tab-content" id="fichas-plato-contenido">
                    <?php foreach ($fichasPlato as $indice => $ficha): ?>
                        <div class="tab-pane fade<?= $indice === 0 ? ' show active' : '' ?>" id="ficha-panel-<?= (int) $indice ?>" role="tabpanel" aria-labelledby="ficha-tab-<?= (int) $indice ?>">
                            <?php if (!empty($ficha['opciones'])): ?>
                                <div class="ficha-opciones">
                                    <?php foreach ($ficha['opciones'] as $opcion): ?>
                                        <label class="form-check">
                                            <input class="form-check-input" type="checkbox" name="ficha-opcion" value="<?= htmlspecialchars($opcion['codigo'], ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="form-check-label"><?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <p id="ficha-aviso" class="text-danger small px-3 mb-0" role="status"></p>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-primary btn-sm" id="aceptar-ficha">Aceptar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<style>
    #mesas-pedido {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(7.4rem, 1fr));
        gap: .5rem;
    }
    .mesa-pedido {
        width: 100%;
        min-height: 5.75rem;
        height: auto;
        color: #fff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .15rem;
        line-height: 1.15;
        padding: .45rem .3rem;
        white-space: normal;
    }
    .mesa-pedido .mesa-num { font-weight: 700; font-size: 1rem; }
    .mesa-pedido .mesa-total { font-weight: 700; font-size: .95rem; }
    .mesa-pedido .mesa-hora { font-size: .8rem; }
    .mesa-libre { background: #198754; border-color: #198754; }
    .mesa-ocupado { background: #dc3545; border-color: #dc3545; }
    .mesa-cuenta { background: #7ec8e3; border-color: #5eb4d4; color: #083344; }
    .mesa-abierta-barra {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding-bottom: .75rem;
    }
    .mesa-abierta-titulo { flex: 1 1 auto; min-width: 0; }
    .mesa-abierta-total { font-size: 1.15rem; font-weight: 700; white-space: nowrap; }
    .volver-esc { display: none; }
    #extraer-platos { margin-left: auto; width: 1.75rem; height: 1.75rem; padding: 0; line-height: 1; }
    #abrir-sala { min-width: 0; }
    #sala-actual { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #titulo-pagina, .app-content-header { display: none; }
    #cerrar-mesa, #abrir-impresora, #comanda, #precuenta {
        flex: 0 0 auto;
        width: 1.75rem;
        height: 1.75rem;
        padding: 0;
        line-height: 1;
    }
    #nota-venta {
        flex: 0 0 auto;
        height: 1.75rem;
        padding: 0 .55rem;
        line-height: 1;
        white-space: nowrap;
    }
    .modal-ficha-plato {
        width: calc(100% - 1.5rem);
        max-width: 72rem;
        height: calc(100vh - 2rem);
        height: calc(100dvh - 2rem);
        margin: 1rem auto;
    }
    .modal-ficha-plato .modal-content { height: 100%; }
    .modal-ficha-plato .modal-header { padding: .35rem .75rem; }
    .modal-ficha-plato .modal-title { font-size: 1rem; line-height: 1.25; }
    .modal-ficha-plato .modal-body {
        display: flex;
        flex-direction: column;
        min-height: 0;
        padding: .35rem .75rem .75rem;
    }
    #fichas-plato .nav-link { padding: .28rem .7rem; font-size: .875rem; line-height: 1.25; }
    .ficha-opciones { display: flex; flex-direction: column; gap: .35rem; padding-top: .5rem; }
    .ficha-opciones .form-check { margin: 0; min-height: 1.5rem; }
    #fichas-plato-contenido { flex: 1 1 auto; min-height: 0; overflow: auto; }
    .modal-platos {
        max-width: 72rem;
        width: calc(100% - 1.5rem);
        height: calc(100vh - 1.5rem);
        margin: .75rem auto;
    }
    .modal-platos .modal-content { height: 100%; }
    .modal-platos .modal-body { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    .platos-lista { flex: 1 1 auto; min-height: 0; overflow: auto; outline: none; }
    #plato-buscar { text-transform: uppercase; font-size: 16px; }
    #impresora-url { text-transform: none !important; }
    #modal-impresora .modal-dialog {
        margin: .4rem auto;
        max-height: calc(100dvh - .8rem);
    }
    #modal-impresora .modal-content { max-height: calc(100dvh - .8rem); }
    #modal-impresora .modal-header { padding: .2rem .65rem; }
    #modal-impresora .modal-title { font-size: .95rem; line-height: 1.15; }
    #modal-impresora .btn-close { padding: .35rem; }
    #modal-impresora .modal-body { padding: .35rem .65rem .25rem; }
    #modal-impresora .impresora-ayuda {
        font-size: .75rem;
        line-height: 1.2;
        margin-bottom: .35rem;
    }
    #modal-impresora .form-label { margin-bottom: .05rem; font-size: .8rem; }
    #modal-impresora .form-select,
    #modal-impresora .form-control { margin-bottom: .3rem; }
    #modal-impresora .modal-footer { padding: .3rem .65rem; }
    #modal-platos .plato-precio { width: 5.5rem; white-space: nowrap; }
    .platos-lista thead th { position: sticky; top: 0; z-index: 1; background: var(--bs-body-bg); }
    #modal-platos tr.activa > td { background: color-mix(in srgb, var(--bs-primary) 16%, transparent); }
    #modal-platos tr { cursor: pointer; }
    .mesa-linea {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .25rem .5rem;
        padding: .2rem 0;
        border-bottom: 2px solid #868e96;
    }
    .mesa-linea-cant { display: flex; align-items: center; gap: .25rem; flex: 0 0 auto; }
    .mesa-linea-cant .btn { width: 1.75rem; height: 1.75rem; padding: 0; font-size: .85rem; line-height: 1; }
    .mesa-linea-numero { min-width: 1.6rem; text-align: center; font-size: 1.05rem; font-weight: 400; }
    .mesa-linea-nombre, .mesa-linea-cuerpo { flex: 1 1 auto; min-width: 0; font-size: 1.05rem; }
    .mesa-linea-topes { font-size: .85rem; }
    .mesa-linea-cabecera {
        display: flex;
        justify-content: flex-end;
        gap: .75rem;
        font-size: .75rem;
        padding-bottom: .15rem;
    }
    .mesa-linea-montos {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        gap: .75rem;
        margin-left: auto;
        flex-wrap: nowrap;
    }
    .mesa-linea-cabecera span,
    .mesa-linea-precio,
    .mesa-linea-importe { width: 5.5rem; text-align: right; white-space: nowrap; font-weight: 400; }
    @media (max-width: 768px) {
        .toma-pedidos .card-header,
        .toma-pedidos .card-body { padding: .6rem; }
        .app-content-header { padding-bottom: 0; }
        .app-content-header .breadcrumb { display: none; }
        #titulo-pagina { font-size: 1.15rem; }
        .mesa-abierta-barra { flex-wrap: wrap; }
        .mesa-linea { flex-direction: column; align-items: stretch; gap: .2rem; }
        .mesa-linea-cabecera { display: none; }
        .mesa-linea-cuerpo { display: contents; }
        .mesa-linea-cant,
        .mesa-linea-plato,
        .mesa-linea-topes,
        .mesa-linea-montos { width: 100%; flex: 0 0 auto; }
        .mesa-linea-plato { white-space: normal; }
        .mesa-linea-montos { margin-left: 0; justify-content: flex-end; }
        .mesa-linea-cabecera span,
        .mesa-linea-precio,
        .mesa-linea-importe { width: 4.6rem; font-size: .85rem; }
        .modal-platos { max-width: none; width: 100%; height: 100%; margin: 0; }
        .modal-platos .modal-footer .btn { flex: 1; }
    }
    @media (min-width: 769px) {
        .volver-esc { display: inline; }
    }
</style>
<div class="modal fade" id="modal-impresora" tabindex="-1" aria-hidden="true" aria-labelledby="modal-impresora-titulo">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title mb-0" id="modal-impresora-titulo">Impresora</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="text-body-secondary impresora-ayuda">Esta PC imprime por XAMPP. Desde la nube se usa el print server del WiFi.</p>
                <label class="form-label" for="impresora-modo">Como imprimir</label>
                <select class="form-select form-select-sm" id="impresora-modo">
                    <option value="auto">Automatico</option>
                    <option value="local">Print server de esta PC</option>
                    <option value="red">Print server del WiFi</option>
                </select>
                <div id="impresora-red">
                    <label class="form-label" for="impresora-url">Print server en el WiFi</label>
                    <input type="text" class="form-control form-control-sm" id="impresora-url" data-minusculas placeholder="http://192.168.1.20/printserver/api.php" autocomplete="off" autocapitalize="none" spellcheck="false">
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-1" id="probar-print">Probar conexion</button>
                </div>
                <label class="form-label" for="impresora-ip">IP de la ticketera</label>
                <input type="text" class="form-control form-control-sm" id="impresora-ip" inputmode="decimal" placeholder="192.168.1.50" autocomplete="off">
                <label class="form-label" for="impresora-puerto">Puerto</label>
                <input type="text" class="form-control form-control-sm" id="impresora-puerto" inputmode="numeric" value="9100" autocomplete="off">
                <label class="form-label" for="impresora-nombre">Nombre en Windows</label>
                <input type="text" class="form-control form-control-sm mb-0" id="impresora-nombre" placeholder="Microsoft Print to PDF" autocomplete="off">
                <p class="small mb-0 mt-1" id="impresora-aviso" role="status"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" id="guardar-impresora">Guardar</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var salas = <?= json_encode($salas, JSON_UNESCAPED_UNICODE) ?>;
    var estados = <?= json_encode($salasRestaurante['cuerpo']['estados'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var activa = <?= (int) $indiceInicial ?>;
    var lista = document.getElementById("lista-salas");
    var opciones = lista.querySelectorAll("[data-sala]");
    var grilla = document.getElementById("mesas-pedido");
    var abierta = document.getElementById("mesa-abierta");
    var tituloMesa = document.getElementById("mesa-titulo");
    var horaMesa = document.getElementById("mesa-hora");
    var totalMesa = document.getElementById("mesa-total");
    var lineasMesa = document.getElementById("mesa-lineas");
    var avisoMesa = document.getElementById("mesa-aviso");
    var actual = document.getElementById("sala-actual");
    var urlMesa = "pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=mesa&numero=";
    var urlPlatos = "pagina.php?opcion=<?= rawurlencode($opcionActual) ?>&accion=";
    var mesaNumero = 0;
    var mesaActual = null;
    var mesaEditable = false;
    var impresora = { ip: "", puerto: 9100, equipo: "", nombre: "", modo: "local", modo_guardado: "auto", print_url: "", print_token: "" };
    var idVentanaActual = Math.random().toString(36).slice(2, 14).replace(/[^A-Za-z0-9]/g, "").slice(0, 12);
    var pulsoMesa = 0;
    function idVentana() {
        return idVentanaActual;
    }
    function salaId() {
        var sala = salas[activa];
        var codigo = sala ? parseInt(sala.codigo, 10) : 0;
        return codigo > 0 ? codigo : 0;
    }
    function claveMesa(numero) {
        return String(salaId()) + "-" + String(numero);
    }
    function detenerPulso() {
        if (pulsoMesa) {
            clearInterval(pulsoMesa);
            pulsoMesa = 0;
        }
    }
    function dejarSoloLectura() {
        mesaEditable = false;
        detenerPulso();
        document.getElementById("extraer-platos").disabled = true;
        document.getElementById("comanda").classList.add("d-none");
        document.getElementById("precuenta").classList.add("d-none");
        document.getElementById("nota-venta").classList.add("d-none");
        if (mesaActual) {
            pintarLineas(mesaActual);
        }
        avisoMesa.textContent = "La mesa esta siendo atendida.";
    }
    function enviarPulso() {
        if (!mesaNumero || !mesaEditable) {
            return;
        }
        fetch(urlPlatos + "pulso-mesa", {
            method: "POST",
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({ numero: mesaNumero, ventana: idVentana(), sala: salaId() })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (datos && datos.editable === false) {
                dejarSoloLectura();
            }
        }).catch(function () {});
    }
    function iniciarPulso() {
        detenerPulso();
        pulsoMesa = setInterval(enviarPulso, 15000);
    }
    function soltarMesa() {
        detenerPulso();
        if (!mesaNumero || !mesaEditable) {
            return;
        }
        mesaEditable = false;
        var datos = JSON.stringify({ numero: mesaNumero, ventana: idVentana(), sala: salaId() });
        if (navigator.sendBeacon) {
            navigator.sendBeacon(urlPlatos + "soltar-mesa", new Blob([datos], { type: "application/json" }));
            return;
        }
        fetch(urlPlatos + "soltar-mesa", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            credentials: "same-origin",
            keepalive: true,
            body: datos
        });
    }
    var platos = [];
    var platoActivo = -1;
    var cuadro = document.getElementById("modal-salas");
    var cuadroPlatos = document.getElementById("modal-platos");
    var campoPlato = document.getElementById("plato-buscar");
    var avisoPlatos = document.getElementById("platos-aviso");
    var cuerpoPlatos = document.getElementById("platos-cuerpo");
    var listaPlatos = document.getElementById("platos-lista");
    var cuadroEliminar = document.getElementById("modal-eliminar-plato");
    var cuadroFicha = document.getElementById("modal-ficha-plato");
    var platoPorEliminar = null;
    var platoFicha = 0;
    document.body.appendChild(cuadro);
    document.body.appendChild(cuadroPlatos);
    document.body.appendChild(cuadroEliminar);
    document.body.appendChild(cuadroFicha);

    function modalSalas() {
        if (!window.bootstrap) {
            return null;
        }
        return window.bootstrap.Modal.getOrCreateInstance(cuadro);
    }

    function marcar(indice) {
        if (indice < 0) {
            indice = opciones.length - 1;
        }
        if (indice >= opciones.length) {
            indice = 0;
        }
        activa = indice;
        Array.prototype.forEach.call(opciones, function (opcion, posicion) {
            var elegido = posicion === activa;
            opcion.classList.toggle("btn-primary", elegido);
            opcion.classList.toggle("btn-outline-primary", !elegido);
            opcion.setAttribute("aria-selected", elegido ? "true" : "false");
            if (elegido && cuadro.classList.contains("show")) {
                opcion.focus();
                opcion.scrollIntoView({ block: "nearest" });
            }
        });
    }

    function dinero(valor) {
        var partes = (Number(valor) || 0).toFixed(2).split(".");
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return "S/ " + partes.join(".");
    }

    function cantidadTexto(valor) {
        var numero = Number(valor) || 0;
        if (Math.abs(numero - Math.round(numero)) < 0.0001) {
            return String(Math.round(numero));
        }
        return numero.toFixed(3).replace(/0+$/, "").replace(/\.$/, "");
    }

    function nombreEstado(estado) {
        if (estado === "cuenta") {
            return "Pidio la cuenta";
        }
        if (estado === "ocupado") {
            return "Ocupado";
        }
        return "Libre";
    }

    function datoMesa(numero) {
        var dato = estados[claveMesa(numero)];
        if (!dato || typeof dato === "string") {
            return { estado: dato || "libre", total: 0, hora: "" };
        }
        return dato;
    }

    function cerrarMesa() {
        soltarMesa();
        abierta.classList.add("d-none");
        grilla.classList.remove("d-none");
        document.getElementById("cerrar-mesa").classList.add("d-none");
        document.getElementById("abrir-sala").classList.remove("d-none");
        document.getElementById("comanda").classList.add("d-none");
        document.getElementById("precuenta").classList.add("d-none");
        document.getElementById("nota-venta").classList.add("d-none");
    }

    function marcasDeObservacion(texto) {
        var codigos = [];
        try {
            var lista = JSON.parse(texto || "");
            if (!Array.isArray(lista)) {
                return codigos;
            }
            lista.forEach(function (item) {
                if (typeof item === "string" && item) {
                    codigos.push(item);
                } else if (item && item.codigo) {
                    codigos.push(item.codigo);
                }
            });
        } catch (error) {
            return codigos;
        }
        return codigos;
    }

    function textoObservacion(texto) {
        var valor = (texto || "").trim();
        if (valor.charAt(0) !== "[") {
            return valor;
        }
        try {
            var lista = JSON.parse(valor);
            if (!Array.isArray(lista)) {
                return valor;
            }
            return lista.map(function (item) {
                if (typeof item === "string") {
                    return item;
                }
                return (item && (item.nombre || item.codigo)) || "";
            }).filter(Boolean).join(", ");
        } catch (error) {
            return valor;
        }
    }

    function prepararFicha(linea) {
        platoFicha = linea.id;
        var codigos = marcasDeObservacion(linea.observacion);
        Array.prototype.forEach.call(document.querySelectorAll("#modal-ficha-plato input[name=ficha-opcion]"), function (caja) {
            caja.checked = codigos.indexOf(caja.value) >= 0;
            caja.disabled = !mesaEditable;
        });
        var aceptar = document.getElementById("aceptar-ficha");
        if (aceptar) {
            aceptar.disabled = !mesaEditable;
        }
        var avisoFicha = document.getElementById("ficha-aviso");
        if (avisoFicha) {
            avisoFicha.textContent = "";
        }
    }

    function actualizarNotaVenta() {
        var cuenta = mesaEditable && mesaActual && mesaActual.estado === "cuenta" && mesaActual.lineas && mesaActual.lineas.length > 0;
        document.getElementById("nota-venta").classList.toggle("d-none", !cuenta);
    }

    function pintarLineas(mesa) {
        mesaActual = mesa;
        actualizarNotaVenta();
        tituloMesa.textContent = "Mesa " + mesa.numero;
        horaMesa.textContent = mesa.hora ? "Hora de envio " + mesa.hora : nombreEstado(mesa.estado);
        totalMesa.textContent = mesa.estado === "libre" ? "" : dinero(mesa.total);
        lineasMesa.innerHTML = "";
        avisoMesa.textContent = "";
        if (mesa.lineas && mesa.lineas.length > 0) {
            var cabecera = document.createElement("div");
            cabecera.className = "mesa-linea-cabecera";
            cabecera.innerHTML = "<span>Precio</span><span>Total</span>";
            lineasMesa.appendChild(cabecera);
        }
        if (!mesa.lineas || mesa.lineas.length === 0) {
            var vacio = document.createElement("p");
            vacio.className = "text-body-secondary mb-0";
            vacio.textContent = "Esta mesa esta libre.";
            lineasMesa.appendChild(vacio);
            return;
        }
        mesa.lineas.forEach(function (linea) {
            var fila = document.createElement("div");
            fila.className = "mesa-linea";
            var cant = document.createElement("div");
            cant.className = "mesa-linea-cant";
            var menos = document.createElement("button");
            menos.type = "button";
            menos.className = "btn btn-outline-secondary btn-sm";
            menos.textContent = "−";
            menos.setAttribute("aria-label", "Disminuir");
            menos.disabled = !mesaEditable || mesa.estado === "cuenta" || linea.enviado || Number(linea.cantidad) <= 1;
            menos.addEventListener("click", function () {
                cambiarCantidad(linea.id, Number(linea.cantidad) - 1);
            });
            var numeroCantidad = document.createElement("span");
            numeroCantidad.className = "mesa-linea-numero";
            numeroCantidad.textContent = cantidadTexto(linea.cantidad);
            var mas = document.createElement("button");
            mas.type = "button";
            mas.className = "btn btn-outline-secondary btn-sm";
            mas.textContent = "+";
            mas.disabled = !mesaEditable || mesa.estado === "cuenta" || linea.enviado;
            mas.setAttribute("aria-label", "Agregar");
            mas.addEventListener("click", function () {
                cambiarCantidad(linea.id, Number(linea.cantidad) + 1);
            });
            var quitar = document.createElement("button");
            quitar.type = "button";
            quitar.className = "btn btn-outline-danger btn-sm";
            quitar.disabled = !mesaEditable || mesa.estado === "cuenta";
            quitar.setAttribute("aria-label", "Eliminar");
            quitar.innerHTML = "<i class=\"bi bi-trash\" aria-hidden=\"true\"></i>";
            quitar.addEventListener("click", function () {
                platoPorEliminar = { id: linea.id, nombre: linea.descripcion };
                document.getElementById("texto-eliminar-plato").textContent = "¿Desea eliminar " + linea.descripcion + "?";
                if (window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(cuadroEliminar).show();
                }
            });
            var ficha = document.createElement("button");
            ficha.type = "button";
            ficha.className = "btn btn-outline-secondary btn-sm";
            ficha.disabled = !mesaEditable || mesa.estado === "cuenta" || linea.enviado;
            ficha.setAttribute("aria-label", "Fichas");
            ficha.innerHTML = "<i class=\"bi bi-layout-text-window\" aria-hidden=\"true\"></i>";
            ficha.addEventListener("click", function () {
                document.getElementById("ficha-plato-titulo").textContent = linea.descripcion;
                prepararFicha(linea);
                if (window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(cuadroFicha, { focus: false }).show();
                }
            });
            cant.appendChild(menos);
            cant.appendChild(numeroCantidad);
            cant.appendChild(mas);
            cant.appendChild(ficha);
            cant.appendChild(quitar);
            var cuerpo = document.createElement("div");
            cuerpo.className = "mesa-linea-cuerpo";
            var nombre = document.createElement("div");
            nombre.className = "mesa-linea-plato";
            nombre.textContent = linea.descripcion;
            cuerpo.appendChild(nombre);
            var topes = textoObservacion(linea.observacion || "");
            if (topes || linea.enviado) {
                var nota = document.createElement("div");
                nota.className = "mesa-linea-topes";
                nota.textContent = topes + (linea.enviado ? (topes ? " · Enviado" : "Enviado") : "");
                cuerpo.appendChild(nota);
            }
            var montos = document.createElement("div");
            montos.className = "mesa-linea-montos";
            var precio = document.createElement("div");
            precio.className = "mesa-linea-precio";
            precio.textContent = dinero(linea.precio);
            var importe = document.createElement("div");
            importe.className = "mesa-linea-importe";
            importe.textContent = dinero(linea.importe);
            montos.appendChild(precio);
            montos.appendChild(importe);
            fila.appendChild(cant);
            fila.appendChild(cuerpo);
            fila.appendChild(montos);
            lineasMesa.appendChild(fila);
        });
    }

    function abrirMesa(numero) {
        detenerPulso();
        document.getElementById("aviso-sala").textContent = "";
        mesaNumero = numero;
        mesaEditable = false;
        document.getElementById("cerrar-mesa").classList.remove("d-none");
        document.getElementById("abrir-sala").classList.add("d-none");
        document.getElementById("comanda").classList.add("d-none");
        document.getElementById("precuenta").classList.add("d-none");
        document.getElementById("nota-venta").classList.add("d-none");
        document.getElementById("extraer-platos").disabled = true;
        grilla.classList.add("d-none");
        abierta.classList.remove("d-none");
        tituloMesa.textContent = "Mesa " + numero;
        horaMesa.textContent = "Cargando...";
        totalMesa.textContent = "";
        avisoMesa.textContent = "";
        lineasMesa.innerHTML = "";
        fetch(urlMesa + encodeURIComponent(numero) + "&ventana=" + encodeURIComponent(idVentana()) + "&sala=" + encodeURIComponent(salaId()), {
            headers: { Accept: "application/json" },
            credentials: "same-origin"
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (!datos || !datos.ok || !datos.mesa) {
                horaMesa.textContent = (datos && datos.mensaje) ? datos.mensaje : "No se pudo abrir la mesa.";
                return;
            }
            mesaEditable = datos.mesa.editable === true;
            pintarLineas(datos.mesa);
            document.getElementById("extraer-platos").disabled = !mesaEditable;
            document.getElementById("comanda").classList.toggle("d-none", !mesaEditable);
            document.getElementById("precuenta").classList.toggle("d-none", !mesaEditable);
            if (!mesaEditable) {
                avisoMesa.textContent = datos.mesa.aviso || "La mesa esta siendo atendida.";
            } else {
                iniciarPulso();
            }
        }).catch(function () {
            horaMesa.textContent = "No se pudo abrir la mesa.";
        });
    }

    function pintarMesas() {
        var sala = salas[activa];
        var total = Number(sala.mesas) || 0;
        actual.textContent = sala.nombre;
        cerrarMesa();
        document.getElementById("aviso-sala").textContent = "";
        grilla.innerHTML = "";
        var numero;
        for (numero = 1; numero <= total; numero++) {
            (function (n) {
                var dato = datoMesa(n);
                var mesa = document.createElement("button");
                mesa.type = "button";
                mesa.className = "btn mesa-pedido mesa-" + dato.estado;
                var etiqueta = document.createElement("span");
                etiqueta.className = "mesa-num";
                etiqueta.textContent = "Mesa " + n;
                mesa.appendChild(etiqueta);
                if (dato.estado !== "libre") {
                    var importe = document.createElement("span");
                    importe.className = "mesa-total";
                    importe.textContent = dinero(dato.total);
                    mesa.appendChild(importe);
                    if (dato.hora) {
                        var hora = document.createElement("span");
                        hora.className = "mesa-hora";
                        hora.textContent = dato.hora;
                        mesa.appendChild(hora);
                    }
                }
                mesa.title = nombreEstado(dato.estado);
                mesa.setAttribute("data-mesa", String(n));
                mesa.addEventListener("click", function () {
                    abrirMesa(n);
                });
                grilla.appendChild(mesa);
            })(numero);
        }
        if (total === 0) {
            var vacio = document.createElement("p");
            vacio.className = "text-body-secondary mb-0";
            vacio.textContent = "Esta sala no tiene mesas.";
            grilla.appendChild(vacio);
        }
    }

    function elegir() {
        pintarMesas();
        var modal = modalSalas();
        if (modal) {
            modal.hide();
        }
    }

    cuadro.addEventListener("show.bs.modal", function () {
        marcar(activa);
    });
    cuadro.addEventListener("shown.bs.modal", function () {
        marcar(activa);
    });
    cuadro.addEventListener("keydown", function (evento) {
        if (evento.key === "ArrowDown" || evento.key === "ArrowRight") {
            evento.preventDefault();
            marcar(activa + 1);
        } else if (evento.key === "ArrowUp" || evento.key === "ArrowLeft") {
            evento.preventDefault();
            marcar(activa - 1);
        } else if (evento.key === "Enter") {
            evento.preventDefault();
            evento.stopPropagation();
            elegir();
        }
    });
    Array.prototype.forEach.call(opciones, function (opcion) {
        opcion.addEventListener("click", function () {
            marcar(parseInt(opcion.getAttribute("data-sala"), 10) || 0);
            elegir();
        });
    });
    function guardarLinea(accion, cuerpo, alTerminar) {
        if (!mesaEditable) {
            avisoMesa.textContent = "La mesa esta siendo atendida.";
            if (alTerminar) {
                alTerminar(false);
            }
            return;
        }
        cuerpo.ventana = idVentana();
        cuerpo.sala = salaId();
        avisoMesa.textContent = "";
        fetch(urlPlatos + accion, {
            method: "POST",
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            credentials: "same-origin",
            body: JSON.stringify(cuerpo)
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (!datos || !datos.ok || !datos.mesa) {
                avisoMesa.textContent = (datos && datos.mensaje) ? datos.mensaje : "No se pudo actualizar el pedido.";
                if (alTerminar) {
                    alTerminar(false);
                }
                return;
            }
            pintarLineas(datos.mesa);
            recordarMesa(datos.mesa);
            if (alTerminar) {
                alTerminar(true);
            }
        }).catch(function () {
            avisoMesa.textContent = "No se pudo actualizar el pedido.";
            if (alTerminar) {
                alTerminar(false);
            }
        });
    }

    function cambiarCantidad(item, cantidad) {
        if (!mesaEditable || cantidad < 1 || (mesaActual && mesaActual.estado === "cuenta")) {
            return;
        }
        guardarLinea("cantidad", { numero: mesaNumero, item: item, cantidad: cantidad });
    }

    function modalPlatos() {
        if (!window.bootstrap) {
            return null;
        }
        return window.bootstrap.Modal.getOrCreateInstance(cuadroPlatos, { focus: false });
    }

    function recordarMesa(mesa) {
        estados[claveMesa(mesa.numero)] = {
            estado: mesa.estado,
            total: mesa.total,
            hora: mesa.hora
        };
        var boton = grilla.querySelector('[data-mesa="' + mesa.numero + '"]');
        if (!boton) {
            return;
        }
        boton.className = "btn mesa-pedido mesa-" + mesa.estado;
        boton.querySelectorAll(".mesa-total, .mesa-hora").forEach(function (nodo) {
            nodo.remove();
        });
        if (mesa.estado === "libre") {
            return;
        }
        var importe = document.createElement("span");
        importe.className = "mesa-total";
        importe.textContent = dinero(mesa.total);
        boton.appendChild(importe);
        if (mesa.hora) {
            var hora = document.createElement("span");
            hora.className = "mesa-hora";
            hora.textContent = mesa.hora;
            boton.appendChild(hora);
        }
    }

    function pintarPlatos(lista, aviso) {
        platos = lista || [];
        platoActivo = platos.length > 0 ? 0 : -1;
        cuerpoPlatos.innerHTML = "";
        avisoPlatos.textContent = aviso || "";
        platos.forEach(function (plato, indice) {
            var fila = document.createElement("tr");
            fila.setAttribute("data-indice", String(indice));
            var marca = document.createElement("td");
            marca.textContent = plato.marcado ? "✓" : "";
            var nombre = document.createElement("td");
            nombre.textContent = plato.descripcion || "";
            var precio = document.createElement("td");
            precio.className = "text-end plato-precio";
            precio.textContent = dinero(plato.precio);
            fila.appendChild(marca);
            fila.appendChild(nombre);
            fila.appendChild(precio);
            fila.addEventListener("click", function () {
                platoActivo = indice;
                marcarFilaPlato();
                if (window.matchMedia("(max-width: 768px)").matches) {
                    alternarPlato();
                }
            });
            cuerpoPlatos.appendChild(fila);
        });
        marcarFilaPlato();
    }

    function marcarFilaPlato() {
        Array.prototype.forEach.call(cuerpoPlatos.querySelectorAll("tr"), function (fila, indice) {
            var elegido = indice === platoActivo;
            fila.classList.toggle("activa", elegido);
            if (elegido) {
                fila.scrollIntoView({ block: "nearest" });
            }
        });
    }

    function alternarPlato() {
        if (platoActivo < 0 || !platos[platoActivo]) {
            return;
        }
        platos[platoActivo].marcado = !platos[platoActivo].marcado;
        var fila = cuerpoPlatos.querySelectorAll("tr")[platoActivo];
        if (fila) {
            fila.firstChild.textContent = platos[platoActivo].marcado ? "✓" : "";
        }
        avisoPlatos.textContent = "";
    }

    function buscarPlatos(llevarFoco) {
        avisoPlatos.textContent = "";
        fetch(urlPlatos + "buscar-platos&q=" + encodeURIComponent(campoPlato.value), {
            headers: { Accept: "application/json" },
            credentials: "same-origin"
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (!datos || !datos.ok) {
                pintarPlatos([], (datos && datos.mensaje) ? datos.mensaje : "No se pudo buscar los platos.");
                return;
            }
            var lista = datos.platos || [];
            pintarPlatos(lista, lista.length === 0 ? "No hay platos para mostrar." : "");
            if (llevarFoco && lista.length > 0) {
                listaPlatos.focus();
            }
        }).catch(function () {
            pintarPlatos([], "No se pudo leer la busqueda.");
        });
    }

    function extraerMarcados() {
        if (!mesaEditable) {
            return;
        }
        var elegidos = platos.filter(function (plato) { return plato.marcado; });
        if (elegidos.length === 0 && platoActivo >= 0 && platos[platoActivo]) {
            elegidos.push(platos[platoActivo]);
        }
        if (elegidos.length === 0) {
            avisoPlatos.textContent = "Marca al menos un plato.";
            return;
        }
        avisoPlatos.textContent = "";
        var boton = document.getElementById("platos-extraer");
        boton.disabled = true;
        fetch(urlPlatos + "extraer-platos", {
            method: "POST",
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({
                ventana: idVentana(),
                numero: mesaNumero,
                sala: salaId(),
                platos: elegidos.map(function (plato) {
                    return { articulo: plato.id, unidad: plato.unidadId };
                })
            })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            boton.disabled = false;
            if (!datos || !datos.ok || !datos.mesa) {
                avisoPlatos.textContent = (datos && datos.mensaje) ? datos.mensaje : "No se pudieron extraer los platos.";
                return;
            }
            pintarLineas(datos.mesa);
            recordarMesa(datos.mesa);
            var modal = modalPlatos();
            if (modal) {
                modal.hide();
            }
        }).catch(function () {
            boton.disabled = false;
            avisoPlatos.textContent = "No se pudieron extraer los platos.";
        });
    }

    document.getElementById("aceptar-ficha").addEventListener("click", function () {
        if (!mesaEditable || !platoFicha || (mesaActual && mesaActual.estado === "cuenta")) {
            return;
        }
        var opciones = [];
        Array.prototype.forEach.call(document.querySelectorAll("#modal-ficha-plato input[name=ficha-opcion]:checked"), function (caja) {
            opciones.push(caja.value);
        });
        var boton = document.getElementById("aceptar-ficha");
        boton.disabled = true;
        guardarLinea("guardar-observacion", { numero: mesaNumero, item: platoFicha, opciones: opciones }, function (bien) {
            boton.disabled = !mesaEditable;
            var avisoFicha = document.getElementById("ficha-aviso");
            if (!bien) {
                if (avisoFicha) {
                    avisoFicha.textContent = avisoMesa.textContent;
                }
                return;
            }
            if (window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(cuadroFicha).hide();
            }
        });
    });
    document.getElementById("aceptar-eliminar-plato").addEventListener("click", function () {
        var plato = platoPorEliminar;
        platoPorEliminar = null;
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(cuadroEliminar).hide();
        }
        if (mesaActual && mesaActual.estado === "cuenta") {
            avisoMesa.textContent = "La mesa ya pidio la cuenta. No se puede eliminar.";
            return;
        }
        if (!mesaEditable || !plato) {
            return;
        }
        guardarLinea("eliminar-plato", { numero: mesaNumero, item: plato.id });
    });
    document.getElementById("cerrar-mesa").addEventListener("click", cerrarMesa);

    function enfocarBusqueda() {
        campoPlato.focus();
        var largo = campoPlato.value.length;
        if (typeof campoPlato.setSelectionRange === "function") {
            campoPlato.setSelectionRange(largo, largo);
        }
    }

    document.getElementById("extraer-platos").addEventListener("click", function () {
        if (!mesaEditable) {
            return;
        }
        campoPlato.value = "";
        pintarPlatos([], "");
        var modal = modalPlatos();
        if (modal) {
            modal.show();
        }
        enfocarBusqueda();
    });
    cuadroPlatos.addEventListener("shown.bs.modal", function () {
        enfocarBusqueda();
        setTimeout(enfocarBusqueda, 0);
        setTimeout(enfocarBusqueda, 120);
    });
    campoPlato.addEventListener("input", function () {
        var inicio = campoPlato.selectionStart;
        var fin = campoPlato.selectionEnd;
        var mayusculas = campoPlato.value.toUpperCase();
        if (mayusculas !== campoPlato.value) {
            campoPlato.value = mayusculas;
            if (inicio !== null && fin !== null) {
                campoPlato.setSelectionRange(inicio, fin);
            }
        }
    });
    campoPlato.addEventListener("keydown", function (evento) {
        if (evento.key !== "Enter") {
            return;
        }
        evento.preventDefault();
        evento.stopPropagation();
        buscarPlatos(true);
    });
    document.getElementById("plato-lupa").addEventListener("click", function () {
        buscarPlatos(true);
    });
    document.getElementById("platos-extraer").addEventListener("click", extraerMarcados);
    cuadroPlatos.addEventListener("keydown", function (evento) {
        var enBusqueda = evento.target === campoPlato;
        if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
            evento.preventDefault();
            evento.stopPropagation();
            if (enBusqueda && evento.key === "ArrowUp") {
                return;
            }
            if (enBusqueda && evento.key === "ArrowDown") {
                if (platoActivo < 0) {
                    platoActivo = 0;
                }
                marcarFilaPlato();
                listaPlatos.focus();
                return;
            }
            if (evento.key === "ArrowUp" && platoActivo <= 0) {
                campoPlato.focus();
                return;
            }
            platoActivo += evento.key === "ArrowDown" ? 1 : -1;
            if (platoActivo < 0) {
                platoActivo = 0;
            }
            if (platoActivo >= platos.length) {
                platoActivo = platos.length - 1;
            }
            marcarFilaPlato();
            return;
        }
        if (evento.key === "Enter" && !enBusqueda && !(evento.target && evento.target.tagName === "BUTTON")) {
            evento.preventDefault();
            evento.stopPropagation();
            extraerMarcados();
            return;
        }
        if ((evento.key === " " || evento.key === "Spacebar") && !enBusqueda && !(evento.target && evento.target.tagName === "BUTTON")) {
            evento.preventDefault();
            evento.stopPropagation();
            alternarPlato();
        }
    });
    document.addEventListener("keydown", function (evento) {
        if (evento.key !== "Escape" || evento.repeat || evento.altKey || evento.ctrlKey || evento.metaKey) {
            return;
        }
        if (document.querySelector(".modal.show") || abierta.classList.contains("d-none")) {
            return;
        }
        evento.preventDefault();
        evento.stopImmediatePropagation();
        cerrarMesa();
    }, true);
    function lineasNuevas() {
        var lineas = (mesaActual && mesaActual.lineas) ? mesaActual.lineas : [];
        return lineas.filter(function (linea) {
            return !linea.enviado;
        });
    }

    function textoComanda() {
        var lineas = lineasNuevas();
        var ahora = new Date();
        var fecha = ahora.toLocaleString("es-PE", { hour12: false });
        var texto = "COMANDA\nMesa " + mesaNumero + "\n";
        if (salas[activa]) {
            texto += salas[activa].nombre + "\n";
        }
        texto += fecha + "\n" + reglaTicket() + "\n";
        lineas.forEach(function (linea) {
            texto += linea.cantidad + " " + linea.descripcion + "\n";
            var nota = textoObservacion(linea.observacion || "");
            if (nota) {
                texto += "  " + nota + "\n";
            }
        });
        return texto;
    }

    function filaTicket(izq, der) {
        var ancho = 29;
        der = String(der);
        izq = String(izq);
        if (der.length >= ancho) {
            return der.slice(0, ancho);
        }
        if (izq.length > ancho - der.length - 1) {
            izq = izq.slice(0, ancho - der.length - 1);
        }
        while (izq.length + der.length < ancho) {
            izq += " ";
        }
        return izq + der;
    }

    function reglaTicket() {
        return "-----------------------------";
    }

    function lineaEscritura() {
        return "_____________________________";
    }

    function textoPrecuenta() {
        var lineas = (mesaActual && mesaActual.lineas) ? mesaActual.lineas : [];
        var ahora = new Date();
        var fecha = ahora.toLocaleString("es-PE", { hour12: false });
        var texto = "PRECUENTA\nMesa " + mesaNumero + "\n";
        if (salas[activa]) {
            texto += salas[activa].nombre + "\n";
        }
        texto += fecha + "\n" + reglaTicket() + "\n";
        texto += filaTicket("Precio", "Importe") + "\n";
        lineas.forEach(function (linea) {
            texto += cantidadTexto(linea.cantidad) + " " + linea.descripcion + "\n";
            texto += filaTicket("  " + dinero(linea.precio), dinero(linea.importe)) + "\n";
        });
        texto += reglaTicket() + "\n";
        texto += filaTicket("TOTAL", dinero(mesaActual ? mesaActual.total : 0)) + "\n";
        texto += "\n\n";
        texto += "RUC: " + lineaEscritura().slice(5) + "\n";
        texto += "\n";
        texto += "Razon social:\n";
        texto += lineaEscritura() + "\n";
        texto += "\n";
        texto += "WhatsApp:\n";
        texto += lineaEscritura() + "\n";
        texto += "\n\n";
        return texto;
    }

    function enviarPrecuenta() {
        if (!mesaEditable) {
            avisoMesa.textContent = "La mesa esta siendo atendida.";
            return;
        }
        var lineas = (mesaActual && mesaActual.lineas) ? mesaActual.lineas : [];
        if (lineas.length === 0) {
            avisoMesa.textContent = "No hay platos para la precuenta.";
            return;
        }
        var destino = datosImpresora();
        avisoMesa.textContent = "Enviando...";
        fetch(urlPlatos + "enviar-precuenta", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({
                texto: textoPrecuenta(),
                numero: mesaNumero,
                sala: salaId(),
                ventana: idVentana(),
                nombre: destino.nombre,
                ip: destino.ip,
                puerto: destino.puerto
            })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (datos && datos.ok && datos.mesa) {
                pintarLineas(datos.mesa);
                recordarMesa(datos.mesa);
            }
            if (datos && datos.ok) {
                avisoMesa.textContent = "Precuenta enviada.";
                return;
            }
            avisoMesa.textContent = (datos && (datos.mensaje || datos.error)) ? (datos.mensaje || datos.error) : "No se pudo imprimir la precuenta.";
        }).catch(function () {
            avisoMesa.textContent = "No se pudo enviar la precuenta al print server.";
        });
    }

    function datosImpresora() {
        return {
            nombre: (document.getElementById("impresora-nombre").value || impresora.nombre || "Microsoft Print to PDF").trim(),
            ip: (document.getElementById("impresora-ip").value || impresora.ip || "").trim(),
            puerto: parseInt(document.getElementById("impresora-puerto").value || impresora.puerto || 9100, 10) || 9100
        };
    }

    function urlPrintRed() {
        var url = (document.getElementById("impresora-url").value || impresora.print_url || "").trim().replace(/\/$/, "");
        if (!url) {
            return "";
        }
        return url + (url.indexOf("?") >= 0 ? "&" : "?") + "action=";
    }

    function modoActivo() {
        var elegido = document.getElementById("impresora-modo").value;
        if (elegido === "local" || elegido === "red") {
            return elegido;
        }
        return impresora.modo === "red" ? "red" : "local";
    }

    function mostrarModoPrint() {
        var modo = document.getElementById("impresora-modo").value;
        document.getElementById("impresora-red").classList.toggle("d-none", modo === "local");
    }

    function avisarComanda(datos, falloRed) {
        if (falloRed) {
            avisoMesa.textContent = "No se llego al print server del WiFi. La PC tiene que estar encendida y este navegador en esa red.";
            return;
        }
        if (datos && datos.ok) {
            avisoMesa.textContent = "Comanda enviada.";
            return;
        }
        avisoMesa.textContent = (datos && (datos.mensaje || datos.error)) ? (datos.mensaje || datos.error) : "No se pudo imprimir.";
    }

    function enviarAlPrint(base, destino) {
        var cuerpo = {
            type: "text",
            content: textoComanda(),
            title: "Comanda",
            escpos: true,
            cut: true,
            printer: destino.nombre
        };
        if (destino.ip) {
            cuerpo.host = destino.ip;
            cuerpo.port = destino.puerto;
        }
        return fetch(base + "print", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-Print-Token": (impresora.print_token || "").trim()
            },
            body: JSON.stringify(cuerpo)
        }).then(function (respuesta) {
            return respuesta.json();
        });
    }

    function enviarComanda() {
        if (!mesaEditable) {
            avisoMesa.textContent = "La mesa esta siendo atendida.";
            return;
        }
        var nuevas = lineasNuevas();
        if (nuevas.length === 0) {
            avisoMesa.textContent = "No hay platos nuevos para imprimir.";
            return;
        }
        var destino = datosImpresora();
        avisoMesa.textContent = "Enviando...";
        fetch(urlPlatos + "enviar-comanda", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({
                texto: textoComanda(),
                numero: mesaNumero,
                sala: salaId(),
                ventana: idVentana(),
                items: nuevas.map(function (linea) { return linea.id; }),
                nombre: destino.nombre,
                ip: destino.ip,
                puerto: destino.puerto
            })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (datos && datos.ok && datos.mesa) {
                pintarLineas(datos.mesa);
                recordarMesa(datos.mesa);
            }
            avisarComanda(datos, false);
        }).catch(function () {
            avisoMesa.textContent = "No se pudo enviar la comanda al print server.";
        });
    }

    function llenarImpresora(datos) {
        impresora = datos || impresora;
        document.getElementById("impresora-ip").value = impresora.ip || "";
        document.getElementById("impresora-puerto").value = impresora.puerto || 9100;
        document.getElementById("impresora-nombre").value = impresora.nombre || "";
        document.getElementById("impresora-modo").value = impresora.modo_guardado || "auto";
        document.getElementById("impresora-url").value = (impresora.print_url || "").toLowerCase();
        mostrarModoPrint();
    }

    function modalNotaVenta() {
        var cuadroNota = document.getElementById("modal-nota-venta");
        if (!window.bootstrap || !cuadroNota) {
            return null;
        }
        return window.bootstrap.Modal.getOrCreateInstance(cuadroNota, { focus: false });
    }

    function enviarNotaVenta() {
        if (!mesaEditable || !mesaActual || mesaActual.estado !== "cuenta") {
            avisoMesa.textContent = "La nota de venta aparece cuando la mesa pidio la cuenta.";
            return;
        }
        var modal = modalNotaVenta();
        if (!modal) {
            return;
        }
        document.getElementById("texto-nota-venta").textContent = "Mesa " + mesaNumero + " por " + dinero(mesaActual.total) + ". La mesa queda libre.";
        modal.show();
    }

    function generarNotaVenta() {
        var boton = document.getElementById("aceptar-nota-venta");
        var modal = modalNotaVenta();
        boton.disabled = true;
        avisoMesa.textContent = "Generando nota de venta...";
        fetch(urlPlatos + "nota-venta", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({ numero: mesaNumero, ventana: idVentana(), sala: salaId() })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            boton.disabled = false;
            if (modal) {
                modal.hide();
            }
            if (datos && datos.ok && datos.mesa) {
                recordarMesa(datos.mesa);
                cerrarMesa();
                var aviso = document.getElementById("aviso-sala");
                aviso.className = "small text-success mb-2";
                aviso.textContent = datos.mensaje || "Nota de venta generada. La mesa quedo libre.";
                return;
            }
            avisoMesa.textContent = (datos && (datos.mensaje || datos.error)) ? (datos.mensaje || datos.error) : "No se pudo generar la nota de venta.";
        }).catch(function () {
            boton.disabled = false;
            if (modal) {
                modal.hide();
            }
            avisoMesa.textContent = "No se pudo generar la nota de venta.";
        });
    }

    document.getElementById("comanda").addEventListener("click", enviarComanda);
    document.getElementById("precuenta").addEventListener("click", enviarPrecuenta);
    document.getElementById("nota-venta").addEventListener("click", enviarNotaVenta);
    document.getElementById("aceptar-nota-venta").addEventListener("click", generarNotaVenta);
    document.getElementById("impresora-modo").addEventListener("change", mostrarModoPrint);
    document.getElementById("probar-print").addEventListener("click", function () {
        var aviso = document.getElementById("impresora-aviso");
        var base = urlPrintRed();
        if (!base) {
            aviso.textContent = "Falta la direccion del print server en el WiFi.";
            return;
        }
        aviso.textContent = "Probando...";
        fetch(base + "health", { headers: { Accept: "application/json" } }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            aviso.textContent = (datos && datos.ok) ? "El print server del WiFi responde." : "El print server no respondio.";
        }).catch(function () {
            aviso.textContent = "No se llego al print server. Revisa que esta PC este encendida y el navegador este en el mismo WiFi.";
        });
    });
    document.getElementById("guardar-impresora").addEventListener("click", function () {
        var aviso = document.getElementById("impresora-aviso");
        aviso.textContent = "";
        fetch(urlPlatos + "guardar-impresora", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({
                ip: document.getElementById("impresora-ip").value.trim(),
                puerto: document.getElementById("impresora-puerto").value.trim(),
                equipo: "",
                nombre: document.getElementById("impresora-nombre").value.trim(),
                modo: document.getElementById("impresora-modo").value,
                print_url: document.getElementById("impresora-url").value.trim()
            })
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            if (!datos || !datos.ok) {
                aviso.textContent = (datos && datos.mensaje) ? datos.mensaje : "No se pudo guardar.";
                return;
            }
            llenarImpresora(datos.impresora);
            aviso.textContent = "Guardado.";
        }).catch(function () {
            aviso.textContent = "No se pudo guardar.";
        });
    });
    fetch(urlPlatos + "impresora", {
        headers: { Accept: "application/json" },
        credentials: "same-origin"
    }).then(function (respuesta) {
        return respuesta.json();
    }).then(function (datos) {
        if (datos && datos.ok && datos.impresora) {
            llenarImpresora(datos.impresora);
        }
    }).catch(function () {});
    window.addEventListener("pagehide", soltarMesa);
    marcar(activa);
    pintarMesas();
})();
</script>
<?php endif; ?>
