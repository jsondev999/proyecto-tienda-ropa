<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

use Sysell\Domain\Catalogo\CatalogoPublicoRepositoryInterface;
use Sysell\Domain\Catalogo\PrendaPublica;

final class ListarCatalogoPublicoHandler
{
    public function __construct(
        private readonly CatalogoPublicoRepositoryInterface $catalogo
    ) {
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function handle(ListarCatalogoPublicoQuery $query): array
    {
        $page = max(1, $query->page);
        $pageSize = max(1, min(100, $query->pageSize));
        $result = $this->catalogo->listarPaginado(
            $page,
            $pageSize,
            $query->categoria,
            $query->talla,
            $query->color
        );

        $total = $result['total'];
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $pageSize);

        return [
            'items' => array_map(
                static fn (PrendaPublica $p): array => $p->toArray(),
                $result['items']
            ),
            'meta' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }
}
