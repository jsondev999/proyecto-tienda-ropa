<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;

final class PdoAuditoriaRepository implements AuditoriaRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function registrar(
        int $usuarioId,
        string $accion,
        string $entidad,
        ?int $entidadId,
        ?array $detalle = null,
        ?string $ipOrigen = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO auditoria (usuario_id, accion, entidad, entidad_id, detalle_json, ip_origen)
             VALUES (:usuario_id, :accion, :entidad, :entidad_id, :detalle_json, :ip_origen)'
        );
        $stmt->execute([
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'detalle_json' => $detalle !== null ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : null,
            'ip_origen' => $ipOrigen,
        ]);
    }
}
