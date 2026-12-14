<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\MetodoPago;
use Sysell\Domain\Catalogos\MetodoPagoRepositoryInterface;

final class InMemoryMetodoPagoRepository implements MetodoPagoRepositoryInterface
{
    /** @var array<int, MetodoPago> */
    private array $items = [];

    /** @var array<int, true> */
    private array $enUso = [];

    private int $nextId = 1;

    public function marcarEnUso(int $id): void
    {
        $this->enUso[$id] = true;
    }

    public function listar(bool $soloActivos = false): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (MetodoPago $m): bool => !$soloActivos || $m->estaActivo()
        ));
    }

    public function buscarPorId(int $id): ?MetodoPago
    {
        return $this->items[$id] ?? null;
    }

    public function buscarPorNombre(string $nombre): ?MetodoPago
    {
        $needle = mb_strtolower(trim($nombre));
        foreach ($this->items as $item) {
            if (mb_strtolower($item->nombre()) === $needle) {
                return $item;
            }
        }
        return null;
    }

    public function crear(MetodoPago $metodoPago): MetodoPago
    {
        if ($this->buscarPorNombre($metodoPago->nombre()) !== null) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe un método de pago "%s".', $metodoPago->nombre()));
        }
        $id = $metodoPago->id() > 0 ? $metodoPago->id() : $this->nextId++;
        $this->nextId = max($this->nextId, $id + 1);
        $creado = new MetodoPago($id, $metodoPago->nombre(), $metodoPago->estaActivo());
        $this->items[$id] = $creado;
        return $creado;
    }

    public function actualizar(MetodoPago $metodoPago): void
    {
        $existente = $this->buscarPorNombre($metodoPago->nombre());
        if ($existente !== null && $existente->id() !== $metodoPago->id()) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe un método de pago "%s".', $metodoPago->nombre()));
        }
        $this->items[$metodoPago->id()] = $metodoPago;
    }

    public function eliminar(int $id): void
    {
        if (isset($this->enUso[$id])) {
            throw new CatalogoEnUsoException(sprintf('El método de pago #%d está en uso.', $id));
        }
        unset($this->items[$id]);
    }
}
