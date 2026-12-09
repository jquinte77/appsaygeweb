(function () {
    var meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    var abierto = null;

    function leer(valor) {
        var partes = String(valor).trim().split('/');
        if (partes.length !== 3) {
            return null;
        }
        var dia = Number(partes[0]);
        var mes = Number(partes[1]);
        var anio = Number(partes[2]);
        var fecha = new Date(anio, mes - 1, dia);
        if (fecha.getFullYear() !== anio || fecha.getMonth() !== mes - 1 || fecha.getDate() !== dia) {
            return null;
        }
        return fecha;
    }

    function texto(fecha) {
        var dia = String(fecha.getDate()).padStart(2, '0');
        var mes = String(fecha.getMonth() + 1).padStart(2, '0');
        return dia + '/' + mes + '/' + fecha.getFullYear();
    }

    function cerrar() {
        if (abierto) {
            abierto.hidden = true;
            abierto = null;
        }
    }

    Array.prototype.forEach.call(document.querySelectorAll('.fecha-campo'), function (campo) {
        var entrada = campo.querySelector('[data-fecha="texto"]');
        var boton = campo.querySelector('[data-fecha="abrir"]');
        var panel = campo.querySelector('[data-fecha="panel"]');
        if (!entrada || !boton || !panel) {
            return;
        }
        var vista = leer(entrada.value) || new Date();
        vista = new Date(vista.getFullYear(), vista.getMonth(), 1);

        function pintar() {
            var elegida = leer(entrada.value);
            var anio = vista.getFullYear();
            var mes = vista.getMonth();
            var primero = new Date(anio, mes, 1);
            var inicio = (primero.getDay() + 6) % 7;
            var dias = new Date(anio, mes + 1, 0).getDate();
            var html = '<div class="fecha-panel-cab">'
                + '<button type="button" class="btn btn-sm btn-outline-secondary" data-fecha="anterior" aria-label="Mes anterior">&lsaquo;</button>'
                + '<strong>' + meses[mes] + ' ' + anio + '</strong>'
                + '<button type="button" class="btn btn-sm btn-outline-secondary" data-fecha="siguiente" aria-label="Mes siguiente">&rsaquo;</button>'
                + '</div><div class="fecha-grilla">'
                + '<span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span><span>Sa</span><span>Do</span>';
            var i;
            for (i = 0; i < inicio; i++) {
                html += '<span></span>';
            }
            for (i = 1; i <= dias; i++) {
                var marca = elegida && elegida.getFullYear() === anio && elegida.getMonth() === mes && elegida.getDate() === i;
                html += '<button type="button" class="btn btn-sm ' + (marca ? 'btn-primary' : 'btn-light') + '" data-dia="' + i + '">' + i + '</button>';
            }
            html += '</div>';
            panel.innerHTML = html;
        }

        function mostrar(evento) {
            evento.preventDefault();
            evento.stopPropagation();
            if (abierto === panel) {
                cerrar();
                return;
            }
            var actual = leer(entrada.value);
            vista = actual ? new Date(actual.getFullYear(), actual.getMonth(), 1) : new Date(vista.getFullYear(), vista.getMonth(), 1);
            pintar();
            cerrar();
            panel.hidden = false;
            abierto = panel;
        }

        boton.addEventListener('click', mostrar);
        entrada.addEventListener('click', mostrar);
        panel.addEventListener('click', function (evento) {
            evento.stopPropagation();
            var anterior = evento.target.closest('[data-fecha="anterior"]');
            var siguiente = evento.target.closest('[data-fecha="siguiente"]');
            var dia = evento.target.closest('[data-dia]');
            if (anterior) {
                vista = new Date(vista.getFullYear(), vista.getMonth() - 1, 1);
                pintar();
            } else if (siguiente) {
                vista = new Date(vista.getFullYear(), vista.getMonth() + 1, 1);
                pintar();
            } else if (dia) {
                entrada.value = texto(new Date(vista.getFullYear(), vista.getMonth(), Number(dia.getAttribute('data-dia'))));
                cerrar();
            }
        });
    });

    document.addEventListener('click', cerrar);
    document.addEventListener('keydown', function (evento) {
        if (evento.key !== 'Escape' || !abierto) {
            return;
        }
        evento.preventDefault();
        cerrar();
    });
})();
