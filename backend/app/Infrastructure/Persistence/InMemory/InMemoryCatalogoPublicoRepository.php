<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogo\CatalogoPublicoRepositoryInterface;
use Sysell\Domain\Catalogo\PrendaPublica;

final class InMemoryCatalogoPublicoRepository implements CatalogoPublicoRepositoryInterface
{
    /** @var PrendaPublica[] */
    private array $prendas;

    /**
     * @param PrendaPublica[]|null $prendas
     */
    public function __construct(?array $prendas = null)
    {
        $this->prendas = $prendas ?? InMemorySeedData::prendasPublicas();
    }

    public function listarPaginado(
        int $page,
        int $pageSize,
        ?string $categoria = null,
        ?string $talla = null,
        ?string $color = null,
        ?float $precioMin = null,
        ?float $precioMax = null
    ): array {
        $filtradas = array_values(array_filter(
            $this->prendas,
            static function (PrendaPublica $p) use ($categoria, $talla, $color, $precioMin, $precioMax): bool {
                if ($precioMin !== null && $p->precioVenta < $precioMin) {
                    return false;
                }
                if ($precioMax !== null && $p->precioVenta > $precioMax) {
                    return false;
                }
                if ($categoria !== null && $categoria !== '' && strcasecmp($p->categoria, $categoria) !== 0) {
                    return false;
                }
                if ($talla !== null && $talla !== '') {
                    $ok = false;
                    foreach ($p->variantes as $v) {
                        if (strcasecmp($v->talla, $talla) === 0) {
                            $ok = true;
                            break;
                        }
                    }
                    if (!$ok) {
                        return false;
                    }
                }
                if ($color !== null && $color !== '') {
                    $ok = false;
                    foreach ($p->variantes as $v) {
                        if (strcasecmp($v->color, $color) === 0) {
                            $ok = true;
                            break;
                        }
                    }
                    if (!$ok) {
                        return false;
                    }
                }
                return true;
            }
        ));

        return [
            'items' => array_slice($filtradas, ($page - 1) * $pageSize, $pageSize),
            'total' => count($filtradas),
        ];
    }

    public function buscarPredictivo(string $termino): array
    {
        $needle = mb_strtolower($termino);
        if ($needle === '') {
            return [];
        }
        return array_values(array_filter(
            $this->prendas,
            static fn (PrendaPublica $p): bool => str_contains(mb_strtolower($p->nombre), $needle)
                || str_contains(mb_strtolower((string) $p->descripcion), $needle)
                || str_contains(mb_strtolower($p->codigoModelo), $needle)
        ));
    }

    public function obtenerPorId(int $productoId): ?PrendaPublica
    {
        foreach ($this->prendas as $prenda) {
            if ($prenda->id === $productoId) {
                return $prenda;
            }
        }
        return null;
    }
}
