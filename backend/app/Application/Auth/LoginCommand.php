<?php

declare(strict_types=1);

namespace Sysell\Application\Auth;

use InvalidArgumentException;

final class LoginCommand
{
    public const CLIENT_MODES = ['spa_cookie', 'pos_token'];

    public readonly string $username;

    public function __construct(
        string $username,
        public readonly string $password,
        public readonly string $clientMode,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
        if (!in_array($clientMode, self::CLIENT_MODES, true)) {
            throw new InvalidArgumentException(sprintf('Modo de cliente inválido: %s', $clientMode));
        }
        $this->username = trim($username);
    }
}
