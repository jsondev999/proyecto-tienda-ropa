<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Sysell\Domain\Ventas\InventarioStockRepositoryInterface;
use Sysell\Domain\Ventas\Venta;
use Sysell\Domain\Ventas\VentaRepositoryInterface;
use Throwable;

final class PdoVentaRepository implements VentaRepositoryInterface, InventarioStockRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function lockClause(): string
    {
        return $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    public function runInTransaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function buscarPorClientUuid(string $clientUuid): ?Venta
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, numero_ticket, client_uuid, local_id, usuario_id, subtotal, descuento, total, estado, fecha_venta
             FROM ventas WHERE client_uuid = :client_uuid LIMIT 1'
        );
        $stmt->execute(['client_uuid' => $clientUuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return new Venta(
            (int) $row['id'],
            (string) $row['numero_ticket'],
            $row['client_uuid'] !== null ? (string) $row['client_uuid'] : null,
            (int) $row['local_id'],
            (int) $row['usuario_id'],
            (float) $row['subtotal'],
            (float) $row['descuento'],
            (float) $row['total'],
            0.0,
            (string) $row['estado'],
            (string) $row['fecha_venta']
        );
    }

    public function obtenerVarianteParaVentaBloqueada(int $localId, int $varianteId): ?array
    {
        $sql = 'SELECT inv.stock_actual, p.precio_venta, p.precio_compra, vp.sku
                FROM inventario inv
                INNER JOIN variantes_producto vp ON vp.id = inv.variante_id
                INNER JOIN productos p ON p.id = vp.producto_id
                WHERE inv.local_id = :local_id AND inv.variante_id = :variante_id AND p.activo = 1 AND vp.activo = 1'
            . $this->lockClause();

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['local_id' => $localId, 'variante_id' => $varianteId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return [
            'stock_actual' => (int) $row['stock_actual'],
            'precio_venta' => (float) $row['precio_venta'],
            'precio_compra' => (float) $row['precio_compra'],
            'sku' => (string) $row['sku'],
        ];
    }

    public function descontarStock(int $localId, int $varianteId, int $cantidad): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE inventario
             SET stock_actual = stock_actual - :cantidad
             WHERE local_id = :local_id AND variante_id = :variante_id AND stock_actual >= :cantidad_check'
        );
        $stmt->execute([
            'cantidad' => $cantidad,
            'local_id' => $localId,
            'variante_id' => $varianteId,
            'cantidad_check' => $cantidad,
        ]);

        $sel = $this->pdo->prepare('SELECT stock_actual FROM inventario WHERE local_id = :local_id AND variante_id = :variante_id');
        $sel->execute(['local_id' => $localId, 'variante_id' => $varianteId]);
        return (int) $sel->fetchColumn();
    }

    public function crearVenta(
        ?string $clientUuid,
        int $localId,
        int $usuarioId,
        float $subtotal,
        float $descuento,
        float $total,
        float $vueltoTotal,
        array $lineas,
        array $pagos
    ): Venta {
        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM ventas WHERE local_id = :local_id');
        $countStmt->execute(['local_id' => $localId]);
        $correlativo = ((int) $countStmt->fetchColumn()) + 1;
        $numeroTicket = sprintf('TICK-L%d-%06d', $localId, $correlativo);
        $fechaVenta = gmdate('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare(
            'INSERT INTO ventas (numero_ticket, client_uuid, local_id, usuario_id, subtotal, descuento, total, estado, fecha_venta, sincronizado_nube)
             VALUES (:numero_ticket, :client_uuid, :local_id, :usuario_id, :subtotal, :descuento, :total, :estado, :fecha_venta, 1)'
        );
        $stmt->execute([
            'numero_ticket' => $numeroTicket,
            'client_uuid' => $clientUuid,
            'local_id' => $localId,
            'usuario_id' => $usuarioId,
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'total' => $total,
            'estado' => 'COMPLETADA',
            'fecha_venta' => $fechaVenta,
        ]);
        $ventaId = (int) $this->pdo->lastInsertId();

        $detStmt = $this->pdo->prepare(
            'INSERT INTO detalle_ventas (venta_id, variante_id, cantidad, precio_unitario, costo_unitario, subtotal)
             VALUES (:venta_id, :variante_id, :cantidad, :precio_unitario, :costo_unitario, :subtotal)'
        );
        foreach ($lineas as $l) {
            $detStmt->execute([
                'venta_id' => $ventaId,
                'variante_id' => $l['variante_id'],
                'cantidad' => $l['cantidad'],
                'precio_unitario' => $l['precio_unitario'],
                'costo_unitario' => $l['costo_unitario'],
                'subtotal' => $l['subtotal'],
            ]);
        }

        $pagoStmt = $this->pdo->prepare(
            'INSERT INTO pagos_venta (venta_id, metodo_pago_id, monto, monto_recibido, vuelto, referencia)
             VALUES (:venta_id, :metodo_pago_id, :monto, :monto_recibido, :vuelto, :referencia)'
        );
        foreach ($pagos as $p) {
            $pagoStmt->execute([
                'venta_id' => $ventaId,
                'metodo_pago_id' => $p['metodo_pago_id'],
                'monto' => $p['monto'],
                'monto_recibido' => $p['monto_recibido'],
                'vuelto' => $p['vuelto'],
                'referencia' => $p['referencia'],
            ]);
        }

        return new Venta(
            $ventaId,
            $numeroTicket,
            $clientUuid,
            $localId,
            $usuarioId,
            $subtotal,
            $descuento,
            $total,
            $vueltoTotal,
            'COMPLETADA',
            $fechaVenta
        );
    }
}
