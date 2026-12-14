<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;

/**
 * Middleware RBAC (`RF-08`) para restringir operaciones según el rol autenticado.
 */
final class CheckRoleMiddleware
{
    public function __construct(
        private readonly StructuredJsonLogger $logger
    ) {
    }

    /**
     * @param string[] $allowedRoles
     */
    public function requireRoles(
        AuthenticatedActor $actor,
        array $allowedRoles,
        string $requestId = '',
        string $path = ''
    ): void {
        if (in_array($actor->rol, $allowedRoles, true)) {
            return;
        }

        $this->logger->log('WARNING', $requestId !== '' ? $requestId : 'rbac', 'RBAC_ACCESS_DENIED', [
            'usuario_id' => $actor->usuarioId,
            'rol' => $actor->rol,
            'allowed_roles' => $allowedRoles,
            'path' => $path,
        ]);

        throw new ForbiddenException('Acceso denegado: privilegios insuficientes para esta operación.');
    }

    public function requireAdmin(
        AuthenticatedActor $actor,
        string $requestId = '',
        string $path = ''
    ): void {
        $this->requireRoles($actor, [Usuario::ROL_ADMINISTRADOR], $requestId, $path);
    }
}
