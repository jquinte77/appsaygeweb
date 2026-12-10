(function () {
    const capa = document.getElementById("espera");
    if (!capa) {
        return;
    }

    let trabajos = 0;
    let saliendo = false;

    function mostrar() {
        capa.hidden = false;
    }

    function ocultar() {
        if (saliendo || trabajos > 0) {
            return;
        }
        capa.hidden = true;
    }

    window.addEventListener("pageshow", function () {
        saliendo = false;
        trabajos = 0;
        capa.hidden = true;
    });

    document.addEventListener("click", function (evento) {
        if (evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
            return;
        }
        const enlace = evento.target.closest("a[href]");
        if (!enlace || enlace.target === "_blank" || enlace.hasAttribute("download")) {
            return;
        }
        const href = enlace.getAttribute("href") || "";
        if (!href || href.charAt(0) === "#" || href.indexOf("javascript:") === 0) {
            return;
        }
        saliendo = true;
        mostrar();
    });

    document.addEventListener("submit", function (evento) {
        if (evento.defaultPrevented) {
            return;
        }
        saliendo = true;
        mostrar();
    });

    if (window.HTMLFormElement) {
        const enviar = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            saliendo = true;
            mostrar();
            return enviar.apply(this, arguments);
        };
    }

    if (window.fetch) {
        const fetchOriginal = window.fetch.bind(window);
        window.fetch = function (entrada, opciones) {
            const url = typeof entrada === "string" ? entrada : (entrada && entrada.url) || "";
            if (url.indexOf("actividad.php") !== -1) {
                return fetchOriginal(entrada, opciones);
            }
            trabajos += 1;
            mostrar();
            return fetchOriginal(entrada, opciones).finally(function () {
                trabajos = Math.max(0, trabajos - 1);
                ocultar();
            });
        };
    }
})();
