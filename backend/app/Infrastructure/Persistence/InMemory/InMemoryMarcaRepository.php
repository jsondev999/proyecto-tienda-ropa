<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\MarcaRepositoryInterface;

final class InMemoryMarcaRepository implements MarcaRepositoryInterface
{
    /** @var array<int, Marca> */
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
            static fn (Marca $m): bool => !$soloActivos || $m->estaActivo()
        ));
    }

    public function buscarPorId(int $id): ?Marca
    {
        return $this->items[$id] ?? null;
    }

    public function buscarPorNombre(string $nombre): ?Marca
    {
        $needle = mb_strtolower(trim($nombre));
        foreach ($this->items as $item) {
            if (mb_strtolower($item->nombre()) === $needle) {
                return $item;
            }
        }
        return null;
    }

    public function crear(Marca $marca): Marca
    {
        if ($this->buscarPorNombre($marca->nombre()) !== null) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una marca "%s".', $marca->nombre()));
        }
        $id = $marca->id() > 0 ? $marca->id() : $this->nextId++;
        $this->nextId = max($this->nextId, $id + 1);
        $creada = new Marca($id, $marca->nombre(), $marca->estaActivo());
        $this->items[$id] = $creada;
        return $creada;
    }

    public function actualizar(Marca $marca): void
    {
        $existente = $this->buscarPorNombre($marca->nombre());
        if ($existente !== null && $existente->id() !== $marca->id()) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una marca "%s".', $marca->nombre()));
        }
        $this->items[$marca->id()] = $marca;
    }

    public function eliminar(int $id): void
    {
        if (isset($this->enUso[$id])) {
            throw new CatalogoEnUsoException(sprintf('La marca #%d está en uso.', $id));
        }
        unset($this->items[$id]);
    }
}
