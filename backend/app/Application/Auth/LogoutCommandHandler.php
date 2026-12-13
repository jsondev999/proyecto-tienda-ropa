<?php

declare(strict_types=1);

namespace Sysell\Application\Auth;

use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Auth\TokenIssuerInterface;

final class LogoutCommandHandler
{
    public function __construct(
        private readonly TokenIssuerInterface $tokens,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    public function handle(LogoutCommand $command): void
    {
        $this->tokens->revocar($command->token);
        $this->auditoria->registrar(
            $command->usuarioId,
            'LOGOUT',
            'usuarios',
            $command->usuarioId,
            null,
            $command->ipOrigen
        );
    }
}
