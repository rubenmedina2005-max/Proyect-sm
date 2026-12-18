<?php

/**
 * app/Models/ProductoModel.php
 *
 * Consultas PDO sobre la tabla 'productos'.
 * Gestiona los productos de cada supermercado,
 * sus datos y su ubicación dentro del plano.
 */

class ProductoModel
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
     * Busca un producto por su identificador
     * dentro de un supermercado.
     */
    public function obtenerPorId(
        int $idProducto,
        int $idSupermercado
    ): ?array {

        $sql = "SELECT *
                FROM productos
                WHERE id_producto = :id_producto
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_producto' => $idProducto,
            ':id_supermercado' => $idSupermercado
        ]);

        $producto = $consulta->fetch();

        return $producto ?: null;
    }

    /**
     * Obtiene todos los productos disponibles
     * de un supermercado.
     */
    public function obtenerTodos(int $idSupermercado): array
    {
        $sql = "SELECT *
                FROM productos
                WHERE id_supermercado = :id_supermercado
                AND disponible = 1
                ORDER BY nombre ASC";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Busca productos por su nombre.
     */
    public function buscarPorNombre(
        int $idSupermercado,
        string $nombre
    ): array {

        $sql = "SELECT *
                FROM productos
                WHERE id_supermercado = :id_supermercado
                AND nombre LIKE :nombre
                AND disponible = 1
                ORDER BY nombre ASC";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado,
            ':nombre' => '%' . $nombre . '%'
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Registra un producto nuevo.
     */
    public function crear(
        int $idSupermercado,
        string $nombre,
        ?string $categoria,
        ?string $descripcionUbicacion
    ): bool {

        $sql = "INSERT INTO productos
                (id_supermercado, nombre, categoria,
                 descripcion_ubicacion)
                VALUES
                (:id_supermercado, :nombre, :categoria,
                 :descripcion_ubicacion)";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_supermercado' => $idSupermercado,
            ':nombre' => $nombre,
            ':categoria' => $categoria,
            ':descripcion_ubicacion' => $descripcionUbicacion
        ]);
    }

    /**
     * Actualiza los datos de un producto.
     */
    public function actualizar(
        int $idProducto,
        int $idSupermercado,
        string $nombre,
        ?string $categoria,
        ?string $descripcionUbicacion
    ): bool {

        $sql = "UPDATE productos
                SET nombre = :nombre,
                    categoria = :categoria,
                    descripcion_ubicacion = :descripcion_ubicacion,
                    actualizado_en = NOW()
                WHERE id_producto = :id_producto
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':nombre' => $nombre,
            ':categoria' => $categoria,
            ':descripcion_ubicacion' => $descripcionUbicacion,
            ':id_producto' => $idProducto,
            ':id_supermercado' => $idSupermercado
        ]);
    }

    /**
     * Actualiza la ubicación de un producto en el plano.
     */
    public function actualizarUbicacion(
        int $idProducto,
        int $idSupermercado,
        ?int $idElemento,
        ?float $coordX,
        ?float $coordY
    ): bool {

        // Comprobamos que el elemento pertenece al supermercado
        if ($idElemento !== null) {

            $sqlComprobar = "SELECT elementos_plano.id_elemento
                             FROM elementos_plano
                             INNER JOIN planos
                                ON elementos_plano.id_plano = planos.id_plano
                             WHERE elementos_plano.id_elemento = :id_elemento
                             AND planos.id_supermercado = :id_supermercado";

            $consultaComprobar = $this->conexion->prepare($sqlComprobar);

            $consultaComprobar->execute([
                ':id_elemento' => $idElemento,
                ':id_supermercado' => $idSupermercado
            ]);

            if ($consultaComprobar->fetch() === false) {
                return false;
            }
        }

        $sql = "UPDATE productos
                SET id_elemento = :id_elemento,
                    coord_x = :coord_x,
                    coord_y = :coord_y,
                    actualizado_en = NOW()
                WHERE id_producto = :id_producto
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_elemento' => $idElemento,
            ':coord_x' => $coordX,
            ':coord_y' => $coordY,
            ':id_producto' => $idProducto,
            ':id_supermercado' => $idSupermercado
        ]);
    }

    /**
     * Marca un producto como no disponible.
     */
    public function desactivar(
        int $idProducto,
        int $idSupermercado
    ): bool {

        $sql = "UPDATE productos
                SET disponible = 0,
                    actualizado_en = NOW()
                WHERE id_producto = :id_producto
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_producto' => $idProducto,
            ':id_supermercado' => $idSupermercado
        ]);
    }
}
