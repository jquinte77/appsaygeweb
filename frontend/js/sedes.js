function activarListaSedes(lista) {
    const opciones = Array.prototype.slice.call(lista.querySelectorAll("[data-sede]"));
    const formulario = lista.closest("form");
    const campo = formulario ? formulario.querySelector("[data-sede-valor]") : null;
    if (opciones.length === 0 || !formulario || !campo) {
        return;
    }

    let indice = opciones.findIndex((opcion) => opcion.classList.contains("btn-primary"));
    if (indice < 0) {
        indice = 0;
    }

    function marcar(nuevo) {
        if (nuevo < 0) {
            nuevo = opciones.length - 1;
        }
        if (nuevo >= opciones.length) {
            nuevo = 0;
        }
        indice = nuevo;
        opciones.forEach((opcion, posicion) => {
            const activa = posicion === indice;
            opcion.classList.toggle("btn-primary", activa);
            opcion.classList.toggle("btn-outline-primary", !activa);
            opcion.setAttribute("aria-selected", activa ? "true" : "false");
            const detalle = opcion.querySelector("small");
            if (detalle) {
                detalle.classList.toggle("text-body-secondary", !activa);
            }
        });
        campo.value = opciones[indice].getAttribute("data-sede");
    }

    function entrar() {
        campo.value = opciones[indice].getAttribute("data-sede");
        formulario.submit();
    }

    lista.addEventListener("keydown", (evento) => {
        if (evento.key === "ArrowDown" || evento.key === "ArrowRight") {
            evento.preventDefault();
            marcar(indice + 1);
        } else if (evento.key === "ArrowUp" || evento.key === "ArrowLeft") {
            evento.preventDefault();
            marcar(indice - 1);
        } else if (evento.key === "Enter") {
            evento.preventDefault();
            entrar();
        }
    });

    opciones.forEach((opcion, posicion) => {
        opcion.addEventListener("click", () => {
            marcar(posicion);
            entrar();
        });
    });

    marcar(indice);
    if (lista.hasAttribute("data-autofocus")) {
        lista.focus();
    }
}

document.querySelectorAll("[data-lista-sedes]").forEach(activarListaSedes);
