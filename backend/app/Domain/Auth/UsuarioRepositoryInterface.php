<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

interface UsuarioRepositoryInterface
{
    public function buscarPorUsername(string $username): ?Usuario;

    public function guardarEstadoAutenticacion(Usuario $usuario): void;
}
