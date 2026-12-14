<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use InvalidArgumentException;

/**
 * Entidad de Dominio Local (tiendas físicas de Machi's alineadas a `locales` en schema.sql).
 */
final class Local
{
    public function __construct(
        private readonly int $id,
        private readonly string $nombre,
        private readonly string $direccion,
        private readonly ?string $telefono = null,
        private readonly ?float $latitud = null,
        private readonly ?float $longitud = null,
        private readonly bool $activo = true,
        private readonly string $createdAt = '2026-10-19T00:00:00Z'
    ) {
        if (trim($nombre) === '') {
            throw new InvalidArgumentException('El nombre del local es obligatorio.');
        }
        if (trim($direccion) === '') {
            throw new InvalidArgumentException('La dirección del local es obligatoria.');
        }
    }

    public function id(): int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function direccion(): string
    {
        return $this->direccion;
    }

    public function telefono(): ?string
    {
        return $this->telefono;
    }

    public function latitud(): ?float
    {
        return $this->latitud;
    }

    public function longitud(): ?float
    {
        return $this->longitud;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'telefono' => $this->telefono,
            'latitud' => $this->latitud,
            'longitud' => $this->longitud,
            'activo' => $this->activo,
            'created_at' => $this->createdAt,
        ];
    }
}
