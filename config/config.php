<?php

declare(strict_types=1);

/**
 * config/config.php
 *
 * Configuración general de SuperMaps:
 * base de datos, aplicación y sesiones.
 */

// ------------------------------------
// CONEXIÓN A LA BASE DE DATOS
// ------------------------------------

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'supermaps_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// ------------------------------------
// CONFIGURACIÓN DE LA APLICACIÓN
// ------------------------------------

define('APP_NAME', 'SuperMaps');

define(
    'APP_URL',
    'http://localhost/Proyect-sm/public'
);

// ------------------------------------
// CONFIGURACIÓN DE SESIONES
// ------------------------------------

define('SESSION_NAME', 'SUPERMAPS_SESSION');

// ------------------------------------
// ZONA HORARIA
// ------------------------------------

date_default_timezone_set('Europe/Madrid');