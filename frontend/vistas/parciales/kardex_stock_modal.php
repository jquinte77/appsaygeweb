<div class="modal fade" id="modal-stock-sede" tabindex="-1" aria-hidden="true" aria-labelledby="modal-stock-sede-titulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title text-truncate flex-grow-1 mb-0 me-2" id="modal-stock-sede-titulo" style="min-width:0;font-size:.875rem">Producto</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped lista-compacta mb-0">
                        <thead>
                            <tr>
                                <th>Sede</th>
                                <th>Unidad</th>
                                <th class="text-end">Stock</th>
                            </tr>
                        </thead>
                        <tbody data-stock-cuerpo></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var foco = document.querySelector('[data-foco]');
    if (foco) {
        foco.focus();
    }
    var modalEl = document.getElementById('modal-stock-sede');
    if (!modalEl || !window.bootstrap) {
        return;
    }
    document.body.appendChild(modalEl);
    var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    var titulo = document.getElementById('modal-stock-sede-titulo');
    var cuerpo = modalEl.querySelector('[data-stock-cuerpo]');
    var opcion = <?= json_encode($opcionActual, JSON_UNESCAPED_UNICODE) ?>;

    document.addEventListener('click', function (evento) {
        var boton = evento.target.closest('[data-stock-sede]');
        if (!boton) {
            return;
        }
        evento.preventDefault();
        var id = boton.getAttribute('data-id') || '0';
        var nombre = boton.getAttribute('data-nombre') || '';
        titulo.textContent = nombre;
        cuerpo.innerHTML = '<tr><td colspan="3" class="text-center text-body-secondary py-3">Cargando...</td></tr>';
        modal.show();
        fetch('pagina.php?opcion=' + encodeURIComponent(opcion) + '&accion=stock-sede&id=' + encodeURIComponent(id), {
            headers: { 'Accept': 'application/json' }
        }).then(function (respuesta) {
            return respuesta.json();
        }).then(function (datos) {
            var filas = datos && datos.filas ? datos.filas : [];
            if (!datos || !datos.ok) {
                cuerpo.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-3">' + escapar(datos && datos.mensaje ? datos.mensaje : 'No se pudo leer el stock.') + '</td></tr>';
                return;
            }
            if (filas.length === 0) {
                cuerpo.innerHTML = '<tr><td colspan="3" class="text-center text-body-secondary py-3">No hay stock por sede.</td></tr>';
                return;
            }
            cuerpo.innerHTML = filas.map(function (fila) {
                var marca = fila.actual ? ' <span class="badge text-bg-primary">Esta sede</span>' : '';
                return '<tr><td>' + escapar(fila.nombre) + marca + '</td><td>' + escapar(fila.unidad) + '</td><td class="text-end">' + escapar(fila.stock) + '</td></tr>';
            }).join('');
        }).catch(function () {
            cuerpo.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-3">No se pudo leer el stock.</td></tr>';
        });
    });

    function escapar(valor) {
        return String(valor == null ? '' : valor).replace(/[&<>"']/g, function (letra) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[letra];
        });
    }
});
</script>
