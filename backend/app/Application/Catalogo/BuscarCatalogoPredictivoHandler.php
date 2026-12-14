<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

use Sysell\Domain\Catalogo\CatalogoPublicoRepositoryInterface;
use Sysell\Domain\Catalogo\PrendaPublica;

final class BuscarCatalogoPredictivoHandler
{
    public function __construct(
        private readonly CatalogoPublicoRepositoryInterface $catalogo
    ) {
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function handle(BuscarCatalogoPredictivoQuery $query): array
    {
        $items = $this->catalogo->buscarPredictivo(trim($query->termino));
        $total = count($items);
        return [
            'items' => array_map(
                static fn (PrendaPublica $p): array => $p->toArray(),
                $items
            ),
            'meta' => [
                'page' => 1,
                'pageSize' => max(1, $total),
                'total' => $total,
                'totalPages' => $total > 0 ? 1 : 0,
            ],
        ];
    }
}
