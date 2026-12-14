<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

use InvalidArgumentException;

final class Usuario
{
    public const MAX_INTENTOS_FALLIDOS = 3;
    public const ROL_ADMINISTRADOR = 'ADMINISTRADOR';
    public const ROL_VENDEDOR = 'VENDEDOR';
    public const ROLES_PERMITIDOS = [
        self::ROL_ADMINISTRADOR,
        self::ROL_VENDEDOR,
    ];

    public function __construct(
        private readonly int $id,
        private ?int $localId,
        private string $nombreCompleto,
        private readonly string $documentoIdentidad,
        private readonly string $username,
        private string $passwordHash,
        private string $rol,
        private int $intentosFallidos,
        private bool $bloqueado,
        private bool $activo,
        private ?string $ultimoAcceso = null,
        private readonly string $createdAt = '2026-10-19T00:00:00Z'
    ) {
        if (trim($nombreCompleto) === '') {
            throw new InvalidArgumentException('El nombre completo es obligatorio.');
        }
        if (trim($documentoIdentidad) === '') {
            throw new InvalidArgumentException('El documento de identidad es obligatorio.');
        }
        if (trim($username) === '') {
            throw new InvalidArgumentException('El nombre de usuario es obligatorio.');
        }
        if (trim($passwordHash) === '') {
            throw new InvalidArgumentException('El hash de contraseña es obligatorio.');
        }
        if (!in_array($rol, self::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException(sprintf('Rol de usuario inválido: %s', $rol));
        }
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
     * Desbloquea la cuenta y reinicia el contador de intentos fallidos (RF-14).
     */
    public function desbloquear(): void
    {
        $this->intentosFallidos = 0;
        $this->bloqueado = false;
    }

    /**
     * Desactiva la cuenta sin eliminar el registro histórico (RF-12).
     */
    public function desactivar(): void
    {
        $this->activo = false;
    }

    public function activar(): void
    {
        $this->activo = true;
    }

    /**
     * Actualiza el hash de contraseña tras restablecimiento administrativo (RF-73).
     */
    public function actualizarPasswordHash(string $nuevoHash): void
    {
        if (trim($nuevoHash) === '') {
            throw new InvalidArgumentException('El nuevo hash de contraseña no puede estar vacío.');
        }
        $this->passwordHash = $nuevoHash;
    }

    /**
     * Actualiza datos editables del usuario (RF-11).
     */
    public function actualizarPerfil(string $nombreCompleto, ?int $localId, string $rol): void
    {
        if (trim($nombreCompleto) === '') {
            throw new InvalidArgumentException('El nombre completo es obligatorio.');
        }
        if (!in_array($rol, self::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException(sprintf('Rol de usuario inválido: %s', $rol));
        }
        $this->nombreCompleto = $nombreCompleto;
        $this->localId = $localId;
        $this->rol = $rol;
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
