<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

use RuntimeException;

final class ProductoConVentasHistoricasException extends RuntimeException
{
    public function __construct(string $mensaje = 'La prenda posee ventas históricas; solo procede desactivación lógica (RF-17).')
    {
        parent::__construct($mensaje, 409);
    }
}
