<?php

declare(strict_types=1);

namespace Sysell\Application\Auth;

final class LogoutCommand
{
    public function __construct(
        public readonly string $token,
        public readonly int $usuarioId,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
    }
}
