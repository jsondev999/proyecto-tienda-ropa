<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Sysell\Domain\Auth\Local;
use Sysell\Domain\Auth\LocalRepositoryInterface;

final class PdoLocalRepository implements LocalRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function buscarPorId(int $id): ?Local
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, direccion, telefono, latitud, longitud, activo, created_at
             FROM locales
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function listarActivos(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, nombre, direccion, telefono, latitud, longitud, activo, created_at
             FROM locales
             WHERE activo = 1
             ORDER BY id ASC'
        );
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): Local => $this->hydrate($row), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Local
    {
        return new Local(
            (int) $row['id'],
            (string) $row['nombre'],
            (string) $row['direccion'],
            $row['telefono'] !== null ? (string) $row['telefono'] : null,
            $row['latitud'] !== null ? (float) $row['latitud'] : null,
            $row['longitud'] !== null ? (float) $row['longitud'] : null,
            (bool) $row['activo'],
            (string) $row['created_at']
        );
    }
}
