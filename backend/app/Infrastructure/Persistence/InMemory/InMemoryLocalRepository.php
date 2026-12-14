<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Auth\Local;
use Sysell\Domain\Auth\LocalRepositoryInterface;

final class InMemoryLocalRepository implements LocalRepositoryInterface
{
    /** @var array<int, Local> */
    private array $locales;

    /**
     * @param array<int, Local>|null $locales
     */
    public function __construct(?array $locales = null)
    {
        $this->locales = $locales ?? [
            1 => new Local(1, 'Local Principal - Av. San Martín', 'Av. San Martín N° 450, Tacna, Perú', '052-412345', -18.0146, -70.2536, true),
            2 => new Local(2, 'Sucursal Mall - Av. Bolognesi', 'Av. Bolognesi N° 820, Tacna, Perú', '052-429876', -18.0091, -70.2489, true),
        ];
    }

    public function buscarPorId(int $id): ?Local
    {
        return $this->locales[$id] ?? null;
    }

    public function listarActivos(): array
    {
        return array_values(array_filter(
            $this->locales,
            static fn (Local $local): bool => $local->estaActivo()
        ));
    }
}
