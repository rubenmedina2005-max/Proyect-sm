<?php
/**
 * app/Models/ProductoModel.php
 * Consultas PDO sobre 'productos': búsqueda por nombre (LIKE), listado por tienda,
 * inserción, edición, borrado y actualización de coordenadas en el mapa.
 */
declare(strict_types=1);

/**
 * app/Models/ProductoModel.php
 * Consultas PDO sobre 'productos': búsqueda por nombre (LIKE),
 * inserción, edición, borrado y actualización de coordenadas.
 */
class ProductoModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lista todos los productos de un supermercado (panel admin / reponedor).
     */
    public function listarPorSupermercado(int $idSupermercado): array
    {
        $sql = 'SELECT
                    p.id_producto,
                    p.id_supermercado,
                    p.id_elemento,
                    p.nombre,
                    p.categoria,
                    p.descripcion_ubicacion,
                    p.coord_x,
                    p.coord_y,
                    e.etiqueta AS elemento_etiqueta,
                    e.tipo AS elemento_tipo
                FROM productos p
                LEFT JOIN elementos_plano e
                    ON e.id_elemento = p.id_elemento
                LEFT JOIN planos ep
                    ON ep.id_plano = e.id_plano
                    AND ep.id_supermercado = p.id_supermercado
                WHERE p.id_supermercado = :id_supermercado
                ORDER BY p.nombre ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_supermercado' => $idSupermercado]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene un producto concreto comprobando que pertenece al supermercado.
     */
    public function obtenerPorId(int $idProducto, int $idSupermercado): ?array
    {
        $sql = 'SELECT
                    id_producto,
                    id_supermercado,
                    id_elemento,
                    nombre,
                    categoria,
                    descripcion_ubicacion,
                    coord_x,
                    coord_y
                FROM productos
                WHERE id_producto = :id_producto
                  AND id_supermercado = :id_supermercado
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_producto'     => $idProducto,
            ':id_supermercado' => $idSupermercado,
        ]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila !== false ? $fila : null;
    }

    /**
     * Búsqueda pública para el cliente QR (sin sesión, filtrando por codigo_qr).
     */
    public function buscarPorQrYTexto(string $codigoQr, string $query = '', int $limite = 25): array
    {
        $limite = max(1, min(100, $limite));
        $textoLimpio = trim($query);

        $sql = 'SELECT
                    p.id_producto,
                    p.nombre,
                    p.categoria,
                    p.descripcion_ubicacion,
                    p.coord_x,
                    p.coord_y,
                    p.id_elemento,
                    e.etiqueta AS elemento_etiqueta
                FROM productos p
                INNER JOIN supermercados s
                    ON s.id_supermercado = p.id_supermercado
                LEFT JOIN elementos_plano e
                    ON e.id_elemento = p.id_elemento
                LEFT JOIN planos ep
                    ON ep.id_plano = e.id_plano
                    AND ep.id_supermercado = p.id_supermercado
                WHERE s.codigo_qr = :codigo_qr';

        $params = [':codigo_qr' => $codigoQr];

        if ($textoLimpio !== '') {
            $sql .= ' AND (p.nombre LIKE :q_nombre OR p.categoria LIKE :q_categoria OR p.descripcion_ubicacion LIKE :q_desc)';
            $like = '%' . $this->escaparLike($textoLimpio) . '%';
            $params[':q_nombre']    = $like;
            $params[':q_categoria'] = $like;
            $params[':q_desc']      = $like;
        }

        $sql .= ' ORDER BY p.nombre ASC LIMIT ' . $limite;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea un producto nuevo en el supermercado y devuelve su ID.
     */
    public function crear(int $idSupermercado, array $datos): int
    {
        $sql = 'INSERT INTO productos (
                    id_supermercado,
                    id_elemento,
                    nombre,
                    categoria,
                    descripcion_ubicacion,
                    coord_x,
                    coord_y
                ) VALUES (
                    :id_supermercado,
                    :id_elemento,
                    :nombre,
                    :categoria,
                    :descripcion_ubicacion,
                    :coord_x,
                    :coord_y
                )';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_supermercado'     => $idSupermercado,
            ':id_elemento'         => $datos['id_elemento'] ?? null,
            ':nombre'              => $datos['nombre'],
            ':categoria'           => $datos['categoria'] ?? 'General',
            ':descripcion_ubicacion' => $datos['descripcion_ubicacion'] ?? '',
            ':coord_x'             => $datos['coord_x'] ?? null,
            ':coord_y'             => $datos['coord_y'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Edita datos y ubicación de un producto existente.
     */
    public function actualizar(int $idProducto, int $idSupermercado, array $datos): bool
    {
        $sql = 'UPDATE productos
                SET id_elemento = :id_elemento,
                    nombre = :nombre,
                    categoria = :categoria,
                    descripcion_ubicacion = :descripcion_ubicacion,
                    coord_x = :coord_x,
                    coord_y = :coord_y
                WHERE id_producto = :id_producto
                  AND id_supermercado = :id_supermercado';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_elemento'         => $datos['id_elemento'] ?? null,
            ':nombre'              => $datos['nombre'],
            ':categoria'           => $datos['categoria'] ?? 'General',
            ':descripcion_ubicacion' => $datos['descripcion_ubicacion'] ?? '',
            ':coord_x'             => $datos['coord_x'] ?? null,
            ':coord_y'             => $datos['coord_y'] ?? null,
            ':id_producto'         => $idProducto,
            ':id_supermercado'     => $idSupermercado,
        ]);
    }

    /**
     * Actualiza solo coordenadas/elemento desde el selector por clic del mini-mapa.
     */
    public function actualizarUbicacion(
        int $idProducto,
        int $idSupermercado,
        int $coordX,
        int $coordY,
        ?string $idElemento = null,
        ?string $descripcionUbicacion = null
    ): bool {
        if ($descripcionUbicacion !== null) {
            $sql = 'UPDATE productos
                    SET coord_x = :coord_x,
                        coord_y = :coord_y,
                        id_elemento = :id_elemento,
                        descripcion_ubicacion = :descripcion_ubicacion
                    WHERE id_producto = :id_producto
                      AND id_supermercado = :id_supermercado';

            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':coord_x'               => $coordX,
                ':coord_y'               => $coordY,
                ':id_elemento'           => $idElemento,
                ':descripcion_ubicacion' => $descripcionUbicacion,
                ':id_producto'           => $idProducto,
                ':id_supermercado'       => $idSupermercado,
            ]);
        }

        $sql = 'UPDATE productos
                SET coord_x = :coord_x,
                    coord_y = :coord_y,
                    id_elemento = :id_elemento
                WHERE id_producto = :id_producto
                  AND id_supermercado = :id_supermercado';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':coord_x'         => $coordX,
            ':coord_y'         => $coordY,
            ':id_elemento'     => $idElemento,
            ':id_producto'     => $idProducto,
            ':id_supermercado' => $idSupermercado,
        ]);
    }

    /**
     * Elimina un producto del supermercado.
     */
    public function eliminar(int $idProducto, int $idSupermercado): bool
    {
        $sql = 'DELETE FROM productos
                WHERE id_producto = :id_producto
                  AND id_supermercado = :id_supermercado';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_producto'     => $idProducto,
            ':id_supermercado' => $idSupermercado,
        ]);
    }

    /**
     * Evita que %, _ o \ escritos por el usuario alteren el patrón LIKE.
     */
    private function escaparLike(string $valor): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $valor);
    }
}