<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

interface InventarioStockRepositoryInterface
{
    /**
     * Obtiene precios autoritativos de servidor (anti OWASP API3) y stock bloqueado.
     *
     * @return array{stock_actual: int, precio_venta: float, precio_compra: float, sku: string}|null
     */
    public function obtenerVarianteParaVentaBloqueada(int $localId, int $varianteId): ?array;

    public function descontarStock(int $localId, int $varianteId, int $cantidad): int;
}
