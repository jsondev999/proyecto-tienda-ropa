<?php

declare(strict_types=1);

namespace Sysell\Application\Productos;

final class ActualizarProductoCommand
{
    public function __construct(
        public readonly int $productoId,
        public readonly string $nombre,
        public readonly ?string $descripcion,
        public readonly float $precioCompra,
        public readonly float $precioVenta,
        public readonly ?bool $activo,
        public readonly int $actorId,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
    }
}
