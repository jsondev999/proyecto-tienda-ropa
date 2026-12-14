<?php

declare(strict_types=1);

namespace Sysell\Application\Productos;

use InvalidArgumentException;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\ProductoNoEncontradoException;

/**
 * Actualización de datos comerciales y precios de una prenda preservando su código modelo y SKUs (TSK-05.1 / RF-16).
 */
final class ActualizarProductoHandler
{
    public function __construct(
        private readonly ProductoAdminRepositoryInterface $productos,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(ActualizarProductoCommand $cmd): array
    {
        $actual = $this->productos->buscarPorId($cmd->productoId);
        if ($actual === null) {
            throw new ProductoNoEncontradoException(sprintf('Producto #%d no encontrado.', $cmd->productoId));
        }

        $nombre = trim($cmd->nombre);
        if ($nombre === '' || mb_strlen($nombre) > 150) {
            throw new InvalidArgumentException('El nombre de la prenda es obligatorio (máx. 150 caracteres).');
        }

        $descripcion = $cmd->descripcion !== null && trim($cmd->descripcion) !== ''
            ? trim($cmd->descripcion)
            : null;

        if (!is_finite($cmd->precioCompra) || !is_finite($cmd->precioVenta)) {
            throw new InvalidArgumentException('Los precios deben ser valores numéricos válidos.');
        }

        $precioCompra = round($cmd->precioCompra, 2);
        $precioVenta = round($cmd->precioVenta, 2);

        if ($cmd->precioCompra <= 0.0 || $precioCompra <= 0.0) {
            throw new InvalidArgumentException('El precio de compra debe ser mayor a 0.');
        }
        if ($cmd->precioVenta <= $cmd->precioCompra || $precioVenta <= $precioCompra) {
            throw new InvalidArgumentException('El precio de venta debe ser estrictamente mayor al precio de compra.');
        }

        $activo = $cmd->activo ?? (bool) $actual['activo'];

        $actualizado = $this->productos->actualizar($cmd->productoId, [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio_compra' => $precioCompra,
            'precio_venta' => $precioVenta,
            'activo' => $activo,
        ]);

        $this->auditoria->registrar(
            $cmd->actorId,
            'PRODUCTO_ACTUALIZADO',
            'productos',
            $cmd->productoId,
            [
                'codigo_modelo' => $actual['codigo_modelo'],
                'precio_compra_anterior' => (float) $actual['precio_compra'],
                'precio_compra_nuevo' => $precioCompra,
                'precio_venta_anterior' => (float) $actual['precio_venta'],
                'precio_venta_nuevo' => $precioVenta,
                'activo' => $activo,
            ],
            $cmd->ipOrigen
        );

        return $actualizado;
    }
}
