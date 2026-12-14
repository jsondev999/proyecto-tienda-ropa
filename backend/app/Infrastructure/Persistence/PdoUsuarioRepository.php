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
        if ($row === false) {
            return null;
        }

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
}
