<?php

/**
 * public/api.php
 *
 * Punto de entrada para peticiones AJAX y fetch.
 * Gestiona la carga y el guardado de planos y las consultas públicas.
 */

declare(strict_types=1);

// ------------------------------------
// CONFIGURACIÓN Y SESIÓN
// ------------------------------------

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/Models/PlanoModel.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Utilizamos la misma sesión que en index.php
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// ------------------------------------
// RESPUESTA JSON
// ------------------------------------

function responderJson(int $status, array $payload): never
{
    http_response_code($status);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ------------------------------------
// DATOS DE LA PETICIÓN
// ------------------------------------

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Recuperamos los datos del usuario conectado
$usuario = $_SESSION['usuario'] ?? null;

try {

    $pdo = Database::getConnection();

    $planoModel = new PlanoModel($pdo);

    switch ($action) {

        // ------------------------------------
        // OBTENER PLANO DEL PANEL
        // ------------------------------------

        case 'obtener_plano_admin':

            if ($method !== 'GET') {
                responderJson(405, [
                    'ok' => false,
                    'mensaje' => 'Método no permitido'
                ]);
            }

            if (
                !is_array($usuario) ||
                empty($usuario['id_usuario']) ||
                empty($usuario['id_supermercado'])
            ) {
                responderJson(401, [
                    'ok' => false,
                    'mensaje' => 'No autenticado'
                ]);
            }

            $idSupermercado = (int) $usuario['id_supermercado'];

            $elementos = $planoModel->obtenerElementosPorSupermercado(
                $idSupermercado
            );

            responderJson(200, [
                'ok' => true,
                'elementos' => $elementos
            ]);

        // ------------------------------------
        // GUARDAR PLANO
        // SOLO ENCARGADO
        // ------------------------------------

        case 'guardar_plano':

            if ($method !== 'POST') {
                responderJson(405, [
                    'ok' => false,
                    'mensaje' => 'Método no permitido'
                ]);
            }

            if (
                !is_array($usuario) ||
                empty($usuario['id_usuario'])
            ) {
                responderJson(401, [
                    'ok' => false,
                    'mensaje' => 'No autenticado'
                ]);
            }

            if (($usuario['rol'] ?? '') !== 'encargado') {
                responderJson(403, [
                    'ok' => false,
                    'mensaje' => 'Solo el encargado puede guardar el plano'
                ]);
            }

            $raw = file_get_contents('php://input');

            $body = json_decode($raw ?: '', true);

            if (
                !is_array($body) ||
                !isset($body['elementos']) ||
                !is_array($body['elementos'])
            ) {
                responderJson(400, [
                    'ok' => false,
                    'mensaje' => 'JSON inválido: falta el array elementos'
                ]);
            }

            // Validamos y limitamos los elementos recibidos
            $limpios = [];

            $tiposPermitidos = [
                'estanteria',
                'nevera',
                'caja',
                'entrada',
                'stand'
            ];

            foreach ($body['elementos'] as $el) {

                if (!is_array($el)) {
                    continue;
                }

                $tipo = in_array(
                    $el['tipo'] ?? '',
                    $tiposPermitidos,
                    true
                ) ? $el['tipo'] : 'estanteria';

                $limpios[] = [
                    'id_elemento' => isset($el['id_elemento'])
                        ? (string) $el['id_elemento']
                        : null,

                    'tipo' => $tipo,

                    'etiqueta' => mb_substr(
                        trim((string) ($el['etiqueta'] ?? 'Elemento')),
                        0,
                        80
                    ),

                    'pos_x' => max(
                        0,
                        min(1000, (int) round((float) ($el['pos_x'] ?? 0)))
                    ),

                    'pos_y' => max(
                        0,
                        min(700, (int) round((float) ($el['pos_y'] ?? 0)))
                    ),

                    'ancho' => max(
                        20,
                        min(1000, (int) round((float) ($el['ancho'] ?? 100)))
                    ),

                    'alto' => max(
                        20,
                        min(700, (int) round((float) ($el['alto'] ?? 60)))
                    ),

                    'rotacion' => (
                        (int) round((float) ($el['rotacion'] ?? 0))
                    ) % 360
                ];
            }

            $idSupermercado = (int) $usuario['id_supermercado'];

            $ok = $planoModel->guardarElementosPlano(
                $idSupermercado,
                $limpios
            );

            responderJson($ok ? 200 : 500, [
                'ok' => $ok,
                'mensaje' => $ok
                    ? 'Plano guardado en MySQL'
                    : 'Error al guardar el plano',
                'elementos' => $ok ? $limpios : []
            ]);

        // ------------------------------------
        // CONSULTAR PLANO PÚBLICO
        // ------------------------------------

        case 'plano_publico':

            if ($method !== 'GET') {
                responderJson(405, [
                    'ok' => false,
                    'mensaje' => 'Método no permitido'
                ]);
            }

            $qr = trim((string) ($_GET['qr'] ?? ''));

            if ($qr === '') {
                responderJson(400, [
                    'ok' => false,
                    'mensaje' => 'Falta el parámetro qr'
                ]);
            }

            $plano = $planoModel->obtenerPlanoPublicoPorQr($qr);

            if (!$plano) {
                responderJson(404, [
                    'ok' => false,
                    'mensaje' => 'Supermercado o plano no encontrado'
                ]);
            }

            responderJson(200, ['ok' => true] + $plano);

        // ------------------------------------
        // BUSCAR PRODUCTOS
        // ------------------------------------

        case 'buscar_productos':

            if ($method !== 'GET') {
                responderJson(405, [
                    'ok' => false,
                    'mensaje' => 'Método no permitido'
                ]);
            }

            $qr = trim((string) ($_GET['qr'] ?? ''));
            $q = trim((string) ($_GET['q'] ?? ''));

            if ($qr === '') {
                responderJson(400, [
                    'ok' => false,
                    'mensaje' => 'Falta el parámetro qr'
                ]);
            }

            // La búsqueda real se conectará con ProductoModel.
            responderJson(200, [
                'ok' => true,
                'productos' => [],
                'query' => $q
            ]);

        // ------------------------------------
        // ACCIÓN DESCONOCIDA
        // ------------------------------------

        default:

            responderJson(404, [
                'ok' => false,
                'mensaje' => 'Acción no reconocida'
            ]);
    }

} catch (Throwable $e) {

    error_log('API SuperMaps error: ' . $e->getMessage());

    responderJson(500, [
        'ok' => false,
        'mensaje' => 'Error interno del servidor'
    ]);
}