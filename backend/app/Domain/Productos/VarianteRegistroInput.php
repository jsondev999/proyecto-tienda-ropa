<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

final class VarianteRegistroInput
{
    public function __construct(
        public readonly int $tallaId,
        public readonly int $colorId,
        public readonly ?string $sku = null,
        public readonly ?string $codigoBarras = null,
        public readonly int $stockInicialL1 = 0,
        public readonly int $stockInicialL2 = 0
    ) {
    }
}
