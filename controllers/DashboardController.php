<?php
/**
 * DashboardController - Panel principal con KPIs operativos y financieros.
 */
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function __construct()
    {
        $this->requerirLogin();
    }

    public function index(): void
    {
        $pdo = Database::getConnection();

        // 1. KPIs de Maquinaria
        $kpisEquipos = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(estado = 'Operativo') AS operativos,
                SUM(estado = 'En mantenimiento') AS en_mantenimiento,
                SUM(estado = 'Fuera de servicio') AS fuera_servicio
             FROM equipos
             WHERE activo = 1"
        )->fetch() ?: ['total' => 0, 'operativos' => 0, 'en_mantenimiento' => 0, 'fuera_servicio' => 0];

        // 2. KPIs de Órdenes de Mantenimiento
        $kpisOrdenes = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(estado = 'Pendiente') AS pendientes,
                SUM(estado = 'En proceso') AS en_proceso,
                SUM(estado = 'Completado') AS completadas,
                COALESCE(SUM(costo), 0) AS costo_total
             FROM mantenimientos"
        )->fetch() ?: ['total' => 0, 'pendientes' => 0, 'en_proceso' => 0, 'completadas' => 0, 'costo_total' => 0];

        // 3. Órdenes activas prioritarias (Pendientes o En proceso)
        $ordenesActivas = $pdo->query(
            "SELECT m.id_mantenimiento, m.tipo, m.prioridad, m.estado, m.fecha_programada,
                    e.codigo_interno, e.nombre AS equipo_nombre,
                    a.nombre AS area_nombre,
                    u.nombre_completo AS tecnico_nombre
             FROM mantenimientos m
             INNER JOIN equipos e ON e.id_equipo = m.id_equipo
             INNER JOIN areas a ON a.id_area = e.id_area
             LEFT JOIN usuarios u ON u.id_usuario = m.id_tecnico
             WHERE m.estado IN ('Pendiente', 'En proceso')
             ORDER BY FIELD(m.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'), m.fecha_programada ASC
             LIMIT 6"
        )->fetchAll();

        // 4. Distribución de equipos y costos por área
        $porArea = $pdo->query(
            "SELECT a.nombre AS area,
                    COUNT(DISTINCT e.id_equipo) AS total_equipos,
                    COALESCE(SUM(m.costo), 0) AS costo_area
             FROM areas a
             LEFT JOIN equipos e ON e.id_area = a.id_area AND e.activo = 1
             LEFT JOIN mantenimientos m ON m.id_equipo = e.id_equipo
             GROUP BY a.id_area, a.nombre
             ORDER BY total_equipos DESC, a.nombre ASC"
        )->fetchAll();

        $totalEquipos = max(1, (int) $kpisEquipos['total']);
        $disponibilidad = round(((int) $kpisEquipos['operativos'] / $totalEquipos) * 100, 1);

        $this->vista('dashboard/index', [
            'usuario'        => Sesion::usuario(),
            'kpisEquipos'    => $kpisEquipos,
            'kpisOrdenes'    => $kpisOrdenes,
            'disponibilidad' => $disponibilidad,
            'ordenesActivas' => $ordenesActivas,
            'porArea'        => $porArea,
            'puedeGestionar' => puede_gestionar(),
        ]);
    }
}