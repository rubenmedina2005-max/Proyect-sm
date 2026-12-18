<?php

/**
 * app/Models/PlanoModel.php
 *
 * Consultas PDO sobre las tablas 'planos' y 'elementos_plano'.
 * Gestiona los planos de cada supermercado y sus elementos.
 */

class PlanoModel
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
     * Busca un plano perteneciente a un supermercado.
     */
    public function obtenerPorId(
        int $idPlano,
        int $idSupermercado
    ): ?array {

        $sql = "SELECT *
                FROM planos
                WHERE id_plano = :id_plano
                AND id_supermercado = :id_supermercado";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_plano' => $idPlano,
            ':id_supermercado' => $idSupermercado
        ]);

        $plano = $consulta->fetch();

        return $plano ?: null;
    }

    /**
     * Obtiene el plano publicado de un supermercado.
     */
    public function obtenerPublicado(int $idSupermercado): ?array
    {
        $sql = "SELECT *
                FROM planos
                WHERE id_supermercado = :id_supermercado
                AND estado = 'publicado'
                ORDER BY actualizado_en DESC
                LIMIT 1";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        $plano = $consulta->fetch();

        return $plano ?: null;
    }

    /**
     * Obtiene todos los planos de un supermercado.
     */
    public function obtenerTodos(int $idSupermercado): array
    {
        $sql = "SELECT *
                FROM planos
                WHERE id_supermercado = :id_supermercado
                ORDER BY actualizado_en DESC";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_supermercado' => $idSupermercado
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Crea un nuevo plano para un supermercado.
     */
    public function crear(
        int $idSupermercado,
        string $nombre
    ): bool {

        $sql = "INSERT INTO planos
                (id_supermercado, nombre, estado)
                VALUES
                (:id_supermercado, :nombre, 'borrador')";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_supermercado' => $idSupermercado,
            ':nombre' => $nombre
        ]);
    }

    /**
     * Obtiene los elementos de un plano.
     */
    public function obtenerElementos(
        int $idPlano,
        int $idSupermercado
    ): array {

        $sql = "SELECT elementos_plano.*
                FROM elementos_plano
                INNER JOIN planos
                    ON elementos_plano.id_plano = planos.id_plano
                WHERE elementos_plano.id_plano = :id_plano
                AND planos.id_supermercado = :id_supermercado
                ORDER BY elementos_plano.id_elemento ASC";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_plano' => $idPlano,
            ':id_supermercado' => $idSupermercado
        ]);

        return $consulta->fetchAll();
    }

    /**
     * Guarda los elementos de un plano.
     *
     * Sustituye los elementos anteriores por los nuevos.
     * Todas las operaciones se realizan dentro de una transacción.
     */
    public function guardarElementos(
        int $idPlano,
        int $idSupermercado,
        array $elementos
    ): bool {

        $tiposPermitidos = [
            'estanteria',
            'nevera',
            'caja',
            'entrada',
            'stand',
            'pasillo_info'
        ];

        // Comprobamos que todos los elementos tengan datos válidos
        foreach ($elementos as $elemento) {

            if (
                !isset(
                    $elemento['tipo'],
                    $elemento['pos_x'],
                    $elemento['pos_y'],
                    $elemento['ancho'],
                    $elemento['alto'],
                    $elemento['rotacion']
                )
                || !in_array($elemento['tipo'], $tiposPermitidos, true)
                || !is_numeric($elemento['pos_x'])
                || !is_numeric($elemento['pos_y'])
                || !is_numeric($elemento['ancho'])
                || !is_numeric($elemento['alto'])
                || !is_numeric($elemento['rotacion'])
            ) {
                throw new InvalidArgumentException(
                    'Los datos de un elemento del plano no son válidos.'
                );
            }
        }

        // Comprobamos que el plano pertenece al supermercado
        $plano = $this->obtenerPorId($idPlano, $idSupermercado);

        if ($plano === null) {
            return false;
        }

        try {

            $this->conexion->beginTransaction();

            // Eliminamos los elementos anteriores
            $sqlEliminar = "DELETE FROM elementos_plano
                            WHERE id_plano = :id_plano";

            $consultaEliminar = $this->conexion->prepare($sqlEliminar);

            $consultaEliminar->execute([
                ':id_plano' => $idPlano
            ]);

            // Insertamos los elementos nuevos
            $sqlInsertar = "INSERT INTO elementos_plano
                            (id_plano, tipo, etiqueta, pos_x, pos_y,
                             ancho, alto, rotacion, color)
                            VALUES
                            (:id_plano, :tipo, :etiqueta, :pos_x, :pos_y,
                             :ancho, :alto, :rotacion, :color)";

            $consultaInsertar = $this->conexion->prepare($sqlInsertar);

            foreach ($elementos as $elemento) {

                $consultaInsertar->execute([
                    ':id_plano' => $idPlano,
                    ':tipo' => $elemento['tipo'],
                    ':etiqueta' => $elemento['etiqueta'] ?? null,
                    ':pos_x' => $elemento['pos_x'],
                    ':pos_y' => $elemento['pos_y'],
                    ':ancho' => $elemento['ancho'],
                    ':alto' => $elemento['alto'],
                    ':rotacion' => $elemento['rotacion'],
                    ':color' => $elemento['color'] ?? null
                ]);
            }

            // Actualizamos la fecha del plano
            $sqlActualizar = "UPDATE planos
                              SET actualizado_en = NOW()
                              WHERE id_plano = :id_plano
                              AND id_supermercado = :id_supermercado";

            $consultaActualizar = $this->conexion->prepare($sqlActualizar);

            $consultaActualizar->execute([
                ':id_plano' => $idPlano,
                ':id_supermercado' => $idSupermercado
            ]);

            $this->conexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }
}
