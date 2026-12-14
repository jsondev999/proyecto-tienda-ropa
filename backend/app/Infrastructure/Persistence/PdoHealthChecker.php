<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Throwable;

final class PdoHealthChecker
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function check(): bool
    {
        try {
            $stmt = $this->pdo->query('SELECT 1');
            return $stmt !== false && $stmt->fetchColumn() !== false;
        } catch (Throwable) {
            return false;
        }
    }
}
