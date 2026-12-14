<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Domain\Catalogos\TallaRepositoryInterface;

final class PdoTallaRepository implements TallaRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT id, nombre, activo, created_at, updated_at FROM tallas';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): Talla => $this->hydrate($row), $rows);
    }

    public function buscarPorId(int $id): ?Talla
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM tallas
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorNombre(string $nombre): ?Talla
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM tallas
             WHERE nombre = :nombre
             LIMIT 1'
        );
        $stmt->execute(['nombre' => trim($nombre)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function crear(Talla $talla): Talla
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO tallas (nombre, activo) VALUES (:nombre, :activo)'
            );
            $stmt->execute([
                'nombre' => $talla->nombre(),
                'activo' => $talla->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una talla', $talla->nombre());
        }

        $id = (int) $this->pdo->lastInsertId();
        return $this->buscarPorId($id) ?? new Talla($id, $talla->nombre(), $talla->estaActivo());
    }

    public function actualizar(Talla $talla): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tallas SET nombre = :nombre, activo = :activo WHERE id = :id'
            );
            $stmt->execute([
                'id' => $talla->id(),
                'nombre' => $talla->nombre(),
                'activo' => $talla->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'una talla', $talla->nombre());
        }
    }

    public function eliminar(int $id): void
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM tallas WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapDeleteException($e, 'la talla', $id);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Talla
    {
        return new Talla(
            (int) $row['id'],
            (string) $row['nombre'],
            (bool) $row['activo'],
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
