<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

use RuntimeException;

final class ProductoDuplicadoException extends RuntimeException
{
    public function __construct(string $mensaje = 'Ya existe una prenda o variante con el mismo código de modelo, SKU o código de barras.')
    {
        parent::__construct($mensaje, 409);
    }
}
