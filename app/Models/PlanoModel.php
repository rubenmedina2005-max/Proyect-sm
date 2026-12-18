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
    }

    public function obtenerElementosPorSupermercado(int $idSupermercado): array
    {
        return [];
    }

    public function guardarElementosPlano(int $idSupermercado, array $elementos): bool
    {
        return false;
    }

    public function obtenerPlanoPublicoPorQr(string $qr): ?array
    {
        return null;
    }
}