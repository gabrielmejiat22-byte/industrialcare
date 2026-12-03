<?php
/** Cabecera común de las páginas internas con navegación SaaS. */
$u = Sesion::usuario();
$seccionActual = $seccion ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titulo ?? 'Panel') . ' · IndustrialCare') ?></title>
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body class="app">
<header class="topbar">
    <div class="topbar__izquierda">
        <a class="topbar__marca" href="<?= e(url('dashboard')) ?>">IndustrialCare</a>
        <?php if ($u): ?>
        <nav class="topbar__nav" aria-label="Navegación principal">
            <a class="nav-link <?= $seccionActual === 'dashboard' ? 'nav-link--activo' : '' ?>" href="<?= e(url('dashboard')) ?>">Inicio</a>
            <a class="nav-link <?= $seccionActual === 'equipos' ? 'nav-link--activo' : '' ?>" href="<?= e(url('equipos')) ?>">Equipos</a>
            <a class="nav-link <?= $seccionActual === 'mantenimientos' ? 'nav-link--activo' : '' ?>" href="<?= e(url('mantenimientos')) ?>">Mantenimientos</a>
        </nav>
        <?php endif; ?>
    </div>
    <?php if ($u): ?>
    <div class="topbar__usuario">
        <span class="topbar__nombre"><?= e($u['nombre']) ?></span>
        <span class="chip"><?= e($u['rol']) ?></span>
        <form method="post" action="<?= e(url('auth/logout')) ?>">
            <?= campo_csrf() ?>
            <button type="submit" class="btn btn--ghost">Cerrar sesión</button>
        </form>
    </div>
    <?php endif; ?>
</header>
<main class="contenido">