<?php
/**
 * app/Controllers/PlanoController.php
 * Controlador exclusivo para el rol 'encargado'. Permite cargar, crear,
 * editar y guardar los elementos 2D del plano (estanterías, neveras, cajas, etc.).
 */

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
}