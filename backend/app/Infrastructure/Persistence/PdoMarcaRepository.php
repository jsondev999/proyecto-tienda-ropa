<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\MarcaRepositoryInterface;

final class PdoMarcaRepository implements MarcaRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT id, nombre, activo, created_at, updated_at FROM marcas';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY nombre ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): Marca => $this->hydrate($row), $rows);
    }

    public function buscarPorId(int $id): ?Marca
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM marcas
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorNombre(string $nombre): ?Marca
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM marcas
             WHERE nombre = :nombre
             LIMIT 1'
        );
        $stmt->execute(['nombre' => trim($nombre)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function crear(Marca $marca): Marca
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO marcas (nombre, activo) VALUES (:nombre, :activo)'
            );
            $stmt->execute([
                'nombre' => $marca->nombre(),
                'activo' => $marca->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una marca', $marca->nombre());
        }

        $id = (int) $this->pdo->lastInsertId();
        return $this->buscarPorId($id) ?? new Marca($id, $marca->nombre(), $marca->estaActivo());
    }

    public function actualizar(Marca $marca): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE marcas SET nombre = :nombre, activo = :activo WHERE id = :id'
            );
            $stmt->execute([
                'id' => $marca->id(),
                'nombre' => $marca->nombre(),
                'activo' => $marca->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una marca', $marca->nombre());
        }
    }

    public function eliminar(int $id): void
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM marcas WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapDeleteException($e, 'la marca', $id);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Marca
    {
        return new Marca(
            (int) $row['id'],
            (string) $row['nombre'],
            (bool) $row['activo'],
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
