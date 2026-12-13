<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

final class Usuario
{
    public const MAX_INTENTOS_FALLIDOS = 3;

    public function __construct(
        private readonly int $id,
        private readonly ?int $localId,
        private readonly string $nombreCompleto,
        private readonly string $documentoIdentidad,
        private readonly string $username,
        private readonly string $passwordHash,
        private readonly string $rol,
        private int $intentosFallidos,
        private bool $bloqueado,
        private readonly bool $activo,
        private ?string $ultimoAcceso = null,
        private readonly string $createdAt = '2026-10-19T00:00:00Z'
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function localId(): ?int
    {
        return $this->localId;
    }

    public function nombreCompleto(): string
    {
        return $this->nombreCompleto;
    }

    public function documentoIdentidad(): string
    {
        return $this->documentoIdentidad;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function rol(): string
    {
        return $this->rol;
    }

    public function intentosFallidos(): int
    {
        return $this->intentosFallidos;
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    /**
     * Registra un fallo consecutivo y bloquea exactamente al 3er intento (RF-06).
     */
    public function registrarFalloAutenticacion(): bool
    {
        $this->intentosFallidos++;
        if ($this->intentosFallidos >= self::MAX_INTENTOS_FALLIDOS) {
            $this->bloqueado = true;
        }
        return $this->bloqueado;
    }

    public function registrarAccesoExitoso(string $timestampIso): void
    {
        $this->intentosFallidos = 0;
        $this->ultimoAcceso = $timestampIso;
    }

    /**
     * Proyección pública sin password_hash.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'local_id' => $this->localId,
            'nombre_completo' => $this->nombreCompleto,
            'documento_identidad' => $this->documentoIdentidad,
            'username' => $this->username,
            'rol' => $this->rol,
            'bloqueado' => $this->bloqueado,
            'activo' => $this->activo,
            'ultimo_acceso' => $this->ultimoAcceso,
            'created_at' => $this->createdAt,
        ];
    }
}
