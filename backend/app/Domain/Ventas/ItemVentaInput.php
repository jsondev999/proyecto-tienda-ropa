<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

final class ItemVentaInput
{
    public function __construct(
        public readonly int $varianteId,
        public readonly int $cantidad
    ) {
    }
}
