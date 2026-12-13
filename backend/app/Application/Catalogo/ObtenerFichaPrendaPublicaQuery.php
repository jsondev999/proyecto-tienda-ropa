<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

final class ObtenerFichaPrendaPublicaQuery
{
    public function __construct(
        public readonly int $productoId
    ) {
    }
}
