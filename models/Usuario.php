<?php
/**
 * Usuario - Modelo de la tabla `usuarios` (la "M" de MVC).
 * Toda la comunicación con la base de datos de usuarios vive aquí.
 * Siempre usa consultas PDO preparadas (parámetros :nombre) contra inyección SQL.
 */
declare(strict_types=1);

final class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = self::obtenerConexion();
    }

    /**
     * Obtiene el PDO desde la clase Database (Singleton).
     * Acepta que Database::getInstance() devuelva el PDO directamente o un objeto
     * con un método getConnection()/getConexion()/getPDO(). Si tu Database.php usa
     * otro nombre, cámbialo aquí: es el ÚNICO punto del módulo que depende de él.
     */
    private static function obtenerConexion(): PDO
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
        throw new RuntimeException('Database no expone un PDO. Revisa Usuario::obtenerConexion().');
    }

    /** Busca un usuario (con el nombre de su rol) por correo. Devuelve null si no existe. */
    public function buscarPorCorreo(string $correo): ?array
    {
        $sql = 'SELECT u.id_usuario, u.id_rol, u.nombre_completo, u.correo,
                       u.password_hash, u.activo, r.nombre AS rol
                  FROM usuarios u
                  INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE u.correo = :correo
                 LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Verifica credenciales. Devuelve los datos del usuario (SIN el hash) o null.
     * No distingue entre "correo inexistente", "contraseña incorrecta" y "cuenta
     * inactiva": así no se revela qué correos existen en el sistema.
     */
    public function autenticar(string $correo, string $password): ?array
    {
        $usuario = $this->buscarPorCorreo($correo);

        // Si el usuario no existe se verifica contra un hash falso para que la
        // respuesta tarde lo mismo (evita deducir correos válidos por el tiempo).
        static $hashFalso = null;
        $hashFalso ??= password_hash('contrasena-falsa', PASSWORD_DEFAULT);
        $hash = $usuario['password_hash'] ?? $hashFalso;

        $passwordOk = password_verify($password, $hash);
        if ($usuario === null || !$passwordOk || (int) $usuario['activo'] !== 1) {
            return null;
        }

        // Si PHP mejora el algoritmo/costo por defecto, se actualiza el hash guardado.
        if (password_needs_rehash($usuario['password_hash'], PASSWORD_DEFAULT)) {
            $this->actualizarHash((int) $usuario['id_usuario'], password_hash($password, PASSWORD_DEFAULT));
        }

        unset($usuario['password_hash']);
        return $usuario;
    }

    private function actualizarHash(int $idUsuario, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id');
        $stmt->execute([':hash' => $hash, ':id' => $idUsuario]);
    }

    /** Usado por el script de consola database/establecer_password.php */
    public function cambiarPasswordPorCorreo(string $correo, string $passwordNueva): bool
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE correo = :correo');
        $stmt->execute([
            ':hash'   => password_hash($passwordNueva, PASSWORD_DEFAULT),
            ':correo' => $correo,
        ]);
        return $stmt->rowCount() > 0;
    }
}
