<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use InvalidArgumentException;

final class Categoria
{
    public const MAX_NOMBRE_LENGTH = 80;
    public const MAX_DESCRIPCION_LENGTH = 255;

    private string $nombre;
    private ?string $descripcion;

    public function __construct(
        private readonly int $id,
        string $nombre,
        ?string $descripcion = null,
        private bool $activo = true,
        private readonly string $createdAt = '2026-10-19T00:00:00Z',
        private string $updatedAt = '2026-10-19T00:00:00Z'
    ) {
        $this->nombre = self::validarNombre($nombre);
        $this->descripcion = self::validarDescripcion($descripcion);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function descripcion(): ?string
    {
        return $this->descripcion;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function actualizar(string $nombre, ?string $descripcion, bool $activo): void
    {
        $this->nombre = self::validarNombre($nombre);
        $this->descripcion = self::validarDescripcion($descripcion);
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
            'descripcion' => $this->descripcion,
            'activo' => $this->activo,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    private static function validarNombre(string $nombre): string
    {
        $clean = trim($nombre);
        if ($clean === '') {
            throw new InvalidArgumentException('El nombre de la categoría es obligatorio.');
        }
        if (mb_strlen($clean) > self::MAX_NOMBRE_LENGTH) {
            throw new InvalidArgumentException('El nombre de la categoría supera los 80 caracteres.');
        }
        return $clean;
    }

    private static function validarDescripcion(?string $descripcion): ?string
    {
        if ($descripcion === null) {
            return null;
        }
        $clean = trim($descripcion);
        if ($clean === '') {
            return null;
        }
        if (mb_strlen($clean) > self::MAX_DESCRIPCION_LENGTH) {
            throw new InvalidArgumentException('La descripción supera los 255 caracteres.');
        }
        return $clean;
    }
}
