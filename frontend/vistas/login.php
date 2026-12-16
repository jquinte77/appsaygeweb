<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($empresa !== '' ? $empresa : 'Entrar', ENT_QUOTES, 'UTF-8') ?></title>
    <script>
      (() => {
        const root = document.documentElement;
        let guardado = null;
        try {
          guardado = localStorage.getItem("lte-theme");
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
    <link rel="stylesheet" href="frontend/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="frontend/vendor/adminlte/css/adminlte.min.css">
</head>
<body class="login-page bg-body-secondary">
    <?php require __DIR__ . '/parciales/espera.php'; ?>
    <div class="login-box">
        <div class="card card-outline card-primary">
            <div class="card-header text-center">
                <a href="login.php" class="link-body-emphasis text-decoration-none">
                    <h1 class="mb-0 fs-3"><b><?= htmlspecialchars($empresa !== '' ? $empresa : 'Practica', ENT_QUOTES, 'UTF-8') ?></b></h1>
                </a>
            </div>
            <div class="card-body login-card-body">
                <?php $modoSunat = etiquetaModoSunat(); ?>
                <p class="text-center mb-2">
                    <span class="badge text-bg-<?= htmlspecialchars($modoSunat['clase'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($modoSunat['detalle'], ENT_QUOTES, 'UTF-8') ?>">SUNAT <?= htmlspecialchars($modoSunat['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                </p>
                <p class="login-box-msg">Entra con tu usuario</p>

                <?php if ($error !== ''): ?>
                    <div class="alert <?= !empty($aviso) ? 'alert-info' : 'alert-danger' ?>" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" autocomplete="off" data-codigo="<?= !empty($esperaCodigo) ? '1' : '0' ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormulario(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="input-group mb-3">
                        <input
                            type="text"
                            name="usuario"
                            id="usuario"
                            class="form-control"
                            placeholder="Usuario"
                            value="<?= htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="20"
                            required
                            autofocus
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                        >
                        <div class="input-group-text">
                            <span class="bi bi-person"></span>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input
                            type="text"
                            name="clave"
                            id="clave"
                            class="form-control clave-oculta"
                            placeholder="<?= !empty($esperaCodigo) ? 'Código temporal' : 'Contraseña' ?>"
                            required
                            autocomplete="<?= !empty($esperaCodigo) ? 'one-time-code' : 'off' ?>"
                            autocapitalize="off"
                            spellcheck="false"
                        >
                        <button type="button" class="btn btn-outline-secondary" id="ver-clave" aria-label="Mostrar contraseña" aria-pressed="false">
                            <span class="bi bi-eye" aria-hidden="true"></span>
                        </button>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="recordar" name="recordar" value="1">
                        <label class="form-check-label" for="recordar">Recordar contraseña</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Entrar</button>
                </form>
                <p class="mb-0 mt-3 text-center">
                    <a href="consulta.php">Consultar comprobante</a>
                </p>
            </div>
        </div>
    </div>
    <script src="frontend/vendor/adminlte/js/adminlte.min.js"></script>
    <script src="frontend/js/espera.js?v=2"></script>
    <script>
        const botonClave = document.getElementById("ver-clave");
        const campoClave = document.getElementById("clave");
        const campoUsuario = document.getElementById("usuario");
        const recordar = document.getElementById("recordar");
        const claveRecordar = "practica-recordar-clave";
        if (campoUsuario && campoClave && recordar) {
            const esperaCodigo = campoClave.form.dataset.codigo === "1";
            try {
                const guardado = JSON.parse(localStorage.getItem(claveRecordar) || "null");
                if (!esperaCodigo && guardado && typeof guardado.usuario === "string") {
                    campoUsuario.value = guardado.usuario;
                    campoClave.value = typeof guardado.clave === "string" ? guardado.clave : "";
                    recordar.checked = true;
                }
            } catch {
                localStorage.removeItem(claveRecordar);
            }
            campoClave.form.addEventListener("submit", () => {
                if (esperaCodigo || !recordar.checked) {
                    localStorage.removeItem(claveRecordar);
                    return;
                }
                localStorage.setItem(claveRecordar, JSON.stringify({
                    usuario: campoUsuario.value,
                    clave: campoClave.value
                }));
            });
        }
        if (campoUsuario && campoClave) {
            campoUsuario.addEventListener("keydown", (evento) => {
                if (evento.key !== "Enter") {
                    return;
                }
                evento.preventDefault();
                if (!campoUsuario.checkValidity()) {
                    campoUsuario.reportValidity();
                    return;
                }
                campoClave.focus();
                campoClave.select();
            });
            campoClave.addEventListener("keydown", (evento) => {
                if (evento.key !== "Enter") {
                    return;
                }
                evento.preventDefault();
                if (!campoClave.checkValidity()) {
                    campoClave.reportValidity();
                    return;
                }
                campoClave.form.requestSubmit();
            });
        }
        if (botonClave && campoClave) {
            botonClave.addEventListener("click", () => {
                const visible = campoClave.classList.contains("clave-visible");
                campoClave.classList.toggle("clave-visible", !visible);
                botonClave.setAttribute("aria-pressed", visible ? "false" : "true");
                botonClave.setAttribute("aria-label", visible ? "Mostrar contraseña" : "Ocultar contraseña");
                const icono = botonClave.querySelector(".bi");
                if (icono) {
                    icono.classList.toggle("bi-eye", visible);
                    icono.classList.toggle("bi-eye-slash", !visible);
                }
                campoClave.focus();
            });
        }
    </script>
</body>
</html>
