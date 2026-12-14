<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Ventas\Venta;
use Sysell\Domain\Ventas\VentaRepositoryInterface;

final class InMemoryVentaRepository implements VentaRepositoryInterface
{
    private int $nextId = 1;

    /** @var array<int, Venta> */
    private array $ventas = [];

    public function runInTransaction(callable $callback): mixed
    {
        return $callback();
    }

    public function buscarPorClientUuid(string $clientUuid): ?Venta
    {
        foreach ($this->ventas as $venta) {
            if ($venta->clientUuid === $clientUuid) {
                return $venta;
            }
        }
        return null;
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
        $id = $this->nextId++;
        $ticket = sprintf('TICK-L%d-%06d', $localId, $id);
        $venta = new Venta(
            $id,
            $ticket,
            $clientUuid,
            $localId,
            $usuarioId,
            $subtotal,
            $descuento,
            $total,
            $vueltoTotal,
            'COMPLETADA',
            gmdate('Y-m-d\TH:i:s\Z')
        );
        $this->ventas[$id] = $venta;
        return $venta;
    }
}
