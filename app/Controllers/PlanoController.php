<?php
/**
 * app/Controllers/PlanoController.php
 * Controlador exclusivo para el rol 'encargado'. Permite cargar, crear,
 * editar y guardar los elementos 2D del plano (estanterías, cajas, entradas y baños).
 */
require_once __DIR__ . '/../Models/PlanoModel.php';
require_once __DIR__ . '/../Support/PlanoPayload.php';
class PlanoController
{
    private PlanoModel $planoModel;

    public function __construct(PlanoModel $planoModel)
    {
        $this->planoModel = $planoModel;
    }

    // Muestra la vista del editor (solo rol encargado)
    public function mostrarEditor(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado']) || ($_SESSION['rol'] ?? '') !== 'encargado') {
            header('Location: index.php?r=login');
            exit;
        }

        require __DIR__ . '/../Views/admin/editor_plano.php';
    }

    // Endpoint JSON: guarda los elementos recibidos desde editor-konva.js
    public function guardarPlanoJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->responderJson(405, ['ok' => false, 'mensaje' => 'Método no permitido']);
            return;
        }
        if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
            $this->responderJson(401, ['ok' => false, 'mensaje' => 'No autenticado']);
            return;
        }
        if (($_SESSION['rol'] ?? '') !== 'encargado') {
            $this->responderJson(403, ['ok' => false, 'mensaje' => 'Solo el encargado puede guardar el plano']);
            return;
        }

        try {
            $entrada = json_decode(file_get_contents('php://input') ?: '', true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->responderJson(400, ['ok' => false, 'mensaje' => 'El cuerpo debe contener JSON válido']);
            return;
        }
        if (!is_array($entrada) || !isset($entrada['elementos']) || !is_array($entrada['elementos'])) {
            $this->responderJson(400, ['ok' => false, 'mensaje' => 'JSON inválido: falta el array elementos']);
            return;
        }

        try {
            $elementos = PlanoPayload::normalizar($entrada['elementos']);
        } catch (InvalidArgumentException $e) {
            $this->responderJson(400, ['ok' => false, 'mensaje' => $e->getMessage()]);
            return;
        }

        $idSupermercado = (int) $_SESSION['id_supermercado'];
        try {
            $guardado = $this->planoModel->guardarElementosPlano($idSupermercado, $elementos);
        } catch (Throwable $e) {
            error_log('PlanoController error al guardar plano: ' . $e->getMessage());
            $this->responderJson(500, ['ok' => false, 'mensaje' => 'Error interno al guardar el plano']);
            return;
        }

        $this->responderJson($guardado ? 200 : 500, [
            'ok' => $guardado,
            'mensaje' => $guardado ? 'Plano guardado en MySQL' : 'Error al guardar el plano',
            'elementos' => $guardado ? $elementos : [],
        ]);
    }

    private function responderJson(int $status, array $payload): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    // Muestra el panel principal y el código QR del supermercado
    public function mostrarDashboard(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Datos de prueba mientras no esté conectado el login/BD real
        $supermercado = [
            'id_supermercado' => (int) ($_SESSION['id_supermercado'] ?? 1),
            'nombre' => $_SESSION['nombre_supermercado'] ?? 'Supermercado Demo Paterna',
            'codigo_qr' => $_SESSION['codigo_qr'] ?? 'qr-super-centro-01',
            'rol' => $_SESSION['rol'] ?? 'encargado'
        ];

        // Construye la URL pública que abrirá el cliente al escanear el QR
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
        $urlClienteQr = $scheme . '://' . $host . $basePath . '/index.php?r=mapa&qr=' . urlencode($supermercado['codigo_qr']);

        require __DIR__ . '/../Views/admin/dashboard.php';
    }
}