// equipo_qr.js - Dibuja el código QR de la ficha del equipo, y permite descargarlo o imprimirlo.
// Usa la librería qrcode-generator (public/js/vendor/qrcode.js), que corre en el navegador.
(function () {
    var contenedor = document.getElementById('qr-contenedor');
    if (!contenedor || typeof qrcode === 'undefined') return;

    var texto = contenedor.getAttribute('data-url');
    var archivo = contenedor.getAttribute('data-archivo') || 'qr-equipo';

    // Nivel de corrección "M" (~15 %): buen equilibrio para etiquetas impresas.
    var qr = qrcode(0, 'M');
    qr.addData(texto);
    qr.make();

    var modulos = qr.getModuleCount();
    var celda = 10;     // píxeles por módulo en el PNG
    var margen = 4;     // zona de silencio (módulos en blanco alrededor), recomendada por el estándar
    var lado = (modulos + margen * 2) * celda;

    var canvas = document.createElement('canvas');
    canvas.width = lado;
    canvas.height = lado;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', 'Código QR del equipo');

    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, lado, lado);
    ctx.fillStyle = '#000000';
    for (var fila = 0; fila < modulos; fila++) {
        for (var col = 0; col < modulos; col++) {
            if (qr.isDark(fila, col)) {
                ctx.fillRect((col + margen) * celda, (fila + margen) * celda, celda, celda);
            }
        }
    }
    contenedor.appendChild(canvas);

    var descargar = document.getElementById('btn-descargar');
    if (descargar) descargar.addEventListener('click', function () {
        var enlace = document.createElement('a');
        enlace.href = canvas.toDataURL('image/png');
        enlace.download = archivo + '.png';
        document.body.appendChild(enlace);
        enlace.click();
        document.body.removeChild(enlace);
    });

    var imprimir = document.getElementById('btn-imprimir');
    if (imprimir) imprimir.addEventListener('click', function () { window.print(); });
})();
