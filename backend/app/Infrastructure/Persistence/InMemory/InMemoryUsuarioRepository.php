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

    public function buscarPorUsername(string $username): ?Usuario
    {
        return $this->usuarios[$username] ?? null;
    }

    public function guardarEstadoAutenticacion(Usuario $usuario): void
    {
        $this->usuarios[$usuario->username()] = $usuario;
    }
}
