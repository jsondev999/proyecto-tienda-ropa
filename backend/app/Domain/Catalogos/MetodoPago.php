<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use InvalidArgumentException;

final class MetodoPago
{
    public const MAX_NOMBRE_LENGTH = 50;

    private string $nombre;

    public function __construct(
        private readonly int $id,
        string $nombre,
        private bool $activo = true,
        private readonly string $createdAt = '2026-10-19T00:00:00Z',
        private string $updatedAt = '2026-10-19T00:00:00Z'
    ) {
        $this->nombre = self::validarNombre($nombre);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function actualizar(string $nombre, bool $activo): void
    {
        $this->nombre = self::validarNombre($nombre);
        $this->activo = $activo;
        $this->updatedAt = gmdate('Y-m-d\TH:i:s\Z');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'activo' => $this->activo,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    private static function validarNombre(string $nombre): string
    {
        $clean = trim($nombre);
        if ($clean === '') {
            throw new InvalidArgumentException('El nombre del método de pago es obligatorio.');
        }
        if (mb_strlen($clean) > self::MAX_NOMBRE_LENGTH) {
            throw new InvalidArgumentException('El nombre del método de pago supera los 50 caracteres.');
        }
        return $clean;
    }
}
