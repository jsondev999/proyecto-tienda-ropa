<?php

declare(strict_types=1);

namespace Sysell\Application\Usuarios;

use InvalidArgumentException;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Auth\PasswordHasherInterface;
use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Auth\UsuarioDuplicadoException;
use Sysell\Domain\Auth\UsuarioNoEncontradoException;
use Sysell\Domain\Auth\UsuarioRepositoryInterface;

/**
 * Casos de uso administrativos de gestión de usuarios (TSK-02.2 / HU-02 / RF-10..14, RF-73).
 */
final class GestionUsuariosHandler
{
    public const MIN_PASSWORD_LENGTH = 8;

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly PasswordHasherInterface $hasher,
        private readonly TokenIssuerInterface $tokens,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function listar(
        int $page = 1,
        int $pageSize = 20,
        ?string $rol = null,
        ?bool $activo = null,
        ?int $localId = null
    ): array {
        $safePage = max(1, $page);
        $safeSize = max(1, min(100, $pageSize));

        if ($rol !== null && !in_array($rol, Usuario::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException(sprintf('Rol de filtro inválido: %s', $rol));
        }

        $todos = $this->usuarios->listar($rol, $activo, $localId);
        $total = count($todos);
        $totalPages = (int) ceil($total / $safeSize);
        $slice = array_slice($todos, ($safePage - 1) * $safeSize, $safeSize);

        return [
            'items' => array_map(static fn (Usuario $u): array => $u->toPublicArray(), $slice),
            'meta' => [
                'page' => $safePage,
                'pageSize' => $safeSize,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function crear(
        string $nombreCompleto,
        string $documentoIdentidad,
        string $username,
        string $password,
        string $rol,
        ?int $localId,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        $nombreClean = trim($nombreCompleto);
        $docClean = trim($documentoIdentidad);
        $userClean = trim($username);

        if ($nombreClean === '' || mb_strlen($nombreClean) > 150) {
            throw new InvalidArgumentException('El nombre completo es obligatorio (máx. 150 caracteres).');
        }
        if ($docClean === '' || mb_strlen($docClean) > 20) {
            throw new InvalidArgumentException('El documento de identidad es obligatorio (máx. 20 caracteres).');
        }
        if ($userClean === '' || mb_strlen($userClean) > 50) {
            throw new InvalidArgumentException('El username es obligatorio (máx. 50 caracteres).');
        }
        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
        }
        if (!in_array($rol, Usuario::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException(sprintf('Rol inválido: %s', $rol));
        }

        if ($this->usuarios->buscarPorUsername($userClean) !== null) {
            throw new UsuarioDuplicadoException(sprintf('El username "%s" ya está registrado.', $userClean));
        }
        if ($this->usuarios->buscarPorDocumento($docClean) !== null) {
            throw new UsuarioDuplicadoException(sprintf('El documento "%s" ya está registrado.', $docClean));
        }

        $creado = $this->usuarios->crear(new Usuario(
            0,
            $localId,
            $nombreClean,
            $docClean,
            $userClean,
            $this->hasher->hash($password),
            $rol,
            0,
            false,
            true
        ));

        $this->auditoria->registrar(
            $actorId,
            'USUARIO_CREADO',
            'usuarios',
            $creado->id(),
            ['username' => $creado->username(), 'rol' => $creado->rol(), 'local_id' => $creado->localId()],
            $ipOrigen
        );

        return $creado->toPublicArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function actualizar(
        int $id,
        string $nombreCompleto,
        ?int $localId,
        string $rol,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        $usuario = $this->requireUsuario($id);
        $nombreClean = trim($nombreCompleto);
        if ($nombreClean === '' || mb_strlen($nombreClean) > 150) {
            throw new InvalidArgumentException('El nombre completo es obligatorio (máx. 150 caracteres).');
        }

        $usuario->actualizarPerfil($nombreClean, $localId, $rol);
        $this->usuarios->actualizar($usuario);

        $this->auditoria->registrar(
            $actorId,
            'USUARIO_ACTUALIZADO',
            'usuarios',
            $usuario->id(),
            ['rol' => $usuario->rol(), 'local_id' => $usuario->localId()],
            $ipOrigen
        );

        return $usuario->toPublicArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function desactivar(
        int $id,
        ?string $motivo,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        $usuario = $this->requireUsuario($id);
        $usuario->desactivar();
        $this->usuarios->actualizar($usuario);
        $this->tokens->revocarPorUsuario($usuario->id());

        $this->auditoria->registrar(
            $actorId,
            'USUARIO_DESACTIVADO',
            'usuarios',
            $usuario->id(),
            ['motivo' => $motivo !== null ? trim($motivo) : null],
            $ipOrigen
        );

        return $usuario->toPublicArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function desbloquear(
        int $id,
        ?string $motivo,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        $usuario = $this->requireUsuario($id);
        $usuario->desbloquear();
        $this->usuarios->actualizar($usuario);

        $this->auditoria->registrar(
            $actorId,
            'USUARIO_DESBLOQUEADO',
            'usuarios',
            $usuario->id(),
            ['motivo' => $motivo !== null ? trim($motivo) : null],
            $ipOrigen
        );

        return $usuario->toPublicArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function resetearPassword(
        int $id,
        string $newPassword,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        if (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException('La nueva contraseña debe tener al menos 8 caracteres.');
        }

        $usuario = $this->requireUsuario($id);
        $usuario->actualizarPasswordHash($this->hasher->hash($newPassword));
        $this->usuarios->actualizar($usuario);
        $this->tokens->revocarPorUsuario($usuario->id());

        $this->auditoria->registrar(
            $actorId,
            'USUARIO_PASSWORD_RESET',
            'usuarios',
            $usuario->id(),
            ['tokens_revocados' => true],
            $ipOrigen
        );

        return $usuario->toPublicArray();
    }

    private function requireUsuario(int $id): Usuario
    {
        $usuario = $this->usuarios->buscarPorId($id);
        if ($usuario === null) {
            throw new UsuarioNoEncontradoException(sprintf('Usuario #%d no encontrado.', $id));
        }
        return $usuario;
    }
}
