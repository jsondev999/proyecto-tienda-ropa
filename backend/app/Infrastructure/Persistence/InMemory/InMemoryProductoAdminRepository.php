<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\ProductoDuplicadoException;
use Sysell\Domain\Productos\ProductoNoEncontradoException;

final class InMemoryProductoAdminRepository implements ProductoAdminRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    private array $productos = [];

    /** @var array<int, true> */
    private array $conVentas = [];

    private int $nextId = 1;
    private int $nextVarianteId = 1;
    private int $nextImagenId = 1;

    public function marcarConVentasHistoricas(int $productoId): void
    {
        $this->conVentas[$productoId] = true;
    }

    public function listar(int $page = 1, int $pageSize = 20, ?float $precioMin = null, ?float $precioMax = null): array
    {
        $safePage = max(1, $page);
        $safeSize = max(1, min(100, $pageSize));

        $filtrados = array_values(array_filter(
            $this->productos,
            static function (array $p) use ($precioMin, $precioMax): bool {
                if ($precioMin !== null && $p['precio_venta'] < $precioMin) {
                    return false;
                }
                if ($precioMax !== null && $p['precio_venta'] > $precioMax) {
                    return false;
                }
                return true;
            }
        ));

        $total = count($filtrados);
        $slice = array_slice($filtrados, ($safePage - 1) * $safeSize, $safeSize);

        return [
            'items' => $slice,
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
        return $this->productos[$id] ?? null;
    }

    public function registrarAtomico(array $productoData, array $imagenesUrls, array $variantesConStock): array
    {
        foreach ($this->productos as $existing) {
            if (strcasecmp((string) $existing['codigo_modelo'], (string) $productoData['codigo_modelo']) === 0) {
                throw new ProductoDuplicadoException('Ya existe un producto con el código de modelo indicado.');
            }
            foreach ($existing['variantes'] ?? [] as $ev) {
                foreach ($variantesConStock as $nv) {
                    if (strcasecmp((string) $ev['sku'], (string) $nv['sku']) === 0) {
                        throw new ProductoDuplicadoException(sprintf('SKU ya registrado: %s', $nv['sku']));
                    }
                    if ($nv['codigo_barras'] !== null && $ev['codigo_barras'] === $nv['codigo_barras']) {
                        throw new ProductoDuplicadoException(sprintf('Código de barras ya registrado: %s', $nv['codigo_barras']));
                    }
                }
            }
        }

        $id = $this->nextId++;
        $imagenes = [];
        foreach ($imagenesUrls as $orden => $url) {
            $imagenes[] = [
                'id' => $this->nextImagenId++,
                'url' => $url,
                'orden' => $orden,
            ];
        }

        $variantes = [];
        foreach ($variantesConStock as $v) {
            $variantes[] = [
                'id' => $this->nextVarianteId++,
                'talla_id' => (int) $v['talla_id'],
                'color_id' => (int) $v['color_id'],
                'sku' => (string) $v['sku'],
                'codigo_barras' => $v['codigo_barras'],
                'stock_inicial_l1' => (int) $v['stock_inicial_l1'],
                'stock_inicial_l2' => (int) $v['stock_inicial_l2'],
            ];
        }

        $ahora = gmdate('Y-m-d\TH:i:s\Z');
        $producto = [
            'id' => $id,
            'categoria_id' => (int) $productoData['categoria_id'],
            'marca_id' => (int) $productoData['marca_id'],
            'codigo_modelo' => (string) $productoData['codigo_modelo'],
            'nombre' => (string) $productoData['nombre'],
            'descripcion' => $productoData['descripcion'],
            'precio_compra' => (float) $productoData['precio_compra'],
            'precio_venta' => (float) $productoData['precio_venta'],
            'activo' => true,
            'created_at' => $ahora,
            'updated_at' => $ahora,
            'imagenes' => $imagenes,
            'variantes' => $variantes,
        ];

        $this->productos[$id] = $producto;
        return $producto;
    }

    public function actualizar(int $productoId, array $productoData): array
    {
        if (!isset($this->productos[$productoId])) {
            throw new ProductoNoEncontradoException(sprintf('Producto #%d no encontrado.', $productoId));
        }

        $this->productos[$productoId]['nombre'] = (string) $productoData['nombre'];
        $this->productos[$productoId]['descripcion'] = $productoData['descripcion'];
        $this->productos[$productoId]['precio_compra'] = (float) $productoData['precio_compra'];
        $this->productos[$productoId]['precio_venta'] = (float) $productoData['precio_venta'];
        $this->productos[$productoId]['activo'] = (bool) $productoData['activo'];
        $this->productos[$productoId]['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');

        return $this->productos[$productoId];
    }

    public function tieneVentasHistoricas(int $productoId): bool
    {
        return isset($this->conVentas[$productoId]);
    }

    public function desactivarLogicamente(int $productoId): void
    {
        if (isset($this->productos[$productoId])) {
            $this->productos[$productoId]['activo'] = false;
        }
    }

    public function eliminarFisicamente(int $productoId): void
    {
        unset($this->productos[$productoId]);
    }
}
