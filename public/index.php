<?php
/**
 * public/index.php
 * Punto de entrada único (Front Controller) para las páginas HTML de la web.
 * Lee la ruta solicitada (?r=...) y delega la ejecución al controlador correspondiente.
 */

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/../app/Views/admin/editor_plano.php';