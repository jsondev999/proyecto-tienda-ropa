<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

final class PagoDeclarativoInput
{
    public function __construct(
        public readonly int $metodoPagoId,
        public readonly float $monto,
        public readonly ?float $montoRecibido = null,
        public readonly ?string $referencia = null
    ) {
    }
}
