<?php
/**
 * Vista principal del Dashboard con KPIs y resumen operativo.
 */
$titulo  = 'Dashboard';
$seccion = 'dashboard';
require RAIZ . '/views/layouts/header.php';

$clasePrioridad = static fn(string $p): string => match ($p) {
    'Crítica' => 'estado estado--critico',
    'Alta'    => 'estado estado--alerta',
    'Media'   => 'estado estado--neutro',
    default   => 'estado estado--ok',
};
?>

<div class="encabezado-pagina">
    <div>
        <h1>Panel de Control — IndustrialCare</h1>
        <p class="texto-suave">
            Bienvenido, <strong><?= e($usuario['nombre_completo'] ?? '') ?></strong>
            (<?= e($usuario['rol'] ?? '') ?>)
        </p>
    </div>
    <?php if ($puedeGestionar): ?>
        <div class="acciones-grupo">
            <a href="<?= e(url('equipos/crear')) ?>" class="btn">+ Registrar equipo</a>
            <a href="<?= e(url('mantenimientos/crear')) ?>" class="btn btn--primario">+ Nueva orden</a>
        </div>
    <?php endif; ?>
</div>

<!-- Tarjetas KPI principales -->
<section class="kpi-grid">
    <article class="tarjeta kpi">
        <span class="kpi__etiqueta">Disponibilidad de planta</span>
        <strong class="kpi__valor"><?= $disponibilidad ?>%</strong>
        <small class="texto-suave"><?= (int) $kpisEquipos['operativos'] ?> de <?= (int) $kpisEquipos['total'] ?> equipos operativos</small>
    </article>

    <article class="tarjeta kpi">
        <span class="kpi__etiqueta">Órdenes activas</span>
        <strong class="kpi__valor"><?= (int) $kpisOrdenes['pendientes'] + (int) $kpisOrdenes['en_proceso'] ?></strong>
        <small class="texto-suave"><?= (int) $kpisOrdenes['en_proceso'] ?> en proceso · <?= (int) $kpisOrdenes['pendientes'] ?> pendientes</small>
    </article>

    <article class="tarjeta kpi">
        <span class="kpi__etiqueta">Órdenes completadas</span>
        <strong class="kpi__valor"><?= (int) $kpisOrdenes['completadas'] ?></strong>
        <small class="texto-suave">De <?= (int) $kpisOrdenes['total'] ?> órdenes históricas</small>
    </article>

    <?php if ($puedeGestionar): ?>
        <article class="tarjeta kpi">
            <span class="kpi__etiqueta">Inversión en mantenimiento</span>
            <strong class="kpi__valor"><?= e(dinero($kpisOrdenes['costo_total'])) ?></strong>
            <small class="texto-suave">Costo acumulado registrado</small>
        </article>
    <?php endif; ?>
</section>

<!-- Desglose por área + Órdenes prioritarias -->
<div class="dashboard-cols">
    <section class="tarjeta">
        <h2>Inventario y costos por área</h2>
        <table class="tabla">
            <thead>
                <tr>
                    <th>Área</th>
                    <th>Equipos</th>
                    <?php if ($puedeGestionar): ?>
                        <th>Costo acumulado</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($porArea as $area): ?>
                    <tr>
                        <td><strong><?= e($area['area']) ?></strong></td>
                        <td><?= (int) $area['total_equipos'] ?></td>
                        <?php if ($puedeGestionar): ?>
                            <td><?= e(dinero($area['costo_area'])) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="tarjeta">
        <div class="encabezado-seccion">
            <h2>Órdenes pendientes y en proceso</h2>
            <a href="<?= e(url('mantenimientos')) ?>" class="btn btn--sm">Ver todas</a>
        </div>
        <?php if (!$ordenesActivas): ?>
            <p class="texto-suave">No hay órdenes pendientes en este momento.</p>
        <?php else: ?>
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Programado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordenesActivas as $o): ?>
                        <tr>
                            <td>
                                <strong><?= e($o['equipo_nombre']) ?></strong><br>
                                <small class="texto-suave"><?= e($o['codigo_interno']) ?> · <?= e($o['tecnico_nombre'] ?? 'Sin asignar') ?></small>
                            </td>
                            <td><span class="<?= e($clasePrioridad($o['prioridad'])) ?>"><?= e($o['prioridad']) ?></span></td>
                            <td><?= e($o['estado']) ?></td>
                            <td><?= e(fecha_corta($o['fecha_programada'])) ?></td>
                            <td>
                                <a href="<?= e(url('mantenimientos/editar/' . (int) $o['id_mantenimiento'])) ?>" class="btn btn--sm btn--secundario">Atender</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?php require RAIZ . '/views/layouts/footer.php'; ?>