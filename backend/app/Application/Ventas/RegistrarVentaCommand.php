<?php

declare(strict_types=1);

namespace Sysell\Application\Ventas;

use Sysell\Domain\Ventas\ItemVentaInput;
use Sysell\Domain\Ventas\PagoDeclarativoInput;

final class RegistrarVentaCommand
{
    /**
     * @param ItemVentaInput[] $items
     * @param PagoDeclarativoInput[] $pagos
     */
    public function __construct(
        public readonly int $localId,
        public readonly int $usuarioId,
        public readonly ?string $clientUuid,
        public readonly float $descuento,
        public readonly array $items,
        public readonly array $pagos,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
    }
}
