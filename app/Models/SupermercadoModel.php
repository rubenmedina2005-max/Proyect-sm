
<?php

/**
 * app/Models/SupermercadoModel.php
 *
 * Consultas PDO sobre la tabla 'supermercados'.
 * Permite consultar y actualizar la información de cada supermercado.
 */

class SupermercadoModel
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
     * Busca un supermercado por su identificador.
     */
    public function obtenerPorId(int $idSupermercado): ?array
    {
        $sql = "SELECT *
                FROM supermercados
                WHERE id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        $supermercado = $consulta->fetch();

        return $supermercado ?: null;
    }

    /**
     * Busca un supermercado mediante su código QR.
     * Solo devuelve supermercados activos.
     */
    public function obtenerPorCodigoQR(string $codigoQR): ?array
    {
        $sql = "SELECT *
                FROM supermercados
                WHERE codigo_qr = :codigo_qr
                AND activo = 1";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':codigo_qr' => $codigoQR
        ]);

        $supermercado = $consulta->fetch();

        return $supermercado ?: null;
    }

    /**
     * Obtiene los datos básicos de un supermercado.
     */
    public function obtenerDatosBasicos(int $idSupermercado): ?array
    {
        $sql = "SELECT id_supermercado, nombre, email_contacto,
                       telefono, ancho_plano, alto_plano
                FROM supermercados
                WHERE id_supermercado = :id_supermercado
                AND activo = 1";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        $supermercado = $consulta->fetch();

        return $supermercado ?: null;
    }

    /**
     * Actualiza los datos de contacto de un supermercado.
     */
    public function actualizarContacto(
        int $idSupermercado,
        string $email,
        string $telefono
    ): bool {

        $sql = "UPDATE supermercados
                SET email_contacto = :email,
                    telefono = :telefono
                WHERE id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':email' => $email,
            ':telefono' => $telefono,
            ':id_supermercado' => $idSupermercado
        ]);
    }

    /**
     * Comprueba si un supermercado está activo.
     */
    public function estaActivo(int $idSupermercado): bool
    {
        $sql = "SELECT activo
                FROM supermercados
                WHERE id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        $supermercado = $consulta->fetch();

        return $supermercado !== false
            && (int) $supermercado['activo'] === 1;
    }
}