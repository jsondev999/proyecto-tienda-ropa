<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

final class ListarCatalogoPublicoQuery
{
    public function __construct(
        public readonly int $page = 1,
        public readonly int $pageSize = 20,
        public readonly ?string $categoria = null,
        public readonly ?string $talla = null,
        public readonly ?string $color = null,
        public readonly ?float $precioMin = null,
        public readonly ?float $precioMax = null
    ) {
    }
}
