<?php
/**
 * Vista de inicio de sesión (la "V" de MVC): solo muestra datos, no tiene lógica de negocio.
 * Recibe: $error, $aviso, $correo
 */

// Dibujo decorativo con aspecto de código QR (NO es un QR real ni se puede escanear).
$n = 15;
$modulos = '';
for ($y = 0; $y < $n; $y++) {
    for ($x = 0; $x < $n; $x++) {
        $zonaX = $x < 5 ? 0 : ($x >= $n - 5 ? $n - 5 : -1);
        $zonaY = $y < 5 ? 0 : ($y >= $n - 5 ? $n - 5 : -1);
        if ($zonaX >= 0 && $zonaY >= 0 && !($zonaX > 0 && $zonaY > 0)) {
            // Esquinas "buscadoras": anillo exterior + punto central
            $lx = $x - $zonaX;
            $ly = $y - $zonaY;
            $lleno = $lx === 0 || $lx === 4 || $ly === 0 || $ly === 4 || ($lx === 2 && $ly === 2);
        } else {
            $lleno = (($x * 5 + $y * 3 + $x * $y) % 4) < 2;
        }
        if ($lleno) {
            $modulos .= "<rect x=\"$x\" y=\"$y\" width=\"1\" height=\"1\"/>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · IndustrialCare</title>
    <link rel="stylesheet" href="<?= e(url('public/css/login.css')) ?>">
</head>
<body class="login">

<aside class="login__panel">
    <p class="login__marca">IndustrialCare</p>
    <h2 class="login__lema">Mantenimiento inteligente, operaciones eficientes</h2>

    <div class="login__ficha" aria-hidden="true">
        <svg viewBox="0 0 <?= $n ?> <?= $n ?>" class="login__qr" fill="currentColor" shape-rendering="crispEdges">
            <?= $modulos ?>
        </svg>
        <p>Escanea el código de la máquina para ver su ficha, su historial y sus mantenimientos.</p>
    </div>
</aside>

<main class="login__acceso">
    <form class="login__form" method="post" action="<?= e(url('auth/login')) ?>" autocomplete="on">
        <h1>Iniciar sesión</h1>
        <p class="login__sub">Entra con la cuenta que te asignó tu administrador.</p>

        <?php if (!empty($error)): ?>
            <div class="alerta alerta--error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($aviso)): ?>
            <div class="alerta alerta--info" role="status"><?= e($aviso) ?></div>
        <?php endif; ?>

        <?= campo_csrf() ?>

        <label for="correo">Correo</label>
        <input type="email" id="correo" name="correo" value="<?= e($correo ?? '') ?>"
               maxlength="150" required autofocus autocomplete="username" inputmode="email">

        <label for="password">Contraseña</label>
        <div class="campo-password">
            <input type="password" id="password" name="password"
                   maxlength="200" required autocomplete="current-password">
            <button type="button" id="ver-password" class="campo-password__ver"
                    aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
        </div>

        <button type="submit" class="login__boton">Entrar</button>
    </form>
</main>

<script src="<?= e(url('public/js/login.js')) ?>"></script>
</body>
</html>
