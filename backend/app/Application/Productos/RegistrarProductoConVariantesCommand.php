<?php

declare(strict_types=1);

namespace Sysell\Application\Productos;

use Sysell\Domain\Productos\VarianteRegistroInput;

final class RegistrarProductoConVariantesCommand
{
    /**
     * @param string[] $imagenes
     * @param VarianteRegistroInput[] $variantes
     */
    public function __construct(
        public readonly int $categoriaId,
        public readonly int $marcaId,
        public readonly string $codigoModelo,
        public readonly string $nombre,
        public readonly ?string $descripcion,
        public readonly float $precioCompra,
        public readonly float $precioVenta,
        public readonly array $imagenes,
        public readonly array $variantes,
        public readonly int $actorId,
        public readonly string $ipOrigen = '127.0.0.1'
    ) {
    }
}
