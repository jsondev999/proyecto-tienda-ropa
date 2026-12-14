<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

use InvalidArgumentException;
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
        if ($query->precioMin !== null && $query->precioMin < 0) {
            throw new InvalidArgumentException('El precio mínimo no puede ser negativo.');
        }
        if ($query->precioMax !== null && $query->precioMax < 0) {
            throw new InvalidArgumentException('El precio máximo no puede ser negativo.');
        }
        if (
            $query->precioMin !== null
            && $query->precioMax !== null
            && $query->precioMin > $query->precioMax
        ) {
            throw new InvalidArgumentException('El precio mínimo no puede ser mayor al precio máximo.');
        }

        $page = max(1, $query->page);
        $pageSize = max(1, min(100, $query->pageSize));
        $result = $this->catalogo->listarPaginado(
            $page,
            $pageSize,
            $query->categoria,
            $query->talla,
            $query->color,
            $query->precioMin,
            $query->precioMax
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
