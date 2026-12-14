<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Auth\UsuarioRepositoryInterface;

final class PdoUsuarioRepository implements UsuarioRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, local_id, nombre_completo, documento_identidad, username, password_hash,
                    rol, intentos_fallidos, bloqueado, activo, ultimo_acceso, created_at
             FROM usuarios
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorUsername(string $username): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, local_id, nombre_completo, documento_identidad, username, password_hash,
                    rol, intentos_fallidos, bloqueado, activo, ultimo_acceso, created_at
             FROM usuarios
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorDocumento(string $documentoIdentidad): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, local_id, nombre_completo, documento_identidad, username, password_hash,
                    rol, intentos_fallidos, bloqueado, activo, ultimo_acceso, created_at
             FROM usuarios
             WHERE documento_identidad = :doc
             LIMIT 1'
        );
        $stmt->execute(['doc' => $documentoIdentidad]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function listar(?string $rol = null, ?bool $activo = null, ?int $localId = null): array
    {
        $clauses = [];
        $params = [];

        if ($rol !== null) {
            $clauses[] = 'rol = :rol';
            $params['rol'] = $rol;
        }
        if ($activo !== null) {
            $clauses[] = 'activo = :activo';
            $params['activo'] = $activo ? 1 : 0;
        }
        if ($localId !== null) {
            $clauses[] = 'local_id = :local_id';
            $params['local_id'] = $localId;
        }

        $sql = 'SELECT id, local_id, nombre_completo, documento_identidad, username, password_hash,
                       rol, intentos_fallidos, bloqueado, activo, ultimo_acceso, created_at
                FROM usuarios';
        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn (array $row): Usuario => $this->hydrate($row), $rows);
    }

    public function crear(Usuario $usuario): Usuario
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (
                local_id, nombre_completo, documento_identidad, username,
                password_hash, rol, intentos_fallidos, bloqueado, activo
             ) VALUES (
                :local_id, :nombre_completo, :documento_identidad, :username,
                :password_hash, :rol, :intentos_fallidos, :bloqueado, :activo
             )'
        );
        $stmt->execute([
            'local_id' => $usuario->localId(),
            'nombre_completo' => $usuario->nombreCompleto(),
            'documento_identidad' => $usuario->documentoIdentidad(),
            'username' => $usuario->username(),
            'password_hash' => $usuario->passwordHash(),
            'rol' => $usuario->rol(),
            'intentos_fallidos' => $usuario->intentosFallidos(),
            'bloqueado' => $usuario->estaBloqueado() ? 1 : 0,
            'activo' => $usuario->estaActivo() ? 1 : 0,
        ]);

        $newId = (int) $this->pdo->lastInsertId();
        $created = $this->buscarPorId($newId);
        return $created ?? $usuario;
    }

    public function actualizar(Usuario $usuario): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET local_id = :local_id,
                 nombre_completo = :nombre_completo,
                 password_hash = :password_hash,
                 rol = :rol,
                 intentos_fallidos = :intentos_fallidos,
                 bloqueado = :bloqueado,
                 activo = :activo
             WHERE id = :id'
        );
        $stmt->execute([
            'local_id' => $usuario->localId(),
            'nombre_completo' => $usuario->nombreCompleto(),
            'password_hash' => $usuario->passwordHash(),
            'rol' => $usuario->rol(),
            'intentos_fallidos' => $usuario->intentosFallidos(),
            'bloqueado' => $usuario->estaBloqueado() ? 1 : 0,
            'activo' => $usuario->estaActivo() ? 1 : 0,
            'id' => $usuario->id(),
        ]);
    }

    public function guardarEstadoAutenticacion(Usuario $usuario): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET intentos_fallidos = :intentos,
                 bloqueado = :bloqueado,
                 ultimo_acceso = COALESCE(:ultimo_acceso, ultimo_acceso)
             WHERE id = :id'
        );
        $pub = $usuario->toPublicArray();
        $stmt->execute([
            'intentos' => $usuario->intentosFallidos(),
            'bloqueado' => $usuario->estaBloqueado() ? 1 : 0,
            'ultimo_acceso' => $pub['ultimo_acceso'] !== null ? substr((string) $pub['ultimo_acceso'], 0, 19) : null,
            'id' => $usuario->id(),
        ]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Usuario
    {
        return new Usuario(
            (int) $row['id'],
            $row['local_id'] !== null ? (int) $row['local_id'] : null,
            (string) $row['nombre_completo'],
            (string) $row['documento_identidad'],
            (string) $row['username'],
            (string) $row['password_hash'],
            (string) $row['rol'],
            (int) $row['intentos_fallidos'],
            (bool) $row['bloqueado'],
            (bool) $row['activo'],
            $row['ultimo_acceso'] !== null ? (string) $row['ultimo_acceso'] : null,
            (string) $row['created_at']
        );
    }
}
