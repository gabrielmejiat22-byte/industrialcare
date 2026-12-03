<?php
/**
 * bootstrap.php - Arranque común de la aplicación.
 * Lo cargan tanto index.php (páginas) como api/equipo.php (Web Service),
 * así ambos comparten constantes, autocarga de clases y helpers.
 * NO inicia la sesión: cada punto de entrada lo hace cuando le conviene.
 */
declare(strict_types=1);

// Poner en false al publicar el sistema en internet.
const APP_DEBUG = true;

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

define('RAIZ', dirname(__DIR__));

// Ruta base de la aplicación, p. ej. "/industrialcare" (se calcula sola).
// Los scripts dentro de una subcarpeta (api/) declaran SCRIPT_EN_SUBCARPETA antes de cargar este archivo.
$directorioScript = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if (defined('SCRIPT_EN_SUBCARPETA')) {
    $directorioScript = rtrim(str_replace('\\', '/', dirname($directorioScript)), '/');
}
define('BASE_URL', $directorioScript);
unset($directorioScript);

// Autocarga de clases: busca NombreClase.php en estas carpetas.
spl_autoload_register(function (string $clase): void {
    foreach (['core', 'config', 'controllers', 'models'] as $carpeta) {
        $archivo = RAIZ . "/$carpeta/$clase.php";
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

require_once RAIZ . '/core/helpers.php';
