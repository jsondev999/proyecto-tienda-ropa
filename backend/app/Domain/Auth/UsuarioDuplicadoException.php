<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use RuntimeException;

final class UsuarioDuplicadoException extends RuntimeException
{
    public function __construct(string $mensaje = 'El username o documento de identidad ya está registrado.')
    {
        parent::__construct($mensaje, 422);
    }
}
