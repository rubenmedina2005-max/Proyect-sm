<?php
/**
 * config/Database.php
 * Clase encargada de establecer y devolver la conexión segura mediante PDO
 * a la base de datos MySQL (con UTF-8 y modo de errores por excepciones).
 */
<<<<<<< HEAD
=======
declare(strict_types=1);

/**
 * config/Database.php
 * Clase encargada de establecer y devolver la conexión segura mediante PDO
 * a la base de datos MySQL (con UTF-8 y modo de errores por excepciones).
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
        $db   = defined('DB_NAME') ? DB_NAME : 'supermarkets_db';
        $user = defined('DB_USER') ? DB_USER : 'root';
        $pass = defined('DB_PASS') ? DB_PASS : '';
        $port = defined('DB_PORT') ? DB_PORT : '3306';

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

        self::$instance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$instance;
    }
}
>>>>>>> origin/feature-editor-konva
