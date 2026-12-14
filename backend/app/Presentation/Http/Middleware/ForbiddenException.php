<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use RuntimeException;

/**
 * Excepción lanzada ante violación de RBAC o aislamiento de sede local_id (HTTP 403).
 */
final class ForbiddenException extends RuntimeException
{
}
