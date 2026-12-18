<?php
/**
 * public/api.php
 * Punto de entrada para peticiones asíncronas (AJAX / fetch) en formato JSON:
 * búsqueda de productos, carga de plano público, guardado de plano y ubicación de artículos.
 */
<<<<<<< HEAD
=======
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/PlanoModel.php';
// Añade aquí ProductoModel / SupermercadoModel cuando estén listos

function responderJson(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = Database::getConnection();
    $planoModel = new PlanoModel($pdo);

    switch ($action) {
        case 'obtener_plano_admin':
            if ($method !== 'GET') {
                responderJson(405, ['ok' => false, 'mensaje' => 'Método no permitido']);
            }
            if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
                responderJson(401, ['ok' => false, 'mensaje' => 'No autenticado']);
            }
            $idSupermercado = (int) $_SESSION['id_supermercado'];
            $elementos = $planoModel->obtenerElementosPorSupermercado($idSupermercado);
            responderJson(200, ['ok' => true, 'elementos' => $elementos]);

        case 'guardar_plano':
            if ($method !== 'POST') {
                responderJson(405, ['ok' => false, 'mensaje' => 'Método no permitido']);
            }
            if (empty($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? '') !== 'encargado') {
                responderJson(403, ['ok' => false, 'mensaje' => 'Solo el encargado puede guardar el plano']);
            }

            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true);
            if (!is_array($body) || !isset($body['elementos']) || !is_array($body['elementos'])) {
                responderJson(400, ['ok' => false, 'mensaje' => 'JSON inválido: falta el array elementos']);
            }

            // Sanitizar y acotar cada elemento antes de tocar SQL
            $limpios = [];
            $tiposPermitidos = ['estanteria', 'nevera', 'caja', 'entrada', 'stand'];
            foreach ($body['elementos'] as $el) {
                if (!is_array($el)) {
                    continue;
                }
                $tipo = in_array($el['tipo'] ?? '', $tiposPermitidos, true) ? $el['tipo'] : 'estanteria';
                $limpios[] = [
                    'id_elemento' => isset($el['id_elemento']) ? (string) $el['id_elemento'] : null,
                    'tipo'         => $tipo,
                    'etiqueta'     => mb_substr(trim((string) ($el['etiqueta'] ?? 'Elemento')), 0, 80),
                    'pos_x'        => max(0, min(1000, (int) round((float) ($el['pos_x'] ?? 0)))),
                    'pos_y'        => max(0, min(700,  (int) round((float) ($el['pos_y'] ?? 0)))),
                    'ancho'        => max(20, min(1000, (int) round((float) ($el['ancho'] ?? 100)))),
                    'alto'         => max(20, min(700,  (int) round((float) ($el['alto'] ?? 60)))),
                    'rotacion'     => ((int) round((float) ($el['rotacion'] ?? 0))) % 360,
                ];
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
            // Aquí delegarías en ProductoModel::buscarPorQrYTexto($qr, $q)
            responderJson(200, ['ok' => true, 'productos' => [], 'query' => $q]);

        default:
            responderJson(404, ['ok' => false, 'mensaje' => 'Acción no reconocida']);
    }
} catch (Throwable $e) {
    error_log('API SuperMaps error: ' . $e->getMessage());
    responderJson(500, ['ok' => false, 'mensaje' => 'Error interno del servidor']);
}
>>>>>>> origin/feature-editor-konva
