<?php

declare(strict_types=1);

/**
 * config/Database.php
 *
 * Gestiona la conexión con la base de datos de SuperMaps
 * mediante PDO.
 */

class Database
{
    // Guarda una única conexión para reutilizarla.
    private static ?PDO $conexion = null;

    /**
     * Establece y devuelve la conexión con MySQL.
     */
    public static function getConnection(): PDO
    {
        if (self::$conexion !== null) {
            return self::$conexion;
        }

        // Cargamos la configuración general.
        require_once __DIR__ . '/config.php';

        $host = DB_HOST;
        $database = DB_NAME;
        $username = DB_USER;
        $password = DB_PASS;
        $port = defined('DB_PORT') ? DB_PORT : '3306';

        $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

        try {
            self::$conexion = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);

            return self::$conexion;

        } catch (PDOException $e) {

            throw new RuntimeException(
                'No se ha podido conectar con la base de datos.',
                0,
                $e
            );
        }
    }
}