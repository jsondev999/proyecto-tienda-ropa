<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

final class BuscarCatalogoPredictivoQuery
{
    public function __construct(
        public readonly string $termino
    ) {
    }
}
