<?php
/**
 * app/Support/PlanoPayload.php
 * Valida el contrato JSON del editor y acota el mobiliario al plano de tienda.
 */
declare(strict_types=1);

final class PlanoPayload
{
    private const TIPOS = ['estanteria', 'nevera', 'caja', 'entrada', 'stand', 'pasillo_info'];

    public static function normalizar(mixed $elementos): array
    {
        if (!is_array($elementos) || count($elementos) > 500) {
            throw new InvalidArgumentException('El plano debe contener como máximo 500 elementos.');
        }

        $normalizados = [];
        $idsUtilizados = [];
        foreach ($elementos as $elemento) {
            if (!is_array($elemento)) {
                throw new InvalidArgumentException('Cada elemento del plano debe ser un objeto.');
            }
            $normalizado = self::normalizarElemento($elemento);
            $idElemento = $normalizado['id_elemento'];
            if ($idElemento !== null && isset($idsUtilizados[$idElemento])) {
                throw new InvalidArgumentException('El plano contiene identificadores de elemento duplicados.');
            }
            if ($idElemento !== null) {
                $idsUtilizados[$idElemento] = true;
            }
            $normalizados[] = $normalizado;
        }

        return $normalizados;
    }

    private static function normalizarElemento(array $elemento): array
    {
        $tipo = $elemento['tipo'] ?? null;
        if (!is_string($tipo) || !in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException('La categoría de un elemento no es válida.');
        }

        $idElemento = null;
        if (isset($elemento['id_elemento']) && $elemento['id_elemento'] !== '') {
            $idElemento = filter_var(
                $elemento['id_elemento'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($idElemento === false) {
                throw new InvalidArgumentException('El identificador de un elemento no es válido.');
            }
        }

        $etiqueta = $elemento['etiqueta'] ?? 'Elemento';
        if (!is_string($etiqueta)) {
            throw new InvalidArgumentException('La etiqueta de un elemento debe ser texto.');
        }
        $etiqueta = trim($etiqueta);
        $etiqueta = function_exists('mb_substr')
            ? mb_substr($etiqueta, 0, 80)
            : substr($etiqueta, 0, 80);

        $posX = self::numero($elemento, 'pos_x', 0);
        $posY = self::numero($elemento, 'pos_y', 0);
        $ancho = self::limitar(self::numero($elemento, 'ancho', 120), 20, 1000);
        $alto = self::limitar(self::numero($elemento, 'alto', 60), 20, 700);
        $rotacion = ((self::numero($elemento, 'rotacion', 0) % 360) + 360) % 360;

        [$minX, $maxX, $minY, $maxY] = self::extremosRotados($ancho, $alto, $rotacion);
        $factor = min(
            1,
            1000 / ($maxX - $minX),
            700 / ($maxY - $minY)
        );
        if ($factor < 1) {
            $ancho = max(20, (int) floor($ancho * $factor));
            $alto = max(20, (int) floor($alto * $factor));
            [$minX, $maxX, $minY, $maxY] = self::extremosRotados($ancho, $alto, $rotacion);
        }

        return [
            'id_elemento' => $idElemento,
            'tipo' => $tipo,
            'etiqueta' => $etiqueta !== '' ? $etiqueta : 'Elemento',
            'pos_x' => self::limitar($posX, (int) ceil(-$minX), (int) floor(1000 - $maxX)),
            'pos_y' => self::limitar($posY, (int) ceil(-$minY), (int) floor(700 - $maxY)),
            'ancho' => $ancho,
            'alto' => $alto,
            'rotacion' => $rotacion,
        ];
    }

    private static function numero(array $elemento, string $campo, int $valorPredeterminado): int
    {
        if (!array_key_exists($campo, $elemento)) {
            return $valorPredeterminado;
        }
        if (!is_numeric($elemento[$campo]) || !is_finite((float) $elemento[$campo])) {
            throw new InvalidArgumentException("El campo {$campo} debe ser numérico.");
        }

        return (int) round((float) $elemento[$campo]);
    }

    private static function limitar(int $valor, int $minimo, int $maximo): int
    {
        return max($minimo, min($maximo, $valor));
    }

    private static function extremosRotados(int $ancho, int $alto, int $rotacion): array
    {
        $radianes = deg2rad($rotacion);
        $coseno = cos($radianes);
        $seno = sin($radianes);
        $xs = [0, $ancho * $coseno, -$alto * $seno, $ancho * $coseno - $alto * $seno];
        $ys = [0, $ancho * $seno, $alto * $coseno, $ancho * $seno + $alto * $coseno];

        return [min($xs), max($xs), min($ys), max($ys)];
    }
}
