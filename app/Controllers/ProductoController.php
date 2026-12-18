<?php
/**
 * app/Controllers/ProductoController.php
 * Controlador para la gestión del catálogo de productos.
 */

class ProductoController
{
    // Modelo que utilizaremos para trabajar con los productos
    private $productoModel;

    // Constructor del controlador
    public function __construct($productoModel)
    {
        $this->productoModel = $productoModel;
    }

    // Muestra el catálogo de productos
    public function listar()
    {
        // Comprobamos que la sesión esté iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Comprobamos que el usuario esté autenticado
        if (empty($_SESSION['id_usuario'])) {
            header('Location: index.php?r=login');
            exit;
        }

        // Obtenemos el supermercado del usuario
        $idSupermercado = (int) $_SESSION['id_supermercado'];

        // Obtenemos los productos del supermercado
        $productos = $this->productoModel->listarPorSupermercado($idSupermercado);

        // Cargamos la vista del catálogo
        require __DIR__ . '/../Views/admin/productos.php';
    }

    // Registra un producto nuevo
   public function crear()
{
    // Comprobamos que la sesión esté iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Comprobamos que el usuario esté autenticado
    if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
        header('Location: index.php?r=login');
        exit;
    }

    // Comprobamos que el formulario se ha enviado mediante POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    // Recogemos los datos del formulario
    $datos = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'categoria' => trim($_POST['categoria'] ?? 'General'),
        'descripcion_ubicacion' => trim($_POST['descripcion_ubicacion'] ?? ''),
        'coord_x' => isset($_POST['coord_x']) ? (int) $_POST['coord_x'] : null,
        'coord_y' => isset($_POST['coord_y']) ? (int) $_POST['coord_y'] : null,
        'id_elemento' => $_POST['id_elemento'] ?? null
    ];

    // Comprobamos que el nombre no esté vacío
    if ($datos['nombre'] === '') {
        return;
    }

    // Obtenemos el supermercado del usuario
    $idSupermercado = (int) $_SESSION['id_supermercado'];

    // Guardamos el producto mediante el modelo
    $this->productoModel->crear($idSupermercado, $datos);

    // Volvemos al listado de productos
    header('Location: index.php?r=productos');
    exit;
}

    // Modifica los datos de un producto
    public function actualizar()
{
    // Comprobamos que la sesión esté iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Comprobamos que el usuario esté autenticado
    if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
        header('Location: index.php?r=login');
        exit;
    }

    // Comprobamos que el formulario se ha enviado mediante POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    // Recogemos el identificador del producto
    $idProducto = (int) ($_POST['id_producto'] ?? 0);

    // Recogemos los datos del formulario
    $datos = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'categoria' => trim($_POST['categoria'] ?? 'General'),
        'descripcion_ubicacion' => trim($_POST['descripcion_ubicacion'] ?? ''),
        'coord_x' => isset($_POST['coord_x']) ? (int) $_POST['coord_x'] : null,
        'coord_y' => isset($_POST['coord_y']) ? (int) $_POST['coord_y'] : null,
        'id_elemento' => $_POST['id_elemento'] ?? null
    ];

    // Comprobamos que los datos sean correctos
    if ($idProducto <= 0 || $datos['nombre'] === '') {
        return;
    }

    // Obtenemos el supermercado del usuario
    $idSupermercado = (int) $_SESSION['id_supermercado'];

    // Actualizamos el producto mediante el modelo
    $this->productoModel->actualizar($idProducto, $idSupermercado, $datos);

    // Volvemos al listado de productos
    header('Location: index.php?r=productos');
    exit;
}

    // Elimina un producto
    public function eliminar()
{
    // Comprobamos que la sesión esté iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Comprobamos que el usuario esté autenticado
    if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
        header('Location: index.php?r=login');
        exit;
    }

    // Comprobamos que la petición sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    // Recogemos el identificador del producto
    $idProducto = (int) ($_POST['id_producto'] ?? 0);

    // Comprobamos que el identificador sea válido
    if ($idProducto <= 0) {
        return;
    }

    // Obtenemos el supermercado del usuario
    $idSupermercado = (int) $_SESSION['id_supermercado'];

    // Eliminamos el producto mediante el modelo
    $this->productoModel->eliminar($idProducto, $idSupermercado);

    // Volvemos al listado de productos
    header('Location: index.php?r=productos');
    exit;
}

    // Actualiza la ubicación de un producto en el mapa
    public function actualizarUbicacion()
{
    // Comprobamos que la sesión esté iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Comprobamos que el usuario esté autenticado
    if (empty($_SESSION['id_usuario']) || empty($_SESSION['id_supermercado'])) {
        header('Location: index.php?r=login');
        exit;
    }

    // Comprobamos que la petición sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    // Recogemos los datos de ubicación
    $idProducto = (int) ($_POST['id_producto'] ?? 0);
    $coordX = isset($_POST['coord_x']) ? (int) $_POST['coord_x'] : -1;
    $coordY = isset($_POST['coord_y']) ? (int) $_POST['coord_y'] : -1;

    // Comprobamos que los datos sean válidos
    if ($idProducto <= 0 || $coordX < 0 || $coordY < 0) {
        return;
    }

    // Recogemos el identificador del elemento del plano
    $idElemento = $_POST['id_elemento'] ?? null;

    // Recogemos la descripción de la ubicación
    $descripcion = trim($_POST['descripcion_ubicacion'] ?? '');

    // Obtenemos el supermercado del usuario
    $idSupermercado = (int) $_SESSION['id_supermercado'];

    // Actualizamos la ubicación mediante el modelo
    $this->productoModel->actualizarUbicacion(
        $idProducto,
        $idSupermercado,
        $coordX,
        $coordY,
        $idElemento,
        $descripcion
    );

    // Volvemos al listado de productos
    header('Location: index.php?r=productos');
    exit;
}

}
