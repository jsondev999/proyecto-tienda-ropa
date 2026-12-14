<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use PDOException;
use Throwable;
use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\ProductoDuplicadoException;
use Sysell\Domain\Productos\ProductoNoEncontradoException;

final class PdoProductoAdminRepository implements ProductoAdminRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listar(int $page = 1, int $pageSize = 20, ?float $precioMin = null, ?float $precioMax = null): array
    {
        $safePage = max(1, $page);
        $safeSize = max(1, min(100, $pageSize));
        $offset = ($safePage - 1) * $safeSize;

        $where = [];
        $params = [];
        if ($precioMin !== null) {
            $where[] = 'precio_venta >= :precio_min';
            $params['precio_min'] = $precioMin;
        }
        if ($precioMax !== null) {
            $where[] = 'precio_venta <= :precio_max';
            $params['precio_max'] = $precioMax;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM productos' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = 'SELECT id, categoria_id, marca_id, codigo_modelo, nombre, descripcion,
                       precio_compra, precio_venta, activo, created_at, updated_at
                FROM productos' . $whereSql . ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $safeSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $items = array_map(fn (array $row): array => $this->mapProductoRow($row), $rows);

        return [
            'items' => $items,
            'meta' => [
                'page' => $safePage,
                'pageSize' => $safeSize,
                'total' => $total,
                'totalPages' => (int) ceil($total / $safeSize),
            ],
        ];
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, categoria_id, marca_id, codigo_modelo, nombre, descripcion,
                    precio_compra, precio_venta, activo, created_at, updated_at
             FROM productos
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->mapProductoRow($row);
    }

    public function registrarAtomico(array $productoData, array $imagenesUrls, array $variantesConStock): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmtProd = $this->pdo->prepare(
                'INSERT INTO productos (
                    categoria_id, marca_id, codigo_modelo, nombre, descripcion, precio_compra, precio_venta, activo
                 ) VALUES (
                    :categoria_id, :marca_id, :codigo_modelo, :nombre, :descripcion, :precio_compra, :precio_venta, 1
                 )'
            );
            $stmtProd->execute([
                'categoria_id' => $productoData['categoria_id'],
                'marca_id' => $productoData['marca_id'],
                'codigo_modelo' => $productoData['codigo_modelo'],
                'nombre' => $productoData['nombre'],
                'descripcion' => $productoData['descripcion'],
                'precio_compra' => $productoData['precio_compra'],
                'precio_venta' => $productoData['precio_venta'],
            ]);
            $productoId = (int) $this->pdo->lastInsertId();

            $stmtImg = $this->pdo->prepare(
                'INSERT INTO imagenes_producto (producto_id, url, orden, activo)
                 VALUES (:producto_id, :url, :orden, 1)'
            );
            $imagenesGuardadas = [];
            foreach ($imagenesUrls as $orden => $url) {
                $stmtImg->execute([
                    'producto_id' => $productoId,
                    'url' => $url,
                    'orden' => $orden,
                ]);
                $imagenesGuardadas[] = [
                    'id' => (int) $this->pdo->lastInsertId(),
                    'url' => $url,
                    'orden' => $orden,
                ];
            }

            $stmtVar = $this->pdo->prepare(
                'INSERT INTO variantes_producto (producto_id, talla_id, color_id, sku, codigo_barras, activo)
                 VALUES (:producto_id, :talla_id, :color_id, :sku, :codigo_barras, 1)'
            );
            $stmtInv = $this->pdo->prepare(
                'INSERT INTO inventario (local_id, variante_id, stock_actual, stock_minimo)
                 VALUES (:local_id, :variante_id, :stock_actual, 5)'
            );

            $variantesGuardadas = [];
            foreach ($variantesConStock as $v) {
                $stmtVar->execute([
                    'producto_id' => $productoId,
                    'talla_id' => $v['talla_id'],
                    'color_id' => $v['color_id'],
                    'sku' => $v['sku'],
                    'codigo_barras' => $v['codigo_barras'],
                ]);
                $varianteId = (int) $this->pdo->lastInsertId();

                $stmtInv->execute([
                    'local_id' => 1,
                    'variante_id' => $varianteId,
                    'stock_actual' => $v['stock_inicial_l1'],
                ]);
                $stmtInv->execute([
                    'local_id' => 2,
                    'variante_id' => $varianteId,
                    'stock_actual' => $v['stock_inicial_l2'],
                ]);

                $variantesGuardadas[] = [
                    'id' => $varianteId,
                    'talla_id' => (int) $v['talla_id'],
                    'color_id' => (int) $v['color_id'],
                    'sku' => (string) $v['sku'],
                    'codigo_barras' => $v['codigo_barras'],
                    'stock_inicial_l1' => (int) $v['stock_inicial_l1'],
                    'stock_inicial_l2' => (int) $v['stock_inicial_l2'],
                ];
            }

            $this->pdo->commit();

            $producto = $this->buscarPorId($productoId) ?? [
                'id' => $productoId,
                'categoria_id' => (int) $productoData['categoria_id'],
                'marca_id' => (int) $productoData['marca_id'],
                'codigo_modelo' => (string) $productoData['codigo_modelo'],
                'nombre' => (string) $productoData['nombre'],
                'descripcion' => $productoData['descripcion'],
                'precio_compra' => (float) $productoData['precio_compra'],
                'precio_venta' => (float) $productoData['precio_venta'],
                'activo' => true,
            ];
            $producto['imagenes'] = $imagenesGuardadas;
            $producto['variantes'] = $variantesGuardadas;

            return $producto;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code === 1062 || stripos($e->getMessage(), 'UNIQUE') !== false || stripos($e->getMessage(), 'Duplicate') !== false) {
                throw new ProductoDuplicadoException();
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function actualizar(int $productoId, array $productoData): array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE productos
             SET nombre = :nombre,
                 descripcion = :descripcion,
                 precio_compra = :precio_compra,
                 precio_venta = :precio_venta,
                 activo = :activo,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute([
            'nombre' => (string) $productoData['nombre'],
            'descripcion' => $productoData['descripcion'],
            'precio_compra' => (float) $productoData['precio_compra'],
            'precio_venta' => (float) $productoData['precio_venta'],
            'activo' => $productoData['activo'] ? 1 : 0,
            'id' => $productoId,
        ]);

        $actualizado = $this->buscarPorId($productoId);
        if ($actualizado === null) {
            throw new ProductoNoEncontradoException(sprintf('Producto #%d no encontrado.', $productoId));
        }

        return $actualizado;
    }

    public function tieneVentasHistoricas(int $productoId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM detalle_ventas dv
             INNER JOIN variantes_producto vp ON vp.id = dv.variante_id
             WHERE vp.producto_id = :producto_id'
        );
        $stmt->execute(['producto_id' => $productoId]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function desactivarLogicamente(int $productoId): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE productos SET activo = 0 WHERE id = :id')->execute(['id' => $productoId]);
            $this->pdo->prepare('UPDATE variantes_producto SET activo = 0 WHERE producto_id = :id')->execute(['id' => $productoId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function eliminarFisicamente(int $productoId): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmtVarIds = $this->pdo->prepare('SELECT id FROM variantes_producto WHERE producto_id = :id');
            $stmtVarIds->execute(['id' => $productoId]);
            $varIds = $stmtVarIds->fetchAll(PDO::FETCH_COLUMN);

            if ($varIds !== []) {
                $stmtDelInv = $this->pdo->prepare('DELETE FROM inventario WHERE variante_id = :vid');
                foreach ($varIds as $vid) {
                    $stmtDelInv->execute(['vid' => (int) $vid]);
                }
            }

            $this->pdo->prepare('DELETE FROM variantes_producto WHERE producto_id = :id')->execute(['id' => $productoId]);
            $this->pdo->prepare('DELETE FROM imagenes_producto WHERE producto_id = :id')->execute(['id' => $productoId]);
            $this->pdo->prepare('DELETE FROM productos WHERE id = :id')->execute(['id' => $productoId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapProductoRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'categoria_id' => (int) $row['categoria_id'],
            'marca_id' => (int) $row['marca_id'],
            'codigo_modelo' => (string) $row['codigo_modelo'],
            'nombre' => (string) $row['nombre'],
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
            'precio_compra' => (float) $row['precio_compra'],
            'precio_venta' => (float) $row['precio_venta'],
            'activo' => (bool) $row['activo'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }
}
