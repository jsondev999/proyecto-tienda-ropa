<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\CategoriaRepositoryInterface;

final class PdoCategoriaRepository implements CategoriaRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT id, nombre, descripcion, activo, created_at, updated_at FROM categorias';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY nombre ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): Categoria => $this->hydrate($row), $rows);
    }

    public function buscarPorId(int $id): ?Categoria
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, descripcion, activo, created_at, updated_at
             FROM categorias
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorNombre(string $nombre): ?Categoria
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, descripcion, activo, created_at, updated_at
             FROM categorias
             WHERE nombre = :nombre
             LIMIT 1'
        );
        $stmt->execute(['nombre' => trim($nombre)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function crear(Categoria $categoria): Categoria
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO categorias (nombre, descripcion, activo)
                 VALUES (:nombre, :descripcion, :activo)'
            );
            $stmt->execute([
                'nombre' => $categoria->nombre(),
                'descripcion' => $categoria->descripcion(),
                'activo' => $categoria->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una categoría', $categoria->nombre());
        }

        $id = (int) $this->pdo->lastInsertId();
        return $this->buscarPorId($id) ?? new Categoria(
            $id,
            $categoria->nombre(),
            $categoria->descripcion(),
            $categoria->estaActivo()
        );
    }

    public function actualizar(Categoria $categoria): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE categorias
                 SET nombre = :nombre, descripcion = :descripcion, activo = :activo
                 WHERE id = :id'
            );
            $stmt->execute([
                'id' => $categoria->id(),
                'nombre' => $categoria->nombre(),
                'descripcion' => $categoria->descripcion(),
                'activo' => $categoria->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una categoría', $categoria->nombre());
        }
    }

    public function eliminar(int $id): void
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM categorias WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapDeleteException($e, 'la categoría', $id);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Categoria
    {
        return new Categoria(
            (int) $row['id'],
            (string) $row['nombre'],
            $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
            (bool) $row['activo'],
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
