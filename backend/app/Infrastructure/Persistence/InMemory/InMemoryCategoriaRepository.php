<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\CategoriaRepositoryInterface;

final class InMemoryCategoriaRepository implements CategoriaRepositoryInterface
{
    /** @var array<int, Categoria> */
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
            static fn (Categoria $c): bool => !$soloActivos || $c->estaActivo()
        ));
    }

    public function buscarPorId(int $id): ?Categoria
    {
        return $this->items[$id] ?? null;
    }

    public function buscarPorNombre(string $nombre): ?Categoria
    {
        $needle = mb_strtolower(trim($nombre));
        foreach ($this->items as $item) {
            if (mb_strtolower($item->nombre()) === $needle) {
                return $item;
            }
        }
        return null;
    }

    public function crear(Categoria $categoria): Categoria
    {
        if ($this->buscarPorNombre($categoria->nombre()) !== null) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una categoría "%s".', $categoria->nombre()));
        }
        $id = $categoria->id() > 0 ? $categoria->id() : $this->nextId++;
        $this->nextId = max($this->nextId, $id + 1);
        $creada = new Categoria($id, $categoria->nombre(), $categoria->descripcion(), $categoria->estaActivo());
        $this->items[$id] = $creada;
        return $creada;
    }

    public function actualizar(Categoria $categoria): void
    {
        $existente = $this->buscarPorNombre($categoria->nombre());
        if ($existente !== null && $existente->id() !== $categoria->id()) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe una categoría "%s".', $categoria->nombre()));
        }
        $this->items[$categoria->id()] = $categoria;
    }

    public function eliminar(int $id): void
    {
        if (isset($this->enUso[$id])) {
            throw new CatalogoEnUsoException(sprintf('La categoría #%d está en uso.', $id));
        }
        unset($this->items[$id]);
    }
}
