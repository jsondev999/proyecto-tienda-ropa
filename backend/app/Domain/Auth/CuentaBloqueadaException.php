<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use RuntimeException;

final class CuentaBloqueadaException extends RuntimeException
{
    public function __construct(string $message = 'Cuenta bloqueada o inactiva. Contacte al Administrador.')
    {
        parent::__construct($message, 403);
    }
}
