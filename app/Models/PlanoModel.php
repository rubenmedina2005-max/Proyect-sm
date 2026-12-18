<?php

/**
 * app/Models/PlanoModel.php
 *
 * Consultas PDO sobre las tablas 'planos' y 'elementos_plano'.
 * Gestiona los planos de cada supermercado y sus elementos.
 */

declare(strict_types=1);

class PlanoModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenerElementosPorSupermercado(int $idSupermercado): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.id_elemento, e.tipo, e.etiqueta, e.pos_x, e.pos_y,
                    e.ancho, e.alto, e.rotacion
             FROM planos p
             INNER JOIN elementos_plano e ON e.id_plano = p.id_plano
             WHERE p.id_plano = (
                 SELECT id_plano
                 FROM planos
                 WHERE id_supermercado = :id_supermercado
                 ORDER BY id_plano ASC
                 LIMIT 1
             )
             ORDER BY e.id_elemento ASC'
        );
        $stmt->execute(['id_supermercado' => $idSupermercado]);

        return $stmt->fetchAll();
    }

    public function guardarElementosPlano(int $idSupermercado, array &$elementos): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id_plano
                 FROM planos
                 WHERE id_supermercado = :id_supermercado
                 ORDER BY id_plano ASC
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute(['id_supermercado' => $idSupermercado]);
            $idPlano = $stmt->fetchColumn();

            if ($idPlano === false) {
                $stmt = $this->pdo->prepare(
                    "INSERT INTO planos (id_supermercado, nombre, estado)
                     VALUES (:id_supermercado, 'Plano principal', 'borrador')"
                );
                $stmt->execute(['id_supermercado' => $idSupermercado]);
                $idPlano = (int) $this->pdo->lastInsertId();
            } else {
                $idPlano = (int) $idPlano;
            }

            $stmt = $this->pdo->prepare(
                'SELECT id_elemento
                 FROM elementos_plano
                 WHERE id_plano = :id_plano
                 FOR UPDATE'
            );
            $stmt->execute(['id_plano' => $idPlano]);
            $idsExistentes = array_fill_keys(
                array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)),
                true
            );

            $actualizar = $this->pdo->prepare(
                'UPDATE elementos_plano
                 SET tipo = :tipo, etiqueta = :etiqueta, pos_x = :pos_x,
                     pos_y = :pos_y, ancho = :ancho, alto = :alto, rotacion = :rotacion
                 WHERE id_elemento = :id_elemento AND id_plano = :id_plano'
            );
            $insertar = $this->pdo->prepare(
                'INSERT INTO elementos_plano
                    (id_plano, tipo, etiqueta, pos_x, pos_y, ancho, alto, rotacion)
                 VALUES
                    (:id_plano, :tipo, :etiqueta, :pos_x, :pos_y, :ancho, :alto, :rotacion)'
            );
            $idsConservados = [];

            foreach ($elementos as &$elemento) {
                $idElemento = filter_var(
                    $elemento['id_elemento'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );
                $valores = [
                    'tipo' => $elemento['tipo'] ?? 'estanteria',
                    'etiqueta' => $elemento['etiqueta'] ?? 'Elemento',
                    'pos_x' => $elemento['pos_x'] ?? 0,
                    'pos_y' => $elemento['pos_y'] ?? 0,
                    'ancho' => $elemento['ancho'] ?? 100,
                    'alto' => $elemento['alto'] ?? 60,
                    'rotacion' => $elemento['rotacion'] ?? 0,
                ];

                if ($idElemento !== false && isset($idsExistentes[$idElemento])) {
                    $actualizar->execute($valores + [
                        'id_elemento' => $idElemento,
                        'id_plano' => $idPlano,
                    ]);
                    $idsConservados[$idElemento] = true;
                    continue;
                }

                $insertar->execute($valores + ['id_plano' => $idPlano]);
                $idElemento = (int) $this->pdo->lastInsertId();
                $elemento['id_elemento'] = $idElemento;
                $idsConservados[$idElemento] = true;
            }
            unset($elemento);

            $eliminar = $this->pdo->prepare(
                'DELETE FROM elementos_plano
                 WHERE id_elemento = :id_elemento AND id_plano = :id_plano'
            );
            foreach ($idsExistentes as $idExistente => $_) {
                if (!isset($idsConservados[$idExistente])) {
                    $eliminar->execute([
                        'id_elemento' => $idExistente,
                        'id_plano' => $idPlano,
                    ]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerPlanoPublicoPorQr(string $qr): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.id_supermercado, s.nombre AS nombre_supermercado,
                    s.codigo_qr, p.id_plano, p.nombre AS nombre_plano,
                    e.id_elemento, e.tipo, e.etiqueta, e.pos_x, e.pos_y,
                    e.ancho, e.alto, e.rotacion
             FROM supermercados s
             INNER JOIN planos p ON p.id_supermercado = s.id_supermercado
             LEFT JOIN elementos_plano e ON e.id_plano = p.id_plano
             WHERE s.codigo_qr = :codigo_qr
               AND p.id_plano = (
                   SELECT id_plano
                   FROM planos
                   WHERE id_supermercado = s.id_supermercado
                     AND estado = 'publicado'
                   ORDER BY id_plano ASC
                   LIMIT 1
               )
             ORDER BY p.id_plano ASC, e.id_elemento ASC"
        );
        $stmt->execute(['codigo_qr' => $qr]);
        $filas = $stmt->fetchAll();

        if ($filas === []) {
            return null;
        }

        $plano = [
            'id_supermercado' => $filas[0]['id_supermercado'],
            'nombre_supermercado' => $filas[0]['nombre_supermercado'],
            'codigo_qr' => $filas[0]['codigo_qr'],
            'id_plano' => $filas[0]['id_plano'],
            'nombre_plano' => $filas[0]['nombre_plano'],
            'elementos' => [],
        ];

        foreach ($filas as $fila) {
            if ($fila['id_elemento'] !== null) {
                $plano['elementos'][] = [
                    'id_elemento' => $fila['id_elemento'],
                    'tipo' => $fila['tipo'],
                    'etiqueta' => $fila['etiqueta'],
                    'pos_x' => $fila['pos_x'],
                    'pos_y' => $fila['pos_y'],
                    'ancho' => $fila['ancho'],
                    'alto' => $fila['alto'],
                    'rotacion' => $fila['rotacion'],
                ];
            }
        }

        return $plano;
    }
}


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

