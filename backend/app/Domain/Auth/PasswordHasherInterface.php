<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

interface PasswordHasherInterface
{
    public function verify(string $plainPassword, string $hash): bool;
}
