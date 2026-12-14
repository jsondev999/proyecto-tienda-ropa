<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\ColorRepositoryInterface;

final class PdoColorRepository implements ColorRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT id, nombre, codigo_hex, activo, created_at, updated_at FROM colores';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY nombre ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): Color => $this->hydrate($row), $rows);
    }

    public function buscarPorId(int $id): ?Color
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, codigo_hex, activo, created_at, updated_at
             FROM colores
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorNombre(string $nombre): ?Color
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, codigo_hex, activo, created_at, updated_at
             FROM colores
             WHERE nombre = :nombre
             LIMIT 1'
        );
        $stmt->execute(['nombre' => trim($nombre)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function crear(Color $color): Color
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO colores (nombre, codigo_hex, activo)
                 VALUES (:nombre, :codigo_hex, :activo)'
            );
            $stmt->execute([
                'nombre' => $color->nombre(),
                'codigo_hex' => $color->codigoHex(),
                'activo' => $color->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'un color', $color->nombre());
        }

        $id = (int) $this->pdo->lastInsertId();
        return $this->buscarPorId($id) ?? new Color(
            $id,
            $color->nombre(),
            $color->codigoHex(),
            $color->estaActivo()
        );
    }

    public function actualizar(Color $color): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE colores
                 SET nombre = :nombre, codigo_hex = :codigo_hex, activo = :activo
                 WHERE id = :id'
            );
            $stmt->execute([
                'id' => $color->id(),
                'nombre' => $color->nombre(),
                'codigo_hex' => $color->codigoHex(),
                'activo' => $color->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'un color', $color->nombre());
        }
    }

    public function eliminar(int $id): void
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM colores WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapDeleteException($e, 'el color', $id);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Color
    {
        return new Color(
            (int) $row['id'],
            (string) $row['nombre'],
            $row['codigo_hex'] !== null ? (string) $row['codigo_hex'] : null,
            (bool) $row['activo'],
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
