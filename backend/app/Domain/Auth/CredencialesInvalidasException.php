<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use RuntimeException;

final class CredencialesInvalidasException extends RuntimeException
{
    public function __construct(string $message = 'Credenciales inválidas.')
    {
        parent::__construct($message, 401);
    }
}
