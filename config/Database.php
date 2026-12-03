<?php

class Database {
    private static ?PDO $instance = null;

    // Carga las variables desde el archivo .env
    private static function loadEnv(): void {
        $envPath = __DIR__ . '/../.env';
        if (!file_exists($envPath)) {
            throw new RuntimeException('No se encontró el archivo .env en la raíz del proyecto.');
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }

    // Devuelve una única instancia de conexión PDO (Patrón Singleton)
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            self::loadEnv();

            $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
            $port = $_ENV['DB_PORT'] ?? '3306';
            $dbname = $_ENV['DB_NAME'] ?? 'industrialcare';
            $user = $_ENV['DB_USER'] ?? 'root';
            $pass = $_ENV['DB_PASS'] ?? '';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                die('Error de conexión a la base de datos: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    // Alias de compatibilidad para los modelos
    public static function getInstance(): PDO {
        return self::getConnection();
    }
}