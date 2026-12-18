<?php

/**
 * config/Database.php
 * Clase encargada de establecer y devolver la conexión segura mediante PDO
 * a la base de datos MySQL (con UTF-8 y modo de errores por excepciones).
 */

/**
 * Clase Database
 *
 * Gestiona la conexión con la base de datos de SuperMaps
 * utilizando PDO.
 */

class Database
{
    // Guarda la conexión para reutilizarla
    private static ?PDO $conexion = null;

    /**
     * Establece la conexión con MySQL.
     */
    public static function getConnection(): PDO
    {
        // Si ya existe una conexión, la reutilizamos
        if (self::$conexion !== null) {
            return self::$conexion;
        }

        // Cargamos la configuración de la aplicación
        require_once __DIR__ . '/config.php';

        // Datos para conectar con MySQL
        $host = DB_HOST;
        $database = DB_NAME;
        $username = DB_USER;
        $password = DB_PASS;

        // Configuración de la conexión PDO
        $dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";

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