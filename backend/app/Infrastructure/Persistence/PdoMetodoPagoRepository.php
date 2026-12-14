<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Sysell\Domain\Catalogos\MetodoPago;
use Sysell\Domain\Catalogos\MetodoPagoRepositoryInterface;

final class PdoMetodoPagoRepository implements MetodoPagoRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT id, nombre, activo, created_at, updated_at FROM metodos_pago';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $this->pdo->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): MetodoPago => $this->hydrate($row), $rows);
    }

    public function buscarPorId(int $id): ?MetodoPago
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM metodos_pago
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorNombre(string $nombre): ?MetodoPago
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, activo, created_at, updated_at
             FROM metodos_pago
             WHERE nombre = :nombre
             LIMIT 1'
        );
        $stmt->execute(['nombre' => trim($nombre)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function crear(MetodoPago $metodoPago): MetodoPago
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO metodos_pago (nombre, activo) VALUES (:nombre, :activo)'
            );
            $stmt->execute([
                'nombre' => $metodoPago->nombre(),
                'activo' => $metodoPago->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'un método de pago', $metodoPago->nombre());
        }

        $id = (int) $this->pdo->lastInsertId();
        return $this->buscarPorId($id) ?? new MetodoPago($id, $metodoPago->nombre(), $metodoPago->estaActivo());
    }

    public function actualizar(MetodoPago $metodoPago): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE metodos_pago SET nombre = :nombre, activo = :activo WHERE id = :id'
            );
            $stmt->execute([
                'id' => $metodoPago->id(),
                'nombre' => $metodoPago->nombre(),
                'activo' => $metodoPago->estaActivo() ? 1 : 0,
            ]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapWriteException($e, 'un método de pago', $metodoPago->nombre());
        }
    }

    public function eliminar(int $id): void
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM metodos_pago WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            PdoCatalogoConstraintMapper::mapDeleteException($e, 'el método de pago', $id);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): MetodoPago
    {
        return new MetodoPago(
            (int) $row['id'],
            (string) $row['nombre'],
            (bool) $row['activo'],
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
