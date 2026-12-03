<?php
/**
 * Ficha técnica del equipo + código QR + historial de mantenimientos.
 * Recibe: $equipo, $historial, $urlQr, $qrEsLocal, $puedeGestionar
 */
$titulo  = $equipo['nombre'];
$seccion = 'equipos';
$scripts = ['public/js/qrcode.js', 'public/js/equipo_qr.js'];
require RAIZ . '/views/layouts/header.php';
$activo = (int) $equipo['activo'] === 1;
?>
<div class="encabezado no-imprimir">
    <div>
        <h1><?= e($equipo['nombre']) ?></h1>
        <p>
            <span class="estado <?= e(clase_estado($equipo['estado'])) ?>"><?= e($equipo['estado']) ?></span>
            <?php if (!$activo): ?><span class="estado estado--neutro">Dado de baja</span><?php endif; ?>
        </p>
    </div>
    <div class="encabezado__acciones">
        <a class="btn btn--claro" href="<?= e(url('equipos')) ?>">Volver al listado</a>
        <?php if ($puedeGestionar): ?>
            <a class="btn" href="<?= e(url('equipos/editar/' . $equipo['id_equipo'])) ?>">Editar</a>
            <?php if ($activo): ?>
                <form method="post" action="<?= e(url('equipos/desactivar/' . $equipo['id_equipo'])) ?>" class="en-linea"
                      data-confirm="¿Dar de baja este equipo? Su historial se conserva y podrás reactivarlo.">
                    <?= campo_csrf() ?>
                    <button type="submit" class="btn btn--peligro">Dar de baja</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= e(url('equipos/reactivar/' . $equipo['id_equipo'])) ?>" class="en-linea">
                    <?= campo_csrf() ?>
                    <button type="submit" class="btn">Reactivar</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="ficha">
    <section class="tarjeta no-imprimir">
        <h2>Datos del equipo</h2>
        <dl class="datos">
            <dt>Código interno</dt><dd><?= e($equipo['codigo_interno']) ?></dd>
            <dt>Área</dt><dd><?= e($equipo['area_nombre'] ?? '—') ?></dd>
            <dt>Marca</dt><dd><?= e($equipo['marca'] ?: '—') ?></dd>
            <dt>Modelo</dt><dd><?= e($equipo['modelo'] ?: '—') ?></dd>
            <dt>Número de serie</dt><dd><?= e($equipo['numero_serie'] ?: '—') ?></dd>
            <dt>Fecha de adquisición</dt><dd><?= e(fecha_es($equipo['fecha_adquisicion'])) ?></dd>
            <dt>Registrado el</dt><dd><?= e(fecha_es($equipo['creado_en'])) ?></dd>
            <dt>Descripción</dt><dd><?= e($equipo['descripcion'] ?: '—') ?></dd>
        </dl>
    </section>

    <section class="tarjeta etiqueta">
        <h2 class="no-imprimir">Código QR</h2>
        <div id="qr-contenedor" class="etiqueta__qr"
             data-url="<?= e($urlQr) ?>" data-archivo="QR-<?= e($equipo['codigo_interno']) ?>">
            <noscript>Activa JavaScript para ver el código QR.</noscript>
        </div>
        <p class="etiqueta__nombre"><?= e($equipo['nombre']) ?></p>
        <p class="etiqueta__codigo"><?= e($equipo['codigo_interno']) ?></p>

        <div class="etiqueta__acciones no-imprimir">
            <button type="button" class="btn" id="btn-descargar">Descargar PNG</button>
            <button type="button" class="btn btn--claro" id="btn-imprimir">Imprimir etiqueta</button>
        </div>
        <p class="texto-suave texto-chico no-imprimir">
            El QR solo contiene esta dirección (no datos del equipo ni contraseñas):<br>
            <span class="url-qr"><?= e($urlQr) ?></span>
        </p>
        <?php if ($qrEsLocal): ?>
            <div class="alerta alerta--aviso no-imprimir" role="note">
                Este QR apunta a <strong>localhost</strong>, así que un celular no podrá abrirlo.
                Define <code>APP_URL</code> en tu archivo <code>.env</code> con la dirección de tu computadora en la red
                (por ejemplo <code>https://192.168.1.50/industrialcare</code>) y recarga esta página.
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="tarjeta no-imprimir">
    <h2>Historial de mantenimientos</h2>
    <?php if (!$historial): ?>
        <p class="texto-suave">Aún no hay mantenimientos registrados para este equipo.</p>
    <?php else: ?>
        <div class="tabla-wrap">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Tipo</th><th>Prioridad</th><th>Estado</th><th>Programado</th><th>Finalizado</th>
                        <th>Técnico</th><th>Detalle</th><?php if ($puedeGestionar): ?><th>Costo</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historial as $m): ?>
                    <tr>
                        <td data-etiqueta="Tipo"><?= e($m['tipo']) ?></td>
                        <td data-etiqueta="Prioridad"><?= e($m['prioridad'] ?? '—') ?></td>
                        <td data-etiqueta="Estado"><?= e($m['estado']) ?></td>
                        <td data-etiqueta="Programado"><?= e(fecha_es($m['fecha_programada'])) ?></td>
                        <td data-etiqueta="Finalizado"><?= e(fecha_es($m['fecha_finalizacion'])) ?></td>
                        <td data-etiqueta="Técnico"><?= e($m['tecnico'] ?? '—') ?></td>
                        <td data-etiqueta="Detalle"><?= e($m['descripcion_falla'] ?: ($m['actividades_realizadas'] ?: '—')) ?></td>
                        <?php if ($puedeGestionar): ?><td data-etiqueta="Costo"><?= e(dinero($m['costo'])) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require RAIZ . '/views/layouts/footer.php'; ?>
