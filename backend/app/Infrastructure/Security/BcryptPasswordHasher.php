<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Security;

use Sysell\Domain\Auth\PasswordHasherInterface;

final class BcryptPasswordHasher implements PasswordHasherInterface
{
    public const BCRYPT_COST = 12;

    public function verify(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);
    }
}
