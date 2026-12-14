<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use RuntimeException;

final class UsuarioNoEncontradoException extends RuntimeException
{
    public function __construct(string $mensaje = 'Usuario no encontrado.')
    {
        parent::__construct($mensaje, 404);
    }
}
