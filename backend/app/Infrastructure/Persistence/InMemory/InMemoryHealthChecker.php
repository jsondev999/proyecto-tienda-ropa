<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

final class InMemoryHealthChecker
{
    public function check(): bool
    {
        return true;
    }
}
