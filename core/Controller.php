<?php
/**
 * Controller - Clase base de todos los controladores (la "C" de MVC).
 * Ofrece utilidades comunes: mostrar vistas, redirigir y proteger rutas.
 */
declare(strict_types=1);

abstract class Controller
{
    /** Muestra una vista de la carpeta views/. Ej: $this->vista('auth/login', [...]) */
    protected function vista(string $vista, array $datos = []): void
    {
        $archivo = RAIZ . '/views/' . $vista . '.php';
        if (!is_file($archivo)) {
            throw new RuntimeException("Vista no encontrada: $vista");
        }
        extract($datos, EXTR_SKIP);
        require $archivo;
    }

    protected function redirigir(string $ruta): never
    {
        header('Location: ' . url($ruta));
        exit;
    }

    protected function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Exige sesión iniciada; si no, manda al login. */
    protected function requerirLogin(): void
    {
        if (!Sesion::estaAutenticado()) {
            $this->redirigir('auth/login');
        }
    }

    /** Exige sesión iniciada y uno de los roles indicados; si no, responde 403. */
    protected function requerirRol(string ...$roles): void
    {
        $this->requerirLogin();
        if (!Sesion::tieneRol(...$roles)) {
            http_response_code(403);
            $codigo  = 403;
            $titulo  = 'No tienes permiso para ver esta sección';
            $mensaje = 'Tu rol no incluye acceso a esta página. Si lo necesitas, pide acceso a un administrador.';
            require RAIZ . '/views/errores/error.php';
            exit;
        }
    }
}
