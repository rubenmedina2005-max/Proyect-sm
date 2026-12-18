<?php
/**
 * app/Controllers/PlanoController.php
 * Controlador exclusivo para el rol 'encargado'. Permite cargar, crear,
 * editar y guardar los elementos 2D del plano (estanterías, neveras, cajas, etc.).
 */
<<<<<<< HEAD
=======
require_once __DIR__ . '/../Models/PlanoModel.php';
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

        if (empty($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? '') !== 'encargado') {
            header('Location: index.php?r=login');
            exit;
        }

        require __DIR__ . '/../Views/admin/editor_plano.php';
    }

    // Endpoint JSON: guarda los elementos recibidos desde editor-konva.js
    public function guardarPlanoJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['id_supermercado']) || ($_SESSION['rol'] ?? '') !== 'encargado') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'No autorizado']);
            return;
        }

        $entrada = json_decode(file_get_contents('php://input'), true);
        if (!isset($entrada['elementos']) || !is_array($entrada['elementos'])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'Formato JSON inválido']);
            return;
        }

        $idSupermercado = (int) $_SESSION['id_supermercado'];
        $guardado = $this->planoModel->guardarElementosPlano($idSupermercado, $entrada['elementos']);

        echo json_encode([
            'ok' => $guardado,
            'mensaje' => $guardado ? 'Plano guardado' : 'Error al guardar en base de datos'
        ]);
    }
    // Muestra el panel principal y el código QR del supermercado
    public function mostrarDashboard(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Datos de prueba mientras no esté conectado el login/BD real
        $supermercado = [
            'id_supermercado' => $_SESSION['id_supermercado'] ?? 1,
            'nombre' => $_SESSION['nombre_supermercado'] ?? 'Supermercado Demo Paterna',
            'codigo_qr' => $_SESSION['codigo_qr'] ?? 'SM-DEMO-001',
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
>>>>>>> origin/feature-editor-konva
