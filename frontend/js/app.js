function ponerMayusculas(campo) {
    if (campo.hasAttribute("data-minusculas") || campo.classList.contains("clave-oculta")) {
        return;
    }
    const tipo = (campo.getAttribute("type") || "text").toLowerCase();
    if (["password", "hidden", "checkbox", "radio", "file", "button", "submit", "reset", "range", "color", "date", "time"].includes(tipo)) {
        return;
    }
    const inicio = campo.selectionStart;
    const fin = campo.selectionEnd;
    const nuevo = campo.value.toLocaleUpperCase("es");
    if (nuevo === campo.value) {
        return;
    }
    campo.value = nuevo;
    if (inicio !== null && fin !== null) {
        campo.setSelectionRange(inicio, fin);
    }
}

document.querySelectorAll(".app-content input, .app-content textarea").forEach((campo) => {
    ponerMayusculas(campo);
    campo.addEventListener("input", () => ponerMayusculas(campo));
});

document.querySelectorAll("[data-copiar]").forEach((boton) => {
    boton.addEventListener("click", async () => {
        const texto = boton.getAttribute("data-copiar");
        await navigator.clipboard.writeText(texto);
        boton.textContent = "Copiado";
    });
});

(function () {
    const formulario = document.querySelector("form[data-documento='1']");
    const salida = document.querySelector("[data-confirmar-salida]");
    const cuadro = document.getElementById("confirmar-guardar");
    const guardar = document.getElementById("confirmar-guardar-si");
    const salir = document.getElementById("confirmar-guardar-no");
    if ((!formulario && !salida) || !cuadro || !guardar || !salir || !window.bootstrap) {
        return;
    }
    const modal = new bootstrap.Modal(cuadro);
    let inicial = formulario ? firma(formulario) : "";
    let destino = "";
    let accion = "";

    function firma(form) {
        const datos = new FormData(form);
        const partes = [];
        datos.forEach((valor, clave) => {
            if (clave === "csrf" || clave === "destino") {
                return;
            }
            partes.push(clave + "\n" + valor);
        });
        return partes.join("\n");
    }

    document.addEventListener("click", (evento) => {
        if (evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
            return;
        }
        const enlace = evento.target.closest("a[href]");
        if (!enlace || enlace.closest("#confirmar-guardar") || enlace.target === "_blank") {
            return;
        }
        const href = enlace.getAttribute("href");
        if (!href || href.charAt(0) === "#" || href.indexOf("javascript:") === 0) {
            return;
        }
        if (!salida && formulario && firma(formulario) === inicial) {
            return;
        }
        evento.preventDefault();
        evento.stopPropagation();
        destino = href;
        accion = "";
        modal.show();
    }, true);

    guardar.addEventListener("click", () => {
        accion = "guardar";
        modal.hide();
    });
    salir.addEventListener("click", () => {
        accion = "salir";
        modal.hide();
    });
    cuadro.addEventListener("hidden.bs.modal", () => {
        const hacer = accion;
        const url = destino;
        accion = "";
        destino = "";
        if (hacer === "salir") {
            window.location.href = url;
            return;
        }
        if (hacer !== "guardar") {
            return;
        }
        if (!formulario) {
            const aviso = document.getElementById("cuerpo-aviso");
            if (aviso) {
                aviso.textContent = "Este documento todavía no se puede guardar.";
            }
            return;
        }
        let campo = formulario.querySelector("[name='destino']");
        if (!campo) {
            campo = document.createElement("input");
            campo.type = "hidden";
            campo.name = "destino";
            formulario.appendChild(campo);
        }
        campo.value = url;
        if (formulario.requestSubmit) {
            formulario.requestSubmit();
        } else {
            formulario.submit();
        }
    });
})();

(function () {
    const cuadro = document.getElementById("confirmar-quitar");
    const aceptar = document.getElementById("confirmar-quitar-aceptar");
    if (!cuadro || !aceptar || !window.bootstrap) {
        return;
    }
    const modal = new bootstrap.Modal(cuadro);
    let pendiente = null;
    let confirmado = false;

    document.addEventListener("click", (evento) => {
        const boton = evento.target.closest("[data-accion='quitar']");
        if (!boton || boton.disabled) {
            return;
        }
        if (boton.getAttribute("data-confirmado") === "1") {
            boton.removeAttribute("data-confirmado");
            return;
        }
        evento.preventDefault();
        evento.stopPropagation();
        pendiente = boton;
        confirmado = false;
        modal.show();
    }, true);

    aceptar.addEventListener("click", () => {
        confirmado = true;
        modal.hide();
    });

    cuadro.addEventListener("hidden.bs.modal", () => {
        const boton = pendiente;
        pendiente = null;
        if (!confirmado || !boton || boton.disabled) {
            confirmado = false;
            return;
        }
        confirmado = false;
        boton.setAttribute("data-confirmado", "1");
        boton.click();
    });
})();

document.addEventListener("keydown", (evento) => {
    if (evento.key !== "Escape" || evento.repeat || evento.altKey || evento.ctrlKey || evento.metaKey) {
        return;
    }
    if (evento.target.closest(".cuerpo-editor")) {
        return;
    }
    const paneles = document.querySelectorAll(".fecha-panel:not([hidden])");
    if (paneles.length > 0) {
        return;
    }
    const lista = document.querySelector(".articulo-lista:not([hidden])");
    if (lista) {
        lista.hidden = true;
        evento.preventDefault();
        evento.stopPropagation();
        return;
    }
    const abiertos = document.querySelectorAll(".modal.show");
    if (abiertos.length > 0) {
        const cuadro = abiertos[abiertos.length - 1];
        evento.preventDefault();
        evento.stopPropagation();
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(cuadro).hide();
        }
        return;
    }
    const mesaAbierta = document.getElementById("mesa-abierta");
    if (mesaAbierta && !mesaAbierta.classList.contains("d-none")) {
        evento.preventDefault();
        evento.stopPropagation();
        const volverMesa = document.getElementById("cerrar-mesa");
        if (volverMesa) {
            volverMesa.click();
        }
        return;
    }
    const volver = document.querySelector(".app-content [data-volver]");
    evento.preventDefault();
    evento.stopPropagation();
    if (volver) {
        volver.click();
        return;
    }
    if (window.location.pathname.toLowerCase().endsWith("pagina.php")) {
        window.location.href = "index.php";
    }
}, true);

(function () {
    const ruta = window.location.pathname;
    const corte = ruta.lastIndexOf("/");
    const carpeta = corte <= 0 ? "/" : ruta.slice(0, corte);
    const clave = "cerrar-sesion:" + carpeta;

    function irAlLogin() {
        window.location.href = "login.php";
    }

    window.addEventListener("storage", (evento) => {
        if (evento.key === clave) {
            irAlLogin();
        }
    });

    document.querySelectorAll("form[action='logout.php']").forEach((formulario) => {
        formulario.addEventListener("submit", () => {
            localStorage.setItem(clave, String(Date.now()));
        });
    });

    window.setInterval(() => {
        fetch("actividad.php?vigilar=1", { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then((respuesta) => {
                if (respuesta.status === 401) {
                    irAlLogin();
                }
            })
            .catch(() => {});
    }, 15000);
})();

(function () {
    if (!document.body || !document.body.dataset.pantalla) {
        return;
    }
    const minutos = Math.max(1, parseInt(document.body.dataset.inactividad || "10", 10) || 10);
    const limite = minutos * 60 * 1000;
    const destino = "login.php?inactivo=1";
    let ultima = Date.now();
    let avisado = 0;
    let temporizador = 0;

    function salir() {
        location.href = destino;
    }

    function programar() {
        window.clearTimeout(temporizador);
        temporizador = window.setTimeout(salir, Math.max(0, limite - (Date.now() - ultima)));
    }

    function avisar() {
        const ahora = Date.now();
        if (ahora - avisado < 60000) {
            return;
        }
        avisado = ahora;
        fetch("actividad.php", { headers: { Accept: "application/json" }, credentials: "same-origin" })
            .then((respuesta) => {
                if (respuesta.status === 401) {
                    salir();
                }
            })
            .catch(() => {});
    }

    function actividad() {
        ultima = Date.now();
        programar();
        avisar();
    }

    ["pointerdown", "keydown", "input", "wheel"].forEach((nombre) => {
        document.addEventListener(nombre, actividad, true);
    });
    document.addEventListener("visibilitychange", () => {
        if (document.visibilityState === "visible" && Date.now() - ultima >= limite) {
            salir();
        }
    });
    programar();
})();

document.addEventListener("click", (evento) => {
    const boton = evento.target.closest("[data-imprimir]");
    if (!boton || boton.dataset.ocupado === "1") {
        return;
    }
    const url = boton.getAttribute("href");
    if (!url) {
        return;
    }
    evento.preventDefault();
    boton.dataset.ocupado = "1";
    let marco = document.getElementById("impresion-directa");
    if (!marco) {
        marco = document.createElement("iframe");
        marco.id = "impresion-directa";
        marco.title = "Impresion";
        marco.setAttribute("aria-hidden", "true");
        marco.style.cssText = "position:fixed;left:-10000px;top:0;width:800px;height:1100px;border:0";
        document.body.appendChild(marco);
    }
    const soltar = () => {
        boton.dataset.ocupado = "0";
    };
    marco.onload = () => {
        setTimeout(() => {
            soltar();
            try {
                marco.contentWindow.focus();
                marco.contentWindow.print();
            } catch (error) {
                window.open(url, "_blank", "noopener");
            }
        }, 400);
    };
    setTimeout(soltar, 4000);
    marco.src = url + (url.includes("?") ? "&" : "?") + "_=" + Date.now();
});

async function prepararPdfComprobante(origen) {
    const respuesta = await fetch(origen, { credentials: "same-origin" });
    const tipo = respuesta.headers.get("content-type") || "";
    if (!respuesta.ok || !tipo.includes("pdf")) {
        throw new Error("pdf");
    }
    return respuesta.blob();
}

document.addEventListener("click", async (evento) => {
    const enlace = evento.target.closest("[data-whatsapp-enlace]");
    const boton = enlace || evento.target.closest("[data-whatsapp-pdf]");
    if (!boton || boton.disabled) {
        return;
    }
    evento.preventDefault();
    const origen = boton.getAttribute("data-pdf") || "";
    const destino = boton.getAttribute("data-destino") || boton.getAttribute("data-respaldo") || "";
    boton.disabled = true;
    try {
        const blob = await prepararPdfComprobante(origen);
        if (enlace) {
            if (destino !== "") {
                window.open(destino, "_blank", "noopener");
            }
            return;
        }
        const nombre = boton.getAttribute("data-nombre") || "comprobante.pdf";
        const texto = boton.getAttribute("data-texto") || "";
        const archivo = new File([blob], nombre, { type: "application/pdf" });
        if (navigator.canShare && navigator.canShare({ files: [archivo] })) {
            await navigator.share({ files: [archivo], text: texto, title: nombre });
            return;
        }
        if (destino !== "") {
            window.open(destino, "_blank", "noopener");
        }
    } catch (error) {
        if (error && error.name === "AbortError") {
            return;
        }
        if (destino !== "") {
            window.open(destino, "_blank", "noopener");
        }
    } finally {
        boton.disabled = false;
    }
});

document.addEventListener("keydown", (evento) => {
    if (evento.key !== "F2" || evento.repeat || evento.altKey || evento.ctrlKey || evento.metaKey || evento.shiftKey) {
        return;
    }
    if (document.querySelector(".modal.show")) {
        return;
    }
    const grabar = document.querySelector(".app-content [data-grabar]");
    if (!grabar || grabar.disabled) {
        return;
    }
    const formulario = grabar.form;
    if (!formulario) {
        return;
    }
    evento.preventDefault();
    if (formulario.requestSubmit) {
        formulario.requestSubmit(grabar);
    } else {
        grabar.click();
    }
});
