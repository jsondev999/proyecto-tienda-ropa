<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use RuntimeException;

final class CatalogoEnUsoException extends RuntimeException
{
    public function __construct(string $mensaje = 'No se puede eliminar el registro porque está en uso por otras entidades.')
    {
        parent::__construct($mensaje, 409);
    }
}
