<?php
/**
 * public/api.php
 * Punto de entrada para peticiones asíncronas (AJAX / fetch) en formato JSON:
 * búsqueda de productos, carga de plano público, guardado de plano y ubicación de artículos.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/PlanoModel.php';
require_once __DIR__ . '/../app/Models/ProductoModel.php';
require_once __DIR__ . '/../app/Support/PlanoPayload.php';

function responderJson(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$acciones = [
    'obtener_plano_admin',
    'obtener_resumen_admin',
    'guardar_plano',
    'plano_publico',
    'buscar_productos',
];

if (!in_array($action, $acciones, true)) {
    responderJson(404, ['ok' => false, 'mensaje' => 'Acción no reconocida']);
}

$metodoEsperado = in_array($action, ['guardar_plano'], true) ? 'POST' : 'GET';
if ($method !== $metodoEsperado) {
    responderJson(405, ['ok' => false, 'mensaje' => 'Método no permitido']);
}

if (in_array($action, ['obtener_plano_admin', 'obtener_resumen_admin', 'guardar_plano'], true)) {
    if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
        responderJson(401, ['ok' => false, 'mensaje' => 'No autenticado']);
    }
    if (($_SESSION['rol'] ?? '') !== 'encargado') {
        responderJson(403, ['ok' => false, 'mensaje' => 'Solo el encargado puede acceder al plano']);
    }
}

try {
    $pdo = Database::getConnection();
    $planoModel = new PlanoModel($pdo);

    switch ($action) {
        case 'obtener_plano_admin':
            $idSupermercado = (int) $_SESSION['id_supermercado'];
            $elementos = $planoModel->obtenerElementosPorSupermercado($idSupermercado);
            responderJson(200, ['ok' => true, 'elementos' => $elementos]);

        case 'obtener_resumen_admin':
            $idSupermercado = (int) $_SESSION['id_supermercado'];
            $resumen = $planoModel->obtenerResumenPorSupermercado($idSupermercado);
            if ($resumen === null) {
                responderJson(404, ['ok' => false, 'mensaje' => 'Supermercado no encontrado']);
            }
            responderJson(200, ['ok' => true, 'resumen' => $resumen]);

        case 'guardar_plano':
            $raw = file_get_contents('php://input');
            try {
                $body = json_decode($raw ?: '', true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                responderJson(400, ['ok' => false, 'mensaje' => 'El cuerpo debe contener JSON válido']);
            }
            if (!is_array($body) || !isset($body['elementos']) || !is_array($body['elementos'])) {
                responderJson(400, ['ok' => false, 'mensaje' => 'JSON inválido: falta el array elementos']);
            }
            try {
                $limpios = PlanoPayload::normalizar($body['elementos']);
            } catch (InvalidArgumentException $e) {
                responderJson(400, ['ok' => false, 'mensaje' => $e->getMessage()]);
            }

            $idSupermercado = (int) $_SESSION['id_supermercado'];
            $ok = $planoModel->guardarElementosPlano($idSupermercado, $limpios);
            responderJson($ok ? 200 : 500, [
                'ok' => $ok,
                'mensaje' => $ok ? 'Plano guardado en MySQL' : 'Error al guardar el plano',
                'elementos' => $ok ? $limpios : [],
            ]);

        case 'plano_publico':
            $qr = trim((string) ($_GET['qr'] ?? ''));
            if ($qr === '') {
                responderJson(400, ['ok' => false, 'mensaje' => 'Falta el parámetro qr']);
            }
            $plano = $planoModel->obtenerPlanoPublicoPorQr($qr);
            if (!$plano) {
                responderJson(404, ['ok' => false, 'mensaje' => 'Supermercado o plano no encontrado']);
            }
            responderJson(200, ['ok' => true] + $plano);

        case 'buscar_productos':
            $qr = trim((string) ($_GET['qr'] ?? ''));
            $q  = trim((string) ($_GET['q'] ?? ''));
            if ($qr === '') {
                responderJson(400, ['ok' => false, 'mensaje' => 'Falta el parámetro qr']);
            }
            $productoModel = new ProductoModel($pdo);
            $productos = $productoModel->buscarPorQrYTexto($qr, $q);
            responderJson(200, ['ok' => true, 'productos' => $productos, 'query' => $q]);

        default:
            responderJson(404, ['ok' => false, 'mensaje' => 'Acción no reconocida']);
    }
} catch (Throwable $e) {
    error_log('API SuperMaps error: ' . $e->getMessage());
    responderJson(500, ['ok' => false, 'mensaje' => 'Error interno del servidor']);
}