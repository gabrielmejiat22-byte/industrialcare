// login.js - Botón "Mostrar/Ocultar" de la contraseña. (La validación real se hace en el servidor.)
(function () {
    var boton = document.getElementById('ver-password');
    var campo = document.getElementById('password');
    if (!boton || !campo) return;

    boton.addEventListener('click', function () {
        var visible = campo.type === 'text';
        campo.type = visible ? 'password' : 'text';
        boton.textContent = visible ? 'Mostrar' : 'Ocultar';
        boton.setAttribute('aria-pressed', visible ? 'false' : 'true');
        boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
    });
})();
