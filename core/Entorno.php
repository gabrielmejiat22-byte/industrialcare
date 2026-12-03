<?php
/**
 * Entorno - Lee valores opcionales del archivo .env (formato CLAVE=valor).
 * Se usa aquí solo para APP_URL; la conexión a la base de datos sigue en Database.php.
 */
declare(strict_types=1);

final class Entorno
{
    private static ?array $variables = null;

    public static function obtener(string $clave, ?string $porDefecto = null): ?string
    {
        if (self::$variables === null) {
            self::$variables = [];
            $archivo = RAIZ . '/.env';
            if (is_file($archivo)) {
                foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
                    $linea = trim($linea);
                    if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                        continue;
                    }
                    [$k, $v] = explode('=', $linea, 2);
                    self::$variables[trim($k)] = trim(trim($v), "\"'");
                }
            }
        }
        $valor = self::$variables[$clave] ?? null;
        return ($valor === null || $valor === '') ? $porDefecto : $valor;
    }
}
