<?php

/**
 * public/index.php
 *
 * Punto de entrada único (Front Controller) de SuperMaps.
 * Gestiona las rutas y controla el acceso de los usuarios.
 */

require_once __DIR__ . '/../config/config.php';

// Iniciamos la sesión
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Obtenemos la ruta solicitada
$ruta = $_GET['r'] ?? 'dashboard';

// ------------------------------------
// AUTENTICACIÓN
// ------------------------------------

if ($ruta === 'login') {

    require_once __DIR__ . '/../app/Controllers/AuthController.php';

    $authController = new AuthController();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $authController->autenticar();
    } else {
        $authController->mostrarLogin();
    }

    exit;
}

// ------------------------------------
// CERRAR SESIÓN
// ------------------------------------

if ($ruta === 'logout') {

    require_once __DIR__ . '/../app/Controllers/AuthController.php';

    $authController = new AuthController();
    $authController->cerrarSesion();

    exit;
}

// ------------------------------------
// PROTECCIÓN DE ACCESO
// ------------------------------------

// Comprobamos que el usuario haya iniciado sesión
if (empty($_SESSION['usuario'])) {
    header('Location: index.php?r=login');
    exit;
}

// ------------------------------------
// EDITOR DE PLANOS
// Solo pueden acceder los encargados
// ------------------------------------

if ($ruta === 'editor') {

    if ($_SESSION['usuario']['rol'] !== 'encargado') {
        http_response_code(403);
        echo 'No tienes permiso para acceder al editor de planos.';
        exit;
    }

    require __DIR__ . '/../app/Views/admin/editor_plano.php';

    exit;
}

// ------------------------------------
// DASHBOARD
// ------------------------------------

// Datos del supermercado del usuario conectado
$supermercado = [
    'id_supermercado' => $_SESSION['usuario']['id_supermercado'],
    'nombre' => 'Supermercado Demo Paterna',
    'codigo_qr' => 'SM-DEMO-001',
    'rol' => $_SESSION['usuario']['rol']
];

$urlClienteQr = 'http://localhost/Proyect-sm/public/index.php?r=mapa&qr=SM-DEMO-001';

require __DIR__ . '/../app/Views/admin/dashboard.php';