<?php
/**
 * Modelo - Clase base de los modelos nuevos (Area, Equipo...).
 * Centraliza cómo se obtiene la conexión PDO desde la clase Database (Singleton).
 */
declare(strict_types=1);

abstract class Modelo
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = self::conexion();
        // Garantiza que un error SQL lance excepción y que los resultados sean arreglos asociativos.
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Misma lógica que Usuario::obtenerConexion(): acepta que Database::getInstance()
     * devuelva el PDO o un objeto con getConnection()/getConexion()/getPDO().
     */
    protected static function conexion(): PDO
    {
        $instancia = Database::getInstance();
        if ($instancia instanceof PDO) {
            return $instancia;
        }
        foreach (['getConnection', 'getConexion', 'getPDO', 'getPdo'] as $metodo) {
            if (method_exists($instancia, $metodo)) {
                return $instancia->$metodo();
            }
        }
        throw new RuntimeException('Database no expone un PDO. Revisa Modelo::conexion().');
    }
}
