<?php
/**
 * Detalle completo de una orden de mantenimiento.
 * Recibe: $orden, $puedeGestionar
 */
$titulo  = 'Orden #' . (int) $orden['id_mantenimiento'];
$seccion = 'mantenimientos';
require RAIZ . '/views/layouts/header.php';
?>

<div class="encabezado-pagina">
    <div>
        <h1>Orden de mantenimiento #<?= (int) $orden['id_mantenimiento'] ?></h1>
        <p class="texto-suave">
            <?= e($orden['equipo_nombre']) ?> (<?= e($orden['codigo_interno']) ?>) · <?= e($orden['area_nombre']) ?>
        </p>
    </div>
    <div class="acciones-grupo">
        <a href="<?= e(url('mantenimientos')) ?>" class="btn">Volver al listado</a>
        <a href="<?= e(url('mantenimientos/editar/' . (int) $orden['id_mantenimiento'])) ?>" class="btn btn--primario">Atender / Actualizar</a>
    </div>
</div>

<div class="tarjeta">
    <h2>Información general</h2>
    <dl class="datos">
        <dt>Equipo</dt>
        <dd>
            <a href="<?= e(url('equipos/ver/' . (int) $orden['id_equipo'])) ?>">
                <?= e($orden['codigo_interno'] . ' — ' . $orden['equipo_nombre']) ?>
            </a>
        </dd>
        <dt>Tipo</dt>
        <dd><?= e($orden['tipo']) ?></dd>
        <dt>Prioridad</dt>
        <dd><?= e($orden['prioridad']) ?></dd>
        <dt>Estado</dt>
        <dd><strong><?= e($orden['estado']) ?></strong></dd>
        <dt>Técnico asignado</dt>
        <dd><?= e($orden['tecnico_nombre'] ?? 'Sin asignar') ?></dd>
        <dt>Fecha programada</dt>
        <dd><?= e(fecha_corta($orden['fecha_programada'])) ?></dd>
        <dt>Fecha finalización</dt>
        <dd><?= e(fecha_corta($orden['fecha_finalizacion'])) ?></dd>
        <?php if ($puedeGestionar): ?>
            <dt>Costo registrado</dt>
            <dd><strong><?= e(dinero($orden['costo'])) ?></strong></dd>
        <?php endif; ?>
    </dl>
</div>

<div class="tarjeta">
    <h2>Bitácora técnica</h2>
    <dl class="datos">
        <dt>Falla / Solicitud</dt>
        <dd><?= nl2br(e($orden['descripcion_falla'] ?? '—')) ?></dd>
        <dt>Diagnóstico</dt>
        <dd><?= nl2br(e($orden['diagnostico'] ?? 'Pendiente de diagnóstico')) ?></dd>
        <dt>Actividades realizadas</dt>
        <dd><?= nl2br(e($orden['actividades_realizadas'] ?? 'Sin actividades registradas')) ?></dd>
    </dl>
</div>

<?php require RAIZ . '/views/layouts/footer.php'; ?>