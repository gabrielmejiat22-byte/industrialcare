<?php
/**
 * Sesion - Manejo centralizado de la sesión PHP.
 *
 *  - Cookie de sesión con HttpOnly, Secure (si hay HTTPS) y SameSite=Lax.
 *  - Expiración por inactividad.
 *  - Token CSRF para formularios POST.
 *  - Datos del usuario autenticado y verificación de roles.
 */
declare(strict_types=1);

final class Sesion
{
    /** Segundos de inactividad antes de cerrar la sesión (30 minutos). */
    private const INACTIVIDAD_MAXIMA = 1800;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        ini_set('session.use_strict_mode', '1');   // rechaza IDs de sesión inventados
        ini_set('session.use_only_cookies', '1');  // nunca el ID en la URL
        session_name('INDUSTRIALCARE_SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (isset($_SESSION['ultima_actividad'])
            && (time() - (int) $_SESSION['ultima_actividad']) > self::INACTIVIDAD_MAXIMA) {
            self::cerrar('Tu sesión expiró por inactividad. Inicia sesión de nuevo.');
        }
        $_SESSION['ultima_actividad'] = time();
    }

    /** Guarda al usuario autenticado. Regenera el ID para evitar "session fixation". */
    public static function iniciarSesionUsuario(array $usuario): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id_usuario' => (int) $usuario['id_usuario'],
            'id_rol'     => (int) $usuario['id_rol'],
            'rol'        => (string) $usuario['rol'],
            'nombre'     => (string) $usuario['nombre_completo'],
            'correo'     => (string) $usuario['correo'],
        ];
        $_SESSION['ultima_actividad'] = time();
    }

    public static function estaAutenticado(): bool
    {
        return isset($_SESSION['usuario']['id_usuario']);
    }

    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    /** ¿El usuario tiene alguno de estos roles? Ej: tieneRol('Administrador', 'Supervisor') */
    public static function tieneRol(string ...$roles): bool
    {
        return self::estaAutenticado() && in_array($_SESSION['usuario']['rol'], $roles, true);
    }

    /** Destruye la sesión y abre una nueva (limpia) con un mensaje opcional. */
    public static function cerrar(?string $aviso = null): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();

        session_start();
        session_regenerate_id(true);
        if ($aviso !== null) {
            self::flash('aviso', $aviso);
        }
    }

    // ---- Mensajes flash (se muestran una sola vez) -------------------------
    public static function flash(string $clave, string $mensaje): void
    {
        $_SESSION['flash'][$clave] = $mensaje;
    }

    public static function leerFlash(string $clave): ?string
    {
        $mensaje = $_SESSION['flash'][$clave] ?? null;
        unset($_SESSION['flash'][$clave]);
        return $mensaje;
    }

    // ---- CSRF ----------------------------------------------------------------
    public static function tokenCsrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validarCsrf(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
