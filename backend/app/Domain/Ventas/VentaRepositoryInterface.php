<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

interface VentaRepositoryInterface
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInTransaction(callable $callback): mixed;

    public function buscarPorClientUuid(string $clientUuid): ?Venta;

    /**
     * @param array<int, array{variante_id: int, cantidad: int, precio_unitario: float, costo_unitario: float, subtotal: float}> $lineas
     * @param array<int, array{metodo_pago_id: int, monto: float, monto_recibido: ?float, vuelto: float, referencia: ?string}> $pagos
     */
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
    ): Venta;
}
