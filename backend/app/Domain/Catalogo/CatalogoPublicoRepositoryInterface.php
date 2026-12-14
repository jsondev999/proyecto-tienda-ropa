<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogo;

interface CatalogoPublicoRepositoryInterface
{
    /**
     * @return array{items: PrendaPublica[], total: int}
     */
    public function listarPaginado(
        int $page,
        int $pageSize,
        ?string $categoria = null,
        ?string $talla = null,
        ?string $color = null,
        ?float $precioMin = null,
        ?float $precioMax = null
    ): array;

    /**
     * @return PrendaPublica[]
     */
    public function buscarPredictivo(string $termino): array;

    public function obtenerPorId(int $productoId): ?PrendaPublica;
}
