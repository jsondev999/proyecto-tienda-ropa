<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use RuntimeException;

final class CatalogoDuplicadoException extends RuntimeException
{
    public function __construct(string $mensaje = 'Ya existe un registro con ese nombre en el catálogo.')
    {
        parent::__construct($mensaje, 409);
    }
}
