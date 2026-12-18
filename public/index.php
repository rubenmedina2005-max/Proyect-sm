<?php
/**
 * public/index.php
 * Punto de entrada único (Front Controller) para las páginas HTML de la web.
 * Lee la ruta solicitada (?r=...) y delega la ejecución al controlador correspondiente.
 */
<<<<<<< HEAD
=======
$ruta = $_GET['r'] ?? 'dashboard';

if ($ruta === 'editor') {
    require __DIR__ . '/../app/Views/admin/editor_plano.php';
} else {
    $supermercado = [
        'id_supermercado' => 1,
        'nombre' => 'Supermercado Demo Paterna',
        'codigo_qr' => 'SM-DEMO-001',
        'rol' => 'encargado'
    ];
    $urlClienteQr = 'http://localhost/DWES/supermaps/public/index.php?r=mapa&qr=SM-DEMO-001';
    require __DIR__ . '/../app/Views/admin/dashboard.php';
}
>>>>>>> origin/feature-editor-konva
