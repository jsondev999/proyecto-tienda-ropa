<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use Sysell\Domain\Auth\Usuario;

/**
 * Actor autenticado extraído de token Bearer o cookie HttpOnly Sanctum.
 */
final class AuthenticatedActor
{
    public function __construct(
        public readonly int $usuarioId,
        public readonly string $username,
        public readonly string $rol,
        public readonly int $localId,
        public readonly string $authSource,
        public readonly string $token
    ) {
    }

    public function esAdministrador(): bool
    {
        return $this->rol === Usuario::ROL_ADMINISTRADOR;
    }

    public function esVendedor(): bool
    {
        return $this->rol === Usuario::ROL_VENDEDOR;
    }

    public function perteneceALocal(int $targetLocalId): bool
    {
        return $this->localId === $targetLocalId;
    }
}
