<?php
/**
 * Area - Modelo de la tabla `areas` (Corte, Pespunte, Montado, Ensuelado, Adorno y Empaque...).
 */
declare(strict_types=1);

final class Area extends Modelo
{
    /** Todas las áreas ordenadas por nombre (para los <select> de filtros y formularios). */
    public function todas(): array
    {
        return $this->db->query('SELECT id_area, nombre, descripcion FROM areas ORDER BY nombre')->fetchAll();
    }
}
