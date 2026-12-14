<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogo;

final class VariantePublica
{
    public function __construct(
        public readonly int $varianteId,
        public readonly string $sku,
        public readonly string $talla,
        public readonly string $color,
        public readonly ?string $codigoHex,
        public readonly int $stockLocal1,
        public readonly int $stockLocal2
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'variante_id' => $this->varianteId,
            'sku' => $this->sku,
            'talla' => $this->talla,
            'color' => $this->color,
            'codigo_hex' => $this->codigoHex,
            'stock_local_1' => $this->stockLocal1,
            'stock_local_2' => $this->stockLocal2,
        ];
    }
}
