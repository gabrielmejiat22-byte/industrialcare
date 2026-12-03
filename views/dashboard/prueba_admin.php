<?php
/** Vista de prueba del control de acceso por rol (borrar después). */
$titulo = 'Prueba de rol';
require RAIZ . '/views/layouts/header.php';
?>
<section class="tarjeta">
    <h1>Zona de Administrador</h1>
    <p>Si ves esto, tu rol (<strong><?= e($usuario['rol']) ?></strong>) tiene permiso.</p>
    <p><a href="<?= e(url('dashboard')) ?>">Volver al panel</a></p>
</section>
<?php require RAIZ . '/views/layouts/footer.php'; ?>
