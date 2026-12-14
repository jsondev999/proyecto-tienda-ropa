<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use RuntimeException;

final class CatalogoNoEncontradoException extends RuntimeException
{
    public function __construct(string $mensaje = 'Elemento de catálogo no encontrado.')
    {
        parent::__construct($mensaje, 404);
    }
}
