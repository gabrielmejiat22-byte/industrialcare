<?php
/**
 * Equipo - Modelo de la tabla `equipos`.
 * Consultas siempre con parámetros enlazados (PDO preparado). Los nombres de columna
 * que se interpolan en el SQL salen de listas fijas del propio código, nunca del usuario.
 */
declare(strict_types=1);

final class Equipo extends Modelo
{
    /** Se usan solo si la columna `estado` no es ENUM (ver estadosPermitidos). */
    private const ESTADOS_POR_DEFECTO = ['Operativo', 'En mantenimiento', 'Fuera de servicio'];

    /** Máximo de caracteres que aceptamos por campo (se reduce si la columna es más corta). */
    private const LIMITES = [
        'nombre' => 100, 'codigo_interno' => 40, 'marca' => 60,
        'modelo' => 60, 'numero_serie' => 60, 'descripcion' => 1000,
    ];

    private ?array $cacheEstados = null;
    private ?array $cacheLongitudes = null;

    // ---- Metadatos del esquema ----------------------------------------------

    /**
     * Valores válidos de `estado`. Si la columna es ENUM se leen de la propia tabla,
     * así el sistema usa exactamente los valores de tu base de datos.
     */
    public function estadosPermitidos(): array
    {
        if ($this->cacheEstados !== null) {
            return $this->cacheEstados;
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM equipos LIKE 'estado'")->fetch();
            if ($col && preg_match('/^enum\((.*)\)$/i', (string) $col['Type'], $m)) {
                preg_match_all("/'((?:[^']|'')*)'/", $m[1], $valores);
                return $this->cacheEstados = array_map(fn($v) => str_replace("''", "'", $v), $valores[1]);
            }
        } catch (Throwable) {
            // Si el motor no soporta SHOW COLUMNS, seguimos con el plan B.
        }
        $existentes = $this->db->query("SELECT DISTINCT estado FROM equipos WHERE estado IS NOT NULL AND estado <> ''")
                               ->fetchAll(PDO::FETCH_COLUMN);
        return $this->cacheEstados = array_values(array_unique(array_merge(self::ESTADOS_POR_DEFECTO, $existentes)));
    }

    /** Longitud máxima real permitida para un campo de texto (mínimo entre la BD y nuestro tope). */
    public function limite(string $columna): int
    {
        if ($this->cacheLongitudes === null) {
            $this->cacheLongitudes = [];
            try {
                $stmt = $this->db->prepare(
                    "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'equipos'"
                );
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$nombre, $largo]) {
                    $this->cacheLongitudes[strtolower((string) $nombre)] = $largo === null ? 0 : (int) $largo;
                }
            } catch (Throwable) {
                // Sin metadatos: usamos solo nuestros topes.
            }
        }
        $tope = self::LIMITES[$columna] ?? 100;
        $real = $this->cacheLongitudes[$columna] ?? 0;
        return $real > 0 ? min($tope, $real) : $tope;
    }

    // ---- Listado con filtros --------------------------------------------------

    /**
     * Filtros esperados: id_area (int, 0 = todas), estado (string, '' = todos),
     * activo ('1', '0' o 'todos') y q (texto libre).
     */
    private function construirFiltros(array $f): array
    {
        $where = [];
        $params = [];

        if (($f['id_area'] ?? 0) > 0) {
            $where[] = 'e.id_area = :id_area';
            $params[':id_area'] = [(int) $f['id_area'], PDO::PARAM_INT];
        }
        if (($f['estado'] ?? '') !== '') {
            $where[] = 'e.estado = :estado';
            $params[':estado'] = [(string) $f['estado'], PDO::PARAM_STR];
        }
        if (in_array($f['activo'] ?? 'todos', ['1', '0'], true)) {
            $where[] = 'e.activo = :activo';
            $params[':activo'] = [(int) $f['activo'], PDO::PARAM_INT];
        }
        if (($f['q'] ?? '') !== '') {
            // '!' es el carácter de escape para que %, _ escritos por el usuario sean texto normal.
            $patron = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) $f['q']) . '%';
            $condiciones = [];
            foreach (['nombre', 'codigo_interno', 'marca', 'modelo', 'numero_serie'] as $i => $columna) {
                $condiciones[] = "e.$columna LIKE :q$i ESCAPE '!'";
                $params[":q$i"] = [$patron, PDO::PARAM_STR];
            }
            $where[] = '(' . implode(' OR ', $condiciones) . ')';
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function enlazar(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $nombre => [$valor, $tipo]) {
            $stmt->bindValue($nombre, $valor, $tipo);
        }
    }

    public function contar(array $filtros): int
    {
        [$where, $params] = $this->construirFiltros($filtros);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM equipos e $where");
        $this->enlazar($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        [$where, $params] = $this->construirFiltros($filtros);
        $sql = "SELECT e.id_equipo, e.codigo_interno, e.nombre, e.marca, e.modelo, e.estado, e.activo,
                       a.nombre AS area_nombre
                  FROM equipos e
                  LEFT JOIN areas a ON a.id_area = e.id_area
                  $where
                 ORDER BY e.activo DESC, e.nombre ASC, e.id_equipo ASC
                 LIMIT :limite OFFSET :desplazamiento";
        $stmt = $this->db->prepare($sql);
        $this->enlazar($stmt, $params);
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ---- Consulta de un equipo ------------------------------------------------

    private const SELECT_FICHA = 'SELECT e.*, a.nombre AS area_nombre, a.descripcion AS area_descripcion
                                    FROM equipos e LEFT JOIN areas a ON a.id_area = e.id_area';

    public function obtener(int $idEquipo): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_FICHA . ' WHERE e.id_equipo = :id LIMIT 1');
        $stmt->execute([':id' => $idEquipo]);
        return $stmt->fetch() ?: null;
    }

    /** $campo solo puede ser 'codigo_qr' o 'codigo_interno'. */
    public function obtenerPorCodigo(string $campo, string $valor): ?array
    {
        if (!in_array($campo, ['codigo_qr', 'codigo_interno'], true)) {
            throw new InvalidArgumentException('Campo de búsqueda no permitido.');
        }
        $stmt = $this->db->prepare(self::SELECT_FICHA . " WHERE e.$campo = :valor LIMIT 1");
        $stmt->execute([':valor' => $valor]);
        return $stmt->fetch() ?: null;
    }

    /** Historial de mantenimientos del equipo (más reciente primero), con el nombre del técnico. */
    public function historial(int $idEquipo, int $limite = 50): array
    {
        $sql = 'SELECT m.id_mantenimiento, m.tipo, m.prioridad, m.estado, m.descripcion_falla,
                       m.diagnostico, m.actividades_realizadas, m.costo, m.fecha_programada,
                       m.fecha_finalizacion, m.creado_en, u.nombre_completo AS tecnico
                  FROM mantenimientos m
                  LEFT JOIN usuarios u ON u.id_usuario = m.id_tecnico
                 WHERE m.id_equipo = :id
                 ORDER BY COALESCE(m.fecha_finalizacion, m.fecha_programada, m.creado_en) DESC, m.id_mantenimiento DESC
                 LIMIT :limite';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $idEquipo, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ---- Escritura --------------------------------------------------------------

    public function existeCodigoInterno(string $codigo, ?int $excluirId = null): bool
    {
        $sql = 'SELECT 1 FROM equipos WHERE codigo_interno = :codigo';
        $params = [':codigo' => $codigo];
        if ($excluirId !== null) {
            $sql .= ' AND id_equipo <> :id';
            $params[':id'] = $excluirId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Código del QR: 16 caracteres hexadecimales aleatorios (64 bits). No es secuencial,
     * así que nadie puede adivinar el QR de otro equipo, y no contiene información del equipo.
     */
    private function generarCodigoQr(): string
    {
        $stmt = $this->db->prepare('SELECT 1 FROM equipos WHERE codigo_qr = :qr LIMIT 1');
        for ($i = 0; $i < 10; $i++) {
            $codigo = strtoupper(bin2hex(random_bytes(8)));
            $stmt->execute([':qr' => $codigo]);
            if (!$stmt->fetchColumn()) {
                return $codigo;
            }
        }
        throw new RuntimeException('No se pudo generar un código QR único.');
    }

    /** Inserta el equipo con un codigo_qr único generado automáticamente. Devuelve el id nuevo. */
    public function crear(array $d): int
    {
        $sql = 'INSERT INTO equipos
                    (id_area, codigo_interno, codigo_qr, nombre, marca, modelo, numero_serie,
                     fecha_adquisicion, estado, descripcion, activo, creado_en)
                VALUES
                    (:id_area, :codigo_interno, :codigo_qr, :nombre, :marca, :modelo, :numero_serie,
                     :fecha_adquisicion, :estado, :descripcion, 1, NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->parametros($d) + [':codigo_qr' => $this->generarCodigoQr()]);
        return (int) $this->db->lastInsertId();
    }

    /** Actualiza los datos del equipo. El codigo_qr NUNCA cambia (las etiquetas impresas siguen sirviendo). */
    public function actualizar(int $idEquipo, array $d): void
    {
        $sql = 'UPDATE equipos
                   SET id_area = :id_area, codigo_interno = :codigo_interno, nombre = :nombre,
                       marca = :marca, modelo = :modelo, numero_serie = :numero_serie,
                       fecha_adquisicion = :fecha_adquisicion, estado = :estado, descripcion = :descripcion
                 WHERE id_equipo = :id_equipo';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->parametros($d) + [':id_equipo' => $idEquipo]);
    }

    /** Baja lógica (activo = 0) o reactivación (activo = 1). No se borra ningún registro. */
    public function cambiarActivo(int $idEquipo, bool $activo): void
    {
        $stmt = $this->db->prepare('UPDATE equipos SET activo = :activo WHERE id_equipo = :id');
        $stmt->execute([':activo' => $activo ? 1 : 0, ':id' => $idEquipo]);
    }

    private function parametros(array $d): array
    {
        return [
            ':id_area'           => (int) $d['id_area'],
            ':codigo_interno'    => $d['codigo_interno'],
            ':nombre'            => $d['nombre'],
            ':marca'             => $d['marca'],
            ':modelo'            => $d['modelo'],
            ':numero_serie'      => $d['numero_serie'],
            ':fecha_adquisicion' => $d['fecha_adquisicion'],
            ':estado'            => $d['estado'],
            ':descripcion'       => $d['descripcion'],
        ];
    }
}
