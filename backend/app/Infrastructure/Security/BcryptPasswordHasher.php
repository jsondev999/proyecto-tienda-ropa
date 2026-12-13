<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Security;

use Sysell\Domain\Auth\PasswordHasherInterface;

final class BcryptPasswordHasher implements PasswordHasherInterface
{
    public function verify(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
