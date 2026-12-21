<?php

/**
 * app/Controllers/AuthController.php
 *
 * Gestiona la autenticación de los usuarios de SuperMaps:
 * inicio de sesión, cierre de sesión y protección CSRF.
 */

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../Models/UsuarioModel.php';

class AuthController
{
    private UsuarioModel $usuarioModel;

    /**
     * Inicializa el modelo de usuarios.
     */
    public function __construct()
    {
        $conexion = Database::getConnection();

        $this->usuarioModel = new UsuarioModel($conexion);
    }

    /**
     * Inicia la sesión si todavía no está iniciada.
     */
    private function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            require_once __DIR__ . '/../../config/config.php';

            session_name(SESSION_NAME);

            session_set_cookie_params([
                'httponly' => true,
                'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax'
            ]);

            session_start();
        }
    }

    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function mostrarLogin(): void
    {
        $this->iniciarSesion();

        // Generamos el token CSRF si todavía no existe.
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $csrfToken = $_SESSION['csrf_token'];
        $error = $_SESSION['error_login'] ?? '';

        unset($_SESSION['error_login']);

        require __DIR__ . '/../Views/admin/login.php';
    }

    /**
     * Comprueba los datos enviados desde el formulario.
     */
    public function autenticar(): void
    {
        $this->iniciarSesion();

        // Comprobamos que la petición sea POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?r=login');
            exit;
        }

        // Comprobamos el token CSRF.
        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $_SESSION['error_login'] = 'La solicitud no es válida. Inténtalo de nuevo.';
            header('Location: index.php?r=login');
            exit;
        }

        // Recogemos los datos del formulario.
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validamos que los campos no estén vacíos.
        if ($email === '' || $password === '') {
            $_SESSION['error_login'] = 'Debes introducir el correo y la contraseña.';
            header('Location: index.php?r=login');
            exit;
        }

        // Buscamos el usuario en la base de datos.
        $usuario = $this->usuarioModel->obtenerPorEmail($email);

        // Comprobamos que exista y que la contraseña sea correcta.
        if (
            $usuario === null ||
            !password_verify($password, $usuario['password_hash'])
        ) {
            $_SESSION['error_login'] = 'El correo o la contraseña no son correctos.';
            header('Location: index.php?r=login');
            exit;
        }

        // Regeneramos el identificador de sesión por seguridad.
        session_regenerate_id(true);

        // Guardamos los datos necesarios del usuario.
        $_SESSION['usuario'] = [
            'id_usuario' => $usuario['id_usuario'],
            'id_supermercado' => $usuario['id_supermercado'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email'],
            'rol' => $usuario['rol']
        ];

        // Actualizamos la fecha del último acceso.
        $this->usuarioModel->actualizarUltimoAcceso(
            (int) $usuario['id_usuario'],
            (int) $usuario['id_supermercado']
        );

        // Regeneramos el token CSRF.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Redirigimos al panel de administración.
        header('Location: index.php?r=dashboard');
        exit;
    }

    /**
     * Cierra la sesión del usuario.
     */
    public function cerrarSesion(): void
    {
        $this->iniciarSesion();

        // Vaciamos los datos de sesión.
        $_SESSION = [];

        // Eliminamos la cookie de sesión.
        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $parametros['path'],
                $parametros['domain'],
                $parametros['secure'],
                $parametros['httponly']
            );
        }

        session_destroy();

        header('Location: index.php?r=login');
        exit;
    }
}