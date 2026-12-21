<?php
/**
 * app/Models/PlanoModel.php
 * Consultas PDO sobre 'planos' y 'elementos_plano': lectura de todos los elementos
 * de un plano y guardado transaccional de los cambios enviados desde Konva.js.
 */
declare(strict_types=1);

class PlanoModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->garantizarCatalogoPlano();
    }

    private function garantizarCatalogoPlano(): void
    {
        $columnas = $this->pdo->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'elementos_plano'"
        )->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array('metadata', $columnas, true)) {
            $this->pdo->exec(
                'ALTER TABLE elementos_plano ADD COLUMN metadata JSON NULL AFTER color'
            );
        }

        $pasillos = $this->pdo->query(
            "SELECT id_elemento FROM elementos_plano WHERE tipo IN ('pasillo', 'pasillo_info')"
        )->fetchAll(PDO::FETCH_COLUMN);
        if ($pasillos !== []) {
            $eliminarPasillos = $this->pdo->prepare(
                'DELETE FROM elementos_plano WHERE id_elemento = :id_elemento'
            );
            foreach ($pasillos as $idPasillo) {
                $eliminarPasillos->execute(['id_elemento' => (int) $idPasillo]);
            }
        }

        $legacy = $this->pdo->query(
            "SELECT id_elemento, tipo, etiqueta, metadata
             FROM elementos_plano
             WHERE tipo IN ('nevera', 'stand')"
        )->fetchAll();

        $actualizar = $this->pdo->prepare(
            'UPDATE elementos_plano SET tipo = :tipo, metadata = :metadata WHERE id_elemento = :id_elemento'
        );
        foreach ($legacy as $fila) {
            $tipoLegado = (string) $fila['tipo'];
            $metadata = [
                'version' => 1,
                'subtipo' => $tipoLegado === 'stand' ? 'stand' : 'estanteria',
                'nevera' => $tipoLegado === 'nevera' ? 'ambos' : 'ninguno',
                'secciones' => [[
                    'id' => 'tramo-1',
                    'etiqueta' => (string) $fila['etiqueta'],
                    'categoria' => $tipoLegado === 'nevera' ? 'Lácteos' : 'Otro',
                    'color' => $tipoLegado === 'nevera' ? '#2563eb' : '#64748b',
                ]],
            ];
            $actualizar->execute([
                'tipo' => $tipoLegado === 'stand' ? 'stand' : 'estanteria',
                'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
                'id_elemento' => (int) $fila['id_elemento'],
            ]);
        }

        $this->pdo->exec(
            "ALTER TABLE elementos_plano
             MODIFY COLUMN tipo ENUM('estanteria','stand','caja','entrada','bano') NOT NULL"
        );
    }

    public function obtenerElementosPorSupermercado(int $idSupermercado): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.id_elemento, e.tipo, e.etiqueta, e.pos_x, e.pos_y,
                    e.ancho, e.alto, e.rotacion, e.metadata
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
        $filas = $stmt->fetchAll();
        foreach ($filas as &$fila) {
            if (isset($fila['metadata']) && $fila['metadata'] !== null) {
                $fila['metadata'] = json_decode((string) $fila['metadata'], true);
            }
        }
        unset($fila);

        return $filas;
    }

    public function obtenerResumenPorSupermercado(int $idSupermercado): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.codigo_qr, p.estado, p.actualizado_en,
                    COUNT(e.id_elemento) AS total_elementos
             FROM supermercados s
             LEFT JOIN planos p ON p.id_plano = (
                 SELECT id_plano
                 FROM planos
                 WHERE id_supermercado = s.id_supermercado
                 ORDER BY id_plano ASC
                 LIMIT 1
             )
             LEFT JOIN elementos_plano e ON e.id_plano = p.id_plano
             WHERE s.id_supermercado = :id_supermercado
             GROUP BY s.id_supermercado, s.codigo_qr, p.id_plano, p.estado, p.actualizado_en'
        );
        $stmt->execute(['id_supermercado' => $idSupermercado]);
        $resumen = $stmt->fetch();

        if ($resumen === false) {
            return null;
        }

        return [
            'total_elementos' => (int) $resumen['total_elementos'],
            'ultimo_guardado' => $resumen['actualizado_en'],
            'estado_plano' => $resumen['estado'],
            'qr_activo' => $resumen['codigo_qr'] !== null && $resumen['codigo_qr'] !== '',
        ];
    }

    public function guardarElementosPlano(int $idSupermercado, array &$elementos): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id_supermercado
                 FROM supermercados
                 WHERE id_supermercado = :id_supermercado
                 FOR UPDATE'
            );
            $stmt->execute(['id_supermercado' => $idSupermercado]);
            if ($stmt->fetchColumn() === false) {
                throw new RuntimeException('El supermercado de la sesión no existe.');
            }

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
                     pos_y = :pos_y, ancho = :ancho, alto = :alto, rotacion = :rotacion,
                     metadata = :metadata
                 WHERE id_elemento = :id_elemento AND id_plano = :id_plano'
            );
            $insertar = $this->pdo->prepare(
                'INSERT INTO elementos_plano
                    (id_plano, tipo, etiqueta, pos_x, pos_y, ancho, alto, rotacion, metadata)
                 VALUES
                    (:id_plano, :tipo, :etiqueta, :pos_x, :pos_y, :ancho, :alto, :rotacion, :metadata)'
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
                    'metadata' => isset($elemento['metadata'])
                        ? json_encode($elemento['metadata'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
                        : null,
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

            $stmt = $this->pdo->prepare(
                'UPDATE planos SET actualizado_en = CURRENT_TIMESTAMP WHERE id_plano = :id_plano'
            );
            $stmt->execute(['id_plano' => $idPlano]);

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
                    e.ancho, e.alto, e.rotacion, e.metadata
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
                    'metadata' => $fila['metadata'] !== null
                        ? json_decode((string) $fila['metadata'], true)
                        : null,
                ];
            }
        }

        return $plano;
    }
}