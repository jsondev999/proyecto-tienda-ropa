<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

interface UsuarioRepositoryInterface
{
    public function buscarPorId(int $id): ?Usuario;

    public function buscarPorUsername(string $username): ?Usuario;

    public function buscarPorDocumento(string $documentoIdentidad): ?Usuario;

    /**
     * @return Usuario[]
     */
    public function listar(?string $rol = null, ?bool $activo = null, ?int $localId = null): array;

    public function crear(Usuario $usuario): Usuario;

    public function actualizar(Usuario $usuario): void;

    public function guardarEstadoAutenticacion(Usuario $usuario): void;
}
