<?php
/**
 * establecer_password.php - Script de CONSOLA para fijar la contraseña de un usuario ya existente.
 * Guarda el hash con password_hash() (el sistema nunca guarda contraseñas en texto plano).
 *
 * Uso (desde C:\xampp\htdocs\industrialcare):
 *   C:\xampp\php\php.exe database\establecer_password.php correo@ejemplo.com ContraseñaNueva123
 *
 * Nota: la contraseña queda en el historial de la consola; úsalo solo en desarrollo
 * y cambia esas contraseñas antes de publicar el sistema.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo disponible desde la consola.');
}

if ($argc !== 3) {
    fwrite(STDERR, "Uso: php database/establecer_password.php <correo> <password>\n");
    exit(1);
}

[, $correo, $password] = $argv;
$correo = strtolower(trim($correo));

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    fwrite(STDERR, "Correo inválido o contraseña de menos de 8 caracteres.\n");
    exit(1);
}

require __DIR__ . '/../config/Database.php';
require __DIR__ . '/../models/Usuario.php';

try {
    $ok = (new Usuario())->cambiarPasswordPorCorreo($correo, $password);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}

echo $ok ? "Contraseña actualizada para $correo\n" : "No existe un usuario con el correo $correo\n";
exit($ok ? 0 : 1);
