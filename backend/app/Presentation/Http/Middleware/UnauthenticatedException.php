<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use RuntimeException;

/**
 * Excepción lanzada cuando la petición HTTP carece de token Sanctum válido (HTTP 401).
 */
final class UnauthenticatedException extends RuntimeException
{
}
