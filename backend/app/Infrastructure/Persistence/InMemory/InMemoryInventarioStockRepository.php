<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Ventas\InventarioStockRepositoryInterface;

final class InMemoryInventarioStockRepository implements InventarioStockRepositoryInterface
{
    /** @var array<string, array{stock_actual: int, precio_venta: float, precio_compra: float, sku: string}> */
    private array $stock;

    /**
     * @param array<string, array{stock_actual: int, precio_venta: float, precio_compra: float, sku: string}>|null $stock
     */
    public function __construct(?array $stock = null)
    {
        $this->stock = $stock ?? InMemorySeedData::inventarioPorLocalVariante();
    }

    public function obtenerVarianteParaVentaBloqueada(int $localId, int $varianteId): ?array
    {
        $key = $localId . ':' . $varianteId;
        return $this->stock[$key] ?? null;
    }

    public function descontarStock(int $localId, int $varianteId, int $cantidad): int
    {
        $key = $localId . ':' . $varianteId;
        $this->stock[$key]['stock_actual'] -= $cantidad;
        return $this->stock[$key]['stock_actual'];
    }
}
