<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Domain\Catalogos\TallaRepositoryInterface;

final class InMemoryTallaRepository implements TallaRepositoryInterface
{
    /** @var array<int, Talla> */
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
            static fn (Talla $t): bool => !$soloActivos || $t->estaActivo()
        ));
    }

    public function buscarPorId(int $id): ?Talla
    {
        return $this->items[$id] ?? null;
    }

    public function buscarPorNombre(string $nombre): ?Talla
    {
        $needle = mb_strtolower(trim($nombre));
        foreach ($this->items as $item) {
            if (mb_strtolower($item->nombre()) === $needle) {
                return $item;
            }
        }
        return null;
    }

    public function crear(Talla $talla): Talla
    {
        if ($this->buscarPorNombre($talla->nombre()) !== null) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una talla "%s".', $talla->nombre()));
        }
        $id = $talla->id() > 0 ? $talla->id() : $this->nextId++;
        $this->nextId = max($this->nextId, $id + 1);
        $creada = new Talla($id, $talla->nombre(), $talla->estaActivo());
        $this->items[$id] = $creada;
        return $creada;
    }

    public function actualizar(Talla $talla): void
    {
        $existente = $this->buscarPorNombre($talla->nombre());
        if ($existente !== null && $existente->id() !== $talla->id()) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una talla "%s".', $talla->nombre()));
        }
        $this->items[$talla->id()] = $talla;
    }

    public function eliminar(int $id): void
    {
        if (isset($this->enUso[$id])) {
            throw new CatalogoEnUsoException(sprintf('La talla #%d está en uso.', $id));
        }
        unset($this->items[$id]);
    }
}
