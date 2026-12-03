<?php
/**
 * helpers.php - Funciones auxiliares usadas en las vistas.
 */
declare(strict_types=1);

/** Escapa texto para imprimirlo en HTML (previene XSS). Úsalo SIEMPRE en las vistas. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construye una URL interna: url('auth/login') -> /industrialcare/auth/login */
function url(string $ruta = ''): string
{
    return BASE_URL . '/' . ltrim($ruta, '/');
}

/** Campo oculto con el token CSRF para los formularios POST. */
function campo_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Sesion::tokenCsrf()) . '">';
}

/** Devuelve true si el usuario actual puede crear, editar o dar de baja equipos/órdenes. */
function puede_gestionar(): bool
{
    return Sesion::tieneRol('Administrador', 'Supervisor');
}

/** Devuelve true si el usuario actual es Administrador. */
function es_admin(): bool
{
    return Sesion::tieneRol('Administrador');
}

/** Devuelve la clase CSS de badge según el estado del equipo o mantenimiento. */
function clase_estado(?string $estado): string
{
    return match (strtolower(trim((string) $estado))) {
        'operativo', 'completado', 'finalizado' => 'badge-verde',
        'en_mantenimiento', 'en_proceso', 'pendiente', 'programado' => 'badge-amarillo',
        'fuera_de_servicio', 'critico', 'cancelado' => 'badge-rojo',
        default => 'badge-gris',
    };
}

/** Devuelve la clase CSS de badge según la prioridad del mantenimiento. */
function clase_prioridad(?string $prioridad): string
{
    return match (strtolower(trim((string) $prioridad))) {
        'alta', 'urgente', 'critica' => 'badge-rojo',
        'media' => 'badge-amarillo',
        'baja' => 'badge-azul',
        default => 'badge-gris',
    };
}

/** Formatea una fecha YYYY-MM-DD (o datetime) a DD/MM/YYYY para mostrar en vistas. */
function fecha_corta(?string $fecha): string
{
    if (empty($fecha)) {
        return '—';
    }
    $ts = strtotime($fecha);
    return $ts ? date('d/m/Y', $ts) : e($fecha);
}

/** Formatea una fecha YYYY-MM-DD (o datetime) en español, p. ej. "18 de ene de 2023". */
function fecha_es(?string $fecha): string
{
    if (empty($fecha)) {
        return '—';
    }
    $ts = strtotime($fecha);
    if (!$ts) {
        return e($fecha);
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];
    return date('d', $ts) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
}

/** Formatea una cantidad numérica como moneda, p. ej. "$900.00". */
function dinero(int|float|string|null $cantidad): string
{
    if ($cantidad === null || $cantidad === '') {
        return '$0.00';
    }
    return '$' . number_format((float) $cantidad, 2, '.', ',');
}