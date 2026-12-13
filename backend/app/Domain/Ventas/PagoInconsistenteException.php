<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

use RuntimeException;

final class PagoInconsistenteException extends RuntimeException
{
    public function __construct(string $message = 'Los pagos declarativos no cuadran con el total de la venta.')
    {
        parent::__construct($message, 422);
    }
}
