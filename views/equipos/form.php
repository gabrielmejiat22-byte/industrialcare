<?php
/**
 * Formulario compartido de alta y edición de equipos.
 * Recibe: $tituloPagina, $accion, $datos, $errores, $estados, $areas, $limites, $equipo (null al crear)
 */
$titulo  = $tituloPagina;
$seccion = 'equipos';
require RAIZ . '/views/layouts/header.php';

$val = fn(string $k): string => (string) ($datos[$k] ?? '');
$err = fn(string $k): string => isset($errores[$k])
    ? '<p class="campo__error" id="err-' . e($k) . '" role="alert">' . e($errores[$k]) . '</p>' : '';
$inv = fn(string $k): string => isset($errores[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : '';
?>
<div class="encabezado">
    <div>
        <h1><?= e($tituloPagina) ?></h1>
        <?php if (!$equipo): ?>
            <p class="texto-suave">Al guardar se genera automáticamente el código QR del equipo.</p>
        <?php else: ?>
            <p class="texto-suave">El código QR no cambia al editar: las etiquetas ya impresas siguen funcionando.</p>
        <?php endif; ?>
    </div>
    <a class="btn btn--claro" href="<?= e($equipo ? url('equipos/ver/' . $equipo['id_equipo']) : url('equipos')) ?>">Cancelar</a>
</div>

<form class="tarjeta formulario" method="post" action="<?= e($accion) ?>" novalidate>
    <?= campo_csrf() ?>
    <?php if ($errores): ?>
        <div class="alerta alerta--error" role="alert">Revisa los campos marcados antes de guardar.</div>
    <?php endif; ?>

    <div class="form-grid">
        <div class="campo">
            <label for="nombre">Nombre del equipo *</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($val('nombre')) ?>" maxlength="<?= (int) $limites['nombre'] ?>" required<?= $inv('nombre') ?>>
            <?= $err('nombre') ?>
        </div>
        <div class="campo">
            <label for="codigo_interno">Código interno *</label>
            <input type="text" id="codigo_interno" name="codigo_interno" value="<?= e($val('codigo_interno')) ?>" maxlength="<?= (int) $limites['codigo_interno'] ?>" required<?= $inv('codigo_interno') ?>>
            <?= $err('codigo_interno') ?>
        </div>
        <div class="campo">
            <label for="id_area">Área *</label>
            <select id="id_area" name="id_area" required<?= $inv('id_area') ?>>
                <option value="">Elige un área</option>
                <?php foreach ($areas as $a): ?>
                    <option value="<?= (int) $a['id_area'] ?>" <?= (int) $val('id_area') === (int) $a['id_area'] ? 'selected' : '' ?>><?= e($a['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('id_area') ?>
        </div>
        <div class="campo">
            <label for="estado">Estado operativo *</label>
            <select id="estado" name="estado" required<?= $inv('estado') ?>>
                <?php foreach ($estados as $est): ?>
                    <option value="<?= e($est) ?>" <?= $val('estado') === $est ? 'selected' : '' ?>><?= e($est) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('estado') ?>
        </div>
        <div class="campo">
            <label for="marca">Marca</label>
            <input type="text" id="marca" name="marca" value="<?= e($val('marca')) ?>" maxlength="<?= (int) $limites['marca'] ?>"<?= $inv('marca') ?>>
            <?= $err('marca') ?>
        </div>
        <div class="campo">
            <label for="modelo">Modelo</label>
            <input type="text" id="modelo" name="modelo" value="<?= e($val('modelo')) ?>" maxlength="<?= (int) $limites['modelo'] ?>"<?= $inv('modelo') ?>>
            <?= $err('modelo') ?>
        </div>
        <div class="campo">
            <label for="numero_serie">Número de serie</label>
            <input type="text" id="numero_serie" name="numero_serie" value="<?= e($val('numero_serie')) ?>" maxlength="<?= (int) $limites['numero_serie'] ?>"<?= $inv('numero_serie') ?>>
            <?= $err('numero_serie') ?>
        </div>
        <div class="campo">
            <label for="fecha_adquisicion">Fecha de adquisición</label>
            <input type="date" id="fecha_adquisicion" name="fecha_adquisicion" value="<?= e($val('fecha_adquisicion')) ?>" max="<?= e(date('Y-m-d')) ?>"<?= $inv('fecha_adquisicion') ?>>
            <?= $err('fecha_adquisicion') ?>
        </div>
        <div class="campo campo--ancho">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="4" maxlength="<?= (int) $limites['descripcion'] ?>"<?= $inv('descripcion') ?>><?= e($val('descripcion')) ?></textarea>
            <?= $err('descripcion') ?>
        </div>
    </div>

    <div class="formulario__acciones">
        <button type="submit" class="btn"><?= $equipo ? 'Guardar cambios' : 'Registrar equipo' ?></button>
    </div>
</form>
<?php require RAIZ . '/views/layouts/footer.php'; ?>
