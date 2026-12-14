<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;

final class InMemoryAuditoriaRepository implements AuditoriaRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $eventos = [];

    public function registrar(
        int $usuarioId,
        string $accion,
        string $entidad,
        ?int $entidadId,
        ?array $detalle = null,
        ?string $ipOrigen = null
    ): void {
        $this->eventos[] = [
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'detalle' => $detalle,
            'ip_origen' => $ipOrigen,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
    }
}
