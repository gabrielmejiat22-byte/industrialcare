<?php
/**
 * index.php - Controlador frontal y enrutador de IndustrialCare.
 */
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

// Cabeceras de seguridad básicas para todas las respuestas.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

Sesion::iniciar();

// ---- Enrutador ----------------------------------------------------------
$partes      = array_values(array_filter(explode('/', trim($_GET['url'] ?? '', '/')), 'strlen'));
$controlador = strtolower($partes[0] ?? 'dashboard');
$metodo      = strtolower($partes[1] ?? 'index');
$parametros  = array_slice($partes, 2);

try {
    if (!preg_match('/^[a-z][a-z0-9]*$/', $controlador) || !preg_match('/^[a-z][a-z0-9]*$/', $metodo)) {
        throw new RutaNoEncontrada();
    }

    $clase = ucfirst($controlador) . 'Controller';
    if (!class_exists($clase)) {
        throw new RutaNoEncontrada();
    }

    if (!method_exists($clase, $metodo)) {
        throw new RutaNoEncontrada();
    }
    $reflexion = new ReflectionMethod($clase, $metodo);
    if (!$reflexion->isPublic() || $reflexion->isStatic() || $reflexion->getDeclaringClass()->getName() !== $clase) {
        throw new RutaNoEncontrada();
    }

    (new $clase())->$metodo(...$parametros);
} catch (RutaNoEncontrada $e) {
    http_response_code(404);
    require RAIZ . '/views/errores/error.php';
} catch (Throwable $e) {
    error_log('[IndustrialCare] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $codigo  = 500;
    $titulo  = 'Ocurrió un error en el servidor';
    $mensaje = APP_DEBUG ? $e->getMessage() : 'Intenta de nuevo en unos minutos.';
    require RAIZ . '/views/errores/error.php';
}