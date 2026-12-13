<?php

declare(strict_types=1);

namespace Sysell\Application\Auth;

final class LoginCommand
{
    public function __construct(
        public readonly string $username,
        public readonly string $password,
        public readonly string $clientMode,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
    }
}
