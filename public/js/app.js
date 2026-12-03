// app.js - Comportamiento común del layout interno.
(function () {
    // Menú lateral en tablet/celular
    var sidebar = document.getElementById('sidebar');
    var velo = document.getElementById('velo');
    var boton = document.getElementById('btn-menu');

    function alternarMenu(abrir) {
        if (!sidebar || !boton) return;
        sidebar.classList.toggle('is-abierto', abrir);
        if (velo) velo.classList.toggle('is-visible', abrir);
        boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    }
    if (boton) boton.addEventListener('click', function () {
        alternarMenu(!sidebar.classList.contains('is-abierto'));
    });
    if (velo) velo.addEventListener('click', function () { alternarMenu(false); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') alternarMenu(false); });

    // Confirmación antes de enviar formularios marcados con data-confirm (p. ej. "Dar de baja")
    document.addEventListener('submit', function (ev) {
        var mensaje = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
        if (mensaje && !window.confirm(mensaje)) ev.preventDefault();
    });
})();
