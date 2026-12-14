<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

use InvalidArgumentException;

/**
 * Generador determinístico de SKU con formato `[CAT]-[MOD]-[COL]-[TAL]`.
 */
final class SkuGenerator
{
    public static function generar(
        string $categoriaNombre,
        string $codigoModelo,
        string $colorNombre,
        string $tallaNombre
    ): string {
        $cat = self::segmento($categoriaNombre, 3);
        $mod = self::segmento($codigoModelo, 8);
        $col = self::segmento($colorNombre, 3);
        $tal = self::segmento($tallaNombre, 4);

        if ($cat === '' || $mod === '' || $col === '' || $tal === '') {
            throw new InvalidArgumentException('No se pudo generar el SKU: faltan segmentos alfanuméricos válidos.');
        }

        return sprintf('%s-%s-%s-%s', $cat, $mod, $col, $tal);
    }

    private static function segmento(string $valor, int $maxLen): string
    {
        $sinAcentos = strtr(trim($valor), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
        $alnum = (string) preg_replace('/[^A-Za-z0-9]/', '', $sinAcentos);
        return substr(strtoupper($alnum), 0, $maxLen);
    }
}
