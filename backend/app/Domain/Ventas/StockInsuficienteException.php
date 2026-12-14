<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

use RuntimeException;

final class StockInsuficienteException extends RuntimeException
{
    public function __construct(string $message = 'Stock insuficiente en el local asignado.')
    {
        parent::__construct($message, 409);
    }
}
