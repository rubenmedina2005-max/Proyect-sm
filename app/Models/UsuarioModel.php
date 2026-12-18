<?php

/**
 * app/Models/UsuarioModel.php
 * Consultas PDO sobre la tabla 'usuarios': búsqueda por email para el login,
 * actualización de ultimo_acceso, alta/baja de trabajadores filtrando por supermercado.
 */

class UsuarioModel
{
    // Conexión con la base de datos
    private PDO $conexion;

    /**
     * Recibe la conexión a la base de datos.
     */
    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * Busca un usuario activo por su correo electrónico.
     */
    public function obtenerPorEmail(string $email): ?array
    {
        $sql = "SELECT *
                FROM usuarios
                WHERE email = :email
                AND activo = 1";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':email' => $email
        ]);

        $usuario = $consulta->fetch();

        return $usuario ?: null;
    }

    /**
     * Obtiene un usuario de un supermercado concreto.
     */
    public function obtenerPorId(
        int $idUsuario,
        int $idSupermercado
    ): ?array {

        $sql = "SELECT id_usuario, id_supermercado, nombre,
                       email, rol, activo, ultimo_acceso
                FROM usuarios
                WHERE id_usuario = :id_usuario
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':id_usuario' => $idUsuario,
            ':id_supermercado' => $idSupermercado
        ]);

        $usuario = $consulta->fetch();

        return $usuario ?: null;
    }

    /**
     * Obtiene todos los usuarios activos de un supermercado.
     */
    public function obtenerTodos(int $idSupermercado): array
    {
        $sql = "SELECT id_usuario, nombre, email, rol,
                       activo, ultimo_acceso
                FROM usuarios
                WHERE id_supermercado = :id_supermercado
                AND activo = 1";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Registra un nuevo trabajador.
     */
    public function crear(
        int $idSupermercado,
        string $nombre,
        string $email,
        string $password,
        string $rol
    ): bool {

        // Generamos el hash de la contraseña
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios
                (id_supermercado, nombre, email, password_hash, rol)
                VALUES
                (:id_supermercado, :nombre, :email, :password_hash, :rol)";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_supermercado' => $idSupermercado,
            ':nombre' => $nombre,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':rol' => $rol
        ]);
    }

    /**
     * Actualiza la fecha del último acceso de un usuario.
     */
    public function actualizarUltimoAcceso(
        int $idUsuario,
        int $idSupermercado
    ): bool {

        $sql = "UPDATE usuarios
                SET ultimo_acceso = NOW()
                WHERE id_usuario = :id_usuario
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_usuario' => $idUsuario,
            ':id_supermercado' => $idSupermercado
        ]);
    }

    /**
     * Desactiva un trabajador sin eliminar sus datos.
     */
    public function desactivar(
        int $idUsuario,
        int $idSupermercado
    ): bool {

        $sql = "UPDATE usuarios
                SET activo = 0,
                    fecha_baja = NOW()
                WHERE id_usuario = :id_usuario
                AND id_supermercado = :id_supermercado
                AND activo = 1";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_usuario' => $idUsuario,
            ':id_supermercado' => $idSupermercado
        ]);
    }
}