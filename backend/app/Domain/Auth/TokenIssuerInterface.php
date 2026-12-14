<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

interface TokenIssuerInterface
{
    public function emitir(Usuario $usuario, string $clientMode): string;

    public function verificar(string $token): ?array;

    public function revocar(string $token): void;

    public function revocarPorUsuario(int $usuarioId): void;
}
