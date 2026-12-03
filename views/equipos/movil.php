<?php
/**
 * Vista móvil a la que lleva el código QR. No lleva datos del equipo en el HTML:
 * los pide al Web Service api/equipo.php con JavaScript (fetch) y los dibuja en pantalla.
 * Recibe: $codigo (codigo_qr ya validado)
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha del equipo · IndustrialCare</title>
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body class="movil">
<header class="movil__barra">
    <span class="movil__marca">IndustrialCare</span>
    <a href="<?= e(url('equipos')) ?>">Equipos</a>
</header>

<main id="movil" class="movil__contenido"
      data-api="<?= e(url('api/equipo.php')) ?>"
      data-codigo="<?= e($codigo) ?>"
      data-login="<?= e(url('auth/login')) ?>">
    <p id="movil-estado" class="movil__mensaje" role="status">Cargando ficha del equipo…</p>
    <div id="movil-datos" hidden></div>
</main>

<script src="<?= e(url('public/js/equipo_movil.js')) ?>"></script>
</body>
</html>
