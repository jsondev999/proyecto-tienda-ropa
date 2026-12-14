<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Auth\UsuarioRepositoryInterface;

final class InMemoryUsuarioRepository implements UsuarioRepositoryInterface
{
    /** @var array<string, Usuario> */
    private array $usuarios;

    /**
     * @param array<string, Usuario>|null $usuarios
     */
    public function __construct(?array $usuarios = null)
    {
        $this->usuarios = $usuarios ?? InMemorySeedData::usuarios();
    }

    public function buscarPorId(int $id): ?Usuario
    {
        foreach ($this->usuarios as $usuario) {
            if ($usuario->id() === $id) {
                return $usuario;
            }
        }
        return null;
    }

    public function buscarPorUsername(string $username): ?Usuario
    {
        return $this->usuarios[$username] ?? null;
    }

    public function buscarPorDocumento(string $documentoIdentidad): ?Usuario
    {
        foreach ($this->usuarios as $usuario) {
            if ($usuario->documentoIdentidad() === $documentoIdentidad) {
                return $usuario;
            }
        }
        return null;
    }

    public function listar(?string $rol = null, ?bool $activo = null, ?int $localId = null): array
    {
        return array_values(array_filter(
            $this->usuarios,
            static function (Usuario $u) use ($rol, $activo, $localId): bool {
                if ($rol !== null && $u->rol() !== $rol) {
                    return false;
                }
                if ($activo !== null && $u->estaActivo() !== $activo) {
                    return false;
                }
                if ($localId !== null && $u->localId() !== $localId) {
                    return false;
                }
                return true;
            }
        ));
    }

    public function crear(Usuario $usuario): Usuario
    {
        if ($usuario->id() === 0) {
            $maxId = 0;
            foreach ($this->usuarios as $existing) {
                if ($existing->id() > $maxId) {
                    $maxId = $existing->id();
                }
            }
            $usuario = new Usuario(
                $maxId + 1,
                $usuario->localId(),
                $usuario->nombreCompleto(),
                $usuario->documentoIdentidad(),
                $usuario->username(),
                $usuario->passwordHash(),
                $usuario->rol(),
                $usuario->intentosFallidos(),
                $usuario->estaBloqueado(),
                $usuario->estaActivo()
            );
        }
        $this->usuarios[$usuario->username()] = $usuario;
        return $usuario;
    }

    public function actualizar(Usuario $usuario): void
    {
        $this->usuarios[$usuario->username()] = $usuario;
    }

    public function guardarEstadoAutenticacion(Usuario $usuario): void
    {
        $this->usuarios[$usuario->username()] = $usuario;
    }
}
