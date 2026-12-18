<?php
/**
 * public/index.php
 * Punto de entrada único (Front Controller) para las páginas HTML de la web.
 * Lee la ruta solicitada (?r=...) y delega la ejecución al controlador correspondiente.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$versionedCss = static function (string $file): string {
    $path = __DIR__ . '/assets/css/' . $file;
    $modifiedAt = filemtime($path);
    if ($modifiedAt === false) {
        throw new RuntimeException('No se pudo determinar la versión del recurso CSS: ' . $file);
    }

    return 'assets/css/' . rawurlencode($file) . '?v=' . $modifiedAt;
};

$ruta = $_GET['r'] ?? 'dashboard';

if ($ruta === 'mapa') {
    require __DIR__ . '/../app/Views/cliente/mapa_qr.php';
} elseif ($ruta === 'editor') {
    require __DIR__ . '/../app/Views/admin/editor_plano.php';
} else {
    $supermercado = [
        'id_supermercado' => (int) ($_SESSION['id_supermercado'] ?? 1),
        'nombre' => (string) ($_SESSION['nombre_supermercado'] ?? 'SuperMercado Centro'),
        'codigo_qr' => (string) ($_SESSION['codigo_qr'] ?? 'qr-super-centro-01'),
        'rol' => (string) ($_SESSION['rol'] ?? 'encargado'),
    ];
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
    $urlClienteQr = $scheme . '://' . $host . $basePath . '/index.php?r=mapa&qr=' . urlencode($supermercado['codigo_qr']);
    require __DIR__ . '/../app/Views/admin/dashboard.php';
}