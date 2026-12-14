<?php

declare(strict_types=1);

namespace Sysell\Domain\Productos;

interface ProductoAdminRepositoryInterface
{
    /**
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function listar(int $page = 1, int $pageSize = 20, ?float $precioMin = null, ?float $precioMax = null): array;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array;

    /**
     * Inserta atómicamente en `productos`, `imagenes_producto`, `variantes_producto` e `inventario`.
     *
     * @param array<string, mixed> $productoData
     * @param string[] $imagenesUrls
     * @param array<int, array<string, mixed>> $variantesConStock
     * @return array<string, mixed>
     */
    public function registrarAtomico(array $productoData, array $imagenesUrls, array $variantesConStock): array;

    /**
     * Actualiza datos base y tarifas de una prenda preservando codigo_modelo y SKUs de variantes (RF-16).
     *
     * @param array<string, mixed> $productoData
     * @return array<string, mixed>
     */
    public function actualizar(int $productoId, array $productoData): array;

    public function tieneVentasHistoricas(int $productoId): bool;

    public function desactivarLogicamente(int $productoId): void;

    public function eliminarFisicamente(int $productoId): void;
}
