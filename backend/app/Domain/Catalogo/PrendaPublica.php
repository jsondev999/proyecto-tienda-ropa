<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogo;

/**
 * Proyección pública de prenda (RF-67..71).
 * Invariante de seguridad: jamás expone costos internos ni márgenes.
 */
final class PrendaPublica
{
    /**
     * @param string[] $imagenes
     * @param VariantePublica[] $variantes
     */
    public function __construct(
        public readonly int $id,
        public readonly string $codigoModelo,
        public readonly string $nombre,
        public readonly ?string $descripcion,
        public readonly string $categoria,
        public readonly string $marca,
        public readonly float $precioVenta,
        public readonly array $imagenes,
        public readonly array $variantes
    ) {
    }

    public function disponibilidadTotal(): int
    {
        $total = 0;
        foreach ($this->variantes as $variante) {
            $total += $variante->stockLocal1 + $variante->stockLocal2;
        }
        return $total;
    }

    public function estadoStock(): string
    {
        $total = $this->disponibilidadTotal();
        if ($total <= 0) {
            return 'TEMPORALMENTE_AGOTADO';
        }
        if ($total <= 5) {
            return 'ULTIMAS_UNIDADES';
        }
        return 'DISPONIBLE';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'codigo_modelo' => $this->codigoModelo,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'categoria' => $this->categoria,
            'marca' => $this->marca,
            'precio_venta' => round($this->precioVenta, 2),
            'imagenes' => $this->imagenes,
            'disponibilidad_total' => $this->disponibilidadTotal(),
            'estado_stock' => $this->estadoStock(),
            'variantes' => array_map(
                static fn (VariantePublica $v): array => $v->toArray(),
                $this->variantes
            ),
        ];
    }
}
