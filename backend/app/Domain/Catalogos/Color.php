<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

use InvalidArgumentException;

final class Color
{
    public const MAX_NOMBRE_LENGTH = 50;

    private string $nombre;
    private ?string $codigoHex;

    public function __construct(
        private readonly int $id,
        string $nombre,
        ?string $codigoHex = null,
        private bool $activo = true,
        private readonly string $createdAt = '2026-10-19T00:00:00Z',
        private string $updatedAt = '2026-10-19T00:00:00Z'
    ) {
        $this->nombre = self::validarNombre($nombre);
        $this->codigoHex = self::validarHex($codigoHex);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function codigoHex(): ?string
    {
        return $this->codigoHex;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function actualizar(string $nombre, ?string $codigoHex, bool $activo): void
    {
        $this->nombre = self::validarNombre($nombre);
        $this->codigoHex = self::validarHex($codigoHex);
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
            'codigo_hex' => $this->codigoHex,
            'activo' => $this->activo,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    private static function validarNombre(string $nombre): string
    {
        $clean = trim($nombre);
        if ($clean === '') {
            throw new InvalidArgumentException('El nombre del color es obligatorio.');
        }
        if (mb_strlen($clean) > self::MAX_NOMBRE_LENGTH) {
            throw new InvalidArgumentException('El nombre del color supera los 50 caracteres.');
        }
        return $clean;
    }

    private static function validarHex(?string $codigoHex): ?string
    {
        if ($codigoHex === null) {
            return null;
        }
        $clean = strtoupper(trim($codigoHex));
        if ($clean === '') {
            return null;
        }
        if (preg_match('/^#[0-9A-F]{6}$/', $clean) !== 1) {
            throw new InvalidArgumentException('El código HEX debe tener formato #RRGGBB.');
        }
        return $clean;
    }
}
