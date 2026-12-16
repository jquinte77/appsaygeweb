<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf" content="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
    <?php
    $nombreEmpresa = (isset($empresa) && is_string($empresa)) ? $empresa : '';
    if ($nombreEmpresa === '') {
        $conexionEmpresa = conectarSqlServer();
        if ($conexionEmpresa['ok']) {
            $nombreEmpresa = nombreDeEmpresaVisible($conexionEmpresa['conexion']);
        }
    }
    $tituloPestana = $nombreEmpresa !== '' ? $nombreEmpresa : 'Entrar';
    ?>
    <title><?= htmlspecialchars($tituloPestana, ENT_QUOTES, 'UTF-8') ?></title>
    <script>
      (() => {
        const root = document.documentElement;
        const clave = "lte-theme";
        let guardado = null;
        try {
          guardado = localStorage.getItem(clave);
        } catch {
          guardado = null;
        }
        let tema = "light";
        if (guardado === "dark" || guardado === "light") {
          tema = guardado;
        } else if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
          tema = "dark";
        }
        root.setAttribute("data-bs-theme", tema);
        root.style.colorScheme = tema;
      })();
    </script>
    <link rel="stylesheet" href="frontend/css/espera.css?v=2">
    <link rel="stylesheet" href="frontend/vendor/overlayscrollbars/overlayscrollbars.min.css">
    <link rel="stylesheet" href="frontend/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="frontend/vendor/adminlte/css/adminlte.min.css">
    <style>
        .app-sidebar .sidebar-menu > .nav-item > .nav-link {
            font-weight: 600;
        }
        .app-sidebar .nav-treeview .nav-link {
            font-weight: 400;
        }
        .app-sidebar .nav-treeview .nav-treeview {
            margin-left: .35rem;
        }
        .app-main .app-content-header {
            padding: 0.2rem 0.5rem;
        }
        .app-main .app-content-header h1,
        .app-content .card-title,
        .app-content h4,
        .app-content h4.fs-6 {
            font-size: 0.95rem !important;
            font-weight: 600;
            line-height: 1.1;
        }
        .app-main .app-content-header .breadcrumb {
            margin-bottom: 0;
            padding: 0;
            line-height: 1.15;
        }
        .lista-compacta.table > :not(caption) > * > * {
            padding: 0.15rem 0.5rem;
            line-height: 1.15;
        }
        .filtros-compactos .card-header,
        .filtros-compactos .card-body,
        .ficha-compacta .card-header,
        .ficha-compacta .card-body,
        .ficha-compacta .card-footer {
            padding: 0.45rem 0.75rem;
        }
        .filtros-compactos .form-label,
        .ficha-compacta .titulo-nuevo,
        .titulo-seccion,
        .app-main .app-content-header h1.titulo-seccion,
        .ficha-compacta .card-title.titulo-seccion {
            font-size: 0.95rem;
            font-weight: 600;
            line-height: 1.1;
            margin-bottom: 0;
        }
        .ficha-compacta .form-label {
            margin-bottom: 0.1rem;
            line-height: 1.1;
        }
        .app-content input.form-control:not([type="password"]):not([type="hidden"]),
        .app-content textarea.form-control {
            text-transform: uppercase;
        }
        .app-content input.clave-oculta {
            text-transform: none !important;
        }
        .filtros-compactos .row,
        .ficha-compacta .row {
            --bs-gutter-y: 0.35rem;
        }
        .filtros-compactos .filtro-fecha {
            flex: 0 0 9.4rem;
            width: 9.4rem;
            max-width: 50%;
        }
        .filtros-compactos .filtro-fecha .fecha-campo .form-control {
            padding-left: 0.3rem;
            padding-right: 0.3rem;
        }
        .filtros-compactos .filtro-fecha .fecha-campo .btn {
            padding-left: 0.4rem;
            padding-right: 0.4rem;
        }
        .filtros-compactos .filtro-fecha + .filtro-fecha .fecha-panel {
            left: auto;
            right: 0;
        }
        .ficha-compacta .fecha-campo {
            width: calc(10ch + 2.2rem);
            max-width: 100%;
        }
        .ficha-compacta .fecha-campo .form-control {
            min-width: 0;
            padding-left: 0.35rem;
            padding-right: 0.35rem;
        }
        .ficha-compacta .fecha-campo .btn {
            padding-left: 0.4rem;
            padding-right: 0.4rem;
        }
        .fecha-campo { position: relative; }
        .fecha-panel {
            position: absolute;
            top: calc(100% + 0.25rem);
            left: 0;
            z-index: 30;
            width: 16.5rem;
            padding: 0.5rem;
            background: var(--bs-body-bg);
            color: var(--bs-body-color);
            border: 1px solid var(--bs-border-color);
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.18);
        }
        .fecha-panel-cab {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.35rem;
            font-size: 0.85rem;
        }
        .fecha-grilla {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.15rem;
            text-align: center;
        }
        .fecha-grilla span,
        .fecha-grilla button {
            font-size: 0.75rem;
            line-height: 1.7;
            padding: 0;
        }
        .fecha-grilla span { opacity: 0.65; }
        .nav-link.disabled { pointer-events: none; }
        .app-content .btn kbd {
            margin-left: 0.35rem;
            font-size: 0.65rem;
            padding: 0.02rem 0.28rem;
            background: transparent;
            color: inherit;
            border: 1px solid currentColor;
            border-radius: 0.2rem;
        }
        @media (max-width: 992px) {
            .app-content .btn kbd { display: none; }
        }
        .articulo-busca { position: relative; }
        .articulo-lista {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 40;
            max-height: 12rem;
            overflow: auto;
            background: var(--bs-body-bg);
            color: var(--bs-body-color);
            border: 1px solid var(--bs-border-color);
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.18);
        }
        .articulo-lista button {
            display: block;
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            color: inherit;
            padding: 0.3rem 0.5rem;
            font-size: 0.8rem;
        }
        .articulo-lista button:hover { background: var(--bs-tertiary-bg); }
        .detalle-ingreso { overflow: visible; }
        .detalle-ingreso table { table-layout: fixed; width: 100%; }
        .detalle-ingreso .col-codigo { width: 7.4rem; }
        .detalle-ingreso .col-unidad { width: 4.6rem; }
        .detalle-ingreso .col-cantidad { width: 5.4rem; }
        .detalle-ingreso .col-precio { width: 5.6rem; }
        .detalle-ingreso .col-importe { width: 6.9rem; }
        .detalle-ingreso .col-accion { width: 4.4rem; }
        .detalle-ingreso th { white-space: nowrap; }
        .detalle-ingreso td .form-control { width: 100%; min-width: 0; padding-left: 0.35rem; padding-right: 0.35rem; }
        .detalle-ingreso .lista-compacta.table > :not(caption) > * > * { padding-left: 0.25rem; padding-right: 0.25rem; }
        body.layout-fixed {
            height: 100vh;
            overflow: hidden;
        }
        body.layout-fixed .app-wrapper {
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
        }
        body.layout-fixed .app-header,
        body.layout-fixed .app-sidebar,
        body.layout-fixed .app-main,
        body.layout-fixed .app-footer {
            min-height: 0;
        }
        body.layout-fixed .app-header {
            position: sticky;
            top: 0;
            z-index: 1034;
        }
        body.layout-fixed .app-sidebar {
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
        }
        body.layout-fixed .app-main {
            overflow: auto;
        }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg sidebar-collapse bg-body-tertiary" data-pantalla="<?= htmlspecialchars($pantalla, ENT_QUOTES, 'UTF-8') ?>" data-inactividad="<?= (int) MINUTOS_INACTIVIDAD ?>">
    <?php require __DIR__ . '/parciales/espera.php'; ?>
    <div class="app-wrapper">
        <nav class="app-header navbar navbar-expand bg-body">
            <div class="container-fluid">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Abrir o cerrar el menu">
                            <i class="bi bi-list"></i>
                        </a>
                    </li>
                    <?php
                    $catalogoReportes = (isset($listadoReportes) && $listadoReportes !== null) || !empty($resultadoReporte);
                    $bloquearCambioSede = !empty($documentoAbierto) || $catalogoReportes;
                    $avisoCambioSede = !empty($documentoAbierto)
                        ? 'La sede no se puede cambiar mientras el documento esta abierto'
                        : 'La sede no se puede cambiar en el catalogo de reportes';
                    ?>
                    <li class="nav-item">
                        <?php if (!empty($variasSedes) && !$bloquearCambioSede): ?>
                            <a class="nav-link" href="sede.php?cambiar=1" title="Cambiar de sede">
                                <i class="bi bi-building me-1"></i>
                                <?= htmlspecialchars($sedeSesion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span class="nav-link"<?= $bloquearCambioSede ? ' title="' . htmlspecialchars($avisoCambioSede, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                                <i class="bi bi-building me-1"></i>
                                <?= htmlspecialchars($sedeSesion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <?php $modoSunat = etiquetaModoSunat(); ?>
                    <li class="nav-item d-flex align-items-center">
                        <span class="badge text-bg-<?= htmlspecialchars($modoSunat['clase'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($modoSunat['detalle'], ENT_QUOTES, 'UTF-8') ?>">SUNAT <?= htmlspecialchars($modoSunat['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                    <li class="nav-item dropdown user-menu">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <span class="d-none d-md-inline"><?= htmlspecialchars($usuarioSesion['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="user-header text-bg-primary">
                                <p>
                                    <?= htmlspecialchars($usuarioSesion['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    <small><?= htmlspecialchars($usuarioSesion['usuario'], ENT_QUOTES, 'UTF-8') ?></small>
                                </p>
                            </li>
                            <li class="user-footer">
                                <form method="post" action="logout.php" class="float-end">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-outline-danger">Salir</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Pantalla completa">
                            <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                            <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link" href="#" data-bs-toggle="dropdown" aria-label="Cambiar tema">
                            <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                            <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                            <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light">
                                    <i class="bi bi-sun-fill me-2"></i> Claro
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark">
                                    <i class="bi bi-moon-fill me-2"></i> Oscuro
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="auto">
                                    <i class="bi bi-circle-half me-2"></i> Automatico
                                </button>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>

        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="index.php" class="brand-link">
                    <img src="frontend/vendor/adminlte/img/AdminLTELogo.png" alt="" class="brand-image opacity-75 shadow">
                    <span class="brand-text fw-light"><?= htmlspecialchars($nombreEmpresa !== '' ? $nombreEmpresa : 'Entrar', ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <div class="sidebar-search px-3 pt-2" role="search">
                    <label for="sidebar-search-input" class="visually-hidden">Filtrar menu</label>
                    <input
                        type="search"
                        id="sidebar-search-input"
                        class="form-control form-control-sm"
                        placeholder="Filtrar menu"
                        autocomplete="off"
                        data-lte-toggle="sidebar-search"
                        data-lte-target="#navigation"
                    >
                </div>
                <nav class="mt-2" aria-label="Menu principal">
                    <?php require __DIR__ . '/parciales/menu.php'; ?>
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" id="navigation">
                        <li class="nav-item">
                            <a href="index.php" class="nav-link<?= $opcionActual === '' ? ' active' : '' ?>">
                                <i class="nav-icon bi bi-speedometer"></i>
                                <p>Inicio</p>
                            </a>
                        </li>
                        <?php pintarMenu($menu, $opcionActual, 0, $bloquearCambioSede, empty($variasSedes), $avisoCambioSede); ?>
                    </ul>
                </nav>
            </div>
        </aside>

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <?php if ($tituloPagina !== ''): ?>
                                <h1 class="mb-0" id="titulo-pagina"><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></h1>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <nav aria-label="Miga de pan">
                                <ol class="breadcrumb float-sm-end">
                                    <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                                    <li class="breadcrumb-item active" id="miga-pagina" aria-current="page"><?= htmlspecialchars($miga, ENT_QUOTES, 'UTF-8') ?></li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <?php require $vistaContenido; ?>
            </div>
        </main>

        <footer class="app-footer">
            <strong>Practica</strong> con AdminLTE 4.10.4
        </footer>
    </div>
    <div class="modal fade" id="confirmar-guardar" tabindex="-1" aria-labelledby="confirmar-guardar-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center pt-4 pb-2">
                    <i class="bi bi-exclamation-triangle text-warning fs-1" aria-hidden="true"></i>
                    <h5 class="mt-2 mb-2" id="confirmar-guardar-titulo">Salir del documento</h5>
                    <p class="mb-0">¿Desea guardar los datos o salir y perderlos?</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-primary btn-sm" id="confirmar-guardar-si">Guardar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="confirmar-guardar-no">Salir sin guardar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="confirmar-quitar" tabindex="-1" aria-labelledby="confirmar-quitar-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center pt-4 pb-2">
                    <i class="bi bi-trash text-danger fs-1" aria-hidden="true"></i>
                    <h5 class="mt-2 mb-2" id="confirmar-quitar-titulo">Eliminar</h5>
                    <p class="mb-0">¿Desea eliminar este registro?</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger btn-sm" id="confirmar-quitar-aceptar">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="frontend/vendor/overlayscrollbars/overlayscrollbars.browser.es6.min.js"></script>
    <script src="frontend/vendor/popper/popper.min.js"></script>
    <script src="frontend/vendor/bootstrap/bootstrap.min.js"></script>
    <script src="frontend/vendor/adminlte/js/adminlte.min.js"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const barra = document.querySelector(".sidebar-wrapper");
        const movil = window.innerWidth <= 992;
        if (barra && window.OverlayScrollbarsGlobal?.OverlayScrollbars && !movil) {
          OverlayScrollbarsGlobal.OverlayScrollbars(barra, {
            scrollbars: { theme: "os-theme-light", autoHide: "leave", clickScroll: true }
          });
        }
      });
    </script>
    <script src="frontend/js/app.js?v=20"></script>
    <script src="frontend/js/espera.js?v=2"></script>
    <script src="frontend/js/fecha.js?v=2"></script>
</body>
</html>
