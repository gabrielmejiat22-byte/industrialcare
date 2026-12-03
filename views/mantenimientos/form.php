<?php
/**
 * Formulario para crear o atender/editar una orden de mantenimiento.
 * Recibe: $tituloPagina, $accion, $esEdicion, $datos, $errores, $equipos, $tecnicos, $tipos, $prioridades, $estados
 */
$titulo  = $tituloPagina;
$seccion = 'mantenimientos';
$puedeGestionar = puede_gestionar();
$bloquearAdmin  = $esEdicion && !$puedeGestionar;
require RAIZ . '/views/layouts/header.php';
?>

<div class="encabezado-pagina">
    <h1><?= e($tituloPagina) ?></h1>
    <a href="<?= e(url('mantenimientos')) ?>" class="btn">Cancelar</a>
</div>

<form method="post" action="<?= e($accion) ?>" class="tarjeta formulario">
    <?= csrf_campo() ?>

    <div class="form__grid">
        <div class="campo">
            <label for="id_equipo">Equipo *</label>
            <select id="id_equipo" name="id_equipo" <?= $bloquearAdmin ? 'disabled' : 'required' ?>>
                <option value="">Selecciona un equipo…</option>
                <?php foreach ($equipos as $eq): ?>
                    <option value="<?= (int) $eq['id_equipo'] ?>" <?= (int) ($datos['id_equipo'] ?? 0) === (int) $eq['id_equipo'] ? 'selected' : '' ?>>
                        <?= e($eq['codigo_interno'] . ' — ' . $eq['nombre'] . ' (' . $eq['area_nombre'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errores['id_equipo'])): ?><small class="error-campo"><?= e($errores['id_equipo']) ?></small><?php endif; ?>
        </div>

        <div class="campo">
            <label for="id_tecnico">Técnico asignado</label>
            <select id="id_tecnico" name="id_tecnico" <?= $bloquearAdmin ? 'disabled' : '' ?>>
                <option value="">Sin asignar</option>
                <?php foreach ($tecnicos as $tec): ?>
                    <option value="<?= (int) $tec['id_usuario'] ?>" <?= (int) ($datos['id_tecnico'] ?? 0) === (int) $tec['id_usuario'] ? 'selected' : '' ?>>
                        <?= e($tec['nombre_completo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="tipo">Tipo *</label>
            <select id="tipo" name="tipo" <?= $bloquearAdmin ? 'disabled' : 'required' ?>>
                <?php foreach ($tipos as $t): ?>
                    <option value="<?= e($t) ?>" <?= ($datos['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="prioridad">Prioridad *</label>
            <select id="prioridad" name="prioridad" <?= $bloquearAdmin ? 'disabled' : 'required' ?>>
                <?php foreach ($prioridades as $pri): ?>
                    <option value="<?= e($pri) ?>" <?= ($datos['prioridad'] ?? '') === $pri ? 'selected' : '' ?>><?= e($pri) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="fecha_programada">Fecha programada *</label>
            <input type="date" id="fecha_programada" name="fecha_programada"
                   value="<?= e((string) ($datos['fecha_programada'] ?? '')) ?>"
                   <?= $bloquearAdmin ? 'disabled' : 'required' ?>>
            <?php if (!empty($errores['fecha_programada'])): ?><small class="error-campo"><?= e($errores['fecha_programada']) ?></small><?php endif; ?>
        </div>

        <?php if ($puedeGestionar): ?>
            <div class="campo">
                <label for="costo">Costo ($ MXN)</label>
                <input type="number" step="0.01" min="0" id="costo" name="costo"
                       value="<?= e((string) ($datos['costo'] ?? '0.00')) ?>">
            </div>
        <?php endif; ?>

        <?php if ($esEdicion): ?>
            <div class="campo">
                <label for="estado">Estado de la orden *</label>
                <select id="estado" name="estado" required>
                    <?php foreach ($estados as $est): ?>
                        <option value="<?= e($est) ?>" <?= ($datos['estado'] ?? '') === $est ? 'selected' : '' ?>><?= e($est) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="fecha_finalizacion">Fecha de finalización</label>
                <input type="date" id="fecha_finalizacion" name="fecha_finalizacion"
                       value="<?= e((string) ($datos['fecha_finalizacion'] ?? '')) ?>">
            </div>
        <?php endif; ?>
    </div>

    <div class="campo">
        <label for="descripcion_falla">Descripción de la falla / trabajo solicitado *</label>
        <textarea id="descripcion_falla" name="descripcion_falla" rows="3"
                  <?= $bloquearAdmin ? 'readonly' : 'required' ?>><?= e((string) ($datos['descripcion_falla'] ?? '')) ?></textarea>
        <?php if (!empty($errores['descripcion_falla'])): ?><small class="error-campo"><?= e($errores['descripcion_falla']) ?></small><?php endif; ?>
    </div>

    <?php if ($esEdicion): ?>
        <div class="campo">
            <label for="diagnostico">Diagnóstico técnico</label>
            <textarea id="diagnostico" name="diagnostico" rows="3" placeholder="Causa raíz encontrada en el equipo…"><?= e((string) ($datos['diagnostico'] ?? '')) ?></textarea>
        </div>

        <div class="campo">
            <label for="actividades_realizadas">Actividades realizadas</label>
            <textarea id="actividades_realizadas" name="actividades_realizadas" rows="3" placeholder="Refacciones cambiadas, ajustes, pruebas…"><?= e((string) ($datos['actividades_realizadas'] ?? '')) ?></textarea>
        </div>
    <?php endif; ?>

    <div class="form__acciones">
        <button type="submit" class="btn btn--primario"><?= $esEdicion ? 'Guardar cambios' : 'Crear orden' ?></button>
        <a href="<?= e(url('mantenimientos')) ?>" class="btn">Cancelar</a>
    </div>
</form>

<?php require RAIZ . '/views/layouts/footer.php'; ?>