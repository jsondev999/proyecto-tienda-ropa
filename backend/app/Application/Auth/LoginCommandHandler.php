<?php

declare(strict_types=1);

namespace Sysell\Application\Auth;

use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Auth\CredencialesInvalidasException;
use Sysell\Domain\Auth\CuentaBloqueadaException;
use Sysell\Domain\Auth\PasswordHasherInterface;
use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Domain\Auth\UsuarioRepositoryInterface;

final class LoginCommandHandler
{
    public const TOKEN_TTL_SECONDS = 28800;

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly PasswordHasherInterface $hasher,
        private readonly TokenIssuerInterface $tokens,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(LoginCommand $command): array
    {
        $usuario = $this->usuarios->buscarPorUsername($command->username);
        if ($usuario === null) {
            throw new CredencialesInvalidasException('Credenciales inválidas.');
        }

        if (!$usuario->estaActivo() || $usuario->estaBloqueado()) {
            $this->auditoria->registrar(
                $usuario->id(),
                'LOGIN_BLOQUEADO',
                'usuarios',
                $usuario->id(),
                ['motivo' => $usuario->estaActivo() ? 'cuenta_bloqueada' : 'cuenta_inactiva'],
                $command->ipOrigen
            );
            throw new CuentaBloqueadaException('Cuenta bloqueada o inactiva. Contacte al Administrador.');
        }

        if (!$this->hasher->verify($command->password, $usuario->passwordHash())) {
            $bloqueado = $usuario->registrarFalloAutenticacion();
            $this->usuarios->guardarEstadoAutenticacion($usuario);
            $this->auditoria->registrar(
                $usuario->id(),
                $bloqueado ? 'BLOQUEO_TERCER_FALLO' : 'LOGIN_FALLIDO',
                'usuarios',
                $usuario->id(),
                ['intentos_fallidos' => $usuario->intentosFallidos()],
                $command->ipOrigen
            );

            if ($bloqueado) {
                throw new CuentaBloqueadaException('Cuenta bloqueada tras 3 intentos fallidos consecutivos.');
            }
            throw new CredencialesInvalidasException('Credenciales inválidas.');
        }

        $ahora = gmdate('Y-m-d\TH:i:s\Z');
        $usuario->registrarAccesoExitoso($ahora);
        $this->usuarios->guardarEstadoAutenticacion($usuario);

        $token = $this->tokens->emitir($usuario, $command->clientMode);
        $this->auditoria->registrar(
            $usuario->id(),
            'LOGIN_EXITOSO',
            'usuarios',
            $usuario->id(),
            ['client_mode' => $command->clientMode],
            $command->ipOrigen
        );

        return [
            'token' => $command->clientMode === 'pos_token' ? $token : null,
            'cookie_token' => $command->clientMode === 'spa_cookie' ? $token : null,
            'expires_in_seconds' => self::TOKEN_TTL_SECONDS,
            'client_mode' => $command->clientMode,
            'usuario' => $usuario->toPublicArray(),
        ];
    }
}
