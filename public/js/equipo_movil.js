// equipo_movil.js - Vista móvil del QR: consume el Web Service api/equipo.php (JSON) y dibuja la ficha.
// Todo el texto se inserta con textContent (nunca innerHTML) para evitar XSS.
(function () {
    var raiz = document.getElementById('movil');
    var mensaje = document.getElementById('movil-estado');
    var datos = document.getElementById('movil-datos');
    if (!raiz) return;

    var api = raiz.getAttribute('data-api');
    var codigo = raiz.getAttribute('data-codigo');
    var loginUrl = raiz.getAttribute('data-login');

    function el(etiqueta, clase, texto) {
        var nodo = document.createElement(etiqueta);
        if (clase) nodo.className = clase;
        if (texto !== undefined && texto !== null) nodo.textContent = texto;
        return nodo;
    }
    function fecha(valor) {
        if (!valor) return '—';
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(valor);
        return m ? m[3] + '/' + m[2] + '/' + m[1] : valor;
    }
    function dinero(valor) {
        return (valor === null || valor === undefined) ? '—' : '$' + Number(valor).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    // Mismo criterio de colores que clase_estado() en PHP
    function claseEstado(estado) {
        var t = (estado || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        if (t.indexOf('fuera') !== -1 || t.indexOf('inoperativ') !== -1) return 'estado estado--critico';
        if (t.indexOf('mantenim') !== -1) return 'estado estado--alerta';
        if (t.indexOf('operativ') !== -1) return 'estado estado--ok';
        return 'estado estado--neutro';
    }
    function mostrarMensaje(texto, esError, conReintento) {
        datos.hidden = true;
        mensaje.hidden = false;
        mensaje.className = 'movil__mensaje' + (esError ? ' movil__mensaje--error' : '');
        mensaje.textContent = texto;
        if (conReintento) {
            var boton = el('button', 'btn btn--sm', 'Reintentar');
            boton.type = 'button';
            boton.style.marginLeft = '.75rem';
            boton.addEventListener('click', cargar);
            mensaje.appendChild(boton);
        }
    }

    function fila(dl, etiqueta, valor) {
        dl.appendChild(el('dt', null, etiqueta));
        dl.appendChild(el('dd', null, valor || '—'));
    }

    function dibujar(r) {
        var e = r.equipo;
        datos.textContent = '';

        var tarjeta = el('section', 'movil__tarjeta');
        tarjeta.appendChild(el('h1', null, e.nombre));
        var estados = el('p');
        estados.appendChild(el('span', claseEstado(e.estado), e.estado));
        if (!e.activo) {
            estados.appendChild(document.createTextNode(' '));
            estados.appendChild(el('span', 'estado estado--neutro', 'Dado de baja'));
        }
        tarjeta.appendChild(estados);

        var dl = el('dl', 'datos');
        fila(dl, 'Código interno', e.codigo_interno);
        fila(dl, 'Área', e.area && e.area.nombre);
        fila(dl, 'Marca', e.marca);
        fila(dl, 'Modelo', e.modelo);
        fila(dl, 'Número de serie', e.numero_serie);
        fila(dl, 'Adquisición', fecha(e.fecha_adquisicion));
        fila(dl, 'Descripción', e.descripcion);
        tarjeta.appendChild(dl);
        datos.appendChild(tarjeta);

        var hist = el('section', 'movil__tarjeta');
        hist.appendChild(el('h2', null, 'Historial de mantenimientos (' + r.resumen.total_mantenimientos + ')'));
        if (!r.historial.length) {
            hist.appendChild(el('p', 'texto-suave', 'Este equipo aún no tiene mantenimientos registrados.'));
        }
        r.historial.forEach(function (m) {
            var item = el('div', 'mant');
            var titulo = el('div', 'mant__titulo');
            titulo.appendChild(el('span', null, m.tipo + (m.prioridad ? ' · prioridad ' + m.prioridad : '')));
            titulo.appendChild(el('span', null, m.estado));
            item.appendChild(titulo);
            item.appendChild(el('small', null, 'Programado: ' + fecha(m.fecha_programada) + ' · Finalizado: ' + fecha(m.fecha_finalizacion)));
            if (m.tecnico) item.appendChild(el('p', null, 'Técnico: ' + m.tecnico));
            if (m.descripcion_falla) item.appendChild(el('p', null, 'Falla: ' + m.descripcion_falla));
            if (m.diagnostico) item.appendChild(el('p', null, 'Diagnóstico: ' + m.diagnostico));
            if (m.actividades_realizadas) item.appendChild(el('p', null, 'Actividades: ' + m.actividades_realizadas));
            if (Object.prototype.hasOwnProperty.call(m, 'costo')) item.appendChild(el('p', null, 'Costo: ' + dinero(m.costo)));
            hist.appendChild(item);
        });
        datos.appendChild(hist);

        mensaje.hidden = true;
        datos.hidden = false;
    }

    function cargar() {
        mostrarMensaje('Cargando ficha del equipo…', false, false);
        fetch(api + '?codigo_qr=' + encodeURIComponent(codigo), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (resp) {
            return resp.json().catch(function () { return {}; }).then(function (cuerpo) {
                return { estado: resp.status, cuerpo: cuerpo };
            });
        }).then(function (r) {
            if (r.estado === 401) { window.location.href = loginUrl; return; }
            if (r.estado === 404) { mostrarMensaje('Este código QR no corresponde a ningún equipo registrado.', true, false); return; }
            if (r.estado !== 200 || !r.cuerpo.ok) { mostrarMensaje(r.cuerpo.error || 'No se pudo cargar la ficha.', true, true); return; }
            dibujar(r.cuerpo);
        }).catch(function () {
            mostrarMensaje('No hay conexión con el servidor.', true, true);
        });
    }

    cargar();
})();
