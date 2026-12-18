<?php
/**
 * config/config.php
 * Configuración global de la aplicación: credenciales de la base de datos MySQL,
 * URL base del proyecto en XAMPP y parámetros de seguridad de sesión.
 */


/**
 * Configuración general de SuperMaps.
 */

// Datos de conexión a la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'supermaps_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuración de la aplicación
define('APP_NAME', 'SuperMaps');
define('APP_URL', 'http://localhost/Proyect-sm/public');

// Configuración de las sesiones
define('SESSION_NAME', 'SUPERMAPS_SESSION');

// Zona horaria
date_default_timezone_set('Europe/Madrid');