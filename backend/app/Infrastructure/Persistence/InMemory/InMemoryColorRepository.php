<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\ColorRepositoryInterface;

final class InMemoryColorRepository implements ColorRepositoryInterface
{
    /** @var array<int, Color> */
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
            static fn (Color $c): bool => !$soloActivos || $c->estaActivo()
        ));
    }

    public function buscarPorId(int $id): ?Color
    {
        return $this->items[$id] ?? null;
    }

    public function buscarPorNombre(string $nombre): ?Color
    {
        $needle = mb_strtolower(trim($nombre));
        foreach ($this->items as $item) {
            if (mb_strtolower($item->nombre()) === $needle) {
                return $item;
            }
        }
        return null;
    }

    public function crear(Color $color): Color
    {
        if ($this->buscarPorNombre($color->nombre()) !== null) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe un color "%s".', $color->nombre()));
        }
        $id = $color->id() > 0 ? $color->id() : $this->nextId++;
        $this->nextId = max($this->nextId, $id + 1);
        $creado = new Color($id, $color->nombre(), $color->codigoHex(), $color->estaActivo());
        $this->items[$id] = $creado;
        return $creado;
    }

    public function actualizar(Color $color): void
    {
        $existente = $this->buscarPorNombre($color->nombre());
        if ($existente !== null && $existente->id() !== $color->id()) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe un color "%s".', $color->nombre()));
        }
        $this->items[$color->id()] = $color;
    }

    public function eliminar(int $id): void
    {
        if (isset($this->enUso[$id])) {
            throw new CatalogoEnUsoException(sprintf('El color #%d está en uso.', $id));
        }
        unset($this->items[$id]);
    }
}
