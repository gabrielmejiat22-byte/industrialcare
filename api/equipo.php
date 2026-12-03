<?php
/**
 * api/equipo.php - Web Service REST/JSON para consulta de maquinaria por QR o código interno.
 * Endpoint: GET /industrialcare/api/equipo.php?codigo_qr=CODIGO
 */
declare(strict_types=1);

define('SCRIPT_EN_SUBCARPETA', true);
require_once __DIR__ . '/../core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido. Usa GET.'], JSON_UNESCAPED_UNICODE);
    exit;
}

Sesion::iniciar();

if (!Sesion::estaAutenticado()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Inicia sesión para consultar la ficha del equipo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$codigo = trim((string) ($_GET['codigo_qr'] ?? $_GET['qr'] ?? $_GET['codigo'] ?? ''));

if ($codigo === '' || strlen($codigo) > 64) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Parámetro codigo_qr requerido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare(
        'SELECT e.id_equipo, e.codigo_interno, e.codigo_qr, e.nombre, e.marca, e.modelo,
                e.numero_serie, e.fecha_adquisicion, e.estado, e.descripcion, e.activo,
                e.id_area, a.nombre AS area_nombre
         FROM equipos e
         INNER JOIN areas a ON a.id_area = e.id_area
         WHERE (e.codigo_qr = :qr OR e.codigo_interno = :interno)
         LIMIT 1'
    );
    $stmt->execute(['qr' => $codigo, 'interno' => $codigo]);
    $fila = $stmt->fetch();

    if (!$fila) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Equipo no encontrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtMant = $pdo->prepare(
        'SELECT m.id_mantenimiento, m.tipo, m.prioridad, m.descripcion_falla,
                m.diagnostico, m.actividades_realizadas, m.costo,
                m.fecha_programada, m.fecha_finalizacion, m.estado,
                u.nombre_completo AS tecnico
         FROM mantenimientos m
         LEFT JOIN usuarios u ON u.id_usuario = m.id_tecnico
         WHERE m.id_equipo = :id_equipo
         ORDER BY COALESCE(m.fecha_finalizacion, m.fecha_programada, m.creado_en) DESC
         LIMIT 15'
    );
    $stmtMant->execute(['id_equipo' => (int) $fila['id_equipo']]);
    $historial = $stmtMant->fetchAll();

    $puedeVerCostos = puede_gestionar();
    foreach ($historial as &$m) {
        if (!$puedeVerCostos) {
            unset($m['costo']);
        }
    }
    unset($m);

    $equipo = [
        'id_equipo'         => (int) $fila['id_equipo'],
        'codigo_interno'    => $fila['codigo_interno'],
        'codigo_qr'         => $fila['codigo_qr'],
        'nombre'            => $fila['nombre'],
        'marca'             => $fila['marca'],
        'modelo'            => $fila['modelo'],
        'numero_serie'      => $fila['numero_serie'],
        'fecha_adquisicion' => $fila['fecha_adquisicion'],
        'estado'            => $fila['estado'],
        'descripcion'       => $fila['descripcion'],
        'activo'            => (int) $fila['activo'],
        'area'              => [
            'id_area' => (int) $fila['id_area'],
            'nombre'  => $fila['area_nombre'],
        ],
    ];

    echo json_encode([
        'ok'        => true,
        'equipo'    => $equipo,
        'resumen'   => [
            'total_mantenimientos' => count($historial),
        ],
        'historial' => $historial,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    error_log('[IndustrialCare API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno del servidor.'], JSON_UNESCAPED_UNICODE);
}