<?php
/** Página de error genérica (403, 404, 500). Variables opcionales: $codigo, $titulo, $mensaje. */
$codigo  ??= 404;
$titulo  ??= 'Página no encontrada';
$mensaje ??= 'La dirección que buscas no existe o fue movida.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · IndustrialCare</title>
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body class="app">
<main class="contenido contenido--centro">
    <section class="tarjeta tarjeta--error">
        <p class="error-codigo"><?= (int) $codigo ?></p>
        <h1><?= e($titulo) ?></h1>
        <p class="texto-suave"><?= e($mensaje) ?></p>
        <p><a class="btn" href="<?= e(url('dashboard')) ?>">Ir al inicio</a></p>
    </section>
</main>
</body>
</html>
