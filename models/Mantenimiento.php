<?php
/**
 * Mantenimiento - Modelo para gestión de órdenes de mantenimiento preventivo y correctivo.
 */
declare(strict_types=1);

final class Mantenimiento
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function tiposPermitidos(): array
    {
        return ['Preventivo', 'Correctivo'];
    }

    public function prioridadesPermitidas(): array
    {
        return ['Baja', 'Media', 'Alta', 'Crítica'];
    }

    public function estadosPermitidos(): array
    {
        return ['Pendiente', 'En proceso', 'Completado', 'Cancelado'];
    }

    public function contar(array $filtros = []): int
    {
        [$where, $params] = $this->construirFiltros($filtros);
        $sql = "SELECT COUNT(*)
                FROM mantenimientos m
                INNER JOIN equipos e ON e.id_equipo = m.id_equipo
                $where";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function listar(array $filtros = [], int $pagina = 1, int $porPagina = 15): array
    {
        [$where, $params] = $this->construirFiltros($filtros);
        $offset = max(0, ($pagina - 1) * $porPagina);

        $sql = "SELECT m.*,
                       e.codigo_interno, e.nombre AS equipo_nombre,
                       a.nombre AS area_nombre,
                       u.nombre_completo AS tecnico_nombre
                FROM mantenimientos m
                INNER JOIN equipos e ON e.id_equipo = m.id_equipo
                INNER JOIN areas a ON a.id_area = e.id_area
                LEFT JOIN usuarios u ON u.id_usuario = m.id_tecnico
                $where
                ORDER BY
                    FIELD(m.estado, 'En proceso', 'Pendiente', 'Completado', 'Cancelado'),
                    FIELD(m.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'),
                    m.fecha_programada ASC,
                    m.id_mantenimiento DESC
                LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $sql = "SELECT m.*,
                       e.codigo_interno, e.nombre AS equipo_nombre, e.estado AS equipo_estado,
                       a.nombre AS area_nombre,
                       u.nombre_completo AS tecnico_nombre
                FROM mantenimientos m
                INNER JOIN equipos e ON e.id_equipo = m.id_equipo
                INNER JOIN areas a ON a.id_area = e.id_area
                LEFT JOIN usuarios u ON u.id_usuario = m.id_tecnico
                WHERE m.id_mantenimiento = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crear(array $datos): int
    {
        $sql = "INSERT INTO mantenimientos
                (id_equipo, id_tecnico, tipo, prioridad, descripcion_falla, fecha_programada, estado, costo)
                VALUES
                (:id_equipo, :id_tecnico, :tipo, :prioridad, :descripcion_falla, :fecha_programada, 'Pendiente', :costo)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_equipo'         => $datos['id_equipo'],
            'id_tecnico'        => $datos['id_tecnico'],
            'tipo'              => $datos['tipo'],
            'prioridad'         => $datos['prioridad'],
            'descripcion_falla' => $datos['descripcion_falla'],
            'fecha_programada'  => $datos['fecha_programada'],
            'costo'             => $datos['costo'] ?? 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $sql = "UPDATE mantenimientos
                SET id_equipo = :id_equipo,
                    id_tecnico = :id_tecnico,
                    tipo = :tipo,
                    prioridad = :prioridad,
                    descripcion_falla = :descripcion_falla,
                    diagnostico = :diagnostico,
                    actividades_realizadas = :actividades_realizadas,
                    costo = :costo,
                    fecha_programada = :fecha_programada,
                    fecha_finalizacion = :fecha_finalizacion,
                    estado = :estado
                WHERE id_mantenimiento = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id'                     => $id,
            'id_equipo'              => $datos['id_equipo'],
            'id_tecnico'             => $datos['id_tecnico'],
            'tipo'                   => $datos['tipo'],
            'prioridad'              => $datos['prioridad'],
            'descripcion_falla'      => $datos['descripcion_falla'],
            'diagnostico'            => $datos['diagnostico'],
            'actividades_realizadas' => $datos['actividades_realizadas'],
            'costo'                  => $datos['costo'],
            'fecha_programada'       => $datos['fecha_programada'],
            'fecha_finalizacion'     => $datos['fecha_finalizacion'],
            'estado'                 => $datos['estado'],
        ]);
    }

    public function equiposActivos(): array
    {
        $sql = "SELECT e.id_equipo, e.codigo_interno, e.nombre, a.nombre AS area_nombre
                FROM equipos e
                INNER JOIN areas a ON a.id_area = e.id_area
                WHERE e.activo = 1
                ORDER BY e.codigo_interno ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function tecnicosActivos(): array
    {
        $sql = "SELECT u.id_usuario, u.nombre_completo
                FROM usuarios u
                INNER JOIN roles r ON r.id_rol = u.id_rol
                WHERE u.activo = 1 AND r.nombre IN ('Técnico', 'Supervisor', 'Administrador')
                ORDER BY u.nombre_completo ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    private function construirFiltros(array $filtros): array
    {
        $condiciones = [];
        $params = [];

        if (!empty($filtros['estado'])) {
            $condiciones[] = 'm.estado = :estado';
            $params['estado'] = $filtros['estado'];
        }
        if (!empty($filtros['tipo'])) {
            $condiciones[] = 'm.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }
        if (!empty($filtros['prioridad'])) {
            $condiciones[] = 'm.prioridad = :prioridad';
            $params['prioridad'] = $filtros['prioridad'];
        }
        if (!empty($filtros['id_tecnico'])) {
            $condiciones[] = 'm.id_tecnico = :id_tecnico';
            $params['id_tecnico'] = (int) $filtros['id_tecnico'];
        }
        if (!empty($filtros['q'])) {
            $condiciones[] = '(e.nombre LIKE :q OR e.codigo_interno LIKE :q OR m.descripcion_falla LIKE :q)';
            $params['q'] = '%' . $filtros['q'] . '%';
        }

        $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
        return [$where, $params];
    }
}