async function api(ruta, opciones = {}) {
    const metodo = opciones.metodo || "GET";
    const consulta = new URLSearchParams({ ruta });
    Object.entries(opciones.consulta || {}).forEach(([clave, valor]) => {
        if (valor !== undefined && valor !== null && valor !== "") {
            consulta.set(clave, valor);
        }
    });

    const pedido = { method: metodo, headers: {} };
    if (opciones.cuerpo) {
        pedido.headers["Content-Type"] = "application/json";
        pedido.body = JSON.stringify(opciones.cuerpo);
    }

    const respuesta = await fetch("api/index.php?" + consulta.toString(), pedido);
    const tipo = respuesta.headers.get("content-type") || "";
    if (tipo.includes("application/pdf")) {
        return respuesta;
    }

    const datos = await respuesta.json();
    if (respuesta.status === 401 && document.body.dataset.pantalla) {
        location.href = datos.inactiva ? "login.php?inactivo=1" : "login.php";
    }

    return { estado: respuesta.status, ...datos };
}

function textoHtml(valor) {
    return String(valor ?? "").replace(/[&<>"']/g, (caracter) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        "\"": "&quot;",
        "'": "&#39;"
    }[caracter]));
}

function tokenCsrf() {
    return document.querySelector('meta[name="csrf"]')?.content || "";
}
