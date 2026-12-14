<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use Sysell\Infrastructure\Observability\StructuredJsonLogger;

/**
 * Guardia anti-IDOR/BOLA (`RF-08`): aísla al Vendedor estrictamente a su `local_id` asignado,
 * mientras permite al Administrador operar multi-local (L1 y L2).
 */
final class LocalIsolationGuard
{
    public function __construct(
        private readonly StructuredJsonLogger $logger
    ) {
    }

    public function assertCanAccessLocal(
        AuthenticatedActor $actor,
        int $targetLocalId,
        string $requestId = '',
        string $path = ''
    ): void {
        if ($actor->esAdministrador() || $actor->perteneceALocal($targetLocalId)) {
            return;
        }

        $this->logger->log('WARNING', $requestId !== '' ? $requestId : 'local-guard', 'LOCAL_ISOLATION_DENIED', [
            'usuario_id' => $actor->usuarioId,
            'rol' => $actor->rol,
            'actor_local_id' => $actor->localId,
            'target_local_id' => $targetLocalId,
            'path' => $path,
        ]);

        throw new ForbiddenException('Acceso denegado: no puede operar fuera de su local asignado.');
    }

    public function resolveEffectiveLocalId(
        AuthenticatedActor $actor,
        ?int $requestedLocalId,
        string $requestId = '',
        string $path = ''
    ): int {
        if ($requestedLocalId === null) {
            return $actor->localId;
        }

        $this->assertCanAccessLocal($actor, $requestedLocalId, $requestId, $path);
        return $requestedLocalId;
    }
}
