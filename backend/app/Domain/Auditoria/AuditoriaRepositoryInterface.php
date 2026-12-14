<?php

declare(strict_types=1);

namespace Sysell\Domain\Auditoria;

interface AuditoriaRepositoryInterface
{
    /**
     * @param array<string, mixed>|null $detalle
     */
    public function registrar(
        int $usuarioId,
        string $accion,
        string $entidad,
        ?int $entidadId,
        ?array $detalle = null,
        ?string $ipOrigen = null
    ): void;
}
