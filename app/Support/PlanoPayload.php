<?php
/**
 * app/Support/PlanoPayload.php
 * Valida el contrato JSON del editor y acota el mobiliario al plano de tienda.
 */
declare(strict_types=1);

final class PlanoPayload
{
    private const TIPOS = ['estanteria', 'stand', 'caja', 'entrada', 'bano'];
    private const NEVERA = ['ninguno', 'lado_a', 'lado_b', 'ambos'];
    private const CATEGORIAS = [
        'Carnes', 'Pescados', 'Lácteos', 'Fruta y verdura', 'Bebidas',
        'Panadería', 'Despensa', 'Limpieza', 'Otro'
    ];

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
        $tipoOriginal = $elemento['tipo'] ?? null;
        if (in_array($tipoOriginal, ['nevera', 'pasillo', 'pasillo_info'], true)) {
            $tipoOriginal = 'estanteria';
        }
        $tipo = $tipoOriginal;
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
        $tamanos = [
            'estanteria' => [260, 56],
            'stand' => [120, 90],
            'caja' => [90, 50],
            'entrada' => [110, 36],
            'bano' => [48, 48],
        ];
        [$anchoPredeterminado, $altoPredeterminado] = $tamanos[$tipo];
        $ancho = self::limitar(self::numero($elemento, 'ancho', $anchoPredeterminado), 32, 1000);
        $alto = self::limitar(self::numero($elemento, 'alto', $altoPredeterminado), 32, 700);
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
            'metadata' => self::metadata($elemento, $tipo),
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

    private static function metadata(array $elemento, string $tipo): array
    {
        if ($tipo === 'stand') {
            return ['version' => 1, 'subtipo' => 'stand'];
        }
        if ($tipo !== 'estanteria') {
            return ['version' => 1, 'subtipo' => $tipo];
        }

        $entrada = $elemento['metadata'] ?? [];
        if (is_string($entrada) && $entrada !== '') {
            $decodificado = json_decode($entrada, true);
            $entrada = is_array($decodificado) ? $decodificado : [];
        }
        if (!is_array($entrada)) {
            $entrada = [];
        }

        $nevera = $entrada['nevera'] ?? $entrada['nevera_lado'] ?? $entrada['refrigeracion'] ?? 'ninguno';
        if (!in_array($nevera, self::NEVERA, true)) {
            $nevera = (($elemento['tipo'] ?? null) === 'nevera') ? 'ambos' : 'ninguno';
        }

        $seccionesEntrada = $entrada['secciones'] ?? [];
        if (!is_array($seccionesEntrada) || $seccionesEntrada === []) {
            $seccionesEntrada = [['etiqueta' => 'General', 'categoria' => 'General']];
        }

        $secciones = [];
        foreach (array_slice($seccionesEntrada, 0, 6) as $indice => $seccion) {
            if (!is_array($seccion)) {
                $seccion = [];
            }
            $etiqueta = isset($seccion['etiqueta']) && is_string($seccion['etiqueta'])
                ? trim(function_exists('mb_substr') ? mb_substr($seccion['etiqueta'], 0, 80) : substr($seccion['etiqueta'], 0, 80))
                : 'Tramo ' . ($indice + 1);
            $categoria = isset($seccion['categoria']) && is_string($seccion['categoria'])
                ? trim(function_exists('mb_substr') ? mb_substr($seccion['categoria'], 0, 80) : substr($seccion['categoria'], 0, 80))
                : 'Otro';
            if (!in_array($categoria, self::CATEGORIAS, true)) {
                $categoria = 'Otro';
            }
            $color = isset($seccion['color']) && is_string($seccion['color']) && preg_match('/^#[0-9a-f]{6}$/i', $seccion['color'])
                ? strtolower($seccion['color'])
                : self::colorCategoria($categoria);
            $idSeccion = isset($seccion['id']) && is_string($seccion['id']) && $seccion['id'] !== ''
                ? substr($seccion['id'], 0, 40)
                : 'tramo-' . ($indice + 1);
            $secciones[] = [
                'id' => $idSeccion,
                'etiqueta' => $etiqueta !== '' ? $etiqueta : 'Tramo ' . ($indice + 1),
                'categoria' => $categoria !== '' ? $categoria : 'Otro',
                'color' => $color,
            ];
        }
        if ($secciones === []) {
            $secciones = [[
                'id' => 'tramo-1',
                'etiqueta' => 'General',
                'categoria' => 'Otro',
                'color' => '#3b82f6',
            ]];
        }

        return [
            'version' => 1,
            'subtipo' => 'estanteria',
            'nevera' => $nevera,
            'secciones' => $secciones,
        ];
    }

    private static function colorCategoria(string $categoria): string
    {
        return match ($categoria) {
            'Carnes' => '#dc2626',
            'Pescados' => '#0891b2',
            'Lácteos' => '#3b82f6',
            'Fruta y verdura' => '#16a34a',
            'Bebidas' => '#7c3aed',
            'Panadería' => '#d97706',
            'Despensa' => '#78716c',
            'Limpieza' => '#2563eb',
            'Stand / Promo' => '#db2777',
            default => '#64748b',
        };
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
