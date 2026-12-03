<?php
/**
 * Listado de órdenes de mantenimiento con filtros.
 * Recibe: $lista, $tecnicos, $estados, $tipos, $prioridades, $filtros, $total, $pagina, $paginas, $puedeGestionar
 */
$titulo  = 'Mantenimientos';
$seccion = 'mantenimientos';
require RAIZ . '/views/layouts/header.php';

$consulta = static function (int $p) use ($filtros): string {
    $q = array_filter([
        'q'          => $filtros['q'],
        'estado'     => $filtros['estado'],
        'tipo'       => $filtros['tipo'],
        'prioridad'  => $filtros['prioridad'],
        'id_tecnico' => $filtros['id_tecnico'] ?: null,
        'pagina'     => $p > 1 ? $p : null,
    ], fn($v) => $v !== null && $v !== '');
    return url('mantenimientos') . ($q ? '?' . http_build_query($q) : '');
};

$clasePrioridad = static function (string $p): string {
    return match ($p) {
        'Crítica' => 'estado estado--critico',
        'Alta'    => 'estado estado--alerta',
        'Media'   => 'estado estado--neutro',
        default   => 'estado estado--ok',
    };
};

$claseEstadoOrden = static function (string $e): string {
    return match ($e) {
        'Completado' => 'estado estado--ok',
        'En proceso' => 'estado estado--alerta',
        'Cancelado'  => 'estado estado--critico',
        default      => 'estado estado--neutro',
    };
};
?>

<div class="encabezado-pagina">
    <div>
        <h1>Órdenes de mantenimiento</h1>
        <p class="texto-suave"><?= $total ?> <?= $total === 1 ? 'orden registrada' : 'órdenes registradas' ?></p>
    </div>
    <?php if ($puedeGestionar): ?>
        <a href="<?= e(url('mantenimientos/crear')) ?>" class="btn btn--primario">+ Nueva orden</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(url('mantenimientos')) ?>" class="tarjeta filtros">
    <div class="filtros__grid">
        <div class="campo">
            <label for="f-q">Buscar</label>
            <input type="search" id="f-q" name="q" value="<?= e($filtros['q']) ?>" placeholder="Equipo, código o falla">
        </div>
        <div class="campo">
            <label for="f-estado">Estado</label>
            <select id="f-estado" name="estado">
                <option value="">Todos</option>
                <?php foreach ($estados as $est): ?>
                    <option value="<?= e($est) ?>" <?= $filtros['estado'] === $est ? 'selected' : '' ?>><?= e($est) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="f-tipo">Tipo</label>
            <select id="f-tipo" name="tipo">
                <option value="">Todos</option>
                <?php foreach ($tipos as $t): ?>
                    <option value="<?= e($t) ?>" <?= $filtros['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="f-prioridad">Prioridad</label>
            <select id="f-prioridad" name="prioridad">
                <option value="">Todas</option>
                <?php foreach ($prioridades as $pri): ?>
                    <option value="<?= e($pri) ?>" <?= $filtros['prioridad'] === $pri ? 'selected' : '' ?>><?= e($pri) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="f-tecnico">Técnico</label>
            <select id="f-tecnico" name="id_tecnico">
                <option value="">Todos</option>
                <?php foreach ($tecnicos as $tec): ?>
                    <option value="<?= (int) $tec['id_usuario'] ?>" <?= $filtros['id_tecnico'] === (int) $tec['id_usuario'] ? 'selected' : '' ?>>
                        <?= e($tec['nombre_completo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="filtros__acciones">
        <button type="submit" class="btn btn--secundario">Filtrar</button>
        <a href="<?= e(url('mantenimientos')) ?>" class="btn">Limpiar</a>
    </div>
</form>

<div class="tarjeta tabla-contenedor">
    <?php if (!$lista): ?>
        <p class="texto-suave">No hay órdenes de mantenimiento con los filtros seleccionados.</p>
    <?php else: ?>
        <table class="tabla">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Equipo</th>
                    <th>Tipo</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Programado</th>
                    <th>Técnico</th>
                    <?php if ($puedeGestionar): ?>
                        <th>Costo</th>
                    <?php endif; ?>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista as $m): ?>
                    <tr>
                        <td><strong>#<?= (int) $m['id_mantenimiento'] ?></strong></td>
                        <td>
                            <strong><?= e($m['equipo_nombre']) ?></strong><br>
                            <small class="texto-suave"><?= e($m['codigo_interno']) ?> · <?= e($m['area_nombre']) ?></small>
                        </td>
                        <td><?= e($m['tipo']) ?></td>
                        <td><span class="<?= e($clasePrioridad($m['prioridad'])) ?>"><?= e($m['prioridad']) ?></span></td>
                        <td><span class="<?= e($claseEstadoOrden($m['estado'])) ?>"><?= e($m['estado']) ?></span></td>
                        <td><?= e(fecha_corta($m['fecha_programada'])) ?></td>
                        <td><?= e($m['tecnico_nombre'] ?? 'Sin asignar') ?></td>
                        <?php if ($puedeGestionar): ?>
                            <td><?= e(dinero($m['costo'])) ?></td>
                        <?php endif; ?>
                        <td class="tabla__acciones">
                            <a href="<?= e(url('mantenimientos/ver/' . (int) $m['id_mantenimiento'])) ?>" class="btn btn--sm">Ver</a>
                            <a href="<?= e(url('mantenimientos/editar/' . (int) $m['id_mantenimiento'])) ?>" class="btn btn--sm btn--secundario">Atender</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($paginas > 1): ?>
    <nav class="paginacion" aria-label="Paginación">
        <?php if ($pagina > 1): ?>
            <a href="<?= e($consulta($pagina - 1)) ?>" class="btn btn--sm">← Anterior</a>
        <?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?>
            <a href="<?= e($consulta($pagina + 1)) ?>" class="btn btn--sm">Siguiente →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require RAIZ . '/views/layouts/footer.php'; ?>