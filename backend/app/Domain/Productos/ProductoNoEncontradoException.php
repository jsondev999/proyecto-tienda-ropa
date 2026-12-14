<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

use RuntimeException;

final class ProductoNoEncontradoException extends RuntimeException
{
    public function __construct(string $mensaje = 'Prenda no encontrada.')
    {
        parent::__construct($mensaje, 404);
    }
}
